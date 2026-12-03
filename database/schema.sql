-- Fluent Pace - MySQL / MariaDB Schema (InnoDB, utf8mb4)
-- Compatible with local XAMPP and InfinityFree phpMyAdmin imports.
--
-- For local XAMPP, create and select the database first if it does not exist:
-- CREATE DATABASE IF NOT EXISTS `fluent_pace` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `fluent_pace`;

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `display_name` VARCHAR(80) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    `current_level` ENUM('A1', 'A2', 'B1', 'B2') NOT NULL DEFAULT 'A1',
    `ai_access_enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `last_login_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role` (`role`),
    KEY `idx_users_ai_access` (`ai_access_enabled`),
    KEY `idx_users_last_login` (`last_login_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_streaks` (
    `user_id` INT UNSIGNED NOT NULL,
    `current_streak` INT UNSIGNED NOT NULL DEFAULT 0,
    `longest_streak` INT UNSIGNED NOT NULL DEFAULT 0,
    `last_activity_date` DATE NULL DEFAULT NULL,
    `freezes_available` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `last_freeze_used_at` DATE NULL DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    KEY `idx_streaks_current` (`current_streak`),
    CONSTRAINT `fk_streaks_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_daily_activity` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `activity_date` DATE NOT NULL,
    `lessons_completed` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `exercises_solved` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_date` (`user_id`, `activity_date`),
    KEY `idx_activity_date` (`activity_date`),
    CONSTRAINT `fk_daily_activity_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lessons` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(120) NOT NULL,
    `lesson_kind` ENUM('lesson', 'checkpoint', 'placement', 'story') NOT NULL DEFAULT 'lesson',
    `cefr_level` ENUM('A1', 'A2', 'B1', 'B2') NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `summary` VARCHAR(255) NOT NULL,
    `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `content_json` LONGTEXT NOT NULL,
    `is_published` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_lesson_slug` (`slug`),
    KEY `idx_lessons_level_order` (`cefr_level`, `is_published`, `sort_order`),
    KEY `idx_lessons_kind_level_order` (`lesson_kind`, `cefr_level`, `is_published`, `sort_order`),
    KEY `idx_lessons_created_by` (`created_by`),
    CONSTRAINT `fk_lessons_created_by`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_lesson_progress` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `lesson_id` INT UNSIGNED NOT NULL,
    `best_score` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `attempts_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
    `first_completed_at` DATETIME NULL DEFAULT NULL,
    `last_practiced_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_lesson` (`user_id`, `lesson_id`),
    KEY `idx_progress_lesson` (`lesson_id`, `is_completed`),
    CONSTRAINT `fk_progress_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_progress_lesson`
        FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_flashcards` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `word` VARCHAR(100) NOT NULL,
    `translation_hint` VARCHAR(255) NOT NULL DEFAULT '',
    `cefr_level` ENUM('A1', 'A2', 'B1', 'B2') NOT NULL DEFAULT 'A1',
    `status` ENUM('review_later', 'mastered') NOT NULL DEFAULT 'review_later',
    `review_count` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `last_reviewed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `ease_factor` DECIMAL(4,2) NOT NULL DEFAULT 2.50,
    `interval_days` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `next_review_at` DATE NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_word` (`user_id`, `word`),
    KEY `idx_flashcards_status` (`user_id`, `status`),
    KEY `idx_flashcards_next_review` (`user_id`, `next_review_at`),
    CONSTRAINT `fk_flashcards_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `feedback_messages` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `category` ENUM('bug', 'content_error', 'suggestion', 'other') NOT NULL DEFAULT 'suggestion',
    `subject` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `lesson_reference` VARCHAR(120) NULL DEFAULT NULL,
    `exercise_key` CHAR(16) NULL DEFAULT NULL,
    `status` ENUM('pending', 'reviewed', 'resolved') NOT NULL DEFAULT 'pending',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `resolved_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_feedback_user` (`user_id`),
    KEY `idx_feedback_status_date` (`status`, `created_at`),
    CONSTRAINT `fk_feedback_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_generation_cache` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `prompt_hash` CHAR(64) NOT NULL,
    `cefr_level` ENUM('A1', 'A2', 'B1', 'B2') NOT NULL,
    `topic` VARCHAR(150) NOT NULL,
    `generated_json` LONGTEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ai_prompt_hash` (`prompt_hash`),
    KEY `idx_ai_cache_level` (`cefr_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_exercise_mistakes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `lesson_id` INT UNSIGNED NOT NULL,
    `exercise_key` CHAR(16) NOT NULL,
    `exercise_type` VARCHAR(40) NOT NULL,
    `wrong_count` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `last_wrong_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `resolved_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_lesson_ex` (`user_id`, `lesson_id`, `exercise_key`),
    KEY `idx_mistakes_active` (`user_id`, `resolved_at`, `last_wrong_at`),
    CONSTRAINT `fk_mistakes_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mistakes_lesson`
        FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_goals` (
    `user_id` INT UNSIGNED NOT NULL,
    `daily_lessons_goal` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `daily_exercises_goal` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    CONSTRAINT `fk_goals_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_achievements` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `achievement_key` VARCHAR(60) NOT NULL,
    `unlocked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_achievement` (`user_id`, `achievement_key`),
    CONSTRAINT `fk_achievements_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exercise_stats` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lesson_id` INT UNSIGNED NOT NULL,
    `exercise_key` CHAR(16) NOT NULL,
    `exercise_type` VARCHAR(40) NOT NULL DEFAULT '',
    `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
    `wrong` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_lesson_exercise` (`lesson_id`, `exercise_key`),
    KEY `idx_stats_wrong` (`wrong`, `attempts`),
    CONSTRAINT `fk_exstats_lesson`
        FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
