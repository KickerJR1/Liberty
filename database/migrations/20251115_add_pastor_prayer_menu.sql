SET @parent_id := (SELECT id FROM menu WHERE title = 'Admin Tools' LIMIT 1);

INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT @parent_id, 'Prayer Requests', '/pastor/prayer-requests', 'bi-journal-check', 1, 95
WHERE NOT EXISTS (
    SELECT 1 FROM menu WHERE link = '/pastor/prayer-requests'
);

SET @menu_id := (SELECT id FROM menu WHERE link = '/pastor/prayer-requests' LIMIT 1);
SET @pastor_role_id := (SELECT id FROM roles WHERE LOWER(name) = 'pastor' LIMIT 1);

INSERT INTO menu_roles (menu_id, role_id)
SELECT @menu_id, @pastor_role_id
WHERE @menu_id IS NOT NULL
  AND @pastor_role_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM menu_roles WHERE menu_id = @menu_id AND role_id = @pastor_role_id
  );

