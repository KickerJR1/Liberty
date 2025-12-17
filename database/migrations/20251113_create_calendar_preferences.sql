CREATE TABLE IF NOT EXISTS `calendar_preferences` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `category_id` BIGINT UNSIGNED NOT NULL,
    `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_calendar_pref_user_category` (`user_id`, `category_id`),
    KEY `idx_calendar_pref_user` (`user_id`),
    CONSTRAINT `fk_calendar_pref_category`
        FOREIGN KEY (`category_id`) REFERENCES `calendar_categories` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
