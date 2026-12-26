<section class="wrap sec"><h1 class="h-l">درباره AXR</h1>
<?php foreach (['about_story' => 'داستان شکل‌گیری', 'about_intro' => 'معرفی مجموعه', 'about_vision' => 'اهداف و چشم‌انداز'] as $k => $l): if (setting($k)): ?>
  <div class="block"><h2><?= e($l) ?></h2><div class="prose"><?= nl2p(setting($k)) ?></div></div>
<?php endif; endforeach; ?>
<?php if (lines(setting('about_growth'))): ?><div class="block"><h2>مسیر رشد مجموعه</h2><?= bullet_list(setting('about_growth'), 'ol') ?></div><?php endif; ?>
<?php if (!setting('about_story') && !setting('about_intro') && !setting('about_vision')) echo empty_state('محتوای این صفحه به‌زودی منتشر می‌شود.'); ?>
</section>
<?php if ($team): ?><section class="wrap sec"><div class="sec-h"><h2>تیم AXR</h2></div>
  <div class="grid g3"><?php foreach ($team as $m): ?>
    <article class="card team"><?php if ($m['photo']): ?><img src="<?= e(upload_url($m['photo'])) ?>" alt="<?= e($m['name']) ?>" loading="lazy"><?php endif; ?>
    <h3><?= e($m['name']) ?></h3><?php if ($m['role_title']): ?><small><?= e($m['role_title']) ?></small><?php endif; ?><?php if ($m['bio']): ?><p><?= nl2br(e($m['bio'])) ?></p><?php endif; ?></article>
  <?php endforeach; ?></div></section><?php endif; ?>
