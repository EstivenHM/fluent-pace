-- Migration 004: User daily learning goals (T24)
-- Compatible with MySQL / MariaDB (InnoDB, utf8mb4) and InfinityFree phpMyAdmin imports.

CREATE TABLE IF NOT EXISTS `user_goals` (
    `user_id` INT UNSIGNED NOT NULL,
    `daily_lessons_goal` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `daily_exercises_goal` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    CONSTRAINT `fk_goals_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
