-- Migration 006: Add streak freeze columns to user_streaks
-- Compatible with MySQL 5.7+ / MariaDB 10.3+ (XAMPP & InfinityFree)

ALTER TABLE user_streaks
    ADD COLUMN freezes_available TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER last_activity_date,
    ADD COLUMN last_freeze_used_at DATE NULL DEFAULT NULL AFTER freezes_available;
