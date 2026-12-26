<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
define('ASSET_V', '3');
date_default_timezone_set('Asia/Tehran');
$GLOBALS['CFG'] = is_file(ROOT . '/config/config.php') ? (require ROOT . '/config/config.php') : [];
$GLOBALS['LANG'] = require ROOT . '/lang/fa.php';

function cfg(string $path, $default = null) {
    $v = $GLOBALS['CFG'];
    foreach (explode('.', $path) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}
function t(string $k): string { return $GLOBALS['LANG'][$k] ?? $k; }
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function now(): string { return date('Y-m-d H:i:s'); }

// ---------- URL helpers ----------
define('BASE', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/'));
function url(string $p = '/'): string { return BASE . '/' . ltrim($p, '/'); }
function asset(string $p): string { return BASE . '/assets/' . ltrim($p, '/') . '?v=' . ASSET_V; }
function upload_url(?string $p): string { return $p ? BASE . '/assets/' . ltrim($p, '/') : ''; }
function redirect(string $to, int $code = 302): void { http_response_code($code); header('Location: ' . (preg_match('#^https?://#', $to) ? $to : url($to))); exit; }
function full_url(string $p): string {
    $b = cfg('app_url') ?: (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return rtrim($b, '/') . url($p);
}
function safe_next(?string $n): string {
    if ($n && $n[0] === '/' && !str_starts_with($n, '//') && !str_contains($n, '\\')) return $n;
    return '/dashboard';
}

// ---------- DB ----------
function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $c = cfg('db');
        if (!$c) { header('Location: ' . url('install.php')); exit; }
        $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET NAMES utf8mb4");
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { $r = q($sql, $p)->fetch(PDO::FETCH_NUM); return $r ? $r[0] : null; }

// ---------- Session / CSRF / flash ----------
function start_session(): void {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('axr_sid');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    if (isset($_SESSION['last']) && time() - $_SESSION['last'] > 7200) { $_SESSION = []; session_regenerate_id(true); }
    $_SESSION['last'] = time();
}
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void {
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) abort(419, 'نشست شما منقضی شده است. صفحه را دوباره بارگذاری کنید.');
}
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function keep_old(array $d): void { unset($d['password'], $d['password2'], $d['_csrf']); $_SESSION['old'] = $d; }
function old(string $k, $d = '') { return $_SESSION['old'][$k] ?? $d; }
function clear_old(): void { unset($_SESSION['old']); }

// ---------- Formatting ----------
function fa_num($s): string { return strtr((string)$s, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']); }
function en_num(string $s): string { return strtr($s, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','٬'=>'',',' =>'']); }
function money($n): string { return fa_num(number_format((float)$n)) . ' تومان'; }
function g2j(int $gy, int $gm, int $gd): array {
    $gdm = [0,31,59,90,120,151,181,212,243,273,304,334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $gdm[$gm - 1];
    $jy = -1595 + (33 * intdiv($days, 12053)); $days %= 12053;
    $jy += 4 * intdiv($days, 1461); $days %= 1461;
    if ($days > 365) { $jy += intdiv($days - 1, 365); $days = ($days - 1) % 365; }
    if ($days < 186) { $jm = 1 + intdiv($days, 31); $jd = 1 + ($days % 31); }
    else { $jm = 7 + intdiv($days - 186, 30); $jd = 1 + (($days - 186) % 30); }
    return [$jy, $jm, $jd];
}
function jdate(?string $dt, bool $time = false): string {
    if (!$dt) return '—';
    $ts = strtotime($dt); if (!$ts) return '—';
    [$y, $m, $d] = g2j((int)date('Y', $ts), (int)date('n', $ts), (int)date('j', $ts));
    $s = sprintf('%04d/%02d/%02d', $y, $m, $d);
    if ($time) $s .= ' ' . date('H:i', $ts);
    return fa_num($s);
}
function nl2p(?string $s): string {
    $s = trim((string)$s); if ($s === '') return '';
    $out = '';
    foreach (preg_split('/\R{2,}/', $s) as $p) $out .= '<p>' . nl2br(e($p)) . '</p>';
    return $out;
}
function lines(?string $s): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$s)), fn($x) => $x !== '')); }
function faq_items(?string $s): array {
    $out = [];
    foreach (preg_split('/\R\s*\R/', trim((string)$s)) as $b) {
        $l = lines($b); if (count($l) < 2) continue;
        $out[] = [array_shift($l), implode("\n", $l)];
    }
    return $out;
}

// ---------- Settings ----------
function settings_all(): array {
    if (!isset($GLOBALS['SETTINGS_CACHE'])) { try { $GLOBALS['SETTINGS_CACHE'] = array_column(rows('SELECT `key`, value FROM site_settings'), 'value', 'key'); } catch (Throwable $e) { $GLOBALS['SETTINGS_CACHE'] = []; } }
    return $GLOBALS['SETTINGS_CACHE'];
}
function setting(string $k, string $d = ''): string { $v = settings_all()[$k] ?? ''; return $v !== '' ? (string)$v : $d; }
function set_setting(string $k, string $v): void {
    settings_all();
    q('INSERT INTO site_settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$k, $v]);
    $GLOBALS['SETTINGS_CACHE'][$k] = $v;
}

// ---------- Auth ----------
function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $r = row('SELECT u.*, r.`key` AS role_key, r.title AS role_title FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$_SESSION['uid']]);
        if ($r && (int)$r['status'] === 1) $u = $r; else unset($_SESSION['uid']);
    }
    return $u;
}
function can(string $p): bool {
    static $cache = null;
    $u = user(); if (!$u) return false;
    if ($u['role_key'] === 'owner') return true;
    if ($cache === null) $cache = array_column(rows('SELECT p.`key` FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?', [$u['role_id']]), 'key');
    return in_array($p, $cache, true);
}
function is_staff(): bool { $u = user(); return $u && $u['role_key'] !== 'customer'; }
function require_login(): void {
    if (!user()) { flash('err', 'برای ادامه ابتدا وارد حساب خود شوید.'); redirect('/login?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/dashboard')); }
}
function require_perm(string $p): void { require_login(); if (!can($p)) abort(403, 'شما به این بخش دسترسی ندارید.'); }
function login_user(array $u): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    q('UPDATE users SET last_login_at = ? WHERE id = ?', [now(), $u['id']]);
}
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }
function log_activity(string $action, ?string $entity = null, ?int $id = null, ?string $details = null): void {
    try { q('INSERT INTO activity_logs (user_id, action, entity, entity_id, details, ip, created_at) VALUES (?,?,?,?,?,?,?)', [user()['id'] ?? null, $action, $entity, $id, $details ? mb_substr($details, 0, 500) : null, client_ip(), now()]); } catch (Throwable $e) {}
}

// ---------- Responses / views ----------
function abort(int $code, string $msg = ''): void {
    http_response_code($code);
    $titles = [403 => 'دسترسی غیرمجاز', 404 => 'صفحه پیدا نشد', 419 => 'نشست منقضی شد', 429 => 'تعداد درخواست زیاد است', 500 => 'خطای سرور'];
    render('pages/error', ['code' => $code, 'title' => $titles[$code] ?? 'خطا', 'msg' => $msg ?: ($code === 404 ? 'آدرس واردشده وجود ندارد.' : '')]);
    exit;
}
function render(string $__view, array $__data = [], string $__layout = 'main'): void {
    extract($__data, EXTR_SKIP);
    ob_start();
    require ROOT . '/app/views/' . $__view . '.php';
    $content = ob_get_clean();
    require ROOT . '/app/views/layouts/' . $__layout . '.php';
}
function json_out(array $d, int $code = 200): void { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function logo(string $name, string $class = ''): string {
    $f = ROOT . '/assets/img/' . $name . '.svg';
    $svg = is_file($f) ? file_get_contents($f) : '';
    return '<span class="logo ' . e($class) . '">' . $svg . '</span>';
}

// ---------- Rate limiting ----------
function login_blocked(string $ident): bool {
    $since = date('Y-m-d H:i:s', time() - 900);
    return (int)val('SELECT COUNT(*) FROM login_attempts WHERE attempted_at > ? AND (ip = ? OR identifier = ?)', [$since, client_ip(), $ident]) >= 5;
}
function login_fail(string $ident): void { q('INSERT INTO login_attempts (identifier, ip, attempted_at) VALUES (?,?,?)', [$ident, client_ip(), now()]); }
function login_clear(string $ident): void { q('DELETE FROM login_attempts WHERE identifier = ? OR ip = ?', [$ident, client_ip()]); }
function throttle(string $key, int $seconds): bool {
    $last = $_SESSION['th'][$key] ?? 0;
    if (time() - $last < $seconds) return false;
    $_SESSION['th'][$key] = time(); return true;
}

// ---------- Uploads ----------
function save_upload(string $field, array $types, int $max): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('بارگذاری فایل ناموفق بود.');
    if ($f['size'] > $max) throw new RuntimeException('حجم فایل بیش از حد مجاز است.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($types[$mime])) throw new RuntimeException('نوع فایل مجاز نیست.');
    $dir = ROOT . '/assets/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $types[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('ذخیره فایل ناموفق بود.');
    @chmod($dir . '/' . $name, 0644);
    return 'uploads/' . $name;
}
const IMG_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const VID_TYPES = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];

function send_mail(string $to, string $subject, string $body): bool {
    if (!cfg('mail.enabled')) return false;
    $from = cfg('mail.from', 'no-reply@localhost');
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, "From: $from\r\nContent-Type: text/plain; charset=UTF-8");
}

set_exception_handler(function (Throwable $ex) {
    @file_put_contents(ROOT . '/storage/logs/error.log', '[' . now() . '] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine() . "\n", FILE_APPEND);
    http_response_code(500);
    if (cfg('debug')) { echo '<pre dir="ltr">' . e((string)$ex) . '</pre>'; exit; }
    try { render('pages/error', ['code' => 500, 'title' => 'خطای سرور', 'msg' => 'مشکلی پیش آمد. لطفاً دوباره تلاش کنید.']); } catch (Throwable $e2) { echo 'Server error'; }
    exit;
});
