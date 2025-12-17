-- Ensure Bible Game Group roles exist
INSERT INTO roles (name, badge_bg_color, badge_text_color, description)
SELECT vals.name, '#6f42c1', '#ffffff', CONCAT(vals.name, ' Bible Group')
FROM (
    SELECT 'Adult' AS name
    UNION ALL SELECT 'Junior'
    UNION ALL SELECT 'Teen'
) AS vals
LEFT JOIN roles r ON LOWER(r.name) = LOWER(vals.name)
WHERE r.id IS NULL;
