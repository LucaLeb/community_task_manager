-- ============================================================
-- Run All Migrations
-- Description: Execute all migrations in correct order
-- Usage: mysql -u root -p task_manager < run_all_migrations.sql
-- ============================================================

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS task_manager
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE task_manager;

-- Display start
SELECT 'Starting migrations...' AS status;

-- Migration 001: Users table
SELECT '001: Creating users table...' AS status;
SOURCE 001_create_users_table.sql;

-- Migration 002: Tasks table
SELECT '002: Creating tasks table...' AS status;
SOURCE 002_create_tasks_table.sql;

-- Migration 003: Calendar events table
SELECT '003: Creating calendar_events table...' AS status;
SOURCE 003_create_calendar_events_table.sql;

-- Migration 004: Notifications table
SELECT '004: Creating notifications table...' AS status;
SOURCE 004_create_notifications_table.sql;

-- Migration 005: Sessions table (optional)
SELECT '005: Creating sessions table...' AS status;
SOURCE 005_create_sessions_table.sql;

-- Verify tables created
SELECT 'Migrations completed!' AS status;
SHOW TABLES;
