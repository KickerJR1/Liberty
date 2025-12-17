CREATE TABLE IF NOT EXISTS bible_usage_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(50) NOT NULL,
    book INT NULL,
    chapter INT NULL,
    verse INT NULL,
    search_term VARCHAR(255) DEFAULT NULL,
    metadata TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(255) DEFAULT NULL,
    occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usage_action_time (action, occurred_at),
    INDEX idx_usage_book_chapter (book, chapter, occurred_at),
    INDEX idx_usage_search_term (search_term),
    INDEX idx_usage_time (occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
