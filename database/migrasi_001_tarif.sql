-- Jalankan SEKALI pada database yang sudah ada, SEBELUM mengunggah kode baru.
-- Data lama tidak diubah: semua siswa yang sudah ada menjadi 'reguler' dengan tarif yang sama.
CREATE TABLE bimbel_ahha.master_tarif (
  id_tarif     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  jenis        ENUM('reguler','privat') NOT NULL,
  nama_tarif   VARCHAR(100) NOT NULL,
  nominal      DECIMAL(12,2) NOT NULL,
  status_tarif ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tarif (jenis, nama_tarif, nominal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

ALTER TABLE bimbel_ahha.siswa ADD COLUMN jenis_siswa ENUM('reguler','privat') NOT NULL DEFAULT 'reguler' AFTER jenis_kelamin;
ALTER TABLE bimbel_ahha.siswa ADD COLUMN id_tarif BIGINT UNSIGNED NULL AFTER jenis_siswa;
ALTER TABLE bimbel_ahha.siswa ADD INDEX idx_siswa_tarif (id_tarif);
ALTER TABLE bimbel_ahha.siswa ADD CONSTRAINT fk_siswa_tarif FOREIGN KEY (id_tarif) REFERENCES bimbel_ahha.master_tarif (id_tarif) ON DELETE RESTRICT;
