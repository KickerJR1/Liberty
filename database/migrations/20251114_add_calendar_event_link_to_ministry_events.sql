ALTER TABLE `ministry_events`
    ADD COLUMN IF NOT EXISTS `calendar_event_id` BIGINT UNSIGNED NULL AFTER `ministry_id`;

ALTER TABLE `ministry_events`
    ADD INDEX IF NOT EXISTS `idx_ministry_events_calendar` (`calendar_event_id`);
