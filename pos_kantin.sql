
CREATE DATABASE IF NOT EXISTS pos_kantin
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pos_kantin;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detail_transaksi;
DROP TABLE IF EXISTS transaksi;
DROP TABLE IF EXISTS barang;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id_user        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_lengkap   VARCHAR(100) NOT NULL,
  username       VARCHAR(50)  NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  role ENUM('admin','owner','kasir','pelanggan')
NOT NULL DEFAULT 'pelanggan','kasir',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id_kategori    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_kategori  VARCHAR(100) NOT NULL,
  deskripsi      VARCHAR(255) NULL,
  PRIMARY KEY (id_kategori),
  UNIQUE KEY uq_kategori_nama (nama_kategori)
) ENGINE=InnoDB;

CREATE TABLE barang (
  id_barang      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_kategori    INT UNSIGNED NOT NULL,
  kode_barang    VARCHAR(30)  NOT NULL,
  nama_barang    VARCHAR(150) NOT NULL,
  harga          DECIMAL(12,2) NOT NULL DEFAULT 0,
  stok           INT NOT NULL DEFAULT 0,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_barang),
  UNIQUE KEY uq_barang_kode (kode_barang),
  CONSTRAINT fk_barang_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori (id_kategori) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE transaksi (
  id_transaksi   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user        INT UNSIGNED NOT NULL,
  no_nota        VARCHAR(30)  NOT NULL,
  tanggal        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total_belanja  DECIMAL(12,2) NOT NULL DEFAULT 0,
  diskon         DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_bayar    DECIMAL(12,2) NOT NULL DEFAULT 0,
  nominal_bayar  DECIMAL(12,2) NOT NULL DEFAULT 0,
  kembalian      DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_transaksi),
  UNIQUE KEY uq_transaksi_nota (no_nota),
  CONSTRAINT fk_transaksi_user FOREIGN KEY (id_user)
    REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE detail_transaksi (
  id_detail      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_transaksi   INT UNSIGNED NOT NULL,
  id_barang      INT UNSIGNED NOT NULL,
  harga_satuan   DECIMAL(12,2) NOT NULL,
  jumlah         INT NOT NULL,
  subtotal       DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id_detail),
  CONSTRAINT fk_detail_transaksi FOREIGN KEY (id_transaksi)
    REFERENCES transaksi (id_transaksi) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_barang FOREIGN KEY (id_barang)
    REFERENCES barang (id_barang) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO users (nama_lengkap, username, password_hash, role) VALUES
('Administrator',  'admin', '$2y$12$g3w2Y2UeEo.trmO59EHAv.U8VRaVpZA/hpzdVl8o/x/.4Ep/vECCO', 'admin'),
('Pemilik Kantin', 'owner', '$2y$12$Zs16t61EKouGdOc35m5aneXoQfQABJrlAjFgL6QqAI9zKs2si0o/G', 'owner'),
('Kasir Kantin',   'kasir', '$2y$12$Cjkcv.XP89YFl0m356cDQuuDBuNKzqYjXWlFJSFStOxAsO3CJInwi', 'kasir');

INSERT INTO kategori (nama_kategori, deskripsi) VALUES
('Makanan', 'Makanan berat dan ringan'),
('Minuman', 'Minuman dingin dan panas'),
('Snack',   'Camilan kemasan'),
('ATK',     'Alat tulis kantin/koperasi');

INSERT INTO barang (id_kategori, kode_barang, nama_barang, harga, stok) VALUES
(1, 'MKN-001', 'Nasi Goreng',    12000, 30),
(1, 'MKN-002', 'Mie Ayam',       10000, 25),
(2, 'MNM-001', 'Es Teh Manis',    4000, 50),
(2, 'MNM-002', 'Air Mineral',     3000, 80),
(3, 'SNK-001', 'Keripik Kentang', 7000, 40),
(4, 'ATK-001', 'Pulpen',          3500, 60);
