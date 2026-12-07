-- Migrasi v2 (manual, opsional). Aplikasi menjalankan ini otomatis lewat core/Migrator.php.
-- Jalankan lewat phpMyAdmin HANYA bila hosting menolak ALTER TABLE dari aplikasi.
-- Abaikan error "Duplicate column name" bila kolom sudah ada.
ALTER TABLE questions ADD COLUMN indicator TEXT NULL;
ALTER TABLE questions ADD COLUMN cognitive_level VARCHAR(20) NULL;
ALTER TABLE school_settings ADD COLUMN kop_line1 VARCHAR(200) NULL;
ALTER TABLE school_settings ADD COLUMN kop_line2 VARCHAR(200) NULL;
ALTER TABLE school_settings ADD COLUMN kop_line3 VARCHAR(200) NULL;
ALTER TABLE school_settings ADD COLUMN kop_address_override TEXT NULL;
ALTER TABLE school_settings ADD COLUMN kop_show_logo TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE school_settings ADD COLUMN kop_logo_right_filename VARCHAR(255) NULL;
ALTER TABLE question_options MODIFY COLUMN match_key VARCHAR(500) NULL;
CREATE TABLE IF NOT EXISTS exam_event_reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exam_id INT NOT NULL,
  class_id INT NOT NULL DEFAULT 0,
  room VARCHAR(100) NULL,
  session_label VARCHAR(50) NULL,
  exam_date DATE NULL,
  time_start VARCHAR(10) NULL,
  time_end VARCHAR(10) NULL,
  proctor1_name VARCHAR(150) NULL,
  proctor1_nip VARCHAR(80) NULL,
  proctor2_name VARCHAR(150) NULL,
  proctor2_nip VARCHAR(80) NULL,
  notes TEXT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_event_exam_class (exam_id, class_id),
  CONSTRAINT fk_event_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
