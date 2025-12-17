CREATE TABLE IF NOT EXISTS user_session_blocks (
    user_id INT NOT NULL PRIMARY KEY,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_session_blocks_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_session_kills (
    session_id VARCHAR(128) NOT NULL PRIMARY KEY,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_session_kills_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO menu (title, link, icon, parent_id, sort_order, visible)
SELECT 'Session Monitor', 'admin/sessions/active', 'bi-activity', parent.id,
       (SELECT COALESCE(MAX(sort_order), 0) + 1 FROM menu WHERE parent_id = parent.id),
       1
FROM menu parent
WHERE parent.title = 'Admin Tools'
  AND NOT EXISTS (SELECT 1 FROM menu WHERE link = 'admin/sessions/active');
