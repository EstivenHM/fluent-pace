-- Migration 008: Add exercise_key column to feedback_messages
-- Compatible with MySQL 5.7+ / MariaDB 10.3+ (XAMPP & InfinityFree)

ALTER TABLE feedback_messages
    ADD COLUMN exercise_key CHAR(16) NULL DEFAULT NULL AFTER lesson_reference;
