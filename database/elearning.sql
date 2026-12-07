-- RZQ EXAM (PHP) - Modul E-Learning (v5)
-- Dijalankan otomatis oleh core/Migrator.php (idempoten). Boleh juga diimpor manual lewat phpMyAdmin.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS elearning_courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  teacher_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_elc_subject (subject_id),
  KEY ix_elc_teacher (teacher_id),
  KEY ix_elc_status (status),
  CONSTRAINT fk_elc_subject FOREIGN KEY (subject_id) REFERENCES subjects(id),
  CONSTRAINT fk_elc_teacher FOREIGN KEY (teacher_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_course_classes (
  course_id INT NOT NULL,
  class_id INT NOT NULL,
  PRIMARY KEY (course_id, class_id),
  KEY ix_elcc_class (class_id),
  CONSTRAINT fk_elcc_course FOREIGN KEY (course_id) REFERENCES elearning_courses(id) ON DELETE CASCADE,
  CONSTRAINT fk_elcc_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_topics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  position INT NOT NULL DEFAULT 0,
  KEY ix_elt_course (course_id, position),
  CONSTRAINT fk_elt_course FOREIGN KEY (course_id) REFERENCES elearning_courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  topic_id INT NULL,
  item_type VARCHAR(20) NOT NULL DEFAULT 'text',
  title VARCHAR(200) NOT NULL,
  content LONGTEXT NULL,
  file_filename VARCHAR(255) NULL,
  file_original VARCHAR(255) NULL,
  url VARCHAR(500) NULL,
  exam_id INT NULL,
  due_at DATETIME NULL,
  max_score DOUBLE NOT NULL DEFAULT 100,
  position INT NOT NULL DEFAULT 0,
  published TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_eli_course (course_id, position),
  KEY ix_eli_topic (topic_id),
  KEY ix_eli_exam (exam_id),
  CONSTRAINT fk_eli_course FOREIGN KEY (course_id) REFERENCES elearning_courses(id) ON DELETE CASCADE,
  CONSTRAINT fk_eli_topic FOREIGN KEY (topic_id) REFERENCES elearning_topics(id) ON DELETE SET NULL,
  CONSTRAINT fk_eli_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_progress (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  student_id INT NOT NULL,
  first_viewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_viewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  UNIQUE KEY uq_elp_item_student (item_id, student_id),
  KEY ix_elp_student (student_id),
  CONSTRAINT fk_elp_item FOREIGN KEY (item_id) REFERENCES elearning_items(id) ON DELETE CASCADE,
  CONSTRAINT fk_elp_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  student_id INT NOT NULL,
  text_answer LONGTEXT NULL,
  file_filename VARCHAR(255) NULL,
  file_original VARCHAR(255) NULL,
  submitted_at DATETIME NOT NULL,
  score DOUBLE NULL,
  feedback TEXT NULL,
  graded_at DATETIME NULL,
  UNIQUE KEY uq_els_item_student (item_id, student_id),
  KEY ix_els_student (student_id),
  CONSTRAINT fk_els_item FOREIGN KEY (item_id) REFERENCES elearning_items(id) ON DELETE CASCADE,
  CONSTRAINT fk_els_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
