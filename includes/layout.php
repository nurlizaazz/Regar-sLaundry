<?php
/** Template layout: halaman publik & panel (pelanggan/admin/owner). */

/** Favicon mesin cuci (revisi 18) — sama di seluruh halaman. */
function favicon_tags(): string
{
    return '<link rel="icon" type="image/svg+xml" href="' . asset('img/favicon.svg') . '">'
        . '<link rel="icon" type="image/png" sizes="32x32" href="' . asset('img/favicon-32.png') . '">'
        . '<link rel="shortcut icon" href="' . asset('img/favicon.ico') . '">'
        . '<link rel="apple-touch-icon" href="' . asset('img/apple-touch-icon.png') . '">'
        . '<meta name="theme-color" content="#EC4899">';
}

function head_html(string $title): void
{ ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Regar's Laundry</title>
<?= favicon_tags() ?>
<link rel="stylesheet" href="<?= asset('fonts/fonts.css') ?>">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<?php }

function render_flash(): void
{
    foreach (flashes() as $f) {
        $ic = ['success' => 'check-circle', 'danger' => 'alert', 'warning' => 'info', 'info' => 'info'][$f['type']] ?? 'info';
        echo '<div class="alert alert-' . e($f['type']) . '" data-dismiss>' . icon($ic) . '<span>' . e($f['msg']) . '</span><button type="button" class="alert-x" aria-label="Tutup">' . icon('x', 14) . '</button></div>';
    }
}

function site_footer(): void
{ ?>
<footer class="site-footer">
  <div class="footer-top">
    <a class="footer-brand" href="<?= url('index.php') ?>"><?= icon('hanger', 22) ?> <b>REGAR'S</b> <span>LAUNDRY</span></a>
    <div class="footer-contact">
      <span><i class="dot-ic"><?= icon('map-pin', 15) ?></i><?= e(app('alamat')) ?></span>
      <span><i class="dot-ic"><?= icon('phone', 15) ?></i><?= e(app('telepon')) ?></span>
    </div>
    <div class="footer-social">Ikuti kami di: <a class="dot-ic" href="<?= e(app('instagram')) ?>" target="_blank" rel="noopener" aria-label="Instagram Regar's Laundry (@regars_laundry)" title="@regars_laundry"><?= icon('instagram', 15) ?></a></div>
  </div>
  <div class="footer-bottom">© <?= date('Y') ?> Regar's Laundry. All Rights Reserved.</div>
</footer>
<?php }

/* ================= HALAMAN PUBLIK ================= */
function public_start(string $title, string $active = ''): void
{
    head_html($title);
    $u = user(); ?>
<body class="public">
<header class="navbar">
  <a class="brand" href="<?= url('index.php') ?>"><img src="<?= asset('img/logo.png') ?>" alt="Regar's Laundry"></a>
  <nav class="nav-links">
    <a class="<?= $active === 'home' ? 'active' : '' ?>" href="<?= url('index.php') ?>">Beranda</a>
    <a class="<?= $active === 'layanan' ? 'active' : '' ?>" href="<?= url('layanan.php') ?>">Layanan &amp; Harga</a>
  </nav>
  <div class="nav-action">
    <?php if ($u): ?>
      <a class="btn btn-primary btn-pill" href="<?= url(home_for($u['role'])) ?>">Dashboard</a>
    <?php elseif ($active === 'login' || $active === 'register'): ?>
      <a class="btn btn-soft btn-pill" href="<?= url('index.php') ?>"><?= icon('arrow-left', 16) ?> Kembali ke Beranda</a>
    <?php else: ?>
      <a class="btn btn-primary btn-pill" href="<?= url('login.php') ?>">Login</a>
    <?php endif; ?>
  </div>
</header>
<main class="public-main">
<div class="container flash-wrap"><?php render_flash(); ?></div>
<?php }

function public_end(): void
{
    echo '</main>';
    site_footer();
    echo modal_logout() . '<script src="' . asset('js/app.js') . '"></script></body></html>';
}

/* ================= PANEL ================= */
function menu_role(string $role): array
{
    if ($role === 'pelanggan') return [
        ['dashboard', 'Dashboard', 'grid', 'pelanggan/dashboard.php'],
        ['pesan', 'Pemesanan Laundry', 'plus-circle', 'pelanggan/pesan.php'],
        ['status', 'Detail & Status Pesanan', 'truck', 'pelanggan/pesanan.php'],
        ['bayar', 'Pembayaran', 'cash', 'pelanggan/pembayaran.php'],
        ['riwayat', 'Riwayat Transaksi', 'receipt', 'pelanggan/riwayat.php'],
        ['voucher', 'Voucher Pelanggan', 'tag', 'pelanggan/voucher.php'],
        ['keluhan', 'Pusat Keluhan', 'headset', 'pelanggan/keluhan.php'],
        ['profil', 'Profil Saya', 'user', 'profil.php'],
    ];
    if ($role === 'admin') {
        $proses = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan NOT IN ('Selesai','Diambil','Dibatalkan')");
        $periksa = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN ('Menunggu','Diterima')");
        $verif = (int)q_val("SELECT COUNT(*) FROM pembayaran WHERE status_pembayaran = 'menunggu'");
        $kel = (int)q_val("SELECT COUNT(*) FROM keluhan WHERE status_keluhan = 'diajukan'");
        return [
            ['dashboard', 'Dashboard', 'grid', 'admin/dashboard.php'],
            ['pelanggan', 'Data Pelanggan', 'users', 'admin/pelanggan.php'],
            ['pesanan', 'Data Pesanan', 'file', 'admin/pesanan.php', $proses ? "$proses Proses" : ''],
            ['periksa', 'Pemeriksaan & Penimbangan', 'scale', 'admin/pemeriksaan.php'],
            ['status', 'Status Pesanan', 'clipboard', 'admin/status.php'],
            ['bayar', 'Pembayaran & Transaksi', 'cash', 'admin/pembayaran.php'],
            ['voucher', 'Pengelolaan Voucher', 'ticket', 'admin/voucher.php'],
            ['keluhan', 'Daftar Keluhan', 'headset', 'admin/keluhan.php'],
            ['profil', 'Profil Saya', 'user', 'profil.php'],
        ];
    }
    $proses = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan NOT IN ('Selesai','Diambil','Dibatalkan')");
    return [
        ['dashboard', 'Dashboard', 'grid', 'owner/dashboard.php'],
        ['pesanan', 'Data Pesanan', 'basket', 'owner/pesanan.php', $proses ? "$proses Proses" : ''],
        ['transaksi', 'Data Transaksi', 'receipt', 'owner/transaksi.php'],
        ['laporan', 'Laporan', 'chart', 'owner/laporan.php'],
        ['profil', 'Profil Saya', 'user', 'profil.php'],
    ];
}

function app_start(string $title, string $active): void
{
    head_html($title);
    $u = user();
    $role = $u['role'];
    [$unread, $notifHtml] = render_notif_dropdown();
    $roleLabel = ['pelanggan' => 'Pelanggan', 'admin' => 'Admin', 'owner' => 'Owner'][$role]; ?>
<body class="panel role-<?= e($role) ?> page-<?= e(defined('RUTE_AKTIF') ? RUTE_AKTIF : '') ?>" data-poll="<?= e(url('api/poll.php')) ?>">
<aside class="sidebar" id="sidebar">
  <a class="sb-logo" href="<?= url(home_for($role)) ?>"><img src="<?= asset('img/logo.png') ?>" alt="Regar's Laundry"></a>
  <a class="sb-user" href="<?= url('profil.php') ?>" title="Profil Saya">
    <span class="avatar"><?= e(inisial($u['nama'])) ?></span>
    <div><b><?= e(nama_depan($u['nama'])) ?></b>
      <?php if ($role !== 'pelanggan'): ?><span class="badge badge-pink sm"><?= strtoupper($roleLabel) ?></span><?php else: ?><small class="pink">Lihat profil</small><?php endif; ?></div>
  </a>
  <?php if ($role !== 'pelanggan'): ?><div class="sb-label"><?= $role === 'admin' ? 'Menu Admin' : 'Menu Utama' ?></div><?php endif; ?>
  <nav class="sb-menu">
    <?php foreach (menu_role($role) as $m): ?>
      <a href="<?= url($m[3]) ?>" class="<?= $active === $m[0] ? 'active' : '' ?>"><?= icon($m[2]) ?><span><?= e($m[1]) ?></span><?php if (!empty($m[4])): ?><em class="sb-count"><?= e((string)$m[4]) ?></em><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="sb-bottom">
    <?php if ($role === 'pelanggan'):
        $stempel = (int)q_val('SELECT total_pencucian FROM loyalitas_pelanggan WHERE id_pelanggan = ?', [pelanggan_id()]);
        $vc = (int)q_val("SELECT COUNT(*) FROM voucher WHERE id_pelanggan = ? AND status_voucher = 'tersedia'", [pelanggan_id()]);
        $target = app('target_stempel'); ?>
      <a class="loyal-card" href="<?= url('pelanggan/voucher.php') ?>">
        <div class="lc-head"><span>PROGRAM LOYALITAS</span><b><?= $stempel ?> / <?= $target ?> Cuci</b></div>
        <div class="progress"><i style="width:<?= min(100, $stempel / $target * 100) ?>%"></i></div>
        <small><?= $vc ? "Anda punya $vc voucher cuci gratis!" : "Kumpulkan {$target}× cuci untuk mendapatkan 1× Cuci Gratis!" ?></small>
      </a>
    <?php endif; ?>
    <form method="post" action="<?= e(url('logout.php')) ?>" class="logout-form"><?= csrf_field() ?><button class="btn-logout <?= $role === 'pelanggan' ? 'ghost' : '' ?>" type="submit" data-logout><?= icon('logout') ?> Keluar (Logout)</button></form>
  </div>
</aside>
<div class="sb-backdrop" data-close-sidebar></div>
<div class="panel-main">
  <header class="topbar">
    <button class="icon-btn menu-toggle" type="button" data-open-sidebar aria-label="Menu"><?= icon('menu') ?></button>
    <div class="topbar-right">
      <div class="dropdown">
        <button class="icon-btn bell" type="button" data-dropdown aria-label="Notifikasi"><?= icon('bell') ?><?php if ($unread): ?><i class="dot"></i><?php endif; ?></button>
        <?= $notifHtml ?>
      </div>
      <div class="dropdown">
        <button class="user-chip" type="button" data-dropdown><span class="avatar sm"><?= e(inisial($u['nama'])) ?></span><div><b><?= e($role === 'admin' ? 'Admin' : nama_depan($u['nama'])) ?></b><?php if ($role === 'owner'): ?><small>Owner</small><?php endif; ?></div><?= icon('chevron-down', 14) ?></button>
        <div class="dropdown-menu user-menu">
          <div class="um-head"><span class="avatar"><?= e(inisial($u['nama'])) ?></span><div><b><?= e($u['nama']) ?></b><small><?= e($u['email']) ?></small></div></div>
          <a href="<?= url('profil.php') ?>"><?= icon('user', 16) ?> Profil Saya</a>
          <a href="<?= url(home_for($role)) ?>"><?= icon('grid', 16) ?> Dashboard</a>
          <form method="post" action="<?= e(url('logout.php')) ?>" class="logout-form"><?= csrf_field() ?><button type="submit" data-logout><?= icon('logout', 16) ?> Keluar (Logout)</button></form>
        </div>
      </div>
    </div>
  </header>
  <main class="content">
    <?php render_flash(); ?>
<?php }

function app_end(): void
{
    echo '</main>';
    site_footer();
    echo '</div>' . modal_logout() . '<script src="' . asset('js/app.js') . '"></script></body></html>';
}

/** Kartu statistik kecil. */
/** Kartu statistik. Bila $href diisi, seluruh kartu bisa diklik menuju halaman terkait. */
function stat_card(string $label, string $value, string $icon, string $tone = 'pink', string $sub = '', string $href = ''): string
{
    $isi = '<span class="stat-ic tone-' . $tone . '">' . icon($icon, 20) . '</span><div><small>' . e($label) . '</small><b>' . $value . '</b>' . ($sub ? '<em>' . $sub . '</em>' : '') . '</div>';
    if ($href === '') return '<div class="stat-card">' . $isi . '</div>';
    return '<a class="stat-card stat-link" href="' . e($href) . '" title="Buka ' . e($label) . '">' . $isi . '<span class="stat-go">' . icon('arrow-right', 16) . '</span></a>';
}

function page_head(string $title, string $sub = '', string $actions = '', string $eyebrow = ''): void
{
    echo '<div class="page-head"><div>' . ($eyebrow ? '<span class="eyebrow">' . e($eyebrow) . '</span>' : '') . '<h1>' . e($title) . '</h1>' . ($sub ? '<p>' . e($sub) . '</p>' : '') . '</div>' . ($actions ? '<div class="ph-actions">' . $actions . '</div>' : '') . '</div>';
}

/** Modal konfirmasi keluar (logout) — dibuka oleh tombol [data-logout]. */
function modal_logout(): string
{
    if (!user()) return '';
    return '<div class="modal" id="modal-logout" role="dialog" aria-modal="true" aria-labelledby="lo-title"><div class="modal-box sm"><div class="modal-body text-center" style="padding-top:28px">'
        . '<div class="warn-ic" style="background:var(--pink-50);color:var(--pink)">' . icon('logout', 28) . '</div>'
        . '<h3 id="lo-title" style="font-size:20px;color:var(--ink);margin:14px 0 6px">Keluar dari Akun?</h3>'
        . '<p class="muted">Apakah Anda yakin ingin keluar dari akun <b>' . e(user()['nama']) . '</b>? Anda perlu login kembali untuk mengakses halaman ini.</p></div>'
        . '<form method="post" action="' . e(url('logout.php')) . '" class="modal-foot split">' . csrf_field()
        . '<button type="button" class="btn btn-cancel btn-lg" data-modal-close>Batal</button>'
        . '<button type="submit" class="btn btn-primary btn-lg">' . icon('logout', 16) . ' Ya, Keluar</button></form></div></div>';
}
