CREATE TABLE IF NOT EXISTS news_articles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    body MEDIUMTEXT NOT NULL,
    excerpt TEXT NULL,
    image_path VARCHAR(255) NULL,
    author_id INT NOT NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_news_author (author_id),
    INDEX idx_news_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO menu (title, link, icon, parent_id, sort_order, visible)
SELECT 'News', '/pastor/news', 'bi-newspaper', parent.id,
       (SELECT COALESCE(MAX(sort_order), 0) + 1 FROM menu WHERE parent_id = parent.id),
       1
FROM menu parent
WHERE parent.title = 'Pastor'
  AND NOT EXISTS (SELECT 1 FROM menu WHERE link = '/pastor/news');
