INSERT INTO menu (title, link, icon, parent_id, sort_order, visible)
SELECT 'Settings', 'admin/settings', 'bi-sliders', parent.id,
       (SELECT COALESCE(MAX(sort_order), 0) + 1 FROM menu WHERE parent_id = parent.id),
       1
FROM menu parent
WHERE parent.title = 'Admin Tools'
  AND NOT EXISTS (
      SELECT 1 FROM menu WHERE link = 'admin/settings'
  );
