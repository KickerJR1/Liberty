INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT NULL, 'About Us', '/about', 'bi-info-circle', 1, 5
WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = '/about');

INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT NULL, 'About Admin', '/admin/about', 'bi-pencil-square', 1, 80
WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = '/admin/about');
