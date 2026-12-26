<?php $any = false; foreach ($methods as $m) if ($m['ok']) $any = true; if ($gws) $any = true; ?>
<section class="wrap sec"><h1 class="h-l">تسویه حساب</h1>
<div class="grid cartg"><form class="card form" method="post" action="<?= e(url('/checkout')) ?>"><?= csrf_field() ?>
  <h2>روش پرداخت</h2>
  <?php if (!$methods && !$gws): ?><p class="flash f-err">در حال حاضر هیچ روش پرداختی فعال نیست. لطفاً با پشتیبانی تماس بگیرید.</p><?php endif; ?>
  <div class="pm-grid">
  <?php $first = true; foreach ($methods as $k => $m): $dis = !$m['ok']; $chk = !$dis && $first; if ($chk) $first = false; ?>
    <?php if ($k === 'usdt'): ?>
    <div class="pm <?= $dis ? 'is-off' : '' ?>"><div class="pm-h"><b><?= e($m['title']) ?></b><small><?= e($m['sub']) ?></small></div>
      <?php if ($dis): ?><p class="mute small"><?= e($m['reason']) ?></p>
      <?php else: foreach ($m['networks'] as $n): ?><label class="radio"><input type="radio" name="method" value="usdt:<?= e($n['key']) ?>" <?= $chk ? 'checked' : '' ?>> <span><?= e($n['coin'] . ' — ' . $n['network_name']) ?></span></label><?php $chk = false; endforeach; ?>
      <?php if ($quote && $quote['ok']): ?><p class="mute small">مبلغ تقریبی: <b dir="ltr"><?= e($quote['amount']) ?> USDT</b> — مبلغ دقیق هنگام ثبت سفارش قفل می‌شود.</p><?php endif; endif; ?></div>
    <?php else: ?>
    <label class="pm radio <?= $dis ? 'is-off' : '' ?>"><input type="radio" name="method" value="<?= e($k) ?>" <?= $chk ? 'checked' : '' ?> <?= $dis ? 'disabled' : '' ?>>
      <span class="pm-h"><b><?= e($m['title']) ?></b><small><?= e($dis ? $m['reason'] : $m['sub']) ?></small></span></label>
    <?php endif; ?>
  <?php endforeach; ?>
  <?php foreach ($gws as $k => $g): ?><label class="pm radio"><input type="radio" name="method" value="<?= e($k) ?>" <?= $first ? 'checked' : '' ?>><span class="pm-h"><b><?= e($g->title()) ?></b></span></label><?php $first = false; endforeach; ?>
  </div>
  <?php $wb = wallet_balance((int)user()['id']); if ($wb > 0): ?><label class="radio"><input type="checkbox" name="use_wallet" value="1" checked> <span>استفاده از موجودی کیف پول (<?= e(money($wb)) ?>)</span></label><?php endif; ?>
  <label>کد معرف (اختیاری)<input name="ref_code" dir="ltr" maxlength="40" value="<?= e($refPrefill) ?>"></label>
  <button class="btn btn-primary" type="submit" <?= $any ? '' : 'disabled' ?>>ثبت سفارش و ادامه پرداخت</button>
</form>
<aside class="card sum"><h2>جزئیات سفارش</h2>
  <?php foreach ($c['items'] as $i): ?><div class="line"><span><?= e($i['title']) ?></span><b><?= e(money($i['price'])) ?></b></div><?php endforeach; ?>
  <?php if ($c['discount_amount']): ?><div class="line"><span>تخفیف</span><b>−<?= e(money($c['discount_amount'])) ?></b></div><?php endif; ?>
  <div class="line tot"><span>مبلغ نهایی</span><b><?= e(money($c['total'])) ?></b></div></aside></div></section>
