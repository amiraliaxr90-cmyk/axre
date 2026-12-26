<section class="wrap sec"><h1 class="h-l">سبد خرید</h1>
<?php if (!$c['items']): echo empty_state('سبد خرید شما خالی است.', '<a class="btn btn-primary" href="' . e(url('/courses')) . '">مشاهده دوره‌ها</a>'); else: ?>
<div class="grid cartg"><div class="card">
  <?php foreach ($c['items'] as $i): ?><div class="line"><div><b><?= e($i['title']) ?></b><small class="mute"><?= $i['type'] === 'course' ? 'دوره' : 'ابزار' ?></small></div>
    <span class="price"><?= e(money($i['price'])) ?></span>
    <form method="post" action="<?= e(url('/cart/remove')) ?>"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$i['id'] ?>"><button class="btn btn-text btn-sm" type="submit">حذف</button></form></div><?php endforeach; ?>
</div>
<aside class="card sum">
  <div class="line"><span>جمع</span><b><?= e(money($c['subtotal'])) ?></b></div>
  <?php if ($c['discount']): ?><div class="line"><span>تخفیف (<?= e($c['discount']['code']) ?>)</span><b>−<?= e(money($c['discount_amount'])) ?></b></div>
    <form method="post" action="<?= e(url('/cart/discount')) ?>"><?= csrf_field() ?><input type="hidden" name="remove" value="1"><button class="btn btn-text btn-sm">حذف کد تخفیف</button></form>
  <?php else: ?><form class="inline" method="post" action="<?= e(url('/cart/discount')) ?>"><?= csrf_field() ?><input name="code" placeholder="کد تخفیف" dir="ltr" maxlength="40"><button class="btn btn-ghost btn-sm">اعمال</button></form><?php endif; ?>
  <div class="line tot"><span>مبلغ نهایی</span><b><?= e(money($c['total'])) ?></b></div>
  <a class="btn btn-primary block" href="<?= e(url('/checkout')) ?>">ادامه و پرداخت</a>
</aside></div><?php endif; ?></section>
