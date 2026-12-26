<?php
$theme = in_array($p['theme'], ['green', 'purple'], true) ? $p['theme'] : 'red';
$secs = $isCourse
  ? [['معرفی', nl2p($d['long_desc'] ?? '')], ['روش آموزشی', nl2p($d['method'] ?? '')], ['امکانات و ویژگی‌ها', bullet_list($d['features'] ?? '')], ['سرفصل‌ها', bullet_list($d['syllabus'] ?? '', 'ol')], ['مناسب چه افرادی است؟', bullet_list($d['audience'] ?? '')], ['پیش‌نیازها', bullet_list($d['prerequisites'] ?? '')], ['نحوه دسترسی به آموزش', nl2p($d['access_info'] ?? '')]]
  : [['معرفی', nl2p($d['long_desc'] ?? '')], ['امکانات', bullet_list($d['features'] ?? '')], ['توضیحات فنی', bullet_list($d['specs'] ?? '')], ['شرایط دریافت', nl2p($d['delivery_terms'] ?? '')]];
$secs = array_values(array_filter($secs, fn($s) => $s[1] !== ''));
$faq = faq_html($d['faq'] ?? '');
?>
<section class="wrap sec phero">
  <div class="phero-t">
    <?php if ($isCourse && !empty($d['category'])): ?><small class="mute"><?= e($d['category']) ?></small><?php endif; ?>
    <h1 class="h-l"><?= e($p['title']) ?></h1>
    <?php if ($p['short_desc']): ?><p class="lead"><?= e($p['short_desc']) ?></p><?php endif; ?>
    <?php if (!empty($stats) && $stats['n'] >= 3): ?><p class="mute">میانگین امتیاز خریداران تأییدشده: <b><?= e(fa_num($stats['avg'])) ?> از ۱۰</b> (<?= e(fa_num($stats['n'])) ?> نظر)</p><?php endif; ?>
    <div class="buy"><span class="price big"><?= e(money($p['price'])) ?></span><?= buy_form($p, $owned) ?></div>
  </div>
  <div class="phero-m"><?= $p['image'] ? '<img src="' . e(upload_url($p['image'])) . '" alt="">' : logo($theme === 'green' ? 'logo-easytrade' : 'logo-axr-mark', 'pc-mark') ?></div>
</section>
<?php foreach ($secs as [$h, $body]): ?><section class="wrap block"><h2><?= e($h) ?></h2><div class="prose"><?= $body ?></div></section><?php endforeach; ?>
<?php if (!$secs) echo '<section class="wrap block">' . empty_state('اطلاعات کامل این محصول به‌زودی منتشر می‌شود.') . '</section>'; ?>
<?php if ($faq): ?><section class="wrap block"><h2>پرسش‌های متداول</h2><?= $faq ?></section><?php endif; ?>
<?php if ($reviews): ?><section class="wrap block"><div class="sec-h"><h2>نظرات هنرجویان</h2><a class="link" href="<?= e(url('/reviews')) ?>">همه نظرات</a></div><div class="grid g3"><?php foreach ($reviews as $r) echo review_card($r); ?></div></section><?php endif; ?>
<p class="wrap disc">دوره‌ها آموزشی هستند و مشاوره سرمایه‌گذاری یا تضمین سود نیستند. <a href="<?= e(url('/disclaimer')) ?>">هشدار ریسک معاملات</a></p>
<section class="wrap sec"><div class="cta"><h2><?= e($p['title']) ?></h2><p class="price big"><?= e(money($p['price'])) ?></p><div class="row"><?= buy_form($p, $owned) ?></div></div></section>
