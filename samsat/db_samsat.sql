-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 15, 2026 at 05:41 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_samsat`
--

-- --------------------------------------------------------

--
-- Table structure for table `jenis_kendaraan`
--

CREATE TABLE `jenis_kendaraan` (
  `id_jenis` int(11) NOT NULL,
  `nama_jenis` varchar(50) NOT NULL,
  `golongan` enum('R2','R4') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jenis_kendaraan`
--

INSERT INTO `jenis_kendaraan` (`id_jenis`, `nama_jenis`, `golongan`) VALUES
(1, 'Motor s.d. 110 cc', 'R2'),
(2, 'Motor 111-125 cc', 'R2'),
(3, 'Motor 126-150 cc', 'R2'),
(4, 'Motor 151-250 cc', 'R2'),
(5, 'Motor Listrik', 'R2'),
(6, 'Mobil LCGC', 'R4'),
(7, 'Mobil MPV', 'R4'),
(8, 'Mobil SUV', 'R4'),
(9, 'Mobil Sedan', 'R4'),
(10, 'Mobil Pikap', 'R4');

-- --------------------------------------------------------

--
-- Table structure for table `kendaraan`
--

CREATE TABLE `kendaraan` (
  `id_kendaraan` int(11) NOT NULL,
  `no_polisi` varchar(12) NOT NULL,
  `id_wp` int(11) NOT NULL,
  `id_jenis` int(11) NOT NULL,
  `merek` varchar(50) NOT NULL,
  `tahun_buat` smallint(6) NOT NULL CHECK (`tahun_buat` >= 1980),
  `no_rangka` varchar(17) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kendaraan`
--

INSERT INTO `kendaraan` (`id_kendaraan`, `no_polisi`, `id_wp`, `id_jenis`, `merek`, `tahun_buat`, `no_rangka`) VALUES
(1, 'L 1001 AB', 1, 1, 'Honda', 2019, 'MHKAB01CJ00000001'),
(2, 'L 1002 AB', 1, 3, 'Yamaha', 2021, 'MHKAB02CJ00000002'),
(3, 'L 1003 AB', 1, 7, 'Toyota', 2020, 'MHKAB03CJ00000003'),
(4, 'L 1004 AB', 2, 2, 'Honda', 2018, 'MHKAB04CJ00000004'),
(5, 'L 1005 AB', 2, 6, 'Daihatsu', 2022, 'MHKAB05CJ00000005'),
(6, 'L 1006 AB', 2, 8, 'Mitsubishi', 2021, 'MHKAB06CJ00000006'),
(7, 'L 1007 AB', 2, 4, 'Kawasaki', 2020, 'MHKAB07CJ00000007'),
(8, 'L 1008 AB', 3, 9, 'Honda', 2019, 'MHKAB08CJ00000008'),
(9, 'L 1009 AB', 4, 5, 'Gesits', 2023, 'MHKAB09CJ00000009'),
(10, 'L 1010 AB', 5, 10, 'Suzuki', 2017, 'MHKAB10CJ00000010'),
(11, 'L 1011 AB', 6, 1, 'Yamaha', 2020, 'MHKAB11CJ00000011'),
(12, 'L 1012 AB', 7, 7, 'Suzuki', 2022, 'MHKAB12CJ00000012'),
(13, 'L 1013 AB', 8, 2, 'Honda', 2021, 'MHKAB13CJ00000013'),
(14, 'L 1014 AB', 9, 8, 'Toyota', 2019, 'MHKAB14CJ00000014'),
(15, 'L 1015 AB', 10, 3, 'Suzuki', 2022, 'MHKAB15CJ00000015'),
(16, 'L 1016 AB', 11, 6, 'Toyota', 2023, 'MHKAB16CJ00000016'),
(18, 'L 1017 AB', 11, 5, 'Honda', 2024, 'MHKAB18CJ00000018');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int(11) NOT NULL,
  `id_penetapan` int(11) NOT NULL,
  `id_petugas` int(11) NOT NULL,
  `tanggal_bayar` date NOT NULL,
  `pokok` decimal(12,2) NOT NULL CHECK (`pokok` > 0),
  `denda` decimal(12,2) NOT NULL DEFAULT 0.00 CHECK (`denda` >= 0),
  `total_bayar` decimal(12,2) GENERATED ALWAYS AS (`pokok` + `denda`) STORED,
  `metode` enum('Tunai','Transfer','QRIS') NOT NULL DEFAULT 'Tunai',
  `no_referensi` varchar(30) DEFAULT NULL
) ;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_penetapan`, `id_petugas`, `tanggal_bayar`, `pokok`, `denda`, `metode`, `no_referensi`) VALUES
(1, 1, 1, '2025-01-10', 215000.00, 0.00, 'QRIS', 'QRS-20250110-0001'),
(3, 3, 3, '2025-02-10', 315000.00, 0.00, 'QRIS', 'REF00003'),
(4, 4, 4, '2026-02-10', 315000.00, 0.00, 'Tunai', NULL),
(5, 5, 5, '2025-03-10', 2943000.00, 0.00, 'Transfer', 'REF00005'),
(6, 6, 6, '2026-03-10', 2943000.00, 0.00, 'QRIS', 'REF00006'),
(7, 10, 7, '2025-07-10', 1943000.00, 172000.00, 'Tunai', NULL),
(8, 11, 8, '2026-05-10', 1943000.00, 0.00, 'Transfer', 'REF00008'),
(9, 12, 9, '2025-06-10', 4343000.00, 0.00, 'QRIS', 'REF00009'),
(10, 14, 10, '2025-07-10', 485000.00, 0.00, 'Tunai', NULL),
(11, 15, 1, '2026-07-10', 485000.00, 0.00, 'Transfer', 'REF00011'),
(12, 18, 2, '2025-09-10', 135000.00, 0.00, 'QRIS', 'REF00012'),
(13, 19, 3, '2026-11-10', 135000.00, 36000.00, 'Tunai', NULL),
(14, 24, 4, '2025-01-10', 215000.00, 0.00, 'Transfer', 'REF00014'),
(15, 25, 5, '2026-01-10', 215000.00, 0.00, 'QRIS', 'REF00015'),
(16, 26, 6, '2025-02-10', 2943000.00, 0.00, 'Tunai', NULL),
(17, 27, 7, '2026-02-10', 2943000.00, 0.00, 'Transfer', 'REF00017'),
(18, 28, 8, '2025-03-10', 255000.00, 0.00, 'QRIS', 'REF00018'),
(19, 29, 9, '2026-03-10', 255000.00, 0.00, 'Tunai', NULL),
(20, 32, 10, '2025-07-10', 315000.00, 43200.00, 'Transfer', 'REF00020'),
(21, 33, 1, '2026-05-10', 315000.00, 0.00, 'QRIS', 'REF00021'),
(22, 34, 2, '2025-06-10', 1943000.00, 0.00, 'Tunai', NULL),
(23, 35, 3, '2026-06-10', 1943000.00, 0.00, 'Transfer', 'REF00023'),
(26, 37, 7, '2026-12-09', 135000.00, 0.00, 'Tunai', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `penetapan_pajak`
--

CREATE TABLE `penetapan_pajak` (
  `id_penetapan` int(11) NOT NULL,
  `id_kendaraan` int(11) NOT NULL,
  `tahun_pajak` smallint(6) NOT NULL,
  `jatuh_tempo` date NOT NULL,
  `pokok_pkb` decimal(12,2) NOT NULL CHECK (`pokok_pkb` > 0),
  `pokok_swdkllj` decimal(12,2) NOT NULL CHECK (`pokok_swdkllj` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `penetapan_pajak`
--

INSERT INTO `penetapan_pajak` (`id_penetapan`, `id_kendaraan`, `tahun_pajak`, `jatuh_tempo`, `pokok_pkb`, `pokok_swdkllj`) VALUES
(1, 1, 2025, '2025-01-15', 180000.00, 35000.00),
(2, 1, 2026, '2026-01-15', 180000.00, 35000.00),
(3, 2, 2025, '2025-02-15', 280000.00, 35000.00),
(4, 2, 2026, '2026-02-15', 280000.00, 35000.00),
(5, 3, 2025, '2025-03-15', 2800000.00, 143000.00),
(6, 3, 2026, '2026-03-15', 2800000.00, 143000.00),
(7, 4, 2024, '2024-04-15', 220000.00, 35000.00),
(8, 4, 2025, '2025-04-15', 220000.00, 35000.00),
(9, 4, 2026, '2026-04-15', 220000.00, 35000.00),
(10, 5, 2025, '2025-05-15', 1800000.00, 143000.00),
(11, 5, 2026, '2026-05-15', 1800000.00, 143000.00),
(12, 6, 2025, '2025-06-15', 4200000.00, 143000.00),
(13, 6, 2026, '2026-06-15', 4200000.00, 143000.00),
(14, 7, 2025, '2025-07-15', 450000.00, 35000.00),
(15, 7, 2026, '2026-07-15', 450000.00, 35000.00),
(16, 8, 2025, '2025-08-15', 3900000.00, 143000.00),
(17, 8, 2026, '2026-08-15', 3900000.00, 143000.00),
(18, 9, 2025, '2025-09-15', 100000.00, 35000.00),
(19, 9, 2026, '2026-09-15', 100000.00, 35000.00),
(20, 10, 2023, '2023-10-15', 2100000.00, 143000.00),
(21, 10, 2024, '2024-10-15', 2100000.00, 143000.00),
(22, 10, 2025, '2025-10-15', 2100000.00, 143000.00),
(23, 10, 2026, '2026-10-15', 2100000.00, 143000.00),
(24, 11, 2025, '2025-01-15', 180000.00, 35000.00),
(25, 11, 2026, '2026-01-15', 180000.00, 35000.00),
(26, 12, 2025, '2025-02-15', 2800000.00, 143000.00),
(27, 12, 2026, '2026-02-15', 2800000.00, 143000.00),
(28, 13, 2025, '2025-03-15', 220000.00, 35000.00),
(29, 13, 2026, '2026-03-15', 220000.00, 35000.00),
(30, 14, 2025, '2025-04-15', 4200000.00, 143000.00),
(31, 14, 2026, '2026-04-15', 4200000.00, 143000.00),
(32, 15, 2025, '2025-05-15', 280000.00, 35000.00),
(33, 15, 2026, '2026-05-15', 280000.00, 35000.00),
(34, 16, 2025, '2025-06-15', 1800000.00, 143000.00),
(35, 16, 2026, '2026-06-15', 1800000.00, 143000.00),
(37, 18, 2026, '2026-12-09', 100000.00, 35000.00);

-- --------------------------------------------------------

--
-- Table structure for table `petugas`
--

CREATE TABLE `petugas` (
  `id_petugas` int(11) NOT NULL,
  `nip` varchar(18) NOT NULL,
  `nama_petugas` varchar(100) NOT NULL,
  `loket` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `petugas`
--

INSERT INTO `petugas` (`id_petugas`, `nip`, `nama_petugas`, `loket`) VALUES
(1, '199001012020010001', 'Petugas Rina', 'Loket 1'),
(2, '199001012020010002', 'Petugas Sandi', 'Loket 2'),
(3, '199001012020010003', 'Petugas Tono', 'Loket 3'),
(4, '199001012020010004', 'Petugas Umi', 'Loket 4'),
(5, '199001012020010005', 'Petugas Vina', 'Loket 1'),
(6, '199001012020010006', 'Petugas Wawan', 'Loket 2'),
(7, '199001012020010007', 'Petugas Xena', 'Loket 3'),
(8, '199001012020010008', 'Petugas Yudi', 'Loket 4'),
(9, '199001012020010009', 'Petugas Zahra', 'Loket 5'),
(10, '199001012020010010', 'Petugas Bayu', 'Loket 5');

-- --------------------------------------------------------

--
-- Table structure for table `tarif`
--

CREATE TABLE `tarif` (
  `id_tarif` int(11) NOT NULL,
  `id_jenis` int(11) NOT NULL,
  `pkb` decimal(12,2) NOT NULL CHECK (`pkb` > 0),
  `swdkllj` decimal(12,2) NOT NULL CHECK (`swdkllj` >= 0),
  `denda_swdkllj` decimal(12,2) NOT NULL CHECK (`denda_swdkllj` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tarif`
--

INSERT INTO `tarif` (`id_tarif`, `id_jenis`, `pkb`, `swdkllj`, `denda_swdkllj`) VALUES
(1, 1, 180000.00, 35000.00, 32000.00),
(2, 2, 220000.00, 35000.00, 32000.00),
(3, 3, 280000.00, 35000.00, 32000.00),
(4, 4, 450000.00, 35000.00, 32000.00),
(5, 5, 100000.00, 35000.00, 32000.00),
(6, 6, 1800000.00, 143000.00, 100000.00),
(7, 7, 2800000.00, 143000.00, 100000.00),
(8, 8, 4200000.00, 143000.00, 100000.00),
(9, 9, 3900000.00, 143000.00, 100000.00),
(10, 10, 2100000.00, 143000.00, 100000.00);

-- --------------------------------------------------------

--
-- Table structure for table `wajib_pajak`
--

CREATE TABLE `wajib_pajak` (
  `id_wp` int(11) NOT NULL,
  `nik` char(16) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `alamat` varchar(200) NOT NULL,
  `no_hp` varchar(15) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wajib_pajak`
--

INSERT INTO `wajib_pajak` (`id_wp`, `nik`, `nama`, `alamat`, `no_hp`) VALUES
(1, '3578010000000001', 'Andi Saputra', 'Jl. Ketintang Barat II No. 1, Surabaya', '081200000001'),
(2, '3578010000000002', 'Budi Santoso', 'Jl. Ciliwung No. 2, Surabaya', '081200000002'),
(3, '3578010000000003', 'Citra Lestari', 'Jl. Ketintang No. 6, Surabaya', '081200000003'),
(4, '3578010000000004', 'Dewi Anggraini', 'Jl. Pulo Wonokromo No. 4, Surabaya', '081200000004'),
(5, '3578010000000005', 'Eko Prasetyo', 'Jl. Jagir Wonokromo No. 5, Surabaya', '081200000005'),
(6, '3578010000000006', 'Fitri Handayani', 'Jl. Dewi Sartika No. 6, Surabaya', '081200000006'),
(7, '3578010000000007', 'Gilang Ramadhan', 'Jl. Jetis Seraten No. 7, Surabaya', '081200000007'),
(8, '3578010000000008', 'Hana Pertiwi', 'Jl. Gayung Kebonsari No. 8, Surabaya', '081200000008'),
(9, '3578010000000009', 'Indra Wijaya', 'Jl. Ketintang Madya No. 9, Surabaya', '081200000009'),
(10, '3578010000000010', 'Joko Susilo', 'Jl. Ahmad Yani No. 10, Surabaya', '081200000010'),
(11, '3578010000000011', 'Kartika Sari', 'Jl. Ketintang Baru No. 11, Surabaya', '081200000011'),
(13, '3578010000000012', 'Ahmad Zaki', 'Jl. Jetis Kulon No. 7, Surabya', '081200000012');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `jenis_kendaraan`
--
ALTER TABLE `jenis_kendaraan`
  ADD PRIMARY KEY (`id_jenis`),
  ADD UNIQUE KEY `nama_jenis` (`nama_jenis`);

--
-- Indexes for table `kendaraan`
--
ALTER TABLE `kendaraan`
  ADD PRIMARY KEY (`id_kendaraan`),
  ADD UNIQUE KEY `no_polisi` (`no_polisi`),
  ADD UNIQUE KEY `no_rangka` (`no_rangka`),
  ADD KEY `id_wp` (`id_wp`),
  ADD KEY `id_jenis` (`id_jenis`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD UNIQUE KEY `id_penetapan` (`id_penetapan`),
  ADD KEY `id_petugas` (`id_petugas`);

--
-- Indexes for table `penetapan_pajak`
--
ALTER TABLE `penetapan_pajak`
  ADD PRIMARY KEY (`id_penetapan`),
  ADD UNIQUE KEY `id_kendaraan` (`id_kendaraan`,`tahun_pajak`);

--
-- Indexes for table `petugas`
--
ALTER TABLE `petugas`
  ADD PRIMARY KEY (`id_petugas`),
  ADD UNIQUE KEY `nip` (`nip`);

--
-- Indexes for table `tarif`
--
ALTER TABLE `tarif`
  ADD PRIMARY KEY (`id_tarif`),
  ADD UNIQUE KEY `id_jenis` (`id_jenis`);

--
-- Indexes for table `wajib_pajak`
--
ALTER TABLE `wajib_pajak`
  ADD PRIMARY KEY (`id_wp`),
  ADD UNIQUE KEY `nik` (`nik`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `jenis_kendaraan`
--
ALTER TABLE `jenis_kendaraan`
  MODIFY `id_jenis` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `kendaraan`
--
ALTER TABLE `kendaraan`
  MODIFY `id_kendaraan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `penetapan_pajak`
--
ALTER TABLE `penetapan_pajak`
  MODIFY `id_penetapan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `petugas`
--
ALTER TABLE `petugas`
  MODIFY `id_petugas` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `tarif`
--
ALTER TABLE `tarif`
  MODIFY `id_tarif` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `wajib_pajak`
--
ALTER TABLE `wajib_pajak`
  MODIFY `id_wp` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `kendaraan`
--
ALTER TABLE `kendaraan`
  ADD CONSTRAINT `kendaraan_ibfk_1` FOREIGN KEY (`id_wp`) REFERENCES `wajib_pajak` (`id_wp`),
  ADD CONSTRAINT `kendaraan_ibfk_2` FOREIGN KEY (`id_jenis`) REFERENCES `jenis_kendaraan` (`id_jenis`);

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_penetapan`) REFERENCES `penetapan_pajak` (`id_penetapan`),
  ADD CONSTRAINT `pembayaran_ibfk_2` FOREIGN KEY (`id_petugas`) REFERENCES `petugas` (`id_petugas`);

--
-- Constraints for table `penetapan_pajak`
--
ALTER TABLE `penetapan_pajak`
  ADD CONSTRAINT `penetapan_pajak_ibfk_1` FOREIGN KEY (`id_kendaraan`) REFERENCES `kendaraan` (`id_kendaraan`);

--
-- Constraints for table `tarif`
--
ALTER TABLE `tarif`
  ADD CONSTRAINT `tarif_ibfk_1` FOREIGN KEY (`id_jenis`) REFERENCES `jenis_kendaraan` (`id_jenis`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
