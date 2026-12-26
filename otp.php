<section class="wrap sec"><div class="auth card">
  <h1 class="h-m">کد تأیید را وارد کنید</h1>
  <p>کد <?= e(fa_num(otp_len())) ?> رقمی به شماره <b dir="ltr"><?= e(fa_num($f['phone'])) ?></b> <?= $f['purpose'] === 'login' ? 'ارسال می‌شود (اگر در سایت ثبت شده باشد).' : 'ارسال شد.' ?> اعتبار کد <?= e(fa_num((string)(int)(otp_ttl() / 60))) ?> دقیقه است.</p>
  <form class="form" method="post" action="<?= e(url('/otp')) ?>"><?= csrf_field() ?>
    <label>کد تأیید<input name="code" required dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="8" pattern="[0-9۰-۹]{4,8}" autofocus></label>
    <button class="btn btn-primary" type="submit"><?= $f['purpose'] === 'register' ? 'تأیید و ساخت حساب' : 'تأیید و ورود' ?></button>
  </form>
  <form class="form" method="post" action="<?= e(url('/otp/resend')) ?>"><?= csrf_field() ?>
    <button class="btn btn-text" type="submit" id="otp-resend" data-wait="<?= (int)$wait ?>">ارسال دوباره کد</button>
  </form>
  <a class="link center" href="<?= e(url($f['purpose'] === 'register' ? '/register' : '/login')) ?>">تغییر شماره</a>
</div></section>
