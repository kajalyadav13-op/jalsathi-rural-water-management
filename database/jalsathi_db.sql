-- ============================================================================
-- JalSathi - Rural Water Management & Community Support Platform
-- Database Schema & Demonstration Data
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP)
-- NOTE: All sample records below are clearly marked as DEMO DATA for local
--       development and testing only. Do not use in production as-is.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `jalsathi_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `jalsathi_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `complaint_updates`;
DROP TABLE IF EXISTS `assignments`;
DROP TABLE IF EXISTS `water_quality_tests`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `water_sources`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `villages`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. villages
-- ----------------------------------------------------------------------------
CREATE TABLE `villages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `gram_panchayat` VARCHAR(120) DEFAULT NULL,
  `block_taluka` VARCHAR(120) DEFAULT NULL,
  `district` VARCHAR(120) NOT NULL,
  `state` VARCHAR(120) NOT NULL,
  `pincode` VARCHAR(15) DEFAULT NULL,
  `population_approx` INT UNSIGNED DEFAULT NULL,
  `latitude` DECIMAL(10, 7) DEFAULT NULL,
  `longitude` DECIMAL(10, 7) DEFAULT NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_village_location` (`name`, `district`, `state`),
  KEY `idx_villages_district` (`district`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. users
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('villager', 'admin', 'tester') NOT NULL DEFAULT 'villager',
  `village_id` INT UNSIGNED DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `preferred_language` ENUM('en', 'hi', 'mr') NOT NULL DEFAULT 'en',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_village` (`village_id`),
  CONSTRAINT `fk_users_village` FOREIGN KEY (`village_id`) REFERENCES `villages` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. water_sources
-- ----------------------------------------------------------------------------
CREATE TABLE `water_sources` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `source_code` VARCHAR(32) NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `source_type` ENUM('Handpump', 'Public Tap', 'Borewell', 'Community Water Tank', 'Well', 'Other') NOT NULL,
  `village_id` INT UNSIGNED NOT NULL,
  `district` VARCHAR(120) NOT NULL,
  `landmark` VARCHAR(200) DEFAULT NULL,
  `latitude` DECIMAL(10, 7) NOT NULL,
  `longitude` DECIMAL(10, 7) NOT NULL,
  `operational_status` ENUM('Working', 'Not Working', 'Under Maintenance') NOT NULL DEFAULT 'Working',
  `last_inspection_date` DATE DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_water_sources_code` (`source_code`),
  KEY `idx_sources_village` (`village_id`),
  KEY `idx_sources_status` (`operational_status`),
  KEY `idx_sources_type` (`source_type`),
  CONSTRAINT `fk_sources_village` FOREIGN KEY (`village_id`) REFERENCES `villages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sources_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. complaints
-- ----------------------------------------------------------------------------
CREATE TABLE `complaints` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_code` VARCHAR(32) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `village_id` INT UNSIGNED NOT NULL,
  `water_source_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `category` ENUM(
    'Broken Handpump',
    'No Water Supply',
    'Water Leakage',
    'Dirty or Contaminated Water',
    'Damaged Pipeline',
    'Water Tank Problems',
    'Other Water-Related Issues'
  ) NOT NULL,
  `description` TEXT NOT NULL,
  `village_name` VARCHAR(120) NOT NULL,
  `district` VARCHAR(120) NOT NULL,
  `state` VARCHAR(120) NOT NULL,
  `location_details` VARCHAR(255) NOT NULL,
  `latitude` DECIMAL(10, 7) DEFAULT NULL,
  `longitude` DECIMAL(10, 7) DEFAULT NULL,
  `contact_details` VARCHAR(120) NOT NULL,
  `submission_date` DATE NOT NULL,
  `priority` ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL DEFAULT 'Medium',
  `status` ENUM('PENDING', 'UNDER REVIEW', 'ASSIGNED', 'IN PROGRESS', 'RESOLVED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
  `rejection_reason` TEXT DEFAULT NULL,
  `resolution_remarks` TEXT DEFAULT NULL,
  `photo_path` VARCHAR(255) DEFAULT NULL,
  `resolution_photo_path` VARCHAR(255) DEFAULT NULL,
  `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_complaints_code` (`complaint_code`),
  KEY `idx_complaints_user` (`user_id`),
  KEY `idx_complaints_village` (`village_id`),
  KEY `idx_complaints_source` (`water_source_id`),
  KEY `idx_complaints_status` (`status`),
  KEY `idx_complaints_category` (`category`),
  KEY `idx_complaints_priority` (`priority`),
  KEY `idx_complaints_subdate` (`submission_date`),
  CONSTRAINT `fk_complaints_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_complaints_village` FOREIGN KEY (`village_id`) REFERENCES `villages` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_complaints_source` FOREIGN KEY (`water_source_id`) REFERENCES `water_sources` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. assignments
-- ----------------------------------------------------------------------------
CREATE TABLE `assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `assigned_by` INT UNSIGNED NOT NULL,
  `assignee_name` VARCHAR(120) NOT NULL,
  `assignee_role` VARCHAR(80) NOT NULL DEFAULT 'Field Technician',
  `assignee_phone` VARCHAR(25) DEFAULT NULL,
  `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expected_completion_date` DATE DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` ENUM('Active', 'Completed', 'Reassigned') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assignments_complaint` (`complaint_id`),
  KEY `idx_assignments_admin` (`assigned_by`),
  CONSTRAINT `fk_assignments_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_assignments_admin` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. complaint_updates
-- ----------------------------------------------------------------------------
CREATE TABLE `complaint_updates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `old_status` VARCHAR(40) DEFAULT NULL,
  `new_status` VARCHAR(40) NOT NULL,
  `remarks` TEXT DEFAULT NULL,
  `photo_path` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_updates_complaint` (`complaint_id`),
  KEY `idx_updates_user` (`updated_by`),
  CONSTRAINT `fk_updates_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_updates_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. water_quality_tests
-- ----------------------------------------------------------------------------
CREATE TABLE `water_quality_tests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `test_code` VARCHAR(32) NOT NULL,
  `water_source_id` INT UNSIGNED NOT NULL,
  `tester_id` INT UNSIGNED NOT NULL,
  `tester_name` VARCHAR(120) NOT NULL,
  `test_date` DATE NOT NULL,
  `testing_location` VARCHAR(200) NOT NULL,
  `ph_value` DECIMAL(4, 2) NOT NULL,
  `turbidity_ntu` DECIMAL(7, 2) NOT NULL,
  `tds_ppm` DECIMAL(8, 2) DEFAULT NULL,
  `residual_chlorine_mgl` DECIMAL(5, 2) DEFAULT NULL,
  `temperature_c` DECIMAL(5, 2) DEFAULT NULL,
  `coliform_observed` ENUM('Not Tested', 'Absent in Screening', 'Suspected / Present') NOT NULL DEFAULT 'Not Tested',
  `testing_method` VARCHAR(120) NOT NULL,
  `remarks` TEXT DEFAULT NULL,
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `review_status` ENUM('Submitted for Review', 'Reviewed by Admin', 'Follow-up Required') NOT NULL DEFAULT 'Submitted for Review',
  `admin_review_notes` TEXT DEFAULT NULL,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wq_test_code` (`test_code`),
  KEY `idx_wq_source` (`water_source_id`),
  KEY `idx_wq_tester` (`tester_id`),
  KEY `idx_wq_date` (`test_date`),
  KEY `idx_wq_review` (`review_status`),
  CONSTRAINT `fk_wq_source` FOREIGN KEY (`water_source_id`) REFERENCES `water_sources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_wq_tester` FOREIGN KEY (`tester_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_wq_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. notifications
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('complaint_submitted', 'status_updated', 'complaint_assigned', 'complaint_resolved', 'water_quality_report', 'system') NOT NULL DEFAULT 'system',
  `related_complaint_id` INT UNSIGNED DEFAULT NULL,
  `related_test_id` INT UNSIGNED DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`, `is_read`),
  KEY `idx_notifications_complaint` (`related_complaint_id`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notifications_complaint` FOREIGN KEY (`related_complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notifications_test` FOREIGN KEY (`related_test_id`) REFERENCES `water_quality_tests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DEMONSTRATION DATA (CLEARLY LABELED AS DEMO DATA)
-- Note: '__DEMO_INIT_HASH__' is automatically upgraded to a real bcrypt
--       password_hash('JalSathi@123', PASSWORD_BCRYPT) on first local login
--       or via setup.php.
-- ============================================================================

-- 3 Sample Villages (DEMO DATA)
INSERT INTO `villages` (`id`, `name`, `gram_panchayat`, `block_taluka`, `district`, `state`, `pincode`, `population_approx`, `latitude`, `longitude`, `is_demo`) VALUES
(1, 'Suryapur (Demo)', 'Suryapur GP', 'Haveli', 'Pune', 'Maharashtra', '412101', 2450, 18.5204300, 73.8567440, 1),
(2, 'Jalgaon Khurd (Demo)', 'Jalgaon Khurd GP', 'Baramati', 'Pune', 'Maharashtra', '413102', 1820, 18.1518000, 74.5768000, 1),
(3, 'Amritnagar (Demo)', 'Amritnagar GP', 'Sinnar', 'Nashik', 'Maharashtra', '422103', 3100, 19.8453000, 73.9985000, 1);

-- 1 Administrator, 1 Water Tester, 10 Sample Villagers (DEMO DATA)
INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `village_id`, `address`, `preferred_language`, `is_active`, `is_demo`) VALUES
(1, 'Rajesh Deshmukh [DEMO ADMIN]', 'admin@demo.jalsathi.local', '9000000101', '__DEMO_INIT_HASH__', 'admin', 1, 'Gram Panchayat Office, Suryapur (Demo)', 'en', 1, 1),
(2, 'Meera Kulkarni [DEMO TESTER]', 'tester@demo.jalsathi.local', '9000000102', '__DEMO_INIT_HASH__', 'tester', 1, 'Block Water Testing Lab, Suryapur (Demo)', 'en', 1, 1),
(3, 'Ramesh Patil [DEMO]', 'villager1@demo.jalsathi.local', '9000000001', '__DEMO_INIT_HASH__', 'villager', 1, 'Ward 1, Near Temple, Suryapur (Demo)', 'mr', 1, 1),
(4, 'Sunita Shinde [DEMO]', 'villager2@demo.jalsathi.local', '9000000002', '__DEMO_INIT_HASH__', 'villager', 1, 'Ward 2, Main Road, Suryapur (Demo)', 'en', 1, 1),
(5, 'Mahesh Pawar [DEMO]', 'villager3@demo.jalsathi.local', '9000000003', '__DEMO_INIT_HASH__', 'villager', 1, 'Ward 3, School Lane, Suryapur (Demo)', 'hi', 1, 1),
(6, 'Kavita Jadhav [DEMO]', 'villager4@demo.jalsathi.local', '9000000004', '__DEMO_INIT_HASH__', 'villager', 2, 'East Colony, Jalgaon Khurd (Demo)', 'mr', 1, 1),
(7, 'Suresh Kale [DEMO]', 'villager5@demo.jalsathi.local', '9000000005', '__DEMO_INIT_HASH__', 'villager', 2, 'Bazaar Chowk, Jalgaon Khurd (Demo)', 'en', 1, 1),
(8, 'Anita Bhosale [DEMO]', 'villager6@demo.jalsathi.local', '9000000006', '__DEMO_INIT_HASH__', 'villager', 2, 'West Hamlet, Jalgaon Khurd (Demo)', 'mr', 1, 1),
(9, 'Vikram More [DEMO]', 'villager7@demo.jalsathi.local', '9000000007', '__DEMO_INIT_HASH__', 'villager', 3, 'North Plot, Amritnagar (Demo)', 'hi', 1, 1),
(10, 'Pooja Gaikwad [DEMO]', 'villager8@demo.jalsathi.local', '9000000008', '__DEMO_INIT_HASH__', 'villager', 3, 'Canal Road, Amritnagar (Demo)', 'en', 1, 1),
(11, 'Nitin Chavan [DEMO]', 'villager9@demo.jalsathi.local', '9000000009', '__DEMO_INIT_HASH__', 'villager', 3, 'Primary Health Center Road, Amritnagar (Demo)', 'mr', 1, 1),
(12, 'Rekha Sawant [DEMO]', 'villager10@demo.jalsathi.local', '9000000010', '__DEMO_INIT_HASH__', 'villager', 1, 'Near Bus Stop, Suryapur (Demo)', 'hi', 1, 1);

-- 5 Sample Water Sources (DEMO DATA)
INSERT INTO `water_sources` (`id`, `source_code`, `name`, `source_type`, `village_id`, `district`, `landmark`, `latitude`, `longitude`, `operational_status`, `last_inspection_date`, `description`, `is_demo`, `created_by`) VALUES
(1, 'WS-DEMO-001', 'Suryapur School Handpump [DEMO]', 'Handpump', 1, 'Pune', 'Outside ZP Primary School', 18.5221000, 73.8582000, 'Working', '2026-11-10', 'DEMO DATA: India Mark II handpump serving school and Ward 1.', 1, 1),
(2, 'WS-DEMO-002', 'Suryapur Overhead Community Tank [DEMO]', 'Community Water Tank', 1, 'Pune', 'Gram Panchayat Square', 18.5194000, 73.8551000, 'Under Maintenance', '2026-11-18', 'DEMO DATA: 50,000L elevated storage reservoir under valve inspection.', 1, 1),
(3, 'WS-DEMO-003', 'Jalgaon Khurd Main Borewell [DEMO]', 'Borewell', 2, 'Pune', 'Near Dairy Cooperative', 18.1530000, 74.5780000, 'Working', '2026-11-14', 'DEMO DATA: Solar-powered community borewell feeding public standposts.', 1, 1),
(4, 'WS-DEMO-004', 'Jalgaon East Public Tap Stand [DEMO]', 'Public Tap', 2, 'Pune', 'East Colony Crossroad', 18.1502000, 74.5750000, 'Not Working', '2026-11-19', 'DEMO DATA: 4-tap public standpost currently awaiting main pipeline repair.', 1, 1),
(5, 'WS-DEMO-005', 'Amritnagar Community Open Well [DEMO]', 'Well', 3, 'Nashik', 'Beside Old Banyan Tree', 19.8465000, 73.9970000, 'Working', '2026-11-12', 'DEMO DATA: Covered stone-lined community well with pulley and chlorination schedule.', 1, 1);

-- 10 Sample Complaints (DEMO DATA)
INSERT INTO `complaints` (`id`, `complaint_code`, `user_id`, `village_id`, `water_source_id`, `title`, `category`, `description`, `village_name`, `district`, `state`, `location_details`, `latitude`, `longitude`, `contact_details`, `submission_date`, `priority`, `status`, `rejection_reason`, `resolution_remarks`, `resolved_at`, `is_demo`) VALUES
(1, 'JS-2026-100001', 3, 1, 1, 'Handpump handle loose near primary school [DEMO]', 'Broken Handpump', 'DEMO DATA: Handpump lever pin is worn out causing heavy effort and low water output.', 'Suryapur (Demo)', 'Pune', 'Maharashtra', 'Outside ZP Primary School, Ward 1', 18.5221000, 73.8582000, '9000000001', '2026-10-15', 'High', 'RESOLVED', NULL, 'Replaced connecting rod bolt and cylinder washer. Tested flow.', '2026-10-18 11:30:00', 1),
(2, 'JS-2026-100002', 4, 1, 2, 'Morning supply delayed in Ward 2 [DEMO]', 'No Water Supply', 'DEMO DATA: Morning tap supply has been irregular for 3 days due to tank outlet valve issue.', 'Suryapur (Demo)', 'Pune', 'Maharashtra', 'Ward 2 Main Road', 18.5194000, 73.8551000, '9000000002', '2026-11-18', 'High', 'IN PROGRESS', NULL, 'Technician replacing corroded gate valve at overhead tank.', NULL, 1),
(3, 'JS-2026-100003', 5, 1, NULL, 'Pipeline joint leaking near bus stand [DEMO]', 'Water Leakage', 'DEMO DATA: Continuous clean water leakage from underground PVC joint creating mud on road.', 'Suryapur (Demo)', 'Pune', 'Maharashtra', 'Near Suryapur Bus Stop', 18.5210000, 73.8540000, '9000000003', '2026-11-20', 'Medium', 'ASSIGNED', NULL, NULL, NULL, 1),
(4, 'JS-2026-100004', 6, 2, 4, 'No water at East Colony public tap [DEMO]', 'No Water Supply', 'DEMO DATA: All 4 taps at the public standpost have had zero pressure since Tuesday.', 'Jalgaon Khurd (Demo)', 'Pune', 'Maharashtra', 'East Colony Crossroad', 18.1502000, 74.5750000, '9000000004', '2026-11-22', 'Critical', 'UNDER REVIEW', NULL, NULL, NULL, 1),
(5, 'JS-2026-100005', 7, 2, 3, 'Slightly cloudy water after heavy rain [DEMO]', 'Dirty or Contaminated Water', 'DEMO DATA: Turbidity noticed at borewell standpost following overnight storm runoff.', 'Jalgaon Khurd (Demo)', 'Pune', 'Maharashtra', 'Near Dairy Cooperative', 18.1530000, 74.5780000, '9000000005', '2026-11-24', 'High', 'ASSIGNED', NULL, NULL, NULL, 1),
(6, 'JS-2026-100006', 8, 2, NULL, 'Broken distribution pipe at West Hamlet [DEMO]', 'Damaged Pipeline', 'DEMO DATA: Tractor wheel cracked exposed 2-inch HDPE pipe crossing farm track.', 'Jalgaon Khurd (Demo)', 'Pune', 'Maharashtra', 'West Hamlet Entrance', 18.1495000, 74.5720000, '9000000006', '2026-11-26', 'High', 'PENDING', NULL, NULL, NULL, 1),
(7, 'JS-2026-100007', 9, 3, 5, 'Well parapet wall crack needs repair [DEMO]', 'Other Water-Related Issues', 'DEMO DATA: Small crack on drainage apron around the community well allowing puddle formation.', 'Amritnagar (Demo)', 'Nashik', 'Maharashtra', 'Beside Old Banyan Tree', 19.8465000, 73.9970000, '9000000007', '2026-11-12', 'Medium', 'RESOLVED', NULL, 'Cement apron sealed and soak pit cleared by panchayat crew.', '2026-11-16 14:15:00', 1),
(8, 'JS-2026-100008', 10, 3, NULL, 'Overhead tank lid missing lock [DEMO]', 'Water Tank Problems', 'DEMO DATA: Inspection hatch cover latch on secondary storage tank is broken.', 'Amritnagar (Demo)', 'Nashik', 'Maharashtra', 'Canal Road Tank', 19.8441000, 73.9995000, '9000000008', '2026-11-27', 'Medium', 'PENDING', NULL, NULL, NULL, 1),
(9, 'JS-2026-100009', 11, 3, NULL, 'Duplicate report for Canal Road tank [DEMO]', 'Water Tank Problems', 'DEMO DATA: Submitted for same tank latch already logged under JS-2026-100008.', 'Amritnagar (Demo)', 'Nashik', 'Maharashtra', 'Canal Road Tank', 19.8441000, 73.9995000, '9000000009', '2026-11-28', 'Low', 'REJECTED', 'Duplicate of existing active complaint JS-2026-100008; tracked under primary ticket.', NULL, NULL, 1),
(10, 'JS-2026-100010', 12, 1, 1, 'Drainage stagnation near school handpump [DEMO]', 'Other Water-Related Issues', 'DEMO DATA: Wastewater drain next to handpump platform needs desilting.', 'Suryapur (Demo)', 'Pune', 'Maharashtra', 'Outside ZP Primary School', 18.5221000, 73.8582000, '9000000010', '2026-11-29', 'Low', 'UNDER REVIEW', NULL, NULL, NULL, 1);

-- Assignments for demo complaints
INSERT INTO `assignments` (`complaint_id`, `assigned_by`, `assignee_name`, `assignee_role`, `assignee_phone`, `expected_completion_date`, `notes`, `status`) VALUES
(1, 1, 'Prakash More (Demo Tech)', 'Handpump Mechanic', '9000000201', '2026-10-18', 'DEMO DATA: Replaced rod assembly.', 'Completed'),
(2, 1, 'Ganesh Shinde (Demo Tech)', 'Pipeline & Valve Operator', '9000000202', '2026-12-03', 'DEMO DATA: Valve replacement underway.', 'Active'),
(3, 1, 'Ganesh Shinde (Demo Tech)', 'Pipeline & Valve Operator', '9000000202', '2026-12-04', 'DEMO DATA: Inspect PVC joint and clamp.', 'Active'),
(5, 1, 'Meera Kulkarni [DEMO TESTER]', 'Water Quality Tester', '9000000102', '2026-12-02', 'DEMO DATA: Collect field sample for turbidity and chlorine screening.', 'Active'),
(7, 1, 'Suresh Nikam (Demo Mason)', 'Civil Maintenance', '9000000203', '2026-11-16', 'DEMO DATA: Platform apron repair completed.', 'Completed');

-- Complaint Timeline Updates (DEMO DATA)
INSERT INTO `complaint_updates` (`complaint_id`, `updated_by`, `old_status`, `new_status`, `remarks`) VALUES
(1, 3, NULL, 'PENDING', 'DEMO DATA: Complaint registered by villager.'),
(1, 1, 'PENDING', 'UNDER REVIEW', 'DEMO DATA: Verified location with school committee.'),
(1, 1, 'UNDER REVIEW', 'ASSIGNED', 'DEMO DATA: Assigned to Prakash More (Handpump Mechanic).'),
(1, 1, 'ASSIGNED', 'RESOLVED', 'DEMO DATA: Replaced connecting rod bolt and cylinder washer. Tested flow.'),
(2, 4, NULL, 'PENDING', 'DEMO DATA: Complaint registered by villager.'),
(2, 1, 'PENDING', 'ASSIGNED', 'DEMO DATA: Assigned to Ganesh Shinde.'),
(2, 1, 'ASSIGNED', 'IN PROGRESS', 'DEMO DATA: Technician isolating main valve for repair.'),
(3, 5, NULL, 'PENDING', 'DEMO DATA: Complaint registered by villager.'),
(3, 1, 'PENDING', 'ASSIGNED', 'DEMO DATA: Assigned to pipeline maintenance team.'),
(4, 6, NULL, 'PENDING', 'DEMO DATA: Complaint registered by villager.'),
(4, 1, 'PENDING', 'UNDER REVIEW', 'DEMO DATA: Assessing feeder line pressure drop.'),
(9, 11, NULL, 'PENDING', 'DEMO DATA: Complaint registered by villager.'),
(9, 1, 'PENDING', 'REJECTED', 'DEMO DATA: Duplicate of existing active complaint JS-2026-100008.');

-- 5 Sample Water Quality Records (DEMO DATA)
INSERT INTO `water_quality_tests` (`test_code`, `water_source_id`, `tester_id`, `tester_name`, `test_date`, `testing_location`, `ph_value`, `turbidity_ntu`, `tds_ppm`, `residual_chlorine_mgl`, `temperature_c`, `coliform_observed`, `testing_method`, `remarks`, `review_status`, `admin_review_notes`, `reviewed_by`, `reviewed_at`, `is_demo`) VALUES
('WQ-DEMO-001', 1, 2, 'Meera Kulkarni [DEMO TESTER]', '2026-10-20', 'Suryapur School Handpump Outlet', 7.20, 1.40, 310.00, 0.20, 26.50, 'Absent in Screening', 'Field Test Kit (FTK) + Digital pH Meter', 'DEMO DATA: Indicative field screening values within typical baseline; periodic lab verification recommended.', 'Reviewed by Admin', 'Logged in monthly GP register.', 1, '2026-10-21 10:00:00', 1),
('WQ-DEMO-002', 1, 2, 'Meera Kulkarni [DEMO TESTER]', '2026-11-15', 'Suryapur School Handpump Outlet', 7.35, 1.80, 325.00, 0.25, 25.00, 'Absent in Screening', 'Field Test Kit (FTK) + Nephelometer', 'DEMO DATA: Post-repair routine screening conducted.', 'Reviewed by Admin', 'Recorded for November audit.', 1, '2026-11-16 09:30:00', 1),
('WQ-DEMO-003', 3, 2, 'Meera Kulkarni [DEMO TESTER]', '2026-11-18', 'Jalgaon Khurd Borewell Standpost', 7.60, 3.20, 480.00, 0.15, 27.10, 'Not Tested', 'Portable Digital Kit', 'DEMO DATA: Moderate TDS observed; recommend laboratory mineral & microbial check.', 'Reviewed by Admin', 'Scheduled sample dispatch to sub-district lab.', 1, '2026-11-19 15:00:00', 1),
('WQ-DEMO-004', 3, 2, 'Meera Kulkarni [DEMO TESTER]', '2026-11-25', 'Jalgaon Khurd Borewell Standpost', 7.45, 6.80, 510.00, 0.10, 25.80, 'Suspected / Present', 'Field Test Kit (H2S Strip + Turbidity Tube)', 'DEMO DATA: Elevated turbidity after rain and positive H2S screening. Advised boiling/alternative source pending official lab test.', 'Follow-up Required', 'Triggered chlorination check and lab sample dispatch.', 1, '2026-11-26 11:00:00', 1),
('WQ-DEMO-005', 5, 2, 'Meera Kulkarni [DEMO TESTER]', '2026-11-28', 'Amritnagar Community Well', 7.10, 2.10, 290.00, 0.30, 24.40, 'Absent in Screening', 'Field Test Kit (FTK)', 'DEMO DATA: Routine post-apron-repair screening submitted for administrator review.', 'Submitted for Review', NULL, NULL, NULL, 1);

-- Sample In-App Notifications (DEMO DATA)
INSERT INTO `notifications` (`user_id`, `title`, `message`, `type`, `related_complaint_id`, `related_test_id`, `is_read`) VALUES
(3, 'Complaint Resolved: JS-2026-100001', 'DEMO DATA: Your complaint regarding Suryapur School Handpump has been marked RESOLVED.', 'complaint_resolved', 1, NULL, 0),
(4, 'Status Updated: JS-2026-100002', 'DEMO DATA: Repair work is now IN PROGRESS on the overhead tank valve.', 'status_updated', 2, NULL, 0),
(5, 'Complaint Assigned: JS-2026-100003', 'DEMO DATA: Your leakage report has been assigned to the pipeline maintenance team.', 'complaint_assigned', 3, NULL, 0),
(7, 'New Water Quality Screening: WS-DEMO-003', 'DEMO DATA: Field screening record WQ-DEMO-004 has been logged for Jalgaon Khurd Borewell.', 'water_quality_report', NULL, 4, 0),
(1, 'New Water Quality Report Pending Review', 'DEMO DATA: Tester Meera Kulkarni submitted WQ-DEMO-005 for administrator review.', 'water_quality_report', NULL, 5, 0);
