<?php
/**
 * CONTOH pengaturan rahasia. Salin menjadi config/lokal.php lalu isi nilainya.
 * File config/lokal.php tidak ikut diunggah ke GitHub (lihat .gitignore),
 * sehingga API key payment gateway & token WhatsApp tidak bocor.
 * Nilai di sini menimpa nilai yang sama di config/app.php.
 */
return [
    // Website sungguhan: 'production' (simulasi pembayaran dimatikan). Komputer lokal: 'development'.
    'app_env'             => 'development',

    // Dynamic QRIS Midtrans (Dashboard Midtrans > Settings > Access Keys)
    'midtrans_server_key' => '',        // contoh sandbox: 'SB-Mid-server-xxxxxxxx'
    'midtrans_signature_key' => '',     // opsional: "Signature Secret Key" untuk verifikasi webhook
    'midtrans_production' => false,     // production wajib true + Server Key tanpa awalan "SB-"
    'midtrans_simulasi_lokal' => false, // tetap false untuk testing lewat Midtrans Sandbox

    // Token Fonnte untuk kirim OTP lupa password via WhatsApp
    'wa_token'            => '',

    // Koordinat outlet (pusat radius antar-jemput 1 km), bila berbeda dari config/app.php:
    // 'outlet_lat' => 3.5658, 'outlet_lng' => 98.6519,
];
