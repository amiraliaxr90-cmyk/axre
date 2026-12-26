<?php
$menu = [['/admin', 'داشبورد', null], ['/admin/orders', 'سفارش‌ها', 'orders.view'], ['/admin/payments', 'پرداخت‌ها', 'payments.view'], ['/admin/reports', 'گزارش فروش', 'reports.view'],
 ['/admin/courses', 'دوره‌ها', 'products.manage'], ['/admin/tools', 'ابزارها', 'products.manage'], ['/admin/access', 'دسترسی خریداران', 'access.manage'], ['/admin/discounts', 'تخفیف‌ها', 'discounts.manage'],
 ['/admin/referrals', 'کدهای معرف', 'referrals.manage'], ['/admin/commissions', 'پورسانت‌ها', 'commissions.manage'], ['/admin/users', 'کاربران', 'users.manage'], ['/admin/wallet', 'شارژ کیف پول', 'users.manage'], ['/admin/roles', 'نقش‌ها و دسترسی‌ها', 'roles.manage'],
 ['/admin/articles', 'مقالات', 'articles.manage'], ['/admin/categories', 'دسته‌بندی‌ها', 'articles.manage'], ['/admin/tags', 'برچسب‌ها', 'articles.manage'], ['/admin/seo', 'داشبورد سئو', 'seo.view'], ['/admin/campaigns', 'کمپین‌های فصلی', 'campaigns.manage'], ['/admin/ads', 'تبلیغات', 'ads.manage'], ['/admin/gift', 'کمپین دعوت و بنر', 'campaigns.manage'],
 ['/admin/students', 'پروفایل هنرجویان', 'students.manage'], ['/admin/team', 'اعضای تیم', 'team.manage'], ['/admin/reviews', 'نظرات', 'reviews.manage'], ['/admin/reviewreports', 'گزارش نظرها', 'reviews.manage'], ['/admin/pages', 'صفحات ثابت', 'pages.manage'], ['/admin/faqs', 'پرسش‌های متداول', 'pages.manage'], ['/admin/events', 'مدیریت ایونت‌ها', 'events.manage'], ['/admin/evregs', 'شرکت‌کنندگان ایونت', 'events.manage'], ['/admin/event-stats', 'آمار ایونت‌ها', 'events.manage'], ['/admin/system', 'تنظیمات سیستم', 'system.manage'], ['/admin/networks', 'شبکه‌های رمزارز', 'system.manage'], ['/admin/settings', 'محتوا و تنظیمات', null], ['/admin/messages', 'پیام‌ها', 'messages.manage'],
 ['/admin/tickets', 'تیکت‌ها', 'tickets.manage'], ['/admin/logs', 'گزارش فعالیت', 'logs.view']];
$path = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(BASE)), '/');
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title><?= e($title ?? 'مدیریت') ?> | مدیریت AXR</title><link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>"><link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>"></head>
<body class="adm"><div class="adm-wrap">
<aside class="adm-side" id="adm-side"><a class="brand" href="<?= e(url('/admin')) ?>"><?= logo('logo-axr', 'h-logo') ?><span class="brand-t">ADMIN</span></a>
<nav><?php foreach ($menu as [$href, $l, $perm]) { if ($perm && !can($perm)) continue; if ($href === '/admin/settings' && !can('settings.manage') && !can('content.manage')) continue;
  $on = $href === '/admin' ? $path === '/admin' : ($path === $href || str_starts_with($path, $href . '/')); ?><a class="<?= $on ? 'on' : '' ?>" href="<?= e(url($href)) ?>"><?= e($l) ?></a><?php } ?></nav>
<div class="adm-foot"><a href="<?= e(url('/')) ?>" target="_blank">مشاهده سایت</a><form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn btn-text btn-sm">خروج (<?= e(user()['name']) ?>)</button></form></div></aside>
<div class="adm-main"><div class="adm-top"><button class="burger" id="adm-burger" aria-label="منو"><span></span><span></span></button><h1><?= e($title ?? '') ?></h1></div>
<?php foreach (flashes() as [$ft, $fm]): ?><div class="flash f-<?= $ft === 'ok' ? 'ok' : 'err' ?>"><?= e($fm) ?></div><?php endforeach; ?>
<?= $content ?></div></div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script></body></html>
