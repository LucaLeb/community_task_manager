-- ============================================================
-- Migration: 004_create_notifications_table.sql
-- Description: Decoupled notification system (generation + delivery)
-- Dependencies: 001_create_users_table.sql
-- ============================================================

-- Drop table if exists (development only)
DROP TABLE IF EXISTS notifications;

-- Create notifications table
CREATE TABLE notifications (
    -- Primary key (BIGINT for high volume)
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- Recipient
    user_id INT UNSIGNED NOT NULL COMMENT 'User receiving notification',

    -- Notification type
    type ENUM(
        'task_assigned',
        'task_completed',
        'calendar_alert_90',
        'calendar_alert_30'
    ) NOT NULL COMMENT 'Notification type/category',

    -- Content
    title VARCHAR(200) NOT NULL COMMENT 'Notification title',
    message TEXT NOT NULL COMMENT 'Notification message/body',

    -- Related entity (polymorphic reference)
    related_type ENUM('task', 'calendar_event') NOT NULL COMMENT 'Type of related entity',
    related_id INT UNSIGNED NOT NULL COMMENT 'ID of related task/event',

    -- Read status (for UI)
    is_read TINYINT(1) DEFAULT 0 NOT NULL COMMENT '0=unread, 1=read',

    -- Delivery status (for worker)
    is_sent TINYINT(1) DEFAULT 0 NOT NULL COMMENT '0=pending, 1=sent (processed by worker)',

    -- Delivery metadata
    delivery_channel ENUM('web', 'push') DEFAULT 'web' NOT NULL COMMENT 'Delivery method',
    sent_at TIMESTAMP NULL COMMENT 'When notification was sent',

    -- Timestamp
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,

    -- Foreign keys
    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,

    -- Critical indexes for performance (fan-out scenario: 1 event → 100 users)
    INDEX idx_user_unread (user_id, is_read) COMMENT 'Unread notifications per user (UI query)',
    INDEX idx_user_created (user_id, created_at) COMMENT 'Recent notifications per user',
    INDEX idx_unsent (is_sent, created_at) COMMENT 'Pending notifications for worker',
    INDEX idx_type (type) COMMENT 'Filter by notification type',
    INDEX idx_related (related_type, related_id) COMMENT 'Find notifications for entity'

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Decoupled notification queue (2-phase: generation + delivery)';
