<?php
declare(strict_types=1);

/* ============================================================
 * پیامک و OTP
 * درایور Sahar SMS (SendVerify) و درایور عمومی پنل.
 * ============================================================ */

const SAHAR_ENDPOINT = 'https://www.saharsms.com/api/{api_key}/json/SendVerify';
const SAHAR_TEMPLATE = '34720';

function sms_provider(): string {
    $p = setting('sms_provider');
    if ($p !== '') return $p;
    $u = setting('sms_endpoint');
    return ($u === '' || stripos($u, 'saharsms.com') !== false) ? 'sahar' : 'generic';
}
function sms_endpoint(): string { return setting('sms_endpoint', sms_provider() === 'sahar' ? SAHAR_ENDPOINT : ''); }
function sms_template(): string { return trim(setting('sms_template', sms_provider() === 'sahar' ? SAHAR_TEMPLATE : '')); }
function sms_configured(): bool { return sms_endpoint() !== '' && secret_has('sms_api_key') && sms_template() !== ''; }
function otp_active(): bool { return setting('sms_enabled') === '1' && sms_configured(); }
/** @return array{0:string,1:string} [کد, برچسب] */
function sms_status(): array {
    if (!sms_configured()) return ['unconf', 'پیکربندی نشده'];
    if (setting('sms_enabled') !== '1') return ['off', 'غیرفعال'];
    return ['ok', 'فعال'];
}
function otp_len(): int { return max(4, min(8, (int)setting('otp_length', '6'))); }
function otp_ttl(): int { return max(60, min(900, (int)setting('otp_ttl', '120'))); }
function otp_resend_gap(): int { return max(30, min(900, (int)setting('otp_resend', '120'))); }

/** شماره را به 09xxxxxxxxx نرمال می‌کند؛ نامعتبر = رشته خالی. */
function phone_clean(string $p): string {
    $p = preg_replace('/[\s\-()]/', '', en_num(trim($p)));
    if (preg_match('/^(?:\+98|0098|98)(9\d{9})$/', $p, $m)) return '0' . $m[1];
    if (preg_match('/^0?(9\d{9})$/', $p, $m)) return '0' . $m[1];
    return '';
}

/** لاگ امن: کلید و کد پیش از نوشتن حذف و شماره ماسک می‌شود. */
function sms_log(string $line): void {
    $dir = ROOT . '/storage/logs';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    @file_put_contents($dir . '/sms.log', '[' . now() . '] ' . preg_replace('/\s+/', ' ', $line) . "\n", FILE_APPEND | LOCK_EX);
}

/** ارسال کد تأیید. @return array{ok:bool,error?:string,info?:string} */
function sms_send_code(string $phone, string $code): array {
    $phone = phone_clean($phone);
    if ($phone === '') return ['ok' => false, 'error' => 'شماره موبایل نامعتبر است.'];
    if (!sms_configured()) return ['ok' => false, 'error' => 'سرویس پیامک پیکربندی نشده است.'];
    $key = preg_replace('/[\s\x{200B}-\x{200F}\x{FEFF}]+/u', '', secret_get('sms_api_key'));
    if ($key === '') return ['ok' => false, 'error' => 'کلید API خوانده نشد؛ آن را دوباره وارد و ذخیره کنید.'];
    $sahar = sms_provider() === 'sahar';
    $msgTpl = setting('sms_message', 'AXR MONEY: کد تأیید شما %token% است.');
    $vals = ['{api_key}' => $key, '{template}' => sms_template(), '{sender}' => setting('sms_sender'), '{mobile}' => $phone,
        '{mobile_intl}' => '98' . substr($phone, 1), '{token}' => $code, '{message}' => str_replace('%token%', $code, $msgTpl)];
    $enc = fn(callable $f) => array_map($f, $vals);
    $method = strtoupper(setting('sms_method', 'POST')) === 'GET' ? 'GET' : 'POST';
    $form = setting('sms_format', 'json') === 'form';
    $url = strtr(trim(sms_endpoint()), $enc('rawurlencode'));

    // هدرهای دلخواه؛ Content-Type تکراری ساخته نمی‌شود
    $headers = []; $hasType = false;
    foreach (preg_split('/\R/', setting('sms_headers')) as $l) {
        $l = trim(strtr($l, $vals));
        if ($l === '' || !str_contains($l, ':')) continue;
        $name = strtolower(trim(strstr($l, ':', true)));
        if ($name === 'content-type') { if ($method === 'GET' || $sahar || $hasType) continue; $hasType = true; }
        $headers[] = $l;
    }

    $body = null;
    if ($sahar) {
        $params = ['receptor' => $phone, 'template' => sms_template(), 'token' => $code];
        $url = strtok($url, '?');
        if ($method === 'GET') $url .= '?' . http_build_query($params);
        else $body = $form ? http_build_query($params) : (string)json_encode($params, JSON_UNESCAPED_UNICODE);
    } elseif ($method === 'POST') {
        $body = strtr(setting('sms_body'), $enc($form ? 'rawurlencode' : fn($v) => substr((string)json_encode($v, JSON_UNESCAPED_UNICODE), 1, -1)));
    }
    if ($method === 'POST' && !$hasType) $headers[] = 'Content-Type: ' . ($form ? 'application/x-www-form-urlencoded' : 'application/json');
    if (!preg_grep('/^accept\s*:/i', $headers)) $headers[] = 'Accept: application/json';

    $r = http_request($method, $url, $headers, $body, 12);

    $j = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', trim($r['body'])), true);
    $j = is_array($j) ? $j : null;
    $status = $j['status'] ?? $j['return']['status'] ?? null;
    $note = (string)(is_string($j['message'] ?? null) ? $j['message'] : (is_string($j['return']['message'] ?? null) ? $j['return']['message'] : ''));
    $http = $r['code'] >= 200 && $r['code'] < 300;
    if ($r['err'] !== '') $ok = false;
    elseif ($sahar) $ok = $http && $j !== null && ($status !== null ? (int)$status === 200 : !empty($j['entries']));
    else {
        $match = trim(setting('sms_success_match'));
        $ok = $http && ($match !== '' ? str_contains($r['body'], $match) : !(is_numeric($status) && (int)$status >= 400));
    }

    $secrets = [$key, $code];
    $snippet = $r['err'] !== '' ? $r['err'] : mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($r['body']))), 0, 200);
    $detail = 'HTTP ' . $r['code'] . ($status !== null && is_scalar($status) ? ' | status ' . $status : '') . ($note !== '' ? ' | ' . $note : '');
    sms_log(($ok ? 'OK ' : 'FAIL ') . sms_provider() . ' ' . $method . ($method === 'POST' ? ($form ? '/form' : '/json') : '')
        . ' to=' . substr($phone, 0, 4) . '***' . substr($phone, -4) . ' template=' . sms_template()
        . ' keylen=' . strlen($key) . ' ' . scrub($detail . ' | ' . $snippet, [...$secrets, $phone, substr($phone, 1)]));
    if ($ok) return ['ok' => true, 'info' => scrub($detail, $secrets)];
    return ['ok' => false, 'error' => scrub('ارسال پذیرفته نشد: ' . $detail . ' | پاسخ: ' . ($snippet !== '' ? $snippet : 'خالی'), $secrets)];
}

function otp_hash(string $phone, string $purpose, string $code): string {
    return hash_hmac('sha256', $phone . '|' . $purpose . '|' . $code, (string)cfg('secret', ''));
}

/** درخواست کد. @return array{ok:bool,error?:string,wait?:int} */
function otp_request(string $phone, string $purpose): array {
    if (!otp_active()) return ['ok' => false, 'error' => 'سرویس تأیید پیامکی در حال حاضر فعال نیست.'];
    $ip = client_ip(); $hour = date('Y-m-d H:i:s', time() - 3600);
    if ((int)val('SELECT COUNT(*) FROM otp_codes WHERE ip = ? AND created_at > ?', [$ip, $hour]) >= max(1, (int)setting('otp_ip_hourly', '10')))
        return ['ok' => false, 'error' => 'تعداد درخواست کد از این شبکه زیاد است. بعداً تلاش کنید.'];
    if ((int)val('SELECT COUNT(*) FROM otp_codes WHERE phone = ? AND created_at > ?', [$phone, $hour]) >= max(1, (int)setting('otp_phone_hourly', '5')))
        return ['ok' => false, 'error' => 'تعداد درخواست کد برای این شماره زیاد است. بعداً تلاش کنید.'];
    $last = val('SELECT created_at FROM otp_codes WHERE phone = ? ORDER BY id DESC LIMIT 1', [$phone]);
    if ($last) { $wait = otp_resend_gap() - (time() - strtotime((string)$last)); if ($wait > 0) return ['ok' => false, 'wait' => $wait, 'error' => 'برای ارسال مجدد کد ' . fa_num($wait) . ' ثانیه صبر کنید.']; }
    if (!throttle('otp_send', 10)) return ['ok' => false, 'error' => 'چند ثانیه صبر کنید و دوباره تلاش کنید.'];
    $len = otp_len(); $code = (string)random_int(10 ** ($len - 1), 10 ** $len - 1);
    // کد جدید تا پیش از موفقیت ارسال غیرفعال (used=1) است و کد قبلی دست نمی‌خورد
    q('INSERT INTO otp_codes (phone, purpose, code_hash, used, ip, created_at, expires_at) VALUES (?,?,?,1,?,?,?)', [$phone, $purpose, otp_hash($phone, $purpose, $code), $ip, now(), date('Y-m-d H:i:s', time() + otp_ttl())]);
    $id = (int)db()->lastInsertId();
    try { $r = sms_send_code($phone, $code); }
    catch (Throwable $e) { $r = ['ok' => false, 'error' => scrub($e->getMessage(), [$code])]; }
    if (!$r['ok']) {
        q('DELETE FROM otp_codes WHERE id = ?', [$id]);
        sec_error('sms', $r['error'] ?? 'خطای نامشخص');
        return ['ok' => false, 'error' => 'ارسال پیامک ناموفق بود. چند دقیقه بعد دوباره تلاش کنید.'];
    }
    q('UPDATE otp_codes SET used = 1 WHERE phone = ? AND id <> ?', [$phone, $id]);
    q('UPDATE otp_codes SET used = 0 WHERE id = ?', [$id]);
    set_setting('sms_last_ok', now());
    return ['ok' => true];
}

/** بررسی کد (یک‌بارمصرف، با محدودیت تلاش). @return array{ok:bool,error?:string} */
function otp_check(string $phone, string $purpose, string $code): array {
    $code = preg_replace('/\D/', '', en_num(trim($code)));
    $row = row('SELECT * FROM otp_codes WHERE phone = ? AND purpose = ? AND used = 0 ORDER BY id DESC LIMIT 1', [$phone, $purpose]);
    if (!$row) return ['ok' => false, 'error' => 'کدی برای این شماره فعال نیست. کد جدید بگیرید.'];
    if (strtotime((string)$row['expires_at']) < time()) { q('UPDATE otp_codes SET used = 1 WHERE id = ?', [$row['id']]); return ['ok' => false, 'error' => 'مهلت کد تمام شده است. کد جدید بگیرید.']; }
    if ((int)$row['attempts'] >= max(1, (int)setting('otp_max_attempts', '5'))) { q('UPDATE otp_codes SET used = 1 WHERE id = ?', [$row['id']]); return ['ok' => false, 'error' => 'تعداد تلاش اشتباه بیش از حد مجاز بود. کد جدید بگیرید.']; }
    if (!hash_equals((string)$row['code_hash'], otp_hash($phone, $purpose, $code))) {
        q('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?', [$row['id']]);
        return ['ok' => false, 'error' => 'کد واردشده درست نیست.'];
    }
    // مصرف اتمیک؛ اگر همزمان دو درخواست آمد فقط یکی موفق می‌شود
    $u = q('UPDATE otp_codes SET used = 1 WHERE id = ? AND used = 0', [$row['id']]);
    if ($u->rowCount() !== 1) return ['ok' => false, 'error' => 'این کد قبلاً استفاده شده است.'];
    return ['ok' => true];
}
