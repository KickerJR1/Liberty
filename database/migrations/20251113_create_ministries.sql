CREATE TABLE IF NOT EXISTS `ministries` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `leader_name` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT NULL,
    `updated_by` INT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    KEY `idx_ministries_active` (`is_active`),
    KEY `idx_ministries_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ministry_events` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `ministry_id` INT UNSIGNED NOT NULL,
    `calendar_event_id` BIGINT UNSIGNED NULL,
    `event_title` VARCHAR(200) NOT NULL,
    `event_details` TEXT NOT NULL,
    `event_date` DATETIME NOT NULL,
    `image_path` VARCHAR(255) NULL,
    `is_hidden` TINYINT(1) NOT NULL DEFAULT 0,
    `created_by` INT NULL,
    `updated_by` INT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    KEY `idx_ministry_events_ministry` (`ministry_id`),
    KEY `idx_ministry_events_date` (`event_date`),
    KEY `idx_ministry_events_hidden` (`is_hidden`),
    KEY `idx_ministry_events_calendar` (`calendar_event_id`),
    CONSTRAINT `fk_ministry_events_ministry`
        FOREIGN KEY (`ministry_id`) REFERENCES `ministries`(`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
