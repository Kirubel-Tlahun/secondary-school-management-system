CREATE DATABASE IF NOT EXISTS secondary_school
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE secondary_school;

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(30) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    grade TINYINT NOT NULL,
    section VARCHAR(20) NOT NULL,
    enrollment_status ENUM('active','graduated','withdrawn','suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CHECK (grade BETWEEN 9 AND 12)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_record_id INT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('director','student') NOT NULL,
    must_change_password BOOLEAN NOT NULL DEFAULT TRUE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_student FOREIGN KEY (student_record_id)
      REFERENCES students(id) ON DELETE RESTRICT,
    CHECK (
      (role = 'director' AND student_record_id IS NULL)
      OR (role = 'student' AND student_record_id IS NOT NULL)
    )
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS academic_years (
    id INT AUTO_INCREMENT PRIMARY KEY,
    year_name VARCHAR(30) NOT NULL UNIQUE,
    is_current BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_record_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    grade TINYINT NOT NULL,
    section VARCHAR(20) NOT NULL,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('registered','cancelled') NOT NULL DEFAULT 'registered',
    UNIQUE KEY unique_student_year (student_record_id, academic_year_id),
    CONSTRAINT fk_reg_student FOREIGN KEY (student_record_id)
      REFERENCES students(id) ON DELETE RESTRICT,
    CONSTRAINT fk_reg_year FOREIGN KEY (academic_year_id)
      REFERENCES academic_years(id) ON DELETE RESTRICT,
    CHECK (grade BETWEEN 9 AND 12)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_name VARCHAR(100) NOT NULL,
    grade TINYINT NOT NULL,
    UNIQUE KEY unique_subject_grade (subject_name, grade),
    CHECK (grade BETWEEN 9 AND 12)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_record_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    subject_id INT NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_student_year_subject (student_record_id, academic_year_id, subject_id),
    CONSTRAINT fk_result_student FOREIGN KEY (student_record_id)
      REFERENCES students(id) ON DELETE RESTRICT,
    CONSTRAINT fk_result_year FOREIGN KEY (academic_year_id)
      REFERENCES academic_years(id) ON DELETE RESTRICT,
    CONSTRAINT fk_result_subject FOREIGN KEY (subject_id)
      REFERENCES subjects(id) ON DELETE RESTRICT,
    CHECK (score BETWEEN 0 AND 100)
) ENGINE=InnoDB;

INSERT IGNORE INTO academic_years (year_name, is_current) VALUES ('2026/2027', TRUE);
