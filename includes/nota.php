<?php
/**
 * Nota Pesanan dalam bentuk PDF asli (A4 tegak).
 * Bisa diunduh kapan saja (sebelum maupun sesudah bayar) oleh pelanggan pemilik, admin, dan owner.
 * Struk 80 mm tetap terpisah dan hanya untuk pesanan yang sudah lunas.
 */
require_once APP_ROOT . '/includes/pdf.php';

function nota_pdf(array $p): never
{
    $bayar = bayar_dari_row($p);
    $sb = status_bayar($bayar, $p);
    $detail = detail_biaya((int)$p['id_pesanan']);
    $rb = $p['berat_kg'] !== null ? berat_pesanan($p) : null;

    $pdf = new LaporanPdf('NOTA PESANAN', '#' . $p['kode_pesanan'] . '  -  ' . tgl($p['tanggal_pesan'], false), true);
    $pdf->ringkasan([
        ['Status Pesanan', $p['status_pesanan']],
        ['Berat Cucian', $p['berat_kg'] !== null ? kg($p['berat_kg']) : 'Belum ditimbang'],
        ['Pembayaran', $sb],
    ]);

    $pdf->subjudul('Data Pelanggan & Pesanan');
    $pdf->infoKolom([
        [
            ['Nama', $p['nama_pelanggan']],
            ['No. HP', $p['no_hp']],
            ['Alamat', $p['alamat_jemput'] ?: ($p['alamat_pelanggan'] ?: '-')],
        ],
        [
            ['Tanggal Pesan', tgl($p['tanggal_pesan']) . ' WIB'],
            ['Layanan', $p['jenis_layanan'] . ' (' . ucfirst($p['kategori']) . ')'],
            ['Pengantaran', label_pengantaran($p['jenis_pengantaran'])],
            ['Estimasi Selesai', $p['tanggal_selesai'] ? tgl($p['tanggal_selesai']) : estimasi_selesai($p)],
            ['Jumlah Tabung', $rb ? $rb['tabung'] . ' tabung (maks ' . kg($p['berat_maks_kg']) . '/tabung)' : '-'],
            ['Petugas', $p['nama_admin'] ?? '-'],
        ],
    ]);

    $pdf->subjudul('Rincian Biaya');
    $baris = [];
    foreach (rincian_biaya_baris($p, $detail) as $i => $r) $baris[] = [(string)($i + 1), $r['l'], $r['v']];
    $pdf->tabel(
        [['No', 1, 'C'], ['Komponen Biaya', 9, 'L'], ['Jumlah', 3, 'R']],
        $baris,
        ['', $p['total_biaya'] === null ? 'ESTIMASI BIAYA (belum ditimbang)' : 'TOTAL BIAYA AKHIR', rupiah($p['total_biaya'] ?? $p['harga_paket'])]
    );

    $pdf->subjudul('Pembayaran');
    $pdf->infoKolom([
        [
            ['Status', $sb],
            ['Metode', $bayar ? metode_lengkap($bayar) : '-'],
        ],
        [
            ['Tanggal Bayar', $bayar && $sb === 'Lunas' ? tgl($bayar['tanggal_bayar']) . ' WIB' : '-'],
            ['Jumlah Dibayar', $bayar && $sb === 'Lunas' ? rupiah($bayar['jumlah_bayar']) : '-'],
        ],
    ]);

    if ($p['catatan_persetujuan']) { $pdf->subjudul('Catatan Pelanggan'); $pdf->catatan($p['catatan_persetujuan']); }
    if ($p['catatan_pemeriksaan']) { $pdf->subjudul('Catatan Pemeriksaan Admin'); $pdf->catatan($p['catatan_pemeriksaan']); }

    $pdf->catatan(match (true) {
        $p['status_pesanan'] === 'Dibatalkan' => 'Pesanan ini telah DIBATALKAN dan tidak perlu dibayar.',
        $sb === 'Lunas'           => 'LUNAS. Terima kasih telah mempercayakan cucian Anda kepada Regar\'s Laundry. Struk pembayaran resmi dapat diunduh dari halaman Detail Pesanan.',
        $sb === 'Belum Ditimbang' => 'Biaya di atas masih ESTIMASI. Total akhir ditetapkan setelah cucian ditimbang dan diperiksa admin.',
        default                   => 'Nota ini adalah tagihan, BUKAN bukti lunas. Silakan selesaikan pembayaran melalui menu Pembayaran atau di kasir outlet.',
    }, true);

    $pdf->unduh('Nota-' . $p['kode_pesanan'] . '.pdf');
}
