<?php
/**
 * Migrasi otomatis skema revisi (idempoten).
 * Isi sama dengan database/migrasi_revisi.sql, tetapi tiap perubahan hanya
 * dijalankan bila kolom/tabel belum ada, sehingga aman dijalankan berulang.
 */
const SKEMA_VERSI = 'revisi-final-4';

function kolom_ada(string $tabel, string $kolom): bool
{
    return (bool)q_val('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$tabel, $kolom]);
}
function tabel_ada(string $tabel): bool
{
    return (bool)q_val('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$tabel]);
}
function index_ada(string $tabel, string $index): bool
{
    return (bool)q_val('SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?', [$tabel, $index]);
}

function pastikan_skema(): void
{
    $kunci = APP_ROOT . '/storage/skema.lock';
    $versi = SKEMA_VERSI . '|' . app_env();   // ganti lingkungan (development ↔ production) menjalankan ulang pemeriksaan
    if (is_file($kunci) && trim((string)@file_get_contents($kunci)) === $versi) return;

    $kolom = [
        ['users', 'status_akun', "ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif' AFTER role"],
        ['users', 'wajib_ganti_password', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER status_akun'],
        ['users', 'dibuat_oleh', 'INT UNSIGNED NULL AFTER wajib_ganti_password'],
        ['users', 'password_sementara_enc', 'VARCHAR(255) NULL AFTER wajib_ganti_password'],   // terenkripsi; dihapus setelah pelanggan ganti password
        ['users', 'dinonaktifkan_at', 'VARCHAR(32) NULL AFTER dibuat_oleh'],
        ['pelanggan', 'status_aktif', 'TINYINT(1) NOT NULL DEFAULT 1 AFTER alamat'],
        ['pelanggan', 'dibuat_at', 'VARCHAR(32) NULL AFTER status_aktif'],
        ['pesanan', 'jumlah_tabung', 'INT UNSIGNED NULL AFTER berat_kg'],
        ['pesanan', 'biaya_kelebihan_berat', 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER harga_dasar'],
        ['pembayaran', 'gateway', 'VARCHAR(30) NULL AFTER bukti_pembayaran'],
        ['pembayaran', 'gateway_order_id', 'VARCHAR(80) NULL AFTER gateway'],
        ['pembayaran', 'gateway_transaksi_id', 'VARCHAR(100) NULL AFTER gateway_order_id'],
        ['pembayaran', 'status_gateway', "ENUM('menunggu','berhasil','gagal','kedaluwarsa') NULL AFTER gateway_transaksi_id"],
        ['pembayaran', 'qris_string', 'TEXT NULL AFTER status_gateway'],
        ['pembayaran', 'qris_url', 'VARCHAR(500) NULL AFTER qris_string'],
        ['pembayaran', 'kedaluwarsa_at', 'VARCHAR(32) NULL AFTER qris_url'],
        ['pembayaran', 'dibayar_at', 'VARCHAR(32) NULL AFTER kedaluwarsa_at'],
        ['pembayaran', 'alasan_tolak', 'VARCHAR(300) NULL AFTER dibayar_at'],
        ['pembayaran', 'va_bank', 'VARCHAR(20) NULL AFTER qris_url'],
        ['pembayaran', 'va_number', 'VARCHAR(40) NULL AFTER va_bank'],
        ['pembayaran', 'va_biller', 'VARCHAR(20) NULL AFTER va_number'],
        // Revisi keamanan pembayaran
        ['pembayaran', 'lingkungan', "ENUM('production','sandbox','simulasi') NULL AFTER gateway"],
        ['pembayaran', 'uji', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER lingkungan'],
        ['pembayaran', 'status_dicek_at', 'VARCHAR(32) NULL AFTER kedaluwarsa_at'],
    ];
    $tabungBaru = !kolom_ada('pesanan', 'jumlah_tabung');
    foreach ($kolom as [$t, $c, $def]) {
        if (!kolom_ada($t, $c)) db()->exec("ALTER TABLE `$t` ADD COLUMN `$c` $def");
    }
    if (!index_ada('pembayaran', 'uq_pembayaran_gateway_order')) db()->exec('ALTER TABLE pembayaran ADD UNIQUE KEY uq_pembayaran_gateway_order (gateway_order_id)');
    if (!index_ada('pembayaran', 'uq_pembayaran_gateway_trx')) db()->exec('ALTER TABLE pembayaran ADD UNIQUE KEY uq_pembayaran_gateway_trx (gateway_transaksi_id)');

    if (!tabel_ada('reset_password')) db()->exec("CREATE TABLE reset_password (
        id_reset INT UNSIGNED NOT NULL AUTO_INCREMENT, id_user INT UNSIGNED NOT NULL, kode_hash VARCHAR(255) NOT NULL,
        dibuat_at VARCHAR(32) NOT NULL, kedaluwarsa_at VARCHAR(32) NOT NULL, percobaan TINYINT UNSIGNED NOT NULL DEFAULT 0, dipakai_at VARCHAR(32) NULL,
        PRIMARY KEY (id_reset), KEY idx_reset_user (id_user),
        CONSTRAINT fk_reset_user FOREIGN KEY (id_user) REFERENCES users (id_user) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    if (!tabel_ada('log_gateway')) db()->exec("CREATE TABLE log_gateway (
        id_log INT UNSIGNED NOT NULL AUTO_INCREMENT, gateway_order_id VARCHAR(80) NULL, status_diterima VARCHAR(40) NULL,
        payload TEXT NOT NULL, diterima_at VARCHAR(32) NOT NULL, PRIMARY KEY (id_log), KEY idx_log_order (gateway_order_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    foreach ([['hasil', 'VARCHAR(40) NULL AFTER status_diterima'], ['keterangan', 'VARCHAR(255) NULL AFTER hasil']] as [$c, $def])
        if (!kolom_ada('log_gateway', $c)) db()->exec("ALTER TABLE log_gateway ADD COLUMN `$c` $def");

    // Status gateway tambahan (hanya menambah nilai ENUM, data lama tetap).
    if (!q_val("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND COLUMN_NAME = 'status_gateway' AND COLUMN_TYPE LIKE '%dikembalikan%'"))
        db()->exec("ALTER TABLE pembayaran MODIFY status_gateway ENUM('menunggu','berhasil','gagal','kedaluwarsa','dibatalkan','dikembalikan') NULL");
    q("UPDATE pembayaran SET lingkungan = 'simulasi', uji = 1 WHERE gateway = 'simulasi' AND (lingkungan IS NULL OR uji = 0)");

    // Riwayat seluruh percobaan pembayaran otomatis & manual (tidak pernah ditimpa).
    if (!tabel_ada('percobaan_pembayaran')) {
        db()->exec("CREATE TABLE percobaan_pembayaran (
            id_percobaan INT UNSIGNED NOT NULL AUTO_INCREMENT,
            id_pesanan INT UNSIGNED NOT NULL,
            metode VARCHAR(20) NOT NULL,
            gateway VARCHAR(30) NULL, lingkungan ENUM('production','sandbox','simulasi') NULL,
            gateway_order_id VARCHAR(80) NULL, gateway_transaksi_id VARCHAR(100) NULL,
            va_bank VARCHAR(20) NULL, va_number VARCHAR(40) NULL, va_biller VARCHAR(20) NULL, qris_string TEXT NULL,
            nominal INT UNSIGNED NOT NULL,
            status ENUM('menunggu','berhasil','gagal','kedaluwarsa','dibatalkan','dikembalikan','ditolak') NOT NULL DEFAULT 'menunggu',
            alasan VARCHAR(300) NULL, perlu_tinjau TINYINT(1) NOT NULL DEFAULT 0,
            dibuat_oleh INT UNSIGNED NULL, dibuat_at VARCHAR(32) NOT NULL, kedaluwarsa_at VARCHAR(32) NULL, selesai_at VARCHAR(32) NULL,
            -- Kunci basis data: maksimal SATU pembayaran otomatis 'menunggu' per pesanan, termasuk saat dua permintaan datang bersamaan.
            kunci_aktif INT UNSIGNED AS (IF(status = 'menunggu' AND gateway IS NOT NULL, id_pesanan, NULL)) STORED,
            PRIMARY KEY (id_percobaan),
            UNIQUE KEY uq_percobaan_order (gateway_order_id),
            UNIQUE KEY uq_percobaan_aktif (kunci_aktif),
            KEY idx_percobaan_pesanan (id_pesanan),
            CONSTRAINT fk_percobaan_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan (id_pesanan) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        // Pindahkan transaksi otomatis yang sudah ada agar riwayatnya tidak hilang.
        q("INSERT INTO percobaan_pembayaran (id_pesanan, metode, gateway, lingkungan, gateway_order_id, gateway_transaksi_id, va_bank, va_number, va_biller, qris_string,
             nominal, status, alasan, dibuat_at, kedaluwarsa_at, selesai_at)
           SELECT id_pesanan, metode_pembayaran, gateway, COALESCE(lingkungan, IF(gateway = 'simulasi', 'simulasi', 'sandbox')), gateway_order_id, gateway_transaksi_id,
                  va_bank, va_number, va_biller, qris_string, jumlah_bayar,
                  CASE WHEN status_gateway IS NULL THEN 'gagal' WHEN status_gateway = 'menunggu' AND status_pembayaran <> 'menunggu' THEN 'gagal' ELSE status_gateway END,
                  alasan_tolak, tanggal_bayar, kedaluwarsa_at, dibayar_at
           FROM pembayaran WHERE gateway IS NOT NULL AND gateway_order_id IS NOT NULL");
    }

    // Laporan pendapatan (view) hanya menghitung pembayaran sungguhan: transaksi simulasi/sandbox (uji = 1) tidak termasuk.
    foreach (['laporan_harian' => [10, 'tanggal'], 'laporan_bulanan' => [7, 'bulan']] as $v => [$n, $k]) {
        $def = (string)q_val('SELECT VIEW_DEFINITION FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$v]);
        if (!str_contains($def, 'uji')) db()->exec("CREATE OR REPLACE VIEW `$v` AS SELECT SUBSTR(tanggal_bayar, 1, $n) AS `$k`, COUNT(0) AS jumlah_transaksi, SUM(jumlah_bayar) AS total_pendapatan
            FROM pembayaran WHERE status_pembayaran = 'terverifikasi' AND tanggal_bayar IS NOT NULL AND uji = 0 GROUP BY SUBSTR(tanggal_bayar, 1, $n)");
    }

    // PRODUCTION: transaksi simulasi tidak pernah berlaku sebagai pembayaran/pendapatan.
    if (app_env() === 'production') {
        q("UPDATE percobaan_pembayaran SET status = 'dibatalkan', alasan = 'Transaksi simulasi tidak berlaku di production', selesai_at = COALESCE(selesai_at, ?)
           WHERE lingkungan = 'simulasi' AND status = 'menunggu'", [now_str()]);
        q("UPDATE pembayaran SET status_pembayaran = 'ditolak', status_gateway = IF(status_gateway = 'menunggu', 'dibatalkan', status_gateway),
             alasan_tolak = 'Transaksi simulasi tidak berlaku di production — silakan bayar ulang.' WHERE uji = 1 AND status_pembayaran <> 'ditolak'");
    }

    if (!tabel_ada('pengaturan')) db()->exec("CREATE TABLE pengaturan (
        kunci VARCHAR(60) NOT NULL, nilai VARCHAR(500) NULL, diubah_at VARCHAR(32) NULL, PRIMARY KEY (kunci)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    if ($tabungBaru) {
        // Pesanan lama yang sudah dibayar/diverifikasi: total tetap, catat tabung sesuai aturan lama.
        q("UPDATE pesanan p LEFT JOIN pembayaran b ON b.id_pesanan = p.id_pesanan
           SET p.jumlah_tabung = GREATEST(1, CEIL(p.berat_kg / 7)), p.biaya_kelebihan_berat = 0
           WHERE p.berat_kg IS NOT NULL AND b.status_pembayaran IN ('menunggu','terverifikasi')");
        // Pesanan yang sudah ditimbang tetapi belum dibayar: hitung ulang dengan aturan baru.
        $ids = q_all("SELECT p.id_pesanan FROM pesanan p LEFT JOIN pembayaran b ON b.id_pesanan = p.id_pesanan
                      WHERE p.berat_kg IS NOT NULL AND p.status_pesanan <> 'Dibatalkan' AND (b.id_pembayaran IS NULL OR b.status_pembayaran = 'ditolak')");
        foreach ($ids as $r) hitung_ulang_biaya((int)$r['id_pesanan']);
    }
    if (!is_dir(APP_ROOT . '/storage')) @mkdir(APP_ROOT . '/storage', 0775, true);
    @file_put_contents($kunci, $versi);
}

/** Pengaturan tersimpan di database (mis. lokasi outlet), jatuh ke config/app.php bila kosong. */
function pengaturan(string $kunci, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try { foreach (q_all('SELECT kunci, nilai FROM pengaturan') as $r) $cache[$r['kunci']] = $r['nilai']; } catch (Throwable $e) {}
    }
    return array_key_exists($kunci, $cache) && $cache[$kunci] !== null && $cache[$kunci] !== '' ? $cache[$kunci] : $default;
}
function simpan_pengaturan(string $kunci, ?string $nilai): void
{
    q('INSERT INTO pengaturan (kunci, nilai, diubah_at) VALUES (?,?,?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai), diubah_at = VALUES(diubah_at)', [$kunci, $nilai, now_str()]);
}
