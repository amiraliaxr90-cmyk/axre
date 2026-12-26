<?php
declare(strict_types=1);

function norm_phone(string $p): string { $c = phone_clean($p); return $c !== '' ? $c : preg_replace('/\s+/', '', en_num(trim($p))); }
function page_login(): void { if (user()) redirect('/dashboard'); render('pages/login', ['title' => 'ورود', 'mode' => 'login']); }
function page_register(): void { if (user()) redirect('/dashboard'); render('pages/login', ['title' => 'ثبت‌نام', 'mode' => 'register']); }
function post_login(): void {
    $id = trim(en_num((string)($_POST['identifier'] ?? ''))); $pw = (string)($_POST['password'] ?? '');
    $next = safe_next($_POST['next'] ?? '');
    if (login_blocked(strtolower($id))) { flash('err', 'تعداد تلاش‌های ناموفق زیاد بوده است. ۱۵ دقیقه بعد دوباره تلاش کنید.'); redirect('/login'); }
    $ph = phone_clean($id);
    $u = $id !== '' ? row('SELECT * FROM users WHERE email = ? OR phone = ?', [strtolower($id), $ph !== '' ? $ph : norm_phone($id)]) : null;
    $ok = $u && password_verify($pw, $u['password_hash']);
    if (!$ok) { login_fail(strtolower($id)); keep_old(['identifier' => $id]); flash('err', 'ایمیل/شماره یا رمز عبور درست نیست.'); redirect('/login?next=' . urlencode($next)); }
    if ((int)$u['status'] !== 1) { flash('err', 'این حساب غیرفعال شده است. با پشتیبانی تماس بگیرید.'); redirect('/login'); }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    login_clear(strtolower($id)); clear_old(); login_user($u); log_activity('auth.login');
    redirect($next);
}
/** ساخت حساب مشتری. موبایل الزامی، ایمیل اختیاری. @return array کاربر ساخته‌شده */
function create_customer(string $name, string $phone, string $email, ?string $password, bool $verified, string $mode): array {
    $rid = (int)val("SELECT id FROM roles WHERE `key` = 'customer'");
    $hash = password_hash($password !== null && $password !== '' ? $password : bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
    q('INSERT INTO users (name, email, phone, password_hash, role_id, status, created_at, phone_verified, signup_mode) VALUES (?,?,?,?,?,1,?,?,?)',
        [$name, $email !== '' ? $email : null, $phone, $hash, $rid, now(), $verified ? 1 : 0, $mode]);
    $id = (int)db()->lastInsertId();
    wallet_invite_record($id);
    return row('SELECT * FROM users WHERE id = ?', [$id]);
}
function reg_validate(array $in, bool $needPw): array {
    $err = [];
    $name = trim((string)($in['name'] ?? '')); $em = strtolower(trim((string)($in['email'] ?? ''))); $ph = phone_clean((string)($in['phone'] ?? ''));
    $pw = (string)($in['password'] ?? ''); $pw2 = (string)($in['password2'] ?? '');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $err[] = 'نام و نام خانوادگی را وارد کنید.';
    if ($ph === '') $err[] = 'شماره موبایل معتبر لازم است (مثل ۰۹۱۲۳۴۵۶۷۸۹).';
    if ($em !== '' && (!filter_var($em, FILTER_VALIDATE_EMAIL) || strlen($em) > 190)) $err[] = 'ایمیل معتبر نیست (یا آن را خالی بگذارید).';
    if ($pw !== '' || $needPw) { if (strlen($pw) < 8) $err[] = 'رمز عبور حداقل ۸ نویسه باشد.'; elseif ($pw !== $pw2) $err[] = 'تکرار رمز عبور مطابقت ندارد.'; }
    if (!$err && val('SELECT 1 FROM users WHERE phone = ?', [$ph])) $err[] = 'با این شماره قبلاً ثبت‌نام شده است. از «ورود» استفاده کنید.';
    if (!$err && $em !== '' && val('SELECT 1 FROM users WHERE email = ?', [$em])) $err[] = 'با این ایمیل قبلاً ثبت‌نام شده است.';
    return [$err, $name, $em, $ph, $pw];
}
function post_register(): void {
    $mode = (string)($_POST['mode'] ?? 'otp'); $next = safe_next($_POST['next'] ?? '');
    $direct = $mode === 'direct';
    if ($direct && setting('direct_register_enabled') !== '1') { flash('err', 'ثبت‌نام مستقیم غیرفعال است. با کد تأیید پیامکی ثبت‌نام کنید.'); redirect('/register'); }
    if (!$direct && !otp_active()) { keep_old($_POST); flash('err', 'سرویس تأیید پیامکی هنوز فعال نشده است.' . (setting('direct_register_enabled') === '1' ? ' فعلاً می‌توانید از «ثبت‌نام مستقیم (تستی)» استفاده کنید.' : ' لطفاً بعداً تلاش کنید.')); redirect('/register'); }
    [$err, $name, $em, $ph, $pw] = reg_validate($_POST, $direct);
    if (!$err && !throttle('register', 5)) $err[] = 'لطفاً چند ثانیه صبر کنید.';
    if ($err) { keep_old($_POST); flash('err', implode(' ', $err)); redirect('/register'); }
    if ($direct) {
        $u = create_customer($name, $ph, $em, $pw, false, 'direct');
        clear_old(); login_user($u); log_activity('auth.register_direct');
        flash('ok', 'ثبت‌نام انجام شد. خوش آمدید!'); redirect($next);
    }
    $r = otp_request($ph, 'register');
    if (!$r['ok']) { keep_old($_POST); flash('err', $r['error']); redirect('/register'); }
    $_SESSION['otp_flow'] = ['purpose' => 'register', 'phone' => $ph, 'name' => $name, 'email' => $em, 'pw_hash' => $pw !== '' ? password_hash($pw, PASSWORD_DEFAULT) : '', 'next' => $next, 'sent' => time()];
    clear_old(); flash('ok', 'کد تأیید به شماره ' . fa_num($ph) . ' ارسال شد.'); redirect('/otp');
}

// ---------- ورود با کد پیامکی ----------
function post_otp_login(): void {
    $ph = phone_clean((string)($_POST['phone'] ?? '')); $next = safe_next($_POST['next'] ?? '');
    if ($ph === '') { flash('err', 'شماره موبایل معتبر وارد کنید.'); redirect('/login'); }
    if (!otp_active()) { flash('err', 'ورود با کد پیامکی هنوز فعال نشده است. با ایمیل/شماره و رمز عبور وارد شوید.'); redirect('/login'); }
    $u = row('SELECT id, status FROM users WHERE phone = ?', [$ph]);
    if ($u && (int)$u['status'] === 1) { // برای شماره ثبت‌نشده کد نمی‌فرستیم (هزینه پیامک + افشای وجود حساب را کم می‌کند؛ پیام یکسان می‌دهیم)
        $r = otp_request($ph, 'login');
        if (!$r['ok']) { flash('err', $r['error']); redirect('/login'); }
    }
    $_SESSION['otp_flow'] = ['purpose' => 'login', 'phone' => $ph, 'next' => $next, 'sent' => time()];
    flash('ok', 'اگر این شماره در سایت ثبت شده باشد، کد تأیید ارسال می‌شود.'); redirect('/otp');
}
function page_otp(): void {
    $f = $_SESSION['otp_flow'] ?? null; if (!$f) redirect('/login');
    $wait = max(0, otp_resend_gap() - (time() - (int)$f['sent']));
    render('pages/otp', ['title' => 'تأیید شماره موبایل', 'f' => $f, 'wait' => $wait]);
}
function post_otp_resend(): void {
    $f = $_SESSION['otp_flow'] ?? null; if (!$f) redirect('/login');
    // در ورود، مثل بار اول، برای شماره ثبت‌نشده یا غیرفعال پیامک نمی‌فرستیم
    if ($f['purpose'] === 'login' && !val('SELECT 1 FROM users WHERE phone = ? AND status = 1', [$f['phone']])) {
        $_SESSION['otp_flow']['sent'] = time(); flash('ok', 'اگر این شماره در سایت ثبت شده باشد، کد تأیید ارسال می‌شود.'); redirect('/otp');
    }
    $r = otp_request($f['phone'], $f['purpose']);
    if ($r['ok']) { $_SESSION['otp_flow']['sent'] = time(); flash('ok', 'کد جدید ارسال شد.'); } else flash('err', $r['error']);
    redirect('/otp');
}
function post_otp_verify(): void {
    $f = $_SESSION['otp_flow'] ?? null; if (!$f) redirect('/login');
    $r = otp_check($f['phone'], $f['purpose'], (string)($_POST['code'] ?? ''));
    if (!$r['ok']) { flash('err', $r['error']); redirect('/otp'); }
    $next = safe_next($f['next'] ?? '');
    if ($f['purpose'] === 'login') {
        $u = row('SELECT * FROM users WHERE phone = ? AND status = 1', [$f['phone']]);
        if (!$u) { unset($_SESSION['otp_flow']); flash('err', 'حساب فعالی با این شماره پیدا نشد.'); redirect('/login'); }
        q('UPDATE users SET phone_verified = 1 WHERE id = ?', [$u['id']]);
        unset($_SESSION['otp_flow']); login_user($u); log_activity('auth.login_otp'); redirect($next);
    }
    // ثبت‌نام
    if (val('SELECT 1 FROM users WHERE phone = ?', [$f['phone']])) { unset($_SESSION['otp_flow']); flash('err', 'با این شماره قبلاً ثبت‌نام شده است.'); redirect('/login'); }
    try { $u = create_customer($f['name'], $f['phone'], (string)$f['email'], null, true, 'otp'); }
    catch (PDOException $e) { unset($_SESSION['otp_flow']); flash('err', 'ثبت‌نام انجام نشد (شماره یا ایمیل تکراری است).'); redirect('/register'); }
    if (!empty($f['pw_hash'])) q('UPDATE users SET password_hash = ? WHERE id = ?', [$f['pw_hash'], $u['id']]);
    unset($_SESSION['otp_flow']); login_user($u); log_activity('auth.register_otp');
    flash('ok', 'ثبت‌نام انجام شد و شماره شما تأیید شد. خوش آمدید!'); redirect($next);
}
function post_logout(): void { log_activity('auth.logout'); $_SESSION = []; session_regenerate_id(true); redirect('/'); }

function page_forgot(): void { render('pages/forgot', ['title' => 'بازیابی رمز عبور', 'enabled' => (bool)cfg('mail.enabled')]); }
function post_forgot(): void {
    if (!cfg('mail.enabled')) { flash('err', 'ارسال ایمیل در این سایت فعال نیست. لطفاً با پشتیبانی تماس بگیرید.'); redirect('/forgot'); }
    $em = strtolower(trim((string)($_POST['email'] ?? '')));
    $u = row('SELECT id FROM users WHERE email = ? AND status = 1', [$em]);
    if ($u && throttle('forgot', 60)) {
        $tok = bin2hex(random_bytes(32));
        q('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?,?)', [$u['id'], hash('sha256', $tok), date('Y-m-d H:i:s', time() + 3600)]);
        send_mail($em, 'بازیابی رمز عبور AXR MONEY', "برای تعیین رمز جدید این لینک را باز کنید (اعتبار: یک ساعت):\n" . full_url('/reset/' . $tok));
    }
    flash('ok', 'اگر این ایمیل در سیستم ثبت باشد، لینک بازیابی ارسال می‌شود.'); redirect('/login');
}
function reset_row(string $tok): ?array { return row('SELECT * FROM password_resets WHERE token_hash = ? AND used = 0 AND expires_at > ?', [hash('sha256', $tok), now()]); }
function page_reset(array $a): void { if (!reset_row($a['token'])) abort(404, 'لینک نامعتبر یا منقضی شده است.'); render('pages/reset', ['title' => 'رمز جدید', 'token' => $a['token']]); }
function post_reset(array $a): void {
    $r = reset_row($a['token']); if (!$r) abort(404, 'لینک نامعتبر یا منقضی شده است.');
    $pw = (string)($_POST['password'] ?? '');
    if (strlen($pw) < 8 || $pw !== (string)($_POST['password2'] ?? '')) { flash('err', 'رمز حداقل ۸ نویسه و تکرار آن یکسان باشد.'); redirect('/reset/' . $a['token']); }
    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $r['user_id']]);
    q('UPDATE password_resets SET used = 1 WHERE user_id = ?', [$r['user_id']]);
    flash('ok', 'رمز عبور تغییر کرد. وارد شوید.'); redirect('/login');
}
