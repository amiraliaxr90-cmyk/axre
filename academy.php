<section class="wrap sec"><h1 class="h-l">آکادمی AXR</h1>
<?php if ($courses): ?><?= product_grid($courses) ?><?php else: echo empty_state(t('empty')); endif; ?></section>
