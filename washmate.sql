CREATE DATABASE IF NOT EXISTS washmate_uas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE washmate_uas;
CREATE TABLE IF NOT EXISTS layanan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL UNIQUE,
    deskripsi VARCHAR(255) NOT NULL DEFAULT '',
    tarif INT UNSIGNED NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;
INSERT IGNORE INTO layanan (id,nama,deskripsi,tarif) VALUES
(1,'Cuci Setrika','Dicuci, dikeringkan, dan disetrika rapi.',7000),
(2,'Cuci Kering','Pakaian bersih dan kering, siap dilipat.',5000),
(3,'Setrika Saja','Pakaian rapi tanpa proses pencucian.',4000);
CREATE TABLE IF NOT EXISTS admin (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS pelanggan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    telepon VARCHAR(15) NOT NULL,
    password VARCHAR(255) NOT NULL,
    dibuat_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS pesanan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pelanggan_id INT UNSIGNED NOT NULL,
    kode_pesanan VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    telepon VARCHAR(15) NOT NULL,
    layanan_id INT UNSIGNED NOT NULL,
    layanan VARCHAR(100) NOT NULL,
    tarif INT UNSIGNED NOT NULL,
    berat DECIMAL(6,1) NOT NULL,
    jemput TINYINT(1) NOT NULL DEFAULT 0,
    alamat VARCHAR(500) NULL,
    pembayaran VARCHAR(20) NOT NULL,
    status_bayar VARCHAR(20) NOT NULL DEFAULT 'Belum bayar',
    total INT UNSIGNED NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Pesanan diterima',
    dibuat_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(pelanggan_id) REFERENCES pelanggan(id),
    FOREIGN KEY(layanan_id) REFERENCES layanan(id),
    INDEX (status), INDEX (telepon)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ulasan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT UNSIGNED NOT NULL UNIQUE,
    rating TINYINT UNSIGNED NOT NULL,
    komentar VARCHAR(500),
    dibuat_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pesanan_id) REFERENCES pesanan(id)
);