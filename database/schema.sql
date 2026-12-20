-- Campus Complaint and Maintenance Management System
-- MySQL / MariaDB schema: 3 tables

CREATE DATABASE IF NOT EXISTS campus_complaints
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE campus_complaints;

CREATE TABLE IF NOT EXISTS users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(80)  NOT NULL,
  email         VARCHAR(120) NOT NULL UNIQUE,
  reg_no        VARCHAR(60)  DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('student', 'admin') NOT NULL DEFAULT 'student',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(80)  NOT NULL UNIQUE,
  description VARCHAR(255) DEFAULT '',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS complaints (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  ticket_code   VARCHAR(40)  NOT NULL UNIQUE,
  title         VARCHAR(120) NOT NULL,
  description   TEXT         NOT NULL,
  category_id   INT          NOT NULL,
  category_name VARCHAR(80)  NOT NULL,
  location      VARCHAR(120) NOT NULL,
  status        ENUM('Pending', 'In Progress', 'Resolved', 'Rejected') NOT NULL DEFAULT 'Pending',
  admin_remarks TEXT,
  student_id    INT          NOT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_complaints_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT fk_complaints_student  FOREIGN KEY (student_id)  REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO categories (id, name, description) VALUES
  (1, 'Classrooms', 'Projectors, whiteboards, air conditioning, doors and lecture room issues'),
  (2, 'Laboratories', 'Lab workstations, equipment, software setup and safety gear'),
  (3, 'Furniture', 'Desks, chairs, podiums, benches and storage fixtures'),
  (4, 'Electricity', 'Power outlets, lighting, fans, breakers and backup supply'),
  (5, 'Internet Connectivity', 'Campus Wi-Fi coverage, Ethernet ports and network speed');
