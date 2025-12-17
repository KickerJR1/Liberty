INSERT INTO menu (title, link, icon, sort_order, visible)
SELECT 'Email History', 'admin/email-log', 'bi-envelope-paper', 50, 1
WHERE NOT EXISTS (
    SELECT 1 FROM menu WHERE link = 'admin/email-log'
);

INSERT INTO menu_roles (menu_id, role_id)
SELECT m.id, r.id
FROM menu m
JOIN roles r ON LOWER(r.name) IN ('administrator', 'pastor')
LEFT JOIN menu_roles mr ON mr.menu_id = m.id AND mr.role_id = r.id
WHERE m.link = 'admin/email-log'
  AND mr.menu_id IS NULL;
