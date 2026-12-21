<?php

return [
    'transaction_fee' => [
        'default_rate' => 2.0,
        'min_rate' => 1.0,
        'max_rate' => 5.0,
    ],

    'matching' => [
        'threshold' => 3,
        'price_tolerance_percent' => 10.0,
        'bulk_default_min_qty' => 100,
    ],

    'subscription_plans' => [
        'restoran' => [
            'name' => 'Paket Restoran',
            'monthly_price' => 149000,
            'description' => 'Akses supplier premium harian dan analytics harga bahan baku.',
        ],
        'distributor' => [
            'name' => 'Paket Distributor',
            'monthly_price' => 299000,
            'description' => 'Prioritas supplier bulk premium dan analytics harga lintas provinsi.',
        ],
        'pedagang_besar' => [
            'name' => 'Paket Pedagang Besar',
            'monthly_price' => 249000,
            'description' => 'Akses supplier grosir terverifikasi dan pemantauan tren harga pasar.',
        ],
    ],

    'payment_methods' => [
        'gopay' => 'GoPay (E-Wallet)',
        'shopeepay' => 'ShopeePay (E-Wallet)',
        'ovo' => 'OVO (E-Wallet)',
        'dana' => 'DANA (E-Wallet)',
        'transfer_bri' => 'Transfer Bank BRI',
        'transfer_bca' => 'Transfer Bank BCA',
        'transfer_mandiri' => 'Transfer Bank Mandiri',
        'transfer_bni' => 'Transfer Bank BNI',
        'indomaret' => 'Indomaret / Gerai Retail',
        'cod' => 'Bayar di Tempat (COD)',
    ],
];
