-- Step-by-Step Database Fix Instructions
-- Run these commands ONE BY ONE in phpMyAdmin

-- =======================================================
-- STEP 1: Check what indexes currently exist
-- =======================================================
SHOW INDEX FROM `user`;

-- =======================================================
-- STEP 2: Essential fixes (run these first)
-- =======================================================

-- Fix IC number column type
ALTER TABLE `user` MODIFY COLUMN `ic_number` BIGINT DEFAULT NULL;

-- Clean up empty string data to NULL
UPDATE `user` SET `user_email` = NULL WHERE `user_email` = '';
UPDATE `user` SET `user_password` = NULL WHERE `user_password` = '';
UPDATE `user` SET `ic_number` = NULL WHERE `ic_number` = 0 OR `ic_number` = '';

-- Allow NULL values in columns
ALTER TABLE `user` MODIFY COLUMN `user_email` varchar(100) DEFAULT NULL;
ALTER TABLE `user` MODIFY COLUMN `user_password` varchar(255) DEFAULT NULL;

-- =======================================================
-- STEP 3: Handle unique constraint (run only if needed)
-- =======================================================

-- First, check what the actual index name is:
-- SHOW INDEX FROM `user` WHERE Column_name = 'user_email';

-- Then drop it using the correct name (examples):
-- Common names might be: user_email, user_email_unique, user_email_UNIQUE
-- ALTER TABLE `user` DROP INDEX `user_email`;  -- if this is the name
-- OR
-- ALTER TABLE `user` DROP INDEX `user_email_UNIQUE`;  -- if this is the name

-- Finally, recreate the unique constraint:
-- ALTER TABLE `user` ADD UNIQUE KEY `user_email_unique` (`user_email`);

-- =======================================================
-- VERIFICATION
-- =======================================================
DESCRIBE `user`;
SELECT COUNT(*) as total_users FROM `user`;
SELECT COUNT(*) as users_with_null_email FROM `user` WHERE `user_email` IS NULL;