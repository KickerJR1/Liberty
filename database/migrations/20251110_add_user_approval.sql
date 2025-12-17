ALTER TABLE users
    ADD COLUMN is_approved TINYINT(1) NOT NULL DEFAULT 0 AFTER interests,
    ADD COLUMN approved_at DATETIME NULL AFTER is_approved,
    ADD COLUMN approved_by INT NULL AFTER approved_at;
