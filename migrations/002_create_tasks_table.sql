-- ============================================================
-- Migration: 002_create_tasks_table.sql
-- Description: Community task management with assignments
-- Dependencies: 001_create_users_table.sql
-- ============================================================

-- Drop table if exists (development only)
DROP TABLE IF EXISTS tasks;

-- Create tasks table
CREATE TABLE tasks (
    -- Primary key
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- Task data
    title VARCHAR(200) NOT NULL COMMENT 'Task title/summary',
    description TEXT COMMENT 'Detailed task description',

    -- Assignment
    created_by INT UNSIGNED NOT NULL COMMENT 'User who created the task',
    assigned_to INT UNSIGNED NOT NULL COMMENT 'User assigned to complete task',

    -- Status
    status ENUM('pending', 'completed') DEFAULT 'pending' NOT NULL COMMENT 'Task completion status',

    -- Completion data (filled when status = completed)
    completed_at TIMESTAMP NULL COMMENT 'When task was marked complete',
    observations TEXT COMMENT 'Completion notes/observations',
    amount_spent DECIMAL(10,2) NULL COMMENT 'Money spent on task (optional)',

    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL,

    -- Foreign keys
    CONSTRAINT fk_tasks_created_by
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_tasks_assigned_to
        FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE CASCADE,

    -- Indexes for performance (critical for 100 concurrent users)
    INDEX idx_assigned_to_status (assigned_to, status) COMMENT 'User tasks by status (most common query)',
    INDEX idx_created_by (created_by) COMMENT 'Tasks created by user',
    INDEX idx_status (status) COMMENT 'Filter by status',
    INDEX idx_created_at (created_at) COMMENT 'Sort by creation date'

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Community task assignments (never deleted, historical record)';
