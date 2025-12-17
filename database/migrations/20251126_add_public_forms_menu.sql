INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT NULL, 'Forms', '/forms', 'bi-ui-checks', 1, 20
WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = '/forms');
