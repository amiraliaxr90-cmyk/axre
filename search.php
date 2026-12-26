<section class="wrap sec"><h1 class="h-l">جست‌وجو</h1><form class="inline" method="get" action="<?= e(url('/search')) ?>"><input name="q" value="<?= e($q) ?>" placeholder="عبارت مورد نظر" maxlength="80" autofocus><button class="btn btn-primary">جست‌وجو</button></form>
<?php if ($q !== ''): ?><h2 class="h-m" style="margin-top:28px">نتایج برای «<?= e($q) ?>»</h2>
<?php if ($prods): ?><div class="grid g3"><?php foreach ($prods as $p) echo product_card($p); ?></div><?php endif; ?>
<?php if ($arts): ?><div class="grid g3" style="margin-top:20px"><?php foreach ($arts as $a) echo article_card($a); ?></div><?php endif; ?>
<?php if (!$arts && !$prods) echo empty_state('نتیجه‌ای پیدا نشد.'); endif; ?></section>
