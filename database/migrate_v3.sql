-- Migrasi v3 (manual, opsional). Aplikasi menjalankan ini otomatis lewat core/Migrator.php.
-- Jalankan lewat phpMyAdmin HANYA bila hosting menolak ALTER TABLE dari aplikasi.
-- Abaikan error "Duplicate column name" / "Duplicate key name" bila sudah ada.
ALTER TABLE users ADD COLUMN last_gps_lat DOUBLE NULL;
ALTER TABLE users ADD COLUMN last_gps_lng DOUBLE NULL;
ALTER TABLE users ADD COLUMN last_gps_accuracy DOUBLE NULL;
ALTER TABLE users ADD COLUMN last_gps_at DATETIME NULL;
ALTER TABLE student_photos ADD COLUMN kind VARCHAR(20) NOT NULL DEFAULT 'snapshot';
ALTER TABLE student_photos ADD COLUMN face_score DOUBLE NULL;
ALTER TABLE student_photos ADD KEY ix_photos_session_kind (session_id, kind, captured_at);
CREATE TABLE IF NOT EXISTS student_gps_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  session_id INT NULL,
  lat DOUBLE NOT NULL,
  lng DOUBLE NOT NULL,
  accuracy DOUBLE NULL,
  source VARCHAR(20) NOT NULL DEFAULT 'exam',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_gpslog_session (session_id, created_at),
  KEY ix_gpslog_student (student_id, created_at),
  CONSTRAINT fk_gpslog_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_gpslog_session FOREIGN KEY (session_id) REFERENCES student_exam_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
