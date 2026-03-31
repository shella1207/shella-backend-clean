-- SQL Commands to Add Authentication Fields to portal_logistices Table
-- Execute these commands directly in your database

-- Add password field (nullable for existing records)
ALTER TABLE `portal_logistices` 
ADD COLUMN `password` VARCHAR(255) NULL AFTER `email`;

-- Add remember_token field for "remember me" functionality
ALTER TABLE `portal_logistices` 
ADD COLUMN `remember_token` VARCHAR(100) NULL AFTER `password`;

-- Add is_active field to enable/disable accounts
ALTER TABLE `portal_logistices` 
ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `remember_token`;

-- Add last_login_at field to track user activity
ALTER TABLE `portal_logistices` 
ADD COLUMN `last_login_at` TIMESTAMP NULL AFTER `is_active`;

-- Optional: Add indexes for faster login queries (email, phone, national_id)
-- Note: Only add unique constraint if you want one account per email/phone
-- Since users can login with all three, we'll handle uniqueness in application logic

-- Index on email for faster lookups
ALTER TABLE `portal_logistices` 
ADD INDEX `idx_portal_logistices_email` (`email`);

-- Index on phone for faster lookups
ALTER TABLE `portal_logistices` 
ADD INDEX `idx_portal_logistices_phone` (`phone`);

-- Index on national_id for faster lookups (already might exist, but safe to add)
ALTER TABLE `portal_logistices` 
ADD INDEX `idx_portal_logistices_national_id` (`national_id`);

-- Index on is_active for filtering active users
ALTER TABLE `portal_logistices` 
ADD INDEX `idx_portal_logistices_is_active` (`is_active`);


