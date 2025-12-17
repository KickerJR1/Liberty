ALTER TABLE `roles`
    ADD COLUMN `badge_bg_color` VARCHAR(7) NOT NULL DEFAULT '#0D6EFD' AFTER `name`,
    ADD COLUMN `badge_text_color` VARCHAR(7) NOT NULL DEFAULT '#FFFFFF' AFTER `badge_bg_color`;
