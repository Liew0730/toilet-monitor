-- =====================================================================
-- Toilet Cleanliness Monitoring System - Database Schema
-- =====================================================================
-- Charset/collation chosen for broad compatibility with names/comments
-- in different languages.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS toilet_monitor
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE toilet_monitor;

-- ---------------------------------------------------------------------
-- users
-- Both Admin and Student/User accounts live in one table, distinguished
-- by `role`. Admin creates every account; students set/change their own
-- password afterwards (see must_change_password flag).
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username               VARCHAR(50)  NOT NULL UNIQUE,
    password_hash          VARCHAR(255) NOT NULL,
    full_name              VARCHAR(120) NOT NULL,
    email                  VARCHAR(150) NULL,
    role                   ENUM('admin','student') NOT NULL DEFAULT 'student',
    must_change_password   TINYINT(1) NOT NULL DEFAULT 1,
    is_active              TINYINT(1) NOT NULL DEFAULT 1,
    created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- toilets
-- Master list of toilet names/numbers (e.g. "T01 - Block A, Level 1")
-- ---------------------------------------------------------------------
CREATE TABLE toilets (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(30)  NOT NULL UNIQUE,   -- e.g. T01
    name          VARCHAR(150) NOT NULL,          -- e.g. "Block A - Level 1 Male Toilet"
    location      VARCHAR(200) NULL,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- user_toilets  (many-to-many: users <-> toilets)
-- One user can be assigned many toilets; one toilet can have many users.
-- ---------------------------------------------------------------------
CREATE TABLE user_toilets (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    toilet_id     INT UNSIGNED NOT NULL,
    assigned_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_toilet (user_id, toilet_id),
    CONSTRAINT fk_ut_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    CONSTRAINT fk_ut_toilet FOREIGN KEY (toilet_id) REFERENCES toilets(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- toilet_sessions
-- One row per check-in/check-out visit. A session is 'active' from the
-- moment of check-in until check-out completes it ('completed').
-- Business rule: a user cannot check out unless they hold an active
-- session for that specific toilet. Once completed, a session's
-- original check-in fields are treated as immutable history; only the
-- check-out fields are filled in exactly once, at check-out time.
-- ---------------------------------------------------------------------
CREATE TABLE toilet_sessions (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    toilet_id          INT UNSIGNED NOT NULL,
    user_id            INT UNSIGNED NOT NULL,

    checkin_time       DATETIME NOT NULL,
    checkin_comment    TEXT NULL,

    checkout_time      DATETIME NULL,
    checkout_comment   TEXT NULL,

    status             ENUM('active','completed') NOT NULL DEFAULT 'active',

    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_ts_toilet FOREIGN KEY (toilet_id) REFERENCES toilets(id) ON DELETE CASCADE,
    CONSTRAINT fk_ts_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    INDEX idx_toilet_status (toilet_id, status),
    INDEX idx_user_status   (user_id, status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- session_photos
-- Multiple photos per check-in and multiple photos per check-out.
-- ---------------------------------------------------------------------
CREATE TABLE session_photos (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_id    INT UNSIGNED NOT NULL,
    photo_type    ENUM('checkin','checkout') NOT NULL,
    file_path     VARCHAR(255) NOT NULL,   -- relative path under /uploads
    original_name VARCHAR(255) NULL,
    uploaded_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_sp_session FOREIGN KEY (session_id) REFERENCES toilet_sessions(id) ON DELETE CASCADE,
    INDEX idx_session_type (session_id, photo_type)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Seed data: default admin account.
-- Username: admin   Password: Admin@123   (CHANGE THIS AFTER FIRST LOGIN)
-- Hash below is bcrypt for 'Admin@123'
-- ---------------------------------------------------------------------
INSERT INTO users (username, password_hash, full_name, role, must_change_password, is_active)
VALUES ('admin', '$2y$10$2mqq7Ks4KT/3GkZ.gDCIbu1pL2qe.N7L3gEMy2miMzO3qx.DY84nG', 'System Administrator', 'admin', 0, 1)
ON DUPLICATE KEY UPDATE username = username;

-- Sample toilets (optional starter data - remove if not needed)
INSERT INTO toilets (code, name, location) VALUES
  ('T01', 'Block A - Level 1 Male Toilet', 'Block A, Ground Floor'),
  ('T02', 'Block A - Level 1 Female Toilet', 'Block A, Ground Floor'),
  ('T03', 'Block B - Level 2 Male Toilet', 'Block B, Level 2')
ON DUPLICATE KEY UPDATE code = code;
