SET @parent_id := (SELECT id FROM menu WHERE title = 'Admin Tools' LIMIT 1);

INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT @parent_id, 'Countries', '/admin/countries', 'bi-flag', 1, 150
WHERE NOT EXISTS (
    SELECT 1 FROM menu WHERE link = '/admin/countries'
);
