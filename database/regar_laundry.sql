-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:8889
-- Generation Time: Dec 20, 2026 at 04:29 PM
-- Server version: 8.0.40
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `regar_laundry`
--

-- --------------------------------------------------------

--
-- Table structure for table `biaya_tambahan`
--

CREATE TABLE `biaya_tambahan` (
  `id_biaya` int UNSIGNED NOT NULL,
  `nama_biaya` varchar(120) NOT NULL,
  `tarif` int UNSIGNED NOT NULL,
  `satuan` varchar(24) NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `biaya_tambahan`
--

INSERT INTO `biaya_tambahan` (`id_biaya`, `nama_biaya`, `tarif`, `satuan`, `status_aktif`) VALUES
(1, 'Pakaian Putih', 1000, 'pcs', 1),
(2, 'Selimut / Bedcover Sedang', 15000, 'pcs', 1),
(3, 'Selimut / Bedcover Besar', 20000, 'pcs', 1);

-- --------------------------------------------------------

--
-- Table structure for table `detail_biaya`
--

CREATE TABLE `detail_biaya` (
  `id_detail` int UNSIGNED NOT NULL,
  `id_pesanan` int UNSIGNED NOT NULL,
  `id_biaya` int UNSIGNED NOT NULL,
  `jumlah` int UNSIGNED NOT NULL,
  `harga_satuan` int UNSIGNED NOT NULL,
  `subtotal_biaya` int UNSIGNED GENERATED ALWAYS AS ((`jumlah` * `harga_satuan`)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_biaya`
--

INSERT INTO `detail_biaya` (`id_detail`, `id_pesanan`, `id_biaya`, `jumlah`, `harga_satuan`) VALUES
(2, 1, 2, 2, 15000),
(3, 20, 1, 2, 1000),
(4, 20, 2, 1, 15000),
(5, 20, 3, 1, 20000),
(6, 19, 1, 2, 1000),
(7, 19, 2, 1, 15000),
(8, 19, 3, 1, 20000),
(9, 22, 1, 3, 1000),
(10, 22, 2, 2, 15000),
(11, 22, 3, 2, 20000);

-- --------------------------------------------------------

--
-- Table structure for table `keluhan`
--

CREATE TABLE `keluhan` (
  `id_keluhan` int UNSIGNED NOT NULL,
  `id_pelanggan` int UNSIGNED NOT NULL,
  `id_pesanan` int UNSIGNED DEFAULT NULL,
  `isi_keluhan` text COLLATE utf8mb4_general_ci NOT NULL,
  `tanggal_keluhan` varchar(32) COLLATE utf8mb4_general_ci NOT NULL,
  `status_keluhan` enum('diajukan','diproses','selesai') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'diajukan',
  `tanggapan_admin` text COLLATE utf8mb4_general_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `keluhan`
--

INSERT INTO `keluhan` (`id_keluhan`, `id_pelanggan`, `id_pesanan`, `isi_keluhan`, `tanggal_keluhan`, `status_keluhan`, `tanggapan_admin`) VALUES
(1, 1, 3, '[Kurang Wangi / Apek] dfgfhbjgghcndbnvnfmngjhcvbnxcvbn', '2026-12-02 10:20:20', 'selesai', 'oke'),
(2, 7, 21, '[Kurang Wangi / Apek] baju putih kerahnya masih berkerut\n[Foto: uploads/keluhan/20261220_004345_d9ee4b56.jpg]', '2026-12-20 00:43:45', 'selesai', 'Mohon maaf atas ketidaknyamanannya. Silakan membawa kembali pakaian yang kurang rapi ke outlet untuk kami setrika ulang tanpa biaya tambahan.');

-- --------------------------------------------------------

--
-- Stand-in structure for view `laporan_bulanan`
-- (See below for the actual view)
--
CREATE TABLE `laporan_bulanan` (
`bulan` varchar(7)
,`jumlah_transaksi` bigint
,`total_pendapatan` decimal(32,0)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `laporan_harian`
-- (See below for the actual view)
--
CREATE TABLE `laporan_harian` (
`jumlah_transaksi` bigint
,`tanggal` varchar(10)
,`total_pendapatan` decimal(32,0)
);

-- --------------------------------------------------------

--
-- Table structure for table `layanan`
--

CREATE TABLE `layanan` (
  `id_layanan` int UNSIGNED NOT NULL,
  `jenis_layanan` varchar(120) NOT NULL,
  `kategori` enum('reguler','ekspres') NOT NULL,
  `harga_paket` int UNSIGNED NOT NULL,
  `berat_maks_kg` decimal(5,2) NOT NULL DEFAULT '7.00',
  `estimasi_hari` int UNSIGNED DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `layanan`
--

INSERT INTO `layanan` (`id_layanan`, `jenis_layanan`, `kategori`, `harga_paket`, `berat_maks_kg`, `estimasi_hari`, `status_aktif`) VALUES
(1, 'Cuci Kering', 'reguler', 15000, 7.00, 2, 1),
(2, 'Cuci Kering Lipat', 'reguler', 20000, 7.00, 2, 1),
(3, 'Cuci Kering Lipat & Gosok', 'reguler', 45000, 7.00, 2, 1),
(4, 'Cuci Kering', 'ekspres', 20000, 7.00, 1, 1),
(5, 'Cuci Kering Lipat', 'ekspres', 25000, 7.00, 1, 1),
(6, 'Cuci Kering Lipat & Gosok', 'ekspres', 45000, 7.00, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `log_gateway`
--

CREATE TABLE `log_gateway` (
  `id_log` int UNSIGNED NOT NULL,
  `gateway_order_id` varchar(80) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_diterima` varchar(40) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `hasil` varchar(40) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `payload` text COLLATE utf8mb4_general_ci NOT NULL,
  `diterima_at` varchar(32) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `log_gateway`
--

INSERT INTO `log_gateway` (`id_log`, `gateway_order_id`, `status_diterima`, `hasil`, `keterangan`, `payload`, `diterima_at`) VALUES
(1, 'RL-3-261207212645-B2FC', 'simulasi-berhasil', NULL, NULL, '{\"oleh\":3}', '2026-12-07 21:28:01'),
(2, 'RL-4-261208152832-FE92', 'pending', 'dibuat', 'charge qris', '{\"status_code\":\"201\",\"status_message\":\"Qris transaction is created\",\"transaction_id\":\"99296ccc-5279-46f9-87f8-4a9ed155e6d4\",\"order_id\":\"RL-4-261208152832-FE92\",\"merchant_id\":\"M381487465\",\"gross_amount\":\"24000.00\",\"currency\":\"IDR\",\"payment_type\":\"qris\",\"transaction_time\":\"2026-12-08 15:28:33\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"actions\":[{\"name\":\"generate-qr-code\",\"method\":\"GET\",\"url\":\"https:\\/\\/api.sandbox.midtrans.com\\/v2\\/qris\\/99296ccc-5279-46f9-87f8-4a9ed155e6d4\\/qr-code\"},{\"name\":\"generate-qr-code-v2\",\"method\":\"GET\",\"url\":\"https:\\/\\/merchants-app.sbx.midtrans.com\\/v4\\/qris\\/gopay\\/A120261208082833i9X9Q5t6lEID\\/qr-code\"}],\"acquirer\":\"gopay\",\"qr_string\":\"00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405240005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261208082833i9X9Q5t6lEID0703A016304E179\",\"expiry_time\":\"2026-12-09 15:28:33\",\"_http\":200}', '2026-12-08 15:28:33'),
(3, 'RL-4-261208152832-FE92', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"99296ccc-5279-46f9-87f8-4a9ed155e6d4\",\"gross_amount\":\"24000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-4-261208152832-FE92\",\"payment_type\":\"qris\",\"signature_key\":\"f8f0f32f96a5adb2f61cf8d40a5a81a8f3c531a021894badc7776b3a52e70ba1774c589b70d7308ae410d03751e31b0dae51fe8f0fe1650b082a11a4cfbfeab5\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-08 15:28:33\",\"expiry_time\":\"2026-12-09 15:28:33\",\"_http\":200}', '2026-12-08 15:28:38'),
(4, 'RL-4-261208152832-FE92', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"99296ccc-5279-46f9-87f8-4a9ed155e6d4\",\"gross_amount\":\"24000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-4-261208152832-FE92\",\"payment_type\":\"qris\",\"signature_key\":\"f8f0f32f96a5adb2f61cf8d40a5a81a8f3c531a021894badc7776b3a52e70ba1774c589b70d7308ae410d03751e31b0dae51fe8f0fe1650b082a11a4cfbfeab5\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-08 15:28:33\",\"expiry_time\":\"2026-12-09 15:28:33\",\"_http\":200}', '2026-12-08 15:28:45'),
(5, 'RL-4-261208152832-FE92', 'settlement', 'diterapkan', 'cek-status', '{\"status_code\":\"200\",\"transaction_id\":\"99296ccc-5279-46f9-87f8-4a9ed155e6d4\",\"gross_amount\":\"24000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-4-261208152832-FE92\",\"payment_type\":\"qris\",\"signature_key\":\"24bb25aafb7cd1996ac5f7d67db3b642175831f82830706cfc54575a4c2390ec533a2ce67f13c08fb923d01bbb0bddfd375201444a6cc6cd7ce8463305622032\",\"transaction_status\":\"settlement\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_type\":\"on-us\",\"issuer\":\"gopay\",\"acquirer\":\"gopay\",\"merchant_cross_reference_id\":\"85cf648f-a81a-4fab-98a5-64551ef29269\",\"transaction_time\":\"2026-12-08 15:28:33\",\"settlement_time\":\"2026-12-08 15:28:51\",\"expiry_time\":\"2026-12-09 15:28:33\",\"_http\":200}', '2026-12-08 15:28:52'),
(6, 'RL-11-261209092338-5199', 'pending', 'dibuat', 'charge qris', '{\"status_code\":\"201\",\"status_message\":\"Qris transaction is created\",\"transaction_id\":\"e6c6a304-d595-45a6-9040-daa3734c296e\",\"order_id\":\"RL-11-261209092338-5199\",\"merchant_id\":\"M381487465\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"payment_type\":\"qris\",\"transaction_time\":\"2026-12-09 09:23:39\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"actions\":[{\"name\":\"generate-qr-code\",\"method\":\"GET\",\"url\":\"https:\\/\\/api.sandbox.midtrans.com\\/v2\\/qris\\/e6c6a304-d595-45a6-9040-daa3734c296e\\/qr-code\"},{\"name\":\"generate-qr-code-v2\",\"method\":\"GET\",\"url\":\"https:\\/\\/merchants-app.sbx.midtrans.com\\/v4\\/qris\\/gopay\\/A1202612090223392tls0DkJOIID\\/qr-code\"}],\"acquirer\":\"gopay\",\"qr_string\":\"00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405300005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A1202612090223392tls0DkJOIID0703A016304A3F3\",\"expiry_time\":\"2026-12-10 09:23:39\",\"_http\":200}', '2026-12-09 09:23:39'),
(7, 'RL-11-261209092338-5199', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e6c6a304-d595-45a6-9040-daa3734c296e\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-11-261209092338-5199\",\"payment_type\":\"qris\",\"signature_key\":\"f2b9255e4c1b0d6822c2195c4e91b2e00306b15423a8aed80e4b8bf2700d14f5859c0e713ca2e4be1f7fd97d3911e2ddcfa307a6ecd1bd6052a6e36e64c5e746\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:23:39\",\"expiry_time\":\"2026-12-10 09:23:39\",\"_http\":200}', '2026-12-09 09:23:43'),
(8, 'RL-11-261209092338-5199', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e6c6a304-d595-45a6-9040-daa3734c296e\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-11-261209092338-5199\",\"payment_type\":\"qris\",\"signature_key\":\"f2b9255e4c1b0d6822c2195c4e91b2e00306b15423a8aed80e4b8bf2700d14f5859c0e713ca2e4be1f7fd97d3911e2ddcfa307a6ecd1bd6052a6e36e64c5e746\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:23:39\",\"expiry_time\":\"2026-12-10 09:23:39\",\"_http\":200}', '2026-12-09 09:23:48'),
(9, 'RL-11-261209092338-5199', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e6c6a304-d595-45a6-9040-daa3734c296e\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-11-261209092338-5199\",\"payment_type\":\"qris\",\"signature_key\":\"f2b9255e4c1b0d6822c2195c4e91b2e00306b15423a8aed80e4b8bf2700d14f5859c0e713ca2e4be1f7fd97d3911e2ddcfa307a6ecd1bd6052a6e36e64c5e746\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:23:39\",\"expiry_time\":\"2026-12-10 09:23:39\",\"_http\":200}', '2026-12-09 09:23:52'),
(10, 'RL-11-261209092338-5199', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e6c6a304-d595-45a6-9040-daa3734c296e\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-11-261209092338-5199\",\"payment_type\":\"qris\",\"signature_key\":\"f2b9255e4c1b0d6822c2195c4e91b2e00306b15423a8aed80e4b8bf2700d14f5859c0e713ca2e4be1f7fd97d3911e2ddcfa307a6ecd1bd6052a6e36e64c5e746\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:23:39\",\"expiry_time\":\"2026-12-10 09:23:39\",\"_http\":200}', '2026-12-09 09:23:59'),
(11, 'RL-11-261209092338-5199', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e6c6a304-d595-45a6-9040-daa3734c296e\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-11-261209092338-5199\",\"payment_type\":\"qris\",\"signature_key\":\"f2b9255e4c1b0d6822c2195c4e91b2e00306b15423a8aed80e4b8bf2700d14f5859c0e713ca2e4be1f7fd97d3911e2ddcfa307a6ecd1bd6052a6e36e64c5e746\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:23:39\",\"expiry_time\":\"2026-12-10 09:23:39\",\"_http\":200}', '2026-12-09 09:24:05'),
(12, 'RL-11-261209092338-5199', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e6c6a304-d595-45a6-9040-daa3734c296e\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-11-261209092338-5199\",\"payment_type\":\"qris\",\"signature_key\":\"f2b9255e4c1b0d6822c2195c4e91b2e00306b15423a8aed80e4b8bf2700d14f5859c0e713ca2e4be1f7fd97d3911e2ddcfa307a6ecd1bd6052a6e36e64c5e746\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:23:39\",\"expiry_time\":\"2026-12-10 09:23:39\",\"_http\":200}', '2026-12-09 09:24:08'),
(13, 'RL-11-261209092338-5199', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e6c6a304-d595-45a6-9040-daa3734c296e\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-11-261209092338-5199\",\"payment_type\":\"qris\",\"signature_key\":\"f2b9255e4c1b0d6822c2195c4e91b2e00306b15423a8aed80e4b8bf2700d14f5859c0e713ca2e4be1f7fd97d3911e2ddcfa307a6ecd1bd6052a6e36e64c5e746\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:23:39\",\"expiry_time\":\"2026-12-10 09:23:39\",\"_http\":200}', '2026-12-09 09:24:16'),
(14, 'RL-11-261209092338-5199', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e6c6a304-d595-45a6-9040-daa3734c296e\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-11-261209092338-5199\",\"payment_type\":\"qris\",\"signature_key\":\"f2b9255e4c1b0d6822c2195c4e91b2e00306b15423a8aed80e4b8bf2700d14f5859c0e713ca2e4be1f7fd97d3911e2ddcfa307a6ecd1bd6052a6e36e64c5e746\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:23:39\",\"expiry_time\":\"2026-12-10 09:23:39\",\"_http\":200}', '2026-12-09 09:24:20'),
(15, 'RL-11-261209092338-5199', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e6c6a304-d595-45a6-9040-daa3734c296e\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-11-261209092338-5199\",\"payment_type\":\"qris\",\"signature_key\":\"f2b9255e4c1b0d6822c2195c4e91b2e00306b15423a8aed80e4b8bf2700d14f5859c0e713ca2e4be1f7fd97d3911e2ddcfa307a6ecd1bd6052a6e36e64c5e746\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:23:39\",\"expiry_time\":\"2026-12-10 09:23:39\",\"_http\":200}', '2026-12-09 09:24:24'),
(16, 'RL-11-261209092338-5199', 'cancel', 'batal-diminta', 'pelanggan', '{\"status_code\":\"200\",\"status_message\":\"Success, transaction is canceled\",\"transaction_id\":\"e6c6a304-d595-45a6-9040-daa3734c296e\",\"order_id\":\"RL-11-261209092338-5199\",\"merchant_id\":\"M381487465\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"payment_type\":\"qris\",\"transaction_status\":\"cancel\",\"fraud_status\":\"accept\",\"transaction_time\":\"2026-12-09 09:23:39\",\"_http\":200}', '2026-12-09 09:24:32'),
(17, 'RL-11-261209092338-5199', 'cancel', 'batal-dibatalkan', 'pelanggan', '{\"status_code\":\"200\",\"transaction_id\":\"e6c6a304-d595-45a6-9040-daa3734c296e\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-11-261209092338-5199\",\"payment_type\":\"qris\",\"signature_key\":\"4c500e8f57a9d08f4946aae0099fdab68ca93a5630d83402d86091d05870d530bb15a221864bd3fc942905c6f954cc8a15a58ff352c329554265ff70e47d4e7e\",\"transaction_status\":\"cancel\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:23:39\",\"expiry_time\":\"2026-12-10 09:23:39\",\"_http\":200}', '2026-12-09 09:24:33'),
(18, 'RL-11-261209092437-9814', 'pending', 'dibuat', 'charge qris', '{\"status_code\":\"201\",\"status_message\":\"Qris transaction is created\",\"transaction_id\":\"e0e4aff8-2747-4832-bdc8-6a355db428aa\",\"order_id\":\"RL-11-261209092437-9814\",\"merchant_id\":\"M381487465\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"payment_type\":\"qris\",\"transaction_time\":\"2026-12-09 09:24:38\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"actions\":[{\"name\":\"generate-qr-code\",\"method\":\"GET\",\"url\":\"https:\\/\\/api.sandbox.midtrans.com\\/v2\\/qris\\/e0e4aff8-2747-4832-bdc8-6a355db428aa\\/qr-code\"},{\"name\":\"generate-qr-code-v2\",\"method\":\"GET\",\"url\":\"https:\\/\\/merchants-app.sbx.midtrans.com\\/v4\\/qris\\/gopay\\/A120261209022438IhvXp4cx8lID\\/qr-code\"}],\"acquirer\":\"gopay\",\"qr_string\":\"00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405300005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209022438IhvXp4cx8lID0703A016304496F\",\"expiry_time\":\"2026-12-10 09:24:38\",\"_http\":200}', '2026-12-09 09:24:38'),
(19, 'RL-16-261209092518-B228', NULL, 'gagal-dibuat', 'charge', '{\"error\":\"Gagal terhubung ke Midtrans: Could not resolve host: api.sandbox.midtrans.com\"}', '2026-12-09 09:25:18'),
(20, 'RL-16-261209092527-0134', 'pending', 'dibuat', 'charge qris', '{\"status_code\":\"201\",\"status_message\":\"Qris transaction is created\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"order_id\":\"RL-16-261209092527-0134\",\"merchant_id\":\"M381487465\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"payment_type\":\"qris\",\"transaction_time\":\"2026-12-09 09:25:28\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"actions\":[{\"name\":\"generate-qr-code\",\"method\":\"GET\",\"url\":\"https:\\/\\/api.sandbox.midtrans.com\\/v2\\/qris\\/dd80362e-b1eb-4201-84b1-838a50325e94\\/qr-code\"},{\"name\":\"generate-qr-code-v2\",\"method\":\"GET\",\"url\":\"https:\\/\\/merchants-app.sbx.midtrans.com\\/v4\\/qris\\/gopay\\/A120261209022528EMEsbKBf6BID\\/qr-code\"}],\"acquirer\":\"gopay\",\"qr_string\":\"00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405900005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209022528EMEsbKBf6BID0703A0163040605\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:25:28'),
(21, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:25:28'),
(22, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:25:33'),
(23, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:25:38'),
(24, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:25:44'),
(25, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:25:52'),
(26, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:25:55'),
(27, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:25:58'),
(28, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:26:05'),
(29, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:26:09'),
(30, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:26:12'),
(31, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:26:18'),
(32, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:26:21'),
(33, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:26:27'),
(34, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:26:30'),
(35, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:26:37'),
(36, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:26:44'),
(37, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:26:47'),
(38, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:26:52'),
(39, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:26:57'),
(40, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:27:01'),
(41, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:27:06'),
(42, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:27:10'),
(43, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:27:16'),
(44, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:27:20'),
(45, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:27:28'),
(46, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:27:32'),
(47, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:27:36'),
(48, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:27:48'),
(49, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:27:53'),
(50, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:28:02'),
(51, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:28:09'),
(52, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:28:15'),
(53, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:28:20'),
(54, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:28:28'),
(55, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:28:33'),
(56, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:28:36'),
(57, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:28:40'),
(58, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:28:44'),
(59, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:28:54'),
(60, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:28:59'),
(61, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:29:05'),
(62, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:29:09'),
(63, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:29:16'),
(64, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:29:24'),
(65, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:29:35'),
(66, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:29:36'),
(67, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:29:41'),
(68, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:29:53'),
(69, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:30:04');
INSERT INTO `log_gateway` (`id_log`, `gateway_order_id`, `status_diterima`, `hasil`, `keterangan`, `payload`, `diterima_at`) VALUES
(70, 'RL-16-261209092527-0134', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"dd80362e-b1eb-4201-84b1-838a50325e94\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-16-261209092527-0134\",\"payment_type\":\"qris\",\"signature_key\":\"7b2702be9724730ec2c62239c3620a30eae5a464232479a0312b5ca714efc17f33048ac32980baf97552129c9607df80861f192f4f9c431df606f178e79014fc\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:25:28\",\"expiry_time\":\"2026-12-10 09:25:28\",\"_http\":200}', '2026-12-09 09:30:09'),
(71, 'RL-10-261209093213-28B6', 'pending', 'dibuat', 'charge qris', '{\"status_code\":\"201\",\"status_message\":\"Qris transaction is created\",\"transaction_id\":\"e2d30a6b-d960-4948-9d20-5ac136290267\",\"order_id\":\"RL-10-261209093213-28B6\",\"merchant_id\":\"M381487465\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"payment_type\":\"qris\",\"transaction_time\":\"2026-12-09 09:32:13\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"actions\":[{\"name\":\"generate-qr-code\",\"method\":\"GET\",\"url\":\"https:\\/\\/api.sandbox.midtrans.com\\/v2\\/qris\\/e2d30a6b-d960-4948-9d20-5ac136290267\\/qr-code\"},{\"name\":\"generate-qr-code-v2\",\"method\":\"GET\",\"url\":\"https:\\/\\/merchants-app.sbx.midtrans.com\\/v4\\/qris\\/gopay\\/A120261209023213wsFbWPK4PhID\\/qr-code\"}],\"acquirer\":\"gopay\",\"qr_string\":\"00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405300005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209023213wsFbWPK4PhID0703A0163042BC1\",\"expiry_time\":\"2026-12-10 09:32:13\",\"_http\":200}', '2026-12-09 09:32:14'),
(72, 'RL-10-261209093213-28B6', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e2d30a6b-d960-4948-9d20-5ac136290267\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-10-261209093213-28B6\",\"payment_type\":\"qris\",\"signature_key\":\"54bb369dcdaeb2e4447ac89cc43be604f368e96692a9de11b3e97404d51951faf20eee94da4167af8f6b3fa8f0527c1eafc8b08b9ee6d285b35f2b66e520d7ab\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:32:13\",\"expiry_time\":\"2026-12-10 09:32:13\",\"_http\":200}', '2026-12-09 09:32:18'),
(73, 'RL-10-261209093213-28B6', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e2d30a6b-d960-4948-9d20-5ac136290267\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-10-261209093213-28B6\",\"payment_type\":\"qris\",\"signature_key\":\"54bb369dcdaeb2e4447ac89cc43be604f368e96692a9de11b3e97404d51951faf20eee94da4167af8f6b3fa8f0527c1eafc8b08b9ee6d285b35f2b66e520d7ab\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:32:13\",\"expiry_time\":\"2026-12-10 09:32:13\",\"_http\":200}', '2026-12-09 09:32:23'),
(74, 'RL-10-261209093213-28B6', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e2d30a6b-d960-4948-9d20-5ac136290267\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-10-261209093213-28B6\",\"payment_type\":\"qris\",\"signature_key\":\"54bb369dcdaeb2e4447ac89cc43be604f368e96692a9de11b3e97404d51951faf20eee94da4167af8f6b3fa8f0527c1eafc8b08b9ee6d285b35f2b66e520d7ab\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:32:13\",\"expiry_time\":\"2026-12-10 09:32:13\",\"_http\":200}', '2026-12-09 09:32:27'),
(75, 'RL-10-261209093213-28B6', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e2d30a6b-d960-4948-9d20-5ac136290267\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-10-261209093213-28B6\",\"payment_type\":\"qris\",\"signature_key\":\"54bb369dcdaeb2e4447ac89cc43be604f368e96692a9de11b3e97404d51951faf20eee94da4167af8f6b3fa8f0527c1eafc8b08b9ee6d285b35f2b66e520d7ab\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:32:13\",\"expiry_time\":\"2026-12-10 09:32:13\",\"_http\":200}', '2026-12-09 09:32:30'),
(76, 'RL-10-261209093213-28B6', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e2d30a6b-d960-4948-9d20-5ac136290267\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-10-261209093213-28B6\",\"payment_type\":\"qris\",\"signature_key\":\"54bb369dcdaeb2e4447ac89cc43be604f368e96692a9de11b3e97404d51951faf20eee94da4167af8f6b3fa8f0527c1eafc8b08b9ee6d285b35f2b66e520d7ab\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:32:13\",\"expiry_time\":\"2026-12-10 09:32:13\",\"_http\":200}', '2026-12-09 09:32:37'),
(77, 'RL-10-261209093213-28B6', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"e2d30a6b-d960-4948-9d20-5ac136290267\",\"gross_amount\":\"30000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-10-261209093213-28B6\",\"payment_type\":\"qris\",\"signature_key\":\"54bb369dcdaeb2e4447ac89cc43be604f368e96692a9de11b3e97404d51951faf20eee94da4167af8f6b3fa8f0527c1eafc8b08b9ee6d285b35f2b66e520d7ab\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:32:13\",\"expiry_time\":\"2026-12-10 09:32:13\",\"_http\":200}', '2026-12-09 09:32:40'),
(78, 'RL-9-261209093940-908B', 'pending', 'dibuat', 'charge qris', '{\"status_code\":\"201\",\"status_message\":\"Qris transaction is created\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"order_id\":\"RL-9-261209093940-908B\",\"merchant_id\":\"M381487465\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"payment_type\":\"qris\",\"transaction_time\":\"2026-12-09 09:39:40\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"actions\":[{\"name\":\"generate-qr-code\",\"method\":\"GET\",\"url\":\"https:\\/\\/api.sandbox.midtrans.com\\/v2\\/qris\\/cfea6b77-4ce9-4b14-b580-3b48ca45d509\\/qr-code\"},{\"name\":\"generate-qr-code-v2\",\"method\":\"GET\",\"url\":\"https:\\/\\/merchants-app.sbx.midtrans.com\\/v4\\/qris\\/gopay\\/A120261209023940S8v7EbHibPID\\/qr-code\"}],\"acquirer\":\"gopay\",\"qr_string\":\"00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405150005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209023940S8v7EbHibPID0703A016304CD4E\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:39:40'),
(79, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:39:45'),
(80, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:39:49'),
(81, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:39:53'),
(82, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:40:03'),
(83, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:40:10'),
(84, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:40:16'),
(85, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:40:24'),
(86, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:40:29'),
(87, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:40:36'),
(88, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:40:41'),
(89, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:40:50'),
(90, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:40:57'),
(91, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:01'),
(92, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:05'),
(93, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:10'),
(94, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:13'),
(95, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:17'),
(96, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:22'),
(97, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:26'),
(98, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:30'),
(99, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:33'),
(100, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:37'),
(101, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:42'),
(102, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:45'),
(103, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:50'),
(104, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:54'),
(105, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:41:58'),
(106, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:01'),
(107, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:06'),
(108, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:10'),
(109, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:14'),
(110, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:18'),
(111, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:25'),
(112, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:30'),
(113, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:34'),
(114, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:38'),
(115, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:45'),
(116, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:50'),
(117, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:54'),
(118, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:42:58'),
(119, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:43:02'),
(120, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:43:45'),
(121, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:44:45'),
(122, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:45:45'),
(123, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:46:45'),
(124, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:47:45'),
(125, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:48:28'),
(126, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:48:34'),
(127, 'RL-9-261209093940-908B', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"f8d53fd4e0bcaec1febbfc056d1f03c0612e2bfca275897414448867f89b0e47cd9395a605722df9489e6fed0015488b43f759f79434dc62eebe1f9939e771e4\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:39:40\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:48:38'),
(128, 'RL-9-261209093940-908B', 'settlement', 'diterapkan', 'cek-status', '{\"status_code\":\"200\",\"transaction_id\":\"cfea6b77-4ce9-4b14-b580-3b48ca45d509\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-9-261209093940-908B\",\"payment_type\":\"qris\",\"signature_key\":\"1768ff98be817fd6685286ef835abd915d71811d515f92cca9b27561ea8a4d4a5510ab667253c038bd512a0b2e4b66330d6a195de454767350d3ba0b4e2c7983\",\"transaction_status\":\"settlement\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_type\":\"on-us\",\"issuer\":\"gopay\",\"acquirer\":\"gopay\",\"merchant_cross_reference_id\":\"85cf648f-a81a-4fab-98a5-64551ef29269\",\"transaction_time\":\"2026-12-09 09:39:40\",\"settlement_time\":\"2026-12-09 09:48:38\",\"expiry_time\":\"2026-12-10 09:39:40\",\"_http\":200}', '2026-12-09 09:48:42'),
(129, 'RL-8-261209095054-0B7D', 'pending', 'dibuat', 'charge qris', '{\"status_code\":\"201\",\"status_message\":\"Qris transaction is created\",\"transaction_id\":\"aa2bfada-b7a5-4eb3-96d2-c402aa925cc3\",\"order_id\":\"RL-8-261209095054-0B7D\",\"merchant_id\":\"M381487465\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"payment_type\":\"qris\",\"transaction_time\":\"2026-12-09 09:50:55\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"actions\":[{\"name\":\"generate-qr-code\",\"method\":\"GET\",\"url\":\"https:\\/\\/api.sandbox.midtrans.com\\/v2\\/qris\\/aa2bfada-b7a5-4eb3-96d2-c402aa925cc3\\/qr-code\"},{\"name\":\"generate-qr-code-v2\",\"method\":\"GET\",\"url\":\"https:\\/\\/merchants-app.sbx.midtrans.com\\/v4\\/qris\\/gopay\\/A120261209025055fWTo5Loil2ID\\/qr-code\"}],\"acquirer\":\"gopay\",\"qr_string\":\"00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405150005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209025055fWTo5Loil2ID0703A016304758A\",\"expiry_time\":\"2026-12-10 09:50:55\",\"_http\":200}', '2026-12-09 09:50:55'),
(130, 'RL-8-261209095054-0B7D', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"aa2bfada-b7a5-4eb3-96d2-c402aa925cc3\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-8-261209095054-0B7D\",\"payment_type\":\"qris\",\"signature_key\":\"f7184a783e38ca5d1fc375b8bdf9cd9704094bc4d75bc3531f1407d639481fce9cb14b863322c384385bf8692e52e4a82fd49bab37bca6156767f5eea40bbcca\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:50:55\",\"expiry_time\":\"2026-12-10 09:50:55\",\"_http\":200}', '2026-12-09 09:50:59'),
(131, 'RL-8-261209095054-0B7D', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"aa2bfada-b7a5-4eb3-96d2-c402aa925cc3\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-8-261209095054-0B7D\",\"payment_type\":\"qris\",\"signature_key\":\"f7184a783e38ca5d1fc375b8bdf9cd9704094bc4d75bc3531f1407d639481fce9cb14b863322c384385bf8692e52e4a82fd49bab37bca6156767f5eea40bbcca\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:50:55\",\"expiry_time\":\"2026-12-10 09:50:55\",\"_http\":200}', '2026-12-09 09:51:03'),
(132, 'RL-8-261209095054-0B7D', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"aa2bfada-b7a5-4eb3-96d2-c402aa925cc3\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-8-261209095054-0B7D\",\"payment_type\":\"qris\",\"signature_key\":\"f7184a783e38ca5d1fc375b8bdf9cd9704094bc4d75bc3531f1407d639481fce9cb14b863322c384385bf8692e52e4a82fd49bab37bca6156767f5eea40bbcca\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-09 09:50:55\",\"expiry_time\":\"2026-12-10 09:50:55\",\"_http\":200}', '2026-12-09 09:51:08'),
(133, 'RL-8-261209095054-0B7D', 'settlement', 'diterapkan', 'cek-status', '{\"status_code\":\"200\",\"transaction_id\":\"aa2bfada-b7a5-4eb3-96d2-c402aa925cc3\",\"gross_amount\":\"15000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-8-261209095054-0B7D\",\"payment_type\":\"qris\",\"signature_key\":\"237f9303316c7668a2488ab895bc4a173119a68a0b5516e2302a9f839b298bb21dd23b07ff940308ea57cdd775ba050cb673d6d63174faf3720d3e715a41ffa3\",\"transaction_status\":\"settlement\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_type\":\"on-us\",\"issuer\":\"gopay\",\"acquirer\":\"gopay\",\"merchant_cross_reference_id\":\"85cf648f-a81a-4fab-98a5-64551ef29269\",\"transaction_time\":\"2026-12-09 09:50:55\",\"settlement_time\":\"2026-12-09 09:51:10\",\"expiry_time\":\"2026-12-10 09:50:55\",\"_http\":200}', '2026-12-09 09:51:12'),
(134, 'RL-16-261209092527-0134', NULL, 'gagal-cek', 'cek-kedaluwarsa', '{\"error\":\"Server Key Midtrans ditolak (401). Periksa konfigurasi.\"}', '2026-12-17 18:21:46'),
(135, 'RL-16-261209092527-0134', NULL, 'gagal-cek', 'cek-status', '{\"error\":\"Server Key Midtrans ditolak (401). Periksa konfigurasi.\"}', '2026-12-17 18:21:52'),
(136, 'RL-16-261209092527-0134', NULL, 'gagal-cek', 'cek-status', '{\"error\":\"Server Key Midtrans ditolak (401). Periksa konfigurasi.\"}', '2026-12-17 18:21:58'),
(137, 'RL-16-261209092527-0134', NULL, 'gagal-cek', 'cek-status', '{\"error\":\"Server Key Midtrans ditolak (401). Periksa konfigurasi.\"}', '2026-12-17 18:22:11'),
(138, 'RL-16-261209092527-0134', NULL, 'gagal-cek', 'cek-status', '{\"error\":\"Server Key Midtrans ditolak (401). Periksa konfigurasi.\"}', '2026-12-17 18:22:11'),
(139, 'RL-19-261220111903-DE6A', 'pending', 'dibuat', 'charge qris', '{\"status_code\":\"201\",\"status_message\":\"Qris transaction is created\",\"transaction_id\":\"d7e29311-61b4-4226-9cbe-0590d847bebf\",\"order_id\":\"RL-19-261220111903-DE6A\",\"merchant_id\":\"M381487465\",\"gross_amount\":\"82000.00\",\"currency\":\"IDR\",\"payment_type\":\"qris\",\"transaction_time\":\"2026-12-20 11:19:04\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"actions\":[{\"name\":\"generate-qr-code\",\"method\":\"GET\",\"url\":\"https:\\/\\/api.sandbox.midtrans.com\\/v2\\/qris\\/d7e29311-61b4-4226-9cbe-0590d847bebf\\/qr-code\"},{\"name\":\"generate-qr-code-v2\",\"method\":\"GET\",\"url\":\"https:\\/\\/merchants-app.sbx.midtrans.com\\/v4\\/qris\\/gopay\\/A120261220041904NBQ6gOlHOUID\\/qr-code\"}],\"acquirer\":\"gopay\",\"qr_string\":\"00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405820005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261220041904NBQ6gOlHOUID0703A0163043393\",\"expiry_time\":\"2026-12-21 11:19:04\",\"_http\":200}', '2026-12-20 11:19:04'),
(140, 'RL-19-261220111903-DE6A', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"d7e29311-61b4-4226-9cbe-0590d847bebf\",\"gross_amount\":\"82000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-19-261220111903-DE6A\",\"payment_type\":\"qris\",\"signature_key\":\"d320eba3d4309fb975fee829db9a8c44fecf9fc7efd05894fcf327d048aa9df5b0e20f52427e437f89d92759e7aef5b403377eb86113dbeb6ed4e64ae1907bbe\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:19:04\",\"expiry_time\":\"2026-12-21 11:19:04\",\"_http\":200}', '2026-12-20 11:19:08');
INSERT INTO `log_gateway` (`id_log`, `gateway_order_id`, `status_diterima`, `hasil`, `keterangan`, `payload`, `diterima_at`) VALUES
(141, 'RL-19-261220111903-DE6A', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"d7e29311-61b4-4226-9cbe-0590d847bebf\",\"gross_amount\":\"82000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-19-261220111903-DE6A\",\"payment_type\":\"qris\",\"signature_key\":\"d320eba3d4309fb975fee829db9a8c44fecf9fc7efd05894fcf327d048aa9df5b0e20f52427e437f89d92759e7aef5b403377eb86113dbeb6ed4e64ae1907bbe\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:19:04\",\"expiry_time\":\"2026-12-21 11:19:04\",\"_http\":200}', '2026-12-20 11:19:12'),
(142, 'RL-19-261220111903-DE6A', 'settlement', 'diterapkan', 'cek-status', '{\"status_code\":\"200\",\"transaction_id\":\"d7e29311-61b4-4226-9cbe-0590d847bebf\",\"gross_amount\":\"82000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-19-261220111903-DE6A\",\"payment_type\":\"qris\",\"signature_key\":\"ab495632094f348e4614ad8e35e2ce03fa6236bb7692243e0f2f03f6f5937c519d62004a4173aa4e5e52cd1ff254a504e85ec5b6633ecfb557c6e7b9435ae6d8\",\"transaction_status\":\"settlement\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_type\":\"on-us\",\"issuer\":\"gopay\",\"acquirer\":\"gopay\",\"merchant_cross_reference_id\":\"51608eda-20fb-452a-ad52-d0add6d3744a\",\"transaction_time\":\"2026-12-20 11:19:04\",\"settlement_time\":\"2026-12-20 11:19:16\",\"expiry_time\":\"2026-12-21 11:19:04\",\"_http\":200}', '2026-12-20 11:19:17'),
(143, 'RL-26-261220112116-D206', 'pending', 'dibuat', 'charge qris', '{\"status_code\":\"201\",\"status_message\":\"Qris transaction is created\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"order_id\":\"RL-26-261220112116-D206\",\"merchant_id\":\"M381487465\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"payment_type\":\"qris\",\"transaction_time\":\"2026-12-20 11:21:17\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"actions\":[{\"name\":\"generate-qr-code\",\"method\":\"GET\",\"url\":\"https:\\/\\/api.sandbox.midtrans.com\\/v2\\/qris\\/3b8457f8-8c77-43e3-98ed-2a8fefed2d03\\/qr-code\"},{\"name\":\"generate-qr-code-v2\",\"method\":\"GET\",\"url\":\"https:\\/\\/merchants-app.sbx.midtrans.com\\/v4\\/qris\\/gopay\\/A120261220042117tktoTiFRwjID\\/qr-code\"}],\"acquirer\":\"gopay\",\"qr_string\":\"00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405900005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261220042117tktoTiFRwjID0703A01630472C6\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:21:17'),
(144, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:21:23'),
(145, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:21:25'),
(146, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:21:29'),
(147, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:21:35'),
(148, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:21:41'),
(149, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:21:45'),
(150, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:21:50'),
(151, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:21:53'),
(152, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:21:57'),
(153, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:22:01'),
(154, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:22:05'),
(155, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:22:14'),
(156, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:22:21'),
(157, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:22:25'),
(158, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:22:29'),
(159, 'RL-26-261220112116-D206', 'pending', 'tanpa-perubahan', 'cek-status', '{\"status_code\":\"201\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"9cc99cea734b377ddbce2567ffb3924ca4758d506b559726aeff4419fcd8bc084ee2eca6f4cadcbb7848c3ec9029db32a52bb01194a92a1d896e0d9f78de1054\",\"transaction_status\":\"pending\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_time\":\"2026-12-20 11:21:17\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:22:33'),
(160, 'RL-26-261220112116-D206', 'settlement', 'diterapkan', 'cek-status', '{\"status_code\":\"200\",\"transaction_id\":\"3b8457f8-8c77-43e3-98ed-2a8fefed2d03\",\"gross_amount\":\"90000.00\",\"currency\":\"IDR\",\"order_id\":\"RL-26-261220112116-D206\",\"payment_type\":\"qris\",\"signature_key\":\"5eebd94b263ab4d5c1c7555c6b17fdbbb8f21c2fd1fa8c4d55184e9dfbc91fe51d09e53e58a99db0b4fac4323b4195c8c68add95cc488bb4a6c68187f2781d55\",\"transaction_status\":\"settlement\",\"fraud_status\":\"accept\",\"status_message\":\"Success, transaction is found\",\"merchant_id\":\"M381487465\",\"transaction_type\":\"on-us\",\"issuer\":\"gopay\",\"acquirer\":\"gopay\",\"merchant_cross_reference_id\":\"51608eda-20fb-452a-ad52-d0add6d3744a\",\"transaction_time\":\"2026-12-20 11:21:17\",\"settlement_time\":\"2026-12-20 11:22:37\",\"expiry_time\":\"2026-12-21 11:21:17\",\"_http\":200}', '2026-12-20 11:22:37');

-- --------------------------------------------------------

--
-- Table structure for table `loyalitas_pelanggan`
--

CREATE TABLE `loyalitas_pelanggan` (
  `id_loyalitas` int UNSIGNED NOT NULL,
  `id_pelanggan` int UNSIGNED NOT NULL,
  `total_pencucian` int UNSIGNED NOT NULL DEFAULT '0',
  `updated_at` varchar(32) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loyalitas_pelanggan`
--

INSERT INTO `loyalitas_pelanggan` (`id_loyalitas`, `id_pelanggan`, `total_pencucian`, `updated_at`) VALUES
(1, 1, 0, '2026-12-09 09:02:54'),
(2, 2, 1, '2026-12-01 18:03:20'),
(3, 3, 1, '2026-12-09 08:58:19'),
(4, 4, 0, '2026-12-09 08:44:20'),
(5, 5, 0, '2026-12-09 09:05:17'),
(6, 6, 0, '2026-12-09 09:17:46'),
(7, 7, 1, '2026-12-20 00:14:51');

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` int UNSIGNED NOT NULL,
  `id_pelanggan` int UNSIGNED NOT NULL,
  `id_pesanan` int UNSIGNED NOT NULL,
  `judul` varchar(200) NOT NULL,
  `pesan` text NOT NULL,
  `tanggal_kirim` varchar(32) NOT NULL,
  `status_baca` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id_notifikasi`, `id_pelanggan`, `id_pesanan`, `judul`, `pesan`, `tanggal_kirim`, `status_baca`) VALUES
(1, 2, 1, 'Pesanan diterima', 'Pesanan REQ-2026-765727365 berhasil dibuat, menunggu pemeriksaan admin.', '2026-11-24T16:27:37.282Z', 0),
(2, 2, 1, 'Cucian telah ditimbang', 'Berat 7 kg, total 50.000 rupiah.', '2026-11-24T16:31:06.473Z', 0),
(3, 3, 2, 'Pesanan diterima', 'Pesanan REQ-2026-01FF1486 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-11-25T00:11:32Z', 1),
(4, 3, 2, 'Pesanan diterima admin', 'Pesanan REQ-2026-01FF1486: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-01 18:02:32', 0),
(5, 2, 1, 'Cucian sedang dicuci', 'Pesanan REQ-2026-765727365: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-01 18:03:04', 0),
(6, 2, 1, 'Pengeringan', 'Pesanan REQ-2026-765727365: Cucian Anda sedang dalam proses pengeringan.', '2026-12-01 18:03:07', 0),
(7, 2, 1, 'Setrika & lipat', 'Pesanan REQ-2026-765727365: Cucian Anda sedang disetrika dan dilipat dengan rapi.', '2026-12-01 18:03:11', 0),
(8, 2, 1, 'Packing', 'Pesanan REQ-2026-765727365: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-01 18:03:15', 0),
(9, 2, 1, 'Pesanan selesai', 'Pesanan REQ-2026-765727365: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-01 18:03:20', 0),
(10, 2, 1, 'Pesanan dibatalkan', 'Pesanan REQ-2026-765727365: Pesanan Anda dibatalkan. Hubungi kasir bila ada pertanyaan.', '2026-12-01 18:03:24', 0),
(11, 1, 3, 'Pesanan diterima', 'Pesanan REQ-2026-4083C9DA berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-01 21:52:26', 1),
(12, 1, 3, 'Pesanan diterima admin', 'Pesanan REQ-2026-4083C9DA: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-01 21:55:07', 1),
(13, 1, 3, 'Cucian telah ditimbang', 'Pesanan REQ-2026-4083C9DA: berat 7 kg, total Rp 45.000. Silakan lakukan pembayaran.', '2026-12-01 21:55:07', 1),
(14, 1, 3, 'Keluhan ditanggapi', 'Admin menanggapi keluhan Anda: oke', '2026-12-02 10:20:37', 0),
(15, 1, 3, 'Pembayaran QRIS berhasil', 'Pembayaran REQ-2026-4083C9DA sebesar Rp 45.000 via QRIS telah diterima. Status tagihan: LUNAS.', '2026-12-07 21:28:01', 0),
(16, 1, 4, 'Pesanan diterima', 'Pesanan REQ-2026-963AFDCF berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-07 21:36:00', 0),
(17, 1, 4, 'Pesanan diterima admin', 'Pesanan REQ-2026-963AFDCF: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-07 21:36:58', 0),
(18, 1, 4, 'Cucian telah ditimbang', 'Pesanan REQ-2026-963AFDCF: berat 7,2 kg, total Rp 24.000. Silakan lakukan pembayaran.', '2026-12-07 21:36:58', 0),
(19, 1, 4, 'QRIS kedaluwarsa', 'Pesanan REQ-2026-963AFDCF: QRIS kedaluwarsa sebelum dibayar. Silakan buat QRIS baru atau pilih metode lain.', '2026-12-07 21:52:18', 0),
(20, 1, 4, 'Pembayaran QRIS berhasil', 'Pembayaran REQ-2026-963AFDCF sebesar Rp 24.000 via QRIS telah diterima. Status tagihan: LUNAS.', '2026-12-08 15:28:52', 0),
(21, 1, 4, 'Cucian sedang dicuci', 'Pesanan REQ-2026-963AFDCF: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-09 08:49:13', 0),
(22, 1, 4, 'Pengeringan', 'Pesanan REQ-2026-963AFDCF: Cucian Anda sedang dalam proses pengeringan.', '2026-12-09 08:49:26', 0),
(23, 1, 4, 'Packing', 'Pesanan REQ-2026-963AFDCF: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-09 08:49:32', 0),
(24, 1, 4, 'Pesanan selesai', 'Pesanan REQ-2026-963AFDCF: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-09 08:52:26', 0),
(25, 1, 4, 'Pesanan diambil', 'Pesanan REQ-2026-963AFDCF: Terima kasih! Pesanan telah diambil/diantar.', '2026-12-09 08:52:30', 0),
(26, 1, 5, 'Pesanan diterima', 'Pesanan REQ-2026-D28772D7 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-09 08:56:03', 0),
(27, 1, 6, 'Pesanan diterima', 'Pesanan REQ-2026-E3431F31 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-09 08:56:21', 0),
(28, 1, 7, 'Pesanan diterima', 'Pesanan REQ-2026-8B2C2D74 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-09 08:56:36', 0),
(29, 1, 8, 'Pesanan diterima', 'Pesanan REQ-2026-E73D07A2 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-09 08:56:47', 0),
(30, 1, 8, 'Pesanan diterima admin', 'Pesanan REQ-2026-E73D07A2: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-09 08:57:08', 0),
(31, 1, 8, 'Cucian telah ditimbang', 'Pesanan REQ-2026-E73D07A2: berat 7 kg, total Rp 15.000. Silakan lakukan pembayaran.', '2026-12-09 08:57:08', 0),
(32, 1, 7, 'Pesanan diterima admin', 'Pesanan REQ-2026-8B2C2D74: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-09 08:57:18', 0),
(33, 1, 7, 'Cucian telah ditimbang', 'Pesanan REQ-2026-8B2C2D74: berat 7 kg, total Rp 15.000. Silakan lakukan pembayaran.', '2026-12-09 08:57:18', 0),
(34, 1, 5, 'Pesanan diterima admin', 'Pesanan REQ-2026-D28772D7: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-09 08:57:25', 0),
(35, 1, 5, 'Cucian telah ditimbang', 'Pesanan REQ-2026-D28772D7: berat 7 kg, total Rp 15.000. Silakan lakukan pembayaran.', '2026-12-09 08:57:25', 0),
(36, 1, 6, 'Pesanan diterima admin', 'Pesanan REQ-2026-E3431F31: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-09 08:57:36', 0),
(37, 1, 6, 'Cucian telah ditimbang', 'Pesanan REQ-2026-E3431F31: berat 10 kg, total Rp 30.000. Silakan lakukan pembayaran.', '2026-12-09 08:57:36', 0),
(38, 1, 3, 'Cucian sedang dicuci', 'Pesanan REQ-2026-4083C9DA: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-09 08:57:47', 0),
(39, 1, 3, 'Pengeringan', 'Pesanan REQ-2026-4083C9DA: Cucian Anda sedang dalam proses pengeringan.', '2026-12-09 08:57:51', 0),
(40, 1, 3, 'Setrika & lipat', 'Pesanan REQ-2026-4083C9DA: Cucian Anda sedang disetrika dan dilipat dengan rapi.', '2026-12-09 08:57:54', 0),
(41, 1, 3, 'Packing', 'Pesanan REQ-2026-4083C9DA: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-09 08:57:57', 0),
(42, 1, 3, 'Pesanan selesai', 'Pesanan REQ-2026-4083C9DA: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-09 08:58:01', 0),
(43, 1, 3, 'Pesanan diambil', 'Pesanan REQ-2026-4083C9DA: Terima kasih! Pesanan telah diambil/diantar.', '2026-12-09 08:58:05', 0),
(44, 3, 2, 'Cucian sedang dicuci', 'Pesanan REQ-2026-01FF1486: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-09 08:58:09', 0),
(45, 3, 2, 'Pengeringan', 'Pesanan REQ-2026-01FF1486: Cucian Anda sedang dalam proses pengeringan.', '2026-12-09 08:58:13', 0),
(46, 3, 2, 'Packing', 'Pesanan REQ-2026-01FF1486: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-09 08:58:16', 0),
(47, 3, 2, 'Pesanan selesai', 'Pesanan REQ-2026-01FF1486: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-09 08:58:19', 0),
(48, 1, 8, 'Cucian sedang dicuci', 'Pesanan REQ-2026-E73D07A2: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-09 08:58:23', 0),
(49, 1, 7, 'Cucian sedang dicuci', 'Pesanan REQ-2026-8B2C2D74: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-09 08:58:26', 0),
(50, 1, 6, 'Cucian sedang dicuci', 'Pesanan REQ-2026-E3431F31: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-09 08:58:29', 0),
(51, 1, 5, 'Cucian sedang dicuci', 'Pesanan REQ-2026-D28772D7: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-09 08:58:32', 0),
(52, 1, 7, 'Pengeringan', 'Pesanan REQ-2026-8B2C2D74: Cucian Anda sedang dalam proses pengeringan.', '2026-12-09 08:58:34', 0),
(53, 1, 7, 'Packing', 'Pesanan REQ-2026-8B2C2D74: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-09 08:58:37', 0),
(54, 1, 7, 'Pesanan selesai', 'Pesanan REQ-2026-8B2C2D74: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-09 08:58:40', 0),
(55, 1, 5, 'Pengeringan', 'Pesanan REQ-2026-D28772D7: Cucian Anda sedang dalam proses pengeringan.', '2026-12-09 08:58:43', 0),
(56, 1, 8, 'Pengeringan', 'Pesanan REQ-2026-E73D07A2: Cucian Anda sedang dalam proses pengeringan.', '2026-12-09 08:58:46', 0),
(57, 1, 6, 'Pengeringan', 'Pesanan REQ-2026-E3431F31: Cucian Anda sedang dalam proses pengeringan.', '2026-12-09 08:58:50', 0),
(58, 1, 5, 'Packing', 'Pesanan REQ-2026-D28772D7: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-09 08:58:53', 0),
(59, 1, 8, 'Packing', 'Pesanan REQ-2026-E73D07A2: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-09 08:58:55', 0),
(60, 1, 8, 'Pesanan selesai', 'Pesanan REQ-2026-E73D07A2: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-09 08:58:58', 0),
(61, 1, 6, 'Packing', 'Pesanan REQ-2026-E3431F31: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-09 08:59:00', 0),
(62, 1, 6, 'Pesanan selesai', 'Pesanan REQ-2026-E3431F31: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-09 08:59:02', 0),
(63, 1, 5, 'Pesanan selesai', 'Pesanan REQ-2026-D28772D7: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-09 08:59:05', 0),
(64, 1, 9, 'Pesanan diterima', 'Pesanan REQ-2026-095A285D berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-09 08:59:50', 0),
(65, 1, 10, 'Pesanan diterima', 'Pesanan REQ-2026-5B5C256E berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-09 08:59:57', 0),
(66, 1, 11, 'Pesanan diterima', 'Pesanan REQ-2026-B9287FA4 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-09 09:00:03', 0),
(67, 1, 12, 'Pesanan diterima', 'Pesanan REQ-2026-C94729F3 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-09 09:00:08', 0),
(68, 1, 9, 'Pesanan diterima admin', 'Pesanan REQ-2026-095A285D: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-09 09:00:49', 0),
(69, 1, 12, 'Pesanan diterima admin', 'Pesanan REQ-2026-C94729F3: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-09 09:01:01', 0),
(70, 1, 12, 'Cucian telah ditimbang', 'Pesanan REQ-2026-C94729F3: berat 8 kg, total Rp 90.000. Silakan lakukan pembayaran.', '2026-12-09 09:01:01', 0),
(71, 1, 9, 'Cucian telah ditimbang', 'Pesanan REQ-2026-095A285D: berat 7 kg, total Rp 15.000. Silakan lakukan pembayaran.', '2026-12-09 09:01:11', 0),
(72, 1, 10, 'Pesanan diterima admin', 'Pesanan REQ-2026-5B5C256E: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-09 09:01:19', 0),
(73, 1, 10, 'Cucian telah ditimbang', 'Pesanan REQ-2026-5B5C256E: berat 8 kg, total Rp 30.000. Silakan lakukan pembayaran.', '2026-12-09 09:01:19', 0),
(74, 1, 11, 'Pesanan diterima admin', 'Pesanan REQ-2026-B9287FA4: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-09 09:01:26', 0),
(75, 1, 11, 'Cucian telah ditimbang', 'Pesanan REQ-2026-B9287FA4: berat 8 kg, total Rp 30.000. Silakan lakukan pembayaran.', '2026-12-09 09:01:26', 0),
(76, 1, 9, 'Cucian sedang dicuci', 'Pesanan REQ-2026-095A285D: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-09 09:02:11', 0),
(77, 1, 12, 'Cucian sedang dicuci', 'Pesanan REQ-2026-C94729F3: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-09 09:02:16', 0),
(78, 1, 10, 'Cucian sedang dicuci', 'Pesanan REQ-2026-5B5C256E: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-09 09:02:19', 0),
(79, 1, 11, 'Cucian sedang dicuci', 'Pesanan REQ-2026-B9287FA4: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-09 09:02:22', 0),
(80, 1, 9, 'Pengeringan', 'Pesanan REQ-2026-095A285D: Cucian Anda sedang dalam proses pengeringan.', '2026-12-09 09:02:26', 0),
(81, 1, 12, 'Pengeringan', 'Pesanan REQ-2026-C94729F3: Cucian Anda sedang dalam proses pengeringan.', '2026-12-09 09:02:28', 0),
(82, 1, 11, 'Pengeringan', 'Pesanan REQ-2026-B9287FA4: Cucian Anda sedang dalam proses pengeringan.', '2026-12-09 09:02:31', 0),
(83, 1, 10, 'Pengeringan', 'Pesanan REQ-2026-5B5C256E: Cucian Anda sedang dalam proses pengeringan.', '2026-12-09 09:02:34', 0),
(84, 1, 12, 'Setrika & lipat', 'Pesanan REQ-2026-C94729F3: Cucian Anda sedang disetrika dan dilipat dengan rapi.', '2026-12-09 09:02:36', 0),
(85, 1, 11, 'Packing', 'Pesanan REQ-2026-B9287FA4: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-09 09:02:40', 0),
(86, 1, 10, 'Packing', 'Pesanan REQ-2026-5B5C256E: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-09 09:02:43', 0),
(87, 1, 9, 'Packing', 'Pesanan REQ-2026-095A285D: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-09 09:02:45', 0),
(88, 1, 12, 'Packing', 'Pesanan REQ-2026-C94729F3: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-09 09:02:47', 0),
(89, 1, 12, 'Pesanan selesai', 'Pesanan REQ-2026-C94729F3: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-09 09:02:49', 0),
(90, 1, 11, 'Pesanan selesai', 'Pesanan REQ-2026-B9287FA4: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-09 09:02:51', 0),
(91, 1, 10, 'Pesanan selesai', 'Pesanan REQ-2026-5B5C256E: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-09 09:02:52', 0),
(92, 1, 9, 'Pesanan selesai', 'Pesanan REQ-2026-095A285D: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-09 09:02:54', 0),
(93, 1, 9, 'Voucher cuci gratis!', 'Selamat! Anda mengumpulkan 10 stempel. Kode voucher: GRATIS-F10EAB (gratis 1 paket maks. 7 kg).', '2026-12-09 09:02:54', 0),
(94, 5, 13, 'Pesanan diterima', 'Pesanan REQ-2026-307B428F berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-09 09:06:26', 0),
(95, 1, 14, 'Pesanan diterima', 'Pesanan REQ-2026-F484D0CE berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-09 09:15:37', 0),
(96, 1, 15, 'Pesanan diterima', 'Pesanan REQ-2026-9D9F659F berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-09 09:15:52', 0),
(97, 1, 15, 'Pesanan diterima admin', 'Pesanan REQ-2026-9D9F659F: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-09 09:16:17', 0),
(98, 1, 14, 'Pesanan diterima admin', 'Pesanan REQ-2026-F484D0CE: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-09 09:16:24', 0),
(99, 1, 16, 'Pesanan diterima', 'Pesanan REQ-2026-7405E050 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-09 09:24:54', 0),
(100, 1, 16, 'Pesanan diterima admin', 'Pesanan REQ-2026-7405E050: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-09 09:25:06', 0),
(101, 1, 16, 'Cucian telah ditimbang', 'Pesanan REQ-2026-7405E050: berat 8,85 kg, total Rp 90.000. Silakan lakukan pembayaran.', '2026-12-09 09:25:06', 0),
(102, 1, 9, 'Pembayaran QRIS berhasil', 'Pembayaran REQ-2026-095A285D sebesar Rp 15.000 via QRIS telah diterima. Status tagihan: LUNAS.', '2026-12-09 09:48:42', 0),
(103, 1, 8, 'Pembayaran QRIS berhasil', 'Pembayaran REQ-2026-E73D07A2 sebesar Rp 15.000 via QRIS telah diterima. Status tagihan: LUNAS.', '2026-12-09 09:51:12', 0),
(104, 7, 17, 'Pesanan diterima', 'Pesanan REQ-2026-B965E803 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-19 23:36:25', 0),
(105, 7, 18, 'Pesanan diterima', 'Pesanan REQ-2026-5AACB304 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-19 23:37:10', 0),
(106, 7, 19, 'Pesanan diterima', 'Pesanan REQ-2026-83C97083 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-19 23:38:55', 0),
(107, 7, 20, 'Pesanan diterima', 'Pesanan REQ-2026-0E4F3E03 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-19 23:54:23', 0),
(108, 7, 21, 'Pesanan diterima', 'Pesanan REQ-2026-200E7687 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-20 00:00:09', 0),
(109, 7, 20, 'Pesanan diterima admin', 'Pesanan REQ-2026-0E4F3E03: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-20 00:06:33', 0),
(110, 7, 20, 'Cucian telah ditimbang', 'Pesanan REQ-2026-0E4F3E03: berat 7 kg, total Rp 82.000. Silakan lakukan pembayaran.', '2026-12-20 00:06:33', 0),
(111, 7, 19, 'Pesanan diterima admin', 'Pesanan REQ-2026-83C97083: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-20 00:08:52', 0),
(112, 7, 19, 'Cucian telah ditimbang', 'Pesanan REQ-2026-83C97083: berat 7 kg, total Rp 82.000. Silakan lakukan pembayaran.', '2026-12-20 00:08:52', 0),
(113, 7, 20, 'Cucian sedang dicuci', 'Pesanan REQ-2026-0E4F3E03: Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.', '2026-12-20 00:13:59', 0),
(114, 7, 20, 'Pengeringan', 'Pesanan REQ-2026-0E4F3E03: Cucian Anda sedang dalam proses pengeringan.', '2026-12-20 00:14:13', 0),
(115, 7, 20, 'Setrika & lipat', 'Pesanan REQ-2026-0E4F3E03: Cucian Anda sedang disetrika dan dilipat dengan rapi.', '2026-12-20 00:14:26', 0),
(116, 7, 20, 'Packing', 'Pesanan REQ-2026-0E4F3E03: Pakaian Anda sedang dipacking dengan rapi dan aman.', '2026-12-20 00:14:39', 0),
(117, 7, 20, 'Pesanan selesai', 'Pesanan REQ-2026-0E4F3E03: Cucian Anda sudah selesai dan siap diambil/diantar.', '2026-12-20 00:14:51', 0),
(118, 7, 20, 'Bukti pembayaran terkirim', 'Bukti pembayaran REQ-2026-0E4F3E03 sebesar Rp 82.000 sedang diverifikasi kasir (5–10 menit).', '2026-12-20 00:20:54', 0),
(119, 7, 20, 'Bukti pembayaran ditolak', 'Bukti pembayaran REQ-2026-0E4F3E03 ditolak: bukti pembayaran ga valid. Silakan unggah ulang bukti yang benar.', '2026-12-20 00:23:26', 0),
(120, 7, 20, 'Bukti pembayaran terkirim', 'Bukti pembayaran REQ-2026-0E4F3E03 sebesar Rp 82.000 sedang diverifikasi kasir (5–10 menit).', '2026-12-20 00:27:11', 0),
(121, 7, 20, 'Pembayaran diverifikasi', 'Pembayaran REQ-2026-0E4F3E03 via Transfer Bank sebesar Rp 82.000 telah lunas diverifikasi.', '2026-12-20 00:29:29', 0),
(122, 7, 21, 'Keluhan ditanggapi', 'Admin menanggapi keluhan Anda: Mohon maaf atas ketidaknyamanannya. Silakan membawa kembali pakaian yang kurang rapi ke outlet untuk kami setrika ulang tanpa biaya tambahan.', '2026-12-20 00:45:52', 0),
(123, 7, 19, 'Pembayaran QRIS berhasil', 'Pembayaran REQ-2026-83C97083 sebesar Rp 82.000 via QRIS telah diterima. Status tagihan: LUNAS.', '2026-12-20 11:19:17', 0),
(124, 7, 22, 'Pesanan diterima', 'Pesanan REQ-2026-F3BA1616 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-20 11:19:53', 0),
(125, 7, 23, 'Pesanan diterima', 'Pesanan REQ-2026-33B97E2F berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-20 11:19:59', 0),
(126, 7, 24, 'Pesanan diterima', 'Pesanan REQ-2026-695F7E53 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-20 11:20:13', 0),
(127, 7, 25, 'Pesanan diterima', 'Pesanan REQ-2026-95C6DC8D berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-20 11:20:19', 0),
(128, 7, 26, 'Pesanan diterima', 'Pesanan REQ-2026-73D507C3 berhasil dibuat dan menunggu pemeriksaan admin.', '2026-12-20 11:20:26', 0),
(129, 7, 26, 'Pesanan diterima admin', 'Pesanan REQ-2026-73D507C3: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-20 11:21:02', 0),
(130, 7, 26, 'Cucian telah ditimbang', 'Pesanan REQ-2026-73D507C3: berat 8 kg, total Rp 90.000. Silakan lakukan pembayaran.', '2026-12-20 11:21:02', 0),
(131, 7, 26, 'Pembayaran QRIS berhasil', 'Pembayaran REQ-2026-73D507C3 sebesar Rp 90.000 via QRIS telah diterima. Status tagihan: LUNAS.', '2026-12-20 11:22:37', 0),
(132, 7, 25, 'Pesanan diterima admin', 'Pesanan REQ-2026-95C6DC8D: Pesanan Anda sudah diterima dan akan segera diperiksa.', '2026-12-20 17:47:19', 0),
(133, 7, 25, 'Cucian telah ditimbang', 'Pesanan REQ-2026-95C6DC8D: berat 8,01 kg, total Rp 90.000. Silakan lakukan pembayaran.', '2026-12-20 17:47:19', 0);

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id_pelanggan` int UNSIGNED NOT NULL,
  `id_user` int UNSIGNED DEFAULT NULL,
  `nama_pelanggan` varchar(120) COLLATE utf8mb4_general_ci NOT NULL,
  `no_hp` varchar(24) COLLATE utf8mb4_general_ci NOT NULL,
  `alamat` varchar(300) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_at` varchar(32) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pelanggan`
--

INSERT INTO `pelanggan` (`id_pelanggan`, `id_user`, `nama_pelanggan`, `no_hp`, `alamat`, `status_aktif`, `dibuat_at`) VALUES
(1, 3, 'Nur Liza Demo', '0819-4762-4853', 'Medan', 1, NULL),
(2, 4, 'saasd', '12321321321321', 'das', 1, NULL),
(3, 5, 'ALIF ADITYA', '08128398219832', 'Jl bunga cempaka', 1, NULL),
(4, 6, 'Liza Azmi', '085824794533', 'Medan', 1, '2026-12-09 08:44:20'),
(5, 7, 'Najmi', '08122345567', 'medan', 1, '2026-12-09 09:05:17'),
(6, 8, 'Salwa', '08345678488778', NULL, 1, '2026-12-09 09:17:46'),
(7, 9, 'Bunga Alya', '081234567789', 'Jl. pembangunan', 1, '2026-12-19 23:31:12');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int UNSIGNED NOT NULL,
  `id_pesanan` int UNSIGNED NOT NULL,
  `tanggal_bayar` varchar(32) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `metode_pembayaran` enum('tunai','transfer','qris') COLLATE utf8mb4_general_ci NOT NULL,
  `jumlah_bayar` int UNSIGNED NOT NULL,
  `status_pembayaran` enum('menunggu','terverifikasi','ditolak') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'menunggu',
  `bukti_pembayaran` longtext COLLATE utf8mb4_general_ci,
  `gateway` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lingkungan` enum('production','sandbox','simulasi') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `uji` tinyint(1) NOT NULL DEFAULT '0',
  `gateway_order_id` varchar(80) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `gateway_transaksi_id` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_gateway` enum('menunggu','berhasil','gagal','kedaluwarsa','dibatalkan','dikembalikan') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `qris_string` text COLLATE utf8mb4_general_ci,
  `qris_url` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `va_bank` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `va_number` varchar(40) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `va_biller` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kedaluwarsa_at` varchar(32) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_dicek_at` varchar(32) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `dibayar_at` varchar(32) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `alasan_tolak` varchar(300) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_pesanan`, `tanggal_bayar`, `metode_pembayaran`, `jumlah_bayar`, `status_pembayaran`, `bukti_pembayaran`, `gateway`, `lingkungan`, `uji`, `gateway_order_id`, `gateway_transaksi_id`, `status_gateway`, `qris_string`, `qris_url`, `va_bank`, `va_number`, `va_biller`, `kedaluwarsa_at`, `status_dicek_at`, `dibayar_at`, `alasan_tolak`) VALUES
(1, 3, '2026-12-07 21:28:01', 'qris', 45000, 'terverifikasi', NULL, 'simulasi', 'simulasi', 1, 'RL-3-261207212645-B2FC', 'SIM-F93D84919992', 'berhasil', '00020101021226660014ID.CO.QRIS.WWW01189360000000000000000215ID20261084920190303UMI51440014ID.CO.QRIS.WWW0215ID20261084920190303UMI5204721153033605405450005802ID5914REGARS LAUNDRY6005MEDAN62380122RL-3-261207212645-B2FC0708SIMULASI63047261', NULL, NULL, NULL, NULL, '2026-12-07 21:41:45', NULL, '2026-12-07 21:28:01', NULL),
(2, 4, '2026-12-08 15:28:52', 'qris', 24000, 'terverifikasi', NULL, 'midtrans', 'sandbox', 1, 'RL-4-261208152832-FE92', '99296ccc-5279-46f9-87f8-4a9ed155e6d4', 'berhasil', '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405240005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261208082833i9X9Q5t6lEID0703A016304E179', 'https://api.sandbox.midtrans.com/v2/qris/99296ccc-5279-46f9-87f8-4a9ed155e6d4/qr-code', NULL, NULL, NULL, '2026-12-09 15:28:33', '2026-12-08 15:28:51', '2026-12-08 15:28:52', NULL),
(3, 12, '2026-12-09 09:14:12', 'qris', 90000, 'menunggu', NULL, 'simulasi', 'simulasi', 1, 'RL-12-261209091412-1091', 'SIM-37E7A0549E06', 'menunggu', '00020101021226660014ID.CO.QRIS.WWW01189360000000000000000215ID20261084920190303UMI51440014ID.CO.QRIS.WWW0215ID20261084920190303UMI5204721153033605405900005802ID5914REGARS LAUNDRY6005MEDAN62390123RL-12-261209091412-10910708SIMULASI6304F4A1', NULL, NULL, NULL, NULL, '2026-12-10 09:14:12', NULL, NULL, NULL),
(4, 11, '2026-12-09 09:24:38', 'qris', 30000, 'menunggu', NULL, 'midtrans', 'sandbox', 1, 'RL-11-261209092437-9814', 'e0e4aff8-2747-4832-bdc8-6a355db428aa', 'menunggu', '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405300005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209022438IhvXp4cx8lID0703A016304496F', 'https://api.sandbox.midtrans.com/v2/qris/e0e4aff8-2747-4832-bdc8-6a355db428aa/qr-code', NULL, NULL, NULL, '2026-12-10 09:24:38', NULL, NULL, NULL),
(5, 16, '2026-12-09 09:25:28', 'qris', 90000, 'menunggu', NULL, 'midtrans', 'sandbox', 1, 'RL-16-261209092527-0134', 'dd80362e-b1eb-4201-84b1-838a50325e94', 'menunggu', '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405900005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209022528EMEsbKBf6BID0703A0163040605', 'https://api.sandbox.midtrans.com/v2/qris/dd80362e-b1eb-4201-84b1-838a50325e94/qr-code', NULL, NULL, NULL, '2026-12-10 09:25:28', '2026-12-17 18:22:11', NULL, NULL),
(6, 10, '2026-12-09 09:32:14', 'qris', 30000, 'menunggu', NULL, 'midtrans', 'sandbox', 1, 'RL-10-261209093213-28B6', 'e2d30a6b-d960-4948-9d20-5ac136290267', 'menunggu', '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405300005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209023213wsFbWPK4PhID0703A0163042BC1', 'https://api.sandbox.midtrans.com/v2/qris/e2d30a6b-d960-4948-9d20-5ac136290267/qr-code', NULL, NULL, NULL, '2026-12-10 09:32:13', '2026-12-09 09:32:40', NULL, NULL),
(7, 9, '2026-12-09 09:48:42', 'qris', 15000, 'terverifikasi', NULL, 'midtrans', 'sandbox', 1, 'RL-9-261209093940-908B', 'cfea6b77-4ce9-4b14-b580-3b48ca45d509', 'berhasil', '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405150005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209023940S8v7EbHibPID0703A016304CD4E', 'https://api.sandbox.midtrans.com/v2/qris/cfea6b77-4ce9-4b14-b580-3b48ca45d509/qr-code', NULL, NULL, NULL, '2026-12-10 09:39:40', '2026-12-09 09:48:41', '2026-12-09 09:48:42', NULL),
(8, 8, '2026-12-09 09:51:12', 'qris', 15000, 'terverifikasi', NULL, 'midtrans', 'sandbox', 1, 'RL-8-261209095054-0B7D', 'aa2bfada-b7a5-4eb3-96d2-c402aa925cc3', 'berhasil', '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405150005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209025055fWTo5Loil2ID0703A016304758A', 'https://api.sandbox.midtrans.com/v2/qris/aa2bfada-b7a5-4eb3-96d2-c402aa925cc3/qr-code', NULL, NULL, NULL, '2026-12-10 09:50:55', '2026-12-09 09:51:11', '2026-12-09 09:51:12', NULL),
(9, 5, '2026-12-17 18:37:13', 'qris', 15000, 'menunggu', NULL, 'simulasi', 'simulasi', 1, 'RL-5-261217183713-8895', 'SIM-924EC8144534', 'menunggu', '00020101021226660014ID.CO.QRIS.WWW01189360000000000000000215ID20261084920190303UMI51440014ID.CO.QRIS.WWW0215ID20261084920190303UMI5204721153033605405150005802ID5914REGARS LAUNDRY6005MEDAN62380122RL-5-261217183713-88950708SIMULASI6304F615', NULL, NULL, NULL, NULL, '2026-12-18 18:37:13', NULL, NULL, NULL),
(10, 20, '2026-12-20 00:27:11', 'transfer', 82000, 'terverifikasi', 'uploads/bukti/20261220_002711_13c3f222.jpg', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-20 00:29:29', NULL),
(11, 19, '2026-12-20 11:19:17', 'qris', 82000, 'terverifikasi', NULL, 'midtrans', 'sandbox', 1, 'RL-19-261220111903-DE6A', 'd7e29311-61b4-4226-9cbe-0590d847bebf', 'berhasil', '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405820005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261220041904NBQ6gOlHOUID0703A0163043393', 'https://api.sandbox.midtrans.com/v2/qris/d7e29311-61b4-4226-9cbe-0590d847bebf/qr-code', NULL, NULL, NULL, '2026-12-21 11:19:04', '2026-12-20 11:19:17', '2026-12-20 11:19:17', NULL),
(12, 26, '2026-12-20 11:22:37', 'qris', 90000, 'terverifikasi', NULL, 'midtrans', 'sandbox', 1, 'RL-26-261220112116-D206', '3b8457f8-8c77-43e3-98ed-2a8fefed2d03', 'berhasil', '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405900005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261220042117tktoTiFRwjID0703A01630472C6', 'https://api.sandbox.midtrans.com/v2/qris/3b8457f8-8c77-43e3-98ed-2a8fefed2d03/qr-code', NULL, NULL, NULL, '2026-12-21 11:21:17', '2026-12-20 11:22:37', '2026-12-20 11:22:37', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan`
--

CREATE TABLE `pengaturan` (
  `kunci` varchar(60) COLLATE utf8mb4_general_ci NOT NULL,
  `nilai` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `diubah_at` varchar(32) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `percobaan_pembayaran`
--

CREATE TABLE `percobaan_pembayaran` (
  `id_percobaan` int UNSIGNED NOT NULL,
  `id_pesanan` int UNSIGNED NOT NULL,
  `metode` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `gateway` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lingkungan` enum('production','sandbox','simulasi') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `gateway_order_id` varchar(80) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `gateway_transaksi_id` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `va_bank` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `va_number` varchar(40) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `va_biller` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `qris_string` text COLLATE utf8mb4_general_ci,
  `nominal` int UNSIGNED NOT NULL,
  `status` enum('menunggu','berhasil','gagal','kedaluwarsa','dibatalkan','dikembalikan','ditolak') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'menunggu',
  `alasan` varchar(300) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `perlu_tinjau` tinyint(1) NOT NULL DEFAULT '0',
  `dibuat_oleh` int UNSIGNED DEFAULT NULL,
  `dibuat_at` varchar(32) COLLATE utf8mb4_general_ci NOT NULL,
  `kedaluwarsa_at` varchar(32) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `selesai_at` varchar(32) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kunci_aktif` int UNSIGNED GENERATED ALWAYS AS (if(((`status` = _utf8mb4'menunggu') and (`gateway` is not null)),`id_pesanan`,NULL)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `percobaan_pembayaran`
--

INSERT INTO `percobaan_pembayaran` (`id_percobaan`, `id_pesanan`, `metode`, `gateway`, `lingkungan`, `gateway_order_id`, `gateway_transaksi_id`, `va_bank`, `va_number`, `va_biller`, `qris_string`, `nominal`, `status`, `alasan`, `perlu_tinjau`, `dibuat_oleh`, `dibuat_at`, `kedaluwarsa_at`, `selesai_at`) VALUES
(1, 3, 'qris', 'simulasi', 'simulasi', 'RL-3-261207212645-B2FC', 'SIM-F93D84919992', NULL, NULL, NULL, '00020101021226660014ID.CO.QRIS.WWW01189360000000000000000215ID20261084920190303UMI51440014ID.CO.QRIS.WWW0215ID20261084920190303UMI5204721153033605405450005802ID5914REGARS LAUNDRY6005MEDAN62380122RL-3-261207212645-B2FC0708SIMULASI63047261', 45000, 'berhasil', NULL, 0, NULL, '2026-12-07 21:28:01', '2026-12-07 21:41:45', '2026-12-07 21:28:01'),
(2, 4, 'qris', 'simulasi', 'simulasi', 'RL-4-261207215437-7D8C', 'SIM-87F195A9611E', NULL, NULL, NULL, '00020101021226660014ID.CO.QRIS.WWW01189360000000000000000215ID20261084920190303UMI51440014ID.CO.QRIS.WWW0215ID20261084920190303UMI5204721153033605405240005802ID5914REGARS LAUNDRY6005MEDAN62380122RL-4-261207215437-7D8C0708SIMULASI630410FF', 24000, 'dibatalkan', 'Dibatalkan pelanggan untuk berganti metode pembayaran.', 0, NULL, '2026-12-07 21:54:37', '2026-12-08 21:54:37', '2026-12-08 15:28:24'),
(3, 4, 'qris', 'midtrans', 'sandbox', 'RL-4-261208152832-FE92', '99296ccc-5279-46f9-87f8-4a9ed155e6d4', NULL, NULL, NULL, '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405240005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261208082833i9X9Q5t6lEID0703A016304E179', 24000, 'berhasil', NULL, 0, 3, '2026-12-08 15:28:32', '2026-12-09 15:28:33', '2026-12-08 15:28:52'),
(4, 12, 'qris', 'simulasi', 'simulasi', 'RL-12-261209091157-10D7', 'SIM-2E3507310A4A', NULL, NULL, NULL, '00020101021226660014ID.CO.QRIS.WWW01189360000000000000000215ID20261084920190303UMI51440014ID.CO.QRIS.WWW0215ID20261084920190303UMI5204721153033605405900005802ID5914REGARS LAUNDRY6005MEDAN62390123RL-12-261209091157-10D70708SIMULASI63043E30', 90000, 'dibatalkan', 'Dibatalkan pelanggan untuk berganti metode pembayaran.', 0, 3, '2026-12-09 09:11:57', '2026-12-10 09:11:57', '2026-12-09 09:13:58'),
(5, 12, 'qris', 'simulasi', 'simulasi', 'RL-12-261209091412-1091', 'SIM-37E7A0549E06', NULL, NULL, NULL, '00020101021226660014ID.CO.QRIS.WWW01189360000000000000000215ID20261084920190303UMI51440014ID.CO.QRIS.WWW0215ID20261084920190303UMI5204721153033605405900005802ID5914REGARS LAUNDRY6005MEDAN62390123RL-12-261209091412-10910708SIMULASI6304F4A1', 90000, 'menunggu', NULL, 0, 3, '2026-12-09 09:14:12', '2026-12-10 09:14:12', NULL),
(6, 11, 'qris', 'midtrans', 'sandbox', 'RL-11-261209092338-5199', 'e6c6a304-d595-45a6-9040-daa3734c296e', NULL, NULL, NULL, '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405300005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A1202612090223392tls0DkJOIID0703A016304A3F3', 30000, 'dibatalkan', 'Dibatalkan pelanggan untuk berganti metode pembayaran.', 0, 3, '2026-12-09 09:23:38', '2026-12-10 09:23:39', '2026-12-09 09:24:33'),
(7, 11, 'qris', 'midtrans', 'sandbox', 'RL-11-261209092437-9814', 'e0e4aff8-2747-4832-bdc8-6a355db428aa', NULL, NULL, NULL, '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405300005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209022438IhvXp4cx8lID0703A016304496F', 30000, 'menunggu', NULL, 0, 3, '2026-12-09 09:24:37', '2026-12-10 09:24:38', NULL),
(8, 16, 'qris', 'midtrans', 'sandbox', 'RL-16-261209092518-B228', NULL, NULL, NULL, NULL, NULL, 90000, 'gagal', 'Gagal dibuat: Gagal terhubung ke Midtrans: Could not resolve host: api.sandbox.midtrans.com', 0, 3, '2026-12-09 09:25:18', '2026-12-10 09:25:18', '2026-12-09 09:25:18'),
(9, 16, 'qris', 'midtrans', 'sandbox', 'RL-16-261209092527-0134', 'dd80362e-b1eb-4201-84b1-838a50325e94', NULL, NULL, NULL, '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405900005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209022528EMEsbKBf6BID0703A0163040605', 90000, 'menunggu', NULL, 0, 3, '2026-12-09 09:25:27', '2026-12-10 09:25:28', NULL),
(10, 10, 'qris', 'midtrans', 'sandbox', 'RL-10-261209093213-28B6', 'e2d30a6b-d960-4948-9d20-5ac136290267', NULL, NULL, NULL, '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405300005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209023213wsFbWPK4PhID0703A0163042BC1', 30000, 'menunggu', NULL, 0, 3, '2026-12-09 09:32:13', '2026-12-10 09:32:13', NULL),
(11, 9, 'qris', 'midtrans', 'sandbox', 'RL-9-261209093940-908B', 'cfea6b77-4ce9-4b14-b580-3b48ca45d509', NULL, NULL, NULL, '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405150005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209023940S8v7EbHibPID0703A016304CD4E', 15000, 'berhasil', NULL, 0, 3, '2026-12-09 09:39:40', '2026-12-10 09:39:40', '2026-12-09 09:48:42'),
(12, 8, 'qris', 'midtrans', 'sandbox', 'RL-8-261209095054-0B7D', 'aa2bfada-b7a5-4eb3-96d2-c402aa925cc3', NULL, NULL, NULL, '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405150005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261209025055fWTo5Loil2ID0703A016304758A', 15000, 'berhasil', NULL, 0, 3, '2026-12-09 09:50:54', '2026-12-10 09:50:55', '2026-12-09 09:51:12'),
(13, 5, 'qris', 'simulasi', 'simulasi', 'RL-5-261217182216-9E88', 'SIM-7C46A5CB9EA2', NULL, NULL, NULL, '00020101021226660014ID.CO.QRIS.WWW01189360000000000000000215ID20261084920190303UMI51440014ID.CO.QRIS.WWW0215ID20261084920190303UMI5204721153033605405150005802ID5914REGARS LAUNDRY6005MEDAN62380122RL-5-261217182216-9E880708SIMULASI63041462', 15000, 'dibatalkan', 'Dibatalkan pelanggan untuk berganti metode pembayaran.', 0, 3, '2026-12-17 18:22:16', '2026-12-18 18:22:16', '2026-12-17 18:24:15'),
(14, 5, 'qris', 'simulasi', 'simulasi', 'RL-5-261217183713-8895', 'SIM-924EC8144534', NULL, NULL, NULL, '00020101021226660014ID.CO.QRIS.WWW01189360000000000000000215ID20261084920190303UMI51440014ID.CO.QRIS.WWW0215ID20261084920190303UMI5204721153033605405150005802ID5914REGARS LAUNDRY6005MEDAN62380122RL-5-261217183713-88950708SIMULASI6304F615', 15000, 'menunggu', NULL, 0, 3, '2026-12-17 18:37:13', '2026-12-18 18:37:13', NULL),
(15, 20, 'transfer', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 82000, 'ditolak', 'bukti pembayaran ga valid', 0, 9, '2026-12-20 00:20:54', NULL, '2026-12-20 00:23:26'),
(16, 20, 'qris', 'simulasi', 'simulasi', 'RL-20-261220002629-989A', 'SIM-BE5673D36F25', NULL, NULL, NULL, '00020101021226660014ID.CO.QRIS.WWW01189360000000000000000215ID20261084920190303UMI51440014ID.CO.QRIS.WWW0215ID20261084920190303UMI5204721153033605405820005802ID5914REGARS LAUNDRY6005MEDAN62390123RL-20-261220002629-989A0708SIMULASI6304715E', 82000, 'dibatalkan', 'Dibatalkan pelanggan untuk berganti metode pembayaran.', 0, 9, '2026-12-20 00:26:29', '2026-12-21 00:26:29', '2026-12-20 00:26:40'),
(17, 20, 'transfer', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 82000, 'berhasil', 'Diverifikasi admin.', 0, 9, '2026-12-20 00:27:11', NULL, '2026-12-20 00:29:29'),
(18, 19, 'qris', 'simulasi', 'simulasi', 'RL-19-261220005302-5C80', 'SIM-EDB236373629', NULL, NULL, NULL, '00020101021226660014ID.CO.QRIS.WWW01189360000000000000000215ID20261084920190303UMI51440014ID.CO.QRIS.WWW0215ID20261084920190303UMI5204721153033605405820005802ID5914REGARS LAUNDRY6005MEDAN62390123RL-19-261220005302-5C800708SIMULASI6304C790', 82000, 'dibatalkan', 'Transaksi simulasi ditutup otomatis karena Midtrans sudah aktif. Silakan buat pembayaran baru.', 0, 9, '2026-12-20 00:53:02', '2026-12-21 00:53:02', '2026-12-20 10:54:56'),
(19, 19, 'qris', 'simulasi', 'simulasi', 'RL-19-261220105548-43F2', 'SIM-A7E12F5BC980', NULL, NULL, NULL, '00020101021226660014ID.CO.QRIS.WWW01189360000000000000000215ID20261084920190303UMI51440014ID.CO.QRIS.WWW0215ID20261084920190303UMI5204721153033605405820005802ID5914REGARS LAUNDRY6005MEDAN62390123RL-19-261220105548-43F20708SIMULASI6304E932', 82000, 'dibatalkan', 'Dibatalkan pelanggan untuk berganti metode pembayaran.', 0, 9, '2026-12-20 10:55:48', '2026-12-21 10:55:48', '2026-12-20 11:01:51'),
(20, 19, 'qris', 'midtrans', 'sandbox', 'RL-19-261220111903-DE6A', 'd7e29311-61b4-4226-9cbe-0590d847bebf', NULL, NULL, NULL, '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405820005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261220041904NBQ6gOlHOUID0703A0163043393', 82000, 'berhasil', NULL, 0, 9, '2026-12-20 11:19:03', '2026-12-21 11:19:04', '2026-12-20 11:19:17'),
(21, 26, 'qris', 'midtrans', 'sandbox', 'RL-26-261220112116-D206', '3b8457f8-8c77-43e3-98ed-2a8fefed2d03', NULL, NULL, NULL, '00020101021226620014COM.GO-JEK.WWW011993600914338148746590210M3814874650303UKE51440014ID.CO.QRIS.WWW0215AID8673318221970303UKE5204799853033605405900005802ID5919warung ummu azzahra6008SEMARANG61055025262395028A120261220042117tktoTiFRwjID0703A01630472C6', 90000, 'berhasil', NULL, 0, 9, '2026-12-20 11:21:16', '2026-12-21 11:21:17', '2026-12-20 11:22:37');

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int UNSIGNED NOT NULL,
  `kode_pesanan` varchar(80) NOT NULL,
  `id_pelanggan` int UNSIGNED NOT NULL,
  `id_admin` int UNSIGNED DEFAULT NULL,
  `id_layanan` int UNSIGNED NOT NULL,
  `id_voucher` int UNSIGNED DEFAULT NULL,
  `kanal_pesanan` enum('online','langsung') NOT NULL,
  `tanggal_pesan` varchar(32) NOT NULL,
  `tanggal_selesai` varchar(32) DEFAULT NULL,
  `jenis_pengantaran` enum('antar_sendiri','antar_jemput') NOT NULL,
  `alamat_jemput` varchar(300) DEFAULT NULL,
  `jarak_km` decimal(6,3) DEFAULT NULL,
  `berat_kg` decimal(6,3) DEFAULT NULL,
  `jumlah_tabung` int UNSIGNED DEFAULT NULL,
  `catatan_pemeriksaan` text,
  `harga_dasar` int UNSIGNED DEFAULT NULL,
  `biaya_kelebihan_berat` int UNSIGNED NOT NULL DEFAULT '0',
  `subtotal` int UNSIGNED DEFAULT NULL,
  `diskon` int UNSIGNED NOT NULL DEFAULT '0',
  `total_biaya` int UNSIGNED DEFAULT NULL,
  `status_pesanan` enum('Menunggu','Diterima','Ditimbang','Dicuci','Dikeringkan','Disetrika','Packing','Selesai','Diambil','Dibatalkan') NOT NULL DEFAULT 'Menunggu',
  `persetujuan_layanan_at` varchar(32) DEFAULT NULL,
  `catatan_persetujuan` varchar(600) DEFAULT NULL,
  `loyalitas_dihitung_at` varchar(32) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `kode_pesanan`, `id_pelanggan`, `id_admin`, `id_layanan`, `id_voucher`, `kanal_pesanan`, `tanggal_pesan`, `tanggal_selesai`, `jenis_pengantaran`, `alamat_jemput`, `jarak_km`, `berat_kg`, `jumlah_tabung`, `catatan_pemeriksaan`, `harga_dasar`, `biaya_kelebihan_berat`, `subtotal`, `diskon`, `total_biaya`, `status_pesanan`, `persetujuan_layanan_at`, `catatan_persetujuan`, `loyalitas_dihitung_at`) VALUES
(1, 'REQ-2026-765727365', 2, 2, 2, NULL, 'online', '2026-11-24T16:27:37.273Z', '2026-12-01 18:03:20', 'antar_jemput', 'das', 0.500, 7.000, NULL, '', 20000, 0, 50000, 0, 50000, 'Dibatalkan', NULL, NULL, '2026-12-01 18:03:20'),
(2, 'REQ-2026-01FF1486', 3, 2, 2, NULL, 'online', '2026-11-25T00:11:32Z', '2026-12-09 08:58:19', 'antar_sendiri', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, 'Selesai', NULL, NULL, '2026-12-09 08:58:19'),
(3, 'REQ-2026-4083C9DA', 1, 2, 3, NULL, 'online', '2026-12-01 21:52:26', '2026-12-09 08:58:01', 'antar_sendiri', NULL, NULL, 7.000, 1, 'Baik', 45000, 0, 45000, 0, 45000, 'Diambil', NULL, NULL, '2026-12-09 08:58:01'),
(4, 'REQ-2026-963AFDCF', 1, 2, 4, NULL, 'online', '2026-12-07 21:36:00', '2026-12-09 08:52:26', 'antar_jemput', 'Merdeka, Medan Baru, Kota Medan, Sumatera Utara, 20154, Indonesia', 0.290, 7.200, 1, 'Baik', 20000, 4000, 24000, 0, 24000, 'Diambil', NULL, NULL, '2026-12-09 08:52:26'),
(5, 'REQ-2026-D28772D7', 1, 2, 1, NULL, 'online', '2026-12-09 08:56:03', '2026-12-09 08:59:05', 'antar_jemput', 'Universitas Sumatera Utara, Jalan Tri Dharma, Padang Bulan, Medan Baru, Kota Medan, Sumatera Utara, 20155, Indonesia', 0.510, 7.000, 1, 'Baik', 15000, 0, 15000, 0, 15000, 'Selesai', NULL, NULL, '2026-12-09 08:59:05'),
(6, 'REQ-2026-E3431F31', 1, 2, 1, NULL, 'online', '2026-12-09 08:56:21', '2026-12-09 08:59:02', 'antar_jemput', 'Universitas Sumatera Utara, Jalan Tri Dharma, Padang Bulan, Medan Baru, Kota Medan, Sumatera Utara, 20155, Indonesia', 0.510, 10.000, 2, 'Baik', 15000, 0, 30000, 0, 30000, 'Selesai', NULL, NULL, '2026-12-09 08:59:02'),
(7, 'REQ-2026-8B2C2D74', 1, 2, 1, NULL, 'online', '2026-12-09 08:56:36', '2026-12-09 08:58:40', 'antar_jemput', 'Universitas Sumatera Utara, Sumber, Padang Bulan, Medan Baru, Kota Medan, Sumatera Utara, 20155, Indonesia', 0.520, 7.000, 1, 'Baik', 15000, 0, 15000, 0, 15000, 'Selesai', NULL, NULL, '2026-12-09 08:58:40'),
(8, 'REQ-2026-E73D07A2', 1, 2, 1, NULL, 'online', '2026-12-09 08:56:47', '2026-12-09 08:58:58', 'antar_jemput', 'Universitas Sumatera Utara, Sumber, Padang Bulan, Medan Baru, Kota Medan, Sumatera Utara, 20155, Indonesia', 0.520, 7.000, 1, 'Baik', 15000, 0, 15000, 0, 15000, 'Selesai', NULL, NULL, '2026-12-09 08:58:58'),
(9, 'REQ-2026-095A285D', 1, 2, 1, NULL, 'online', '2026-12-09 08:59:50', '2026-12-09 09:02:54', 'antar_sendiri', NULL, NULL, 7.000, 1, 'Baik', 15000, 0, 15000, 0, 15000, 'Selesai', NULL, NULL, '2026-12-09 09:02:54'),
(10, 'REQ-2026-5B5C256E', 1, 2, 1, NULL, 'online', '2026-12-09 08:59:57', '2026-12-09 09:02:52', 'antar_sendiri', NULL, NULL, 8.000, 2, 'Baik', 15000, 0, 30000, 0, 30000, 'Selesai', NULL, NULL, '2026-12-09 09:02:52'),
(11, 'REQ-2026-B9287FA4', 1, 2, 1, NULL, 'online', '2026-12-09 09:00:03', '2026-12-09 09:02:51', 'antar_sendiri', NULL, NULL, 8.000, 2, 'Baik', 15000, 0, 30000, 0, 30000, 'Selesai', NULL, NULL, '2026-12-09 09:02:51'),
(12, 'REQ-2026-C94729F3', 1, 2, 3, NULL, 'online', '2026-12-09 09:00:08', '2026-12-09 09:02:49', 'antar_sendiri', NULL, NULL, 8.000, 2, 'Baik', 45000, 0, 90000, 0, 90000, 'Selesai', NULL, NULL, '2026-12-09 09:02:49'),
(13, 'REQ-2026-307B428F', 5, 2, 1, NULL, 'langsung', '2026-12-09 09:06:26', NULL, 'antar_sendiri', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, 'Diterima', NULL, NULL, NULL),
(14, 'REQ-2026-F484D0CE', 1, 2, 3, 1, 'online', '2026-12-09 09:15:37', NULL, 'antar_sendiri', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, 'Diterima', NULL, NULL, NULL),
(15, 'REQ-2026-9D9F659F', 1, 2, 3, NULL, 'online', '2026-12-09 09:15:52', NULL, 'antar_sendiri', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, 'Diterima', NULL, NULL, NULL),
(16, 'REQ-2026-7405E050', 1, 2, 3, NULL, 'online', '2026-12-09 09:24:54', NULL, 'antar_sendiri', NULL, NULL, 8.850, 2, 'Baik', 45000, 0, 90000, 0, 90000, 'Ditimbang', NULL, NULL, NULL),
(17, 'REQ-2026-B965E803', 7, NULL, 1, NULL, 'online', '2026-12-19 23:36:25', NULL, 'antar_jemput', 'Merdeka, Medan Baru, Kota Medan, Sumatera Utara, 20154, Indonesia', 0.290, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, 'Menunggu', NULL, NULL, NULL),
(18, 'REQ-2026-5AACB304', 7, NULL, 3, NULL, 'online', '2026-12-19 23:37:10', NULL, 'antar_sendiri', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, 'Menunggu', NULL, NULL, NULL),
(19, 'REQ-2026-83C97083', 7, 2, 3, NULL, 'online', '2026-12-19 23:38:55', NULL, 'antar_sendiri', NULL, NULL, 7.000, 1, 'Baik', 45000, 0, 82000, 0, 82000, 'Ditimbang', NULL, NULL, NULL),
(20, 'REQ-2026-0E4F3E03', 7, 2, 3, NULL, 'online', '2026-12-19 23:54:23', '2026-12-20 00:14:51', 'antar_sendiri', NULL, NULL, 7.000, 1, 'Baik', 45000, 0, 82000, 0, 82000, 'Selesai', NULL, NULL, '2026-12-20 00:14:51'),
(21, 'REQ-2026-200E7687', 7, 2, 3, NULL, 'langsung', '2026-12-19 00:00:09', NULL, 'antar_sendiri', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, 'Diterima', NULL, NULL, NULL),
(22, 'REQ-2026-F3BA1616', 7, NULL, 2, NULL, 'online', '2026-12-20 11:19:53', NULL, 'antar_sendiri', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, 'Menunggu', NULL, NULL, NULL),
(23, 'REQ-2026-33B97E2F', 7, NULL, 3, NULL, 'online', '2026-12-20 11:19:59', NULL, 'antar_sendiri', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, 'Menunggu', NULL, NULL, NULL),
(24, 'REQ-2026-695F7E53', 7, NULL, 3, NULL, 'online', '2026-12-20 11:20:13', NULL, 'antar_sendiri', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, 'Menunggu', NULL, NULL, NULL),
(25, 'REQ-2026-95C6DC8D', 7, 2, 3, NULL, 'online', '2026-12-20 11:20:19', NULL, 'antar_sendiri', NULL, NULL, 8.010, 2, 'Baik', 45000, 0, 90000, 0, 90000, 'Ditimbang', NULL, NULL, NULL),
(26, 'REQ-2026-73D507C3', 7, 2, 3, NULL, 'online', '2026-12-20 11:20:26', NULL, 'antar_sendiri', NULL, NULL, 8.000, 2, 'Baik', 45000, 0, 90000, 0, 90000, 'Ditimbang', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `reset_password`
--

CREATE TABLE `reset_password` (
  `id_reset` int UNSIGNED NOT NULL,
  `id_user` int UNSIGNED NOT NULL,
  `kode_hash` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `dibuat_at` varchar(32) COLLATE utf8mb4_general_ci NOT NULL,
  `kedaluwarsa_at` varchar(32) COLLATE utf8mb4_general_ci NOT NULL,
  `percobaan` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `dipakai_at` varchar(32) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int UNSIGNED NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(160) COLLATE utf8mb4_general_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `no_hp` varchar(24) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `alamat` varchar(300) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `role` enum('owner','admin','pelanggan') COLLATE utf8mb4_general_ci NOT NULL,
  `status_akun` enum('aktif','nonaktif') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'aktif',
  `wajib_ganti_password` tinyint(1) NOT NULL DEFAULT '0',
  `password_sementara_enc` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `dibuat_oleh` int UNSIGNED DEFAULT NULL,
  `dinonaktifkan_at` varchar(32) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` varchar(32) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `email`, `password_hash`, `no_hp`, `alamat`, `role`, `status_akun`, `wajib_ganti_password`, `password_sementara_enc`, `dibuat_oleh`, `dinonaktifkan_at`, `created_at`) VALUES
(1, 'Owner Demo', 'owner@regar.test', '$2y$10$P0SJgh0rgRYRUxvMxX3uxeNbyczZry6tGb5KprUJcTd8Z7CAGxTEy', NULL, NULL, 'owner', 'aktif', 0, NULL, NULL, NULL, '2026-11-24T16:15:53.230Z'),
(2, 'Admin Demo', 'admin@regar.test', '$2y$10$572Ovw5B9UIETTeJYT5hF.zvpiWga3wvxuhxSiIkcYAjkFqSK0Ewm', NULL, NULL, 'admin', 'aktif', 0, NULL, NULL, NULL, '2026-11-24T16:15:53.294Z'),
(3, 'Nur Liza Demo', 'pelanggan@regar.test', '$2y$10$GYZ65X8rhlXOPtHxXKlf1uHIeX8W1WUMvD/87Djmr7.A.rLbS6SJ6', NULL, NULL, 'pelanggan', 'aktif', 0, NULL, NULL, NULL, '2026-11-24T16:15:53.357Z'),
(4, 'saasd', 'assaas@dfs.com', '71cacddf48c8e96d7c9a01324c198a91:bef8e830e06b3c5318c1ab806ec530379fc00cbab09f0e81276fae80682f0890b3bd0eb6df17089c1a14e9289d9f27a5cbd5cf179cce9200a41490b49cc09bb1', '12321321321321', 'das', 'pelanggan', 'aktif', 0, NULL, NULL, NULL, '2026-11-24T16:27:18.752Z'),
(5, 'ALIF ADITYA', 'lip213767@gmail.com', '$2y$10$th0VsTrWV81TyfQ/dfH2DuXMezpAq9kAlu6xb.E2hNyc/SjTOF2q.', '08128398219832', 'Jl bunga cempaka', 'pelanggan', 'aktif', 0, NULL, NULL, NULL, '2026-11-25T00:11:06Z'),
(6, 'Liza Azmi', 'zazaazmii14@gmail.com', '$2y$10$hCbXNRTUOPOfWcUYEqOlCe9Jc6AR9UIU1Ydo.YudGduQ.uNL7st4G', '085824794533', 'Medan', 'pelanggan', 'aktif', 1, NULL, 2, NULL, '2026-12-09 08:44:20'),
(7, 'Najmi', 'ami@gmail.com', '$2y$10$NCQ5GauUhSXw5myDgGAd0erwImAcWU4q5.9/LEY/1.RLBD4xc//RG', '08122345567', 'medan', 'pelanggan', 'aktif', 1, 'Tv0EhXLXCz3kBKqHVstR5xwOCxoz/6LxTC2njCyvQFQ+1yYoxlXd', 2, NULL, '2026-12-09 09:05:17'),
(8, 'Salwa', 'jvfloyen@gmail.com', '$2y$10$./M4JU6UGrDRNcsdavrcFOMzGl50fLIl.t3ZX5GWaTswlBplyXaXG', '08345678488778', NULL, 'pelanggan', 'aktif', 0, NULL, NULL, NULL, '2026-12-09 09:17:46'),
(9, 'Bunga Alya', 'bunga@gmail.com', '$2y$10$hXtUisDyPtHQBKL2nMDpLe7yaHKrWEIs6FOqJvT94mE698QJm2ieC', '081234567789', 'Jl. pembangunan', 'pelanggan', 'aktif', 0, NULL, NULL, NULL, '2026-12-19 23:31:12');

-- --------------------------------------------------------

--
-- Table structure for table `voucher`
--

CREATE TABLE `voucher` (
  `id_voucher` int UNSIGNED NOT NULL,
  `id_pelanggan` int UNSIGNED NOT NULL,
  `kode_voucher` varchar(80) COLLATE utf8mb4_general_ci NOT NULL,
  `jenis_voucher` enum('cuci_gratis') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'cuci_gratis',
  `status_voucher` enum('tersedia','digunakan','kedaluwarsa') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'tersedia',
  `tanggal_terbit` varchar(32) COLLATE utf8mb4_general_ci NOT NULL,
  `tanggal_digunakan` varchar(32) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `voucher`
--

INSERT INTO `voucher` (`id_voucher`, `id_pelanggan`, `kode_voucher`, `jenis_voucher`, `status_voucher`, `tanggal_terbit`, `tanggal_digunakan`) VALUES
(1, 1, 'GRATIS-F10EAB', 'cuci_gratis', 'digunakan', '2026-12-09 09:02:54', '2026-12-09 09:15:37');

-- --------------------------------------------------------

--
-- Structure for view `laporan_bulanan`
--
DROP TABLE IF EXISTS `laporan_bulanan`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `laporan_bulanan`  AS SELECT substr(`pembayaran`.`tanggal_bayar`,1,7) AS `bulan`, count(0) AS `jumlah_transaksi`, sum(`pembayaran`.`jumlah_bayar`) AS `total_pendapatan` FROM `pembayaran` WHERE ((`pembayaran`.`status_pembayaran` = 'terverifikasi') AND (`pembayaran`.`tanggal_bayar` is not null) AND (`pembayaran`.`uji` = 0)) GROUP BY substr(`pembayaran`.`tanggal_bayar`,1,7) ;

-- --------------------------------------------------------

--
-- Structure for view `laporan_harian`
--
DROP TABLE IF EXISTS `laporan_harian`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `laporan_harian`  AS SELECT substr(`pembayaran`.`tanggal_bayar`,1,10) AS `tanggal`, count(0) AS `jumlah_transaksi`, sum(`pembayaran`.`jumlah_bayar`) AS `total_pendapatan` FROM `pembayaran` WHERE ((`pembayaran`.`status_pembayaran` = 'terverifikasi') AND (`pembayaran`.`tanggal_bayar` is not null) AND (`pembayaran`.`uji` = 0)) GROUP BY substr(`pembayaran`.`tanggal_bayar`,1,10) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `biaya_tambahan`
--
ALTER TABLE `biaya_tambahan`
  ADD PRIMARY KEY (`id_biaya`),
  ADD UNIQUE KEY `uq_biaya_nama` (`nama_biaya`);

--
-- Indexes for table `detail_biaya`
--
ALTER TABLE `detail_biaya`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_detail_pesanan_biaya` (`id_pesanan`,`id_biaya`),
  ADD KEY `idx_detail_biaya` (`id_biaya`);

--
-- Indexes for table `keluhan`
--
ALTER TABLE `keluhan`
  ADD PRIMARY KEY (`id_keluhan`),
  ADD KEY `idx_keluhan_pelanggan` (`id_pelanggan`),
  ADD KEY `idx_keluhan_pesanan_pelanggan` (`id_pesanan`,`id_pelanggan`);

--
-- Indexes for table `layanan`
--
ALTER TABLE `layanan`
  ADD PRIMARY KEY (`id_layanan`),
  ADD UNIQUE KEY `uq_layanan_jenis_kategori` (`jenis_layanan`,`kategori`);

--
-- Indexes for table `log_gateway`
--
ALTER TABLE `log_gateway`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_log_order` (`gateway_order_id`);

--
-- Indexes for table `loyalitas_pelanggan`
--
ALTER TABLE `loyalitas_pelanggan`
  ADD PRIMARY KEY (`id_loyalitas`),
  ADD UNIQUE KEY `uq_loyalitas_pelanggan` (`id_pelanggan`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `idx_notifikasi_pelanggan` (`id_pelanggan`,`tanggal_kirim`),
  ADD KEY `idx_notifikasi_pesanan_pelanggan` (`id_pesanan`,`id_pelanggan`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`),
  ADD UNIQUE KEY `uq_pelanggan_user` (`id_user`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD UNIQUE KEY `uq_pembayaran_pesanan` (`id_pesanan`),
  ADD UNIQUE KEY `uq_pembayaran_gateway_order` (`gateway_order_id`),
  ADD UNIQUE KEY `uq_pembayaran_gateway_trx` (`gateway_transaksi_id`),
  ADD KEY `idx_pembayaran_tanggal` (`tanggal_bayar`);

--
-- Indexes for table `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD PRIMARY KEY (`kunci`);

--
-- Indexes for table `percobaan_pembayaran`
--
ALTER TABLE `percobaan_pembayaran`
  ADD PRIMARY KEY (`id_percobaan`),
  ADD UNIQUE KEY `uq_percobaan_order` (`gateway_order_id`),
  ADD UNIQUE KEY `uq_percobaan_aktif` (`kunci_aktif`),
  ADD KEY `idx_percobaan_pesanan` (`id_pesanan`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD UNIQUE KEY `uq_pesanan_kode` (`kode_pesanan`),
  ADD UNIQUE KEY `uq_pesanan_pelanggan` (`id_pesanan`,`id_pelanggan`),
  ADD UNIQUE KEY `uq_pesanan_voucher` (`id_voucher`),
  ADD KEY `idx_pesanan_pelanggan` (`id_pelanggan`,`tanggal_pesan`),
  ADD KEY `idx_pesanan_admin` (`id_admin`),
  ADD KEY `idx_pesanan_layanan` (`id_layanan`),
  ADD KEY `idx_pesanan_voucher_pelanggan` (`id_voucher`,`id_pelanggan`),
  ADD KEY `idx_pesanan_status` (`status_pesanan`);

--
-- Indexes for table `reset_password`
--
ALTER TABLE `reset_password`
  ADD PRIMARY KEY (`id_reset`),
  ADD KEY `idx_reset_user` (`id_user`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- Indexes for table `voucher`
--
ALTER TABLE `voucher`
  ADD PRIMARY KEY (`id_voucher`),
  ADD UNIQUE KEY `uq_voucher_kode` (`kode_voucher`),
  ADD UNIQUE KEY `uq_voucher_customer` (`id_voucher`,`id_pelanggan`),
  ADD KEY `idx_voucher_pelanggan` (`id_pelanggan`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `biaya_tambahan`
--
ALTER TABLE `biaya_tambahan`
  MODIFY `id_biaya` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `detail_biaya`
--
ALTER TABLE `detail_biaya`
  MODIFY `id_detail` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `keluhan`
--
ALTER TABLE `keluhan`
  MODIFY `id_keluhan` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `layanan`
--
ALTER TABLE `layanan`
  MODIFY `id_layanan` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `log_gateway`
--
ALTER TABLE `log_gateway`
  MODIFY `id_log` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=161;

--
-- AUTO_INCREMENT for table `loyalitas_pelanggan`
--
ALTER TABLE `loyalitas_pelanggan`
  MODIFY `id_loyalitas` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=134;

--
-- AUTO_INCREMENT for table `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id_pelanggan` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `percobaan_pembayaran`
--
ALTER TABLE `percobaan_pembayaran`
  MODIFY `id_percobaan` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `reset_password`
--
ALTER TABLE `reset_password`
  MODIFY `id_reset` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `voucher`
--
ALTER TABLE `voucher`
  MODIFY `id_voucher` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_biaya`
--
ALTER TABLE `detail_biaya`
  ADD CONSTRAINT `fk_detail_biaya` FOREIGN KEY (`id_biaya`) REFERENCES `biaya_tambahan` (`id_biaya`),
  ADD CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`);

--
-- Constraints for table `keluhan`
--
ALTER TABLE `keluhan`
  ADD CONSTRAINT `fk_keluhan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`),
  ADD CONSTRAINT `fk_keluhan_pesanan_pelanggan` FOREIGN KEY (`id_pesanan`,`id_pelanggan`) REFERENCES `pesanan` (`id_pesanan`, `id_pelanggan`);

--
-- Constraints for table `loyalitas_pelanggan`
--
ALTER TABLE `loyalitas_pelanggan`
  ADD CONSTRAINT `fk_loyalitas_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`);

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `fk_notifikasi_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`),
  ADD CONSTRAINT `fk_notifikasi_pesanan_pelanggan` FOREIGN KEY (`id_pesanan`,`id_pelanggan`) REFERENCES `pesanan` (`id_pesanan`, `id_pelanggan`);

--
-- Constraints for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD CONSTRAINT `fk_pelanggan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`);

--
-- Constraints for table `percobaan_pembayaran`
--
ALTER TABLE `percobaan_pembayaran`
  ADD CONSTRAINT `fk_percobaan_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE RESTRICT;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_admin` FOREIGN KEY (`id_admin`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `fk_pesanan_layanan` FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`),
  ADD CONSTRAINT `fk_pesanan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`),
  ADD CONSTRAINT `fk_pesanan_voucher_pelanggan` FOREIGN KEY (`id_voucher`,`id_pelanggan`) REFERENCES `voucher` (`id_voucher`, `id_pelanggan`);

--
-- Constraints for table `reset_password`
--
ALTER TABLE `reset_password`
  ADD CONSTRAINT `fk_reset_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `voucher`
--
ALTER TABLE `voucher`
  ADD CONSTRAINT `fk_voucher_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
