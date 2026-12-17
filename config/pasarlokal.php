<?php

/** Pengaturan non-rahasia aplikasi PasarLokal. Kunci rahasia tetap di config/services.php (.env). */
return [
    'payment' => [
        // true: penjual baru boleh memproses pesanan setelah pembayaran lunas.
        'required_before_processing' => (bool) env('PAYMENT_REQUIRED_BEFORE_PROCESSING', false),
    ],
    'shipping' => [
        // RajaOngkir hanya menghitung ongkir; penjual memasukkan resi/pengiriman secara manual.
        'default_weight_gram' => 500,
    ],
    'notifications' => [
        // Email sebagai jalur kedua di samping WhatsApp.
        'email' => (bool) env('NOTIFY_EMAIL', true),
    ],
];
