<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
foreach (['secure', 'events', 'payments', 'sms', 'rates', 'google', 'notify', 'pay_methods', 'shop', 'wallet', 'view_helpers', 'seo', 'upgrade'] as $f) require ROOT . '/app/' . $f . '.php';
foreach (['pub', 'pay', 'auth', 'dash', 'blog', 'student', 'admin', 'system', 'events'] as $f) require ROOT . '/app/controllers/' . $f . '.php';
function old_academy(array $a = []): void { redirect('/courses' . (isset($a['slug']) ? '/' . $a['slug'] : ''), 301); }
start_session();
header('Content-Type: text/html; charset=utf-8');

if (!empty($_GET['ref']) && preg_match('/^[A-Za-z0-9_-]{3,40}$/', (string)$_GET['ref'])) $_SESSION['ref'] = strtoupper((string)$_GET['ref']);

$routes = [
    ['GET', '/', 'page_home'], ['GET', '/about', 'page_about'], ['GET', '/courses', 'page_academy'], ['GET', '/courses/{slug}', 'page_course'],
    ['GET', '/academy', 'old_academy'], ['GET', '/academy/{slug}', 'old_academy'],
    ['GET', '/blog', 'page_blog'], ['GET', '/blog/category/{slug}', 'page_blog_category'], ['GET', '/blog/tag/{slug}', 'page_tag'], ['GET', '/blog/{slug}', 'page_article'],
    ['GET', '/students', 'page_students'], ['GET', '/students/{slug}', 'page_student'], ['GET', '/search', 'page_search'], ['GET', '/faq', 'page_faq'],
    ['GET', '/privacy', 'st_privacy'], ['GET', '/terms', 'st_terms'], ['GET', '/editorial-policy', 'st_editorial'], ['GET', '/disclaimer', 'st_disclaimer'],
    ['GET', '/sitemap.xml', 'get_sitemap'], ['GET', '/robots.txt', 'get_robots'], ['GET', '/llms.txt', 'get_llms'], ['POST', '/review/{id}/report', 'post_review_report'],
    ['GET', '/dashboard/student', 'dash_student'], ['POST', '/dashboard/student', 'dash_student_save'], ['GET', '/dashboard/review', 'dash_review'], ['POST', '/dashboard/review', 'dash_review_save'],
    ['GET', '/admin/gift', 'admin_gift'], ['POST', '/admin/gift', 'admin_gift_save'],
    ['POST', '/wallet/deposit', 'post_deposit'], ['GET', '/wallet/callback/{gw}', 'get_deposit_callback'],
    ['GET', '/admin/seo', 'admin_seo'], ['GET', '/admin/upgrade', 'admin_upgrade'], ['POST', '/admin/upgrade', 'admin_upgrade_run'], ['POST', '/admin/campaigns/master', 'admin_campaign_master'],
    ['GET', '/tools', 'page_tools'], ['GET', '/tools/{slug}', 'page_tool'], ['GET', '/reviews', 'page_reviews'],
    ['GET', '/contact', 'page_contact'], ['POST', '/contact', 'post_contact'],
    ['GET', '/login', 'page_login'], ['POST', '/login', 'post_login'], ['GET', '/register', 'page_register'], ['POST', '/register', 'post_register'],
    ['GET', '/event', 'page_event'], ['GET', '/event/{slug}', 'page_event'], ['GET', '/event/{slug}/done', 'page_event_done'], ['POST', '/event/{slug}/register', 'post_event_register'], ['GET', '/enamad-logo', 'get_enamad_logo'],
    ['GET', '/otp', 'page_otp'], ['POST', '/otp', 'post_otp_verify'], ['POST', '/otp/login', 'post_otp_login'], ['POST', '/otp/resend', 'post_otp_resend'],
    ['POST', '/logout', 'post_logout'], ['GET', '/forgot', 'page_forgot'], ['POST', '/forgot', 'post_forgot'],
    ['GET', '/reset/{token}', 'page_reset'], ['POST', '/reset/{token}', 'post_reset'],
    ['GET', '/cart', 'page_cart'], ['POST', '/cart/add', 'post_cart_add'], ['POST', '/cart/remove', 'post_cart_remove'], ['POST', '/cart/discount', 'post_cart_discount'],
    ['GET', '/checkout', 'page_checkout'], ['POST', '/checkout', 'post_checkout'], ['GET', '/payment/callback/{gw}', 'get_callback'], ['POST', '/payment/callback/{gw}', 'get_callback'],
    ['GET', '/order/{no}/pay', 'page_pay'], ['POST', '/order/{no}/pay', 'post_pay'], ['GET', '/receipt/{id}', 'get_receipt'], ['GET', '/cron/queue', 'get_cron_queue'],
    ['GET', '/order/{no}', 'page_order'], ['GET', '/order/{no}/manual', 'page_manual'], ['POST', '/order/{no}/manual', 'post_manual'],
    ['GET', '/dashboard', 'dash_overview'], ['GET', '/dashboard/products', 'dash_products'], ['GET', '/dashboard/orders', 'dash_orders'],
    ['GET', '/dashboard/payments', 'dash_payments'], ['GET', '/dashboard/tickets', 'dash_tickets'],
    ['GET', '/dashboard/tickets/new', 'dash_ticket_new'], ['POST', '/dashboard/tickets/new', 'dash_ticket_create'],
    ['GET', '/dashboard/tickets/{id}', 'dash_ticket_view'], ['POST', '/dashboard/tickets/{id}', 'dash_ticket_reply'],
    ['GET', '/dashboard/profile', 'dash_profile'], ['POST', '/dashboard/profile', 'dash_profile_save'], ['GET', '/dashboard/referral', 'dash_referral'],
    ['GET', '/dashboard/wallet', 'dash_wallet'], ['POST', '/dashboard/wallet', 'post_identity'],
    ['GET', '/admin', 'admin_home'],
    ['GET', '/admin/evregs/{id}', 'admin_evreg'], ['POST', '/admin/evregs/{id}/update', 'admin_evreg_update'], ['GET', '/admin/event-stats', 'admin_event_stats'],
    ['GET', '/admin/system', 'admin_system'], ['POST', '/admin/system/queue', 'admin_system_queue'], ['POST', '/admin/system/{sec}/save', 'admin_system_save'], ['POST', '/admin/system/{sec}/test', 'admin_system_test'],
    ['GET', '/admin/orders/{id}', 'admin_order'], ['POST', '/admin/orders/{id}/action', 'admin_order_action'],
    ['GET', '/admin/reports', 'admin_reports'], ['GET', '/admin/roles', 'admin_roles'], ['POST', '/admin/roles', 'admin_roles_save'],
    ['GET', '/admin/settings', 'admin_settings'], ['POST', '/admin/settings', 'admin_settings_save'],
    ['GET', '/admin/tickets/{id}', 'admin_ticket'], ['POST', '/admin/tickets/{id}', 'admin_ticket_post'],
    ['GET', '/admin/{ent}', 'admin_list'], ['GET', '/admin/{ent}/new', 'admin_form'], ['POST', '/admin/{ent}/save', 'admin_save'],
    ['GET', '/admin/{ent}/{id}/edit', 'admin_form'], ['POST', '/admin/{ent}/{id}/delete', 'admin_delete'],
];

$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if (BASE !== '' && str_starts_with($path, BASE)) $path = substr($path, strlen(BASE));
$hadSlash = strlen($path) > 1 && str_ends_with($path, '/');
$path = '/' . trim($path, '/');
if ($hadSlash && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') redirect($path . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''), 301);
$method = $_SERVER['REQUEST_METHOD'] === 'POST' ? 'POST' : 'GET';

wallet_capture();
foreach ($routes as [$m, $pattern, $handler]) {
    if ($m !== $method) continue;
    $re = '#^' . preg_replace(['#\{id\}#', '#\{(\w+)\}#'], ['(?P<id>\d+)', '(?P<${1}>[^/]+)'], $pattern) . '$#u';
    if (!preg_match($re, $path, $mt)) continue;
    if ($method === 'POST' && !str_starts_with($path, '/payment/callback/')) csrf_verify(); // بازگشت درگاه‌ها از بیرون می‌آید؛ اعتبار تراکنش با Verify سمت سرور بررسی می‌شود
    $args = array_filter($mt, 'is_string', ARRAY_FILTER_USE_KEY);
    $handler($args);
    exit;
}
abort(404);
