ALTER TABLE `missionary_letters`
ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0 AFTER `file_size`;

-- Initialize sort order based on current recency if table already has data.
SET @rownum := 0;
UPDATE missionary_letters ml
JOIN (
    SELECT id
    FROM missionary_letters
    ORDER BY uploaded_at DESC, id DESC
) AS ordered ON ordered.id = ml.id
SET ml.sort_order = (@rownum := @rownum + 1);
