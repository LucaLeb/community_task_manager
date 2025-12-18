-- ============================================================
-- Migration: 005_create_sessions_table.sql
-- Description: Database-backed session storage (optional)
-- Dependencies: 001_create_users_table.sql
-- Note: Optional - Use only if implementing DB session handler
-- ============================================================

-- Drop table if exists (development only)
DROP TABLE IF EXISTS sessions;

-- Create sessions table
CREATE TABLE sessions (
    -- Session identifier (primary key)
    session_id VARCHAR(128) PRIMARY KEY COMMENT 'PHP session ID (PHPSESSID)',

    -- User association
    user_id INT UNSIGNED NOT NULL COMMENT 'Authenticated user',

    -- Session metadata
    ip_address VARCHAR(45) COMMENT 'Client IP (IPv4 or IPv6)',
    user_agent VARCHAR(255) COMMENT 'Browser user agent',

    -- Session data (serialized PHP session data)
    session_data TEXT COMMENT 'Serialized session variables',

    -- Activity tracking
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL COMMENT 'Last request time',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL COMMENT 'Session creation time',

    -- Foreign keys
    CONSTRAINT fk_sessions_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,

    -- Indexes for performance
    INDEX idx_user_activity (user_id, last_activity) COMMENT 'Active sessions per user',
    INDEX idx_last_activity (last_activity) COMMENT 'Find expired sessions for cleanup'

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Database session storage (optional, can use file-based sessions)';
