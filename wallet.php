<?php
declare(strict_types=1);
const INVITE_GIFT = 300000;
const INVITE_MAX = 20;

function gift_on(): bool { return setting('gift_enabled', '1') === '1'; }
function deposit_gateways(): array { return array_filter(gateways(), fn($g) => in_array($g->key(), ['zibal', 'zarinpal'], true) && $g->isConfigured()); }
function wallet_balance(int $uid): int {
    try {
        return (int)val('SELECT COALESCE(SUM(amount),0) FROM wallet_tx WHERE user_id = ?', [$uid])
             - (int)val("SELECT COALESCE(SUM(wallet_used),0) FROM orders WHERE user_id = ? AND status IN ('pending','awaiting_review','paid')", [$uid]);
    } catch (Throwable $e) { return 0; } // پیش از ارتقای دیتابیس
}
function nid_valid(string $n): bool {
    if (!preg_match('/^\d{10}$/', $n) || preg_match('/^(\d)\1{9}$/', $n)) return false;
    for ($s = 0, $i = 0; $i < 9; $i++) $s += (int)$n[$i] * (10 - $i);
    $r = $s % 11;
    return (int)$n[9] === ($r < 2 ? $r : 11 - $r);
}
function wallet_capture(): void { if (gift_on() && !empty($_GET['invite']) && !user()) $_SESSION['invite'] = (int)$_GET['invite']; }
function wallet_invite_record(int $newId): void {
    $by = (int)($_SESSION['invite'] ?? 0); unset($_SESSION['invite']);
    if ($by < 1 || $by === $newId) return;
    try { q('INSERT IGNORE INTO invites (invitee_id, inviter_id, created_at) SELECT ?, id, ? FROM users WHERE id = ?', [$newId, now(), $by]); } catch (Throwable $e) {}
}
function dash_wallet(): void {
    require_login(); $uid = (int)user()['id'];
    dash('wallet', [
        'balance' => wallet_balance($uid),
        'verified' => (bool)val('SELECT 1 FROM identities WHERE user_id = ?', [$uid]),
        'count' => (int)val("SELECT COUNT(*) FROM wallet_tx WHERE user_id = ? AND kind = 'invite'", [$uid]),
        'tx' => rows("SELECT amount, note, created_at FROM wallet_tx WHERE user_id = ?
                      UNION ALL SELECT -CAST(wallet_used AS SIGNED), CONCAT('خرید ', public_no), created_at FROM orders WHERE user_id = ? AND wallet_used > 0 AND status IN ('pending','awaiting_review','paid')
                      ORDER BY created_at DESC LIMIT 50", [$uid, $uid]),
    ]);
}
function post_identity(): void {
    require_login(); $uid = (int)user()['id']; $back = '/dashboard/wallet';
    $nid = preg_replace('/\D/', '', en_num((string)($_POST['nid'] ?? '')));
    if (!(int)user()['phone_verified']) { flash('err', 'ابتدا باید شماره موبایل با کد پیامکی تأیید شده باشد (یک بار با کد پیامکی وارد شوید).'); redirect($back); }
    if (!throttle('nid', 5) || !nid_valid($nid)) { flash('err', 'کد ملی معتبر نیست یا باید چند ثانیه صبر کنید.'); redirect($back); }
    $salt = setting('nid_salt');
    if ($salt === '') { $salt = bin2hex(random_bytes(32)); set_setting('nid_salt', $salt); }
    $pdo = db(); $pdo->beginTransaction();
    try {
        q('INSERT INTO identities (user_id, nid_hash, created_at) VALUES (?,?,?)', [$uid, hash_hmac('sha256', $nid, $salt), now()]);
        $by = (int)val('SELECT inviter_id FROM invites WHERE invitee_id = ?', [$uid]);
        if ($by && gift_on()) {
            row('SELECT id FROM users WHERE id = ? FOR UPDATE', [$by]);
            if ((int)val("SELECT COUNT(*) FROM wallet_tx WHERE user_id = ? AND kind = 'invite'", [$by]) < INVITE_MAX)
                q("INSERT IGNORE INTO wallet_tx (user_id, amount, kind, ref_key, note, created_at) VALUES (?,?,'invite',?,?,?)", [$by, INVITE_GIFT, 'inv:' . $uid, 'هدیه دعوت دوست', now()]);
        }
        $pdo->commit(); flash('ok', 'کد ملی ثبت شد.');
    } catch (PDOException $e) { $pdo->rollBack(); flash('err', 'این کد ملی قبلاً ثبت شده است.'); }
    redirect($back);
}
function post_deposit(): void {
    require_login(); $back = '/dashboard/wallet';
    $amt = (int)preg_replace('/\D/', '', en_num((string)($_POST['amount'] ?? '')));
    $gw = deposit_gateways()[$_POST['gw'] ?? ''] ?? null;
    if (!$gw || $amt < 10000 || $amt > 50000000 || !throttle('deposit', 5)) { flash('err', 'مبلغ باید بین ۱۰ هزار تا ۵۰ میلیون تومان باشد (یا چند ثانیه بعد دوباره تلاش کنید).'); redirect($back); }
    q('INSERT INTO deposits (user_id, amount, gateway, created_at) VALUES (?,?,?,?)', [user()['id'], $amt, $gw->key(), now()]);
    $id = (int)db()->lastInsertId();
    $r = $gw->request(['total' => $amt, 'public_no' => 'W-' . $id], full_url('/wallet/callback/' . $gw->key()));
    if (!$r['ok']) { flash('err', $r['error']); redirect($back); }
    q('UPDATE deposits SET authority = ? WHERE id = ?', [$r['authority'], $id]);
    redirect($r['redirect']);
}
function get_deposit_callback(array $a): void {
    $gw = deposit_gateways()[$a['gw']] ?? null; if (!$gw) abort(404);
    $auth = (string)($_GET['Authority'] ?? ($_GET['trackId'] ?? ''));
    $d = $auth !== '' ? row('SELECT * FROM deposits WHERE gateway = ? AND authority = ?', [$gw->key(), $auth]) : null;
    if (!$d) abort(404);
    if ($d['status'] !== 'success') {
        $v = $gw->verify($d, $_GET);
        if ($v['ok']) { // ref_key یکتا: واریز دوباره ثبت نمی‌شود
            q("INSERT IGNORE INTO wallet_tx (user_id, amount, kind, ref_key, note, created_at) VALUES (?,?,'deposit',?,?,?)", [$d['user_id'], $d['amount'], 'dep:' . $d['id'], 'واریز از درگاه', now()]);
            q("UPDATE deposits SET status = 'success' WHERE id = ?", [$d['id']]);
            flash('ok', 'کیف پول شارژ شد.');
        } else flash('err', $v['error'] ?? 'پرداخت ناموفق بود.');
    }
    redirect('/dashboard/wallet');
}
function admin_gift(): void { require_perm('campaigns.manage'); render('admin/gift', ['title' => 'کمپین دعوت و بنر'], 'admin'); }
function admin_gift_save(): void {
    require_perm('campaigns.manage');
    foreach (['gift_enabled', 'banner_on'] as $k) set_setting($k, !empty($_POST[$k]) ? '1' : '0');
    foreach (['banner_title', 'banner_sub', 'banner_link'] as $k) set_setting($k, trim((string)($_POST[$k] ?? '')));
    foreach (['banner_bg', 'banner_fg'] as $k) if (preg_match('/^#[0-9a-f]{6}$/i', (string)($_POST[$k] ?? ''))) set_setting($k, $_POST[$k]);
    try { $img = save_upload('banner_image', IMG_TYPES, 3 * 1024 * 1024); if ($img) set_setting('banner_image', $img); }
    catch (RuntimeException $e) { flash('err', $e->getMessage()); redirect('/admin/gift'); }
    if (!empty($_POST['remove_image'])) set_setting('banner_image', '');
    log_activity('admin.gift_save'); flash('ok', 'ذخیره شد.'); redirect('/admin/gift');
}
function site_banner(): string {
    if (setting('banner_on', '1') !== '1') return '';
    $link = setting('banner_link'); if (!preg_match('#^(https?://|/(?!/))#', $link)) $link = gift_on() ? url('/dashboard/wallet') : url('/courses');
    $title = setting('banner_title', gift_on() ? 'دوستتو دعوت کن، ۳۰۰٬۰۰۰ تومان هدیه بگیر' : '');
    $sub = setting('banner_sub', gift_on() ? 'اعتبار خرید از سایت' : '');
    $img = setting('banner_image'); if ($title === '' && $img === '') return '';
    return '<a class="sbanner" style="background:' . e(setting('banner_bg', '#7f1020')) . ';color:' . e(setting('banner_fg', '#ffffff')) . '" href="' . e($link) . '">'
        . ($img ? '<img src="' . e(upload_url($img)) . '" alt="' . e($title) . '">' : '')
        . ($title !== '' ? '<span><b>' . e($title) . '</b> <small>' . e($sub) . '</small></span>' : '') . '</a>';
}
function product_grid(array $list): string {
    return '<div class="pfilter"><input type="search" placeholder="جست‌وجو در محصولات" aria-label="جست‌وجو"><select aria-label="مرتب‌سازی"><option value="">پیشنهادی</option><option value="1">ارزان‌ترین</option><option value="-1">گران‌ترین</option></select></div>'
        . '<div class="grid g3 pgrid">' . implode('', array_map('product_card', $list)) . '</div>';
}
