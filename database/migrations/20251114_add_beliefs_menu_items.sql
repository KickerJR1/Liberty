INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT NULL, 'Beliefs', '/beliefs', 'bi-book', 1, 6
WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = '/beliefs');

INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT NULL, 'Beliefs Admin', '/admin/beliefs', 'bi-bookmark-plus', 1, 81
WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = '/admin/beliefs');
