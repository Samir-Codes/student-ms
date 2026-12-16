-- =============================================================
-- Migration: Store student profile pictures in MySQL
-- Run on an existing database (no CREATE DATABASE or USE lines).
-- =============================================================

ALTER TABLE students
  ADD COLUMN profile_picture MEDIUMBLOB NULL,
  ADD COLUMN profile_picture_type VARCHAR(50) NULL;
