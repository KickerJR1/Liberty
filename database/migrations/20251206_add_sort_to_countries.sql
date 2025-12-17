ALTER TABLE `countries`
ADD COLUMN `sort` INT NOT NULL DEFAULT 1 AFTER `map`;

UPDATE countries
SET sort = 99
WHERE country = 'International Organization - Multinational';
