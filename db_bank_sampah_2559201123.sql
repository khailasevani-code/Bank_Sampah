-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 11 Nov 2026 pada 18.35
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_bank_sampah_2559201123`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_detail_setoran_2559201123`
--

CREATE TABLE `tbl_detail_setoran_2559201123` (
  `id_detail` varchar(10) NOT NULL,
  `id_setoran` varchar(10) NOT NULL,
  `kode_sampah` varchar(10) NOT NULL,
  `berat_kg` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_detail_setoran_2559201123`
--

INSERT INTO `tbl_detail_setoran_2559201123` (`id_detail`, `id_setoran`, `kode_sampah`, `berat_kg`) VALUES
('D001', 'S001', 'JS001', 2.50),
('D002', 'S002', 'JS002', 3.00),
('D003', 'S003', 'JS003', 5.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_hadiah_2559201123`
--

CREATE TABLE `tbl_hadiah_2559201123` (
  `kode_hadiah` varchar(10) NOT NULL,
  `nama_hadiah` varchar(50) NOT NULL,
  `stok` int(11) NOT NULL,
  `poin_tukar` int(11) NOT NULL,
  `status` enum('berhasil','gagal','','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_hadiah_2559201123`
--

INSERT INTO `tbl_hadiah_2559201123` (`kode_hadiah`, `nama_hadiah`, `stok`, `poin_tukar`, `status`) VALUES
('H001', 'Buku Tulis', 20, 100, 'berhasil'),
('H002', 'Pulpen', 30, 50, 'berhasil'),
('H003', 'Tas Belanja', 10, 200, 'berhasil');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_jenis_sampah_2559201123`
--

CREATE TABLE `tbl_jenis_sampah_2559201123` (
  `kode_sampah` varchar(10) NOT NULL,
  `nama_sampah` varchar(50) NOT NULL,
  `satuan` decimal(8,2) NOT NULL,
  `poin_per_kg` decimal(10,2) NOT NULL,
  `status` enum('berhasil','gagal','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_jenis_sampah_2559201123`
--

INSERT INTO `tbl_jenis_sampah_2559201123` (`kode_sampah`, `nama_sampah`, `satuan`, `poin_per_kg`, `status`) VALUES
('JS001', 'Plastik', 1.00, 100.00, 'berhasil'),
('JS002', 'Kertas', 1.00, 80.00, 'berhasil'),
('JS003', 'Kardus', 1.00, 120.00, 'berhasil');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_nasabah_2559201123`
--

CREATE TABLE `tbl_nasabah_2559201123` (
  `id_nasabah` varchar(10) NOT NULL,
  `nama_nasabah` varchar(50) NOT NULL,
  `alamat` varchar(100) NOT NULL,
  `no_hp` varchar(12) NOT NULL,
  `tgl_daftar` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_nasabah_2559201123`
--

INSERT INTO `tbl_nasabah_2559201123` (`id_nasabah`, `nama_nasabah`, `alamat`, `no_hp`, `tgl_daftar`) VALUES
('101', 'kailla', 'kotabumi,lampung utara', '082378820129', '2026-11-11 17:00:05'),
('102', 'manda', 'kotabumi,lampung utara', '081975260318', '2026-11-11 17:00:05'),
('103', 'alifa', 'kotabumi,lampung utara', '082775109782', '2026-11-11 17:00:05');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_penukaran_2559201123`
--

CREATE TABLE `tbl_penukaran_2559201123` (
  `id_tukar` varchar(10) NOT NULL,
  `id_nasabah` varchar(10) NOT NULL,
  `id_petugas` varchar(10) NOT NULL,
  `kode_hadiah` varchar(10) NOT NULL,
  `tgl_tukar` datetime NOT NULL,
  `jumblah_tukar` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_penukaran_2559201123`
--

INSERT INTO `tbl_penukaran_2559201123` (`id_tukar`, `id_nasabah`, `id_petugas`, `kode_hadiah`, `tgl_tukar`, `jumblah_tukar`) VALUES
('T001', '101', 'P001', 'H001', '2026-11-11 13:00:00', 1),
('T002', '102', 'P002', 'H002', '2026-11-11 14:00:00', 2),
('T003', '103', 'P003', 'H003', '2026-11-11 15:00:00', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_petugas_2559201123`
--

CREATE TABLE `tbl_petugas_2559201123` (
  `id_petugas` varchar(10) NOT NULL,
  `nama_petugas` varchar(50) NOT NULL,
  `unsername` varchar(20) NOT NULL,
  `password` varchar(10) NOT NULL,
  `no_hp` varchar(13) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_petugas_2559201123`
--

INSERT INTO `tbl_petugas_2559201123` (`id_petugas`, `nama_petugas`, `unsername`, `password`, `no_hp`) VALUES
('P001', 'Andi Saputra', 'andi', 'andi123', '082123456789'),
('P002', 'Budi Santoso', 'budi', 'budi123', '081234567890'),
('P003', 'Siti Amelia', 'siti', 'siti123', '082345678901');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_setoran_2559201123`
--

CREATE TABLE `tbl_setoran_2559201123` (
  `id_setoran` varchar(10) NOT NULL,
  `id_petugas` varchar(10) NOT NULL,
  `id_nasabah` varchar(10) NOT NULL,
  `tgl_setoran` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_setoran_2559201123`
--

INSERT INTO `tbl_setoran_2559201123` (`id_setoran`, `id_petugas`, `id_nasabah`, `tgl_setoran`) VALUES
('S001', 'P001', '101', '2026-11-11 08:00:00'),
('S002', 'P002', '102', '2026-11-11 09:00:00'),
('S003', 'P003', '103', '2026-11-11 10:00:00');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `tbl_detail_setoran_2559201123`
--
ALTER TABLE `tbl_detail_setoran_2559201123`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_setoran` (`id_setoran`),
  ADD KEY `idx_kode_sampah` (`kode_sampah`);

--
-- Indeks untuk tabel `tbl_hadiah_2559201123`
--
ALTER TABLE `tbl_hadiah_2559201123`
  ADD PRIMARY KEY (`kode_hadiah`);

--
-- Indeks untuk tabel `tbl_jenis_sampah_2559201123`
--
ALTER TABLE `tbl_jenis_sampah_2559201123`
  ADD PRIMARY KEY (`kode_sampah`);

--
-- Indeks untuk tabel `tbl_nasabah_2559201123`
--
ALTER TABLE `tbl_nasabah_2559201123`
  ADD PRIMARY KEY (`id_nasabah`);

--
-- Indeks untuk tabel `tbl_penukaran_2559201123`
--
ALTER TABLE `tbl_penukaran_2559201123`
  ADD PRIMARY KEY (`id_tukar`),
  ADD KEY `id_nasabah` (`id_nasabah`),
  ADD KEY `id_petugas` (`id_petugas`),
  ADD KEY `kode_hadiah` (`kode_hadiah`);

--
-- Indeks untuk tabel `tbl_petugas_2559201123`
--
ALTER TABLE `tbl_petugas_2559201123`
  ADD PRIMARY KEY (`id_petugas`);

--
-- Indeks untuk tabel `tbl_setoran_2559201123`
--
ALTER TABLE `tbl_setoran_2559201123`
  ADD PRIMARY KEY (`id_setoran`),
  ADD KEY `id_petugas` (`id_petugas`),
  ADD KEY `id_nasabah` (`id_nasabah`);

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `tbl_detail_setoran_2559201123`
--
ALTER TABLE `tbl_detail_setoran_2559201123`
  ADD CONSTRAINT `fk_detail_jenis_sampah` FOREIGN KEY (`kode_sampah`) REFERENCES `tbl_jenis_sampah_2559201123` (`kode_sampah`) ON UPDATE CASCADE,
  ADD CONSTRAINT `tbl_detail_setoran_2559201123_ibfk_1` FOREIGN KEY (`id_setoran`) REFERENCES `tbl_setoran_2559201123` (`id_setoran`);

--
-- Ketidakleluasaan untuk tabel `tbl_penukaran_2559201123`
--
ALTER TABLE `tbl_penukaran_2559201123`
  ADD CONSTRAINT `fk_penukaran_hadiah` FOREIGN KEY (`kode_hadiah`) REFERENCES `tbl_hadiah_2559201123` (`kode_hadiah`) ON UPDATE CASCADE,
  ADD CONSTRAINT `tbl_penukaran_2559201123_ibfk_1` FOREIGN KEY (`id_nasabah`) REFERENCES `tbl_nasabah_2559201123` (`id_nasabah`),
  ADD CONSTRAINT `tbl_penukaran_2559201123_ibfk_2` FOREIGN KEY (`id_petugas`) REFERENCES `tbl_petugas_2559201123` (`id_petugas`),
  ADD CONSTRAINT `tbl_penukaran_2559201123_ibfk_3` FOREIGN KEY (`kode_hadiah`) REFERENCES `tbl_hadiah_2559201123` (`kode_hadiah`);

--
-- Ketidakleluasaan untuk tabel `tbl_setoran_2559201123`
--
ALTER TABLE `tbl_setoran_2559201123`
  ADD CONSTRAINT `tbl_setoran_2559201123_ibfk_1` FOREIGN KEY (`id_petugas`) REFERENCES `tbl_petugas_2559201123` (`id_petugas`),
  ADD CONSTRAINT `tbl_setoran_2559201123_ibfk_2` FOREIGN KEY (`id_nasabah`) REFERENCES `tbl_nasabah_2559201123` (`id_nasabah`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
