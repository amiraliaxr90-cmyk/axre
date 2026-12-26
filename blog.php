<?php
declare(strict_types=1);

const ART_VISIBLE = "a.status = 'published' AND a.published_at IS NOT NULL AND a.published_at <= ?";
function art_cols(): string { return 'a.*, c.slug AS cat_slug, c.title AS cat_title'; }
function read_minutes(string $body): int { return max(1, (int)ceil(word_count($body) / 180)); }
function article_card(array $a): string {
    $u = url('/blog/' . $a['slug']);
    $img = $a['cover_image'] ? '<a class="ac-img" href="' . e($u) . '" tabindex="-1" aria-hidden="true"><img src="' . e(upload_url($a['cover_image'])) . '" alt="' . e($a['cover_alt'] ?: $a['title']) . '" loading="lazy" width="640" height="360"></a>' : '';
    return '<article class="acard">' . $img . '<div class="ac-b">' . (!empty($a['cat_title']) ? '<small class="chip-s">' . e($a['cat_title']) . '</small>' : '') . '<h3><a href="' . e($u) . '">' . e($a['title']) . '</a></h3>'
        . ($a['excerpt'] ? '<p>' . e($a['excerpt']) . '</p>' : '') . '<div class="meta">' . e(jdate($a['published_at'])) . ' · ' . e(fa_num(read_minutes((string)$a['body']))) . ' دقیقه مطالعه</div></div></article>';
}
function page_blog(): void {
    $now = now(); $page = max(1, (int)($_GET['page'] ?? 1)); $per = 12;
    $total = (int)val('SELECT COUNT(*) FROM articles a WHERE ' . ART_VISIBLE, [$now]);
    $list = rows('SELECT ' . art_cols() . ' FROM articles a LEFT JOIN categories c ON c.id = a.category_id WHERE ' . ART_VISIBLE . ' ORDER BY a.published_at DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), [$now]);
    $featured = $page === 1 ? rows('SELECT ' . art_cols() . ' FROM articles a LEFT JOIN categories c ON c.id = a.category_id WHERE a.is_featured = 1 AND ' . ART_VISIBLE . ' ORDER BY a.published_at DESC LIMIT 3', [$now]) : [];
    $cats = rows('SELECT c.*, (SELECT COUNT(*) FROM articles a WHERE a.category_id = c.id AND ' . ART_VISIBLE . ') AS n FROM categories c ORDER BY c.sort', [$now]);
    $canon = $page > 1 ? '/blog?page=' . $page : '/blog';
    render('blog/index', ['title' => 'مجله آموزشی AXR', 'list' => $list, 'featured' => $featured, 'cats' => $cats, 'page' => $page, 'pages' => (int)ceil($total / $per), 'cat' => null,
        'seo' => ['title' => 'مجله آموزشی AXR | آموزش ترید، فارکس و مدیریت سرمایه', 'desc' => 'مقالات آموزشی فارسی درباره ترید، بازارهای مالی، تحلیل تکنیکال، مدیریت سرمایه و روان‌شناسی معامله‌گری.', 'canonical' => $canon,
            'jsonld' => [breadcrumb_schema([['خانه', '/'], ['مجله', '/blog']])]]]);
}
function page_blog_category(array $a): void {
    $c = row('SELECT * FROM categories WHERE slug = ?', [$a['slug']]); if (!$c) abort(404);
    $now = now(); $page = max(1, (int)($_GET['page'] ?? 1)); $per = 12;
    $total = (int)val('SELECT COUNT(*) FROM articles a WHERE a.category_id = ? AND ' . ART_VISIBLE, [$c['id'], $now]);
    $list = rows('SELECT ' . art_cols() . ' FROM articles a LEFT JOIN categories c ON c.id = a.category_id WHERE a.category_id = ? AND ' . ART_VISIBLE . ' ORDER BY a.published_at DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), [$c['id'], $now]);
    $cats = rows('SELECT c.*, (SELECT COUNT(*) FROM articles a WHERE a.category_id = c.id AND ' . ART_VISIBLE . ') AS n FROM categories c ORDER BY c.sort', [$now]);
    $path = '/blog/category/' . $c['slug'];
    render('blog/index', ['title' => $c['title'], 'list' => $list, 'featured' => [], 'cats' => $cats, 'page' => $page, 'pages' => (int)ceil($total / $per), 'cat' => $c,
        'seo' => ['title' => $c['title'] . ' | مجله AXR', 'desc' => $c['description'] ?: ('مقالات آموزشی دسته ' . $c['title']), 'canonical' => $page > 1 ? $path . '?page=' . $page : $path, 'robots' => $total ? null : 'noindex,follow',
            'jsonld' => [breadcrumb_schema([['خانه', '/'], ['مجله', '/blog'], [$c['title'], $path]])]]]);
}
function page_tag(array $a): void {
    $t = row('SELECT * FROM tags WHERE slug = ?', [$a['slug']]); if (!$t) abort(404);
    $list = rows('SELECT ' . art_cols() . ' FROM articles a LEFT JOIN categories c ON c.id = a.category_id JOIN article_tags x ON x.article_id = a.id WHERE x.tag_id = ? AND ' . ART_VISIBLE . ' ORDER BY a.published_at DESC LIMIT 30', [$t['id'], now()]);
    render('blog/index', ['title' => 'برچسب: ' . $t['title'], 'list' => $list, 'featured' => [], 'cats' => [], 'page' => 1, 'pages' => 1, 'cat' => ['title' => 'برچسب: ' . $t['title'], 'description' => ''],
        'seo' => ['title' => 'برچسب ' . $t['title'] . ' | مجله AXR', 'desc' => 'مقالات مرتبط با ' . $t['title'], 'canonical' => '/blog/tag/' . $t['slug'], 'robots' => 'noindex,follow']]);
}
function page_article(array $a): void {
    $art = row('SELECT ' . art_cols() . ' FROM articles a LEFT JOIN categories c ON c.id = a.category_id WHERE a.slug = ?', [$a['slug']]);
    if (!$art) abort(404);
    $visible = $art['status'] === 'published' && $art['published_at'] && $art['published_at'] <= now();
    $preview = false;
    if (!$visible) { if (user() && can('articles.manage')) $preview = true; else abort(404); }
    $toc = []; $html = md((string)$art['body'], $toc);
    $faq = faq_items($art['faq']);
    $tags = rows('SELECT t.* FROM tags t JOIN article_tags x ON x.tag_id = t.id WHERE x.article_id = ?', [$art['id']]);
    $related = rows('SELECT ' . art_cols() . ' FROM articles a LEFT JOIN categories c ON c.id = a.category_id WHERE a.id <> ? AND a.category_id <=> ? AND ' . ART_VISIBLE . ' ORDER BY a.published_at DESC LIMIT 3', [$art['id'], $art['category_id'], now()]);
    $prev = row('SELECT slug, title FROM articles a WHERE a.published_at < ? AND ' . ART_VISIBLE . ' ORDER BY a.published_at DESC LIMIT 1', [$art['published_at'] ?? now(), now()]);
    $next = row('SELECT slug, title FROM articles a WHERE a.published_at > ? AND ' . ART_VISIBLE . ' ORDER BY a.published_at ASC LIMIT 1', [$art['published_at'] ?? now(), now()]);
    $prod = $art['related_product_id'] ? row('SELECT * FROM products WHERE id = ? AND status = 1', [$art['related_product_id']]) : null;
    $path = '/blog/' . $art['slug']; $canon = $art['canonical_url'] ?: $path;
    $crumbs = [['خانه', '/'], ['مجله', '/blog']]; if ($art['cat_slug']) $crumbs[] = [$art['cat_title'], '/blog/category/' . $art['cat_slug']]; $crumbs[] = [$art['title'], $path];
    $author = $art['author_name'] ? ['@type' => 'Person', 'name' => $art['author_name']] : ['@id' => full_url('/') . '#org'];
    $ld = [org_schema(), breadcrumb_schema($crumbs), array_filter([
        '@type' => 'BlogPosting', 'headline' => $art['title'], 'description' => $art['seo_description'] ?: $art['excerpt'], 'inLanguage' => 'fa-IR', 'mainEntityOfPage' => full_url($path),
        'image' => $art['cover_image'] ? [full_url('/' . ltrim(parse_url(upload_url($art['cover_image']), PHP_URL_PATH), '/'))] : null,
        'datePublished' => iso($art['published_at']), 'dateModified' => iso($art['updated_pub_at'] ?: $art['published_at']), 'author' => $author, 'publisher' => ['@id' => full_url('/') . '#org'],
        'keywords' => $art['primary_keyword'] ?: null]), faq_schema($faq)];
    render('blog/article', ['title' => $art['title'], 'a' => $art, 'html' => $html, 'toc' => $toc, 'faq' => $faq, 'tags' => $tags, 'related' => $related, 'prev' => $prev, 'next' => $next, 'prod' => $prod, 'preview' => $preview, 'crumbs' => $crumbs,
        'seo' => ['title' => $art['seo_title'] ?: ($art['title'] . ' | AXR'), 'desc' => $art['seo_description'] ?: $art['excerpt'], 'canonical' => $canon, 'type' => 'article',
            'robots' => ($preview || $art['noindex']) ? 'noindex,follow' : null, 'image' => $art['cover_image'] ? upload_url($art['cover_image']) : null, 'jsonld' => $ld]]);
}
function page_search(): void {
    $qs = trim((string)($_GET['q'] ?? '')); $arts = $prods = [];
    if (mb_strlen($qs) >= 2) {
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $qs) . '%';
        $arts = rows('SELECT ' . art_cols() . ' FROM articles a LEFT JOIN categories c ON c.id = a.category_id WHERE ' . ART_VISIBLE . ' AND (a.title LIKE ? OR a.excerpt LIKE ? OR a.body LIKE ?) ORDER BY a.published_at DESC LIMIT 20', [now(), $like, $like, $like]);
        $prods = rows('SELECT * FROM products WHERE status = 1 AND (title LIKE ? OR short_desc LIKE ?) ORDER BY sort', [$like, $like]);
    }
    render('pages/search', ['title' => 'جست‌وجو', 'q' => $qs, 'arts' => $arts, 'prods' => $prods, 'seo' => ['robots' => 'noindex,follow']]);
}
function page_static(array $a): void {
    $p = row('SELECT * FROM pages WHERE slug = ? AND status = 1', [$a['slug']]); if (!$p) abort(404);
    $toc = []; render('pages/static', ['title' => $p['title'], 'p' => $p, 'html' => md((string)$p['body'], $toc),
        'seo' => ['title' => $p['seo_title'] ?: ($p['title'] . ' | AXR'), 'desc' => $p['seo_description'], 'canonical' => '/' . $p['slug'], 'jsonld' => [breadcrumb_schema([['خانه', '/'], [$p['title'], '/' . $p['slug']]])]]]);
}
function page_faq(): void {
    $items = array_map(fn($r) => [$r['question'], $r['answer']], rows('SELECT * FROM faqs WHERE status = 1 ORDER BY sort, id'));
    render('pages/faq', ['title' => 'پرسش‌های متداول', 'items' => $items, 'seo' => ['title' => 'پرسش‌های متداول | AXR', 'desc' => 'پاسخ پرسش‌های رایج درباره دوره‌ها، خرید، دسترسی و پشتیبانی AXR.', 'canonical' => '/faq', 'jsonld' => [breadcrumb_schema([['خانه', '/'], ['پرسش‌های متداول', '/faq']]), faq_schema($items)]]]);
}

// ---------- فایل‌های موتور جست‌وجو ----------
function sitemap_urls(): array {
    $u = [['/', null], ['/courses', null], ['/blog', null], ['/about', null], ['/contact', null], ['/reviews', null], ['/tools', null]];
    $now = now();
    try { $dv = setting('event_default_slug', 'axr-open-week'); foreach (rows('SELECT slug, updated_at FROM events WHERE is_published = 1') as $ev) $u[] = [$ev['slug'] === $dv ? '/event' : '/event/' . $ev['slug'], $ev['updated_at']]; } catch (Throwable $e) {}
    foreach (rows("SELECT slug, type FROM products WHERE status = 1") as $p) $u[] = [($p['type'] === 'course' ? '/courses/' : '/tools/') . $p['slug'], null];
    try {
        foreach (rows('SELECT slug, published_at, updated_pub_at FROM articles a WHERE ' . ART_VISIBLE . ' AND a.noindex = 0 AND (a.canonical_url IS NULL OR a.canonical_url = \'\')', [$now]) as $a) $u[] = ['/blog/' . $a['slug'], $a['updated_pub_at'] ?: $a['published_at']];
        foreach (rows('SELECT c.slug FROM categories c WHERE EXISTS (SELECT 1 FROM articles a WHERE a.category_id = c.id AND ' . ART_VISIBLE . ')', [$now]) as $c) $u[] = ['/blog/category/' . $c['slug'], null];
        foreach (rows("SELECT slug, updated_at FROM pages WHERE status = 1") as $p) $u[] = ['/' . $p['slug'], $p['updated_at']];
        if ((int)val('SELECT COUNT(*) FROM faqs WHERE status = 1')) $u[] = ['/faq', null];
        foreach (rows("SELECT sp.slug, sp.updated_at FROM student_profiles sp WHERE sp.is_public = 1 AND sp.status = 'approved' AND EXISTS (SELECT 1 FROM product_access pa WHERE pa.user_id = sp.user_id AND pa.status = 1)") as $s) $u[] = ['/students/' . $s['slug'], $s['updated_at']];
        if ((int)val("SELECT COUNT(*) FROM student_profiles WHERE is_public = 1 AND status = 'approved'")) $u[] = ['/students', null];
    } catch (Throwable $e) {}
    return $u;
}
function get_sitemap(): void {
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach (sitemap_urls() as [$p, $lm]) echo '<url><loc>' . e(full_url($p)) . '</loc>' . ($lm ? '<lastmod>' . e(date('c', strtotime($lm))) . '</lastmod>' : '') . '</url>';
    echo '</urlset>';
}
function get_robots(): void {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /dashboard\nDisallow: /cart\nDisallow: /checkout\nDisallow: /order/\nDisallow: /payment/\nDisallow: /login\nDisallow: /register\nDisallow: /forgot\nDisallow: /reset/\nDisallow: /search\n\nSitemap: " . full_url('/sitemap.xml') . "\n";
}
function get_llms(): void {
    header('Content-Type: text/plain; charset=utf-8');
    $o = "# AXR MONEY\n\n> AXR مجموعه‌ای آموزشی در حوزه معامله‌گری و بازارهای مالی است. محصول آموزشی AXR EASY TRADE از طریق وب‌سایت " . full_url('/') . " ارائه می‌شود. محتوای سایت آموزشی است و مشاوره سرمایه‌گذاری نیست.\n\n## دوره‌ها\n";
    foreach (rows("SELECT title, slug, short_desc FROM products WHERE status = 1 AND type = 'course' ORDER BY sort") as $p) $o .= '- [' . $p['title'] . '](' . full_url('/courses/' . $p['slug']) . ')' . ($p['short_desc'] ? ': ' . $p['short_desc'] : '') . "\n";
    $o .= "\n## مقالات آموزشی\n";
    try { foreach (rows('SELECT slug, title FROM articles a WHERE ' . ART_VISIBLE . ' AND a.noindex = 0 ORDER BY a.published_at DESC LIMIT 50', [now()]) as $a) $o .= '- [' . $a['title'] . '](' . full_url('/blog/' . $a['slug']) . ")\n"; } catch (Throwable $e) {}
    $o .= "\n## صفحات مهم\n- [درباره AXR](" . full_url('/about') . ")\n- [تماس](" . full_url('/contact') . ")\n- [هشدار ریسک](" . full_url('/disclaimer') . ")\n- [سیاست انتشار محتوا](" . full_url('/editorial-policy') . ")\n";
    echo $o;
}

function st_privacy(): void { page_static(['slug' => 'privacy']); }
function st_terms(): void { page_static(['slug' => 'terms']); }
function st_editorial(): void { page_static(['slug' => 'editorial-policy']); }
function st_disclaimer(): void { page_static(['slug' => 'disclaimer']); }
