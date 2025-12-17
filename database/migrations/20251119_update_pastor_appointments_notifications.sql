ALTER TABLE pastor_appointments
    ADD COLUMN pastor_seen TINYINT(1) NOT NULL DEFAULT 0 AFTER reply_message,
    ADD COLUMN notification_sent_at DATETIME NULL AFTER pastor_seen,
    ADD COLUMN requester_notified_at DATETIME NULL AFTER notification_sent_at;
