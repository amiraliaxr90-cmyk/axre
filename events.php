<?php
declare(strict_types=1);

/* ============================================================
 * AXRE EVENTS — صفحه عمومی /event، ثبت‌نام، مدیریت شرکت‌کنندگان و آمار
 * ============================================================ */

// ---------- عمومی ----------
function page_event(array $a = []): void {
    ev_capture_attribution();
    $slug = $a['slug'] ?? null;
    $preview = $slug !== null && is_staff() && can('events.manage');
    $ev = ev_find($slug, $preview); if (!$ev) abort(404);
    $u = user(); $parts = $u ? preg_split('/\s+/u', trim((string)$u['name']), 2) : ['', ''];
    $pre = ['first_name' => old('first_name') ?: ($parts[0] ?? ''), 'last_name' => old('last_name') ?: ($parts[1] ?? ''), 'phone' => old('phone') ?: ($u['phone'] ?? '')];
    $desc = trim(preg_replace('/\s+/u', ' ', (string)$ev['description']));
    render('pages/event', ['title' => $ev['title'], 'ev' => $ev, 'st' => ev_state($ev), 'pre' => $pre, 'opts' => ev_opts(), 'ft' => ev_form_token(), 'preview' => $preview && (int)$ev['is_published'] !== 1,
        'seo' => ['title' => $ev['title'] . ' | ' . ($ev['subtitle'] ?: 'AXR MONEY'), 'desc' => mb_substr($desc, 0, 200), 'canonical' => '/event' . (($slug !== null && $slug !== setting('event_default_slug', 'axr-open-week')) ? '/' . $ev['slug'] : ''),
            'image' => $ev['banner'] ? upload_url($ev['banner']) : null,
            'jsonld' => [['@type' => 'Event', 'name' => $ev['title'], 'description' => mb_substr($desc, 0, 300), 'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode', 'eventStatus' => 'https://schema.org/EventScheduled',
                'isAccessibleForFree' => true, 'organizer' => ['@type' => 'Organization', 'name' => 'AXR MONEY', 'url' => full_url('/')], 'location' => ['@type' => 'VirtualLocation', 'url' => full_url('/event')]]
                + ($ev['starts_at'] ? ['startDate' => date('c', strtotime((string)$ev['starts_at']))] : [])]]], 'event');
}

function post_event_register(array $a): void {
    $ev = ev_find($a['slug']); if (!$ev) abort(404);
    $back = '/event/' . $ev['slug']; $fail = function (string $m) use ($back) { keep_old($_POST); flash('err', $m); redirect($back); };
    if (!empty($_POST['website'])) redirect($back); // honeypot (ربات‌ها)
    $age = ev_form_token_age((string)($_POST['ft'] ?? ''));
    if ($age === null || $age < 3 || $age > 7200) $fail('لطفاً صفحه را یک‌بار تازه کنید و دوباره تلاش کنید.');
    if (!throttle('evreg', 3)) $fail('لطفاً چند ثانیه صبر کنید و دوباره تلاش کنید.');
    $iph = hash_hmac('sha256', client_ip(), (string)cfg('secret', ''));
    if ((int)val('SELECT COUNT(*) FROM event_regs WHERE ip_hash = ? AND created_at > ?', [$iph, date('Y-m-d H:i:s', time() - 3600)]) >= 10) $fail('تعداد ثبت‌نام از این شبکه زیاد است. بعداً تلاش کنید.');
    if (!ev_state($ev)['open']) $fail('ثبت‌نام این ایونت در حال حاضر باز نیست.');

    $first = trim((string)($_POST['first_name'] ?? '')); $last = trim((string)($_POST['last_name'] ?? '')); $phone = phone_clean((string)($_POST['phone'] ?? ''));
    $err = [];
    foreach (['first_name' => [$first, 'نام'], 'last_name' => [$last, 'نام خانوادگی']] as [$v, $l]) {
        if (mb_strlen($v) < 2 || mb_strlen($v) > 60 || !preg_match('/^[\p{L}][\p{L}\s\x{200C}.\'-]*$/u', $v)) $err[] = $l . ' را درست وارد کنید (فقط حروف).';
    }
    if ($phone === '') $err[] = 'شماره موبایل معتبر نیست (مثل ۰۹۱۲۳۴۵۶۷۸۹).';
    if (empty($_POST['consent'])) $err[] = 'برای ثبت‌نام باید اطلاعیه حریم خصوصی را بپذیرید.';
    $opts = ev_opts(); $vals = [];
    foreach ($opts as $f => $list) {
        $v = (string)($_POST[$f] ?? '');
        if ($v !== '' && !isset($list[$v])) $err[] = 'یکی از گزینه‌ها معتبر نیست.';
        $vals[$f] = $v !== '' && isset($list[$v]) ? $v : null;
    }
    if ($err) $fail(implode(' ', array_unique($err)));

    $at = ev_attribution(); $u = user(); $code = ''; $dup = false;
    $pdo = db(); $pdo->beginTransaction();
    try {
        $e = row('SELECT * FROM events WHERE id = ? FOR UPDATE', [$ev['id']]);
        if (!$e || !ev_state($e)['open']) { $pdo->rollBack(); $fail('ثبت‌نام این ایونت بسته شد یا ظرفیت تکمیل است.'); }
        if (val('SELECT 1 FROM event_regs WHERE event_id = ? AND phone = ?', [$ev['id'], $phone])) $dup = true;
        for ($i = 0; !$dup && $i < 6; $i++) {
            $code = 'AXR-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 8));
            try {
                q('INSERT INTO event_regs (reg_code, event_id, first_name, last_name, phone, age_range, has_traded, level, market, reason, heard_from, source, utm_source, utm_medium, utm_campaign, utm_content, user_id, status, consent_at, ip_hash, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$code, $ev['id'], $first, $last, $phone, $vals['age_range'], $vals['has_traded'], $vals['level'], $vals['market'], $vals['reason'], $vals['heard_from'],
                     $at['source'] ?: null, $at['utm_source'] ?: null, $at['utm_medium'] ?: null, $at['utm_campaign'] ?: null, $at['utm_content'] ?: null, $u['id'] ?? null, 'registered', now(), $iph, now()]);
                break;
            } catch (PDOException $x) {
                if (($x->errorInfo[1] ?? 0) !== 1062) throw $x;
                if (str_contains($x->getMessage(), 'uq_evreg_phone')) { $dup = true; break; }
                $code = ''; // برخورد کد؛ دوباره تلاش
            }
        }
        if ($dup || $code === '') { $pdo->rollBack(); $fail($dup ? 'با این شماره قبلاً برای این ایونت ثبت‌نام شده است.' : 'ثبت‌نام انجام نشد؛ دوباره تلاش کنید.'); }
        $pdo->commit();
    } catch (Throwable $x) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $x; }

    try {
        notify_text("🎟 ثبت‌نام جدید ایونت\n\nایونت: " . $ev['title'] . "\nنام: " . $first . ' ' . $last . "\nموبایل: " . $phone . "\nزمان: " . jdate(now(), true) . "\nشناسه ثبت‌نام: " . $code . "\nمنبع: " . ($at['source'] ?: 'مستقیم') . "\n\nمشاهده: " . full_url('/admin/evregs'));
        queue_kick();
    } catch (Throwable $x) {}
    clear_old();
    $_SESSION['ev_done'] = ['slug' => $ev['slug'], 'code' => $code, 'name' => $first];
    redirect('/event/' . $ev['slug'] . '/done');
}

function page_event_done(array $a): void {
    $d = $_SESSION['ev_done'] ?? null;
    if (!$d || $d['slug'] !== $a['slug']) redirect('/event/' . $a['slug']);
    $ev = ev_find($a['slug']); if (!$ev) abort(404);
    $tg = ev_tg_url_ok((string)$ev['telegram_url']) ? (string)$ev['telegram_url'] : '';
    render('pages/event_done', ['title' => 'ثبت‌نام انجام شد', 'ev' => $ev, 'd' => $d, 'tg' => $tg, 'seo' => ['robots' => 'noindex,nofollow', 'title' => 'ثبت‌نام انجام شد | ' . $ev['title']]], 'event');
}

// ---------- مدیریت ----------
function hook_event(array &$d, int $id, array &$err, array $old): void {
    if (isset($d['slug']) && !preg_match('/^[a-z0-9][a-z0-9-]{1,78}$/', (string)$d['slug'])) $err[] = 'نشانی ایونت فقط حروف انگلیسی کوچک، عدد و خط تیره باشد.';
    elseif (!empty($d['slug']) && val('SELECT 1 FROM events WHERE slug = ? AND id <> ?', [$d['slug'], $id])) $err[] = 'این نشانی قبلاً برای ایونت دیگری استفاده شده است.';
    if (!empty($d['telegram_url']) && !ev_tg_url_ok((string)$d['telegram_url'])) $err[] = 'لینک تلگرام باید https و از t.me باشد (مثل https://t.me/yourchannel).';
    $d['updated_at'] = now();
}

function admin_evreg(array $a): void {
    require_perm('events.manage');
    $r = row('SELECT r.*, e.title AS event_title, e.slug AS event_slug FROM event_regs r JOIN events e ON e.id = r.event_id WHERE r.id = ?', [$a['id']]); if (!$r) abort(404);
    $u = $r['user_id'] ? row('SELECT id, name FROM users WHERE id = ?', [$r['user_id']]) : null;
    $buyer = row("SELECT COUNT(*) n, COALESCE(SUM(o.total),0) s FROM users u JOIN orders o ON o.user_id = u.id AND o.status = 'paid' AND o.paid_at >= ? WHERE u.phone = ?", [$r['created_at'], $r['phone']]);
    log_activity('admin.evreg_view', 'event_reg', (int)$r['id']);
    adm('evreg', ['title' => 'شرکت‌کننده ' . $r['reg_code'], 'r' => $r, 'opts' => ev_opts(), 'stats' => ev_status_opts(), 'user' => $u, 'buyer' => $buyer]);
}
function admin_evreg_update(array $a): void {
    require_perm('events.manage');
    $r = row('SELECT id, status FROM event_regs WHERE id = ?', [$a['id']]); if (!$r) abort(404);
    $st = (string)($_POST['status'] ?? ''); $note = trim((string)($_POST['admin_note'] ?? ''));
    if (!isset(ev_status_opts()[$st])) { flash('err', 'وضعیت نامعتبر است.'); redirect('/admin/evregs/' . $r['id']); }
    if (mb_strlen($note) > 2000) { flash('err', 'یادداشت بیش از حد طولانی است.'); redirect('/admin/evregs/' . $r['id']); }
    q('UPDATE event_regs SET status = ?, admin_note = ?, updated_at = ? WHERE id = ?', [$st, $note !== '' ? $note : null, now(), $r['id']]);
    log_activity('admin.evreg_update', 'event_reg', (int)$r['id'], $r['status'] . '>' . $st);
    flash('ok', 'ذخیره شد.'); redirect('/admin/evregs/' . $r['id']);
}

function ev_bars(array $rows, array $labels = []): string {
    if (!$rows) return '<p class="mute small">هنوز داده‌ای ثبت نشده است.</p>';
    $max = max(array_map(fn($r) => (int)$r['n'], $rows)) ?: 1; $tot = array_sum(array_map(fn($r) => (int)$r['n'], $rows)) ?: 1; $h = '<div class="bars">';
    foreach ($rows as $r) {
        $k = (string)$r['k']; $l = $k === '_' ? 'نامشخص / پاسخ داده نشده' : ($labels[$k] ?? $k); $n = (int)$r['n'];
        $h .= '<div class="bar"><span class="bl">' . e($l) . '</span><span class="bt"><i style="width:' . round($n / $max * 100) . '%"></i></span><b>' . e(fa_num((string)$n)) . ' (' . e(fa_num((string)round($n / $tot * 100))) . '٪)</b></div>';
    }
    return $h . '</div>';
}
function admin_event_stats(): void {
    require_perm('events.manage');
    $evId = (int)($_GET['ev'] ?? 0); $base = $evId ? 'r.event_id = ?' : '1 = 1'; $p = $evId ? [$evId] : [];
    $S = [];
    $S['total'] = (int)val("SELECT COUNT(*) FROM event_regs r WHERE $base", $p);
    $S['today'] = (int)val("SELECT COUNT(*) FROM event_regs r WHERE $base AND DATE(r.created_at) = ?", array_merge($p, [date('Y-m-d')]));
    $S['week'] = (int)val("SELECT COUNT(*) FROM event_regs r WHERE $base AND DATE(r.created_at) >= ?", array_merge($p, [date('Y-m-d', strtotime('-6 days'))]));
    $days = array_column(rows("SELECT DATE(r.created_at) d, COUNT(*) n FROM event_regs r WHERE $base AND DATE(r.created_at) >= ? GROUP BY DATE(r.created_at)", array_merge($p, [date('Y-m-d', strtotime('-29 days'))])), 'n', 'd');
    $S['daily'] = []; for ($i = 29; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i days")); $S['daily'][] = ['d' => $d, 'n' => (int)($days[$d] ?? 0)]; }
    foreach (['has_traded', 'age_range', 'market', 'level', 'reason', 'heard_from', 'source', 'status'] as $col)
        $S[$col] = rows("SELECT COALESCE(NULLIF(r.$col, ''), '_') k, COUNT(*) n FROM event_regs r WHERE $base GROUP BY k ORDER BY n DESC", $p);
    $sales = row("SELECT COUNT(*) orders, COALESCE(SUM(t.total),0) total, COUNT(DISTINCT t.uid) buyers FROM (SELECT DISTINCT o.id oid, o.total total, o.user_id uid FROM event_regs r JOIN users u ON u.phone = r.phone JOIN orders o ON o.user_id = u.id AND o.status = 'paid' AND o.paid_at >= r.created_at WHERE $base) t", $p);
    $bySrc = rows("SELECT t.src, COUNT(DISTINCT t.uid) buyers, COALESCE(SUM(t.total),0) total FROM (SELECT DISTINCT COALESCE(NULLIF(r.source,''),'direct') src, o.id oid, o.total total, o.user_id uid FROM event_regs r JOIN users u ON u.phone = r.phone JOIN orders o ON o.user_id = u.id AND o.status = 'paid' AND o.paid_at >= r.created_at WHERE $base) t GROUP BY t.src ORDER BY total DESC", $p);
    $regBySrc = array_column(rows("SELECT COALESCE(NULLIF(r.source,''),'direct') src, COUNT(*) n FROM event_regs r WHERE $base GROUP BY src", $p), 'n', 'src');
    adm('event_stats', ['title' => 'آمار ایونت‌ها', 'S' => $S, 'sales' => $sales, 'bySrc' => $bySrc, 'regBySrc' => $regBySrc, 'opts' => ev_opts(), 'stOpts' => ev_status_opts(), 'evId' => $evId,
        'events' => array_column(rows('SELECT id, title FROM events ORDER BY id DESC'), 'title', 'id')]);
}
