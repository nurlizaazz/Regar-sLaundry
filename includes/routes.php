<?php
/**
 * Daftar rute yang diizinkan (revisi 17): index.php?page=<rute>
 * Format: 'rute' => [file, hak akses]
 *   hak akses: null = publik, 'login' = semua pengguna yang login, atau role tertentu.
 * Halaman yang tidak ada di daftar ini tidak dapat dibuka.
 */
const ROUTES = [
    // Umum
    'beranda'           => ['beranda.php', null],
    'layanan'           => ['layanan.php', null],
    'login'             => ['login.php', null],
    'register'          => ['register.php', null],
    'lupa-password'     => ['lupa_password.php', null],
    'logout'            => ['logout.php', 'login'],
    'profil'            => ['profil.php', 'login'],
    'ganti-password'    => ['ganti_password.php', 'login'],
    'notif-baca'        => ['notif_baca.php', 'login'],
    'struk'             => ['struk.php', 'login'],
    'nota'              => ['nota.php', 'login'],

    // Pelanggan
    'pelanggan-dashboard'     => ['pelanggan/dashboard.php', 'pelanggan'],
    'pesan-laundry'         => ['pelanggan/pesan.php', 'pelanggan'],
    'detail-pesanan'       => ['pelanggan/pesanan.php', 'pelanggan'],
    'pembayaran'    => ['pelanggan/pembayaran.php', 'pelanggan'],
    'riwayat-transaksi'       => ['pelanggan/riwayat.php', 'pelanggan'],
    'voucher'       => ['pelanggan/voucher.php', 'pelanggan'],
    'keluhan'       => ['pelanggan/keluhan.php', 'pelanggan'],
    'notifikasi'    => ['pelanggan/notifikasi.php', 'pelanggan'],

    // Admin
    'admin-dashboard'         => ['admin/dashboard.php', 'admin'],
    'data-pelanggan'         => ['admin/pelanggan.php', 'admin'],
    'data-pesanan'           => ['admin/pesanan.php', 'admin'],
    'pemeriksaan'       => ['admin/pemeriksaan.php', 'admin'],
    'status-pesanan'            => ['admin/status.php', 'admin'],
    'admin-pembayaran'        => ['admin/pembayaran.php', 'admin'],
    'admin-voucher'           => ['admin/voucher.php', 'admin'],
    'admin-keluhan'           => ['admin/keluhan.php', 'admin'],

    // Owner
    'owner-dashboard'         => ['owner/dashboard.php', 'owner'],
    'owner-pesanan'           => ['owner/pesanan.php', 'owner'],
    'owner-transaksi'         => ['owner/transaksi.php', 'owner'],
    'laporan'           => ['owner/laporan.php', 'owner'],

    // API (JSON)
    'api-poll'                => ['api/poll.php', 'login'],
    'api-jarak'               => ['api/jarak.php', 'login'],
    'api-qris'                => ['api/qris.php', 'login'],
    'api-qris-notifikasi'     => ['api/qris_notifikasi.php', null],   // dipanggil server Midtrans
];

/** Rute untuk sebuah file (kebalikan ROUTES). */
function rute_dari_file(string $file): ?string
{
    static $balik = null;
    if ($balik === null) { $balik = []; foreach (ROUTES as $r => [$f]) $balik[$f] ??= $r; }
    $file = ltrim($file, '/');
    if ($file === 'index.php' || $file === '') return 'beranda';
    return $balik[$file] ?? null;
}

/** Bangun query string; garis miring pada nama rute dibiarkan agar mudah dibaca. */
function bangun_query(array $q): string
{
    $page = $q['page'] ?? null; unset($q['page']);
    $s = $page !== null ? 'page=' . str_replace('%2F', '/', rawurlencode((string)$page)) : '';
    $rest = http_build_query($q);
    return $s . ($s !== '' && $rest !== '' ? '&' : '') . $rest;
}

/** Ubah tautan "?..." dan form GET agar tetap membawa parameter page (dipakai router). */
function sisipkan_rute(string $html, string $rute): string
{
    if (!str_contains($html, '<')) return $html;
    $pg = 'page=' . e($rute);
    $html = preg_replace('/href="\?"/', 'href="?' . $pg . '"', $html);
    $html = preg_replace('/href="\?(?!page=)/', 'href="?' . $pg . '&amp;', $html);
    return preg_replace_callback('/<form\b[^>]*\bmethod="get"[^>]*>/i', function ($m) use ($rute) {
        $tag = $m[0];
        if (preg_match('/\baction="([^"]*)"/', $tag, $a) && $a[1] !== '') {
            parse_str(html_entity_decode((string)parse_url(html_entity_decode($a[1]), PHP_URL_QUERY)), $aq);
            $r = $aq['page'] ?? $rute;
        } else $r = $rute;
        return $tag . '<input type="hidden" name="page" value="' . e($r) . '">';
    }, $html);
}
