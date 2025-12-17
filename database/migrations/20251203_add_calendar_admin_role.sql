-- Create Calendar_Admin role if missing
INSERT INTO roles (name, badge_bg_color, badge_text_color, description)
SELECT 'Calendar_Admin', '#0D6EFD', '#FFFFFF', 'Can manage calendar events'
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE LOWER(name) = 'calendar_admin');

-- Grant ACL access to calendar event management endpoints
INSERT INTO acl (resource, role_id, access_level)
SELECT res.resource, r.id, 2
FROM roles r
CROSS JOIN (
    SELECT 'admin/calendar/events' AS resource UNION ALL
    SELECT 'admin/calendar/events/create' UNION ALL
    SELECT 'admin/calendar/events/{id}/edit' UNION ALL
    SELECT 'admin/calendar/events/{id}/delete' UNION ALL
    SELECT 'admin/calendar' UNION ALL
    SELECT 'admin/calendar/categories' UNION ALL
    SELECT 'admin/calendar/categories/{id}/edit' UNION ALL
    SELECT 'admin/calendar/categories/{id}/delete' UNION ALL
    SELECT 'calendar'
) AS res
WHERE LOWER(r.name) = 'calendar_admin'
  AND NOT EXISTS (
      SELECT 1 FROM acl a WHERE a.resource = res.resource AND a.role_id = r.id
  );

-- Tie Calendar_Admin to relevant menu entries if present
INSERT INTO menu_roles (menu_id, role_id, access_level)
SELECT m.id, r.id, 2
FROM menu m
JOIN roles r ON LOWER(r.name) = 'calendar_admin'
WHERE LOWER(REPLACE(m.link, '\\', '/')) IN (
    'admin/calendar/events',
    '/admin/calendar/events',
    'admin/calendar/categories',
    '/admin/calendar/categories',
    'calendar',
    '/calendar'
)
  AND NOT EXISTS (
      SELECT 1 FROM menu_roles mr WHERE mr.menu_id = m.id AND mr.role_id = r.id
  );
