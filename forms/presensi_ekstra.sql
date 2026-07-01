-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 24 Apr 2026 pada 09.34
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `presensi_ekstra`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_admin`
--

CREATE TABLE `tb_admin` (
  `id_admin` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tb_admin`
--

INSERT INTO `tb_admin` (`id_admin`, `nama`, `username`, `password`) VALUES
(1, 'administrator', 'admin', '$2y$10$dSRO6MDOrySZj4natzFFRuZ.T3FdxXwOSzpN1rDgX08aovCIPCAAq');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ekstrakurikuler`
--

CREATE TABLE `tb_ekstrakurikuler` (
  `id_ekstra` int(11) NOT NULL,
  `nama_ekstra` varchar(100) NOT NULL,
  `id_pembina` int(11) NOT NULL,
  `hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tb_ekstrakurikuler`
--

INSERT INTO `tb_ekstrakurikuler` (`id_ekstra`, `nama_ekstra`, `id_pembina`, `hari`, `jam_mulai`, `jam_selesai`) VALUES
(1, 'futsall', 9, 'Senin', '09:00:00', '12:00:00'),
(5, 'pmr', 6, 'Senin', '15:01:00', '16:01:00'),
(6, 'band', 8, 'Selasa', '17:09:00', '19:10:00'),
(7, 'basket', 5, 'Sabtu', '15:18:00', '17:19:00'),
(8, 'tonti', 4, 'Sabtu', '08:00:00', '10:00:00'),
(9, 'osis', 7, 'Rabu', '15:00:00', '17:14:00'),
(10, 'pramuka', 2, 'Jumat', '01:00:00', '05:00:00'),
(11, 'rohis', 10, 'Selasa', '15:24:00', '17:25:00'),
(13, 'cospala', 11, 'Sabtu', '07:00:00', '11:00:00'),
(14, 'pik-r', 12, 'Kamis', '07:00:00', '09:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_kelas`
--

CREATE TABLE `tb_kelas` (
  `id_kelas` int(11) NOT NULL,
  `jenjang` enum('10','11','12') NOT NULL,
  `jurusan` enum('AKL','MPLB','PM','PPLG') NOT NULL,
  `nama_kelas` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tb_kelas`
--

INSERT INTO `tb_kelas` (`id_kelas`, `jenjang`, `jurusan`, `nama_kelas`) VALUES
(1, '10', 'AKL', 'X AKL 1'),
(2, '11', 'PPLG', 'XI PPLG 1'),
(3, '12', 'MPLB', 'XII MPLB 1'),
(5, '10', 'AKL', 'X AKL 2'),
(6, '12', 'PPLG', 'XII PPLG 2'),
(7, '10', 'AKL', 'X AKL 3'),
(8, '12', 'PPLG', 'XII PPLG 1'),
(9, '12', 'PPLG', 'XII PPLG 3'),
(10, '10', 'MPLB', 'X MPLB 2'),
(11, '10', 'MPLB', 'X MPLB 1'),
(12, '10', 'MPLB', 'X MPLB 3');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pembina`
--

CREATE TABLE `tb_pembina` (
  `id_pembina` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tb_pembina`
--

INSERT INTO `tb_pembina` (`id_pembina`, `nama`, `username`, `password`) VALUES
(2, 'bagus', 'bagus', '$2y$10$i5O4whFNrPeKe62TbhK2tOY0lz5Ne4KDnboJv66TQfai.pheeFXGC'),
(4, 'ining', 'ining', '$2y$10$MLeYKYsCrXuSa2duZYZ3teNxd4Pmv..mkjIEuNWsVc1x3mw6zrB.G'),
(5, 'sri', 'sri', '$2y$10$qN4I5dGpqu1Ny9ZpWiSm7.sWKwUDDp0k28xymUjy16TEoELojaZy6'),
(6, 'winda', 'winda', '$2y$10$rbBpc0LPmTIEV1bm5VJMxOAksNGiE28MevjaABMUVCLneXxG8ELc6'),
(7, 'arif', 'arif', '$2y$10$.1CBEv8wcGKiu6uQmZNmp.MFhevjrTiCbZpHA3jkW7WfskNYQobjC'),
(8, 'daniel', 'daniel', '$2y$10$ah6hJ70vkItvv3BAeW/BXOp9pZeUrpv32mvcegf3jzvR3lYeMg.P.'),
(9, 'yunus', 'yunus', '$2y$10$ECTe/hTnvdk3SHzCLycOje0XXhigtEg9WILP5gbHd3xAPGiNAgw3K'),
(10, 'akrom', 'akrom', '$2y$10$HmPsCshSBKUEThSAKOrv1OQPY5A8g56L0A2LxA0/EDyE18WgcCtRK'),
(11, 'mun', 'mun', '$2y$10$ypFVUj3BEAS5HDkEAy90fuBg8UbvI0wiie08bRdHb37cMwLr9ruma'),
(12, 'nduk', 'nduk', '$2y$10$g7Mr4qTiY/2DOnv5pS5/D.bBzR.oGSRiLyKc73yLhRZ8/dhihcFwu');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_peserta_ekstra`
--

CREATE TABLE `tb_peserta_ekstra` (
  `nis` varchar(20) NOT NULL,
  `id_ekstra` int(11) NOT NULL,
  `tgl_daftar` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tb_peserta_ekstra`
--

INSERT INTO `tb_peserta_ekstra` (`nis`, `id_ekstra`, `tgl_daftar`) VALUES
('17335', 1, '2025-09-11'),
('17335', 5, '2025-09-04'),
('17336', 1, '2025-09-11'),
('17337', 1, '2025-09-11'),
('17338', 1, '2025-09-11'),
('17338', 6, '2025-09-18'),
('17338', 7, '2025-09-11'),
('17338', 9, '2025-09-18'),
('17339', 1, '2025-09-11'),
('17340', 1, '2025-09-11'),
('17990', 1, '2025-09-11');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_presensi`
--

CREATE TABLE `tb_presensi` (
  `id_presensi` int(11) NOT NULL,
  `id_ekstra` int(11) NOT NULL,
  `nis` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `status` enum('H','I','S','A') NOT NULL,
  `catatan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tb_presensi`
--

INSERT INTO `tb_presensi` (`id_presensi`, `id_ekstra`, `nis`, `tanggal`, `status`, `catatan`) VALUES
(187, 1, '17335', '2025-09-29', 'H', 'hadir'),
(188, 1, '17336', '2025-09-29', 'H', 'bagus'),
(189, 1, '17337', '2025-09-29', 'H', 'keren'),
(190, 1, '17338', '2025-09-29', 'H', 'SIP'),
(191, 1, '17339', '2025-09-29', 'S', 'MATI'),
(192, 1, '17340', '2025-09-29', 'I', 'pergi');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_siswa`
--

CREATE TABLE `tb_siswa` (
  `nis` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `jk` enum('L','P') NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `password` varchar(100) NOT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tb_siswa`
--

INSERT INTO `tb_siswa` (`nis`, `nama`, `jk`, `id_kelas`, `password`, `status`) VALUES
('17335', 'AULIA RAHMAWATI', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17336', 'AUREL GRISKA PUTRIA ERGA', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17337', 'DENNYSON HOSPERS', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17338', 'FADLAN ELRIZKY', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17339', 'FAHRI RIZKI RAMADHAN', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17340', 'FIDELA DAMA EKSANI', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17341', 'GWEN JINGGA STEFANI', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17342', 'HARIS SETIADI', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17343', 'HENDY PRASETIAWAN', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17344', 'HERLA BENAREAL ADNANTO', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17345', 'ILHAM UWAIS MAHNUGRA', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17346', 'JANNATAN ARKAN RAHMAWAN', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17347', 'KHOIRUL MUVII', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17348', 'KRISNA KURNIAWAN', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17349', 'MALA LAILATUL ARIFAH', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17350', 'MUHAMMAD ARDZAN ALVARESTHA', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17351', 'MUHAMMAD ARIFIN', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17352', 'MUHAMMAD SEVA HARDIAN', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17353', 'NABILA GHAITSA ZAIVA LALITA', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17354', 'NAGITA SOFYANA LINTANG PERMATA', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17355', 'NUR AFNA HIKMA OKTAVIA', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17356', 'NURUL AISAH', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17357', 'PRASTIKA', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17358', 'PRIMA YUDA PURNAMA', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17359', 'RAYSA AZHARA PRATIWI', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17360', 'ROBBY ZIDAN A\'ROF', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17361', 'SALSABILA AYU PUSPITASARI', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17363', 'SHELLY EOUDIA SETYAWATI', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17364', 'SHERLI OKTAVIANI', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17365', 'SITI PUJI RAHAYU', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17366', 'SULTHAN MARZUQ MAZAYA', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17367', 'SYALISYU AZKA ADHAR', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17368', 'VENANT FORTUNATUS HERMAWAN PUTRA', 'L', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17370', 'ZALFA KHALISA', 'P', 6, '$2y$10$y8Imy4CfXg5z92kaAZwPqe0GRsuCba37Ajut4hfRuzubgOErNINpC', 'aktif'),
('17990', 'nur', 'L', 1, '$2y$10$xBIwROANncLnD1ZZGhT4Te5uanUvHWDdIvIll0KNv/Ec/j5CAVpwi', 'aktif'),
('90', 'ff', 'L', 11, '$2y$10$hhig0akzZCKjZONl0OfKWeZEDtORRjsiHIyQqMS4bEWE1tvZ6U99O', 'nonaktif');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `tb_admin`
--
ALTER TABLE `tb_admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `tb_ekstrakurikuler`
--
ALTER TABLE `tb_ekstrakurikuler`
  ADD PRIMARY KEY (`id_ekstra`),
  ADD KEY `id_pembina` (`id_pembina`);

--
-- Indeks untuk tabel `tb_kelas`
--
ALTER TABLE `tb_kelas`
  ADD PRIMARY KEY (`id_kelas`);

--
-- Indeks untuk tabel `tb_pembina`
--
ALTER TABLE `tb_pembina`
  ADD PRIMARY KEY (`id_pembina`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `tb_peserta_ekstra`
--
ALTER TABLE `tb_peserta_ekstra`
  ADD PRIMARY KEY (`nis`,`id_ekstra`),
  ADD KEY `id_ekstra` (`id_ekstra`);

--
-- Indeks untuk tabel `tb_presensi`
--
ALTER TABLE `tb_presensi`
  ADD PRIMARY KEY (`id_presensi`),
  ADD KEY `id_ekstra` (`id_ekstra`),
  ADD KEY `nis` (`nis`);

--
-- Indeks untuk tabel `tb_siswa`
--
ALTER TABLE `tb_siswa`
  ADD PRIMARY KEY (`nis`),
  ADD KEY `tb_siswa_ibfk_1` (`id_kelas`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `tb_admin`
--
ALTER TABLE `tb_admin`
  MODIFY `id_admin` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `tb_ekstrakurikuler`
--
ALTER TABLE `tb_ekstrakurikuler`
  MODIFY `id_ekstra` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `tb_kelas`
--
ALTER TABLE `tb_kelas`
  MODIFY `id_kelas` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `tb_pembina`
--
ALTER TABLE `tb_pembina`
  MODIFY `id_pembina` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `tb_presensi`
--
ALTER TABLE `tb_presensi`
  MODIFY `id_presensi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=193;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `tb_ekstrakurikuler`
--
ALTER TABLE `tb_ekstrakurikuler`
  ADD CONSTRAINT `tb_ekstrakurikuler_ibfk_1` FOREIGN KEY (`id_pembina`) REFERENCES `tb_pembina` (`id_pembina`);

--
-- Ketidakleluasaan untuk tabel `tb_peserta_ekstra`
--
ALTER TABLE `tb_peserta_ekstra`
  ADD CONSTRAINT `tb_peserta_ekstra_ibfk_1` FOREIGN KEY (`nis`) REFERENCES `tb_siswa` (`nis`),
  ADD CONSTRAINT `tb_peserta_ekstra_ibfk_2` FOREIGN KEY (`id_ekstra`) REFERENCES `tb_ekstrakurikuler` (`id_ekstra`);

--
-- Ketidakleluasaan untuk tabel `tb_presensi`
--
ALTER TABLE `tb_presensi`
  ADD CONSTRAINT `tb_presensi_ibfk_1` FOREIGN KEY (`id_ekstra`) REFERENCES `tb_ekstrakurikuler` (`id_ekstra`),
  ADD CONSTRAINT `tb_presensi_ibfk_2` FOREIGN KEY (`nis`) REFERENCES `tb_siswa` (`nis`);

--
-- Ketidakleluasaan untuk tabel `tb_siswa`
--
ALTER TABLE `tb_siswa`
  ADD CONSTRAINT `tb_siswa_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `tb_kelas` (`id_kelas`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
