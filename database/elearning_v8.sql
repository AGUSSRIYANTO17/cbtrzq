-- RZQ EXAM v8 - E-Learning lengkap: pengumuman, diskusi, presensi pertemuan (idempoten)
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS elearning_announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  author_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  body TEXT NULL,
  pinned TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  KEY ix_ela_course (course_id, pinned, created_at),
  CONSTRAINT fk_ela_course FOREIGN KEY (course_id) REFERENCES elearning_courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  user_id INT NOT NULL,
  parent_id INT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  KEY ix_elcm_item (item_id, created_at),
  CONSTRAINT fk_elcm_item FOREIGN KEY (item_id) REFERENCES elearning_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_attendance_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  meeting_date DATE NOT NULL,
  created_at DATETIME NOT NULL,
  KEY ix_elas_course (course_id, meeting_date),
  CONSTRAINT fk_elas_course FOREIGN KEY (course_id) REFERENCES elearning_courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT NOT NULL,
  student_id INT NOT NULL,
  status CHAR(1) NOT NULL DEFAULT 'H',
  note VARCHAR(200) NULL,
  UNIQUE KEY uq_ela_att (session_id, student_id),
  KEY ix_ela_att_student (student_id),
  CONSTRAINT fk_ela_att_session FOREIGN KEY (session_id) REFERENCES elearning_attendance_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
