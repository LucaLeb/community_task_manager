-- ============================================================
-- Migration: 001_create_users_table.sql
-- Description: User authentication and profile data
-- Dependencies: None
-- ============================================================

-- Drop table if exists (development only)
DROP TABLE IF EXISTS users;

-- Create users table
CREATE TABLE users (
    -- Primary key
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- Authentication
    username VARCHAR(50) NOT NULL UNIQUE COMMENT 'Unique username for login',
    email VARCHAR(255) NOT NULL UNIQUE COMMENT 'Email address (unique)',
    password_hash VARCHAR(255) NOT NULL COMMENT 'Bcrypt hash (cost 12)',

    -- Profile
    display_name VARCHAR(100) NOT NULL COMMENT 'Public display name',

    -- Authorization
    role ENUM('user', 'admin') DEFAULT 'user' NOT NULL COMMENT 'User role for future RBAC',

    -- Status
    is_active TINYINT(1) DEFAULT 1 NOT NULL COMMENT '1=active, 0=disabled',

    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL,

    -- Indexes for performance
    INDEX idx_username (username) COMMENT 'Fast login lookup',
    INDEX idx_email (email) COMMENT 'Email uniqueness and lookup',
    INDEX idx_active (is_active) COMMENT 'Filter active users',
    INDEX idx_role (role) COMMENT 'Role-based queries'

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='User accounts for authentication and profile';
