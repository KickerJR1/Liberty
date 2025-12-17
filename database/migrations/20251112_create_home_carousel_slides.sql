CREATE TABLE IF NOT EXISTS `home_carousel_slides` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NULL,
    `caption` TEXT NULL,
    `button_label` VARCHAR(100) NULL,
    `button_url` VARCHAR(255) NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_home_carousel_sort` (`sort_order`),
    KEY `idx_home_carousel_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `home_carousel_slides` (`title`, `caption`, `button_label`, `button_url`, `image_path`, `sort_order`, `is_active`)
VALUES
('Welcome to Liberty Baptist Church', 'A caring church family serving Shenandoah County.', 'Plan Your Visit', '/contact', '/assets/images/banner/header-home.jpg', 1, 1),
('Rooted in Scripture', 'Experience verse-by-verse Bible preaching in every service.', NULL, NULL, '/assets/images/banner/header-page1.jpg', 2, 1),
('Investing in Families', 'Christ-centered ministries for every stage of life.', NULL, NULL, '/assets/images/banner/header-page1a.jpg', 3, 1),
('Building the Next Generation', 'Biblical teaching for teens and children each week.', NULL, NULL, '/assets/images/banner/header-page1b.jpg', 4, 1),
('Serve. Grow. Go.', 'Join us as we share the Gospel across our community.', NULL, NULL, '/assets/images/banner/header-page2.jpg', 5, 1),
('You Are Welcome Here', 'Every visitor is an honored guest at Liberty Baptist.', 'Contact Us', '/contact', '/assets/images/banner/header-page3.jpg', 6, 1)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);
