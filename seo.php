<?php
declare(strict_types=1);

// ---------- متن ساده (Markdown سبک و امن) ----------
function slugify(string $s): string { $s = trim(mb_strtolower($s)); $s = preg_replace('/[^\p{L}\p{N}]+/u', '-', $s); return trim((string)$s, '-'); }
function md_inline(string $t): string {
    $t = e($t);
    $t = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $t);
    $t = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/[^\s)]*)\)/u', function ($m) {
        $href = html_entity_decode($m[2], ENT_QUOTES); $ext = preg_match('#^https?://#', $href);
        $h = $ext ? $href : url($href);
        return '<a href="' . e($h) . '"' . ($ext ? ' rel="noopener" target="_blank"' : '') . '>' . $m[1] . '</a>';
    }, $t);
    return $t;
}
function md(string $src, ?array &$toc = null): string {
    $toc = []; $out = ''; $lines = preg_split('/\R/u', trim($src)); $n = count($lines); $i = 0; $h = 0;
    while ($i < $n) {
        $l = rtrim($lines[$i]);
        if ($l === '') { $i++; continue; }
        if (preg_match('/^(#{1,3})\s+(.+)$/u', $l, $m)) {
            $lvl = strlen($m[1]) === 3 ? 3 : 2; $id = 'h' . (++$h); $toc[] = [$lvl, $id, $m[2]];
            $out .= "<h$lvl id=\"$id\">" . md_inline($m[2]) . "</h$lvl>"; $i++; continue;
        }
        if (preg_match('/^!\[([^\]]*)\]\(([^\s)]+)(?:\s+"([^"]*)")?\)$/u', $l, $m)) {
            $src2 = $m[2]; $wh = '';
            if (str_starts_with($src2, '/assets/') && is_file(ROOT . $src2) && ($sz = @getimagesize(ROOT . $src2))) $wh = ' width="' . $sz[0] . '" height="' . $sz[1] . '"';
            $href = preg_match('#^https?://#', $src2) ? $src2 : (str_starts_with($src2, '/') ? url($src2) : '');
            if ($href) $out .= '<figure><img src="' . e($href) . '" alt="' . e($m[1]) . '" loading="lazy"' . $wh . '>' . (!empty($m[3]) ? '<figcaption>' . e($m[3]) . '</figcaption>' : '') . '</figure>';
            $i++; continue;
        }
        if ($l[0] === '|') {
            $rows = []; while ($i < $n && trim($lines[$i]) !== '' && trim($lines[$i])[0] === '|') { $rows[] = trim($lines[$i]); $i++; }
            $cells = fn($r) => array_map('trim', explode('|', trim($r, '|')));
            $t = '<div class="tbl-wrap"><table><thead><tr>'; foreach ($cells($rows[0]) as $c) $t .= '<th>' . md_inline($c) . '</th>'; $t .= '</tr></thead><tbody>';
            foreach (array_slice($rows, 1) as $r) { if (preg_match('/^\|[\s\-:|]+\|?$/', $r)) continue; $t .= '<tr>'; foreach ($cells($r) as $c) $t .= '<td>' . md_inline($c) . '</td>'; $t .= '</tr>'; }
            $out .= $t . '</tbody></table></div>'; continue;
        }
        if (preg_match('/^([-*]|\d+\.)\s+/u', $l)) {
            $ord = ctype_digit($l[0]); $tag = $ord ? 'ol' : 'ul'; $out .= "<$tag>";
            while ($i < $n && preg_match('/^([-*]|\d+\.)\s+(.*)$/u', rtrim($lines[$i]), $m)) { $out .= '<li>' . md_inline($m[2]) . '</li>'; $i++; }
            $out .= "</$tag>"; continue;
        }
        if ($l[0] === '>') { $q = []; while ($i < $n && str_starts_with(trim($lines[$i]), '>')) { $q[] = ltrim(substr(trim($lines[$i]), 1)); $i++; } $out .= '<blockquote>' . md_inline(implode(' ', $q)) . '</blockquote>'; continue; }
        $p = [];
        while ($i < $n && trim($lines[$i]) !== '' && !preg_match('/^(#{1,3}\s|\||>|!\[|([-*]|\d+\.)\s)/u', trim($lines[$i]))) { $p[] = trim($lines[$i]); $i++; }
        if (!$p) { $i++; continue; }
        $out .= '<p>' . md_inline(implode(' ', $p)) . '</p>';
    }
    return $out;
}
function word_count(string $s): int { return count(array_filter(preg_split('/[\s\x{200c}]+/u', strip_tags($s)))); }

// ---------- سئو ----------
function private_path(string $path): bool {
    foreach (['/login', '/register', '/forgot', '/reset', '/cart', '/checkout', '/dashboard', '/order', '/payment', '/admin', '/search', '/logout'] as $p) if ($path === $p || str_starts_with($path, $p . '/')) return true;
    return false;
}
function current_path(): string { return '/' . trim(substr((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), strlen(BASE)), '/'); }
function org_schema(): array {
    $same = array_values(array_filter(array_map('setting', ['telegram_url', 'instagram_url', 'youtube_url'])));
    return array_filter(['@type' => 'Organization', '@id' => full_url('/') . '#org', 'name' => 'AXR MONEY', 'alternateName' => ['AXR', 'AXR EASY TRADE'], 'url' => full_url('/'), 'logo' => full_url('/assets/img/og-default.png'), 'sameAs' => $same ?: null]);
}
function breadcrumb_schema(array $items): array {
    $l = []; foreach ($items as $i => [$name, $path]) $l[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => full_url($path)];
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $l];
}
function faq_schema(array $items): ?array {
    if (!$items) return null;
    return ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($x) => ['@type' => 'Question', 'name' => $x[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $x[1]]], $items)];
}
function jsonld(array $nodes): string {
    $nodes = array_values(array_filter($nodes)); if (!$nodes) return '';
    return '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@graph' => $nodes], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}
function iso(?string $dt): ?string { return $dt ? date('c', strtotime($dt)) : null; }

// ---------- کمپین فصلی و تبلیغات ----------
function active_campaign(): ?array {
    static $c = false; if ($c !== false) return $c; $c = null;
    try {
        if (setting('campaign_enabled') === '1') {
            $r = row('SELECT c.*, d.code AS discount_code, d.type AS d_type, d.value AS d_value FROM campaigns c LEFT JOIN discounts d ON d.id = c.discount_id WHERE c.id = ? AND c.status = 1', [(int)setting('active_campaign_id')]);
            $today = date('Y-m-d');
            if ($r && (!$r['starts_on'] || $r['starts_on'] <= $today) && (!$r['ends_on'] || $r['ends_on'] >= $today)) $c = $r;
        }
    } catch (Throwable $e) {}
    return $c;
}
function ad_for(string $placement): string {
    try {
        $t = date('Y-m-d');
        $a = row('SELECT * FROM advertisements WHERE placement = ? AND status = 1 AND (starts_on IS NULL OR starts_on <= ?) AND (ends_on IS NULL OR ends_on >= ?) ORDER BY RAND() LIMIT 1', [$placement, $t, $t]);
    } catch (Throwable $e) { return ''; }
    if (!$a || !preg_match('#^https?://#i', $a['url'])) return '';
    return '<aside class="ad" aria-label="تبلیغ"><small>' . e($a['label'] ?: 'تبلیغ') . '</small><a href="' . e($a['url']) . '" rel="sponsored nofollow noopener" target="_blank">'
        . ($a['image'] ? '<img src="' . e(upload_url($a['image'])) . '" alt="' . e($a['title']) . '" loading="lazy">' : '') . '<span>' . e($a['title']) . '</span></a></aside>';
}
function review_stats(int $productId): array {
    try { $r = row('SELECT COUNT(*) n, AVG(rating) a FROM reviews WHERE status = 1 AND verified = 1 AND rating IS NOT NULL AND product_id = ?', [$productId]); } catch (Throwable $e) { $r = null; }
    return ['n' => (int)($r['n'] ?? 0), 'avg' => round((float)($r['a'] ?? 0), 1)];
}
