<?php
declare(strict_types=1);

/* ============================================================
 * اعلان تلگرام (ماژول مستقل، اختیاری) + پیام‌های رویداد سفارش
 * مسیر اصلی اعلان کاربر: Google Sheets → IFTTT (همان جریان فعلی). این ماژول فقط مکمل است.
 * هیچ اطلاعات محرمانه‌ای (رمز، توکن، کلید، TXID کامل، رسید) در پیام تلگرام قرار نمی‌گیرد.
 * ============================================================ */

function tg_configured(): bool { return secret_has('tg_token') && setting('tg_chat_id') !== ''; }
function tg_status(): array {
    if (!tg_configured()) return ['unconf', 'پیکربندی نشده'];
    return setting('tg_enabled') === '1' ? ['ok', 'فعال'] : ['off', 'غیرفعال'];
}
/** @return array{ok:bool,error?:string} */
function tg_send(string $text): array {
    if (!tg_configured()) return ['ok' => false, 'error' => 'ربات تلگرام پیکربندی نشده است.'];
    $tok = secret_get('tg_token');
    $r = http_request('POST', 'https://api.telegram.org/bot' . $tok . '/sendMessage', ['Content-Type: application/json'],
        (string)json_encode(['chat_id' => setting('tg_chat_id'), 'text' => mb_substr($text, 0, 3500), 'disable_web_page_preview' => true], JSON_UNESCAPED_UNICODE), 12);
    if ($r['err'] !== '') return ['ok' => false, 'error' => scrub('اتصال به تلگرام برقرار نشد: ' . $r['err'], [$tok])];
    $j = json_decode($r['body'], true);
    if ($r['code'] !== 200 || empty($j['ok'])) return ['ok' => false, 'error' => scrub('تلگرام پیام را نپذیرفت (HTTP ' . $r['code'] . '): ' . (string)($j['description'] ?? ''), [$tok])];
    return ['ok' => true];
}
/** پیام را در صف اعلان می‌گذارد (اگر اعلان مستقیم فعال باشد). */
function notify_text(string $text): void {
    if (setting('tg_enabled') !== '1' || !tg_configured()) return;
    queue_add('telegram', null, ['text' => $text]);
}
function admin_order_link(array $o): string { return full_url('/admin/orders/' . $o['id']); }

function notify_order(string $event, array $o): void {
    $titles = ['created' => '🆕 سفارش جدید AXRE', 'submitted' => '💳 پرداخت جدید در انتظار تأیید', 'approved' => '✅ پرداخت تأییدشده', 'rejected' => '❌ پرداخت ردشده'];
    if (!isset($titles[$event])) return;
    $items = implode('، ', array_column(rows('SELECT title FROM order_items WHERE order_id = ?', [$o['id']]), 'title'));
    $status = ['created' => 'در انتظار پرداخت', 'submitted' => 'در انتظار تأیید', 'approved' => 'پرداخت‌شده', 'rejected' => 'ردشده'][$event];
    $amount = money($o['total']) . ($o['crypto_amount'] !== null && $o['crypto_amount'] !== '' ? ' (' . $o['crypto_amount'] . ' USDT)' : '');
    $txt = $titles[$event] . "\n\nشماره سفارش: " . $o['public_no'] . "\nنام مشتری: " . ($o['customer_name'] ?? '') . "\nشماره موبایل: " . ($o['customer_phone'] ?? '')
        . "\nمحصول: " . $items . "\nمبلغ: " . $amount . "\nروش پرداخت: " . ($o['pay_title'] ?: $o['payment_method']) . "\nوضعیت: " . $status
        . "\n\nلینک مشاهده سفارش در پنل مدیریت: " . admin_order_link($o);
    notify_text($txt);
}
