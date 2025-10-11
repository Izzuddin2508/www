-- Simple approach: Update thesis table step by step
-- Run these commands one by one to handle foreign key issues

-- Step 1: Check what data we have in thesis table
SELECT 'Current thesis table structure:' as info;
DESCRIBE thesis;

-- Step 2: Check for orphaned records
SELECT 'Checking for orphaned thesis records...' as status;
SELECT t.thesis_id, t.student_number, t.supervisor_number
FROM thesis t 
LEFT JOIN student s ON t.student_number = s.student_number 
WHERE s.student_number IS NULL;

-- Step 3: Check for orphaned supervisor references
SELECT t.thesis_id, t.supervisor_number
FROM thesis t 
LEFT JOIN supervisor sup ON t.supervisor_number = sup.supervisor_number 
WHERE sup.supervisor_number IS NULL;

-- Step 4: Add columns if they don't exist (run these individually)
-- ALTER TABLE `thesis` ADD COLUMN `submission_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
-- ALTER TABLE `thesis` ADD COLUMN `review_status` ENUM('pending', 'approved', 'failed', 'revision_required') DEFAULT 'pending';
-- ALTER TABLE `thesis` ADD COLUMN `review_date` TIMESTAMP NULL;
-- ALTER TABLE `thesis` ADD COLUMN `reviewer_remarks` TEXT NULL;

-- Step 5: Fix the column name issue (only if needed)
-- ALTER TABLE `thesis` CHANGE `student _number` `student_number` int NOT NULL;

-- Step 6: Clean up orphaned data (CHOOSE ONE OPTION):

-- Option A: Delete orphaned thesis records (removes data)
-- DELETE FROM thesis WHERE student_number NOT IN (SELECT student_number FROM student);
-- DELETE FROM thesis WHERE supervisor_number NOT IN (SELECT supervisor_number FROM supervisor);

-- Option B: Create placeholder records (preserves data)
-- INSERT INTO student (student_number, user_id, student_name, student_faculty, student_program)
-- SELECT DISTINCT student_number, CONCAT('PLACEHOLDER_', student_number), 'Unknown Student', 'Unknown Faculty', 'Unknown Program'
-- FROM thesis WHERE student_number NOT IN (SELECT student_number FROM student);

-- Step 7: Add indexes
-- ALTER TABLE `thesis` ADD INDEX `idx_student_number` (`student_number`);
-- ALTER TABLE `thesis` ADD INDEX `idx_supervisor_number` (`supervisor_number`);
-- ALTER TABLE `thesis` ADD INDEX `idx_review_status` (`review_status`);

-- Step 8: Add foreign key constraints (only after cleaning data)
-- ALTER TABLE `thesis` ADD CONSTRAINT `thesis_student_fk` FOREIGN KEY (`student_number`) REFERENCES `student` (`student_number`) ON DELETE CASCADE ON UPDATE CASCADE;
-- ALTER TABLE `thesis` ADD CONSTRAINT `thesis_supervisor_fk` FOREIGN KEY (`supervisor_number`) REFERENCES `supervisor` (`supervisor_number`) ON DELETE CASCADE ON UPDATE CASCADE;