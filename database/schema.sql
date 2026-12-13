-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 12:18 PM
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

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `doc_type` enum('transcript','offer_letter') NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `stored_name` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `documents`
--

INSERT INTO `documents` (`id`, `user_id`, `doc_type`, `original_name`, `stored_name`, `uploaded_at`) VALUES
(2, 1, 'transcript', 'Proposal SEP.pdf', '9af3098ca8776e7d82605c4ed4dd9351.pdf', '2026-12-12 04:23:16'),
(3, 1, 'offer_letter', 'Lab03_Javascript_2026.pdf', 'cf99d87c9b2719a9207ea4c228645946.pdf', '2026-12-12 04:45:42');

-- --------------------------------------------------------

--
-- Table structure for table `placements`
--

CREATE TABLE `placements` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `position` varchar(255) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('Draft','Submitted','Approved','Rejected') DEFAULT 'Draft',
  `offer_letter_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `placements`
--

INSERT INTO `placements` (`id`, `user_id`, `company_id`, `position`, `start_date`, `end_date`, `status`, `offer_letter_id`, `created_at`) VALUES
(1, 1, 1, 'Software Development Intern', '2026-12-25', '2027-03-11', 'Submitted', 3, '2026-12-12 04:46:17');

-- --------------------------------------------------------

--
-- Table structure for table `student_courses`
--

CREATE TABLE `student_courses` (
  `user_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `completed` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_courses`
--

INSERT INTO `student_courses` (`user_id`, `course_id`, `completed`) VALUES
(1, 6, 1),
(1, 7, 1),
(1, 8, 1),
(1, 9, 1),
(1, 10, 1),
(1, 11, 1),
(1, 12, 1),
(1, 13, 1),
(1, 14, 1),
(1, 15, 1),
(1, 16, 1),
(1, 17, 1),
(1, 18, 1),
(1, 19, 1),
(1, 20, 1),
(1, 21, 1),
(1, 22, 1),
(1, 23, 1),
(1, 24, 1),
(1, 25, 1),
(1, 26, 1),
(1, 27, 1),
(1, 28, 1),
(1, 29, 1),
(1, 30, 1),
(1, 31, 1),
(1, 32, 1),
(1, 33, 1),
(1, 34, 1),
(1, 35, 1),
(1, 36, 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `matric_no` varchar(15) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `programme` varchar(100) DEFAULT NULL,
  `semester` tinyint(4) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('student','academic_supervisor','coordinator') DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `credit_hours_passed` smallint(5) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `matric_no`, `full_name`, `email`, `phone`, `programme`, `semester`, `password_hash`, `role`, `created_at`, `credit_hours_passed`) VALUES
(1, 'BI23110001', 'Test Student', 'test@example.com', '0123456789', 'Software Engineering', 5, '$2y$10$t.gUqqg0TK6njF1DpIc84u.0Fd15Bc9i7X7G72c8tus9N4WFOiqwe', 'student', '2026-12-12 04:00:54', 90),
(3, 'BI24110099', 'Demo12345', 'demo@example.com', '0123456789', 'Software Engineering (HC00)', 5, '$2y$10$suYBjQiqGif5Hv4rU6xATeUaMyv3WGmtgirN5/Uha.X8N.kSnUtLm', 'student', '2026-12-12 11:16:32', NULL);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `placements`
--
ALTER TABLE `placements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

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
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
