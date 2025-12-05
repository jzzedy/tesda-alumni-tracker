-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 26, 2025 at 11:18 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tesda_alumni_db`
--
CREATE DATABASE IF NOT EXISTS `tesda_alumni_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `tesda_alumni_db`;

-- --------------------------------------------------------

--
-- Table structure for table `admin_profiles`
--

CREATE TABLE `admin_profiles` (
  `profile_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'default-avatar.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_profiles`
--

INSERT INTO `admin_profiles` (`profile_id`, `user_id`, `first_name`, `last_name`, `profile_picture`, `created_at`, `updated_at`) VALUES
(1, 2, 'Admin', 'User', 'default-avatar.png', '2025-10-23 12:39:22', '2025-10-23 12:39:22'),
(2, 6, 'Admin', 'User', 'default-avatar.png', '2025-10-23 12:39:22', '2025-10-23 12:39:22');

-- --------------------------------------------------------

--
-- Stand-in structure for view `alumni_by_course`
-- (See below for the actual view)
--
CREATE TABLE `alumni_by_course` (
`course_completed` varchar(100)
,`total_alumni` bigint(21)
,`employed_count` decimal(22,0)
);

-- --------------------------------------------------------

--
-- Table structure for table `alumni_profiles`
--

CREATE TABLE `alumni_profiles` (
  `profile_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) NOT NULL,
  `course` varchar(255) DEFAULT NULL,
  `graduation_year` year(4) DEFAULT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('Male','Female') DEFAULT NULL,
  `contact_number` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `province` varchar(50) DEFAULT 'Aurora',
  `region` varchar(100) DEFAULT 'Region III',
  `city_municipality` varchar(50) DEFAULT NULL,
  `barangay` varchar(50) DEFAULT NULL,
  `course_completed` varchar(100) DEFAULT NULL,
  `nc_level` enum('NC I','NC II','NC III','NC IV') DEFAULT NULL,
  `batch_year` year(4) DEFAULT NULL,
  `graduation_date` date DEFAULT NULL,
  `employment_status` enum('Employed','Self-Employed','Unemployed','Student') DEFAULT 'Unemployed',
  `employment_location` enum('local','abroad') DEFAULT NULL,
  `work_country` varchar(100) DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `job_position` varchar(255) DEFAULT NULL,
  `monthly_salary` decimal(10,2) DEFAULT NULL,
  `employment_type` enum('Full-time','Part-time','Contract','Freelance','Self-Employed') DEFAULT NULL,
  `course_related_to_job` enum('Yes','No') DEFAULT NULL,
  `course_work_relationship` enum('Directly Related','Partially Related','Skills Transferable','Not Related') DEFAULT NULL,
  `employment_sector` enum('Agriculture, Forestry and Fishing','Mining and Quarrying','Manufacturing','Construction','Wholesale and Retail Trade','Transportation and Storage','Accommodation and Food Service','Information and Communication','Financial and Insurance','Real Estate','Professional and Technical Services','Administrative and Support Services','Public Administration and Defense','Education','Human Health and Social Work','Arts, Entertainment and Recreation','Other Service Activities','Private Household') DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `alumni_profiles`
--

INSERT INTO `alumni_profiles` (`profile_id`, `user_id`, `first_name`, `middle_name`, `last_name`, `course`, `graduation_year`, `suffix`, `date_of_birth`, `gender`, `contact_number`, `address`, `city`, `province`, `region`, `city_municipality`, `barangay`, `course_completed`, `nc_level`, `batch_year`, `graduation_date`, `employment_status`, `employment_location`, `work_country`, `company_name`, `job_position`, `monthly_salary`, `employment_type`, `course_related_to_job`, `course_work_relationship`, `employment_sector`, `profile_picture`, `updated_at`) VALUES
(2, 4, 'Test', 'Testing', 'Alumni', NULL, NULL, '', '1997-01-05', 'Male', '09499337148', '#123 Block 1,  Brgy. 02, Casiguran, Aurora.', '', 'Aurora', 'Region III', 'Casiguran', '02', 'Computer Engineering', 'NC II', '2025', '2025-10-23', 'Employed', 'local', '', 'XYZ Company', 'Agriculturist', 12000.00, 'Full-time', 'No', 'Directly Related', NULL, 'profile_4_1761553936.png', '2025-11-25 16:37:43'),
(5, 8, 'Juan', '', 'Dela Cruz', NULL, NULL, '', '0000-00-00', 'Female', '09499337148', '', '', 'Aurora', 'Region III', 'Baler', '', 'asdasda', 'NC I', '2025', '1999-01-05', 'Employed', 'local', NULL, 'ytd', 'Welder', 5000.00, 'Part-time', 'No', NULL, NULL, 'default-avatar.png', '2025-10-28 06:56:49'),
(8, 11, 'Test', '', 'Three', NULL, NULL, '', '0000-00-00', 'Male', '09499337148', '#123 Block 5,  Brgy. 02, Casiguran, Aurora.', '', 'Aurora', 'Region III', 'Casiguran', '05', 'Fisheries', 'NC II', '2025', '2020-10-29', 'Employed', 'local', NULL, '', '', 25000.00, 'Contract', 'Yes', 'Partially Related', 'Agriculture, Forestry and Fishing', 'default-avatar.png', '2025-10-29 00:55:16');

-- --------------------------------------------------------

--
-- Table structure for table `analytics_cache`
--

CREATE TABLE `analytics_cache` (
  `cache_id` int(11) NOT NULL,
  `cache_key` varchar(100) NOT NULL,
  `cache_data` text NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `table_affected` varchar(50) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `table_affected`, `record_id`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 2, 'Login', NULL, NULL, 'User logged in', '::1', NULL, '2025-10-23 02:41:35'),
(2, 2, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-10-23 03:03:41'),
(3, 4, 'Login', NULL, NULL, 'User logged in', '::1', NULL, '2025-10-23 03:07:59'),
(4, 4, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-10-23 03:08:46'),
(5, 4, 'Login', NULL, NULL, 'User logged in', '::1', NULL, '2025-10-23 03:08:56'),
(276, 2, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-23 05:50:09'),
(277, 2, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-23 05:50:11'),
(278, 4, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-23 05:50:28'),
(279, 4, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-23 05:50:37'),
(280, 1, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-23 05:50:43'),
(281, 1, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-23 05:50:44'),
(282, 2, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-23 05:52:24'),
(283, 2, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-23 06:07:12'),
(284, 2, 'Login Failed', NULL, NULL, 'Invalid password attempt', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-23 06:07:28'),
(285, 4, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 15:49:27'),
(286, 4, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-25 15:51:17'),
(287, 2, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 15:51:24'),
(288, 2, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-25 15:54:36'),
(289, 1, 'Login Failed', NULL, NULL, 'Invalid password attempt', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 15:54:43'),
(290, 1, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 15:54:52'),
(291, 1, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-25 15:55:09'),
(292, 1, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 15:55:28'),
(293, 1, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-25 15:56:48'),
(294, 1, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 15:57:15'),
(295, 1, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-25 16:32:36'),
(296, 1, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 16:35:13'),
(297, 1, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-25 16:36:48'),
(298, 4, 'Login Failed', NULL, NULL, 'Invalid password attempt', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 16:37:13'),
(299, 4, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 16:37:23'),
(300, 4, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-25 16:37:48'),
(301, 4, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 16:40:17'),
(302, 4, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-25 16:40:18'),
(303, 4, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 16:44:04'),
(304, 4, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-25 16:44:05'),
(305, 4, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 16:44:10'),
(306, 4, 'Logout', NULL, NULL, 'User logged out', '::1', NULL, '2025-11-25 16:44:11'),
(307, 4, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:59:48'),
(308, 1, 'Login', NULL, NULL, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 10:15:24');

-- --------------------------------------------------------

--
-- Table structure for table `certificates`
--

CREATE TABLE `certificates` (
  `certificate_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `certificate_type` varchar(50) NOT NULL,
  `certificate_name` varchar(100) NOT NULL,
  `issuing_authority` varchar(100) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `status` enum('Active','Expired','Pending Renewal') DEFAULT 'Active',
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `certificates`
--

INSERT INTO `certificates` (`certificate_id`, `user_id`, `certificate_type`, `certificate_name`, `issuing_authority`, `issue_date`, `expiry_date`, `file_path`, `file_size`, `status`, `uploaded_at`) VALUES
(1, 4, 'TESDA Certificate', 'Electrical NCII', 'TESDA', '2025-10-15', '2026-10-23', 'cert_4_1761192457.pdf', 69173, 'Active', '2025-10-23 04:07:37');

-- --------------------------------------------------------

--
-- Table structure for table `employment_records`
--

CREATE TABLE `employment_records` (
  `employment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `company_name` varchar(100) DEFAULT NULL,
  `job_position` varchar(100) DEFAULT NULL,
  `employment_type` enum('Full-time','Part-time','Contract','Freelance','Self-Employed') DEFAULT NULL,
  `industry` varchar(50) DEFAULT NULL,
  `monthly_salary_range` varchar(30) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_current` tinyint(1) DEFAULT 0,
  `job_description` text DEFAULT NULL,
  `company_address` text DEFAULT NULL,
  `related_to_training` enum('Yes','No','Partially') DEFAULT 'No',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employment_records`
--

INSERT INTO `employment_records` (`employment_id`, `user_id`, `company_name`, `job_position`, `employment_type`, `industry`, `monthly_salary_range`, `start_date`, `end_date`, `is_current`, `job_description`, `company_address`, `related_to_training`, `created_at`) VALUES
(2, 4, 'XYZ Company', 'Software Engineer', 'Contract', 'Engineering', '15,000', '2025-10-23', '0000-00-00', 1, 'I&#039;m a senior Dev, I do coding.', 'Anywhere', 'Yes', '2025-10-23 03:49:39');

-- --------------------------------------------------------

--
-- Stand-in structure for view `employment_stats`
-- (See below for the actual view)
--
CREATE TABLE `employment_stats` (
`employment_status` enum('Employed','Self-Employed','Unemployed','Student')
,`count` bigint(21)
,`percentage` decimal(26,2)
);

-- --------------------------------------------------------

--
-- Table structure for table `job_applications`
--

CREATE TABLE `job_applications` (
  `application_id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `cover_letter` text DEFAULT NULL,
  `resume_path` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Reviewed','Shortlisted','Rejected','Hired') DEFAULT 'Pending',
  `notes` text DEFAULT NULL COMMENT 'Admin notes about application',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_posts`
--

CREATE TABLE `job_posts` (
  `job_id` int(11) NOT NULL,
  `posted_by` int(11) NOT NULL,
  `job_title` varchar(100) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `job_description` text DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `salary_range` varchar(50) DEFAULT NULL,
  `employment_type` enum('Full-time','Part-time','Contract') DEFAULT NULL,
  `application_deadline` date DEFAULT NULL,
  `contact_info` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `job_posts`
--

INSERT INTO `job_posts` (`job_id`, `posted_by`, `job_title`, `company_name`, `job_description`, `requirements`, `location`, `salary_range`, `employment_type`, `application_deadline`, `contact_info`, `is_active`, `created_at`) VALUES
(6, 2, 'Senior Web Developer', 'Tech Solutions Inc.', 'Basta malupit pede na, pasok agad libre miryenda. 250 per day HAHA.', '-good\r\n-mabait\r\n-2 years exp kahit kaka grad lang.', 'Baler, Aurora', '25,000-30,000', 'Full-time', '2025-11-25', '0949139239\r\ntest@email.com', 1, '2025-10-24 09:15:53');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `reset_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(100) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`reset_id`, `user_id`, `token`, `expires_at`, `used`, `created_at`) VALUES
(2, 8, '5da25c6e1ea62aff1a2cd11a7c5a83a5fd638b6b4ace44dff4a8ea957dd69a4b', '2025-10-23 19:37:14', 1, '2025-10-23 16:37:14');

-- --------------------------------------------------------

--
-- Table structure for table `ph_aurora_locations`
--

CREATE TABLE `ph_aurora_locations` (
  `location_id` int(11) NOT NULL,
  `municipality` varchar(100) NOT NULL,
  `barangay` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ph_aurora_locations`
--

INSERT INTO `ph_aurora_locations` (`location_id`, `municipality`, `barangay`) VALUES
(1, 'Baler', 'Barangay I (Pob.)'),
(2, 'Baler', 'Barangay II (Pob.)'),
(3, 'Baler', 'Barangay III (Pob.)'),
(4, 'Baler', 'Barangay IV (Pob.)'),
(5, 'Baler', 'Barangay V (Pob.)'),
(6, 'Baler', 'Buhangin'),
(7, 'Baler', 'Calabuanan'),
(8, 'Baler', 'Obligacion'),
(9, 'Baler', 'Pingit'),
(10, 'Baler', 'Reserva'),
(11, 'Baler', 'Sabang'),
(12, 'Baler', 'Suclayin'),
(13, 'Baler', 'Zabali'),
(14, 'Casiguran', 'Barangay 1 (Pob.)'),
(15, 'Casiguran', 'Barangay 2 (Pob.)'),
(16, 'Casiguran', 'Barangay 3 (Pob.)'),
(17, 'Casiguran', 'Barangay 4 (Pob.)'),
(18, 'Casiguran', 'Barangay 5 (Pob.)'),
(19, 'Casiguran', 'Barangay 6 (Pob.)'),
(20, 'Casiguran', 'Barangay 7 (Pob.)'),
(21, 'Casiguran', 'Barangay 8 (Pob.)'),
(22, 'Casiguran', 'Bianuan'),
(23, 'Casiguran', 'Calabgan'),
(24, 'Casiguran', 'Calangcuasan'),
(25, 'Casiguran', 'Calantas'),
(26, 'Casiguran', 'Culat'),
(27, 'Casiguran', 'Dibacong'),
(28, 'Casiguran', 'Dibet'),
(29, 'Casiguran', 'Dibuluan'),
(30, 'Casiguran', 'Ditinagyan'),
(31, 'Casiguran', 'Esperanza'),
(32, 'Casiguran', 'Esteves'),
(33, 'Casiguran', 'Lawang Kupang'),
(34, 'Casiguran', 'Marikit'),
(35, 'Casiguran', 'Tabas'),
(36, 'Dilasag', 'Dicabasan'),
(37, 'Dilasag', 'Dilaguidi'),
(38, 'Dilasag', 'Dimaseset'),
(39, 'Dilasag', 'Diniog'),
(40, 'Dilasag', 'Esperanza'),
(41, 'Dilasag', 'Lawang (Pob.)'),
(42, 'Dilasag', 'Maligaya (Pob.)'),
(43, 'Dilasag', 'Masagana (Pob.)'),
(44, 'Dilasag', 'White Beach'),
(45, 'Dinalungan', 'Abuleg'),
(46, 'Dinalungan', 'Barangay I (Pob.)'),
(47, 'Dinalungan', 'Barangay II (Pob.)'),
(48, 'Dinalungan', 'Dibaraybay'),
(49, 'Dinalungan', 'Mapalad'),
(50, 'Dinalungan', 'Nipoo (Bulo)'),
(51, 'Dinalungan', 'Paleg'),
(52, 'Dinalungan', 'Simbahan'),
(53, 'Dinalungan', 'White Beach'),
(54, 'Dingalan', 'Aplaya'),
(55, 'Dingalan', 'Butas Na Bato'),
(56, 'Dingalan', 'Cabog (Manueva)'),
(57, 'Dingalan', 'Caragsacan'),
(58, 'Dingalan', 'Davildavilan'),
(59, 'Dingalan', 'Dikapanikian'),
(60, 'Dingalan', 'Ibona'),
(61, 'Dingalan', 'Lagundi'),
(62, 'Dingalan', 'Paltic'),
(63, 'Dingalan', 'Poblacion'),
(64, 'Dingalan', 'Tanawan'),
(65, 'Dipaculao', 'Bani'),
(66, 'Dipaculao', 'Borlongan'),
(67, 'Dipaculao', 'Burot'),
(68, 'Dipaculao', 'Calaocan'),
(69, 'Dipaculao', 'Diagyan'),
(70, 'Dipaculao', 'Dianed'),
(71, 'Dipaculao', 'Diarabasin'),
(72, 'Dipaculao', 'Dibutunan'),
(73, 'Dipaculao', 'Dimabuno'),
(74, 'Dipaculao', 'Dinadiawan'),
(75, 'Dipaculao', 'Ditale'),
(76, 'Dipaculao', 'Dimalonzo'),
(77, 'Dipaculao', 'Lobbot'),
(78, 'Dipaculao', 'Maligaya'),
(79, 'Dipaculao', 'Mucdol'),
(80, 'Dipaculao', 'North Poblacion'),
(81, 'Dipaculao', 'Puangi'),
(82, 'Dipaculao', 'Salay'),
(83, 'Dipaculao', 'South Poblacion'),
(84, 'Maria Aurora', 'Alcala'),
(85, 'Maria Aurora', 'Bagtu'),
(86, 'Maria Aurora', 'Balaogan'),
(87, 'Maria Aurora', 'Baluga'),
(88, 'Maria Aurora', 'Bannawag'),
(89, 'Maria Aurora', 'Barangay I (Pob.)'),
(90, 'Maria Aurora', 'Barangay II (Pob.)'),
(91, 'Maria Aurora', 'Barangay III (Pob.)'),
(92, 'Maria Aurora', 'Barangay IV (Pob.)'),
(93, 'Maria Aurora', 'Barangay V (Pob.)'),
(94, 'Maria Aurora', 'Bazal'),
(95, 'Maria Aurora', 'Cabituculan'),
(96, 'Maria Aurora', 'Diaat'),
(97, 'Maria Aurora', 'Dialatnan'),
(98, 'Maria Aurora', 'Dikapanikian'),
(99, 'Maria Aurora', 'Dikildit'),
(100, 'Maria Aurora', 'Dimandale'),
(101, 'Maria Aurora', 'Dimapnat'),
(102, 'Maria Aurora', 'Diome'),
(103, 'Maria Aurora', 'Dipintin'),
(104, 'Maria Aurora', 'Ditawini'),
(105, 'Maria Aurora', 'Pabaan Brgy. IV'),
(106, 'Maria Aurora', 'Ramada'),
(107, 'Maria Aurora', 'San Jose'),
(108, 'Maria Aurora', 'San Juan'),
(109, 'Maria Aurora', 'Santa Lucia'),
(110, 'Maria Aurora', 'Villa Aurora'),
(111, 'San Luis', 'Bacong'),
(112, 'San Luis', 'Balete'),
(113, 'San Luis', 'Dibalo'),
(114, 'San Luis', 'Dibut'),
(115, 'San Luis', 'Diteki'),
(116, 'San Luis', 'L. Pimentel'),
(117, 'San Luis', 'Nonong Senior'),
(118, 'San Luis', 'Poblacion I'),
(119, 'San Luis', 'Poblacion II'),
(120, 'San Luis', 'Poblacion III'),
(121, 'San Luis', 'Poblacion IV'),
(122, 'San Luis', 'Real'),
(123, 'San Luis', 'Zarah');

-- --------------------------------------------------------

--
-- Table structure for table `remember_tokens`
--

CREATE TABLE `remember_tokens` (
  `token_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reminders`
--

CREATE TABLE `reminders` (
  `reminder_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `certificate_id` int(11) DEFAULT NULL,
  `reminder_type` enum('Certificate Renewal','Document Update','Employment Status','General') DEFAULT 'General',
  `subject` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `priority` enum('Low','Medium','High') DEFAULT 'Medium',
  `due_date` date DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `sent_by` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reminders`
--

INSERT INTO `reminders` (`reminder_id`, `user_id`, `certificate_id`, `reminder_type`, `subject`, `message`, `priority`, `due_date`, `is_read`, `sent_by`, `created_by`, `created_at`) VALUES
(1, 4, NULL, 'Certificate Renewal', 'Certificate Renewal Reminder', 'Your TESDA certificate will expire in 30 days. Please prepare the necessary documents for renewal.', 'Medium', '2025-11-22', 1, NULL, NULL, '2025-10-23 04:08:54'),
(2, 4, NULL, 'General', 'Test Reminder', 'testing testing testing blah blah blah', 'Medium', '2025-10-25', 1, 2, NULL, '2025-10-23 04:39:32'),
(3, 8, NULL, 'General', 'Test Reminder', 'testing reminder', 'Medium', NULL, 1, 2, 2, '2025-10-23 16:45:18');

-- --------------------------------------------------------

--
-- Table structure for table `report_logs`
--

CREATE TABLE `report_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `report_type` varchar(100) NOT NULL,
  `report_format` enum('Excel','PDF') NOT NULL,
  `filters` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `superadmin_profiles`
--

CREATE TABLE `superadmin_profiles` (
  `profile_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'default-avatar.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `superadmin_profiles`
--

INSERT INTO `superadmin_profiles` (`profile_id`, `user_id`, `first_name`, `last_name`, `profile_picture`, `created_at`, `updated_at`) VALUES
(1, 1, 'Super', 'Admin', 'default-avatar.png', '2025-10-23 12:56:38', '2025-10-23 12:56:38');

-- --------------------------------------------------------

--
-- Table structure for table `tesda_courses`
--

CREATE TABLE `tesda_courses` (
  `course_id` int(11) NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tesda_courses`
--

INSERT INTO `tesda_courses` (`course_id`, `course_name`, `is_active`, `created_at`) VALUES
(1, 'Agroentrepreneurship', 1, current_timestamp()),
(2, 'Agricultural Crops Production', 1, current_timestamp()),
(3, 'Animal Production (Poultry–Chicken)', 1, current_timestamp()),
(4, 'Animal Production (Swine)', 1, current_timestamp()),
(5, 'Automotive Servicing', 1, current_timestamp()),
(6, 'Baking / Pastry Production', 1, current_timestamp()),
(7, 'Bartending', 1, current_timestamp()),
(8, 'Beauty Care', 1, current_timestamp()),
(9, 'Bookkeeping', 1, current_timestamp()),
(10, 'Bread & Pastry Production', 1, current_timestamp()),
(11, 'Caregiving', 1, current_timestamp()),
(12, 'Commercial Cooking', 1, current_timestamp()),
(13, 'Computer Hardware Servicing', 1, current_timestamp()),
(14, 'Computer Systems Servicing', 1, current_timestamp()),
(15, 'Electrical Installation & Maintenance', 1, current_timestamp()),
(16, 'Events Management Services', 1, current_timestamp()),
(17, 'Gas Metal Arc Welding (GMAW)', 1, current_timestamp()),
(18, 'Hairdressing', 1, current_timestamp()),
(19, 'Housekeeping', 1, current_timestamp()),
(20, 'Massage Therapy', 1, current_timestamp()),
(21, 'Shielded Metal Arc Welding (SMAW)', 1, current_timestamp());

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('alumni','admin','superadmin') NOT NULL DEFAULT 'alumni',
  `is_active` tinyint(1) DEFAULT 1,
  `email_verified` tinyint(1) DEFAULT 0,
  `email_verification_token` varchar(100) DEFAULT NULL,
  `token_expiry` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `privacy_consent` tinyint(1) DEFAULT 0,
  `privacy_consent_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `email`, `password_hash`, `role`, `is_active`, `email_verified`, `email_verification_token`, `token_expiry`, `created_at`, `last_login`, `deleted_at`, `privacy_consent`, `privacy_consent_date`) VALUES
(1, 'superadmin@tesda.gov.ph', '$2y$10$ku0.NsItstLYzNaROedgw.36xPZcVKjzyOpj6li5u1L53ki/ogg2u', 'superadmin', 1, 1, NULL, NULL, '2025-10-23 02:06:43', '2025-11-26 10:15:24', NULL, 0, NULL),
(2, 'admin@tesda.gov.ph', '$2y$10$Nv6nCX.Vaz/cIal8N8gJBeEUNEujKXy6pusXpKfW7nPLnGe3QjMbi', 'admin', 1, 1, NULL, NULL, '2025-10-23 02:06:43', '2025-11-25 15:51:24', NULL, 0, NULL),
(4, 'test@alumni.com', '$2y$10$xse196EBGpfVArLMFGF2U.82A6X2eGFurJqeOPrY.PHm1FupubX82', 'alumni', 1, 1, NULL, NULL, '2025-10-23 03:07:35', '2025-11-26 08:59:48', NULL, 0, NULL),
(6, 'newadmin@tesda.gov.ph', '$2y$10$oEtDE09.o1GhUOhzbDHQKOFT0r0L4BFJkBh7M4nJw0xTWQjEWfp6a', 'admin', 1, 1, NULL, NULL, '2025-10-23 05:37:28', NULL, NULL, 0, NULL),
(8, 'zedliwanag07@gmail.com', '$2y$10$MT7ElvN9VPrjfUSgFB4sx.C1/JjUAcmFgZ6QMk3wqGtjUVULPWLta', 'alumni', 1, 0, NULL, NULL, '2025-10-23 16:35:04', '2025-10-28 06:56:26', NULL, 0, NULL),
(11, 'memechahi@gmail.com', '$2y$10$xgwehZZWEa/uaoKQS7dsRuULRNRjiQvZii/GaSODzVLjeurwfaORK', 'alumni', 1, 1, NULL, NULL, '2025-10-29 00:53:14', '2025-10-29 00:53:39', NULL, 1, '2025-10-29 08:53:14');

-- --------------------------------------------------------

--
-- Structure for view `alumni_by_course`
--
DROP TABLE IF EXISTS `alumni_by_course`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `alumni_by_course`  AS SELECT `alumni_profiles`.`course_completed` AS `course_completed`, count(0) AS `total_alumni`, sum(case when `alumni_profiles`.`employment_status` = 'Employed' then 1 else 0 end) AS `employed_count` FROM `alumni_profiles` GROUP BY `alumni_profiles`.`course_completed` ORDER BY count(0) DESC ;

-- --------------------------------------------------------

--
-- Structure for view `employment_stats`
--
DROP TABLE IF EXISTS `employment_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `employment_stats`  AS SELECT `ap`.`employment_status` AS `employment_status`, count(0) AS `count`, round(count(0) * 100.0 / (select count(0) from `alumni_profiles`),2) AS `percentage` FROM `alumni_profiles` AS `ap` GROUP BY `ap`.`employment_status` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_profiles`
--
ALTER TABLE `admin_profiles`
  ADD PRIMARY KEY (`profile_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `alumni_profiles`
--
ALTER TABLE `alumni_profiles`
  ADD PRIMARY KEY (`profile_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `idx_last_name` (`last_name`),
  ADD KEY `idx_course` (`course_completed`),
  ADD KEY `idx_batch_year` (`batch_year`);

--
-- Indexes for table `analytics_cache`
--
ALTER TABLE `analytics_cache`
  ADD PRIMARY KEY (`cache_id`),
  ADD UNIQUE KEY `cache_key` (`cache_key`),
  ADD KEY `idx_key_expires` (`cache_key`,`expires_at`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `certificates`
--
ALTER TABLE `certificates`
  ADD PRIMARY KEY (`certificate_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_expiry_date` (`expiry_date`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `employment_records`
--
ALTER TABLE `employment_records`
  ADD PRIMARY KEY (`employment_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_current` (`is_current`);

--
-- Indexes for table `job_applications`
--
ALTER TABLE `job_applications`
  ADD PRIMARY KEY (`application_id`),
  ADD UNIQUE KEY `unique_application` (`job_id`,`user_id`),
  ADD KEY `idx_job_status` (`job_id`,`status`),
  ADD KEY `idx_user_applications` (`user_id`,`status`);

--
-- Indexes for table `job_posts`
--
ALTER TABLE `job_posts`
  ADD PRIMARY KEY (`job_id`),
  ADD KEY `idx_posted_by` (`posted_by`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_deadline` (`application_deadline`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`reset_id`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `ph_aurora_locations`
--
ALTER TABLE `ph_aurora_locations`
  ADD PRIMARY KEY (`location_id`),
  ADD KEY `idx_municipality` (`municipality`);

--
-- Indexes for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD PRIMARY KEY (`token_id`),
  ADD KEY `idx_user_expires` (`user_id`,`expires_at`);

--
-- Indexes for table `reminders`
--
ALTER TABLE `reminders`
  ADD PRIMARY KEY (`reminder_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_due_date` (`due_date`),
  ADD KEY `reminders_ibfk_2` (`certificate_id`),
  ADD KEY `reminders_ibfk_3` (`sent_by`),
  ADD KEY `reminders_ibfk_4` (`created_by`);

--
-- Indexes for table `report_logs`
--
ALTER TABLE `report_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `superadmin_profiles`
--
ALTER TABLE `superadmin_profiles`
  ADD PRIMARY KEY (`profile_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `tesda_courses`
--
ALTER TABLE `tesda_courses`
  ADD PRIMARY KEY (`course_id`),
  ADD UNIQUE KEY `course_name` (`course_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_deleted_at` (`deleted_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_profiles`
--
ALTER TABLE `admin_profiles`
  MODIFY `profile_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `alumni_profiles`
--
ALTER TABLE `alumni_profiles`
  MODIFY `profile_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `analytics_cache`
--
ALTER TABLE `analytics_cache`
  MODIFY `cache_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=309;

--
-- AUTO_INCREMENT for table `certificates`
--
ALTER TABLE `certificates`
  MODIFY `certificate_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `employment_records`
--
ALTER TABLE `employment_records`
  MODIFY `employment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `job_applications`
--
ALTER TABLE `job_applications`
  MODIFY `application_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `job_posts`
--
ALTER TABLE `job_posts`
  MODIFY `job_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `reset_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `ph_aurora_locations`
--
ALTER TABLE `ph_aurora_locations`
  MODIFY `location_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=124;

--
-- AUTO_INCREMENT for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  MODIFY `token_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reminders`
--
ALTER TABLE `reminders`
  MODIFY `reminder_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `report_logs`
--
ALTER TABLE `report_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `superadmin_profiles`
--
ALTER TABLE `superadmin_profiles`
  MODIFY `profile_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `tesda_courses`
--
ALTER TABLE `tesda_courses`
  MODIFY `course_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_profiles`
--
ALTER TABLE `admin_profiles`
  ADD CONSTRAINT `admin_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `alumni_profiles`
--
ALTER TABLE `alumni_profiles`
  ADD CONSTRAINT `alumni_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `certificates`
--
ALTER TABLE `certificates`
  ADD CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `employment_records`
--
ALTER TABLE `employment_records`
  ADD CONSTRAINT `employment_records_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `job_applications`
--
ALTER TABLE `job_applications`
  ADD CONSTRAINT `job_applications_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `job_posts` (`job_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `job_applications_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `job_posts`
--
ALTER TABLE `job_posts`
  ADD CONSTRAINT `job_posts_ibfk_1` FOREIGN KEY (`posted_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `reminders`
--
ALTER TABLE `reminders`
  ADD CONSTRAINT `reminders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reminders_ibfk_2` FOREIGN KEY (`certificate_id`) REFERENCES `certificates` (`certificate_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reminders_ibfk_3` FOREIGN KEY (`sent_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reminders_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `report_logs`
--
ALTER TABLE `report_logs`
  ADD CONSTRAINT `report_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `superadmin_profiles`
--
ALTER TABLE `superadmin_profiles`
  ADD CONSTRAINT `superadmin_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
