-- Bible Games: groups, assignments, attempts, streaks, menu seed
CREATE TABLE IF NOT EXISTS bible_memory_groups (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uniq_bible_memory_groups_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_memory_groups (
    user_id INT NOT NULL,
    group_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id),
    KEY idx_user_memory_groups_group (group_id),
    CONSTRAINT fk_user_memory_groups_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_memory_groups_group FOREIGN KEY (group_id) REFERENCES bible_memory_groups (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bible_memory_assignments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    group_id INT UNSIGNED NOT NULL,
    verse_book_id INT NOT NULL,
    verse_chapter INT NOT NULL,
    verse_start_verse INT NOT NULL,
    verse_end_verse INT NULL,
    week_start DATE NOT NULL,
    week_end DATE NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_bible_memory_assignments_group (group_id),
    KEY idx_bible_memory_assignments_window (week_start, week_end),
    CONSTRAINT fk_bible_memory_assignments_group FOREIGN KEY (group_id) REFERENCES bible_memory_groups (id) ON DELETE CASCADE,
    CONSTRAINT fk_bible_memory_assignments_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bible_memory_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    assignment_id INT UNSIGNED NOT NULL,
    mode VARCHAR(50) NOT NULL,
    score INT NOT NULL DEFAULT 0,
    accuracy_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    time_ms INT NOT NULL DEFAULT 0,
    detail_json JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_bible_memory_attempts_user (user_id),
    KEY idx_bible_memory_attempts_assignment (assignment_id),
    KEY idx_bible_memory_attempts_mode (mode),
    CONSTRAINT fk_bible_memory_attempts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_bible_memory_attempts_assignment FOREIGN KEY (assignment_id) REFERENCES bible_memory_assignments (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bible_memory_streaks (
    user_id INT NOT NULL PRIMARY KEY,
    current_streak INT NOT NULL DEFAULT 0,
    longest_streak INT NOT NULL DEFAULT 0,
    last_completed_at DATE NULL,
    CONSTRAINT fk_bible_memory_streaks_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default groups if missing
INSERT INTO bible_memory_groups (name, is_active)
SELECT vals.name, 1
FROM (
    SELECT 'Junior' AS name
    UNION ALL SELECT 'Teen'
    UNION ALL SELECT 'Adult'
) AS vals
LEFT JOIN bible_memory_groups g ON g.name = vals.name
WHERE g.id IS NULL;

-- Seed "Bible Adventures" menu under Tools (falls back to root if Tools not found)
INSERT INTO menu (parent_id, title, link, sort_order, visible)
SELECT 
    (SELECT id FROM menu WHERE LOWER(title) = 'tools' LIMIT 1),
    'Bible Adventures', '/bible/adventures', 99, 1
WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = '/bible/adventures');

-- Admin items under Bible Adventures
INSERT INTO menu (parent_id, title, link, sort_order, visible)
SELECT m.id, v.title, v.link, v.sort_order, 1
FROM (
    SELECT 'Assignments' AS title, '/bible/adventures/assignments' AS link, 101 AS sort_order
    UNION ALL SELECT 'Dashboards', '/bible/adventures/dashboards', 102
    UNION ALL SELECT 'User Progress', '/bible/adventures/progress', 103
    UNION ALL SELECT 'Attempts Export', '/bible/adventures/attempts-export', 104
) v
JOIN menu m ON m.link = '/bible/adventures'
WHERE NOT EXISTS (SELECT 1 FROM menu x WHERE x.link = v.link);

-- Grant access to Bible Adventures for authenticated roles; adjust role IDs as needed
INSERT INTO menu_roles (menu_id, role_id, access_level)
SELECT m.id, r.id, 2
FROM menu m
JOIN roles r ON LOWER(r.name) IN ('administrator','teacher','secretary','pastor','member')
WHERE m.link = '/bible/adventures'
  AND NOT EXISTS (
    SELECT 1 FROM menu_roles mr WHERE mr.menu_id = m.id AND mr.role_id = r.id
  );

-- Grant admin submenus to admin roles
INSERT INTO menu_roles (menu_id, role_id, access_level)
SELECT m.id, r.id, 2
FROM menu m
JOIN roles r ON LOWER(r.name) IN ('administrator','teacher','secretary','pastor')
WHERE m.link IN (
    '/bible/adventures/assignments',
    '/bible/adventures/dashboards',
    '/bible/adventures/progress',
    '/bible/adventures/attempts-export'
)
  AND NOT EXISTS (
    SELECT 1 FROM menu_roles mr WHERE mr.menu_id = m.id AND mr.role_id = r.id
  );
