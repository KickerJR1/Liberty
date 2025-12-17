CREATE TABLE IF NOT EXISTS `photo_categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `description` TEXT NULL,
    `color_hex` VARCHAR(7) NOT NULL DEFAULT '#0d6efd',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT NULL,
    `updated_by` INT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    KEY `idx_photo_categories_active` (`is_active`),
    KEY `idx_photo_categories_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `photo_albums` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(160) NOT NULL,
    `description` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT NULL,
    `updated_by` INT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    KEY `idx_photo_albums_active` (`is_active`),
    KEY `idx_photo_albums_title` (`title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `photos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `album_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NULL,
    `subject` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `original_filename` VARCHAR(255) NOT NULL,
    `original_path` VARCHAR(255) NOT NULL,
    `optimized_path` VARCHAR(255) NOT NULL,
    `thumbnail_path` VARCHAR(255) NOT NULL,
    `file_size` BIGINT UNSIGNED NULL,
    `optimized_width` INT NULL,
    `optimized_height` INT NULL,
    `thumbnail_width` INT NULL,
    `thumbnail_height` INT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT NULL,
    `updated_by` INT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    KEY `idx_photos_album` (`album_id`),
    KEY `idx_photos_category` (`category_id`),
    KEY `idx_photos_active` (`is_active`),
    CONSTRAINT `fk_photos_album`
        FOREIGN KEY (`album_id`) REFERENCES `photo_albums`(`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_photos_category`
        FOREIGN KEY (`category_id`) REFERENCES `photo_categories`(`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT NULL, 'Photo Albums', '/photos', 'bi-images', 1, 15
WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = '/photos');

INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT NULL, 'Photo Library Admin', '/admin/photos', 'bi-card-image', 1, 85
WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = '/admin/photos');
