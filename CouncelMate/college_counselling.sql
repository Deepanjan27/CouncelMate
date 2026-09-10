-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Mar 09, 2026 at 06:36 PM
-- Server version: 8.4.7
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET FOREIGN_KEY_CHECKS = 0;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `college_counselling`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
CREATE TABLE IF NOT EXISTS `admin` (
  `admin_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `name`, `email`, `password`) VALUES
(1, 'Admin User', 'admin@counselmate.in', '$2y$10$YKgxkRSPkNQNcvdObkBgGOCRdNbSSSqRfRcGSze7tMwTJtmBCLqnS');

-- --------------------------------------------------------

--
-- Table structure for table `allotment`
--

DROP TABLE IF EXISTS `allotment`;
CREATE TABLE IF NOT EXISTS `allotment` (
  `allotment_id` int NOT NULL AUTO_INCREMENT,
  `student_id` int DEFAULT NULL,
  `course_id` int DEFAULT NULL,
  `category_allocated` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `allotment_type` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `allotment_date` date DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  PRIMARY KEY (`allotment_id`),
  UNIQUE KEY `student_id` (`student_id`),
  KEY `course_id` (`course_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `allotment`
--

INSERT INTO `allotment` (`allotment_id`, `student_id`, `course_id`, `category_allocated`, `allotment_type`, `allotment_date`, `status`) VALUES
(1, 1, 1, 'General', 'Normal', '2026-03-09', 'Accepted'),
(2, 2, 5, 'General', 'Normal', '2026-03-09', 'Accepted'),
(3, 3, 1, 'OBC', 'Normal', '2026-03-09', 'Pending'),
(4, 4, 2, 'SC', 'Normal', '2026-03-09', 'Pending'),
(5, 5, 2, 'ST', 'Normal', '2026-03-09', 'Pending'),
(6, 6, 3, 'General', 'Normal', '2026-03-09', 'Accepted'),
(7, 7, 4, 'OBC', 'Normal', '2026-03-09', 'Pending'),
(8, 8, 3, 'SC', 'Normal', '2026-03-09', 'Pending'),
(9, 9, 8, 'General', 'Normal', '2026-03-09', 'Accepted'),
(10, 10, 9, 'OBC', 'Normal', '2026-03-09', 'Pending'),
(11, 13, 11, 'General', 'Normal', '2026-03-09', 'Accepted');

-- --------------------------------------------------------

--
-- Table structure for table `application`
--

DROP TABLE IF EXISTS `application`;
CREATE TABLE IF NOT EXISTS `application` (
  `application_id` int NOT NULL AUTO_INCREMENT,
  `student_id` int DEFAULT NULL,
  `submission_date` date DEFAULT NULL,
  `is_locked` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`application_id`),
  UNIQUE KEY `student_id` (`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `application`
--

INSERT INTO `application` (`application_id`, `student_id`, `submission_date`, `is_locked`) VALUES
(1, 1, '2026-03-09', 1),
(2, 2, '2026-03-09', 1),
(3, 3, '2026-03-09', 1),
(4, 4, '2026-03-09', 1),
(5, 5, '2026-03-09', 1),
(6, 6, '2026-03-09', 1),
(7, 7, '2026-03-09', 1),
(8, 8, '2026-03-09', 1),
(9, 9, '2026-03-09', 1),
(10, 10, '2026-03-09', 1),
(11, 13, '2026-03-09', 0);

-- --------------------------------------------------------

--
-- Table structure for table `choice`
--

DROP TABLE IF EXISTS `choice`;
CREATE TABLE IF NOT EXISTS `choice` (
  `choice_id` int NOT NULL AUTO_INCREMENT,
  `student_id` int DEFAULT NULL,
  `course_id` int DEFAULT NULL,
  `preference_no` int DEFAULT NULL,
  PRIMARY KEY (`choice_id`),
  KEY `student_id` (`student_id`),
  KEY `course_id` (`course_id`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `choice`
--

INSERT INTO `choice` (`choice_id`, `student_id`, `course_id`, `preference_no`) VALUES
(1, 1, 1, 1),
(2, 1, 5, 2),
(3, 1, 2, 3),
(4, 2, 5, 1),
(5, 2, 1, 2),
(6, 2, 7, 3),
(7, 3, 1, 1),
(8, 3, 6, 2),
(9, 3, 2, 3),
(10, 4, 2, 1),
(11, 4, 6, 2),
(12, 4, 1, 3),
(13, 5, 2, 1),
(14, 5, 1, 2),
(15, 6, 3, 1),
(16, 6, 4, 2),
(17, 6, 10, 3),
(18, 7, 4, 1),
(19, 7, 3, 2),
(20, 7, 10, 3),
(21, 8, 3, 1),
(22, 8, 10, 2),
(23, 9, 8, 1),
(24, 9, 9, 2),
(25, 10, 9, 1),
(26, 10, 8, 2),
(28, 13, 11, 1),
(29, 13, 1, 2),
(30, 13, 2, 3);

-- --------------------------------------------------------

--
-- Table structure for table `college`
--

DROP TABLE IF EXISTS `college`;
CREATE TABLE IF NOT EXISTS `college` (
  `college_id` int NOT NULL AUTO_INCREMENT,
  `college_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`college_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `college`
--

INSERT INTO `college` (`college_id`, `college_name`, `address`, `email`, `phone`, `password`) VALUES
(1, 'Delhi Institute of Technology', 'Sector 14, Rohini, New Delhi - 110085', 'dit@college.in', '9810001111', '$2y$10$YKgxkRSPkNQNcvdObkBgGOCRdNbSSSqRfRcGSze7tMwTJtmBCLqnS'),
(2, 'Mumbai Science College', 'Andheri West, Mumbai - 400058', 'msc@college.in', '9820002222', '$2y$10$YKgxkRSPkNQNcvdObkBgGOCRdNbSSSqRfRcGSze7tMwTJtmBCLqnS'),
(3, 'Kolkata Arts Academy', 'Salt Lake, Kolkata - 700091', 'kaa@college.in', '9830003333', '$2y$10$YKgxkRSPkNQNcvdObkBgGOCRdNbSSSqRfRcGSze7tMwTJtmBCLqnS'),
(4, 'DHSK College', 'Dibrugarh', 'dhsk@college.edu', '1234567890', '$2y$10$OVIPTul6.UbK.AzEnePyNOXAQlvMX7Vp8EY9ybtdNaReK/aO4DF/a'),
(5, 'Margherita College', 'Margherita', 'm@college.edu', '7410258963', '$2y$10$7JPdYtPvkkRrQ/X.EvfA1u9oorRc6TGFGL4d50FHIksXSs5qAvsiq');

-- --------------------------------------------------------

--
-- Table structure for table `course`
--

DROP TABLE IF EXISTS `course`;
CREATE TABLE IF NOT EXISTS `course` (
  `course_id` int NOT NULL AUTO_INCREMENT,
  `college_id` int DEFAULT NULL,
  `course_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_seats` int DEFAULT NULL,
  `general_seats` int DEFAULT NULL,
  `obc_seats` int DEFAULT NULL,
  `sc_seats` int DEFAULT NULL,
  `st_seats` int DEFAULT NULL,
  `spot_seats` int DEFAULT NULL,
  `eligibility_perc` float DEFAULT NULL,
  `eligibility_stream` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`course_id`),
  KEY `college_id` (`college_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `course`
--

INSERT INTO `course` (`course_id`, `college_id`, `course_name`, `total_seats`, `general_seats`, `obc_seats`, `sc_seats`, `st_seats`, `spot_seats`, `eligibility_perc`, `eligibility_stream`) VALUES
(1, 1, 'B.Sc Computer Science', 60, 30, 15, 10, 3, 2, 60, 'Science'),
(2, 1, 'B.Sc Mathematics', 40, 20, 10, 6, 2, 2, 55, 'Science'),
(3, 1, 'B.Com (General)', 50, 25, 12, 8, 3, 2, 50, 'Commerce'),
(4, 1, 'BBA', 40, 20, 10, 6, 2, 2, 50, 'Commerce'),
(5, 2, 'B.Sc Physics', 50, 25, 12, 8, 3, 2, 65, 'Science'),
(6, 2, 'B.Sc Chemistry', 50, 25, 12, 8, 3, 2, 60, 'Science'),
(7, 2, 'B.Sc Biotechnology', 40, 20, 10, 6, 2, 2, 65, 'Science'),
(8, 3, 'B.A English', 60, 30, 15, 10, 3, 2, 45, 'Arts'),
(9, 3, 'B.A Political Science', 60, 30, 15, 10, 3, 2, 45, 'Arts'),
(10, 3, 'B.Com (Hons)', 50, 25, 12, 8, 3, 2, 55, 'Commerce'),
(11, 4, 'BCA', 69, 39, 15, 5, 5, 2, 40, 'Science');

-- --------------------------------------------------------

--
-- Table structure for table `notice`
--

DROP TABLE IF EXISTS `notice`;
CREATE TABLE IF NOT EXISTS `notice` (
  `notice_id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uploaded_by` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uploaded_by_id` int DEFAULT NULL,
  `visible_to` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `upload_date` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notice_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notice`
--

INSERT INTO `notice` (`notice_id`, `title`, `description`, `file_name`, `uploaded_by`, `uploaded_by_id`, `visible_to`, `upload_date`) VALUES
(1, 'Admissions Open 2025-26', 'Applications are now open for all undergraduate courses. Last date to apply is 30th April 2025.', NULL, 'Admin', 1, 'both', '2026-03-09 09:22:16'),
(2, 'Document Verification Schedule', 'Students must upload all required documents by 15th April 2025. Unverified documents will lead to cancellation.', NULL, 'Admin', 1, 'students', '2026-03-09 09:22:16'),
(3, 'Allotment Result Declared', 'First round allotment results are now available. Log in to your student dashboard to view your allotment.', NULL, 'Admin', 1, 'students', '2026-03-09 09:22:16'),
(4, 'Spot Admission Notice', 'Spot admissions will be conducted on 5th May 2025 at respective college campuses. Carry all original documents.', NULL, 'Admin', 1, 'both', '2026-03-09 09:22:16'),
(5, 'New Courses Added — DIT', 'Delhi Institute of Technology has added BBA to its course offerings for 2025-26.', NULL, 'College', 1, 'students', '2026-03-09 09:22:16'),
(6, 'Welcome to MSC Students', 'Mumbai Science College welcomes all allotted students. Reporting date is 10th May 2025.', NULL, 'College', 2, 'students', '2026-03-09 09:22:16');

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

DROP TABLE IF EXISTS `student`;
CREATE TABLE IF NOT EXISTS `student` (
  `student_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `percentage` float DEFAULT NULL,
  `stream` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `application_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  PRIMARY KEY (`student_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`student_id`, `name`, `dob`, `email`, `password`, `phone`, `percentage`, `stream`, `category`, `application_status`) VALUES
(1, 'Deepanjan Paul', '2005-03-15', 'deepanjan@student.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uhe/y2u2', '9900001111', 88.5, 'Science', 'General', 'Applied'),
(2, 'Priya Sharma', '2005-07-22', 'priya@student.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uhe/y2u2', '9900002222', 92, 'Science', 'General', 'Applied'),
(3, 'Rahul Verma', '2004-11-10', 'rahul@student.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uhe/y2u2', '9900003333', 75, 'Science', 'OBC', 'Applied'),
(4, 'Anjali Singh', '2005-01-05', 'anjali@student.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uhe/y2u2', '9900004444', 68, 'Science', 'SC', 'Applied'),
(5, 'Suresh Kumar', '2004-08-19', 'suresh@student.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uhe/y2u2', '9900005555', 55, 'Science', 'ST', 'Applied'),
(6, 'Neha Gupta', '2005-05-30', 'neha@student.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uhe/y2u2', '9900006666', 82, 'Commerce', 'General', 'Applied'),
(7, 'Amit Joshi', '2004-12-25', 'amit@student.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uhe/y2u2', '9900007777', 71, 'Commerce', 'OBC', 'Applied'),
(8, 'Kavya Reddy', '2005-09-14', 'kavya@student.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uhe/y2u2', '9900008888', 63, 'Commerce', 'SC', 'Applied'),
(9, 'Ravi Nair', '2004-06-08', 'ravi@student.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uhe/y2u2', '9900009999', 79, 'Arts', 'General', 'Applied'),
(10, 'Meena Das', '2005-02-17', 'meena@student.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uhe/y2u2', '9900010000', 58, 'Arts', 'OBC', 'Applied'),
(11, 'Arjun Mehta', '2005-04-20', 'arjun@student.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uhe/y2u2', '9900011111', 85, 'Science', 'General', 'Not Applied'),
(12, 'Sana Khan', '2004-10-11', 'sana@student.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uhe/y2u2', '9900012222', 74, 'Commerce', 'General', 'Not Applied'),
(13, 'subham das', '2005-04-26', 'das01subhamj@gmail.com', '$2y$10$K16EIVL6nmx0woMaWOl3J.ZlU.gNsgsE37wuHfBd0My87gpoCvcFu', '7896321450', 80, 'Science', 'General', 'Submitted');

-- --------------------------------------------------------

--
-- Table structure for table `student_documents`
--

DROP TABLE IF EXISTS `student_documents`;
CREATE TABLE IF NOT EXISTS `student_documents` (
  `doc_id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `doc_type` enum('marksheet_10','marksheet_12','id_proof','category_certificate') NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `upload_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `verified_status` enum('Pending','Verified','Rejected') DEFAULT 'Pending',
  `admin_remark` varchar(500) DEFAULT NULL,
  `verified_on` datetime DEFAULT NULL,
  PRIMARY KEY (`doc_id`),
  UNIQUE KEY `uniq_student_doctype` (`student_id`,`doc_type`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `student_documents`
--

INSERT INTO `student_documents` (`doc_id`, `student_id`, `doc_type`, `file_name`, `original_name`, `upload_date`, `verified_status`, `admin_remark`, `verified_on`) VALUES
(1, 1, 'marksheet_10', 'doc_1_marksheet_10_sample.pdf', '10th_Marksheet_Deepanjan.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(2, 1, 'marksheet_12', 'doc_1_marksheet_12_sample.pdf', '12th_Marksheet_Deepanjan.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(3, 1, 'id_proof', 'doc_1_id_proof_sample.pdf', 'Aadhaar_Deepanjan.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(4, 2, 'marksheet_10', 'doc_2_marksheet_10_sample.pdf', '10th_Marksheet_Priya.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(5, 2, 'marksheet_12', 'doc_2_marksheet_12_sample.pdf', '12th_Marksheet_Priya.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(6, 2, 'id_proof', 'doc_2_id_proof_sample.pdf', 'Aadhaar_Priya.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(7, 3, 'marksheet_10', 'doc_3_marksheet_10_sample.pdf', '10th_Marksheet_Rahul.pdf', '2026-03-09 17:28:41', 'Pending', NULL, NULL),
(8, 3, 'marksheet_12', 'doc_3_marksheet_12_sample.pdf', '12th_Marksheet_Rahul.pdf', '2026-03-09 17:28:41', 'Pending', NULL, NULL),
(9, 3, 'id_proof', 'doc_3_id_proof_sample.pdf', 'Aadhaar_Rahul.pdf', '2026-03-09 17:28:41', 'Pending', NULL, NULL),
(10, 4, 'marksheet_10', 'doc_4_marksheet_10_sample.pdf', '10th_Marksheet_Anjali.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(11, 4, 'marksheet_12', 'doc_4_marksheet_12_sample.pdf', '12th_Marksheet_Anjali.pdf', '2026-03-09 17:28:41', 'Rejected', 'Document is blurry and unreadable. Please re-upload a clear scan.', NULL),
(12, 4, 'id_proof', 'doc_4_id_proof_sample.pdf', 'Aadhaar_Anjali.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(13, 6, 'marksheet_10', 'doc_6_marksheet_10_sample.pdf', '10th_Marksheet_Neha.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(14, 6, 'marksheet_12', 'doc_6_marksheet_12_sample.pdf', '12th_Marksheet_Neha.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(15, 6, 'id_proof', 'doc_6_id_proof_sample.pdf', 'Aadhaar_Neha.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(16, 9, 'marksheet_10', 'doc_9_marksheet_10_sample.pdf', '10th_Marksheet_Ravi.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(17, 9, 'marksheet_12', 'doc_9_marksheet_12_sample.pdf', '12th_Marksheet_Ravi.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(18, 9, 'id_proof', 'doc_9_id_proof_sample.pdf', 'Aadhaar_Ravi.pdf', '2026-03-09 17:28:41', 'Verified', NULL, NULL),
(19, 13, 'marksheet_10', 'doc_13_marksheet_10_1773059608.png', 'Screenshot 2025-09-10 191625.png', '2026-03-09 18:03:28', 'Verified', NULL, '2026-03-09 18:05:37'),
(20, 13, 'marksheet_12', 'doc_13_marksheet_12_1773059629.png', 'er diagram.png', '2026-03-09 18:03:49', 'Verified', NULL, '2026-03-09 18:05:48'),
(21, 13, 'category_certificate', 'doc_13_category_certificate_1773059654.png', 'er diagram.png', '2026-03-09 18:04:14', 'Verified', NULL, '2026-03-09 18:05:57'),
(22, 13, 'id_proof', 'doc_13_id_proof_1773059776.png', 'er diagram.png', '2026-03-09 18:06:16', 'Pending', NULL, NULL);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `student_documents`
--
ALTER TABLE `student_documents`
  ADD CONSTRAINT `student_documents_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student` (`student_id`) ON DELETE CASCADE;
SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
