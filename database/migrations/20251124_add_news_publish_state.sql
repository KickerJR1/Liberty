ALTER TABLE news_articles
    ADD COLUMN is_published TINYINT(1) NOT NULL DEFAULT 0 AFTER image_path,
    ADD COLUMN published_at DATETIME NULL AFTER is_published,
    ADD INDEX idx_news_published (is_published, created_at);
