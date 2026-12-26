<?php
declare(strict_types=1);
// نصب‌کننده AXR MONEY — پس از نصب موفق، خودش را حذف می‌کند (اگر نشد، دستی حذفش کنید).
session_start();
$root = __DIR__; $cfgFile = $root . '/config/config.php';
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$msg = ''; $done = false;
if (is_file($cfgFile)) { http_response_code(403); exit('<meta charset="utf-8"><p dir="rtl">سایت قبلاً نصب شده است. فایل install.php را از هاست حذف کنید.</p>'); }
if (empty($_SESSION['t'])) $_SESSION['t'] = bin2hex(random_bytes(16));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['t'], (string)($_POST['t'] ?? ''))) throw new RuntimeException('نشست نامعتبر است. صفحه را تازه کنید.');
        $db = ['host' => trim($_POST['host'] ?? ''), 'name' => trim($_POST['name'] ?? ''), 'user' => trim($_POST['user'] ?? ''), 'pass' => (string)($_POST['pass'] ?? '')];
        $on = trim($_POST['owner_name'] ?? ''); $oe = strtolower(trim($_POST['owner_email'] ?? '')); $op = (string)($_POST['owner_pass'] ?? '');
        if (!$db['host'] || !$db['name'] || !$db['user']) throw new RuntimeException('اطلاعات دیتابیس را کامل وارد کنید.');
        if (mb_strlen($on) < 2 || !filter_var($oe, FILTER_VALIDATE_EMAIL) || strlen($op) < 10) throw new RuntimeException('نام، ایمیل معتبر و رمز حداقل ۱۰ نویسه برای مدیر اصلی لازم است.');
        $pdo = new PDO("mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4", $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        require $root . '/app/upgrade.php'; run_schema($pdo, $root);
        $rid = (int)$pdo->query("SELECT id FROM roles WHERE `key` = 'owner'")->fetchColumn();
        $st = $pdo->prepare('INSERT INTO users (name, email, password_hash, role_id, status, created_at) VALUES (?,?,?,?,1,?)');
        $st->execute([$on, $oe, password_hash($op, PASSWORD_DEFAULT), $rid, date('Y-m-d H:i:s')]);
        $cfg = ['db' => $db, 'app_url' => trim($_POST['app_url'] ?? ''), 'debug' => false, 'secret' => bin2hex(random_bytes(24)),
            'payment' => ['zibal' => ['enabled' => false, 'merchant' => ''], 'zarinpal' => ['enabled' => false, 'merchant_id' => '']], 'mail' => ['enabled' => false, 'from' => '']];
        if (!is_dir($root . '/config')) mkdir($root . '/config', 0755, true);
        if (file_put_contents($cfgFile, "<?php\nreturn " . var_export($cfg, true) . ";\n") === false) throw new RuntimeException('نوشتن config/config.php ممکن نشد. دسترسی پوشه را بررسی کنید.');
        @unlink(__FILE__); $done = true;
    } catch (Throwable $e) { $msg = $e instanceof PDOException ? 'خطای دیتابیس: ' . $e->getMessage() : $e->getMessage(); }
}
?><!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>نصب AXR MONEY</title>
<style>body{font-family:Tahoma,system-ui,sans-serif;background:#f6f6f7;margin:0;padding:24px;color:#0a0a0a}.c{max-width:520px;margin:auto;background:#fff;border-radius:18px;padding:28px;box-shadow:0 8px 30px rgba(0,0,0,.07)}label{display:block;margin:12px 0 4px;font-size:14px}input{width:100%;box-sizing:border-box;padding:11px 12px;border:1px solid #d6d6da;border-radius:10px;font:inherit}button{margin-top:18px;padding:12px 22px;border:0;border-radius:999px;background:#0a0a0a;color:#fff;font:inherit;cursor:pointer}.e{background:#fde8e8;color:#8a1111;padding:10px 12px;border-radius:10px;margin:12px 0}.o{background:#e6f7ea;padding:12px;border-radius:10px}h1{margin-top:0}small{color:#666}</style>
<div class="c"><h1>نصب AXR MONEY</h1>
<?php if ($done): ?><div class="o">نصب انجام شد. <a href="./">ورود به سایت</a> — سپس با ایمیل مدیر اصلی از <a href="login">صفحه ورود</a> وارد شوید.<br><small>اگر install.php هنوز روی هاست هست، آن را دستی حذف کنید.</small></div>
<?php else: ?><?php if ($msg): ?><div class="e"><?= h($msg) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="t" value="<?= h($_SESSION['t']) ?>">
<h3>اتصال دیتابیس (از پنل InfinityFree → MySQL Databases)</h3>
<label>MySQL Hostname<input name="host" required dir="ltr" value="<?= h($_POST['host'] ?? '') ?>"></label>
<label>نام دیتابیس<input name="name" required dir="ltr" value="<?= h($_POST['name'] ?? '') ?>"></label>
<label>نام کاربری<input name="user" required dir="ltr" value="<?= h($_POST['user'] ?? '') ?>"></label>
<label>رمز دیتابیس<input name="pass" type="password" dir="ltr"></label>
<label>آدرس سایت (اختیاری، مثل https://axre.ir)<input name="app_url" dir="ltr" value="<?= h($_POST['app_url'] ?? '') ?>"></label>
<h3>حساب مدیر اصلی (Owner)</h3>
<label>نام<input name="owner_name" required value="<?= h($_POST['owner_name'] ?? '') ?>"></label>
<label>ایمیل<input name="owner_email" type="email" required dir="ltr" value="<?= h($_POST['owner_email'] ?? '') ?>"></label>
<label>رمز عبور (حداقل ۱۰ نویسه)<input name="owner_pass" type="password" required minlength="10"></label>
<button>نصب</button></form><?php endif; ?></div></html>
