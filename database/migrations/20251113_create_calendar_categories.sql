CREATE TABLE IF NOT EXISTS `calendar_categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(160) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `color` VARCHAR(7) NOT NULL DEFAULT '#0d6efd',
    `default_visibility` ENUM('public','private') NOT NULL DEFAULT 'public',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT NULL,
    `updated_by` INT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_calendar_categories_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `calendar_categories` (`name`, `slug`, `description`, `color`, `default_visibility`, `is_active`)
VALUES
('Services', 'services', 'Corporate worship services and core gatherings.', '#0073e6', 'public', 1),
('Church Events', 'church-events', 'Fellowship events and all-church functions.', '#e67e22', 'public', 1),
('Youth Events', 'youth-events', 'Youth ministry schedule.', '#27ae60', 'public', 1),
('Teen Events', 'teen-events', 'Teen ministry and activities.', '#c0392b', 'public', 1),
('Teacher', 'teacher', 'Teacher-related meetings and trainings.', '#9b59b6', 'private', 1),
('Education', 'education', 'Education and discipleship calendar items.', '#f1c40f', 'public', 1),
('Good News Club', 'good-news-club', 'Good News Club outreach.', '#00ffff', 'public', 1),
('Fields of Faith', 'fields-of-faith', 'Fields of Faith events.', '#d2b48c', 'public', 1)
ON DUPLICATE KEY UPDATE
    `description` = VALUES(`description`),
    `color` = VALUES(`color`),
    `default_visibility` = VALUES(`default_visibility`),
    `is_active` = VALUES(`is_active`);
