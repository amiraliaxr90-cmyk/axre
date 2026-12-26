<?php
declare(strict_types=1);

function product_card(array $p): string {
    $href = url(($p['type'] === 'course' ? '/courses/' : '/tools/') . $p['slug']);
    $green = $p['theme'] === 'green'; $tc = in_array($p['theme'], ['green', 'purple'], true) ? $p['theme'] : 'red';
    $media = $p['image'] ? '<img src="' . e(upload_url($p['image'])) . '" alt="" loading="lazy">' : logo($green ? 'logo-easytrade' : 'logo-axr-mark', 'pc-mark');
    $n = (int)ceil((int)$p['price'] / INVITE_GIFT);
    $hint = gift_on() && $n >= 1 && $n <= INVITE_MAX ? '<small class="pc-hint">با ' . e(fa_num($n)) . ' دعوت موفق، رایگان</small>' : '';
    return '<article class="pcard is-' . $tc . '" data-price="' . (int)$p['price'] . '"><a class="pc-media" href="' . e($href) . '" tabindex="-1" aria-hidden="true">' . $media . '<em>' . ($p['type'] === 'course' ? 'دوره' : 'ابزار') . '</em></a>'
        . '<div class="pc-body"><h3><a href="' . e($href) . '">' . e($p['title']) . '</a></h3>'
        . ($p['short_desc'] ? '<p>' . e($p['short_desc']) . '</p>' : '')
        . '<div class="pc-foot"><div><span class="price">' . e(money($p['price'])) . '</span>' . $hint . '</div><a class="btn btn-primary btn-sm" href="' . e($href) . '">' . e(t('btn.details')) . '</a></div></div></article>';
}
function buy_form(array $p, bool $owned = false): string {
    if ($owned) return '<a class="btn btn-primary" href="' . e(url('/dashboard/products')) . '">مشاهده در حساب من</a>';
    return '<form method="post" action="' . e(url('/cart/add')) . '">' . csrf_field() . '<input type="hidden" name="product_id" value="' . (int)$p['id'] . '"><button class="btn btn-primary" type="submit" data-evt="add_to_cart" data-item="' . e($p['slug']) . '">' . e(t('btn.buy')) . '</button></form>';
}
function status_badge(string $s, string $label): string {
    $c = ['paid' => 'ok', 'success' => 'ok', 'answered' => 'ok', 'approved' => 'ok', 'failed' => 'bad', 'cancelled' => 'bad', 'rejected' => 'bad', 'refunded' => 'bad', 'pending' => 'warn', 'awaiting_review' => 'warn', 'open' => 'warn', 'initiated' => 'warn'][$s] ?? 'mute';
    return '<span class="badge b-' . $c . '">' . e($label) . '</span>';
}
function bullet_list(?string $s, string $tag = 'ul'): string {
    $l = lines($s); if (!$l) return '';
    return '<' . $tag . ' class="plist">' . implode('', array_map(fn($x) => '<li>' . e($x) . '</li>', $l)) . '</' . $tag . '>';
}
function faq_html(?string $s): string {
    $out = ''; foreach (faq_items($s) as [$qq, $aa]) $out .= '<details class="faq"><summary>' . e($qq) . '</summary><div>' . nl2br(e($aa)) . '</div></details>';
    return $out;
}
function review_card(array $r): string {
    $m = '';
    if ($r['media_type'] === 'image' && $r['media_path']) $m = '<img src="' . e(upload_url($r['media_path'])) . '" alt="" loading="lazy">';
    if ($r['media_type'] === 'video' && $r['media_path']) $m = '<video src="' . e(upload_url($r['media_path'])) . '" controls preload="none"></video>';
    $name = e($r['author_name']);
    if (!empty($r['profile_slug'])) $name = '<a href="' . e(url('/students/' . $r['profile_slug'])) . '">' . $name . '</a>';
    $badge = !empty($r['verified']) ? '<span class="badge b-ok">خرید تأییدشده</span> ' : '';
    $rate = isset($r['rating']) && $r['rating'] !== null ? '<div class="rate" aria-label="امتیاز ' . (int)$r['rating'] . ' از ۱۰">' . e(fa_num((int)$r['rating'])) . ' از ۱۰</div>' : '';
    $rep = !empty($r['verified']) ? '<details class="rep"><summary>گزارش</summary><form method="post" action="' . e(url('/review/' . (int)$r['id'] . '/report')) . '">' . csrf_field() . '<input type="hidden" name="back" value="' . e(current_path()) . '"><input name="reason" maxlength="300" placeholder="دلیل گزارش" required><button class="btn btn-ghost btn-sm">ارسال</button></form></details>' : '';
    return '<figure class="rcard">' . $m . $rate . ($r['body'] ? '<blockquote>' . nl2br(e($r['body'])) . '</blockquote>' : '') . '<figcaption>' . $badge . $name . ($r['category'] ? '<small>' . e($r['category']) . '</small>' : '') . '</figcaption>' . $rep . '</figure>';
}
function empty_state(string $msg, string $cta = ''): string { return '<div class="empty"><p>' . e($msg) . '</p>' . $cta . '</div>'; }
function pager(int $page, int $pages): string {
    if ($pages < 2) return '';
    $q = $_GET; $o = '<nav class="pager">';
    for ($i = 1; $i <= $pages; $i++) { $q['page'] = $i; $o .= '<a class="' . ($i === $page ? 'on' : '') . '" href="?' . e(http_build_query($q)) . '">' . fa_num($i) . '</a>'; }
    return $o . '</nav>';
}
