SET @parent_id := (SELECT id FROM menu WHERE title = 'Admin Tools' LIMIT 1);

INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT @parent_id, 'Bible Analytics', '/pastor/bible-analytics', 'bi-graph-up', 1, 97
WHERE NOT EXISTS (
    SELECT 1 FROM menu WHERE link = '/pastor/bible-analytics'
);

SET @menu_id := (SELECT id FROM menu WHERE link = '/pastor/bible-analytics' LIMIT 1);
SET @pastor_role_id := (SELECT id FROM roles WHERE LOWER(name) = 'pastor' LIMIT 1);
SET @admin_role_id := (SELECT id FROM roles WHERE LOWER(name) = 'administrator' LIMIT 1);

INSERT INTO menu_roles (menu_id, role_id)
SELECT @menu_id, @pastor_role_id
WHERE @menu_id IS NOT NULL
  AND @pastor_role_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM menu_roles WHERE menu_id = @menu_id AND role_id = @pastor_role_id
  );

INSERT INTO menu_roles (menu_id, role_id)
SELECT @menu_id, @admin_role_id
WHERE @menu_id IS NOT NULL
  AND @admin_role_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM menu_roles WHERE menu_id = @menu_id AND role_id = @admin_role_id
  );
