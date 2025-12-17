ALTER TABLE `ministries`
    ADD COLUMN IF NOT EXISTS `logo_path` VARCHAR(255) NULL AFTER `description`;
