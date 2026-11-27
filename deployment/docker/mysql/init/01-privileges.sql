-- Nile Health MySQL 8.4 initialization script
-- Creates the isolated testing database and dedicated test-only account.
-- Production/runtime account (nile_health_app) privileges on `nile_health` are managed
-- separately via `php artisan app:configure-db-privileges`.
CREATE DATABASE IF NOT EXISTS `nile_health_test`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'nile_health_test_user'@'%'
  IDENTIFIED BY 'nile_health_test_pass_2026';

GRANT ALL PRIVILEGES ON `nile_health_test`.* TO 'nile_health_test_user'@'%';
FLUSH PRIVILEGES;
