<section class="wrap sec"><div class="auth card"><h1 class="h-m">پرداخت دستی</h1>
<p>مبلغ <b><?= e(money($o['total'])) ?></b> را به حساب زیر واریز کنید، سپس کد پیگیری را ثبت کنید.</p>
<div class="payinfo"><?= nl2br(e(setting('manual_pay_info'))) ?></div>
<form class="form" method="post" action="<?= e(url('/order/' . $o['public_no'] . '/manual')) ?>"><?= csrf_field() ?>
<label>کد پیگیری واریز<input name="tracking" dir="ltr" required maxlength="60" value="<?= e($pay['tracking_code'] ?? '') ?>"></label><button class="btn btn-primary">ثبت کد پیگیری</button></form></div></section>
