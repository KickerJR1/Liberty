CREATE TABLE IF NOT EXISTS user_remember_tokens (
    selector VARCHAR(64) NOT NULL PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    user_agent_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_remember_user (user_id),
    INDEX idx_user_remember_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
