<?php
/**
 * Pengaturan umum aplikasi.
 */
return [
    'nama_usaha'      => "Regar's Laundry",
    'alamat'          => 'Jl. Abdul Hakim No. 43',
    'kota'            => 'Medan',
    'telepon'         => '0819-4762-4853',
    'instagram'       => 'https://www.instagram.com/regars_laundry',
    'rekening_bank'   => 'BCA 824-0918-291 a.n. Regar\'s Laundry',
    'nmid_qris'       => 'ID2026108492019',
    'timezone'        => 'Asia/Jakarta',

    // Aturan bisnis
    'berat_per_paket' => 7,     // kg per tabung/paket (harga dasar berlaku s.d. 7 kg)
    // Kelebihan berat < 1 kg di atas kelipatan 7 kg: Rp2.000 per 0,1 kg (dibulatkan ke atas).
    // Kelebihan >= 1 kg dihitung sebagai tabung berikutnya (8 kg = 2 tabung).
    // Ketentuan ini interpretasi sementara; ubah angka di bawah bila mitra menetapkan lain.
    'tarif_lebih_per_100g' => 2000,
    'toleransi_lebih_kg'   => 1.0,
    'radius_maks_km'  => 1.0,   // radius antar-jemput (SRS: maksimal 1 km dari outlet)

    // Titik koordinat outlet (pusat radius antar-jemput).
    // GANTI dengan koordinat persis outlet: buka Google Maps, klik kanan lokasi outlet,
    // lalu klik angka koordinat yang muncul untuk menyalinnya (contoh: 3.5658, 98.6519).
    'outlet_lat'      => 3.5658,
    'outlet_lng'      => 98.6519,
    // Layanan peta untuk mengubah alamat menjadi koordinat (OpenStreetMap Nominatim, gratis).
    'geocoder_url'    => 'https://nominatim.openstreetmap.org',
    'geocoder_email'  => '',     // opsional: email kontak sesuai kebijakan Nominatim
    'target_stempel'  => 10,    // jumlah cucian untuk 1 voucher gratis
    'maks_upload_mb'  => 5,

    // ===== Lingkungan =====
    // 'development' = lokal/demo (mode simulasi boleh). 'production' = website sungguhan:
    //   simulasi DIMATIKAN, Midtrans wajib akun production, transaksi simulasi lama tidak berlaku.
    'app_env'              => 'development',

    // ===== Pembayaran otomatis: Dynamic QRIS & Virtual Account (Midtrans) =====
    // Server Key kosong = otomatis nonaktif. Demo lokal hanya jika sengaja diaktifkan.
    // Production tidak pernah mengizinkan simulasi lokal.
    'midtrans_simulasi_lokal' => false,
    // Isi Server Key di config/lokal.php (Dashboard Midtrans > Settings > Access Keys).
    // Atur "Payment Notification URL" di Midtrans ke:  https://DOMAIN-ANDA/regar-laundry/index.php?page=api-qris-notifikasi
    'midtrans_server_key'    => '',
    'midtrans_signature_key' => '',      // "Signature Secret Key" (bila ada di dashboard); kosong = pakai Server Key
    'midtrans_production'    => false,   // false = Sandbox (uji coba), true = Production

    'qris_berlaku_menit'   => 1440,    // masa berlaku QR: 1440 menit = 24 jam

    // ===== WhatsApp (kode OTP lupa password) via Fonnte - https://fonnte.com =====
    // Daftar di fonnte.com, hubungkan nomor WA outlet, lalu salin TOKEN perangkat ke sini.
    // Kosongkan = MODE DEMO: kode OTP ditampilkan di layar (hanya untuk uji coba lokal).
    'wa_token'        => '',
    'otp_berlaku_menit' => 10,

    // Kosongkan agar dideteksi otomatis. Isi misalnya '/regar-laundry' bila perlu.
    'base_url'        => '',
];
