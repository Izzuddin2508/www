-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Oct 11, 2025 at 03:23 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `fyp`
--

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

CREATE TABLE `student` (
  `student_number` int NOT NULL,
  `user_id` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `student_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `student_faculty` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `student_program` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `supervisor_number` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`student_number`, `user_id`, `student_name`, `student_faculty`, `student_program`, `supervisor_number`) VALUES
(5, '22222', 'norman', 'cscsc', 'cs', 3);

-- --------------------------------------------------------

--
-- Table structure for table `supervisor`
--

CREATE TABLE `supervisor` (
  `supervisor_number` int NOT NULL,
  `user_id` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `supervisor_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `supervisor_faculty` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `supervisor_department` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supervisor`
--

INSERT INTO `supervisor` (`supervisor_number`, `user_id`, `supervisor_name`, `supervisor_faculty`, `supervisor_department`) VALUES
(1, 'S1001', 'Dr. Ahmad Zulkifli', 'Faculty of Science and Technology', 'Computer Science Department'),
(2, 'S1002', 'Dr. Noraini Hassan', 'Faculty of Leadership and Management', 'Islamic Studies Department'),
(3, '11111', 'Dr Mamat Khalid', 'cs', 'cs');

-- --------------------------------------------------------

--
-- Table structure for table `thesis`
--

CREATE TABLE `thesis` (
  `thesis_id` int NOT NULL,
  `thesis_title` varchar(255) NOT NULL,
  `thesis_path` varchar(255) NOT NULL,
  `student_number` int NOT NULL,
  `supervisor_number` int NOT NULL,
  `thesis_remark` varchar(255) NOT NULL,
  `submission_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `review_status` enum('pending','approved','failed','revision_required') DEFAULT 'pending',
  `review_date` timestamp NULL DEFAULT NULL,
  `reviewer_remarks` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `thesis`
--

INSERT INTO `thesis` (`thesis_id`, `thesis_title`, `thesis_path`, `student_number`, `supervisor_number`, `thesis_remark`, `submission_date`, `review_status`, `review_date`, `reviewer_remarks`) VALUES
(3, 'climate change', 'uploads/thesis/22222_1760192182.pdf', 5, 3, '', '2025-10-11 14:16:22', 'revision_required', '2025-10-11 14:18:07', 'gunakan grammarly untuk baiki ayat anda'),
(4, 'climate change (v2)', 'uploads/thesis/22222_1760192883.pdf', 5, 3, 'Resubmission of thesis ID: 3', '2025-10-11 14:28:03', 'approved', '2025-10-11 14:29:31', 'good keep the good work');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `user_number` int NOT NULL,
  `user_id` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `user_email` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `user_password` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `user_role` enum('student','supervisor','admin') COLLATE utf8mb4_general_ci NOT NULL,
  `is_logged_in` tinyint(1) DEFAULT '0',
  `ic_number` bigint DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`user_number`, `user_id`, `user_email`, `user_password`, `user_role`, `is_logged_in`, `ic_number`) VALUES
(1, 'S1001', 'supervisor1@usim.edu.my', '827ccb0eea8a706c4c34a16891f84e7b', 'supervisor', 1, NULL),
(2, 'S1002', 'supervisor2@usim.edu.my', 'ab56b4d92b40713acc5af89985d4b786', 'supervisor', 0, NULL),
(7, '22222', 'norman@gmail.com', 'abc123', 'student', 0, 123456789123),
(9, '11111', 'matkhalid@gmail.com', 'abc123', 'supervisor', 0, 123456789456);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`student_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `supervisor_number` (`supervisor_number`);

--
-- Indexes for table `supervisor`
--
ALTER TABLE `supervisor`
  ADD PRIMARY KEY (`supervisor_number`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `thesis`
--
ALTER TABLE `thesis`
  ADD PRIMARY KEY (`thesis_id`),
  ADD KEY `idx_student_number` (`student_number`),
  ADD KEY `idx_supervisor_number` (`supervisor_number`),
  ADD KEY `idx_review_status` (`review_status`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`user_number`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `user_email_unique` (`user_email`) USING BTREE,
  ADD KEY `idx_ic_number` (`ic_number`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `student`
--
ALTER TABLE `student`
  MODIFY `student_number` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `supervisor`
--
ALTER TABLE `supervisor`
  MODIFY `supervisor_number` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `thesis`
--
ALTER TABLE `thesis`
  MODIFY `thesis_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `user_number` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `student`
--
ALTER TABLE `student`
  ADD CONSTRAINT `student_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `student_ibfk_2` FOREIGN KEY (`supervisor_number`) REFERENCES `supervisor` (`supervisor_number`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `supervisor`
--
ALTER TABLE `supervisor`
  ADD CONSTRAINT `supervisor_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `thesis`
--
ALTER TABLE `thesis`
  ADD CONSTRAINT `thesis_student_fk` FOREIGN KEY (`student_number`) REFERENCES `student` (`student_number`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `thesis_supervisor_fk` FOREIGN KEY (`supervisor_number`) REFERENCES `supervisor` (`supervisor_number`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
