-- Migration 003: Create user_exercise_mistakes table for Mistakes Review (/review)
-- Compatible with MySQL 5.7+ / MariaDB 10.3+ (XAMPP & InfinityFree)

CREATE TABLE IF NOT EXISTS user_exercise_mistakes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    lesson_id INT UNSIGNED NOT NULL,
    exercise_key CHAR(16) NOT NULL,
    exercise_type VARCHAR(40) NOT NULL,
    wrong_count SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    last_wrong_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_lesson_ex (user_id, lesson_id, exercise_key),
    KEY idx_mistakes_active (user_id, resolved_at, last_wrong_at),
    CONSTRAINT fk_mistakes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_mistakes_lesson FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
