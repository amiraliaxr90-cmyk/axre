<?php
declare(strict_types=1);

/* ============================================================
 * نرخ تتر (تومان) و محاسبه مبلغ USDT
 *  قیمت مؤثر = قیمت بازار + افزایش نرخ مدیر
 *  مبلغ پایه  = قیمت محصول (تومان) ÷ قیمت مؤثر
 *  مبلغ نهایی = مبلغ پایه + مبلغ ثابت (USDT)  → رو به بالا تا ۲ رقم اعشار
 * توجه: Nobitex طبق مستندات خودش ممکن است درخواست از خارج ایران را رد کند.
 * اگر روی هاستتان کار نکرد، «منبع سفارشی» یا «نرخ دستی» را در پنل استفاده کنید.
 * ============================================================ */

function json_path_get($data, string $path) {
    foreach (explode('.', $path) as $k) {
        if ($k === '') continue;
        if (is_array($data) && array_key_exists($k, $data)) $data = $data[$k]; else return null;
    }
    return $data;
}
function num_from($v): ?float {
    if (is_int($v) || is_float($v)) return (float)$v;
    if (is_string($v)) { $s = preg_replace('/[^0-9.]/', '', en_num($v)); return $s !== '' && is_numeric($s) ? (float)$s : null; }
    return null;
}

/** دریافت نرخ از منبع انتخابی. @return array{ok:bool,rate?:float,error?:string} (rate = تومان) */
function rate_fetch_remote(): array {
    $src = setting('rate_source', 'nobitex');
    if ($src === 'custom') {
        $url = setting('rate_custom_url'); $path = setting('rate_custom_path');
        if (!preg_match('#^https://#i', $url) || $path === '') return ['ok' => false, 'error' => 'منبع سفارشی کامل تنظیم نشده است (آدرس https و مسیر فیلد).'];
        $r = http_request('GET', $url, ['Accept: application/json'], null, 10);
        if ($r['err'] !== '') return ['ok' => false, 'error' => $r['err']];
        if ($r['code'] < 200 || $r['code'] >= 300) return ['ok' => false, 'error' => 'پاسخ HTTP ' . $r['code']];
        $j = json_decode($r['body'], true);
        $v = is_array($j) ? num_from(json_path_get($j, $path)) : null;
        if ($v === null) return ['ok' => false, 'error' => 'مسیر فیلد قیمت در پاسخ پیدا نشد.'];
        $toman = setting('rate_custom_unit', 'rial') === 'toman' ? $v : $v / 10;
    } else {
        $base = 'https://apiv2.nobitex.ir/market/stats';
        $r = http_request('GET', $base . '?srcCurrency=usdt&dstCurrency=rls', ['Accept: application/json'], null, 10);
        if ($r['err'] === '' && ($r['code'] < 200 || $r['code'] >= 300))
            $r = http_request('POST', $base, ['Content-Type: application/json', 'Accept: application/json'], json_encode(['srcCurrency' => 'usdt', 'dstCurrency' => 'rls']), 10);
        if ($r['err'] !== '') return ['ok' => false, 'error' => $r['err']];
        if ($r['code'] < 200 || $r['code'] >= 300) return ['ok' => false, 'error' => 'پاسخ HTTP ' . $r['code'] . ' از Nobitex (ممکن است درخواست از IP خارج از ایران مسدود باشد).'];
        $j = json_decode($r['body'], true);
        $st = is_array($j) ? ($j['stats']['usdt-rls'] ?? null) : null;
        $v = is_array($st) ? (num_from($st['latest'] ?? null) ?? num_from($st['bestSell'] ?? null)) : null;
        if ($v === null) return ['ok' => false, 'error' => 'ساختار پاسخ Nobitex قابل‌خواندن نبود.'];
        $toman = $v / 10; // پاسخ به ریال است
    }
    if ($toman < 1000 || $toman > 10000000) return ['ok' => false, 'error' => 'نرخ دریافتی خارج از بازه منطقی است (' . number_format($toman) . ' تومان) و رد شد.'];
    return ['ok' => true, 'rate' => round($toman, 0)];
}

/** نرخ فعلی تتر. @return array{ok:bool,market:float,effective:float,at:?string,mode:string,error:string} */
function usdt_rate(bool $force = false): array {
    $markup = (float)setting('rate_markup', '5000');
    $out = ['ok' => false, 'market' => 0.0, 'effective' => 0.0, 'at' => null, 'mode' => 'auto', 'error' => ''];
    if (setting('rate_auto', '1') === '1') {
        $at = setting('rate_time'); $age = $at ? time() - strtotime($at) : PHP_INT_MAX;
        if ($force || $age > max(30, (int)setting('rate_cache', '120'))) {
            try {
                $r = rate_fetch_remote();
                if ($r['ok']) { set_setting('rate_value', (string)$r['rate']); set_setting('rate_time', now()); sec_error('rate', null); }
                else sec_error('rate', $r['error'] ?? 'خطای نامشخص');
            } catch (Throwable $e) { sec_error('rate', $e->getMessage()); }
        }
        $market = (float)setting('rate_value', '0'); $at = setting('rate_time');
        $maxAge = max(1, (int)setting('rate_max_age', '15')) * 60;
        $out['mode'] = 'auto';
        if ($market > 0 && $at && time() - strtotime($at) <= $maxAge) $out['ok'] = true;
        else $out['error'] = 'نرخ تتر به‌روز نیست (آخرین دریافت موفق: ' . ($at ? jdate($at, true) : 'هرگز') . ').';
    } else {
        $market = (float)setting('rate_manual', '0'); $at = setting('rate_manual_at');
        $ttl = (int)setting('rate_manual_ttl', '24'); $out['mode'] = 'manual';
        if ($market > 0 && $at && ($ttl === 0 || time() - strtotime($at) <= $ttl * 3600)) $out['ok'] = true;
        else $out['error'] = 'نرخ دستی تتر تنظیم نشده یا منقضی شده است.';
    }
    $out['market'] = $market; $out['at'] = $at ?: null; $out['effective'] = $market > 0 ? $market + $markup : 0.0;
    if ($out['ok'] && $out['effective'] <= 0) { $out['ok'] = false; $out['error'] = 'نرخ مؤثر نامعتبر است.'; }
    return $out;
}

/** @return array{ok:bool,amount?:string,base?:string,fee?:string,market?:float,effective?:float,error?:string} */
function usdt_quote(int $toman): array {
    $r = usdt_rate();
    if (!$r['ok']) return ['ok' => false, 'error' => $r['error'] ?: 'نرخ تتر در دسترس نیست.'];
    if ($toman <= 0) return ['ok' => false, 'error' => 'مبلغ سفارش نامعتبر است.'];
    $fee = max(0.0, (float)setting('usdt_fixed_fee', '2'));
    $base = $toman / $r['effective'];
    $amount = ceil(($base + $fee) * 100 - 1e-9) / 100;
    return ['ok' => true, 'amount' => number_format($amount, 2, '.', ''), 'base' => number_format($base, 4, '.', ''), 'fee' => number_format($fee, 2, '.', ''), 'market' => $r['market'], 'effective' => $r['effective']];
}
