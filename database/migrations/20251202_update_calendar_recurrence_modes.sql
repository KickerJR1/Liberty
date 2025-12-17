ALTER TABLE calendar_events
    ADD COLUMN recurrence_month_mode ENUM('day_of_month','nth_weekday') NULL DEFAULT NULL AFTER recurrence_interval,
    ADD COLUMN recurrence_month_day TINYINT NULL DEFAULT NULL AFTER recurrence_month_mode,
    ADD COLUMN recurrence_month_week TINYINT NULL DEFAULT NULL AFTER recurrence_month_day,
    ADD COLUMN recurrence_month_weekday VARCHAR(3) NULL DEFAULT NULL AFTER recurrence_month_week,
    ADD COLUMN recurrence_year_mode ENUM('date','nth_weekday','julian') NULL DEFAULT NULL AFTER recurrence_month_weekday,
    ADD COLUMN recurrence_year_month TINYINT NULL DEFAULT NULL AFTER recurrence_year_mode,
    ADD COLUMN recurrence_year_day TINYINT NULL DEFAULT NULL AFTER recurrence_year_month,
    ADD COLUMN recurrence_year_week TINYINT NULL DEFAULT NULL AFTER recurrence_year_day,
    ADD COLUMN recurrence_year_weekday VARCHAR(3) NULL DEFAULT NULL AFTER recurrence_year_week,
    ADD COLUMN recurrence_year_julian SMALLINT NULL DEFAULT NULL AFTER recurrence_year_weekday;
