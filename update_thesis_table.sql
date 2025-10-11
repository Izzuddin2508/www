-- Update thesis table for review functionality
-- Fix column name and constraints, add review fields

-- First, let's safely drop indexes if they exist
-- Check and drop indexes safely
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE table_schema = DATABASE() AND table_name = 'thesis' AND index_name = 'student _number') > 0,
    'ALTER TABLE `thesis` DROP INDEX `student _number`',
    'SELECT "Index student _number does not exist, skipping..."'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE table_schema = DATABASE() AND table_name = 'thesis' AND index_name = 'supervisor_number') > 0,
    'ALTER TABLE `thesis` DROP INDEX `supervisor_number`',
    'SELECT "Index supervisor_number does not exist, skipping..."'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Rename the column to fix the space issue (only if it exists with space)
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema = DATABASE() AND table_name = 'thesis' AND column_name = 'student _number') > 0,
    'ALTER TABLE `thesis` CHANGE `student _number` `student_number` int NOT NULL',
    'SELECT "Column student _number does not exist or already renamed, skipping..."'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add new columns for review functionality (only if they don't exist)
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema = DATABASE() AND table_name = 'thesis' AND column_name = 'submission_date') = 0,
    'ALTER TABLE `thesis` ADD COLUMN `submission_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
    'SELECT "Column submission_date already exists, skipping..."'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema = DATABASE() AND table_name = 'thesis' AND column_name = 'review_status') = 0,
    'ALTER TABLE `thesis` ADD COLUMN `review_status` ENUM(\'pending\', \'approved\', \'failed\', \'revision_required\') DEFAULT \'pending\'',
    'SELECT "Column review_status already exists, skipping..."'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema = DATABASE() AND table_name = 'thesis' AND column_name = 'review_date') = 0,
    'ALTER TABLE `thesis` ADD COLUMN `review_date` TIMESTAMP NULL',
    'SELECT "Column review_date already exists, skipping..."'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema = DATABASE() AND table_name = 'thesis' AND column_name = 'reviewer_remarks') = 0,
    'ALTER TABLE `thesis` ADD COLUMN `reviewer_remarks` TEXT NULL',
    'SELECT "Column reviewer_remarks already exists, skipping..."'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add proper indexes (non-unique to allow multiple submissions) only if they don't exist
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE table_schema = DATABASE() AND table_name = 'thesis' AND index_name = 'idx_student_number') = 0,
    'ALTER TABLE `thesis` ADD INDEX `idx_student_number` (`student_number`)',
    'SELECT "Index idx_student_number already exists, skipping..."'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE table_schema = DATABASE() AND table_name = 'thesis' AND index_name = 'idx_supervisor_number') = 0,
    'ALTER TABLE `thesis` ADD INDEX `idx_supervisor_number` (`supervisor_number`)',
    'SELECT "Index idx_supervisor_number already exists, skipping..."'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE table_schema = DATABASE() AND table_name = 'thesis' AND index_name = 'idx_review_status') = 0,
    'ALTER TABLE `thesis` ADD INDEX `idx_review_status` (`review_status`)',
    'SELECT "Index idx_review_status already exists, skipping..."'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add foreign key constraints only if they don't exist
-- First, check for orphaned records and handle them

-- Check for orphaned thesis records that don't have corresponding student records
SELECT 'Checking for orphaned thesis records...' as status;

-- Show orphaned records before cleanup (for reference)
SELECT CONCAT('Found ', COUNT(*), ' orphaned thesis records') as orphan_count
FROM thesis t 
LEFT JOIN student s ON t.student_number = s.student_number 
WHERE s.student_number IS NULL;

-- Option 1: Delete orphaned thesis records (safer approach)
-- Uncomment the line below if you want to delete orphaned records
-- DELETE t FROM thesis t LEFT JOIN student s ON t.student_number = s.student_number WHERE s.student_number IS NULL;

-- Option 2: Create placeholder student records for orphaned thesis (alternative approach)
-- This preserves the thesis data by creating basic student records
INSERT IGNORE INTO student (student_number, user_id, student_name, student_faculty, student_program)
SELECT DISTINCT 
    t.student_number,
    CONCAT('MISSING_', t.student_number) as user_id,
    'Unknown Student' as student_name,
    'Unknown Faculty' as student_faculty,
    'Unknown Program' as student_program
FROM thesis t 
LEFT JOIN student s ON t.student_number = s.student_number 
WHERE s.student_number IS NULL;

-- Do the same check for supervisor references
SELECT CONCAT('Found ', COUNT(*), ' orphaned supervisor references') as supervisor_orphan_count
FROM thesis t 
LEFT JOIN supervisor s ON t.supervisor_number = s.supervisor_number 
WHERE s.supervisor_number IS NULL;

-- Create placeholder supervisor records for orphaned thesis
INSERT IGNORE INTO supervisor (supervisor_number, user_id, supervisor_name, supervisor_faculty, supervisor_department)
SELECT DISTINCT 
    t.supervisor_number,
    CONCAT('MISSING_SUP_', t.supervisor_number) as user_id,
    'Unknown Supervisor' as supervisor_name,
    'Unknown Faculty' as supervisor_faculty,
    'Unknown Department' as supervisor_department
FROM thesis t 
LEFT JOIN supervisor s ON t.supervisor_number = s.supervisor_number 
WHERE s.supervisor_number IS NULL;

-- Now add foreign key constraints only if they don't exist
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
     WHERE table_schema = DATABASE() AND table_name = 'thesis' AND constraint_name = 'thesis_student_fk') = 0,
    'ALTER TABLE `thesis` ADD CONSTRAINT `thesis_student_fk` FOREIGN KEY (`student_number`) REFERENCES `student` (`student_number`) ON DELETE CASCADE ON UPDATE CASCADE',
    'SELECT "Foreign key thesis_student_fk already exists, skipping..."'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
     WHERE table_schema = DATABASE() AND table_name = 'thesis' AND constraint_name = 'thesis_supervisor_fk') = 0,
    'ALTER TABLE `thesis` ADD CONSTRAINT `thesis_supervisor_fk` FOREIGN KEY (`supervisor_number`) REFERENCES `supervisor` (`supervisor_number`) ON DELETE CASCADE ON UPDATE CASCADE',
    'SELECT "Foreign key thesis_supervisor_fk already exists, skipping..."'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;