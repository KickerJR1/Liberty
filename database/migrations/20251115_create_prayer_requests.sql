CREATE TABLE IF NOT EXISTS prayer_requests (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    requester_name VARCHAR(150) NOT NULL,
    requester_email VARCHAR(255) NULL,
    requester_phone VARCHAR(50) NULL,
    request_text TEXT NOT NULL,
    acknowledged TINYINT(1) NOT NULL DEFAULT 0,
    acknowledged_at DATETIME NULL,
    acknowledged_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_prayer_requests_ack (acknowledged),
    INDEX idx_prayer_requests_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

