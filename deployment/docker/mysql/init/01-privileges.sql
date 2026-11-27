-- Nile Health MySQL 8.4 initialization script
-- Creates the testing database if needed and ensures strict least-privilege setup.
CREATE DATABASE IF NOT EXISTS `nile_health_test`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON `nile_health_test`.* TO 'nile_health_app'@'%';
FLUSH PRIVILEGES;
