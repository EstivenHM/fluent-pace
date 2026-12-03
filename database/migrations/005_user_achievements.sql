-- Migration 005: Create user_achievements table for unlocked badges
-- Compatible with MySQL 5.7+ / MariaDB 10.3+ (XAMPP & InfinityFree)

CREATE TABLE IF NOT EXISTS user_achievements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    achievement_key VARCHAR(60) NOT NULL,
    unlocked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_achievement (user_id, achievement_key),
    CONSTRAINT fk_achievements_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
