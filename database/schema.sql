-- =============================================================
-- Student Management System - Database Schema
-- Import this into an existing database with HeidiSQL or phpMyAdmin
-- (no CREATE DATABASE or USE statements).
-- =============================================================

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

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS departments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO departments (name) VALUES
  ('Computer'),
  ('Electrical'),
  ('Civil'),
  ('Architecture'),
  ('Power');
