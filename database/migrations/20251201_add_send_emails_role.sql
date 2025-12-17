-- Create "Send Emails" role if it does not exist
INSERT INTO roles (name, badge_bg_color, badge_text_color, description)
SELECT 'Send Emails', '#0D6EFD', '#FFFFFF', 'Can send site emails'
WHERE NOT EXISTS (
    SELECT 1 FROM roles WHERE LOWER(name) = 'send emails'
);

-- Grant ACL to Send Emails role for the email tool
INSERT INTO acl (resource, role_id, access_level)
SELECT 'admin/email', r.id, 2
FROM roles r
WHERE LOWER(r.name) = 'send emails'
  AND NOT EXISTS (
      SELECT 1 FROM acl a WHERE a.resource = 'admin/email' AND a.role_id = r.id
  );

-- Tie Send Emails role to the Send Email menu item (READ)
INSERT INTO menu_roles (menu_id, role_id, access_level)
SELECT m.id, r.id, 2
FROM menu m
JOIN roles r ON LOWER(r.name) = 'send emails'
WHERE LOWER(REPLACE(m.link, '\\', '/')) IN ('admin/email', '/admin/email')
  AND NOT EXISTS (
      SELECT 1 FROM menu_roles mr WHERE mr.menu_id = m.id AND mr.role_id = r.id
  );

-- Ensure the base "User" role can see/request pastor prayer requests
INSERT INTO acl (resource, role_id, access_level)
SELECT '/pastor/prayer-requests', r.id, 2
FROM roles r
WHERE LOWER(r.name) = 'user'
  AND NOT EXISTS (
      SELECT 1 FROM acl a WHERE a.resource = '/pastor/prayer-requests' AND a.role_id = r.id
  );

INSERT INTO menu_roles (menu_id, role_id, access_level)
SELECT m.id, r.id, 2
FROM menu m
JOIN roles r ON LOWER(r.name) = 'user'
WHERE LOWER(REPLACE(m.link, '\\', '/')) IN ('pastor/prayer-requests', '/pastor/prayer-requests')
  AND NOT EXISTS (
      SELECT 1 FROM menu_roles mr WHERE mr.menu_id = m.id AND mr.role_id = r.id
  );
