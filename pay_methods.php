<?php
declare(strict_types=1);

/* ============================================================
 * روش‌های پرداخت (کارت‌به‌کارت، Remit، USDT) + ابزار سفارش
 * هیچ سفارشی به‌خاطر کلیک کاربر «پرداخت‌شده» نمی‌شود؛ فقط تأیید مدیر (یا درگاه رسمی) این کار را می‌کند.
 * ============================================================ */

function card_number_clean(): string { return preg_replace('/\D/', '', en_num(setting('pay_card_number'))); }
function card_number_fmt(string $n): string { return trim(chunk_split($n, 4, ' ')); }

/** روش‌هایی که مدیر فعال کرده است؛ هرکدام با وضعیت «قابل استفاده» و دلیل. */
function pay_method_list(): array {
    $out = [];
    if (setting('pay_card_enabled') === '1') {
        $ok = strlen(card_number_clean()) === 16;
        $out['card'] = ['key' => 'card', 'title' => 'کارت‌به‌کارت (ریالی)', 'sub' => 'واریز به شماره کارت و ارسال رسید', 'ok' => $ok, 'reason' => $ok ? '' : 'اطلاعات کارت هنوز تکمیل نشده است.'];
    }
    if (setting('pay_remit_enabled') === '1') {
        $link = setting('pay_remit_link'); $ok = setting('pay_remit_commercial_ok') === '1' && preg_match('#^https://#i', $link);
        $out['remit'] = ['key' => 'remit', 'title' => 'Remit', 'sub' => 'پرداخت از طریق صفحه Remit', 'ok' => (bool)$ok, 'reason' => $ok ? '' : 'این روش موقتاً در دسترس نیست.'];
    }
    if (setting('pay_usdt_enabled') === '1') {
        $nets = rows('SELECT * FROM pay_networks WHERE enabled = 1 ORDER BY sort, id');
        $rate = usdt_rate(); $ok = $nets && $rate['ok'];
        $out['usdt'] = ['key' => 'usdt', 'title' => 'رمزارز USDT (تتر)', 'sub' => 'پرداخت با تتر روی شبکه‌های پشتیبانی‌شده', 'ok' => (bool)$ok, 'networks' => $nets,
            'reason' => $ok ? '' : ($nets ? 'سرویس پرداخت رمزارزی موقتاً در دسترس نیست.' : 'شبکه‌ای برای پرداخت رمزارزی فعال نیست.')];
    }
    return $out;
}

/** انتخاب کاربر (card | remit | usdt:<network_key>) را به فیلدهای سفارش تبدیل می‌کند. */
function pay_resolve(string $sel, int $total): array {
    if ($total <= 0) return ['ok' => false, 'error' => 'مبلغ سفارش صفر است؛ برای این سفارش با پشتیبانی تماس بگیرید.'];
    $nk = ''; $key = $sel;
    if (str_starts_with($sel, 'usdt:')) { $key = 'usdt'; $nk = substr($sel, 5); }
    $all = pay_method_list(); $m = $all[$key] ?? null;
    if (!$m) return ['ok' => false, 'error' => 'روش پرداخت معتبر نیست.'];
    if (!$m['ok']) return ['ok' => false, 'error' => $m['reason'] ?: 'این روش پرداخت در دسترس نیست.'];
    $snap = ['method' => $key, 'at' => now(), 'total_toman' => $total];
    if ($key === 'card') {
        $snap += ['card_number' => card_number_clean(), 'card_holder' => setting('pay_card_holder'), 'desc' => setting('pay_card_desc')];
        return ['ok' => true, 'key' => 'card', 'title' => 'کارت‌به‌کارت', 'network' => null, 'address' => null, 'crypto' => null, 'rate' => null, 'snapshot' => $snap];
    }
    if ($key === 'remit') {
        $snap += ['link' => setting('pay_remit_link'), 'guide' => setting('pay_remit_guide')];
        return ['ok' => true, 'key' => 'remit', 'title' => 'Remit', 'network' => null, 'address' => null, 'crypto' => null, 'rate' => null, 'snapshot' => $snap];
    }
    $net = null; foreach ($m['networks'] as $n) if ($n['key'] === $nk) $net = $n;
    if (!$net) return ['ok' => false, 'error' => 'شبکه رمزارزی را انتخاب کنید.'];
    $qt = usdt_quote($total);
    if (!$qt['ok']) return ['ok' => false, 'error' => 'سرویس پرداخت رمزارزی موقتاً در دسترس نیست: ' . $qt['error']];
    $snap += ['network_key' => $net['key'], 'coin' => $net['coin'], 'network' => $net['network_name'], 'address' => $net['address'], 'explorer' => $net['explorer_tx_url'], 'warning' => $net['warning'],
        'qr_image' => $net['qr_image'], 'rate_market' => $qt['market'], 'rate_effective' => $qt['effective'], 'markup' => (float)setting('rate_markup', '5000'), 'base_usdt' => $qt['base'], 'fixed_fee' => $qt['fee'], 'final_usdt' => $qt['amount']];
    return ['ok' => true, 'key' => 'usdt', 'title' => $net['coin'] . ' ' . $net['network_name'], 'network' => $net['network_name'], 'address' => $net['address'], 'crypto' => $qt['amount'], 'rate' => $qt['effective'], 'snapshot' => $snap];
}

function txid_valid(string $netKey, string $tx): bool {
    if (str_contains($netKey, 'bep20') || str_contains($netKey, 'erc20')) return (bool)preg_match('/^0x[0-9a-fA-F]{64}$/', $tx);
    if (str_contains($netKey, 'trc20')) return (bool)preg_match('/^[0-9a-fA-F]{64}$/', $tx);
    return (bool)preg_match('/^[A-Za-z0-9]{16,128}$/', $tx);
}
function order_snapshot(array $o): array { $j = json_decode((string)($o['payment_snapshot'] ?? ''), true); return is_array($j) ? $j : []; }
function explorer_url(array $o): ?string {
    $s = order_snapshot($o); $u = (string)($s['explorer'] ?? '');
    if ($u === '' || empty($o['txid']) || !str_contains($u, '{txid}')) return null;
    $url = str_replace('{txid}', rawurlencode((string)$o['txid']), $u);
    return preg_match('#^https://#', $url) ? $url : null;
}
function qr_url_for(string $address, ?string $custom): ?string {
    $f = 'img/qr/' . sha1($address) . '.png';
    if (is_file(ROOT . '/assets/' . $f)) return asset($f);
    return $custom ? upload_url($custom) : null;
}

/** تصویر رسید در پوشه خصوصی storage/receipts (دسترسی مستقیم از وب بسته است). */
function save_receipt(string $field, int $maxBytes): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('بارگذاری رسید ناموفق بود.');
    if ($f['size'] > $maxBytes) throw new RuntimeException('حجم رسید بیش از ' . fa_num((string)round($maxBytes / 1048576)) . ' مگابایت است.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    if (!isset($types[$mime])) throw new RuntimeException('فقط تصویر (JPG/PNG/WEBP) یا PDF مجاز است.');
    if ($mime !== 'application/pdf' && !@getimagesize($f['tmp_name'])) throw new RuntimeException('فایل تصویر معتبر نیست.');
    $dir = ROOT . '/storage/receipts';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('ذخیره رسید ناموفق بود.');
    return 'receipts/' . $name;
}

// ---------- رویدادها و تغییر وضعیت ----------
function order_event(int $orderId, ?string $from, string $to, ?int $actor, ?string $note = null): void {
    try { q('INSERT INTO order_events (order_id, from_status, to_status, actor_id, note, created_at) VALUES (?,?,?,?,?,?)', [$orderId, $from, $to, $actor, $note ? mb_substr($note, 0, 500) : null, now()]); } catch (Throwable $e) {}
}
/** بعد از تغییر وضعیت: اعلان تلگرام (اختیاری) + همگام‌سازی شیت + اجرای صف. */
function order_changed(int $orderId, string $event): void {
    $o = row('SELECT * FROM orders WHERE id = ?', [$orderId]); if (!$o) return;
    try {
        notify_order($event, $o);
        if (setting('gs_enabled') === '1' && $event !== 'created') queue_add('sheets', $orderId, [], true);
        queue_kick();
    } catch (Throwable $e) { @file_put_contents(ROOT . '/storage/logs/error.log', '[' . now() . '] order_changed: ' . $e->getMessage() . "\n", FILE_APPEND); }
}

function order_pay_message(array $o): array {
    return match ($o['status']) {
        'awaiting_review' => ['warn', 'پرداخت ثبت شد و منتظر بررسی است.'],
        'paid' => ['ok', 'پرداخت شما تأیید شد.'],
        'rejected', 'failed' => ['bad', 'پرداخت شما تأیید نشد. در صورت اشتباه بودن با پشتیبانی تماس بگیرید.'],
        'refunded' => ['bad', 'این سفارش مسترد شده و دسترسی محصول غیرفعال است.'],
        'cancelled' => ['bad', 'این سفارش لغو شده است.'],
        default => ['warn', 'پرداخت این سفارش هنوز ثبت نشده است.'],
    };
}
