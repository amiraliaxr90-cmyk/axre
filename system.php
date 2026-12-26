<?php
declare(strict_types=1);

/* ============================================================
 * «تنظیمات سیستم» — پنل مدیریت
 * مقادیر محرمانه رمزگذاری‌شده ذخیره می‌شوند و هرگز به مرورگر برنگردانده می‌شوند.
 * ============================================================ */

function sys_sections(): array {
    $on = ['1' => 'فعال', '0' => 'غیرفعال'];
    return [
        'sms' => ['title' => '۱. تنظیمات پیامک و OTP (سحر SMS)', 'status' => 'sms_status',
            'help' => 'برای سحر: سرویس را Sahar SMS بگذارید، API Key و کد قالب را ذخیره کنید و «ارسال آزمایشی» را بزنید. قالب بدنه، متن موفقیت و متن پیامک فقط برای درایور عمومی است.',
            'tests' => ['ping' => 'تست اتصال به آدرس', 'send' => 'ارسال پیامک آزمایشی'], 'test_input' => 'test_phone',
            'fields' => [
                'sms_enabled' => ['bool', 'فعال‌سازی OTP (ورود و ثبت‌نام با کد پیامکی)'],
                'sms_provider' => ['select', 'سرویس پیامک', ['sahar' => 'Sahar SMS (SendVerify)', 'generic' => 'درایور عمومی']],
                'sms_api_key' => ['secret', 'API Key'],
                'sms_template' => ['text', 'شناسه یا کد قالب پیامک', 'ltr'],
                'sms_sender' => ['text', 'شماره فرستنده (در صورت نیاز)', 'ltr'],
                'sms_endpoint' => ['text', 'آدرس وب‌سرویس ارسال کد (https، می‌تواند جایگزین داشته باشد)', 'ltr'],
                'sms_method' => ['select', 'روش درخواست', ['POST' => 'POST', 'GET' => 'GET']],
                'sms_format' => ['select', 'قالب بدنه (برای POST)', ['json' => 'JSON', 'form' => 'فرم (x-www-form-urlencoded)']],
                'sms_headers' => ['area', 'هدرها (هر خط یک مورد، مثل «Authorization: Bearer {api_key}»)', 'ltr'],
                'sms_body' => ['area', 'قالب بدنه درخواست (مثلاً {"mobile":"{mobile}","template":"{template}","token":"{token}"})', 'ltr'],
                'sms_success_match' => ['text', 'متنی که در پاسخ موفق وجود دارد (خالی = فقط HTTP 2xx)', 'ltr'],
                'sms_message' => ['area', 'متن پیامک برای جایگزین {message} (%token% = کد)'],
                'otp_length' => ['num', 'طول کد (۴ تا ۸)', 4, 8],
                'otp_ttl' => ['num', 'اعتبار کد (ثانیه؛ پیش‌فرض ۱۲۰)', 60, 900],
                'otp_resend' => ['num', 'فاصله ارسال مجدد (ثانیه؛ پیش‌فرض ۱۲۰)', 30, 900],
                'otp_max_attempts' => ['num', 'حداکثر تلاش اشتباه برای هر کد', 1, 10],
                'direct_register_enabled' => ['bool', 'دکمه «ثبت‌نام مستقیم (تستی، بدون کد)» — پس از اتصال OTP حتماً غیرفعال کنید'],
            ],
            'validate' => function (array &$v, array &$err) {
                if ($v['sms_endpoint'] !== '' && !preg_match('#^https://#i', $v['sms_endpoint'])) $err[] = 'آدرس وب‌سرویس باید با https شروع شود.';
                if ($v['sms_enabled'] === '1' && $v['sms_provider'] === 'generic' && setting('sms_endpoint') === '' && $v['sms_endpoint'] === '') $err[] = 'برای فعال‌سازی OTP ابتدا آدرس وب‌سرویس را وارد کنید.';
            }],
        'card' => ['title' => '۲. تنظیمات کارت‌به‌کارت', 'status' => function () {
                if (setting('pay_card_enabled') !== '1') return ['off', 'غیرفعال'];
                return strlen(card_number_clean()) === 16 ? ['ok', 'فعال'] : ['warn', 'شماره کارت ناقص'];
            },
            'fields' => ['pay_card_enabled' => ['bool', 'فعال‌سازی کارت‌به‌کارت'], 'pay_card_number' => ['text', 'شماره کارت (۱۶ رقم)', 'ltr'], 'pay_card_holder' => ['text', 'نام صاحب کارت'], 'pay_card_desc' => ['area', 'توضیحات پرداخت (به مشتری نمایش داده می‌شود)']],
            'validate' => function (array &$v, array &$err) {
                $v['pay_card_number'] = preg_replace('/\D/', '', en_num($v['pay_card_number']));
                if ($v['pay_card_number'] !== '' && strlen($v['pay_card_number']) !== 16) $err[] = 'شماره کارت باید ۱۶ رقم باشد.';
                if ($v['pay_card_enabled'] === '1' && strlen($v['pay_card_number']) !== 16) $err[] = 'برای فعال‌سازی، شماره کارت معتبر لازم است.';
            }],
        'remit' => ['title' => '۳. تنظیمات Remit', 'status' => function () {
                if (setting('pay_remit_enabled') !== '1') return ['off', 'غیرفعال'];
                return setting('pay_remit_commercial_ok') === '1' ? ['ok', 'فعال'] : ['warn', 'منتظر تأیید مجاز بودن استفاده تجاری'];
            },
            'help' => 'دریافت بهای محصولات از طریق Remit فقط در صورتی فعال شود که شرایط استفاده Remit، کاربرد تجاری را مجاز بداند. پرداخت تجاری را «کمک مالی» معرفی نکنید.',
            'fields' => ['pay_remit_enabled' => ['bool', 'فعال‌سازی Remit'], 'pay_remit_commercial_ok' => ['bool', 'تأیید می‌کنم طبق شرایط سرویس، دریافت بهای محصول از Remit مجاز است'], 'pay_remit_link' => ['text', 'لینک پرداخت Remit (https)', 'ltr'], 'pay_remit_guide' => ['area', 'راهنمای پرداخت (نمایش به مشتری)']],
            'validate' => function (array &$v, array &$err) {
                if ($v['pay_remit_link'] !== '' && !preg_match('#^https://#i', $v['pay_remit_link'])) $err[] = 'لینک Remit باید با https شروع شود.';
                if ($v['pay_remit_enabled'] === '1' && $v['pay_remit_commercial_ok'] !== '1') { $v['pay_remit_enabled'] = '0'; $err[] = 'Remit بدون تأیید مجاز بودن استفاده تجاری فعال نمی‌شود (سایر موارد ذخیره شد).'; }
            }],
        'crypto' => ['title' => '۴. تنظیمات رمزارز و کیف پول‌ها', 'status' => function () {
                if (setting('pay_usdt_enabled') !== '1') return ['off', 'غیرفعال'];
                $n = (int)val('SELECT COUNT(*) FROM pay_networks WHERE enabled = 1');
                return $n ? ['ok', fa_num($n) . ' شبکه فعال'] : ['warn', 'شبکه فعالی نیست'];
            },
            'fields' => ['pay_usdt_enabled' => ['bool', 'فعال‌سازی پرداخت USDT']],
            'extra' => function () {
                $h = '<h4>شبکه‌ها</h4><div class="tbl"><table><tr><th>شبکه</th><th>آدرس</th><th>وضعیت</th></tr>';
                foreach (rows('SELECT * FROM pay_networks ORDER BY sort, id') as $n) $h .= '<tr><td>' . e($n['coin'] . ' — ' . $n['network_name']) . '</td><td dir="ltr" class="wrapany">' . e($n['address']) . '</td><td>' . ($n['enabled'] ? 'فعال' : 'غیرفعال') . '</td></tr>';
                return $h . '</table></div><p><a class="link" href="' . e(url('/admin/networks')) . '">مدیریت و افزودن شبکه جدید</a> — فقط BEP20 و TRC20 فعال‌اند؛ ERC20، BTC و SOL اضافه نشده‌اند.</p>';
            }],
        'rate' => ['title' => '۵. تنظیمات API قیمت تتر', 'status' => function () { $r = usdt_rate(); return $r['ok'] ? ['ok', 'نرخ معتبر'] : ['warn', 'نرخ نامعتبر']; },
            'tests' => ['fetch' => 'دریافت نرخ همین الان'],
            'help' => 'قیمت مؤثر = قیمت بازار + افزایش نرخ مدیر؛ مبلغ USDT = قیمت تومانی ÷ قیمت مؤثر + مبلغ ثابت (رو به بالا، ۲ رقم اعشار). اگر نرخ قدیمی یا قطع باشد، پرداخت رمزارزی جدید ثبت نمی‌شود.',
            'fields' => [
                'rate_auto' => ['bool', 'محاسبه خودکار نرخ از API (خاموش = نرخ دستی)'],
                'rate_source' => ['select', 'منبع قیمت', ['nobitex' => 'Nobitex (تتر به ریال)', 'custom' => 'منبع سفارشی (JSON)']],
                'rate_custom_url' => ['text', 'آدرس منبع سفارشی (https)', 'ltr'], 'rate_custom_path' => ['text', 'مسیر فیلد قیمت در JSON (مثل data.price)', 'ltr'],
                'rate_custom_unit' => ['select', 'واحد قیمت منبع سفارشی', ['rial' => 'ریال', 'toman' => 'تومان']],
                'rate_manual' => ['num', 'نرخ دستی تتر (تومان)', 0, 100000000], 'rate_manual_ttl' => ['num', 'اعتبار نرخ دستی (ساعت؛ ۰ = بدون انقضا)', 0, 720],
                'rate_markup' => ['num', 'افزایش نرخ مدیر (تومان)', 0, 100000000], 'usdt_fixed_fee' => ['num', 'مبلغ ثابت اضافه‌شونده (USDT)', 0, 100000],
                'rate_max_age' => ['num', 'حداکثر عمر مجاز نرخ (دقیقه)', 1, 1440], 'rate_cache' => ['num', 'فاصله به‌روزرسانی نرخ (ثانیه)', 30, 3600],
            ],
            'validate' => function (array &$v, array &$err) {
                if ($v['rate_custom_url'] !== '' && !preg_match('#^https://#i', $v['rate_custom_url'])) $err[] = 'آدرس منبع سفارشی باید https باشد.';
                if ($v['rate_auto'] === '1' && $v['rate_source'] === 'custom' && ($v['rate_custom_url'] === '' || $v['rate_custom_path'] === '')) $err[] = 'برای منبع سفارشی، آدرس و مسیر فیلد را کامل کنید.';
            },
            'after' => function (array $v) { if ((float)$v['rate_manual'] > 0 && (float)$v['rate_manual'] !== (float)setting('rate_manual_prev', '0')) { set_setting('rate_manual_at', now()); set_setting('rate_manual_prev', (string)$v['rate_manual']); } },
            'extra' => function () {
                $r = usdt_rate();
                return '<div class="payinfo">نرخ بازار: <b>' . e($r['market'] ? money($r['market']) : '—') . '</b> — نرخ مؤثر: <b>' . e($r['effective'] ? money($r['effective']) : '—') . '</b> — آخرین به‌روزرسانی: ' . e($r['at'] ? jdate($r['at'], true) : '—') . ' — حالت: ' . ($r['mode'] === 'auto' ? 'خودکار' : 'دستی') . ($r['ok'] ? '' : '<br><b class="danger">' . e($r['error']) . '</b>') . '</div>';
            }],
        'methods' => ['title' => 'روش‌های پرداخت (خلاصه وضعیت)', 'status' => function () { $n = count(array_filter(pay_method_list(), fn($m) => $m['ok'])) + count(gateways()) - (isset(gateways()['manual']) ? 1 : 0); return $n ? ['ok', fa_num((string)$n) . ' روش فعال'] : ['warn', 'هیچ روشی فعال نیست']; },
            'help' => 'هر روش را در بخش خودش با تیک «فعال‌سازی» روشن یا خاموش کنید (کارت‌به‌کارت، Remit، USDT، زیبال، اسنپ‌پی). روش‌های فعال و کامل‌شده در صفحه تسویه نمایش داده می‌شوند.',
            'fields' => [],
            'extra' => function () {
                $rows = [['کارت‌به‌کارت', 'card', 'pay_card_enabled'], ['Remit', 'remit', 'pay_remit_enabled'], ['رمزارز USDT', 'usdt', 'pay_usdt_enabled']];
                $pm = pay_method_list(); $gw = gateways();
                $h = '<div class="tbl"><table><tr><th>روش</th><th>تیک فعال</th><th>قابل استفاده در سایت</th></tr>';
                foreach ($rows as [$t, $k, $sk]) $h .= '<tr><td>' . e($t) . '</td><td>' . (setting($sk) === '1' ? 'بله' : 'خیر') . '</td><td>' . (!empty($pm[$k]['ok']) ? '✔' : '—') . '</td></tr>';
                foreach ([['زیبال (درگاه بانکی)', 'zibal', 'zibal_enabled'], ['اسنپ‌پی (۴ قسطه)', 'snappay', 'snappay_enabled']] as [$t, $k, $sk]) $h .= '<tr><td>' . e($t) . '</td><td>' . (setting($sk) === '1' ? 'بله' : 'خیر') . '</td><td>' . (isset($gw[$k]) ? '✔' : '—') . '</td></tr>';
                return $h . '</table></div>';
            }],
        'zibal' => ['title' => 'درگاه بانکی زیبال (zibal.ir)', 'status' => function () { return isset(gateways()['zibal']) ? ['ok', 'فعال'] : (setting('zibal_enabled') === '1' ? ['warn', 'مرچنت ثبت نشده'] : ['off', 'غیرفعال']); },
            'help' => 'مرچنت‌کد را از پنل زیبال بگذارید. برای تست، مرچنت «zibal» (Sandbox) کار می‌کند. آدرس بازگشت (callback) خودکار ساخته می‌شود. تأیید پرداخت فقط با Verify سمت سرور انجام می‌شود، نه با بازگشت کاربر. فعال‌سازی نهایی زیبال معمولاً نیاز به اینماد، شبا و دامنه دارد.',
            'fields' => ['zibal_enabled' => ['bool', 'فعال‌سازی درگاه زیبال'], 'zibal_merchant' => ['secret', 'مرچنت‌کد زیبال (Merchant)']],
            'extra' => function () { return '<div class="payinfo">آدرس بازگشت: <span dir="ltr" class="wrapany">' . e(full_url('/payment/callback/zibal')) . '</span></div>'; }],
        'snappay' => ['title' => 'پرداخت اقساطی ۴ قسطه اسنپ‌پی (snapppay.ir)', 'status' => function () { return isset(gateways()['snappay']) ? ['ok', 'فعال'] : (setting('snappay_enabled') === '1' ? ['warn', 'اطلاعات ناقص'] : ['off', 'غیرفعال']); },
            'tests' => ['token' => 'تست دریافت توکن دسترسی'],
            'help' => 'اطلاعات را اسنپ‌پی بعد از قرارداد به شما می‌دهد (Client ID/Secret، نام کاربری و رمز، آدرس Stage/Production). IP هاست و آدرس بازگشت زیر باید نزد اسنپ‌پی ثبت (Whitelist) شود. فقط پس از Verify و Settle موفق، سفارش پرداخت‌شده می‌شود. شماره موبایل معتبر مشتری لازم است.',
            'fields' => ['snappay_enabled' => ['bool', 'فعال‌سازی اسنپ‌پی'], 'snappay_base' => ['text', 'آدرس پایه API (Stage یا Production طبق اعلام اسنپ‌پی؛ پیش‌فرض https://api.snapppay.ir)', 'ltr'],
                'snappay_client_id' => ['text', 'Client ID', 'ltr'], 'snappay_client_secret' => ['secret', 'Client Secret'], 'snappay_username' => ['text', 'نام کاربری (Username)', 'ltr'], 'snappay_password' => ['secret', 'رمز عبور (Password)']],
            'validate' => function (array &$v, array &$err) { if ($v['snappay_base'] !== '' && !preg_match('#^https://#i', $v['snappay_base'])) $err[] = 'آدرس پایه اسنپ‌پی باید https باشد.'; },
            'extra' => function () { return '<div class="payinfo">آدرس بازگشت (Callback، متد POST) برای ثبت نزد اسنپ‌پی: <span dir="ltr" class="wrapany">' . e(full_url('/payment/callback/snappay')) . '</span></div>'; }],
        'gsheets' => ['title' => '۶. تنظیمات Google Sheets', 'status' => function () {
                if (!gcloud_creds() || setting('gs_spreadsheet_id') === '') return ['unconf', 'پیکربندی نشده'];
                return setting('gs_enabled') === '1' ? ['ok', 'همگام‌سازی فعال'] : ['off', 'غیرفعال'];
            },
            'tests' => ['test' => 'تست اتصال به شیت'],
            'help' => 'شیت را با ایمیل سرویس‌اکانت (در بخش Google Cloud نمایش داده می‌شود) به‌عنوان Editor به اشتراک بگذارید. ستون‌ها به این ترتیب نوشته می‌شوند: ' . implode(' | ', SHEET_COLS) . '. اگر برگه خالی باشد، ردیف عنوان خودکار ساخته می‌شود؛ اگر ردیف عنوان دارید، همین ترتیب را رعایت کنید. هر سفارش یک ردیف دارد و با تغییر وضعیت همان ردیف به‌روز می‌شود. ردیف جدید هنگام «پرداخت کردم» ساخته می‌شود (برای IFTTT).',
            'fields' => ['gs_enabled' => ['bool', 'فعال‌سازی همگام‌سازی'], 'gs_spreadsheet_id' => ['text', 'لینک یا شناسه Google Sheet', 'ltr'], 'gs_sheet_name' => ['text', 'نام برگه (خالی = اولین برگه)']],
            'validate' => function (array &$v, array &$err) {
                if (preg_match('#/d/([A-Za-z0-9_-]{20,})#', $v['gs_spreadsheet_id'], $m)) $v['gs_spreadsheet_id'] = $m[1];
                if ($v['gs_spreadsheet_id'] !== '' && !preg_match('/^[A-Za-z0-9_-]{20,}$/', $v['gs_spreadsheet_id'])) $err[] = 'شناسه Google Sheet معتبر نیست.';
                if ($v['gs_enabled'] === '1' && !gcloud_creds()) $err[] = 'برای فعال‌سازی، ابتدا فایل Google Cloud را در بخش ۷ ثبت کنید.';
            },
            'extra' => 'sys_queue_panel'],
        'gcloud' => ['title' => '۷. تنظیمات Google Cloud', 'status' => 'gcloud_status', 'tests' => ['token' => 'تست دریافت توکن'],
            'help' => 'محتوای کامل فایل JSON سرویس‌اکانت را اینجا Paste کنید. فایل رمزگذاری‌شده فقط روی سرور نگه‌داری می‌شود و دیگر نمایش داده نمی‌شود. برای تغییر، فایل جدید را دوباره Paste کنید.',
            'fields' => ['gc_json' => ['secretarea', 'محتوای فایل JSON سرویس‌اکانت']],
            'validate' => function (array &$v, array &$err) {
                if ($v['gc_json'] === '') return;
                $j = json_decode($v['gc_json'], true);
                if (!is_array($j) || ($j['type'] ?? '') !== 'service_account' || empty($j['client_email']) || empty($j['private_key']) || !@openssl_pkey_get_private((string)$j['private_key'])) { $err[] = 'فایل JSON سرویس‌اکانت معتبر نیست.'; $v['gc_json'] = ''; return; }
                set_setting('gc_client_email', (string)$j['client_email']); set_setting('gc_project_id', (string)($j['project_id'] ?? '')); secret_set('gc_token', '');
            },
            'extra' => function () { return setting('gc_client_email') !== '' ? '<div class="payinfo">ایمیل سرویس‌اکانت (شیت را با این ایمیل Share کنید): <b dir="ltr">' . e(setting('gc_client_email')) . '</b><br>پروژه: <span dir="ltr">' . e(setting('gc_project_id')) . '</span></div>' : ''; }],
        'telegram' => ['title' => '۸. تنظیمات اعلان تلگرام', 'status' => 'tg_status', 'tests' => ['send' => 'ارسال پیام آزمایشی'],
            'help' => 'مسیر اصلی اعلان شما همان Google Sheets → IFTTT است. این بخش اختیاری و مستقیم است و فقط خلاصه سفارش (بدون اطلاعات محرمانه) می‌فرستد.',
            'fields' => ['tg_enabled' => ['bool', 'فعال‌سازی اعلان مستقیم'], 'tg_token' => ['secret', 'Telegram Bot Token'], 'tg_chat_id' => ['text', 'Chat ID', 'ltr']],
            'validate' => function (array &$v, array &$err) {
                if ($v['tg_chat_id'] !== '' && !preg_match('/^(-?\d{5,20}|@[A-Za-z0-9_]{5,32})$/', $v['tg_chat_id'])) $err[] = 'Chat ID معتبر نیست.';
                if (isset($_POST['tg_token']) && trim((string)$_POST['tg_token']) !== '' && !preg_match('/^\d{5,}:[A-Za-z0-9_-]{30,}$/', trim((string)$_POST['tg_token']))) $err[] = 'فرمت توکن ربات معتبر نیست.';
            }],
        'orders' => ['title' => '۹. تنظیمات سفارش‌ها', 'status' => fn() => ['ok', 'فعال'],
            'fields' => ['receipt_max_mb' => ['num', 'حداکثر حجم رسید (مگابایت)', 1, 10], 'order_dup_window' => ['num', 'بازه جلوگیری از سفارش تکراری (دقیقه)', 1, 1440]]],
        'security' => ['title' => '۱۰. تنظیمات امنیت و محدودیت‌ها', 'status' => fn() => ['ok', 'فعال'], 'tests' => ['cronkey' => 'ساخت کلید جدید برای اجرای صف'],
            'fields' => ['otp_ip_hourly' => ['num', 'حداکثر درخواست کد در ساعت برای هر IP', 1, 200], 'otp_phone_hourly' => ['num', 'حداکثر درخواست کد در ساعت برای هر شماره', 1, 50]],
            'extra' => function () {
                if (setting('cron_key') === '') set_setting('cron_key', bin2hex(random_bytes(16)));
                return '<div class="payinfo">اجرای صف با Cron خارجی (اختیاری؛ هاست رایگان Cron ندارد، می‌توانید از cron-job.org استفاده کنید):<br><span dir="ltr" class="wrapany">' . e(full_url('/cron/queue') . '?key=' . setting('cron_key')) . '</span><br>این آدرس را محرمانه نگه دارید.</div>';
            }],
    ];
}

function sys_queue_panel(): string {
    $c = array_column(rows("SELECT status, COUNT(*) n FROM sync_queue WHERE kind = 'sheets' GROUP BY status"), 'n', 'status');
    $h = '<h4>صف همگام‌سازی</h4><div class="payinfo">در انتظار: <b>' . fa_num((string)($c['pending'] ?? 0)) . '</b> — ناموفق نهایی: <b>' . fa_num((string)($c['failed'] ?? 0)) . '</b> — موفق: <b>' . fa_num((string)($c['done'] ?? 0)) . '</b> — آخرین موفقیت: ' . e(setting('gs_last_ok') ? jdate(setting('gs_last_ok'), true) : '—') . '</div>';
    foreach (rows("SELECT q.*, o.public_no FROM sync_queue q LEFT JOIN orders o ON o.id = q.order_id WHERE q.kind = 'sheets' AND q.last_error IS NOT NULL AND q.status <> 'done' ORDER BY q.id DESC LIMIT 5") as $r)
        $h .= '<p class="small danger">' . e(($r['public_no'] ?: '—') . ' — ' . $r['last_error']) . '</p>';
    $h .= '<form method="post" action="' . e(url('/admin/system/queue')) . '" class="row">' . csrf_field()
        . '<button class="btn btn-ghost btn-sm" name="act" value="run">اجرای صف الان</button><button class="btn btn-ghost btn-sm" name="act" value="retry">تلاش مجدد خطاها</button>'
        . '<button class="btn btn-ghost btn-sm" name="act" value="all" onclick="return confirm(\'همه سفارش‌های ثبت‌شده در شیت درج/به‌روز شوند؟\')">ارسال همه سفارش‌ها به شیت</button></form>';
    return $h;
}

function admin_system(): void {
    require_perm('system.manage');
    queue_kick();
    adm('system', ['title' => 'تنظیمات سیستم', 'secs' => sys_sections()]);
}

function admin_system_save(array $a): void {
    require_perm('system.manage');
    $S = sys_sections(); $k = $a['sec']; if (!isset($S[$k])) abort(404);
    $sec = $S[$k]; $v = []; $err = []; $secrets = [];
    foreach ($sec['fields'] as $name => $f) {
        $t = $f[0]; $label = $f[1];
        if ($t === 'bool') { $v[$name] = !empty($_POST[$name]) ? '1' : '0'; continue; }
        if ($t === 'secret' || $t === 'secretarea') { $raw = trim((string)($_POST[$name] ?? '')); if ($raw !== '') $secrets[$name] = $raw; $v[$name] = $raw; continue; }
        $raw = trim(en_num_keep((string)($_POST[$name] ?? ''), $t));
        if ($t === 'num') {
            if ($raw === '') { $v[$name] = ''; continue; }
            if (!is_numeric($raw) || (float)$raw < $f[2] || (float)$raw > $f[3]) { $err[] = $label . ' باید عددی بین ' . fa_num((string)$f[2]) . ' و ' . fa_num((string)$f[3]) . ' باشد.'; $v[$name] = setting($name); continue; }
        } elseif ($t === 'select' && !array_key_exists($raw, $f[2])) { $err[] = $label . ' نامعتبر است.'; $v[$name] = setting($name); continue; }
        elseif (mb_strlen($raw) > ($t === 'area' ? 4000 : 500)) { $err[] = $label . ' بیش از حد طولانی است.'; $v[$name] = setting($name); continue; }
        $v[$name] = $raw;
    }
    if (!empty($sec['validate'])) ($sec['validate'])($v, $err);
    foreach ($sec['fields'] as $name => $f) {
        if ($f[0] === 'secret' || $f[0] === 'secretarea') { if (($v[$name] ?? '') !== '') secret_set($name, $v[$name]); continue; } // خالی = بدون تغییر
        set_setting($name, (string)($v[$name] ?? ''));
    }
    if (!empty($sec['after'])) ($sec['after'])($v);
    sec_touch($k); log_activity('admin.system_save', 'settings', null, $k);
    if ($err) flash('err', implode(' ', array_unique($err))); else flash('ok', 'ذخیره شد.');
    redirect('/admin/system#' . $k);
}
function en_num_keep(string $s, string $type): string { return $type === 'num' ? en_num($s) : $s; }

function admin_system_test(array $a): void {
    require_perm('system.manage');
    $k = $a['sec']; $act = (string)($_POST['act'] ?? '');
    $S = sys_sections(); if (!isset($S[$k]) || (!isset($S[$k]['tests'][$act]))) abort(404);
    $ok = false; $msg = '';
    try {
        switch ($k . ':' . $act) {
            case 'sms:ping':
                if (!sms_configured()) { $msg = 'ابتدا API Key، قالب و آدرس وب‌سرویس را ذخیره کنید.'; break; }
                $r = http_request('GET', preg_replace('/\{[a-z_]+\}/', 'x', sms_endpoint()) ?: '', [], null, 8);
                $ok = $r['err'] === ''; $msg = $ok ? 'سرور پیامک پاسخ داد (HTTP ' . $r['code'] . '). این تست فقط دسترسی شبکه را بررسی می‌کند، نه صحت کلید.' : 'اتصال برقرار نشد: ' . $r['err'];
                break;
            case 'sms:send':
                $ph = phone_clean((string)($_POST['test_phone'] ?? ''));
                if ($ph === '') { $msg = 'شماره موبایل آزمایشی معتبر وارد کنید.'; break; }
                $r = sms_send_code($ph, (string)random_int(100000, 999999)); $ok = $r['ok'];
                $msg = $ok ? 'سرویس درخواست را پذیرفت (' . ($r['info'] ?? '') . '). رسیدن پیامک را روی گوشی بررسی کنید.' : ($r['error'] ?? 'خطا');
                if ($ok) set_setting('sms_last_ok', now()); else sec_error('sms', $msg);
                break;
            case 'rate:fetch':
                $r = usdt_rate(true); $ok = $r['ok'];
                $msg = $ok ? 'نرخ بازار: ' . money($r['market']) . ' | نرخ مؤثر: ' . money($r['effective']) : ($r['error'] ?: 'خطا');
                break;
            case 'gsheets:test': $r = sheets_test(); $ok = $r['ok']; $msg = $r['msg']; if (!$ok) sec_error('gsheets', $msg); else sec_error('gsheets', null); break;
            case 'snappay:token': $g = new SnapPayGateway(); if (!$g->isConfigured()) { $msg = 'ابتدا اطلاعات اسنپ‌پی را کامل ذخیره و فعال کنید.'; break; } $r = $g->bearer(); $ok = $r['ok']; $msg = $ok ? 'توکن دسترسی اسنپ‌پی با موفقیت دریافت شد.' : $r['error']; if (!$ok) sec_error('snappay', $msg); else sec_error('snappay', null); break;
            case 'gcloud:token': $r = gcloud_token(true); $ok = $r['ok']; $msg = $ok ? 'توکن دسترسی گوگل با موفقیت دریافت شد.' : $r['error']; if (!$ok) sec_error('gcloud', $msg); else sec_error('gcloud', null); break;
            case 'telegram:send':
                $r = tg_send('✅ پیام آزمایشی AXRE — اتصال ربات برقرار است.'); $ok = $r['ok']; $msg = $ok ? 'پیام آزمایشی ارسال شد.' : $r['error']; if (!$ok) sec_error('telegram', $msg); else sec_error('telegram', null);
                break;
            case 'security:cronkey': set_setting('cron_key', bin2hex(random_bytes(16))); $ok = true; $msg = 'کلید جدید ساخته شد؛ آدرس قبلی دیگر کار نمی‌کند.'; break;
        }
    } catch (Throwable $e) { $msg = 'خطا: ' . $e->getMessage(); }
    log_activity('admin.system_test', 'settings', null, $k . ':' . $act . ':' . ($ok ? 'ok' : 'fail'));
    flash($ok ? 'ok' : 'err', $msg); redirect('/admin/system#' . $k);
}

function admin_system_queue(): void {
    require_perm('system.manage'); $act = (string)($_POST['act'] ?? '');
    if ($act === 'run') { $r = queue_process(10); flash('ok', 'اجرا شد: موفق ' . fa_num((string)$r['done']) . '، تلاش مجدد ' . fa_num((string)$r['retry']) . '، ناموفق نهایی ' . fa_num((string)$r['failed'])); }
    elseif ($act === 'retry') { $n = q("UPDATE sync_queue SET status = 'pending', attempts = 0, next_attempt_at = ? WHERE kind = 'sheets' AND status = 'failed'", [now()])->rowCount(); flash('ok', fa_num((string)$n) . ' کار برای تلاش مجدد صف شد.'); }
    elseif ($act === 'all') {
        if (setting('gs_enabled') !== '1') { flash('err', 'ابتدا همگام‌سازی را فعال کنید.'); redirect('/admin/system#gsheets'); }
        $n = 0; foreach (rows("SELECT id FROM orders WHERE status <> 'pending' ORDER BY id") as $o) { queue_add('sheets', (int)$o['id'], [], true); $n++; }
        flash('ok', fa_num((string)$n) . ' سفارش در صف همگام‌سازی قرار گرفت.');
    }
    redirect('/admin/system#gsheets');
}

/** اجرای صف از بیرون (Cron). بدون نشست و CSRF؛ با کلید محرمانه. */
function get_cron_queue(): void {
    $k = setting('cron_key'); $given = (string)($_GET['key'] ?? '');
    if ($k === '' || !hash_equals($k, $given)) abort(404);
    $r = queue_process(10); json_out(['ok' => true] + $r);
}
