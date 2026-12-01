-- PHASE 1 / STEP 1: Teacher management database upgrade
-- BACK UP management_school before running this migration.
-- Run this file ONCE in phpMyAdmin after selecting management_school.
-- Existing director/student rows and data are not deleted or rewritten.

CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_code VARCHAR(30) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    sex VARCHAR(20) DEFAULT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    qualification VARCHAR(150) DEFAULT NULL,
    specialization VARCHAR(150) DEFAULT NULL,
    hire_date DATE DEFAULT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE users
    MODIFY role ENUM('director','student','teacher') NOT NULL,
    ADD COLUMN teacher_record_id INT NULL AFTER student_record_id,
    ADD UNIQUE KEY uq_users_teacher_record (teacher_record_id),
    ADD CONSTRAINT fk_users_teacher_record
        FOREIGN KEY (teacher_record_id) REFERENCES teachers(id)
        ON DELETE RESTRICT;
