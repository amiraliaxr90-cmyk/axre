<section class="wrap sec"><h1 class="h-l">نظرات هنرجویان</h1>
<?php if ($cats): ?><div class="chips"><a class="<?= $cat === '' ? 'on' : '' ?>" href="<?= e(url('/reviews')) ?>">همه</a><?php foreach ($cats as $c): ?><a class="<?= $cat === $c ? 'on' : '' ?>" href="<?= e(url('/reviews?cat=' . urlencode($c))) ?>"><?= e($c) ?></a><?php endforeach; ?></div><?php endif; ?>
<?php if ($list): ?><div class="grid g3 masonry"><?php foreach ($list as $r) echo review_card($r); ?></div><?php else: echo empty_state('هنوز نظری منتشر نشده است.'); endif; ?></section>
