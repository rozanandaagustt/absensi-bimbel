-- Sistem Informasi Bimbel AHHA - skema untuk versi Vercel (TiDB Cloud / MySQL 8)
CREATE DATABASE IF NOT EXISTS bimbel_ahha CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bimbel_ahha;

CREATE TABLE users (
  id_user     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama        VARCHAR(100) NOT NULL,
  username    VARCHAR(50)  NOT NULL,
  password    VARCHAR(255) NOT NULL,
  role        ENUM('admin') NOT NULL DEFAULT 'admin',
  status      ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

CREATE TABLE master_tarif (
  id_tarif     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  jenis        ENUM('reguler','privat') NOT NULL,
  nama_tarif   VARCHAR(100) NOT NULL,
  nominal      DECIMAL(12,2) NOT NULL,
  status_tarif ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tarif (jenis, nama_tarif, nominal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

CREATE TABLE siswa (
  id_siswa        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_siswa      VARCHAR(100) NOT NULL,
  jenis_kelamin   ENUM('L','P') NOT NULL,
  jenis_siswa     ENUM('reguler','privat') NOT NULL DEFAULT 'reguler',
  id_tarif        BIGINT UNSIGNED NULL,
  alamat          TEXT NOT NULL,
  nama_wali       VARCHAR(100) NOT NULL,
  no_hp_wali      VARCHAR(20)  NOT NULL,
  tarif_pertemuan DECIMAL(12,2) NOT NULL,
  status_siswa    ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_siswa_nama (nama_siswa),
  KEY idx_siswa_status (status_siswa),
  KEY idx_siswa_tarif (id_tarif),
  CONSTRAINT fk_siswa_tarif FOREIGN KEY (id_tarif) REFERENCES master_tarif(id_tarif) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

-- Kolom *_otomatis menyimpan hasil API/akhir pekan, terpisah dari keputusan admin.
CREATE TABLE kalender_bimbel (
  id_kalender     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tanggal         DATE NOT NULL,
  status_hari     ENUM('masuk','libur') NOT NULL DEFAULT 'masuk',
  jenis_libur     VARCHAR(50)  NULL,
  nama_libur      VARCHAR(150) NULL,
  sumber          ENUM('otomatis','admin') NOT NULL DEFAULT 'otomatis',
  status_otomatis ENUM('masuk','libur') NOT NULL DEFAULT 'masuk',
  jenis_otomatis  VARCHAR(50)  NULL,
  nama_otomatis   VARCHAR(150) NULL,
  id_user         BIGINT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_kalender_tanggal (tanggal),
  CONSTRAINT fk_kalender_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

CREATE TABLE presensi_siswa (
  id_presensi         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_siswa            BIGINT UNSIGNED NOT NULL,
  tanggal             DATE NOT NULL,
  jam_presensi        TIME NULL,
  status_kehadiran    ENUM('hadir','izin','sakit','alpa') NOT NULL,
  tarif_saat_presensi DECIMAL(12,2) NOT NULL,
  id_user             BIGINT UNSIGNED NOT NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_presensi_siswa_tanggal (id_siswa, tanggal),
  KEY idx_presensi_tanggal (tanggal),
  CONSTRAINT fk_presensi_siswa FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE RESTRICT,
  CONSTRAINT fk_presensi_user  FOREIGN KEY (id_user)  REFERENCES users(id_user)  ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

CREATE TABLE pembayaran (
  id_pembayaran      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kode_pembayaran    VARCHAR(30) NOT NULL,
  id_siswa           BIGINT UNSIGNED NOT NULL,
  tanggal_pembayaran DATETIME NOT NULL,
  jumlah_bayar       DECIMAL(12,2) NOT NULL,
  metode_pembayaran  ENUM('harian','sekaligus') NOT NULL,
  keterangan         TEXT NULL,
  id_user            BIGINT UNSIGNED NOT NULL,
  -- Mencegah transaksi ganda akibat klik dua kali atau kirim ulang dari aplikasi mobile.
  kunci_idempoten    VARCHAR(64) NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pembayaran_kode (kode_pembayaran),
  UNIQUE KEY uq_pembayaran_idempoten (kunci_idempoten),
  KEY idx_pembayaran_siswa (id_siswa, tanggal_pembayaran),
  KEY idx_pembayaran_tanggal (tanggal_pembayaran),
  CONSTRAINT fk_pembayaran_siswa FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE RESTRICT,
  CONSTRAINT fk_pembayaran_user  FOREIGN KEY (id_user)  REFERENCES users(id_user)  ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

CREATE TABLE detail_pembayaran (
  id_detail      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_pembayaran  BIGINT UNSIGNED NOT NULL,
  id_presensi    BIGINT UNSIGNED NOT NULL,
  jumlah_dibayar DECIMAL(12,2) NOT NULL,
  UNIQUE KEY uq_detail (id_pembayaran, id_presensi),
  KEY idx_detail_presensi (id_presensi),
  CONSTRAINT fk_detail_pembayaran FOREIGN KEY (id_pembayaran) REFERENCES pembayaran(id_pembayaran) ON DELETE RESTRICT,
  CONSTRAINT fk_detail_presensi   FOREIGN KEY (id_presensi)   REFERENCES presensi_siswa(id_presensi) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

CREATE TABLE pengaturan (
  id_pengaturan    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_pengaturan  VARCHAR(100) NOT NULL,
  nilai_pengaturan TEXT NOT NULL,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pengaturan_nama (nama_pengaturan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

CREATE TABLE api_tokens (
  id_token   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_user    BIGINT UNSIGNED NOT NULL,
  token_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_token_hash (token_hash),
  KEY idx_token_user (id_user),
  CONSTRAINT fk_token_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

-- Untuk pembatasan percobaan login.
CREATE TABLE percobaan_login (
  id_percobaan BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username     VARCHAR(50) NOT NULL,
  alamat_ip    VARCHAR(45) NOT NULL,
  waktu        DATETIME NOT NULL,
  KEY idx_percobaan (alamat_ip, username, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

-- Session login web (Vercel tidak menyimpan berkas antar permintaan).
CREATE TABLE sesi (
  id_sesi    VARCHAR(128) NOT NULL PRIMARY KEY,
  data       MEDIUMBLOB NOT NULL,
  diperbarui INT UNSIGNED NOT NULL,
  KEY idx_sesi_waktu (diperbarui)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pengaturan awal. Akun admin TIDAK dibuat di sini: dibuat otomatis saat login pertama
-- memakai environment variable ADMIN_PASSWORD.
INSERT INTO pengaturan (nama_pengaturan, nilai_pengaturan) VALUES
('nama_bimbel', 'Bimbel AHHA'),
('alamat_bimbel', 'Jl. Contoh No. 1'),
('telepon_bimbel', '0812-0000-0000'),
('tarif_default', '15000');
