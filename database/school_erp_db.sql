-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: May 02, 2026 at 01:35 PM
-- Server version: 8.4.7
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `school_erp_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_years`
--

DROP TABLE IF EXISTS `academic_years`;
CREATE TABLE IF NOT EXISTS `academic_years` (
  `id` int NOT NULL AUTO_INCREMENT,
  `year_name` varchar(20) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'inactive',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `academic_years`
--

INSERT INTO `academic_years` (`id`, `year_name`, `status`, `created_at`) VALUES
(1, '2025/2026', 'active', '2026-02-12 22:08:30');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

DROP TABLE IF EXISTS `attendance`;
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int DEFAULT NULL,
  `class_id` int DEFAULT NULL,
  `academic_year_id` int DEFAULT NULL,
  `term_id` int DEFAULT NULL,
  `attendance_date` date DEFAULT NULL,
  `status` enum('present','absent','late') DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_attendance` (`student_id`,`attendance_date`,`term_id`),
  KEY `class_id` (`class_id`),
  KEY `academic_year_id` (`academic_year_id`),
  KEY `term_id` (`term_id`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `class_id`, `academic_year_id`, `term_id`, `attendance_date`, `status`) VALUES
(1, 1, 1, 1, 1, '2026-02-10', 'present'),
(2, 2, 15, 1, 1, '2025-01-21', 'present');

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

DROP TABLE IF EXISTS `classes`;
CREATE TABLE IF NOT EXISTS `classes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `level_id` int DEFAULT NULL,
  `name` varchar(50) NOT NULL,
  `section` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `class_order` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `level_id` (`level_id`)
) ENGINE=MyISAM AUTO_INCREMENT=24 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `level_id`, `name`, `section`, `created_at`, `class_order`) VALUES
(20, 2, 'Primary 3', '', '2026-02-17 15:41:59', 5),
(8, 1, 'KG2', '', '2026-02-17 15:30:53', 2),
(7, 1, 'KG1', '', '2026-02-17 15:30:44', 1),
(19, 2, 'Primary 2', '', '2026-02-17 15:41:54', 4),
(18, 2, 'Primary 1', '', '2026-02-17 15:41:48', 3),
(15, 3, 'JHS1', '', '2026-02-17 15:31:49', 9),
(16, 3, 'JHS2', '', '2026-02-17 15:31:58', 10),
(17, 3, 'JHS3', '', '2026-02-17 15:32:29', 11),
(21, 2, 'Primary 4', '', '2026-02-17 15:42:03', 6),
(22, 2, 'Primary 5', '', '2026-02-17 15:42:07', 7),
(23, 2, 'Primary 6', '', '2026-02-17 15:42:19', 8);

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

DROP TABLE IF EXISTS `exams`;
CREATE TABLE IF NOT EXISTS `exams` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `academic_year_id` int NOT NULL,
  `term_id` int NOT NULL,
  `status` enum('draft','published') DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`,`academic_year_id`,`term_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `exams`
--

INSERT INTO `exams` (`id`, `name`, `academic_year_id`, `term_id`, `status`, `created_at`) VALUES
(1, 'End of Term', 1, 1, 'published', '2026-02-16 01:20:19'),
(2, 'Mid Term Exam', 1, 1, 'draft', '2026-03-06 03:09:09'),
(3, 'End of sem exam', 1, 1, 'draft', '2026-04-02 17:10:10');

-- --------------------------------------------------------

--
-- Table structure for table `fee_categories`
--

DROP TABLE IF EXISTS `fee_categories`;
CREATE TABLE IF NOT EXISTS `fee_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `description` text,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `fee_categories`
--

INSERT INTO `fee_categories` (`id`, `name`, `description`) VALUES
(1, 'Tuition', NULL),
(2, 'Examination', NULL),
(3, 'PTA', NULL),
(4, 'ICT', NULL),
(5, 'Library', NULL),
(6, 'Sports', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `fee_structure`
--

DROP TABLE IF EXISTS `fee_structure`;
CREATE TABLE IF NOT EXISTS `fee_structure` (
  `id` int NOT NULL AUTO_INCREMENT,
  `level_id` int DEFAULT NULL,
  `class_id` int DEFAULT NULL,
  `academic_year_id` int NOT NULL,
  `term_id` int NOT NULL,
  `fee_category_id` int NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `due_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `level_id` (`level_id`,`class_id`,`academic_year_id`,`term_id`,`fee_category_id`)
) ENGINE=MyISAM AUTO_INCREMENT=19 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `fee_structure`
--

INSERT INTO `fee_structure` (`id`, `level_id`, `class_id`, `academic_year_id`, `term_id`, `fee_category_id`, `amount`, `due_date`) VALUES
(1, 1, NULL, 1, 1, 2, 50.00, NULL),
(2, 1, NULL, 1, 1, 4, 100.00, NULL),
(3, 1, NULL, 1, 1, 5, 25.00, NULL),
(4, 1, NULL, 1, 1, 3, 70.00, NULL),
(5, 1, NULL, 1, 1, 6, 20.00, NULL),
(6, 1, NULL, 1, 1, 1, 200.00, NULL),
(7, 2, NULL, 1, 1, 2, 100.00, NULL),
(8, 2, NULL, 1, 1, 4, 120.00, NULL),
(9, 2, NULL, 1, 1, 5, 30.00, NULL),
(10, 2, NULL, 1, 1, 3, 85.00, NULL),
(11, 2, NULL, 1, 1, 6, 30.00, NULL),
(12, 2, NULL, 1, 1, 1, 300.00, NULL),
(13, 3, NULL, 1, 1, 2, 120.00, NULL),
(14, 3, NULL, 1, 1, 4, 120.00, NULL),
(15, 3, NULL, 1, 1, 5, 100.00, NULL),
(16, 3, NULL, 1, 1, 3, 110.00, NULL),
(17, 3, NULL, 1, 1, 6, 100.00, NULL),
(18, 3, NULL, 1, 1, 1, 350.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `grading_scales`
--

DROP TABLE IF EXISTS `grading_scales`;
CREATE TABLE IF NOT EXISTS `grading_scales` (
  `id` int NOT NULL AUTO_INCREMENT,
  `level_id` int NOT NULL,
  `grade_letter` varchar(5) NOT NULL,
  `min_score` int NOT NULL,
  `max_score` int NOT NULL,
  `gpa` decimal(3,2) DEFAULT '0.00',
  `remark` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `level_id` (`level_id`)
) ENGINE=MyISAM AUTO_INCREMENT=17 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `grading_scales`
--

INSERT INTO `grading_scales` (`id`, `level_id`, `grade_letter`, `min_score`, `max_score`, `gpa`, `remark`, `status`, `created_at`) VALUES
(1, 1, 'A', 80, 100, 4.00, 'Excellent', 'active', '2026-02-14 01:38:12'),
(2, 1, 'B', 70, 79, 3.00, 'Very Good', 'active', '2026-02-14 01:38:12'),
(3, 1, 'C', 60, 69, 2.00, 'Good', 'active', '2026-02-14 01:38:12'),
(4, 1, 'D', 50, 59, 1.00, 'Pass', 'active', '2026-02-14 01:38:12'),
(5, 1, 'F', 0, 49, 0.00, 'Fail', 'active', '2026-02-14 01:38:12'),
(7, 2, 'A', 80, 100, 4.00, 'Excellent', 'active', '2026-03-06 22:01:44'),
(8, 2, 'B', 70, 79, 3.00, 'Very Good', 'active', '2026-03-06 22:01:44'),
(9, 2, 'C', 60, 69, 2.00, 'Good', 'active', '2026-03-06 22:01:44'),
(10, 2, 'D', 50, 59, 1.00, 'Pass', 'active', '2026-03-06 22:01:44'),
(11, 2, 'F', 0, 49, 0.00, 'Fail', 'active', '2026-03-06 22:01:44'),
(12, 3, 'A', 80, 100, 4.00, 'Excellent', 'active', '2026-03-06 22:02:03'),
(13, 3, 'B', 70, 79, 3.00, 'Very Good', 'active', '2026-03-06 22:02:03'),
(14, 3, 'C', 60, 69, 2.00, 'Good', 'active', '2026-03-06 22:02:03'),
(15, 3, 'D', 50, 59, 1.00, 'Pass', 'active', '2026-03-06 22:02:03'),
(16, 3, 'F', 0, 49, 0.00, 'Fail', 'active', '2026-03-06 22:02:03');

-- --------------------------------------------------------

--
-- Table structure for table `levels`
--

DROP TABLE IF EXISTS `levels`;
CREATE TABLE IF NOT EXISTS `levels` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `code` varchar(10) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `levels`
--

INSERT INTO `levels` (`id`, `name`, `code`, `created_at`) VALUES
(1, 'Kindergarten', 'KG', '2026-02-13 10:35:04'),
(2, 'Primary', 'PRI', '2026-02-13 10:35:04'),
(3, 'Junior High School', 'JHS', '2026-02-13 10:35:04');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `title`, `message`, `type`, `created_at`) VALUES
(1, 'Results Submitted', 'Albert Asare submitted BDT results for JHS1', 'results', '2026-03-06 03:10:22'),
(2, 'Results Submitted', 'Albert Asare submitted BDT results for JHS1', 'results', '2026-03-06 03:28:13'),
(3, 'Results Submitted', 'Albert Asare submitted BDT results for JHS1', 'results', '2026-03-06 03:32:45'),
(4, 'Results Submitted', 'Albert Asare submitted BDT results for JHS1', 'results', '2026-03-06 03:33:10'),
(5, 'Results Submitted', 'Albert Asare submitted BDT results for JHS1', 'results', '2026-03-06 03:33:15'),
(6, 'Results Submitted', 'Albert Asare submitted BDT results for JHS1', 'results', '2026-03-06 03:35:59');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_password_resets_user` (`user_id`),
  KEY `idx_password_resets_token` (`token_hash`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token_hash`, `expires_at`, `used_at`, `created_at`) VALUES
(1, 1, '3537a4f89b67e3c179ae5d75a97330de859a6ef258bb19d0fa8bc696e4a2419e', '2026-04-02 15:02:52', '2026-04-02 14:03:38', '2026-04-02 14:02:52');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
CREATE TABLE IF NOT EXISTS `payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int DEFAULT NULL,
  `class_id` int DEFAULT NULL,
  `academic_year_id` int DEFAULT NULL,
  `term_id` int DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_date` date DEFAULT NULL,
  `receipt_number` varchar(50) DEFAULT NULL,
  `recorded_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `student_id`, `class_id`, `academic_year_id`, `term_id`, `total_amount`, `payment_date`, `receipt_number`, `recorded_by`, `created_at`) VALUES
(1, 1, 1, 1, 1, 200.00, '2026-02-13', 'RCPT-1771018472', 4, '2026-02-13 21:34:32'),
(2, 1, NULL, 1, 1, 90.00, '2026-02-14', 'RCPT-698FC061CCDB0', 4, '2026-02-14 00:22:57'),
(3, 1, NULL, 1, 1, 125.50, '2026-02-14', 'RCPT-698FC244F2C4B', 4, '2026-02-14 00:31:00'),
(4, 2, NULL, 1, 1, 570.00, '2026-03-06', 'RCPT-69AB506770C88', 4, '2026-03-06 22:08:39'),
(5, 2, NULL, 1, 1, 19.00, '2026-03-19', 'RCPT-69BBBA07DC08C', 4, '2026-03-19 08:55:35'),
(6, 2, NULL, 1, 1, 1.00, '2026-03-19', 'RCPT-69BBBA191FE70', 4, '2026-03-19 08:55:53'),
(7, 2, NULL, 1, 1, 20.00, '2026-03-19', 'RCPT-69BBBA2DCB98D', 4, '2026-03-19 08:56:13'),
(8, 2, NULL, 1, 1, 10.00, '2026-03-19', 'RCPT-69BBBA3789BD5', 4, '2026-03-19 08:56:23'),
(9, 2, NULL, 1, 1, 60.00, '2026-03-19', 'RCPT-69BBBB36D7F99', 4, '2026-03-19 09:00:38'),
(10, 2, NULL, 1, 1, 40.00, '2026-03-25', 'RCPT-69C3F51B963D7', 4, '2026-03-25 14:45:47'),
(11, 3, NULL, 1, 1, 356.00, '2026-04-02', 'RCPT-69CEA403CD234', 4, '2026-04-02 17:14:43');

-- --------------------------------------------------------

--
-- Table structure for table `payment_allocations`
--

DROP TABLE IF EXISTS `payment_allocations`;
CREATE TABLE IF NOT EXISTS `payment_allocations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `payment_id` int DEFAULT NULL,
  `fee_category_id` int DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payment_id` (`payment_id`),
  KEY `fee_category_id` (`fee_category_id`)
) ENGINE=MyISAM AUTO_INCREMENT=19 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `payment_allocations`
--

INSERT INTO `payment_allocations` (`id`, `payment_id`, `fee_category_id`, `amount`) VALUES
(1, 2, 6, 90.00),
(2, 3, 1, 125.50),
(3, 4, 2, 100.00),
(4, 4, 4, 40.00),
(5, 4, 5, 90.00),
(6, 4, 3, 60.00),
(7, 4, 6, 30.00),
(8, 4, 1, 250.00),
(9, 5, 2, 19.00),
(10, 6, 2, 1.00),
(11, 7, 4, 20.00),
(12, 8, 5, 10.00),
(13, 9, 4, 60.00),
(14, 10, 3, 40.00),
(15, 11, 2, 100.00),
(16, 11, 5, 50.00),
(17, 11, 6, 56.00),
(18, 11, 1, 150.00);

-- --------------------------------------------------------

--
-- Table structure for table `promotions`
--

DROP TABLE IF EXISTS `promotions`;
CREATE TABLE IF NOT EXISTS `promotions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int DEFAULT NULL,
  `from_class` int DEFAULT NULL,
  `to_class` int DEFAULT NULL,
  `academic_year_id` int DEFAULT NULL,
  `status` varchar(20) DEFAULT NULL,
  `promoted_by` int DEFAULT NULL,
  `promoted_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `promotion_history`
--

DROP TABLE IF EXISTS `promotion_history`;
CREATE TABLE IF NOT EXISTS `promotion_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `from_class_id` int NOT NULL,
  `to_class_id` int NOT NULL,
  `academic_year_id` int NOT NULL,
  `promoted_by` int NOT NULL,
  `promoted_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` varchar(20) NOT NULL,
  `avg_score` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `promotion_history`
--

INSERT INTO `promotion_history` (`id`, `student_id`, `from_class_id`, `to_class_id`, `academic_year_id`, `promoted_by`, `promoted_at`, `status`, `avg_score`) VALUES
(1, 1, 1, 1, 1, 1, '2026-02-17 15:16:35', 'graduated', NULL),
(2, 2, 15, 16, 1, 1, '2026-03-26 23:18:12', 'promoted', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `promotion_settings`
--

DROP TABLE IF EXISTS `promotion_settings`;
CREATE TABLE IF NOT EXISTS `promotion_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `level_id` int NOT NULL,
  `min_average` decimal(5,2) DEFAULT '50.00',
  `max_failed_subjects` int DEFAULT '2',
  `require_core_pass` tinyint(1) DEFAULT '0',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_level` (`level_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `promotion_settings`
--

INSERT INTO `promotion_settings` (`id`, `level_id`, `min_average`, `max_failed_subjects`, `require_core_pass`, `status`, `created_at`) VALUES
(1, 2, 50.00, 2, 1, 'active', '2026-03-05 05:41:01'),
(2, 1, 50.00, 2, 1, 'active', '2026-03-05 08:09:00'),
(3, 3, 50.00, 2, 1, 'active', '2026-03-06 22:13:58');

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

DROP TABLE IF EXISTS `results`;
CREATE TABLE IF NOT EXISTS `results` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int DEFAULT NULL,
  `subject_id` int DEFAULT NULL,
  `exam_id` int DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `grade` varchar(5) DEFAULT NULL,
  `total_score` decimal(10,2) DEFAULT '0.00',
  `position` int DEFAULT NULL,
  `remark` varchar(50) DEFAULT NULL,
  `gpa` decimal(3,2) DEFAULT NULL,
  `class_score` decimal(5,2) DEFAULT NULL,
  `exam_score` decimal(5,2) DEFAULT NULL,
  `final_score` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_result` (`student_id`,`subject_id`,`exam_id`),
  KEY `subject_id` (`subject_id`),
  KEY `exam_id` (`exam_id`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `results`
--

INSERT INTO `results` (`id`, `student_id`, `subject_id`, `exam_id`, `score`, `grade`, `total_score`, `position`, `remark`, `gpa`, `class_score`, `exam_score`, `final_score`) VALUES
(4, 2, 12, 2, NULL, 'A', 0.00, NULL, 'Excellent', 4.00, 81.00, 80.00, 80.30);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

DROP TABLE IF EXISTS `students`;
CREATE TABLE IF NOT EXISTS `students` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admission_number` varchar(50) NOT NULL,
  `user_id` int DEFAULT NULL,
  `class_id` int DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female') DEFAULT NULL,
  `guardian_name` varchar(150) DEFAULT NULL,
  `guardian_phone` varchar(20) DEFAULT NULL,
  `address` text,
  `photo` varchar(255) DEFAULT NULL,
  `status` enum('active','graduated','transferred') DEFAULT 'active',
  `guardian_email` varchar(150) DEFAULT NULL,
  `guardian_address` text,
  `guardian_relationship` varchar(100) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `promotion_status` varchar(20) DEFAULT 'pending',
  `graduated` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `admission_number` (`admission_number`),
  KEY `user_id` (`user_id`),
  KEY `class_id` (`class_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `admission_number`, `user_id`, `class_id`, `date_of_birth`, `gender`, `guardian_name`, `guardian_phone`, `address`, `photo`, `status`, `guardian_email`, `guardian_address`, `guardian_relationship`, `deleted_at`, `promotion_status`, `graduated`) VALUES
(2, 'ADM20260001', 5, 16, '2010-06-21', 'male', 'Grace Arthur', '0546481423', 'Nii Saka Street,\r\nMamprobi,\r\nAccra', '1772763301_my pic.jpeg', 'active', '', 'Nii Saka Street,\r\nMamprobi,\r\nAccra', 'Mother', NULL, 'pending', 0),
(3, 'ADM20260002', 6, 15, '2012-02-15', 'male', 'Grace Arthur', '0593562527', 'Kpentenkple Street', '1775149551_7Z8A8157.jpg.jpeg', 'active', 'gaurd@gmail.com', 'B599/5', 'Mother', NULL, 'pending', 0);

-- --------------------------------------------------------

--
-- Table structure for table `student_promotions`
--

DROP TABLE IF EXISTS `student_promotions`;
CREATE TABLE IF NOT EXISTS `student_promotions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `from_class_id` int NOT NULL,
  `to_class_id` int DEFAULT NULL,
  `academic_year_id` int NOT NULL,
  `year_average` decimal(5,2) DEFAULT NULL,
  `failed_subjects` int DEFAULT NULL,
  `system_decision` enum('promote','repeat') DEFAULT NULL,
  `admin_decision` enum('promote','repeat') DEFAULT NULL,
  `promoted_by` int DEFAULT NULL,
  `promoted_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

DROP TABLE IF EXISTS `subjects`;
CREATE TABLE IF NOT EXISTS `subjects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `level_id` int DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `code` varchar(20) DEFAULT NULL,
  `description` text,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `type` enum('core','elective') DEFAULT 'core',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_subject_per_class` (`name`),
  UNIQUE KEY `unique_subject_per_level` (`name`,`level_id`),
  KEY `level_id` (`level_id`)
) ENGINE=MyISAM AUTO_INCREMENT=14 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `level_id`, `name`, `code`, `description`, `status`, `created_at`, `type`) VALUES
(1, 1, 'Numerics', 'KG-NUM01', '', 'active', '2026-02-13 15:34:00', 'core'),
(2, 3, 'Mathematics', 'JHS-MAT01', '', 'active', '2026-02-14 00:35:05', 'core'),
(3, 1, 'Alphabetics', 'KG-ALP02', '', 'active', '2026-03-05 09:47:24', 'core'),
(4, 1, 'Coloring', 'KG-COL03', '', 'active', '2026-03-05 09:49:05', 'core'),
(5, 1, 'Basic Science(Plants, Water, etc.)', 'KG-BAS04', '', 'active', '2026-03-05 09:50:09', 'core'),
(6, 3, 'Integrated Science', 'JHS-INT02', '', 'active', '2026-03-05 09:50:44', 'core'),
(7, 3, 'Social Studies', 'JHS-SOC03', '', 'active', '2026-03-05 09:51:04', 'core'),
(8, 3, 'English Language', 'JHS-ENG04', '', 'active', '2026-03-05 09:51:50', 'core'),
(9, 3, 'Ghanaian Language', 'JHS-GHA05', '', 'active', '2026-03-05 09:52:22', 'elective'),
(10, 3, 'I.C.T', 'JHS-I.C06', '', 'active', '2026-03-05 09:53:40', 'elective'),
(11, 3, 'RME', 'JHS-RME07', '', 'active', '2026-03-05 09:55:40', 'elective'),
(12, 3, 'BDT', 'JHS-BDT08', '', 'active', '2026-03-05 09:56:02', 'elective'),
(13, 3, 'FRENCH', 'JHS-FRE09', 'Elective', 'active', '2026-03-05 09:56:45', 'elective');

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

DROP TABLE IF EXISTS `teachers`;
CREATE TABLE IF NOT EXISTS `teachers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `employee_id` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `gender` enum('male','female') DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `address` text,
  `qualification` varchar(150) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_id` (`employee_id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `user_id`, `employee_id`, `phone`, `gender`, `date_of_birth`, `address`, `qualification`, `photo`, `status`, `deleted_at`) VALUES
(1, 3, 'EMP20266936', '0593562527', 'male', '1990-04-08', 'Ghana,\r\nTakoradi,\r\nAnaji,\r\nStandout Street.', 'Diploma in Mathematics Education', '1770937927_Albert.jpeg', 'active', NULL),
(2, 7, 'EMP20269260', '0554948114', 'female', '1997-03-13', 'AS 10/2 Compound(Abuesi)', 'Diploma in Mathematics', '1775149682_70bda2bff29c0e56be458d18fad17a0e.jpg', 'active', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `teacher_assignments`
--

DROP TABLE IF EXISTS `teacher_assignments`;
CREATE TABLE IF NOT EXISTS `teacher_assignments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `teacher_id` int DEFAULT NULL,
  `level_id` int DEFAULT NULL,
  `class_id` int DEFAULT NULL,
  `subject_id` int DEFAULT NULL,
  `academic_year_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_assignment` (`teacher_id`,`subject_id`,`academic_year_id`),
  KEY `fk_subject` (`subject_id`),
  KEY `fk_year` (`academic_year_id`),
  KEY `level_id` (`level_id`),
  KEY `fk_assignment_class` (`class_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `teacher_assignments`
--

INSERT INTO `teacher_assignments` (`id`, `teacher_id`, `level_id`, `class_id`, `subject_id`, `academic_year_id`, `created_at`) VALUES
(2, 1, 3, 15, 12, 1, '2026-03-06 01:32:59'),
(3, 2, 3, 15, 2, 1, '2026-04-02 17:09:01');

-- --------------------------------------------------------

--
-- Table structure for table `terms`
--

DROP TABLE IF EXISTS `terms`;
CREATE TABLE IF NOT EXISTS `terms` (
  `id` int NOT NULL AUTO_INCREMENT,
  `academic_year_id` int DEFAULT NULL,
  `term_name` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'inactive',
  PRIMARY KEY (`id`),
  KEY `academic_year_id` (`academic_year_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `terms`
--

INSERT INTO `terms` (`id`, `academic_year_id`, `term_name`, `status`) VALUES
(1, 1, 'Term 1', 'active'),
(2, 1, 'Term 2', 'inactive'),
(3, 1, 'Term 3', 'inactive');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','teacher','student','parent','accountant') NOT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `failed_attempts` int DEFAULT '0',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `status`, `failed_attempts`, `last_login`, `created_at`) VALUES
(1, 'Super Admin', 'admin@school.com', '$2y$10$0tsEYC1FRzv5a.IMMgTrGu4nhmQVh4eH4oKxnu2pLE.uJeTLRDRz2', 'admin', 'active', 0, '2026-02-17 19:44:09', '2026-02-12 18:20:29'),
(2, 'Joseph Saah', 'saahjoseph90@gmail.com', '$2y$10$WXKNQT99K/53YCE2ouwoOuOXbKGFhRSVUCJkfiwGPsEzAiEn5iVn2', 'student', 'active', 0, '2026-02-17 19:14:31', '2026-02-12 20:28:09'),
(3, 'Albert Asare', 'albert@gmail.com', '$2y$10$RZleTmrYJP21cl.U8XzycOVdIjya5F0OZvLtcUl/P/zB7wbw1sMKm', 'teacher', 'active', 0, '2026-02-17 18:58:35', '2026-02-12 23:12:07'),
(4, 'School Accountant', 'accountant@school.com', '$2y$10$LRdNnBlP2K9QT7ewAgZVvORTty1eTqggjS1WbN/YQrugcK2VGVlle', 'accountant', 'active', 0, '2026-02-17 19:14:59', '2026-02-13 20:13:17'),
(5, 'John Addo', 'john@gmail.com', '$2y$10$eE7nVdPmw0Z5/qAh.c9ZgeacT3wyZ/Ofd8p0vsecJeZldyUsFxkCS', 'student', 'active', 0, NULL, '2026-03-06 02:15:01'),
(6, 'Oscar Warren', 'oscarwarren12@gmail.com', '$2y$10$5pscQEc2zmUmce26mcRFEeUkmHV4LG30hq5NJAi3unBqcvf.qxIh2', 'student', 'active', 0, NULL, '2026-04-02 17:05:51'),
(7, 'Gracey Okai', 'graceyokai3@gmail.com', '$2y$10$qK58IMXSL76GDsExdDy.8.He6wtX.f/nS5Jd5GxNjKP8Rx6W.qq.q', 'teacher', 'active', 0, NULL, '2026-04-02 17:08:02');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
