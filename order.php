<?php [$mt, $mm] = order_pay_message($o); $m = $o['payment_method']; ?>
<section class="wrap sec"><h1 class="h-l">سفارش <span dir="ltr"><?= e($o['public_no']) ?></span></h1>
<div class="flash f-<?= $mt === 'ok' ? 'ok' : ($mt === 'bad' ? 'err' : 'warn') ?>"><?= e($mm) ?></div>
<div class="card"><div class="line"><span>وضعیت</span><?= status_badge($o['status'], order_status_label($o['status'])) ?></div>
<div class="line"><span>تاریخ ثبت</span><b><?= e(jdate($o['created_at'], true)) ?></b></div>
<?php if (!empty($o['pay_title'])): ?><div class="line"><span>روش پرداخت</span><b><?= e($o['pay_title']) ?></b></div><?php endif; ?>
<?php if ($o['crypto_amount'] !== null && $o['crypto_amount'] !== ''): ?><div class="line"><span>مبلغ رمزارزی</span><b dir="ltr"><?= e($o['crypto_amount']) ?> USDT</b></div><?php endif; ?>
<?php if (!empty($o['txid'])): ?><div class="line"><span>TXID</span><b dir="ltr" class="wrapany"><?= e($o['txid']) ?></b></div><?php endif; ?>
<?php if ($o['submitted_at']): ?><div class="line"><span>زمان ثبت پرداخت</span><b><?= e(jdate($o['submitted_at'], true)) ?></b></div><?php endif; ?>
<?php if ($o['paid_at']): ?><div class="line"><span>تاریخ تأیید پرداخت</span><b><?= e(jdate($o['paid_at'], true)) ?></b></div><?php endif; ?>
<?php if ($pay && $pay['ref_id']): ?><div class="line"><span>کد مرجع</span><b dir="ltr"><?= e($pay['ref_id']) ?></b></div><?php endif; ?>
<?php if ($pay && $pay['tracking_code'] && empty($o['txid'])): ?><div class="line"><span>کد پیگیری</span><b dir="ltr"><?= e($pay['tracking_code']) ?></b></div><?php endif; ?>
<hr>
<?php foreach ($items as $i): ?><div class="line"><span><?= e($i['title']) ?></span><b><?= e(money($i['price'])) ?></b></div>
  <?php if ($o['status'] === 'paid' && $o['access_status'] === 'active' && $i['access_link']): ?><p><a class="btn btn-primary btn-sm" target="_blank" rel="noopener" href="<?= e($i['access_link']) ?>">ورود به آموزش</a></p><?php endif; ?><?php endforeach; ?>
<?php if ($o['discount_total']): ?><div class="line"><span>تخفیف</span><b>−<?= e(money($o['discount_total'])) ?></b></div><?php endif; ?>
<?php if (!empty($o['wallet_used'])): ?><div class="line"><span>از کیف پول</span><b>−<?= e(money($o['wallet_used'])) ?></b></div><?php endif; ?>
<div class="line tot"><span>مبلغ نهایی</span><b><?= e(money($o['total'])) ?></b></div></div>
<?php if ($o['status'] === 'pending' && in_array($m, ['card', 'remit', 'usdt'], true)): ?><p><a class="btn btn-primary" href="<?= e(url('/order/' . $o['public_no'] . '/pay')) ?>">ادامه پرداخت</a></p><?php endif; ?>
<?php if ($o['status'] === 'pending' && $pay && $pay['gateway'] === 'manual'): ?><p><a class="btn btn-primary" href="<?= e(url('/order/' . $o['public_no'] . '/manual')) ?>">ثبت کد پیگیری پرداخت</a></p><?php endif; ?>
<?php if ($o['status'] === 'paid'): ?><p class="mute">اگر لینک دسترسی هنوز ثبت نشده، پس از تکمیل توسط پشتیبانی در بخش «دوره‌ها و ابزارهای من» نمایش داده می‌شود.</p><?php endif; ?>
<p><a class="btn btn-ghost" href="<?= e(url('/dashboard/orders')) ?>">همه سفارش‌ها</a></p></section>
