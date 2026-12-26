<?php $adv = lines(setting('home_advantages')); ?>
<?= ad_for('home') ?>
<section class="wrap sec hero">
  <h2 class="h-xl">AXR MONEY</h2>
  <p class="lead"><?= e(setting('home_intro', 'آموزش و ابزارهای معاملاتی AXR، در یک مجموعه.')) ?></p>
  <div class="row"><a class="btn btn-primary" href="<?= e(url('/courses')) ?>">مشاهده دوره‌ها</a><a class="btn btn-ghost" href="<?= e(url('/about')) ?>">درباره AXR</a></div>
</section>

<section class="wrap sec">
  <div class="sec-h"><h2>آکادمی</h2><a class="link" href="<?= e(url('/courses')) ?>">همه دوره‌ها</a></div>
  <div class="grid g3"><?php foreach ($courses as $p) echo product_card($p); ?></div>
  <?php if (!$courses) echo empty_state(t('empty')); ?>
</section>

<?php if ($tools): ?>
<section class="wrap sec">
  <div class="sec-h"><h2>ابزارهای معاملاتی</h2><a class="link" href="<?= e(url('/tools')) ?>">همه ابزارها</a></div>
  <div class="grid g3"><?php foreach ($tools as $p) echo product_card($p); ?></div>
</section>
<?php endif; ?>

<?php if ($adv): ?>
<section class="wrap sec"><div class="sec-h"><h2>چرا AXR؟</h2></div>
  <div class="grid g3 adv"><?php foreach ($adv as $a): ?><div class="card"><p><?= e($a) ?></p></div><?php endforeach; ?></div>
</section>
<?php endif; ?>

<?php if ($stats): ?>
<section class="wrap sec"><div class="stats"><?php foreach ($stats as $l => $n): ?><div><b><?= e(fa_num($n)) ?></b><span><?= e($l) ?></span></div><?php endforeach; ?></div></section>
<?php endif; ?>

<section class="wrap sec">
  <div class="sec-h"><h2>نظرات هنرجویان</h2><a class="link" href="<?= e(url('/reviews')) ?>">همه نظرات</a></div>
  <?php if ($reviews): ?><div class="grid g3"><?php foreach ($reviews as $r) echo review_card($r); ?></div><?php else: echo empty_state('هنوز نظری منتشر نشده است.'); endif; ?>
</section>

<section class="wrap sec"><div class="cta">
  <h2>شروع مسیر با AXR</h2><p>حساب بسازید و دوره موردنظر خود را انتخاب کنید.</p>
  <div class="row"><a class="btn btn-primary" href="<?= e(url('/register')) ?>">ثبت‌نام</a><a class="btn btn-ghost" href="<?= e(url('/contact')) ?>">ارتباط با ما</a></div>
</div></section>
