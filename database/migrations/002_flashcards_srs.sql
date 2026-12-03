-- Migration 002: Add SM-2 spaced repetition columns and index to user_flashcards
-- Compatible with MySQL 5.7+ / MariaDB 10.3+ (XAMPP & InfinityFree)

ALTER TABLE user_flashcards
    ADD COLUMN ease_factor DECIMAL(4,2) NOT NULL DEFAULT 2.50 AFTER last_reviewed_at,
    ADD COLUMN interval_days SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER ease_factor,
    ADD COLUMN next_review_at DATE NULL DEFAULT NULL AFTER interval_days;

ALTER TABLE user_flashcards
    ADD KEY idx_flashcards_next_review (user_id, next_review_at);
