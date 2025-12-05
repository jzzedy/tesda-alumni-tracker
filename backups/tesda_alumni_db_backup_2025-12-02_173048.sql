-- TESDA Alumni Tracker Database Backup
-- Generated: 2025-12-02 17:30:48
-- Database: tesda_alumni_db

SET FOREIGN_KEY_CHECKS=0;

-- Table structure for table `admin_profiles`
DROP TABLE IF EXISTS `admin_profiles`;
CREATE TABLE `admin_profiles` (
  `profile_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'default-avatar.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`profile_id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `admin_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `admin_profiles` VALUES("1","2","Admin","User","default-avatar.png","2025-10-23 20:39:22","2025-10-23 20:39:22");
INSERT INTO `admin_profiles` VALUES("2","6","Admin","User","default-avatar.png","2025-10-23 20:39:22","2025-10-23 20:39:22");

-- Table structure for table `alumni_by_course`
DROP TABLE IF EXISTS `alumni_by_course`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `alumni_by_course` AS select `alumni_profiles`.`course_completed` AS `course_completed`,count(0) AS `total_alumni`,sum(case when `alumni_profiles`.`employment_status` = 'Employed' then 1 else 0 end) AS `employed_count` from `alumni_profiles` group by `alumni_profiles`.`course_completed` order by count(0) desc;

INSERT INTO `alumni_by_course` VALUES("Computer Engineering","1","1");
INSERT INTO `alumni_by_course` VALUES("asdasda","1","1");
INSERT INTO `alumni_by_course` VALUES("Fisheries","1","1");

-- Table structure for table `alumni_profiles`
DROP TABLE IF EXISTS `alumni_profiles`;
CREATE TABLE `alumni_profiles` (
  `profile_id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`profile_id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `idx_last_name` (`last_name`),
  KEY `idx_course` (`course_completed`),
  KEY `idx_batch_year` (`batch_year`),
  CONSTRAINT `alumni_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `alumni_profiles` VALUES("2","4","Test","Testing","Alumni",NULL,NULL,"","1997-01-05","Male","09499337148","#123 Block 1,  Brgy. 02, Casiguran, Aurora.","","Aurora","Region III","Casiguran","02","Computer Engineering","NC II","2025","2025-10-23","Employed","","","XYZ Company","Agriculturist","12000.00","Full-time","No","Directly Related","","profile_4_1761553936.png","2025-11-26 00:37:43");
INSERT INTO `alumni_profiles` VALUES("5","8","Juan","","Dela Cruz",NULL,NULL,"","0000-00-00","Female","09499337148","","","Aurora","Region III","Baler","","asdasda","NC I","2025","1999-01-05","Employed","",NULL,"ytd","Welder","5000.00","Part-time","No","","","default-avatar.png","2025-10-28 14:56:49");
INSERT INTO `alumni_profiles` VALUES("8","11","Test","","Three",NULL,NULL,"","0000-00-00","","09499337148","#123 Block 5,  Brgy. 02, Casiguran, Aurora.","","Aurora","Region III","Casiguran","05","Fisheries","NC II","2025","2020-10-29","Employed","",NULL,"","","25000.00","Contract","Yes","Partially Related","Agriculture, Forestry and Fishing","default-avatar.png","2025-10-29 08:55:16");

-- Table structure for table `analytics_cache`
DROP TABLE IF EXISTS `analytics_cache`;
CREATE TABLE `analytics_cache` (
  `cache_id` int(11) NOT NULL AUTO_INCREMENT,
  `cache_key` varchar(100) NOT NULL,
  `cache_data` text NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`cache_id`),
  UNIQUE KEY `cache_key` (`cache_key`),
  KEY `idx_key_expires` (`cache_key`,`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Table structure for table `audit_logs`
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `table_affected` varchar(50) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=315 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `audit_logs` VALUES("1","2","Login",NULL,NULL,"User logged in","::1",NULL,"2025-10-23 10:41:35");
INSERT INTO `audit_logs` VALUES("2","2","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-10-23 11:03:41");
INSERT INTO `audit_logs` VALUES("3","4","Login",NULL,NULL,"User logged in","::1",NULL,"2025-10-23 11:07:59");
INSERT INTO `audit_logs` VALUES("4","4","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-10-23 11:08:46");
INSERT INTO `audit_logs` VALUES("5","4","Login",NULL,NULL,"User logged in","::1",NULL,"2025-10-23 11:08:56");
INSERT INTO `audit_logs` VALUES("276","2","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-23 13:50:09");
INSERT INTO `audit_logs` VALUES("277","2","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-23 13:50:11");
INSERT INTO `audit_logs` VALUES("278","4","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-23 13:50:28");
INSERT INTO `audit_logs` VALUES("279","4","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-23 13:50:37");
INSERT INTO `audit_logs` VALUES("280","1","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-23 13:50:43");
INSERT INTO `audit_logs` VALUES("281","1","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-23 13:50:44");
INSERT INTO `audit_logs` VALUES("282","2","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-23 13:52:24");
INSERT INTO `audit_logs` VALUES("283","2","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-23 14:07:12");
INSERT INTO `audit_logs` VALUES("284","2","Login Failed",NULL,NULL,"Invalid password attempt","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-23 14:07:28");
INSERT INTO `audit_logs` VALUES("285","4","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-25 23:49:27");
INSERT INTO `audit_logs` VALUES("286","4","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-25 23:51:17");
INSERT INTO `audit_logs` VALUES("287","2","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-25 23:51:24");
INSERT INTO `audit_logs` VALUES("288","2","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-25 23:54:36");
INSERT INTO `audit_logs` VALUES("289","1","Login Failed",NULL,NULL,"Invalid password attempt","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-25 23:54:43");
INSERT INTO `audit_logs` VALUES("290","1","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-25 23:54:52");
INSERT INTO `audit_logs` VALUES("291","1","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-25 23:55:09");
INSERT INTO `audit_logs` VALUES("292","1","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-25 23:55:28");
INSERT INTO `audit_logs` VALUES("293","1","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-25 23:56:48");
INSERT INTO `audit_logs` VALUES("294","1","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-25 23:57:15");
INSERT INTO `audit_logs` VALUES("295","1","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-26 00:32:36");
INSERT INTO `audit_logs` VALUES("296","1","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-26 00:35:13");
INSERT INTO `audit_logs` VALUES("297","1","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-26 00:36:48");
INSERT INTO `audit_logs` VALUES("298","4","Login Failed",NULL,NULL,"Invalid password attempt","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-26 00:37:13");
INSERT INTO `audit_logs` VALUES("299","4","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-26 00:37:23");
INSERT INTO `audit_logs` VALUES("300","4","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-26 00:37:48");
INSERT INTO `audit_logs` VALUES("301","4","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-26 00:40:17");
INSERT INTO `audit_logs` VALUES("302","4","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-26 00:40:18");
INSERT INTO `audit_logs` VALUES("303","4","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-26 00:44:04");
INSERT INTO `audit_logs` VALUES("304","4","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-26 00:44:05");
INSERT INTO `audit_logs` VALUES("305","4","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-26 00:44:10");
INSERT INTO `audit_logs` VALUES("306","4","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-26 00:44:11");
INSERT INTO `audit_logs` VALUES("307","4","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-26 16:59:48");
INSERT INTO `audit_logs` VALUES("308","1","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-26 18:15:24");
INSERT INTO `audit_logs` VALUES("309","2","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-11-30 13:55:53");
INSERT INTO `audit_logs` VALUES("310","2","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-11-30 14:30:34");
INSERT INTO `audit_logs` VALUES("311","2","Login Failed",NULL,NULL,"Invalid password attempt","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-12-02 23:56:58");
INSERT INTO `audit_logs` VALUES("312","2","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-12-02 23:57:05");
INSERT INTO `audit_logs` VALUES("313","2","Logout",NULL,NULL,"User logged out","::1",NULL,"2025-12-03 00:13:18");
INSERT INTO `audit_logs` VALUES("314","1","Login",NULL,NULL,"User logged in successfully","::1","Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36","2025-12-03 00:13:33");

-- Table structure for table `certificates`
DROP TABLE IF EXISTS `certificates`;
CREATE TABLE `certificates` (
  `certificate_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `certificate_type` varchar(50) NOT NULL,
  `certificate_name` varchar(100) NOT NULL,
  `issuing_authority` varchar(100) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `status` enum('Active','Expired','Pending Renewal') DEFAULT 'Active',
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`certificate_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_expiry_date` (`expiry_date`),
  KEY `idx_status` (`status`),
  CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `certificates` VALUES("1","4","TESDA Certificate","Electrical NCII","TESDA","2025-10-15","2026-10-23","cert_4_1761192457.pdf","69173","Active","2025-10-23 12:07:37");

-- Table structure for table `employment_records`
DROP TABLE IF EXISTS `employment_records`;
CREATE TABLE `employment_records` (
  `employment_id` int(11) NOT NULL AUTO_INCREMENT,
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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`employment_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_is_current` (`is_current`),
  CONSTRAINT `employment_records_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `employment_records` VALUES("2","4","XYZ Company","Software Engineer","Contract","Engineering","15,000","2025-10-23","0000-00-00","1","I&#039;m a senior Dev, I do coding.","Anywhere","Yes","2025-10-23 11:49:39");

-- Table structure for table `employment_stats`
DROP TABLE IF EXISTS `employment_stats`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `employment_stats` AS select `ap`.`employment_status` AS `employment_status`,count(0) AS `count`,round(count(0) * 100.0 / (select count(0) from `alumni_profiles`),2) AS `percentage` from `alumni_profiles` `ap` group by `ap`.`employment_status`;

INSERT INTO `employment_stats` VALUES("Employed","3","100.00");

-- Table structure for table `job_applications`
DROP TABLE IF EXISTS `job_applications`;
CREATE TABLE `job_applications` (
  `application_id` int(11) NOT NULL AUTO_INCREMENT,
  `job_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `cover_letter` text DEFAULT NULL,
  `resume_path` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Reviewed','Shortlisted','Rejected','Hired') DEFAULT 'Pending',
  `notes` text DEFAULT NULL COMMENT 'Admin notes about application',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`application_id`),
  UNIQUE KEY `unique_application` (`job_id`,`user_id`),
  KEY `idx_job_status` (`job_id`,`status`),
  KEY `idx_user_applications` (`user_id`,`status`),
  CONSTRAINT `job_applications_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `job_posts` (`job_id`) ON DELETE CASCADE,
  CONSTRAINT `job_applications_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Table structure for table `job_posts`
DROP TABLE IF EXISTS `job_posts`;
CREATE TABLE `job_posts` (
  `job_id` int(11) NOT NULL AUTO_INCREMENT,
  `posted_by` int(11) NOT NULL,
  `job_title` varchar(100) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `job_description` text DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `salary_range` varchar(50) DEFAULT NULL,
  `employment_type` enum('Full-time','Part-time','Contract','Freelance') DEFAULT NULL,
  `application_deadline` date DEFAULT NULL,
  `contact_info` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`job_id`),
  KEY `idx_posted_by` (`posted_by`),
  KEY `idx_is_active` (`is_active`),
  KEY `idx_deadline` (`application_deadline`),
  CONSTRAINT `job_posts_ibfk_1` FOREIGN KEY (`posted_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `job_posts` VALUES("6","2","Senior Web Developer","Tech Solutions Inc.","Basta malupit pede na, pasok agad libre miryenda. 250 per day HAHA.","-good\n-mabait\n-2 years exp kahit kaka grad lang.","Baler, Aurora","25,000-30,000","Full-time","2025-11-25","0949139239\ntest@email.com","1","2025-10-24 17:15:53");

-- Table structure for table `password_resets`
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `reset_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(100) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`reset_id`),
  KEY `idx_token` (`token`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `password_resets` VALUES("2","8","5da25c6e1ea62aff1a2cd11a7c5a83a5fd638b6b4ace44dff4a8ea957dd69a4b","2025-10-23 19:37:14","1","2025-10-24 00:37:14");

-- Table structure for table `ph_aurora_locations`
DROP TABLE IF EXISTS `ph_aurora_locations`;
CREATE TABLE `ph_aurora_locations` (
  `location_id` int(11) NOT NULL AUTO_INCREMENT,
  `municipality` varchar(100) NOT NULL,
  `barangay` varchar(100) NOT NULL,
  PRIMARY KEY (`location_id`),
  KEY `idx_municipality` (`municipality`)
) ENGINE=InnoDB AUTO_INCREMENT=124 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `ph_aurora_locations` VALUES("1","Baler","Barangay I (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("2","Baler","Barangay II (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("3","Baler","Barangay III (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("4","Baler","Barangay IV (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("5","Baler","Barangay V (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("6","Baler","Buhangin");
INSERT INTO `ph_aurora_locations` VALUES("7","Baler","Calabuanan");
INSERT INTO `ph_aurora_locations` VALUES("8","Baler","Obligacion");
INSERT INTO `ph_aurora_locations` VALUES("9","Baler","Pingit");
INSERT INTO `ph_aurora_locations` VALUES("10","Baler","Reserva");
INSERT INTO `ph_aurora_locations` VALUES("11","Baler","Sabang");
INSERT INTO `ph_aurora_locations` VALUES("12","Baler","Suclayin");
INSERT INTO `ph_aurora_locations` VALUES("13","Baler","Zabali");
INSERT INTO `ph_aurora_locations` VALUES("14","Casiguran","Barangay 1 (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("15","Casiguran","Barangay 2 (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("16","Casiguran","Barangay 3 (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("17","Casiguran","Barangay 4 (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("18","Casiguran","Barangay 5 (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("19","Casiguran","Barangay 6 (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("20","Casiguran","Barangay 7 (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("21","Casiguran","Barangay 8 (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("22","Casiguran","Bianuan");
INSERT INTO `ph_aurora_locations` VALUES("23","Casiguran","Calabgan");
INSERT INTO `ph_aurora_locations` VALUES("24","Casiguran","Calangcuasan");
INSERT INTO `ph_aurora_locations` VALUES("25","Casiguran","Calantas");
INSERT INTO `ph_aurora_locations` VALUES("26","Casiguran","Culat");
INSERT INTO `ph_aurora_locations` VALUES("27","Casiguran","Dibacong");
INSERT INTO `ph_aurora_locations` VALUES("28","Casiguran","Dibet");
INSERT INTO `ph_aurora_locations` VALUES("29","Casiguran","Dibuluan");
INSERT INTO `ph_aurora_locations` VALUES("30","Casiguran","Ditinagyan");
INSERT INTO `ph_aurora_locations` VALUES("31","Casiguran","Esperanza");
INSERT INTO `ph_aurora_locations` VALUES("32","Casiguran","Esteves");
INSERT INTO `ph_aurora_locations` VALUES("33","Casiguran","Lawang Kupang");
INSERT INTO `ph_aurora_locations` VALUES("34","Casiguran","Marikit");
INSERT INTO `ph_aurora_locations` VALUES("35","Casiguran","Tabas");
INSERT INTO `ph_aurora_locations` VALUES("36","Dilasag","Dicabasan");
INSERT INTO `ph_aurora_locations` VALUES("37","Dilasag","Dilaguidi");
INSERT INTO `ph_aurora_locations` VALUES("38","Dilasag","Dimaseset");
INSERT INTO `ph_aurora_locations` VALUES("39","Dilasag","Diniog");
INSERT INTO `ph_aurora_locations` VALUES("40","Dilasag","Esperanza");
INSERT INTO `ph_aurora_locations` VALUES("41","Dilasag","Lawang (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("42","Dilasag","Maligaya (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("43","Dilasag","Masagana (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("44","Dilasag","White Beach");
INSERT INTO `ph_aurora_locations` VALUES("45","Dinalungan","Abuleg");
INSERT INTO `ph_aurora_locations` VALUES("46","Dinalungan","Barangay I (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("47","Dinalungan","Barangay II (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("48","Dinalungan","Dibaraybay");
INSERT INTO `ph_aurora_locations` VALUES("49","Dinalungan","Mapalad");
INSERT INTO `ph_aurora_locations` VALUES("50","Dinalungan","Nipoo (Bulo)");
INSERT INTO `ph_aurora_locations` VALUES("51","Dinalungan","Paleg");
INSERT INTO `ph_aurora_locations` VALUES("52","Dinalungan","Simbahan");
INSERT INTO `ph_aurora_locations` VALUES("53","Dinalungan","White Beach");
INSERT INTO `ph_aurora_locations` VALUES("54","Dingalan","Aplaya");
INSERT INTO `ph_aurora_locations` VALUES("55","Dingalan","Butas Na Bato");
INSERT INTO `ph_aurora_locations` VALUES("56","Dingalan","Cabog (Manueva)");
INSERT INTO `ph_aurora_locations` VALUES("57","Dingalan","Caragsacan");
INSERT INTO `ph_aurora_locations` VALUES("58","Dingalan","Davildavilan");
INSERT INTO `ph_aurora_locations` VALUES("59","Dingalan","Dikapanikian");
INSERT INTO `ph_aurora_locations` VALUES("60","Dingalan","Ibona");
INSERT INTO `ph_aurora_locations` VALUES("61","Dingalan","Lagundi");
INSERT INTO `ph_aurora_locations` VALUES("62","Dingalan","Paltic");
INSERT INTO `ph_aurora_locations` VALUES("63","Dingalan","Poblacion");
INSERT INTO `ph_aurora_locations` VALUES("64","Dingalan","Tanawan");
INSERT INTO `ph_aurora_locations` VALUES("65","Dipaculao","Bani");
INSERT INTO `ph_aurora_locations` VALUES("66","Dipaculao","Borlongan");
INSERT INTO `ph_aurora_locations` VALUES("67","Dipaculao","Burot");
INSERT INTO `ph_aurora_locations` VALUES("68","Dipaculao","Calaocan");
INSERT INTO `ph_aurora_locations` VALUES("69","Dipaculao","Diagyan");
INSERT INTO `ph_aurora_locations` VALUES("70","Dipaculao","Dianed");
INSERT INTO `ph_aurora_locations` VALUES("71","Dipaculao","Diarabasin");
INSERT INTO `ph_aurora_locations` VALUES("72","Dipaculao","Dibutunan");
INSERT INTO `ph_aurora_locations` VALUES("73","Dipaculao","Dimabuno");
INSERT INTO `ph_aurora_locations` VALUES("74","Dipaculao","Dinadiawan");
INSERT INTO `ph_aurora_locations` VALUES("75","Dipaculao","Ditale");
INSERT INTO `ph_aurora_locations` VALUES("76","Dipaculao","Dimalonzo");
INSERT INTO `ph_aurora_locations` VALUES("77","Dipaculao","Lobbot");
INSERT INTO `ph_aurora_locations` VALUES("78","Dipaculao","Maligaya");
INSERT INTO `ph_aurora_locations` VALUES("79","Dipaculao","Mucdol");
INSERT INTO `ph_aurora_locations` VALUES("80","Dipaculao","North Poblacion");
INSERT INTO `ph_aurora_locations` VALUES("81","Dipaculao","Puangi");
INSERT INTO `ph_aurora_locations` VALUES("82","Dipaculao","Salay");
INSERT INTO `ph_aurora_locations` VALUES("83","Dipaculao","South Poblacion");
INSERT INTO `ph_aurora_locations` VALUES("84","Maria Aurora","Alcala");
INSERT INTO `ph_aurora_locations` VALUES("85","Maria Aurora","Bagtu");
INSERT INTO `ph_aurora_locations` VALUES("86","Maria Aurora","Balaogan");
INSERT INTO `ph_aurora_locations` VALUES("87","Maria Aurora","Baluga");
INSERT INTO `ph_aurora_locations` VALUES("88","Maria Aurora","Bannawag");
INSERT INTO `ph_aurora_locations` VALUES("89","Maria Aurora","Barangay I (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("90","Maria Aurora","Barangay II (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("91","Maria Aurora","Barangay III (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("92","Maria Aurora","Barangay IV (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("93","Maria Aurora","Barangay V (Pob.)");
INSERT INTO `ph_aurora_locations` VALUES("94","Maria Aurora","Bazal");
INSERT INTO `ph_aurora_locations` VALUES("95","Maria Aurora","Cabituculan");
INSERT INTO `ph_aurora_locations` VALUES("96","Maria Aurora","Diaat");
INSERT INTO `ph_aurora_locations` VALUES("97","Maria Aurora","Dialatnan");
INSERT INTO `ph_aurora_locations` VALUES("98","Maria Aurora","Dikapanikian");
INSERT INTO `ph_aurora_locations` VALUES("99","Maria Aurora","Dikildit");
INSERT INTO `ph_aurora_locations` VALUES("100","Maria Aurora","Dimandale");
INSERT INTO `ph_aurora_locations` VALUES("101","Maria Aurora","Dimapnat");
INSERT INTO `ph_aurora_locations` VALUES("102","Maria Aurora","Diome");
INSERT INTO `ph_aurora_locations` VALUES("103","Maria Aurora","Dipintin");
INSERT INTO `ph_aurora_locations` VALUES("104","Maria Aurora","Ditawini");
INSERT INTO `ph_aurora_locations` VALUES("105","Maria Aurora","Pabaan Brgy. IV");
INSERT INTO `ph_aurora_locations` VALUES("106","Maria Aurora","Ramada");
INSERT INTO `ph_aurora_locations` VALUES("107","Maria Aurora","San Jose");
INSERT INTO `ph_aurora_locations` VALUES("108","Maria Aurora","San Juan");
INSERT INTO `ph_aurora_locations` VALUES("109","Maria Aurora","Santa Lucia");
INSERT INTO `ph_aurora_locations` VALUES("110","Maria Aurora","Villa Aurora");
INSERT INTO `ph_aurora_locations` VALUES("111","San Luis","Bacong");
INSERT INTO `ph_aurora_locations` VALUES("112","San Luis","Balete");
INSERT INTO `ph_aurora_locations` VALUES("113","San Luis","Dibalo");
INSERT INTO `ph_aurora_locations` VALUES("114","San Luis","Dibut");
INSERT INTO `ph_aurora_locations` VALUES("115","San Luis","Diteki");
INSERT INTO `ph_aurora_locations` VALUES("116","San Luis","L. Pimentel");
INSERT INTO `ph_aurora_locations` VALUES("117","San Luis","Nonong Senior");
INSERT INTO `ph_aurora_locations` VALUES("118","San Luis","Poblacion I");
INSERT INTO `ph_aurora_locations` VALUES("119","San Luis","Poblacion II");
INSERT INTO `ph_aurora_locations` VALUES("120","San Luis","Poblacion III");
INSERT INTO `ph_aurora_locations` VALUES("121","San Luis","Poblacion IV");
INSERT INTO `ph_aurora_locations` VALUES("122","San Luis","Real");
INSERT INTO `ph_aurora_locations` VALUES("123","San Luis","Zarah");

-- Table structure for table `remember_tokens`
DROP TABLE IF EXISTS `remember_tokens`;
CREATE TABLE `remember_tokens` (
  `token_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`token_id`),
  KEY `idx_user_expires` (`user_id`,`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Table structure for table `reminders`
DROP TABLE IF EXISTS `reminders`;
CREATE TABLE `reminders` (
  `reminder_id` int(11) NOT NULL AUTO_INCREMENT,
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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`reminder_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_is_read` (`is_read`),
  KEY `idx_due_date` (`due_date`),
  KEY `reminders_ibfk_2` (`certificate_id`),
  KEY `reminders_ibfk_3` (`sent_by`),
  KEY `reminders_ibfk_4` (`created_by`),
  CONSTRAINT `reminders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `reminders_ibfk_2` FOREIGN KEY (`certificate_id`) REFERENCES `certificates` (`certificate_id`) ON DELETE SET NULL,
  CONSTRAINT `reminders_ibfk_3` FOREIGN KEY (`sent_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `reminders_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `reminders` VALUES("1","4",NULL,"Certificate Renewal","Certificate Renewal Reminder","Your TESDA certificate will expire in 30 days. Please prepare the necessary documents for renewal.","Medium","2025-11-22","1",NULL,NULL,"2025-10-23 12:08:54");
INSERT INTO `reminders` VALUES("2","4",NULL,"General","Test Reminder","testing testing testing blah blah blah","Medium","2025-10-25","1","2",NULL,"2025-10-23 12:39:32");
INSERT INTO `reminders` VALUES("3","8",NULL,"General","Test Reminder","testing reminder","Medium",NULL,"1","2","2","2025-10-24 00:45:18");

-- Table structure for table `report_logs`
DROP TABLE IF EXISTS `report_logs`;
CREATE TABLE `report_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `report_type` varchar(100) NOT NULL,
  `report_format` enum('Excel','PDF') NOT NULL,
  `filters` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `report_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Table structure for table `superadmin_profiles`
DROP TABLE IF EXISTS `superadmin_profiles`;
CREATE TABLE `superadmin_profiles` (
  `profile_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'default-avatar.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`profile_id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `superadmin_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `superadmin_profiles` VALUES("1","1","Super","Admin","default-avatar.png","2025-10-23 20:56:38","2025-10-23 20:56:38");

-- Table structure for table `tesda_courses`
DROP TABLE IF EXISTS `tesda_courses`;
CREATE TABLE `tesda_courses` (
  `course_id` int(11) NOT NULL AUTO_INCREMENT,
  `course_name` varchar(100) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`course_id`),
  UNIQUE KEY `course_name` (`course_name`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tesda_courses` VALUES("1","Agroentrepreneurship","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("2","Agricultural Crops Production","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("3","Animal Production (Poultry–Chicken)","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("4","Animal Production (Swine)","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("5","Automotive Servicing","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("6","Baking / Pastry Production","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("7","Bartending","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("8","Beauty Care","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("9","Bookkeeping","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("10","Bread & Pastry Production","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("11","Caregiving","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("12","Commercial Cooking","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("13","Computer Hardware Servicing","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("14","Computer Systems Servicing","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("15","Electrical Installation & Maintenance","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("16","Events Management Services","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("17","Gas Metal Arc Welding (GMAW)","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("18","Hairdressing","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("19","Housekeeping","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("20","Massage Therapy","1","2025-11-30 13:02:24");
INSERT INTO `tesda_courses` VALUES("21","Shielded Metal Arc Welding (SMAW)","1","2025-11-30 13:02:24");

-- Table structure for table `users`
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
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
  `privacy_consent_date` datetime DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_email` (`email`),
  KEY `idx_role` (`role`),
  KEY `idx_deleted_at` (`deleted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` VALUES("1","superadmin@tesda.gov.ph","$2y$10$ku0.NsItstLYzNaROedgw.36xPZcVKjzyOpj6li5u1L53ki/ogg2u","superadmin","1","1",NULL,NULL,"2025-10-23 10:06:43","2025-12-03 00:13:33",NULL,"0",NULL);
INSERT INTO `users` VALUES("2","admin@tesda.gov.ph","$2y$10$Nv6nCX.Vaz/cIal8N8gJBeEUNEujKXy6pusXpKfW7nPLnGe3QjMbi","admin","1","1",NULL,NULL,"2025-10-23 10:06:43","2025-12-02 23:57:05",NULL,"0",NULL);
INSERT INTO `users` VALUES("4","test@alumni.com","$2y$10$xse196EBGpfVArLMFGF2U.82A6X2eGFurJqeOPrY.PHm1FupubX82","alumni","1","1",NULL,NULL,"2025-10-23 11:07:35","2025-11-26 16:59:48",NULL,"0",NULL);
INSERT INTO `users` VALUES("6","newadmin@tesda.gov.ph","$2y$10$oEtDE09.o1GhUOhzbDHQKOFT0r0L4BFJkBh7M4nJw0xTWQjEWfp6a","admin","1","1",NULL,NULL,"2025-10-23 13:37:28",NULL,NULL,"0",NULL);
INSERT INTO `users` VALUES("8","zedliwanag07@gmail.com","$2y$10$MT7ElvN9VPrjfUSgFB4sx.C1/JjUAcmFgZ6QMk3wqGtjUVULPWLta","alumni","1","0",NULL,NULL,"2025-10-24 00:35:04","2025-10-28 14:56:26",NULL,"0",NULL);
INSERT INTO `users` VALUES("11","memechahi@gmail.com","$2y$10$xgwehZZWEa/uaoKQS7dsRuULRNRjiQvZii/GaSODzVLjeurwfaORK","alumni","1","1",NULL,NULL,"2025-10-29 08:53:14","2025-10-29 08:53:39",NULL,"1","2025-10-29 08:53:14");

SET FOREIGN_KEY_CHECKS=1;
