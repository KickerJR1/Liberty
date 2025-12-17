CREATE TABLE IF NOT EXISTS `beliefs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `content` MEDIUMTEXT NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT NULL,
    `updated_by` INT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    KEY `idx_beliefs_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO beliefs (title, content, sort_order, is_active)
VALUES
('Core Beliefs', 'We Believe In ...
1. The infallible inerrant Word of God.
2. The Godhead in three persons: Father, Son, and Holy Spirit.
3. Salvation solely comes by grace through faith in Jesus Christ with confession and repentance of sin.
4. The church is a local body composed of regenerated, baptized believers united for worship, edification, and fellowship.
5. Two God-given ordinances: The Lord’s Supper and Baptism by immersion.
6. The personal pre-millennial return of Christ.
7. A literal Heaven and a literal hell.

“Go ye therefore, and teach all nations, baptizing them in the name of the Father, and of the Son, and of the Holy Ghost:
Teaching them to observe all things whatsoever I have commanded you: and, lo, I am with you alway,
even unto the end of the world. Amen.” – Matthew 28:19-20', 0, 1)
ON DUPLICATE KEY UPDATE content = VALUES(content);
