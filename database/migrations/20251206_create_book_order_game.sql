-- Book Order Drag-and-Drop game schema

-- Add canonical order and optional short name to books_of_the_bible
ALTER TABLE books_of_the_bible
  ADD COLUMN IF NOT EXISTS canonical_order INT UNSIGNED NULL AFTER testament,
  ADD COLUMN IF NOT EXISTS short_name VARCHAR(50) NULL AFTER canonical_order;

-- Game configuration presets (per audience/difficulty)
CREATE TABLE IF NOT EXISTS game_book_order_config (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    difficulty_key VARCHAR(50) NOT NULL,
    testament_scope ENUM('OT','NT','FULL') NOT NULL DEFAULT 'FULL',
    min_books INT UNSIGNED NOT NULL DEFAULT 5,
    max_books INT UNSIGNED NOT NULL DEFAULT 10,
    time_limit_seconds INT UNSIGNED NULL,
    hints_enabled TINYINT(1) NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    allowed_group ENUM('YOUTH','TEEN','ADULT','ALL') NOT NULL DEFAULT 'ALL',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_game_book_order_config_key (difficulty_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Game attempt results
CREATE TABLE IF NOT EXISTS game_book_order_results (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    config_id INT UNSIGNED NOT NULL,
    total_books INT UNSIGNED NOT NULL,
    correct_positions INT UNSIGNED NOT NULL DEFAULT 0,
    time_taken_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    hints_used INT UNSIGNED NOT NULL DEFAULT 0,
    score INT NOT NULL DEFAULT 0,
    played_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_game_book_order_results_user (user_id),
    KEY idx_game_book_order_results_config (config_id),
    KEY idx_game_book_order_results_played (played_at),
    CONSTRAINT fk_game_book_order_results_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_game_book_order_results_config FOREIGN KEY (config_id) REFERENCES game_book_order_config (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
