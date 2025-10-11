-- Fix IC number column to support 12-digit Malaysian IC numbers
-- Step 1: Drop the existing column if it exists
ALTER TABLE `user` DROP COLUMN IF EXISTS `ic_number`;

-- Step 2: Add the new column with correct data type
ALTER TABLE `user` ADD COLUMN `ic_number` BIGINT DEFAULT NULL AFTER `user_id`;

-- Step 3: Add index for better performance
ALTER TABLE `user` ADD INDEX `idx_ic_number` (`ic_number`);

-- Step 4: Update existing records to have NULL ic_number (they can be updated later by admin)