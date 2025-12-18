-- Migration 006: Add FCM token support to users table
-- Purpose: Store Firebase Cloud Messaging tokens for push notifications
-- Compatible with existing installations (backward compatible)

ALTER TABLE `users`
ADD COLUMN `fcm_token` VARCHAR(255) NULL DEFAULT NULL AFTER `password_hash`,
ADD INDEX `idx_fcm_token` (`fcm_token`);

-- Notes:
-- 1. fcm_token is nullable - users without mobile app have NULL
-- 2. Index on fcm_token for fast lookup when sending push notifications
-- 3. Single token per user (new login overwrites previous token)
-- 4. Token invalidation handled by worker on FCM errors
