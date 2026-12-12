-- ===================================================
-- DATABASE SCHEMA: db_arisan
-- Aplikasi Manajemen Arisan Modern, Clean & Gen Z-friendly
-- PHP Native & MySQL
-- ===================================================

CREATE DATABASE IF NOT EXISTS `db_arisan` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_arisan`;

-- 1. Table: users
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `turns`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `arisan_members`;
DROP TABLE IF EXISTS `arisan`;
DROP TABLE IF EXISTS `members`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `role` ENUM('admin', 'operator') DEFAULT 'admin',
  `avatar` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Table: members
CREATE TABLE `members` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `member_code` VARCHAR(20) NOT NULL UNIQUE,
  `full_name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) DEFAULT NULL,
  `phone` VARCHAR(25) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `join_date` DATE NOT NULL,
  `status` ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
  `photo` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Table: arisan
CREATE TABLE `arisan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `fee_amount` DECIMAL(15,2) NOT NULL,
  `period` ENUM('Mingguan', 'Bulanan') DEFAULT 'Bulanan',
  `start_date` DATE NOT NULL,
  `end_date` DATE DEFAULT NULL,
  `total_members` INT DEFAULT 0,
  `status` ENUM('Aktif', 'Selesai') DEFAULT 'Aktif',
  `description` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Table: arisan_members (Pivot/Relasi Anggota dalam Arisan)
CREATE TABLE `arisan_members` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `arisan_id` INT NOT NULL,
  `member_id` INT NOT NULL,
  `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_arisan_member` (`arisan_id`, `member_id`),
  CONSTRAINT `fk_am_arisan` FOREIGN KEY (`arisan_id`) REFERENCES `arisan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_am_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Table: payments
CREATE TABLE `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_no` VARCHAR(50) NOT NULL UNIQUE,
  `arisan_id` INT NOT NULL,
  `member_id` INT NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `payment_date` DATE NOT NULL,
  `period_number` INT DEFAULT 1,
  `status` ENUM('Lunas', 'Belum Lunas') DEFAULT 'Lunas',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pay_arisan` FOREIGN KEY (`arisan_id`) REFERENCES `arisan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Table: turns / winners (Pemenang Undian Giliran)
CREATE TABLE `turns` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `arisan_id` INT NOT NULL,
  `member_id` INT NOT NULL,
  `turn_number` INT NOT NULL,
  `win_date` DATE NOT NULL,
  `prize_amount` DECIMAL(15,2) NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_turn_winner` (`arisan_id`, `member_id`),
  CONSTRAINT `fk_turn_arisan` FOREIGN KEY (`arisan_id`) REFERENCES `arisan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_turn_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Table: activity_logs
CREATE TABLE `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `activity` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- DATA DUMMY AWAL (READY TO USE)
-- ===================================================

-- Password default: admin123
INSERT INTO `users` (`id`, `username`, `password`, `name`, `email`, `role`, `avatar`) VALUES
(1, 'uza', '$2y$10$1M9AhO0HzOmtZFqldHzcjOsiL.u8Yh0714Jg39BL/s9w1oV64HtBy', 'Uza ', 'uza@genz-arisan.id', 'admin', NULL),
(2, 'admin', '$2y$10$1M9AhO0HzOmtZFqldHzcjOsiL.u8Yh0714Jg39BL/s9w1oV64HtBy', 'Administrator', 'admin@genz-arisan.id', 'admin', NULL);

-- Anggota Dummy (Gen Z-Friendly & Realistis)
INSERT INTO `members` (`id`, `member_code`, `full_name`, `username`, `phone`, `email`, `address`, `join_date`, `status`, `photo`) VALUES
(1, 'MBR-001', 'Uza ', 'uza', '081234567890', 'uza@genz-arisan.id', 'Jl. Melati No. 12, Jakarta Selatan', '2026-01-10', 'Aktif', NULL),
(2, 'MBR-002', 'Nabila Putri', 'nabila_p', '081298765432', 'nabila.p@gmail.com', 'Jl. Anggrek No. 5, Bandung', '2026-01-12', 'Aktif', NULL),
(3, 'MBR-003', 'Dimas Pratama', 'dimas_prt', '085712345678', 'dimas.pratama@outlook.com', 'Jl. Kemang Raya No. 45, Jakarta', '2026-01-15', 'Aktif', NULL),
(4, 'MBR-004', 'Salsa Amanda', 'salsa_m', '087811223344', 'salsa.amanda@gmail.com', 'Jl. Boulevard Hijau No. 22, Bekasi', '2026-01-18', 'Aktif', NULL),
(5, 'MBR-005', 'Rizky Ramadhan', 'rizky_rmd', '081377889900', 'rizky.ramadhan@yahoo.com', 'Jl. Diponegoro No. 8, Surabaya', '2026-01-20', 'Aktif', NULL),
(6, 'MBR-006', 'Alisha Maharani', 'alisha_m', '089655443322', 'alisha.maha@gmail.com', 'Jl. Kaliurang KM 5, Yogyakarta', '2026-02-01', 'Aktif', NULL),
(7, 'MBR-007', 'Kevin Jonathan', 'kevin_j', '082199887766', 'kevin.jonathan@gmail.com', 'Jl. Gading Serpong No. 17, Tangerang', '2026-02-05', 'Aktif', NULL),
(8, 'MBR-008', 'Tiara Andini', 'tiara_a', '085233445566', 'tiara.andini@gmail.com', 'Jl. Cempaka Putih No. 9, Jakarta Pusat', '2026-02-10', 'Aktif', NULL);

-- Arisan Dummy
INSERT INTO `arisan` (`id`, `name`, `fee_amount`, `period`, `start_date`, `end_date`, `total_members`, `status`, `description`) VALUES
(1, 'Arisan Glow Up Gen Z', 500000.00, 'Bulanan', '2026-02-01', '2026-07-01', 6, 'Aktif', 'Arisan santai bulanan circle Gen Z untuk tabungan self reward & skincare! ✨'),
(2, 'Arisan Gadget Squad', 1000000.00, 'Bulanan', '2026-01-15', '2026-05-15', 4, 'Aktif', 'Arisan upgrade gadget & laptop kerja produktif 📱💻'),
(3, 'Arisan Liburan Bali', 250000.00, 'Mingguan', '2026-01-01', '2026-01-28', 4, 'Selesai', 'Arisan trip santai ke Bali batch awal tahun 🌴');

-- Anggota dalam Arisan 1 (Glow Up - 6 anggota)
INSERT INTO `arisan_members` (`arisan_id`, `member_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6);

-- Anggota dalam Arisan 2 (Gadget Squad - 4 anggota)
INSERT INTO `arisan_members` (`arisan_id`, `member_id`) VALUES
(2, 1), (2, 3), (2, 5), (2, 7);

-- Anggota dalam Arisan 3 (Liburan Bali - 4 anggota)
INSERT INTO `arisan_members` (`arisan_id`, `member_id`) VALUES
(3, 2), (3, 4), (3, 6), (3, 8);

-- Pemenang Undian (Turns)
-- Arisan 1: Salsa Amanda (Turn 1), Rizky Ramadhan (Turn 2)
INSERT INTO `turns` (`arisan_id`, `member_id`, `turn_number`, `win_date`, `prize_amount`, `notes`) VALUES
(1, 4, 1, '2026-02-05', 3000000.00, 'Pemenang Putaran ke-1 Arisan Glow Up 🎉'),
(1, 5, 2, '2026-03-05', 3000000.00, 'Pemenang Putaran ke-2 Arisan Glow Up 💸');

-- Arisan 3 (Selesai): Semua sudah dapat giliran
INSERT INTO `turns` (`arisan_id`, `member_id`, `turn_number`, `win_date`, `prize_amount`, `notes`) VALUES
(3, 2, 1, '2026-01-07', 1000000.00, 'Giliran ke-1 Trip Bali'),
(3, 4, 2, '2026-01-14', 1000000.00, 'Giliran ke-2 Trip Bali'),
(3, 6, 3, '2026-01-21', 1000000.00, 'Giliran ke-3 Trip Bali'),
(3, 8, 4, '2026-01-28', 1000000.00, 'Giliran ke-4 Trip Bali (Final)');

-- Pembayaran Dummy
INSERT INTO `payments` (`id`, `invoice_no`, `arisan_id`, `member_id`, `amount`, `payment_date`, `period_number`, `status`, `notes`) VALUES
(1, 'INV-202602-001', 1, 1, 500000.00, '2026-02-01', 1, 'Lunas', 'Transfer via BCA'),
(2, 'INV-202602-002', 1, 2, 500000.00, '2026-02-02', 1, 'Lunas', 'Transfer via QRIS ShopeePay'),
(3, 'INV-202602-003', 1, 3, 500000.00, '2026-02-03', 1, 'Lunas', 'Transfer via Mandiri'),
(4, 'INV-202602-004', 1, 4, 500000.00, '2026-02-03', 1, 'Lunas', 'Transfer via GoPay'),
(5, 'INV-202602-005', 1, 5, 500000.00, '2026-02-04', 1, 'Lunas', 'Transfer via Dana'),
(6, 'INV-202602-006', 1, 6, 500000.00, '2026-02-05', 1, 'Lunas', 'Transfer via BCA'),
-- Putaran 2 Arisan 1
(7, 'INV-202603-001', 1, 1, 500000.00, '2026-03-01', 2, 'Lunas', 'Transfer via BCA'),
(8, 'INV-202603-002', 1, 2, 500000.00, '2026-03-02', 2, 'Lunas', 'Transfer via QRIS'),
(9, 'INV-202603-003', 1, 3, 500000.00, '2026-03-03', 2, 'Lunas', 'Transfer via Mandiri'),
(10, 'INV-202603-004', 1, 4, 500000.00, '2026-03-04', 2, 'Lunas', 'Transfer via GoPay'),
(11, 'INV-202603-005', 1, 5, 500000.00, '2026-03-04', 2, 'Lunas', 'Transfer via Dana'),
(12, 'INV-202603-006', 1, 6, 500000.00, '2026-03-05', 2, 'Belum Lunas', 'Reminder sudah dikirim'),
-- Arisan 2 Payments
(13, 'INV-202602-007', 2, 1, 1000000.00, '2026-02-10', 1, 'Lunas', 'Transfer via BCA'),
(14, 'INV-202602-008', 2, 3, 1000000.00, '2026-02-12', 1, 'Lunas', 'Transfer via Mandiri'),
(15, 'INV-202602-009', 2, 5, 1000000.00, '2026-02-14', 1, 'Belum Lunas', 'Menunggu konfirmasi'),
(16, 'INV-202602-010', 2, 7, 1000000.00, '2026-02-15', 1, 'Lunas', 'Transfer via BCA');

-- Activity Logs
INSERT INTO `activity_logs` (`user_id`, `activity`, `description`, `created_at`) VALUES
(1, 'Login', 'User Uza login ke sistem.', '2026-02-01 08:30:00'),
(1, 'Arisan Created', 'Membuat arisan baru: Arisan Glow Up Gen Z', '2026-02-01 09:00:00'),
(1, 'Turn Drawn', 'Salsa Amanda memenangkan putaran ke-1 Arisan Glow Up Gen Z', '2026-02-05 19:45:00'),
(1, 'Payment Recorded', 'Pembayaran Rp 500.000 dari Uza  (INV-202602-001) tercatat lunas', '2026-02-01 10:15:00'),
(1, 'Turn Drawn', 'Rizky Ramadhan memenangkan putaran ke-2 Arisan Glow Up Gen Z', '2026-03-05 20:00:00');
