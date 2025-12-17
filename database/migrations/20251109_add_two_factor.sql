ALTER TABLE users
    ADD COLUMN two_factor_secret VARCHAR(255) NULL AFTER password_hash,
    ADD COLUMN two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER two_factor_secret,
    ADD COLUMN two_factor_required TINYINT(1) NOT NULL DEFAULT 0 AFTER two_factor_enabled;

CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO site_settings (setting_key, setting_value)
VALUES ('two_factor_mode', 'off')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
