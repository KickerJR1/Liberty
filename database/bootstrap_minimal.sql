-- Bootstrap schema for a fresh Liberty Baptist application database.
-- Contains core tables and minimal seed data required for the app to run.
-- No user records are inserted; create accounts manually after import.

-- Adjust database name as needed.
CREATE DATABASE IF NOT EXISTS `liberty_baptist` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `liberty_baptist`;

-- Core roles and users
CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `badge_bg_color` VARCHAR(16) DEFAULT '#0d6efd',
  `badge_text_color` VARCHAR(16) DEFAULT '#ffffff',
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(150) NOT NULL UNIQUE,
  `email` VARCHAR(255) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `first_name` VARCHAR(150) DEFAULT NULL,
  `last_name` VARCHAR(150) DEFAULT NULL,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 0,
  `force_password_reset` TINYINT(1) NOT NULL DEFAULT 0,
  `two_factor_secret` VARCHAR(255) DEFAULT NULL,
  `two_factor_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `two_factor_required` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_roles` (
  `user_id` INT UNSIGNED NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`user_id`, `role_id`),
  CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Navigation and ACL
CREATE TABLE IF NOT EXISTS `menu` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `parent_id` INT UNSIGNED NULL,
  `title` VARCHAR(150) NOT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `icon` VARCHAR(100) DEFAULT NULL,
  `visible` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  CONSTRAINT `fk_menu_parent` FOREIGN KEY (`parent_id`) REFERENCES `menu`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `menu_roles` (
    `menu_id` INT NOT NULL,
    `role_id` INT NOT NULL,
    `access_level` INT NOT NULL DEFAULT 15,
    PRIMARY KEY (`menu_id`, `role_id`),
    CONSTRAINT `fk_menu_roles_menu` FOREIGN KEY (`menu_id`) REFERENCES `menu`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_menu_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `acl` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `resource` VARCHAR(255) NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  `access_level` INT NOT NULL DEFAULT 0,
  UNIQUE KEY `uniq_acl` (`resource`, `role_id`),
  CONSTRAINT `fk_acl_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings and tokens
CREATE TABLE IF NOT EXISTS `site_settings` (
    `setting_key` VARCHAR(100) NOT NULL PRIMARY KEY,
    `setting_value` TEXT NOT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_rate_limits` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(150) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `failure_count` INT NOT NULL DEFAULT 0,
    `locked_until` DATETIME NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_login_rate_limit` (`username`, `ip_address`),
    KEY `idx_login_rate_limit_locked` (`locked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_sessions` (
    `session_id` VARCHAR(128) NOT NULL PRIMARY KEY,
    `user_id` INT NOT NULL,
    `last_activity` DATETIME NOT NULL,
    INDEX `idx_user_sessions_user` (`user_id`),
    INDEX `idx_user_sessions_activity` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_remember_tokens` (
    `selector` VARCHAR(64) NOT NULL PRIMARY KEY,
    `user_id` INT NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `user_agent_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_user_remember_user` (`user_id`),
    INDEX `idx_user_remember_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Core content tables from migrations
CREATE TABLE IF NOT EXISTS `countries` (
  `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `country` VARCHAR(40) NOT NULL,
  `image` VARCHAR(300) NOT NULL,
  `continent` VARCHAR(20) NOT NULL,
  `map` VARCHAR(1000) DEFAULT NULL,
  `sort` INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Countries, flag, and map';

CREATE TABLE IF NOT EXISTS `missionaries` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NULL,
    `family` VARCHAR(255) NULL,
    `country` VARCHAR(120) NOT NULL,
    `field` VARCHAR(255) NULL,
    `first_supported_at` DATE NULL,
    `bio` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT NULL,
    `updated_by` INT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    KEY `idx_missionaries_active` (`is_active`),
    KEY `idx_missionaries_country` (`country`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `missionary_letters` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `missionary_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NULL,
    `stored_filename` VARCHAR(255) NOT NULL,
    `original_filename` VARCHAR(255) NOT NULL,
    `mime_type` VARCHAR(120) NULL,
    `file_size` INT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_by` INT NULL,
    `updated_at` DATETIME NULL,
    CONSTRAINT `fk_missionary_letters_missionary` FOREIGN KEY (`missionary_id`) REFERENCES `missionaries` (`id`) ON DELETE CASCADE,
    INDEX `idx_missionary_letters_missionary` (`missionary_id`),
    INDEX `idx_missionary_letters_uploaded_at` (`uploaded_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `error_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `level` VARCHAR(32) NOT NULL,
    `message` TEXT NOT NULL,
    `context` TEXT NULL,
    `stack_trace` MEDIUMTEXT NULL,
    `class_name` VARCHAR(255) NULL,
    `method_name` VARCHAR(255) NULL,
    `function_name` VARCHAR(255) NULL,
    `file` VARCHAR(255) NULL,
    `line` INT NULL,
    `status_code` INT NULL,
    `request_uri` VARCHAR(255) NULL,
    `http_method` VARCHAR(10) NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `status` VARCHAR(32) NOT NULL DEFAULT 'open',
    `resolution_note` TEXT NULL,
    `user_id` INT NULL,
    `username` VARCHAR(150) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `sender_id` INT NULL,
    `sender_name` VARCHAR(150) NULL,
    `recipients` TEXT NOT NULL,
    `subject` TEXT NOT NULL,
    `body` LONGTEXT NOT NULL,
    `is_html` TINYINT(1) NOT NULL DEFAULT 0,
    `sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `username` VARCHAR(150) NULL,
    `action` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `message` VARCHAR(255) NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notifications_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Minimal seed data (roles and base settings only; no users)
INSERT INTO roles (name, badge_bg_color, badge_text_color, description) VALUES
  ('Super-Admin', '#6f42c1', '#ffffff', 'Full access'),
  ('Administrator', '#0d6efd', '#ffffff', 'Site administrator'),
  ('Pastor', '#198754', '#ffffff', 'Pastoral staff'),
  ('Secretary', '#20c997', '#ffffff', 'Office staff'),
  ('Member', '#0d6efd', '#ffffff', 'Authenticated member'),
  ('Guest', '#6c757d', '#ffffff', 'Public/guest role')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO site_settings (setting_key, setting_value) VALUES
  ('two_factor_mode', 'off')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- If needed, add initial menu nodes here; leaving empty by default.
-- Example:
-- INSERT INTO menu (title, link, icon, visible, sort_order) VALUES ('Home', '/', 'bi-house', 1, 1);
