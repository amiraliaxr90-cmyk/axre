<?php
declare(strict_types=1);

function cart_ids(): array { return array_values(array_unique(array_map('intval', $_SESSION['cart'] ?? []))); }
function cart_items(): array {
    $ids = cart_ids(); if (!$ids) return [];
    $in = implode(',', array_fill(0, count($ids), '?'));
    return rows("SELECT id, type, slug, title, price FROM products WHERE status = 1 AND id IN ($in) ORDER BY sort, id", $ids);
}
function cart_count(): int { return count(cart_ids()); }
function user_owns(int $uid, int $pid): bool { return (bool)val('SELECT 1 FROM product_access WHERE user_id = ? AND product_id = ?', [$uid, $pid]); }

function find_discount(string $code, int $subtotal): array {
    $code = strtoupper(trim($code));
    $d = row('SELECT * FROM discounts WHERE code = ? AND status = 1', [$code]);
    if (!$d) return [null, 'کد تخفیف معتبر نیست.'];
    try {
        $camp = row('SELECT * FROM campaigns WHERE discount_id = ?', [$d['id']]);
        if ($camp) {
            $t = date('Y-m-d');
            $ok = (int)$camp['status'] === 1 && setting('campaign_enabled') === '1' && (int)setting('active_campaign_id') === (int)$camp['id'] && (!$camp['starts_on'] || $camp['starts_on'] <= $t) && (!$camp['ends_on'] || $camp['ends_on'] >= $t);
            if (!$ok) return [null, 'این کد تخفیف در حال حاضر فعال نیست.'];
        }
    } catch (Throwable $e) {}
    if ($d['expires_at'] && $d['expires_at'] < date('Y-m-d')) return [null, 'مهلت استفاده از این کد تمام شده است.'];
    if ($d['max_uses'] !== null && (int)$d['used'] >= (int)$d['max_uses']) return [null, 'ظرفیت استفاده از این کد تمام شده است.'];
    $amt = $d['type'] === 'percent' ? (int)floor($subtotal * min(100, (int)$d['value']) / 100) : (int)$d['value'];
    return [$d + ['amount' => min($amt, $subtotal)], null];
}
function cart_totals(): array {
    $items = cart_items();
    $sub = array_sum(array_map(fn($i) => (int)$i['price'], $items));
    $disc = null; $discAmt = 0;
    if (!empty($_SESSION['discount'])) {
        [$disc, $err] = find_discount($_SESSION['discount'], $sub);
        if ($disc) $discAmt = $disc['amount']; else unset($_SESSION['discount']);
    }
    return ['items' => $items, 'subtotal' => $sub, 'discount' => $disc, 'discount_amount' => $discAmt, 'total' => max(0, $sub - $discAmt)];
}
function resolve_referral(?string $typed, int $uid): ?array {
    $code = strtoupper(trim((string)($typed ?: ($_SESSION['ref'] ?? ''))));
    if ($code === '') return null;
    $r = row('SELECT * FROM referrals WHERE code = ? AND status = 1', [$code]);
    if (!$r || ((int)$r['user_id'] === $uid && $uid > 0)) return null;
    return $r;
}
function new_order_no(): string {
    do { $n = 'AXR-' . date('ymd') . '-' . random_int(10000, 99999); } while (val('SELECT 1 FROM orders WHERE public_no = ?', [$n]));
    return $n;
}
function create_order(int $uid, string $method, ?string $refCode, array $x = []): array {
    $c = cart_totals();
    if (!$c['items']) throw new RuntimeException('سبد خرید خالی است.');
    foreach ($c['items'] as $i) if (user_owns($uid, (int)$i['id'])) throw new RuntimeException('محصول «' . $i['title'] . '» را قبلاً خریداری کرده‌اید.');
    $ids = array_map(fn($i) => (int)$i['id'], $c['items']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    // جلوگیری از سفارش تکراری: سفارش در انتظار تأیید برای همین محصول → ثبت دوباره ممنوع؛ سفارش پرداخت‌نشده قبلی → جایگزین می‌شود
    $dups = rows("SELECT DISTINCT o.id, o.public_no, o.status FROM orders o JOIN order_items oi ON oi.order_id = o.id WHERE o.user_id = ? AND o.status IN ('pending','awaiting_review') AND oi.product_id IN ($in)", array_merge([$uid], $ids));
    foreach ($dups as $d) if ($d['status'] === 'awaiting_review') throw new RuntimeException('برای این محصول سفارش ' . $d['public_no'] . ' در انتظار تأیید مدیر است. نیازی به ثبت دوباره نیست.');
    $ref = resolve_referral($refCode, $uid);
    $want = (int)($x['wallet'] ?? 0);
    $u = user();
    $pdo = db(); $pdo->beginTransaction();
    try {
        foreach ($dups as $d) { q("UPDATE orders SET status = 'cancelled' WHERE id = ? AND status = 'pending'", [$d['id']]); order_event((int)$d['id'], 'pending', 'cancelled', $uid, 'جایگزین‌شده با سفارش جدید'); }
        if ($want > 0) {
            row('SELECT id FROM users WHERE id = ? FOR UPDATE', [$uid]);
            if (wallet_balance($uid) < $want || $want > $c['total']) throw new RuntimeException('موجودی کیف پول تغییر کرده است؛ دوباره تلاش کنید.');
        }
        $no = new_order_no();
        q('INSERT INTO orders (public_no, user_id, subtotal, discount_id, discount_total, total, status, payment_method, referral_id, created_at, customer_name, customer_phone, customer_email, pay_title, pay_network, pay_address, crypto_amount, usdt_rate, payment_snapshot) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$no, $uid, $c['subtotal'], $c['discount']['id'] ?? null, $c['discount_amount'], $c['total'] - $want, 'pending', $method, $ref['id'] ?? null, now(),
             $u['name'] ?? null, $u['phone'] ?? null, $u['email'] ?? null, $x['title'] ?? null, $x['network'] ?? null, $x['address'] ?? null, $x['crypto'] ?? null, $x['rate'] ?? null,
             isset($x['snapshot']) ? json_encode($x['snapshot'], JSON_UNESCAPED_UNICODE) : null]);
        $oid = (int)$pdo->lastInsertId();
        if ($want > 0) q('UPDATE orders SET wallet_used = ? WHERE id = ?', [$want, $oid]);
        foreach ($c['items'] as $i) q('INSERT INTO order_items (order_id, product_id, title, price) VALUES (?,?,?,?)', [$oid, $i['id'], $i['title'], $i['price']]);
        order_event($oid, null, 'pending', $uid, 'ثبت سفارش');
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    log_activity('order.create', 'order', $oid, $no);
    return row('SELECT * FROM orders WHERE id = ?', [$oid]);
}

/** تنها نقطه‌ای که سفارش را «پرداخت‌شده» می‌کند. idempotent است (کلیک چندباره، فروش دوباره یا دسترسی دوباره نمی‌سازد). */
function finalize_order_paid(int $orderId, int $paymentId, string $refId = '', ?int $adminId = null): bool {
    $pdo = db(); $pdo->beginTransaction();
    try {
        $o = row('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
        if (!$o || in_array($o['status'], ['paid', 'refunded'], true)) { $pdo->rollBack(); return false; }
        q("UPDATE orders SET status = 'paid', paid_at = ?, access_status = 'active', approved_by = ?, approved_at = ? WHERE id = ?", [now(), $adminId, $adminId ? now() : null, $orderId]);
        if ($paymentId > 0) q("UPDATE payments SET status = 'success', ref_id = ?, verified_at = ? WHERE id = ?", [$refId !== '' ? $refId : null, now(), $paymentId]);
        foreach (rows('SELECT oi.product_id, p.default_access_link FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?', [$orderId]) as $it) {
            q('INSERT IGNORE INTO product_access (user_id, product_id, order_id, access_link, status, created_at) VALUES (?,?,?,?,1,?)', [$o['user_id'], $it['product_id'], $orderId, $it['default_access_link'], now()]);
            q('UPDATE product_access SET status = 1, order_id = ? WHERE user_id = ? AND product_id = ?', [$orderId, $o['user_id'], $it['product_id']]);
        }
        if ($o['discount_id']) q('UPDATE discounts SET used = used + 1 WHERE id = ?', [$o['discount_id']]);
        if ($o['referral_id']) {
            $rate = (float)val('SELECT commission_rate FROM referrals WHERE id = ?', [$o['referral_id']]);
            $amt = (int)floor((int)$o['total'] * $rate / 100);
            q("INSERT IGNORE INTO commissions (referral_id, order_id, amount, status, created_at) VALUES (?,?,?,'pending',?)", [$o['referral_id'], $orderId, $amt, now()]);
        }
        order_event($orderId, (string)$o['status'], 'paid', $adminId, $adminId ? 'تأیید پرداخت توسط مدیر' : 'تأیید خودکار درگاه');
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    log_activity('order.paid', 'order', $orderId, $o['public_no']);
    order_changed($orderId, 'approved');
    return true;
}

function order_status_label(string $s): string {
    return ['pending' => 'در انتظار پرداخت', 'awaiting_review' => 'در انتظار تأیید مدیر', 'paid' => 'پرداخت‌شده', 'cancelled' => 'لغوشده', 'failed' => 'پرداخت ناموفق', 'rejected' => 'ردشده', 'refunded' => 'مستردشده'][$s] ?? $s;
}
function pay_status_label(string $s): string { return ['initiated' => 'آغاز شده', 'pending' => 'در انتظار', 'success' => 'موفق', 'failed' => 'ناموفق'][$s] ?? $s; }
