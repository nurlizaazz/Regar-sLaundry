<?php
/**
 * Pembayaran otomatis: Dynamic QRIS & Virtual Account (Midtrans) — revisi keamanan.
 * Ringkasan aturan:
 *  1. Pembatalan: dibatalkan dulu di Midtrans dan DIPASTIKAN lewat cek status, baru database lokal diubah.
 *  2. Kedaluwarsa: bila waktu lokal habis, status ditanyakan dulu ke Midtrans; Midtrans yang menentukan.
 *  3. Anti-ganda: kunci per pesanan (GET_LOCK) + indeks UNIK "satu transaksi aktif per pesanan" di basis data.
 *  4. Pesanan dibatalkan → transaksi aktif di Midtrans ikut dibatalkan.
 *  5. Webhook, respons API, nominal, jenis pembayaran, bank & perpindahan status divalidasi.
 *  6. Setiap percobaan tersimpan di tabel percobaan_pembayaran (tidak pernah ditimpa).
 *  7. Simulasi hanya ada di development; transaksi simulasi/sandbox ditandai uji = 1 dan tidak dihitung pendapatan.
 * (Ringkasan versi sebelumnya:)
 * - Mode "midtrans": QRIS dibuat lewat Midtrans Core API (nominal sudah terisi di QR),
 *   status diperbarui otomatis lewat notifikasi (webhook) dan pengecekan status.
 * - Mode "simulasi": bila demo lokal diaktifkan secara eksplisit dan Server Key kosong. QR dibuat lokal (format EMVCo/QRIS dinamis
 *   berisi nominal), dan pembayaran dapat disimulasikan berhasil/gagal untuk demo & pengujian.
 * Pembayaran tercatat satu kali: satu pesanan = satu baris pembayaran (UNIQUE id_pesanan),
 * dan pelunasan hanya diproses dari status "menunggu".
 */

/* ======================================================================
 *  Mode, konfigurasi & koneksi Midtrans
 * ====================================================================== */

/**
 * Mode pembayaran otomatis:
 *  - 'midtrans' : Server Key terisi dan konfigurasinya konsisten.
 *  - 'simulasi' : HANYA di development tanpa Server Key dengan midtrans_simulasi_lokal=true.
 *  - 'nonaktif' : production tanpa Server Key / konfigurasi tidak konsisten. QRIS & VA disembunyikan,
 *                 pelanggan tetap bisa Transfer Manual atau Tunai. Simulasi TIDAK PERNAH aktif di production.
 */
function qris_mode(): string
{
    if (trim((string)app('midtrans_server_key')) === '') {
        return app_env() === 'development' && app('midtrans_simulasi_lokal', false) === true
            ? 'simulasi' : 'nonaktif';
    }
    return midtrans_konfig_salah() === null ? 'midtrans' : 'nonaktif';
}

/** Pesan kesalahan konfigurasi Midtrans, atau null bila aman dipakai. */
function midtrans_konfig_salah(): ?string
{
    $key = trim((string)app('midtrans_server_key'));
    if ($key === '') return qris_mode() === 'simulasi' ? null : 'Server Key Midtrans belum diisi di config/lokal.php.';
    $prod = (bool)app('midtrans_production');
    $sandboxKey = str_starts_with($key, 'SB-');
    if ($prod && $sandboxKey) return 'Server Key sandbox (diawali "SB-") dipakai dengan midtrans_production = true.';
    if (!$prod && !$sandboxKey && !app('midtrans_api_url')) return 'Server Key production dipakai dengan midtrans_production = false.';
    if (app_env() === 'production' && !$prod) return 'Website production wajib memakai akun Midtrans production (midtrans_production = true). Transaksi sandbox bukan uang sungguhan.';
    return null;
}

/** Lingkungan transaksi yang dibuat saat ini: production (uang asli), sandbox, atau simulasi. */
function lingkungan_bayar(): string
{
    return match (qris_mode()) { 'midtrans' => app('midtrans_production') ? 'production' : 'sandbox', default => 'simulasi' };
}

/**
 * Panggil Midtrans Core API. Mengembalikan isi JSON + kunci '_http' (kode HTTP).
 * Melempar RuntimeException bila jaringan gagal atau respons bukan JSON yang sah.
 */
function midtrans_api(string $method, string $path, ?array $body = null): array
{
    $base = rtrim((string)(app('midtrans_api_url') ?: (app('midtrans_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com')), '/');
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 20, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode(app('midtrans_server_key') . ':')],
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $res = curl_exec($ch);
    $err = curl_error($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($res === false) throw new RuntimeException('Gagal terhubung ke Midtrans: ' . $err);
    if (strlen((string)$res) > 200000) throw new RuntimeException('Respons Midtrans terlalu besar.');
    $j = json_decode((string)$res, true);
    if (!is_array($j)) throw new RuntimeException('Respons Midtrans tidak valid (HTTP ' . $http . ').');
    if ($http === 401 || ($j['status_code'] ?? '') === '401') throw new RuntimeException('Server Key Midtrans ditolak (401). Periksa konfigurasi.');
    if ($http >= 500) throw new RuntimeException('Midtrans sedang bermasalah (HTTP ' . $http . '). Coba lagi.');
    return $j + ['_http' => $http];
}

/** Nominal dari Midtrans ("50000.00") → int; null bila formatnya tidak wajar atau berpecahan. */
function midtrans_nominal($v): ?int
{
    if (!is_string($v) && !is_int($v) && !is_float($v)) return null;
    $v = (string)$v;
    if (!preg_match('/^\d{1,12}(\.\d{1,2})?$/', $v)) return null;
    $f = (float)$v;
    return abs($f - round($f)) < 0.001 ? (int)round($f) : null;
}

/** Catat setiap komunikasi gateway (webhook, cek status, batal, simulasi) untuk audit. */
function log_gateway(?string $orderId, ?string $status, $payload, string $hasil, ?string $ket = null): void
{
    try {
        q('INSERT INTO log_gateway (gateway_order_id, status_diterima, hasil, keterangan, payload, diterima_at) VALUES (?,?,?,?,?,?)', [
            $orderId !== null ? mb_substr($orderId, 0, 80) : null, $status !== null ? mb_substr($status, 0, 40) : null, mb_substr($hasil, 0, 40),
            $ket !== null ? mb_substr($ket, 0, 255) : null, is_string($payload) ? mb_substr($payload, 0, 60000) : json_encode($payload), now_str()]);
    } catch (Throwable $e) { error_log('log_gateway: ' . $e->getMessage()); }
}

/* ======================================================================
 *  Kunci per pesanan (mencegah transaksi ganda saat permintaan bersamaan)
 * ====================================================================== */

/** Jalankan $fn dengan kunci MySQL per pesanan; permintaan kedua menunggu sampai yang pertama selesai. */
function dengan_kunci_bayar(int $idPesanan, callable $fn)
{
    $nama = 'regar_bayar_' . $idPesanan;
    if ((int)q_val('SELECT GET_LOCK(?, 15)', [$nama]) !== 1)
        throw new RuntimeException('Pembayaran pesanan ini sedang diproses. Coba lagi beberapa detik lagi.');
    try { return $fn(); }
    finally { q_val('SELECT RELEASE_LOCK(?)', [$nama]); }
}

/** CRC16-CCITT (0x1021, awal 0xFFFF) sesuai standar EMVCo/QRIS. */
function qris_crc16(string $s): string
{
    $crc = 0xFFFF;
    for ($i = 0, $n = strlen($s); $i < $n; $i++) {
        $crc ^= ord($s[$i]) << 8;
        for ($b = 0; $b < 8; $b++) $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) & 0xFFFF : ($crc << 1) & 0xFFFF;
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}
function qris_tlv(string $id, string $v): string { return $id . str_pad((string)strlen($v), 2, '0', STR_PAD_LEFT) . $v; }

/** Payload QRIS dinamis (tag 01 = 12, tag 54 = nominal) untuk mode simulasi. */
function qris_payload_simulasi(int $nominal, string $orderId): string
{
    $nmid = preg_replace('/[^A-Z0-9]/', '', strtoupper((string)app('nmid_qris'))) ?: 'ID0000000000000';
    $s = qris_tlv('00', '01') . qris_tlv('01', '12')
       . qris_tlv('26', qris_tlv('00', 'ID.CO.QRIS.WWW') . qris_tlv('01', '936000000000000000') . qris_tlv('02', $nmid) . qris_tlv('03', 'UMI'))
       . qris_tlv('51', qris_tlv('00', 'ID.CO.QRIS.WWW') . qris_tlv('02', $nmid) . qris_tlv('03', 'UMI'))
       . qris_tlv('52', '7211') . qris_tlv('53', '360') . qris_tlv('54', (string)$nominal) . qris_tlv('58', 'ID')
       . qris_tlv('59', 'REGARS LAUNDRY') . qris_tlv('60', strtoupper(substr((string)app('kota'), 0, 15)))
       . qris_tlv('62', qris_tlv('01', substr($orderId, 0, 25)) . qris_tlv('07', 'SIMULASI'));
    $s .= '6304';
    return $s . qris_crc16($s);
}

/** Bank Virtual Account yang didukung (Midtrans). */
const VA_BANK = ['bca' => 'BCA', 'bni' => 'BNI', 'bri' => 'BRI', 'mandiri' => 'Mandiri'];
const STATUS_FINAL = ['berhasil', 'gagal', 'kedaluwarsa', 'dibatalkan', 'dikembalikan'];

/* ======================================================================
 *  Riwayat percobaan pembayaran
 * ====================================================================== */

function percobaan_by_order(string $orderId, bool $kunci = false): ?array
{
    return q_row('SELECT * FROM percobaan_pembayaran WHERE gateway_order_id = ?' . ($kunci ? ' FOR UPDATE' : ''), [$orderId]);
}

/** Semua percobaan pembayaran sebuah pesanan (terbaru dulu). */
function riwayat_percobaan(int $idPesanan): array
{
    return q_all('SELECT * FROM percobaan_pembayaran WHERE id_pesanan = ? ORDER BY id_percobaan DESC', [$idPesanan]);
}

/** Catat percobaan non-gateway (transfer manual / tunai). */
function catat_percobaan_manual(int $idPesanan, string $metode, int $nominal, string $status, ?string $alasan = null): void
{
    q('INSERT INTO percobaan_pembayaran (id_pesanan, metode, nominal, status, alasan, dibuat_oleh, dibuat_at, selesai_at) VALUES (?,?,?,?,?,?,?,?)',
        [$idPesanan, $metode, $nominal, $status, $alasan, user_id() ?: null, now_str(), $status === 'menunggu' ? null : now_str()]);
}

/** Tutup percobaan transfer manual yang masih menunggu (diverifikasi / ditolak admin). */
function tutup_percobaan_manual(int $idPesanan, string $status, ?string $alasan = null): void
{
    q("UPDATE percobaan_pembayaran SET status = ?, alasan = COALESCE(?, alasan), selesai_at = ?
       WHERE id_pesanan = ? AND gateway IS NULL AND status = 'menunggu'", [$status, $alasan, now_str(), $idPesanan]);
}

function label_status_percobaan(string $s): array
{
    return match ($s) {
        'berhasil' => ['Berhasil', 'green'], 'gagal' => ['Gagal', 'red'], 'kedaluwarsa' => ['Kedaluwarsa', 'gray'],
        'dibatalkan' => ['Dibatalkan', 'gray'], 'dikembalikan' => ['Dikembalikan', 'red'], 'ditolak' => ['Ditolak', 'red'],
        default => ['Menunggu', 'amber'],
    };
}

function nama_percobaan(array $c): string
{
    if ($c['metode'] === 'qris') return 'QRIS';
    if ($c['gateway']) return 'Virtual Account ' . (VA_BANK[$c['va_bank'] ?? ''] ?? '');
    return label_metode($c['metode']);
}

/* ======================================================================
 *  Membaca data aktif + cek kedaluwarsa ke Midtrans
 * ====================================================================== */

/**
 * Data pembayaran otomatis (QRIS / VA) terkini sebuah pesanan.
 * Bila masa berlaku lokal habis, status DITANYAKAN DULU ke Midtrans (paling sering tiap 30 detik);
 * database hanya diubah sesuai jawaban Midtrans. Mode simulasi langsung ditandai kedaluwarsa.
 */
function qris_data(int $idPesanan): ?array
{
    $b = q_row('SELECT * FROM pembayaran WHERE id_pesanan = ? AND gateway IS NOT NULL', [$idPesanan]);
    if ($b && $b['status_gateway'] === 'menunggu' && $b['kedaluwarsa_at'] && strtotime($b['kedaluwarsa_at']) <= time()) {
        if ($b['gateway'] === 'simulasi') {
            qris_terapkan_status($b['gateway_order_id'], 'kedaluwarsa', null, null, 'sistem');
        } elseif (!$b['status_dicek_at'] || strtotime($b['status_dicek_at']) < time() - 30) {
            qris_cek_midtrans($b['gateway_order_id'], 'cek-kedaluwarsa');
        }
        $b = q_row('SELECT * FROM pembayaran WHERE id_pembayaran = ?', [$b['id_pembayaran']]);
    }
    if ($b) $b['menunggu_konfirmasi'] = $b['status_gateway'] === 'menunggu' && $b['kedaluwarsa_at'] && strtotime($b['kedaluwarsa_at']) <= time();
    return $b;
}

/**
 * Validasi jawaban "cek status" Midtrans terhadap percobaan yang tersimpan.
 * Mengembalikan pesan kesalahan, atau null bila cocok.
 */
function midtrans_validasi_status(array $r, array $c): ?string
{
    if (($r['order_id'] ?? null) !== $c['gateway_order_id']) return 'order_id tidak cocok';
    if (!in_array((string)($r['status_code'] ?? ''), ['200', '201', '202', '407'], true)) return 'status_code tidak dikenal: ' . ($r['status_code'] ?? '-');
    $gross = midtrans_nominal($r['gross_amount'] ?? null);
    if ($gross === null || $gross !== (int)$c['nominal']) return 'nominal tidak sama dengan tagihan (' . ($r['gross_amount'] ?? '-') . ' ≠ ' . $c['nominal'] . ')';
    if (isset($r['currency']) && $r['currency'] !== 'IDR') return 'mata uang bukan IDR';
    if (!empty($c['gateway_transaksi_id']) && isset($r['transaction_id']) && $r['transaction_id'] !== $c['gateway_transaksi_id']) return 'transaction_id tidak cocok';
    $pt = (string)($r['payment_type'] ?? '');
    if ($pt !== '') {
        if ($c['metode'] === 'qris' && $pt !== 'qris') return 'jenis pembayaran bukan QRIS (' . $pt . ')';
        if ($c['metode'] !== 'qris') {
            if ($c['va_bank'] === 'mandiri' && $pt !== 'echannel') return 'jenis pembayaran bukan Mandiri Bill (' . $pt . ')';
            if ($c['va_bank'] !== 'mandiri') {
                if ($pt !== 'bank_transfer') return 'jenis pembayaran bukan Virtual Account (' . $pt . ')';
                $bank = $r['va_numbers'][0]['bank'] ?? null;
                if ($bank !== null && strtolower((string)$bank) !== $c['va_bank']) return 'bank Virtual Account tidak cocok';
            }
        }
    }
    return null;
}

/** Petakan status Midtrans ke status aplikasi; null bila tidak dikenal (diabaikan & dicatat). */
function midtrans_ke_status(string $ts, string $fraud = ''): ?string
{
    return match ($ts) {
        'settlement' => 'berhasil',
        'capture' => match ($fraud) { 'accept', '' => 'berhasil', 'challenge' => 'menunggu', default => 'gagal' },
        'pending' => 'menunggu',
        'expire' => 'kedaluwarsa',
        'cancel' => 'dibatalkan',
        'deny', 'failure' => 'gagal',
        'refund', 'partial_refund', 'chargeback', 'partial_chargeback' => 'dikembalikan',
        default => null,
    };
}

/**
 * Tanyakan status sebuah order ke Midtrans lalu terapkan (bila valid).
 * Mengembalikan status aplikasi hasil Midtrans, atau null bila tidak dapat dipastikan.
 */
function qris_cek_midtrans(string $orderId, string $sumber, bool $lemparGalat = false): ?string
{
    $c = percobaan_by_order($orderId);
    if (!$c || $c['gateway'] !== 'midtrans') return null;
    q('UPDATE pembayaran SET status_dicek_at = ? WHERE gateway_order_id = ?', [now_str(), $orderId]);
    try {
        $r = midtrans_api('GET', '/v2/' . rawurlencode($orderId) . '/status');
    } catch (Throwable $e) {
        log_gateway($orderId, null, ['error' => $e->getMessage()], 'gagal-cek', $sumber);
        if ($lemparGalat) throw $e;   // webhook → HTTP 500 agar Midtrans mengirim ulang
        return null;
    }
    if ((string)($r['status_code'] ?? '') === '404') {
        // Midtrans tidak mengenal transaksi ini. Hanya dianggap kedaluwarsa bila masa berlakunya memang sudah lewat.
        log_gateway($orderId, '404', $r, 'tidak-ditemukan', $sumber);
        if ($c['status'] === 'menunggu' && $c['kedaluwarsa_at'] && strtotime($c['kedaluwarsa_at']) <= time()) {
            qris_terapkan_status($orderId, 'kedaluwarsa', null, null, $sumber, 'Transaksi tidak ditemukan di Midtrans setelah masa berlaku habis.');
            return 'kedaluwarsa';
        }
        return null;
    }
    if ($err = midtrans_validasi_status($r, $c)) {
        q('UPDATE percobaan_pembayaran SET perlu_tinjau = 1, alasan = ? WHERE id_percobaan = ?', ['Data Midtrans tidak cocok: ' . $err, $c['id_percobaan']]);
        log_gateway($orderId, $r['transaction_status'] ?? null, $r, 'ditolak', $sumber . ': ' . $err);
        return null;
    }
    $status = midtrans_ke_status((string)($r['transaction_status'] ?? ''), (string)($r['fraud_status'] ?? ''));
    if ($status === null) { log_gateway($orderId, $r['transaction_status'] ?? null, $r, 'status-tak-dikenal', $sumber); return null; }
    $ubah = qris_terapkan_status($orderId, $status, $r['transaction_id'] ?? null, midtrans_nominal($r['gross_amount']), $sumber);
    log_gateway($orderId, $r['transaction_status'] ?? null, $r, $ubah ? 'diterapkan' : 'tanpa-perubahan', $sumber);
    return $status;
}

/* ======================================================================
 *  Membuat transaksi
 * ====================================================================== */

/** Validasi respons /v2/charge Midtrans. Mengembalikan pesan kesalahan atau null. */
function midtrans_qris_url(array $r): ?string
{
    $urls = [];
    foreach ($r['actions'] ?? [] as $a) {
        if (!is_array($a)) continue;
        $nama = $a['name'] ?? '';
        $url = $a['url'] ?? null;
        if (!in_array($nama, ['generate-qr-code', 'generate-qr-code-v2'], true)
            || !is_string($url) || strlen($url) > 500 || !filter_var($url, FILTER_VALIDATE_URL)) continue;
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])) continue;
        $urls[$nama] = $url;
    }
    // QR tanpa border lebih praktis untuk simulator; v2 juga didukung.
    return $urls['generate-qr-code'] ?? $urls['generate-qr-code-v2'] ?? null;
}

function midtrans_validasi_charge(array $r, string $orderId, int $total, string $jenis, ?string $bank): ?string
{
    if ((string)($r['status_code'] ?? '') !== '201') return (string)($r['status_message'] ?? 'Midtrans menolak transaksi') . ' (kode ' . ($r['status_code'] ?? '-') . ')';
    if (($r['order_id'] ?? null) !== $orderId) return 'order_id respons tidak cocok';
    if (midtrans_nominal($r['gross_amount'] ?? null) !== $total) return 'nominal respons tidak sama dengan tagihan';
    if (($r['transaction_status'] ?? '') !== 'pending') return 'status awal bukan pending';
    if (empty($r['transaction_id']) || !is_string($r['transaction_id'])) return 'transaction_id kosong';
    if ($jenis === 'qris') {
        if (($r['payment_type'] ?? '') !== 'qris') return 'jenis pembayaran bukan QRIS';
        if (midtrans_qris_url($r) === null) return 'Midtrans tidak memberikan URL gambar QRIS resmi (generate-qr-code).';
    } elseif ($bank === 'mandiri') {
        if (($r['payment_type'] ?? '') !== 'echannel') return 'jenis pembayaran bukan Mandiri Bill';
        if (!preg_match('/^\d{6,20}$/', (string)($r['bill_key'] ?? '')) || !preg_match('/^\d{3,10}$/', (string)($r['biller_code'] ?? ''))) return 'bill key / biller code tidak valid';
    } else {
        if (($r['payment_type'] ?? '') !== 'bank_transfer') return 'jenis pembayaran bukan Virtual Account';
        $va = $r['va_numbers'][0] ?? null;
        if (!is_array($va) || strtolower((string)($va['bank'] ?? '')) !== $bank) return 'bank Virtual Account tidak cocok';
        if (!preg_match('/^\d{8,20}$/', (string)($va['va_number'] ?? ''))) return 'nomor Virtual Account tidak valid';
    }
    return null;
}

/**
 * Buat (atau pakai ulang) QRIS / Virtual Account untuk tagihan sebuah pesanan.
 * Urutan aman: kunci pesanan → periksa → RESERVASI percobaan (indeks unik) → panggil Midtrans
 * → validasi respons → simpan. Bila gagal di tengah jalan, transaksi di Midtrans dibatalkan.
 */
function qris_buat(int $idPesanan, string $jenis = 'qris', ?string $bank = null): array
{
    $jenis = $jenis === 'va' ? 'va' : 'qris';
    if ($jenis === 'va' && !isset(VA_BANK[$bank ?? ''])) throw new RuntimeException('Pilih bank Virtual Account terlebih dahulu.');
    if ($jenis === 'qris') $bank = null;
    $mode = qris_mode();
    if ($mode === 'nonaktif') {
        throw new RuntimeException('Pembayaran otomatis belum aktif. ' . (app_env() === 'development'
            ? (midtrans_konfig_salah() ?? 'Periksa konfigurasi Midtrans.') : 'Silakan gunakan Transfer Manual atau Tunai.'));
    }

    return dengan_kunci_bayar($idPesanan, function () use ($idPesanan, $jenis, $bank, $mode) {
        $p = q_row(sql_pesanan() . ' WHERE p.id_pesanan = ?', [$idPesanan]);
        if (!$p) throw new RuntimeException('Pesanan tidak ditemukan.');
        if ($p['status_pesanan'] === 'Dibatalkan') throw new RuntimeException('Pesanan sudah dibatalkan.');
        if ($p['total_biaya'] === null) throw new RuntimeException('Tagihan belum tersedia. Tunggu cucian ditimbang admin.');
        if ((int)$p['total_biaya'] <= 0) throw new RuntimeException('Tagihan ini Rp 0 dan sudah lunas otomatis.');
        if ($p['status_pembayaran'] === 'terverifikasi') throw new RuntimeException('Tagihan ini sudah lunas.');

        $lama = qris_data($idPesanan);
        $lamaAktif = $lama && $lama['status_gateway'] === 'menunggu' && $lama['status_pembayaran'] === 'menunggu';
        if ($lama && $lama['status_pembayaran'] === 'terverifikasi') throw new RuntimeException('Tagihan ini sudah lunas.');
        if ($p['status_pembayaran'] === 'menunggu' && !$lamaAktif) throw new RuntimeException('Pembayaran ' . label_metode($p['metode_pembayaran']) . ' sedang menunggu verifikasi kasir.');
        if ($lamaAktif) {
            if ($lama['menunggu_konfirmasi']) throw new RuntimeException(label_bayar_otomatis($lama) . ' sebelumnya sudah lewat masa berlaku, tetapi statusnya sedang dipastikan ke Midtrans. Coba lagi sebentar.');
            $sama = $jenis === 'qris' ? $lama['metode_pembayaran'] === 'qris' : ($lama['metode_pembayaran'] === 'transfer' && $lama['va_bank'] === $bank);
            if (
    $sama
    && (int)$lama['jumlah_bayar'] === (int)$p['total_biaya']
    && $lama['gateway'] === $mode
    && $lama['lingkungan'] === lingkungan_bayar()
    && ($jenis !== 'qris' || $mode === 'simulasi' || !empty($lama['qris_url']))
) {
    return $lama;
}
            throw new RuntimeException('Masih ada ' . label_bayar_otomatis($lama) . ' yang aktif. Batalkan dulu sebelum memilih cara lain.');
        }

        $total = (int)$p['total_biaya'];
        $menit = max(5, min(1440 * 3, (int)app('qris_berlaku_menit', 1440)));
        $orderId = 'RL-' . $p['id_pesanan'] . '-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $exp = date('Y-m-d H:i:s', time() + $menit * 60);
        $gateway = $mode === 'midtrans' ? 'midtrans' : 'simulasi';
        $ling = lingkungan_bayar();

        // Reservasi: indeks unik uq_percobaan_aktif menolak percobaan aktif kedua untuk pesanan yang sama.
        try {
            q('INSERT INTO percobaan_pembayaran (id_pesanan, metode, gateway, lingkungan, gateway_order_id, va_bank, nominal, status, dibuat_oleh, dibuat_at, kedaluwarsa_at)
               VALUES (?,?,?,?,?,?,?, \'menunggu\', ?,?,?)', [$idPesanan, $jenis === 'qris' ? 'qris' : 'transfer', $gateway, $ling, $orderId, $bank, $total, user_id() ?: null, now_str(), $exp]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') throw new RuntimeException('Masih ada pembayaran otomatis aktif untuk tagihan ini. Muat ulang halaman.');
            throw $e;
        }
        $idCoba = (int)db()->lastInsertId();

        $vaNo = null; $vaBiller = null; $qrString = null; $qrUrl = null;
        try {
            if ($gateway === 'midtrans') {
                $req = [
                    'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $total],
                    'item_details' => [['id' => 'LAUNDRY-' . $p['id_pesanan'], 'price' => $total, 'quantity' => 1, 'name' => mb_substr('Laundry ' . $p['kode_pesanan'], 0, 50)]],
                    'customer_details' => ['first_name' => mb_substr($p['nama_pelanggan'], 0, 50), 'phone' => $p['no_hp']],
                    'custom_expiry' => ['expiry_duration' => $menit, 'unit' => 'minute'],
                ];
                if ($jenis === 'qris') $req += ['payment_type' => 'qris', 'qris' => ['acquirer' => 'gopay']];
                elseif ($bank === 'mandiri') $req += ['payment_type' => 'echannel', 'echannel' => ['bill_info1' => 'Pembayaran:', 'bill_info2' => 'Laundry ' . $p['kode_pesanan']]];
                else $req += ['payment_type' => 'bank_transfer', 'bank_transfer' => ['bank' => $bank]];
                $r = midtrans_api('POST', '/v2/charge', $req);
                if ($err = midtrans_validasi_charge($r, $orderId, $total, $jenis, $bank)) throw new RuntimeException('Respons Midtrans tidak valid: ' . $err);
                $trxId = (string)$r['transaction_id'];
                if ($jenis === 'qris') {
                    // URL resmi dari charge API adalah sumber gambar utama.
                    $qrUrl = midtrans_qris_url($r);
                    $payload = $r['qr_string'] ?? null;
                    $qrString = is_string($payload) && str_starts_with($payload, '000201') ? $payload : null;
                } elseif ($bank === 'mandiri') {
                    $vaNo = (string)$r['bill_key']; $vaBiller = (string)$r['biller_code'];
                } else {
                    $vaNo = (string)$r['va_numbers'][0]['va_number'];
                }
                // Midtrans mengirim expiry_time dalam WIB (GMT+7) tanpa zona waktu; baca eksplisit sebagai Asia/Jakarta.
                if (!empty($r['expiry_time'])) {
                    try {
                        $t = (new DateTimeImmutable((string)$r['expiry_time'], new DateTimeZone('Asia/Jakarta')))->getTimestamp();
                        if ($t > time() + 60 && $t < time() + 3 * 86400) $exp = date('Y-m-d H:i:s', $t);
                    } catch (Throwable $e) { /* pakai masa berlaku bawaan */ }
                }
                log_gateway($orderId, 'pending', $r, 'dibuat', 'charge ' . ($jenis === 'qris' ? 'qris' : $bank));
            } else {
                $trxId = 'SIM-' . strtoupper(bin2hex(random_bytes(6)));
                if ($jenis === 'qris') $qrString = qris_payload_simulasi($total, $orderId);
                else {
                    $acak = fn(int $n) => implode('', array_map(fn() => random_int(0, 9), range(1, $n)));
                    [$vaNo, $vaBiller] = match ($bank) {
                        'bca' => ['12345' . $acak(11), null], 'bni' => ['988' . $acak(13), null],
                        'bri' => ['88810' . $acak(11), null], default => [$acak(12), '70012'],
                    };
                }
            }
        } catch (Throwable $e) {
            // Transaksi mungkin sudah terbentuk di Midtrans walau responsnya gagal/terputus: batalkan agar tidak bisa dibayar.
            if ($gateway === 'midtrans') { try { midtrans_api('POST', '/v2/' . rawurlencode($orderId) . '/cancel'); } catch (Throwable $e2) {} }
            q("UPDATE percobaan_pembayaran SET status = 'gagal', alasan = ?, selesai_at = ? WHERE id_percobaan = ?", [mb_substr('Gagal dibuat: ' . $e->getMessage(), 0, 300), now_str(), $idCoba]);
            log_gateway($orderId, null, ['error' => $e->getMessage()], 'gagal-dibuat', 'charge');
            throw new RuntimeException('Gagal membuat ' . ($jenis === 'qris' ? 'QRIS' : 'Virtual Account') . '. ' . $e->getMessage());
        }

        q('UPDATE percobaan_pembayaran SET gateway_transaksi_id = ?, va_number = ?, va_biller = ?, qris_string = ?, kedaluwarsa_at = ? WHERE id_percobaan = ?',
            [$trxId, $vaNo, $vaBiller, $qrString, $exp, $idCoba]);

        db()->beginTransaction();
        try {
            $ada = q_row('SELECT * FROM pembayaran WHERE id_pesanan = ? FOR UPDATE', [$idPesanan]);
            if ($ada && $ada['status_pembayaran'] === 'terverifikasi') throw new RuntimeException('Tagihan ini sudah lunas.');
            $kolom = [now_str(), $jenis === 'qris' ? 'qris' : 'transfer', $total, 'menunggu', null, $gateway, $ling, $ling === 'production' ? 0 : 1, $orderId, $trxId, 'menunggu', $qrString, $qrUrl,
                $bank, $vaNo, $vaBiller, $exp, null, null, null];
            $set = 'tanggal_bayar = ?, metode_pembayaran = ?, jumlah_bayar = ?, status_pembayaran = ?, bukti_pembayaran = ?, gateway = ?, lingkungan = ?, uji = ?, gateway_order_id = ?,
                   gateway_transaksi_id = ?, status_gateway = ?, qris_string = ?, qris_url = ?, va_bank = ?, va_number = ?, va_biller = ?, kedaluwarsa_at = ?, status_dicek_at = ?, dibayar_at = ?, alasan_tolak = ?';
            if ($ada) q("UPDATE pembayaran SET $set WHERE id_pembayaran = ?", array_merge($kolom, [$ada['id_pembayaran']]));
            else q('INSERT INTO pembayaran (tanggal_bayar, metode_pembayaran, jumlah_bayar, status_pembayaran, bukti_pembayaran, gateway, lingkungan, uji, gateway_order_id,
                    gateway_transaksi_id, status_gateway, qris_string, qris_url, va_bank, va_number, va_biller, kedaluwarsa_at, status_dicek_at, dibayar_at, alasan_tolak, id_pesanan)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($kolom, [$idPesanan]));
            db()->commit();
        } catch (Throwable $e) {
            db()->rollBack();
            if ($gateway === 'midtrans') { try { midtrans_api('POST', '/v2/' . rawurlencode($orderId) . '/cancel'); } catch (Throwable $e2) {} }
            q("UPDATE percobaan_pembayaran SET status = 'gagal', alasan = ?, selesai_at = ? WHERE id_percobaan = ?", [mb_substr('Gagal disimpan: ' . $e->getMessage(), 0, 300), now_str(), $idCoba]);
            throw $e;
        }
        return qris_data($idPesanan);
    });
}

/* ======================================================================
 *  Menerapkan status (webhook, cek status, pembatalan, simulasi)
 * ====================================================================== */

/**
 * Terapkan status gateway pada sebuah percobaan (order_id) — idempoten dan dengan aturan perpindahan status:
 *  - menunggu → berhasil / gagal / kedaluwarsa / dibatalkan;  berhasil → dikembalikan (refund).
 *  - Status final lain tidak bisa diubah, KECUALI dana terbukti masuk (berhasil) setelah transaksi ditutup:
 *    tetap dicatat dan ditandai "perlu ditinjau".
 *  - Dana masuk dari percobaan LAMA (setelah pelanggan ganti metode) tetap diakui; transaksi aktif yang baru dibatalkan.
 *  - Dana masuk saat tagihan sudah lunas / pesanan dibatalkan → tidak dihitung ganda, ditandai perlu refund.
 */
function qris_terapkan_status(string $orderId, string $status, ?string $trxId, ?int $gross, string $sumber, ?string $alasan = null): bool
{
    if (!in_array($status, ['menunggu', 'berhasil', 'gagal', 'kedaluwarsa', 'dibatalkan', 'dikembalikan'], true)) return false;
    $mulai = !db()->inTransaction();
    if ($mulai) db()->beginTransaction();
    $batalkanSetelah = null;
    try {
        $c = percobaan_by_order($orderId, true);
        if (!$c) { if ($mulai) db()->rollBack(); return false; }
        $b = q_row('SELECT * FROM pembayaran WHERE id_pesanan = ? FOR UPDATE', [$c['id_pesanan']]);
        $ps = q_row('SELECT id_pelanggan, kode_pesanan, status_pesanan FROM pesanan WHERE id_pesanan = ?', [$c['id_pesanan']]);
        $kini = $b && $b['gateway_order_id'] === $orderId;          // percobaan ini yang sedang tampil di tagihan
        $nm = nama_percobaan($c);
        $ubah = false;

        if ($c['status'] === $status) { /* idempoten */ }
        elseif ($status === 'menunggu') { /* tidak ada perubahan */ }
        elseif ($status === 'berhasil') {
            if ($gross !== null && $gross !== (int)$c['nominal']) throw new RuntimeException('Nominal dari gateway tidak sama dengan tagihan.');
            if ($trxId && $c['gateway_transaksi_id'] && $trxId !== $c['gateway_transaksi_id']) throw new RuntimeException('transaction_id dari gateway tidak cocok.');
            $telat = $c['status'] !== 'menunggu';
            $sudahLunas = $b && $b['status_pembayaran'] === 'terverifikasi' && !$kini;
            if ($c['status'] === 'dikembalikan') { /* dana sudah dikembalikan; abaikan */ }
            elseif ($sudahLunas || $ps['status_pesanan'] === 'Dibatalkan') {
                $ket = $ps['status_pesanan'] === 'Dibatalkan' ? 'Dana diterima tetapi pesanan sudah dibatalkan — perlu refund.' : 'Dana diterima tetapi tagihan sudah lunas lewat cara lain — perlu refund.';
                q("UPDATE percobaan_pembayaran SET status = 'berhasil', perlu_tinjau = 1, alasan = ?, selesai_at = ?, gateway_transaksi_id = COALESCE(?, gateway_transaksi_id) WHERE id_percobaan = ?",
                    [$ket, now_str(), $trxId, $c['id_percobaan']]);
                $ubah = true;
            } elseif (!$b || $b['status_pembayaran'] !== 'terverifikasi') {
                if (!$kini && $b && $b['gateway_order_id'] && $b['status_gateway'] === 'menunggu') $batalkanSetelah = $b['gateway_order_id'];   // transaksi aktif lain dibatalkan
                $kolom = [now_str(), $c['metode'], (int)$c['nominal'], $c['gateway'], $c['lingkungan'], $c['lingkungan'] === 'production' ? 0 : 1, $orderId,
                    $trxId ?: $c['gateway_transaksi_id'], $c['qris_string'], $c['va_bank'], $c['va_number'], $c['va_biller'], $c['kedaluwarsa_at'], now_str()];
                $set = "tanggal_bayar = ?, metode_pembayaran = ?, jumlah_bayar = ?, status_pembayaran = 'terverifikasi', bukti_pembayaran = NULL, gateway = ?, lingkungan = ?, uji = ?,
                        gateway_order_id = ?, gateway_transaksi_id = ?, status_gateway = 'berhasil', qris_string = ?, va_bank = ?, va_number = ?, va_biller = ?, kedaluwarsa_at = ?, dibayar_at = ?, alasan_tolak = NULL";
                if ($b) q("UPDATE pembayaran SET $set WHERE id_pembayaran = ?", array_merge($kolom, [$b['id_pembayaran']]));
                else q("INSERT INTO pembayaran SET $set, id_pesanan = ?", array_merge($kolom, [$c['id_pesanan']]));
                q("UPDATE percobaan_pembayaran SET status = 'berhasil', selesai_at = ?, gateway_transaksi_id = COALESCE(?, gateway_transaksi_id), perlu_tinjau = perlu_tinjau OR ?,
                     alasan = IF(?, 'Dana diterima setelah transaksi ditutup — diakui sesuai konfirmasi Midtrans.', alasan) WHERE id_percobaan = ?",
                    [now_str(), $trxId, (int)$telat, (int)$telat, $c['id_percobaan']]);
                kirim_notifikasi((int)$ps['id_pelanggan'], (int)$c['id_pesanan'], "Pembayaran $nm berhasil",
                    "Pembayaran {$ps['kode_pesanan']} sebesar " . rupiah($c['nominal']) . " via $nm telah diterima. Status tagihan: LUNAS.");
                $ubah = true;
            }
        }
        elseif ($status === 'dikembalikan') {
            if ($c['status'] === 'berhasil') {
                q("UPDATE percobaan_pembayaran SET status = 'dikembalikan', perlu_tinjau = 1, alasan = 'Dana dikembalikan (refund/chargeback) melalui Midtrans.', selesai_at = ? WHERE id_percobaan = ?", [now_str(), $c['id_percobaan']]);
                if ($kini && $b['status_pembayaran'] === 'terverifikasi')
                    q("UPDATE pembayaran SET status_gateway = 'dikembalikan', status_pembayaran = 'ditolak', alasan_tolak = 'Dana dikembalikan (refund) melalui Midtrans.' WHERE id_pembayaran = ?", [$b['id_pembayaran']]);
                $ubah = true;
            }
        }
        else {   // gagal / kedaluwarsa / dibatalkan
            if ($c['status'] === 'menunggu') {
                $alasan ??= match ($status) { 'kedaluwarsa' => "$nm kedaluwarsa sebelum dibayar.", 'dibatalkan' => "$nm dibatalkan.", default => "Pembayaran $nm gagal/ditolak." };
                q('UPDATE percobaan_pembayaran SET status = ?, alasan = ?, selesai_at = ?, gateway_transaksi_id = COALESCE(?, gateway_transaksi_id) WHERE id_percobaan = ?',
                    [$status, mb_substr($alasan, 0, 300), now_str(), $trxId, $c['id_percobaan']]);
                if ($kini && $b['status_pembayaran'] === 'menunggu') {
                    q("UPDATE pembayaran SET status_gateway = ?, status_pembayaran = 'ditolak', alasan_tolak = ? WHERE id_pembayaran = ?", [$status, mb_substr($alasan, 0, 300), $b['id_pembayaran']]);
                    if (!in_array($sumber, ['pelanggan', 'pesanan-batal'], true))
                        kirim_notifikasi((int)$ps['id_pelanggan'], (int)$c['id_pesanan'], $status === 'kedaluwarsa' ? "$nm kedaluwarsa" : ($status === 'dibatalkan' ? "$nm dibatalkan" : "Pembayaran $nm gagal"),
                            "Pesanan {$ps['kode_pesanan']}: $alasan Silakan buat pembayaran baru atau pilih metode lain.");
                }
                $ubah = true;
            }
        }
        if ($mulai) db()->commit();
    } catch (Throwable $e) {
        if ($mulai && db()->inTransaction()) db()->rollBack();
        if (isset($c) && $c) q('UPDATE percobaan_pembayaran SET perlu_tinjau = 1, alasan = ? WHERE id_percobaan = ?', [mb_substr('Status ditolak sistem: ' . $e->getMessage(), 0, 300), $c['id_percobaan']]);
        throw $e;
    }
    if ($batalkanSetelah) {
        try { pembayaran_batalkan_di_gateway($batalkanSetelah, 'sistem', 'Dibatalkan otomatis karena tagihan sudah dibayar lewat transaksi lain.'); }
        catch (Throwable $e) { log_gateway($batalkanSetelah, null, ['error' => $e->getMessage()], 'gagal-batal', 'otomatis'); }
    }
    return $ubah;
}

/* ======================================================================
 *  Pembatalan (Midtrans dulu, database belakangan)
 * ====================================================================== */

/**
 * Batalkan satu order di Midtrans dan PASTIKAN hasilnya lewat cek status, baru ubah database.
 * Mengembalikan status akhir aplikasi: 'dibatalkan', 'kedaluwarsa', 'gagal', atau 'berhasil' (ternyata sudah dibayar).
 * Melempar RuntimeException — tanpa mengubah database — bila Midtrans tidak dapat dihubungi / belum membatalkan.
 */
function pembayaran_batalkan_di_gateway(string $orderId, string $sumber, string $alasan): string
{
    $c = percobaan_by_order($orderId);
    if (!$c) throw new RuntimeException('Transaksi tidak ditemukan.');
    if ($c['status'] !== 'menunggu') return $c['status'];
    if ($c['gateway'] === 'simulasi') {
        qris_terapkan_status($orderId, 'dibatalkan', null, null, $sumber, $alasan);
        return 'dibatalkan';
    }

    $jalur = rawurlencode($orderId);
    $cancel = midtrans_api('POST', "/v2/$jalur/cancel");                      // melempar bila jaringan gagal → database tidak disentuh
    log_gateway($orderId, $cancel['transaction_status'] ?? null, $cancel, 'batal-diminta', $sumber);
    $cek = midtrans_api('GET', "/v2/$jalur/status");
    if (($cek['transaction_status'] ?? '') === 'pending') {
        // Sebagian metode menolak "cancel" untuk transaksi pending; coba "expire" lalu cek ulang.
        $exp = midtrans_api('POST', "/v2/$jalur/expire");
        log_gateway($orderId, $exp['transaction_status'] ?? null, $exp, 'expire-diminta', $sumber);
        $cek = midtrans_api('GET', "/v2/$jalur/status");
    }
    if ((string)($cek['status_code'] ?? '') === '404') {
        // Tidak pernah terbentuk di Midtrans → aman ditutup.
        qris_terapkan_status($orderId, 'dibatalkan', null, null, $sumber, $alasan . ' (tidak tercatat di Midtrans)');
        return 'dibatalkan';
    }
    if ($err = midtrans_validasi_status($cek, $c)) throw new RuntimeException('Jawaban Midtrans tidak valid (' . $err . '). Pembayaran belum dibatalkan.');
    $st = midtrans_ke_status((string)($cek['transaction_status'] ?? ''), (string)($cek['fraud_status'] ?? ''));
    if ($st === 'menunggu' || $st === null)
        throw new RuntimeException('Midtrans belum membatalkan transaksi ini (status: ' . ($cek['transaction_status'] ?? '-') . '). Tidak ada perubahan; coba lagi.');
    qris_terapkan_status($orderId, $st, $cek['transaction_id'] ?? null, midtrans_nominal($cek['gross_amount'] ?? null), $sumber, $st === 'dibatalkan' ? $alasan : null);
    log_gateway($orderId, $cek['transaction_status'] ?? null, $cek, 'batal-' . $st, $sumber);
    return $st;
}

/** Pelanggan membatalkan pembayaran otomatis aktif untuk berganti metode. */
function qris_batal(int $idPesanan): ?array
{
    return dengan_kunci_bayar($idPesanan, function () use ($idPesanan) {
        $b = qris_data($idPesanan);
        if (!$b || $b['status_gateway'] !== 'menunggu') throw new RuntimeException('Tidak ada pembayaran otomatis aktif yang bisa dibatalkan.');
        $hasil = pembayaran_batalkan_di_gateway($b['gateway_order_id'], 'pelanggan', 'Dibatalkan pelanggan untuk berganti metode pembayaran.');
        if ($hasil === 'berhasil') throw new RuntimeException('Pembayaran ini ternyata sudah diterima Midtrans, sehingga tidak dibatalkan. Tagihan sudah LUNAS.');
        return qris_data($idPesanan);
    });
}

/**
 * Dipanggil saat pesanan laundry dibatalkan: transaksi otomatis yang masih aktif dibatalkan dulu di Midtrans.
 * Melempar RuntimeException bila belum bisa dibatalkan atau ternyata sudah dibayar (pesanan tidak boleh dibatalkan).
 */
function pembayaran_batal_karena_pesanan(int $idPesanan): void
{
    dengan_kunci_bayar($idPesanan, function () use ($idPesanan) {
        $b = qris_data($idPesanan);
        if (!$b || $b['status_gateway'] !== 'menunggu') return;
        try {
            $hasil = pembayaran_batalkan_di_gateway($b['gateway_order_id'], 'pesanan-batal', 'Dibatalkan karena pesanan laundry dibatalkan.');
        } catch (RuntimeException $e) {
            throw new RuntimeException('Pesanan belum dibatalkan karena ' . label_bayar_otomatis($b) . ' aktif gagal dibatalkan di Midtrans: ' . $e->getMessage());
        }
        if ($hasil === 'berhasil') throw new RuntimeException('Pesanan tidak dibatalkan: pelanggan sudah membayar lewat ' . label_bayar_otomatis($b) . ' dan tagihan kini LUNAS.');
    });
}

/** Cek status langsung ke gateway (dipanggil berkala oleh halaman pembayaran; cadangan bila webhook belum masuk). */
function qris_sinkron(int $idPesanan): ?array
{
    $b = qris_data($idPesanan);
    if (!$b || $b['status_gateway'] !== 'menunggu' || $b['gateway'] !== 'midtrans') return $b;
    if (!$b['status_dicek_at'] || strtotime($b['status_dicek_at']) < time() - 3) qris_cek_midtrans($b['gateway_order_id'], 'cek-status');
    return qris_data($idPesanan);
}

function label_status_gateway(?string $s): array
{
    return match ($s) {
        'berhasil' => ['Berhasil', 'green'], 'gagal' => ['Gagal', 'red'], 'kedaluwarsa' => ['Kedaluwarsa', 'gray'],
        'dibatalkan' => ['Dibatalkan', 'gray'], 'dikembalikan' => ['Dana Dikembalikan', 'red'],
        default => ['Menunggu Pembayaran', 'amber'],
    };
}

/** Nama singkat pembayaran otomatis: "QRIS" atau "Virtual Account BCA". */
function label_bayar_otomatis(array $b): string
{
    return $b['metode_pembayaran'] === 'qris' ? 'QRIS' : 'Virtual Account ' . (VA_BANK[$b['va_bank'] ?? ''] ?? '');
}

/** Tabel riwayat percobaan pembayaran (dipakai halaman pelanggan & admin). */
function tabel_riwayat_percobaan(array $rows, bool $admin = false): string
{
    $h = '<div class="table-wrap"><table class="tbl"><thead><tr><th>Waktu</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Keterangan</th>'
       . ($admin ? '<th>Order ID / Transaksi</th>' : '') . '</tr></thead><tbody>';
    foreach ($rows as $c) {
        [$lbl, $warna] = label_status_percobaan($c['status']);
        $uji = $admin && $c['lingkungan'] && $c['lingkungan'] !== 'production' ? ' ' . pill($c['lingkungan'] === 'simulasi' ? 'Simulasi' : 'Sandbox', 'gray') : '';
        $nomor = $c['va_number'] ? '<br><small class="muted mono">' . e(($c['va_biller'] ? $c['va_biller'] . ' / ' : '') . $c['va_number']) . '</small>' : '';
        $h .= '<tr><td>' . e(tgl($c['dibuat_at'])) . ($c['selesai_at'] ? '<br><small class="muted">selesai ' . e(tgl($c['selesai_at'])) . '</small>' : '') . '</td>'
            . '<td><b>' . e(nama_percobaan($c)) . '</b>' . $uji . ($admin ? $nomor : '') . '</td>'
            . '<td style="white-space:nowrap">' . rupiah($c['nominal']) . '</td>'
            . '<td>' . pill($lbl, $warna) . ($admin && $c['perlu_tinjau'] ? ' ' . pill('Perlu ditinjau', 'red') : '') . '</td>'
            . '<td><small>' . e($c['alasan'] ?: '-') . '</small></td>'
            . ($admin ? '<td><small class="mono">' . e($c['gateway_order_id'] ?: '-') . '<br>' . e($c['gateway_transaksi_id'] ?: '') . '</small></td>' : '') . '</tr>';
    }
    return $h . '</tbody></table></div>';
}
