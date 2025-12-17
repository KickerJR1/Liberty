INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT NULL, 'Missionaries', '/missionaries', 'bi-flag', 1, 25
WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = '/missionaries');

INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT NULL, 'Missionary Admin', '/admin/missionaries', 'bi-flag-fill', 1, 85
WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = '/admin/missionaries');
