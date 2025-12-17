SET @parent_id := (SELECT id FROM menu WHERE title = 'Admin Tools' LIMIT 1);

INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT NULL, 'Keepers of the House', '/keepers', 'bi-clipboard-check', 1, 70
WHERE NOT EXISTS (
    SELECT 1 FROM menu WHERE link = '/keepers'
);

