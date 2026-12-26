<?php $reg = $mode === 'register'; $next = $_GET['next'] ?? ''; $otpOn = otp_active(); $directOn = setting('direct_register_enabled') === '1'; ?>
<section class="wrap sec"><div class="auth card">
  <div class="tabs"><a class="<?= !$reg ? 'on' : '' ?>" href="<?= e(url('/login')) ?>">ورود</a><a class="<?= $reg ? 'on' : '' ?>" href="<?= e(url('/register')) ?>">ثبت‌نام</a></div>
  <?php if ($reg): ?>
  <form class="form" method="post" action="<?= e(url('/register')) ?>"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
    <label>نام و نام خانوادگی<input name="name" required maxlength="120" value="<?= e(old('name')) ?>" autocomplete="name"></label>
    <label>شماره موبایل (الزامی)<input name="phone" required dir="ltr" inputmode="tel" placeholder="09123456789" value="<?= e(old('phone')) ?>" autocomplete="tel"></label>
    <label>ایمیل (اختیاری)<input name="email" type="email" dir="ltr" value="<?= e(old('email')) ?>" autocomplete="email"></label>
    <label>رمز عبور <small class="mute">(حداقل ۸ نویسه<?= $otpOn ? '؛ در ثبت‌نام با کد پیامکی اختیاری است' : '' ?>)</small><input name="password" type="password" minlength="8" autocomplete="new-password" <?= $otpOn ? '' : 'required' ?>></label>
    <label>تکرار رمز عبور<input name="password2" type="password" minlength="8" autocomplete="new-password" <?= $otpOn ? '' : 'required' ?>></label>
    <button class="btn btn-primary" type="submit" name="mode" value="otp">ثبت‌نام و دریافت کد تأیید</button>
    <?php if (!$otpOn): ?><p class="mute small">تأیید پیامکی هنوز فعال نشده است.</p><?php endif; ?>
    <?php if ($directOn): ?><button class="btn btn-ghost" type="submit" name="mode" value="direct" formnovalidate>ثبت‌نام مستقیم (تستی، بدون کد تأیید)</button>
      <p class="mute small">این گزینه موقتی است و بدون تأیید شماره موبایل حساب می‌سازد.</p><?php endif; ?>
  </form>
  <?php else: ?>
  <form class="form" method="post" action="<?= e(url('/login')) ?>"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
    <label>ایمیل یا شماره موبایل<input name="identifier" required dir="ltr" value="<?= e(old('identifier')) ?>" autocomplete="username"></label>
    <label>رمز عبور<input name="password" type="password" required autocomplete="current-password"></label>
    <button class="btn btn-primary" type="submit">ورود</button>
    <a class="link center" href="<?= e(url('/forgot')) ?>">رمز عبور را فراموش کرده‌ام</a>
  </form>
  <div class="or"><span>یا</span></div>
  <form class="form" method="post" action="<?= e(url('/otp/login')) ?>"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
    <label>ورود با کد پیامکی<input name="phone" dir="ltr" inputmode="tel" placeholder="شماره موبایل، مثل 09123456789" <?= $otpOn ? 'required' : 'disabled' ?> autocomplete="tel"></label>
    <button class="btn btn-primary block" type="submit" <?= $otpOn ? '' : 'disabled' ?>>دریافت کد ورود</button>
    <?php if (!$otpOn): ?><p class="mute small">ورود با کد پیامکی هنوز فعال نشده است.</p><?php endif; ?>
  </form>
  <?php endif; ?></div></section>
<?php clear_old(); ?>
