<?php
declare(strict_types=1);

function products_of(string $type): array {
    return rows("SELECT p.*" . ($type === 'course' ? ", c.category" : "") . " FROM products p " . ($type === 'course' ? "LEFT JOIN courses c ON c.product_id = p.id " : "") . "WHERE p.type = ? AND p.status = 1 ORDER BY p.sort, p.id", [$type]);
}
function page_home(): void {
    $courses = products_of('course'); $tools = products_of('tool');
    $reviews = reviews_list('r.status = 1', [], 'ORDER BY r.sort, r.id DESC LIMIT 6');
    $stats = [
        'هنرجوی دارای دسترسی' => (int)val('SELECT COUNT(DISTINCT user_id) FROM product_access WHERE status = 1'),
        'دوره فعال' => count($courses), 'ابزار معاملاتی' => count($tools),
        'نظر ثبت‌شده' => (int)val('SELECT COUNT(*) FROM reviews WHERE status = 1'),
    ];
    render('pages/home', ['title' => 'AXR MONEY', 'courses' => $courses, 'tools' => $tools, 'reviews' => $reviews, 'stats' => array_filter($stats), 'withIntro' => true,
        'seo' => ['title' => 'AXR MONEY | آموزش ترید و معامله‌گری — دوره AXR EASY TRADE', 'desc' => setting('home_intro', 'AXR MONEY: دوره‌های آموزشی ترید و معامله‌گری، ابزارهای معاملاتی و مجله آموزشی فارسی.'), 'canonical' => '/',
            'jsonld' => [org_schema(), ['@type' => 'WebSite', '@id' => full_url('/') . '#site', 'url' => full_url('/'), 'name' => 'AXR MONEY', 'inLanguage' => 'fa-IR', 'publisher' => ['@id' => full_url('/') . '#org'],
                'potentialAction' => ['@type' => 'SearchAction', 'target' => full_url('/search') . '?q={search_term_string}', 'query-input' => 'required name=search_term_string']]]]]);
}
function page_about(): void {
    render('pages/about', ['seo' => ['desc' => 'آشنایی با AXR: داستان شکل‌گیری، اهداف و تیم مجموعه آموزشی AXR MONEY.'], 'title' => 'درباره AXR', 'team' => rows('SELECT * FROM team_members WHERE status = 1 ORDER BY sort, id')]);
}
function page_academy(): void { render('pages/academy', ['seo' => ['title' => 'دوره‌های آموزشی ترید AXR | جامع ترید، ایزی ترید و روان‌شناسی', 'desc' => 'فهرست دوره‌های آموزشی AXR: دوره جامع ترید، AXR EASY TRADE و روان‌شناسی ترید و مدیریت سرمایه.', 'canonical' => '/courses', 'jsonld' => [breadcrumb_schema([['خانه', '/'], ['دوره‌ها', '/courses']])]], 'title' => 'دوره‌های AXR', 'courses' => products_of('course')]); }
function page_tools(): void { render('pages/tools', ['seo' => ['desc' => 'ابزارها و محصولات معاملاتی AXR.'], 'title' => 'ابزارهای معاملاتی AXR', 'tools' => products_of('tool')]); }
function page_product(array $a, string $type): void {
    $p = row('SELECT * FROM products WHERE slug = ? AND type = ? AND status = 1', [$a['slug'], $type]);
    if (!$p) abort(404);
    $d = row($type === 'course' ? 'SELECT * FROM courses WHERE product_id = ?' : 'SELECT * FROM tools WHERE product_id = ?', [$p['id']]) ?: [];
    $reviews = reviews_list('r.status = 1', [], 'ORDER BY r.sort, r.id DESC LIMIT 3');
    $owned = user() ? user_owns((int)user()['id'], (int)$p['id']) : false;
    $base = ($type === 'course' ? '/courses/' : '/tools/') . $p['slug']; $st = review_stats((int)$p['id']);
    $desc = $p['short_desc'] ?: ($p['title'] . ' | محصول آموزشی AXR');
    $node = ['@type' => $type === 'course' ? 'Course' : 'Product', 'name' => $p['title'], 'description' => $desc, 'url' => full_url($base), 'inLanguage' => 'fa-IR',
        'provider' => ['@id' => full_url('/') . '#org'], 'brand' => ['@type' => 'Brand', 'name' => 'AXR'],
        'offers' => ['@type' => 'Offer', 'price' => (string)((int)$p['price'] * 10), 'priceCurrency' => 'IRR', 'availability' => 'https://schema.org/InStock', 'url' => full_url($base)]];
    if ($type === 'course') $node['hasCourseInstance'] = ['@type' => 'CourseInstance', 'courseMode' => 'online'];
    if ($st['n'] >= 3) $node['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => (string)$st['avg'], 'bestRating' => '10', 'worstRating' => '1', 'ratingCount' => (string)$st['n']];
    $faq = faq_items($d['faq'] ?? '');
    render('pages/product', ['title' => $p['title'], 'p' => $p, 'd' => $d, 'reviews' => $reviews, 'owned' => $owned, 'isCourse' => $type === 'course', 'stats' => $st,
        'seo' => ['title' => $p['title'] . ' | ' . ($type === 'course' ? 'دوره آموزشی AXR' : 'ابزار AXR'), 'desc' => $desc, 'canonical' => $base, 'image' => $p['image'] ? upload_url($p['image']) : null,
            'jsonld' => [org_schema(), breadcrumb_schema([['خانه', '/'], [$type === 'course' ? 'دوره‌ها' : 'ابزارها', $type === 'course' ? '/courses' : '/tools'], [$p['title'], $base]]), $node, faq_schema($faq)]]]);
}
function page_course(array $a): void { page_product($a, 'course'); }
function page_tool(array $a): void { page_product($a, 'tool'); }
function page_reviews(): void {
    $cat = trim((string)($_GET['cat'] ?? ''));
    $cats = array_column(rows("SELECT DISTINCT category FROM reviews WHERE status = 1 AND category IS NOT NULL AND category <> '' ORDER BY category"), 'category');
    $list = $cat !== '' ? reviews_list('r.status = 1 AND r.category = ?', [$cat]) : reviews_list();
    render('pages/reviews', ['seo' => ['desc' => 'نظرهای هنرجویان AXR؛ نظرهای دارای نشان «خرید تأییدشده» توسط خریداران ثبت شده‌اند.', 'canonical' => '/reviews'], 'title' => 'نظرات هنرجویان', 'list' => $list, 'cats' => $cats, 'cat' => $cat]);
}
function page_contact(): void { render('pages/contact', ['title' => 'تماس با ما', 'seo' => ['desc' => 'راه‌های ارتباط با AXR و فرم ارسال پیام.']]); }
function post_contact(): void {
    $n = trim((string)($_POST['name'] ?? '')); $em = trim((string)($_POST['email'] ?? '')); $ph = en_num(trim((string)($_POST['phone'] ?? ''))); $m = trim((string)($_POST['message'] ?? ''));
    $err = [];
    if (mb_strlen($n) < 2 || mb_strlen($n) > 120) $err[] = 'نام را وارد کنید.';
    if ($em === '' && $ph === '') $err[] = 'ایمیل یا شماره تماس را وارد کنید.';
    if ($em !== '' && !filter_var($em, FILTER_VALIDATE_EMAIL)) $err[] = 'ایمیل معتبر نیست.';
    if ($ph !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $ph)) $err[] = 'شماره تماس معتبر نیست.';
    if (mb_strlen($m) < 5 || mb_strlen($m) > 3000) $err[] = 'متن پیام باید بین ۵ تا ۳۰۰۰ نویسه باشد.';
    if (!empty($_POST['website'])) redirect('/contact'); // honeypot
    if (!$err && !throttle('contact', 20)) $err[] = 'لطفاً کمی صبر کنید و دوباره تلاش کنید.';
    if ($err) { keep_old($_POST); flash('err', implode(' ', $err)); redirect('/contact'); }
    q('INSERT INTO contact_messages (name, email, phone, message, created_at) VALUES (?,?,?,?,?)', [$n, $em ?: null, $ph ?: null, $m, now()]);
    flash('ok', 'پیام شما ثبت شد. در اولین فرصت پاسخ می‌دهیم.'); clear_old(); redirect('/contact');
}

// ---------- Cart ----------
function page_cart(): void { render('pages/cart', ['title' => 'سبد خرید', 'c' => cart_totals()]); }
function post_cart_add(): void {
    $id = (int)($_POST['product_id'] ?? 0);
    $p = row('SELECT id, title FROM products WHERE id = ? AND status = 1', [$id]);
    if (!$p) abort(404);
    if (user() && user_owns((int)user()['id'], $id)) { flash('err', 'این محصول را قبلاً خریداری کرده‌اید.'); redirect('/dashboard/products'); }
    $_SESSION['cart'] = array_values(array_unique(array_merge(cart_ids(), [$id])));
    flash('ok', '«' . $p['title'] . '» به سبد خرید اضافه شد.'); redirect('/cart');
}
function post_cart_remove(): void {
    $id = (int)($_POST['product_id'] ?? 0);
    $_SESSION['cart'] = array_values(array_filter(cart_ids(), fn($x) => $x !== $id));
    if (!cart_ids()) unset($_SESSION['discount']);
    redirect('/cart');
}
function post_cart_discount(): void {
    if (($_POST['remove'] ?? '') === '1') { unset($_SESSION['discount']); redirect('/cart'); }
    $code = strtoupper(trim((string)($_POST['code'] ?? '')));
    $sub = array_sum(array_map(fn($i) => (int)$i['price'], cart_items()));
    [$d, $err] = find_discount($code, $sub);
    if ($d) { $_SESSION['discount'] = $d['code']; flash('ok', 'کد تخفیف اعمال شد.'); } else flash('err', $err);
    redirect('/cart');
}

// ---------- Checkout / payment ----------
function get_callback(array $a): void {
    $gw = gateway($a['gw']); if (!$gw || $gw->key() === 'manual') abort(404);
    $in = $_POST + $_GET;
    $auth = (string)($in['Authority'] ?? ($in['trackId'] ?? ($in['transactionId'] ?? '')));
    $pay = $auth !== '' ? row('SELECT * FROM payments WHERE gateway = ? AND authority = ?', [$gw->key(), $auth]) : null;
    if (!$pay && $gw->key() === 'snappay' && !empty($in['paymentToken']) && is_string($in['paymentToken']))
        $pay = row('SELECT * FROM payments WHERE gateway = ? AND raw_response LIKE ?', ['snappay', '%' . str_replace(['%', '_'], ['\\%', '\\_'], $in['paymentToken']) . '%']);
    if (!$pay) abort(404, 'تراکنش پیدا نشد.');
    $o = row('SELECT * FROM orders WHERE id = ?', [$pay['order_id']]);
    if ($pay['status'] === 'success' || $o['status'] === 'paid') redirect('/order/' . $o['public_no']);
    if ((int)$pay['amount'] !== (int)$o['total']) { q("UPDATE payments SET status = 'failed' WHERE id = ?", [$pay['id']]); abort(400, 'مبلغ تراکنش با سفارش مطابقت ندارد.'); }
    $v = $gw->verify($pay, $in);
    if ($v['ok']) {
        try { finalize_order_paid((int)$o['id'], (int)$pay['id'], $v['ref_id'] ?? ''); flash('ok', 'پرداخت با موفقیت انجام شد.'); }
        catch (PDOException $e) { flash('err', 'این تراکنش قبلاً ثبت شده است.'); }
    } else {
        q("UPDATE payments SET status = 'failed', raw_response = ? WHERE id = ?", [$v['raw'] ?? ($v['error'] ?? null), $pay['id']]);
        q("UPDATE orders SET status = 'failed' WHERE id = ? AND status <> 'paid'", [$o['id']]);
        flash('err', $v['error'] ?? 'پرداخت ناموفق بود.');
    }
    redirect('/order/' . $o['public_no']);
}
function load_own_order(string $no): array {
    require_login();
    $o = row('SELECT * FROM orders WHERE public_no = ?', [$no]);
    if (!$o || ((int)$o['user_id'] !== (int)user()['id'] && !can('orders.view'))) abort(404);
    return $o;
}
function page_order(array $a): void {
    $o = load_own_order($a['no']);
    $items = rows('SELECT oi.*, pa.access_link FROM order_items oi LEFT JOIN product_access pa ON pa.product_id = oi.product_id AND pa.user_id = ? WHERE oi.order_id = ?', [$o['user_id'], $o['id']]);
    $pay = row('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$o['id']]);
    render('pages/order', ['title' => 'سفارش ' . $o['public_no'], 'o' => $o, 'items' => $items, 'pay' => $pay, 's' => order_snapshot($o)]);
}
function page_manual(array $a): void {
    $o = load_own_order($a['no']);
    $pay = row("SELECT * FROM payments WHERE order_id = ? AND gateway = 'manual' ORDER BY id DESC LIMIT 1", [$o['id']]);
    if (!$pay || $o['status'] === 'paid') redirect('/order/' . $o['public_no']);
    render('pages/manual', ['title' => 'پرداخت دستی', 'o' => $o, 'pay' => $pay]);
}
function post_manual(array $a): void {
    $o = load_own_order($a['no']);
    $code = trim(en_num((string)($_POST['tracking'] ?? '')));
    $pay = row("SELECT * FROM payments WHERE order_id = ? AND gateway = 'manual' ORDER BY id DESC LIMIT 1", [$o['id']]);
    if (!$pay || $o['status'] === 'paid') redirect('/order/' . $o['public_no']);
    if (!preg_match('/^[A-Za-z0-9\-]{4,60}$/', $code)) { flash('err', 'کد پیگیری معتبر نیست.'); redirect('/order/' . $o['public_no'] . '/manual'); }
    q("UPDATE payments SET tracking_code = ?, status = 'pending' WHERE id = ?", [$code, $pay['id']]);
    q("UPDATE orders SET status = 'awaiting_review', submitted_at = ? WHERE id = ? AND status = 'pending'", [now(), $o['id']]);
    order_event((int)$o['id'], 'pending', 'awaiting_review', (int)user()['id'], 'ثبت کد پیگیری (روش قدیمی)'); order_changed((int)$o['id'], 'submitted');
    log_activity('payment.manual_submit', 'order', (int)$o['id'], $code);
    flash('ok', 'کد پیگیری ثبت شد. پس از بررسی، دسترسی شما فعال می‌شود.'); redirect('/order/' . $o['public_no']);
}

/** لوگوی رسمی اینماد: اگر مرورگر مستقیم از trustseal.enamad.ir نتوانست بگیرد، سرور همان تصویر رسمی را دریافت و ۲۴ ساعت کش می‌کند. */
function get_enamad_logo(): void {
    $dir = ROOT . '/storage/cache'; $f = $dir . '/enamad-logo.bin';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (!is_file($f) || filemtime($f) < time() - 86400) {
        $r = http_request('GET', 'https://trustseal.enamad.ir/logo.aspx?id=9339322&Code=GIqqhvJCNag0NY8Cnnm76hP0CD0TCL8B', ['Referer: ' . full_url('/'), 'Accept: image/*'], null, 10);
        $mime = $r['body'] !== '' ? (new finfo(FILEINFO_MIME_TYPE))->buffer($r['body']) : '';
        if ($r['err'] === '' && $r['code'] === 200 && strlen($r['body']) < 300000 && in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)) @file_put_contents($f, $r['body']);
    }
    if (!is_file($f)) abort(404);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f);
    header('Content-Type: ' . $mime); header('Content-Length: ' . filesize($f)); header('X-Content-Type-Options: nosniff'); header('Cache-Control: public, max-age=3600');
    readfile($f); exit;
}
