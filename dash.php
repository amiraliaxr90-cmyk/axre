<?php
declare(strict_types=1);

function dash(string $tab, array $d = []): void {
    require_login();
    render('dash/page', ['title' => 'حساب من', 'tab' => $tab] + $d);
}
function dash_overview(): void {
    require_login(); $uid = (int)user()['id'];
    dash('overview', [
        'nProducts' => (int)val('SELECT COUNT(*) FROM product_access WHERE user_id = ? AND status = 1', [$uid]),
        'nOrders' => (int)val('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$uid]),
        'nTickets' => (int)val("SELECT COUNT(*) FROM tickets WHERE user_id = ? AND status <> 'closed'", [$uid]),
        'recent' => rows('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 3', [$uid]),
    ]);
}
function dash_products(): void {
    require_login();
    dash('products', ['list' => rows('SELECT pa.*, p.title, p.type, p.slug FROM product_access pa JOIN products p ON p.id = pa.product_id WHERE pa.user_id = ? ORDER BY pa.id DESC', [user()['id']])]);
}
function dash_orders(): void {
    require_login();
    dash('orders', ['list' => rows("SELECT o.*, (SELECT GROUP_CONCAT(title SEPARATOR '، ') FROM order_items WHERE order_id = o.id) AS items FROM orders o WHERE o.user_id = ? ORDER BY o.id DESC", [user()['id']])]);
}
function dash_payments(): void {
    require_login();
    dash('payments', ['list' => rows('SELECT pm.*, o.public_no FROM payments pm JOIN orders o ON o.id = pm.order_id WHERE o.user_id = ? ORDER BY pm.id DESC', [user()['id']])]);
}
function dash_tickets(): void {
    require_login();
    dash('tickets', ['list' => rows('SELECT * FROM tickets WHERE user_id = ? ORDER BY updated_at DESC', [user()['id']])]);
}
function dash_ticket_new(): void { require_login(); dash('ticket_new'); }
function dash_ticket_create(): void {
    require_login();
    $s = trim((string)($_POST['subject'] ?? '')); $b = trim((string)($_POST['body'] ?? ''));
    if (mb_strlen($s) < 3 || mb_strlen($s) > 190 || mb_strlen($b) < 5 || mb_strlen($b) > 5000) { keep_old($_POST); flash('err', 'موضوع و متن پیام را کامل وارد کنید.'); redirect('/dashboard/tickets/new'); }
    if (!throttle('ticket', 15)) { flash('err', 'لطفاً چند ثانیه بعد دوباره تلاش کنید.'); redirect('/dashboard/tickets/new'); }
    q('INSERT INTO tickets (user_id, subject, status, created_at, updated_at) VALUES (?,?,?,?,?)', [user()['id'], $s, 'open', now(), now()]);
    $tid = (int)db()->lastInsertId();
    q('INSERT INTO ticket_messages (ticket_id, user_id, is_staff, body, created_at) VALUES (?,?,0,?,?)', [$tid, user()['id'], $b, now()]);
    clear_old(); flash('ok', 'تیکت ثبت شد.'); redirect('/dashboard/tickets/' . $tid);
}
function own_ticket(int $id): array {
    $t = row('SELECT * FROM tickets WHERE id = ? AND user_id = ?', [$id, user()['id']]);
    if (!$t) abort(404); return $t;
}
function dash_ticket_view(array $a): void {
    require_login(); $t = own_ticket((int)$a['id']);
    dash('ticket_view', ['t' => $t, 'msgs' => rows('SELECT * FROM ticket_messages WHERE ticket_id = ? ORDER BY id', [$t['id']])]);
}
function dash_ticket_reply(array $a): void {
    require_login(); $t = own_ticket((int)$a['id']);
    $b = trim((string)($_POST['body'] ?? ''));
    if ($t['status'] === 'closed') { flash('err', 'این تیکت بسته شده است.'); redirect('/dashboard/tickets/' . $t['id']); }
    if (mb_strlen($b) < 2 || mb_strlen($b) > 5000) { flash('err', 'متن پیام معتبر نیست.'); redirect('/dashboard/tickets/' . $t['id']); }
    q('INSERT INTO ticket_messages (ticket_id, user_id, is_staff, body, created_at) VALUES (?,?,0,?,?)', [$t['id'], user()['id'], $b, now()]);
    q("UPDATE tickets SET status = 'open', updated_at = ? WHERE id = ?", [now(), $t['id']]);
    redirect('/dashboard/tickets/' . $t['id']);
}
function dash_profile(): void { require_login(); dash('profile'); }
function dash_profile_save(): void {
    require_login(); $u = user();
    $name = trim((string)($_POST['name'] ?? '')); $ph = norm_phone((string)($_POST['phone'] ?? ''));
    $err = [];
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $err[] = 'نام را وارد کنید.';
    if ($ph !== '' && !preg_match('/^(\+98|0)?9\d{9}$/', $ph)) $err[] = 'شماره موبایل معتبر نیست.';
    if ($ph !== '' && val('SELECT 1 FROM users WHERE phone = ? AND id <> ?', [$ph, $u['id']])) $err[] = 'این شماره برای حساب دیگری ثبت شده است.';
    $new = (string)($_POST['new_password'] ?? '');
    if ($new !== '') {
        if (!password_verify((string)($_POST['current_password'] ?? ''), $u['password_hash'])) $err[] = 'رمز فعلی درست نیست.';
        if (strlen($new) < 8) $err[] = 'رمز جدید حداقل ۸ نویسه باشد.';
        if ($new !== (string)($_POST['new_password2'] ?? '')) $err[] = 'تکرار رمز جدید مطابقت ندارد.';
    }
    if ($err) { flash('err', implode(' ', $err)); redirect('/dashboard/profile'); }
    q('UPDATE users SET name = ?, phone = ?, phone_verified = IF(phone <=> ?, phone_verified, 0) WHERE id = ?', [$name, $ph ?: null, $ph ?: null, $u['id']]);
    if ($new !== '') { q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]); session_regenerate_id(true); log_activity('auth.password_change'); }
    flash('ok', 'اطلاعات حساب ذخیره شد.'); redirect('/dashboard/profile');
}
function dash_referral(): void {
    require_login(); $uid = (int)user()['id'];
    $ref = row('SELECT * FROM referrals WHERE user_id = ?', [$uid]);
    $sales = $coms = [];
    if ($ref) {
        $sales = rows("SELECT o.public_no, o.total, o.paid_at FROM orders o WHERE o.referral_id = ? AND o.status = 'paid' ORDER BY o.paid_at DESC", [$ref['id']]);
        $coms = rows('SELECT status, SUM(amount) AS s FROM commissions WHERE referral_id = ? GROUP BY status', [$ref['id']]);
    }
    dash('referral', ['ref' => $ref, 'sales' => $sales, 'coms' => array_column($coms, 's', 'status')]);
}
