CREATE TABLE IF NOT EXISTS `home_intro_section` (
    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    `body_text` TEXT NOT NULL,
    `left_image_path` VARCHAR(255) NOT NULL,
    `left_caption` VARCHAR(255) NOT NULL,
    `right_image_path` VARCHAR(255) NOT NULL,
    `right_caption` VARCHAR(255) NOT NULL,
    `updated_by` INT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `home_intro_section` (`id`, `body_text`, `left_image_path`, `left_caption`, `right_image_path`, `right_caption`)
VALUES
(1,
 'As pastor of Liberty Baptist Church, I personally invite you to attend our services. We are located on the top of Fishers Hill, along Route 11 between Strasburg and Toms Brook. Every visitor is an honored guest and will receive a warm and friendly welcome. Liberty Baptist is a Bible-believing, soul-winning, missionary-minded, independent church striving to fulfill the "Great Commission."',
 '/assets/images/banner/header-page4.jpg',
 'Dr. Keith Warren Â· Pastor',
 '/assets/images/banner/header-home.jpg',
 'Rev. Dusty Dillman Â· Youth Pastor'
)
ON DUPLICATE KEY UPDATE
    `body_text` = VALUES(`body_text`),
    `left_caption` = VALUES(`left_caption`),
    `right_caption` = VALUES(`right_caption`);
