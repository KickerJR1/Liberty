CREATE TABLE IF NOT EXISTS `forms` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `uuid` CHAR(36) NOT NULL,
    `name` VARCHAR(180) NOT NULL,
    `slug` VARCHAR(180) NOT NULL,
    `description` TEXT NULL,
    `status` ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
    `is_public` TINYINT(1) NOT NULL DEFAULT 0,
    `require_login` TINYINT(1) NOT NULL DEFAULT 0,
    `captcha_enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `multi_page` TINYINT(1) NOT NULL DEFAULT 0,
    `theme` VARCHAR(120) NULL,
    `custom_css` TEXT NULL,
    `created_by` INT NULL,
    `updated_by` INT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `ux_forms_slug` (`slug`),
    KEY `idx_forms_status` (`status`),
    KEY `idx_forms_public` (`is_public`),
    KEY `idx_forms_login` (`require_login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `form_pages` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `form_id` INT UNSIGNED NOT NULL,
    `page_number` INT NOT NULL DEFAULT 1,
    `title` VARCHAR(160) NULL,
    `description` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_form_pages_form` (`form_id`),
    KEY `idx_form_pages_order` (`form_id`, `page_number`),
    CONSTRAINT `fk_form_pages_form`
        FOREIGN KEY (`form_id`) REFERENCES `forms`(`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `form_fields` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `form_id` INT UNSIGNED NOT NULL,
    `page_id` INT UNSIGNED NULL,
    `field_name` VARCHAR(160) NOT NULL,
    `label` VARCHAR(255) NOT NULL,
    `type` VARCHAR(80) NOT NULL,
    `placeholder` VARCHAR(255) NULL,
    `help_text` TEXT NULL,
    `options_json` JSON NULL,
    `validation_rules_json` JSON NULL,
    `css_class` VARCHAR(255) NULL,
    `order_index` INT NOT NULL DEFAULT 0,
    `is_required` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_form_fields_form` (`form_id`),
    KEY `idx_form_fields_page` (`page_id`),
    KEY `idx_form_fields_order` (`form_id`, `order_index`),
    CONSTRAINT `fk_form_fields_form`
        FOREIGN KEY (`form_id`) REFERENCES `forms`(`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_form_fields_page`
        FOREIGN KEY (`page_id`) REFERENCES `form_pages`(`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `form_acl` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `form_id` INT UNSIGNED NOT NULL,
    `role_id` INT NOT NULL,
    `permission` ENUM('view','submit','manage') NOT NULL DEFAULT 'view',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `ux_form_acl_form_role_perm` (`form_id`, `role_id`, `permission`),
    KEY `idx_form_acl_form` (`form_id`),
    KEY `idx_form_acl_role` (`role_id`),
    CONSTRAINT `fk_form_acl_form`
        FOREIGN KEY (`form_id`) REFERENCES `forms`(`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_form_acl_role`
        FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `form_notifications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `form_id` INT UNSIGNED NOT NULL,
    `recipient_email` VARCHAR(255) NULL,
    `role_id` INT NULL,
    `field_value` VARCHAR(160) NULL,
    `subject_template` VARCHAR(255) NOT NULL,
    `body_template` TEXT NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_form_notifications_form` (`form_id`),
    KEY `idx_form_notifications_role` (`role_id`),
    CONSTRAINT `fk_form_notifications_form`
        FOREIGN KEY (`form_id`) REFERENCES `forms`(`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_form_notifications_role`
        FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `form_submissions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `form_id` INT UNSIGNED NOT NULL,
    `submission_uuid` CHAR(36) NOT NULL,
    `submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `submitted_by` INT NULL,
    `ip_address` VARCHAR(64) NULL,
    `user_agent` VARCHAR(255) NULL,
    KEY `idx_form_submissions_form` (`form_id`),
    KEY `idx_form_submissions_uuid` (`submission_uuid`),
    CONSTRAINT `fk_form_submissions_form`
        FOREIGN KEY (`form_id`) REFERENCES `forms`(`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `form_submission_values` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `submission_id` BIGINT UNSIGNED NOT NULL,
    `field_id` INT UNSIGNED NULL,
    `field_name` VARCHAR(160) NOT NULL,
    `value` TEXT NULL,
    KEY `idx_form_submission_values_submission` (`submission_id`),
    KEY `idx_form_submission_values_field` (`field_id`),
    CONSTRAINT `fk_form_submission_values_submission`
        FOREIGN KEY (`submission_id`) REFERENCES `form_submissions`(`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_form_submission_values_field`
        FOREIGN KEY (`field_id`) REFERENCES `form_fields`(`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `form_sites` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `form_id` INT UNSIGNED NOT NULL,
    `host` VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `ux_form_sites_form_host` (`form_id`, `host`),
    CONSTRAINT `fk_form_sites_form`
        FOREIGN KEY (`form_id`) REFERENCES `forms`(`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT NULL, 'Forms', '/admin/forms', 'bi-ui-checks-grid', 1, 75
WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = '/admin/forms');
