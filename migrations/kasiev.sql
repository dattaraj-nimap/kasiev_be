-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 18, 2026 at 07:00 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.4.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kasiev`
--

-- --------------------------------------------------------

--
-- Table structure for table `agencies`
--

CREATE TABLE `agencies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `region_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `business_id` varchar(255) DEFAULT NULL,
  `tax_id` varchar(255) DEFAULT NULL,
  `license_number` varchar(255) DEFAULT NULL,
  `contact_name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `onboarding_date` date DEFAULT NULL,
  `risk_level` varchar(20) DEFAULT NULL,
  `rating` decimal(3,2) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `business_type` varchar(40) DEFAULT NULL,
  `registration_authority` varchar(120) DEFAULT NULL,
  `permit_reference` varchar(120) DEFAULT NULL,
  `permit_expiry` date DEFAULT NULL,
  `district` varchar(120) DEFAULT NULL,
  `ward` varchar(120) DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `agencies`
--

INSERT INTO `agencies` (`id`, `organisation_id`, `region_id`, `name`, `business_id`, `tax_id`, `license_number`, `contact_name`, `email`, `phone`, `address`, `onboarding_date`, `risk_level`, `rating`, `status`, `notes`, `created_at`, `updated_at`, `business_type`, `registration_authority`, `permit_reference`, `permit_expiry`, `district`, `ward`, `attachment_path`, `attachment_name`) VALUES
(1, 1, 3, 'Arusha Green Rides Ltd', 'BRELA-2025-204871', 'TIN-205-771-336', 'LIC-ARU-0212', 'Neema Kimaro', 'agent2@gmail.com', '+255754222005', 'Njiro Road, Sekei, Arusha', '2026-12-16', 'Medium', 3.00, 'active', 'Cargo e-trike agency for Arusha deliveries.', '2026-12-16 00:54:54', '2026-12-16 00:54:54', 'Partnership', 'BRELA', 'PERMIT-ARU-2026-0034', '2027-11-30', 'Arusha City', 'Sekei', NULL, NULL),
(2, 1, 1, 'Malimwendo Transport Agency', 'BRELA-2024-118452', 'TIN-112-348-905', 'LIC-DSM-0451', 'Juma Mwakyusa', 'agent@gmail.com', '+255712345001', 'Plot 24, Uhuru Street, Kariakoo, Dar es Salaam', '2026-12-16', 'Low', 4.00, 'active', 'Pilot agency for the Dar es Salaam e-trike fleet.', '2026-12-16 00:55:09', '2026-12-16 00:55:09', 'Company', 'BRELA', 'PERMIT-DSM-2026-0087', '2027-12-31', 'Ilala', 'Ward Kariakoo', 'agent-applications/c3cJ7kH9j9xNaIkRQw8f3neNfkQii4iXbeCKpubp.pdf', 'clinical-report-2.pdf');

-- --------------------------------------------------------

--
-- Table structure for table `agent_contracts`
--

CREATE TABLE `agent_contracts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `application_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewed_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date` date NOT NULL,
  `due_date` date NOT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audit` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED DEFAULT NULL,
  `applicant_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `submitted_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `applicant_password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `review_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `enrollment_token_hash` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `enrollment_expires_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`id`, `organisation_id`, `agency_id`, `applicant_user_id`, `submitted_by_user_id`, `type`, `status`, `details`, `applicant_password_hash`, `review_note`, `reviewed_by_user_id`, `reviewed_at`, `submitted_at`, `created_at`, `updated_at`, `enrollment_token_hash`, `enrollment_expires_at`) VALUES
(1, 1, 2, 3, NULL, 'agent', 'approved', '{\"name\":\"Malimwendo Transport Agency\",\"region_id\":\"1\",\"contact\":\"+255712345001\",\"email\":\"agent@gmail.com\",\"address\":\"Plot 24, Uhuru Street, Kariakoo, Dar es Salaam\",\"license\":\"LIC-DSM-0451\",\"business_type\":\"Company\",\"registration_authority\":\"BRELA\",\"permit_reference\":\"PERMIT-DSM-2026-0087\",\"permit_expiry\":\"2027-12-31\",\"district\":\"Ilala\",\"ward\":\"Ward Kariakoo\",\"region\":\"Dar es Salaam\",\"business_id\":\"BRELA-2024-118452\",\"tax_id\":\"TIN-112-348-905\",\"contact_name\":\"Juma Mwakyusa\",\"onboarding_date\":\"2026-12-16\",\"risk_level\":\"Low\",\"rating\":\"4\",\"notes\":\"Pilot agency for the Dar es Salaam e-trike fleet.\",\"attachment_path\":\"agent-applications\\/c3cJ7kH9j9xNaIkRQw8f3neNfkQii4iXbeCKpubp.pdf\",\"attachment_name\":\"clinical-report-2.pdf\"}', NULL, NULL, 1, '2026-12-16 00:55:09', '2026-12-16 00:45:09', '2026-12-16 00:45:09', '2026-12-16 00:55:09', NULL, NULL),
(2, 1, 1, 2, NULL, 'agent', 'approved', '{\"name\":\"Arusha Green Rides Ltd\",\"region_id\":\"3\",\"contact\":\"+255754222005\",\"email\":\"agent2@gmail.com\",\"address\":\"Njiro Road, Sekei, Arusha\",\"license\":\"LIC-ARU-0212\",\"business_type\":\"Partnership\",\"registration_authority\":\"BRELA\",\"permit_reference\":\"PERMIT-ARU-2026-0034\",\"permit_expiry\":\"2027-11-30\",\"district\":\"Arusha City\",\"ward\":\"Sekei\",\"region\":\"Arusha\",\"business_id\":\"BRELA-2025-204871\",\"tax_id\":\"TIN-205-771-336\",\"contact_name\":\"Neema Kimaro\",\"onboarding_date\":\"2026-12-16\",\"risk_level\":\"Medium\",\"rating\":\"3\",\"notes\":\"Cargo e-trike agency for Arusha deliveries.\"}', NULL, NULL, 1, '2026-12-16 00:54:54', '2026-12-16 00:53:56', '2026-12-16 00:53:56', '2026-12-16 00:54:54', NULL, NULL),
(4, 1, 2, 4, 3, 'driver', 'approved', '{\"name\":\"Dattaraj\",\"email\":\"dattaraj@nimapinfotech.com\",\"contact\":\"+255712345678\",\"region_id\":\"3\",\"address\":\"dsfsdf\",\"date_of_birth\":\"2026-12-16\",\"gender\":\"male\",\"identityType\":\"National ID\",\"license_number\":\"LIEN534\",\"licenceClass\":\"Gdsfsdf\",\"license_expires_at\":\"2026-12-16\",\"verification\":\"Pending\",\"operatingUse\":\"Commercial passenger hire\",\"operatorPermit\":\"asdasd\",\"permitExpiry\":\"2026-12-07\",\"district\":\"Arusha City\",\"emergency_contact_name\":\"45342323\",\"emergency_contact_phone\":\"sdfsdf\",\"driving_since\":\"2026-12-07\",\"risk\":\"Low\",\"notes\":\"asdasd\",\"identity_type\":\"National ID\",\"licence_class\":\"Gdsfsdf\",\"operating_use\":\"Commercial passenger hire\",\"operator_permit\":\"asdasd\",\"permit_expiry\":\"2026-12-07\",\"risk_level\":\"Low\",\"verification_status\":\"pending\",\"attachment_path\":\"driver-licenses\\/HqKHI5jLAnnXaXfxpU0mwB6FarvQZExw5aag9vrq.jpg\",\"attachment_name\":\"file_example_JPG_100kB.jpg\"}', NULL, NULL, 3, '2026-12-16 07:21:00', '2026-12-16 07:08:56', '2026-12-16 07:08:56', '2026-12-16 07:22:37', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `arrears_records`
--

CREATE TABLE `arrears_records` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `driver_id` bigint(20) UNSIGNED NOT NULL,
  `lease_id` bigint(20) UNSIGNED NOT NULL,
  `created_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `due_date` date NOT NULL,
  `contact` varchar(30) NOT NULL,
  `reason` varchar(150) DEFAULT NULL,
  `reminder` varchar(150) DEFAULT NULL,
  `priority` varchar(30) NOT NULL DEFAULT 'Medium',
  `next_contact` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_events`
--

CREATE TABLE `audit_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `agency_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `event` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint(20) UNSIGNED DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_events`
--

INSERT INTO `audit_events` (`id`, `organisation_id`, `agency_id`, `actor_id`, `event`, `subject_type`, `subject_id`, `metadata`, `ip_address`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, NULL, 'agent_application.submitted', 'App\\Models\\Application', 1, '[]', '::1', '2026-12-16 00:45:09', '2026-12-16 00:45:09'),
(2, 1, NULL, NULL, 'agent_application.submitted', 'App\\Models\\Application', 2, '[]', '::1', '2026-12-16 00:53:56', '2026-12-16 00:53:56'),
(3, 1, 1, 1, 'agent_application.approved', 'App\\Models\\Application', 2, '{\"agency_id\":1,\"agency_admin_user_id\":2}', '::1', '2026-12-16 00:54:54', '2026-12-16 00:54:54'),
(4, 1, 2, 1, 'agent_application.approved', 'App\\Models\\Application', 1, '{\"agency_id\":2,\"agency_admin_user_id\":3}', '::1', '2026-12-16 00:55:09', '2026-12-16 00:55:09'),
(5, 1, NULL, 1, 'vehicle.inventory_created', 'App\\Models\\Vehicle', 1, '{\"status\":\"available\"}', '::1', '2026-12-16 00:59:08', '2026-12-16 00:59:08'),
(6, 1, NULL, 1, 'vehicle.inventory_created', 'App\\Models\\Vehicle', 2, '{\"status\":\"available\"}', '::1', '2026-12-16 01:01:11', '2026-12-16 01:01:11'),
(7, 1, 2, 1, 'vehicle_quotation.created', 'App\\Models\\VehicleQuotation', 1, '{\"vehicle_count\":1}', '::1', '2026-12-16 01:07:32', '2026-12-16 01:07:32'),
(8, 1, 1, 1, 'vehicle_quotation.created', 'App\\Models\\VehicleQuotation', 2, '{\"vehicle_count\":1}', '::1', '2026-12-16 01:09:28', '2026-12-16 01:09:28'),
(9, 1, 2, 1, 'vehicle_quotation.sent', 'App\\Models\\VehicleQuotation', 1, '{\"vehicle_count\":1}', '::1', '2026-12-16 01:10:47', '2026-12-16 01:10:47'),
(10, 1, 2, 3, 'vehicle_quotation.approved_and_transferred', 'App\\Models\\VehicleQuotation', 1, '{\"sales_order_id\":1,\"vehicle_ids\":[1]}', '::1', '2026-12-16 01:11:01', '2026-12-16 01:11:01'),
(11, 1, 1, 1, 'vehicle_quotation.sent', 'App\\Models\\VehicleQuotation', 2, '{\"vehicle_count\":1}', '::1', '2026-12-16 01:55:56', '2026-12-16 01:55:56'),
(12, 1, 1, 2, 'vehicle_quotation.approved_and_transferred', 'App\\Models\\VehicleQuotation', 2, '{\"sales_order_id\":2,\"vehicle_ids\":[2]}', '::1', '2026-12-16 01:56:40', '2026-12-16 01:56:40'),
(13, 1, 2, 3, 'driver.application_approved', 'App\\Models\\Application', 3, '[]', '::1', '2026-12-16 06:55:45', '2026-12-16 06:55:45'),
(14, 1, 2, 3, 'driver.application_approved', 'App\\Models\\Application', 4, '[]', '127.0.0.1', '2026-12-16 07:09:23', '2026-12-16 07:09:23'),
(15, 1, 2, 3, 'driver.application_approved', 'App\\Models\\Application', 4, '[]', '127.0.0.1', '2026-12-16 07:10:32', '2026-12-16 07:10:32'),
(16, 1, 2, 3, 'driver.application_approved', 'App\\Models\\Application', 4, '[]', '127.0.0.1', '2026-12-16 07:21:00', '2026-12-16 07:21:00'),
(17, 1, 2, NULL, 'driver.enrolled', 'App\\Models\\Application', 4, '{\"driver_id\":1}', '127.0.0.1', '2026-12-16 07:22:37', '2026-12-16 07:22:37');

-- --------------------------------------------------------

--
-- Table structure for table `auth_sessions`
--

CREATE TABLE `auth_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `last_activity_at` timestamp NOT NULL,
  `expires_at` timestamp NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('kasiev-cache-424f74a6a7ed4d4ed4761507ebcd209a6ef0937b', 'i:1;', 1797489668),
('kasiev-cache-424f74a6a7ed4d4ed4761507ebcd209a6ef0937b:timer', 'i:1797489668;', 1797489668),
('kasiev-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1797568531),
('kasiev-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1797568531;', 1797568531),
('kasiev-cache-boost:mcp:database-schema:mysql::1:0:0:0', 'a:2:{s:6:\"engine\";s:5:\"mysql\";s:6:\"tables\";a:45:{s:8:\"agencies\";a:26:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"region_id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(255)\";s:11:\"business_id\";s:12:\"varchar(255)\";s:6:\"tax_id\";s:12:\"varchar(255)\";s:14:\"license_number\";s:12:\"varchar(255)\";s:12:\"contact_name\";s:12:\"varchar(255)\";s:5:\"email\";s:12:\"varchar(255)\";s:5:\"phone\";s:11:\"varchar(30)\";s:7:\"address\";s:4:\"text\";s:15:\"onboarding_date\";s:4:\"date\";s:10:\"risk_level\";s:11:\"varchar(20)\";s:6:\"rating\";s:12:\"decimal(3,2)\";s:6:\"status\";s:11:\"varchar(20)\";s:5:\"notes\";s:4:\"text\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";s:13:\"business_type\";s:11:\"varchar(40)\";s:22:\"registration_authority\";s:12:\"varchar(120)\";s:16:\"permit_reference\";s:12:\"varchar(120)\";s:13:\"permit_expiry\";s:4:\"date\";s:8:\"district\";s:12:\"varchar(120)\";s:4:\"ward\";s:12:\"varchar(120)\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";}s:15:\"agent_contracts\";a:19:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:14:\"application_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:18:\"created_by_user_id\";s:19:\"bigint(20) unsigned\";s:19:\"reviewed_by_user_id\";s:19:\"bigint(20) unsigned\";s:4:\"code\";s:11:\"varchar(30)\";s:4:\"name\";s:12:\"varchar(150)\";s:7:\"version\";s:12:\"varchar(150)\";s:4:\"date\";s:4:\"date\";s:8:\"due_date\";s:4:\"date\";s:6:\"status\";s:11:\"varchar(30)\";s:5:\"notes\";s:4:\"text\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";s:5:\"audit\";s:8:\"longtext\";s:11:\"reviewed_at\";s:9:\"timestamp\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:12:\"applications\";a:17:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:17:\"applicant_user_id\";s:19:\"bigint(20) unsigned\";s:20:\"submitted_by_user_id\";s:19:\"bigint(20) unsigned\";s:4:\"type\";s:11:\"varchar(20)\";s:6:\"status\";s:11:\"varchar(20)\";s:7:\"details\";s:8:\"longtext\";s:23:\"applicant_password_hash\";s:12:\"varchar(255)\";s:11:\"review_note\";s:4:\"text\";s:19:\"reviewed_by_user_id\";s:19:\"bigint(20) unsigned\";s:11:\"reviewed_at\";s:9:\"timestamp\";s:12:\"submitted_at\";s:9:\"timestamp\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";s:21:\"enrollment_token_hash\";s:11:\"varchar(64)\";s:21:\"enrollment_expires_at\";s:9:\"timestamp\";}s:15:\"arrears_records\";a:20:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:9:\"driver_id\";s:19:\"bigint(20) unsigned\";s:8:\"lease_id\";s:19:\"bigint(20) unsigned\";s:18:\"created_by_user_id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(150)\";s:6:\"amount\";s:13:\"decimal(14,2)\";s:8:\"due_date\";s:4:\"date\";s:7:\"contact\";s:11:\"varchar(30)\";s:6:\"reason\";s:12:\"varchar(150)\";s:8:\"reminder\";s:12:\"varchar(150)\";s:8:\"priority\";s:11:\"varchar(30)\";s:12:\"next_contact\";s:4:\"date\";s:5:\"notes\";s:4:\"text\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";s:6:\"status\";s:11:\"varchar(30)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:12:\"audit_events\";a:11:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:8:\"actor_id\";s:19:\"bigint(20) unsigned\";s:5:\"event\";s:12:\"varchar(255)\";s:12:\"subject_type\";s:12:\"varchar(255)\";s:10:\"subject_id\";s:19:\"bigint(20) unsigned\";s:8:\"metadata\";s:8:\"longtext\";s:10:\"ip_address\";s:11:\"varchar(45)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:13:\"auth_sessions\";a:9:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:7:\"user_id\";s:19:\"bigint(20) unsigned\";s:10:\"token_hash\";s:11:\"varchar(64)\";s:16:\"last_activity_at\";s:9:\"timestamp\";s:10:\"expires_at\";s:9:\"timestamp\";s:10:\"ip_address\";s:11:\"varchar(45)\";s:10:\"user_agent\";s:4:\"text\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:5:\"cache\";a:3:{s:3:\"key\";s:12:\"varchar(255)\";s:5:\"value\";s:10:\"mediumtext\";s:10:\"expiration\";s:10:\"bigint(20)\";}s:11:\"cache_locks\";a:3:{s:3:\"key\";s:12:\"varchar(255)\";s:5:\"owner\";s:12:\"varchar(255)\";s:10:\"expiration\";s:10:\"bigint(20)\";}s:17:\"clearance_records\";a:22:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:8:\"lease_id\";s:19:\"bigint(20) unsigned\";s:10:\"vehicle_id\";s:19:\"bigint(20) unsigned\";s:9:\"driver_id\";s:19:\"bigint(20) unsigned\";s:18:\"created_by_user_id\";s:19:\"bigint(20) unsigned\";s:4:\"code\";s:11:\"varchar(30)\";s:4:\"name\";s:12:\"varchar(150)\";s:4:\"date\";s:4:\"date\";s:13:\"transfer_date\";s:4:\"date\";s:6:\"amount\";s:13:\"decimal(14,2)\";s:9:\"authority\";s:12:\"varchar(150)\";s:11:\"certificate\";s:12:\"varchar(150)\";s:9:\"checklist\";s:12:\"varchar(150)\";s:6:\"status\";s:11:\"varchar(30)\";s:5:\"notes\";s:4:\"text\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";s:5:\"audit\";s:8:\"longtext\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:9:\"districts\";a:5:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(150)\";s:6:\"active\";s:10:\"tinyint(1)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:7:\"drivers\";a:29:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:7:\"user_id\";s:19:\"bigint(20) unsigned\";s:9:\"region_id\";s:19:\"bigint(20) unsigned\";s:13:\"driver_number\";s:12:\"varchar(255)\";s:13:\"date_of_birth\";s:4:\"date\";s:6:\"gender\";s:11:\"varchar(30)\";s:22:\"emergency_contact_name\";s:12:\"varchar(255)\";s:23:\"emergency_contact_phone\";s:11:\"varchar(30)\";s:13:\"driving_since\";s:4:\"date\";s:14:\"license_number\";s:12:\"varchar(255)\";s:18:\"license_expires_at\";s:4:\"date\";s:19:\"verification_status\";s:11:\"varchar(20)\";s:10:\"risk_level\";s:11:\"varchar(20)\";s:5:\"notes\";s:4:\"text\";s:6:\"status\";s:11:\"varchar(20)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";s:7:\"address\";s:4:\"text\";s:21:\"license_document_path\";s:12:\"varchar(255)\";s:21:\"license_document_name\";s:12:\"varchar(255)\";s:13:\"identity_type\";s:11:\"varchar(40)\";s:13:\"licence_class\";s:12:\"varchar(100)\";s:13:\"operating_use\";s:11:\"varchar(80)\";s:15:\"operator_permit\";s:12:\"varchar(100)\";s:13:\"permit_expiry\";s:4:\"date\";s:8:\"district\";s:12:\"varchar(100)\";s:4:\"ward\";s:12:\"varchar(100)\";}s:23:\"driver_support_requests\";a:14:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:9:\"driver_id\";s:19:\"bigint(20) unsigned\";s:7:\"user_id\";s:19:\"bigint(20) unsigned\";s:4:\"type\";s:11:\"varchar(20)\";s:5:\"topic\";s:11:\"varchar(40)\";s:7:\"message\";s:4:\"text\";s:11:\"incident_at\";s:9:\"timestamp\";s:8:\"location\";s:12:\"varchar(180)\";s:10:\"photo_path\";s:12:\"varchar(255)\";s:6:\"status\";s:11:\"varchar(20)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:11:\"failed_jobs\";a:7:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:4:\"uuid\";s:12:\"varchar(255)\";s:10:\"connection\";s:12:\"varchar(255)\";s:5:\"queue\";s:12:\"varchar(255)\";s:7:\"payload\";s:8:\"longtext\";s:9:\"exception\";s:8:\"longtext\";s:9:\"failed_at\";s:9:\"timestamp\";}s:16:\"handover_records\";a:26:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:8:\"lease_id\";s:19:\"bigint(20) unsigned\";s:10:\"vehicle_id\";s:19:\"bigint(20) unsigned\";s:9:\"driver_id\";s:19:\"bigint(20) unsigned\";s:18:\"created_by_user_id\";s:19:\"bigint(20) unsigned\";s:4:\"code\";s:11:\"varchar(30)\";s:4:\"name\";s:12:\"varchar(150)\";s:4:\"date\";s:4:\"date\";s:4:\"site\";s:12:\"varchar(150)\";s:8:\"receiver\";s:12:\"varchar(150)\";s:9:\"condition\";s:11:\"varchar(40)\";s:8:\"odometer\";s:16:\"int(10) unsigned\";s:7:\"battery\";s:19:\"tinyint(3) unsigned\";s:4:\"keys\";s:19:\"tinyint(3) unsigned\";s:7:\"charger\";s:12:\"varchar(150)\";s:9:\"checklist\";s:12:\"varchar(150)\";s:5:\"notes\";s:4:\"text\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";s:7:\"gallery\";s:8:\"longtext\";s:5:\"audit\";s:8:\"longtext\";s:6:\"status\";s:11:\"varchar(30)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:12:\"installments\";a:13:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:8:\"lease_id\";s:19:\"bigint(20) unsigned\";s:18:\"installment_number\";s:20:\"smallint(5) unsigned\";s:8:\"due_date\";s:4:\"date\";s:6:\"amount\";s:13:\"decimal(12,2)\";s:6:\"status\";s:11:\"varchar(20)\";s:7:\"paid_at\";s:9:\"timestamp\";s:16:\"reminder_sent_at\";s:9:\"timestamp\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";s:4:\"name\";s:12:\"varchar(150)\";s:13:\"expected_date\";s:4:\"date\";s:5:\"notes\";s:4:\"text\";}s:8:\"invoices\";a:23:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:22:\"vehicle_sales_order_id\";s:19:\"bigint(20) unsigned\";s:18:\"created_by_user_id\";s:19:\"bigint(20) unsigned\";s:14:\"invoice_number\";s:11:\"varchar(80)\";s:4:\"name\";s:12:\"varchar(150)\";s:6:\"method\";s:11:\"varchar(40)\";s:12:\"invoice_date\";s:4:\"date\";s:8:\"due_date\";s:4:\"date\";s:8:\"currency\";s:10:\"varchar(3)\";s:8:\"subtotal\";s:13:\"decimal(14,2)\";s:15:\"discount_amount\";s:13:\"decimal(14,2)\";s:8:\"tax_rate\";s:12:\"decimal(5,2)\";s:10:\"tax_amount\";s:13:\"decimal(14,2)\";s:12:\"total_amount\";s:13:\"decimal(14,2)\";s:5:\"notes\";s:4:\"text\";s:5:\"terms\";s:8:\"longtext\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";s:6:\"status\";s:11:\"varchar(30)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:13:\"invoice_items\";a:8:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:10:\"invoice_id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(255)\";s:5:\"model\";s:12:\"varchar(120)\";s:8:\"quantity\";s:16:\"int(10) unsigned\";s:10:\"unit_price\";s:13:\"decimal(14,2)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:4:\"jobs\";a:7:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:5:\"queue\";s:12:\"varchar(255)\";s:7:\"payload\";s:8:\"longtext\";s:8:\"attempts\";s:20:\"smallint(5) unsigned\";s:11:\"reserved_at\";s:16:\"int(10) unsigned\";s:12:\"available_at\";s:16:\"int(10) unsigned\";s:10:\"created_at\";s:16:\"int(10) unsigned\";}s:11:\"job_batches\";a:10:{s:2:\"id\";s:12:\"varchar(255)\";s:4:\"name\";s:12:\"varchar(255)\";s:10:\"total_jobs\";s:7:\"int(11)\";s:12:\"pending_jobs\";s:7:\"int(11)\";s:11:\"failed_jobs\";s:7:\"int(11)\";s:14:\"failed_job_ids\";s:8:\"longtext\";s:7:\"options\";s:10:\"mediumtext\";s:12:\"cancelled_at\";s:7:\"int(11)\";s:10:\"created_at\";s:7:\"int(11)\";s:11:\"finished_at\";s:7:\"int(11)\";}s:6:\"leases\";a:34:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:9:\"driver_id\";s:19:\"bigint(20) unsigned\";s:10:\"vehicle_id\";s:19:\"bigint(20) unsigned\";s:18:\"created_by_user_id\";s:19:\"bigint(20) unsigned\";s:12:\"lease_number\";s:11:\"varchar(80)\";s:12:\"total_amount\";s:13:\"decimal(14,2)\";s:17:\"daily_installment\";s:13:\"decimal(12,2)\";s:17:\"installment_count\";s:20:\"smallint(5) unsigned\";s:10:\"start_date\";s:4:\"date\";s:8:\"end_date\";s:4:\"date\";s:12:\"delivered_at\";s:4:\"date\";s:6:\"status\";s:11:\"varchar(20)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";s:4:\"name\";s:12:\"varchar(150)\";s:4:\"plan\";s:11:\"varchar(60)\";s:9:\"frequency\";s:11:\"varchar(30)\";s:14:\"agreement_date\";s:4:\"date\";s:7:\"deposit\";s:13:\"decimal(14,2)\";s:10:\"grace_days\";s:19:\"tinyint(3) unsigned\";s:6:\"method\";s:11:\"varchar(60)\";s:9:\"rationale\";s:12:\"varchar(150)\";s:18:\"disclosure_version\";s:12:\"varchar(100)\";s:15:\"disclosure_date\";s:4:\"date\";s:14:\"first_due_date\";s:4:\"date\";s:14:\"fee_disclosure\";s:4:\"text\";s:15:\"ownership_terms\";s:4:\"text\";s:16:\"early_settlement\";s:4:\"text\";s:13:\"default_terms\";s:4:\"text\";s:5:\"notes\";s:4:\"text\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";}s:11:\"memberships\";a:8:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:7:\"user_id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:6:\"status\";s:11:\"varchar(20)\";s:9:\"joined_at\";s:9:\"timestamp\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:15:\"membership_role\";a:2:{s:13:\"membership_id\";s:19:\"bigint(20) unsigned\";s:7:\"role_id\";s:19:\"bigint(20) unsigned\";}s:10:\"migrations\";a:3:{s:2:\"id\";s:16:\"int(10) unsigned\";s:9:\"migration\";s:12:\"varchar(255)\";s:5:\"batch\";s:7:\"int(11)\";}s:13:\"notifications\";a:8:{s:2:\"id\";s:8:\"char(36)\";s:4:\"type\";s:12:\"varchar(255)\";s:15:\"notifiable_type\";s:12:\"varchar(255)\";s:13:\"notifiable_id\";s:19:\"bigint(20) unsigned\";s:4:\"data\";s:4:\"text\";s:7:\"read_at\";s:9:\"timestamp\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:13:\"organisations\";a:12:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(255)\";s:10:\"legal_name\";s:12:\"varchar(255)\";s:4:\"slug\";s:12:\"varchar(255)\";s:5:\"email\";s:12:\"varchar(255)\";s:5:\"phone\";s:11:\"varchar(30)\";s:6:\"status\";s:11:\"varchar(20)\";s:8:\"timezone\";s:11:\"varchar(64)\";s:8:\"currency\";s:7:\"char(3)\";s:8:\"settings\";s:8:\"longtext\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:21:\"password_reset_tokens\";a:3:{s:5:\"email\";s:12:\"varchar(255)\";s:5:\"token\";s:12:\"varchar(255)\";s:10:\"created_at\";s:9:\"timestamp\";}s:8:\"payments\";a:30:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:9:\"driver_id\";s:19:\"bigint(20) unsigned\";s:8:\"lease_id\";s:19:\"bigint(20) unsigned\";s:10:\"invoice_id\";s:19:\"bigint(20) unsigned\";s:20:\"submitted_by_user_id\";s:19:\"bigint(20) unsigned\";s:19:\"reviewed_by_user_id\";s:19:\"bigint(20) unsigned\";s:6:\"amount\";s:13:\"decimal(12,2)\";s:20:\"installments_covered\";s:20:\"smallint(5) unsigned\";s:11:\"due_through\";s:4:\"date\";s:14:\"payment_method\";s:11:\"varchar(30)\";s:6:\"source\";s:11:\"varchar(20)\";s:6:\"status\";s:11:\"varchar(20)\";s:9:\"reference\";s:12:\"varchar(120)\";s:11:\"review_note\";s:4:\"text\";s:12:\"submitted_at\";s:9:\"timestamp\";s:11:\"reviewed_at\";s:9:\"timestamp\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";s:4:\"name\";s:12:\"varchar(150)\";s:5:\"payer\";s:12:\"varchar(150)\";s:8:\"currency\";s:10:\"varchar(3)\";s:12:\"payment_date\";s:4:\"date\";s:12:\"settled_date\";s:4:\"date\";s:6:\"method\";s:11:\"varchar(60)\";s:7:\"channel\";s:11:\"varchar(60)\";s:5:\"notes\";s:4:\"text\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";}s:11:\"permissions\";a:6:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:4:\"code\";s:12:\"varchar(255)\";s:4:\"name\";s:12:\"varchar(255)\";s:11:\"description\";s:12:\"varchar(255)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:15:\"permission_role\";a:2:{s:7:\"role_id\";s:19:\"bigint(20) unsigned\";s:13:\"permission_id\";s:19:\"bigint(20) unsigned\";}s:22:\"personal_access_tokens\";a:10:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:14:\"tokenable_type\";s:12:\"varchar(255)\";s:12:\"tokenable_id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(255)\";s:5:\"token\";s:11:\"varchar(64)\";s:9:\"abilities\";s:4:\"text\";s:12:\"last_used_at\";s:9:\"timestamp\";s:10:\"expires_at\";s:9:\"timestamp\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:22:\"reconciliation_records\";a:23:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:10:\"payment_id\";s:19:\"bigint(20) unsigned\";s:18:\"created_by_user_id\";s:19:\"bigint(20) unsigned\";s:4:\"code\";s:11:\"varchar(30)\";s:4:\"name\";s:12:\"varchar(150)\";s:9:\"statement\";s:12:\"varchar(100)\";s:15:\"settlement_date\";s:4:\"date\";s:15:\"payment_channel\";s:11:\"varchar(60)\";s:14:\"payment_method\";s:12:\"varchar(150)\";s:18:\"external_reference\";s:12:\"varchar(150)\";s:4:\"date\";s:4:\"date\";s:6:\"amount\";s:13:\"decimal(14,2)\";s:3:\"fee\";s:13:\"decimal(12,2)\";s:8:\"variance\";s:13:\"decimal(12,2)\";s:5:\"notes\";s:4:\"text\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";s:5:\"audit\";s:8:\"longtext\";s:6:\"status\";s:11:\"varchar(30)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:7:\"regions\";a:8:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(255)\";s:6:\"active\";s:10:\"tinyint(1)\";s:4:\"code\";s:11:\"varchar(20)\";s:12:\"country_code\";s:7:\"char(2)\";s:9:\"is_active\";s:10:\"tinyint(1)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:5:\"roles\";a:8:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(255)\";s:4:\"slug\";s:12:\"varchar(255)\";s:11:\"description\";s:12:\"varchar(255)\";s:9:\"is_system\";s:10:\"tinyint(1)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:8:\"sessions\";a:6:{s:2:\"id\";s:12:\"varchar(255)\";s:7:\"user_id\";s:19:\"bigint(20) unsigned\";s:10:\"ip_address\";s:11:\"varchar(45)\";s:10:\"user_agent\";s:4:\"text\";s:7:\"payload\";s:8:\"longtext\";s:13:\"last_activity\";s:7:\"int(11)\";}s:18:\"support_categories\";a:5:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(150)\";s:6:\"active\";s:10:\"tinyint(1)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:15:\"support_tickets\";a:21:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:11:\"category_id\";s:19:\"bigint(20) unsigned\";s:18:\"created_by_user_id\";s:19:\"bigint(20) unsigned\";s:4:\"code\";s:11:\"varchar(30)\";s:4:\"name\";s:12:\"varchar(150)\";s:7:\"contact\";s:11:\"varchar(30)\";s:8:\"due_date\";s:4:\"date\";s:8:\"priority\";s:11:\"varchar(20)\";s:6:\"source\";s:12:\"varchar(150)\";s:8:\"assignee\";s:12:\"varchar(150)\";s:8:\"response\";s:4:\"text\";s:13:\"resolved_date\";s:4:\"date\";s:5:\"notes\";s:4:\"text\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";s:5:\"audit\";s:8:\"longtext\";s:6:\"status\";s:11:\"varchar(30)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:5:\"users\";a:26:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(255)\";s:5:\"email\";s:12:\"varchar(255)\";s:5:\"phone\";s:11:\"varchar(30)\";s:17:\"email_verified_at\";s:9:\"timestamp\";s:8:\"password\";s:12:\"varchar(255)\";s:6:\"status\";s:11:\"varchar(20)\";s:16:\"preferred_locale\";s:11:\"varchar(10)\";s:13:\"last_login_at\";s:9:\"timestamp\";s:14:\"remember_token\";s:12:\"varchar(100)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";s:10:\"first_name\";s:12:\"varchar(150)\";s:9:\"last_name\";s:12:\"varchar(150)\";s:11:\"employee_id\";s:12:\"varchar(150)\";s:12:\"organization\";s:12:\"varchar(150)\";s:10:\"department\";s:12:\"varchar(150)\";s:9:\"job_title\";s:12:\"varchar(150)\";s:6:\"branch\";s:12:\"varchar(150)\";s:7:\"manager\";s:12:\"varchar(150)\";s:8:\"timezone\";s:12:\"varchar(150)\";s:9:\"region_id\";s:19:\"bigint(20) unsigned\";s:10:\"mfa_status\";s:11:\"varchar(20)\";s:14:\"account_locked\";s:10:\"tinyint(1)\";s:10:\"start_date\";s:4:\"date\";s:5:\"notes\";s:4:\"text\";}s:8:\"vehicles\";a:34:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:25:\"reserved_for_quotation_id\";s:19:\"bigint(20) unsigned\";s:30:\"reserved_for_quotation_item_id\";s:19:\"bigint(20) unsigned\";s:19:\"registration_number\";s:11:\"varchar(40)\";s:12:\"manufacturer\";s:12:\"varchar(255)\";s:15:\"manufacturer_id\";s:19:\"bigint(20) unsigned\";s:5:\"model\";s:12:\"varchar(255)\";s:8:\"model_id\";s:19:\"bigint(20) unsigned\";s:3:\"vin\";s:11:\"varchar(80)\";s:5:\"color\";s:11:\"varchar(50)\";s:6:\"status\";s:11:\"varchar(20)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";s:4:\"name\";s:12:\"varchar(255)\";s:4:\"year\";s:20:\"smallint(5) unsigned\";s:18:\"registration_state\";s:11:\"varchar(40)\";s:31:\"registration_document_reference\";s:12:\"varchar(120)\";s:11:\"vehicle_use\";s:12:\"varchar(180)\";s:8:\"motor_kw\";s:12:\"decimal(8,1)\";s:14:\"battery_serial\";s:12:\"varchar(150)\";s:10:\"payload_kg\";s:16:\"int(10) unsigned\";s:18:\"battery_percentage\";s:19:\"tinyint(3) unsigned\";s:11:\"odometer_km\";s:16:\"int(10) unsigned\";s:9:\"condition\";s:11:\"varchar(40)\";s:9:\"region_id\";s:19:\"bigint(20) unsigned\";s:8:\"supplier\";s:12:\"varchar(150)\";s:15:\"warranty_expiry\";s:4:\"date\";s:6:\"amount\";s:13:\"decimal(14,2)\";s:5:\"notes\";s:4:\"text\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";s:13:\"gallery_paths\";s:8:\"longtext\";}s:26:\"vehicle_agency_assignments\";a:15:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:10:\"vehicle_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:22:\"vehicle_sales_order_id\";s:19:\"bigint(20) unsigned\";s:25:\"vehicle_quotation_item_id\";s:19:\"bigint(20) unsigned\";s:19:\"assigned_by_user_id\";s:19:\"bigint(20) unsigned\";s:18:\"contract_reference\";s:12:\"varchar(120)\";s:19:\"contract_start_date\";s:4:\"date\";s:17:\"contract_end_date\";s:4:\"date\";s:5:\"notes\";s:4:\"text\";s:6:\"status\";s:11:\"varchar(20)\";s:11:\"assigned_at\";s:9:\"timestamp\";s:11:\"returned_at\";s:9:\"timestamp\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:21:\"vehicle_manufacturers\";a:5:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(150)\";s:6:\"active\";s:10:\"tinyint(1)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:14:\"vehicle_models\";a:6:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"manufacturer_id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(150)\";s:6:\"active\";s:10:\"tinyint(1)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}s:18:\"vehicle_quotations\";a:28:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:18:\"created_by_user_id\";s:19:\"bigint(20) unsigned\";s:18:\"decided_by_user_id\";s:19:\"bigint(20) unsigned\";s:12:\"quote_number\";s:11:\"varchar(80)\";s:18:\"contract_reference\";s:12:\"varchar(120)\";s:8:\"currency\";s:10:\"varchar(3)\";s:19:\"contract_start_date\";s:4:\"date\";s:17:\"contract_end_date\";s:4:\"date\";s:11:\"valid_until\";s:4:\"date\";s:8:\"subtotal\";s:13:\"decimal(14,2)\";s:15:\"discount_amount\";s:13:\"decimal(14,2)\";s:8:\"tax_rate\";s:12:\"decimal(5,2)\";s:10:\"tax_amount\";s:13:\"decimal(14,2)\";s:12:\"total_amount\";s:13:\"decimal(14,2)\";s:5:\"notes\";s:4:\"text\";s:13:\"decision_note\";s:4:\"text\";s:6:\"status\";s:11:\"varchar(20)\";s:7:\"sent_at\";s:9:\"timestamp\";s:10:\"decided_at\";s:9:\"timestamp\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";s:4:\"name\";s:12:\"varchar(150)\";s:8:\"validity\";s:20:\"smallint(5) unsigned\";s:5:\"terms\";s:8:\"longtext\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";}s:23:\"vehicle_quotation_items\";a:9:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:20:\"vehicle_quotation_id\";s:19:\"bigint(20) unsigned\";s:12:\"manufacturer\";s:12:\"varchar(255)\";s:5:\"model\";s:12:\"varchar(255)\";s:8:\"quantity\";s:20:\"smallint(5) unsigned\";s:10:\"unit_price\";s:13:\"decimal(14,2)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";s:4:\"name\";s:12:\"varchar(255)\";}s:20:\"vehicle_sales_orders\";a:25:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:15:\"organisation_id\";s:19:\"bigint(20) unsigned\";s:9:\"agency_id\";s:19:\"bigint(20) unsigned\";s:20:\"vehicle_quotation_id\";s:19:\"bigint(20) unsigned\";s:20:\"initiated_by_user_id\";s:19:\"bigint(20) unsigned\";s:20:\"completed_by_user_id\";s:19:\"bigint(20) unsigned\";s:12:\"order_number\";s:11:\"varchar(80)\";s:8:\"currency\";s:10:\"varchar(3)\";s:12:\"total_amount\";s:13:\"decimal(14,2)\";s:6:\"status\";s:11:\"varchar(20)\";s:12:\"initiated_at\";s:9:\"timestamp\";s:12:\"completed_at\";s:9:\"timestamp\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";s:4:\"name\";s:12:\"varchar(150)\";s:18:\"contract_reference\";s:12:\"varchar(120)\";s:10:\"order_date\";s:4:\"date\";s:13:\"delivery_date\";s:4:\"date\";s:15:\"discount_amount\";s:13:\"decimal(14,2)\";s:8:\"tax_rate\";s:12:\"decimal(5,2)\";s:10:\"tax_amount\";s:13:\"decimal(14,2)\";s:5:\"notes\";s:4:\"text\";s:5:\"terms\";s:8:\"longtext\";s:15:\"attachment_path\";s:12:\"varchar(255)\";s:15:\"attachment_name\";s:12:\"varchar(255)\";}s:25:\"vehicle_sales_order_items\";a:8:{s:2:\"id\";s:19:\"bigint(20) unsigned\";s:22:\"vehicle_sales_order_id\";s:19:\"bigint(20) unsigned\";s:4:\"name\";s:12:\"varchar(255)\";s:5:\"model\";s:12:\"varchar(120)\";s:8:\"quantity\";s:16:\"int(10) unsigned\";s:10:\"unit_price\";s:13:\"decimal(14,2)\";s:10:\"created_at\";s:9:\"timestamp\";s:10:\"updated_at\";s:9:\"timestamp\";}}}', 1797490680),
('kasiev-cache-pesapal_api_token_1d08e10eb357def8a446186024cd64f7ffe845b3', 's:437:\"eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJodHRwOi8vc2NoZW1hcy5taWNyb3NvZnQuY29tL3dzLzIwMDgvMDYvaWRlbnRpdHkvY2xhaW1zL3VzZXJkYXRhIjoiNzJjMjZkYzAtYTBjZS00ZjUxLWE4NjItZTA0MzQ1NjE3MzU2IiwidWlkIjoibmdXK1VFY25EaGx0VWM1ZnhQZnJDRDk4N3hNaDNMeDgiLCJuYmYiOjE3OTc1MDQ5MTksImV4cCI6MTc5NzUwODUxOSwiaWF0IjoxNzk3NTA0OTE5LCJpc3MiOiJodHRwOi8vY3licWEucGVzYXBhbC5jb20vIiwiYXVkIjoiaHR0cDovL2N5YnFhLnBlc2FwYWwuY29tLyJ9.mNNbO86chb3l43l03G7H6N0WDos_ZrsIi4nr1iYJ_jw\";', 1797505160);
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('kasiev-cache-roster:project:v5:ff4c94b5f2907d25409a7d7f6c5f02ca', 'O:26:\"Laravel\\Roster\\ProjectScan\":10:{s:8:\"basePath\";s:26:\"C:\\xampp\\htdocs\\kasiev_be\\\";s:3:\"php\";O:35:\"Laravel\\Roster\\Ecosystems\\Ecosystem\":2:{s:9:\"\0*\0byName\";a:117:{s:10:\"brick/math\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:10:\"brick/math\";s:10:\"\0*\0version\";s:6:\"0.14.8\";s:9:\"\0*\0source\";E:43:\"Laravel\\Roster\\Enums\\PackageSource:Composer\";s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:43:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\brick\\math\";}s:31:\"carbonphp/carbon-doctrine-types\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:31:\"carbonphp/carbon-doctrine-types\";s:10:\"\0*\0version\";s:5:\"3.2.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\carbonphp\\carbon-doctrine-types\";}s:23:\"dflydev/dot-access-data\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"dflydev/dot-access-data\";s:10:\"\0*\0version\";s:5:\"3.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\dflydev\\dot-access-data\";}s:18:\"doctrine/inflector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"doctrine/inflector\";s:10:\"\0*\0version\";s:5:\"2.1.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:51:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\doctrine\\inflector\";}s:14:\"doctrine/lexer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"doctrine/lexer\";s:10:\"\0*\0version\";s:5:\"3.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:47:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\doctrine\\lexer\";}s:29:\"dragonmantank/cron-expression\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:29:\"dragonmantank/cron-expression\";s:10:\"\0*\0version\";s:5:\"3.6.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\dragonmantank\\cron-expression\";}s:23:\"egulias/email-validator\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"egulias/email-validator\";s:10:\"\0*\0version\";s:5:\"4.0.5\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\egulias\\email-validator\";}s:18:\"fruitcake/php-cors\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"fruitcake/php-cors\";s:10:\"\0*\0version\";s:5:\"1.4.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:51:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\fruitcake\\php-cors\";}s:27:\"graham-campbell/result-type\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:27:\"graham-campbell/result-type\";s:10:\"\0*\0version\";s:5:\"1.2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\graham-campbell\\result-type\";}s:17:\"guzzlehttp/guzzle\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"guzzlehttp/guzzle\";s:10:\"\0*\0version\";s:6:\"7.17.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:50:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\guzzlehttp\\guzzle\";}s:19:\"guzzlehttp/promises\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"guzzlehttp/promises\";s:10:\"\0*\0version\";s:5:\"2.6.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:52:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\guzzlehttp\\promises\";}s:15:\"guzzlehttp/psr7\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"guzzlehttp/psr7\";s:10:\"\0*\0version\";s:6:\"2.13.7\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:48:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\guzzlehttp\\psr7\";}s:23:\"guzzlehttp/uri-template\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"guzzlehttp/uri-template\";s:10:\"\0*\0version\";s:6:\"1.0.11\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\guzzlehttp\\uri-template\";}s:17:\"laravel/framework\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"laravel/framework\";s:10:\"\0*\0version\";s:7:\"12.75.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:5:\"^12.0\";s:7:\"\0*\0path\";s:50:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\laravel\\framework\";}s:15:\"laravel/prompts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"laravel/prompts\";s:10:\"\0*\0version\";s:6:\"0.3.28\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:48:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\laravel\\prompts\";}s:15:\"laravel/sanctum\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"laravel/sanctum\";s:10:\"\0*\0version\";s:5:\"4.5.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^4.5\";s:7:\"\0*\0path\";s:48:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\laravel\\sanctum\";}s:28:\"laravel/serializable-closure\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:28:\"laravel/serializable-closure\";s:10:\"\0*\0version\";s:5:\"2.2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\laravel\\serializable-closure\";}s:14:\"laravel/tinker\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"laravel/tinker\";s:10:\"\0*\0version\";s:5:\"3.2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^3.0\";s:7:\"\0*\0path\";s:47:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\laravel\\tinker\";}s:17:\"league/commonmark\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"league/commonmark\";s:10:\"\0*\0version\";s:7:\"2.10.11\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:50:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\league\\commonmark\";}s:13:\"league/config\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"league/config\";s:10:\"\0*\0version\";s:5:\"1.2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:46:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\league\\config\";}s:16:\"league/flysystem\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"league/flysystem\";s:10:\"\0*\0version\";s:6:\"3.36.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:49:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\league\\flysystem\";}s:22:\"league/flysystem-local\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"league/flysystem-local\";s:10:\"\0*\0version\";s:6:\"3.35.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:55:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\league\\flysystem-local\";}s:26:\"league/mime-type-detection\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:26:\"league/mime-type-detection\";s:10:\"\0*\0version\";s:6:\"1.17.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\league\\mime-type-detection\";}s:10:\"league/uri\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:10:\"league/uri\";s:10:\"\0*\0version\";s:6:\"7.10.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:43:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\league\\uri\";}s:21:\"league/uri-interfaces\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"league/uri-interfaces\";s:10:\"\0*\0version\";s:6:\"7.10.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\league\\uri-interfaces\";}s:15:\"monolog/monolog\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"monolog/monolog\";s:10:\"\0*\0version\";s:6:\"3.13.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:48:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\monolog\\monolog\";}s:13:\"nesbot/carbon\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"nesbot/carbon\";s:10:\"\0*\0version\";s:6:\"3.15.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:46:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\nesbot\\carbon\";}s:12:\"nette/schema\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"nette/schema\";s:10:\"\0*\0version\";s:5:\"1.4.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:45:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\nette\\schema\";}s:11:\"nette/utils\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"nette/utils\";s:10:\"\0*\0version\";s:5:\"4.1.6\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:44:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\nette\\utils\";}s:16:\"nikic/php-parser\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"nikic/php-parser\";s:10:\"\0*\0version\";s:6:\"5.10.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:49:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\nikic\\php-parser\";}s:19:\"nunomaduro/termwind\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"nunomaduro/termwind\";s:10:\"\0*\0version\";s:5:\"2.4.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:52:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\nunomaduro\\termwind\";}s:19:\"phpoption/phpoption\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"phpoption/phpoption\";s:10:\"\0*\0version\";s:6:\"1.10.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:52:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\phpoption\\phpoption\";}s:9:\"psr/clock\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:9:\"psr/clock\";s:10:\"\0*\0version\";s:5:\"1.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:42:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\psr\\clock\";}s:13:\"psr/container\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"psr/container\";s:10:\"\0*\0version\";s:5:\"2.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:46:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\psr\\container\";}s:20:\"psr/event-dispatcher\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"psr/event-dispatcher\";s:10:\"\0*\0version\";s:5:\"1.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:53:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\psr\\event-dispatcher\";}s:15:\"psr/http-client\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"psr/http-client\";s:10:\"\0*\0version\";s:5:\"1.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:48:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\psr\\http-client\";}s:16:\"psr/http-factory\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"psr/http-factory\";s:10:\"\0*\0version\";s:5:\"1.1.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:49:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\psr\\http-factory\";}s:16:\"psr/http-message\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"psr/http-message\";s:10:\"\0*\0version\";s:3:\"2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:49:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\psr\\http-message\";}s:7:\"psr/log\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:7:\"psr/log\";s:10:\"\0*\0version\";s:5:\"3.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:40:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\psr\\log\";}s:16:\"psr/simple-cache\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"psr/simple-cache\";s:10:\"\0*\0version\";s:5:\"3.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:49:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\psr\\simple-cache\";}s:9:\"psy/psysh\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:9:\"psy/psysh\";s:10:\"\0*\0version\";s:7:\"0.12.24\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:42:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\psy\\psysh\";}s:23:\"ralouphie/getallheaders\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"ralouphie/getallheaders\";s:10:\"\0*\0version\";s:5:\"3.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\ralouphie\\getallheaders\";}s:17:\"ramsey/collection\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"ramsey/collection\";s:10:\"\0*\0version\";s:5:\"2.1.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:50:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\ramsey\\collection\";}s:11:\"ramsey/uuid\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"ramsey/uuid\";s:10:\"\0*\0version\";s:6:\"4.10.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:44:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\ramsey\\uuid\";}s:13:\"symfony/clock\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"symfony/clock\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:46:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\clock\";}s:15:\"symfony/console\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"symfony/console\";s:10:\"\0*\0version\";s:6:\"7.4.24\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:48:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\console\";}s:20:\"symfony/css-selector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"symfony/css-selector\";s:10:\"\0*\0version\";s:6:\"7.4.22\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:53:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\css-selector\";}s:29:\"symfony/deprecation-contracts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:29:\"symfony/deprecation-contracts\";s:10:\"\0*\0version\";s:5:\"3.8.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\deprecation-contracts\";}s:21:\"symfony/error-handler\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"symfony/error-handler\";s:10:\"\0*\0version\";s:6:\"7.4.22\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\error-handler\";}s:24:\"symfony/event-dispatcher\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:24:\"symfony/event-dispatcher\";s:10:\"\0*\0version\";s:6:\"7.4.17\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:57:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\event-dispatcher\";}s:34:\"symfony/event-dispatcher-contracts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:34:\"symfony/event-dispatcher-contracts\";s:10:\"\0*\0version\";s:5:\"3.8.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\event-dispatcher-contracts\";}s:14:\"symfony/finder\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"symfony/finder\";s:10:\"\0*\0version\";s:6:\"7.4.25\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:47:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\finder\";}s:23:\"symfony/http-foundation\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"symfony/http-foundation\";s:10:\"\0*\0version\";s:6:\"7.4.25\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\http-foundation\";}s:19:\"symfony/http-kernel\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"symfony/http-kernel\";s:10:\"\0*\0version\";s:6:\"7.4.25\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:52:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\http-kernel\";}s:14:\"symfony/mailer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"symfony/mailer\";s:10:\"\0*\0version\";s:6:\"7.4.24\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:47:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\mailer\";}s:12:\"symfony/mime\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"symfony/mime\";s:10:\"\0*\0version\";s:6:\"7.4.24\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:45:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\mime\";}s:22:\"symfony/polyfill-ctype\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-ctype\";s:10:\"\0*\0version\";s:6:\"1.37.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:55:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\polyfill-ctype\";}s:30:\"symfony/polyfill-intl-grapheme\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:30:\"symfony/polyfill-intl-grapheme\";s:10:\"\0*\0version\";s:6:\"1.44.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:63:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\polyfill-intl-grapheme\";}s:25:\"symfony/polyfill-intl-idn\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"symfony/polyfill-intl-idn\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\polyfill-intl-idn\";}s:32:\"symfony/polyfill-intl-normalizer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:32:\"symfony/polyfill-intl-normalizer\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\polyfill-intl-normalizer\";}s:25:\"symfony/polyfill-mbstring\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"symfony/polyfill-mbstring\";s:10:\"\0*\0version\";s:6:\"1.44.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\polyfill-mbstring\";}s:22:\"symfony/polyfill-php80\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php80\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:55:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\polyfill-php80\";}s:22:\"symfony/polyfill-php83\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php83\";s:10:\"\0*\0version\";s:6:\"1.44.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:55:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\polyfill-php83\";}s:22:\"symfony/polyfill-php84\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php84\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:55:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\polyfill-php84\";}s:22:\"symfony/polyfill-php85\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php85\";s:10:\"\0*\0version\";s:6:\"1.44.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:55:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\polyfill-php85\";}s:21:\"symfony/polyfill-time\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"symfony/polyfill-time\";s:10:\"\0*\0version\";s:6:\"1.42.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\polyfill-time\";}s:21:\"symfony/polyfill-uuid\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"symfony/polyfill-uuid\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\polyfill-uuid\";}s:15:\"symfony/process\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"symfony/process\";s:10:\"\0*\0version\";s:6:\"7.4.24\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:48:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\process\";}s:15:\"symfony/routing\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"symfony/routing\";s:10:\"\0*\0version\";s:6:\"7.4.24\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:48:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\routing\";}s:25:\"symfony/service-contracts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"symfony/service-contracts\";s:10:\"\0*\0version\";s:5:\"3.8.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\service-contracts\";}s:14:\"symfony/string\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"symfony/string\";s:10:\"\0*\0version\";s:6:\"7.4.25\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:47:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\string\";}s:19:\"symfony/translation\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"symfony/translation\";s:10:\"\0*\0version\";s:6:\"7.4.24\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:52:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\translation\";}s:29:\"symfony/translation-contracts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:29:\"symfony/translation-contracts\";s:10:\"\0*\0version\";s:5:\"3.8.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\translation-contracts\";}s:11:\"symfony/uid\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"symfony/uid\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:44:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\uid\";}s:18:\"symfony/var-dumper\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"symfony/var-dumper\";s:10:\"\0*\0version\";s:6:\"7.4.24\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:51:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\var-dumper\";}s:33:\"tijsverkoyen/css-to-inline-styles\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:33:\"tijsverkoyen/css-to-inline-styles\";s:10:\"\0*\0version\";s:5:\"2.4.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:66:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\tijsverkoyen\\css-to-inline-styles\";}s:16:\"vlucas/phpdotenv\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"vlucas/phpdotenv\";s:10:\"\0*\0version\";s:5:\"5.8.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:49:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\vlucas\\phpdotenv\";}s:19:\"voku/portable-ascii\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"voku/portable-ascii\";s:10:\"\0*\0version\";s:5:\"2.1.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:52:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\voku\\portable-ascii\";}s:15:\"composer/semver\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"composer/semver\";s:10:\"\0*\0version\";s:5:\"3.6.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:48:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\composer\\semver\";}s:14:\"fakerphp/faker\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"fakerphp/faker\";s:10:\"\0*\0version\";s:6:\"1.24.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:5:\"^1.23\";s:7:\"\0*\0path\";s:47:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\fakerphp\\faker\";}s:11:\"filp/whoops\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"filp/whoops\";s:10:\"\0*\0version\";s:6:\"2.19.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:44:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\filp\\whoops\";}s:21:\"hamcrest/hamcrest-php\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"hamcrest/hamcrest-php\";s:10:\"\0*\0version\";s:5:\"3.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\hamcrest\\hamcrest-php\";}s:13:\"laravel/boost\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"laravel/boost\";s:10:\"\0*\0version\";s:6:\"2.11.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:5:\"^2.11\";s:7:\"\0*\0path\";s:46:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\laravel\\boost\";}s:11:\"laravel/mcp\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"laravel/mcp\";s:10:\"\0*\0version\";s:5:\"1.3.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:44:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\laravel\\mcp\";}s:12:\"laravel/pail\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"laravel/pail\";s:10:\"\0*\0version\";s:5:\"1.3.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^1.2.5\";s:7:\"\0*\0path\";s:45:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\laravel\\pail\";}s:12:\"laravel/pint\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"laravel/pint\";s:10:\"\0*\0version\";s:6:\"1.30.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:5:\"^1.27\";s:7:\"\0*\0path\";s:45:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\laravel\\pint\";}s:14:\"laravel/roster\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"laravel/roster\";s:10:\"\0*\0version\";s:5:\"1.1.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:47:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\laravel\\roster\";}s:15:\"mockery/mockery\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"mockery/mockery\";s:10:\"\0*\0version\";s:6:\"1.6.15\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^1.6\";s:7:\"\0*\0path\";s:48:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\mockery\\mockery\";}s:17:\"myclabs/deep-copy\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"myclabs/deep-copy\";s:10:\"\0*\0version\";s:6:\"1.14.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:50:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\myclabs\\deep-copy\";}s:20:\"nunomaduro/collision\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"nunomaduro/collision\";s:10:\"\0*\0version\";s:5:\"8.9.6\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^8.6\";s:7:\"\0*\0path\";s:53:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\nunomaduro\\collision\";}s:18:\"orchestra/sidekick\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"orchestra/sidekick\";s:10:\"\0*\0version\";s:6:\"1.2.23\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:51:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\orchestra\\sidekick\";}s:16:\"phar-io/manifest\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"phar-io/manifest\";s:10:\"\0*\0version\";s:5:\"2.0.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:49:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\phar-io\\manifest\";}s:15:\"phar-io/version\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"phar-io/version\";s:10:\"\0*\0version\";s:5:\"3.2.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:48:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\phar-io\\version\";}s:25:\"phpunit/php-code-coverage\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"phpunit/php-code-coverage\";s:10:\"\0*\0version\";s:7:\"11.0.12\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\phpunit\\php-code-coverage\";}s:25:\"phpunit/php-file-iterator\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"phpunit/php-file-iterator\";s:10:\"\0*\0version\";s:5:\"5.1.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\phpunit\\php-file-iterator\";}s:19:\"phpunit/php-invoker\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"phpunit/php-invoker\";s:10:\"\0*\0version\";s:5:\"5.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:52:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\phpunit\\php-invoker\";}s:25:\"phpunit/php-text-template\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"phpunit/php-text-template\";s:10:\"\0*\0version\";s:5:\"4.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\phpunit\\php-text-template\";}s:17:\"phpunit/php-timer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"phpunit/php-timer\";s:10:\"\0*\0version\";s:5:\"7.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:50:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\phpunit\\php-timer\";}s:15:\"phpunit/phpunit\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"phpunit/phpunit\";s:10:\"\0*\0version\";s:7:\"11.5.58\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:7:\"^11.5.3\";s:7:\"\0*\0path\";s:48:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\phpunit\\phpunit\";}s:20:\"sebastian/cli-parser\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"sebastian/cli-parser\";s:10:\"\0*\0version\";s:5:\"3.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:53:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\cli-parser\";}s:19:\"sebastian/code-unit\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"sebastian/code-unit\";s:10:\"\0*\0version\";s:5:\"3.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:52:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\code-unit\";}s:34:\"sebastian/code-unit-reverse-lookup\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:34:\"sebastian/code-unit-reverse-lookup\";s:10:\"\0*\0version\";s:5:\"4.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\code-unit-reverse-lookup\";}s:20:\"sebastian/comparator\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"sebastian/comparator\";s:10:\"\0*\0version\";s:5:\"6.3.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:53:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\comparator\";}s:20:\"sebastian/complexity\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"sebastian/complexity\";s:10:\"\0*\0version\";s:5:\"4.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:53:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\complexity\";}s:14:\"sebastian/diff\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"sebastian/diff\";s:10:\"\0*\0version\";s:5:\"6.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:47:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\diff\";}s:21:\"sebastian/environment\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"sebastian/environment\";s:10:\"\0*\0version\";s:5:\"7.2.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\environment\";}s:18:\"sebastian/exporter\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"sebastian/exporter\";s:10:\"\0*\0version\";s:5:\"6.3.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:51:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\exporter\";}s:22:\"sebastian/global-state\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"sebastian/global-state\";s:10:\"\0*\0version\";s:5:\"7.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:55:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\global-state\";}s:23:\"sebastian/lines-of-code\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"sebastian/lines-of-code\";s:10:\"\0*\0version\";s:5:\"3.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\lines-of-code\";}s:27:\"sebastian/object-enumerator\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:27:\"sebastian/object-enumerator\";s:10:\"\0*\0version\";s:5:\"6.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\object-enumerator\";}s:26:\"sebastian/object-reflector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:26:\"sebastian/object-reflector\";s:10:\"\0*\0version\";s:5:\"4.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\object-reflector\";}s:27:\"sebastian/recursion-context\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:27:\"sebastian/recursion-context\";s:10:\"\0*\0version\";s:5:\"6.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\recursion-context\";}s:14:\"sebastian/type\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"sebastian/type\";s:10:\"\0*\0version\";s:5:\"5.1.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:47:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\type\";}s:17:\"sebastian/version\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"sebastian/version\";s:10:\"\0*\0version\";s:5:\"5.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:50:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\sebastian\\version\";}s:28:\"staabm/side-effects-detector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:28:\"staabm/side-effects-detector\";s:10:\"\0*\0version\";s:5:\"1.0.5\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\staabm\\side-effects-detector\";}s:12:\"symfony/yaml\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"symfony/yaml\";s:10:\"\0*\0version\";s:6:\"7.4.25\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:45:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\symfony\\yaml\";}s:17:\"theseer/tokenizer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"theseer/tokenizer\";s:10:\"\0*\0version\";s:5:\"1.3.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:50:\"C:\\xampp\\htdocs\\kasiev_be\\vendor\\theseer\\tokenizer\";}}s:11:\"\0*\0packages\";O:32:\"Laravel\\Roster\\PackageCollection\":2:{s:8:\"\0*\0items\";a:117:{i:0;r:5;i:1;r:13;i:2;r:21;i:3;r:29;i:4;r:37;i:5;r:45;i:6;r:53;i:7;r:61;i:8;r:69;i:9;r:77;i:10;r:85;i:11;r:93;i:12;r:101;i:13;r:109;i:14;r:117;i:15;r:125;i:16;r:133;i:17;r:141;i:18;r:149;i:19;r:157;i:20;r:165;i:21;r:173;i:22;r:181;i:23;r:189;i:24;r:197;i:25;r:205;i:26;r:213;i:27;r:221;i:28;r:229;i:29;r:237;i:30;r:245;i:31;r:253;i:32;r:261;i:33;r:269;i:34;r:277;i:35;r:285;i:36;r:293;i:37;r:301;i:38;r:309;i:39;r:317;i:40;r:325;i:41;r:333;i:42;r:341;i:43;r:349;i:44;r:357;i:45;r:365;i:46;r:373;i:47;r:381;i:48;r:389;i:49;r:397;i:50;r:405;i:51;r:413;i:52;r:421;i:53;r:429;i:54;r:437;i:55;r:445;i:56;r:453;i:57;r:461;i:58;r:469;i:59;r:477;i:60;r:485;i:61;r:493;i:62;r:501;i:63;r:509;i:64;r:517;i:65;r:525;i:66;r:533;i:67;r:541;i:68;r:549;i:69;r:557;i:70;r:565;i:71;r:573;i:72;r:581;i:73;r:589;i:74;r:597;i:75;r:605;i:76;r:613;i:77;r:621;i:78;r:629;i:79;r:637;i:80;r:645;i:81;r:653;i:82;r:661;i:83;r:669;i:84;r:677;i:85;r:685;i:86;r:693;i:87;r:701;i:88;r:709;i:89;r:717;i:90;r:725;i:91;r:733;i:92;r:741;i:93;r:749;i:94;r:757;i:95;r:765;i:96;r:773;i:97;r:781;i:98;r:789;i:99;r:797;i:100;r:805;i:101;r:813;i:102;r:821;i:103;r:829;i:104;r:837;i:105;r:845;i:106;r:853;i:107;r:861;i:108;r:869;i:109;r:877;i:110;r:885;i:111;r:893;i:112;r:901;i:113;r:909;i:114;r:917;i:115;r:925;i:116;r:933;}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}}s:2:\"js\";O:37:\"Laravel\\Roster\\Ecosystems\\JsEcosystem\":3:{s:9:\"\0*\0byName\";a:6:{s:17:\"@tailwindcss/vite\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"@tailwindcss/vite\";s:10:\"\0*\0version\";s:5:\"4.0.0\";s:9:\"\0*\0source\";E:38:\"Laravel\\Roster\\Enums\\PackageSource:Npm\";s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^4.0.0\";s:7:\"\0*\0path\";s:56:\"C:\\xampp\\htdocs\\kasiev_be\\node_modules\\@tailwindcss\\vite\";}s:12:\"concurrently\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"concurrently\";s:10:\"\0*\0version\";s:6:\"10.0.3\";s:9:\"\0*\0source\";r:1066;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:7:\"^10.0.3\";s:7:\"\0*\0path\";s:51:\"C:\\xampp\\htdocs\\kasiev_be\\node_modules\\concurrently\";}s:19:\"laravel-vite-plugin\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"laravel-vite-plugin\";s:10:\"\0*\0version\";s:3:\"3.1\";s:9:\"\0*\0source\";r:1066;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^3.1\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\kasiev_be\\node_modules\\laravel-vite-plugin\";}s:11:\"tailwindcss\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"tailwindcss\";s:10:\"\0*\0version\";s:5:\"4.0.0\";s:9:\"\0*\0source\";r:1066;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^4.0.0\";s:7:\"\0*\0path\";s:50:\"C:\\xampp\\htdocs\\kasiev_be\\node_modules\\tailwindcss\";}s:4:\"vite\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:4:\"vite\";s:10:\"\0*\0version\";s:5:\"8.0.0\";s:9:\"\0*\0source\";r:1066;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^8.0.0\";s:7:\"\0*\0path\";s:43:\"C:\\xampp\\htdocs\\kasiev_be\\node_modules\\vite\";}s:18:\"@laravel/multiplex\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"@laravel/multiplex\";s:10:\"\0*\0version\";s:5:\"0.4.1\";s:9:\"\0*\0source\";r:1066;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^0.4.1\";s:7:\"\0*\0path\";s:57:\"C:\\xampp\\htdocs\\kasiev_be\\node_modules\\@laravel\\multiplex\";}}s:11:\"\0*\0packages\";O:32:\"Laravel\\Roster\\PackageCollection\":2:{s:8:\"\0*\0items\";a:6:{i:0;r:1063;i:1;r:1071;i:2;r:1079;i:3;r:1087;i:4;r:1095;i:5;r:1103;}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}s:17:\"\0*\0packageManager\";N;}s:6:\"stacks\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:1:{i:0;E:30:\"Laravel\\Roster\\Enums\\Stack:Api\";}}s:21:\"browserTestFrameworks\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:0:{}}s:9:\"frontends\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:0:{}}s:6:\"agents\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:2:{i:0;E:37:\"Laravel\\Roster\\Enums\\Agent:ClaudeCode\";i:1;E:32:\"Laravel\\Roster\\Enums\\Agent:Codex\";}}s:7:\"editors\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:0:{}}s:17:\"minimumPhpVersion\";s:3:\"8.2\";s:10:\"starterKit\";N;}', 1797494263);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clearance_records`
--

CREATE TABLE `clearance_records` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `lease_id` bigint(20) UNSIGNED NOT NULL,
  `vehicle_id` bigint(20) UNSIGNED NOT NULL,
  `driver_id` bigint(20) UNSIGNED NOT NULL,
  `created_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` date NOT NULL,
  `transfer_date` date DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL,
  `authority` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `certificate` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `checklist` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'review',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audit` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `districts`
--

CREATE TABLE `districts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `districts`
--

INSERT INTO `districts` (`id`, `name`, `active`, `created_at`, `updated_at`) VALUES
(1, 'Ilala', 1, '2026-12-16 00:29:18', '2026-12-16 00:29:18'),
(2, 'Kinondoni', 1, '2026-12-16 00:29:32', '2026-12-16 00:29:32'),
(3, 'Temeke', 1, '2026-12-16 00:29:40', '2026-12-16 00:29:40'),
(4, 'Ubungo', 1, '2026-12-16 00:29:49', '2026-12-16 00:29:49'),
(5, 'Kigamboni', 1, '2026-12-16 00:30:00', '2026-12-16 00:30:00'),
(6, 'Arusha City', 1, '2026-12-16 00:50:31', '2026-12-16 00:50:31');

-- --------------------------------------------------------

--
-- Table structure for table `drivers`
--

CREATE TABLE `drivers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `region_id` bigint(20) UNSIGNED DEFAULT NULL,
  `driver_number` varchar(255) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` varchar(30) DEFAULT NULL,
  `emergency_contact_name` varchar(255) DEFAULT NULL,
  `emergency_contact_phone` varchar(30) DEFAULT NULL,
  `driving_since` date DEFAULT NULL,
  `license_number` varchar(255) DEFAULT NULL,
  `license_expires_at` date DEFAULT NULL,
  `verification_status` varchar(20) NOT NULL DEFAULT 'pending',
  `risk_level` varchar(20) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `address` text DEFAULT NULL,
  `license_document_path` varchar(255) DEFAULT NULL,
  `license_document_name` varchar(255) DEFAULT NULL,
  `identity_type` varchar(40) DEFAULT NULL,
  `licence_class` varchar(100) DEFAULT NULL,
  `operating_use` varchar(80) DEFAULT NULL,
  `operator_permit` varchar(100) DEFAULT NULL,
  `permit_expiry` date DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `ward` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `drivers`
--

INSERT INTO `drivers` (`id`, `organisation_id`, `agency_id`, `user_id`, `region_id`, `driver_number`, `date_of_birth`, `gender`, `emergency_contact_name`, `emergency_contact_phone`, `driving_since`, `license_number`, `license_expires_at`, `verification_status`, `risk_level`, `notes`, `status`, `created_at`, `updated_at`, `address`, `license_document_path`, `license_document_name`, `identity_type`, `licence_class`, `operating_use`, `operator_permit`, `permit_expiry`, `district`, `ward`) VALUES
(1, 1, 2, 4, 3, 'DRV-ZT6YZB0GTF', '2026-12-16', 'male', '45342323', 'sdfsdf', '2026-12-07', 'LIEN534', '2026-12-16', 'verified', 'Low', 'asdasd', 'active', '2026-12-16 07:22:37', '2026-12-16 07:22:37', 'dsfsdf', 'driver-licenses/HqKHI5jLAnnXaXfxpU0mwB6FarvQZExw5aag9vrq.jpg', 'file_example_JPG_100kB.jpg', 'National ID', 'Gdsfsdf', 'Commercial passenger hire', 'asdasd', '2026-12-07', 'Arusha City', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `driver_support_requests`
--

CREATE TABLE `driver_support_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `driver_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'support',
  `topic` varchar(40) NOT NULL,
  `message` text NOT NULL,
  `incident_at` timestamp NULL DEFAULT NULL,
  `location` varchar(180) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `driver_support_requests`
--

INSERT INTO `driver_support_requests` (`id`, `organisation_id`, `agency_id`, `driver_id`, `user_id`, `type`, `topic`, `message`, `incident_at`, `location`, `photo_path`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 1, 4, 'support', 'other', 'I cannot login to the sysytem', NULL, NULL, 'driver-support/uYuGXADaZH5uxTfYmYLN1u5qPLTNWLFvEg0wO54k.jpg', 'closed', '2026-12-17 07:02:23', '2026-12-17 07:07:40');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `handover_records`
--

CREATE TABLE `handover_records` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `lease_id` bigint(20) UNSIGNED NOT NULL,
  `vehicle_id` bigint(20) UNSIGNED NOT NULL,
  `driver_id` bigint(20) UNSIGNED NOT NULL,
  `created_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` date NOT NULL,
  `site` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receiver` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `condition` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'New',
  `odometer` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `battery` tinyint(3) UNSIGNED NOT NULL DEFAULT 100,
  `keys` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `charger` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `checklist` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gallery` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `audit` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `handover_records`
--

INSERT INTO `handover_records` (`id`, `organisation_id`, `agency_id`, `lease_id`, `vehicle_id`, `driver_id`, `created_by_user_id`, `code`, `name`, `date`, `site`, `receiver`, `condition`, `odometer`, `battery`, `keys`, `charger`, `checklist`, `notes`, `attachment_path`, `attachment_name`, `gallery`, `audit`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 1, 1, 1, 3, 'HDO-000001', 'Handover', '2026-12-17', 'Assonora', 'Dattaraj', 'New', 0, 100, 2, 'asdasd', 'asdasd', NULL, 'handover-documents/CcaSM9vQnFF5KhNkrJhowSAImZwBWa7Iu1YSuz3K.jpg', 'file_example_JPG_100kB.jpg', '[{\"path\":\"handover-gallery\\/66cTXoxFrg5P7XhMSXarZHZp0Z590mVfUQ3jLO3i.jpg\",\"name\":\"file_example_JPG_100kB.jpg\"}]', '[{\"date\":\"2026-12-16 13:02:11\",\"actor\":\"Juma Mwakyusa\",\"action\":\"handover.created\",\"before\":\"\\u2014\",\"after\":\"draft\",\"notes\":null},{\"date\":\"2026-12-16 13:03:25\",\"actor\":\"Juma Mwakyusa\",\"action\":\"handover.ready\",\"before\":\"draft\",\"after\":\"ready\",\"notes\":null},{\"date\":\"2026-12-16 13:06:42\",\"actor\":\"Juma Mwakyusa\",\"action\":\"handover.updated\",\"before\":\"ready\",\"after\":\"ready\",\"notes\":null},{\"date\":\"2026-12-16 13:11:51\",\"actor\":\"Juma Mwakyusa\",\"action\":\"handover.complete\",\"before\":\"ready\",\"after\":\"complete\",\"notes\":null}]', 'complete', '2026-12-16 07:32:11', '2026-12-16 07:41:51');

-- --------------------------------------------------------

--
-- Table structure for table `installments`
--

CREATE TABLE `installments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `lease_id` bigint(20) UNSIGNED NOT NULL,
  `installment_number` smallint(5) UNSIGNED NOT NULL,
  `due_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'due',
  `paid_at` timestamp NULL DEFAULT NULL,
  `reminder_sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(150) DEFAULT NULL,
  `expected_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `installments`
--

INSERT INTO `installments` (`id`, `lease_id`, `installment_number`, `due_date`, `amount`, `status`, `paid_at`, `reminder_sent_at`, `created_at`, `updated_at`, `name`, `expected_date`, `notes`) VALUES
(1, 1, 1, '2026-12-17', 100.00, 'paid', '2026-12-17 05:27:11', NULL, '2026-12-16 07:41:51', '2026-12-17 05:27:11', 'Lease FOR datatraj 1', NULL, NULL),
(2, 1, 2, '2026-12-18', 100.00, 'due', NULL, NULL, '2026-12-16 07:41:51', '2026-12-16 07:41:51', 'Lease FOR datatraj 2', NULL, NULL),
(3, 1, 3, '2026-12-19', 100.00, 'due', NULL, NULL, '2026-12-16 07:41:51', '2026-12-16 07:41:51', 'Lease FOR datatraj 3', NULL, NULL),
(4, 1, 4, '2026-12-20', 100.00, 'due', NULL, NULL, '2026-12-16 07:41:51', '2026-12-16 07:41:51', 'Lease FOR datatraj 4', NULL, NULL),
(5, 1, 5, '2026-12-21', 100.00, 'due', NULL, NULL, '2026-12-16 07:41:51', '2026-12-16 07:41:51', 'Lease FOR datatraj 5', NULL, NULL),
(6, 1, 6, '2026-12-22', 100.00, 'due', NULL, NULL, '2026-12-16 07:41:51', '2026-12-16 07:41:51', 'Lease FOR datatraj 6', NULL, NULL),
(7, 1, 7, '2026-12-23', 100.00, 'due', NULL, NULL, '2026-12-16 07:41:51', '2026-12-16 07:41:51', 'Lease FOR datatraj 7', NULL, NULL),
(8, 1, 8, '2026-12-24', 100.00, 'due', NULL, NULL, '2026-12-16 07:41:51', '2026-12-16 07:41:51', 'Lease FOR datatraj 8', NULL, NULL),
(9, 1, 9, '2026-12-25', 100.00, 'due', NULL, NULL, '2026-12-16 07:41:51', '2026-12-16 07:41:51', 'Lease FOR datatraj 9', NULL, NULL),
(10, 1, 10, '2026-12-26', 100.00, 'due', NULL, NULL, '2026-12-16 07:41:51', '2026-12-16 07:41:51', 'Lease FOR datatraj 10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `vehicle_sales_order_id` bigint(20) UNSIGNED NOT NULL,
  `created_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `invoice_number` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `method` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date NOT NULL,
  `currency` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'TZS',
  `subtotal` decimal(14,2) NOT NULL,
  `discount_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(14,2) NOT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `terms` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'issued',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `organisation_id`, `agency_id`, `vehicle_sales_order_id`, `created_by_user_id`, `invoice_number`, `name`, `method`, `invoice_date`, `due_date`, `currency`, `subtotal`, `discount_amount`, `tax_rate`, `tax_amount`, `total_amount`, `notes`, `terms`, `attachment_path`, `attachment_name`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 1, 1, 'INV-2026-101', 'Malimwendo City E2 Invoice', 'Bank Transfer', '2026-12-18', '2027-01-01', 'TZS', 7400000.00, 200000.00, 18.00, 1296000.00, 8496000.00, 'Payable by bank transfer to the KasiEV collection account.', '[\"delivery_14_days\",\"warranty_12_month\",\"reg_insurance\"]', NULL, NULL, 'issued', '2026-12-16 01:18:01', '2026-12-16 01:18:01');

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `model` varchar(120) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_price` decimal(14,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoice_items`
--

INSERT INTO `invoice_items` (`id`, `invoice_id`, `name`, `model`, `quantity`, `unit_price`, `created_at`, `updated_at`) VALUES
(1, 1, 'KasiEV City E2 · T482DKM', 'MM City E2', 1, 7400000.00, '2026-12-16 01:18:01', '2026-12-16 01:18:01');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leases`
--

CREATE TABLE `leases` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `driver_id` bigint(20) UNSIGNED NOT NULL,
  `vehicle_id` bigint(20) UNSIGNED NOT NULL,
  `created_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `lease_number` varchar(80) NOT NULL,
  `total_amount` decimal(14,2) NOT NULL,
  `daily_installment` decimal(12,2) NOT NULL,
  `installment_count` smallint(5) UNSIGNED NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `delivered_at` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(150) DEFAULT NULL,
  `plan` varchar(60) DEFAULT NULL,
  `frequency` varchar(30) DEFAULT NULL,
  `agreement_date` date DEFAULT NULL,
  `deposit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `grace_days` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `method` varchar(60) DEFAULT NULL,
  `rationale` varchar(150) DEFAULT NULL,
  `disclosure_version` varchar(100) DEFAULT NULL,
  `disclosure_date` date DEFAULT NULL,
  `first_due_date` date DEFAULT NULL,
  `fee_disclosure` text DEFAULT NULL,
  `ownership_terms` text DEFAULT NULL,
  `early_settlement` text DEFAULT NULL,
  `default_terms` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leases`
--

INSERT INTO `leases` (`id`, `organisation_id`, `agency_id`, `driver_id`, `vehicle_id`, `created_by_user_id`, `lease_number`, `total_amount`, `daily_installment`, `installment_count`, `start_date`, `end_date`, `delivered_at`, `status`, `created_at`, `updated_at`, `name`, `plan`, `frequency`, `agreement_date`, `deposit`, `grace_days`, `method`, `rationale`, `disclosure_version`, `disclosure_date`, `first_due_date`, `fee_disclosure`, `ownership_terms`, `early_settlement`, `default_terms`, `notes`, `attachment_path`, `attachment_name`) VALUES
(1, 1, 2, 1, 1, 3, 'LEASE-4533', 1000.00, 100.00, 10, '2026-12-17', '2026-12-26', '2026-12-17', 'active', '2026-12-16 07:29:02', '2026-12-16 07:41:51', 'Lease FOR datatraj', '24 months', 'Daily', '2026-12-16', 0.00, 3, 'M-Pesa', 'asd', 'v1.2', '2026-12-16', '2026-12-17', 'asd', 'asd', 'asd', 'asd', NULL, 'agreement-documents/89U1oQ0FWbI0KrCEdtLjL2gtO00B3Qf4df6RHtIC.jpg', 'file_example_JPG_100kB.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `memberships`
--

CREATE TABLE `memberships` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `agency_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `joined_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `memberships`
--

INSERT INTO `memberships` (`id`, `user_id`, `organisation_id`, `agency_id`, `status`, `joined_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, 'active', '2026-12-10 01:30:26', '2026-12-10 01:30:26', '2026-12-10 01:56:52'),
(2, 2, 1, 1, 'active', '2026-12-16 00:54:54', '2026-12-16 00:54:54', '2026-12-16 00:54:54'),
(3, 3, 1, 2, 'active', '2026-12-16 00:55:09', '2026-12-16 00:55:09', '2026-12-16 00:55:09'),
(4, 4, 1, 2, 'active', '2026-12-16 07:22:37', '2026-12-16 07:22:37', '2026-12-16 07:22:37');

-- --------------------------------------------------------

--
-- Table structure for table `membership_role`
--

CREATE TABLE `membership_role` (
  `membership_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `membership_role`
--

INSERT INTO `membership_role` (`membership_id`, `role_id`) VALUES
(1, 1),
(2, 2),
(3, 2),
(4, 3);

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_12_10_063905_create_personal_access_tokens_table', 1),
(5, '2026_12_10_063911_create_organisations_table', 1),
(6, '2026_12_10_063916_create_regions_table', 1),
(7, '2026_12_10_063921_add_kasiev_account_fields_to_users_table', 1),
(8, '2026_12_10_064014_create_roles_and_permissions_tables', 1),
(9, '2026_12_10_064022_create_agencies_and_memberships_tables', 1),
(10, '2026_12_10_064030_create_agent_and_driver_applications_tables', 1),
(11, '2026_12_10_064046_create_drivers_table', 1),
(12, '2026_12_10_064053_create_auth_sessions_table', 1),
(13, '2026_12_10_064100_create_audit_events_table', 1),
(14, '2026_12_10_065059_allow_global_memberships_for_superadmins', 2),
(15, '2026_12_10_073743_add_applicant_password_hash_to_applications_table', 3),
(16, '2026_12_10_081018_add_driver_enrollment_fields_to_applications_table', 4),
(17, '2026_12_10_085341_add_pin_hash_to_users_table', 5),
(18, '2026_12_10_085342_create_driver_operations_tables', 5),
(19, '2026_12_10_091254_add_address_and_license_document_to_drivers_table', 6),
(20, '2026_12_10_092610_remove_pin_hash_from_users_table', 7),
(21, '2026_12_10_113154_create_vehicle_agency_assignments_table', 8),
(22, '2026_12_10_130001_create_vehicle_quotations_table', 9),
(23, '2026_12_10_130003_create_vehicle_quotation_items_table', 9),
(24, '2026_12_10_130004_create_vehicle_sales_orders_table', 9),
(25, '2026_12_10_133101_convert_vehicle_quotation_items_to_model_quantities', 10),
(26, '2026_12_10_141502_create_notifications_table', 11),
(27, '2026_12_10_142322_add_reminder_sent_at_to_installments_table', 11),
(28, '2026_12_14_120955_add_frontend_form_fields_to_kasiev_records', 12),
(29, '2026_12_14_132211_add_agency_operations_module_fields', 13),
(30, '2026_12_14_150000_create_clearance_records_table', 14),
(31, '2026_12_14_153000_create_agent_contracts_table', 15),
(32, '2026_12_14_160000_create_handover_records_table', 16),
(33, '2026_12_14_170000_create_reconciliation_records_table', 17),
(34, '2026_12_15_072000_add_support_and_location_masters', 18),
(35, '2026_12_15_072934_add_frontend_user_profile_fields_to_users_table', 19),
(36, '2026_12_15_074958_create_vehicle_manufacturers_and_models_tables', 20),
(37, '2026_12_16_110524_make_lease_dates_nullable_until_handover', 21),
(38, '2026_12_17_065916_add_pesapal_fields_to_payments_table', 22),
(39, '2026_12_17_075307_add_pesapal_checkout_url_to_payments_table', 23),
(40, '2026_12_17_100239_add_installment_id_to_payments_table', 24),
(41, '2026_12_17_104530_add_driver_submitted_at_to_payments_table', 25);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) UNSIGNED NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `organisations`
--

CREATE TABLE `organisations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `legal_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `timezone` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Africa/Dar_es_Salaam',
  `currency` char(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'TZS',
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `organisations`
--

INSERT INTO `organisations` (`id`, `name`, `legal_name`, `slug`, `email`, `phone`, `status`, `timezone`, `currency`, `settings`, `created_at`, `updated_at`) VALUES
(1, 'KasiEV', NULL, 'kasiev', NULL, NULL, 'active', 'Africa/Dar_es_Salaam', 'TZS', NULL, '2026-12-10 01:56:52', '2026-12-10 01:56:52');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `driver_id` bigint(20) UNSIGNED DEFAULT NULL,
  `lease_id` bigint(20) UNSIGNED DEFAULT NULL,
  `installment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `invoice_id` bigint(20) UNSIGNED DEFAULT NULL,
  `submitted_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewed_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `installments_covered` smallint(5) UNSIGNED NOT NULL,
  `due_through` date NOT NULL,
  `payment_method` varchar(30) NOT NULL,
  `source` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `reference` varchar(120) DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL,
  `driver_submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(150) DEFAULT NULL,
  `payer` varchar(150) DEFAULT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'TZS',
  `payment_date` date DEFAULT NULL,
  `settled_date` date DEFAULT NULL,
  `method` varchar(60) DEFAULT NULL,
  `channel` varchar(60) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `pesapal_tracking_id` varchar(255) DEFAULT NULL,
  `pesapal_status` varchar(30) DEFAULT NULL,
  `pesapal_checkout_url` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `organisation_id`, `agency_id`, `driver_id`, `lease_id`, `installment_id`, `invoice_id`, `submitted_by_user_id`, `reviewed_by_user_id`, `amount`, `installments_covered`, `due_through`, `payment_method`, `source`, `status`, `reference`, `review_note`, `submitted_at`, `driver_submitted_at`, `reviewed_at`, `created_at`, `updated_at`, `name`, `payer`, `currency`, `payment_date`, `settled_date`, `method`, `channel`, `notes`, `attachment_path`, `attachment_name`, `pesapal_tracking_id`, `pesapal_status`, `pesapal_checkout_url`) VALUES
(9, 1, 2, 1, 1, 1, NULL, 4, 3, 100.00, 1, '2026-12-17', 'pesapal', 'driver_app', 'paid', 'KASIEVPAYHJOQT6WZJ8N4KEIBA1VKJERW', 'Yes We recive the payment', '2026-12-17 05:25:19', '2026-12-17 05:26:16', '2026-12-17 05:27:11', '2026-12-17 05:25:19', '2026-12-17 05:27:11', NULL, NULL, 'TZS', NULL, NULL, NULL, NULL, NULL, 'payment-documents/nygx8NiovyXqp0DIrgt4VYfDAvZK4bkarl8NPkYG.jpg', 'file_example_JPG_100kB.jpg', 'b3a5e5ce-ac0e-4f7b-a8a4-d9892601029e', 'COMPLETED', 'https://cybqa.pesapal.com/pesapaliframe/PesapalIframe3/Index?OrderTrackingId=b3a5e5ce-ac0e-4f7b-a8a4-d9892601029e');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `code`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'manage_organisations', 'Manage organisations', NULL, '2026-12-10 01:18:23', '2026-12-10 01:18:23'),
(2, 'manage_agencies', 'Manage agencies', NULL, '2026-12-10 01:18:23', '2026-12-10 01:18:23'),
(3, 'manage_agency_users', 'Manage agency users', NULL, '2026-12-10 01:18:23', '2026-12-10 01:18:23'),
(4, 'manage_drivers', 'Manage drivers', NULL, '2026-12-10 01:18:23', '2026-12-10 01:18:23'),
(5, 'review_applications', 'Review applications', NULL, '2026-12-10 01:18:23', '2026-12-10 01:18:23'),
(6, 'manage_collections', 'Record and review daily collections', NULL, '2026-12-10 01:18:23', '2026-12-10 01:18:23'),
(7, 'view_own_profile', 'View own driver profile', NULL, '2026-12-10 01:18:23', '2026-12-10 01:18:23'),
(8, 'submit_own_payment', 'Submit own daily payment', NULL, '2026-12-10 01:18:23', '2026-12-10 01:18:23'),
(9, 'view_own_payment_history', 'View own payment history', NULL, '2026-12-10 01:18:23', '2026-12-10 01:18:23'),
(10, 'agents.read', 'View Agent applications', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(11, 'agents.write', 'Create and edit Agent applications', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(12, 'agents.approve', 'Approve Agent applications', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(13, 'agents.export', 'Export Agent applications', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(14, 'vehicles.read', 'View Vehicle inventory', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(15, 'vehicles.write', 'Create and edit Vehicle inventory', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(16, 'vehicles.approve', 'Approve Vehicle inventory', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(17, 'vehicles.export', 'Export Vehicle inventory', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(18, 'quotes.read', 'View Quotations', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(19, 'quotes.write', 'Create and edit Quotations', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(20, 'quotes.approve', 'Approve Quotations', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(21, 'quotes.export', 'Export Quotations', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(22, 'sales.read', 'View Sales orders', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(23, 'sales.write', 'Create and edit Sales orders', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(24, 'sales.approve', 'Approve Sales orders', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(25, 'sales.export', 'Export Sales orders', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(26, 'invoices.read', 'View Invoices', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(27, 'invoices.write', 'Create and edit Invoices', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(28, 'invoices.approve', 'Approve Invoices', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(29, 'invoices.export', 'Export Invoices', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(30, 'drivers.read', 'View Drivers and verification', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(31, 'drivers.write', 'Create and edit Drivers and verification', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(32, 'drivers.approve', 'Approve Drivers and verification', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(33, 'drivers.export', 'Export Drivers and verification', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(34, 'agreements.read', 'View Lease agreements', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(35, 'agreements.write', 'Create and edit Lease agreements', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(36, 'agreements.approve', 'Approve Lease agreements', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(37, 'agreements.export', 'Export Lease agreements', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(38, 'handovers.read', 'View Vehicle handovers', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(39, 'handovers.write', 'Create and edit Vehicle handovers', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(40, 'handovers.approve', 'Approve Vehicle handovers', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(41, 'handovers.export', 'Export Vehicle handovers', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(42, 'clearance.read', 'View Clearance and ownership', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(43, 'clearance.write', 'Create and edit Clearance and ownership', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(44, 'clearance.approve', 'Approve Clearance and ownership', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(45, 'clearance.export', 'Export Clearance and ownership', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(46, 'contracts.read', 'View ENERSCI–Agent contracts', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(47, 'contracts.write', 'Create and edit ENERSCI–Agent contracts', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(48, 'contracts.approve', 'Approve ENERSCI–Agent contracts', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(49, 'contracts.export', 'Export ENERSCI–Agent contracts', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(50, 'installments.read', 'View Instalment schedule', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(51, 'installments.write', 'Create and edit Instalment schedule', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(52, 'installments.approve', 'Approve Instalment schedule', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(53, 'installments.export', 'Export Instalment schedule', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(54, 'payments.read', 'View Payments and receipts', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(55, 'payments.write', 'Create and edit Payments and receipts', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(56, 'payments.approve', 'Approve Payments and receipts', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(57, 'payments.export', 'Export Payments and receipts', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(58, 'reconciliation.read', 'View Reconciliation', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(59, 'reconciliation.write', 'Create and edit Reconciliation', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(60, 'reconciliation.approve', 'Approve Reconciliation', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(61, 'reconciliation.export', 'Export Reconciliation', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(62, 'arrears.read', 'View Arrears and recovery', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(63, 'arrears.write', 'Create and edit Arrears and recovery', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(64, 'arrears.approve', 'Approve Arrears and recovery', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(65, 'arrears.export', 'Export Arrears and recovery', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(66, 'support.read', 'View Support tickets', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(67, 'support.write', 'Create and edit Support tickets', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(68, 'support.approve', 'Approve Support tickets', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(69, 'support.export', 'Export Support tickets', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(70, 'users.read', 'View Users', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(71, 'users.write', 'Create and edit Users', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(72, 'users.approve', 'Approve Users', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(73, 'users.export', 'Export Users', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(74, 'audit.read', 'View Audit trail', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(75, 'audit.export', 'Export Audit trail', NULL, '2026-12-17 01:22:47', '2026-12-17 01:22:47');

-- --------------------------------------------------------

--
-- Table structure for table `permission_role`
--

CREATE TABLE `permission_role` (
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `permission_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permission_role`
--

INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(1, 8),
(1, 9),
(1, 10),
(1, 11),
(1, 12),
(1, 13),
(1, 14),
(1, 15),
(1, 16),
(1, 17),
(1, 18),
(1, 19),
(1, 20),
(1, 21),
(1, 22),
(1, 23),
(1, 24),
(1, 25),
(1, 26),
(1, 27),
(1, 28),
(1, 29),
(1, 30),
(1, 31),
(1, 32),
(1, 33),
(1, 34),
(1, 35),
(1, 36),
(1, 37),
(1, 38),
(1, 39),
(1, 40),
(1, 41),
(1, 42),
(1, 43),
(1, 44),
(1, 45),
(1, 46),
(1, 47),
(1, 48),
(1, 49),
(1, 50),
(1, 51),
(1, 52),
(1, 53),
(1, 54),
(1, 55),
(1, 56),
(1, 57),
(1, 58),
(1, 59),
(1, 60),
(1, 61),
(1, 62),
(1, 63),
(1, 64),
(1, 65),
(1, 66),
(1, 67),
(1, 68),
(1, 69),
(1, 70),
(1, 71),
(1, 72),
(1, 73),
(1, 74),
(1, 75),
(2, 3),
(2, 4),
(2, 6),
(2, 30),
(2, 31),
(2, 32),
(2, 33),
(2, 34),
(2, 35),
(2, 36),
(2, 37),
(2, 38),
(2, 39),
(2, 40),
(2, 41),
(2, 42),
(2, 43),
(2, 44),
(2, 45),
(2, 50),
(2, 53),
(2, 54),
(2, 55),
(2, 56),
(2, 57),
(2, 58),
(2, 59),
(2, 60),
(2, 61),
(2, 62),
(2, 63),
(2, 64),
(2, 65),
(2, 66),
(2, 67),
(2, 68),
(2, 69),
(2, 70),
(2, 71),
(2, 72),
(2, 73),
(3, 7),
(3, 8),
(3, 9),
(3, 34),
(3, 37),
(3, 50),
(3, 53),
(3, 54),
(3, 55),
(3, 56),
(3, 57),
(3, 66),
(3, 67),
(3, 68),
(3, 69),
(4, 4),
(4, 30),
(4, 31),
(4, 32),
(4, 33),
(4, 34),
(4, 35),
(4, 36),
(4, 37),
(4, 38),
(4, 39),
(4, 40),
(4, 41),
(4, 42),
(4, 43),
(4, 44),
(4, 45),
(4, 50),
(4, 53),
(4, 54),
(4, 57),
(4, 62),
(4, 65),
(4, 66),
(4, 69),
(5, 6),
(5, 50),
(5, 53),
(5, 54),
(5, 55),
(5, 56),
(5, 57),
(5, 58),
(5, 61),
(5, 62),
(5, 63),
(5, 64),
(5, 65),
(5, 66),
(5, 67),
(5, 68),
(5, 69),
(6, 10),
(6, 13),
(6, 14),
(6, 17),
(6, 18),
(6, 21),
(6, 22),
(6, 25),
(6, 26),
(6, 29),
(6, 30),
(6, 33),
(6, 34),
(6, 37),
(6, 54),
(6, 57),
(6, 58),
(6, 61),
(6, 62),
(6, 65),
(7, 2),
(7, 10),
(7, 11),
(7, 12),
(7, 13),
(7, 14),
(7, 15),
(7, 16),
(7, 17),
(7, 18),
(7, 19),
(7, 20),
(7, 21),
(7, 22),
(7, 23),
(7, 24),
(7, 25),
(7, 26),
(7, 27),
(7, 28),
(7, 29),
(8, 4),
(8, 5),
(8, 10),
(8, 11),
(8, 12),
(8, 13),
(8, 30),
(8, 31),
(8, 32),
(8, 33),
(8, 34),
(8, 37),
(8, 42),
(8, 43),
(8, 44),
(8, 45),
(8, 46),
(8, 49),
(9, 6),
(9, 22),
(9, 25),
(9, 26),
(9, 29),
(9, 50),
(9, 53),
(9, 54),
(9, 55),
(9, 56),
(9, 57),
(9, 58),
(9, 59),
(9, 60),
(9, 61),
(9, 62),
(9, 63),
(9, 64),
(9, 65),
(10, 14),
(10, 15),
(10, 16),
(10, 17),
(10, 38),
(10, 39),
(10, 40),
(10, 41),
(11, 30),
(11, 33),
(11, 66),
(11, 67),
(11, 68),
(11, 69),
(12, 22),
(12, 25),
(12, 26),
(12, 29),
(12, 34),
(12, 37),
(12, 54),
(12, 57),
(12, 58),
(12, 61),
(12, 74),
(12, 75);

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 'App\\Models\\User', 1, 'Postman', '249ad6c0733cb281b65bc03d0af2ff95bfc7d4c1940111b48db7ec246cd53fc7', '[\"*\"]', '2026-12-10 04:03:16', NULL, '2026-12-10 01:45:35', '2026-12-10 04:03:16'),
(5, 'App\\Models\\User', 1, 'Postman', '1e1a898edb6e8f4c8db13f8f16563d6840a8041da0520ac1e28d33e786b43dea', '[\"*\"]', '2026-12-10 09:02:10', NULL, '2026-12-10 05:18:45', '2026-12-10 09:02:10'),
(20, 'App\\Models\\User', 1, 'KasiEV Web Portal', '3e6c9ef8488ea95036f4aec84865f5e0d230ffb408df2c026eaea2424c0f1d3e', '[\"*\"]', '2026-12-16 01:55:56', NULL, '2026-12-16 01:10:38', '2026-12-16 01:55:56'),
(21, 'App\\Models\\User', 2, 'KasiEV Web Portal', '49eb0aa6115cf3250a30c841395ecf1d86391fe4f0343861ddeda087fbf5fb4e', '[\"*\"]', '2026-12-16 04:44:41', NULL, '2026-12-16 01:56:21', '2026-12-16 04:44:41'),
(23, 'App\\Models\\User', 4, 'KasiEV Driver App', '847df7fc898d16b3613b42742ba539a9db1cbca6f50ffdf40b219ac79d4ed65c', '[\"*\"]', NULL, NULL, '2026-12-16 07:22:37', '2026-12-16 07:22:37'),
(29, 'App\\Models\\User', 3, 'KasiEV Web Portal', '8ebc7310b4bcc3f72a78092adc8908350f12e05069c5e7a7551637f9e95ea426', '[\"*\"]', '2026-12-17 05:48:00', NULL, '2026-12-17 04:59:16', '2026-12-17 05:48:00'),
(30, 'App\\Models\\User', 1, 'KasiEV Web Portal', '3f950319706a6cf05a034e72e2e8b721420c6d47beee6af8e667dc63aa03cacb', '[\"*\"]', '2026-12-17 07:45:43', NULL, '2026-12-17 07:02:58', '2026-12-17 07:45:43'),
(33, 'App\\Models\\User', 3, 'KasiEV Web Portal', 'dbdd0d1f9c6074c5eb7cd166378010d62a597d0d41a74ae15b311b756d698032', '[\"*\"]', '2026-12-17 23:16:31', NULL, '2026-12-17 23:04:35', '2026-12-17 23:16:31');

-- --------------------------------------------------------

--
-- Table structure for table `reconciliation_records`
--

CREATE TABLE `reconciliation_records` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `payment_id` bigint(20) UNSIGNED NOT NULL,
  `created_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `statement` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `settlement_date` date DEFAULT NULL,
  `payment_channel` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_method` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_reference` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` date NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `variance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audit` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'review',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `regions`
--

CREATE TABLE `regions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `code` varchar(20) DEFAULT NULL,
  `country_code` char(2) NOT NULL DEFAULT 'TZ',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `regions`
--

INSERT INTO `regions` (`id`, `name`, `active`, `code`, `country_code`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Dar es Salaam', 1, NULL, 'TZ', 1, '2026-12-16 00:27:41', '2026-12-16 00:27:41'),
(2, 'Dodoma', 1, NULL, 'TZ', 1, '2026-12-16 00:28:04', '2026-12-16 00:28:04'),
(3, 'Arusha', 1, NULL, 'TZ', 1, '2026-12-16 00:28:14', '2026-12-16 00:28:14'),
(4, 'Mwanza', 1, NULL, 'TZ', 1, '2026-12-16 00:28:25', '2026-12-16 00:28:25'),
(5, 'Morogoro', 1, NULL, 'TZ', 1, '2026-12-16 00:28:36', '2026-12-16 00:28:36'),
(6, 'Tanga', 1, NULL, 'TZ', 1, '2026-12-16 00:28:45', '2026-12-16 00:28:45'),
(7, 'Mbeya', 1, NULL, 'TZ', 1, '2026-12-16 00:28:56', '2026-12-16 00:28:56'),
(8, 'Kilimanjaro', 1, NULL, 'TZ', 1, '2026-12-16 00:29:05', '2026-12-16 00:29:05');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `organisation_id`, `name`, `slug`, `description`, `is_system`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Superadmin / Organisation Management', 'superadmin', 'Organisation records in authorised modules', 1, '2026-12-10 01:18:23', '2026-12-17 01:22:47'),
(2, NULL, 'Agent Admin / Owner', 'agent-admin-owner', 'Own agency records only', 1, '2026-12-10 01:18:23', '2026-12-17 01:22:47'),
(3, NULL, 'Driver', 'driver', 'Own records only', 1, '2026-12-10 01:18:23', '2026-12-17 01:22:47'),
(4, NULL, 'Manager', 'agent-manager', 'Own agency records only', 1, '2026-12-10 04:53:22', '2026-12-17 01:22:47'),
(5, NULL, 'Collection Agent', 'collection-agent', 'Own agency records only', 1, '2026-12-10 04:53:22', '2026-12-17 01:22:47'),
(6, NULL, 'ENERSCI Management', 'management', 'Organisation records in authorised modules', 1, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(7, NULL, 'Sales Officer', 'sales-officer', 'Organisation records in authorised modules', 1, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(8, NULL, 'Verification Officer', 'verification-officer', 'Organisation records in authorised modules', 1, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(9, NULL, 'Finance Officer', 'finance-officer', 'Organisation records in authorised modules', 1, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(10, NULL, 'Fleet Supervisor', 'fleet-supervisor', 'Organisation records in authorised modules', 1, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(11, NULL, 'Support Officer', 'support-officer', 'Organisation records in authorised modules', 1, '2026-12-17 01:22:47', '2026-12-17 01:22:47'),
(12, NULL, 'Auditor', 'auditor', 'Organisation records in authorised modules', 1, '2026-12-17 01:22:47', '2026-12-17 01:22:47');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_categories`
--

CREATE TABLE `support_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `support_categories`
--

INSERT INTO `support_categories` (`id`, `name`, `active`, `created_at`, `updated_at`) VALUES
(1, 'Payments', 1, '2026-12-16 00:30:18', '2026-12-16 00:30:18'),
(2, 'Lease', 1, '2026-12-16 00:30:28', '2026-12-16 00:30:28'),
(3, 'Breakdown', 1, '2026-12-16 00:30:37', '2026-12-16 00:30:37'),
(4, 'Accident', 1, '2026-12-16 00:30:47', '2026-12-16 00:30:47'),
(5, 'Theft', 1, '2026-12-16 00:30:55', '2026-12-16 00:30:55'),
(6, 'Account access', 1, '2026-12-16 00:31:08', '2026-12-16 00:31:08'),
(7, 'Vehicle service', 1, '2026-12-16 00:31:22', '2026-12-16 00:31:22'),
(8, 'request', 1, '2026-12-16 00:31:30', '2026-12-16 00:31:30'),
(9, 'Others', 1, '2026-12-16 00:31:37', '2026-12-16 00:31:37');

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `created_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `due_date` date NOT NULL,
  `priority` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Medium',
  `source` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assignee` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `response` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `resolved_date` date DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audit` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `support_tickets`
--

INSERT INTO `support_tickets` (`id`, `organisation_id`, `agency_id`, `category_id`, `created_by_user_id`, `code`, `name`, `contact`, `due_date`, `priority`, `source`, `assignee`, `response`, `resolved_date`, `notes`, `attachment_path`, `attachment_name`, `audit`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 4, 3, 'SUP-000001', 'Tester', '+255712345678', '2026-12-19', 'Critical', 'Web portal', 'Dattaraj', 'Yes', '2026-12-17', 'asdasd', NULL, NULL, '[{\"date\":\"2026-12-17 12:40:11\",\"actor\":\"Juma Mwakyusa\",\"action\":\"support.opened\",\"before\":\"\\u2014\",\"after\":\"open\",\"notes\":\"asdasd\"},{\"date\":\"2026-12-17 12:40:56\",\"actor\":\"Enersci\",\"action\":\"support.updated\",\"before\":\"open\",\"after\":\"open\",\"notes\":\"asdasd\"},{\"date\":\"2026-12-17 12:41:22\",\"actor\":\"Enersci\",\"action\":\"support.updated\",\"before\":\"open\",\"after\":\"open\",\"notes\":\"asdasd\"},{\"date\":\"2026-12-17 12:41:23\",\"actor\":\"Enersci\",\"action\":\"support.assigned\",\"before\":\"open\",\"after\":\"assigned\",\"notes\":null},{\"date\":\"2026-12-17 12:41:35\",\"actor\":\"Enersci\",\"action\":\"support.updated\",\"before\":\"assigned\",\"after\":\"assigned\",\"notes\":\"asdasd\"},{\"date\":\"2026-12-17 12:41:37\",\"actor\":\"Enersci\",\"action\":\"support.complete\",\"before\":\"assigned\",\"after\":\"complete\",\"notes\":null}]', 'complete', '2026-12-17 07:10:11', '2026-12-17 07:11:37'),
(2, 1, 2, 9, 3, 'SUP-000002', 'Supports 1', '+255712345678', '2026-12-17', 'Critical', 'Web portal', 'Enersci', 'Test', '2026-12-17', 'TEst', 'support-documents/zYsU2zdpXqw7zW2sCGIj1NGLDaK4A1ZBrdNj8Vet.pdf', 'handover-1.pdf', '[{\"date\":\"2026-12-17 12:46:10\",\"actor\":\"Juma Mwakyusa\",\"action\":\"support.opened\",\"before\":\"\\u2014\",\"after\":\"open\",\"notes\":\"TEst\"},{\"date\":\"2026-12-17 12:47:41\",\"actor\":\"Enersci\",\"action\":\"support.updated\",\"before\":\"open\",\"after\":\"open\",\"notes\":\"TEst\"},{\"date\":\"2026-12-17 12:47:43\",\"actor\":\"Enersci\",\"action\":\"support.complete\",\"before\":\"open\",\"after\":\"complete\",\"notes\":null}]', 'complete', '2026-12-17 07:16:10', '2026-12-17 07:17:43');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `preferred_locale` varchar(10) NOT NULL DEFAULT 'en',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `first_name` varchar(150) DEFAULT NULL,
  `last_name` varchar(150) DEFAULT NULL,
  `employee_id` varchar(150) DEFAULT NULL,
  `organization` varchar(150) DEFAULT NULL,
  `department` varchar(150) DEFAULT NULL,
  `job_title` varchar(150) DEFAULT NULL,
  `branch` varchar(150) DEFAULT NULL,
  `manager` varchar(150) DEFAULT NULL,
  `timezone` varchar(150) DEFAULT NULL,
  `region_id` bigint(20) UNSIGNED DEFAULT NULL,
  `mfa_status` varchar(20) NOT NULL DEFAULT 'Pending',
  `account_locked` tinyint(1) NOT NULL DEFAULT 0,
  `start_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `email_verified_at`, `password`, `status`, `preferred_locale`, `last_login_at`, `remember_token`, `created_at`, `updated_at`, `first_name`, `last_name`, `employee_id`, `organization`, `department`, `job_title`, `branch`, `manager`, `timezone`, `region_id`, `mfa_status`, `account_locked`, `start_date`, `notes`) VALUES
(1, 'Enersci', 'superadmin@gmail.com', NULL, NULL, '$2y$10$8SZfIpkqkkqdqFbRKRoZT.ADHcpla.ldnx5NeJA/IOqUccFwweryO', 'active', 'en', '2026-12-17 07:02:58', NULL, '2026-12-10 01:30:26', '2026-12-17 07:02:58', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Pending', 0, NULL, NULL),
(2, 'Neema Kimaro', 'agent2@gmail.com', '+255754222005', NULL, '$2y$12$6fc/Z2ANSSk8lCXwYe6Wx.1lTy9NZisrWmgcFerApXWINHxlcsbCK', 'active', 'en', '2026-12-17 04:57:11', NULL, '2026-12-16 00:54:54', '2026-12-17 04:57:11', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Pending', 0, NULL, NULL),
(3, 'Juma Mwakyusa', 'agent@gmail.com', '+255712345001', NULL, '$2y$12$6fc/Z2ANSSk8lCXwYe6Wx.1lTy9NZisrWmgcFerApXWINHxlcsbCK', 'active', 'en', '2026-12-17 23:04:34', NULL, '2026-12-16 00:55:09', '2026-12-17 23:04:34', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Pending', 0, NULL, NULL),
(4, 'Dattaraj', 'dattaraj@nimapinfotech.com', '+255712345678', NULL, '$2y$12$6fc/Z2ANSSk8lCXwYe6Wx.1lTy9NZisrWmgcFerApXWINHxlcsbCK', 'active', 'en', '2026-12-17 04:52:41', NULL, '2026-12-16 07:22:36', '2026-12-17 04:52:41', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Pending', 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vehicles`
--

CREATE TABLE `vehicles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reserved_for_quotation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reserved_for_quotation_item_id` bigint(20) UNSIGNED DEFAULT NULL,
  `registration_number` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `manufacturer` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `manufacturer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `model` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint(20) UNSIGNED DEFAULT NULL,
  `vin` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `year` smallint(5) UNSIGNED DEFAULT NULL,
  `registration_state` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registration_document_reference` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vehicle_use` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `motor_kw` decimal(8,1) DEFAULT NULL,
  `battery_serial` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payload_kg` int(10) UNSIGNED DEFAULT NULL,
  `battery_percentage` tinyint(3) UNSIGNED DEFAULT NULL,
  `odometer_km` int(10) UNSIGNED DEFAULT NULL,
  `condition` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `region_id` bigint(20) UNSIGNED DEFAULT NULL,
  `supplier` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `warranty_expiry` date DEFAULT NULL,
  `amount` decimal(14,2) DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gallery_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicles`
--

INSERT INTO `vehicles` (`id`, `organisation_id`, `agency_id`, `reserved_for_quotation_id`, `reserved_for_quotation_item_id`, `registration_number`, `manufacturer`, `manufacturer_id`, `model`, `model_id`, `vin`, `color`, `status`, `created_at`, `updated_at`, `name`, `year`, `registration_state`, `registration_document_reference`, `vehicle_use`, `motor_kw`, `battery_serial`, `payload_kg`, `battery_percentage`, `odometer_km`, `condition`, `region_id`, `supplier`, `warranty_expiry`, `amount`, `notes`, `attachment_path`, `attachment_name`, `gallery_paths`) VALUES
(1, 1, 2, NULL, NULL, 'T482DKM', 'KasiEV', 8, 'MM City E2', 16, 'KEV2026CITYE2000101', 'Lime Green', 'assigned', '2026-12-16 00:59:08', '2026-12-16 07:29:02', 'KasiEV City E2', 2026, 'Registered', 'TRA-RC-2026-558201', 'Commercial passenger hire', 7.5, 'BAT-KEV-26-00101', 350, 100, 12, 'Good', 1, 'Enersci Manufacturing Ltd', '2028-12-15', 7400000.00, 'Demo unit for the Dar es Salaam pilot.', NULL, NULL, NULL),
(2, 1, 1, NULL, NULL, 'T517EBN', 'KasiEV', 8, 'MM Cargo E3', 17, 'KEV2026CARGOE3000102', 'Ocean Blue', 'available', '2026-12-16 01:01:11', '2026-12-16 01:56:40', 'KasiEV Cargo E3', 2026, 'Registered', 'TRA-RC-2026-558340', 'Commercial goods', 10.0, 'BAT-KEV-26-00102', 750, 100, 25, 'New', 3, 'Enersci Manufacturing Ltd', '2028-12-15', 8900000.00, 'Demo unit for the Arusha pilot.', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_agency_assignments`
--

CREATE TABLE `vehicle_agency_assignments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `vehicle_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `vehicle_sales_order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `vehicle_quotation_item_id` bigint(20) UNSIGNED DEFAULT NULL,
  `assigned_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `contract_reference` varchar(120) DEFAULT NULL,
  `contract_start_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `assigned_at` timestamp NOT NULL,
  `returned_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vehicle_agency_assignments`
--

INSERT INTO `vehicle_agency_assignments` (`id`, `vehicle_id`, `agency_id`, `vehicle_sales_order_id`, `vehicle_quotation_item_id`, `assigned_by_user_id`, `contract_reference`, `contract_start_date`, `contract_end_date`, `notes`, `status`, `assigned_at`, `returned_at`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 1, 1, 3, 'SUPPLY-MAL-2026-001', '2026-12-01', '2027-12-19', 'Supply of one passenger e-trike under the pilot contract.', 'active', '2026-12-16 01:11:01', NULL, '2026-12-16 01:11:01', '2026-12-16 01:11:01'),
(2, 2, 1, 2, 2, 2, 'SUPPLY-ARU-2026-001', '2026-12-22', '2027-12-21', 'Supply of one cargo e-trike under the pilot contract.', 'active', '2026-12-16 01:56:40', NULL, '2026-12-16 01:56:40', '2026-12-16 01:56:40');

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_manufacturers`
--

CREATE TABLE `vehicle_manufacturers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vehicle_manufacturers`
--

INSERT INTO `vehicle_manufacturers` (`id`, `name`, `active`, `created_at`, `updated_at`) VALUES
(1, 'BYD', 1, '2026-12-16 00:31:56', '2026-12-16 00:31:56'),
(2, 'Nissan', 1, '2026-12-16 00:32:05', '2026-12-16 00:32:05'),
(3, 'Hyundai', 1, '2026-12-16 00:32:15', '2026-12-16 00:32:15'),
(4, 'Kia', 1, '2026-12-16 00:32:21', '2026-12-16 00:32:21'),
(5, 'Tata', 1, '2026-12-16 00:32:39', '2026-12-16 00:32:39'),
(6, 'MG', 1, '2026-12-16 00:32:47', '2026-12-16 00:32:47'),
(7, 'Tesla', 1, '2026-12-16 00:32:52', '2026-12-16 00:32:52'),
(8, 'KasiEV', 1, '2026-12-16 00:33:01', '2026-12-16 00:33:01');

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_models`
--

CREATE TABLE `vehicle_models` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `manufacturer_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vehicle_models`
--

INSERT INTO `vehicle_models` (`id`, `manufacturer_id`, `name`, `active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Dolphin', 1, '2026-12-16 00:33:16', '2026-12-16 00:33:16'),
(2, 1, 'Atto 3', 1, '2026-12-16 00:33:28', '2026-12-16 00:33:28'),
(3, 1, 'Seal', 1, '2026-12-16 00:33:39', '2026-12-16 00:33:39'),
(4, 2, 'Leaf', 1, '2026-12-16 00:33:56', '2026-12-16 00:33:56'),
(5, 2, 'Ariya', 1, '2026-12-16 00:34:10', '2026-12-16 00:34:10'),
(6, 3, 'Kona Electric', 1, '2026-12-16 00:34:47', '2026-12-16 00:34:47'),
(7, 3, 'IONIQ 5', 1, '2026-12-16 00:35:00', '2026-12-16 00:35:00'),
(8, 4, 'EV3', 1, '2026-12-16 00:35:15', '2026-12-16 00:35:15'),
(9, 4, 'EV6', 1, '2026-12-16 00:35:25', '2026-12-16 00:35:25'),
(10, 5, 'Tiago EV', 1, '2026-12-16 00:35:43', '2026-12-16 00:35:43'),
(11, 5, 'Nexon EV', 1, '2026-12-16 00:35:56', '2026-12-16 00:35:56'),
(12, 6, 'ZS EV', 1, '2026-12-16 00:36:12', '2026-12-16 00:36:12'),
(13, 6, 'MG4 EV', 1, '2026-12-16 00:36:32', '2026-12-16 00:36:32'),
(14, 7, 'Model 3', 1, '2026-12-16 00:39:12', '2026-12-16 00:39:12'),
(15, 7, 'Model Y', 1, '2026-12-16 00:39:27', '2026-12-16 00:39:27'),
(16, 8, 'MM City E2', 1, '2026-12-16 00:39:45', '2026-12-16 00:39:45'),
(17, 8, 'MM Cargo E3', 1, '2026-12-16 00:40:08', '2026-12-16 00:40:08');

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_quotations`
--

CREATE TABLE `vehicle_quotations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `created_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `decided_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quote_number` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `contract_reference` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `currency` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'TZS',
  `contract_start_date` date NOT NULL,
  `contract_end_date` date DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `subtotal` decimal(14,2) NOT NULL,
  `discount_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(14,2) NOT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `decision_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `sent_at` timestamp NULL DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `validity` smallint(5) UNSIGNED DEFAULT NULL,
  `terms` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicle_quotations`
--

INSERT INTO `vehicle_quotations` (`id`, `organisation_id`, `agency_id`, `created_by_user_id`, `decided_by_user_id`, `quote_number`, `contract_reference`, `currency`, `contract_start_date`, `contract_end_date`, `valid_until`, `subtotal`, `discount_amount`, `tax_rate`, `tax_amount`, `total_amount`, `notes`, `decision_note`, `status`, `sent_at`, `decided_at`, `created_at`, `updated_at`, `name`, `validity`, `terms`, `attachment_path`, `attachment_name`) VALUES
(1, 1, 2, 1, 3, 'QTE-2026-101', 'SUPPLY-MAL-2026-001', 'TZS', '2026-12-01', '2027-12-19', '2026-12-30', 7400000.00, 200000.00, 18.00, 1296000.00, 8496000.00, 'Supply of one passenger e-trike under the pilot contract.', NULL, 'approved', '2026-12-16 01:10:47', '2026-12-16 01:11:01', '2026-12-16 01:07:32', '2026-12-16 01:11:01', 'Malimwendo City E2 supply', 14, '[\"delivery_14_days\",\"warranty_12_month\",\"reg_insurance\"]', NULL, NULL),
(2, 1, 1, 1, 2, 'QTE-2026-002', 'SUPPLY-ARU-2026-001', 'TZS', '2026-12-22', '2027-12-21', '2026-12-30', 8900000.00, 0.00, 18.00, 1602000.00, 10502000.00, 'Supply of one cargo e-trike under the pilot contract.', NULL, 'approved', '2026-12-16 01:55:56', '2026-12-16 01:56:40', '2026-12-16 01:09:28', '2026-12-16 01:56:40', 'Arusha Cargo E3 supply', 14, '[\"delivery_14_days\",\"warranty_12_month\"]', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_quotation_items`
--

CREATE TABLE `vehicle_quotation_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `vehicle_quotation_id` bigint(20) UNSIGNED NOT NULL,
  `manufacturer` varchar(255) DEFAULT NULL,
  `model` varchar(255) NOT NULL,
  `quantity` smallint(5) UNSIGNED NOT NULL,
  `unit_price` decimal(14,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vehicle_quotation_items`
--

INSERT INTO `vehicle_quotation_items` (`id`, `vehicle_quotation_id`, `manufacturer`, `model`, `quantity`, `unit_price`, `created_at`, `updated_at`, `name`) VALUES
(1, 1, 'KasiEV', 'MM City E2', 1, 7400000.00, '2026-12-16 01:07:32', '2026-12-16 01:07:32', 'KasiEV City E2 · T482DKM'),
(2, 2, 'KasiEV', 'MM Cargo E3', 1, 8900000.00, '2026-12-16 01:09:28', '2026-12-16 01:09:28', 'KasiEV Cargo E3 · T517EBN');

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_sales_orders`
--

CREATE TABLE `vehicle_sales_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organisation_id` bigint(20) UNSIGNED NOT NULL,
  `agency_id` bigint(20) UNSIGNED NOT NULL,
  `vehicle_quotation_id` bigint(20) UNSIGNED NOT NULL,
  `initiated_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `completed_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_number` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `currency` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'TZS',
  `total_amount` decimal(14,2) NOT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `initiated_at` timestamp NOT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contract_reference` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `order_date` date DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `discount_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `terms` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicle_sales_orders`
--

INSERT INTO `vehicle_sales_orders` (`id`, `organisation_id`, `agency_id`, `vehicle_quotation_id`, `initiated_by_user_id`, `completed_by_user_id`, `order_number`, `currency`, `total_amount`, `status`, `initiated_at`, `completed_at`, `created_at`, `updated_at`, `name`, `contract_reference`, `order_date`, `delivery_date`, `discount_amount`, `tax_rate`, `tax_amount`, `notes`, `terms`, `attachment_path`, `attachment_name`) VALUES
(1, 1, 2, 1, 3, 3, 'SO-2026-01', 'TZS', 8496000.00, 'completed', '2026-12-16 01:11:01', '2026-12-16 01:11:01', '2026-12-16 01:11:01', '2026-12-16 01:14:32', 'Malimwendo City E2 order', 'SUPPLY-MAL-2026-001', '2026-12-17', '2026-12-26', 200000.00, 18.00, 1296000.00, 'Order confirmed after agency approval of QTE-2026-101.', '[\"delivery_14_days\",\"warranty_12_month\",\"reg_insurance\"]', NULL, NULL),
(2, 1, 1, 2, 2, 2, 'SO-00000002', 'TZS', 10502000.00, 'completed', '2026-12-16 01:56:40', '2026-12-16 01:56:40', '2026-12-16 01:56:40', '2026-12-16 01:56:40', 'Arusha Cargo E3 supply', 'SUPPLY-ARU-2026-001', '2026-12-16', NULL, 0.00, 0.00, 0.00, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_sales_order_items`
--

CREATE TABLE `vehicle_sales_order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `vehicle_sales_order_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `model` varchar(120) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_price` decimal(14,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vehicle_sales_order_items`
--

INSERT INTO `vehicle_sales_order_items` (`id`, `vehicle_sales_order_id`, `name`, `model`, `quantity`, `unit_price`, `created_at`, `updated_at`) VALUES
(2, 1, 'KasiEV City E2 · T482DKM', 'MM City E2', 1, 7400000.00, '2026-12-16 01:14:32', '2026-12-16 01:14:32'),
(3, 2, 'KasiEV Cargo E3 · T517EBN', 'MM Cargo E3', 1, 8900000.00, '2026-12-16 01:56:40', '2026-12-16 01:56:40');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `agencies`
--
ALTER TABLE `agencies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `agencies_region_id_foreign` (`region_id`),
  ADD KEY `agencies_organisation_id_name_index` (`organisation_id`,`name`),
  ADD KEY `agencies_status_index` (`status`);

--
-- Indexes for table `agent_contracts`
--
ALTER TABLE `agent_contracts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `agent_contracts_code_unique` (`code`),
  ADD KEY `agent_contracts_agency_id_foreign` (`agency_id`),
  ADD KEY `agent_contracts_created_by_user_id_foreign` (`created_by_user_id`),
  ADD KEY `agent_contracts_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
  ADD KEY `agent_contracts_organisation_id_status_date_index` (`organisation_id`,`status`,`date`),
  ADD KEY `agent_contracts_application_id_status_index` (`application_id`,`status`),
  ADD KEY `agent_contracts_status_index` (`status`);

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `applications_enrollment_token_hash_unique` (`enrollment_token_hash`),
  ADD KEY `applications_applicant_user_id_foreign` (`applicant_user_id`),
  ADD KEY `applications_submitted_by_user_id_foreign` (`submitted_by_user_id`),
  ADD KEY `applications_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
  ADD KEY `applications_organisation_id_type_status_index` (`organisation_id`,`type`,`status`),
  ADD KEY `applications_agency_id_type_status_index` (`agency_id`,`type`,`status`),
  ADD KEY `applications_type_index` (`type`),
  ADD KEY `applications_status_index` (`status`);

--
-- Indexes for table `arrears_records`
--
ALTER TABLE `arrears_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `arrears_records_organisation_id_foreign` (`organisation_id`),
  ADD KEY `arrears_records_driver_id_foreign` (`driver_id`),
  ADD KEY `arrears_records_lease_id_foreign` (`lease_id`),
  ADD KEY `arrears_records_created_by_user_id_foreign` (`created_by_user_id`),
  ADD KEY `arrears_records_agency_id_status_due_date_index` (`agency_id`,`status`,`due_date`),
  ADD KEY `arrears_records_status_index` (`status`);

--
-- Indexes for table `audit_events`
--
ALTER TABLE `audit_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_events_actor_id_foreign` (`actor_id`),
  ADD KEY `audit_events_organisation_id_created_at_index` (`organisation_id`,`created_at`),
  ADD KEY `audit_events_agency_id_created_at_index` (`agency_id`,`created_at`),
  ADD KEY `audit_events_subject_type_subject_id_index` (`subject_type`,`subject_id`);

--
-- Indexes for table `auth_sessions`
--
ALTER TABLE `auth_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `auth_sessions_token_hash_unique` (`token_hash`),
  ADD KEY `auth_sessions_user_id_expires_at_index` (`user_id`,`expires_at`),
  ADD KEY `auth_sessions_last_activity_at_index` (`last_activity_at`),
  ADD KEY `auth_sessions_expires_at_index` (`expires_at`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `clearance_records`
--
ALTER TABLE `clearance_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `clearance_records_code_unique` (`code`),
  ADD KEY `clearance_records_organisation_id_foreign` (`organisation_id`),
  ADD KEY `clearance_records_vehicle_id_foreign` (`vehicle_id`),
  ADD KEY `clearance_records_driver_id_foreign` (`driver_id`),
  ADD KEY `clearance_records_created_by_user_id_foreign` (`created_by_user_id`),
  ADD KEY `clearance_records_agency_id_status_date_index` (`agency_id`,`status`,`date`),
  ADD KEY `clearance_records_lease_id_status_index` (`lease_id`,`status`),
  ADD KEY `clearance_records_status_index` (`status`);

--
-- Indexes for table `districts`
--
ALTER TABLE `districts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `districts_name_unique` (`name`),
  ADD KEY `districts_active_index` (`active`);

--
-- Indexes for table `drivers`
--
ALTER TABLE `drivers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `drivers_organisation_id_driver_number_unique` (`organisation_id`,`driver_number`),
  ADD KEY `drivers_user_id_foreign` (`user_id`),
  ADD KEY `drivers_region_id_foreign` (`region_id`),
  ADD KEY `drivers_agency_id_status_index` (`agency_id`,`status`),
  ADD KEY `drivers_verification_status_index` (`verification_status`),
  ADD KEY `drivers_status_index` (`status`);

--
-- Indexes for table `driver_support_requests`
--
ALTER TABLE `driver_support_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `driver_support_requests_organisation_id_foreign` (`organisation_id`),
  ADD KEY `driver_support_requests_driver_id_foreign` (`driver_id`),
  ADD KEY `driver_support_requests_user_id_foreign` (`user_id`),
  ADD KEY `driver_support_requests_agency_id_status_created_at_index` (`agency_id`,`status`,`created_at`),
  ADD KEY `driver_support_requests_type_index` (`type`),
  ADD KEY `driver_support_requests_status_index` (`status`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indexes for table `handover_records`
--
ALTER TABLE `handover_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `handover_records_code_unique` (`code`),
  ADD KEY `handover_records_organisation_id_foreign` (`organisation_id`),
  ADD KEY `handover_records_vehicle_id_foreign` (`vehicle_id`),
  ADD KEY `handover_records_driver_id_foreign` (`driver_id`),
  ADD KEY `handover_records_created_by_user_id_foreign` (`created_by_user_id`),
  ADD KEY `handover_records_agency_id_status_date_index` (`agency_id`,`status`,`date`),
  ADD KEY `handover_records_lease_id_status_index` (`lease_id`,`status`),
  ADD KEY `handover_records_status_index` (`status`);

--
-- Indexes for table `installments`
--
ALTER TABLE `installments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `installments_lease_id_installment_number_unique` (`lease_id`,`installment_number`),
  ADD KEY `installments_due_date_index` (`due_date`),
  ADD KEY `installments_status_index` (`status`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoices_organisation_id_invoice_number_unique` (`organisation_id`,`invoice_number`),
  ADD KEY `invoices_vehicle_sales_order_id_foreign` (`vehicle_sales_order_id`),
  ADD KEY `invoices_created_by_user_id_foreign` (`created_by_user_id`),
  ADD KEY `invoices_agency_id_invoice_date_index` (`agency_id`,`invoice_date`),
  ADD KEY `invoices_status_index` (`status`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_items_invoice_id_foreign` (`invoice_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `leases`
--
ALTER TABLE `leases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `leases_organisation_id_lease_number_unique` (`organisation_id`,`lease_number`),
  ADD KEY `leases_vehicle_id_foreign` (`vehicle_id`),
  ADD KEY `leases_created_by_user_id_foreign` (`created_by_user_id`),
  ADD KEY `leases_agency_id_status_index` (`agency_id`,`status`),
  ADD KEY `leases_driver_id_status_index` (`driver_id`,`status`),
  ADD KEY `leases_status_index` (`status`);

--
-- Indexes for table `memberships`
--
ALTER TABLE `memberships`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `memberships_user_org_agency_unique` (`user_id`,`organisation_id`,`agency_id`),
  ADD KEY `memberships_agency_id_foreign` (`agency_id`),
  ADD KEY `memberships_organisation_id_agency_id_index` (`organisation_id`,`agency_id`),
  ADD KEY `memberships_status_index` (`status`);

--
-- Indexes for table `membership_role`
--
ALTER TABLE `membership_role`
  ADD PRIMARY KEY (`membership_id`,`role_id`),
  ADD KEY `membership_role_role_id_foreign` (`role_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`);

--
-- Indexes for table `organisations`
--
ALTER TABLE `organisations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `organisations_slug_unique` (`slug`),
  ADD KEY `organisations_status_index` (`status`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payments_pesapal_tracking_id_unique` (`pesapal_tracking_id`),
  ADD KEY `payments_organisation_id_foreign` (`organisation_id`),
  ADD KEY `payments_submitted_by_user_id_foreign` (`submitted_by_user_id`),
  ADD KEY `payments_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
  ADD KEY `payments_agency_id_status_submitted_at_index` (`agency_id`,`status`,`submitted_at`),
  ADD KEY `payments_driver_id_submitted_at_index` (`driver_id`,`submitted_at`),
  ADD KEY `payments_status_index` (`status`),
  ADD KEY `payments_invoice_id_foreign` (`invoice_id`),
  ADD KEY `payments_lease_id_foreign` (`lease_id`),
  ADD KEY `payments_installment_id_foreign` (`installment_id`),
  ADD KEY `payments_driver_submitted_at_index` (`driver_submitted_at`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permissions_code_unique` (`code`);

--
-- Indexes for table `permission_role`
--
ALTER TABLE `permission_role`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `permission_role_permission_id_foreign` (`permission_id`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  ADD KEY `personal_access_tokens_expires_at_index` (`expires_at`);

--
-- Indexes for table `reconciliation_records`
--
ALTER TABLE `reconciliation_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reconciliation_records_code_unique` (`code`),
  ADD KEY `reconciliation_records_organisation_id_foreign` (`organisation_id`),
  ADD KEY `reconciliation_records_created_by_user_id_foreign` (`created_by_user_id`),
  ADD KEY `reconciliation_records_agency_id_status_date_index` (`agency_id`,`status`,`date`),
  ADD KEY `reconciliation_records_payment_id_status_index` (`payment_id`,`status`),
  ADD KEY `reconciliation_records_agency_id_payment_channel_index` (`agency_id`,`payment_channel`),
  ADD KEY `reconciliation_records_status_index` (`status`);

--
-- Indexes for table `regions`
--
ALTER TABLE `regions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `regions_code_unique` (`code`),
  ADD KEY `regions_country_code_name_index` (`country_code`,`name`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_organisation_id_slug_unique` (`organisation_id`,`slug`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `support_categories`
--
ALTER TABLE `support_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `support_categories_name_unique` (`name`),
  ADD KEY `support_categories_active_index` (`active`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `support_tickets_code_unique` (`code`),
  ADD KEY `support_tickets_organisation_id_foreign` (`organisation_id`),
  ADD KEY `support_tickets_category_id_foreign` (`category_id`),
  ADD KEY `support_tickets_created_by_user_id_foreign` (`created_by_user_id`),
  ADD KEY `support_tickets_agency_id_status_due_date_index` (`agency_id`,`status`,`due_date`),
  ADD KEY `support_tickets_agency_id_category_id_priority_index` (`agency_id`,`category_id`,`priority`),
  ADD KEY `support_tickets_status_index` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_status_index` (`status`),
  ADD KEY `users_region_id_foreign` (`region_id`),
  ADD KEY `users_account_locked_index` (`account_locked`);

--
-- Indexes for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vehicles_organisation_id_registration_number_unique` (`organisation_id`,`registration_number`),
  ADD KEY `vehicles_agency_id_status_index` (`agency_id`,`status`),
  ADD KEY `vehicles_status_index` (`status`),
  ADD KEY `vehicles_reserved_for_quotation_id_foreign` (`reserved_for_quotation_id`),
  ADD KEY `vehicles_reserved_for_quotation_item_id_foreign` (`reserved_for_quotation_item_id`),
  ADD KEY `vehicles_region_id_foreign` (`region_id`),
  ADD KEY `vehicles_manufacturer_id_foreign` (`manufacturer_id`),
  ADD KEY `vehicles_model_id_foreign` (`model_id`);

--
-- Indexes for table `vehicle_agency_assignments`
--
ALTER TABLE `vehicle_agency_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vehicle_agency_assignments_assigned_by_user_id_foreign` (`assigned_by_user_id`),
  ADD KEY `vehicle_agency_assignments_agency_id_status_index` (`agency_id`,`status`),
  ADD KEY `vehicle_agency_assignments_vehicle_id_status_index` (`vehicle_id`,`status`),
  ADD KEY `vehicle_agency_assignments_status_index` (`status`),
  ADD KEY `vehicle_agency_assignments_vehicle_sales_order_id_foreign` (`vehicle_sales_order_id`),
  ADD KEY `vehicle_agency_assignments_vehicle_quotation_item_id_foreign` (`vehicle_quotation_item_id`);

--
-- Indexes for table `vehicle_manufacturers`
--
ALTER TABLE `vehicle_manufacturers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vehicle_manufacturers_name_unique` (`name`),
  ADD KEY `vehicle_manufacturers_active_index` (`active`);

--
-- Indexes for table `vehicle_models`
--
ALTER TABLE `vehicle_models`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vehicle_models_manufacturer_id_name_unique` (`manufacturer_id`,`name`),
  ADD KEY `vehicle_models_active_index` (`active`);

--
-- Indexes for table `vehicle_quotations`
--
ALTER TABLE `vehicle_quotations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vehicle_quotations_organisation_id_quote_number_unique` (`organisation_id`,`quote_number`),
  ADD KEY `vehicle_quotations_created_by_user_id_foreign` (`created_by_user_id`),
  ADD KEY `vehicle_quotations_decided_by_user_id_foreign` (`decided_by_user_id`),
  ADD KEY `vehicle_quotations_agency_id_status_created_at_index` (`agency_id`,`status`,`created_at`),
  ADD KEY `vehicle_quotations_status_index` (`status`);

--
-- Indexes for table `vehicle_quotation_items`
--
ALTER TABLE `vehicle_quotation_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vehicle_quotation_items_vehicle_quotation_id_index` (`vehicle_quotation_id`);

--
-- Indexes for table `vehicle_sales_orders`
--
ALTER TABLE `vehicle_sales_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vehicle_sales_orders_organisation_id_order_number_unique` (`organisation_id`,`order_number`),
  ADD UNIQUE KEY `vehicle_sales_orders_vehicle_quotation_id_unique` (`vehicle_quotation_id`),
  ADD KEY `vehicle_sales_orders_initiated_by_user_id_foreign` (`initiated_by_user_id`),
  ADD KEY `vehicle_sales_orders_completed_by_user_id_foreign` (`completed_by_user_id`),
  ADD KEY `vehicle_sales_orders_agency_id_status_created_at_index` (`agency_id`,`status`,`created_at`),
  ADD KEY `vehicle_sales_orders_status_index` (`status`);

--
-- Indexes for table `vehicle_sales_order_items`
--
ALTER TABLE `vehicle_sales_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vehicle_sales_order_items_vehicle_sales_order_id_foreign` (`vehicle_sales_order_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `agencies`
--
ALTER TABLE `agencies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `agent_contracts`
--
ALTER TABLE `agent_contracts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `arrears_records`
--
ALTER TABLE `arrears_records`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_events`
--
ALTER TABLE `audit_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `auth_sessions`
--
ALTER TABLE `auth_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `clearance_records`
--
ALTER TABLE `clearance_records`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `districts`
--
ALTER TABLE `districts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `drivers`
--
ALTER TABLE `drivers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `driver_support_requests`
--
ALTER TABLE `driver_support_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `handover_records`
--
ALTER TABLE `handover_records`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `installments`
--
ALTER TABLE `installments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leases`
--
ALTER TABLE `leases`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `memberships`
--
ALTER TABLE `memberships`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `organisations`
--
ALTER TABLE `organisations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=76;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `reconciliation_records`
--
ALTER TABLE `reconciliation_records`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `regions`
--
ALTER TABLE `regions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `support_categories`
--
ALTER TABLE `support_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `vehicle_agency_assignments`
--
ALTER TABLE `vehicle_agency_assignments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `vehicle_manufacturers`
--
ALTER TABLE `vehicle_manufacturers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `vehicle_models`
--
ALTER TABLE `vehicle_models`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `vehicle_quotations`
--
ALTER TABLE `vehicle_quotations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `vehicle_quotation_items`
--
ALTER TABLE `vehicle_quotation_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `vehicle_sales_orders`
--
ALTER TABLE `vehicle_sales_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `vehicle_sales_order_items`
--
ALTER TABLE `vehicle_sales_order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `agencies`
--
ALTER TABLE `agencies`
  ADD CONSTRAINT `agencies_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `agencies_region_id_foreign` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `agent_contracts`
--
ALTER TABLE `agent_contracts`
  ADD CONSTRAINT `agent_contracts_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `agent_contracts_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `agent_contracts_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `agent_contracts_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `agent_contracts_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_applicant_user_id_foreign` FOREIGN KEY (`applicant_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `applications_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `applications_submitted_by_user_id_foreign` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `arrears_records`
--
ALTER TABLE `arrears_records`
  ADD CONSTRAINT `arrears_records_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `arrears_records_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `arrears_records_driver_id_foreign` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `arrears_records_lease_id_foreign` FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `arrears_records_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_events`
--
ALTER TABLE `audit_events`
  ADD CONSTRAINT `audit_events_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `audit_events_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `audit_events_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `auth_sessions`
--
ALTER TABLE `auth_sessions`
  ADD CONSTRAINT `auth_sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `clearance_records`
--
ALTER TABLE `clearance_records`
  ADD CONSTRAINT `clearance_records_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `clearance_records_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `clearance_records_driver_id_foreign` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `clearance_records_lease_id_foreign` FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `clearance_records_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `clearance_records_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `drivers`
--
ALTER TABLE `drivers`
  ADD CONSTRAINT `drivers_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `drivers_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `drivers_region_id_foreign` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `drivers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `driver_support_requests`
--
ALTER TABLE `driver_support_requests`
  ADD CONSTRAINT `driver_support_requests_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `driver_support_requests_driver_id_foreign` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `driver_support_requests_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `driver_support_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `handover_records`
--
ALTER TABLE `handover_records`
  ADD CONSTRAINT `handover_records_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `handover_records_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `handover_records_driver_id_foreign` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `handover_records_lease_id_foreign` FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `handover_records_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `handover_records_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `installments`
--
ALTER TABLE `installments`
  ADD CONSTRAINT `installments_lease_id_foreign` FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `invoices_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `invoices_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `invoices_vehicle_sales_order_id_foreign` FOREIGN KEY (`vehicle_sales_order_id`) REFERENCES `vehicle_sales_orders` (`id`);

--
-- Constraints for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leases`
--
ALTER TABLE `leases`
  ADD CONSTRAINT `leases_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leases_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `leases_driver_id_foreign` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leases_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leases_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`);

--
-- Constraints for table `memberships`
--
ALTER TABLE `memberships`
  ADD CONSTRAINT `memberships_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `memberships_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `memberships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `membership_role`
--
ALTER TABLE `membership_role`
  ADD CONSTRAINT `membership_role_membership_id_foreign` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `membership_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_driver_id_foreign` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_installment_id_foreign` FOREIGN KEY (`installment_id`) REFERENCES `installments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payments_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payments_lease_id_foreign` FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payments_submitted_by_user_id_foreign` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `permission_role`
--
ALTER TABLE `permission_role`
  ADD CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reconciliation_records`
--
ALTER TABLE `reconciliation_records`
  ADD CONSTRAINT `reconciliation_records_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reconciliation_records_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reconciliation_records_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reconciliation_records_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `roles`
--
ALTER TABLE `roles`
  ADD CONSTRAINT `roles_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `support_tickets_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_tickets_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `support_categories` (`id`),
  ADD CONSTRAINT `support_tickets_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `support_tickets_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_region_id_foreign` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD CONSTRAINT `vehicles_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicles_manufacturer_id_foreign` FOREIGN KEY (`manufacturer_id`) REFERENCES `vehicle_manufacturers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicles_model_id_foreign` FOREIGN KEY (`model_id`) REFERENCES `vehicle_models` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicles_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vehicles_region_id_foreign` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicles_reserved_for_quotation_id_foreign` FOREIGN KEY (`reserved_for_quotation_id`) REFERENCES `vehicle_quotations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicles_reserved_for_quotation_item_id_foreign` FOREIGN KEY (`reserved_for_quotation_item_id`) REFERENCES `vehicle_quotation_items` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `vehicle_agency_assignments`
--
ALTER TABLE `vehicle_agency_assignments`
  ADD CONSTRAINT `vehicle_agency_assignments_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vehicle_agency_assignments_assigned_by_user_id_foreign` FOREIGN KEY (`assigned_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicle_agency_assignments_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vehicle_agency_assignments_vehicle_quotation_item_id_foreign` FOREIGN KEY (`vehicle_quotation_item_id`) REFERENCES `vehicle_quotation_items` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicle_agency_assignments_vehicle_sales_order_id_foreign` FOREIGN KEY (`vehicle_sales_order_id`) REFERENCES `vehicle_sales_orders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `vehicle_models`
--
ALTER TABLE `vehicle_models`
  ADD CONSTRAINT `vehicle_models_manufacturer_id_foreign` FOREIGN KEY (`manufacturer_id`) REFERENCES `vehicle_manufacturers` (`id`);

--
-- Constraints for table `vehicle_quotations`
--
ALTER TABLE `vehicle_quotations`
  ADD CONSTRAINT `vehicle_quotations_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vehicle_quotations_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicle_quotations_decided_by_user_id_foreign` FOREIGN KEY (`decided_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicle_quotations_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `vehicle_quotation_items`
--
ALTER TABLE `vehicle_quotation_items`
  ADD CONSTRAINT `vehicle_quotation_items_vehicle_quotation_id_foreign` FOREIGN KEY (`vehicle_quotation_id`) REFERENCES `vehicle_quotations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `vehicle_sales_orders`
--
ALTER TABLE `vehicle_sales_orders`
  ADD CONSTRAINT `vehicle_sales_orders_agency_id_foreign` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vehicle_sales_orders_completed_by_user_id_foreign` FOREIGN KEY (`completed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicle_sales_orders_initiated_by_user_id_foreign` FOREIGN KEY (`initiated_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicle_sales_orders_organisation_id_foreign` FOREIGN KEY (`organisation_id`) REFERENCES `organisations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vehicle_sales_orders_vehicle_quotation_id_foreign` FOREIGN KEY (`vehicle_quotation_id`) REFERENCES `vehicle_quotations` (`id`);

--
-- Constraints for table `vehicle_sales_order_items`
--
ALTER TABLE `vehicle_sales_order_items`
  ADD CONSTRAINT `vehicle_sales_order_items_vehicle_sales_order_id_foreign` FOREIGN KEY (`vehicle_sales_order_id`) REFERENCES `vehicle_sales_orders` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
