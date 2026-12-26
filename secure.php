<?php
declare(strict_types=1);

/* ============================================================
 * ابزارهای امنیتی و زیرساختی: رمزگذاری رازها، کلاینت HTTP، صف کار
 * ============================================================ */

// ---------- رازها (رمزگذاری‌شده در دیتابیس، AES-256-GCM) ----------
function secret_key(): string {
    $s = (string)cfg('secret', '');
    if ($s === '') throw new RuntimeException('مقدار secret در config/config.php خالی است.');
    return hash('sha256', 'axr-secret-v1|' . $s, true);
}
function secret_encrypt(string $plain): string {
    $iv = random_bytes(12); $tag = '';
    $c = openssl_encrypt($plain, 'aes-256-gcm', secret_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($c === false) throw new RuntimeException('رمزگذاری ممکن نشد (OpenSSL).');
    return 'enc1:' . base64_encode($iv . $tag . $c);
}
function secret_decrypt(string $v): ?string {
    if (strncmp($v, 'enc1:', 5) !== 0) return null;
    $raw = base64_decode(substr($v, 5), true);
    if ($raw === false || strlen($raw) < 29) return null;
    $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', secret_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $p === false ? null : $p;
}
function secret_set(string $k, string $plain): void { set_setting($k, $plain === '' ? '' : secret_encrypt($plain)); }
function secret_get(string $k): string {
    $v = setting($k); if ($v === '') return '';
    try { return secret_decrypt($v) ?? ''; } catch (Throwable $e) { return ''; }
}
function secret_has(string $k): bool { return setting($k) !== ''; }
/** نمایش ماسک‌شده؛ مقدار کامل هرگز به مرورگر برنگردانده می‌شود. */
function secret_mask(string $k): string { return secret_has($k) ? '•••••••• (ذخیره شده)' : ''; }

// ---------- کلاینت HTTP ----------
/** @return array{code:int,body:string,err:string} */
function http_request(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 12): array {
    if (!preg_match('#^https?://#i', $url)) return ['code' => 0, 'body' => '', 'err' => 'آدرس نامعتبر است.'];
    $method = strtoupper($method);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $o = [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => array_merge($headers, ['Expect:']), CURLOPT_ENCODING => '', CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_USERAGENT => 'AXR-MONEY/3.0'];
        if ($body !== null) $o[CURLOPT_POSTFIELDS] = $body;
        curl_setopt_array($ch, $o);
        $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
        return ['code' => $code, 'body' => $res === false ? '' : (string)$res, 'err' => $res === false ? ($err ?: 'ارتباط برقرار نشد.') : ''];
    }
    if (!ini_get('allow_url_fopen')) return ['code' => 0, 'body' => '', 'err' => 'روی این هاست cURL و allow_url_fopen هر دو غیرفعال‌اند.'];
    $ctx = stream_context_create(['http' => ['method' => $method, 'header' => implode("\r\n", $headers), 'content' => $body ?? '', 'timeout' => $timeout, 'ignore_errors' => true, 'follow_location' => 0]]);
    $res = @file_get_contents($url, false, $ctx);
    $code = 0; foreach (($http_response_header ?? []) as $h) if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) $code = (int)$m[1];
    return ['code' => $code, 'body' => $res === false ? '' : (string)$res, 'err' => $res === false ? 'ارتباط برقرار نشد.' : ''];
}
/** پیام خطا را از اطلاعات حساس پاک می‌کند. */
function scrub(string $msg, array $secrets): string {
    foreach ($secrets as $s) { $s = (string)$s; if (strlen($s) >= 4) $msg = str_replace([$s, rawurlencode($s)], '***', $msg); }
    return mb_substr($msg, 0, 400);
}

// ---------- خطاهای هر بخش ----------
function sec_error(string $sec, ?string $msg): void { set_setting('sec_err_' . $sec, $msg === null ? '' : (now() . ' — ' . mb_substr($msg, 0, 300))); }
function sec_touch(string $sec): void { set_setting('sec_upd_' . $sec, now()); }

// ---------- صف کار (همگام‌سازی گوگل‌شیت و اعلان تلگرام) ----------
const QUEUE_MAX_ATTEMPTS = 8;

function queue_add(string $kind, ?int $orderId, array $payload = [], bool $dedupe = false): void {
    try {
        if ($dedupe && $orderId !== null && val("SELECT 1 FROM sync_queue WHERE kind = ? AND order_id = ? AND status = 'pending'", [$kind, $orderId])) return;
        q('INSERT INTO sync_queue (kind, order_id, payload, status, attempts, next_attempt_at, created_at) VALUES (?,?,?,?,0,?,?)',
            [$kind, $orderId, $payload ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null, 'pending', now(), now()]);
    } catch (Throwable $e) { @file_put_contents(ROOT . '/storage/logs/error.log', '[' . now() . '] queue_add: ' . $e->getMessage() . "\n", FILE_APPEND); }
}
function backoff_seconds(int $attempts): int { return min(3600, 60 * (2 ** max(0, $attempts - 1))); }

/** کارهای سررسیدشده را اجرا می‌کند. @return array{done:int,failed:int,retry:int} */
function queue_process(int $limit = 5): array {
    $st = ['done' => 0, 'failed' => 0, 'retry' => 0];
    try {
        q("UPDATE sync_queue SET status = 'pending' WHERE status = 'running' AND locked_at < ?", [date('Y-m-d H:i:s', time() - 300)]);
        $jobs = rows("SELECT * FROM sync_queue WHERE status = 'pending' AND next_attempt_at <= ? ORDER BY id LIMIT " . (int)$limit, [now()]);
    } catch (Throwable $e) { return $st; }
    foreach ($jobs as $j) {
        $claim = q("UPDATE sync_queue SET status = 'running', locked_at = ? WHERE id = ? AND status = 'pending'", [now(), $j['id']]);
        if ($claim->rowCount() !== 1) continue; // کس دیگری برداشته
        try {
            $payload = $j['payload'] ? (json_decode((string)$j['payload'], true) ?: []) : [];
            if ($j['kind'] === 'sheets') sheets_sync_order((int)$j['order_id']);
            elseif ($j['kind'] === 'telegram') { $r = tg_send((string)($payload['text'] ?? '')); if (!$r['ok']) throw new RuntimeException($r['error']); }
            else throw new RuntimeException('نوع کار ناشناخته');
            q("UPDATE sync_queue SET status = 'done', done_at = ?, last_error = NULL WHERE id = ?", [now(), $j['id']]); $st['done']++;
        } catch (Throwable $e) {
            $att = (int)$j['attempts'] + 1; $msg = mb_substr($e->getMessage(), 0, 480);
            if ($att >= QUEUE_MAX_ATTEMPTS) {
                q("UPDATE sync_queue SET status = 'failed', attempts = ?, last_error = ? WHERE id = ?", [$att, $msg, $j['id']]); $st['failed']++;
                if ($j['kind'] === 'sheets') {
                    sec_error('gsheets', $msg);
                    $no = $j['order_id'] ? (string)val('SELECT public_no FROM orders WHERE id = ?', [$j['order_id']]) : '';
                    notify_text("⚠️ خطای همگام‌سازی Google Sheets\nسفارش: " . ($no ?: '—') . "\nپس از " . QUEUE_MAX_ATTEMPTS . " تلاش ناموفق ماند. جزئیات در پنل مدیریت › تنظیمات سیستم.");
                }
            } else {
                q("UPDATE sync_queue SET status = 'pending', attempts = ?, last_error = ?, next_attempt_at = ? WHERE id = ?", [$att, $msg, date('Y-m-d H:i:s', time() + backoff_seconds($att)), $j['id']]); $st['retry']++;
            }
        }
    }
    return $st;
}
/** پس از ارسال پاسخ به کاربر، صف را اجرا می‌کند تا کاربر منتظر سرویس‌های بیرونی نماند. */
function queue_kick(): void {
    static $reg = false; if ($reg) return; $reg = true;
    register_shutdown_function(function () {
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        try { queue_process(4); } catch (Throwable $e) {}
    });
}
