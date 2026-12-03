-- Migration 009: Per-user AI access control on users table
-- Compatible with MySQL 5.7+ / MariaDB 10.3+ (XAMPP & InfinityFree)

ALTER TABLE users
    ADD COLUMN ai_access_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER current_level;

ALTER TABLE users
    ADD KEY idx_users_ai_access (ai_access_enabled);
