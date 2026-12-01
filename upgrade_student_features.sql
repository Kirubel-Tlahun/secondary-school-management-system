-- Run once in phpMyAdmin after selecting management_school. Does not delete existing rows.
ALTER TABLE students
  ADD COLUMN date_of_birth DATE NULL,
  ADD COLUMN sex VARCHAR(20) NULL,
  ADD COLUMN phone VARCHAR(30) NULL,
  ADD COLUMN guardian_name VARCHAR(150) NULL,
  ADD COLUMN guardian_phone VARCHAR(30) NULL,
  ADD COLUMN address VARCHAR(255) NULL,
  ADD COLUMN fayda_id_encrypted TEXT NULL,
  ADD COLUMN fayda_id_last4 CHAR(4) NULL,
  ADD COLUMN fayda_front_path VARCHAR(255) NULL,
  ADD COLUMN fayda_back_path VARCHAR(255) NULL,
  ADD COLUMN profile_photo_path VARCHAR(255) NULL,
  ADD COLUMN profile_submitted_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS complaints (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_record_id INT NOT NULL,
  subject VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  director_response TEXT NULL,
  status ENUM('open','answered','closed') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  responded_at DATETIME NULL,
  CONSTRAINT fk_complaints_student FOREIGN KEY (student_record_id) REFERENCES students(id) ON DELETE RESTRICT,
  INDEX idx_complaints_status (status),
  INDEX idx_complaints_student (student_record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
