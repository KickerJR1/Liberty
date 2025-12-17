ALTER TABLE pastor_appointments
    ADD COLUMN requester_response_token CHAR(64) NULL AFTER suggested_time,
    ADD COLUMN requester_response_token_expires DATETIME NULL AFTER requester_response_token,
    ADD COLUMN requester_response_status ENUM('none','pending','accepted','declined') NOT NULL DEFAULT 'none' AFTER requester_response_token_expires,
    ADD COLUMN requester_response_at DATETIME NULL AFTER requester_response_status,
    ADD INDEX idx_pastor_appt_response_token (requester_response_token);
