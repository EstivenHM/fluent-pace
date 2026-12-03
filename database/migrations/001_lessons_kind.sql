-- Migration 001: Add lesson_kind column and composite index to lessons
-- Compatible with MySQL 5.7+ / MariaDB 10.3+ (XAMPP & InfinityFree)

ALTER TABLE lessons
    ADD COLUMN lesson_kind ENUM('lesson', 'checkpoint', 'placement', 'story') NOT NULL DEFAULT 'lesson' AFTER slug;

ALTER TABLE lessons
    ADD KEY idx_lessons_kind_level_order (lesson_kind, cefr_level, is_published, sort_order);
