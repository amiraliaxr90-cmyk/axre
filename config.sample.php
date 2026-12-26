<?php
// کپی این فایل با نام config.php ساخته می‌شود (نصب‌کننده خودکار این کار را انجام می‌دهد).
return [
    'db' => ['host' => 'localhost', 'name' => '', 'user' => '', 'pass' => ''],
    'app_url' => '',          // مثلا https://axre.ir (خالی = تشخیص خودکار)
    'debug' => false,
    'secret' => '',           // رشته تصادفی
    'payment' => [
        'zibal' => ['enabled' => false, 'merchant' => ''],   // برای تست: merchant = zibal
        'zarinpal' => ['enabled' => false, 'merchant_id' => ''],
    ],
    'mail' => ['enabled' => false, 'from' => ''],
];
