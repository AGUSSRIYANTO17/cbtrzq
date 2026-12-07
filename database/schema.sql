-- RZQ EXAM (versi PHP) - skema MySQL 8 / MariaDB 10.4+
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(30) NOT NULL,
  label VARCHAR(60) NOT NULL,
  UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS classes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  major VARCHAR(120) NULL,
  grade_level VARCHAR(20) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_classes_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS academic_years (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(20) NOT NULL,
  semester VARCHAR(20) NOT NULL DEFAULT 'Ganjil',
  active TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(80) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role_id INT NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 1,
  photo_filename VARCHAR(255) NULL,
  last_login_at DATETIME NULL,
  last_gps_lat DOUBLE NULL,
  last_gps_lng DOUBLE NULL,
  last_gps_accuracy DOUBLE NULL,
  last_gps_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email),
  KEY ix_users_full_name (full_name),
  KEY ix_users_role_id (role_id),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nis VARCHAR(50) NOT NULL,
  class_id INT NOT NULL,
  gender VARCHAR(20) NULL,
  UNIQUE KEY uq_students_user (user_id),
  UNIQUE KEY uq_students_nis (nis),
  KEY ix_students_class (class_id),
  CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_students_class FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS teachers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nip VARCHAR(50) NULL,
  phone VARCHAR(30) NULL,
  UNIQUE KEY uq_teachers_user (user_id),
  UNIQUE KEY uq_teachers_nip (nip),
  CONSTRAINT fk_teachers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  default_kkm DOUBLE NOT NULL DEFAULT 75,
  kelompok VARCHAR(5) NOT NULL DEFAULT 'A',
  teacher_id INT NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_subjects_code (code),
  KEY ix_subjects_name (name),
  KEY ix_subjects_teacher (teacher_id),
  CONSTRAINT fk_subjects_teacher FOREIGN KEY (teacher_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exams (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  subject_id INT NOT NULL,
  teacher_id INT NOT NULL,
  academic_year_id INT NULL,
  semester VARCHAR(20) NOT NULL DEFAULT 'Ganjil',
  category VARCHAR(30) NOT NULL DEFAULT 'Ulangan Harian',
  start_at DATETIME NULL,
  end_at DATETIME NULL,
  duration_minutes INT NOT NULL DEFAULT 60,
  question_limit INT NOT NULL DEFAULT 0,
  kkm DOUBLE NOT NULL DEFAULT 75,
  token VARCHAR(30) NOT NULL,
  token_mode VARCHAR(20) NOT NULL DEFAULT 'fixed',
  token_refresh_minutes INT NOT NULL DEFAULT 10,
  status VARCHAR(30) NOT NULL DEFAULT 'draft',
  max_violations INT NOT NULL DEFAULT 3,
  violation_settings TEXT NOT NULL,
  max_attempts INT NOT NULL DEFAULT 1,
  attempt_score_mode VARCHAR(20) NOT NULL DEFAULT 'highest',
  show_score TINYINT(1) NOT NULL DEFAULT 1,
  random_questions TINYINT(1) NOT NULL DEFAULT 1,
  random_options TINYINT(1) NOT NULL DEFAULT 1,
  allow_previous TINYINT(1) NOT NULL DEFAULT 1,
  fullscreen_required TINYINT(1) NOT NULL DEFAULT 1,
  camera_enabled TINYINT(1) NOT NULL DEFAULT 0,
  score_model VARCHAR(20) NOT NULL DEFAULT 'standard',
  group_sections TINYINT(1) NOT NULL DEFAULT 0,
  partial_credit TINYINT(1) NULL,
  instructions TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_exams_title (title),
  KEY ix_exams_subject (subject_id),
  KEY ix_exams_teacher (teacher_id),
  KEY ix_exams_status (status),
  CONSTRAINT fk_exams_subject FOREIGN KEY (subject_id) REFERENCES subjects(id),
  CONSTRAINT fk_exams_teacher FOREIGN KEY (teacher_id) REFERENCES users(id),
  CONSTRAINT fk_exams_year FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exam_classes (
  exam_id INT NOT NULL,
  class_id INT NOT NULL,
  PRIMARY KEY (exam_id, class_id),
  CONSTRAINT fk_examclasses_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
  CONSTRAINT fk_examclasses_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exam_excluded_students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exam_id INT NOT NULL,
  student_id INT NOT NULL,
  UNIQUE KEY uq_exam_excluded (exam_id, student_id),
  KEY ix_excl_student (student_id),
  CONSTRAINT fk_excl_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
  CONSTRAINT fk_excl_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  class_id INT NULL,
  teacher_id INT NOT NULL,
  material VARCHAR(200) NULL,
  question_type VARCHAR(40) NOT NULL DEFAULT 'single_choice',
  text LONGTEXT NOT NULL,
  image_filename VARCHAR(255) NULL,
  audio_filename VARCHAR(255) NULL,
  answer_key TEXT NULL,
  weight DOUBLE NOT NULL DEFAULT 1,
  difficulty VARCHAR(30) NOT NULL DEFAULT 'sedang',
  explanation TEXT NULL,
  category_labels TEXT NULL,
  passage_id INT NULL,
  section VARCHAR(40) NULL,
  indicator TEXT NULL,
  cognitive_level VARCHAR(20) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_questions_subject (subject_id),
  KEY ix_questions_class (class_id),
  KEY ix_questions_teacher (teacher_id),
  KEY ix_questions_type (question_type),
  KEY ix_questions_passage (passage_id),
  CONSTRAINT fk_questions_subject FOREIGN KEY (subject_id) REFERENCES subjects(id),
  CONSTRAINT fk_questions_class FOREIGN KEY (class_id) REFERENCES classes(id),
  CONSTRAINT fk_questions_teacher FOREIGN KEY (teacher_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS question_options (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question_id INT NOT NULL,
  label VARCHAR(10) NOT NULL,
  text TEXT NULL,
  image_filename VARCHAR(255) NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  position INT NOT NULL DEFAULT 0,
  match_key VARCHAR(500) NULL,
  KEY ix_options_question (question_id),
  CONSTRAINT fk_options_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exam_questions (
  exam_id INT NOT NULL,
  question_id INT NOT NULL,
  position INT NOT NULL DEFAULT 0,
  weight_override DOUBLE NULL,
  PRIMARY KEY (exam_id, question_id),
  CONSTRAINT fk_eq_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
  CONSTRAINT fk_eq_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_exam_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exam_id INT NOT NULL,
  student_id INT NOT NULL,
  attempt_number INT NOT NULL DEFAULT 1,
  started_at DATETIME NOT NULL,
  deadline_at DATETIME NOT NULL,
  submitted_at DATETIME NULL,
  last_seen_at DATETIME NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'in_progress',
  score DOUBLE NOT NULL DEFAULT 0,
  max_score DOUBLE NOT NULL DEFAULT 0,
  percentage DOUBLE NOT NULL DEFAULT 0,
  correct_count INT NOT NULL DEFAULT 0,
  wrong_count INT NOT NULL DEFAULT 0,
  blank_count INT NOT NULL DEFAULT 0,
  violation_count INT NOT NULL DEFAULT 0,
  ip_address VARCHAR(100) NULL,
  user_agent VARCHAR(500) NULL,
  device_token VARCHAR(120) NOT NULL,
  question_order TEXT NULL,
  option_order TEXT NULL,
  lock_reason VARCHAR(255) NULL,
  gps_lat DOUBLE NULL,
  gps_lng DOUBLE NULL,
  gps_accuracy DOUBLE NULL,
  gps_updated_at DATETIME NULL,
  gps_denied TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_exam_student_attempt (exam_id, student_id, attempt_number),
  KEY ix_session_exam_status (exam_id, status),
  KEY ix_session_student_exam_attempt (student_id, exam_id, attempt_number),
  KEY ix_session_status (status),
  CONSTRAINT fk_sessions_exam FOREIGN KEY (exam_id) REFERENCES exams(id),
  CONSTRAINT fk_sessions_student FOREIGN KEY (student_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_answers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT NOT NULL,
  question_id INT NOT NULL,
  answer_text LONGTEXT NULL,
  doubtful TINYINT(1) NOT NULL DEFAULT 0,
  is_correct TINYINT(1) NULL,
  auto_score DOUBLE NOT NULL DEFAULT 0,
  manual_score DOUBLE NULL,
  saved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_session_question_answer (session_id, question_id),
  KEY ix_answers_question (question_id),
  CONSTRAINT fk_answers_session FOREIGN KEY (session_id) REFERENCES student_exam_sessions(id) ON DELETE CASCADE,
  CONSTRAINT fk_answers_question FOREIGN KEY (question_id) REFERENCES questions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS violations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT NOT NULL,
  violation_type VARCHAR(80) NOT NULL,
  detail VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_violations_session (session_id),
  KEY ix_violations_type (violation_type),
  CONSTRAINT fk_violations_session FOREIGN KEY (session_id) REFERENCES student_exam_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS camera_recordings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT NOT NULL,
  segment_index INT NOT NULL,
  client_segment_id VARCHAR(80) NOT NULL,
  filename VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL DEFAULT 'video/webm',
  has_audio TINYINT(1) NOT NULL DEFAULT 0,
  size_bytes INT NOT NULL DEFAULT 0,
  started_at DATETIME NULL,
  ended_at DATETIME NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_recording_filename (filename),
  UNIQUE KEY uq_recording_client_segment (session_id, client_segment_id),
  KEY ix_recordings_session (session_id),
  CONSTRAINT fk_recordings_session FOREIGN KEY (session_id) REFERENCES student_exam_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT NOT NULL,
  client_photo_id VARCHAR(80) NOT NULL,
  filename VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL DEFAULT 'image/jpeg',
  size_bytes INT NOT NULL DEFAULT 0,
  kind VARCHAR(20) NOT NULL DEFAULT 'snapshot',
  face_score DOUBLE NULL,
  captured_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_photo_filename (filename),
  UNIQUE KEY uq_photo_client (session_id, client_photo_id),
  KEY ix_photos_session (session_id),
  KEY ix_photos_session_kind (session_id, kind, captured_at),
  CONSTRAINT fk_photos_session FOREIGN KEY (session_id) REFERENCES student_exam_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS login_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  username_attempt VARCHAR(100) NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  ip_address VARCHAR(100) NULL,
  user_agent VARCHAR(500) NULL,
  gps_lat DOUBLE NULL,
  gps_lng DOUBLE NULL,
  gps_accuracy DOUBLE NULL,
  gps_denied TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_loginlogs_user (user_id),
  KEY ix_loginlogs_attempt (username_attempt, success, created_at),
  CONSTRAINT fk_loginlogs_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_activities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  session_id INT NULL,
  exam_id INT NULL,
  activity_type VARCHAR(80) NOT NULL,
  detail VARCHAR(500) NULL,
  ip_address VARCHAR(100) NULL,
  user_agent VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_act_student (student_id),
  KEY ix_act_session (session_id),
  KEY ix_act_exam (exam_id),
  KEY ix_act_type (activity_type),
  KEY ix_act_created (created_at),
  CONSTRAINT fk_act_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_act_session FOREIGN KEY (session_id) REFERENCES student_exam_sessions(id) ON DELETE SET NULL,
  CONSTRAINT fk_act_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS school_settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  school_name VARCHAR(200) NOT NULL DEFAULT 'Nama Sekolah',
  school_address TEXT NULL,
  school_city VARCHAR(120) NULL,
  npsn VARCHAR(30) NULL,
  school_phone VARCHAR(50) NULL,
  school_email VARCHAR(150) NULL,
  school_website VARCHAR(150) NULL,
  principal_name VARCHAR(150) NULL,
  principal_nip VARCHAR(80) NULL,
  committee_chair_name VARCHAR(150) NULL,
  committee_chair_nip VARCHAR(80) NULL,
  logo_filename VARCHAR(255) NULL,
  kop_line1 VARCHAR(200) NULL,
  kop_line2 VARCHAR(200) NULL,
  kop_line3 VARCHAR(200) NULL,
  kop_address_override TEXT NULL,
  kop_show_logo TINYINT(1) NOT NULL DEFAULT 1,
  kop_logo_right_filename VARCHAR(255) NULL,
  active_semester VARCHAR(20) NOT NULL DEFAULT 'Ganjil',
  gps_mode VARCHAR(10) NULL,
  app_logo_filename VARCHAR(255) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_license (
  id TINYINT NOT NULL PRIMARY KEY,
  install_id VARCHAR(40) NOT NULL,
  license_key TEXT NULL,
  activated_at DATETIME NULL,
  trial_started_at DATETIME NOT NULL,
  trial_sig VARCHAR(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

SET FOREIGN_KEY_CHECKS = 1;

INSERT IGNORE INTO roles (name, label) VALUES
  ('administrator', 'Administrator'),
  ('teacher', 'Guru'),
  ('proctor', 'Pengawas / Proktor'),
  ('student', 'Siswa');

INSERT IGNORE INTO school_settings (id, school_name) VALUES (1, 'Nama Sekolah');

CREATE TABLE IF NOT EXISTS server_samples (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ts DATETIME NOT NULL,
  cpu_pct DOUBLE NULL,
  ram_pct DOUBLE NULL,
  db_ms DOUBLE NULL,
  online INT NOT NULL DEFAULT 0,
  KEY ix_samples_ts (ts)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
