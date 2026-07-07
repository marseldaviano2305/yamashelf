SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ── Buat & pilih database ─────────────────────────────────────
CREATE DATABASE IF NOT EXISTS `pustaka_bekas`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pustaka_bekas`;

-- ── Hapus tabel lama (urutan FK-safe) ────────────────────────
DROP TABLE IF EXISTS `reset_password`;
DROP TABLE IF EXISTS `pesan`;
DROP TABLE IF EXISTS `notifikasi`;
DROP TABLE IF EXISTS `pesanan`;
DROP TABLE IF EXISTS `keranjang`;
DROP TABLE IF EXISTS `foto_buku`;
DROP TABLE IF EXISTS `buku`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `sesi`;
DROP TABLE IF EXISTS `mahasiswa`;

-- ── Tabel mahasiswa ───────────────────────────────────────────
CREATE TABLE `mahasiswa` (
  `id`            INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
  `nama_lengkap`  VARCHAR(120)     NOT NULL,
  `email`         VARCHAR(120)     NOT NULL UNIQUE,
  `no_whatsapp`   VARCHAR(20)      NOT NULL,
  `prodi`         ENUM(
                    'Bisnis Digital',
                    'Ilmu Komputer',
                    'Ilmu Keperawatan',
                    'Gizi',
                    'Kewirausahaan',
                    'Kebidanan',
                    'Ners'
                  )                NOT NULL,
  `angkatan`      YEAR             NOT NULL,
  `password_hash` VARCHAR(255)     NOT NULL,
  `role`          ENUM('mahasiswa','admin') NOT NULL DEFAULT 'mahasiswa',
  `is_aktif`      TINYINT(1)       NOT NULL DEFAULT 1,
  `dibuat_pada`   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Tabel sesi ────────────────────────────────────────────────
CREATE TABLE `sesi` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `token`        CHAR(64)     NOT NULL UNIQUE,
  `mahasiswa_id` INT UNSIGNED NOT NULL,
  `expired_pada` DATETIME     NOT NULL,
  `dibuat_pada`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Tabel reset_password (fitur lupa kata sandi) ─────────────
CREATE TABLE `reset_password` (
  `id`           INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  `mahasiswa_id` INT UNSIGNED  NOT NULL,
  `token`        CHAR(64)      NOT NULL,
  `expired_pada` DATETIME      NOT NULL,
  `digunakan`    TINYINT(1)    NOT NULL DEFAULT 0,
  `dibuat_pada`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_token`       (`token`),
  KEY            `idx_mhs`    (`mahasiswa_id`),
  FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Tabel kategori ────────────────────────────────────────────
CREATE TABLE `kategori` (
  `id`   TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(40) NOT NULL UNIQUE,
  `nama` VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kategori` (`slug`, `nama`) VALUES
  ('bisnis-digital',  'Bisnis Digital'),
  ('ilmu-komputer',   'Ilmu Komputer'),
  ('keperawatan',     'Ilmu Keperawatan'),
  ('gizi',            'Gizi & Nutrisi'),
  ('kewirausahaan',   'Kewirausahaan'),
  ('kebidanan',       'Kebidanan'),
  ('ners',            'Ners / Profesi Ners'),
  ('umum',            'Novel dan lain-lain');

-- ── Tabel buku ────────────────────────────────────────────────
CREATE TABLE `buku` (
  `id`          INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  `penjual_id`  INT UNSIGNED  NOT NULL,
  `kategori_id` TINYINT UNSIGNED NOT NULL,
  `judul`       VARCHAR(200)  NOT NULL,
  `penulis`     VARCHAR(120)  NOT NULL,
  `tahun_cetak` YEAR          NOT NULL,
  `kondisi`     ENUM('sangat_baik','baik','cukup') NOT NULL,
  `harga`       INT UNSIGNED  NOT NULL,
  `harga_asli`  INT UNSIGNED  NULL,
  `deskripsi`   TEXT          NOT NULL,
  `rak`         VARCHAR(20)   NULL,
  `warna_cover` VARCHAR(10)   NOT NULL DEFAULT '#3D5A45',
  `stok`        TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `status`      ENUM('menunggu_validasi','tersedia','terjual','ditolak','ditarik') NOT NULL DEFAULT 'menunggu_validasi',
  `dibuat_pada` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`penjual_id`)  REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`kategori_id`) REFERENCES `kategori`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Tabel foto_buku ───────────────────────────────────────────
CREATE TABLE `foto_buku` (
  `id`        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `buku_id`   INT UNSIGNED NOT NULL,
  `nama_file` VARCHAR(120) NOT NULL,
  `urutan`    TINYINT UNSIGNED NOT NULL DEFAULT 1,
  FOREIGN KEY (`buku_id`) REFERENCES `buku`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Tabel keranjang ───────────────────────────────────────────
CREATE TABLE `keranjang` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mahasiswa_id`  INT UNSIGNED NOT NULL,
  `buku_id`       INT UNSIGNED NOT NULL,
  `ditambah_pada` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_keranjang` (`mahasiswa_id`, `buku_id`),
  FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`buku_id`)      REFERENCES `buku`(`id`)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Tabel pesanan ─────────────────────────────────────────────
CREATE TABLE `pesanan` (
  `id`                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `kode_pesanan`        VARCHAR(30)  NULL,
  `pembeli_id`          INT UNSIGNED NOT NULL,
  `buku_id`             INT UNSIGNED NOT NULL,
  `harga_saat_beli`     INT UNSIGNED NOT NULL,
  `metode_serah`        ENUM('cod','titip_kampus') NOT NULL,
  `metode_serah_terima` ENUM('cod_kampus','antar_jemput_kos','titik_kumpul_fakultas') NULL,
  `status`              ENUM('menunggu','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu',
  `catatan`             TEXT         NULL,
  `dibuat_pada`         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`pembeli_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`buku_id`)    REFERENCES `buku`(`id`)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Tabel notifikasi ──────────────────────────────────────────
CREATE TABLE `notifikasi` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `penerima_id`  INT UNSIGNED NOT NULL,
  `pengirim_id`  INT UNSIGNED NOT NULL,
  `pesanan_id`   INT UNSIGNED NOT NULL,
  `buku_id`      INT UNSIGNED NOT NULL,
  `tipe`         ENUM('pesanan_masuk','pesanan_dibatalkan','pesanan_selesai','pesan_baru')
                   NOT NULL DEFAULT 'pesanan_masuk',
  `pesan`        VARCHAR(400) NOT NULL,
  `sudah_dibaca` TINYINT(1)   NOT NULL DEFAULT 0,
  `dibuat_pada`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_penerima` (`penerima_id`, `sudah_dibaca`),
  FOREIGN KEY (`penerima_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`pengirim_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`pesanan_id`)  REFERENCES `pesanan`(`id`)   ON DELETE CASCADE,
  FOREIGN KEY (`buku_id`)     REFERENCES `buku`(`id`)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Tabel pesan (chat pembeli & penjual) ──────────────────────
CREATE TABLE `pesan` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `pesanan_id`  INT UNSIGNED NOT NULL,
  `pengirim_id` INT UNSIGNED NOT NULL,
  `isi`         TEXT         NOT NULL,
  `dibuat_pada` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_chat` (`pesanan_id`, `dibuat_pada`),
  FOREIGN KEY (`pesanan_id`)  REFERENCES `pesanan`(`id`)   ON DELETE CASCADE,
  FOREIGN KEY (`pengirim_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  DATA DEMO
-- ============================================================

INSERT INTO `mahasiswa`
  (`nama_lengkap`, `email`, `no_whatsapp`, `prodi`, `angkatan`, `password_hash`, `role`)
VALUES
  ('Dimas Ardiansyah',   'dimas@uym.ac.id',  '081234567890', 'Ilmu Komputer',    2022, '$2y$10$xT4T0vfq.Hw7nL0CQkLXVuaZLc5jdtq5nHHOiBFW1p.5fQqXNKz2y', 'mahasiswa'),
  ('Salsa Wulandari',    'salsa@uym.ac.id',  '082345678901', 'Ilmu Keperawatan', 2023, '$2y$10$xT4T0vfq.Hw7nL0CQkLXVuaZLc5jdtq5nHHOiBFW1p.5fQqXNKz2y', 'mahasiswa'),
  ('Rizky Fadillah',     'rizky@uym.ac.id',  '083456789012', 'Bisnis Digital',   2022, '$2y$10$xT4T0vfq.Hw7nL0CQkLXVuaZLc5jdtq5nHHOiBFW1p.5fQqXNKz2y', 'mahasiswa'),
  ('Nanda Putri',        'nanda@uym.ac.id',  '084567890123', 'Gizi',             2023, '$2y$10$xT4T0vfq.Hw7nL0CQkLXVuaZLc5jdtq5nHHOiBFW1p.5fQqXNKz2y', 'mahasiswa'),
  ('Bagas Prasetyo',     'bagas@uym.ac.id',  '085678901234', 'Kewirausahaan',    2021, '$2y$10$xT4T0vfq.Hw7nL0CQkLXVuaZLc5jdtq5nHHOiBFW1p.5fQqXNKz2y', 'mahasiswa'),
  ('Anisa Rahmawati',    'anisa@uym.ac.id',  '086789012345', 'Kebidanan',        2023, '$2y$10$xT4T0vfq.Hw7nL0CQkLXVuaZLc5jdtq5nHHOiBFW1p.5fQqXNKz2y', 'mahasiswa'),
  ('Hendra Saputra',     'hendra@uym.ac.id', '087890123456', 'Ners',             2021, '$2y$10$xT4T0vfq.Hw7nL0CQkLXVuaZLc5jdtq5nHHOiBFW1p.5fQqXNKz2y', 'mahasiswa'),
  ('Admin Perpustakaan', 'admin@uym.ac.id',  '081111111111', 'Ilmu Komputer',    2020, '$2y$10$xT4T0vfq.Hw7nL0CQkLXVuaZLc5jdtq5nHHOiBFW1p.5fQqXNKz2y', 'admin');

INSERT INTO `buku`
  (`penjual_id`, `kategori_id`, `judul`, `penulis`, `tahun_cetak`,
   `kondisi`, `harga`, `harga_asli`, `deskripsi`, `rak`, `warna_cover`)
VALUES
  (1, 2, 'Algoritma & Struktur Data',
   'Thomas H. Cormen', 2020, 'baik', 65000, 145000,
   'Sedikit coretan pensil di bab 3, halaman lengkap, cover masih bagus.',
   'R2-A1', '#232A39'),
  (1, 2, 'Pemrograman Web dengan PHP & MySQL',
   'Budi Raharjo', 2019, 'sangat_baik', 55000, 110000,
   'Kondisi sangat mulus, belum ada coretan. Beli tapi tidak terpakai.',
   'R2-A2', '#3D5A45'),
  (3, 1, 'Digital Marketing Strategy',
   'Simon Kingsnorth', 2022, 'baik', 80000, 175000,
   'Ada highlight kuning di beberapa halaman penting. Cover normal.',
   'R1-B1', '#A8362F'),
  (3, 1, 'Peran E-Commerce dalam Mendukung Ekonomi Digital Indonesia',
   'Sofian Lusa, Onno W. Purbo & Tutik Lestari', 2024, 'sangat_baik', 59000, 118000,
   'Mulus, tidak ada coretan. Beli di awal semester, sudah tidak dipakai.',
   'R1-B2', '#B68A3B'),
  (2, 3, 'Keperawatan Medikal Bedah',
   'Brunner & Suddarth', 2018, 'baik', 90000, 200000,
   'Lipatan di beberapa halaman, tulisan di margin. Isi lengkap.',
   'R3-C1', '#3D5A45'),
  (2, 3, 'Anatomi & Fisiologi Keperawatan',
   'Evelyn C. Pearce', 2020, 'sangat_baik', 70000, 150000,
   'Sangat baik, tidak ada coretan. Dijual karena sudah lulus mata kuliah.',
   'R3-C2', '#232A39'),
  (4, 4, 'Prinsip Ilmu Gizi Dasar',
   'Sunita Almatsier', 2019, 'baik', 55000, 120000,
   'Beberapa highlight, halaman lengkap, cover sedikit lecek.',
   'R4-D1', '#B68A3B'),
  (4, 4, 'Gizi Klinik & Dietetik',
   'Michael E. Shils', 2021, 'sangat_baik', 75000, 160000,
   'Kondisi sangat baik. Tidak terpakai karena salah beli edisi.',
   'R4-D2', '#A8362F'),
  (5, 5, 'Kewirausahaan: Teori & Praktik',
   'Geoffrey G. Meredith', 2020, 'baik', 50000, 100000,
   'Ada catatan tangan di beberapa halaman. Isi lengkap.',
   'R5-E1', '#3D5A45'),
  (5, 5, 'Manajemen UMKM Digital',
   'Tulus T.H. Tambunan', 2022, 'sangat_baik', 65000, 140000,
   'Mulus sekali, baru dibaca sekali. Cover plastik masih ada.',
   'R5-E2', '#232A39'),
  (6, 6, 'Asuhan Kebidanan pada Kehamilan',
   'Ai Yeyeh Rukiyah', 2019, 'baik', 70000, 155000,
   'Highlighter di bagian penting, halaman lengkap, jilid masih kokoh.',
   'R6-F1', '#A8362F'),
  (6, 6, 'Buku Ajar Kebidanan Komunitas',
   'Elly Dwi Wahyuni', 2020, 'sangat_baik', 60000, 130000,
   'Sangat baik, tidak ada coretan. Jual karena sudah selesai KKN.',
   'R6-F2', '#B68A3B'),
  (7, 7, 'Keperawatan Jiwa (Profesi Ners)',
   'Stuart & Laraia', 2021, 'baik', 85000, 180000,
   'Beberapa halaman dilipat, ada catatan di margin. Isi sangat lengkap.',
   'R7-G1', '#3D5A45'),
  (7, 7, 'NANDA NIC NOC Keperawatan',
   'Tim Nursing Outcomes', 2020, 'sangat_baik', 95000, 210000,
   'Kondisi istimewa, nyaris baru. Cover keras original masih mulus.',
   'R7-G2', '#232A39'),
  (1, 8, 'Komunikasi Efektif di Dunia Kerja',
   'Dale Carnegie', 2019, 'baik', 40000, 85000,
   'Sedikit tekukan di pojok halaman. Isi lengkap, tidak ada coretan.',
   'R8-H1', '#B68A3B'),
  (5, 8, 'Master Your Time: Manajemen Waktu Mahasiswa',
   'Brian Tracy', 2020, 'sangat_baik', 35000, 75000,
   'Mulus, dibaca sekali waktu ospek. Cocok untuk semua prodi.',
   'R8-H2', '#A8362F');

-- Data contoh dianggap sudah divalidasi admin sejak awal
UPDATE `buku` SET `status` = 'tersedia';

INSERT INTO `foto_buku` (`buku_id`, `nama_file`, `urutan`) VALUES
  (1,  'buku_algoritma.png',                                            1),
  (2,  'buku_pemrograman_phpmysql.png',                                 1),
  (3,  'buku_digital_marketing.png',                                    1),
  (4,  'buku_e-commerce_dalam_mendukung_ekonomi_digital_indonesia.png', 1),
  (5,  'buku_keperawatanmedikal.png',                                   1),
  (6,  'buku_anatomi_dan_fisiologi.png',                                1),
  (7,  'buku_ilmu_gizi.png',                                            1),
  (8,  'buku_gizi_dan_dietetika.png',                                   1),
  (9,  'buku_teori_dan_praktek.png',                                    1),
  (10, 'buku_umkm.png',                                                 1),
  (11, 'buku_asuhan_kebidanan.png',                                     1),
  (12, 'buku_ajar_kebidanan.png',                                       1),
  (13, 'buku_keperawatan_jiwa.png',                                     1),
  (14, 'buku_NIC_NOC.png',                                              1),
  (15, 'buku_komunikasi_efektif.png',                                   1),
  (16, 'buku_master_your_time.png',                                     1);

-- Isi kode_pesanan otomatis jika ada data pesanan lama
UPDATE `pesanan`
SET `kode_pesanan` = CONCAT('PB-', DATE_FORMAT(`dibuat_pada`,'%Y%m%d'), '-', UPPER(SUBSTRING(MD5(`id`),1,6)))
WHERE `kode_pesanan` IS NULL;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  RINGKASAN AKUN DEMO
--  Email                 | Prodi              | Password
--  ----------------------|--------------------|------------
--  dimas@uym.ac.id       | Ilmu Komputer      | rahasia123
--  salsa@uym.ac.id       | Ilmu Keperawatan   | rahasia123
--  rizky@uym.ac.id       | Bisnis Digital     | rahasia123
--  nanda@uym.ac.id       | Gizi               | rahasia123
--  bagas@uym.ac.id       | Kewirausahaan      | rahasia123
--  anisa@uym.ac.id       | Kebidanan          | rahasia123
--  hendra@uym.ac.id      | Ners               | rahasia123
--  admin@uym.ac.id       | Ilmu Komputer      | rahasia123
-- ============================================================
