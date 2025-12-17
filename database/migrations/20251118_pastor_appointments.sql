CREATE TABLE IF NOT EXISTS pastor_office_hours (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pastor_id INT NOT NULL,
    day_of_week TINYINT NOT NULL COMMENT '0=Sunday,6=Saturday',
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    effective_date DATE NULL COMMENT 'Optional single-date override',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_pastor_hours_pastor (pastor_id),
    INDEX idx_pastor_hours_day (day_of_week),
    INDEX idx_pastor_hours_date (effective_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pastor_office_blockouts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pastor_id INT NOT NULL,
    block_date DATE NOT NULL,
    reason VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_pastor_block_date (pastor_id, block_date),
    INDEX idx_pastor_block_pastor (pastor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pastor_appointments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    requester_id INT NOT NULL,
    pastor_id INT NOT NULL,
    topic VARCHAR(255) NOT NULL,
    requested_time DATETIME NOT NULL,
    status ENUM('pending','accepted','denied','suggested') NOT NULL DEFAULT 'pending',
    suggested_time DATETIME NULL,
    reply_message TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_pastor_appt_pastor (pastor_id),
    INDEX idx_pastor_appt_requester (requester_id),
    INDEX idx_pastor_appt_time (requested_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO calendar_categories (name, slug, description, color, default_visibility, is_active)
VALUES ('Pastor Calendar', 'pastor-calendar', 'Pastoral appointments and office hours.', '#5c6bc0', 'private', 1)
ON DUPLICATE KEY UPDATE
    description = VALUES(description),
    color = VALUES(color),
    default_visibility = VALUES(default_visibility),
    is_active = VALUES(is_active);

INSERT INTO menu (title, link, icon, parent_id, sort_order, visible)
SELECT 'Pastor Office Hours', 'admin/pastor/office-hours', 'bi-clock-history', parent.id,
       (SELECT COALESCE(MAX(sort_order), 0) + 1 FROM menu WHERE parent_id = parent.id),
       1
FROM menu parent
WHERE parent.title = 'Admin Tools'
  AND NOT EXISTS (SELECT 1 FROM menu WHERE link = 'admin/pastor/office-hours');

INSERT INTO menu (title, link, icon, parent_id, sort_order, visible)
SELECT 'Pastor Calendar', 'admin/pastor/calendar', 'bi-calendar-week', parent.id,
       (SELECT COALESCE(MAX(sort_order), 0) + 1 FROM menu WHERE parent_id = parent.id),
       1
FROM menu parent
WHERE parent.title = 'Admin Tools'
  AND NOT EXISTS (SELECT 1 FROM menu WHERE link = 'admin/pastor/calendar');

INSERT INTO menu (title, link, icon, parent_id, sort_order, visible)
SELECT 'Pastor Appointment', '/pastor/appointment', 'bi-person-lines-fill', NULL,
       (SELECT COALESCE(MAX(sort_order), 0) + 1 FROM menu WHERE parent_id IS NULL),
       1
WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = '/pastor/appointment');
