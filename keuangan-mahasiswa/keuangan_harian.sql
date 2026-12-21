-- =========================================================
-- DATABASE: keuangan_harian
-- Aplikasi Pencatatan Keuangan Harian Mahasiswa
-- Untuk MySQL / MariaDB (Laragon). Cara pakai: lihat bagian bawah file.
-- =========================================================

DROP DATABASE IF EXISTS keuangan_harian;
CREATE DATABASE keuangan_harian
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE keuangan_harian;

-- ---------------------------------------------------------
-- 1. PENGGUNA  (pengganti localStorage "pengguna")
--    Dipakai oleh halaman Registrasi dan Login.
--    Kolom password_hash diisi dengan password_hash() di PHP,
--    JANGAN simpan password asli.
-- ---------------------------------------------------------
CREATE TABLE pengguna (
  id_pengguna    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  nama_lengkap   VARCHAR(100)  NOT NULL,
  username       VARCHAR(50)   NOT NULL,
  password_hash  VARCHAR(255)  NOT NULL,
  dibuat_pada    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pengguna),
  UNIQUE KEY uq_pengguna_username (username)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- 2. KATEGORI  (pengganti localStorage "kategori_<username>")
--    Setiap kategori milik satu pengguna.
--    Nama kategori tidak boleh kembar untuk jenis yang sama.
-- ---------------------------------------------------------
CREATE TABLE kategori (
  id_kategori   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  id_pengguna   INT UNSIGNED  NOT NULL,
  nama          VARCHAR(100)  NOT NULL,
  jenis         ENUM('Pemasukan','Pengeluaran') NOT NULL,
  PRIMARY KEY (id_kategori),
  UNIQUE KEY uq_kategori (id_pengguna, jenis, nama),
  CONSTRAINT fk_kategori_pengguna
    FOREIGN KEY (id_pengguna) REFERENCES pengguna (id_pengguna)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- 3. TRANSAKSI  (pengganti localStorage "transaksi_<username>")
--    RESTRICT pada id_kategori = kategori yang masih dipakai
--    transaksi tidak bisa dihapus (sama seperti aturan di aplikasi.js).
--    Mengubah nama kategori otomatis ikut berubah, karena transaksi
--    hanya menyimpan id_kategori.
-- ---------------------------------------------------------
CREATE TABLE transaksi (
  id_transaksi  INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  id_pengguna   INT UNSIGNED   NOT NULL,
  id_kategori   INT UNSIGNED   NOT NULL,
  tanggal       DATE           NOT NULL,
  nominal       DECIMAL(15,2)  NOT NULL,
  keterangan    VARCHAR(255)   NOT NULL DEFAULT '',
  dibuat_pada   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_transaksi),
  KEY idx_transaksi_pengguna_tanggal (id_pengguna, tanggal),
  KEY idx_transaksi_kategori (id_kategori),
  CONSTRAINT chk_nominal_positif CHECK (nominal > 0),
  CONSTRAINT fk_transaksi_pengguna
    FOREIGN KEY (id_pengguna) REFERENCES pengguna (id_pengguna)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_transaksi_kategori
    FOREIGN KEY (id_kategori) REFERENCES kategori (id_kategori)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- VIEW: transaksi lengkap dengan nama kategori dan jenis
-- (dipakai untuk Dashboard, halaman Transaksi, dan Laporan)
-- ---------------------------------------------------------
CREATE VIEW v_transaksi AS
SELECT t.id_transaksi,
       t.id_pengguna,
       t.tanggal,
       k.jenis,
       k.id_kategori,
       k.nama AS kategori,
       t.nominal,
       t.keterangan
FROM transaksi t
JOIN kategori k ON k.id_kategori = t.id_kategori;

-- ---------------------------------------------------------
-- DATA CONTOH (mengikuti data awal di aplikasi.js)
-- Akun demo:  username = demo , password = demo123
-- (hash di bawah adalah bcrypt dari "demo123", cocok dengan
--  password_verify() di PHP)
-- ---------------------------------------------------------
INSERT INTO pengguna (nama_lengkap, username, password_hash) VALUES
('Pengguna Demo', 'demo', '$2y$10$.P4tj89xwCa6bq8wjn.0XuwmMgQopzAvUGdAgIQzxOAKiwx41jTX6');

INSERT INTO kategori (id_pengguna, nama, jenis) VALUES
(1, 'Uang Saku',     'Pemasukan'),
(1, 'Freelance',     'Pemasukan'),
(1, 'Beasiswa',      'Pemasukan'),
(1, 'Makan & Minum', 'Pengeluaran'),
(1, 'Transportasi',  'Pengeluaran'),
(1, 'Hiburan',       'Pengeluaran');

INSERT INTO transaksi (id_pengguna, id_kategori, tanggal, nominal, keterangan) VALUES
(1, 4, '2024-06-12',  25000, 'Makan siang kantin'),
(1, 1, '2024-06-11', 300000, 'Uang saku mingguan'),
(1, 5, '2024-06-10',  15000, 'Ongkos ke kampus'),
(1, 2, '2024-06-09', 250000, 'Desain poster');

-- ---------------------------------------------------------
-- CONTOH QUERY (padanan fungsi di aplikasi.js)
-- ---------------------------------------------------------
-- Dashboard: total pemasukan, pengeluaran, saldo
--   SELECT SUM(CASE WHEN jenis='Pemasukan'   THEN nominal ELSE 0 END) AS total_masuk,
--          SUM(CASE WHEN jenis='Pengeluaran' THEN nominal ELSE 0 END) AS total_keluar,
--          SUM(CASE WHEN jenis='Pemasukan' THEN nominal ELSE -nominal END) AS saldo
--   FROM v_transaksi WHERE id_pengguna = ?;
--
-- Dashboard: 5 transaksi terbaru
--   SELECT * FROM v_transaksi WHERE id_pengguna = ?
--   ORDER BY tanggal DESC, id_transaksi DESC LIMIT 5;
--
-- Laporan: rekap per bulan + kategori
--   SELECT DATE_FORMAT(tanggal,'%Y-%m') AS bulan, kategori,
--          COUNT(*) AS jumlah, SUM(nominal) AS total
--   FROM v_transaksi
--   WHERE id_pengguna = ? AND jenis = 'Pemasukan'
--   GROUP BY bulan, kategori
--   ORDER BY bulan DESC, total DESC;
--
-- =========================================================
-- CARA IMPOR DI LARAGON
--  1. Start All di Laragon.
--  2. Menu > MySQL > HeidiSQL (atau buka http://localhost/phpmyadmin).
--  3. Buka file ini lalu jalankan (F9), atau lewat terminal Laragon:
--        mysql -u root < keuangan_harian.sql
-- =========================================================
