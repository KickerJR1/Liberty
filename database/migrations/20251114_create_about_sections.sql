CREATE TABLE IF NOT EXISTS `about_sections` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `section_type` VARCHAR(50) NOT NULL DEFAULT 'general',
    `content` MEDIUMTEXT NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT NULL,
    `updated_by` INT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    KEY `idx_about_sections_active` (`is_active`),
    KEY `idx_about_sections_type` (`section_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO about_sections (title, section_type, content, sort_order, is_active)
VALUES
('About Liberty Baptist Church', 'history', 'Liberty Baptist Church of Strasburg, VA has faithfully shared the Gospel from the Shenandoah Valley since 1954. God has allowed us to minister to families across generations through evangelism, discipleship, and missions support. We are an independent Baptist church that treasures the King James Bible, traditional worship, and a heart for people.', 0, 1),
('Visit Us', 'address', 'Liberty Baptist Church\n22560 Old Valley Pike\nStrasburg, VA 22657\n\nSunday School – 10:00 AM\nMorning Worship – 11:00 AM\nEvening Service – 6:00 PM\nWednesday Service – 7:00 PM', 5, 1),
('Contact Us', 'contact', 'Phone: (540) 465-5902\nEmail: office@washedintheblood.org\nWeb: https://www.washedintheblood.org\n\nPastoral Staff is available before and after every service or by appointment.', 10, 1),
('A Message from Our Pastor', 'additional', 'Thank you for taking time to learn more about Liberty Baptist Church. Our desire is that every visitor experiences the love of Christ and hears the life-changing message of the Gospel. Whether you live in Strasburg or are simply passing through, our church family would be honored to meet you.', 15, 1)
ON DUPLICATE KEY UPDATE content = VALUES(content);
