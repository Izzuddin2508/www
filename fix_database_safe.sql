-- USIM eThesis Database Update Script (Safe Version)
-- Run each section separately if you encounter errors

-- =================================================
-- SECTION 1: Update IC Number Column
-- =================================================
ALTER TABLE `user` MODIFY COLUMN `ic_number` BIGINT DEFAULT NULL;

-- =================================================
-- SECTION 2: Clean Up Data
-- =================================================
UPDATE `user` SET `ic_number` = NULL WHERE `ic_number` = 0 OR `ic_number` = '';
UPDATE `user` SET `user_email` = NULL WHERE `user_email` = '';
UPDATE `user` SET `user_password` = NULL WHERE `user_password` = '';

-- =================================================
-- SECTION 3: Allow NULL Values in Columns
-- =================================================
ALTER TABLE `user` MODIFY COLUMN `user_email` varchar(100) DEFAULT NULL;
ALTER TABLE `user` MODIFY COLUMN `user_password` varchar(255) DEFAULT NULL;

-- =================================================
-- SECTION 4: Fix Unique Constraints (Run individually if needed)
-- =================================================

-- Try to drop existing user_email index (may fail if doesn't exist - that's OK)
-- ALTER TABLE `user` DROP INDEX `user_email`;

-- Try to drop existing user_email_unique index (may fail if doesn't exist - that's OK)  
-- ALTER TABLE `user` DROP INDEX `user_email_unique`;

-- Create new unique constraint
-- ALTER TABLE `user` ADD UNIQUE KEY `user_email_unique` (`user_email`);

-- =================================================
-- VERIFICATION
-- =================================================
SELECT 'Database update completed successfully!' as status;
DESCRIBE `user`;