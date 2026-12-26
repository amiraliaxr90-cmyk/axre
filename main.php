<?php
$theme = $theme ?? 'black'; $loader = $loader ?? ($theme === 'green' ? 'green' : 'axr'); $withIntro = $withIntro ?? false;
$u = user(); $cartN = cart_count();
$nav = [['/', 'nav.home'], ['/courses', 'nav.academy'], ['/blog', 'nav.blog'], ['/tools', 'nav.tools'], ['/about', 'nav.about'], ['/contact', 'nav.contact']];
$path = current_path();
?><!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<?php
$seo = $seo ?? [];
$camp = active_campaign(); $campTheme = $camp ? preg_replace('/[^a-z]/', '', (string)$camp['theme']) : '';
$sTitle = $seo['title'] ?? (($title ?? 'AXR MONEY') . ' | AXR MONEY');
$sDesc = $seo['desc'] ?? setting('home_intro', 'AXR MONEY: دوره‌های آموزشی ترید و معامله‌گری، ابزارهای معاملاتی و مجله آموزشی فارسی.');
$sCanon = full_url($seo['canonical'] ?? $path);
$sRobots = $seo['robots'] ?? (private_path($path) ? 'noindex,nofollow' : 'index,follow,max-image-preview:large');
$sImg = $seo['image'] ?? null; $sImg = $sImg ? (preg_match('#^https?://#', $sImg) ? $sImg : full_url('/' . ltrim(parse_url($sImg, PHP_URL_PATH) ?: '', '/'))) : full_url('/assets/img/og-default.png');
?>
<title><?= e($sTitle) ?></title>
<meta name="description" content="<?= e(mb_substr((string)$sDesc, 0, 300)) ?>">
<meta name="robots" content="<?= e($sRobots) ?>">
<link rel="canonical" href="<?= e($sCanon) ?>">
<meta property="og:locale" content="fa_IR"><meta property="og:site_name" content="AXR MONEY"><meta property="og:type" content="<?= e($seo['type'] ?? 'website') ?>">
<meta property="og:title" content="<?= e($sTitle) ?>"><meta property="og:description" content="<?= e(mb_substr((string)$sDesc, 0, 200)) ?>"><meta property="og:url" content="<?= e($sCanon) ?>"><meta property="og:image" content="<?= e($sImg) ?>">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="<?= e($sTitle) ?>"><meta name="twitter:description" content="<?= e(mb_substr((string)$sDesc, 0, 200)) ?>"><meta name="twitter:image" content="<?= e($sImg) ?>">
<?php if (setting('gsc_verification')): ?><meta name="google-site-verification" content="<?= e(setting('gsc_verification')) ?>"><?php endif; ?>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script>
(function(){var d=document.documentElement,s=window.sessionStorage;try{
if(s.getItem('axr_ld_<?= e($loader) ?>'))d.classList.add('ld-skip');
if(s.getItem('axr_intro'))d.classList.add('intro-off');}catch(e){}
d.classList.add('js');})();
</script>
<?= !empty($seo['jsonld']) ? jsonld($seo['jsonld']) : '' ?>
<noscript><style>#loader{display:none!important}.intro{display:none!important}</style></noscript>
</head>
<body class="theme-<?= e($theme) ?><?= $campTheme ? ' camp camp-' . e($campTheme) : '' ?>" data-loader="<?= e($loader) ?>"<?= $campTheme === 'yalda' ? ' data-snow="1"' : '' ?>>
<?= site_banner() ?>
<div id="loader" aria-hidden="true">
  <?php if ($loader === 'green'): ?><div class="ld ld-green"><?= logo('logo-easytrade') ?></div>
  <?php else: ?><div class="ld ld-axr"><?= logo('logo-axr') ?></div><?php endif; ?>
</div>
<a class="skip-link" href="#main-content">رفتن به محتوا</a>
<?php if ($camp && $camp['announcement']): ?><div class="camp-bar" role="region" aria-label="اعلان کمپین"><span class="cb-ico" aria-hidden="true"><?= $campTheme === 'yalda' ? '🍉' : '✦' ?></span><span><?= e($camp['announcement']) ?><?php if ($camp['discount_code']): ?> کد تخفیف: <b class="ltr"><?= e($camp['discount_code']) ?></b><?php endif; ?></span><?php if ($camp['cta_text'] && $camp['cta_url']): ?><a href="<?= e(preg_match('#^https?://#', $camp['cta_url']) ? $camp['cta_url'] : url($camp['cta_url'])) ?>"><?= e($camp['cta_text']) ?></a><?php endif; ?></div><?php endif; ?>
<header class="hdr" id="hdr">
  <div class="wrap hdr-in">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="AXR MONEY"><?= logo('logo-axr', 'h-logo') ?><span class="brand-t">MONEY</span></a>
    <nav class="nav" id="nav" aria-label="منوی اصلی">
      <?php foreach ($nav as [$href, $k]): $on = $href === '/' ? $path === '/' : str_starts_with($path, $href); ?>
        <a href="<?= e(url($href)) ?>" class="<?= $on ? 'on' : '' ?>"><?= e(t($k)) ?></a>
      <?php endforeach; ?>
      <div class="nav-acts-m">
        <?php if ($u): ?><a href="<?= e(url('/dashboard')) ?>"><?= e(t('nav.dashboard')) ?></a><?php if (is_staff()): ?><a href="<?= e(url('/admin')) ?>"><?= e(t('nav.admin')) ?></a><?php endif; else: ?><a href="<?= e(url('/login')) ?>"><?= e(t('nav.login')) ?></a><?php endif; ?>
      </div>
    </nav>
    <div class="hdr-acts">
      <a class="cart-btn" href="<?= e(url('/cart')) ?>" aria-label="<?= e(t('nav.cart')) ?>"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2l2.4 11h10.2L20 7H6.2"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="17" cy="19.5" r="1.3"/></svg><?php if ($cartN): ?><b><?= e(fa_num($cartN)) ?></b><?php endif; ?></a>
      <?php if ($u): ?>
        <a class="btn btn-ghost btn-sm hide-m" href="<?= e(url('/dashboard')) ?>"><?= e(t('nav.dashboard')) ?></a>
        <?php if (is_staff()): ?><a class="btn btn-ghost btn-sm hide-m" href="<?= e(url('/admin')) ?>"><?= e(t('nav.admin')) ?></a><?php endif; ?>
      <?php else: ?><a class="btn btn-primary btn-sm hide-m" href="<?= e(url('/login')) ?>"><?= e(t('nav.login')) ?></a><?php endif; ?>
      <button class="burger" id="burger" aria-label="منو" aria-expanded="false" aria-controls="nav"><span></span><span></span></button>
    </div>
  </div>
</header>
<?php if ($withIntro) require ROOT . '/app/views/partials/intro.php'; ?>
<main id="main-content">
<?php foreach (flashes() as [$ft, $fm]): ?><div class="wrap"><div class="flash f-<?= $ft === 'ok' ? 'ok' : 'err' ?>" role="status"><?= e($fm) ?></div></div><?php endforeach; ?>
<?= $content ?>
</main>
<footer class="ftr">
  <div class="wrap ftr-grid">
    <div class="ftr-brand">
      <?= logo('logo-axr', 'f-logo') ?>
      <p><?= e(setting('footer_text', 'AXR MONEY')) ?></p>
      <?php foreach (['telegram_url' => 'تلگرام', 'instagram_url' => 'اینستاگرام', 'youtube_url' => 'یوتیوب', 'whatsapp_url' => 'واتساپ'] as $k => $l): if (setting($k)): ?><a class="soc" rel="noopener" target="_blank" href="<?= e(setting($k)) ?>"><?= e($l) ?></a><?php endif; endforeach; ?>
      <div class="enamad" id="enamad" data-fb="<?= e(url('/enamad-logo')) ?>">
<a referrerpolicy='origin' target='_blank' href='https://trustseal.enamad.ir/?id=9339322&Code=GIqqhvJCNag0NY8Cnnm76hP0CD0TCL8B'>
<img referrerpolicy='origin' src='https://trustseal.enamad.ir/logo.aspx?id=9339322&Code=GIqqhvJCNag0NY8Cnnm76hP0CD0TCL8B' alt='' style='cursor:pointer' code='GIqqhvJCNag0NY8Cnnm76hP0CD0TCL8B'>
</a>
        <a class="enamad-fb" rel="noopener" target="_blank" href="https://trustseal.enamad.ir/?id=9339322&amp;Code=GIqqhvJCNag0NY8Cnnm76hP0CD0TCL8B">استعلام نشان اعتماد الکترونیکی</a>
      </div>
    </div>
    <div><h4><?= e(t('footer.links')) ?></h4>
      <?php foreach (array_merge($nav, [['/reviews', 'nav.reviews'], ['/students', 'nav.students'], ['/faq', 'nav.faq'], ['/login', 'nav.login']]) as [$href, $k]): ?><a href="<?= e(url($href)) ?>"><?= e(t($k)) ?></a><?php endforeach; ?>
      <h4 class="f-h2">قوانین و اطلاعات</h4><a href="<?= e(url('/disclaimer')) ?>">هشدار ریسک معاملات</a><a href="<?= e(url('/editorial-policy')) ?>">سیاست انتشار محتوا</a>
      <?php try { foreach (rows("SELECT slug, title FROM pages WHERE status = 1 AND slug IN ('privacy','terms')") as $fp): ?><a href="<?= e(url('/' . $fp['slug'])) ?>"><?= e($fp['title']) ?></a><?php endforeach; } catch (Throwable $x) {} ?>
    </div>
    <div><h4><?= e(t('footer.contact')) ?></h4>
      <?php foreach (['contact_phone', 'contact_email', 'contact_address', 'contact_hours'] as $k) if (setting($k)): ?><span><?= e(setting($k)) ?></span><?php endif; ?>
    </div>
  </div>
  <div class="wrap ftr-bot"><span>© <?= e(fa_num(date('Y'))) ?> <?= e(t('footer.rights')) ?></span><span class="ltr">AXRE.ir</span></div>
</footer>
<?php $ga = setting('ga4_id'); if (preg_match('/^G-[A-Z0-9]{4,}$/', $ga)): ?><div class="consent" id="consent" hidden><span>برای بهبود سایت از آمار ناشناس (Google Analytics) استفاده می‌کنیم. اطلاعات شخصی شما ارسال نمی‌شود.</span><button class="btn btn-primary btn-sm" id="c-yes" type="button">قبول</button><button class="btn btn-ghost btn-sm" id="c-no" type="button">رد</button></div>
<script>window.AXR_GA = <?= json_encode($ga) ?>;</script><?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
