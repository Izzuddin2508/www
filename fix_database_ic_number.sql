-- USIM eThesis Database Update Script
-- Run this script to fix the IC number column issue and unique constraint problems

-- Step 1: Update the user table structure to fix ic_number column
ALTER TABLE `user` MODIFY COLUMN `ic_number` BIGINT DEFAULT NULL;

-- Step 2: Update existing records with invalid ic_number values to NULL
UPDATE `user` SET `ic_number` = NULL WHERE `ic_number` = 0 OR `ic_number` = '';

-- Step 3: Update existing empty email/password records to NULL to avoid unique constraint issues
UPDATE `user` SET `user_email` = NULL WHERE `user_email` = '';
UPDATE `user` SET `user_password` = NULL WHERE `user_password` = '';

-- Step 4: Allow user_email and user_password to be NULL
ALTER TABLE `user` MODIFY COLUMN `user_email` varchar(100) DEFAULT NULL;
ALTER TABLE `user` MODIFY COLUMN `user_password` varchar(255) DEFAULT NULL;

-- Step 5: Check existing indexes first
SHOW INDEX FROM `user` WHERE Key_name LIKE '%email%';

-- Step 6: Verify the changes
SELECT 'Database update completed successfully' as status;

-- Display current user table structure
DESCRIBE `user`;