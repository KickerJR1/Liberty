CREATE TABLE IF NOT EXISTS `email_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sender_id` INT NULL,
    `sender_name` VARCHAR(150) NULL,
    `recipients` TEXT NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `body` MEDIUMTEXT NOT NULL,
    `is_html` TINYINT(1) NOT NULL DEFAULT 1,
    `sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_email_logs_sent_at` (`sent_at`),
    FULLTEXT KEY `ft_email_logs_subject_body` (`subject`, `body`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
