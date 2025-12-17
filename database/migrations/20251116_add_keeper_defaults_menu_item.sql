SET @parent_id := (SELECT id FROM menu WHERE title = 'Admin Tools' LIMIT 1);

INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT @parent_id, 'Keeper Defaults', '/admin/keepers/defaults', 'bi-list-check', 1, 96
WHERE NOT EXISTS (
    SELECT 1 FROM menu WHERE link = '/admin/keepers/defaults'
);

