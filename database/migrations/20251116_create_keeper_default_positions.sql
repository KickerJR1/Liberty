CREATE TABLE IF NOT EXISTS keeper_default_positions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    position_title VARCHAR(150) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO keeper_default_positions (position_title, sort_order)
SELECT * FROM (
    SELECT 'Sunday Morning Nursery', 1 UNION ALL
    SELECT 'Sunday Morning Greeters', 2 UNION ALL
    SELECT 'Sunday Morning Sound', 3 UNION ALL
    SELECT 'Sunday Morning Lights', 4 UNION ALL
    SELECT 'Sunday Morning Computer', 5 UNION ALL
    SELECT 'Sunday Morning Special', 6 UNION ALL
    SELECT 'Kid Zone Team', 7 UNION ALL
    SELECT 'Sunday Evening Nursery', 8 UNION ALL
    SELECT 'Sunday Evening Sound', 9 UNION ALL
    SELECT 'Sunday Evening Lights', 10 UNION ALL
    SELECT 'Sunday Evening Computer', 11 UNION ALL
    SELECT 'Sunday Evening Special', 12 UNION ALL
    SELECT 'Wednesday Evening Nursery', 13 UNION ALL
    SELECT 'Wednesday Evening Sound', 14 UNION ALL
    SELECT 'Wednesday Evening Lights', 15 UNION ALL
    SELECT 'Wednesday Evening Computer', 16
) AS defaults
WHERE NOT EXISTS (SELECT 1 FROM keeper_default_positions);

