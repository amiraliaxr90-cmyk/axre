<?php $m = $o['payment_method']; ?>
<section class="wrap sec"><div class="paywrap">
<h1 class="h-l">پرداخت سفارش <span dir="ltr"><?= e($o['public_no']) ?></span></h1>
<div class="card amountbox"><span>مبلغ قابل پرداخت</span>
  <?php if ($m === 'usdt'): ?><b class="big" dir="ltr"><?= e($o['crypto_amount']) ?> USDT</b><button type="button" class="btn btn-ghost btn-sm" data-copy="<?= e($o['crypto_amount']) ?>">کپی مبلغ</button><small class="mute">معادل <?= e(money($o['total'])) ?></small>
  <?php else: ?><b class="big"><?= e(money($o['total'])) ?></b><button type="button" class="btn btn-ghost btn-sm" data-copy="<?= e((string)(int)$o['total']) ?>">کپی مبلغ</button><?php endif; ?></div>

<?php if ($m === 'card'): ?>
<div class="card paycard"><h2>کارت‌به‌کارت</h2>
  <p>مبلغ بالا را دقیقاً به شماره کارت زیر واریز کنید، سپس رسید را ارسال کنید.</p>
  <div class="copyrow"><span class="mono" dir="ltr"><?= e(card_number_fmt((string)($s['card_number'] ?? ''))) ?></span><button type="button" class="btn btn-ghost btn-sm" data-copy="<?= e((string)($s['card_number'] ?? '')) ?>">کپی شماره کارت</button></div>
  <?php if (!empty($s['card_holder'])): ?><div class="line"><span>به نام</span><b><?= e($s['card_holder']) ?></b></div><?php endif; ?>
  <?php if (!empty($s['desc'])): ?><div class="payinfo"><?= nl2br(e($s['desc'])) ?></div><?php endif; ?></div>

<?php elseif ($m === 'remit'): ?>
<div class="card paycard"><h2>پرداخت از طریق Remit</h2>
  <ol class="steps"><li>روی دکمه زیر بزنید تا به صفحه Remit بروید.</li><li>مبلغ <b><?= e(money($o['total'])) ?></b> را دقیقاً پرداخت کنید.</li><li>به همین صفحه برگردید، شناسه پرداخت یا رسید را وارد کنید و «پرداخت کردم» را بزنید.</li></ol>
  <?php if (!empty($s['guide'])): ?><div class="payinfo"><?= nl2br(e($s['guide'])) ?></div><?php endif; ?>
  <p><a class="btn btn-primary" href="<?= e((string)($s['link'] ?? '')) ?>" target="_blank" rel="noopener noreferrer">ورود به صفحه Remit</a></p>
  <p class="mute small">بازگشت از Remit به سایت، پرداخت را تأیید نمی‌کند؛ سفارش پس از بررسی مدیر فعال می‌شود.</p></div>

<?php else: $qr = qr_url_for((string)($s['address'] ?? ''), $s['qr_image'] ?? null); ?>
<div class="card paycard crypto"><h2>پرداخت با <?= e($s['coin'] ?? 'USDT') ?></h2>
  <div class="warnbox"><b>⚠ شبکه را با دقت انتخاب کنید</b><p><?= e($s['warning'] ?: 'فقط روی شبکه نمایش‌داده‌شده ارسال کنید.') ?></p></div>
  <div class="line"><span>ارز</span><b><?= e($s['coin'] ?? 'USDT') ?></b></div>
  <div class="line"><span>شبکه</span><b dir="ltr"><?= e($s['network'] ?? '') ?></b></div>
  <div class="copyrow"><span class="mono addr" dir="ltr"><?= e((string)($s['address'] ?? '')) ?></span><button type="button" class="btn btn-ghost btn-sm" data-copy="<?= e((string)($s['address'] ?? '')) ?>">کپی آدرس</button></div>
  <?php if ($qr): ?><div class="qr"><img src="<?= e($qr) ?>" alt="QR Code آدرس کیف پول <?= e($s['network'] ?? '') ?>" width="200" height="200"></div><?php endif; ?>
  <ul class="plist"><li>مبلغ <b dir="ltr"><?= e($o['crypto_amount']) ?> USDT</b> باید <b>خالص</b> به کیف پول مقصد برسد؛ کارمزد انتقال صرافی بر عهده شماست و باید پیش از انتقال به مبلغ اضافه کنید.</li>
  <li>نرخ این سفارش هنگام ثبت قفل شده و با تغییر بازار عوض نمی‌شود.</li><li>پس از انتقال، شناسه تراکنش (TXID) را در فرم زیر وارد کنید.</li></ul></div>
<?php endif; ?>

<form class="card form" method="post" enctype="multipart/form-data" action="<?= e(url('/order/' . $o['public_no'] . '/pay')) ?>"><?= csrf_field() ?>
  <h2>ثبت پرداخت</h2>
  <?php if ($m === 'usdt'): ?><label>شناسه تراکنش (TXID) — الزامی<input name="txid" dir="ltr" required maxlength="160" value="<?= e(old('txid')) ?>" autocomplete="off" placeholder="<?= ($s['network_key'] ?? '') === 'usdt_bep20' ? '0x...' : '' ?>"></label><?php endif; ?>
  <?php if ($m === 'remit'): ?><label>شناسه پرداخت Remit<input name="remit_ref" dir="ltr" maxlength="120" value="<?= e(old('remit_ref')) ?>" autocomplete="off"></label><?php endif; ?>
  <label>تصویر رسید <?= $m === 'usdt' ? '(اختیاری)' : '(JPG / PNG / WEBP / PDF)' ?><input type="file" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf"></label>
  <label>توضیحات<?= $m === 'card' ? ' (کد پیگیری، اگر رسید ندارید)' : ' (اختیاری)' ?><textarea name="note" rows="3" maxlength="1000"><?= e(old('note')) ?></textarea></label>
  <button class="btn btn-primary" type="submit">پرداخت کردم</button>
  <p class="mute small">پرداخت شما پس از بررسی مدیر تأیید می‌شود و سپس دسترسی محصول در حساب شما فعال می‌شود.</p>
</form></div></section>
<?php clear_old(); ?>
