<?php
declare(strict_types=1);

/* ============================================================
 * Google Cloud (Service Account) + Google Sheets
 * اتصال از طریق JWT → OAuth2 → Sheets API v4 (مستندات رسمی گوگل).
 * فایل JSON فقط در پنل مدیریت ثبت می‌شود و رمزگذاری‌شده در دیتابیس می‌ماند.
 * ============================================================ */

const GOOGLE_TOKEN_URL = 'https://oauth2.googleapis.com/token';
const SHEETS_API = 'https://sheets.googleapis.com/v4/spreadsheets/';
const SHEET_COLS = ['شماره سفارش', 'نام مشتری', 'شماره موبایل', 'ایمیل', 'نام محصول', 'مبلغ سفارش (تومان)', 'روش پرداخت', 'شبکه رمزارزی', 'شناسه تراکنش (TXID)', 'تاریخ سفارش', 'وضعیت سفارش', 'وضعیت پرداخت', 'زمان تأیید مدیر'];

function b64u(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

function gcloud_creds(): ?array {
    $raw = secret_get('gc_json'); if ($raw === '') return null;
    $j = json_decode($raw, true);
    return (is_array($j) && ($j['type'] ?? '') === 'service_account' && !empty($j['client_email']) && !empty($j['private_key'])) ? $j : null;
}
function gcloud_status(): array {
    if (!gcloud_creds()) return ['unconf', 'پیکربندی نشده'];
    return ['ok', 'فایل ثبت شده'];
}
/** @return array{ok:bool,token?:string,error?:string} */
function gcloud_token(bool $fresh = false): array {
    $c = gcloud_creds(); if (!$c) return ['ok' => false, 'error' => 'فایل Google Cloud در پنل ثبت نشده است.'];
    if (!$fresh) { $t = secret_get('gc_token'); if ($t !== '' && str_contains($t, '|')) { [$tok, $exp] = explode('|', $t, 2); if ((int)$exp > time() + 120) return ['ok' => true, 'token' => $tok]; } }
    $now = time();
    $h = b64u((string)json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $cl = b64u((string)json_encode(['iss' => $c['client_email'], 'scope' => 'https://www.googleapis.com/auth/spreadsheets', 'aud' => GOOGLE_TOKEN_URL, 'iat' => $now, 'exp' => $now + 3000]));
    $sig = '';
    $pk = @openssl_pkey_get_private((string)$c['private_key']);
    if (!$pk || !openssl_sign($h . '.' . $cl, $sig, $pk, OPENSSL_ALGO_SHA256)) return ['ok' => false, 'error' => 'کلید خصوصی داخل فایل JSON معتبر نیست.'];
    $r = http_request('POST', GOOGLE_TOKEN_URL, ['Content-Type: application/x-www-form-urlencoded'],
        http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $h . '.' . $cl . '.' . b64u($sig)]), 15);
    if ($r['err'] !== '') return ['ok' => false, 'error' => 'اتصال به گوگل برقرار نشد: ' . $r['err']];
    $j = json_decode($r['body'], true);
    if ($r['code'] !== 200 || empty($j['access_token'])) return ['ok' => false, 'error' => 'گوگل توکن نداد (HTTP ' . $r['code'] . '): ' . mb_substr((string)($j['error_description'] ?? $j['error'] ?? ''), 0, 200)];
    secret_set('gc_token', $j['access_token'] . '|' . ($now + (int)($j['expires_in'] ?? 3000)));
    return ['ok' => true, 'token' => (string)$j['access_token']];
}
/** @return array{ok:bool,data?:array,error?:string,code?:int} */
function gs_api(string $method, string $path, ?array $body = null): array {
    $id = setting('gs_spreadsheet_id'); if ($id === '') return ['ok' => false, 'error' => 'شناسه Google Sheet ثبت نشده است.'];
    $t = gcloud_token(); if (!$t['ok']) return $t;
    $r = http_request($method, SHEETS_API . rawurlencode($id) . $path, ['Authorization: Bearer ' . $t['token'], 'Content-Type: application/json'], $body === null ? null : json_encode($body, JSON_UNESCAPED_UNICODE), 15);
    if ($r['code'] === 401) { gcloud_token(true); } // توکن منقضی؛ دفعه بعد تازه می‌شود
    if ($r['err'] !== '') return ['ok' => false, 'error' => 'اتصال به Google Sheets برقرار نشد: ' . $r['err']];
    $j = json_decode($r['body'], true) ?: [];
    if ($r['code'] < 200 || $r['code'] >= 300) {
        $msg = (string)($j['error']['message'] ?? 'خطای نامشخص');
        if ($r['code'] === 403) $msg .= ' — شیت را با ایمیل سرویس‌اکانت (' . (gcloud_creds()['client_email'] ?? '') . ') به‌عنوان Editor به اشتراک بگذارید و Google Sheets API را در پروژه فعال کنید.';
        if ($r['code'] === 404) $msg .= ' — شناسه شیت درست نیست.';
        return ['ok' => false, 'code' => $r['code'], 'error' => 'Google API ' . $r['code'] . ': ' . mb_substr($msg, 0, 300)];
    }
    return ['ok' => true, 'data' => $j, 'code' => $r['code']];
}
function gs_tab(): array {
    $n = setting('gs_sheet_name');
    if ($n !== '') return ['ok' => true, 'name' => $n];
    $r = gs_api('GET', '?fields=sheets.properties.title'); if (!$r['ok']) return $r;
    $t = $r['data']['sheets'][0]['properties']['title'] ?? '';
    return $t !== '' ? ['ok' => true, 'name' => $t] : ['ok' => false, 'error' => 'هیچ برگه‌ای در شیت پیدا نشد.'];
}
function gs_range(string $tab, string $a1): string { return rawurlencode("'" . str_replace("'", "''", $tab) . "'!" . $a1); }

function pay_status_sheet(string $s): string {
    return ['pending' => 'در انتظار پرداخت', 'awaiting_review' => 'در حال بررسی', 'paid' => 'تأیید شد', 'failed' => 'ناموفق', 'rejected' => 'رد شد', 'cancelled' => 'لغو شد', 'refunded' => 'مسترد شد'][$s] ?? $s;
}
function sheet_row_values(array $o): array {
    $items = implode('، ', array_column(rows('SELECT title FROM order_items WHERE order_id = ? ORDER BY id', [$o['id']]), 'title'));
    return [(string)$o['public_no'], (string)($o['customer_name'] ?? ''), (string)($o['customer_phone'] ?? ''), (string)($o['customer_email'] ?? ''), $items,
        (int)$o['total'], (string)($o['pay_title'] ?: $o['payment_method']), (string)($o['pay_network'] ?? ''), (string)($o['txid'] ?? ''),
        jdate((string)$o['created_at'], true), order_status_label((string)$o['status']), pay_status_sheet((string)$o['status']), $o['approved_at'] ? jdate((string)$o['approved_at'], true) : ''];
}

/** سفارش را در شیت درج/به‌روز می‌کند (هر سفارش فقط یک ردیف). در خطا Exception می‌اندازد تا صف دوباره تلاش کند. */
function sheets_sync_order(int $orderId): void {
    if (setting('gs_enabled') !== '1') throw new RuntimeException('همگام‌سازی Google Sheets غیرفعال است.');
    $o = row('SELECT * FROM orders WHERE id = ?', [$orderId]); if (!$o) return;
    $locked = false;
    try { $locked = (int)val('SELECT GET_LOCK(?, 15)', ['axr_sheets_sync']) === 1; } catch (Throwable $e) {}
    try {
        $tab = gs_tab(); if (!$tab['ok']) throw new RuntimeException($tab['error']);
        $col = gs_api('GET', '/values/' . gs_range($tab['name'], 'A:A')); if (!$col['ok']) throw new RuntimeException($col['error']);
        $vals = $col['data']['values'] ?? []; $rowNo = 0;
        foreach ($vals as $i => $cell) if (($cell[0] ?? '') === $o['public_no']) { $rowNo = $i + 1; break; }
        $line = sheet_row_values($o); $last = 'M';
        if ($rowNo > 0) {
            $r = gs_api('PUT', '/values/' . gs_range($tab['name'], "A{$rowNo}:{$last}{$rowNo}") . '?valueInputOption=RAW', ['values' => [$line]]);
        } else {
            if (!$vals) { $h = gs_api('PUT', '/values/' . gs_range($tab['name'], 'A1:' . $last . '1') . '?valueInputOption=RAW', ['values' => [SHEET_COLS]]); if (!$h['ok']) throw new RuntimeException($h['error']); }
            $r = gs_api('POST', '/values/' . gs_range($tab['name'], 'A:' . $last) . ':append?valueInputOption=RAW&insertDataOption=INSERT_ROWS', ['values' => [$line]]);
        }
        if (!$r['ok']) throw new RuntimeException($r['error']);
        sec_error('gsheets', null); set_setting('gs_last_ok', now());
    } finally {
        if ($locked) { try { q('SELECT RELEASE_LOCK(?)', ['axr_sheets_sync']); } catch (Throwable $e) {} }
    }
}

/** تست اتصال از پنل. @return array{ok:bool,msg:string} */
function sheets_test(): array {
    if (!gcloud_creds()) return ['ok' => false, 'msg' => 'ابتدا فایل Google Cloud را در بخش «تنظیمات Google Cloud» ثبت کنید.'];
    $t = gcloud_token(true); if (!$t['ok']) return ['ok' => false, 'msg' => $t['error']];
    $r = gs_api('GET', '?fields=properties.title,sheets.properties.title'); if (!$r['ok']) return ['ok' => false, 'msg' => $r['error']];
    $titles = implode('، ', array_map(fn($s) => $s['properties']['title'] ?? '', $r['data']['sheets'] ?? []));
    return ['ok' => true, 'msg' => 'اتصال موفق. فایل: «' . ($r['data']['properties']['title'] ?? '') . '» — برگه‌ها: ' . $titles];
}
