-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 25, 2026 at 07:13 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `myintern_project`
--
CREATE DATABASE IF NOT EXISTS `myintern_project` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `myintern_project`;

-- --------------------------------------------------------

--
-- Table structure for table `companies`
--

DROP TABLE IF EXISTS `companies`;
CREATE TABLE `companies` (
  `id` int(11) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `company_nature` varchar(50) NOT NULL,
  `training_area` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `company_address` text DEFAULT NULL,
  `core_business` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `companies`
--

INSERT INTO `companies` (`id`, `company_name`, `company_nature`, `training_area`, `location`, `company_address`, `core_business`) VALUES
(1, 'Borneo Digital Solutions', 'Private', 'Web Development', 'Kota Kinabalu', 'Kota Kinabalu, Sabah', 'Software and web development'),
(2, 'Sabah Technology Centre', 'Government', 'Software Development', 'Kota Kinabalu', 'Kota Kinabalu, Sabah', 'Technology services'),
(3, 'Celcom Timur', 'Private', 'Networking', 'Kota Kinabalu', 'Alam Mesra, Sabah', 'Telecommunication'),
(4, 'Sabah Software Hub', 'Private', 'Mobile Development', 'Kota Kinabalu', 'Kota Kinabalu, Sabah', 'Mobile app development'),
(5, 'Jabatan Digital Negeri', 'Government', 'IT Support', 'Kota Kinabalu', 'Kota Kinabalu, Sabah', 'Government digital services');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

DROP TABLE IF EXISTS `courses`;
CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(255) NOT NULL,
  `credit_hours` tinyint(4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `code`, `name`, `credit_hours`) VALUES
(6, 'KT14303', 'Programming Principles', 3),
(7, 'KT14503', 'Mathematics for Computing', 3),
(8, 'KT14403', 'Discrete Structures', 3),
(9, 'KT14603', 'Data Structures & Algorithms', 3),
(10, 'KT14803', 'Network Fundamental', 3),
(11, 'KT24703', 'Computer Architecture & Organization', 3),
(12, 'KT24903', 'Probability and Statistics', 3),
(13, 'KT24202', 'Artificial Intelligence', 2),
(14, 'KT24403', 'Operating Systems', 3),
(15, 'KT24603', 'Database', 3),
(16, 'KT34302', 'Technopreneurship', 2),
(17, 'KT34202', 'Ethics, Professionalism and E-Community', 2),
(18, 'KK14202', 'Software Project Management', 2),
(19, 'KK24503', 'Requirements Engineering', 3),
(20, 'KK24703', 'Object Oriented Programming', 3),
(21, 'KK24803', 'Software Design', 3),
(22, 'KK24402', 'Graphics and Visualisation', 2),
(23, 'KK24202', 'Big Data Analytics', 2),
(24, 'KK24602', 'Internet of Things', 2),
(25, 'KK34703', 'Web Engineering', 3),
(26, 'KK34302', 'Parallel Programming and Distributed System', 2),
(27, 'KK34102', 'Software Engineering Project', 2),
(28, 'KK34502', 'Augmented Reality/Virtual Reality', 2),
(29, 'KK34702', 'Cloud Computing', 2),
(30, 'KK34202', 'Project I', 2),
(31, 'KK35203', 'UI/UX Design', 3),
(32, 'KK35403', 'Mobile Apps Development', 3),
(33, 'KK35603', 'Software Quality and Testing', 3),
(34, 'KK44104', 'Project II', 4),
(35, 'KK45103', 'Software Evolution Management', 3),
(36, 'KK44102', 'CyberSecurity', 2);

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

DROP TABLE IF EXISTS `documents`;
CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `doc_type` enum('transcript','offer_letter','training_form','report','other') NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `stored_name` varchar(255) NOT NULL,
  `status` enum('Draft','Submitted','Reviewed','Approved') NOT NULL DEFAULT 'Draft',
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `documents`
--

INSERT INTO `documents` (`id`, `user_id`, `doc_type`, `original_name`, `stored_name`, `status`, `uploaded_at`) VALUES
(9, 3, 'transcript', 'Project_2026_INDIVIDUAL.pdf', '5a686bd2d97bd5806cbf71f0acefbfea.pdf', 'Submitted', '2026-12-21 15:22:57'),
(10, 3, 'training_form', 'Project_2026_INDIVIDUAL.pdf', '7aa042f5f1d894f26eb169c462b90c55.pdf', 'Draft', '2026-12-21 15:23:31'),
(11, 3, 'training_form', 'Project_2026_INDIVIDUAL.pdf', 'b2924ba225eec8b687764b5bddca64f3.pdf', 'Draft', '2026-12-22 02:53:16'),
(13, 3, 'offer_letter', 'Project_2026_INDIVIDUAL.pdf', 'cf0707db873d38c6755718fe284f9bff.pdf', 'Submitted', '2026-12-23 09:57:32'),
(14, 11, 'transcript', 'Project_2026_INDIVIDUAL.pdf', 'b1e38ca5ed8d220b2c1c33bbadc85655.pdf', 'Submitted', '2026-12-24 02:46:07'),
(16, 11, 'offer_letter', 'Project_2026_INDIVIDUAL.pdf', '566eb8d2edb454ba73780abc714ceb45.pdf', 'Submitted', '2026-12-24 02:46:59');

-- --------------------------------------------------------

--
-- Table structure for table `logbooks`
--

DROP TABLE IF EXISTS `logbooks`;
CREATE TABLE `logbooks` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `week_no` tinyint(4) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `activities` text NOT NULL,
  `learning_outcomes` text NOT NULL,
  `challenges` text DEFAULT NULL,
  `status` enum('Draft','Submitted','Reviewed','Approved') NOT NULL DEFAULT 'Draft',
  `submitted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `logbooks`
--

INSERT INTO `logbooks` (`id`, `user_id`, `week_no`, `start_date`, `end_date`, `activities`, `learning_outcomes`, `challenges`, `status`, `submitted_at`) VALUES
(1, 3, 13, '2027-03-22', '2027-07-22', 'Activities as a student', 'Many good output', 'Transportation and accomodation', 'Approved', '2026-12-22 10:52:11'),
(2, 3, 4, '2026-12-07', '2026-12-11', 'I did a lot of things', 'I learnt a lot of things', '', 'Approved', '2026-12-23 16:27:17'),
(3, 11, 3, '2026-12-24', '2026-12-31', 'Many things', 'Many things', 'All of them', 'Draft', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `placements`
--

DROP TABLE IF EXISTS `placements`;
CREATE TABLE `placements` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `position` varchar(255) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('Draft','Submitted','Recommended','Not Recommended','Approved','Rejected') NOT NULL DEFAULT 'Draft',
  `offer_letter_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `placements`
--

INSERT INTO `placements` (`id`, `user_id`, `company_id`, `position`, `start_date`, `end_date`, `status`, `offer_letter_id`, `created_at`) VALUES
(2, 3, 3, 'Web Development Intern', '2026-03-10', '2026-06-12', 'Approved', 13, '2026-12-15 12:12:48'),
(3, 11, 1, 'Web Development Intern', '2027-01-27', '2027-03-24', 'Rejected', 16, '2026-12-24 02:46:45');

-- --------------------------------------------------------

--
-- Table structure for table `student_courses`
--

DROP TABLE IF EXISTS `student_courses`;
CREATE TABLE `student_courses` (
  `user_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `completed` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_courses`
--

INSERT INTO `student_courses` (`user_id`, `course_id`, `completed`) VALUES
(3, 6, 1),
(3, 7, 1),
(3, 8, 1),
(3, 9, 1),
(3, 10, 1),
(3, 11, 1),
(3, 12, 1),
(3, 13, 1),
(3, 14, 1),
(3, 15, 1),
(3, 16, 1),
(3, 17, 1),
(3, 18, 1),
(3, 19, 1),
(3, 20, 1),
(3, 21, 1),
(3, 22, 1),
(3, 23, 1),
(3, 24, 1),
(3, 25, 1),
(3, 26, 1),
(3, 27, 1),
(3, 28, 1),
(3, 29, 1),
(3, 30, 1),
(3, 31, 1),
(3, 32, 1),
(3, 33, 1),
(3, 34, 1),
(3, 35, 1),
(3, 36, 1),
(11, 6, 1),
(11, 7, 1),
(11, 8, 1),
(11, 9, 1),
(11, 10, 1),
(11, 11, 1),
(11, 12, 1),
(11, 13, 1),
(11, 14, 1),
(11, 15, 1),
(11, 16, 1),
(11, 17, 1),
(11, 18, 1),
(11, 19, 1),
(11, 20, 1),
(11, 21, 1),
(11, 22, 1),
(11, 23, 1),
(11, 24, 1),
(11, 25, 1),
(11, 26, 1),
(11, 27, 1),
(11, 28, 1),
(11, 29, 1),
(11, 30, 1),
(11, 31, 1),
(11, 32, 1),
(11, 33, 1),
(11, 34, 1),
(11, 35, 1),
(11, 36, 1);

-- --------------------------------------------------------

--
-- Table structure for table `supervisor_assignments`
--

DROP TABLE IF EXISTS `supervisor_assignments`;
CREATE TABLE `supervisor_assignments` (
  `id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `supervisor_assignments`
--

INSERT INTO `supervisor_assignments` (`id`, `supervisor_id`, `student_id`, `assigned_at`) VALUES
(1, 5, 3, '2026-12-22 08:15:07'),
(2, 5, 11, '2026-12-24 02:50:38');

-- --------------------------------------------------------

--
-- Table structure for table `supervisor_feedback`
--

DROP TABLE IF EXISTS `supervisor_feedback`;
CREATE TABLE `supervisor_feedback` (
  `id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `category` enum('general','eligibility','company','placement','logbook') NOT NULL DEFAULT 'general',
  `logbook_id` int(11) DEFAULT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `supervisor_feedback`
--

INSERT INTO `supervisor_feedback` (`id`, `supervisor_id`, `student_id`, `category`, `logbook_id`, `comment`, `created_at`) VALUES
(1, 5, 3, 'general', NULL, 'Excellent Student', '2026-12-22 08:17:19');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `matric_no` varchar(15) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `programme` varchar(100) DEFAULT NULL,
  `semester` tinyint(4) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('student','academic_supervisor','industrial_supervisor','coordinator') NOT NULL DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `credit_hours_passed` smallint(5) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `matric_no`, `full_name`, `email`, `phone`, `programme`, `semester`, `password_hash`, `role`, `created_at`, `credit_hours_passed`) VALUES
(3, 'BI24110099', 'Demo12345', 'demo@example.com', '0123456789', 'Software Engineering (HC00)', 5, '$2y$10$suYBjQiqGif5Hv4rU6xATeUaMyv3WGmtgirN5/Uha.X8N.kSnUtLm', 'student', '2026-12-12 11:16:32', 110),
(5, 'STAFF001', 'Demo Academic Supervisor', 'supervisor@example.com', '0123456780', NULL, NULL, '$2y$10$621Vtbg.93YtoHMo4D0JF.31e00zIyy6hE8.PMJtZ1qi0lzRCOUl2', 'academic_supervisor', '2026-12-21 03:27:04', NULL),
(6, 'STAFF002', 'Demo Industrial Supervisor', 'industrial@example.com', '0123456781', NULL, NULL, '$2y$10$621Vtbg.93YtoHMo4D0JF.31e00zIyy6hE8.PMJtZ1qi0lzRCOUl2', 'industrial_supervisor', '2026-12-21 03:27:04', NULL),
(7, 'STAFF003', 'Demo Coordinator', 'coordinator@example.com', '0123456782', NULL, NULL, '$2y$10$621Vtbg.93YtoHMo4D0JF.31e00zIyy6hE8.PMJtZ1qi0lzRCOUl2', 'coordinator', '2026-12-21 03:27:04', NULL),
(11, 'BI24110088', 'Student12345', 'student@example.com', '0123456789', 'Software Engineering (HC00)', 4, '$2y$10$Nj5/jj7lGSpuA5rld1VbheQRPW6GMTuWZLnry3srUcTiZNZVcuaNa', 'student', '2026-12-24 02:44:57', 110);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `companies`
--
ALTER TABLE `companies`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `logbooks`
--
ALTER TABLE `logbooks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `one_week_per_student` (`user_id`,`week_no`);

--
-- Indexes for table `placements`
--
ALTER TABLE `placements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_placement_user` (`user_id`),
  ADD KEY `company_id` (`company_id`),
  ADD KEY `offer_letter_id` (`offer_letter_id`);

--
-- Indexes for table `student_courses`
--
ALTER TABLE `student_courses`
  ADD PRIMARY KEY (`user_id`,`course_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `supervisor_assignments`
--
ALTER TABLE `supervisor_assignments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `one_supervisor_per_student` (`student_id`),
  ADD KEY `supervisor_id` (`supervisor_id`);

--
-- Indexes for table `supervisor_feedback`
--
ALTER TABLE `supervisor_feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supervisor_id` (`supervisor_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `logbook_id` (`logbook_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `matric_no` (`matric_no`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `companies`
--
ALTER TABLE `companies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `logbooks`
--
ALTER TABLE `logbooks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `placements`
--
ALTER TABLE `placements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `supervisor_assignments`
--
ALTER TABLE `supervisor_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `supervisor_feedback`
--
ALTER TABLE `supervisor_feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `logbooks`
--
ALTER TABLE `logbooks`
  ADD CONSTRAINT `logbooks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `placements`
--
ALTER TABLE `placements`
  ADD CONSTRAINT `placements_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `placements_ibfk_2` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `placements_ibfk_3` FOREIGN KEY (`offer_letter_id`) REFERENCES `documents` (`id`);

--
-- Constraints for table `student_courses`
--
ALTER TABLE `student_courses`
  ADD CONSTRAINT `student_courses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_courses_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`);

--
-- Constraints for table `supervisor_assignments`
--
ALTER TABLE `supervisor_assignments`
  ADD CONSTRAINT `supervisor_assignments_ibfk_1` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `supervisor_assignments_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `supervisor_feedback`
--
ALTER TABLE `supervisor_feedback`
  ADD CONSTRAINT `supervisor_feedback_ibfk_1` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `supervisor_feedback_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `supervisor_feedback_ibfk_3` FOREIGN KEY (`logbook_id`) REFERENCES `logbooks` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
