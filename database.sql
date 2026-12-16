-- =============================================================
-- Student Management System - Database Schema
-- Import this file in phpMyAdmin (http://localhost/phpmyadmin)
-- =============================================================

-- Create the database if it does not already exist.
-- utf8mb4 ensures full Unicode support (accents, symbols, etc.).
CREATE DATABASE IF NOT EXISTS student_ms
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- Select the database so the tables below are created inside it.
USE student_ms;

-- Stores student records.
CREATE TABLE IF NOT EXISTS students (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL UNIQUE,
  email VARCHAR(150) NULL DEFAULT NULL UNIQUE,
  gender ENUM('Male', 'Female', 'Other') NOT NULL,
  department VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NULL DEFAULT NULL,
  profile_picture MEDIUMBLOB NULL,
  profile_picture_type VARCHAR(50) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Stores admin accounts for login (used in Phase 5).
CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Stores selectable department options (used in Phase 6).
CREATE TABLE IF NOT EXISTS departments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed initial departments safely (INSERT IGNORE skips any that already exist).
INSERT IGNORE INTO departments (name) VALUES
  ('Computer'),
  ('Electrical'),
  ('Civil'),
  ('Architecture'),
  ('Power');
