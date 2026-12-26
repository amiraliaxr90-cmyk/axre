<section class="wrap sec"><div class="auth card"><h1 class="h-m">بازیابی رمز عبور</h1>
<?php if ($enabled): ?><form class="form" method="post" action="<?= e(url('/forgot')) ?>"><?= csrf_field() ?><label>ایمیل حساب<input name="email" type="email" required dir="ltr"></label><button class="btn btn-primary">ارسال لینک بازیابی</button></form>
<?php else: ?><p>ارسال خودکار ایمیل در این سایت فعال نیست. برای بازیابی رمز عبور از صفحه <a class="link" href="<?= e(url('/contact')) ?>">تماس</a> با پشتیبانی در ارتباط باشید.</p><?php endif; ?></div></section>
