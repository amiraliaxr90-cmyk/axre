<?php
declare(strict_types=1);

interface PaymentGateway {
    public function key(): string;
    public function title(): string;
    public function isConfigured(): bool;
    /** @return array{ok:bool,authority?:string,redirect?:string,error?:string,raw?:string} */
    public function request(array $order, string $callbackUrl): array;
    /** @return array{ok:bool,ref_id?:string,error?:string,raw?:string} */
    public function verify(array $payment, array $query): array;
}

/** پرداخت دستی (کارت به کارت): کاربر کد پیگیری ثبت می‌کند و مدیر تأیید می‌کند. */
class ManualGateway implements PaymentGateway {
    public function key(): string { return 'manual'; }
    public function title(): string { return 'کارت به کارت / واریز دستی (تأیید توسط مدیر)'; }
    public function isConfigured(): bool { return setting('manual_pay_info') !== ''; }
    public function request(array $order, string $callbackUrl): array { return ['ok' => true, 'authority' => null, 'redirect' => '/order/' . $order['public_no'] . '/manual']; }
    public function verify(array $payment, array $query): array { return ['ok' => false, 'error' => 'تأیید پرداخت دستی فقط توسط مدیر انجام می‌شود.']; }
}

/** زرین‌پال (API نسخه ۴). مرچنت‌کد را در config/config.php وارد کنید. */
class ZarinpalGateway implements PaymentGateway {
    public function key(): string { return 'zarinpal'; }
    public function title(): string { return 'پرداخت اینترنتی (زرین‌پال)'; }
    public function isConfigured(): bool { return (bool)cfg('payment.zarinpal.enabled') && cfg('payment.zarinpal.merchant_id', '') !== ''; }
    private function call(string $path, array $data): array {
        $ch = curl_init('https://payment.zarinpal.com/pg/v4/payment/' . $path);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE)]);
        $res = curl_exec($ch); $err = curl_error($ch); curl_close($ch);
        if ($res === false) return ['_err' => $err ?: 'ارتباط با درگاه برقرار نشد.', '_raw' => ''];
        $j = json_decode($res, true);
        return is_array($j) ? $j + ['_raw' => $res] : ['_err' => 'پاسخ نامعتبر از درگاه.', '_raw' => $res];
    }
    public function request(array $order, string $callbackUrl): array {
        $r = $this->call('request.json', [
            'merchant_id' => cfg('payment.zarinpal.merchant_id'),
            'amount' => (int)$order['total'] * 10, // تومان به ریال
            'callback_url' => $callbackUrl,
            'description' => 'سفارش ' . $order['public_no'],
        ]);
        $auth = $r['data']['authority'] ?? null;
        if (!empty($r['_err']) || (int)($r['data']['code'] ?? 0) !== 100 || !$auth) return ['ok' => false, 'error' => $r['_err'] ?? 'درگاه درخواست را نپذیرفت.', 'raw' => $r['_raw'] ?? ''];
        return ['ok' => true, 'authority' => $auth, 'redirect' => 'https://payment.zarinpal.com/pg/StartPay/' . $auth, 'raw' => $r['_raw']];
    }
    public function verify(array $payment, array $query): array {
        if (($query['Status'] ?? '') !== 'OK') return ['ok' => false, 'error' => 'پرداخت توسط کاربر لغو شد یا ناموفق بود.'];
        $r = $this->call('verify.json', ['merchant_id' => cfg('payment.zarinpal.merchant_id'), 'amount' => (int)$payment['amount'] * 10, 'authority' => $payment['authority']]);
        $code = (int)($r['data']['code'] ?? 0);
        if (!empty($r['_err']) || !in_array($code, [100, 101], true)) return ['ok' => false, 'error' => $r['_err'] ?? 'تأیید پرداخت ناموفق بود.', 'raw' => $r['_raw'] ?? ''];
        return ['ok' => true, 'ref_id' => (string)($r['data']['ref_id'] ?? ''), 'raw' => $r['_raw']];
    }
}

/** زیبال (API نسخه ۱). merchant در config/config.php؛ برای تست مقدار zibal. */
class ZibalGateway implements PaymentGateway {
    public function key(): string { return 'zibal'; }
    public function title(): string { return 'پرداخت اینترنتی با کارت بانکی (زیبال)'; }
    private function merchant(): string { return secret_get('zibal_merchant') ?: (string)cfg('payment.zibal.merchant', ''); }
    public function isConfigured(): bool {
        $en = setting('zibal_enabled'); if ($en === '') $en = cfg('payment.zibal.enabled') ? '1' : '0';
        return $en === '1' && $this->merchant() !== '';
    }
    private function call(string $path, array $data): array {
        $ch = curl_init('https://gateway.zibal.ir/v1/' . $path);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE)]);
        $res = curl_exec($ch); $err = curl_error($ch); curl_close($ch);
        if ($res === false) return ['_err' => $err ?: 'ارتباط با درگاه برقرار نشد.', '_raw' => ''];
        $j = json_decode($res, true); return is_array($j) ? $j + ['_raw' => $res] : ['_err' => 'پاسخ نامعتبر از درگاه.', '_raw' => $res];
    }
    public function request(array $order, string $callbackUrl): array {
        $r = $this->call('request', ['merchant' => $this->merchant(), 'amount' => (int)$order['total'] * 10, 'callbackUrl' => $callbackUrl, 'orderId' => $order['public_no'], 'description' => 'سفارش ' . $order['public_no']]);
        if (!empty($r['_err']) || (int)($r['result'] ?? 0) !== 100 || empty($r['trackId'])) return ['ok' => false, 'error' => $r['_err'] ?? ('درگاه درخواست را نپذیرفت' . (!empty($r['message']) ? ': ' . $r['message'] : '.')), 'raw' => $r['_raw'] ?? ''];
        return ['ok' => true, 'authority' => (string)$r['trackId'], 'redirect' => 'https://gateway.zibal.ir/start/' . $r['trackId'], 'raw' => $r['_raw']];
    }
    public function verify(array $payment, array $query): array {
        if ((string)($query['success'] ?? '') !== '1') return ['ok' => false, 'error' => 'پرداخت توسط کاربر لغو شد یا ناموفق بود.'];
        $r = $this->call('verify', ['merchant' => $this->merchant(), 'trackId' => (int)$payment['authority']]);
        $ok = in_array((int)($r['result'] ?? 0), [100, 201], true) && (int)($r['amount'] ?? 0) === (int)$payment['amount'] * 10;
        if (!empty($r['_err']) || !$ok) return ['ok' => false, 'error' => $r['_err'] ?? 'تأیید پرداخت ناموفق بود یا مبلغ مطابقت ندارد.', 'raw' => $r['_raw'] ?? ''];
        return ['ok' => true, 'ref_id' => (string)($r['refNumber'] ?? ''), 'raw' => $r['_raw']];
    }
}


/** اسنپ‌پی (پرداخت اقساطی ۴ قسطه) — چرخه: OAuth → توکن پرداخت → هدایت → Verify → Settle. مبالغ به ریال. */
class SnapPayGateway implements PaymentGateway {
    public function key(): string { return 'snappay'; }
    public function title(): string { return 'پرداخت اقساطی ۴ قسطه (اسنپ‌پی)'; }
    public function isConfigured(): bool {
        return setting('snappay_enabled') === '1' && setting('snappay_client_id') !== '' && setting('snappay_username') !== '' && secret_has('snappay_client_secret') && secret_has('snappay_password');
    }
    public static function base(): string { return rtrim(setting('snappay_base', 'https://api.snapppay.ir'), '/'); }
    /** @return array{ok:bool,token?:string,error?:string} (طبق توصیه اسنپ‌پی، توکن دسترسی کش نمی‌شود) */
    public function bearer(): array {
        $basic = base64_encode(setting('snappay_client_id') . ':' . secret_get('snappay_client_secret'));
        $r = http_request('POST', self::base() . '/api/online/v1/oauth/token', ['Authorization: Basic ' . $basic, 'Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
            http_build_query(['grant_type' => 'password', 'scope' => 'online-merchant', 'username' => setting('snappay_username'), 'password' => secret_get('snappay_password')]), 20);
        if ($r['err'] !== '') return ['ok' => false, 'error' => 'اتصال به اسنپ‌پی برقرار نشد: ' . $r['err']];
        $j = json_decode($r['body'], true);
        if ($r['code'] < 200 || $r['code'] >= 300 || empty($j['access_token'])) return ['ok' => false, 'error' => 'اسنپ‌پی توکن دسترسی نداد (HTTP ' . $r['code'] . ').'];
        return ['ok' => true, 'token' => (string)$j['access_token']];
    }
    /** @return array{ok:bool,j:array,error:string,raw:string} */
    private function api(string $method, string $path, ?array $body, string $token): array {
        $r = http_request($method, self::base() . $path, ['Authorization: Bearer ' . $token, 'Content-Type: application/json', 'Accept: application/json'], $body === null ? null : json_encode($body, JSON_UNESCAPED_UNICODE), 30);
        if ($r['err'] !== '') return ['ok' => false, 'j' => [], 'error' => $r['err'], 'raw' => ''];
        $j = json_decode($r['body'], true); $j = is_array($j) ? $j : [];
        $ok = $r['code'] >= 200 && $r['code'] < 300 && (!array_key_exists('successful', $j) || $j['successful']);
        return ['ok' => $ok, 'j' => $j, 'error' => $ok ? '' : 'پاسخ اسنپ‌پی پذیرفته نشد (HTTP ' . $r['code'] . ').', 'raw' => $r['body']];
    }
    /** بررسی امکان پرداخت اقساطی برای مبلغ (تومان). */
    public function precheck(int $toman): array {
        $b = $this->bearer(); if (!$b['ok']) return ['ok' => false, 'error' => 'سرویس اسنپ‌پی موقتاً در دسترس نیست.'];
        $r = $this->api('GET', '/api/online/offer/v1/eligible?amount=' . ($toman * 10), null, $b['token']);
        if (!$r['ok']) return ['ok' => false, 'error' => 'استعلام امکان پرداخت اقساطی ناموفق بود.'];
        $res = $r['j']['response'] ?? [];
        if (array_key_exists('eligible', $res) && !$res['eligible']) return ['ok' => false, 'error' => (string)($res['title_message'] ?? 'این مبلغ برای پرداخت اقساطی اسنپ‌پی مجاز نیست.')];
        return ['ok' => true];
    }
    public function request(array $order, string $callbackUrl): array {
        $phone = (string)($order['customer_phone'] ?? '');
        if (!preg_match('/^09\d{9}$/', $phone)) return ['ok' => false, 'error' => 'برای پرداخت اقساطی، شماره موبایل معتبر در حساب شما لازم است.'];
        $b = $this->bearer(); if (!$b['ok']) return ['ok' => false, 'error' => $b['error']];
        $items = []; foreach (rows('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]) as $it)
            $items[] = ['id' => (string)$it['product_id'], 'name' => $it['title'], 'count' => 1, 'amount' => (int)$it['price'] * 10, 'category' => 'education', 'commissionType' => 100];
        $tx = (string)random_int(1000000000, 9999999999);
        $body = ['amount' => (int)$order['total'] * 10, 'discountAmount' => (int)$order['discount_total'] * 10, 'externalSourceAmount' => 0, 'mobile' => '+98' . substr($phone, 1), 'returnURL' => $callbackUrl, 'transactionId' => $tx,
            'cartList' => [['cartId' => (string)$order['public_no'], 'cartItems' => $items, 'isShipmentIncluded' => false, 'isTaxIncluded' => false, 'shippingAmount' => 0, 'taxAmount' => 0, 'totalAmount' => (int)$order['subtotal'] * 10]]];
        $r = $this->api('POST', '/api/online/payment/v1/token', $body, $b['token']);
        $res = $r['j']['response'] ?? [];
        $url = (string)($res['paymentPageUrl'] ?? ''); $tok = (string)($res['paymentToken'] ?? '');
        if (!$r['ok'] || $tok === '' || !preg_match('#^https://#i', $url)) return ['ok' => false, 'error' => $r['error'] ?: 'اسنپ‌پی درخواست را نپذیرفت.', 'raw' => $r['raw']];
        return ['ok' => true, 'authority' => $tx, 'redirect' => $url, 'raw' => json_encode(['paymentToken' => $tok, 'transactionId' => $tx])];
    }
    /** Verify سپس Settle؛ فقط پس از Settle موفق سفارش پرداخت‌شده می‌شود. */
    public function verify(array $payment, array $query): array {
        $meta = json_decode((string)$payment['raw_response'], true); $tok = (string)($meta['paymentToken'] ?? '');
        if ($tok === '') return ['ok' => false, 'error' => 'توکن پرداخت پیدا نشد.'];
        $b = $this->bearer(); if (!$b['ok']) return ['ok' => false, 'error' => $b['error']];
        $v = $this->api('POST', '/api/online/payment/v1/verify', ['paymentToken' => $tok], $b['token']);
        if (!$v['ok']) return ['ok' => false, 'error' => 'پرداخت اقساطی تأیید نشد.', 'raw' => $v['raw']];
        $amt = $v['j']['response']['amount'] ?? null;
        if ($amt !== null && (int)$amt !== (int)$payment['amount'] * 10) return ['ok' => false, 'error' => 'مبلغ تراکنش اسنپ‌پی با سفارش مطابقت ندارد.', 'raw' => $v['raw']];
        $s = $this->api('POST', '/api/online/payment/v1/settle', ['paymentToken' => $tok], $b['token']);
        if (!$s['ok']) return ['ok' => false, 'error' => 'تأیید انجام شد ولی تسویه ناموفق بود؛ با پشتیبانی تماس بگیرید (مدیر می‌تواند سفارش را دستی بررسی کند).', 'raw' => $s['raw']];
        return ['ok' => true, 'ref_id' => (string)($meta['transactionId'] ?? ''), 'raw' => json_encode($meta + ['settled' => true])];
    }
}

function gateways(): array {
    $all = [new ZibalGateway(), new SnapPayGateway(), new ZarinpalGateway(), new ManualGateway()];
    $out = [];
    foreach ($all as $g) if ($g->isConfigured()) $out[$g->key()] = $g;
    return $out;
}
function gateway(string $key): ?PaymentGateway { return gateways()[$key] ?? null; }
