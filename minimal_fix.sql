-- MINIMAL FIX: Just solve the duplicate email issue
-- Run this first to get the system working

-- 1. Fix the IC number data type
ALTER TABLE `user` MODIFY COLUMN `ic_number` BIGINT DEFAULT NULL;

-- 2. Convert empty strings to NULL to avoid unique constraint violations
UPDATE `user` SET `user_email` = NULL WHERE `user_email` = '';
UPDATE `user` SET `user_password` = NULL WHERE `user_password` = '';

-- 3. Allow NULL values in email and password columns
ALTER TABLE `user` MODIFY COLUMN `user_email` varchar(100) DEFAULT NULL;
ALTER TABLE `user` MODIFY COLUMN `user_password` varchar(255) DEFAULT NULL;

-- 4. Clean up IC number data
UPDATE `user` SET `ic_number` = NULL WHERE `ic_number` = 0;

SELECT 'Minimal fix completed - you can now create users!' as result;