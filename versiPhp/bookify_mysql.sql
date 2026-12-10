-- Database Export: Perpustakaan SMA GLITZ (Bookify)
-- Format: MySQL / MariaDB
-- Diekspor pada: 2026-12-10 13:15:00

CREATE DATABASE IF NOT EXISTS `bookify` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bookify`;

SET FOREIGN_KEY_CHECKS = 0;
-- --------------------------------------------------------
-- Struktur tabel `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` varchar(150) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(150) DEFAULT NULL,
  `gender` varchar(150) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `password` text NOT NULL,
  `role` varchar(150) NOT NULL DEFAULT 'member',
  `status` varchar(150) NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  `photo_path` varchar(255) DEFAULT NULL,
  `nik` varchar(150) DEFAULT NULL,
  `nis` varchar(150) DEFAULT NULL,
  `kelas` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_0` (`email`),
  UNIQUE KEY `uq_users_1` (`member_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data untuk tabel `users`
INSERT INTO `users` (`id`, `member_id`, `name`, `email`, `phone`, `gender`, `address`, `password`, `role`, `status`, `created_at`, `updated_at`, `photo_path`, `nik`, `nis`, `kelas`) VALUES
('1', 'ADMIN001', 'Petugas Perpustakaan SMA GLITZ', 'admin@smaglitz.sch.id', '081234567890', 'male', 'Perpustakaan SMA GLITZ, Jl. Glitz No. 1, Semarang', '$2y$10$UUPsV.hWlApV3bRFBNeoA.b1bnUFTqjJpVPJeJnGdtgkmZGp1mZv6', 'admin', 'active', '2026-11-23 00:28:25', '2026-11-23 00:28:25', NULL, NULL, NULL, NULL),
('2', '20241001', 'Jolanda Aurelia Susanto', 'jolanda@smaglitz.sch.id', '081122334455', 'female', 'Jl. Merdeka No. 15, Semarang', '$2y$10$I26b8GjGVTV96XrYyjLdx.pijq13rVTYqOXPtXFdo38rEyB9YYsP2', 'member', 'active', '2026-11-23 00:28:25', '2026-11-23 00:28:25', NULL, '3374012345670001', '20241001', 'XII MIPA 1'),
('3', '20241002', 'Theodora Trixie Sundari', 'theodora@smaglitz.sch.id', '082233445566', 'female', 'Jl. Pahlawan No. 28, Semarang', '$2y$10$nmwpK6LK1QzLsKbpt7en7.mSJVezF4X1LWRHYUqpGUI9aZ3DkHUUW', 'member', 'active', '2026-11-23 00:28:25', '2026-11-23 00:28:25', NULL, '3374012345670002', '20241002', 'XII IPS 1'),
('4', '20241003', 'Alexandrina Immanuela Sahar', '24g40001@student.unika.ac.id', '083344556677', 'female', 'Jl. Pemuda No. 102, Semarang', '$2y$10$dlFX7c/SMMAlM5p2DLrH4.ebcQpd9oVW0BH0Ms0b8IId143qMU7PW', 'member', 'active', '2026-11-23 00:28:25', '2026-12-09 16:33:27', NULL, '3374012345670003', '20241003', 'XII IPS 2'),
('5', '20241004', 'Bonifasius Frith Farandy', 'bonifasius@smaglitz.sch.id', '084455667788', 'male', 'Jl. Diponegoro No. 44, Semarang', '$2y$10$nXlvWmxMmfn2c1IrvCjTGOEeLWK60qeZRGO1LgrUbv6wQlo9KJJ.C', 'member', 'active', '2026-11-23 00:28:25', '2026-11-23 00:28:25', NULL, '3374012345670004', '20241004', 'XI MIPA 2'),
('6', '20241005', 'Thomas Nova Wibisono', 'thomas@smaglitz.sch.id', '085566778899', 'male', 'Jl. Sudirman No. 89, Semarang', '$2y$10$btRqyS7T8yozttoFpWOF0eHjJq2lDgLREL5EbyAPAR7m2y.DCs31q', 'member', 'active', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL, '3374012345670005', '20241005', 'XI IPS 1'),
('7', '20251006', 'Aditiya Pratama', 'aditiya@smaglitz.sch.id', '081234567801', 'male', 'Jl. Gajah Mada No. 17, Semarang', '$2y$10$wHaAjBgm0BYrc5eAKMzxk.EiyFwhw4X1gzzJrX2eRVQ5tKE2A6mV.', 'member', 'active', '2026-11-28 04:18:41', '2026-12-04 07:07:18', NULL, '3374012345670006', '20251006', 'X-A'),
('8', '20251007', 'Clarissa Putri Anindya', 'clarissa@smaglitz.sch.id', '081234567802', 'female', 'Jl. Pandanaran No. 56, Semarang', '$2y$10$wHaAjBgm0BYrc5eAKMzxk.EiyFwhw4X1gzzJrX2eRVQ5tKE2A6mV.', 'member', 'active', '2026-11-28 04:18:41', '2026-11-28 04:18:41', NULL, '3374012345670007', '20251007', 'X-B'),
('9', '20241008', 'Dimas Arya Wicaksana', 'dimas@smaglitz.sch.id', '081234567803', 'male', 'Jl. Erlangga Tengah No. 9, Semarang', '$2y$10$wHaAjBgm0BYrc5eAKMzxk.EiyFwhw4X1gzzJrX2eRVQ5tKE2A6mV.', 'member', 'active', '2026-11-28 04:18:41', '2026-11-28 04:18:41', NULL, '3374012345670008', '20241008', 'XI MIPA 3'),
('10', '20231009', 'Felicia Evelyn Hartanto', 'felicia@smaglitz.sch.id', '081234567804', 'female', 'Jl. Sumbing No. 14, Semarang', '$2y$10$wHaAjBgm0BYrc5eAKMzxk.EiyFwhw4X1gzzJrX2eRVQ5tKE2A6mV.', 'member', 'active', '2026-11-28 04:18:41', '2026-11-28 04:18:41', NULL, '3374012345670009', '20231009', 'XII MIPA 2'),
('11', '20251010', 'Kevin Jonathan Kusumo', 'kevin@smaglitz.sch.id', '081234567805', 'male', 'Jl. Siranda No. 3, Semarang', '$2y$10$wHaAjBgm0BYrc5eAKMzxk.EiyFwhw4X1gzzJrX2eRVQ5tKE2A6mV.', 'member', 'active', '2026-11-28 04:18:41', '2026-11-28 04:18:41', NULL, '3374012345670010', '20251010', 'X-C');

-- --------------------------------------------------------
-- Struktur tabel `publishers`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `publishers`;
CREATE TABLE `publishers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data untuk tabel `publishers`
INSERT INTO `publishers` (`id`, `name`, `location`, `created_at`, `updated_at`) VALUES
('1', 'Gramedia Pustaka Utama', 'Semarang', '2026-11-23 00:28:26', '2026-11-23 00:28:26'),
('2', 'Erlangga', 'Semarang', '2026-11-23 00:28:26', '2026-11-23 00:28:26'),
('3', 'Mizan', 'Semarang', '2026-11-23 00:28:26', '2026-11-23 00:28:26'),
('4', 'Kompas', 'Semarang', '2026-11-23 00:28:26', '2026-12-04 06:59:10');

-- --------------------------------------------------------
-- Struktur tabel `books`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `books`;
CREATE TABLE `books` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` varchar(150) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `year` int(11) DEFAULT NULL,
  `pages` int(11) DEFAULT NULL,
  `genre` text DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 1,
  `available` int(11) NOT NULL DEFAULT 1,
  `cover_url` varchar(255) DEFAULT NULL,
  `publisher_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  `synopsis` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_books_0` (`book_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data untuk tabel `books`
INSERT INTO `books` (`id`, `book_id`, `title`, `author`, `year`, `pages`, `genre`, `stock`, `available`, `cover_url`, `publisher_id`, `created_at`, `updated_at`, `synopsis`) VALUES
('1', 'BK001', 'Laskar Pelangi', 'Andrea Hirata', '2005', '529', 'Novel', '3', '3', 'assets/covers/BK001.jpg', '3', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL),
('2', 'BK002', 'Bumi Manusia', 'Pramoedya Ananta Toer', '1980', '535', 'Novel', '2', '2', 'assets/covers/BK002.jpg', '1', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL),
('3', 'BK003', 'Pemrograman Web dengan Next.js', 'Ahmad Fauzi', '2023', '420', 'Teknologi', '4', '3', 'assets/covers/BK003.jpg', '2', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL),
('4', 'BK004', 'Dasar-dasar Sistem Informasi', 'Budi Sutedjo', '2022', '310', 'Teknologi', '5', '3', 'assets/covers/BK004.jpg', '2', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL),
('5', 'BK005', 'Filosofi Teras', 'Henry Manampiring', '2019', '316', 'Filsafat', '3', '0', 'assets/covers/BK005.jpg', '1', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL),
('6', 'BK006', 'Atomic Habits', 'James Clear', '2018', '319', 'Pengembangan Diri', '4', '3', 'assets/covers/BK006.jpg', '1', '2026-11-23 00:28:26', '2026-12-04 06:59:25', ''),
('7', 'BK007', 'Sapiens: Riwayat Singkat Umat Manusia', 'Yuval Noah Harari', '2011', '512', 'Sejarah', '2', '2', 'assets/covers/BK007.jpg', '1', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL),
('8', 'BK008', 'The Alchemist', 'Paulo Coelho', '1988', '197', 'Novel', '3', '2', 'assets/covers/BK008.jpg', '3', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL),
('9', 'BK009', 'Pengantar Basis Data', 'Raghu Ramakrishnan', '2020', '440', 'Teknologi', '3', '1', 'assets/covers/BK009.jpg', '2', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL),
('10', 'BK010', 'Rich Dad Poor Dad', 'Robert T. Kiyosaki', '1997', '207', 'Keuangan', '2', '2', 'assets/covers/BK010.jpg', '4', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL),
('11', 'BK011', 'Negeri 5 Menara', 'Ahmad Fuadi', '2009', '423', 'Novel', '2', '2', 'assets/covers/BK011.jpg', '1', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL),
('12', 'BK012', 'Desain UI/UX Modern', 'Siti Rahma', '2024', '280', 'Teknologi', '3', '3', 'assets/covers/BK012.jpg', '2', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL);

-- --------------------------------------------------------
-- Struktur tabel `borrowings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `borrowings`;
CREATE TABLE `borrowings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `borrowed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `due_date` datetime NOT NULL,
  `returned_at` datetime DEFAULT NULL,
  `status` varchar(150) NOT NULL DEFAULT 'active',
  `renew_count` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  `fulfillment_method` varchar(150) DEFAULT NULL,
  `pickup_deadline` text DEFAULT NULL,
  `shipping_fee` int(11) NOT NULL DEFAULT 0,
  `receipt_no` text DEFAULT NULL,
  `estimated_delivery` text DEFAULT NULL,
  `payment_method` varchar(150) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `delivery_address` text DEFAULT NULL,
  `payment_deadline` text DEFAULT NULL,
  `history_visible` int(11) NOT NULL DEFAULT 1,
  `admin_note` text DEFAULT NULL,
  `courier_handed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data untuk tabel `borrowings`
INSERT INTO `borrowings` (`id`, `user_id`, `book_id`, `borrowed_at`, `due_date`, `returned_at`, `status`, `renew_count`, `created_at`, `updated_at`, `fulfillment_method`, `pickup_deadline`, `shipping_fee`, `receipt_no`, `estimated_delivery`, `payment_method`, `paid_at`, `delivery_address`, `payment_deadline`, `history_visible`, `admin_note`, `courier_handed_at`) VALUES
('1', '2', '1', '2026-11-13 00:28:26', '2026-11-20 00:28:26', '2026-12-09 15:07:22', 'returned', '0', '2026-11-23 00:28:26', '2026-12-09 15:07:22', NULL, NULL, '0', NULL, NULL, NULL, NULL, NULL, NULL, '1', NULL, NULL),
('2', '3', '5', '2026-11-20 00:28:26', '2026-11-27 00:28:26', NULL, 'overdue', '1', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL, NULL, '0', NULL, NULL, NULL, NULL, NULL, NULL, '1', NULL, NULL),
('3', '4', '9', '2026-11-09 00:28:26', '2026-11-16 00:28:26', '2026-11-16 00:28:26', 'returned', '0', '2026-11-23 00:28:26', '2026-11-23 00:28:26', NULL, NULL, '0', NULL, NULL, NULL, NULL, NULL, NULL, '1', NULL, NULL),
('4', '3', '5', '2026-11-23 03:16:23', '2026-11-30 03:16:23', NULL, 'overdue', '0', '2026-11-23 03:16:23', '2026-11-23 03:16:23', NULL, NULL, '0', NULL, NULL, NULL, NULL, NULL, NULL, '1', NULL, NULL),
('5', '2', '2', '2026-11-27 09:22:55', '2026-11-27 17:00:00', NULL, 'cancelled', '0', '2026-11-27 02:22:55', '2026-11-27 14:18:22', 'pickup', '2026-11-27 17:00:00', '0', NULL, NULL, NULL, NULL, NULL, NULL, '1', NULL, NULL),
('6', '2', '12', '2026-11-29 17:00:00', '2026-12-06 17:00:00', '2026-12-04 23:32:03', 'returned', '0', '2026-11-27 02:24:55', '2026-12-03 14:32:47', 'delivery', NULL, '15000', 'BKP2611271F3CF9', '2026-11-29 17:00:00', 'qris', '2026-11-27 09:25:00', 'Jl. Merdeka No. 1', NULL, '1', NULL, NULL),
('7', '2', '8', '2026-11-27 09:25:39', '2026-12-06 17:00:00', NULL, 'awaiting_payment', '0', '2026-11-27 02:25:39', '2026-11-27 02:25:39', 'delivery', NULL, '15000', 'BKP2611275664A4', '2026-11-29 17:00:00', NULL, NULL, 'Jl. Merdeka No. 1', NULL, '1', NULL, NULL),
('8', '2', '4', '2026-11-25 10:12:50', '2026-12-02 10:12:50', NULL, 'overdue', '0', '2026-11-27 03:12:50', '2026-11-27 03:12:50', 'pickup', NULL, '0', NULL, NULL, NULL, NULL, NULL, NULL, '0', NULL, NULL),
('9', '2', '2', '2026-11-27 13:47:11', '2026-11-27 17:00:00', NULL, 'cancelled', '0', '2026-11-27 06:47:11', '2026-11-27 14:18:22', 'pickup', '2026-11-27 17:00:00', '0', NULL, NULL, NULL, NULL, NULL, NULL, '1', NULL, NULL),
('10', '2', '4', '2026-11-27 21:28:13', '2026-11-28 13:00:00', NULL, 'cancelled', '0', '2026-11-27 14:28:13', '2026-11-28 06:49:04', 'pickup', '2026-11-28 13:00:00', '0', NULL, NULL, NULL, NULL, NULL, NULL, '1', NULL, NULL),
('11', '2', '12', '2026-11-29 17:00:00', '2026-12-06 17:00:00', '2026-12-09 15:06:27', 'returned', '0', '2026-11-27 14:28:27', '2026-12-09 15:06:27', 'delivery', NULL, '15000', 'BKP261127734A19', '2026-11-29 17:00:00', 'virtual_account', '2026-11-27 21:28:39', 'Jl. Merdeka No. 1, Semarang', '2026-11-28 00:28:27', '1', NULL, NULL),
('12', '2', '12', '2026-11-29 17:00:00', '2026-12-06 17:00:00', '2026-12-09 15:07:32', 'returned', '0', '2026-11-27 14:37:17', '2026-12-09 15:07:32', 'delivery', NULL, '15000', 'BKP261127A277E3', '2026-11-29 17:00:00', 'virtual_account', '2026-11-27 21:39:32', 'jl.merdeka, candisari, semarang', '2026-11-28 00:37:17', '1', NULL, NULL),
('13', '2', '6', '2026-11-27 21:42:55', '2026-12-06 17:00:00', NULL, 'cancelled', '0', '2026-11-27 14:42:55', '2026-11-28 04:44:56', 'delivery', NULL, '15000', 'BKP261127E71161', '2026-11-29 17:00:00', NULL, NULL, 'Jl. Merdeka No. 1, candisari, semarang', '2026-11-28 00:42:55', '1', NULL, NULL),
('14', '2', '6', '2026-11-27 21:55:31', '2026-11-28 13:00:00', NULL, 'cancelled', '0', '2026-11-27 14:55:31', '2026-11-28 06:49:04', 'pickup', '2026-11-28 13:00:00', '0', NULL, NULL, NULL, NULL, NULL, NULL, '1', NULL, NULL),
('15', '2', '2', '2026-11-27 21:55:58', '2026-11-28 13:00:00', NULL, 'cancelled', '0', '2026-11-27 14:55:58', '2026-11-28 06:49:04', 'pickup', '2026-11-28 13:00:00', '0', NULL, NULL, NULL, NULL, NULL, NULL, '1', NULL, NULL),
('16', '2', '4', '2026-12-03 21:52:33', '2026-12-31 17:00:00', '2026-12-04 23:31:53', 'returned', '0', '2026-12-03 14:52:33', '2026-12-03 14:52:33', 'pickup', NULL, '0', NULL, NULL, NULL, NULL, 'Jl. Merdeka No. 15, Semarang', NULL, '1', NULL, NULL),
('17', '2', '6', '2026-12-03 21:52:33', '2026-12-10 17:00:00', '2026-12-04 23:29:08', 'returned', '0', '2026-12-03 14:52:33', '2026-12-03 14:52:33', 'pickup', NULL, '0', NULL, NULL, NULL, NULL, 'Jl. Merdeka No. 15, Semarang', NULL, '1', NULL, NULL),
('18', '2', '8', '2026-12-06 23:30:44', '2026-12-13 17:00:00', '2026-12-09 15:06:14', 'returned', '0', '2026-12-03 14:52:33', '2026-12-09 15:06:14', 'delivery', NULL, '15000', 'GL261204233044BC9F', '2026-12-06 23:30:44', 'qris', '2026-12-04 23:30:44', 'Jl. Merdeka No. 15, Semarang', '2027-01-02 21:52:33', '1', NULL, NULL),
('19', '2', '11', '2026-11-26 22:32:30', '2026-12-03 22:32:30', '2026-12-03 22:32:30', 'returned', '0', '2026-12-03 15:32:30', '2026-12-03 15:32:30', 'pickup', NULL, '0', NULL, NULL, NULL, NULL, NULL, NULL, '1', NULL, NULL),
('20', '3', '9', '2026-12-04 23:29:23', '2026-12-11 17:00:00', NULL, 'active', '0', '2026-12-04 23:29:23', '2026-12-04 23:29:23', 'sekolah', NULL, '0', NULL, NULL, NULL, NULL, 'Jl. Pahlawan No. 28, Semarang', NULL, '1', NULL, NULL),
('21', '4', '6', '2026-12-09 15:09:54', '2026-12-16 17:00:00', NULL, 'active', '0', '2026-12-09 15:08:14', '2026-12-09 15:09:54', 'pickup', '2026-12-09 17:00:00', '0', NULL, NULL, NULL, NULL, 'Jl. Pemuda No. 102, Semarang', NULL, '1', NULL, NULL),
('22', '4', '6', '2026-12-09 15:12:00', '2026-12-16 17:00:00', '2026-12-09 15:16:52', 'returned', '0', '2026-12-09 15:11:02', '2026-12-09 15:16:52', 'pickup', '2026-12-09 17:00:00', '0', NULL, NULL, NULL, NULL, 'Jl. Pemuda No. 102, Semarang', NULL, '1', NULL, NULL),
('23', '4', '2', '2026-12-09 15:16:19', '2026-12-16 17:00:00', '2026-12-09 15:24:56', 'returned', '0', '2026-12-09 15:16:02', '2026-12-09 15:24:56', 'pickup', '2026-12-09 17:00:00', '0', NULL, NULL, NULL, NULL, 'Jl. Pemuda No. 102, Semarang', NULL, '1', NULL, NULL),
('24', '4', '4', '2026-12-09 15:20:47', '2026-12-16 17:00:00', '2026-12-09 15:25:33', 'returned', '0', '2026-12-09 15:20:26', '2026-12-09 15:25:33', 'pickup', '2026-12-09 17:00:00', '0', NULL, NULL, NULL, NULL, 'Jl. Pemuda No. 102, Semarang', NULL, '1', NULL, NULL),
('25', '4', '4', '2026-12-09 16:35:04', '2026-12-16 17:00:00', NULL, 'active', '0', '2026-12-09 15:28:39', '2026-12-09 16:35:04', 'pickup', '2026-12-09 17:00:00', '0', NULL, NULL, NULL, NULL, 'Jl. Pemuda No. 102, Semarang', NULL, '1', NULL, NULL),
('26', '4', '6', '2026-12-09 16:35:05', '2026-12-16 17:00:00', '2026-12-09 16:35:08', 'returned', '0', '2026-12-09 16:33:37', '2026-12-09 16:35:08', 'pickup', '2026-12-09 17:00:00', '0', NULL, NULL, NULL, NULL, 'Jl. Pemuda No. 102, Semarang', NULL, '1', NULL, NULL);

-- --------------------------------------------------------
-- Struktur tabel `fines`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fines`;
CREATE TABLE `fines` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `borrowing_id` int(11) DEFAULT NULL,
  `days_late` int(11) NOT NULL DEFAULT 0,
  `amount` int(11) NOT NULL,
  `book_price` int(11) DEFAULT NULL,
  `status` varchar(150) NOT NULL DEFAULT 'unpaid',
  `type` varchar(150) NOT NULL DEFAULT 'late',
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fines_0` (`borrowing_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data untuk tabel `fines`
INSERT INTO `fines` (`id`, `user_id`, `borrowing_id`, `days_late`, `amount`, `book_price`, `status`, `type`, `notes`, `created_at`, `updated_at`) VALUES
('1', '2', '1', '3', '3000', NULL, 'unpaid', 'late', NULL, '2026-11-23 00:28:26', '2026-11-23 00:28:26'),
('2', '2', '11', '2', '2000', NULL, 'unpaid', 'late', NULL, '2026-12-09 15:06:27', '2026-12-09 15:06:27'),
('3', '2', '12', '2', '2000', NULL, 'unpaid', 'late', NULL, '2026-12-09 15:07:32', '2026-12-09 15:07:32');

-- --------------------------------------------------------
-- Struktur tabel `reviews`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `review` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Struktur tabel `extensions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `extensions`;
CREATE TABLE `extensions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `borrowing_id` int(11) NOT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `new_due_date` datetime DEFAULT NULL,
  `status` varchar(150) NOT NULL DEFAULT 'pending',
  `admin_note` text DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reason` text DEFAULT NULL,
  `duration_days` int(11) NOT NULL DEFAULT 7,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data untuk tabel `extensions`
INSERT INTO `extensions` (`id`, `user_id`, `borrowing_id`, `requested_at`, `new_due_date`, `status`, `admin_note`, `reviewed_at`, `created_at`, `updated_at`, `reason`, `duration_days`) VALUES
('2', '2', '8', '2026-11-27 10:19:43', NULL, 'pending', NULL, NULL, '2026-11-27 03:19:43', '2026-11-27 03:19:43', 'belum selesai membaca', '3');

-- --------------------------------------------------------
-- Struktur tabel `complaints`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `complaints`;
CREATE TABLE `complaints` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `type` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(150) NOT NULL DEFAULT 'pending',
  `admin_note` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  `photo_path` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data untuk tabel `complaints`
INSERT INTO `complaints` (`id`, `user_id`, `book_id`, `type`, `description`, `status`, `admin_note`, `created_at`, `updated_at`, `photo_path`) VALUES
('1', '2', '1', 'lainnya', 'coba', 'pending', NULL, '2026-11-27 01:45:10', '2026-11-27 01:45:10', NULL);

-- --------------------------------------------------------
-- Struktur tabel `attendances`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `attendances`;
CREATE TABLE `attendances` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `check_in` datetime NOT NULL DEFAULT current_timestamp(),
  `check_out` datetime DEFAULT NULL,
  `duration` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data untuk tabel `attendances`
INSERT INTO `attendances` (`id`, `user_id`, `check_in`, `check_out`, `duration`, `created_at`) VALUES
('1', '2', '2026-11-22 22:28:26', '2026-12-04 15:16:38', '16848', '2026-11-23 00:28:26'),
('2', '3', '2026-11-27 07:47:37', NULL, NULL, '2026-11-27 07:47:37'),
('3', '2', '2026-12-02 21:52:33', '2026-12-02 22:52:33', '60', '2026-12-03 14:52:33'),
('4', '2', '2026-12-04 15:16:38', '2026-12-04 15:36:03', '19', '2026-12-04 15:16:38'),
('5', '2', '2026-12-04 15:46:54', '2026-12-04 15:47:01', '0', '2026-12-04 15:46:54');

-- --------------------------------------------------------
-- Struktur tabel `fine_reminders`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fine_reminders`;
CREATE TABLE `fine_reminders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fine_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `next_reminder_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `last_sent_at` datetime DEFAULT NULL,
  `sent_count` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fine_reminders_0` (`fine_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data untuk tabel `fine_reminders`
INSERT INTO `fine_reminders` (`id`, `fine_id`, `user_id`, `next_reminder_at`, `ends_at`, `last_sent_at`, `sent_count`) VALUES
('1', '1', '2', '2026-12-12 16:41:37', '2027-01-08 16:41:37', NULL, '0'),
('2', '2', '2', '2026-12-12 16:41:37', '2027-01-08 16:41:37', NULL, '0'),
('3', '3', '2', '2026-12-12 16:41:37', '2027-01-08 16:41:37', NULL, '0');

-- --------------------------------------------------------
-- Struktur tabel `announcements`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `announcements`;
CREATE TABLE `announcements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Struktur tabel `deleted_records`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `deleted_records`;
CREATE TABLE `deleted_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `table_name` varchar(64) NOT NULL,
  `record_id` varchar(191) NOT NULL,
  `record_data` longtext NOT NULL,
  `deleted_by_user_id` int(11) DEFAULT NULL,
  `deleted_by_role` varchar(32) NOT NULL,
  `deleted_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
