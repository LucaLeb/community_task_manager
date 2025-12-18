-- ============================================================
-- Migration: 003_create_calendar_events_table.sql
-- Description: Annual recurring events (birthdays, anniversaries)
-- Dependencies: 001_create_users_table.sql
-- ============================================================

-- Drop table if exists (development only)
DROP TABLE IF EXISTS calendar_events;

-- Create calendar_events table
CREATE TABLE calendar_events (
    -- Primary key
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- Event data
    title VARCHAR(200) NOT NULL COMMENT 'Event name (e.g., "Birthday - John")',
    description TEXT COMMENT 'Additional event details',

    -- Date storage (only month/day, not year - for annual recurrence)
    event_month TINYINT UNSIGNED NOT NULL COMMENT 'Month (1-12)',
    event_day TINYINT UNSIGNED NOT NULL COMMENT 'Day (1-31)',

    -- Recurrence
    is_recurring TINYINT(1) DEFAULT 1 NOT NULL COMMENT '1=repeats yearly, 0=one-time',

    -- Ownership
    created_by INT UNSIGNED NOT NULL COMMENT 'User who created the event',

    -- Status
    is_active TINYINT(1) DEFAULT 1 NOT NULL COMMENT '1=active, 0=disabled/deleted',

    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL,

    -- Foreign keys
    CONSTRAINT fk_calendar_created_by
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,

    -- Indexes for performance
    INDEX idx_month_day (event_month, event_day) COMMENT 'Find events by date (for alert generation)',
    INDEX idx_active (is_active) COMMENT 'Filter active events',
    INDEX idx_created_by (created_by) COMMENT 'Events by creator',

    -- Data integrity constraints
    CONSTRAINT chk_month CHECK (event_month BETWEEN 1 AND 12),
    CONSTRAINT chk_day CHECK (event_day BETWEEN 1 AND 31)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Annual recurring calendar events';
