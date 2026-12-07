-- v7: wacana/stimulus bersama (TKA & TOEFL), bagian soal, model skor TOEFL ITP, nilai sebagian per ujian.
-- Biasanya dijalankan otomatis oleh core/Migrator.php. Manual lewat phpMyAdmin bila hosting menolak ALTER otomatis.
-- (Jalankan tiap ALTER hanya sekali; abaikan error "Duplicate column" bila sudah ada.)
CREATE TABLE IF NOT EXISTS question_passages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  teacher_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'reading',
  content LONGTEXT NULL,
  image_filename VARCHAR(255) NULL,
  audio_filename VARCHAR(255) NULL,
  audio_max_plays INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_passages_subject (subject_id),
  KEY ix_passages_teacher (teacher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE questions ADD COLUMN passage_id INT NULL;
ALTER TABLE questions ADD COLUMN section VARCHAR(40) NULL;
ALTER TABLE questions ADD KEY ix_questions_passage (passage_id);
ALTER TABLE exams ADD COLUMN score_model VARCHAR(20) NOT NULL DEFAULT 'standard';
ALTER TABLE exams ADD COLUMN group_sections TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE exams ADD COLUMN partial_credit TINYINT(1) NULL;
ALTER TABLE school_settings ADD COLUMN app_logo_filename VARCHAR(255) NULL;
CREATE TABLE IF NOT EXISTS server_samples (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ts DATETIME NOT NULL,
  cpu_pct DOUBLE NULL,
  ram_pct DOUBLE NULL,
  db_ms DOUBLE NULL,
  online INT NOT NULL DEFAULT 0,
  KEY ix_samples_ts (ts)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
