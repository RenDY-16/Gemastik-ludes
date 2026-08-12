-- =========================================================
-- DATABASE: db_bumdes_berkah
-- Sistem Informasi Pemasaran Produk Lokal Berbasis Website
-- BUMDes Berkah - Desa Moncongloe Lappara
-- =========================================================

CREATE DATABASE IF NOT EXISTS db_bumdes_berkah CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_bumdes_berkah;

-- ---------------------------------------------------------
-- TABEL: users
-- Menyimpan seluruh akun dengan 3 role: admin, penjual, pembeli
-- ---------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    no_hp VARCHAR(20) DEFAULT NULL,
    role ENUM('admin','penjual','pembeli') NOT NULL DEFAULT 'pembeli',
    status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABEL: kategori
-- Kategori produk UMKM
-- ---------------------------------------------------------
CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABEL: umkm
-- Data pelaku UMKM / mitra (dikelola admin, dimiliki penjual)
-- ---------------------------------------------------------
CREATE TABLE umkm (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nama_umkm VARCHAR(150) NOT NULL,
    pemilik VARCHAR(100) NOT NULL,
    alamat VARCHAR(255) DEFAULT NULL,
    no_hp VARCHAR(20) DEFAULT NULL,
    deskripsi TEXT,
    foto VARCHAR(255) DEFAULT NULL,
    status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_umkm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABEL: produk
-- Katalog produk UMKM
-- Atribut sesuai rancangan: ID_Produk, Nama_Produk, Kategori,
-- Nama_UMKM_Produsen, Harga, Stok_Status, Deskripsi, Foto_Produk
-- ---------------------------------------------------------
CREATE TABLE produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    umkm_id INT NOT NULL,
    kategori_id INT NOT NULL,
    nama_produk VARCHAR(150) NOT NULL,
    harga DECIMAL(10,2) NOT NULL DEFAULT 0,
    stok_status ENUM('Ready','Pre-Order','Habis') NOT NULL DEFAULT 'Ready',
    stok_jumlah INT NOT NULL DEFAULT 10,
    deskripsi TEXT,
    foto VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_produk_umkm FOREIGN KEY (umkm_id) REFERENCES umkm(id) ON DELETE CASCADE,
    CONSTRAINT fk_produk_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABEL: pesanan
-- Transaksi pemesanan produk oleh pembeli
-- ---------------------------------------------------------
CREATE TABLE pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pembeli_id INT NOT NULL,
    produk_id INT NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    total_harga DECIMAL(10,2) NOT NULL DEFAULT 0,
    metode_pembayaran ENUM('COD','Transfer','QRIS','Savala') NOT NULL DEFAULT 'COD',
    bukti_pembayaran VARCHAR(255) DEFAULT NULL,
    alamat_pengiriman VARCHAR(255) DEFAULT NULL,
    no_hp_pembeli VARCHAR(20) DEFAULT NULL,
    status ENUM('Menunggu','Diproses','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu',
    catatan VARCHAR(255) DEFAULT NULL,
    tanggal_pesan DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pesanan_pembeli FOREIGN KEY (pembeli_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_pesanan_produk FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABEL: ulasan
-- Penilaian dan ulasan produk oleh pembeli
-- ---------------------------------------------------------
CREATE TABLE ulasan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT NOT NULL,
    produk_id INT NOT NULL,
    pembeli_id INT NOT NULL,
    rating INT NOT NULL DEFAULT 5,
    komentar TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ulasan_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
    CONSTRAINT fk_ulasan_produk FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE CASCADE,
    CONSTRAINT fk_ulasan_pembeli FOREIGN KEY (pembeli_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABEL: log_aktivitas
-- Catatan audit log aktivitas pengguna
-- ---------------------------------------------------------
CREATE TABLE log_aktivitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    aktivitas VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================================================
-- DATA AWAL (SAMPLE DATA)
-- =========================================================

-- Password untuk SEMUA akun contoh di bawah adalah: password123
-- (hash dibuat dengan password_hash('password123', PASSWORD_DEFAULT))
INSERT INTO users (username, password, nama_lengkap, email, no_hp, role) VALUES
('admin', '$2y$10$QlBk6K6dbivaUD6Woik12.UvfuxLTz0JCmIhAERQhTYlGNa2h11A2', 'Ketua BUMDes Berkah', 'admin@bumdesberkah.id', '081234500001', 'admin'),
('umkm_jalangkote', '$2y$10$QlBk6K6dbivaUD6Woik12.UvfuxLTz0JCmIhAERQhTYlGNa2h11A2', 'Ibu Sari', 'sari.jalangkote@gmail.com', '081234500002', 'penjual'),
('umkm_pisangepe', '$2y$10$QlBk6K6dbivaUD6Woik12.UvfuxLTz0JCmIhAERQhTYlGNa2h11A2', 'Pak Baso', 'baso.pisangepe@gmail.com', '081234500003', 'penjual'),
('umkm_kripik', '$2y$10$QlBk6K6dbivaUD6Woik12.UvfuxLTz0JCmIhAERQhTYlGNa2h11A2', 'Ibu Nur', 'nur.kripik@gmail.com', '081234500004', 'penjual'),
('umkm_anyaman', '$2y$10$QlBk6K6dbivaUD6Woik12.UvfuxLTz0JCmIhAERQhTYlGNa2h11A2', 'Pak Dg. Tola', 'tola.anyaman@gmail.com', '081234500005', 'penjual'),
('budi_pembeli', '$2y$10$QlBk6K6dbivaUD6Woik12.UvfuxLTz0JCmIhAERQhTYlGNa2h11A2', 'Budi Santoso', 'budi@gmail.com', '081234500006', 'pembeli');

INSERT INTO kategori (nama_kategori) VALUES
('Kuliner Basah'),
('Produk Kering / Oleh-oleh'),
('Kerajinan / Kreatif');

INSERT INTO umkm (user_id, nama_umkm, pemilik, alamat, no_hp, deskripsi, status) VALUES
(2, 'Jalangkote Bu Sari', 'Ibu Sari', 'Kawasan Kuliner Savana Lappara (Savala), Moncongloe Lappara', '081234500002', 'Menjual jalangkote isi sayur dan telur khas Savala, selalu hangat dan renyah.', 'aktif'),
(3, 'Pisang Epe & Bakso Bakar Pak Baso', 'Pak Baso', 'Kawasan Kuliner Savana Lappara (Savala), Moncongloe Lappara', '081234500003', 'Menyediakan pisang epe dengan saus gula merah dan bakso bakar khas kawasan Savala.', 'aktif'),
(4, 'Kripik Moncongloe Bu Nur', 'Ibu Nur', 'Dusun Moncongloe Lappara', '081234500004', 'Produsen kripik pisang dan kripik singkong kemasan khas Moncongloe serta kue tradisional.', 'aktif'),
(5, 'Anyaman Kreatif Dg. Tola', 'Pak Dg. Tola', 'Dusun Moncongloe Lappara', '081234500005', 'Kerajinan tangan anyaman bambu dan suvenir khas desa wisata Moncongloe Lappara.', 'aktif');

INSERT INTO produk (umkm_id, kategori_id, nama_produk, harga, stok_status, deskripsi) VALUES
(1, 1, 'Jalangkote Isi Sayur', 5000.00, 'Ready', 'Jalangkote renyah isi sayur wortel dan kentang, cocok untuk camilan sore.'),
(1, 1, 'Jalangkote Isi Telur', 6000.00, 'Ready', 'Jalangkote dengan isian telur, disajikan hangat dengan cabai rawit.'),
(2, 1, 'Pisang Epe Coklat Keju', 15000.00, 'Ready', 'Pisang epe bakar disiram saus gula merah, coklat, dan keju parut.'),
(2, 1, 'Bakso Bakar', 12000.00, 'Ready', 'Bakso bakar bumbu kacang khas kawasan kuliner Savala, isi 10 tusuk.'),
(2, 1, 'Jus Buah Segar', 10000.00, 'Ready', 'Jus buah segar pilihan (mangga, alpukat, atau jeruk) tanpa pengawet.'),
(3, 2, 'Kripik Pisang Original', 15000.00, 'Ready', 'Kripik pisang gurih kemasan 250 gram, tanpa bahan pengawet.'),
(3, 2, 'Kripik Singkong Moncongloe', 13000.00, 'Ready', 'Kripik singkong renyah khas Moncongloe, tersedia rasa original dan pedas.'),
(3, 2, 'Kue Tradisional Campur', 20000.00, 'Pre-Order', 'Paket kue tradisional (onde-onde, kue lapis, putu) dibuat sesuai pesanan.'),
(4, 3, 'Anyaman Tas Bambu', 45000.00, 'Ready', 'Tas anyaman bambu buatan tangan, cocok untuk suvenir maupun penggunaan harian.'),
(4, 3, 'Suvenir Miniatur Desa Wisata', 25000.00, 'Pre-Order', 'Suvenir miniatur khas desa wisata Moncongloe Lappara, dibuat sesuai pesanan.');

INSERT INTO pesanan (pembeli_id, produk_id, jumlah, total_harga, status, catatan) VALUES
(6, 3, 2, 30000.00, 'Diproses', 'Tolong dibungkus terpisah'),
(6, 6, 1, 15000.00, 'Menunggu', NULL);
