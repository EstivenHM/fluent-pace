-- Migration 007: Create exercise_stats table for Admin Exercise Difficulty Stats (/admin/stats)
-- Compatible with MySQL 5.7+ / MariaDB 10.3+ (XAMPP & InfinityFree)

CREATE TABLE IF NOT EXISTS exercise_stats (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    lesson_id INT UNSIGNED NOT NULL,
    exercise_key CHAR(16) NOT NULL,
    exercise_type VARCHAR(40) NOT NULL DEFAULT '',
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    wrong INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_lesson_exercise (lesson_id, exercise_key),
    KEY idx_stats_wrong (wrong, attempts),
    CONSTRAINT fk_exstats_lesson FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
