-- v6: mode GPS (nonaktif/opsional/wajib) dan tabel lisensi.
-- Biasanya dijalankan otomatis oleh core/Migrator.php. Manual lewat phpMyAdmin bila hosting menolak ALTER otomatis.
-- (Jalankan baris ALTER hanya sekali; abaikan error "Duplicate column" bila sudah ada.)
ALTER TABLE school_settings ADD COLUMN gps_mode VARCHAR(10) NULL;

CREATE TABLE IF NOT EXISTS app_license (
  id TINYINT NOT NULL PRIMARY KEY,
  install_id VARCHAR(40) NOT NULL,
  license_key TEXT NULL,
  activated_at DATETIME NULL,
  trial_started_at DATETIME NOT NULL,
  trial_sig VARCHAR(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
