ALTER TABLE `home_intro_section`
    ADD COLUMN `section_bg_color` VARCHAR(7) NOT NULL DEFAULT '#f8f9fa' AFTER `body_text`,
    ADD COLUMN `left_photo_shape` VARCHAR(20) NOT NULL DEFAULT 'square' AFTER `left_image_path`,
    ADD COLUMN `left_caption_bg_color` VARCHAR(7) NOT NULL DEFAULT '#000000' AFTER `left_caption`,
    ADD COLUMN `left_caption_text_color` VARCHAR(7) NOT NULL DEFAULT '#ffffff' AFTER `left_caption_bg_color`,
    ADD COLUMN `left_caption_font` VARCHAR(100) NOT NULL DEFAULT 'inherit' AFTER `left_caption_text_color`,
    ADD COLUMN `right_photo_shape` VARCHAR(20) NOT NULL DEFAULT 'square' AFTER `right_image_path`,
    ADD COLUMN `right_caption_bg_color` VARCHAR(7) NOT NULL DEFAULT '#000000' AFTER `right_caption`,
    ADD COLUMN `right_caption_text_color` VARCHAR(7) NOT NULL DEFAULT '#ffffff' AFTER `right_caption_bg_color`,
    ADD COLUMN `right_caption_font` VARCHAR(100) NOT NULL DEFAULT 'inherit' AFTER `right_caption_text_color`;

UPDATE `home_intro_section`
SET
    `section_bg_color` = '#f8f9fa',
    `left_photo_shape` = 'rounded',
    `left_caption_bg_color` = '#000000',
    `left_caption_text_color` = '#ffffff',
    `left_caption_font` = 'inherit',
    `right_photo_shape` = 'rounded',
    `right_caption_bg_color` = '#000000',
    `right_caption_text_color` = '#ffffff',
    `right_caption_font` = 'inherit'
WHERE `id` = 1;
