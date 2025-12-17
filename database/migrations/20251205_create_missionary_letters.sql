CREATE TABLE IF NOT EXISTS `missionary_letters` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `missionary_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NULL,
    `stored_filename` VARCHAR(255) NOT NULL,
    `original_filename` VARCHAR(255) NOT NULL,
    `mime_type` VARCHAR(120) NULL,
    `file_size` INT NULL,
    `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_by` INT NULL,
    `updated_at` DATETIME NULL,
    CONSTRAINT `fk_missionary_letters_missionary` FOREIGN KEY (`missionary_id`) REFERENCES `missionaries` (`id`) ON DELETE CASCADE,
    INDEX `idx_missionary_letters_missionary` (`missionary_id`),
    INDEX `idx_missionary_letters_uploaded_at` (`uploaded_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
