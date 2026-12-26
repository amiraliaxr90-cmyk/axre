<?php
declare(strict_types=1);
/** نصب/ارتقای دیتابیس. چندبار اجرا کردنش بی‌خطر است. */
function split_sql(string $sql): array { return array_values(array_filter(array_map('trim', preg_split('/;\s*[\r\n]+/', $sql)), fn($s) => $s !== '')); }
function run_schema(PDO $pdo, string $root): array {
    $log = [];
    $pdo->exec('SET NAMES utf8mb4');
    foreach (split_sql((string)file_get_contents($root . '/database/schema.sql')) as $s) $pdo->exec($s);
    $log[] = 'جدول‌ها بررسی/ساخته شدند.';
    // ستون‌های جدید برای دیتابیس‌های نسخه قبل
    $adds = [
        'reviews' => ['user_id' => 'INT UNSIGNED NULL', 'product_id' => 'INT UNSIGNED NULL', 'order_id' => 'INT UNSIGNED NULL', 'rating' => 'TINYINT UNSIGNED NULL', 'verified' => 'TINYINT NOT NULL DEFAULT 0'],
        'users' => ['phone_verified' => 'TINYINT NOT NULL DEFAULT 0', 'signup_mode' => "VARCHAR(12) NULL"],
        'orders' => ['customer_name' => 'VARCHAR(120) NULL', 'customer_phone' => 'VARCHAR(32) NULL', 'customer_email' => 'VARCHAR(190) NULL',
            'pay_title' => 'VARCHAR(120) NULL', 'pay_network' => 'VARCHAR(80) NULL', 'pay_address' => 'VARCHAR(160) NULL',
            'crypto_amount' => 'DECIMAL(18,2) NULL', 'usdt_rate' => 'DECIMAL(14,2) NULL', 'txid' => 'VARCHAR(160) NULL', 'remit_ref' => 'VARCHAR(120) NULL',
            'receipt_path' => 'VARCHAR(255) NULL', 'customer_note' => 'VARCHAR(1000) NULL', 'admin_note' => 'VARCHAR(1000) NULL',
            'access_status' => "VARCHAR(12) NOT NULL DEFAULT 'none'", 'approved_by' => 'INT UNSIGNED NULL', 'approved_at' => 'DATETIME NULL',
            'submitted_at' => 'DATETIME NULL', 'wallet_used' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0', 'payment_snapshot' => 'TEXT NULL'],
    ];
    foreach ($adds as $t => $cols) foreach ($cols as $c => $def) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'); $st->execute([$t, $c]);
        if (!(int)$st->fetchColumn()) { $pdo->exec("ALTER TABLE `$t` ADD COLUMN `$c` $def"); $log[] = "ستون $t.$c اضافه شد."; }
    }
    // ایمیل اختیاری شود (ثبت‌نام فقط با موبایل)
    $st = $pdo->query("SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'email'");
    if ($st->fetchColumn() === 'NO') { $pdo->exec('ALTER TABLE users MODIFY email VARCHAR(190) NULL'); $log[] = 'ایمیل کاربران اختیاری شد.'; }
    // وضعیت‌های جدید سفارش: ردشده و مستردشده
    $st = $pdo->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'status'");
    if (strpos((string)$st->fetchColumn(), 'rejected') === false) { $pdo->exec("ALTER TABLE orders MODIFY status ENUM('pending','awaiting_review','paid','cancelled','failed','rejected','refunded') NOT NULL DEFAULT 'pending'"); $log[] = 'وضعیت‌های «ردشده» و «مستردشده» به سفارش‌ها اضافه شد.'; }
    // نرمال‌سازی شماره‌های قدیمی به قالب 09xxxxxxxxx (فقط اگر تداخلی پیش نیاید)
    foreach ($pdo->query("SELECT id, phone FROM users WHERE phone IS NOT NULL AND phone <> ''")->fetchAll(PDO::FETCH_ASSOC) as $u) {
        $p = preg_replace('/[\s\-()]/', '', strtr((string)$u['phone'], ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']));
        $n = preg_match('/^(?:\+98|0098|98)(9\d{9})$/', $p, $m) || preg_match('/^0?(9\d{9})$/', $p, $m) ? '0' . $m[1] : '';
        if ($n === '' || $n === $u['phone']) continue;
        $c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE phone = ? AND id <> ?'); $c->execute([$n, $u['id']]);
        if (!(int)$c->fetchColumn()) $pdo->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([$n, $u['id']]);
    }
    // شماره موبایل یکتا (NULL مجاز است)
    $st = $pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'uq_users_phone'");
    if (!(int)$st->fetchColumn()) {
        $dup = (int)$pdo->query("SELECT COUNT(*) FROM (SELECT phone FROM users WHERE phone IS NOT NULL AND phone <> '' GROUP BY phone HAVING COUNT(*) > 1) t")->fetchColumn();
        if ($dup === 0) { try { $pdo->exec("UPDATE users SET phone = NULL WHERE phone = ''"); $pdo->exec('ALTER TABLE users ADD UNIQUE KEY uq_users_phone (phone)'); $log[] = 'یکتایی شماره موبایل فعال شد.'; } catch (Throwable $e) { $log[] = 'یکتایی موبایل فعال نشد: ' . $e->getMessage(); } }
        else $log[] = 'هشدار: شماره موبایل تکراری در دیتابیس هست؛ یکتایی فعال نشد. تکراری‌ها را اصلاح و ارتقا را دوباره اجرا کنید.';
    }
    // سفارش‌های قدیمی: اطلاعات مشتری را از حساب کاربر پر کن (فقط جاهای خالی)
    $pdo->exec("UPDATE orders o JOIN users u ON u.id = o.user_id SET o.customer_name = u.name, o.customer_phone = u.phone, o.customer_email = u.email WHERE o.customer_name IS NULL");
    $pdo->exec("UPDATE orders SET access_status = 'active' WHERE status = 'paid' AND access_status = 'none'");
    $st = $pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reviews' AND INDEX_NAME = 'uq_rev_user_prod'");
    if (!(int)$st->fetchColumn()) { try { $pdo->exec('ALTER TABLE reviews ADD UNIQUE KEY uq_rev_user_prod (user_id, product_id)'); } catch (Throwable $e) {} }
    foreach (split_sql((string)file_get_contents($root . '/database/seed.sql')) as $s) $pdo->exec($s);
    $log[] = 'داده‌های پایه (نقش‌ها، مجوزها، دسته‌بندی‌ها، صفحات قانونی) ثبت شد.';
    $cat = $pdo->prepare('SELECT id FROM categories WHERE slug = ?'); $n = 0;
    foreach ((require $root . '/database/articles.php') as $a) {
        $ex = $pdo->prepare('SELECT 1 FROM articles WHERE slug = ?'); $ex->execute([$a['slug']]); if ($ex->fetchColumn()) continue;
        $cat->execute([$a['category']]); $cid = $cat->fetchColumn() ?: null;
        $pdo->prepare("INSERT INTO articles (slug, title, excerpt, body, category_id, status, seo_title, seo_description, primary_keyword, secondary_keywords, search_intent, brief, created_at) VALUES (?,?,?,?,?, 'draft', ?,?,?,?,?,?,?)")
            ->execute([$a['slug'], $a['title'], $a['excerpt'] ?? null, $a['body'] ?? null, $cid, $a['seo_title'] ?? null, $a['seo_description'] ?? null, $a['keyword'], $a['secondary'], $a['intent'], $a['brief'], date('Y-m-d H:i:s')]);
        $n++;
    }
    $log[] = $n . ' پیش‌نویس مقاله ثبت شد (هیچ مقاله‌ای منتشر نشده است).';
    $pdo->prepare("INSERT INTO site_settings (`key`, value) VALUES ('schema_version','4') ON DUPLICATE KEY UPDATE value = '4'")->execute();
    return $log;
}
