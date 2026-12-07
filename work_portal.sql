-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 23, 2026 at 06:56 PM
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
-- Database: `work_portal`
--

-- --------------------------------------------------------

--
-- Table structure for table `about_milestones`
--

CREATE TABLE `about_milestones` (
  `id` int(11) NOT NULL,
  `year` varchar(10) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(60) DEFAULT 'bi-flag-fill',
  `color` varchar(20) DEFAULT '#2563EB',
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `about_milestones`
--

INSERT INTO `about_milestones` (`id`, `year`, `title`, `description`, `icon`, `color`, `sort_order`, `is_active`, `created_at`) VALUES
(1, '2020', 'Founded', 'Started with 3 people in a small office in Bangalore.', 'bi-flag-fill', '#2563EB', 1, 1, '2026-10-07 01:48:49'),
(2, '2021', 'First 10 Clients', 'Crossed 10 happy clients and expanded team to 15 people.', 'bi-people-fill', '#10b981', 2, 1, '2026-10-07 01:48:49'),
(3, '2022', 'Series A Funding', 'Raised Series A to scale products and hire top talent.', 'bi-cash-stack', '#f59e0b', 3, 1, '2026-10-07 01:48:49'),
(4, '2023', '100+ Team Members', 'Grew to a team of 100+ across 3 cities.', 'bi-trophy-fill', '#8b5cf6', 4, 1, '2026-10-07 01:48:49'),
(5, '2024', 'Global Expansion', 'Opened offices in Dubai and Singapore.', 'bi-globe', '#ec4899', 5, 1, '2026-10-07 01:48:49'),
(6, '2025', 'AI-Powered Suite', 'Launched our AI-powered product suite for enterprises.', 'bi-robot', '#0ea5e9', 6, 1, '2026-10-07 01:48:49');

-- --------------------------------------------------------

--
-- Table structure for table `about_page_settings`
--

CREATE TABLE `about_page_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `about_page_settings`
--

INSERT INTO `about_page_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('cta_btn_link', 'careers.php', '2026-10-07 01:48:49'),
('cta_btn_text', 'View Open Positions', '2026-10-07 01:48:49'),
('cta_subtitle', 'We\'re always looking for talented people to grow with us.', '2026-10-07 01:48:49'),
('cta_title', 'Want to Join Our Team?', '2026-10-07 01:48:49'),
('hero_badge', 'About Work Portal', '2026-10-07 01:48:49'),
('hero_btn1_link', 'careers.php', '2026-10-07 01:48:49'),
('hero_btn1_text', 'View Open Positions', '2026-10-07 01:48:49'),
('hero_btn2_link', 'contact.php', '2026-10-07 01:48:49'),
('hero_btn2_text', 'Contact Us', '2026-10-07 01:48:49'),
('hero_subtitle', 'Since 2020, we\'ve been at the forefront of technology innovation — creating products that empower businesses worldwide.', '2026-10-07 01:48:49'),
('hero_title_line1', 'We Build. We Innovate.', '2026-10-07 01:48:49'),
('hero_title_line2', 'We Grow Together.', '2026-10-07 01:48:49'),
('stats_subtitle', 'Our growth story in numbers', '2026-10-07 01:48:49'),
('stats_title', 'By The Numbers', '2026-10-07 01:48:49'),
('story_content', '<p>We started in 2020 as a small team of 3 passionate engineers with a bold vision — to build software that actually makes a difference.</p><p>Today, we are a thriving team of 100+ innovators, designers, and problem-solvers working across multiple industries — from fintech to healthtech, from logistics to education.</p><p>Our journey has been defined by one thing: our relentless obsession with quality, empathy, and speed.</p>', '2026-10-07 01:48:49'),
('story_title', 'Our Story', '2026-10-07 01:48:49'),
('team_subtitle', 'The people behind everything we build', '2026-10-07 01:48:49'),
('team_title', 'Meet The Team', '2026-10-07 01:48:49'),
('timeline_subtitle', 'Milestones that shaped who we are today', '2026-10-07 01:48:49'),
('timeline_title', 'Our Journey', '2026-10-07 01:48:49'),
('values_subtitle', 'The principles that shape every decision we make', '2026-10-07 01:48:49'),
('values_title', 'What Drives Us Forward', '2026-10-07 01:48:49');

-- --------------------------------------------------------

--
-- Table structure for table `about_team`
--

CREATE TABLE `about_team` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `designation` varchar(120) DEFAULT NULL,
  `bio` varchar(255) DEFAULT NULL,
  `photo_url` varchar(255) DEFAULT NULL,
  `linkedin` varchar(255) DEFAULT NULL,
  `twitter` varchar(255) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `about_team`
--

INSERT INTO `about_team` (`id`, `name`, `designation`, `bio`, `photo_url`, `linkedin`, `twitter`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'Rahul Sharma', 'Founder & CEO', 'Visionary leader with 15+ years in tech.', NULL, NULL, NULL, 1, 1, '2026-10-07 01:48:49'),
(2, 'Priya Patel', 'Co-Founder & CTO', 'Ex-Google engineer. Loves building products.', NULL, NULL, NULL, 2, 1, '2026-10-07 01:48:49'),
(3, 'Amit Kumar', 'VP of Engineering', 'Scaled systems from 0 to millions of users.', NULL, NULL, NULL, 3, 1, '2026-10-07 01:48:49'),
(4, 'Sneha Reddy', 'Head of Design', 'Design thinker. Obsessed with great UX.', NULL, NULL, NULL, 4, 1, '2026-10-07 01:48:49'),
(5, 'Vikram Singh', 'Head of Sales', 'Closed 500+ enterprise deals.', NULL, NULL, NULL, 5, 1, '2026-10-07 01:48:49'),
(6, 'Neha Gupta', 'Head of People', 'Building a people-first culture.', NULL, NULL, NULL, 6, 1, '2026-10-07 01:48:49');

-- --------------------------------------------------------

--
-- Table structure for table `about_values`
--

CREATE TABLE `about_values` (
  `id` int(11) NOT NULL,
  `icon` varchar(60) DEFAULT 'bi-star-fill',
  `color` varchar(20) DEFAULT '#2563EB',
  `title` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `about_values`
--

INSERT INTO `about_values` (`id`, `icon`, `color`, `title`, `description`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'bi-lightbulb-fill', '#2563EB', 'Innovation First', 'We embrace new technologies and creative solutions to solve real-world problems.', 1, 1, '2026-10-07 01:48:49'),
(2, 'bi-people-fill', '#10b981', 'People Over Profit', 'Our team is our greatest asset. We invest in their growth and well-being.', 2, 1, '2026-10-07 01:48:49'),
(3, 'bi-shield-check', '#f59e0b', 'Integrity Always', 'We do the right thing, even when no one is watching. Trust is everything.', 3, 1, '2026-10-07 01:48:49'),
(4, 'bi-rocket-takeoff-fill', '#8b5cf6', 'Move Fast', 'Speed matters. We iterate quickly, learn faster, and adapt to change.', 4, 1, '2026-10-07 01:48:49');

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `admin_name` varchar(100) DEFAULT NULL,
  `action_type` varchar(50) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_log`
--

INSERT INTO `activity_log` (`id`, `admin_id`, `admin_name`, `action_type`, `entity_type`, `entity_id`, `description`, `ip_address`, `created_at`, `user_id`) VALUES
(1, 1, 'Sahil Thakur', 'login', NULL, NULL, 'System initialized with advanced features', NULL, '2026-10-01 19:22:31', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `admin_password_resets`
--

CREATE TABLE `admin_password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `reset_token` varchar(64) DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `is_used` tinyint(1) DEFAULT 0,
  `attempts` int(11) DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `verified_at` datetime DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_password_resets`
--

INSERT INTO `admin_password_resets` (`id`, `email`, `otp_code`, `reset_token`, `is_verified`, `is_used`, `attempts`, `expires_at`, `verified_at`, `used_at`, `ip_address`, `user_agent`, `created_at`) VALUES
(4, 'sahilthakur4114@gmail.com', '508559', '7b4c483459ce86b95c70fbd687d4d1a251e61d192beb2910d8c2bcd7aaead136', 1, 1, 0, '2026-10-23 21:05:13', '2026-10-23 20:55:24', '2026-10-23 20:55:35', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-23 15:25:13');

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `name` varchar(255) DEFAULT 'Admin',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `email`, `name`, `is_active`, `created_at`) VALUES
(1, 'sahilthakur4114@gmail.com', 'Sahil Thakur', 1, '2026-10-01 17:48:53');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `type` enum('general','department','important','holiday','system') DEFAULT 'general',
  `target_type` enum('all','department','role','user') DEFAULT 'all',
  `target_id` int(11) DEFAULT NULL,
  `attachment` varchar(500) DEFAULT NULL,
  `is_pinned` tinyint(1) DEFAULT 0,
  `publish_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `views` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `content`, `type`, `target_type`, `target_id`, `attachment`, `is_pinned`, `publish_at`, `expires_at`, `created_by`, `created_at`, `views`) VALUES
(1, 'abc', 'sjadjshm,sa', 'general', 'all', NULL, NULL, 1, '2026-10-06 17:12:49', NULL, 1, '2026-10-06 11:42:49', 0);

-- --------------------------------------------------------

--
-- Table structure for table `announcement_views`
--

CREATE TABLE `announcement_views` (
  `id` int(11) NOT NULL,
  `announcement_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `application_history`
--

CREATE TABLE `application_history` (
  `id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `from_status` varchar(50) DEFAULT NULL,
  `to_status` varchar(50) NOT NULL,
  `notes` text DEFAULT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `application_history`
--

INSERT INTO `application_history` (`id`, `application_id`, `from_status`, `to_status`, `notes`, `changed_by`, `created_at`) VALUES
(1, 1, NULL, 'new', 'Application submitted', NULL, '2026-10-05 09:44:36'),
(2, 1, 'new', 'screening', NULL, 1, '2026-10-05 09:46:31'),
(3, 1, 'screening', 'selected', NULL, 1, '2026-10-05 09:46:46');

-- --------------------------------------------------------

--
-- Table structure for table `assignees`
--

CREATE TABLE `assignees` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assignees`
--

INSERT INTO `assignees` (`id`, `name`, `email`, `is_active`) VALUES
(1, 'Sahil Thakur', 'sahilthakur4114@gmail.com', 1),
(2, 'Ria Khanna', NULL, 1),
(3, 'Satvir Singh', NULL, 1),
(4, 'Anurrag Sharma', NULL, 1),
(5, 'Team Lead', NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `org_emp_code` varchar(50) DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `check_in` datetime DEFAULT NULL,
  `check_out` datetime DEFAULT NULL,
  `working_hours` decimal(5,2) DEFAULT 0.00,
  `status` enum('present','absent','late','half_day','leave','holiday','weekend') DEFAULT 'present',
  `source` varchar(30) DEFAULT 'manual',
  `raw_status` varchar(20) DEFAULT NULL,
  `late_minutes` int(11) DEFAULT 0,
  `early_leave_minutes` int(11) DEFAULT 0,
  `overtime_hours` decimal(5,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `check_in_ip` varchar(45) DEFAULT NULL,
  `check_in_location` varchar(200) DEFAULT NULL,
  `check_out_ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `break_minutes` int(11) DEFAULT 0,
  `check_out_location` varchar(200) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `early_minutes` int(11) DEFAULT 0,
  `overtime_minutes` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `user_id`, `org_emp_code`, `attendance_date`, `check_in`, `check_out`, `working_hours`, `status`, `source`, `raw_status`, `late_minutes`, `early_leave_minutes`, `overtime_hours`, `notes`, `check_in_ip`, `check_in_location`, `check_out_ip`, `created_at`, `break_minutes`, `check_out_location`, `updated_at`, `early_minutes`, `overtime_minutes`) VALUES
(1, 1, NULL, '2026-10-03', '2026-10-03 09:15:00', '2026-10-03 18:30:00', 8.75, 'present', 'manual', NULL, -8670, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-09 14:56:12', 0, 0),
(2, 2, NULL, '2026-10-03', '2026-10-03 09:15:00', '2026-10-03 18:30:00', 8.75, 'present', 'manual', NULL, -8670, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-09 14:56:12', 0, 0),
(3, 3, NULL, '2026-10-03', '2026-10-03 09:15:00', '2026-10-03 18:30:00', 8.75, 'present', 'manual', NULL, -8670, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-09 14:56:12', 0, 0),
(4, 4, NULL, '2026-10-03', '2026-10-03 09:15:00', '2026-10-03 18:30:00', 8.75, 'present', 'manual', NULL, -8670, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-09 14:56:12', 0, 0),
(5, 1, NULL, '2026-10-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(6, 2, NULL, '2026-10-02', '2026-10-02 09:15:00', '2026-10-02 18:30:00', 8.75, 'present', 'manual', NULL, -10110, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-09 14:56:12', 0, 0),
(7, 3, NULL, '2026-10-02', '2026-10-02 09:15:00', '2026-10-02 18:30:00', 8.75, 'present', 'manual', NULL, -10110, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-09 14:56:12', 0, 0),
(8, 4, NULL, '2026-10-02', '2026-10-02 09:15:00', '2026-10-02 18:30:00', 8.75, 'present', 'manual', NULL, -10110, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-09 14:56:12', 0, 0),
(9, 1, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(10, 2, NULL, '2026-10-01', '2026-10-01 09:15:00', '2026-10-01 18:30:00', 8.75, 'present', 'manual', NULL, -11550, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-09 14:56:12', 0, 0),
(11, 3, NULL, '2026-10-01', '2026-10-01 09:15:00', '2026-10-01 18:30:00', 8.75, 'present', 'manual', NULL, -11550, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-09 14:56:12', 0, 0),
(12, 4, NULL, '2026-10-01', '2026-10-01 09:15:00', '2026-10-01 18:30:00', 8.75, 'present', 'manual', NULL, -11550, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-09 14:56:12', 0, 0),
(13, 1, NULL, '2026-09-30', '2026-09-30 09:15:00', '2026-09-30 18:30:00', 8.75, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-04 16:24:17', 0, 0),
(14, 2, NULL, '2026-09-30', '2026-09-30 09:15:00', '2026-09-30 18:30:00', 8.75, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-04 16:24:17', 0, 0),
(15, 3, NULL, '2026-09-30', '2026-09-30 09:15:00', '2026-09-30 18:30:00', 8.75, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-04 16:24:17', 0, 0),
(16, 4, NULL, '2026-09-30', '2026-09-30 09:15:00', '2026-09-30 18:30:00', 8.75, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-04 16:24:17', 0, 0),
(17, 1, NULL, '2026-09-29', '2026-09-29 09:15:00', '2026-09-29 18:30:00', 8.75, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-04 16:24:17', 0, 0),
(18, 2, NULL, '2026-09-29', '2026-09-29 09:15:00', '2026-09-29 18:30:00', 8.75, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-04 16:24:17', 0, 0),
(19, 3, NULL, '2026-09-29', '2026-09-29 09:15:00', '2026-09-29 18:30:00', 8.75, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-04 16:24:17', 0, 0),
(20, 4, NULL, '2026-09-29', '2026-09-29 09:15:00', '2026-09-29 18:30:00', 8.75, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-04 16:17:29', 0, NULL, '2026-10-04 16:24:17', 0, 0),
(32, 1, NULL, '2026-10-04', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', '::1', NULL, '::1', '2026-10-04 16:19:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(33, 8, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 275, 0.00, 'Bulk marked by admin', '::1', NULL, '::1', '2026-10-05 11:24:30', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(34, 1, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:15:21', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(35, 4, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:19:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(36, 5, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:19:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(37, 2, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:19:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(38, 6, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:19:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(40, 3, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:19:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(41, 8, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:19:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(42, 4, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.50, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:19:41', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(43, 5, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.50, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:19:41', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(44, 2, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:19:41', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(45, 6, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:19:41', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(46, 1, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:19:41', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(47, 3, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:19:41', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(58, 4, NULL, '2026-10-04', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:26:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(59, 5, NULL, '2026-10-04', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:26:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(60, 2, NULL, '2026-10-04', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:26:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(61, 6, NULL, '2026-10-04', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:26:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(63, 3, NULL, '2026-10-04', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:26:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(64, 8, NULL, '2026-10-04', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-06 13:26:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(65, 11, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(66, 12, NULL, '2026-10-05', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: E-Saras', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-06 17:40:00', 0, 0),
(67, 13, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, '', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | WFH | Project: E-Saras', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-06 17:40:00', 0, 0),
(68, 14, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, '', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | WFH | Project: E-Saras', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-06 17:40:00', 0, 0),
(69, 15, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: E-Saras', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(70, 16, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(71, 17, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(72, 18, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(73, 19, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(74, 20, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(75, 21, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(76, 22, NULL, '2026-10-05', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-06 17:40:00', 0, 0),
(77, 23, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(78, 24, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(79, 25, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | MeitY | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(80, 26, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | MeitY | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(81, 27, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(82, 28, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(83, 29, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(84, 30, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(85, 31, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(86, 32, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(87, 33, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Mumbai | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(88, 34, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Mumbai | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(89, 35, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(90, 36, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(91, 37, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(92, 38, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(93, 39, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(94, 40, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, '', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | WFH | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-06 17:40:00', 0, 0),
(95, 41, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(96, 42, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, '', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | WFH | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-06 17:40:00', 0, 0),
(97, 43, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(98, 44, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(99, 45, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(100, 46, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | NCB | Project: NCB Manas', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(101, 47, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | NCB | Project: NCB Manas', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(102, 48, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: NCB Manas', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(103, 49, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: NCW', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(104, 50, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: NCW', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(105, 51, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: NCW', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(106, 52, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: NCW', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(107, 53, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, '', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | WFH | Project: NCW', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-06 17:40:00', 0, 0),
(108, 54, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, '', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | WFH | Project: NCW', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-06 17:40:00', 0, 0),
(109, 55, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(110, 56, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, '', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | WFH | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-06 17:40:00', 0, 0),
(111, 57, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, '', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | WFH | Project: NCW', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-06 17:40:00', 0, 0),
(112, 58, NULL, '2026-10-05', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: NCW', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-06 17:40:00', 0, 0),
(113, 59, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: NCW/Manas/MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(114, 60, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(115, 61, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(116, 62, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(117, 63, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: MOT', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(118, 64, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: E-Saras', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(119, 65, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: NCW', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(120, 66, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(121, 67, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | NCB | Project: Manas', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(122, 68, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Imported from sheet | Project: Kisan Sarathi 2.0', NULL, NULL, NULL, '2026-10-06 17:40:00', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(123, 61, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-06 17:46:06', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(124, 8, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 65, 0.00, 'Bulk marked by admin', '::1', NULL, '::1', '2026-10-07 14:54:45', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(125, 117, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(126, 116, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'half_day', 'manual', NULL, 0, 0, 0.00, 'Half Day - Casual', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(127, 88, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(128, 115, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(129, 104, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(130, 103, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(131, 83, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(132, 80, NULL, '2026-10-07', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-08 08:46:24', 1066022993, 0),
(133, 93, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(134, 111, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(135, 76, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(136, 110, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(137, 95, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(138, 114, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(139, 112, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(140, 109, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(141, 77, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(142, 100, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(143, 123, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(144, 113, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(145, 99, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(146, 121, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(147, 106, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(148, 5, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(149, 97, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(150, 75, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(151, 85, NULL, '2026-10-07', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(152, 105, NULL, '2026-10-07', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(153, 94, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(154, 107, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(155, 162, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'half_day', 'manual', NULL, 0, 0, 0.00, 'Half Day - Absent', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(156, 72, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(157, 119, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(158, 142, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(159, 128, NULL, '2026-10-07', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(160, 81, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(161, 79, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(162, 90, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(163, 98, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(164, 86, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(165, 108, NULL, '2026-10-07', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(166, 78, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(167, 120, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(168, 6, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(169, 102, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(170, 1, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(171, 74, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(172, 87, NULL, '2026-10-07', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(173, 84, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(174, 161, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(175, 101, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(176, 125, NULL, '2026-10-07', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(178, 91, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(179, 92, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(180, 89, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(181, 96, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(182, 158, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(183, 73, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(184, 159, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(185, 82, NULL, '2026-10-07', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(186, 127, NULL, '2026-10-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:00:13', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(187, 117, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:01:51', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(188, 117, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(189, 116, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(190, 88, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(191, 115, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(192, 104, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(193, 103, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(194, 83, NULL, '2026-10-06', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-08 08:46:24', 1066022993, 0),
(195, 80, NULL, '2026-10-06', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-08 08:46:24', 1066022993, 0),
(196, 93, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(197, 111, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(198, 76, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(199, 110, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(200, 95, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(201, 114, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(202, 112, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(203, 109, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(204, 77, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(205, 100, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(206, 123, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(207, 113, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(208, 99, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(209, 121, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(210, 106, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(211, 97, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(212, 75, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(213, 85, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(214, 105, NULL, '2026-10-06', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(215, 94, NULL, '2026-10-06', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(216, 107, NULL, '2026-10-06', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(217, 162, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(218, 72, NULL, '2026-10-06', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(219, 119, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(220, 142, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(221, 128, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(222, 81, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(223, 79, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(224, 90, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(225, 98, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(226, 86, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(227, 108, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(228, 78, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(229, 120, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(230, 102, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(231, 74, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(232, 87, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(233, 84, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(234, 161, NULL, '2026-10-06', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(235, 101, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(236, 125, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(237, 91, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(238, 92, NULL, '2026-10-06', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(239, 89, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(240, 96, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(241, 158, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(242, 73, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(243, 159, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(244, 82, NULL, '2026-10-06', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0);
INSERT INTO `attendance` (`id`, `user_id`, `org_emp_code`, `attendance_date`, `check_in`, `check_out`, `working_hours`, `status`, `source`, `raw_status`, `late_minutes`, `early_leave_minutes`, `overtime_hours`, `notes`, `check_in_ip`, `check_in_location`, `check_out_ip`, `created_at`, `break_minutes`, `check_out_location`, `updated_at`, `early_minutes`, `overtime_minutes`) VALUES
(245, 127, NULL, '2026-10-06', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:03', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(246, 117, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(247, 116, NULL, '2026-10-02', NULL, NULL, 8.50, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-08 08:46:24', 1066022993, 0),
(248, 88, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(249, 115, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(250, 104, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(251, 103, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(252, 83, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(253, 80, NULL, '2026-10-02', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-08 08:46:24', 1066022993, 0),
(254, 93, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(255, 111, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(256, 76, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(257, 110, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(258, 95, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(259, 114, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(260, 112, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(261, 109, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(262, 77, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(263, 100, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(264, 123, NULL, '2026-10-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(265, 113, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(266, 99, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(267, 121, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(268, 106, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(269, 5, NULL, '2026-10-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(270, 97, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(271, 75, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(272, 85, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(273, 105, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(274, 94, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(275, 107, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(276, 162, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(277, 72, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(278, 119, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(279, 142, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(280, 128, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(281, 81, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(282, 79, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(283, 90, NULL, '2026-10-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(284, 98, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(285, 86, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(286, 108, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(287, 78, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(288, 120, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(289, 6, NULL, '2026-10-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(290, 102, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(291, 74, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(292, 87, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(293, 84, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(294, 161, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(295, 101, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(296, 125, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(297, 8, NULL, '2026-10-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(298, 91, NULL, '2026-10-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(299, 92, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(300, 89, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(301, 96, NULL, '2026-10-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(302, 158, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(303, 73, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(304, 159, NULL, '2026-10-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(305, 82, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(306, 127, NULL, '2026-10-02', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:15', 0, NULL, '2026-10-12 07:35:01', 1066022993, 0),
(307, 116, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(308, 88, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(309, 115, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(310, 104, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(311, 103, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(312, 83, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(313, 80, NULL, '2026-10-01', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-08 08:46:24', 1066022993, 0),
(314, 93, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(315, 111, NULL, '2026-10-01', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-08 08:46:24', 1066022993, 0),
(316, 76, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(317, 110, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(318, 95, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(319, 114, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(320, 112, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(321, 109, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(322, 77, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(323, 100, NULL, '2026-10-01', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-08 08:46:24', 1066022993, 0),
(324, 123, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(325, 113, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(326, 99, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(327, 121, NULL, '2026-10-01', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-08 08:46:24', 1066022993, 0),
(328, 106, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(329, 5, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(330, 97, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(331, 75, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(332, 85, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(333, 105, NULL, '2026-10-01', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(334, 94, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(335, 107, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(336, 162, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(337, 72, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(338, 119, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(339, 142, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(340, 128, NULL, '2026-10-01', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(341, 81, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(342, 79, NULL, '2026-10-01', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(343, 90, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(344, 98, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(345, 86, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(346, 108, NULL, '2026-10-01', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(347, 78, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(348, 120, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(349, 6, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(350, 102, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(351, 74, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(352, 87, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(353, 84, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(354, 161, NULL, '2026-10-01', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(355, 101, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(356, 125, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(357, 8, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, ' | Regularized on 2026-10-07 23:22:08', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(358, 91, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(359, 92, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(360, 89, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(361, 96, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(362, 158, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(363, 73, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(364, 159, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(365, 82, NULL, '2026-10-01', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(366, 127, NULL, '2026-10-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:02:34', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(367, 117, NULL, '2026-10-05', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-08 08:46:24', 1066022993, 0),
(368, 116, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(369, 88, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(370, 115, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(371, 104, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(372, 103, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(373, 83, NULL, '2026-10-05', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-08 08:46:24', 1066022993, 0),
(374, 80, NULL, '2026-10-05', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-08 08:46:24', 1066022993, 0),
(375, 93, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(376, 111, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(377, 76, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(378, 110, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(379, 95, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(380, 114, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(381, 112, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(382, 109, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(383, 77, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(384, 100, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(385, 123, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(386, 113, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(387, 99, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(388, 121, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(389, 106, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(390, 97, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(391, 75, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(392, 85, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(393, 105, NULL, '2026-10-05', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(394, 94, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(395, 107, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(396, 162, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'half_day', 'manual', NULL, 0, 0, 0.00, 'Half Day - Absent', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(397, 72, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(398, 119, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(399, 142, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(400, 128, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(401, 81, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(402, 79, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(403, 90, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(404, 98, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(405, 86, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(406, 108, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(407, 78, NULL, '2026-10-05', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(408, 120, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(409, 102, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(410, 74, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(411, 87, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(412, 84, NULL, '2026-10-05', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(413, 161, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(414, 101, NULL, '2026-10-05', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(415, 125, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(416, 91, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(417, 92, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(418, 89, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(419, 96, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(420, 158, NULL, '2026-10-05', NULL, NULL, 8.50, 'leave', 'manual', NULL, 0, 0, 0.00, 'Casual Leave', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:33:59', 1066022993, 0),
(421, 73, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(422, 159, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(423, 82, NULL, '2026-10-05', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-08 08:46:25', 1066022993, 0),
(424, 127, NULL, '2026-10-05', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-07 15:03:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(425, 117, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(426, 117, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(427, 117, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(428, 117, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(429, 117, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(430, 117, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(431, 117, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(432, 117, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(433, 117, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(434, 117, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(435, 117, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(436, 117, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(437, 117, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(438, 117, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(439, 117, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(440, 117, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(441, 117, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(442, 117, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(443, 117, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(444, 117, NULL, '2026-09-21', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(445, 117, NULL, '2026-09-22', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(446, 117, NULL, '2026-09-23', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(447, 117, NULL, '2026-09-24', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(448, 117, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:33:58', 0, 0),
(449, 117, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(450, 117, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(451, 117, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(452, 117, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(453, 117, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(455, 117, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(456, 117, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(457, 116, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(458, 116, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(459, 116, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(460, 116, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(461, 116, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(462, 116, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(463, 116, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(464, 116, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(465, 116, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(466, 116, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(467, 116, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(468, 116, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(469, 116, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(470, 116, NULL, '2026-09-14', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(471, 116, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(472, 116, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(473, 116, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(474, 116, NULL, '2026-09-18', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(475, 116, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(476, 116, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(477, 116, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(478, 116, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(479, 116, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(480, 116, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(481, 116, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(482, 116, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(483, 116, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(484, 116, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(485, 116, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(486, 116, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(487, 116, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(488, 116, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0);
INSERT INTO `attendance` (`id`, `user_id`, `org_emp_code`, `attendance_date`, `check_in`, `check_out`, `working_hours`, `status`, `source`, `raw_status`, `late_minutes`, `early_leave_minutes`, `overtime_hours`, `notes`, `check_in_ip`, `check_in_location`, `check_out_ip`, `created_at`, `break_minutes`, `check_out_location`, `updated_at`, `early_minutes`, `overtime_minutes`) VALUES
(489, 88, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(490, 88, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(491, 88, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(492, 88, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(493, 88, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(494, 88, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(495, 88, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(496, 88, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(497, 88, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(498, 88, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(499, 88, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(500, 88, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(501, 88, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(502, 88, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(503, 88, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(504, 88, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(505, 88, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(506, 88, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(507, 88, NULL, '2026-09-19', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(508, 88, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(509, 88, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(510, 88, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(511, 88, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(512, 88, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(513, 88, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(514, 88, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(515, 88, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(516, 88, NULL, '2026-09-28', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(517, 88, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(518, 88, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(519, 88, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(520, 88, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(521, 115, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(522, 115, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(523, 115, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(524, 115, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(525, 115, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(526, 115, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(527, 115, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(528, 115, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(529, 115, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(530, 115, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(531, 115, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(532, 115, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(533, 115, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(534, 115, NULL, '2026-09-14', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Earned Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(535, 115, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(536, 115, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(537, 115, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(538, 115, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(539, 115, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(540, 115, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(541, 115, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(542, 115, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(543, 115, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(544, 115, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(545, 115, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(546, 115, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(547, 115, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(548, 115, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(549, 115, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(550, 115, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(551, 115, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(552, 115, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(553, 115, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(554, 104, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(555, 104, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(556, 104, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(557, 104, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(558, 104, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(559, 104, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(560, 104, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(561, 104, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(562, 104, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(563, 104, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(564, 104, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(565, 104, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(566, 104, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(567, 104, NULL, '2026-09-14', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(568, 104, NULL, '2026-09-15', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(569, 104, NULL, '2026-09-16', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(570, 104, NULL, '2026-09-17', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Casual Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(571, 104, NULL, '2026-09-18', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Casual Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(572, 104, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(573, 104, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(574, 104, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(575, 104, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(576, 104, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(577, 104, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(578, 104, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(579, 104, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(580, 104, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(581, 104, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(582, 104, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(583, 104, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(584, 104, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(585, 104, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(586, 104, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(587, 103, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(588, 103, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(589, 103, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(590, 103, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(591, 103, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(592, 103, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(593, 103, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(594, 103, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(595, 103, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(596, 103, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(597, 103, NULL, '2026-09-11', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(598, 103, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(599, 103, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(600, 103, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(601, 103, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(602, 103, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(603, 103, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(604, 103, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(605, 103, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(606, 103, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(607, 103, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(608, 103, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(609, 103, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(610, 103, NULL, '2026-09-24', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(611, 103, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(612, 103, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(613, 103, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(614, 103, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(615, 103, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(616, 103, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(617, 103, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(618, 103, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(619, 103, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(620, 93, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(621, 93, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(622, 93, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(623, 93, NULL, '2026-09-04', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(624, 93, NULL, '2026-09-05', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(625, 93, NULL, '2026-09-06', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(626, 93, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(627, 93, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(628, 93, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'half_day', 'manual', NULL, 0, 0, 0.00, 'Half Day - Sick', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(629, 93, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(630, 93, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(631, 93, NULL, '2026-09-12', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(632, 93, NULL, '2026-09-13', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(633, 93, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(634, 93, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(635, 93, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(636, 93, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(637, 93, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(638, 93, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(639, 93, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(640, 93, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(641, 93, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(642, 93, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(643, 93, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(644, 93, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(645, 93, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(646, 93, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(647, 93, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(648, 93, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(649, 93, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(650, 93, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(651, 93, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(652, 93, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(653, 83, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(654, 83, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(655, 83, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(656, 83, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(657, 83, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(658, 83, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(659, 83, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(660, 83, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(661, 83, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(662, 83, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(663, 83, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(664, 83, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(665, 83, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(666, 83, NULL, '2026-09-14', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Casual Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(667, 83, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(668, 83, NULL, '2026-09-16', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(669, 83, NULL, '2026-09-17', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(670, 83, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(671, 83, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(672, 83, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(673, 83, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(674, 83, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(675, 83, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(676, 83, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(677, 83, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(678, 83, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(679, 83, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(680, 83, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(681, 83, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(682, 83, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(683, 83, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(684, 83, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(685, 83, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(686, 80, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(687, 80, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(688, 80, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(689, 80, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(690, 80, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(691, 80, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(692, 80, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(693, 80, NULL, '2026-09-08', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(694, 80, NULL, '2026-09-09', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(695, 80, NULL, '2026-09-10', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(696, 80, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(697, 80, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(698, 80, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(699, 80, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(700, 80, NULL, '2026-09-15', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(701, 80, NULL, '2026-09-16', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(702, 80, NULL, '2026-09-17', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(703, 80, NULL, '2026-09-18', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(704, 80, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(705, 80, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(706, 80, NULL, '2026-09-21', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(707, 80, NULL, '2026-09-22', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(708, 80, NULL, '2026-09-23', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(709, 80, NULL, '2026-09-24', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(710, 80, NULL, '2026-09-25', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(711, 80, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(712, 80, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(713, 80, NULL, '2026-09-28', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(714, 80, NULL, '2026-09-29', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(715, 80, NULL, '2026-09-30', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(716, 80, NULL, '2026-10-03', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(717, 80, NULL, '2026-10-04', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(718, 111, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(719, 111, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(720, 111, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(721, 111, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(722, 111, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(723, 111, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(724, 111, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(725, 111, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(726, 111, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(727, 111, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(728, 111, NULL, '2026-09-11', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(729, 111, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(730, 111, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(731, 111, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(732, 111, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(733, 111, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(734, 111, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(735, 111, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(736, 111, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(737, 111, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(738, 111, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(739, 111, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(740, 111, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0);
INSERT INTO `attendance` (`id`, `user_id`, `org_emp_code`, `attendance_date`, `check_in`, `check_out`, `working_hours`, `status`, `source`, `raw_status`, `late_minutes`, `early_leave_minutes`, `overtime_hours`, `notes`, `check_in_ip`, `check_in_location`, `check_out_ip`, `created_at`, `break_minutes`, `check_out_location`, `updated_at`, `early_minutes`, `overtime_minutes`) VALUES
(741, 111, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(742, 111, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(743, 111, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(744, 111, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(745, 111, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(746, 111, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(747, 111, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(748, 111, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(749, 111, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(750, 111, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(751, 76, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(752, 76, NULL, '2026-09-02', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(753, 76, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(754, 76, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(755, 76, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(756, 76, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(757, 76, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(758, 76, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(759, 76, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(760, 76, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(761, 76, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(762, 76, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(763, 76, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(764, 76, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(765, 76, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(766, 76, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(767, 76, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(768, 76, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(769, 76, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(770, 76, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(771, 76, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(772, 76, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(773, 76, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(774, 76, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(775, 76, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(776, 76, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(777, 76, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(778, 76, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(779, 76, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(780, 76, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(781, 76, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(782, 76, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(783, 76, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(784, 110, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(785, 110, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(786, 110, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(787, 110, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(788, 110, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(789, 110, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(790, 110, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(791, 110, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(792, 110, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(793, 110, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(794, 110, NULL, '2026-09-11', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(795, 110, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(796, 110, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(797, 110, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(798, 110, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(799, 110, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(800, 110, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(801, 110, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(802, 110, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(803, 110, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(804, 110, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(805, 110, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(806, 110, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(807, 110, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(808, 110, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(809, 110, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(810, 110, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(811, 110, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(812, 110, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(813, 110, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(814, 110, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(815, 110, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(816, 110, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(817, 95, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(818, 95, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(819, 95, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(820, 95, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(821, 95, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(822, 95, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(823, 95, NULL, '2026-09-07', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Earned Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(824, 95, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(825, 95, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(826, 95, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(827, 95, NULL, '2026-09-11', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(828, 95, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(829, 95, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(830, 95, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(831, 95, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(832, 95, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(833, 95, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(834, 95, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(835, 95, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(836, 95, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(837, 95, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(838, 95, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(839, 95, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(840, 95, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(841, 95, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(842, 95, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(843, 95, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(844, 95, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(845, 95, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(846, 95, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(847, 95, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(848, 95, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(849, 95, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(850, 114, NULL, '2026-09-01', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(851, 114, NULL, '2026-09-02', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(852, 114, NULL, '2026-09-03', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(853, 114, NULL, '2026-09-04', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(854, 114, NULL, '2026-09-05', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(855, 114, NULL, '2026-09-06', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(856, 114, NULL, '2026-09-07', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(857, 114, NULL, '2026-09-08', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(858, 114, NULL, '2026-09-09', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(859, 114, NULL, '2026-09-10', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(860, 114, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(861, 114, NULL, '2026-09-12', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(862, 114, NULL, '2026-09-13', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(863, 114, NULL, '2026-09-14', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(864, 114, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(865, 114, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(866, 114, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(867, 114, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(868, 114, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(869, 114, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(870, 114, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(871, 114, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(872, 114, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(873, 114, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(874, 114, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(875, 114, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(876, 114, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(877, 114, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(878, 114, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(879, 114, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(880, 114, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(881, 114, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(882, 114, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(883, 112, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(884, 112, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(885, 112, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(886, 112, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(887, 112, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(888, 112, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(889, 112, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(890, 112, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(891, 112, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(892, 112, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(893, 112, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(894, 112, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(895, 112, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(896, 112, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(897, 112, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(898, 112, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(899, 112, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(900, 112, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(901, 112, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(902, 112, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(903, 112, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(904, 112, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(905, 112, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(906, 112, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(907, 112, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(908, 112, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(909, 112, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(910, 112, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(911, 112, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(912, 112, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(913, 112, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(914, 112, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(915, 112, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(916, 109, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(917, 109, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(918, 109, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(919, 109, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(920, 109, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(921, 109, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(922, 109, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(923, 109, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(924, 109, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(925, 109, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(926, 109, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(927, 109, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(928, 109, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(929, 109, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(930, 109, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(931, 109, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(932, 109, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(933, 109, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(934, 109, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(935, 109, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(936, 109, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(937, 109, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(938, 109, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(939, 109, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(940, 109, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(941, 109, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(942, 109, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(943, 109, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(944, 109, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(945, 109, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(946, 109, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(947, 109, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(948, 109, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(949, 77, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(950, 77, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(951, 77, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(952, 77, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(953, 77, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(954, 77, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(955, 77, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(956, 77, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(957, 77, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(958, 77, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(959, 77, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(960, 77, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(961, 77, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(962, 77, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(963, 77, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(964, 77, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(965, 77, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(966, 77, NULL, '2026-09-18', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(967, 77, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(968, 77, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(969, 77, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(970, 77, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(971, 77, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(972, 77, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(973, 77, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(974, 77, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(975, 77, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(976, 77, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(977, 77, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(978, 77, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(979, 77, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(980, 77, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(981, 77, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(982, 100, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(983, 100, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(984, 100, NULL, '2026-09-03', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(985, 100, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(986, 100, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(987, 100, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(988, 100, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(989, 100, NULL, '2026-09-08', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(990, 100, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0);
INSERT INTO `attendance` (`id`, `user_id`, `org_emp_code`, `attendance_date`, `check_in`, `check_out`, `working_hours`, `status`, `source`, `raw_status`, `late_minutes`, `early_leave_minutes`, `overtime_hours`, `notes`, `check_in_ip`, `check_in_location`, `check_out_ip`, `created_at`, `break_minutes`, `check_out_location`, `updated_at`, `early_minutes`, `overtime_minutes`) VALUES
(991, 100, NULL, '2026-09-10', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(992, 100, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(993, 100, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(994, 100, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(995, 100, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(996, 100, NULL, '2026-09-15', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(997, 100, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(998, 100, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(999, 100, NULL, '2026-09-18', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1000, 100, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1001, 100, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1002, 100, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1003, 100, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1004, 100, NULL, '2026-09-23', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1005, 100, NULL, '2026-09-24', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1006, 100, NULL, '2026-09-25', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(1007, 100, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1008, 100, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1009, 100, NULL, '2026-09-28', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1010, 100, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1011, 100, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1012, 100, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1013, 100, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1014, 123, NULL, '2026-09-01', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1015, 123, NULL, '2026-09-02', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1016, 123, NULL, '2026-09-03', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1017, 123, NULL, '2026-09-04', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1018, 123, NULL, '2026-09-05', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1019, 123, NULL, '2026-09-06', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1020, 123, NULL, '2026-09-07', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1021, 123, NULL, '2026-09-08', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1022, 123, NULL, '2026-09-09', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1023, 123, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1024, 113, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1025, 113, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1026, 113, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1027, 113, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1028, 113, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1029, 113, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1030, 113, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1031, 113, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1032, 113, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1033, 113, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1034, 113, NULL, '2026-09-11', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1035, 113, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1036, 113, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1037, 113, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1038, 113, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1039, 113, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1040, 113, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1041, 113, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1042, 113, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1043, 113, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1044, 113, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1045, 113, NULL, '2026-09-22', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(1046, 113, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(1047, 113, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1048, 113, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1049, 113, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1050, 113, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1051, 113, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1052, 113, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1053, 113, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1054, 113, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1055, 113, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1056, 113, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1057, 99, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1058, 99, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1059, 99, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1060, 99, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1061, 99, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1062, 99, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1063, 99, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1064, 99, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1065, 99, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1066, 99, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1067, 99, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1068, 99, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1069, 99, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1070, 99, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1071, 99, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1072, 99, NULL, '2026-09-16', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1073, 99, NULL, '2026-09-17', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1074, 99, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1075, 99, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1076, 99, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1077, 99, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1078, 99, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1079, 99, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1080, 99, NULL, '2026-09-24', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Casual Leave', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1081, 99, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1082, 99, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1083, 99, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1084, 99, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1085, 99, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1086, 99, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1087, 99, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1088, 99, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1089, 99, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1090, 121, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1091, 121, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1092, 121, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1093, 121, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1094, 121, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1095, 121, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1096, 121, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1097, 121, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1098, 121, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1099, 121, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1100, 121, NULL, '2026-09-11', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1101, 121, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1102, 121, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1103, 121, NULL, '2026-09-14', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Restricted Holiday', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1104, 121, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1105, 121, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1106, 121, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1107, 121, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1108, 121, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1109, 121, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1110, 121, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1111, 121, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1112, 121, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1113, 121, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1114, 121, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1115, 121, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1116, 121, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1117, 121, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1118, 121, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1119, 121, NULL, '2026-09-30', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:24', 0, NULL, '2026-10-08 08:46:24', 0, 0),
(1120, 121, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1121, 121, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1122, 121, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1123, 106, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1124, 106, NULL, '2026-09-02', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1125, 106, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1126, 106, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1127, 106, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1128, 106, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1129, 106, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1130, 106, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1131, 106, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1132, 106, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1133, 106, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1134, 106, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1135, 106, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1136, 106, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1137, 106, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1138, 106, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1139, 106, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1140, 106, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1141, 106, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1142, 106, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1143, 106, NULL, '2026-09-21', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Earned Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1144, 106, NULL, '2026-09-22', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1145, 106, NULL, '2026-09-23', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1146, 106, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1147, 106, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1148, 106, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1149, 106, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1150, 106, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1151, 106, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1152, 106, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1153, 106, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1154, 106, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1155, 106, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1156, 97, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1157, 97, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1158, 97, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1159, 97, NULL, '2026-09-04', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1160, 97, NULL, '2026-09-05', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1161, 97, NULL, '2026-09-06', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1162, 97, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1163, 97, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1164, 97, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1165, 97, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1166, 97, NULL, '2026-09-11', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1167, 97, NULL, '2026-09-12', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1168, 97, NULL, '2026-09-13', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1169, 97, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1170, 97, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1171, 97, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1172, 97, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1173, 97, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1174, 97, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1175, 97, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1176, 97, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1177, 97, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1178, 97, NULL, '2026-09-23', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1179, 97, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1180, 97, NULL, '2026-09-25', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1181, 97, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1182, 97, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1183, 97, NULL, '2026-09-28', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1184, 97, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1185, 97, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1186, 97, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1187, 97, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1188, 97, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1189, 75, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1190, 75, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1191, 75, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1192, 75, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1193, 75, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1194, 75, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1195, 75, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1196, 75, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1197, 75, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1198, 75, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1199, 75, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1200, 75, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1201, 75, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1202, 75, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1203, 75, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1204, 75, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1205, 75, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1206, 75, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1207, 75, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1208, 75, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1209, 75, NULL, '2026-09-21', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1210, 75, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1211, 75, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1212, 75, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1213, 75, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1214, 75, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1215, 75, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1216, 75, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1217, 75, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1218, 75, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1219, 75, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1220, 75, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1221, 75, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1222, 85, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1223, 85, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1224, 85, NULL, '2026-09-03', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1225, 85, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1226, 85, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1227, 85, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1228, 85, NULL, '2026-09-07', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1229, 85, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1230, 85, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1231, 85, NULL, '2026-09-10', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1232, 85, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1233, 85, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1234, 85, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1235, 85, NULL, '2026-09-14', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Restricted Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1236, 85, NULL, '2026-09-15', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1237, 85, NULL, '2026-09-16', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1238, 85, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1239, 85, NULL, '2026-09-18', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1240, 85, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1241, 85, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1242, 85, NULL, '2026-09-21', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1243, 85, NULL, '2026-09-22', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1244, 85, NULL, '2026-09-23', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0);
INSERT INTO `attendance` (`id`, `user_id`, `org_emp_code`, `attendance_date`, `check_in`, `check_out`, `working_hours`, `status`, `source`, `raw_status`, `late_minutes`, `early_leave_minutes`, `overtime_hours`, `notes`, `check_in_ip`, `check_in_location`, `check_out_ip`, `created_at`, `break_minutes`, `check_out_location`, `updated_at`, `early_minutes`, `overtime_minutes`) VALUES
(1245, 85, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1246, 85, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1247, 85, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1248, 85, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1249, 85, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1250, 85, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1251, 85, NULL, '2026-09-30', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1252, 85, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1253, 85, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1254, 105, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1255, 105, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1256, 105, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1257, 105, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1258, 105, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1259, 105, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1260, 105, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1261, 105, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1262, 105, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1263, 105, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1264, 105, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1265, 105, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1266, 105, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1267, 105, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1268, 105, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1269, 105, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1270, 105, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1271, 105, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1272, 105, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1273, 105, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1274, 105, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1275, 105, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1276, 105, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1277, 105, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1278, 105, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1279, 105, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1280, 105, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1281, 105, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1282, 105, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1283, 105, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1284, 105, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1285, 105, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1286, 94, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1287, 94, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1288, 94, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1289, 94, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1290, 94, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1291, 94, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1292, 94, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1293, 94, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1294, 94, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1295, 94, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1296, 94, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1297, 94, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1298, 94, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1299, 94, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1300, 94, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1301, 94, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1302, 94, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1303, 94, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1304, 94, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1305, 94, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1306, 94, NULL, '2026-09-21', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1307, 94, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1308, 94, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1309, 94, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1310, 94, NULL, '2026-09-25', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1311, 94, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1312, 94, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1313, 94, NULL, '2026-09-28', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1314, 94, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1315, 94, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1316, 94, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1317, 94, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1318, 94, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1319, 107, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1320, 107, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1321, 107, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1322, 107, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1323, 107, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1324, 107, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1325, 107, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1326, 107, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1327, 107, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1328, 107, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1329, 107, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1330, 107, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1331, 107, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1332, 107, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1333, 107, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1334, 107, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1335, 107, NULL, '2026-09-17', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Casual Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1336, 107, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1337, 107, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1338, 107, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1339, 107, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1340, 107, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1341, 107, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1342, 107, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1343, 107, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1344, 107, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1345, 107, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1346, 107, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1347, 107, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1348, 107, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1349, 107, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1350, 107, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1351, 107, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1352, 72, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1353, 72, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1354, 72, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1355, 72, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1356, 72, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1357, 72, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1358, 72, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1359, 72, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1360, 72, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1361, 72, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1362, 72, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1363, 72, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1364, 72, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1365, 72, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1366, 72, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1367, 72, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1368, 72, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1369, 72, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1370, 72, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1371, 72, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1372, 72, NULL, '2026-09-21', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1373, 72, NULL, '2026-09-22', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1374, 72, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1375, 72, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1376, 72, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1377, 72, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1378, 72, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1379, 72, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1380, 72, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1381, 72, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1382, 72, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1383, 72, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1384, 72, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1385, 119, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1386, 119, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1387, 119, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1388, 119, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1389, 119, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1390, 119, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1391, 119, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1392, 119, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1393, 119, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1394, 119, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1395, 119, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1396, 119, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1397, 119, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1398, 119, NULL, '2026-09-14', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Restricted Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1399, 119, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1400, 119, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1401, 119, NULL, '2026-09-17', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1402, 119, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1403, 119, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1404, 119, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1405, 119, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1406, 119, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1407, 119, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1408, 119, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1409, 119, NULL, '2026-09-25', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1410, 119, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1411, 119, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1412, 119, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1413, 119, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1414, 119, NULL, '2026-09-30', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1415, 119, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1416, 119, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1417, 119, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1418, 142, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1419, 142, NULL, '2026-09-02', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1420, 142, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1421, 142, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1422, 142, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1423, 142, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1424, 142, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1425, 142, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1426, 142, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1427, 142, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1428, 142, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1429, 142, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1430, 142, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1431, 142, NULL, '2026-09-14', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Restricted Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1432, 142, NULL, '2026-09-15', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1433, 142, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1434, 142, NULL, '2026-09-17', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1435, 142, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1436, 142, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1437, 142, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1438, 142, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1439, 142, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1440, 142, NULL, '2026-09-23', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1441, 142, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1442, 142, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1443, 142, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1444, 142, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1445, 142, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1446, 142, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1447, 142, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1448, 142, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1449, 142, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1450, 142, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1451, 162, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1452, 162, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1453, 162, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1454, 162, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1455, 162, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1456, 162, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1457, 162, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1458, 162, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1459, 162, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1460, 162, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1461, 162, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1462, 162, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1463, 162, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1464, 162, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1465, 162, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1466, 162, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1467, 162, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1468, 162, NULL, '2026-09-18', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Earned Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1469, 162, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1470, 162, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1471, 162, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'half_day', 'manual', NULL, 0, 0, 0.00, 'Half Day - Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1472, 162, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1473, 162, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'half_day', 'manual', NULL, 0, 0, 0.00, 'Half Day - Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1474, 162, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1475, 162, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1476, 162, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1477, 162, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1478, 162, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1479, 162, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1480, 162, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1481, 162, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1482, 162, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1483, 162, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1484, 128, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1485, 128, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1486, 128, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1487, 128, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1488, 128, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1489, 128, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1490, 128, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1491, 128, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1492, 128, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1493, 128, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0);
INSERT INTO `attendance` (`id`, `user_id`, `org_emp_code`, `attendance_date`, `check_in`, `check_out`, `working_hours`, `status`, `source`, `raw_status`, `late_minutes`, `early_leave_minutes`, `overtime_hours`, `notes`, `check_in_ip`, `check_in_location`, `check_out_ip`, `created_at`, `break_minutes`, `check_out_location`, `updated_at`, `early_minutes`, `overtime_minutes`) VALUES
(1494, 128, NULL, '2026-09-11', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1495, 128, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1496, 128, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1497, 128, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1498, 128, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1499, 128, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1500, 128, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1501, 128, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1502, 128, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1503, 128, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1504, 128, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1505, 128, NULL, '2026-09-22', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1506, 128, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1507, 128, NULL, '2026-09-24', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1508, 128, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1509, 128, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1510, 128, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1511, 128, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1512, 128, NULL, '2026-09-29', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1513, 128, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1514, 128, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1515, 128, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1516, 81, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1517, 81, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1518, 81, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1519, 81, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1520, 81, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1521, 81, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1522, 81, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1523, 81, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1524, 81, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1525, 81, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1526, 81, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1527, 81, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1528, 81, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1529, 81, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1530, 81, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1531, 81, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1532, 81, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1533, 81, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1534, 81, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1535, 81, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1536, 81, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1537, 81, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1538, 81, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1539, 81, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1540, 81, NULL, '2026-09-25', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1541, 81, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1542, 81, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1543, 81, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1544, 81, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1545, 81, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1546, 81, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1547, 81, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1548, 81, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1549, 79, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1550, 79, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1551, 79, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1552, 79, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1553, 79, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1554, 79, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1555, 79, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1556, 79, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1557, 79, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1558, 79, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1559, 79, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1560, 79, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1561, 79, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1562, 79, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1563, 79, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1564, 79, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1565, 79, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1566, 79, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1567, 79, NULL, '2026-09-19', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1568, 79, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1569, 79, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1570, 79, NULL, '2026-09-22', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1571, 79, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1572, 79, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1573, 79, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1574, 79, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1575, 79, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1576, 79, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1577, 79, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1578, 79, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1579, 79, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1580, 79, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1581, 79, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1582, 98, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1583, 98, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1584, 98, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1585, 98, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1586, 98, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1587, 98, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1588, 98, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1589, 98, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1590, 98, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1591, 98, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1592, 98, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1593, 98, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1594, 98, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1595, 98, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1596, 98, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1597, 98, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1598, 98, NULL, '2026-09-17', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1599, 98, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1600, 98, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1601, 98, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1602, 98, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1603, 98, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1604, 98, NULL, '2026-09-23', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1605, 98, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1606, 98, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1607, 98, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1608, 98, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1609, 98, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1610, 98, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1611, 98, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1612, 98, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1613, 98, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1614, 98, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1615, 86, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1616, 86, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1617, 86, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1618, 86, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1619, 86, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1620, 86, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1621, 86, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1622, 86, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1623, 86, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1624, 86, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1625, 86, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1626, 86, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1627, 86, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1628, 86, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1629, 86, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1630, 86, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1631, 86, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1632, 86, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1633, 86, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1634, 86, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1635, 86, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1636, 86, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1637, 86, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1638, 86, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1639, 86, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1640, 86, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1641, 86, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1642, 86, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1643, 86, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1644, 86, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1645, 86, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1646, 86, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1647, 86, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1648, 108, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1649, 108, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1650, 108, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1651, 108, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1652, 108, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1653, 108, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1654, 108, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1655, 108, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1656, 108, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1657, 108, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1658, 108, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1659, 108, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1660, 108, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1661, 108, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1662, 108, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1663, 108, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1664, 108, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1665, 108, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1666, 108, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1667, 108, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1668, 108, NULL, '2026-09-21', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1669, 108, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1670, 108, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1671, 108, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1672, 108, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1673, 108, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1674, 108, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1675, 108, NULL, '2026-09-28', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1676, 108, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1677, 108, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1678, 108, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1679, 108, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1680, 108, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1681, 78, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1682, 78, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1683, 78, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1684, 78, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1685, 78, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1686, 78, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1687, 78, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1688, 78, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1689, 78, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1690, 78, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1691, 78, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1692, 78, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1693, 78, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1694, 78, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1695, 78, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1696, 78, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1697, 78, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1698, 78, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1699, 78, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1700, 78, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1701, 78, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1702, 78, NULL, '2026-09-22', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1703, 78, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1704, 78, NULL, '2026-09-24', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1705, 78, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1706, 78, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1707, 78, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1708, 78, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1709, 78, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1710, 78, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1711, 78, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1712, 78, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1713, 120, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1714, 120, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1715, 120, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1716, 120, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1717, 120, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1718, 120, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1719, 120, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1720, 120, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1721, 120, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1722, 120, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1723, 120, NULL, '2026-09-11', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1724, 120, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1725, 120, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1726, 120, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1727, 120, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1728, 120, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1729, 120, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1730, 120, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1731, 120, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1732, 120, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1733, 120, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1734, 120, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1735, 120, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1736, 120, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1737, 120, NULL, '2026-09-25', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1738, 120, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1739, 120, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1740, 120, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1741, 120, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0);
INSERT INTO `attendance` (`id`, `user_id`, `org_emp_code`, `attendance_date`, `check_in`, `check_out`, `working_hours`, `status`, `source`, `raw_status`, `late_minutes`, `early_leave_minutes`, `overtime_hours`, `notes`, `check_in_ip`, `check_in_location`, `check_out_ip`, `created_at`, `break_minutes`, `check_out_location`, `updated_at`, `early_minutes`, `overtime_minutes`) VALUES
(1742, 120, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1743, 120, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1744, 120, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1745, 120, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1746, 102, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1747, 102, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1748, 102, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1749, 102, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1750, 102, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1751, 102, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1752, 102, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1753, 102, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1754, 102, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1755, 102, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1756, 102, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1757, 102, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1758, 102, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1759, 102, NULL, '2026-09-14', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Restricted Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1760, 102, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(1761, 102, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(1762, 102, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(1763, 102, NULL, '2026-09-18', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(1764, 102, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1765, 102, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1766, 102, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1767, 102, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1768, 102, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1769, 102, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1770, 102, NULL, '2026-09-25', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1771, 102, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1772, 102, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1773, 102, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1774, 102, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1775, 102, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1776, 102, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1777, 102, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1778, 74, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1779, 74, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1780, 74, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1781, 74, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1782, 74, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1783, 74, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1784, 74, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1785, 74, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1786, 74, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1787, 74, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1788, 74, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1789, 74, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1790, 74, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1791, 74, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1792, 74, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1793, 74, NULL, '2026-09-16', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1794, 74, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1795, 74, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1796, 74, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1797, 74, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1798, 74, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1799, 74, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1800, 74, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1801, 74, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1802, 74, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1803, 74, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1804, 74, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1805, 74, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1806, 74, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1807, 74, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1808, 74, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1809, 74, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1810, 74, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1811, 87, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1812, 87, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1813, 87, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1814, 87, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1815, 87, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1816, 87, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1817, 87, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1818, 87, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1819, 87, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1820, 87, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1821, 87, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1822, 87, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1823, 87, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1824, 87, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1825, 87, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1826, 87, NULL, '2026-09-16', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1827, 87, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1828, 87, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1829, 87, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1830, 87, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1831, 87, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1832, 87, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1833, 87, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1834, 87, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1835, 87, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1836, 87, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1837, 87, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1838, 87, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1839, 87, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1840, 87, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1841, 87, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1842, 87, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1843, 87, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1844, 158, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1845, 158, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1846, 158, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1847, 158, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1848, 158, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1849, 158, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1850, 158, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1851, 158, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1852, 158, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1853, 158, NULL, '2026-09-10', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(1854, 158, NULL, '2026-09-11', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(1855, 158, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1856, 158, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1857, 158, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1858, 158, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1859, 158, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1860, 158, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1861, 158, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1862, 158, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1863, 158, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1864, 158, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1865, 158, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1866, 158, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1867, 158, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1868, 158, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1869, 158, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1870, 158, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1871, 158, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1872, 158, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1873, 158, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1874, 158, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1875, 158, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1876, 158, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1877, 84, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1878, 84, NULL, '2026-09-02', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1879, 84, NULL, '2026-09-03', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1880, 84, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1881, 84, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1882, 84, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1883, 84, NULL, '2026-09-07', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1884, 84, NULL, '2026-09-08', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1885, 84, NULL, '2026-09-09', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1886, 84, NULL, '2026-09-10', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1887, 84, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1888, 84, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1889, 84, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1890, 84, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1891, 84, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1892, 84, NULL, '2026-09-16', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1893, 84, NULL, '2026-09-17', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1894, 84, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1895, 84, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1896, 84, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1897, 84, NULL, '2026-09-21', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1898, 84, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1899, 84, NULL, '2026-09-23', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1900, 84, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1901, 84, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1902, 84, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1903, 84, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1904, 84, NULL, '2026-09-28', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1905, 84, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1906, 84, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1907, 84, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1908, 84, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1909, 84, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1910, 101, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1911, 101, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1912, 101, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1913, 101, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1914, 101, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1915, 101, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1916, 101, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1917, 101, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1918, 101, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1919, 101, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1920, 101, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1921, 101, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1922, 101, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1923, 101, NULL, '2026-09-14', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Restricted Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1924, 101, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1925, 101, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1926, 101, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1927, 101, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1928, 101, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1929, 101, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1930, 101, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1931, 101, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1932, 101, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1933, 101, NULL, '2026-09-24', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1934, 101, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1935, 101, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1936, 101, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1937, 101, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1938, 101, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1939, 101, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1940, 101, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1941, 101, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1942, 125, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1943, 125, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1944, 125, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1945, 125, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1946, 125, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1947, 125, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1948, 125, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1949, 125, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1950, 125, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1951, 125, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1952, 125, NULL, '2026-09-11', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1953, 125, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1954, 125, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1955, 125, NULL, '2026-09-14', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1956, 125, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1957, 125, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1958, 125, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1959, 125, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1960, 125, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1961, 125, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1962, 125, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1963, 125, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1964, 125, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1965, 125, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1966, 125, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1967, 125, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1968, 125, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1969, 125, NULL, '2026-09-28', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Sick Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1970, 125, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1971, 125, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1972, 125, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1973, 125, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(1974, 125, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(1975, 92, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1976, 92, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1977, 92, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1978, 92, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1979, 92, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1980, 92, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1981, 92, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, '', 'manual', NULL, 0, 0, 0.00, 'Work From Home', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1982, 92, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1983, 92, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1984, 92, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1985, 92, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1986, 92, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1987, 92, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1988, 92, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1989, 92, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1990, 92, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1991, 92, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0);
INSERT INTO `attendance` (`id`, `user_id`, `org_emp_code`, `attendance_date`, `check_in`, `check_out`, `working_hours`, `status`, `source`, `raw_status`, `late_minutes`, `early_leave_minutes`, `overtime_hours`, `notes`, `check_in_ip`, `check_in_location`, `check_out_ip`, `created_at`, `break_minutes`, `check_out_location`, `updated_at`, `early_minutes`, `overtime_minutes`) VALUES
(1992, 92, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1993, 92, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1994, 92, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1995, 92, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1996, 92, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1997, 92, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1998, 92, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(1999, 92, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2000, 92, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2001, 92, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2002, 92, NULL, '2026-09-28', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2003, 92, NULL, '2026-09-29', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2004, 92, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2005, 92, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2006, 92, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2007, 92, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2008, 89, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2009, 89, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2010, 89, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2011, 89, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2012, 89, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2013, 89, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2014, 89, NULL, '2026-09-07', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2015, 89, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2016, 89, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2017, 89, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2018, 89, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2019, 89, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2020, 89, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2021, 89, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2022, 89, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2023, 89, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2024, 89, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2025, 89, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2026, 89, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2027, 89, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2028, 89, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2029, 89, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2030, 89, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2031, 89, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2032, 89, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2033, 89, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2034, 89, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2035, 89, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2036, 89, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2037, 89, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2038, 89, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2039, 89, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2040, 89, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2041, 73, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2042, 73, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2043, 73, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2044, 73, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2045, 73, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2046, 73, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2047, 73, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2048, 73, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2049, 73, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2050, 73, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2051, 73, NULL, '2026-09-11', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'On Duty', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2052, 73, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2053, 73, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2054, 73, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2055, 73, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2056, 73, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2057, 73, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2058, 73, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2059, 73, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2060, 73, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2061, 73, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2062, 73, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2063, 73, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2064, 73, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2065, 73, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2066, 73, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2067, 73, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2068, 73, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2069, 73, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2070, 73, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2071, 73, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2072, 73, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2073, 73, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2074, 161, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2075, 161, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2076, 161, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2077, 161, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2078, 161, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2079, 161, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2080, 161, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2081, 161, NULL, '2026-09-08', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2082, 161, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2083, 161, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2084, 161, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2085, 161, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2086, 161, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2087, 161, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2088, 161, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2089, 161, NULL, '2026-09-16', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2090, 161, NULL, '2026-09-17', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2091, 161, NULL, '2026-09-18', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2092, 161, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2093, 161, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2094, 161, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2095, 161, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2096, 161, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2097, 161, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2098, 161, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2099, 161, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2100, 161, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2101, 161, NULL, '2026-09-28', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2102, 161, NULL, '2026-09-29', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2103, 161, NULL, '2026-09-30', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2104, 161, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2105, 161, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2106, 161, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2107, 82, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2108, 82, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2109, 82, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2110, 82, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2111, 82, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2112, 82, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2113, 82, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2114, 82, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2115, 82, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2116, 82, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2117, 82, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2118, 82, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2119, 82, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2120, 82, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2121, 82, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2122, 82, NULL, '2026-09-16', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2123, 82, NULL, '2026-09-17', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2124, 82, NULL, '2026-09-18', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2125, 82, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2126, 82, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2127, 82, NULL, '2026-09-21', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2128, 82, NULL, '2026-09-22', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2129, 82, NULL, '2026-09-23', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2130, 82, NULL, '2026-09-24', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2131, 82, NULL, '2026-09-25', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2132, 82, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2133, 82, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2134, 82, NULL, '2026-09-28', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2135, 82, NULL, '2026-09-29', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2136, 82, NULL, '2026-09-30', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2137, 82, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2138, 82, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2139, 127, NULL, '2026-09-01', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2140, 127, NULL, '2026-09-02', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2141, 127, NULL, '2026-09-03', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2142, 127, NULL, '2026-09-04', NULL, NULL, 0.00, 'holiday', 'manual', NULL, 0, 0, 0.00, 'Holiday', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2143, 127, NULL, '2026-09-05', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2144, 127, NULL, '2026-09-06', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2145, 127, NULL, '2026-09-07', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2146, 127, NULL, '2026-09-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2147, 127, NULL, '2026-09-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2148, 127, NULL, '2026-09-10', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2149, 127, NULL, '2026-09-11', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2150, 127, NULL, '2026-09-12', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2151, 127, NULL, '2026-09-13', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2152, 127, NULL, '2026-09-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2153, 127, NULL, '2026-09-15', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2154, 127, NULL, '2026-09-16', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2155, 127, NULL, '2026-09-17', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2156, 127, NULL, '2026-09-18', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2157, 127, NULL, '2026-09-19', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2158, 127, NULL, '2026-09-20', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2159, 127, NULL, '2026-09-21', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2160, 127, NULL, '2026-09-22', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2161, 127, NULL, '2026-09-23', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2162, 127, NULL, '2026-09-24', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2163, 127, NULL, '2026-09-25', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2164, 127, NULL, '2026-09-26', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2165, 127, NULL, '2026-09-27', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Week Off', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2166, 127, NULL, '2026-09-28', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Earned Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2167, 127, NULL, '2026-09-29', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, 'Earned Leave', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2168, 127, NULL, '2026-09-30', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-08 08:46:25', 0, 0),
(2169, 127, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2170, 127, NULL, '2026-10-04', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 08:46:25', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2171, 117, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-08 17:48:56', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2173, 96, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-08 17:54:27', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2174, 159, NULL, '2026-10-08', NULL, NULL, 0.00, 'leave', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-08 18:16:10', 0, NULL, '2026-10-08 18:16:10', 0, 0),
(2175, 116, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.50, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 18:16:19', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2176, 88, NULL, '2026-10-08', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 18:16:26', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(2177, 100, NULL, '2026-10-08', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.50, 'Absent', NULL, NULL, NULL, '2026-10-08 18:17:11', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(2178, 85, NULL, '2026-10-08', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.50, 'Absent', NULL, NULL, NULL, '2026-10-08 18:17:25', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(2179, 105, NULL, '2026-10-08', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.50, 'Absent', NULL, NULL, NULL, '2026-10-08 18:17:32', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(2181, 128, NULL, '2026-10-08', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.50, 'Absent', NULL, NULL, NULL, '2026-10-08 18:17:48', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(2182, 78, NULL, '2026-10-08', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 18:18:06', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(2183, 102, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.50, 'Present', NULL, NULL, NULL, '2026-10-08 18:18:15', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2184, 101, NULL, '2026-10-08', NULL, NULL, 0.00, 'absent', 'manual', NULL, 0, 0, 0.00, 'Absent', NULL, NULL, NULL, '2026-10-08 18:18:32', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(2185, 82, NULL, '2026-10-08', NULL, NULL, 8.50, 'absent', 'manual', NULL, 0, 0, 0.50, 'Absent', NULL, NULL, NULL, '2026-10-08 18:18:44', 0, NULL, '2026-10-09 14:33:59', 0, 0),
(2186, 127, NULL, '2026-10-08', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.50, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-08 18:18:50', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2187, 111, NULL, '2026-10-14', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-09 14:13:02', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2188, 84, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-09 14:24:54', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2189, 116, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-09 14:33:58', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2190, 88, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2191, 115, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2192, 104, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2193, 103, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2194, 93, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2195, 83, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2196, 111, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2197, 76, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2198, 95, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2199, 114, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2200, 112, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2201, 77, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2202, 113, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2203, 121, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2204, 106, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2205, 97, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2206, 75, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2207, 94, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2208, 107, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2209, 119, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2210, 142, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2211, 162, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2212, 81, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2213, 79, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2214, 98, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2215, 86, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2216, 108, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2217, 78, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2218, 120, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2219, 102, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2220, 74, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2221, 87, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2222, 158, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2223, 84, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2224, 101, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2225, 125, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2226, 92, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2227, 89, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2228, 73, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2229, 161, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2230, 127, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-09 14:33:59', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2231, 116, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-09 14:41:24', 0, NULL, '2026-10-12 10:19:35', 1066025873, 0),
(2232, 110, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-09 14:55:26', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2233, 109, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.50, NULL, NULL, NULL, NULL, '2026-10-09 14:55:32', 0, NULL, '2026-10-09 14:56:12', 1066025873, 0),
(2234, 100, NULL, '2026-10-09', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, '', 'manual', NULL, 0, 0, 0.00, 'Bulk marked by admin', NULL, NULL, NULL, '2026-10-09 14:55:42', 0, NULL, '2026-10-09 14:55:42', 0, 0),
(2235, 117, NULL, '2026-10-03', NULL, NULL, 0.00, 'weekend', 'manual', NULL, 0, 0, 0.00, NULL, NULL, NULL, NULL, '2026-10-12 07:35:01', 0, NULL, '2026-10-12 07:35:01', 0, 0),
(2236, 74, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 8.50, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 09:36:49', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2237, 117, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2238, 88, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0);
INSERT INTO `attendance` (`id`, `user_id`, `org_emp_code`, `attendance_date`, `check_in`, `check_out`, `working_hours`, `status`, `source`, `raw_status`, `late_minutes`, `early_leave_minutes`, `overtime_hours`, `notes`, `check_in_ip`, `check_in_location`, `check_out_ip`, `created_at`, `break_minutes`, `check_out_location`, `updated_at`, `early_minutes`, `overtime_minutes`) VALUES
(2239, 103, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2240, 104, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2241, 83, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2242, 111, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2243, 76, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2244, 110, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2245, 114, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2246, 112, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2247, 109, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2248, 113, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2249, 99, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2250, 121, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2251, 106, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2252, 97, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2253, 75, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2254, 94, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2255, 107, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2256, 162, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2257, 72, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2258, 142, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2259, 128, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2260, 81, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2261, 98, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2262, 86, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2263, 108, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2264, 78, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2265, 120, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2266, 102, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2267, 87, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2268, 158, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2269, 161, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2270, 101, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2271, 92, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2272, 89, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2273, 73, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0),
(2274, 82, NULL, '2026-10-12', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0.00, 'present', 'manual', NULL, 0, 0, 0.00, 'Present (Manual Punch)', NULL, NULL, NULL, '2026-10-12 10:19:35', 0, NULL, '2026-10-12 10:19:35', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `attendance_holidays`
--

CREATE TABLE `attendance_holidays` (
  `id` int(11) NOT NULL,
  `holiday_date` date NOT NULL,
  `name` varchar(150) NOT NULL,
  `type` enum('public','restricted','optional') DEFAULT 'public',
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance_imports`
--

CREATE TABLE `attendance_imports` (
  `id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `total_rows` int(11) DEFAULT 0,
  `imported` int(11) DEFAULT 0,
  `updated` int(11) DEFAULT 0,
  `skipped` int(11) DEFAULT 0,
  `errors` int(11) DEFAULT 0,
  `period_from` date DEFAULT NULL,
  `period_to` date DEFAULT NULL,
  `imported_by` int(11) DEFAULT NULL,
  `import_log` longtext DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_imports`
--

INSERT INTO `attendance_imports` (`id`, `file_name`, `total_rows`, `imported`, `updated`, `skipped`, `errors`, `period_from`, `period_to`, `imported_by`, `import_log`, `created_at`) VALUES
(1, 'Employee_Present_Absent_Status_08-10-2026.csv', 861, 1746, 265, 1, 807, '2026-09-01', '2026-10-08', 1, '=== ATTENDANCE IMPORT ===\nFile: Employee_Present_Absent_Status_08-10-2026.csv\nFormat: CSV\nPeriod: 2026-09-01 to 2026-10-08\nDate columns: 38\n\nX Row 1: No match for code=\'TP19096\' name=\'\'\nX Row 2: No match for code=\'TP19193\' name=\'\'\nX Row 3: No match for code=\'DIC-NeGD-397\' name=\'\'\nX Row 4: No match for code=\'DIC-477\' name=\'\'\nX Row 5: No match for code=\'DIC-549\' name=\'\'\nX Row 6: No match for code=\'TP39670\' name=\'\'\nX Row 7: No match for code=\'TP19121\' name=\'\'\nX Row 8: No match for code=\'DIC-649\' name=\'\'\nX Row 9: No match for code=\'TP19248\' name=\'\'\nX Row 10: No match for code=\'TP40919\' name=\'\'\nX Row 11: No match for code=\'DIC-540\' name=\'\'\nX Row 12: No match for code=\'DIC-NEGD-475\' name=\'\'\nX Row 13: No match for code=\'DIC-609\' name=\'\'\nX Row 14: No match for code=\'TP33285\' name=\'\'\nX Row 15: No match for code=\'DIC-NeGD-149\' name=\'\'\nX Row 16: No match for code=\'TP33929\' name=\'\'\nX Row 18: No match for code=\'DIC-NeGD-168\' name=\'\'\nX Row 19: No match for code=\'TP26314\' name=\'\'\nX Row 20: No match for code=\'TP64043\' name=\'\'\nX Row 21: No match for code=\'DIC-532\' name=\'\'\nX Row 22: No match for code=\'TP19246\' name=\'\'\nX Row 23: No match for code=\'TP50777\' name=\'\'\nX Row 24: No match for code=\'TP37529\' name=\'\'\nX Row 25: No match for code=\'DIC-507\' name=\'\'\nX Row 26: No match for code=\'DIC-NEGD-465\' name=\'\'\nX Row 27: No match for code=\'DIC-NeGD-068\' name=\'\'\nX Row 28: No match for code=\'TP19172\' name=\'\'\nX Row 29: No match for code=\'TP19173\' name=\'\'\nX Row 30: No match for code=\'TP22987\' name=\'\'\nX Row 31: No match for code=\'TP32431\' name=\'\'\nX Row 33: No match for code=\'TP18997\' name=\'\'\nX Row 34: No match for code=\'DIC-545\' name=\'\'\nX Row 35: No match for code=\'TP18999\' name=\'\'\nX Row 36: No match for code=\'DIC-NEGD-470\' name=\'\'\nX Row 37: No match for code=\'DIC-619\' name=\'\'\nX Row 38: No match for code=\'TP19371\' name=\'\'\nX Row 40: No match for code=\'TP33158\' name=\'\'\nX Row 41: No match for code=\'TP19708\' name=\'\'\nX Row 42: No match for code=\'TP42461\' name=\'\'\nX Row 43: No match for code=\'TP50776\' name=\'\'\nX Row 44: No match for code=\'TP44277\' name=\'\'\nX Row 45: No match for code=\'TP19251\' name=\'\'\nX Row 46: No match for code=\'TP19191\' name=\'\'\nX Row 47: No match for code=\'TP61656\' name=\'\'\nX Row 48: No match for code=\'TP19691\' name=\'\'\nX Row 49: No match for code=\'TP19000\' name=\'\'\nX Row 50: No match for code=\'TP18996\' name=\'\'\nX Row 51: No match for code=\'DIC-NeGD-211\' name=\'\'\nX Row 52: No match for code=\'TP20859\' name=\'\'\nX Row 53: No match for code=\'TP27876\' name=\'\'\nX Row 54: No match for code=\'TP19002\' name=\'\'\nX Row 55: No match for code=\'TP44894\' name=\'\'\nX Row 56: No match for code=\'DIC-657\' name=\'\'\nX Row 57: No match for code=\'DIC-NeGD-189\' name=\'\'\nX Row 58: No match for code=\'DIC-NeGD-159\' name=\'\'\nX Row 59: No match for code=\'TP19097\' name=\'\'\nX Row 60: No match for code=\'TP25503\' name=\'\'\nX Row 61: No match for code=\'TP26246\' name=\'\'\nX Row 62: No match for code=\'TP53235\' name=\'\'\nX Row 63: No match for code=\'TP64038\' name=\'\'\nX Row 64: No match for code=\'DIC-NeGD-194\' name=\'\'\nX Row 65: No match for code=\'TP39986\' name=\'\'\nX Row 66: No match for code=\'DIC-NeGD-271\' name=\'\'\nX Row 67: No match for code=\'TP37528\' name=\'\'\nX Row 68: No match for code=\'DIC-NeGD-182\' name=\'\'\nX Row 69: No match for code=\'DIC-NeGD-398\' name=\'\'\nX Row 70: No match for code=\'DIC-517\' name=\'\'\nX Row 71: No match for code=\'TP19375\' name=\'\'\nX Row 72: No match for code=\'TP44485\' name=\'\'\nX Row 73: No match for code=\'TP19373\' name=\'\'\nX Row 74: No match for code=\'DIC-495\' name=\'\'\nX Row 76: No match for code=\'TP19254\' name=\'\'\nX Row 77: No match for code=\'DIC-NeGD-028\' name=\'\'\nX Row 78: No match for code=\'TP19168\' name=\'\'\nX Row 79: No match for code=\'TP45033\' name=\'\'\nX Row 80: No match for code=\'DIC-NeGD-099\' name=\'\'\nX Row 83: No match for code=\'TP50348\' name=\'\'\nX Row 84: No match for code=\'TP18958\' name=\'\'\nX Row 85: No match for code=\'TP64037\' name=\'\'\nX Row 86: No match for code=\'TP19697\' name=\'\'\nX Row 87: No match for code=\'DIC-DIGI-027\' name=\'\'\nX Row 88: No match for code=\'TP27998\' name=\'\'\nX Row 89: No match for code=\'DIC-354\' name=\'\'\nX Row 90: No match for code=\'TP22988\' name=\'\'\nX Row 92: No match for code=\'DIC-NeGD-164\' name=\'\'\nX Row 95: No match for code=\'TP50778\' name=\'\'\nX Row 96: No match for code=\'TP22983\' name=\'\'\nX Row 97: No match for code=\'DIC-NeGD-193\' name=\'\'\nX Row 98: No match for code=\'TP20838\' name=\'\'\nX Row 99: No match for code=\'DIC-NeGD-173\' name=\'\'\nX Row 100: No match for code=\'DIC-NEGD-466\' name=\'\'\nX Row 101: No match for code=\'TP18994\' name=\'\'\nX Row 102: No match for code=\'DIC-NEGD-474\' name=\'\'\nX Row 103: No match for code=\'DIC-376\' name=\'\'\nX Row 104: No match for code=\'DIC-NeGD-043\' name=\'\'\nX Row 105: No match for code=\'DIC-R 009\' name=\'\'\nX Row 106: No match for code=\'DIC-NeGD-249\' name=\'\'\nX Row 107: No match for code=\'TP50765\' name=\'\'\nX Row 108: No match for code=\'TP19675\' name=\'\'\nX Row 109: No match for code=\'DIC-NeGD-076\' name=\'\'\nX Row 110: No match for code=\'DIC-NEGD-420\' name=\'\'\nX Row 111: No match for code=\'DIC-NeGD-065\' name=\'\'\nX Row 112: No match for code=\'TP19372\' name=\'\'\nX Row 113: No match for code=\'TP19119\' name=\'\'\nX Row 114: No match for code=\'TP19255\' name=\'\'\nX Row 115: No match for code=\'TP44482\' name=\'\'\nX Row 116: No match for code=\'DIC-NeGD-175\' name=\'\'\nX Row 117: No match for code=\'DIC-NeGD-251\' name=\'\'\nX Row 118: No match for code=\'TP20006\' name=\'\'\nX Row 119: No match for code=\'TP19095\' name=\'\'\nX Row 120: No match for code=\'TP19004\' name=\'\'\nX Row 121: No match for code=\'TP20863\' name=\'\'\nX Row 122: No match for code=\'TP64042\' name=\'\'\nX Row 123: No match for code=\'TP19194\' name=\'\'\nX Row 124: No match for code=\'TP32125\' name=\'\'\nX Row 125: No match for code=\'DIC-617\' name=\'\'\nX Row 126: No match for code=\'TP49078\' name=\'\'\nX Row 127: No match for code=\'TP19258\' name=\'\'\nX Row 128: No match for code=\'TP19379\' name=\'\'\nX Row 129: No match for code=\'TP61610\' name=\'\'\nX Row 130: No match for code=\'DIC-525\' name=\'\'\nX Row 131: No match for code=\'TP40920\' name=\'\'\nX Row 132: No match for code=\'TP19257\' name=\'\'\nX Row 133: No match for code=\'TP19003\' name=\'\'\nX Row 134: No match for code=\'TP19126\' name=\'\'\nX Row 135: No match for code=\'TP19125\' name=\'\'\nX Row 136: No match for code=\'TP19005\' name=\'\'\nX Row 137: No match for code=\'TP50779\' name=\'\'\nX Row 138: No match for code=\'TP50347\' name=\'\'\nX Row 139: No match for code=\'TP20842\' name=\'\'\nX Row 140: No match for code=\'DIC-544\' name=\'\'\nX Row 141: No match for code=\'TP19262\' name=\'\'\nX Row 142: No match for code=\'DIC-NeGD-185\' name=\'\'\nX Row 143: No match for code=\'TP19377\' name=\'\'\nX Row 144: No match for code=\'TP19007\' name=\'\'\nX Row 145: No match for code=\'TP19167\' name=\'\'\nX Row 146: No match for code=\'TP19661\' name=\'\'\nX Row 147: No match for code=\'TP19259\' name=\'\'\nX Row 148: No match for code=\'TP19263\' name=\'\'\nX Row 149: No match for code=\'TP19117\' name=\'\'\nX Row 150: No match for code=\'DIC-NEGD-424\' name=\'\'\nX Row 151: No match for code=\'DIC-479\' name=\'\'\nX Row 152: No match for code=\'TP19260\' name=\'\'\nX Row 153: No match for code=\'TP19129\' name=\'\'\nX Row 154: No match for code=\'TP42457\' name=\'\'\nX Row 155: No match for code=\'DIC-438\' name=\'\'\nX Row 156: No match for code=\'TP19265\' name=\'\'\nX Row 157: No match for code=\'DIC-306\' name=\'\'\nX Row 158: No match for code=\'TP19268\' name=\'\'\nX Row 160: No match for code=\'DIC-NeGD-061\' name=\'\'\nX Row 161: No match for code=\'DIC-NeGD-035\' name=\'\'\nX Row 162: No match for code=\'DIC-606\' name=\'\'\nX Row 163: No match for code=\'TP19267\' name=\'\'\nX Row 164: No match for code=\'TP19050\' name=\'\'\nX Row 165: No match for code=\'TP19266\' name=\'\'\nX Row 166: No match for code=\'TP19008\' name=\'\'\nX Row 167: No match for code=\'DIC-512\' name=\'\'\nX Row 168: No match for code=\'TP42456\' name=\'\'\nX Row 169: No match for code=\'DIC-R 060\' name=\'\'\nX Row 170: No match for code=\'DIC-NeGD-335\' name=\'\'\nX Row 171: No match for code=\'TP19688\' name=\'\'\nX Row 172: No match for code=\'DIC-NeGD-071\' name=\'\'\nX Row 173: No match for code=\'DIC-DIGI-020\' name=\'\'\nX Row 174: No match for code=\'DIC-NeGD-119\' name=\'\'\nX Row 175: No match for code=\'TP64040\' name=\'\'\nX Row 176: No match for code=\'TP19685\' name=\'\'\nX Row 177: No match for code=\'DIC-DIGI-006\' name=\'\'\nX Row 178: No match for code=\'TP30474\' name=\'\'\nX Row 179: No match for code=\'DIC-345\' name=\'\'\nX Row 180: No match for code=\'TP19043\' name=\'\'\nX Row 181: No match for code=\'TP37533\' name=\'\'\nX Row 182: No match for code=\'TP19689\' name=\'\'\nX Row 184: No match for code=\'DIC-408\' name=\'\'\nX Row 185: No match for code=\'TP19133\' name=\'\'\nX Row 186: No match for code=\'DIC-NeGD-383\' name=\'\'\nX Row 187: No match for code=\'DIC-NeGD-095\' name=\'\'\nX Row 188: No match for code=\'TP18979\' name=\'\'\nX Row 189: No match for code=\'TP30757\' name=\'\'\nX Row 190: No match for code=\'DIC-642\' name=\'\'\nX Row 192: No match for code=\'DIC-585\' name=\'\'\nX Row 193: No match for code=\'TP33928\' name=\'\'\nX Row 194: No match for code=\'DIC-NEGD-464\' name=\'\'\nX Row 195: No match for code=\'TP33771\' name=\'\'\nX Row 196: No match for code=\'TP18976\' name=\'\'\nX Row 197: No match for code=\'DIC-536\' name=\'\'\nX Row 198: No match for code=\'TP19271\' name=\'\'\nX Row 199: No match for code=\'TP19006\' name=\'\'\nX Row 200: No match for code=\'TP53599\' name=\'\'\nX Row 201: No match for code=\'TP19009\' name=\'\'\nX Row 202: No match for code=\'TP19115\' name=\'\'\nX Row 203: No match for code=\'DIC-NeGD-393\' name=\'\'\nX Row 204: No match for code=\'TP19739\' name=\'\'\nX Row 205: No match for code=\'DIC-352\' name=\'\'\nX Row 206: No match for code=\'TP27207\' name=\'\'\nX Row 207: No match for code=\'DIC-247\' name=\'\'\nX Row 208: No match for code=\'TP19135\' name=\'\'\nX Row 209: No match for code=\'TP19137\' name=\'\'\nX Row 210: No match for code=\'TP41244\' name=\'\'\nX Row 211: No match for code=\'TP42259\' name=\'\'\nX Row 212: No match for code=\'TP19692\' name=\'\'\nX Row 213: No match for code=\'TP19136\' name=\'\'\nX Row 214: No match for code=\'TP19197\' name=\'\'\nX Row 215: No match for code=\'DIC-NeGD-200\' name=\'\'\nX Row 216: No match for code=\'DIC-615\' name=\'\'\nX Row 217: No match for code=\'DIC-NeGD-040\' name=\'\'\nX Row 218: No match for code=\'DIC-441\' name=\'\'\nX Row 221: No match for code=\'DIC-NeGD-204\' name=\'\'\nX Row 222: No match for code=\'DIC-R 022\' name=\'\'\nX Row 223: No match for code=\'DIC-404\' name=\'\'\nX Row 224: No match for code=\'DIC-NeGD-057\' name=\'\'\nX Row 225: No match for code=\'DIC-R 046\' name=\'\'\nX Row 226: No match for code=\'TP19272\' name=\'\'\nX Row 227: No match for code=\'TP18977\' name=\'\'\nX Row 228: No match for code=\'TP62123\' name=\'\'\nX Row 229: No match for code=\'TP19196\' name=\'\'\nX Row 232: No match for code=\'TP66135\' name=\'\'\nX Row 233: No match for code=\'DIC-528\' name=\'\'\nX Row 234: No match for code=\'TP50781\' name=\'\'\nX Row 235: No match for code=\'TP20846\' name=\'\'\nX Row 236: No match for code=\'DIC-R 061\' name=\'\'\nX Row 237: No match for code=\'TP19010\' name=\'\'\nX Row 238: No match for code=\'TP50782\' name=\'\'\nX Row 239: No match for code=\'TP19380\' name=\'\'\nX Row 240: No match for code=\'TP19134\' name=\'\'\nX Row 241: No match for code=\'TP33157\' name=\'\'\nX Row 242: No match for code=\'TP19012\' name=\'\'\nX Row 243: No match for code=\'DIC-468\' name=\'\'\nX Row 244: No match for code=\'TP40989\' name=\'\'\nX Row 246: No match for code=\'DIC-648\' name=\'\'\nX Row 247: No match for code=\'TP19679\' name=\'\'\nX Row 248: No match for code=\'TP41070\' name=\'\'\nX Row 249: No match for code=\'TP19140\' name=\'\'\nX Row 250: No match for code=\'TP19704\' name=\'\'\nX Row 251: No match for code=\'TP32428\' name=\'\'\nX Row 252: No match for code=\'TP19390\' name=\'\'\nX Row 253: No match for code=\'DIC-NeGD-273\' name=\'\'\nX Row 254: No match for code=\'TP30769\' name=\'\'\nX Row 255: No match for code=\'TP19138\' name=\'\'\nX Row 256: No match for code=\'DIC-NeGD-105\' name=\'\'\nX Row 257: No match for code=\'DIC-NEGD-472\' name=\'\'\nX Row 258: No match for code=\'TP38384\' name=\'\'\nX Row 260: No match for code=\'TP19674\' name=\'\'\nX Row 261: No match for code=\'DIC-576\' name=\'\'\nX Row 262: No match for code=\'TP53230\' name=\'\'\nX Row 263: No match for code=\'TP19201\' name=\'\'\nX Row 264: No match for code=\'DIC-379\' name=\'\'\nX Row 265: No match for code=\'TP19013\' name=\'\'\nX Row 266: No match for code=\'DIC-342\' name=\'\'\nX Row 267: No match for code=\'DIC-R 045\' name=\'\'\nX Row 268: No match for code=\'TP19163\' name=\'\'\nX Row 269: No match for code=\'TP30400\' name=\'\'\nX Row 270: No match for code=\'DIC-633\' name=\'\'\nX Row 271: No match for code=\'DIC-NeGD-339\' name=\'\'\nX Row 272: No match for code=\'DIC-DIGI-001\' name=\'\'\nX Row 273: No match for code=\'DIC-NeGD-160\' name=\'\'\nX Row 274: No match for code=\'TP54633\' name=\'\'\nX Row 275: No match for code=\'DIC-NeGD-147\' name=\'\'\nX Row 276: No match for code=\'TP19088\' name=\'\'\nX Row 277: No match for code=\'DIC-NeGD-073\' name=\'\'\nX Row 278: No match for code=\'DIC-NeGD-032\' name=\'\'\nX Row 279: No match for code=\'TP28000\' name=\'\'\nX Row 280: No match for code=\'DIC-NeGD-197\' name=\'\'\nX Row 281: No match for code=\'TP19279\' name=\'\'\nX Row 283: No match for code=\'DIC-612\' name=\'\'\nX Row 284: No match for code=\'DIC-NeGD-396\' name=\'\'\nX Row 286: No match for code=\'TP39624\' name=\'\'\nX Row 287: No match for code=\'TP19203\' name=\'\'\nX Row 288: No match for code=\'TP19278\' name=\'\'\nX Row 290: No match for code=\'TP19142\' name=\'\'\nX Row 291: No match for code=\'TP40917\' name=\'\'\nX Row 293: No match for code=\'TP19733\' name=\'\'\nX Row 294: No match for code=\'DIC-NeGD-205\' name=\'\'\nX Row 295: No match for code=\'TP19282\' name=\'\'\nX Row 296: No match for code=\'TP23754\' name=\'\'\nX Row 297: No match for code=\'DIC-R 052\' name=\'\'\nX Row 298: No match for code=\'DIC-NeGD-088\' name=\'\'\nX Row 299: No match for code=\'TP19014\' name=\'\'\nX Row 300: No match for code=\'TP19143\' name=\'\'\nX Row 301: No match for code=\'DIC-NeGD-239\' name=\'\'\nX Row 302: No match for code=\'DIC-614\' name=\'\'\nX Row 303: No match for code=\'TP45196\' name=\'\'\nX Row 304: No match for code=\'TP42360\' name=\'\'\nX Row 305: No match for code=\'TP19285\' name=\'\'\nX Row 306: No match for code=\'TP19290\' name=\'\'\nX Row 307: No match for code=\'DIC-394\' name=\'\'\nX Row 308: No match for code=\'DIC-NEGD-456\' name=\'\'\nX Row 309: No match for code=\'TP19387\' name=\'\'\nX Row 310: No match for code=\'TP22991\' name=\'\'\nX Row 312: No match for code=\'DIC-NeGD-369\' name=\'\'\nX Row 313: No match for code=\'DIC-NeGD-060\' name=\'\'\nX Row 314: No match for code=\'DIC-NeGD-187\' name=\'\'\nX Row 315: No match for code=\'TP19169\' name=\'\'\nX Row 316: No match for code=\'TP19294\' name=\'\'\nX Row 317: No match for code=\'TP19208\' name=\'\'\nX Row 318: No match for code=\'TP19204\' name=\'\'\nX Row 319: No match for code=\'DIC-NeGD-048\' name=\'\'\nX Row 320: No match for code=\'TP28001\' name=\'\'\nX Row 321: No match for code=\'DIC-380\' name=\'\'\nX Row 323: No match for code=\'DIC-309\' name=\'\'\nX Row 324: No match for code=\'TP25498\' name=\'\'\nX Row 326: No match for code=\'TP19141\' name=\'\'\nX Row 327: No match for code=\'TP19144\' name=\'\'\nX Row 328: No match for code=\'DIC-R 011\' name=\'\'\nX Row 329: No match for code=\'TP19188\' name=\'\'\nX Row 330: No match for code=\'DIC-644\' name=\'\'\nX Row 331: No match for code=\'TP18982\' name=\'\'\nX Row 332: No match for code=\'TP19700\' name=\'\'\nX Row 333: No match for code=\'TP19205\' name=\'\'\nX Row 334: No match for code=\'TP45827\' name=\'\'\nX Row 335: No match for code=\'DIC-571\' name=\'\'\nX Row 336: No match for code=\'DIC-NeGD-242\' name=\'\'\nX Row 338: No match for code=\'DIC-NEGD-440\' name=\'\'\nX Row 339: No match for code=\'DIC-NeGD-093\' name=\'\'\nX Row 340: No match for code=\'TP18992\' name=\'\'\nX Row 341: No match for code=\'DIC-NeGD-247\' name=\'\'\nX Row 343: No match for code=\'DIC-656\' name=\'\'\nX Row 344: No match for code=\'DIC-653\' name=\'\'\nX Row 345: No match for code=\'DIC-608\' name=\'\'\nX Row 346: No match for code=\'DIC-230\' name=\'\'\nX Row 347: No match for code=\'TP19289\' name=\'\'\nX Row 348: No match for code=\'DIC-501\' name=\'\'\nX Row 349: No match for code=\'DIC-NeGD-098\' name=\'\'\nX Row 350: No match for code=\'DIC-599\' name=\'\'\nX Row 351: No match for code=\'TP53234\' name=\'\'\nX Row 352: No match for code=\'TP19298\' name=\'\'\nX Row 353: No match for code=\'TP19206\' name=\'\'\nX Row 354: No match for code=\'TP25500\' name=\'\'\nX Row 355: No match for code=\'DIC-NeGD-207\' name=\'\'\nX Row 356: No match for code=\'DIC-NeGD-166\' name=\'\'\nX Row 357: No match for code=\'TP19063\' name=\'\'\nX Row 358: No match for code=\'TP19304\' name=\'\'\nX Row 359: No match for code=\'TP19176\' name=\'\'\nX Row 360: No match for code=\'DIC-476\' name=\'\'\nX Row 361: No match for code=\'TP19017\' name=\'\'\nX Row 362: No match for code=\'TP22985\' name=\'\'\nX Row 363: No match for code=\'TP19015\' name=\'\'\nX Row 364: No match for code=\'DIC-647\' name=\'\'\nX Row 365: No match for code=\'TP64847\' name=\'\'\nX Row 366: No match for code=\'TP18966\' name=\'\'\nX Row 368: No match for code=\'TP19177\' name=\'\'\nX Row 369: No match for code=\'DIC-607\' name=\'\'\nX Row 370: No match for code=\'TP54631\' name=\'\'\nX Row 371: No match for code=\'DIC-NeGD-141\' name=\'\'\nX Row 373: No match for code=\'DIC-488\' name=\'\'\nX Row 374: No match for code=\'DIC-592\' name=\'\'\nX Row 375: No match for code=\'DIC-347\' name=\'\'\nX Row 376: No match for code=\'TP33161\' name=\'\'\nX Row 377: No match for code=\'DIC-646\' name=\'\'\nX Row 378: No match for code=\'DIC-574\' name=\'\'\nX Row 379: No match for code=\'DIC-453\' name=\'\'\nX Row 380: No match for code=\'TP19307\' name=\'\'\nX Row 381: No match for code=\'TP19303\' name=\'\'\nX Row 382: No match for code=\'DIC-NeGD-334\' name=\'\'\nX Row 383: No match for code=\'TP19210\' name=\'\'\nX Row 384: No match for code=\'DIC-NeGD-282\' name=\'\'\nX Row 385: No match for code=\'TP44276\' name=\'\'\nX Row 386: No match for code=\'TP19308\' name=\'\'\nX Row 387: No match for code=\'DIC-NEGD-434\' name=\'\'\nX Row 388: No match for code=\'DIC-655\' name=\'\'\nX Row 389: No match for code=\'DIC-459\' name=\'\'\nX Row 390: No match for code=\'DIC-498\' name=\'\'\nX Row 391: No match for code=\'DIC-559\' name=\'\'\nX Row 392: No match for code=\'TP44484\' name=\'\'\nX Row 393: No match for code=\'DIC-538\' name=\'\'\nX Row 394: No match for code=\'TP64039\' name=\'\'\nX Row 395: No match for code=\'TP19309\' name=\'\'\nX Row 396: No match for code=\'TP41073\' name=\'\'\nX Row 397: No match for code=\'DIC-562\' name=\'\'\nX Row 398: No match for code=\'TP39671\' name=\'\'\nX Row 399: No match for code=\'DIC-236\' name=\'\'\nX Row 400: No match for code=\'TP30759\' name=\'\'\nX Row 401: No match for code=\'DIC-NeGD-163\' name=\'\'\nX Row 402: No match for code=\'TP19016\' name=\'\'\nX Row 403: No match for code=\'DIC-527\' name=\'\'\nX Row 404: No match for code=\'DIC-631\' name=\'\'\nX Row 405: No match for code=\'DIC-474\' name=\'\'\nX Row 406: No match for code=\'DIC-NeGD-033\' name=\'\'\nX Row 407: No match for code=\'DIC-R 027\' name=\'\'\nX Row 408: No match for code=\'TP19974\' name=\'\'\nX Row 409: No match for code=\'DIC-NeGD-077\' name=\'\'\nX Row 410: No match for code=\'DIC-572\' name=\'\'\nX Row 411: No match for code=\'DIC-594\' name=\'\'\nX Row 412: No match for code=\'DIC-NeGD-059\' name=\'\'\nX Row 413: No match for code=\'TP42463\' name=\'\'\nX Row 414: No match for code=\'DIC-R 008\' name=\'\'\nX Row 415: No match for code=\'DIC-NeGD-209\' name=\'\'\nX Row 416: No match for code=\'DIC-NeGD-266\' name=\'\'\nX Row 417: No match for code=\'TP19215\' name=\'\'\nX Row 418: No match for code=\'DIC-NEGD-471\' name=\'\'\nX Row 419: No match for code=\'TP19145\' name=\'\'\nX Row 420: No match for code=\'DIC-511\' name=\'\'\nX Row 421: No match for code=\'TP25369\' name=\'\'\nX Row 422: No match for code=\'TP19178\' name=\'\'\nX Row 423: No match for code=\'TP19314\' name=\'\'\nX Row 424: No match for code=\'TP19686\' name=\'\'\nX Row 425: No match for code=\'TP19165\' name=\'\'\nX Row 426: No match for code=\'DIC-NeGD-385\' name=\'\'\nX Row 427: No match for code=\'TP19018\' name=\'\'\nX Row 428: No match for code=\'DIC-531\' name=\'\'\nX Row 429: No match for code=\'DIC-NeGD-262\' name=\'\'\nX Row 430: No match for code=\'TP20138\' name=\'\'\nX Row 431: No match for code=\'TP30758\' name=\'\'\nX Row 432: No match for code=\'TP40510\' name=\'\'\nX Row 433: No match for code=\'TP19019\' name=\'\'\nX Row 434: No match for code=\'DIC-502\' name=\'\'\nX Row 435: No match for code=\'TP19224\' name=\'\'\nX Row 436: No match for code=\'TP19020\' name=\'\'\nX Row 437: No match for code=\'DIC-DIGI-022\' name=\'\'\nX Row 438: No match for code=\'TP19065\' name=\'\'\nX Row 440: No match for code=\'DIC-NeGD-181\' name=\'\'\nX Row 441: No match for code=\'TP19382\' name=\'\'\nX Row 442: No match for code=\'DIC-NeGD-155\' name=\'\'\nX Row 443: No match for code=\'TP19146\' name=\'\'\nX Row 444: No match for code=\'DIC-NEGD-427\' name=\'\'\nX Row 445: No match for code=\'TP19312\' name=\'\'\nX Row 446: No match for code=\'TP20867\' name=\'\'\nX Row 447: No match for code=\'TP25505\' name=\'\'\nX Row 448: No match for code=\'DIC-NeGD-272\' name=\'\'\nX Row 449: No match for code=\'TP44280\' name=\'\'\nX Row 450: No match for code=\'TP19731\' name=\'\'\nX Row 451: No match for code=\'DIC-487\' name=\'\'\nX Row 452: No match for code=\'TP25851\' name=\'\'\nX Row 453: No match for code=\'TP19062\' name=\'\'\nX Row 454: No match for code=\'DIC-NeGD-151\' name=\'\'\nX Row 455: No match for code=\'TP19090\' name=\'\'\nX Row 456: No match for code=\'DIC-546\' name=\'\'\nX Row 457: No match for code=\'TP19313\' name=\'\'\nX Row 458: No match for code=\'DIC-637\' name=\'\'\nX Row 459: No match for code=\'TP19212\' name=\'\'\nX Row 460: No match for code=\'DIC-NeGD-070\' name=\'\'\nX Row 462: No match for code=\'DIC-NEGD-451\' name=\'\'\nX Row 463: No match for code=\'DIC-NEGD-452\' name=\'\'\nX Row 464: No match for code=\'DIC-NeGD-050\' name=\'\'\nX Row 465: No match for code=\'DIC-NeGD-157\' name=\'\'\nX Row 466: No match for code=\'TP19415\' name=\'\'\nX Row 467: No match for code=\'TP19668\' name=\'\'\nX Row 468: No match for code=\'TP64036\' name=\'\'\nX Row 469: No match for code=\'TP63503\' name=\'\'\nX Row 470: No match for code=\'TP23760\' name=\'\'\nX Row 471: No match for code=\'DIC-NeGD-145\' name=\'\'\nX Row 472: No match for code=\'TP36743\' name=\'\'\nX Row 473: No match for code=\'TP19022\' name=\'\'\nX Row 474: No match for code=\'TP30753\' name=\'\'\nX Row 475: No match for code=\'TP41242\' name=\'\'\nX Row 476: No match for code=\'DIC-NeGD-154\' name=\'\'\nX Row 477: No match for code=\'TP18975\' name=\'\'\nX Row 478: No match for code=\'TP25499\' name=\'\'\nX Row 479: No match for code=\'TP30760\' name=\'\'\nX Row 480: No match for code=\'TP19082\' name=\'\'\nX Row 481: No match for code=\'TP19221\' name=\'\'\nX Row 482: No match for code=\'DIC-NEGD-448\' name=\'\'\nX Row 483: No match for code=\'DIC-602\' name=\'\'\nX Row 484: No match for code=\'TP18985\' name=\'\'\nX Row 485: No match for code=\'DIC-483\' name=\'\'\nX Row 486: No match for code=\'DIC-210\' name=\'\'\nX Row 487: No match for code=\'TP41072\' name=\'\'\nX Row 488: No match for code=\'DIC-NeGD-042\' name=\'\'\nX Row 489: No match for code=\'TP19407\' name=\'\'\nX Row 490: No match for code=\'TP33775\' name=\'\'\nX Row 491: No match for code=\'TP32430\' name=\'\'\nX Row 492: No match for code=\'TP33545\' name=\'\'\nX Row 493: No match for code=\'DIC-600\' name=\'\'\nX Row 494: No match for code=\'TP30761\' name=\'\'\nX Row 495: No match for code=\'TP49079\' name=\'\'\nX Row 496: No match for code=\'TP64034\' name=\'\'\nX Row 497: No match for code=\'TP19027\' name=\'\'\nX Row 498: No match for code=\'DIC-R 030\' name=\'\'\nX Row 499: No match for code=\'TP19189\' name=\'\'\nX Row 500: No match for code=\'DIC-NeGD-371\' name=\'\'\nX Row 501: No match for code=\'DIC-NeGD-221\' name=\'\'\nX Row 502: No match for code=\'DIC-NeGD-051\' name=\'\'\nX Row 503: No match for code=\'DIC-NeGD-230\' name=\'\'\nX Row 504: No match for code=\'TP19147\' name=\'\'\nX Row 505: No match for code=\'TP20136\' name=\'\'\nX Row 506: No match for code=\'TP19703\' name=\'\'\nX Row 507: No match for code=\'DIC-NeGD-389\' name=\'\'\nX Row 508: No match for code=\'TP19393\' name=\'\'\nX Row 509: No match for code=\'TP19320\' name=\'\'\nX Row 510: No match for code=\'TP43840\' name=\'\'\nX Row 511: No match for code=\'DIC-NeGD-091\' name=\'\'\nX Row 512: No match for code=\'DIC-628\' name=\'\'\nX Row 514: No match for code=\'TP20008\' name=\'\'\nX Row 515: No match for code=\'DIC-323\' name=\'\'\nX Row 516: No match for code=\'TP43826\' name=\'\'\nX Row 517: No match for code=\'TP19227\' name=\'\'\nX Row 518: No match for code=\'TP19230\' name=\'\'\nX Row 519: No match for code=\'DIC-611\' name=\'\'\nX Row 520: No match for code=\'DIC-NEGD-446\' name=\'\'\nX Row 521: No match for code=\'TP19695\' name=\'\'\nX Row 522: No match for code=\'DIC-NeGD-036\' name=\'\'\nX Row 523: No match for code=\'DIC-591\' name=\'\'\nX Row 524: No match for code=\'DIC-NeGD-268\' name=\'\'\nX Row 525: No match for code=\'DIC-NeGD-170\' name=\'\'\nX Row 526: No match for code=\'TP19317\' name=\'\'', '2026-10-08 14:16:25');
INSERT INTO `attendance_imports` (`id`, `file_name`, `total_rows`, `imported`, `updated`, `skipped`, `errors`, `period_from`, `period_to`, `imported_by`, `import_log`, `created_at`) VALUES
(2, 'Employee_Present_Absent_Status_09-10-2026.csv', 861, 42, 1976, 1, 809, '2026-09-01', '2026-10-09', 1, '=== ATTENDANCE IMPORT ===\nFile: Employee_Present_Absent_Status_09-10-2026.csv\nFormat: CSV\nPeriod: 2026-09-01 to 2026-10-09\nDate columns: 39\n\nX Row 1: No match for code=\'TP19096\' name=\'\'\nX Row 2: No match for code=\'TP19193\' name=\'\'\nX Row 3: No match for code=\'DIC-NeGD-397\' name=\'\'\nX Row 4: No match for code=\'DIC-477\' name=\'\'\nX Row 5: No match for code=\'DIC-549\' name=\'\'\nX Row 6: No match for code=\'TP39670\' name=\'\'\nX Row 7: No match for code=\'TP19121\' name=\'\'\nX Row 8: No match for code=\'DIC-649\' name=\'\'\nX Row 9: No match for code=\'TP19248\' name=\'\'\nX Row 10: No match for code=\'TP40919\' name=\'\'\nX Row 11: No match for code=\'DIC-540\' name=\'\'\nX Row 12: No match for code=\'DIC-NEGD-475\' name=\'\'\nX Row 13: No match for code=\'DIC-609\' name=\'\'\nX Row 14: No match for code=\'TP33285\' name=\'\'\nX Row 15: No match for code=\'DIC-NeGD-149\' name=\'\'\nX Row 16: No match for code=\'TP33929\' name=\'\'\nX Row 18: No match for code=\'DIC-NeGD-168\' name=\'\'\nX Row 19: No match for code=\'TP26314\' name=\'\'\nX Row 20: No match for code=\'TP64043\' name=\'\'\nX Row 21: No match for code=\'DIC-532\' name=\'\'\nX Row 22: No match for code=\'TP19246\' name=\'\'\nX Row 23: No match for code=\'TP50777\' name=\'\'\nX Row 24: No match for code=\'TP37529\' name=\'\'\nX Row 25: No match for code=\'DIC-507\' name=\'\'\nX Row 26: No match for code=\'DIC-NEGD-465\' name=\'\'\nX Row 27: No match for code=\'DIC-NeGD-068\' name=\'\'\nX Row 28: No match for code=\'TP19172\' name=\'\'\nX Row 29: No match for code=\'TP19173\' name=\'\'\nX Row 30: No match for code=\'TP22987\' name=\'\'\nX Row 31: No match for code=\'TP32431\' name=\'\'\nX Row 33: No match for code=\'TP18997\' name=\'\'\nX Row 34: No match for code=\'DIC-545\' name=\'\'\nX Row 35: No match for code=\'TP18999\' name=\'\'\nX Row 36: No match for code=\'DIC-NEGD-470\' name=\'\'\nX Row 37: No match for code=\'DIC-619\' name=\'\'\nX Row 38: No match for code=\'TP19371\' name=\'\'\nX Row 40: No match for code=\'TP33158\' name=\'\'\nX Row 41: No match for code=\'TP19708\' name=\'\'\nX Row 42: No match for code=\'TP42461\' name=\'\'\nX Row 43: No match for code=\'TP50776\' name=\'\'\nX Row 44: No match for code=\'TP44277\' name=\'\'\nX Row 45: No match for code=\'TP19251\' name=\'\'\nX Row 46: No match for code=\'TP19191\' name=\'\'\nX Row 47: No match for code=\'TP61656\' name=\'\'\nX Row 48: No match for code=\'TP19691\' name=\'\'\nX Row 49: No match for code=\'TP19000\' name=\'\'\nX Row 50: No match for code=\'TP18996\' name=\'\'\nX Row 51: No match for code=\'DIC-NeGD-211\' name=\'\'\nX Row 52: No match for code=\'TP20859\' name=\'\'\nX Row 53: No match for code=\'TP27876\' name=\'\'\nX Row 54: No match for code=\'TP19002\' name=\'\'\nX Row 55: No match for code=\'TP44894\' name=\'\'\nX Row 56: No match for code=\'DIC-657\' name=\'\'\nX Row 57: No match for code=\'DIC-NeGD-189\' name=\'\'\nX Row 58: No match for code=\'DIC-NeGD-159\' name=\'\'\nX Row 59: No match for code=\'TP19097\' name=\'\'\nX Row 60: No match for code=\'TP25503\' name=\'\'\nX Row 61: No match for code=\'TP26246\' name=\'\'\nX Row 62: No match for code=\'TP53235\' name=\'\'\nX Row 63: No match for code=\'TP64038\' name=\'\'\nX Row 64: No match for code=\'DIC-NeGD-194\' name=\'\'\nX Row 65: No match for code=\'TP39986\' name=\'\'\nX Row 66: No match for code=\'DIC-NeGD-271\' name=\'\'\nX Row 67: No match for code=\'TP37528\' name=\'\'\nX Row 68: No match for code=\'DIC-NeGD-182\' name=\'\'\nX Row 69: No match for code=\'DIC-NeGD-398\' name=\'\'\nX Row 70: No match for code=\'DIC-517\' name=\'\'\nX Row 71: No match for code=\'TP19375\' name=\'\'\nX Row 72: No match for code=\'TP44485\' name=\'\'\nX Row 73: No match for code=\'TP19373\' name=\'\'\nX Row 74: No match for code=\'DIC-495\' name=\'\'\nX Row 76: No match for code=\'TP19254\' name=\'\'\nX Row 77: No match for code=\'DIC-NeGD-028\' name=\'\'\nX Row 78: No match for code=\'TP19168\' name=\'\'\nX Row 79: No match for code=\'TP45033\' name=\'\'\nX Row 80: No match for code=\'DIC-NeGD-099\' name=\'\'\nX Row 83: No match for code=\'TP50348\' name=\'\'\nX Row 84: No match for code=\'TP18958\' name=\'\'\nX Row 85: No match for code=\'TP64037\' name=\'\'\nX Row 86: No match for code=\'TP19697\' name=\'\'\nX Row 87: No match for code=\'DIC-DIGI-027\' name=\'\'\nX Row 88: No match for code=\'TP27998\' name=\'\'\nX Row 89: No match for code=\'DIC-354\' name=\'\'\nX Row 90: No match for code=\'TP22988\' name=\'\'\nX Row 92: No match for code=\'DIC-NeGD-164\' name=\'\'\nX Row 94: No match for code=\'DIC-582\' name=\'\'\nX Row 95: No match for code=\'TP50778\' name=\'\'\nX Row 96: No match for code=\'TP22983\' name=\'\'\nX Row 97: No match for code=\'DIC-NeGD-193\' name=\'\'\nX Row 98: No match for code=\'TP20838\' name=\'\'\nX Row 99: No match for code=\'DIC-NeGD-173\' name=\'\'\nX Row 100: No match for code=\'DIC-NEGD-466\' name=\'\'\nX Row 101: No match for code=\'TP18994\' name=\'\'\nX Row 102: No match for code=\'DIC-NEGD-474\' name=\'\'\nX Row 103: No match for code=\'DIC-376\' name=\'\'\nX Row 104: No match for code=\'DIC-NeGD-043\' name=\'\'\nX Row 105: No match for code=\'DIC-R 009\' name=\'\'\nX Row 106: No match for code=\'DIC-NeGD-249\' name=\'\'\nX Row 107: No match for code=\'TP50765\' name=\'\'\nX Row 108: No match for code=\'TP19675\' name=\'\'\nX Row 109: No match for code=\'DIC-NeGD-076\' name=\'\'\nX Row 110: No match for code=\'DIC-NEGD-420\' name=\'\'\nX Row 111: No match for code=\'DIC-NeGD-065\' name=\'\'\nX Row 112: No match for code=\'TP19372\' name=\'\'\nX Row 113: No match for code=\'TP19119\' name=\'\'\nX Row 114: No match for code=\'TP19255\' name=\'\'\nX Row 115: No match for code=\'TP44482\' name=\'\'\nX Row 116: No match for code=\'DIC-NeGD-175\' name=\'\'\nX Row 117: No match for code=\'DIC-NeGD-251\' name=\'\'\nX Row 118: No match for code=\'TP20006\' name=\'\'\nX Row 119: No match for code=\'TP19095\' name=\'\'\nX Row 120: No match for code=\'TP19004\' name=\'\'\nX Row 121: No match for code=\'TP20863\' name=\'\'\nX Row 122: No match for code=\'TP64042\' name=\'\'\nX Row 123: No match for code=\'TP19194\' name=\'\'\nX Row 124: No match for code=\'TP32125\' name=\'\'\nX Row 125: No match for code=\'DIC-617\' name=\'\'\nX Row 126: No match for code=\'TP49078\' name=\'\'\nX Row 127: No match for code=\'TP19258\' name=\'\'\nX Row 128: No match for code=\'TP19379\' name=\'\'\nX Row 129: No match for code=\'TP61610\' name=\'\'\nX Row 130: No match for code=\'DIC-525\' name=\'\'\nX Row 131: No match for code=\'TP40920\' name=\'\'\nX Row 132: No match for code=\'TP19257\' name=\'\'\nX Row 133: No match for code=\'TP19003\' name=\'\'\nX Row 134: No match for code=\'TP19126\' name=\'\'\nX Row 135: No match for code=\'TP19125\' name=\'\'\nX Row 136: No match for code=\'TP19005\' name=\'\'\nX Row 137: No match for code=\'TP50779\' name=\'\'\nX Row 138: No match for code=\'TP50347\' name=\'\'\nX Row 139: No match for code=\'TP20842\' name=\'\'\nX Row 140: No match for code=\'DIC-544\' name=\'\'\nX Row 141: No match for code=\'TP19262\' name=\'\'\nX Row 142: No match for code=\'DIC-NeGD-185\' name=\'\'\nX Row 143: No match for code=\'TP19377\' name=\'\'\nX Row 144: No match for code=\'TP19007\' name=\'\'\nX Row 145: No match for code=\'TP19167\' name=\'\'\nX Row 146: No match for code=\'TP19661\' name=\'\'\nX Row 147: No match for code=\'TP19259\' name=\'\'\nX Row 148: No match for code=\'TP19263\' name=\'\'\nX Row 149: No match for code=\'TP19117\' name=\'\'\nX Row 150: No match for code=\'DIC-NEGD-424\' name=\'\'\nX Row 151: No match for code=\'DIC-479\' name=\'\'\nX Row 152: No match for code=\'TP19260\' name=\'\'\nX Row 153: No match for code=\'TP19129\' name=\'\'\nX Row 154: No match for code=\'TP42457\' name=\'\'\nX Row 155: No match for code=\'DIC-438\' name=\'\'\nX Row 156: No match for code=\'TP19265\' name=\'\'\nX Row 157: No match for code=\'DIC-306\' name=\'\'\nX Row 158: No match for code=\'TP19268\' name=\'\'\nX Row 160: No match for code=\'DIC-NeGD-061\' name=\'\'\nX Row 161: No match for code=\'DIC-NeGD-035\' name=\'\'\nX Row 162: No match for code=\'DIC-606\' name=\'\'\nX Row 163: No match for code=\'TP19267\' name=\'\'\nX Row 164: No match for code=\'TP19050\' name=\'\'\nX Row 165: No match for code=\'TP19266\' name=\'\'\nX Row 166: No match for code=\'TP19008\' name=\'\'\nX Row 167: No match for code=\'DIC-512\' name=\'\'\nX Row 168: No match for code=\'TP42456\' name=\'\'\nX Row 169: No match for code=\'DIC-R 060\' name=\'\'\nX Row 170: No match for code=\'DIC-NeGD-335\' name=\'\'\nX Row 171: No match for code=\'TP19688\' name=\'\'\nX Row 172: No match for code=\'DIC-NeGD-071\' name=\'\'\nX Row 173: No match for code=\'DIC-DIGI-020\' name=\'\'\nX Row 174: No match for code=\'DIC-NeGD-119\' name=\'\'\nX Row 175: No match for code=\'TP64040\' name=\'\'\nX Row 176: No match for code=\'TP19685\' name=\'\'\nX Row 177: No match for code=\'DIC-DIGI-006\' name=\'\'\nX Row 178: No match for code=\'TP30474\' name=\'\'\nX Row 179: No match for code=\'DIC-345\' name=\'\'\nX Row 180: No match for code=\'TP19043\' name=\'\'\nX Row 181: No match for code=\'TP37533\' name=\'\'\nX Row 182: No match for code=\'TP19689\' name=\'\'\nX Row 184: No match for code=\'DIC-408\' name=\'\'\nX Row 185: No match for code=\'TP19133\' name=\'\'\nX Row 186: No match for code=\'DIC-NeGD-383\' name=\'\'\nX Row 187: No match for code=\'DIC-NeGD-095\' name=\'\'\nX Row 188: No match for code=\'TP18979\' name=\'\'\nX Row 189: No match for code=\'TP30757\' name=\'\'\nX Row 190: No match for code=\'DIC-642\' name=\'\'\nX Row 192: No match for code=\'DIC-585\' name=\'\'\nX Row 193: No match for code=\'TP33928\' name=\'\'\nX Row 194: No match for code=\'DIC-NEGD-464\' name=\'\'\nX Row 195: No match for code=\'TP33771\' name=\'\'\nX Row 196: No match for code=\'TP18976\' name=\'\'\nX Row 197: No match for code=\'DIC-536\' name=\'\'\nX Row 198: No match for code=\'TP19271\' name=\'\'\nX Row 199: No match for code=\'TP19006\' name=\'\'\nX Row 200: No match for code=\'TP53599\' name=\'\'\nX Row 201: No match for code=\'TP19009\' name=\'\'\nX Row 202: No match for code=\'TP19115\' name=\'\'\nX Row 203: No match for code=\'DIC-NeGD-393\' name=\'\'\nX Row 204: No match for code=\'TP19739\' name=\'\'\nX Row 205: No match for code=\'DIC-352\' name=\'\'\nX Row 206: No match for code=\'TP27207\' name=\'\'\nX Row 207: No match for code=\'DIC-247\' name=\'\'\nX Row 208: No match for code=\'TP19135\' name=\'\'\nX Row 209: No match for code=\'TP19137\' name=\'\'\nX Row 210: No match for code=\'TP41244\' name=\'\'\nX Row 211: No match for code=\'TP42259\' name=\'\'\nX Row 212: No match for code=\'TP19692\' name=\'\'\nX Row 213: No match for code=\'TP19136\' name=\'\'\nX Row 214: No match for code=\'TP19197\' name=\'\'\nX Row 215: No match for code=\'DIC-NeGD-200\' name=\'\'\nX Row 216: No match for code=\'DIC-615\' name=\'\'\nX Row 217: No match for code=\'DIC-NeGD-040\' name=\'\'\nX Row 218: No match for code=\'DIC-441\' name=\'\'\nX Row 221: No match for code=\'DIC-NeGD-204\' name=\'\'\nX Row 222: No match for code=\'DIC-R 022\' name=\'\'\nX Row 223: No match for code=\'DIC-404\' name=\'\'\nX Row 224: No match for code=\'DIC-NeGD-057\' name=\'\'\nX Row 225: No match for code=\'DIC-R 046\' name=\'\'\nX Row 226: No match for code=\'TP19272\' name=\'\'\nX Row 227: No match for code=\'TP18977\' name=\'\'\nX Row 228: No match for code=\'TP62123\' name=\'\'\nX Row 229: No match for code=\'TP19196\' name=\'\'\nX Row 232: No match for code=\'TP66135\' name=\'\'\nX Row 233: No match for code=\'DIC-528\' name=\'\'\nX Row 234: No match for code=\'TP50781\' name=\'\'\nX Row 235: No match for code=\'TP20846\' name=\'\'\nX Row 236: No match for code=\'DIC-R 061\' name=\'\'\nX Row 237: No match for code=\'TP19010\' name=\'\'\nX Row 238: No match for code=\'TP50782\' name=\'\'\nX Row 239: No match for code=\'TP19380\' name=\'\'\nX Row 240: No match for code=\'TP19134\' name=\'\'\nX Row 241: No match for code=\'TP33157\' name=\'\'\nX Row 242: No match for code=\'TP19012\' name=\'\'\nX Row 243: No match for code=\'DIC-468\' name=\'\'\nX Row 244: No match for code=\'TP40989\' name=\'\'\nX Row 246: No match for code=\'DIC-648\' name=\'\'\nX Row 247: No match for code=\'TP19679\' name=\'\'\nX Row 248: No match for code=\'TP41070\' name=\'\'\nX Row 249: No match for code=\'TP19140\' name=\'\'\nX Row 250: No match for code=\'TP19704\' name=\'\'\nX Row 251: No match for code=\'TP32428\' name=\'\'\nX Row 252: No match for code=\'TP19390\' name=\'\'\nX Row 253: No match for code=\'DIC-NeGD-273\' name=\'\'\nX Row 254: No match for code=\'TP30769\' name=\'\'\nX Row 255: No match for code=\'TP19138\' name=\'\'\nX Row 256: No match for code=\'DIC-NeGD-105\' name=\'\'\nX Row 257: No match for code=\'DIC-NEGD-472\' name=\'\'\nX Row 258: No match for code=\'TP38384\' name=\'\'\nX Row 260: No match for code=\'TP19674\' name=\'\'\nX Row 261: No match for code=\'DIC-576\' name=\'\'\nX Row 262: No match for code=\'TP53230\' name=\'\'\nX Row 263: No match for code=\'TP19201\' name=\'\'\nX Row 264: No match for code=\'DIC-379\' name=\'\'\nX Row 265: No match for code=\'TP19013\' name=\'\'\nX Row 266: No match for code=\'DIC-342\' name=\'\'\nX Row 267: No match for code=\'DIC-R 045\' name=\'\'\nX Row 268: No match for code=\'TP19163\' name=\'\'\nX Row 269: No match for code=\'TP30400\' name=\'\'\nX Row 270: No match for code=\'DIC-633\' name=\'\'\nX Row 271: No match for code=\'DIC-NeGD-339\' name=\'\'\nX Row 272: No match for code=\'DIC-DIGI-001\' name=\'\'\nX Row 273: No match for code=\'DIC-NeGD-160\' name=\'\'\nX Row 274: No match for code=\'TP54633\' name=\'\'\nX Row 275: No match for code=\'DIC-NeGD-147\' name=\'\'\nX Row 276: No match for code=\'TP19088\' name=\'\'\nX Row 277: No match for code=\'DIC-NeGD-073\' name=\'\'\nX Row 278: No match for code=\'DIC-NeGD-032\' name=\'\'\nX Row 279: No match for code=\'TP28000\' name=\'\'\nX Row 280: No match for code=\'DIC-NeGD-197\' name=\'\'\nX Row 281: No match for code=\'TP19279\' name=\'\'\nX Row 282: No match for code=\'DIC-485\' name=\'\'\nX Row 283: No match for code=\'DIC-612\' name=\'\'\nX Row 284: No match for code=\'DIC-NeGD-396\' name=\'\'\nX Row 286: No match for code=\'TP39624\' name=\'\'\nX Row 287: No match for code=\'TP19203\' name=\'\'\nX Row 288: No match for code=\'TP19278\' name=\'\'\nX Row 290: No match for code=\'TP19142\' name=\'\'\nX Row 291: No match for code=\'TP40917\' name=\'\'\nX Row 293: No match for code=\'TP19733\' name=\'\'\nX Row 294: No match for code=\'DIC-NeGD-205\' name=\'\'\nX Row 295: No match for code=\'TP19282\' name=\'\'\nX Row 296: No match for code=\'TP23754\' name=\'\'\nX Row 297: No match for code=\'DIC-R 052\' name=\'\'\nX Row 298: No match for code=\'DIC-NeGD-088\' name=\'\'\nX Row 299: No match for code=\'TP19014\' name=\'\'\nX Row 300: No match for code=\'TP19143\' name=\'\'\nX Row 301: No match for code=\'DIC-NeGD-239\' name=\'\'\nX Row 302: No match for code=\'DIC-614\' name=\'\'\nX Row 303: No match for code=\'TP45196\' name=\'\'\nX Row 304: No match for code=\'TP42360\' name=\'\'\nX Row 305: No match for code=\'TP19285\' name=\'\'\nX Row 306: No match for code=\'TP19290\' name=\'\'\nX Row 307: No match for code=\'DIC-394\' name=\'\'\nX Row 308: No match for code=\'DIC-NEGD-456\' name=\'\'\nX Row 309: No match for code=\'TP19387\' name=\'\'\nX Row 310: No match for code=\'TP22991\' name=\'\'\nX Row 312: No match for code=\'DIC-NeGD-369\' name=\'\'\nX Row 313: No match for code=\'DIC-NeGD-060\' name=\'\'\nX Row 314: No match for code=\'DIC-NeGD-187\' name=\'\'\nX Row 315: No match for code=\'TP19169\' name=\'\'\nX Row 316: No match for code=\'TP19294\' name=\'\'\nX Row 317: No match for code=\'TP19208\' name=\'\'\nX Row 318: No match for code=\'TP19204\' name=\'\'\nX Row 319: No match for code=\'DIC-NeGD-048\' name=\'\'\nX Row 320: No match for code=\'TP28001\' name=\'\'\nX Row 321: No match for code=\'DIC-380\' name=\'\'\nX Row 323: No match for code=\'DIC-309\' name=\'\'\nX Row 324: No match for code=\'TP25498\' name=\'\'\nX Row 326: No match for code=\'TP19141\' name=\'\'\nX Row 327: No match for code=\'TP19144\' name=\'\'\nX Row 328: No match for code=\'DIC-R 011\' name=\'\'\nX Row 329: No match for code=\'TP19188\' name=\'\'\nX Row 330: No match for code=\'DIC-644\' name=\'\'\nX Row 331: No match for code=\'TP18982\' name=\'\'\nX Row 332: No match for code=\'TP19700\' name=\'\'\nX Row 333: No match for code=\'TP19205\' name=\'\'\nX Row 334: No match for code=\'TP45827\' name=\'\'\nX Row 335: No match for code=\'DIC-571\' name=\'\'\nX Row 336: No match for code=\'DIC-NeGD-242\' name=\'\'\nX Row 338: No match for code=\'DIC-NEGD-440\' name=\'\'\nX Row 339: No match for code=\'DIC-NeGD-093\' name=\'\'\nX Row 340: No match for code=\'TP18992\' name=\'\'\nX Row 341: No match for code=\'DIC-NeGD-247\' name=\'\'\nX Row 343: No match for code=\'DIC-656\' name=\'\'\nX Row 344: No match for code=\'DIC-653\' name=\'\'\nX Row 345: No match for code=\'DIC-608\' name=\'\'\nX Row 346: No match for code=\'DIC-230\' name=\'\'\nX Row 347: No match for code=\'TP19289\' name=\'\'\nX Row 348: No match for code=\'DIC-501\' name=\'\'\nX Row 349: No match for code=\'DIC-NeGD-098\' name=\'\'\nX Row 350: No match for code=\'DIC-599\' name=\'\'\nX Row 351: No match for code=\'TP53234\' name=\'\'\nX Row 352: No match for code=\'TP19298\' name=\'\'\nX Row 353: No match for code=\'TP19206\' name=\'\'\nX Row 354: No match for code=\'TP25500\' name=\'\'\nX Row 355: No match for code=\'DIC-NeGD-207\' name=\'\'\nX Row 356: No match for code=\'DIC-NeGD-166\' name=\'\'\nX Row 357: No match for code=\'TP19063\' name=\'\'\nX Row 358: No match for code=\'TP19304\' name=\'\'\nX Row 359: No match for code=\'TP19176\' name=\'\'\nX Row 360: No match for code=\'DIC-476\' name=\'\'\nX Row 361: No match for code=\'TP19017\' name=\'\'\nX Row 362: No match for code=\'TP22985\' name=\'\'\nX Row 363: No match for code=\'TP19015\' name=\'\'\nX Row 364: No match for code=\'DIC-647\' name=\'\'\nX Row 365: No match for code=\'TP64847\' name=\'\'\nX Row 366: No match for code=\'TP18966\' name=\'\'\nX Row 368: No match for code=\'TP19177\' name=\'\'\nX Row 369: No match for code=\'DIC-607\' name=\'\'\nX Row 370: No match for code=\'TP54631\' name=\'\'\nX Row 371: No match for code=\'DIC-NeGD-141\' name=\'\'\nX Row 373: No match for code=\'DIC-488\' name=\'\'\nX Row 374: No match for code=\'DIC-347\' name=\'\'\nX Row 375: No match for code=\'DIC-592\' name=\'\'\nX Row 376: No match for code=\'TP33161\' name=\'\'\nX Row 377: No match for code=\'DIC-646\' name=\'\'\nX Row 378: No match for code=\'DIC-574\' name=\'\'\nX Row 379: No match for code=\'DIC-453\' name=\'\'\nX Row 380: No match for code=\'TP19307\' name=\'\'\nX Row 381: No match for code=\'TP19303\' name=\'\'\nX Row 382: No match for code=\'DIC-NeGD-334\' name=\'\'\nX Row 383: No match for code=\'TP19210\' name=\'\'\nX Row 384: No match for code=\'DIC-NeGD-282\' name=\'\'\nX Row 385: No match for code=\'TP44276\' name=\'\'\nX Row 386: No match for code=\'TP19308\' name=\'\'\nX Row 387: No match for code=\'DIC-NEGD-434\' name=\'\'\nX Row 388: No match for code=\'DIC-655\' name=\'\'\nX Row 389: No match for code=\'DIC-459\' name=\'\'\nX Row 390: No match for code=\'DIC-498\' name=\'\'\nX Row 391: No match for code=\'DIC-559\' name=\'\'\nX Row 392: No match for code=\'TP44484\' name=\'\'\nX Row 393: No match for code=\'DIC-538\' name=\'\'\nX Row 394: No match for code=\'TP64039\' name=\'\'\nX Row 395: No match for code=\'TP19309\' name=\'\'\nX Row 396: No match for code=\'TP41073\' name=\'\'\nX Row 397: No match for code=\'DIC-562\' name=\'\'\nX Row 398: No match for code=\'TP39671\' name=\'\'\nX Row 399: No match for code=\'DIC-236\' name=\'\'\nX Row 400: No match for code=\'TP30759\' name=\'\'\nX Row 401: No match for code=\'DIC-NeGD-163\' name=\'\'\nX Row 402: No match for code=\'TP19016\' name=\'\'\nX Row 403: No match for code=\'DIC-527\' name=\'\'\nX Row 404: No match for code=\'DIC-631\' name=\'\'\nX Row 405: No match for code=\'DIC-474\' name=\'\'\nX Row 406: No match for code=\'DIC-NeGD-033\' name=\'\'\nX Row 407: No match for code=\'DIC-R 027\' name=\'\'\nX Row 408: No match for code=\'TP19974\' name=\'\'\nX Row 409: No match for code=\'DIC-NeGD-077\' name=\'\'\nX Row 410: No match for code=\'DIC-572\' name=\'\'\nX Row 411: No match for code=\'DIC-594\' name=\'\'\nX Row 412: No match for code=\'DIC-NeGD-059\' name=\'\'\nX Row 413: No match for code=\'TP42463\' name=\'\'\nX Row 414: No match for code=\'DIC-R 008\' name=\'\'\nX Row 415: No match for code=\'DIC-NeGD-209\' name=\'\'\nX Row 416: No match for code=\'DIC-NeGD-266\' name=\'\'\nX Row 417: No match for code=\'TP19215\' name=\'\'\nX Row 418: No match for code=\'DIC-NEGD-471\' name=\'\'\nX Row 419: No match for code=\'TP19145\' name=\'\'\nX Row 420: No match for code=\'DIC-511\' name=\'\'\nX Row 421: No match for code=\'TP25369\' name=\'\'\nX Row 422: No match for code=\'TP19178\' name=\'\'\nX Row 423: No match for code=\'TP19314\' name=\'\'\nX Row 424: No match for code=\'TP19686\' name=\'\'\nX Row 425: No match for code=\'TP19165\' name=\'\'\nX Row 426: No match for code=\'DIC-NeGD-385\' name=\'\'\nX Row 427: No match for code=\'TP19018\' name=\'\'\nX Row 428: No match for code=\'DIC-531\' name=\'\'\nX Row 429: No match for code=\'DIC-NeGD-262\' name=\'\'\nX Row 430: No match for code=\'TP20138\' name=\'\'\nX Row 431: No match for code=\'TP30758\' name=\'\'\nX Row 432: No match for code=\'TP40510\' name=\'\'\nX Row 433: No match for code=\'TP19019\' name=\'\'\nX Row 434: No match for code=\'DIC-502\' name=\'\'\nX Row 435: No match for code=\'TP19224\' name=\'\'\nX Row 436: No match for code=\'TP19020\' name=\'\'\nX Row 437: No match for code=\'DIC-DIGI-022\' name=\'\'\nX Row 438: No match for code=\'TP19065\' name=\'\'\nX Row 440: No match for code=\'DIC-NeGD-181\' name=\'\'\nX Row 441: No match for code=\'TP19382\' name=\'\'\nX Row 442: No match for code=\'DIC-NeGD-155\' name=\'\'\nX Row 443: No match for code=\'TP19146\' name=\'\'\nX Row 444: No match for code=\'DIC-NEGD-427\' name=\'\'\nX Row 445: No match for code=\'TP19312\' name=\'\'\nX Row 446: No match for code=\'TP20867\' name=\'\'\nX Row 447: No match for code=\'TP25505\' name=\'\'\nX Row 448: No match for code=\'DIC-NeGD-272\' name=\'\'\nX Row 449: No match for code=\'TP44280\' name=\'\'\nX Row 450: No match for code=\'TP19731\' name=\'\'\nX Row 451: No match for code=\'DIC-487\' name=\'\'\nX Row 452: No match for code=\'TP25851\' name=\'\'\nX Row 453: No match for code=\'TP19062\' name=\'\'\nX Row 454: No match for code=\'DIC-NeGD-151\' name=\'\'\nX Row 455: No match for code=\'TP19090\' name=\'\'\nX Row 456: No match for code=\'DIC-546\' name=\'\'\nX Row 457: No match for code=\'TP19313\' name=\'\'\nX Row 458: No match for code=\'DIC-637\' name=\'\'\nX Row 459: No match for code=\'TP19212\' name=\'\'\nX Row 460: No match for code=\'DIC-NeGD-070\' name=\'\'\nX Row 462: No match for code=\'DIC-NEGD-451\' name=\'\'\nX Row 463: No match for code=\'DIC-NEGD-452\' name=\'\'\nX Row 464: No match for code=\'DIC-NeGD-050\' name=\'\'\nX Row 465: No match for code=\'DIC-NeGD-157\' name=\'\'\nX Row 466: No match for code=\'TP19415\' name=\'\'\nX Row 467: No match for code=\'TP19668\' name=\'\'\nX Row 468: No match for code=\'TP64036\' name=\'\'\nX Row 469: No match for code=\'TP63503\' name=\'\'\nX Row 470: No match for code=\'TP23760\' name=\'\'\nX Row 471: No match for code=\'DIC-NeGD-145\' name=\'\'\nX Row 472: No match for code=\'TP36743\' name=\'\'\nX Row 473: No match for code=\'TP19022\' name=\'\'\nX Row 474: No match for code=\'TP30753\' name=\'\'\nX Row 475: No match for code=\'TP41242\' name=\'\'\nX Row 476: No match for code=\'DIC-NeGD-154\' name=\'\'\nX Row 477: No match for code=\'TP18975\' name=\'\'\nX Row 478: No match for code=\'TP25499\' name=\'\'\nX Row 479: No match for code=\'TP30760\' name=\'\'\nX Row 480: No match for code=\'TP19082\' name=\'\'\nX Row 481: No match for code=\'TP19221\' name=\'\'\nX Row 482: No match for code=\'DIC-NEGD-448\' name=\'\'\nX Row 483: No match for code=\'DIC-602\' name=\'\'\nX Row 484: No match for code=\'TP18985\' name=\'\'\nX Row 485: No match for code=\'DIC-483\' name=\'\'\nX Row 486: No match for code=\'DIC-210\' name=\'\'\nX Row 487: No match for code=\'TP41072\' name=\'\'\nX Row 488: No match for code=\'DIC-NeGD-042\' name=\'\'\nX Row 489: No match for code=\'TP19407\' name=\'\'\nX Row 490: No match for code=\'TP33775\' name=\'\'\nX Row 491: No match for code=\'TP33545\' name=\'\'\nX Row 492: No match for code=\'TP32430\' name=\'\'\nX Row 493: No match for code=\'DIC-600\' name=\'\'\nX Row 494: No match for code=\'TP30761\' name=\'\'\nX Row 495: No match for code=\'TP49079\' name=\'\'\nX Row 496: No match for code=\'TP64034\' name=\'\'\nX Row 497: No match for code=\'TP19027\' name=\'\'\nX Row 498: No match for code=\'DIC-R 030\' name=\'\'\nX Row 499: No match for code=\'TP19189\' name=\'\'\nX Row 500: No match for code=\'DIC-NeGD-371\' name=\'\'\nX Row 501: No match for code=\'DIC-NeGD-221\' name=\'\'\nX Row 502: No match for code=\'DIC-NeGD-051\' name=\'\'\nX Row 503: No match for code=\'DIC-NeGD-230\' name=\'\'\nX Row 504: No match for code=\'TP19147\' name=\'\'\nX Row 505: No match for code=\'TP20136\' name=\'\'\nX Row 506: No match for code=\'TP19703\' name=\'\'\nX Row 507: No match for code=\'DIC-NeGD-389\' name=\'\'\nX Row 508: No match for code=\'TP19393\' name=\'\'\nX Row 509: No match for code=\'TP19320\' name=\'\'\nX Row 510: No match for code=\'DIC-NeGD-091\' name=\'\'\nX Row 511: No match for code=\'TP43840\' name=\'\'\nX Row 513: No match for code=\'DIC-628\' name=\'\'\nX Row 514: No match for code=\'TP20008\' name=\'\'\nX Row 515: No match for code=\'DIC-323\' name=\'\'\nX Row 516: No match for code=\'TP43826\' name=\'\'\nX Row 517: No match for code=\'TP19227\' name=\'\'\nX Row 518: No match for code=\'TP19230\' name=\'\'\nX Row 519: No match for code=\'DIC-611\' name=\'\'\nX Row 520: No match for code=\'DIC-NEGD-446\' name=\'\'\nX Row 521: No match for code=\'TP19695\' name=\'\'\nX Row 522: No match for code=\'DIC-NeGD-036\' name=\'\'\nX Row 523: No match for code=\'DIC-591\' name=\'\'\nX Row 524: No match for code=\'DIC-NeGD-268\' name=\'\'', '2026-10-09 20:03:59');
INSERT INTO `attendance_imports` (`id`, `file_name`, `total_rows`, `imported`, `updated`, `skipped`, `errors`, `period_from`, `period_to`, `imported_by`, `import_log`, `created_at`) VALUES
(3, 'Employee_Present_Absent_Status_12-10-2026.csv', 852, 38, 7, 0, 784, '2026-10-12', '2026-10-12', 1, '=== ATTENDANCE IMPORT ===\nFile: Employee_Present_Absent_Status_12-10-2026.csv\nFormat: CSV\nPeriod: 2026-10-12 to 2026-10-12\nDate columns: 1\n\nX Row 1: No match for code=\'TP19096\' name=\'Aakash Jaiswal\'\nX Row 2: No match for code=\'TP19193\' name=\'Aakash Sharma\'\nX Row 3: No match for code=\'DIC-NeGD-397\' name=\'AAKRITI RAJ\'\nX Row 4: No match for code=\'DIC-477\' name=\'AAKRITI SOHAL\'\nX Row 5: No match for code=\'DIC-549\' name=\'AAKRITI SRIVASTAVA\'\nX Row 6: No match for code=\'TP39670\' name=\'AASTHA JAIN\'\nX Row 7: No match for code=\'TP19121\' name=\'Aayush Bhardwaj\'\nX Row 8: No match for code=\'DIC-649\' name=\'Aayush Pandey\'\nX Row 9: No match for code=\'TP19248\' name=\'Abhay Kumar\'\nX Row 10: No match for code=\'TP40919\' name=\'ABHAY KUMAR KANAUJIYA\'\nX Row 11: No match for code=\'DIC-540\' name=\'ABHAY KUMAR SINGH\'\nX Row 12: No match for code=\'DIC-NEGD-475\' name=\'ABHAY MANCHANDA\'\nX Row 13: No match for code=\'DIC-609\' name=\'ABHILASH MALGURI\'\nX Row 14: No match for code=\'TP33285\' name=\'Abhinandan Tiwari\'\nX Row 15: No match for code=\'DIC-NeGD-149\' name=\'ABHINAV SHARMA\'\nX Row 16: No match for code=\'TP33929\' name=\'Abhinav Singh\'\nX Row 18: No match for code=\'DIC-NeGD-168\' name=\'ABHISHEK DEB\'\nX Row 19: No match for code=\'TP26314\' name=\'Abhishek Dusad\'\nX Row 20: No match for code=\'TP64043\' name=\'Abhishek Jha\'\nX Row 21: No match for code=\'DIC-532\' name=\'ABHISHEK KAPILA\'\nX Row 22: No match for code=\'TP19246\' name=\'Abhishek Karadbhuje\'\nX Row 23: No match for code=\'TP50777\' name=\'Abhishek Kumar\'\nX Row 24: No match for code=\'DIC-507\' name=\'ABHISHEK KUMAR\'\nX Row 25: No match for code=\'TP37529\' name=\'ABHISHEK KUMAR\'\nX Row 26: No match for code=\'DIC-NEGD-465\' name=\'ABHISHEK NAMDEV MORE\'\nX Row 27: No match for code=\'DIC-NeGD-068\' name=\'ABHISHEK PANCHAL\'\nX Row 28: No match for code=\'TP19172\' name=\'Abhishek Prakash\'\nX Row 29: No match for code=\'TP19173\' name=\'Abhishek Santanse\'\nX Row 30: No match for code=\'TP22987\' name=\'ABHISHEK YADAV\'\nX Row 31: No match for code=\'TP32431\' name=\'Aditya Bhati\'\nX Row 33: No match for code=\'TP18997\' name=\'Aditya Khadilkar\'\nX Row 34: No match for code=\'DIC-545\' name=\'ADITYA RAJ SINGH\'\nX Row 35: No match for code=\'TP18999\' name=\'Afzan Ansari\'\nX Row 36: No match for code=\'DIC-NEGD-470\' name=\'AISHWARYA PANDIT\'\nX Row 37: No match for code=\'DIC-619\' name=\'AISHWARYA SINGH\'\nX Row 38: No match for code=\'TP19371\' name=\'Aishwary Tiwari\'\nX Row 40: No match for code=\'TP33158\' name=\'Ajith\'\nX Row 41: No match for code=\'TP19708\' name=\'Ajoy Agarwal\'\nX Row 42: No match for code=\'TP42461\' name=\'Akanksha Bhaskar Waghmare\'\nX Row 43: No match for code=\'TP50776\' name=\'Akanksha Patel\'\nX Row 44: No match for code=\'TP44277\' name=\'Akanksha Rani\'\nX Row 45: No match for code=\'TP19251\' name=\'Akash K Kumar\'\nX Row 46: No match for code=\'TP19191\' name=\'Akash Kumar\'\nX Row 47: No match for code=\'TP61656\' name=\'Akash Sutar\'\nX Row 48: No match for code=\'TP19691\' name=\'AKHILESH KUMAR JAYSAWAL\'\nX Row 49: No match for code=\'TP19000\' name=\'Akshay Bhagate\'\nX Row 50: No match for code=\'TP18996\' name=\'Akshay Kaushik\'\nX Row 51: No match for code=\'DIC-NeGD-211\' name=\'AKSHAY MANGWANE\'\nX Row 52: No match for code=\'TP20859\' name=\'Akshay Sadaphal\'\nX Row 53: No match for code=\'TP19002\' name=\'Alamgeer Ansari\'\nX Row 54: No match for code=\'TP44894\' name=\'ALKA\'\nX Row 55: No match for code=\'DIC-657\' name=\'ALLENKI AKSHAY\'\nX Row 56: No match for code=\'DIC-NeGD-189\' name=\'AMAN\'\nX Row 57: No match for code=\'DIC-NeGD-159\' name=\'AMANDEEP KAUR SIDHU\'\nX Row 58: No match for code=\'TP19097\' name=\'Aman Gupta\'\nX Row 59: No match for code=\'TP25503\' name=\'Aman Kurre\'\nX Row 60: No match for code=\'TP26246\' name=\'Aman preet Singh\'\nX Row 61: No match for code=\'TP53235\' name=\'Aman Singh\'\nX Row 62: No match for code=\'TP64038\' name=\'Amarjeet Singh\'\nX Row 63: No match for code=\'DIC-NeGD-194\' name=\'AMAR SHRIVASTAV\'\nX Row 64: No match for code=\'TP39986\' name=\'AMIT\'\nX Row 65: No match for code=\'DIC-NeGD-271\' name=\'AMITAVO DEB\'\nX Row 66: No match for code=\'TP37528\' name=\'AMIT CHAUHAN\'\nX Row 67: No match for code=\'DIC-NeGD-182\' name=\'AMIT KUMAR\'\nX Row 68: No match for code=\'DIC-NeGD-398\' name=\'AMIT MAINI\'\nX Row 69: No match for code=\'DIC-517\' name=\'AMLAN ANIRBAN\'\nX Row 70: No match for code=\'TP19375\' name=\'Amol Jamdhade\'\nX Row 71: No match for code=\'TP44485\' name=\'Amol Sharma\'\nX Row 72: No match for code=\'TP19373\' name=\'Amrish Chavan\'\nX Row 73: No match for code=\'DIC-495\' name=\'AMRIT DEV RAI\'\nX Row 75: No match for code=\'TP19254\' name=\'Anandarup Kar\'\nX Row 76: No match for code=\'DIC-NeGD-028\' name=\'ANARASHI TRIPATI BALAJI PATRO\'\nX Row 77: No match for code=\'TP19168\' name=\'Anil Kumar\'\nX Row 78: No match for code=\'TP45033\' name=\'Anilkumar Krishnappa\'\nX Row 79: No match for code=\'DIC-NeGD-099\' name=\'ANISHA\'\nX Row 82: No match for code=\'TP50348\' name=\'Anish Thomas\'\nX Row 83: No match for code=\'TP18958\' name=\'Anita Kumari\'\nX Row 84: No match for code=\'TP64037\' name=\'Anita Thakkar\'\nX Row 85: No match for code=\'TP19697\' name=\'Anjali Jaiswal\'\nX Row 86: No match for code=\'DIC-DIGI-027\' name=\'ANJALI KUMARI\'\nX Row 87: No match for code=\'TP27998\' name=\'ANJALI YADAV\'\nX Row 88: No match for code=\'DIC-354\' name=\'ANKITA ANANT PAWAR\'\nX Row 89: No match for code=\'TP22988\' name=\'Ankita Anilkumar Dubey\'\nX Row 91: No match for code=\'DIC-NeGD-164\' name=\'ANKIT BALIYAN\'\nX Row 93: No match for code=\'DIC-582\' name=\'ANKIT JAIN\'\nX Row 94: No match for code=\'TP50778\' name=\'Ankit Purohit\'\nX Row 95: No match for code=\'TP22983\' name=\'ANKIT SHARMA\'\nX Row 96: No match for code=\'DIC-NeGD-193\' name=\'ANKUR\'\nX Row 97: No match for code=\'TP20838\' name=\'Ankush Kumar\'\nX Row 98: No match for code=\'DIC-NeGD-173\' name=\'ANKUSH SHARMA\'\nX Row 99: No match for code=\'DIC-NEGD-466\' name=\'ANNAPUREDDY ANIL\'\nX Row 100: No match for code=\'TP18994\' name=\'Annie Rajkhowa\'\nX Row 101: No match for code=\'DIC-NEGD-474\' name=\'ANOOP KUMAR\'\nX Row 102: No match for code=\'DIC-376\' name=\'ANSHUL CHAUHAN\'\nX Row 103: No match for code=\'DIC-NeGD-043\' name=\'ANSHUL GUPTA\'\nX Row 104: No match for code=\'DIC-R 009\' name=\'ANSHUL PORWAL\'\nX Row 105: No match for code=\'DIC-NeGD-249\' name=\'ANUJ KUMAR\'\nX Row 106: No match for code=\'TP50765\' name=\'Anuj Singh\'\nX Row 107: No match for code=\'TP19675\' name=\'ANURAG\'\nX Row 108: No match for code=\'DIC-NeGD-076\' name=\'ANUSHREE SUDHIR SHARMA\'\nX Row 109: No match for code=\'DIC-NEGD-420\' name=\'APARNA UNNI\'\nX Row 110: No match for code=\'DIC-NeGD-065\' name=\'ARCHA BAORI\'\nX Row 111: No match for code=\'TP19372\' name=\'Arif Khan\'\nX Row 112: No match for code=\'TP19119\' name=\'Arshad Arfi\'\nX Row 113: No match for code=\'TP19255\' name=\'Arunachalam Dhanapal\'\nX Row 114: No match for code=\'TP44482\' name=\'Arun Kumar\'\nX Row 115: No match for code=\'DIC-NeGD-175\' name=\'ARUN KUMAR\'\nX Row 116: No match for code=\'DIC-NeGD-251\' name=\'ARVIND RAI\'\nX Row 117: No match for code=\'TP20006\' name=\'Arvind Subramaniam\'\nX Row 118: No match for code=\'TP19095\' name=\'Aryan Jaiswal\'\nX Row 119: No match for code=\'TP19004\' name=\'Asad Ali\'\nX Row 120: No match for code=\'TP20863\' name=\'Asha Rathod\'\nX Row 121: No match for code=\'TP64042\' name=\'Ashish\'\nX Row 122: No match for code=\'TP19194\' name=\'Ashish Kapoor\'\nX Row 123: No match for code=\'TP32125\' name=\'Ashish Vason\'\nX Row 124: No match for code=\'DIC-617\' name=\'ASHU SOOD\'\nX Row 125: No match for code=\'TP49078\' name=\'Ashutosh Gupta\'\nX Row 126: No match for code=\'TP19258\' name=\'Ashwini Kumar Singh\'\nX Row 127: No match for code=\'TP19379\' name=\'Asma Samnani\'\nX Row 128: No match for code=\'TP61610\' name=\'Asmita Gitte\'\nX Row 129: No match for code=\'DIC-525\' name=\'ATHIRA BABU\'\nX Row 130: No match for code=\'TP40920\' name=\'ATUL\'\nX Row 131: No match for code=\'TP19257\' name=\'Atul Haldankar\'\nX Row 132: No match for code=\'TP19003\' name=\'Audhesh Kumar Lal\'\nX Row 133: No match for code=\'TP19126\' name=\'Avanti Patil\'\nX Row 134: No match for code=\'TP19125\' name=\'Avinash Pastor\'\nX Row 135: No match for code=\'TP19005\' name=\'Avnish Tomar\'\nX Row 136: No match for code=\'TP50779\' name=\'AYUSHI BHADAURIA\'\nX Row 137: No match for code=\'TP50347\' name=\'Azam Khan\'\nX Row 138: No match for code=\'TP20842\' name=\'Azhar Uddin\'\nX Row 139: No match for code=\'DIC-544\' name=\'BABITA ARORA\'\nX Row 140: No match for code=\'TP19262\' name=\'Babloo Kumawat\'\nX Row 141: No match for code=\'DIC-NeGD-185\' name=\'BABLU KUMAR\'\nX Row 142: No match for code=\'TP19377\' name=\'Babu Janarthana Prasad\'\nX Row 143: No match for code=\'TP19007\' name=\'Babu Prasad\'\nX Row 144: No match for code=\'TP19167\' name=\'Baburao Kashavatri\'\nX Row 145: No match for code=\'TP19661\' name=\'Badri Narayan Mishra\'\nX Row 146: No match for code=\'TP19259\' name=\'Baijanti Yadav\'\nX Row 147: No match for code=\'TP19263\' name=\'Balasaheb Karjule\'\nX Row 148: No match for code=\'TP19117\' name=\'Balwan Singh\'\nX Row 149: No match for code=\'DIC-NEGD-424\' name=\'BANANI MOHANTY\'\nX Row 150: No match for code=\'DIC-479\' name=\'BARKHA RANI\'\nX Row 151: No match for code=\'TP19260\' name=\'Bharat Raj\'\nX Row 152: No match for code=\'TP19129\' name=\'Bhaskar Joshi\'\nX Row 153: No match for code=\'TP42457\' name=\'Bhaskar Sarkar\'\nX Row 154: No match for code=\'DIC-438\' name=\'BHAWNA CHAURASIA\'\nX Row 155: No match for code=\'TP19265\' name=\'Bhoopendra Mondanwal\'\nX Row 156: No match for code=\'DIC-306\' name=\'BIDWAN KISHORE RAYMOHAPATRA\'\nX Row 157: No match for code=\'TP19268\' name=\'Bijesh Kashyap\'\nX Row 159: No match for code=\'DIC-NeGD-061\' name=\'BIRENDRA GORAIN\'\nX Row 160: No match for code=\'DIC-NeGD-035\' name=\'BISHNU PRASAD NAYAK\'\nX Row 161: No match for code=\'DIC-606\' name=\'CHANCHAL KUMAR  TRIPATHI\'\nX Row 162: No match for code=\'TP19267\' name=\'Chanchal Rani\'\nX Row 163: No match for code=\'TP19050\' name=\'Chandan Patel\'\nX Row 164: No match for code=\'TP19266\' name=\'Chand Basha\'\nX Row 165: No match for code=\'TP19008\' name=\'Chandrakanta Panda\'\nX Row 166: No match for code=\'DIC-512\' name=\'CHHAVI RASTOGI\'\nX Row 167: No match for code=\'TP42456\' name=\'Debabrata Mandal\'\nX Row 168: No match for code=\'DIC-R 060\' name=\'Debabrata Nayak\'\nX Row 169: No match for code=\'DIC-NeGD-335\' name=\'DEEKSHA\'\nX Row 170: No match for code=\'TP19688\' name=\'DEEPAK\'\nX Row 171: No match for code=\'DIC-NeGD-071\' name=\'DEEPAK KUMAR MISHRA\'\nX Row 172: No match for code=\'DIC-DIGI-020\' name=\'DEEPAK KUMAR RANA\'\nX Row 173: No match for code=\'DIC-NeGD-119\' name=\'DEEPAK MISHRA\'\nX Row 174: No match for code=\'TP64040\' name=\'Deepanshu\'\nX Row 175: No match for code=\'TP19685\' name=\'DEEPANSHU .\'\nX Row 176: No match for code=\'DIC-DIGI-006\' name=\'DEEPTI JHA\'\nX Row 177: No match for code=\'TP30474\' name=\'Devansh Srivastava\'\nX Row 178: No match for code=\'DIC-345\' name=\'DEVENDAR PAL\'\nX Row 179: No match for code=\'TP19043\' name=\'Devendra Kumar\'\nX Row 180: No match for code=\'TP37533\' name=\'DEVRAJ THAKUR\'\nX Row 181: No match for code=\'TP19689\' name=\'Dharmendra Yadav\'\nX Row 183: No match for code=\'DIC-408\' name=\'DHEERAJ KUMAR UPADHYAY\'\nX Row 184: No match for code=\'TP19133\' name=\'Dheeraj Singh\'\nX Row 185: No match for code=\'DIC-NeGD-383\' name=\'DHRUBAJIT GOSWAMI\'\nX Row 186: No match for code=\'DIC-NeGD-095\' name=\'DIGVIJAY SINGH SHYAMAL\'\nX Row 187: No match for code=\'TP18979\' name=\'Dimple Nishad\'\nX Row 188: No match for code=\'TP30757\' name=\'DINESH KUMAR PATHAK\'\nX Row 189: No match for code=\'DIC-642\' name=\'DINESH SINGH\'\nX Row 191: No match for code=\'DIC-585\' name=\'DIPJYOTI BHAUMIK\'\nX Row 192: No match for code=\'TP33928\' name=\'Divanshu Kedia\'\nX Row 193: No match for code=\'DIC-NEGD-464\' name=\'DIVESH PARSHIONIKAR\'\nX Row 194: No match for code=\'TP33771\' name=\'Divya Lal\'\nX Row 195: No match for code=\'TP18976\' name=\'Divya Rani\'\nX Row 196: No match for code=\'DIC-536\' name=\'DIVYA SARA IYPE\'\nX Row 197: No match for code=\'TP19271\' name=\'Divyesh Chauhan\'\nX Row 198: No match for code=\'TP19006\' name=\'Divy Singhal\'\nX Row 199: No match for code=\'TP19009\' name=\'Dnyaneshwar Walzade\'\nX Row 200: No match for code=\'TP19115\' name=\'Dr.Zadan Khan\'\nX Row 201: No match for code=\'DIC-NeGD-393\' name=\'DURGA RANI JANA\'\nX Row 202: No match for code=\'TP19739\' name=\'Durgesh Kumar Singh\'\nX Row 203: No match for code=\'DIC-352\' name=\'EKNATH GANGARAM PALSAMKAR\'\nX Row 204: No match for code=\'TP27207\' name=\'Ekta Pardeshi\'\nX Row 205: No match for code=\'DIC-247\' name=\'ETHELVINA PEREIRA\'\nX Row 206: No match for code=\'TP19135\' name=\'Faiyaz Mohammad\'\nX Row 207: No match for code=\'TP19137\' name=\'Fasih Hashmi\'\nX Row 208: No match for code=\'TP41244\' name=\'Furkan Allabaksh Shaikh\'\nX Row 209: No match for code=\'TP42259\' name=\'Gaganpreet Singh\'\nX Row 210: No match for code=\'TP19692\' name=\'Ganesh Bedekar\'\nX Row 211: No match for code=\'TP19136\' name=\'Ganesh Sharma\'\nX Row 212: No match for code=\'TP19197\' name=\'Garima Gupta\'\nX Row 213: No match for code=\'DIC-NeGD-200\' name=\'GARIMA SHARMA\'\nX Row 214: No match for code=\'DIC-615\' name=\'GAURAV AGARWAL\'\nX Row 215: No match for code=\'DIC-NeGD-040\' name=\'GAURAV KHARE\'\nX Row 219: No match for code=\'DIC-NeGD-204\' name=\'GAURAV SATI\'\nX Row 220: No match for code=\'DIC-R 022\' name=\'GAURAV TAKKAR\'\nX Row 221: No match for code=\'DIC-404\' name=\'GAYATRI\'\nX Row 222: No match for code=\'DIC-NeGD-057\' name=\'GEETA BALODI\'\nX Row 223: No match for code=\'DIC-R 046\' name=\'GIRIDHARI KUMAR\'\nX Row 224: No match for code=\'TP19272\' name=\'Gopal Sharma\'\nX Row 225: No match for code=\'TP18977\' name=\'Gopiram Yadav\'\nX Row 226: No match for code=\'TP62123\' name=\'Gourav Joshi\'\nX Row 227: No match for code=\'TP19196\' name=\'Gourav Rai\'\nX Row 230: No match for code=\'TP66135\' name=\'Gowsalya K\'\nX Row 231: No match for code=\'DIC-528\' name=\'GUNJAN SINGH\'\nX Row 232: No match for code=\'TP50781\' name=\'Gurhit Singh\'\nX Row 233: No match for code=\'TP20846\' name=\'Gurunath Indrabali Jaiswar\'\nX Row 234: No match for code=\'DIC-R 061\' name=\'GYAN PRAKASH PATHAK\'\nX Row 235: No match for code=\'TP19010\' name=\'Hamid Ali\'\nX Row 236: No match for code=\'TP50782\' name=\'Hansa Kumari\'\nX Row 237: No match for code=\'TP19380\' name=\'Hanumantha  Narsappa\'\nX Row 238: No match for code=\'TP19134\' name=\'Hardik Joshi\'\nX Row 239: No match for code=\'TP33157\' name=\'Harik Jyoti Gogoi\'\nX Row 240: No match for code=\'TP19012\' name=\'Hariom\'\nX Row 241: No match for code=\'DIC-468\' name=\'HARI SEWAK SHARMA\'\nX Row 242: No match for code=\'TP40989\' name=\'Harishankar Shukla\'\nX Row 244: No match for code=\'DIC-648\' name=\'HARSHA TANDAN\'\nX Row 245: No match for code=\'TP19679\' name=\'HARSH GAUTAM\'\nX Row 246: No match for code=\'TP41070\' name=\'Harshit Srivastava\'\nX Row 247: No match for code=\'TP19140\' name=\'Harsh Maheshwari\'\nX Row 248: No match for code=\'TP19704\' name=\'Harsh Mathur\'\nX Row 249: No match for code=\'TP32428\' name=\'Harsh Parekh\'\nX Row 250: No match for code=\'TP19390\' name=\'Hemant Kumar Sati\'\nX Row 251: No match for code=\'DIC-NeGD-273\' name=\'HEMANT SATI\'\nX Row 252: No match for code=\'TP30769\' name=\'HEMANT SHARMA\'\nX Row 253: No match for code=\'TP19138\' name=\'Heramb Mishra\'\nX Row 254: No match for code=\'DIC-NeGD-105\' name=\'HIMANI GUPTA\'\nX Row 255: No match for code=\'DIC-NEGD-472\' name=\'HIMANK CHOUDHARY\'\nX Row 258: No match for code=\'TP19674\' name=\'HIMANSHU LODHI\'\nX Row 259: No match for code=\'DIC-576\' name=\'HIMANSHU MEWARI\'\nX Row 260: No match for code=\'TP53230\' name=\'Himanshu Upadhyay\'\nX Row 261: No match for code=\'TP19201\' name=\'Himanshu Verma\'\nX Row 262: No match for code=\'DIC-379\' name=\'HIMANSHU YADAV\'\nX Row 263: No match for code=\'TP19013\' name=\'Himesh Dharmendra Patel\'\nX Row 264: No match for code=\'DIC-342\' name=\'HIRA SINGH\'\nX Row 265: No match for code=\'DIC-R 045\' name=\'HRISHIKESH KUMAR SINGH\'\nX Row 266: No match for code=\'TP19163\' name=\'Hritesh Sinha\'\nX Row 267: No match for code=\'TP30400\' name=\'INDERPREET KAUR\'\nX Row 268: No match for code=\'DIC-633\' name=\'Indrajeet Bind\'\nX Row 269: No match for code=\'DIC-NeGD-339\' name=\'INDRESH CHAND RAMOLA\'\nX Row 270: No match for code=\'DIC-DIGI-001\' name=\'INDRESH SINGH BHADORIA\'\nX Row 271: No match for code=\'DIC-NeGD-160\' name=\'INDU JOLLY\'\nX Row 272: No match for code=\'TP54633\' name=\'Irfan Ali\'\nX Row 273: No match for code=\'DIC-NeGD-147\' name=\'ISHANT THAPLIYAL\'\nX Row 274: No match for code=\'TP19088\' name=\'Ishita\'\nX Row 275: No match for code=\'DIC-NeGD-073\' name=\'ISHITA\'\nX Row 276: No match for code=\'DIC-NeGD-032\' name=\'ISHITA SHUBHA\'\nX Row 277: No match for code=\'TP28000\' name=\'JABINA\'\nX Row 278: No match for code=\'DIC-NeGD-197\' name=\'JAGENDRA SINGH KUSHWAH\'\nX Row 279: No match for code=\'TP19279\' name=\'Jai Kalra\'\nX Row 280: No match for code=\'DIC-612\' name=\'Jatin Sablok\'\nX Row 281: No match for code=\'DIC-NeGD-396\' name=\'JATIN SAINI\'\nX Row 283: No match for code=\'TP19203\' name=\'Jay Kumar Tailor\'\nX Row 284: No match for code=\'TP19278\' name=\'Jayraj Kakde\'\nX Row 286: No match for code=\'TP19142\' name=\'Jigar Patel\'\nX Row 287: No match for code=\'TP40917\' name=\'Jigyasa Gupta\'\nX Row 289: No match for code=\'TP19733\' name=\'Jitendra Kumar\'\nX Row 290: No match for code=\'DIC-NeGD-205\' name=\'JITESH TANEJA\'\nX Row 291: No match for code=\'TP19282\' name=\'Jitesh Upadhyay\'\nX Row 292: No match for code=\'TP23754\' name=\'Jivesh Shrivastav\'\nX Row 293: No match for code=\'DIC-R 052\' name=\'JOFFIN FRANCIS NEELAMTHARA\'\nX Row 294: No match for code=\'DIC-NeGD-088\' name=\'JUNMONI KALITA\'\nX Row 295: No match for code=\'TP19014\' name=\'Jyoti Khandelwal\'\nX Row 296: No match for code=\'TP19143\' name=\'Jyoti Rani\'\nX Row 297: No match for code=\'DIC-NeGD-239\' name=\'KABYA SAMBAD\'\nX Row 298: No match for code=\'DIC-614\' name=\'KAJAL MISHRA\'\nX Row 299: No match for code=\'TP45196\' name=\'Kalpana Mestry\'\nX Row 300: No match for code=\'TP42360\' name=\'Kalyani Wakde\'\nX Row 301: No match for code=\'TP19285\' name=\'Kalyan Kumar\'\nX Row 302: No match for code=\'DIC-394\' name=\'KAMINI\'\nX Row 303: No match for code=\'DIC-NEGD-456\' name=\'KAMLESH KUMAR\'\nX Row 304: No match for code=\'TP19387\' name=\'Kanika Saini\'\nX Row 305: No match for code=\'TP22991\' name=\'Kapil Gupta\'\nX Row 307: No match for code=\'DIC-NeGD-369\' name=\'KARISHMA AGGARWAL\'\nX Row 308: No match for code=\'DIC-NeGD-060\' name=\'KARTIK GUPTA\'\nX Row 309: No match for code=\'DIC-NeGD-187\' name=\'KATIKALA MERWIN PAULSON\'\nX Row 310: No match for code=\'TP19169\' name=\'Kaustubh Gurav\'\nX Row 311: No match for code=\'TP19294\' name=\'Kedar Deskmukh\'\nX Row 312: No match for code=\'TP19208\' name=\'Keshav Verma\'\nX Row 313: No match for code=\'TP19204\' name=\'Ketan Upadhyay\'\nX Row 314: No match for code=\'DIC-NeGD-048\' name=\'KHUMANTHEM JIMMY DEVI\'\nX Row 315: No match for code=\'TP28001\' name=\'KHUSHI\'\nX Row 316: No match for code=\'DIC-380\' name=\'KIRTI PARSHIONIKAR\'\nX Row 318: No match for code=\'DIC-309\' name=\'KISHORE KUMAR KRISHNAN NAIR\'\nX Row 319: No match for code=\'TP25498\' name=\'K.Lavanya\'\nX Row 321: No match for code=\'TP19141\' name=\'Komal Peswani\'\nX Row 322: No match for code=\'TP19144\' name=\'Koushal Singh\'\nX Row 323: No match for code=\'DIC-R 011\' name=\'K P SIVADAS\'\nX Row 324: No match for code=\'DIC-644\' name=\'KRISH KUMAR\'\nX Row 325: No match for code=\'TP18982\' name=\'Kritika Dhruw\'\nX Row 326: No match for code=\'TP19700\' name=\'Kritika Jain\'\nX Row 327: No match for code=\'TP19205\' name=\'Kritik Malhotra\'\nX Row 328: No match for code=\'TP45827\' name=\'Krushnkant Borse\'\nX Row 329: No match for code=\'DIC-571\' name=\'KULDEEP PANDEY\'\nX Row 330: No match for code=\'DIC-NeGD-242\' name=\'KULDEEP RANA\'\nX Row 332: No match for code=\'DIC-NEGD-440\' name=\'KUMARI NEELAM\'\nX Row 333: No match for code=\'DIC-NeGD-093\' name=\'KUNAL KANTI PAUL\'\nX Row 334: No match for code=\'TP18992\' name=\'Kusma\'\nX Row 335: No match for code=\'DIC-NeGD-247\' name=\'LAKPA ONGDI TAMANG\'\nX Row 337: No match for code=\'DIC-656\' name=\'LALANTIKA ARVIND\'\nX Row 338: No match for code=\'DIC-653\' name=\'LALIT CHAUHAN\'\nX Row 339: No match for code=\'DIC-608\' name=\'LALIT KUMAR\'\nX Row 340: No match for code=\'DIC-230\' name=\'LALIT MOHAN SINGH\'\nX Row 341: No match for code=\'TP19289\' name=\'Lal Nunkima\'\nX Row 342: No match for code=\'DIC-501\' name=\'LAXMI GURUNG\'\nX Row 343: No match for code=\'DIC-NeGD-098\' name=\'LIVLEEN KAUR\'\nX Row 344: No match for code=\'DIC-599\' name=\'Lokesh Kukreti\'\nX Row 345: No match for code=\'TP53234\' name=\'Lokesh Kumar\'\nX Row 346: No match for code=\'TP19298\' name=\'Lokesh Shivamurthy\'\nX Row 347: No match for code=\'TP19206\' name=\'Lokesh Yadav\'\nX Row 348: No match for code=\'TP25500\' name=\'Loknath Sen\'\nX Row 349: No match for code=\'DIC-NeGD-207\' name=\'LONGKUMPO T JAMIR\'\nX Row 350: No match for code=\'DIC-NeGD-166\' name=\'LOPAMUDRA NAYAK\'\nX Row 351: No match for code=\'TP19063\' name=\'Lucky Kumar Jha\'\nX Row 352: No match for code=\'TP19304\' name=\'Madhusudhan Sahni\'\nX Row 353: No match for code=\'TP19176\' name=\'Mahavir Saini\'\nX Row 354: No match for code=\'DIC-476\' name=\'MAHENDRA DANILAL SAHU\'\nX Row 355: No match for code=\'TP19017\' name=\'Mahesh Vhadadi\'\nX Row 356: No match for code=\'TP22985\' name=\'MAMTA YADAV\'\nX Row 357: No match for code=\'TP19015\' name=\'Manda Maurya\'\nX Row 358: No match for code=\'DIC-647\' name=\'MANISHA PANIGRAHI\'\nX Row 359: No match for code=\'TP64847\' name=\'Manisha Panwar\'\nX Row 360: No match for code=\'TP18966\' name=\'Manisha Sahu\'\nX Row 362: No match for code=\'TP19177\' name=\'Manish Vivek\'\nX Row 363: No match for code=\'DIC-607\' name=\'MANJEET\'\nX Row 364: No match for code=\'TP54631\' name=\'Manmeet Kaur\'\nX Row 365: No match for code=\'DIC-NeGD-141\' name=\'MANMOHAN SINGH\'\nX Row 370: No match for code=\'TP33161\' name=\'Manoj Mandal\'\nX Row 371: No match for code=\'DIC-646\' name=\'Mansi Kaushik\'\nX Row 372: No match for code=\'DIC-574\' name=\'MANTHRA SHRIMAN NARAYAN\'\nX Row 373: No match for code=\'DIC-453\' name=\'MAQDUM AZGAR SHAIKH\'\nX Row 374: No match for code=\'TP19307\' name=\'Maroof Reza\'\nX Row 375: No match for code=\'TP19303\' name=\'Mayank Goel\'\nX Row 376: No match for code=\'DIC-NeGD-334\' name=\'MAYANK SHUKLA\'\nX Row 377: No match for code=\'TP19210\' name=\'Mayank Singh\'\nX Row 378: No match for code=\'DIC-NeGD-282\' name=\'MD ANWAR ALI\'\nX Row 379: No match for code=\'TP44276\' name=\'Md Mudassar Tousif\'\nX Row 380: No match for code=\'TP19308\' name=\'MD Noorullah\'\nX Row 381: No match for code=\'DIC-NEGD-434\' name=\'MD TAUSEEF ANSARI\'\nX Row 383: No match for code=\'DIC-459\' name=\'MEENAKSHI BHAT\'\nX Row 384: No match for code=\'DIC-498\' name=\'MEENAKSHI GAUTAM\'\nX Row 385: No match for code=\'DIC-559\' name=\'MEGHA VYAS\'\nX Row 386: No match for code=\'TP44484\' name=\'Mehul Vardiya\'\nX Row 387: No match for code=\'DIC-538\' name=\'MERLIN ARUL RAJAN\'\nX Row 388: No match for code=\'TP64039\' name=\'Mitali Bose\'\nX Row 389: No match for code=\'TP19309\' name=\'Mitesh Rajpurohit\'\nX Row 390: No match for code=\'TP41073\' name=\'Mitul Shah\'\nX Row 391: No match for code=\'DIC-562\' name=\'MOHAMMAD FOZAIL AHMED\'\nX Row 392: No match for code=\'TP39671\' name=\'MOHAMMAD MOHSIN\'\nX Row 393: No match for code=\'DIC-236\' name=\'MOHAMMAD RIZWAN ANSARI\'\nX Row 394: No match for code=\'TP30759\' name=\'MOHAN DABI\'\nX Row 395: No match for code=\'DIC-NeGD-163\' name=\'MOHAN SINGH\'\nX Row 396: No match for code=\'TP19016\' name=\'Mohd Uvais\'\nX Row 397: No match for code=\'DIC-527\' name=\'Mohit Kumar\'\nX Row 398: No match for code=\'DIC-631\' name=\'MOHIT KUMAR\'\nX Row 399: No match for code=\'DIC-474\' name=\'MOHIT SHARMA\'\nX Row 400: No match for code=\'DIC-NeGD-033\' name=\'MONIKA TYAGI\'\nX Row 401: No match for code=\'DIC-R 027\' name=\'MOUMITA PODDAR\'\nX Row 402: No match for code=\'TP19974\' name=\'MR. PRAVEEN KUMAR\'\nX Row 403: No match for code=\'DIC-NeGD-077\' name=\'MUDASIR MEHRAJ AHANGER\'\nX Row 404: No match for code=\'DIC-572\' name=\'MUDIT GOYAL\'\nX Row 405: No match for code=\'DIC-594\' name=\'MUKESH KUMAR\'\nX Row 406: No match for code=\'DIC-NeGD-059\' name=\'MUKESH KUMAR MAHATO\'\nX Row 407: No match for code=\'TP42463\' name=\'Mukesh Maurya\'\nX Row 408: No match for code=\'DIC-R 008\' name=\'MUKESH VATS\'\nX Row 409: No match for code=\'DIC-NeGD-209\' name=\'MUNENDRA SINGH CHAUHAN\'\nX Row 410: No match for code=\'DIC-NeGD-266\' name=\'MUSKAAN KOHLI\'\nX Row 411: No match for code=\'TP19215\' name=\'Muskan Garg\'\nX Row 412: No match for code=\'DIC-NEGD-471\' name=\'MUTHUVEL NATARAJAN\'\nX Row 413: No match for code=\'TP19145\' name=\'Nagendra Prasad\'\nX Row 414: No match for code=\'DIC-511\' name=\'NAMAN\'\nX Row 415: No match for code=\'TP25369\' name=\'Nand Kumarum\'\nX Row 416: No match for code=\'TP19178\' name=\'Narendra Kumar\'\nX Row 417: No match for code=\'TP19314\' name=\'Naresh Dhayalan\'\nX Row 418: No match for code=\'TP19686\' name=\'NARESH KUMAR BUNKER\'\nX Row 419: No match for code=\'TP19165\' name=\'Naval Dabral\'\nX Row 420: No match for code=\'DIC-NeGD-385\' name=\'NAVEEN CHAUHAN\'\nX Row 421: No match for code=\'TP19018\' name=\'Naveen Kumar\'\nX Row 422: No match for code=\'DIC-531\' name=\'NAVEEN KUMAR\'\nX Row 423: No match for code=\'DIC-NeGD-262\' name=\'NAVEEN RASTOGI\'\nX Row 424: No match for code=\'TP20138\' name=\'Naveen Sharma\'\nX Row 425: No match for code=\'TP30758\' name=\'NAVIN\'\nX Row 426: No match for code=\'TP40510\' name=\'NAVRAJ SINGH\'\nX Row 427: No match for code=\'TP19019\' name=\'Nawaz Alam\'\nX Row 428: No match for code=\'DIC-502\' name=\'NEERAJ KUMAR YADAV\'\nX Row 429: No match for code=\'TP19224\' name=\'Neeraj Singh Bisht\'\nX Row 430: No match for code=\'TP19020\' name=\'Neeshma Ramakrishnan\'\nX Row 431: No match for code=\'DIC-DIGI-022\' name=\'NEESHU KATARIA\'\nX Row 432: No match for code=\'TP19065\' name=\'Neha Singh\'\nX Row 434: No match for code=\'DIC-NeGD-181\' name=\'NEHA UPPAL\'\nX Row 435: No match for code=\'TP19382\' name=\'Neyaj Ahmad\'\nX Row 436: No match for code=\'DIC-NeGD-155\' name=\'NIDHI\'\nX Row 437: No match for code=\'TP19146\' name=\'Nikesh Sharma\'\nX Row 438: No match for code=\'DIC-NEGD-427\' name=\'NIKETAN\'\nX Row 439: No match for code=\'TP19312\' name=\'Nikhil Patil\'\nX Row 440: No match for code=\'TP20867\' name=\'Nikita Hake\'\nX Row 441: No match for code=\'TP25505\' name=\'Nikita Tandan\'\nX Row 442: No match for code=\'DIC-NeGD-272\' name=\'NIMESHBHAI NAGINBHAI PATEL\'\nX Row 443: No match for code=\'TP44280\' name=\'Niraj kumar Pandey\'\nX Row 444: No match for code=\'TP19731\' name=\'Nishant Pal\'\nX Row 445: No match for code=\'DIC-487\' name=\'NISHANT SHARMA\'\nX Row 446: No match for code=\'TP25851\' name=\'Nisheet Varshney\'\nX Row 447: No match for code=\'TP19062\' name=\'Nishu Malhotra\'\nX Row 448: No match for code=\'DIC-NeGD-151\' name=\'NISU KUMARI\'\nX Row 449: No match for code=\'TP19090\' name=\'Nitesh Ghavari\'\nX Row 450: No match for code=\'DIC-546\' name=\'NITIN\'\nX Row 451: No match for code=\'TP19313\' name=\'Nitin Bhateja\'\nX Row 452: No match for code=\'TP19212\' name=\'Nitin Kumar\'\nX Row 453: No match for code=\'DIC-637\' name=\'Nitin Kumar\'\nX Row 454: No match for code=\'DIC-NeGD-070\' name=\'NITIN KUMAR\'\nX Row 456: No match for code=\'DIC-NEGD-451\' name=\'NONGTHOMBAM GUNESHWAR SINGH\'\nX Row 457: No match for code=\'DIC-NEGD-452\' name=\'NONITA CHOUDHARY\'\nX Row 458: No match for code=\'DIC-NeGD-050\' name=\'OMAR FAROOQ\'\nX Row 459: No match for code=\'DIC-NeGD-157\' name=\'PALASH JAISWAL\'\nX Row 460: No match for code=\'TP19415\' name=\'Pallavi Chaudhari\'\nX Row 461: No match for code=\'TP19668\' name=\'PANKAJ GUPTA\'\nX Row 462: No match for code=\'TP64036\' name=\'Pankaj Kumar\'\nX Row 463: No match for code=\'TP63503\' name=\'Pankaj Kumar Shahi\'\nX Row 464: No match for code=\'TP23760\' name=\'Pariniti Saxena\'\nX Row 465: No match for code=\'DIC-NeGD-145\' name=\'PARVIND SINGH\'\nX Row 466: No match for code=\'TP36743\' name=\'Patel Dhaval Anilbhai\'\nX Row 467: No match for code=\'TP19022\' name=\'Pavani Gurijala\'\nX Row 468: No match for code=\'TP30753\' name=\'PAWAN KUMAR\'\nX Row 469: No match for code=\'TP41242\' name=\'Pawan Singh\'\nX Row 470: No match for code=\'DIC-NeGD-154\' name=\'PAYAL SUBHASH MALI\'\nX Row 471: No match for code=\'TP18975\' name=\'P.Ganesh\'\nX Row 472: No match for code=\'TP25499\' name=\'Pinki Ajagalle\'\nX Row 473: No match for code=\'TP30760\' name=\'PIYUSH\'\nX Row 474: No match for code=\'TP19082\' name=\'Piyush Chauhan\'\nX Row 475: No match for code=\'TP19221\' name=\'Piyush Srivastava\'\nX Row 476: No match for code=\'DIC-NEGD-448\' name=\'P MAHESH KUMAR\'\nX Row 477: No match for code=\'DIC-602\' name=\'POOJA\'\nX Row 478: No match for code=\'TP18985\' name=\'Pooja Barman\'\nX Row 479: No match for code=\'DIC-483\' name=\'POOJA GUPTA\'\nX Row 480: No match for code=\'DIC-210\' name=\'POOJA HITESH NAGAWANE\'\nX Row 481: No match for code=\'TP41072\' name=\'Pooja Patil\'\nX Row 482: No match for code=\'DIC-NeGD-042\' name=\'POONAM SINGH\'\nX Row 483: No match for code=\'TP19407\' name=\'Poorti Maheshwari\'\nX Row 484: No match for code=\'TP33775\' name=\'POORTI SRIVASTAVA\'\nX Row 485: No match for code=\'TP33545\' name=\'Prabhat Kumar\'\nX Row 486: No match for code=\'TP32430\' name=\'Prabhat Kumar\'\nX Row 487: No match for code=\'DIC-600\' name=\'PRABHAT KUMAR DWIVEDI\'\nX Row 488: No match for code=\'TP30761\' name=\'PRACHI\'\nX Row 489: No match for code=\'TP49079\' name=\'Prachi Malpani\'\nX Row 490: No match for code=\'TP64034\' name=\'Prachi Singh\'\nX Row 491: No match for code=\'TP19027\' name=\'Pradeep Ghodke\'\nX Row 492: No match for code=\'DIC-R 030\' name=\'PRADEEP KINGER\'\nX Row 493: No match for code=\'TP19189\' name=\'Pradeep Kumar Malik\'\nX Row 494: No match for code=\'DIC-NeGD-371\' name=\'PRADIP KUMAR\'\nX Row 495: No match for code=\'DIC-NeGD-221\' name=\'PRAKASHA K\'\nX Row 496: No match for code=\'DIC-NeGD-051\' name=\'PRAKASH KUMAR PANDEY\'\nX Row 497: No match for code=\'DIC-NeGD-230\' name=\'PRALHAD PANDRINATH GADLEGAVE\'\nX Row 498: No match for code=\'TP19147\' name=\'Pranav Prakash\'\nX Row 499: No match for code=\'TP20136\' name=\'Pranit Kumar Gupta\'\nX Row 500: No match for code=\'TP19703\' name=\'Pranjal Jain\'\nX Row 501: No match for code=\'DIC-NeGD-389\' name=\'PRASAD GAJANANRAO SONUNE\'\nX Row 502: No match for code=\'TP19393\' name=\'Prasad Mahajan\'\nX Row 503: No match for code=\'TP19320\' name=\'Prasath Sivasubramaniyan\'\nX Row 508: No match for code=\'TP20008\' name=\'Prashant Rai\'\nX Row 509: No match for code=\'DIC-323\' name=\'PRATAP NARAYAN\'\nX Row 510: No match for code=\'TP43826\' name=\'Prateek Gupta\'\nX Row 511: No match for code=\'TP19227\' name=\'Prateek Sharma\'\nX Row 512: No match for code=\'TP19230\' name=\'Prateek Tekwani\'\nX Row 513: No match for code=\'DIC-611\' name=\'PRATEEK VATS\'\nX Row 514: No match for code=\'DIC-NEGD-446\' name=\'PRATEEK VERMA\'\nX Row 515: No match for code=\'TP19695\' name=\'Pratik Maniar\'\nX Row 516: No match for code=\'DIC-NeGD-036\' name=\'PRATIKSHA GAIKWAD\'\nX Row 517: No match for code=\'DIC-591\' name=\'PRATIK SINGH\'\nX Row 518: No match for code=\'DIC-NeGD-268\' name=\'PRATIMA NAG\'\nX Row 519: No match for code=\'DIC-NeGD-170\' name=\'PRATYUSH RAJ SINHA\'\nX Row 520: No match for code=\'TP19317\' name=\'Praveen Devaraj\'\nX Row 521: No match for code=\'TP19024\' name=\'Praveen Kumar\'\nX Row 523: No match for code=\'DIC-503\' name=\'PREETI BANSAL\'\nX Row 524: No match for code=\'TP19705\' name=\'Preeti Singh\'\nX Row 526: No match for code=\'DIC-NeGD-064\' name=\'PREM CHANDRA\'\nX Row 527: No match for code=\'TP66134\' name=\'Prem Sameer\'\nX Row 530: No match for code=\'DIC-632\' name=\'PRETTY SINGH\'\nX Row 531: No match for code=\'DIC-NeGD-206\' name=\'PRITAM PRADHAN\'\nX Row 532: No match for code=\'DIC-NeGD-030\' name=\'PRITI ARORA\'\nX Row 534: No match for code=\'TP53236\' name=\'Priya banerjee\'\nX Row 535: No match for code=\'DIC-490\' name=\'PRIYADARSHINI DEY\'\nX Row 536: No match for code=\'DIC-NeGD-222\' name=\'PRIYANK\'\nX Row 537: No match for code=\'DIC-NEGD-468\' name=\'Priyanka Bajaj\'\nX Row 538: No match for code=\'DIC-NEGD-454\' name=\'PRIYANKA GUPTA\'', '2026-10-12 15:49:35');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_leave_requests`
--

CREATE TABLE `attendance_leave_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `leave_type` enum('casual','paid','earned','sick','maternity','unpaid','comp_off') DEFAULT 'casual',
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `days` decimal(4,1) DEFAULT 1.0,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_leave_requests`
--

INSERT INTO `attendance_leave_requests` (`id`, `user_id`, `leave_type`, `from_date`, `to_date`, `days`, `reason`, `status`, `reviewed_by`, `reviewed_at`, `review_note`, `created_at`) VALUES
(1, 117, 'casual', '2026-10-08', '2026-10-09', 2.0, 'h', 'approved', 1, '2026-10-08 23:19:52', '', '2026-10-08 23:13:25');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_regularizations`
--

CREATE TABLE `attendance_regularizations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `requested_status` varchar(30) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_regularizations`
--

INSERT INTO `attendance_regularizations` (`id`, `user_id`, `attendance_date`, `requested_status`, `reason`, `status`, `reviewed_by`, `reviewed_at`, `review_note`, `created_at`) VALUES
(1, 117, '2026-10-09', 'present', 'ghj', 'approved', 1, '2026-10-08 23:18:56', 'hh', '2026-10-08 23:14:40'),
(2, 116, '2026-10-14', 'present', 'h', 'approved', 1, '2026-10-08 23:19:28', '', '2026-10-08 23:19:25');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_report_history`
--

CREATE TABLE `attendance_report_history` (
  `id` int(11) NOT NULL,
  `report_name` varchar(255) NOT NULL,
  `date_from` date NOT NULL,
  `date_to` date NOT NULL,
  `format` varchar(20) NOT NULL,
  `employee_count` int(11) DEFAULT 0,
  `generated_by` int(11) NOT NULL,
  `file_size` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_report_history`
--

INSERT INTO `attendance_report_history` (`id`, `report_name`, `date_from`, `date_to`, `format`, `employee_count`, `generated_by`, `file_size`, `created_at`) VALUES
(1, 'Monthly Attendance Report', '2026-10-01', '2026-10-31', 'pdf', 0, 1, 0, '2026-10-12 17:12:56');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_report_settings`
--

CREATE TABLE `attendance_report_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_report_settings`
--

INSERT INTO `attendance_report_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('company_name', 'DIC Office', '2026-10-07 23:01:23'),
('footer_text', 'This is a computer-generated report. No signature required.', '2026-10-07 23:01:23'),
('logo_url', 'https://opa.dic.gov.in/images/dic_logo.svg', '2026-10-09 00:20:32'),
('paper_orientation', 'landscape', '2026-10-07 23:01:23'),
('paper_size', 'A3', '2026-10-09 00:18:06'),
('report_subtitle', 'Monthly Attendance Report', '2026-10-07 23:01:23'),
('report_title', 'DIC OFFICE — MONTHLY ATTENDANCE SHEET', '2026-10-07 23:01:23'),
('show_generated_at', '1', '2026-10-07 23:01:23'),
('show_logo', '1', '2026-10-07 23:01:23'),
('show_page_numbers', '0', '2026-10-07 23:04:43'),
('show_signatures', '1', '2026-10-07 23:01:23'),
('show_watermark', '1', '2026-10-07 23:04:43'),
('signature1', 'Prepared By', '2026-10-07 23:01:23'),
('signature2', 'Verified By', '2026-10-07 23:01:23'),
('signature3', 'Approved By', '2026-10-07 23:01:23'),
('title_position', 'center', '2026-10-07 23:05:30'),
('watermark_text', 'MONTHLY ATTENDANCE SHEET', '2026-10-07 23:06:25');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `module` varchar(50) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `request_method` varchar(10) DEFAULT NULL,
  `request_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `action`, `module`, `entity_type`, `entity_id`, `old_values`, `new_values`, `description`, `ip_address`, `user_agent`, `request_method`, `request_url`, `created_at`) VALUES
(1, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/login.php', '2026-10-04 14:58:36'),
(2, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/login.php', '2026-10-04 15:00:55'),
(3, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/login.php?logged_out=1', '2026-10-04 15:12:52'),
(4, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/login.php?logged_out=1', '2026-10-04 15:15:07'),
(5, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-04 15:24:46'),
(6, 1, 'Sahil Thakur', 'update', 'role', 'role', 2, NULL, '{\"permissions_count\":35}', 'Updated permissions for role: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/role-permissions.php?id=2', '2026-10-04 15:37:47'),
(7, 1, 'Sahil Thakur', 'check_in', 'attendance', 'attendance', NULL, NULL, NULL, 'Checked in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/api/check-in.php', '2026-10-04 16:19:13'),
(8, 1, 'Sahil Thakur', 'check_out', 'attendance', 'attendance', 32, NULL, NULL, 'Checked out. Hours: 0.1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/api/check-out.php', '2026-10-04 16:25:13'),
(9, 1, 'Sahil Thakur', 'update', 'settings', NULL, NULL, NULL, '{\"company_name\":\"Sahil Work\",\"company_email\":\"sahilthakur4114@gmail.com\",\"company_phone\":\"\",\"company_address\":\"\",\"company_logo\":\"\",\"company_favicon\":\"\",\"timezone\":\"Asia\\/Kolkata\",\"date_format\":\"d-m-Y\",\"time_format\":\"H:i\",\"currency\":\"INR\",\"currency_symbol\":\"\\u20b9\",\"company_website\":\"https:\\/\\/workportal.local\",\"language\":\"en\"}', 'Updated general settings', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/settings.php', '2026-10-04 17:18:11'),
(10, 5, 'KBD Sahil', 'login', 'auth', 'user', 5, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-04 17:28:11'),
(11, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-04 17:35:43'),
(12, 1, 'Sahil Thakur', 'update', 'employee', 'user', 5, '{\"id\":5,\"employee_code\":\"EMP0005\",\"full_name\":\"KBD Sahil\",\"email\":\"kbdsahil9@gmail.com\",\"mobile\":\"+91 9876543210\",\"password_hash\":\"$2y$10$Pr0i5KCzCReXE4psKUp\\/f.fwra3ptn2R3r6.I6oGbKAV\\/iW.8vuO6\",\"role_id\":3,\"department_id\":5,\"manager_id\":null,\"designation\":\"Administrator\",\"joining_date\":\"2026-10-04\",\"avatar\":null,\"date_of_birth\":null,\"address\":null,\"emergency_contact\":null,\"is_active\":1,\"is_email_verified\":1,\"email_verified_at\":\"2026-10-04 22:57:03\",\"last_login_at\":\"2026-10-04 22:58:11\",\"last_login_ip\":\"::1\",\"failed_login_attempts\":0,\"locked_until\":null,\"theme\":\"light\",\"timezone\":\"Asia\\/Kolkata\",\"language\":\"en\",\"two_factor_enabled\":0,\"two_factor_secret\":null,\"remember_token\":null,\"password_changed_at\":null,\"created_by\":null,\"created_at\":\"2026-10-04 22:57:03\",\"updated_at\":\"2026-10-04 22:58:11\",\"deleted_at\":null}', '{\"id\":5,\"employee_code\":\"EMP0005\",\"full_name\":\"KBD Sahil\",\"email\":\"kbdsahil9@gmail.com\",\"mobile\":\"+91 9876543210\",\"password_hash\":\"$2y$10$Pr0i5KCzCReXE4psKUp\\/f.fwra3ptn2R3r6.I6oGbKAV\\/iW.8vuO6\",\"role_id\":\"4\",\"department_id\":\"5\",\"manager_id\":\"\",\"designation\":\"Administrator\",\"joining_date\":\"2026-10-04\",\"avatar\":null,\"date_of_birth\":\"\",\"address\":\"\",\"emergency_contact\":\"\",\"is_active\":1,\"is_email_verified\":1,\"email_verified_at\":\"2026-10-04 22:57:03\",\"last_login_at\":\"2026-10-04 22:58:11\",\"last_login_ip\":\"::1\",\"failed_login_attempts\":0,\"locked_until\":null,\"theme\":\"light\",\"timezone\":\"Asia\\/Kolkata\",\"language\":\"en\",\"two_factor_enabled\":0,\"two_factor_secret\":null,\"remember_token\":null,\"password_changed_at\":null,\"created_by\":null,\"created_at\":\"2026-10-04 22:57:03\",\"updated_at\":\"2026-10-04 22:58:11\",\"deleted_at\":null}', 'Updated employee: KBD Sahil', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', 'POST', '/work-portal/admin/employee-edit.php?id=5', '2026-10-04 17:36:09'),
(13, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-05 05:06:16'),
(14, 1, 'Sahil Thakur', 'update', 'employee', 'user', 5, '{\"id\":5,\"employee_code\":\"EMP0005\",\"full_name\":\"KBD Sahil\",\"email\":\"kbdsahil9@gmail.com\",\"mobile\":\"+91 9876543210\",\"password_hash\":\"$2y$10$Pr0i5KCzCReXE4psKUp\\/f.fwra3ptn2R3r6.I6oGbKAV\\/iW.8vuO6\",\"role_id\":4,\"department_id\":5,\"manager_id\":null,\"designation\":\"Administrator\",\"joining_date\":\"2026-10-04\",\"avatar\":\"avatar_20261004231122_0d2c2ff31c008d02.png\",\"date_of_birth\":null,\"address\":null,\"emergency_contact\":null,\"is_active\":1,\"is_email_verified\":1,\"email_verified_at\":\"2026-10-04 22:57:03\",\"last_login_at\":\"2026-10-04 22:58:11\",\"last_login_ip\":\"::1\",\"failed_login_attempts\":0,\"locked_until\":null,\"theme\":\"light\",\"timezone\":\"Asia\\/Kolkata\",\"language\":\"en\",\"two_factor_enabled\":0,\"two_factor_secret\":null,\"remember_token\":null,\"password_changed_at\":null,\"created_by\":null,\"created_at\":\"2026-10-04 22:57:03\",\"updated_at\":\"2026-10-04 23:11:22\",\"deleted_at\":null}', '{\"id\":5,\"employee_code\":\"EMP0005\",\"full_name\":\"KBD Sahil\",\"email\":\"kbdsahil@gmail.com\",\"mobile\":\"+91 9876543210\",\"password_hash\":\"$2y$10$Pr0i5KCzCReXE4psKUp\\/f.fwra3ptn2R3r6.I6oGbKAV\\/iW.8vuO6\",\"role_id\":\"4\",\"department_id\":\"5\",\"manager_id\":\"\",\"designation\":\"Administrator\",\"joining_date\":\"2026-10-04\",\"avatar\":\"avatar_20261004231122_0d2c2ff31c008d02.png\",\"date_of_birth\":\"\",\"address\":\"\",\"emergency_contact\":\"\",\"is_active\":1,\"is_email_verified\":1,\"email_verified_at\":\"2026-10-04 22:57:03\",\"last_login_at\":\"2026-10-04 22:58:11\",\"last_login_ip\":\"::1\",\"failed_login_attempts\":0,\"locked_until\":null,\"theme\":\"light\",\"timezone\":\"Asia\\/Kolkata\",\"language\":\"en\",\"two_factor_enabled\":0,\"two_factor_secret\":null,\"remember_token\":null,\"password_changed_at\":null,\"created_by\":null,\"created_at\":\"2026-10-04 22:57:03\",\"updated_at\":\"2026-10-04 23:11:22\",\"deleted_at\":null}', 'Updated employee: KBD Sahil', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employee-edit.php?id=5', '2026-10-05 06:47:09'),
(15, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-05 07:21:26'),
(16, 1, 'Sahil Thakur', 'update', 'employee', 'user', 7, '{\"id\":7,\"employee_code\":\"EMP0007\",\"full_name\":\"kbdsahil9@gmail.com\",\"email\":\"kbdsahil9@gmail.com\",\"mobile\":\"5689235451\",\"password_hash\":\"$2y$10$jFXILznPDvt6EsxJmZZRz.K1MD6mWlsLsCBsH3\\/W9mkHbi.el52da\",\"role_id\":4,\"department_id\":null,\"manager_id\":null,\"designation\":null,\"joining_date\":null,\"avatar\":null,\"date_of_birth\":null,\"address\":null,\"emergency_contact\":null,\"is_active\":1,\"is_email_verified\":0,\"email_verified_at\":null,\"last_login_at\":null,\"last_login_ip\":null,\"failed_login_attempts\":0,\"locked_until\":null,\"theme\":\"light\",\"timezone\":\"Asia\\/Kolkata\",\"language\":\"en\",\"two_factor_enabled\":0,\"two_factor_secret\":null,\"remember_token\":null,\"password_changed_at\":null,\"created_by\":null,\"created_at\":\"2026-10-05 12:17:44\",\"updated_at\":\"2026-10-05 12:17:44\",\"deleted_at\":null}', '{\"id\":7,\"employee_code\":\"EMP0007\",\"full_name\":\"kbdsahil9@gmail.com\",\"email\":\"kbdsahil9@gmail.com\",\"mobile\":\"5689235451\",\"password_hash\":\"$2y$10$jFXILznPDvt6EsxJmZZRz.K1MD6mWlsLsCBsH3\\/W9mkHbi.el52da\",\"role_id\":\"4\",\"department_id\":\"4\",\"manager_id\":\"\",\"designation\":\"\",\"joining_date\":\"2026-10-04\",\"avatar\":null,\"date_of_birth\":\"\",\"address\":\"\",\"emergency_contact\":\"\",\"is_active\":1,\"is_email_verified\":0,\"email_verified_at\":null,\"last_login_at\":null,\"last_login_ip\":null,\"failed_login_attempts\":0,\"locked_until\":null,\"theme\":\"light\",\"timezone\":\"Asia\\/Kolkata\",\"language\":\"en\",\"two_factor_enabled\":0,\"two_factor_secret\":null,\"remember_token\":null,\"password_changed_at\":null,\"created_by\":null,\"created_at\":\"2026-10-05 12:17:44\",\"updated_at\":\"2026-10-05 12:17:44\",\"deleted_at\":null}', 'Updated employee: kbdsahil9@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employee-edit.php?id=7', '2026-10-05 07:22:24'),
(17, 1, 'Sahil Thakur', 'delete', 'user', 'user', 7, NULL, NULL, 'Deleted user ID: 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/users.php', '2026-10-05 07:27:56'),
(18, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-05 09:45:42'),
(19, 1, 'Sahil Thakur', 'status_change', 'application', 'job_application', 1, '{\"status\":\"new\"}', '{\"status\":\"screening\"}', 'Application status changed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/application-view.php?id=1', '2026-10-05 09:46:31'),
(20, 1, 'Sahil Thakur', 'status_change', 'application', 'job_application', 1, '{\"status\":\"screening\"}', '{\"status\":\"selected\"}', 'Application status changed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/application-view.php?id=1', '2026-10-05 09:46:46'),
(21, 1, 'Sahil Thakur', 'create', 'id_card', 'employee_id_card', 4, NULL, '{\"blood_group\":\"A+\",\"emergency_contact_name\":\"\",\"emergency_contact_phone\":\"\",\"emergency_contact_relation\":\"\",\"issue_date\":\"2026-10-05\",\"expiry_date\":\"2028-10-05\",\"notes\":\"\"}', 'Generated ID card', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/id-card-generate.php?user_id=4', '2026-10-05 10:11:50'),
(22, 1, 'Sahil Thakur', 'update', 'id_card', 'employee_id_card', 4, NULL, '{\"blood_group\":\"A+\",\"emergency_contact_name\":\"\",\"emergency_contact_phone\":\"\",\"emergency_contact_relation\":\"\",\"issue_date\":\"2026-10-05\",\"expiry_date\":\"2028-10-05\",\"notes\":\"\"}', 'Generated ID card', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/id-card-generate.php?user_id=4', '2026-10-05 10:12:35'),
(23, 1, 'Sahil Thakur', 'create', 'salary', 'salary_structure', 1, NULL, '{\"user_id\":4,\"basic\":150000,\"gross\":227850,\"net\":207941.125}', 'Salary structure set for Anurrag Sharma', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/salary-structure-edit.php?user_id=4', '2026-10-05 10:26:16'),
(24, 1, 'Sahil Thakur', 'create', 'salary', 'salary_structure', 2, NULL, '{\"user_id\":5,\"basic\":0,\"gross\":2850,\"net\":2628.625}', 'Salary structure set for KBD Sahil', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/salary-structure-edit.php?user_id=5', '2026-10-05 10:34:46'),
(25, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-06 11:42:00'),
(26, 1, 'Sahil Thakur', 'update', 'task', 'task', 5, '{\"title\":\"Monthly Report Preparation\",\"status\":\"In Progress\"}', '{\"title\":\"Monthly Report Preparation\",\"status\":\"Completed\"}', 'Updated task: TSK-005', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/task-edit.php?id=5', '2026-10-06 11:48:36'),
(27, 1, 'Sahil Thakur', 'update', 'project', 'project', 1, '{\"id\":1,\"project_code\":\"PRJ-0001\",\"name\":\"Website Redesign\",\"description\":\"Complete redesign of company website with modern UI\",\"client_name\":\"Internal\",\"department_id\":null,\"manager_id\":1,\"start_date\":\"2026-10-04\",\"end_date\":\"2027-01-02\",\"budget\":\"250000.00\",\"spent\":\"0.00\",\"status\":\"active\",\"priority\":\"high\",\"progress\":\"0.00\",\"color\":\"#2563EB\",\"created_by\":1,\"created_at\":\"2026-10-04 21:58:03\",\"updated_at\":\"2026-10-04 21:58:03\",\"deleted_at\":null,\"tags\":null}', '{\"id\":1,\"project_code\":\"PRJ-0001\",\"name\":\"Website Redesign\",\"description\":\"Complete redesign of company website with modern UI\",\"client_name\":\"Internal\",\"department_id\":\"5\",\"manager_id\":\"1\",\"start_date\":\"2026-10-04\",\"end_date\":\"2027-01-02\",\"budget\":\"250000.00\",\"spent\":\"0.00\",\"status\":\"active\",\"priority\":\"high\",\"progress\":\"0.00\",\"color\":\"#eb24da\",\"created_by\":1,\"created_at\":\"2026-10-04 21:58:03\",\"updated_at\":\"2026-10-04 21:58:03\",\"deleted_at\":null,\"tags\":\"\"}', 'Updated: Website Redesign', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/project-edit.php?id=1', '2026-10-06 11:50:04'),
(28, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-06 12:06:04'),
(29, 1, 'Sahil Thakur', 'create', 'backup', NULL, NULL, NULL, NULL, 'Backup: backup_2026-10-06_17-59-13.sql', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/backup.php', '2026-10-06 12:29:14'),
(30, 1, 'Sahil Thakur', 'bulk_priority', 'task', NULL, NULL, NULL, NULL, '4 tasks', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/task-bulk-action.php', '2026-10-06 12:40:07'),
(31, 1, 'Sahil Thakur', 'bulk_assign', 'task', NULL, NULL, NULL, NULL, '4 tasks', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/task-bulk-action.php', '2026-10-06 12:40:15'),
(32, 1, 'Sahil Thakur', 'bulk_status', 'task', NULL, NULL, NULL, NULL, '4 tasks', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/task-bulk-action.php', '2026-10-06 12:40:22'),
(33, 1, 'Sahil Thakur', 'add_member', 'project', '1', NULL, NULL, NULL, 'Added user 4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/api/project-member-add.php', '2026-10-06 13:05:27'),
(34, 1, 'Sahil Thakur', 'remove_member', 'project', '1', NULL, NULL, NULL, 'Removed user 4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/api/project-member-remove.php', '2026-10-06 13:05:32'),
(35, 1, 'Sahil Thakur', 'add_member', 'project', '1', NULL, NULL, NULL, 'Added user 1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/api/project-member-add.php', '2026-10-06 13:05:41'),
(36, 1, 'Sahil Thakur', 'regularize_request', 'attendance', NULL, NULL, NULL, NULL, 'Date: 2026-10-06', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/api/attendance-regularize.php', '2026-10-06 13:15:21'),
(37, 1, 'Sahil Thakur', 'update', 'role', 'role', 3, NULL, '{\"permissions_count\":21}', 'Updated permissions for role: manager', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/role-permissions.php?id=3', '2026-10-06 13:18:33'),
(38, 1, 'Sahil Thakur', 'bulk_mark_attendance', 'attendance', NULL, NULL, NULL, NULL, 'Bulk marked 7 employees as present on 2026-10-06', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php', '2026-10-06 13:19:13'),
(39, 1, 'Sahil Thakur', 'bulk_mark_attendance', 'attendance', NULL, NULL, NULL, NULL, 'Bulk marked 7 employees as present on 2026-10-05', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-05', '2026-10-06 13:19:41'),
(40, 1, 'Sahil Thakur', 'bulk_mark_attendance', 'attendance', NULL, NULL, NULL, NULL, 'Bulk marked 7 employees as present on 2026-10-05', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-05', '2026-10-06 13:19:58'),
(41, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '4', NULL, NULL, NULL, 'Manual mark: user=4 date=2026-10-05 status=present', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-05', '2026-10-06 13:20:11'),
(42, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '5', NULL, NULL, NULL, 'Manual mark: user=5 date=2026-10-05 status=present notes=Bulk marked by admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-05', '2026-10-06 13:25:52'),
(43, 1, 'Sahil Thakur', 'bulk_mark_attendance', 'attendance', NULL, NULL, NULL, NULL, 'Bulk marked 7 employees as present on 2026-10-04', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-04', '2026-10-06 13:26:15'),
(44, 1, 'Sahil Thakur', 'create', 'leave', 'leave_request', 0, NULL, NULL, 'Leave requested', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/leave-request.php', '2026-10-06 13:29:15'),
(45, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-06 17:24:00'),
(46, 1, 'Sahil Thakur', 'import_attendance', 'attendance', NULL, NULL, NULL, NULL, 'Oct 5, 2026 sheet import — Users: +58 / ~0, Attendance: +58 / ~0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'GET', '/work-portal/admin/import_attendance_oct5.php', '2026-10-06 17:40:00'),
(47, 1, 'Sahil Thakur', 'edit_attendance', 'attendance', '61', NULL, NULL, NULL, 'Edit: 2026-10-06 → present', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/monthly_attendance-report_manage.php', '2026-10-06 17:46:06'),
(48, 1, 'Sahil Thakur', 'sync_employees', 'users', NULL, NULL, NULL, NULL, 'In: 91, Up: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/monthly_attendance-report_manage.php?tab=summary&q=&month=10&year=2026&from=2026-10-01&to=2026-10-16', '2026-10-06 17:53:46'),
(49, 1, 'Sahil Thakur', 'bulk_delete', 'users', NULL, NULL, NULL, NULL, '58 employees', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employees.php?q=DIC-AUTO&dept=&role=&status=all&sort=id&per_page=100&page=1', '2026-10-06 18:04:27'),
(50, 1, 'Sahil Thakur', 'update', 'settings', NULL, NULL, NULL, '{\"primary_color\":\"#e15bc4\",\"sidebar_color\":\"#43410f\",\"default_theme\":\"light\",\"dark_mode_enabled\":\"1\"}', 'Updated theme settings', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/settings.php?group=theme', '2026-10-06 18:06:38'),
(51, 1, 'Sahil Thakur', 'update', 'settings', NULL, NULL, NULL, '{\"max_file_size_mb\":\"50\",\"allowed_extensions\":\"pdf,doc,docx,xls,xlsx,jpg,jpeg,png,zip\",\"max_file_size\":\"200\"}', 'Updated upload settings', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/settings.php?group=upload', '2026-10-06 18:07:06'),
(52, 1, 'Sahil Thakur', 'approve', 'leave_request', '1', NULL, NULL, NULL, 'Approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/leave-approvals.php', '2026-10-06 18:15:56'),
(53, 1, 'Sahil Thakur', 'update', 'employee', 'user', 8, '{\"id\":8,\"employee_code\":\"EMP0007\",\"full_name\":\"sk\",\"email\":\"kbdsahil9@gmail.com\",\"mobile\":\"9878523698\",\"password_hash\":\"$2y$10$tTdcXtpWdsB6uoBpodhqu.TxGK5NQKBuAcpdSIYpd0QrYKfuht6K2\",\"role_id\":4,\"department_id\":null,\"manager_id\":null,\"designation\":null,\"joining_date\":null,\"avatar\":null,\"date_of_birth\":null,\"address\":null,\"emergency_contact\":null,\"is_active\":1,\"is_email_verified\":1,\"email_verified_at\":\"2026-10-05 14:28:59\",\"last_login_at\":\"2026-10-05 14:34:40\",\"last_login_ip\":\"::1\",\"failed_login_attempts\":0,\"locked_until\":null,\"theme\":\"light\",\"timezone\":\"Asia\\/Kolkata\",\"language\":\"en\",\"two_factor_enabled\":0,\"two_factor_secret\":null,\"remember_token\":null,\"password_changed_at\":null,\"created_by\":null,\"created_at\":\"2026-10-05 13:34:59\",\"updated_at\":\"2026-10-05 14:34:40\",\"deleted_at\":null,\"blood_group\":null,\"emergency_contact_name\":null,\"emergency_contact_phone\":null,\"emergency_contact_relation\":null}', '{\"id\":8,\"employee_code\":\"EMP0007\",\"full_name\":\"sk\",\"email\":\"kbdsahil9@gmail.com\",\"mobile\":\"9878523698\",\"password_hash\":\"$2y$10$tTdcXtpWdsB6uoBpodhqu.TxGK5NQKBuAcpdSIYpd0QrYKfuht6K2\",\"role_id\":\"3\",\"department_id\":\"4\",\"manager_id\":\"\",\"designation\":\"\",\"joining_date\":\"2023-01-10\",\"avatar\":null,\"date_of_birth\":\"\",\"address\":\"\",\"emergency_contact\":\"\",\"is_active\":1,\"is_email_verified\":1,\"email_verified_at\":\"2026-10-05 14:28:59\",\"last_login_at\":\"2026-10-05 14:34:40\",\"last_login_ip\":\"::1\",\"failed_login_attempts\":0,\"locked_until\":null,\"theme\":\"light\",\"timezone\":\"Asia\\/Kolkata\",\"language\":\"en\",\"two_factor_enabled\":0,\"two_factor_secret\":null,\"remember_token\":null,\"password_changed_at\":null,\"created_by\":null,\"created_at\":\"2026-10-05 13:34:59\",\"updated_at\":\"2026-10-05 14:34:40\",\"deleted_at\":null,\"blood_group\":null,\"emergency_contact_name\":null,\"emergency_contact_phone\":null,\"emergency_contact_relation\":null}', 'Updated employee: sk', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employee-edit.php?id=8', '2026-10-06 18:18:36'),
(54, 8, 'sk', 'login', 'auth', 'user', 8, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-06 18:19:44'),
(55, 1, 'Sahil Thakur', 'update', 'role', 'role', 3, NULL, '{\"permissions_count\":12}', 'Updated permissions for role: manager', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/role-permissions.php?id=3', '2026-10-06 18:24:55'),
(56, 1, 'Sahil Thakur', 'update', 'role_permissions', '3', NULL, NULL, NULL, 'Updated permissions for role: manager (22 permissions)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/role-permissions.php?id=3', '2026-10-06 18:40:06'),
(57, 1, 'Sahil Thakur', 'update', 'role_permissions', '3', NULL, NULL, NULL, 'Updated permissions for role: manager (0 permissions)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/role-permissions.php?id=3', '2026-10-06 18:41:50'),
(58, 1, 'Sahil Thakur', 'update', 'dashboard_sections', NULL, NULL, NULL, NULL, 'Updated dashboard sections layout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/dashboard-sections.php', '2026-10-06 18:47:34'),
(59, 1, 'Sahil Thakur', 'update', 'dashboard_sections', NULL, NULL, NULL, NULL, 'Updated dashboard sections layout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/dashboard-sections.php?tab=global', '2026-10-06 18:56:53'),
(60, 1, 'Sahil Thakur', 'update', 'dashboard_sections', NULL, NULL, NULL, NULL, 'Updated dashboard sections layout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/dashboard-sections.php', '2026-10-06 18:57:38'),
(61, 1, 'Sahil Thakur', 'update', 'user_dashboard_permissions', '8', NULL, NULL, NULL, 'Updated dashboard section permissions for user #8', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/dashboard-sections.php?tab=user&user_id=8', '2026-10-06 19:01:45'),
(62, 1, 'Sahil Thakur', 'update', 'dashboard_sections', NULL, NULL, NULL, NULL, 'Updated dashboard sections layout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/dashboard-sections.php?tab=global', '2026-10-06 19:02:24'),
(63, 1, 'Sahil Thakur', 'update', 'user_dashboard_permissions', '8', NULL, NULL, NULL, 'Updated dashboard section permissions for user #8', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/dashboard-sections.php?tab=user&user_id=8', '2026-10-06 19:05:49'),
(64, 1, 'Sahil Thakur', 'update', 'user_dashboard_permissions', '8', NULL, NULL, NULL, 'Updated dashboard perms mode=custom', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/dashboard-sections.php?tab=user&user_id=8', '2026-10-06 19:11:32'),
(65, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-06 19:25:09'),
(66, 8, 'sk', 'login', 'auth', 'user', 8, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-06 19:44:23'),
(67, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-07 05:18:59'),
(68, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-07 14:35:54'),
(69, 1, 'Sahil Thakur', 'update', 'employee', 'user', 5, '{\"id\":5,\"employee_code\":\"EMP0005\",\"full_name\":\"KBD Sahil\",\"email\":\"kbdsahil@gmail.com\",\"mobile\":\"+91 9876543210\",\"password_hash\":\"$2y$10$Pr0i5KCzCReXE4psKUp\\/f.fwra3ptn2R3r6.I6oGbKAV\\/iW.8vuO6\",\"role_id\":4,\"department_id\":5,\"manager_id\":null,\"designation\":\"Administrator\",\"joining_date\":\"2026-10-04\",\"avatar\":\"avatar_20261004231122_0d2c2ff31c008d02.png\",\"date_of_birth\":null,\"address\":null,\"emergency_contact\":null,\"is_active\":1,\"is_email_verified\":1,\"email_verified_at\":\"2026-10-04 22:57:03\",\"last_login_at\":\"2026-10-04 22:58:11\",\"last_login_ip\":\"::1\",\"failed_login_attempts\":0,\"locked_until\":null,\"theme\":\"light\",\"timezone\":\"Asia\\/Kolkata\",\"language\":\"en\",\"two_factor_enabled\":0,\"two_factor_secret\":null,\"remember_token\":null,\"password_changed_at\":null,\"created_by\":null,\"created_at\":\"2026-10-04 22:57:03\",\"updated_at\":\"2026-10-05 12:17:08\",\"deleted_at\":null,\"blood_group\":null,\"emergency_contact_name\":null,\"emergency_contact_phone\":null,\"emergency_contact_relation\":null}', '{\"id\":5,\"employee_code\":\"EMP0005\",\"full_name\":\"KBD Sahil\",\"email\":\"kbdsahil@gmail.com\",\"mobile\":\"+91 9876543210\",\"password_hash\":\"$2y$10$Pr0i5KCzCReXE4psKUp\\/f.fwra3ptn2R3r6.I6oGbKAV\\/iW.8vuO6\",\"role_id\":\"4\",\"department_id\":\"5\",\"manager_id\":\"\",\"designation\":\"Administrator\",\"joining_date\":\"2026-10-04\",\"avatar\":\"avatar_20261004231122_0d2c2ff31c008d02.png\",\"date_of_birth\":\"\",\"address\":\"\",\"emergency_contact\":\"\",\"is_active\":1,\"is_email_verified\":1,\"email_verified_at\":\"2026-10-04 22:57:03\",\"last_login_at\":\"2026-10-04 22:58:11\",\"last_login_ip\":\"::1\",\"failed_login_attempts\":0,\"locked_until\":null,\"theme\":\"light\",\"timezone\":\"Asia\\/Kolkata\",\"language\":\"en\",\"two_factor_enabled\":0,\"two_factor_secret\":null,\"remember_token\":null,\"password_changed_at\":null,\"created_by\":null,\"created_at\":\"2026-10-04 22:57:03\",\"updated_at\":\"2026-10-05 12:17:08\",\"deleted_at\":null,\"blood_group\":null,\"emergency_contact_name\":null,\"emergency_contact_phone\":null,\"emergency_contact_relation\":null}', 'Updated employee: KBD Sahil', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employee-edit.php?id=5', '2026-10-07 14:39:54'),
(70, 1, 'Sahil Thakur', 'bulk_delete', 'users', NULL, NULL, NULL, NULL, '11 employees', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employees.php', '2026-10-07 14:56:06'),
(71, 1, 'Sahil Thakur', 'bulk_delete', 'users', NULL, NULL, NULL, NULL, '22 employees', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employees.php?per_page=50&page=1', '2026-10-07 14:57:42'),
(72, 1, 'Sahil Thakur', 'bulk_delete', 'users', NULL, NULL, NULL, NULL, '1 employees', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employees.php?q=ria&dept=&role=&status=all&sort=id', '2026-10-07 14:59:45'),
(73, 1, 'Sahil Thakur', 'bulk_delete', 'users', NULL, NULL, NULL, NULL, '1 employees', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employees.php?q=sat&dept=&role=&status=all&sort=id', '2026-10-07 14:59:53'),
(74, 1, 'Sahil Thakur', 'bulk_delete', 'users', NULL, NULL, NULL, NULL, '1 employees', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employees.php?q=anur&dept=&role=&status=all&sort=id', '2026-10-07 15:00:00'),
(75, 1, 'Sahil Thakur', 'bulk_mark_attendance', 'attendance', NULL, NULL, NULL, NULL, 'Bulk marked 62 employees as present on 2026-10-07', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php', '2026-10-07 15:00:13'),
(76, 1, 'Sahil Thakur', 'sync_employees', 'users', NULL, NULL, NULL, NULL, 'In: 0, Up: 91', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/monthly_attendance-report_manage.php?tab=grid&from=2026-10-01&to=2026-10-15', '2026-10-07 15:05:05'),
(77, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-07 17:17:53'),
(78, 8, 'sk', 'login', 'auth', 'user', 8, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-07 19:03:16'),
(79, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-07 19:16:49'),
(80, 1, 'Sahil Thakur', 'update', 'settings', NULL, NULL, NULL, '{\"maintenance_mode\":\"1\",\"maintenance_message\":\"We are performing scheduled maintenance. Please check back soon.\",\"app_version\":\"7.0.0\"}', 'Updated system settings', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/settings.php?group=system', '2026-10-07 19:24:16'),
(81, 1, 'Sahil Thakur', 'create', 'backup', NULL, NULL, NULL, NULL, 'Backup: backup_2026-10-08_00-55-03.sql', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/backup.php', '2026-10-07 19:25:05'),
(82, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-08 05:35:15'),
(83, 1, 'Sahil Thakur', 'update', 'role_permissions', '4', NULL, NULL, NULL, 'Updated permissions for role: employee (20 permissions)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/role-permissions.php?id=4', '2026-10-08 05:36:41'),
(84, 8, 'sk', 'login', 'auth', 'user', 8, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-08 05:38:19'),
(85, 1, 'Sahil Thakur', 'update', 'role_permissions', '4', NULL, NULL, NULL, 'Updated permissions for role: employee (48 permissions)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/role-permissions.php?id=4', '2026-10-08 05:39:31'),
(86, 1, 'Sahil Thakur', 'update', 'user_dashboard_permissions', '8', NULL, NULL, NULL, 'Updated dashboard perms mode=custom', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/dashboard-sections.php?tab=user&user_id=8', '2026-10-08 05:41:46'),
(87, 1, 'Sahil Thakur', 'update', 'role_permissions', 'manager', NULL, NULL, '{\"count\":0}', 'Updated permissions for role: manager', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/role-permissions.php?role=3', '2026-10-08 06:00:16'),
(88, 1, 'Sahil Thakur', 'update', 'role_permissions', 'employee', NULL, NULL, '{\"count\":0}', 'Updated permissions for role: employee', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/role-permissions.php?role=4', '2026-10-08 06:01:07'),
(89, 8, 'sk', 'login', 'auth', 'user', 8, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-08 07:14:09'),
(90, 1, 'Sahil Thakur', 'update', 'user_dashboard_permissions', '8', NULL, NULL, NULL, 'Updated dashboard perms mode=custom', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/dashboard-sections.php?tab=user&user_id=8', '2026-10-08 07:14:56'),
(91, 1, 'Sahil Thakur', 'update', 'role_permissions', 'employee', NULL, NULL, '{\"count\":0}', 'Updated permissions for role: employee', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/role-permissions.php?role=4', '2026-10-08 07:16:19'),
(92, 1, 'Sahil Thakur', 'update', 'role_permissions', 'manager', NULL, NULL, '{\"count\":0}', 'Updated permissions for role: manager', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/role-permissions.php?role=3', '2026-10-08 07:16:52'),
(93, 1, 'Sahil Thakur', 'sync_employees', 'users', NULL, NULL, NULL, NULL, 'In: 0, Up: 91', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/monthly_attendance-report_manage.php', '2026-10-08 07:31:36'),
(94, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-08 08:15:38'),
(95, 1, 'Sahil Thakur', 'import', 'attendance', NULL, NULL, NULL, '{\"inserted\":1746,\"updated\":265}', 'Imported Employee_Present_Absent_Status_08-10-2026.csv: 1746 new, 265 updated', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/attendance-import.php', '2026-10-08 08:46:25'),
(96, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-08 17:38:28'),
(97, 1, 'Sahil Thakur', 'bulk_delete', 'users', NULL, NULL, NULL, NULL, '1 employees', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employees.php?page=1', '2026-10-08 17:58:16'),
(98, 1, 'Sahil Thakur', 'bulk_delete', 'users', NULL, NULL, NULL, NULL, '3 employees', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employees.php?per_page=100&page=1', '2026-10-08 18:03:21'),
(99, 1, 'Sahil Thakur', 'update', 'employee', 'user', 1, '{\"id\":1,\"employee_code\":\"EMP001\",\"full_name\":\"Sahil Thakur\",\"email\":\"sahilthakur4114@gmail.com\",\"mobile\":null,\"password_hash\":\"$2y$10$95ja\\/y7SfaFoo4DqOPWKR.pRCl9bq8yX0o8nGlsKWyS6kFCIFPmkS\",\"role_id\":1,\"department_id\":2,\"manager_id\":null,\"designation\":\"System Administrator\",\"joining_date\":null,\"avatar\":null,\"date_of_birth\":null,\"address\":null,\"emergency_contact\":null,\"is_active\":1,\"is_email_verified\":1,\"email_verified_at\":\"2026-10-05 13:45:01\",\"last_login_at\":\"2026-10-08 23:08:28\",\"last_login_ip\":\"::1\",\"failed_login_attempts\":0,\"locked_until\":null,\"theme\":\"light\",\"timezone\":\"Asia\\/Kolkata\",\"language\":\"en\",\"two_factor_enabled\":0,\"two_factor_secret\":null,\"remember_token\":\"bd9cd3c6f05dad0d798c63ef6a1949e17f6e08ab3d73d70aabc385ee3f80c4c6\",\"password_changed_at\":\"2026-10-06 17:34:56\",\"created_by\":null,\"created_at\":\"2026-10-04 20:20:35\",\"updated_at\":\"2026-10-08 23:08:28\",\"deleted_at\":null,\"blood_group\":null,\"emergency_contact_name\":null,\"emergency_contact_phone\":null,\"emergency_contact_relation\":null,\"is_attendance_hidden\":1,\"attendance_hidden_reason\":\"Long leave\",\"attendance_hidden_at\":\"2026-10-07 22:53:46\",\"org_emp_code\":null}', '{\"id\":1,\"employee_code\":\"EMP001\",\"full_name\":\"Sahil Thakur\",\"email\":\"sahilthakur4114@gmail.com\",\"mobile\":\"\",\"password_hash\":\"$2y$10$95ja\\/y7SfaFoo4DqOPWKR.pRCl9bq8yX0o8nGlsKWyS6kFCIFPmkS\",\"role_id\":\"1\",\"department_id\":\"2\",\"manager_id\":\"\",\"designation\":\"System Administrator\",\"joining_date\":\"2019-09-01\",\"avatar\":null,\"date_of_birth\":\"\",\"address\":\"\",\"emergency_contact\":\"\",\"is_active\":1,\"is_email_verified\":1,\"email_verified_at\":\"2026-10-05 13:45:01\",\"last_login_at\":\"2026-10-08 23:08:28\",\"last_login_ip\":\"::1\",\"failed_login_attempts\":0,\"locked_until\":null,\"theme\":\"light\",\"timezone\":\"Asia\\/Kolkata\",\"language\":\"en\",\"two_factor_enabled\":0,\"two_factor_secret\":null,\"remember_token\":\"bd9cd3c6f05dad0d798c63ef6a1949e17f6e08ab3d73d70aabc385ee3f80c4c6\",\"password_changed_at\":\"2026-10-06 17:34:56\",\"created_by\":null,\"created_at\":\"2026-10-04 20:20:35\",\"updated_at\":\"2026-10-08 23:08:28\",\"deleted_at\":null,\"blood_group\":null,\"emergency_contact_name\":null,\"emergency_contact_phone\":null,\"emergency_contact_relation\":null,\"is_attendance_hidden\":1,\"attendance_hidden_reason\":\"Long leave\",\"attendance_hidden_at\":\"2026-10-07 22:53:46\",\"org_emp_code\":null}', 'Updated employee: Sahil Thakur', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employee-edit.php?id=1', '2026-10-08 18:11:29'),
(100, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '159', NULL, NULL, NULL, 'Manual mark: user=159 date=2026-10-08 status=leave', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php', '2026-10-08 18:16:10'),
(101, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '116', NULL, NULL, NULL, 'Manual mark: user=116 date=2026-10-08 status=present', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-08', '2026-10-08 18:16:19'),
(102, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '88', NULL, NULL, NULL, 'Manual mark: user=88 date=2026-10-08 status=leave', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-08', '2026-10-08 18:16:26'),
(103, 1, 'Sahil Thakur', 'bulk_delete', 'users', NULL, NULL, NULL, NULL, '1 employees', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/employees.php?q=ankit&dept=&role=&status=all&sort=id', '2026-10-08 18:16:52'),
(104, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '100', NULL, NULL, NULL, 'Manual mark: user=100 date=2026-10-08 status=wfh', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php', '2026-10-08 18:17:11'),
(105, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '85', NULL, NULL, NULL, 'Manual mark: user=85 date=2026-10-08 status=present', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-08', '2026-10-08 18:17:25'),
(106, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '105', NULL, NULL, NULL, 'Manual mark: user=105 date=2026-10-08 status=present', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-08', '2026-10-08 18:17:32'),
(107, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '100', NULL, NULL, NULL, 'Manual mark: user=100 date=2026-10-08 status=present', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-08', '2026-10-08 18:17:41'),
(108, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '128', NULL, NULL, NULL, 'Manual mark: user=128 date=2026-10-08 status=present', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-08', '2026-10-08 18:17:48'),
(109, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '78', NULL, NULL, NULL, 'Manual mark: user=78 date=2026-10-08 status=leave', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-08', '2026-10-08 18:18:06'),
(110, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '102', NULL, NULL, NULL, 'Manual mark: user=102 date=2026-10-08 status=present', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-08', '2026-10-08 18:18:15'),
(111, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '101', NULL, NULL, NULL, 'Manual mark: user=101 date=2026-10-08 status=leave', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-08', '2026-10-08 18:18:32'),
(112, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '82', NULL, NULL, NULL, 'Manual mark: user=82 date=2026-10-08 status=present', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-08', '2026-10-08 18:18:44');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `action`, `module`, `entity_type`, `entity_id`, `old_values`, `new_values`, `description`, `ip_address`, `user_agent`, `request_method`, `request_url`, `created_at`) VALUES
(113, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '127', NULL, NULL, NULL, 'Manual mark: user=127 date=2026-10-08 status=present', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-08', '2026-10-08 18:18:50'),
(114, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-09 13:54:22'),
(115, 1, 'Sahil Thakur', 'import', 'attendance', NULL, NULL, NULL, '{\"inserted\":42,\"updated\":1976}', 'Imported Employee_Present_Absent_Status_09-10-2026.csv: 42 new, 1976 updated', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/attendance-import.php', '2026-10-09 14:33:59'),
(116, 1, 'Sahil Thakur', 'bulk_mark_attendance', 'attendance', NULL, NULL, NULL, NULL, 'Bulk marked 1 employees as present on 2026-10-09', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php', '2026-10-09 14:55:26'),
(117, 1, 'Sahil Thakur', 'mark_attendance', 'attendance', '109', NULL, NULL, NULL, 'Manual mark: user=109 date=2026-10-09 status=present', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-09', '2026-10-09 14:55:32'),
(118, 1, 'Sahil Thakur', 'bulk_mark_attendance', 'attendance', NULL, NULL, NULL, NULL, 'Bulk marked 1 employees as wfh on 2026-10-09', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/all-attendance.php?date=2026-10-09', '2026-10-09 14:55:42'),
(119, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-12 07:03:43'),
(120, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-12 09:34:33'),
(121, 1, 'Sahil Thakur', 'import', 'attendance', NULL, NULL, NULL, '{\"inserted\":38,\"updated\":7}', 'Imported Employee_Present_Absent_Status_12-10-2026.csv: 38 new, 7 updated', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/attendance-import.php', '2026-10-12 10:19:35'),
(122, 1, 'Sahil Thakur', 'create', 'id_card', 'employee_id_card', 117, NULL, '{\"blood_group\":\"\",\"emergency_contact_name\":\"\",\"emergency_contact_phone\":\"\",\"emergency_contact_relation\":\"\",\"issue_date\":\"2026-10-12\",\"expiry_date\":\"2028-10-12\",\"notes\":\"\"}', 'Generated ID card', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/id-card-generate.php?user_id=117', '2026-10-12 10:29:01'),
(123, 1, 'Sahil Thakur', 'create', 'id_card', 'employee_id_card', 8, NULL, '{\"blood_group\":\"\",\"emergency_contact_name\":\"\",\"emergency_contact_phone\":\"\",\"emergency_contact_relation\":\"\",\"issue_date\":\"2026-10-12\",\"expiry_date\":\"2028-10-12\",\"notes\":\"\"}', 'Generated ID card', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/id-card-generate.php?user_id=8', '2026-10-12 10:29:28'),
(124, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-12 11:36:22'),
(125, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-13 10:01:57'),
(126, 1, 'Sahil Thakur', 'create', 'offer_letter', 'offer_letter', 1, NULL, '{\"template_id\":\"1\",\"candidate_name\":\"Sahil\",\"candidate_email\":\"sahilthakur4114@gmail.com\",\"candidate_mobile\":\"987410662\",\"candidate_address\":\"New Delhi\",\"designation\":\"Abc\",\"department\":\"HR\",\"joining_date\":\"2026-10-28\",\"location\":\"Delhi\",\"reporting_to\":\"Satvir Sir\",\"ctc\":\"600000\",\"gross_salary\":\"54000\",\"probation_period\":\"3 months\",\"notice_period\":\"30 days\",\"additional_terms\":\"\",\"valid_until\":\"2026-10-29\"}', 'Created offer letter: OFR-00001', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/offer-create.php', '2026-10-13 10:11:19'),
(127, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-23 06:10:01'),
(128, 1, 'Sahil Thakur', 'login', 'auth', 'user', 1, NULL, NULL, 'User logged in via OTP', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', 'POST', '/work-portal/admin/verify-otp.php', '2026-10-23 15:26:10');

-- --------------------------------------------------------

--
-- Table structure for table `blog_page_settings`
--

CREATE TABLE `blog_page_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog_page_settings`
--

INSERT INTO `blog_page_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('card_read_text', 'Read', '2026-10-07 02:17:24'),
('empty_btn_text', 'View All Posts', '2026-10-07 02:17:24'),
('empty_desc', 'Try adjusting your search or category filter.', '2026-10-07 02:17:24'),
('empty_title', 'No articles found', '2026-10-07 02:17:24'),
('filter_btn_text', 'Search', '2026-10-07 02:17:24'),
('filter_cat_label', 'All Categories', '2026-10-07 02:17:24'),
('filter_search_ph', 'Search articles...', '2026-10-07 02:17:24'),
('hero_badge', 'Blog & News', '2026-10-07 02:17:24'),
('hero_show_stats', '1', '2026-10-07 02:17:24'),
('hero_stat1_label', 'Articles', '2026-10-07 02:17:24'),
('hero_stat2_label', 'Categories', '2026-10-07 02:17:24'),
('hero_stat3_label', 'Authors', '2026-10-07 02:17:24'),
('hero_stat3_value', 'Team', '2026-10-07 02:17:24'),
('hero_subtitle', 'Latest news, career tips, and industry insights from our team.', '2026-10-07 02:17:24'),
('hero_title', 'Insights & Updates', '2026-10-07 02:17:24'),
('newsletter_enabled', '1', '2026-10-07 02:17:24'),
('newsletter_subtitle', 'Get the latest articles delivered to your inbox.', '2026-10-07 02:17:24'),
('newsletter_title', 'Stay in the Loop', '2026-10-07 02:17:24'),
('pagination_style', 'numbers', '2026-10-07 02:17:24'),
('per_page', '6', '2026-10-07 02:17:24'),
('show_featured_first', '1', '2026-10-07 02:17:24'),
('show_filters', '1', '2026-10-07 02:17:24');

-- --------------------------------------------------------

--
-- Table structure for table `blog_posts`
--

CREATE TABLE `blog_posts` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `excerpt` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `featured_image` varchar(500) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `tags` varchar(500) DEFAULT NULL,
  `author_id` int(11) DEFAULT NULL,
  `status` enum('draft','published','archived') DEFAULT 'draft',
  `is_featured` tinyint(1) DEFAULT 0,
  `views` int(11) DEFAULT 0,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `views_count` int(11) DEFAULT 0,
  `read_time` int(11) DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog_posts`
--

INSERT INTO `blog_posts` (`id`, `title`, `slug`, `excerpt`, `content`, `featured_image`, `category`, `tags`, `author_id`, `status`, `is_featured`, `views`, `meta_title`, `meta_description`, `published_at`, `created_at`, `updated_at`, `deleted_at`, `views_count`, `read_time`) VALUES
(1, 'Welcome to Work Portal', 'welcome-to-work-portal', 'We are excited to launch our new platform...', '<p>Welcome to Work Portal! We are excited to share our journey...</p>', NULL, 'Company', NULL, 1, 'published', 1, 3, 'Welcome to Work Portal', NULL, '2026-10-05 10:59:26', '2026-10-05 05:29:26', '2026-10-07 05:10:01', NULL, 1, 5),
(2, '5 Tips for Career Growth', 'career-growth-tips', 'Essential tips to accelerate your career...', '<p>Career growth is a continuous journey. Here are 5 tips...</p>', NULL, 'Career', NULL, 1, 'published', 0, 0, '5 Tips for Career Growth', NULL, '2026-10-05 10:59:26', '2026-10-05 05:29:26', '2026-10-06 20:50:06', NULL, 0, 5),
(3, 'Remote Work Best Practices', 'remote-work-best-practices', 'How to stay productive while working remotely...', '<p>Working from home can be challenging. Here are our tips...</p>', NULL, 'Work Culture', NULL, 1, 'published', 1, 0, 'Remote Work Best Practices', NULL, '2026-10-05 10:59:26', '2026-10-05 05:29:26', '2026-10-06 20:50:10', NULL, 0, 5);

-- --------------------------------------------------------

--
-- Table structure for table `blog_settings`
--

CREATE TABLE `blog_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_group` varchar(50) DEFAULT 'general',
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `calendar_events`
--

CREATE TABLE `calendar_events` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_type` enum('meeting','holiday','reminder','event') DEFAULT 'event',
  `start_datetime` datetime NOT NULL,
  `end_datetime` datetime DEFAULT NULL,
  `all_day` tinyint(1) DEFAULT 0,
  `color` varchar(20) DEFAULT '#2563EB',
  `location` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `calendar_events`
--

INSERT INTO `calendar_events` (`id`, `title`, `description`, `event_type`, `start_datetime`, `end_datetime`, `all_day`, `color`, `location`, `created_by`, `department_id`, `is_public`, `created_at`) VALUES
(1, 'New Year', NULL, 'holiday', '2026-01-01 00:00:00', NULL, 1, '#dc2626', NULL, NULL, NULL, 1, '2026-10-04 15:50:53'),
(2, 'Republic Day', NULL, 'holiday', '2026-01-26 00:00:00', NULL, 1, '#dc2626', NULL, NULL, NULL, 1, '2026-10-04 15:50:53'),
(3, 'Holi', NULL, 'holiday', '2026-03-14 00:00:00', NULL, 1, '#dc2626', NULL, NULL, NULL, 1, '2026-10-04 15:50:53'),
(4, 'Independence Day', NULL, 'holiday', '2026-08-15 00:00:00', NULL, 1, '#dc2626', NULL, NULL, NULL, 1, '2026-10-04 15:50:53'),
(5, 'Gandhi Jayanti', NULL, 'holiday', '2026-10-02 00:00:00', NULL, 1, '#dc2626', NULL, NULL, NULL, 1, '2026-10-04 15:50:53'),
(6, 'Diwali', NULL, 'holiday', '2026-11-01 00:00:00', NULL, 1, '#dc2626', NULL, NULL, NULL, 1, '2026-10-04 15:50:53'),
(7, 'Christmas', NULL, 'holiday', '2026-12-25 00:00:00', NULL, 1, '#dc2626', NULL, NULL, NULL, 1, '2026-10-04 15:50:53');

-- --------------------------------------------------------

--
-- Table structure for table `careers_page_settings`
--

CREATE TABLE `careers_page_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `careers_page_settings`
--

INSERT INTO `careers_page_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('card_btn_text', 'View Details', '2026-10-07 02:10:06'),
('clear_filter_text', 'Clear filters', '2026-10-07 02:10:06'),
('empty_btn_text', 'Reset Filters', '2026-10-07 02:10:06'),
('empty_desc', 'Try adjusting your filters or search terms.', '2026-10-07 02:10:06'),
('empty_title', 'No jobs found', '2026-10-07 02:10:06'),
('filter_btn_text', 'Search', '2026-10-07 02:10:06'),
('filter_dept_label', 'Department', '2026-10-07 02:10:06'),
('filter_search_label', 'Search', '2026-10-07 02:10:06'),
('filter_search_ph', 'Job title, skills...', '2026-10-07 02:10:06'),
('filter_type_label', 'Type', '2026-10-07 02:10:06'),
('hero_badge', 'Careers', '2026-10-07 02:10:06'),
('hero_show_stats', '1', '2026-10-07 02:10:06'),
('hero_stat1_label', 'Open Roles', '2026-10-07 02:10:06'),
('hero_stat2_label', 'Departments', '2026-10-07 02:10:06'),
('hero_stat3_label', 'Team Members', '2026-10-07 02:10:06'),
('hero_stat3_value', '100+', '2026-10-07 02:10:06'),
('hero_subtitle', 'Explore exciting opportunities across our departments. Your next big career move starts here.', '2026-10-07 02:10:06'),
('hero_title_line1', 'Find Your', '2026-10-07 02:10:06'),
('hero_title_line2', 'Dream Job', '2026-10-07 02:10:06'),
('results_text', 'jobs found', '2026-10-07 02:10:06'),
('show_filters', '1', '2026-10-07 02:10:06'),
('widget_enabled', '1', '2026-10-07 02:10:06');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `is_active`) VALUES
(1, 'User Onboarding', 1),
(2, 'Account Verification', 1),
(3, 'Technical Support', 1),
(4, 'Documentation', 1),
(5, 'Compliance Review', 1),
(6, 'Process Improvement', 1),
(7, 'Reporting & Analytics', 1),
(8, 'Team Training', 1),
(9, 'Administrative', 1),
(10, 'System Maintenance', 1),
(11, 'Quality Assurance', 1);

-- --------------------------------------------------------

--
-- Table structure for table `chat_members`
--

CREATE TABLE `chat_members` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `last_read_at` datetime DEFAULT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_muted` tinyint(1) DEFAULT 0,
  `role` varchar(20) DEFAULT 'member'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_members`
--

INSERT INTO `chat_members` (`id`, `room_id`, `user_id`, `last_read_at`, `joined_at`, `is_muted`, `role`) VALUES
(1, 1, 1, '2026-10-04 21:45:36', '2026-10-04 16:05:16', 0, 'member'),
(2, 1, 4, NULL, '2026-10-04 16:05:16', 0, 'member'),
(3, 2, 1, '2026-10-04 21:45:39', '2026-10-04 16:05:45', 0, 'member'),
(4, 2, 2, NULL, '2026-10-04 16:05:45', 0, 'member');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text DEFAULT NULL,
  `attachment` varchar(500) DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_edited` tinyint(1) DEFAULT 0,
  `attachment_name` varchar(255) DEFAULT NULL,
  `attachment_size` int(11) DEFAULT NULL,
  `attachment_type` varchar(50) DEFAULT NULL,
  `reply_to_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `room_id`, `user_id`, `message`, `attachment`, `is_deleted`, `created_at`, `is_edited`, `attachment_name`, `attachment_size`, `attachment_type`, `reply_to_id`) VALUES
(1, 1, 1, 'hi', NULL, 0, '2026-10-04 16:05:26', 0, NULL, NULL, NULL, NULL),
(2, 2, 1, NULL, 'chat_20261004213608_77cc8d99cdfb52e6.pdf', 0, '2026-10-04 16:06:08', 0, 'candidate_Amit.pdf', 6612, 'application/pdf', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `chat_rooms`
--

CREATE TABLE `chat_rooms` (
  `id` int(11) NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `type` enum('direct','group','department') DEFAULT 'direct',
  `department_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  `avatar` varchar(500) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `last_message_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_rooms`
--

INSERT INTO `chat_rooms` (`id`, `name`, `type`, `department_id`, `created_by`, `created_at`, `is_active`, `avatar`, `description`, `last_message_at`) VALUES
(1, NULL, 'direct', NULL, 1, '2026-10-04 16:05:16', 1, NULL, NULL, '2026-10-04 21:35:26'),
(2, NULL, 'direct', NULL, 1, '2026-10-04 16:05:45', 1, NULL, NULL, '2026-10-04 21:36:08');

-- --------------------------------------------------------

--
-- Table structure for table `chat_typing`
--

CREATE TABLE `chat_typing` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_typing`
--

INSERT INTO `chat_typing` (`id`, `room_id`, `user_id`, `updated_at`) VALUES
(1, 1, 1, '2026-10-04 16:05:26');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `replied_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_starred` tinyint(1) DEFAULT 0,
  `is_archived` tinyint(1) DEFAULT 0,
  `user_agent` varchar(255) DEFAULT NULL,
  `replied_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contact_page_settings`
--

CREATE TABLE `contact_page_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_page_settings`
--

INSERT INTO `contact_page_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('cta_btn_link', 'careers.php', '2026-10-07 02:29:16'),
('cta_btn_text', 'View Openings', '2026-10-07 02:29:16'),
('cta_enabled', '1', '2026-10-07 02:29:16'),
('cta_subtitle', 'Explore our open positions.', '2026-10-07 02:29:16'),
('cta_title', 'Looking for a job?', '2026-10-07 02:29:16'),
('form_btn_text', 'Send Message', '2026-10-07 02:29:16'),
('form_show_mobile', '1', '2026-10-07 02:29:16'),
('form_show_subject', '1', '2026-10-07 02:29:16'),
('form_success', 'Thank you! Your message has been sent. We\'ll get back soon.', '2026-10-07 02:29:16'),
('form_title', 'Send us a Message', '2026-10-07 02:29:16'),
('hero_badge', 'Get in Touch', '2026-10-07 02:29:16'),
('hero_subtitle', 'Have a question, feedback, or just want to say hello? We\'d love to hear from you.', '2026-10-07 02:29:16'),
('hero_title', 'Contact Us', '2026-10-07 02:29:16'),
('info_address_color', '#1e40af', '2026-10-07 02:29:16'),
('info_address_icon', 'bi-geo-alt-fill', '2026-10-07 02:29:16'),
('info_address_label', 'Address', '2026-10-07 02:29:16'),
('info_address_value', '123 Business Park, Mumbai, India', '2026-10-07 02:29:16'),
('info_email_color', '#065f46', '2026-10-07 02:29:16'),
('info_email_icon', 'bi-envelope-fill', '2026-10-07 02:29:16'),
('info_email_label', 'Email', '2026-10-07 02:29:16'),
('info_email_value', 'careers@workportal.local', '2026-10-07 02:29:16'),
('info_hours_color', '#7c3aed', '2026-10-07 02:29:16'),
('info_hours_icon', 'bi-clock-fill', '2026-10-07 02:29:16'),
('info_hours_label', 'Working Hours', '2026-10-07 02:29:16'),
('info_hours_value', 'Mon-Fri, 9 AM - 6 PM', '2026-10-07 02:29:16'),
('info_phone_color', '#92400e', '2026-10-07 02:29:16'),
('info_phone_icon', 'bi-telephone-fill', '2026-10-07 02:29:16'),
('info_phone_label', 'Phone', '2026-10-07 02:29:16'),
('info_phone_value', '+91 98765 43210', '2026-10-07 02:29:16'),
('info_show_hours', '1', '2026-10-07 02:29:16'),
('info_title', 'Contact Information', '2026-10-07 02:29:16'),
('map_embed_url', '', '2026-10-07 02:29:16'),
('show_map', '0', '2026-10-07 02:29:16');

-- --------------------------------------------------------

--
-- Table structure for table `dashboard_sections`
--

CREATE TABLE `dashboard_sections` (
  `id` int(11) NOT NULL,
  `section_key` varchar(50) NOT NULL,
  `label` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT 'bi-grid-fill',
  `description` varchar(255) DEFAULT '',
  `is_visible` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `permission_key` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dashboard_sections`
--

INSERT INTO `dashboard_sections` (`id`, `section_key`, `label`, `icon`, `description`, `is_visible`, `sort_order`, `created_at`, `updated_at`, `permission_key`) VALUES
(1, 'task-overview', 'Task Overview', 'bi-list-check', 'Total, Completed, In Progress, Overdue', 1, 1, '2026-10-07 00:13:34', '2026-10-07 00:20:46', NULL),
(2, 'team-attendance', 'Team & Attendance', 'bi-people-fill', 'Employees, Present, Late, Absent', 1, 2, '2026-10-07 00:13:34', '2026-10-07 00:35:06', NULL),
(3, 'leave-management', 'Leave Management', 'bi-calendar-x', 'Pending, Approved, Rejected leaves', 1, 3, '2026-10-07 00:13:34', '2026-10-07 00:35:06', NULL),
(4, 'careers-recruitment', 'Careers & Recruitment', 'bi-briefcase-fill', 'Jobs, Applications, Offers', 1, 4, '2026-10-07 00:13:34', '2026-10-07 00:35:06', NULL),
(5, 'finance-payroll', 'Finance & Payroll', 'bi-cash-stack', 'Payslips, Payroll runs, Salary', 1, 5, '2026-10-07 00:13:34', '2026-10-07 00:35:06', NULL),
(6, 'system-activity', 'System Activity', 'bi-activity', 'Logins, Emails, OTPs, Chats', 1, 6, '2026-10-07 00:13:34', '2026-10-07 00:35:06', NULL),
(7, 'charts-row-1', 'Analytics Charts', 'bi-graph-up-arrow', 'Login trends, Task status', 1, 7, '2026-10-07 00:13:34', '2026-10-07 00:32:24', NULL),
(8, 'charts-row-2', 'More Charts', 'bi-bar-chart-fill', 'Priority, Trend, Department', 1, 8, '2026-10-07 00:13:34', '2026-10-07 00:32:24', NULL),
(9, 'user-login-stats', 'User Login Stats', 'bi-person-lines-fill', 'Top 5 users by logins', 1, 9, '2026-10-07 00:13:34', '2026-10-07 00:32:24', NULL),
(10, 'activity-feeds', 'Recent Activity', 'bi-clock-history', 'Logins, Emails, Applications', 1, 10, '2026-10-07 00:13:34', '2026-10-07 00:35:06', NULL),
(11, 'tasks-performers', 'Tasks & Performers', 'bi-trophy-fill', 'Recent tasks, Top performers', 1, 11, '2026-10-07 00:13:34', '2026-10-07 00:35:06', NULL),
(12, 'quick-access', 'Quick Access', 'bi-grid-3x3-gap-fill', 'Module shortcuts', 1, 12, '2026-10-07 00:13:34', '2026-10-07 00:35:06', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `head_employee_id` int(11) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `sort_order` int(11) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `code`, `head_employee_id`, `email`, `phone`, `description`, `is_active`, `created_at`, `updated_at`, `sort_order`, `created_by`) VALUES
(1, 'Operations', 'OPS', NULL, NULL, NULL, NULL, 1, '2026-10-04 14:50:34', '2026-10-04 14:50:34', 0, NULL),
(2, 'HR', 'HR', NULL, NULL, NULL, NULL, 1, '2026-10-04 14:50:34', '2026-10-04 14:50:34', 0, NULL),
(3, 'IHM', 'IHM', NULL, NULL, NULL, NULL, 1, '2026-10-04 14:50:34', '2026-10-04 14:50:34', 0, NULL),
(4, 'Administrative', 'ADMIN', NULL, NULL, NULL, NULL, 1, '2026-10-04 14:50:34', '2026-10-04 14:50:34', 0, NULL),
(5, 'IT & Support', 'IT', NULL, NULL, NULL, NULL, 1, '2026-10-04 14:50:34', '2026-10-04 14:50:34', 0, NULL),
(6, 'Finance & Accounts', 'FIN', NULL, NULL, NULL, NULL, 1, '2026-10-04 14:50:34', '2026-10-04 14:50:34', 0, NULL),
(7, 'Legal & Compliance', 'LEGAL', NULL, NULL, NULL, NULL, 1, '2026-10-04 14:50:34', '2026-10-04 14:50:34', 0, NULL),
(8, 'Marketing & Growth', 'MKT', NULL, NULL, NULL, NULL, 1, '2026-10-04 14:50:34', '2026-10-04 14:50:34', 0, NULL),
(9, 'Sales & Business Dev', 'SALES', NULL, NULL, NULL, NULL, 1, '2026-10-04 14:50:34', '2026-10-04 14:50:34', 0, NULL),
(10, 'Product & Engineering', 'ENG', NULL, NULL, NULL, NULL, 1, '2026-10-04 14:50:34', '2026-10-04 14:50:34', 0, NULL),
(11, 'Customer Success', 'CS', NULL, NULL, NULL, NULL, 1, '2026-10-04 14:50:34', '2026-10-04 14:50:34', 0, NULL),
(12, 'Quality Assurance', 'QA', NULL, NULL, NULL, NULL, 1, '2026-10-04 14:50:34', '2026-10-04 14:50:34', 0, NULL),
(13, 'DIC', NULL, NULL, NULL, NULL, NULL, 1, '2026-10-06 17:35:45', '2026-10-06 17:35:45', 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `email_logs`
--

CREATE TABLE `email_logs` (
  `id` int(11) NOT NULL,
  `to_email` varchar(255) NOT NULL,
  `to_user_id` int(11) DEFAULT NULL,
  `subject` varchar(500) NOT NULL,
  `email_type` enum('otp','password_reset','welcome','verification','notification','offer','other') DEFAULT 'other',
  `template` varchar(100) DEFAULT NULL,
  `body_preview` text DEFAULT NULL,
  `status` enum('queued','sent','failed') DEFAULT 'sent',
  `error_message` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_templates`
--

CREATE TABLE `email_templates` (
  `id` int(11) NOT NULL,
  `template_key` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT '',
  `subject` varchar(255) NOT NULL,
  `body_html` longtext NOT NULL,
  `body_text` text DEFAULT NULL,
  `variables` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_system` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `email_templates`
--

INSERT INTO `email_templates` (`id`, `template_key`, `name`, `description`, `subject`, `body_html`, `body_text`, `variables`, `is_active`, `created_at`, `updated_at`, `is_system`) VALUES
(1, '15626', 'NXSNDAL', '', 'Notification from {{site_name}}', '<h1 style=\"margin:0 0 12px;font-size:22px;font-weight:800;color:#1e293b;\">Hello {{user_name}},</h1>\n<p style=\"margin:0;font-size:15px;color:#475569;line-height:1.6;\">Your new email body goes here.</p>', 'Hello {{user_name}},', '[]', 1, '2026-10-07 01:13:07', '2026-10-07 01:13:07', 0);

-- --------------------------------------------------------

--
-- Table structure for table `email_verifications`
--

CREATE TABLE `email_verifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `email_verifications`
--

INSERT INTO `email_verifications` (`id`, `user_id`, `email`, `token`, `expires_at`, `is_used`, `ip_address`, `created_at`) VALUES
(1, 6, 'jayshreyesh@gmail.com', '12bd67076464577ead4c13659b3c4cb2cf793fa245487d68353fe21491bcc394', '2026-10-06 08:41:13', 0, '::1', '2026-10-05 06:41:13'),
(3, 8, 'kbdsahil9@gmail.com', '6030171758f16eca91469bc5b1e67c892b7e834214dc1a5e7ef61ca042b8514d', '2026-10-06 10:04:59', 1, '::1', '2026-10-05 08:04:59');

-- --------------------------------------------------------

--
-- Table structure for table `employee_activities`
--

CREATE TABLE `employee_activities` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `activity_type` varchar(50) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_id_cards`
--

CREATE TABLE `employee_id_cards` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `card_number` varchar(50) DEFAULT NULL,
  `blood_group` varchar(10) DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `emergency_contact_relation` varchar(50) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `issued_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_id_cards`
--

INSERT INTO `employee_id_cards` (`id`, `user_id`, `card_number`, `blood_group`, `emergency_contact_name`, `emergency_contact_phone`, `emergency_contact_relation`, `issue_date`, `expiry_date`, `is_active`, `issued_by`, `notes`, `created_at`, `updated_at`) VALUES
(1, 4, 'WP-2026-0004', 'A+', NULL, NULL, NULL, '2026-10-05', '2028-10-05', 1, 1, NULL, '2026-10-05 10:11:50', '2026-10-05 10:11:50'),
(2, 117, 'WP-2026-0117', NULL, NULL, NULL, NULL, '2026-10-12', '2028-10-12', 1, 1, NULL, '2026-10-12 10:29:01', '2026-10-12 10:29:01'),
(3, 8, 'WP-2026-0008', NULL, NULL, NULL, NULL, '2026-10-12', '2028-10-12', 1, 1, NULL, '2026-10-12 10:29:28', '2026-10-12 10:29:28');

-- --------------------------------------------------------

--
-- Table structure for table `employee_notes`
--

CREATE TABLE `employee_notes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `author_id` int(11) NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_onboarding`
--

CREATE TABLE `employee_onboarding` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `template_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `status` enum('pending','in_progress','completed','cancelled') DEFAULT 'in_progress',
  `progress` int(11) DEFAULT 0,
  `assigned_by` int(11) DEFAULT NULL,
  `assigned_at` datetime DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_onboarding`
--

INSERT INTO `employee_onboarding` (`id`, `user_id`, `template_id`, `start_date`, `status`, `progress`, `assigned_by`, `assigned_at`, `completed_at`) VALUES
(1, 5, 1, '2026-10-07', 'cancelled', 0, 1, '2026-10-07 20:12:23', NULL),
(2, 8, 1, '2026-10-07', 'completed', 100, 1, '2026-10-07 20:13:02', '2026-10-07 16:54:30'),
(3, 8, 1, '2026-10-06', 'cancelled', 0, 1, '2026-10-07 20:25:09', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `employee_onboarding_progress`
--

CREATE TABLE `employee_onboarding_progress` (
  `id` int(11) NOT NULL,
  `onboarding_id` int(11) DEFAULT NULL,
  `task_id` int(11) DEFAULT NULL,
  `status` enum('pending','in_progress','completed','skipped') DEFAULT 'pending',
  `completed_by` int(11) DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_onboarding_progress`
--

INSERT INTO `employee_onboarding_progress` (`id`, `onboarding_id`, `task_id`, `status`, `completed_by`, `completed_at`, `notes`) VALUES
(1, 1, 1, 'pending', NULL, NULL, NULL),
(2, 1, 2, 'pending', NULL, NULL, NULL),
(3, 1, 3, 'pending', NULL, NULL, NULL),
(4, 1, 4, 'pending', NULL, NULL, NULL),
(5, 1, 5, 'pending', NULL, NULL, NULL),
(6, 1, 6, 'pending', NULL, NULL, NULL),
(7, 1, 7, 'pending', NULL, NULL, NULL),
(8, 1, 8, 'pending', NULL, NULL, NULL),
(9, 1, 9, 'pending', NULL, NULL, NULL),
(10, 1, 10, 'pending', NULL, NULL, NULL),
(11, 1, 11, 'pending', NULL, NULL, NULL),
(12, 1, 12, 'pending', NULL, NULL, NULL),
(13, 1, 13, 'pending', NULL, NULL, NULL),
(14, 1, 14, 'pending', NULL, NULL, NULL),
(15, 1, 15, 'pending', NULL, NULL, NULL),
(16, 1, 16, 'pending', NULL, NULL, NULL),
(17, 2, 1, 'completed', 8, '2026-10-07 16:49:26', NULL),
(18, 2, 2, 'completed', 8, '2026-10-07 16:49:30', NULL),
(19, 2, 3, 'completed', 8, '2026-10-07 16:49:32', NULL),
(20, 2, 4, 'completed', 8, '2026-10-07 16:49:34', NULL),
(21, 2, 5, 'completed', 8, '2026-10-07 16:49:27', NULL),
(22, 2, 6, 'completed', 8, '2026-10-07 16:49:50', NULL),
(23, 2, 7, 'completed', 8, '2026-10-07 16:54:30', NULL),
(24, 2, 8, 'completed', 8, '2026-10-07 16:49:48', NULL),
(25, 2, 9, 'completed', 8, '2026-10-07 16:49:28', NULL),
(26, 2, 10, 'completed', 8, '2026-10-07 16:49:44', NULL),
(27, 2, 11, 'completed', 8, '2026-10-07 16:49:46', NULL),
(28, 2, 12, 'completed', 8, '2026-10-07 16:54:25', NULL),
(29, 2, 13, 'completed', 8, '2026-10-07 16:49:55', NULL),
(30, 2, 14, 'completed', 8, '2026-10-07 16:49:40', NULL),
(31, 2, 15, 'completed', 8, '2026-10-07 16:49:57', NULL),
(32, 2, 16, 'completed', 8, '2026-10-07 16:49:59', NULL),
(33, 3, 1, 'pending', NULL, NULL, NULL),
(34, 3, 2, 'pending', NULL, NULL, NULL),
(35, 3, 3, 'pending', NULL, NULL, NULL),
(36, 3, 4, 'pending', NULL, NULL, NULL),
(37, 3, 5, 'pending', NULL, NULL, NULL),
(38, 3, 6, 'pending', NULL, NULL, NULL),
(39, 3, 7, 'pending', NULL, NULL, NULL),
(40, 3, 8, 'pending', NULL, NULL, NULL),
(41, 3, 9, 'pending', NULL, NULL, NULL),
(42, 3, 10, 'pending', NULL, NULL, NULL),
(43, 3, 11, 'pending', NULL, NULL, NULL),
(44, 3, 12, 'pending', NULL, NULL, NULL),
(45, 3, 13, 'pending', NULL, NULL, NULL),
(46, 3, 14, 'pending', NULL, NULL, NULL),
(47, 3, 15, 'pending', NULL, NULL, NULL),
(48, 3, 16, 'pending', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` int(11) NOT NULL,
  `question` varchar(500) NOT NULL,
  `answer` longtext NOT NULL,
  `category` varchar(100) DEFAULT 'General',
  `sort_order` int(11) DEFAULT 0,
  `is_published` tinyint(1) DEFAULT 1,
  `views` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `icon` varchar(60) DEFAULT 'bi-question-circle-fill',
  `is_featured` tinyint(1) DEFAULT 0,
  `views_count` int(11) DEFAULT 0,
  `helpful_yes` int(11) DEFAULT 0,
  `helpful_no` int(11) DEFAULT 0,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`id`, `question`, `answer`, `category`, `sort_order`, `is_published`, `views`, `created_at`, `icon`, `is_featured`, `views_count`, `helpful_yes`, `helpful_no`, `updated_at`) VALUES
(1, 'How do I apply for a job?', '<p>Browse our <a href=\"careers.php\">Careers</a> page, find a suitable position, and click \"Apply Now\". Fill out the application form and submit.</p>', 'Job Application', 1, 1, 0, '2026-10-05 05:29:26', 'bi-question-circle-fill', 0, 0, 1, 0, '2026-10-07 02:44:06'),
(2, 'What is the recruitment process?', '<p>Our process includes: 1) Application screening, 2) Phone/Video interview, 3) Technical/HR round, 4) Final discussion, 5) Offer.</p>', 'Job Application', 2, 1, 0, '2026-10-05 05:29:26', 'bi-question-circle-fill', 0, 0, 1, 0, '2026-10-07 02:44:09'),
(3, 'How long does it take to hear back?', '<p>We typically respond within 5-7 business days after receiving your application.</p>', 'Job Application', 3, 1, 0, '2026-10-05 05:29:26', 'bi-question-circle-fill', 0, 0, 1, 0, '2026-10-07 02:44:11'),
(4, 'Can I apply for multiple positions?', '<p>Yes, you can apply for multiple positions that match your skills. However, we recommend focusing on roles best suited to your experience.</p>', 'Job Application', 4, 1, 0, '2026-10-05 05:29:26', 'bi-question-circle-fill', 0, 0, 1, 0, '2026-10-07 02:44:14'),
(5, 'Do you offer remote work?', '<p>Yes, we offer hybrid and remote work options for many positions. Check individual job postings for details.</p>', 'Work Culture', 5, 1, 0, '2026-10-05 05:29:26', 'bi-question-circle-fill', 0, 0, 1, 0, '2026-10-07 02:44:16'),
(6, 'What benefits do you offer?', '<p>We offer health insurance, flexible hours, learning budget, wellness programs, and more. See our <a href=\"about.php\">About</a> page for details.</p>', 'Benefits', 6, 1, 0, '2026-10-05 05:29:26', 'bi-question-circle-fill', 0, 0, 1, 0, '2026-10-07 02:44:19'),
(7, 'Is there a referral program?', '<p>Yes! Existing employees can refer candidates. Referred candidates get priority screening and employees get bonus on successful hire.</p>', 'General', 7, 1, 0, '2026-10-05 05:29:26', 'bi-question-circle-fill', 0, 0, 1, 0, '2026-10-07 02:44:03');

-- --------------------------------------------------------

--
-- Table structure for table `faq_page_settings`
--

CREATE TABLE `faq_page_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faq_page_settings`
--

INSERT INTO `faq_page_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('allow_multiple', '1', '2026-10-07 02:43:40'),
('cta_btn_link', 'contact.php', '2026-10-07 02:43:40'),
('cta_btn_text', 'Contact Us', '2026-10-07 02:43:40'),
('cta_enabled', '1', '2026-10-07 02:43:40'),
('cta_icon', 'bi-chat-dots-fill', '2026-10-07 02:43:40'),
('cta_subtitle', 'Our team is here to help you.', '2026-10-07 02:43:40'),
('cta_title', 'Still have questions?', '2026-10-07 02:43:40'),
('empty_desc', 'Frequently asked questions will appear here once added.', '2026-10-07 02:43:40'),
('empty_title', 'No FAQs yet', '2026-10-07 02:43:40'),
('expand_first', '1', '2026-10-07 02:44:52'),
('helpful_enabled', '1', '2026-10-07 02:43:40'),
('helpful_no_text', 'Not really', '2026-10-07 02:43:40'),
('helpful_question', 'Was this helpful?', '2026-10-07 02:43:40'),
('helpful_yes_text', 'Yes, thanks!', '2026-10-07 02:43:40'),
('hero_badge', 'FAQ', '2026-10-07 02:43:40'),
('hero_subtitle', 'Find answers to common questions about jobs, culture, and our hiring process.', '2026-10-07 02:43:40'),
('hero_title', 'Frequently Asked Questions', '2026-10-07 02:43:40'),
('search_enabled', '1', '2026-10-07 02:43:40'),
('search_ph', 'Search questions...', '2026-10-07 02:43:40'),
('show_categories', '1', '2026-10-07 02:43:40');

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

CREATE TABLE `holidays` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `holiday_date` date NOT NULL,
  `year` int(11) NOT NULL,
  `is_optional` tinyint(1) DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `holidays`
--

INSERT INTO `holidays` (`id`, `name`, `holiday_date`, `year`, `is_optional`, `description`, `created_at`) VALUES
(1, 'New Year', '2026-01-01', 2026, 0, NULL, '2026-10-04 16:16:54'),
(2, 'Republic Day', '2026-01-26', 2026, 0, NULL, '2026-10-04 16:16:54'),
(3, 'Holi', '2026-03-14', 2026, 0, NULL, '2026-10-04 16:16:54'),
(4, 'Good Friday', '2026-04-03', 2026, 0, NULL, '2026-10-04 16:16:54'),
(5, 'Eid ul Fitr', '2026-04-10', 2026, 0, NULL, '2026-10-04 16:16:54'),
(6, 'Labour Day', '2026-05-01', 2026, 0, NULL, '2026-10-04 16:16:54'),
(7, 'Independence Day', '2026-08-15', 2026, 0, NULL, '2026-10-04 16:16:54'),
(8, 'Gandhi Jayanti', '2026-10-02', 2026, 0, NULL, '2026-10-04 16:16:54'),
(9, 'Dussehra', '2026-10-20', 2026, 0, NULL, '2026-10-04 16:16:54'),
(10, 'Diwali', '2026-11-08', 2026, 0, NULL, '2026-10-04 16:16:54'),
(11, 'Christmas', '2026-12-25', 2026, 0, NULL, '2026-10-04 16:16:54');

-- --------------------------------------------------------

--
-- Table structure for table `homepage_blocks`
--

CREATE TABLE `homepage_blocks` (
  `id` int(11) NOT NULL,
  `block_key` varchar(60) NOT NULL,
  `block_name` varchar(120) NOT NULL,
  `is_enabled` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `config` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`config`)),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `homepage_blocks`
--

INSERT INTO `homepage_blocks` (`id`, `block_key`, `block_name`, `is_enabled`, `sort_order`, `config`, `updated_at`) VALUES
(1, 'hero', 'Hero Section', 1, 1, NULL, '2026-10-07 01:17:24'),
(2, 'stats', 'Stats Strip', 1, 2, NULL, '2026-10-07 01:17:24'),
(3, 'jobs', 'Featured Jobs', 1, 3, NULL, '2026-10-07 01:17:24'),
(4, 'benefits', 'Benefits / Why Us', 1, 4, NULL, '2026-10-07 01:17:24'),
(5, 'testimonials', 'Testimonials', 1, 5, NULL, '2026-10-07 01:17:24'),
(6, 'blog', 'Blog Posts', 1, 6, NULL, '2026-10-07 01:17:24'),
(7, 'cta', 'Call to Action', 1, 7, NULL, '2026-10-07 01:17:24'),
(22, 'videos', 'Video Showcase', 1, 25, NULL, '2026-10-08 12:32:11');

-- --------------------------------------------------------

--
-- Table structure for table `homepage_media`
--

CREATE TABLE `homepage_media` (
  `id` int(11) NOT NULL,
  `media_key` varchar(60) NOT NULL,
  `media_url` varchar(500) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `homepage_sections`
--

CREATE TABLE `homepage_sections` (
  `id` int(11) NOT NULL,
  `section_type` varchar(50) NOT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(20) DEFAULT '#2563EB',
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `homepage_sections`
--

INSERT INTO `homepage_sections` (`id`, `section_type`, `icon`, `title`, `description`, `color`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'benefit', 'bi-graph-up-arrow', 'Career Growth', 'Clear growth paths with regular promotions and skill development programs.', '#2563EB', 1, 1, '2026-10-05 05:42:13'),
(2, 'benefit', 'bi-heart-pulse-fill', 'Health & Wellness', 'Comprehensive health insurance for you and your family.', '#10b981', 2, 1, '2026-10-05 05:42:13'),
(3, 'benefit', 'bi-cash-stack', 'Competitive Salary', 'Industry-leading compensation with performance bonuses.', '#f59e0b', 3, 1, '2026-10-05 05:42:13'),
(4, 'benefit', 'bi-palette-fill', 'Creative Freedom', 'Freedom to innovate and bring your best ideas to life.', '#8b5cf6', 4, 1, '2026-10-05 05:42:13'),
(5, 'benefit', 'bi-house-door-fill', 'Remote Friendly', 'Flexible work options — remote, hybrid, or on-site.', '#ec4899', 5, 1, '2026-10-05 05:42:13'),
(6, 'benefit', 'bi-people-fill', 'Great Team', 'Work with talented, supportive, and passionate teammates.', '#14b8a6', 6, 1, '2026-10-05 05:42:13');

-- --------------------------------------------------------

--
-- Table structure for table `homepage_settings`
--

CREATE TABLE `homepage_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` varchar(20) DEFAULT 'string',
  `setting_group` varchar(50) DEFAULT 'hero',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `homepage_settings`
--

INSERT INTO `homepage_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `setting_group`, `updated_at`) VALUES
(1, 'hero_badge', 'Now Hiring — Explore Opportunities', 'string', 'hero', '2026-10-05 05:42:12'),
(2, 'hero_title_line1', 'Build Your Career', 'string', 'hero', '2026-10-05 05:42:12'),
(3, 'hero_title_line2', 'With Us', 'string', 'hero', '2026-10-05 05:42:12'),
(4, 'hero_subtitle', 'Join a team of passionate innovators shaping the future of technology. We are looking for talented individuals to grow with us.', 'string', 'hero', '2026-10-05 05:42:12'),
(5, 'hero_btn1_text', 'View Open Positions', 'string', 'hero', '2026-10-05 05:42:12'),
(6, 'hero_btn1_link', 'careers.php', 'string', 'hero', '2026-10-05 05:42:12'),
(7, 'hero_btn2_text', 'Learn More', 'string', 'hero', '2026-10-05 05:42:12'),
(8, 'hero_btn2_link', 'about.php', 'string', 'hero', '2026-10-05 05:42:12'),
(9, 'hero_bg_style', 'gradient', 'string', 'hero', '2026-10-05 05:42:12'),
(10, 'stats_title', 'Trusted By Growing Teams', 'string', 'stats', '2026-10-05 05:42:12'),
(11, 'why_title', 'Why Choose Work Portal', 'string', 'why', '2026-10-05 05:42:12'),
(12, 'why_subtitle', 'We provide the best environment for your career growth', 'string', 'why', '2026-10-05 05:42:12'),
(13, 'cta_title', 'Ready to Make a Difference?', 'string', 'cta', '2026-10-05 05:42:12'),
(14, 'cta_subtitle', 'Explore our open positions and find your perfect role.', 'string', 'cta', '2026-10-05 05:42:12'),
(15, 'cta_btn_text', 'Browse All Jobs', 'string', 'cta', '2026-10-05 05:42:12'),
(16, 'cta_btn_link', 'careers.php', 'string', 'cta', '2026-10-05 05:42:12'),
(17, 'show_featured_jobs', '1', 'string', 'sections', '2026-10-05 05:42:12'),
(18, 'show_benefits', '1', 'string', 'sections', '2026-10-05 05:42:12'),
(19, 'show_testimonials', '1', 'string', 'sections', '2026-10-05 05:42:12'),
(20, 'show_cta', '1', 'string', 'sections', '2026-10-05 05:42:12'),
(21, 'show_stats', '1', 'string', 'sections', '2026-10-05 05:42:12');

-- --------------------------------------------------------

--
-- Table structure for table `homepage_theme`
--

CREATE TABLE `homepage_theme` (
  `setting_key` varchar(60) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `homepage_theme`
--

INSERT INTO `homepage_theme` (`setting_key`, `setting_value`, `updated_at`) VALUES
('accent_color', '#8b5cf6', '2026-10-07 01:17:24'),
('base_font_size', '14', '2026-10-07 01:31:16'),
('body_font', 'Manrope', '2026-10-07 01:31:16'),
('border_radius', '35', '2026-10-07 01:31:16'),
('btn_radius', '14', '2026-10-07 01:17:24'),
('container_width', '1200', '2026-10-07 01:17:24'),
('enable_animations', '1', '2026-10-07 01:20:36'),
('enable_blobs', '1', '2026-10-07 01:17:24'),
('enable_grid', '1', '2026-10-07 01:17:24'),
('gradient_end', '#ec4899', '2026-10-07 01:17:24'),
('heading_font', 'Poppins', '2026-10-07 01:31:16'),
('hero_bg_from', '#6a9ed2', '2026-10-07 01:31:16'),
('hero_bg_solid', '#3e70a3', '2026-10-07 01:31:16'),
('hero_bg_style', 'gradient', '2026-10-07 01:17:24'),
('hero_bg_to', '#41357e', '2026-10-07 01:31:16'),
('hero_bg_via', '#be5b5b', '2026-10-07 01:31:16'),
('primary_color', '#ae3d64', '2026-10-07 01:31:16'),
('secondary_color', '#879ec0', '2026-10-07 01:31:16'),
('section_padding', '30', '2026-10-07 01:31:16'),
('success_color', '#10b981', '2026-10-07 01:17:24');

-- --------------------------------------------------------

--
-- Table structure for table `homepage_videos`
--

CREATE TABLE `homepage_videos` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `video_type` enum('youtube','vimeo','mp4','upload') DEFAULT 'youtube',
  `video_url` varchar(500) NOT NULL,
  `thumbnail_url` varchar(500) DEFAULT NULL,
  `duration` varchar(20) DEFAULT NULL,
  `badge` varchar(50) DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `homepage_videos`
--

INSERT INTO `homepage_videos` (`id`, `title`, `description`, `video_type`, `video_url`, `thumbnail_url`, `duration`, `badge`, `category`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Life at Work Portal — Our Culture', 'Take a peek into our vibrant workplace, meet our team, and discover what makes us different.', 'youtube', 'https://www.youtube.com/watch?v=4b5JbLtXc1k', '', '3:42', 'Culture', 'Culture', 10, 1, '2026-10-08 12:37:25', '2026-10-08 12:37:43'),
(2, 'Why I Love Working Here — Employee Stories', 'Real employees share their journey, growth, and what keeps them inspired every day.', 'youtube', 'https://www.youtube.com/watch?v=ZbZSe6N_BXs', '', '4:15', 'Testimonial', 'Testimonial', 20, 1, '2026-10-08 12:37:25', '2026-10-08 12:37:43'),
(3, 'Career Growth at Work Portal', 'From intern to leader — see how we invest in your professional development.', 'youtube', 'https://www.youtube.com/watch?v=K4TOrB7at0Y', '', '2:58', 'Growth', 'Growth', 30, 1, '2026-10-08 12:37:25', '2026-10-08 12:37:43'),
(4, 'A Day in the Life — Software Engineer', 'Follow our engineer through a typical workday, from morning standup to shipping features.', 'youtube', 'https://www.youtube.com/watch?v=a8CwpGARAsQ', '', '5:20', 'Featured', 'Engineering', 40, 1, '2026-10-08 12:37:25', '2026-10-08 12:37:43'),
(5, 'Our Benefits & Perks Explained', 'Health insurance, learning budget, flexible hours, and more — everything you get as part of the team.', 'youtube', 'https://www.youtube.com/watch?v=ScMzIvxBSi4', '', '3:05', 'Benefits', 'Benefits', 50, 1, '2026-10-08 12:37:25', '2026-10-08 12:37:43'),
(6, 'How We Hire — Our Interview Process', 'A transparent look at our hiring journey so you know exactly what to expect at every step.', 'youtube', 'https://www.youtube.com/watch?v=5qap5aO4i9A', '', '4:48', 'Hiring', 'Hiring', 60, 1, '2026-10-08 12:37:25', '2026-10-08 12:37:43');

-- --------------------------------------------------------

--
-- Table structure for table `id_cards`
--
-- Error reading structure for table work_portal.id_cards: #1932 - Table &#039;work_portal.id_cards&#039; doesn&#039;t exist in engine
-- Error reading data for table work_portal.id_cards: #1064 - You have an error in your SQL syntax; check the manual that corresponds to your MariaDB server version for the right syntax to use near &#039;FROM `work_portal`.`id_cards`&#039; at line 1

-- --------------------------------------------------------

--
-- Table structure for table `interviews`
--

CREATE TABLE `interviews` (
  `id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `round_number` int(11) DEFAULT 1,
  `round_type` enum('phone','video','in_person','technical','hr','final') DEFAULT 'video',
  `scheduled_at` datetime NOT NULL,
  `duration_minutes` int(11) DEFAULT 30,
  `interviewer_id` int(11) DEFAULT NULL,
  `location` varchar(300) DEFAULT NULL,
  `meeting_link` varchar(500) DEFAULT NULL,
  `status` enum('scheduled','completed','cancelled','rescheduled','no_show') DEFAULT 'scheduled',
  `feedback` text DEFAULT NULL,
  `rating` tinyint(4) DEFAULT 0,
  `result` enum('pending','pass','fail','hold') DEFAULT 'pending',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_alerts`
--

CREATE TABLE `job_alerts` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `name` varchar(150) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `job_type` varchar(50) DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `keywords` varchar(255) DEFAULT NULL,
  `frequency` enum('instant','daily','weekly') DEFAULT 'daily',
  `status` enum('active','unsubscribed','bounced') DEFAULT 'active',
  `verify_token` varchar(64) DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `last_sent_at` datetime DEFAULT NULL,
  `total_sent` int(11) DEFAULT 0,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `unsubscribed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `job_alerts`
--

INSERT INTO `job_alerts` (`id`, `email`, `name`, `department_id`, `job_type`, `location`, `keywords`, `frequency`, `status`, `verify_token`, `is_verified`, `last_sent_at`, `total_sent`, `ip_address`, `created_at`, `unsubscribed_at`) VALUES
(1, 'sahil@gmail.com', 'sahil', NULL, NULL, 'New Delho', 'D', 'weekly', 'active', 'ab3a387fc8a37992fbc35f06d20de9719b5ffaa80ba5e0a00b56adb3e282bf36', 1, NULL, 0, '::1', '2026-10-05 06:27:51', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `job_alert_logs`
--

CREATE TABLE `job_alert_logs` (
  `id` int(11) NOT NULL,
  `alert_id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_applications`
--

CREATE TABLE `job_applications` (
  `id` int(11) NOT NULL,
  `application_code` varchar(30) DEFAULT NULL,
  `job_id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mobile` varchar(20) NOT NULL,
  `alt_mobile` varchar(20) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `current_location` varchar(200) DEFAULT NULL,
  `current_company` varchar(200) DEFAULT NULL,
  `current_designation` varchar(200) DEFAULT NULL,
  `total_experience` decimal(4,1) DEFAULT 0.0,
  `current_ctc` decimal(12,2) DEFAULT 0.00,
  `expected_ctc` decimal(12,2) DEFAULT 0.00,
  `notice_period` varchar(50) DEFAULT NULL,
  `highest_qualification` varchar(200) DEFAULT NULL,
  `university` varchar(200) DEFAULT NULL,
  `passing_year` year(4) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `cover_letter` text DEFAULT NULL,
  `linkedin_url` varchar(500) DEFAULT NULL,
  `portfolio_url` varchar(500) DEFAULT NULL,
  `resume_file` varchar(500) DEFAULT NULL,
  `photo_file` varchar(500) DEFAULT NULL,
  `status` enum('new','screening','shortlisted','interview','selected','rejected','hold','withdrawn') DEFAULT 'new',
  `rating` tinyint(4) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `source` varchar(100) DEFAULT 'website',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `job_applications`
--

INSERT INTO `job_applications` (`id`, `application_code`, `job_id`, `full_name`, `email`, `mobile`, `alt_mobile`, `date_of_birth`, `gender`, `current_location`, `current_company`, `current_designation`, `total_experience`, `current_ctc`, `expected_ctc`, `notice_period`, `highest_qualification`, `university`, `passing_year`, `skills`, `cover_letter`, `linkedin_url`, `portfolio_url`, `resume_file`, `photo_file`, `status`, `rating`, `notes`, `source`, `ip_address`, `user_agent`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(1, 'APP-000001', 3, 'sahil', 'sahil@gmail.com', '9856234256', NULL, '2000-10-01', 'male', 'new delho', NULL, NULL, 0.0, 0.00, 0.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'resume_1791193475_93059160f975.pdf', NULL, 'selected', 0, NULL, 'website', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', 1, '2026-10-05 15:16:46', '2026-10-05 09:44:35', '2026-10-05 09:46:46');

-- --------------------------------------------------------

--
-- Table structure for table `job_openings`
--

CREATE TABLE `job_openings` (
  `id` int(11) NOT NULL,
  `job_code` varchar(20) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `job_type` enum('full_time','part_time','contract','internship','remote') DEFAULT 'full_time',
  `experience_min` int(11) DEFAULT 0,
  `experience_max` int(11) DEFAULT 10,
  `salary_min` decimal(12,2) DEFAULT 0.00,
  `salary_max` decimal(12,2) DEFAULT 0.00,
  `salary_period` enum('monthly','yearly','negotiable') DEFAULT 'yearly',
  `openings` int(11) DEFAULT 1,
  `description` longtext DEFAULT NULL,
  `responsibilities` longtext DEFAULT NULL,
  `requirements` longtext DEFAULT NULL,
  `benefits` longtext DEFAULT NULL,
  `skills` varchar(1000) DEFAULT NULL,
  `education` varchar(255) DEFAULT NULL,
  `posted_by` int(11) DEFAULT NULL,
  `posted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deadline` date DEFAULT NULL,
  `status` enum('draft','open','closed','on_hold') DEFAULT 'draft',
  `is_featured` tinyint(1) DEFAULT 0,
  `views` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `application_deadline` date DEFAULT NULL,
  `views_count` int(11) DEFAULT 0,
  `applications_count` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `job_openings`
--

INSERT INTO `job_openings` (`id`, `job_code`, `title`, `slug`, `department_id`, `location`, `job_type`, `experience_min`, `experience_max`, `salary_min`, `salary_max`, `salary_period`, `openings`, `description`, `responsibilities`, `requirements`, `benefits`, `skills`, `education`, `posted_by`, `posted_at`, `deadline`, `status`, `is_featured`, `views`, `created_at`, `updated_at`, `deleted_at`, `application_deadline`, `views_count`, `applications_count`) VALUES
(1, 'JOB-0001', 'Senior PHP Developer', 'senior-php-developer', 10, 'Mumbai, India', 'full_time', 3, 6, 800000.00, 1500000.00, 'yearly', 2, 'We are looking for an experienced PHP Developer to join our engineering team...', '• Design and develop scalable web applications<br>• Mentor junior developers<br>• Code reviews and architecture decisions', '• 3+ years PHP experience<br>• Strong MySQL knowledge<br>• Experience with Laravel/CodeIgniter<br>• REST API development', NULL, 'PHP, MySQL, Laravel, JavaScript, REST API, Git', 'B.Tech / MCA / BCA', 1, '2026-10-05 05:09:39', NULL, 'closed', 1, 2, '2026-10-05 05:09:39', '2026-10-06 20:43:22', NULL, NULL, 0, 0),
(2, 'JOB-0002', 'UI/UX Designer', 'ui-ux-designer', 10, 'Remote', 'remote', 2, 5, 600000.00, 1200000.00, 'yearly', 1, 'Join our design team to create beautiful and intuitive user experiences...', '• Design user interfaces for web and mobile<br>• Create wireframes, prototypes<br>• Conduct user research', '• 2+ years UI/UX experience<br>• Proficiency in Figma, Adobe XD<br>• Portfolio of design work', NULL, 'Figma, Adobe XD, Photoshop, HTML/CSS, Prototyping', 'Any Design Degree', 1, '2026-10-05 05:09:39', NULL, 'closed', 1, 2, '2026-10-05 05:09:39', '2026-10-06 20:43:24', NULL, NULL, 0, 0),
(3, 'JOB-0003', 'Marketing Executive', 'marketing-executive', 8, 'Delhi, India', 'full_time', 1, 3, 300000.00, 500000.00, 'yearly', 3, 'Looking for energetic marketing professionals to drive our growth...', '• Execute marketing campaigns<br>• Social media management<br>• Content creation', '• 1+ year marketing experience<br>• Strong communication skills<br>• Knowledge of digital marketing', NULL, 'Digital Marketing, SEO, Social Media, Content Writing', 'BBA / MBA Marketing', 1, '2026-10-05 05:09:39', NULL, 'closed', 0, 1, '2026-10-05 05:09:39', '2026-10-06 20:43:26', NULL, NULL, 0, 0),
(4, 'JOB-0004', 'HR Executive', 'hr-executive', 2, 'Bangalore, India', 'full_time', 1, 3, 250000.00, 450000.00, 'yearly', 1, 'Join our HR team to manage recruitment and employee relations...', '• End-to-end recruitment<br>• Employee onboarding<br>• HR operations', '• 1+ year HR experience<br>• Knowledge of labor laws<br>• Excellent interpersonal skills', NULL, 'Recruitment, MS Office, HRMS, Communication', 'MBA HR / PGDM', 1, '2026-10-05 05:09:39', NULL, 'closed', 0, 1, '2026-10-05 05:09:39', '2026-10-06 20:43:27', NULL, NULL, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `knowledge_base`
--

CREATE TABLE `knowledge_base` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `tags` varchar(500) DEFAULT NULL,
  `attachment` varchar(500) DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `is_published` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_featured` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `knowledge_base`
--

INSERT INTO `knowledge_base` (`id`, `title`, `slug`, `content`, `category`, `tags`, `attachment`, `views`, `is_published`, `created_by`, `created_at`, `updated_at`, `is_featured`) VALUES
(1, 'Company Leave Policy', 'company-leave-policy', '<p>Leave policy details...</p>', 'HR Policies', NULL, NULL, 1, 1, 1, '2026-10-04 16:00:51', '2026-10-06 11:43:03', 1),
(2, 'How to Request Leave', 'how-to-request-leave', '<p>Step by step guide...</p>', 'How To', NULL, NULL, 0, 1, 1, '2026-10-04 16:00:51', '2026-10-04 16:00:51', 0),
(3, 'Working Hours Guidelines', 'working-hours', '<p>Office timing and flexibility...</p>', 'HR Policies', NULL, NULL, 1, 1, 1, '2026-10-04 16:00:51', '2026-10-04 17:03:07', 0);

-- --------------------------------------------------------

--
-- Table structure for table `leave_balance`
--

CREATE TABLE `leave_balance` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `leave_type_id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `allocated` decimal(4,1) DEFAULT 0.0,
  `used` decimal(4,1) DEFAULT 0.0,
  `balance` decimal(4,1) DEFAULT 0.0,
  `pending` int(11) NOT NULL,
  `carry_forward` decimal(4,1) DEFAULT 0.0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leave_balance`
--

INSERT INTO `leave_balance` (`id`, `user_id`, `leave_type_id`, `year`, `allocated`, `used`, `balance`, `pending`, `carry_forward`) VALUES
(1, 1, 1, 2026, 12.0, 0.0, 12.0, 0, 0.0),
(2, 1, 2, 2026, 10.0, 1.0, 10.0, 0, 0.0),
(3, 1, 3, 2026, 15.0, 0.0, 15.0, 0, 0.0),
(4, 1, 4, 2026, 180.0, 0.0, 180.0, 0, 0.0),
(5, 1, 5, 2026, 0.0, 0.0, 0.0, 0, 0.0),
(6, 1, 6, 2026, 5.0, 0.0, 5.0, 0, 0.0),
(7, 1, 7, 2026, 5.0, 0.0, 5.0, 0, 0.0),
(8, 1, 8, 2026, 30.0, 0.0, 30.0, 0, 0.0),
(9, 2, 1, 2026, 12.0, 0.0, 12.0, 0, 0.0),
(10, 2, 2, 2026, 10.0, 0.0, 10.0, 0, 0.0),
(11, 2, 3, 2026, 15.0, 0.0, 15.0, 0, 0.0),
(12, 2, 4, 2026, 180.0, 0.0, 180.0, 0, 0.0),
(13, 2, 5, 2026, 0.0, 0.0, 0.0, 0, 0.0),
(14, 2, 6, 2026, 5.0, 0.0, 5.0, 0, 0.0),
(15, 2, 7, 2026, 5.0, 0.0, 5.0, 0, 0.0),
(16, 2, 8, 2026, 30.0, 0.0, 30.0, 0, 0.0),
(17, 3, 1, 2026, 12.0, 0.0, 12.0, 0, 0.0),
(18, 3, 2, 2026, 10.0, 0.0, 10.0, 0, 0.0),
(19, 3, 3, 2026, 15.0, 0.0, 15.0, 0, 0.0),
(20, 3, 4, 2026, 180.0, 0.0, 180.0, 0, 0.0),
(21, 3, 5, 2026, 0.0, 0.0, 0.0, 0, 0.0),
(22, 3, 6, 2026, 5.0, 0.0, 5.0, 0, 0.0),
(23, 3, 7, 2026, 5.0, 0.0, 5.0, 0, 0.0),
(24, 3, 8, 2026, 30.0, 0.0, 30.0, 0, 0.0),
(25, 4, 1, 2026, 12.0, 0.0, 12.0, 0, 0.0),
(26, 4, 2, 2026, 10.0, 0.0, 10.0, 0, 0.0),
(27, 4, 3, 2026, 15.0, 0.0, 15.0, 0, 0.0),
(28, 4, 4, 2026, 180.0, 0.0, 180.0, 0, 0.0),
(29, 4, 5, 2026, 0.0, 0.0, 0.0, 0, 0.0),
(30, 4, 6, 2026, 5.0, 0.0, 5.0, 0, 0.0),
(31, 4, 7, 2026, 5.0, 0.0, 5.0, 0, 0.0),
(32, 4, 8, 2026, 30.0, 0.0, 30.0, 0, 0.0),
(64, 5, 1, 2026, 12.0, 0.0, 12.0, 0, 0.0),
(65, 5, 2, 2026, 10.0, 0.0, 10.0, 0, 0.0),
(66, 5, 3, 2026, 15.0, 0.0, 15.0, 0, 0.0),
(67, 5, 4, 2026, 180.0, 0.0, 180.0, 0, 0.0),
(68, 5, 5, 2026, 0.0, 0.0, 0.0, 0, 0.0),
(69, 5, 6, 2026, 5.0, 0.0, 5.0, 0, 0.0),
(70, 5, 7, 2026, 5.0, 0.0, 5.0, 0, 0.0),
(71, 5, 8, 2026, 30.0, 0.0, 30.0, 0, 0.0);

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

CREATE TABLE `leave_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `leave_type_id` int(11) NOT NULL,
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `total_days` decimal(4,1) NOT NULL,
  `reason` text NOT NULL,
  `attachment` varchar(500) DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_half_day` tinyint(1) DEFAULT 0,
  `half_day_period` enum('morning','afternoon') DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leave_requests`
--

INSERT INTO `leave_requests` (`id`, `user_id`, `leave_type_id`, `from_date`, `to_date`, `total_days`, `reason`, `attachment`, `status`, `approved_by`, `approved_at`, `rejection_reason`, `created_at`, `applied_at`, `is_half_day`, `half_day_period`, `updated_at`) VALUES
(1, 1, 2, '2026-10-06', '2026-10-06', 1.0, 'frgbhn', NULL, 'approved', 1, '2026-10-06 23:45:56', NULL, '2026-10-06 13:29:15', '2026-10-06 13:29:15', 0, NULL, '2026-10-06 18:15:56');

-- --------------------------------------------------------

--
-- Table structure for table `leave_types`
--

CREATE TABLE `leave_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `days_per_year` int(11) DEFAULT 12,
  `is_paid` tinyint(1) DEFAULT 1,
  `requires_approval` tinyint(1) DEFAULT 1,
  `carry_forward` tinyint(1) DEFAULT 0,
  `color` varchar(20) DEFAULT '#3b82f6',
  `is_active` tinyint(1) DEFAULT 1,
  `max_consecutive` int(11) NOT NULL,
  `max_carry_forward` int(11) DEFAULT 0,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leave_types`
--

INSERT INTO `leave_types` (`id`, `name`, `code`, `days_per_year`, `is_paid`, `requires_approval`, `carry_forward`, `color`, `is_active`, `max_consecutive`, `max_carry_forward`, `description`) VALUES
(1, 'Casual Leave', 'CL', 12, 1, 1, 0, '#3b82f6', 1, 0, 0, NULL),
(2, 'Sick Leave', 'SL', 10, 1, 1, 0, '#3b82f6', 1, 0, 0, NULL),
(3, 'Earned Leave', 'EL', 15, 1, 1, 0, '#3b82f6', 1, 0, 0, NULL),
(4, 'Maternity Leave', 'ML', 180, 1, 1, 0, '#3b82f6', 1, 0, 0, NULL),
(5, 'Loss of Pay', 'LOP', 0, 1, 1, 0, '#3b82f6', 1, 0, 0, NULL),
(6, 'Paternity Leave', 'PL', 5, 1, 1, 0, '#8b5cf6', 1, 5, 0, NULL),
(7, 'Comp Off', 'CO', 5, 1, 1, 0, '#f59e0b', 1, 3, 0, NULL),
(8, 'Work From Home', 'WFH', 30, 1, 0, 0, '#14b8a6', 1, 30, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `login_logs`
--

CREATE TABLE `login_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `status` varchar(30) DEFAULT 'success',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `device` varchar(100) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_logs`
--

INSERT INTO `login_logs` (`id`, `user_id`, `email`, `status`, `ip_address`, `user_agent`, `device`, `location`, `created_at`) VALUES
(1, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-04 14:58:36'),
(2, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-04 15:00:54'),
(3, 1, 'sahilthakur4114@gmail.com', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-04 15:05:25'),
(4, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-04 15:12:52'),
(5, 1, 'sahilthakur4114@gmail.com', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-04 15:14:30'),
(6, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-04 15:15:07'),
(7, 1, 'sahilthakur4114@gmail.com', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-04 15:20:28'),
(8, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-04 15:24:20'),
(9, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-04 15:24:46'),
(10, 5, 'kbdsahil9@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-04 17:27:49'),
(11, 5, 'kbdsahil9@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-04 17:28:11'),
(12, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-04 17:34:33'),
(13, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-04 17:35:43'),
(14, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-05 05:05:51'),
(15, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-05 05:06:16'),
(16, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-05 07:20:57'),
(17, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-05 07:21:26'),
(18, NULL, 'kbdsahil9@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-05 07:26:57'),
(19, NULL, 'kbdsahil9@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-05 07:27:17'),
(20, 8, 'kbdsahil9@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-05 08:05:35'),
(21, 8, 'kbdsahil9@gmail.com', 'failed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-05 08:06:21'),
(22, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-05 09:45:22'),
(23, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-05 09:45:42'),
(24, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-06 11:41:48'),
(25, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-06 11:42:00'),
(26, 1, 'sahilthakur4114@gmail.com', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-06 11:56:59'),
(27, 1, 'sahilthakur4114@gmail.com', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-06 12:04:56'),
(28, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-06 12:05:30'),
(29, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-06 12:06:04'),
(30, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-06 17:23:42'),
(31, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-06 17:24:00'),
(32, 8, 'kbdsahil9@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-06 18:19:21'),
(33, 8, 'kbdsahil9@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-06 18:19:44'),
(34, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-06 19:24:37'),
(35, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-06 19:25:08'),
(36, 8, 'kbdsahil9@gmail.com', 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-06 19:43:31'),
(37, 8, 'kbdsahil9@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-06 19:43:49'),
(38, 8, 'kbdsahil9@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-06 19:44:23'),
(39, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-07 05:18:05'),
(40, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-07 05:18:59'),
(41, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-07 14:35:40'),
(42, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-07 14:35:54'),
(43, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-07 17:17:26'),
(44, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-07 17:17:53'),
(45, 1, 'sahilthakur4114@gmail.com', 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-07 19:02:05'),
(46, 8, 'kbdsahil9@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-07 19:02:39'),
(47, 8, 'kbdsahil9@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-07 19:03:16'),
(48, 8, 'kbdsahil9@gmail.com', 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-07 19:09:06'),
(49, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-07 19:14:08'),
(50, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-07 19:16:49'),
(51, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-08 05:35:04'),
(52, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-08 05:35:15'),
(53, 8, 'kbdsahil9@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-08 05:38:04'),
(54, 8, 'kbdsahil9@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-08 05:38:19'),
(55, 8, 'kbdsahil9@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-08 07:12:48'),
(56, 8, 'kbdsahil9@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', NULL, NULL, '2026-10-08 07:14:08'),
(57, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-08 08:15:06'),
(58, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-08 08:15:38'),
(59, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-08 17:38:17'),
(60, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-08 17:38:28'),
(61, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-09 13:54:05'),
(62, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-09 13:54:21'),
(63, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-12 07:03:28'),
(64, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-12 07:03:43'),
(65, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-12 09:34:06'),
(66, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-12 09:34:33'),
(67, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-12 11:35:54'),
(68, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-12 11:36:21'),
(69, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-13 10:01:40'),
(70, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', NULL, NULL, '2026-10-13 10:01:57'),
(71, 1, 'sahilthakur4114@gmail.com', 'password_reset', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', NULL, NULL, '2026-10-23 06:09:28'),
(72, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', NULL, NULL, '2026-10-23 06:09:52'),
(73, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', NULL, NULL, '2026-10-23 06:10:01'),
(74, 1, 'sahilthakur4114@gmail.com', 'failed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', NULL, NULL, '2026-10-23 15:24:53'),
(75, 1, 'sahilthakur4114@gmail.com', 'password_reset', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', NULL, NULL, '2026-10-23 15:25:35'),
(76, 1, 'sahilthakur4114@gmail.com', 'otp_required', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', NULL, NULL, '2026-10-23 15:25:59'),
(77, 1, 'sahilthakur4114@gmail.com', 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', NULL, NULL, '2026-10-23 15:26:10');

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_subscribers`
--

CREATE TABLE `newsletter_subscribers` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `name` varchar(150) DEFAULT NULL,
  `status` enum('active','unsubscribed','bounced') DEFAULT 'active',
  `source` varchar(50) DEFAULT 'website',
  `ip_address` varchar(45) DEFAULT NULL,
  `subscribed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `unsubscribed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text DEFAULT NULL,
  `type` varchar(50) DEFAULT 'info',
  `category` varchar(50) DEFAULT 'system',
  `action_url` varchar(500) DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `category`, `action_url`, `reference_type`, `reference_id`, `is_read`, `read_at`, `created_at`) VALUES
(1, 4, 'New Message', 'hi', 'info', 'chat', '/work-portal/admin/chat.php?room=1', NULL, 1, 0, NULL, '2026-10-04 16:05:26'),
(2, 1, 'New Job Application', 'sahil applied for Marketing Executive', 'info', 'application', '/work-portal/admin/applications.php', NULL, NULL, 1, '2026-10-08 00:48:47', '2026-10-05 09:44:36'),
(3, 2, 'New Announcement', 'abc', 'info', 'announcement', '/work-portal/admin/announcements.php', NULL, NULL, 0, NULL, '2026-10-06 11:42:49'),
(4, 3, 'New Announcement', 'abc', 'info', 'announcement', '/work-portal/admin/announcements.php', NULL, NULL, 0, NULL, '2026-10-06 11:42:49'),
(5, 4, 'New Announcement', 'abc', 'info', 'announcement', '/work-portal/admin/announcements.php', NULL, NULL, 0, NULL, '2026-10-06 11:42:49'),
(6, 5, 'New Announcement', 'abc', 'info', 'announcement', '/work-portal/admin/announcements.php', NULL, NULL, 0, NULL, '2026-10-06 11:42:49'),
(7, 6, 'New Announcement', 'abc', 'info', 'announcement', '/work-portal/admin/announcements.php', NULL, NULL, 0, NULL, '2026-10-06 11:42:49'),
(8, 8, 'New Announcement', 'abc', 'info', 'announcement', '/work-portal/admin/announcements.php', NULL, NULL, 1, '2026-10-08 00:34:08', '2026-10-06 11:42:49'),
(9, 1, 'Leave approved', 'Your leave request from 06 Oct to 06 Oct 2026 was approved.', 'info', 'leave', '/work-portal/admin/leave.php', NULL, NULL, 1, '2026-10-08 00:48:47', '2026-10-06 18:15:56'),
(10, 5, 'Onboarding Started', 'Your onboarding checklist is ready. Complete it to get started!', 'info', 'onboarding', '/work-portal/public/employee/onboarding.php', NULL, NULL, 0, NULL, '2026-10-07 14:42:23'),
(11, 8, 'Onboarding Started', 'Your onboarding checklist is ready. Complete it to get started!', 'info', 'onboarding', '/work-portal/public/employee/onboarding.php', NULL, NULL, 1, '2026-10-08 00:34:08', '2026-10-07 14:43:02'),
(12, 8, 'Onboarding Started', 'Your onboarding checklist is ready. Complete it to get started!', 'info', 'onboarding', '/work-portal/public/employee/onboarding.php', NULL, NULL, 1, '2026-10-08 00:34:08', '2026-10-07 14:55:09'),
(13, 1, '📝 New Regularization Request', 'sk requested correction for 01 Oct 2026', 'info', 'attendance', '/work-portal/admin/regularization-requests.php', NULL, NULL, 1, '2026-10-08 00:48:47', '2026-10-07 17:51:49'),
(14, 8, '✅ Regularization Approved', 'Your request for 01 Oct 2026 has been approved.', 'success', 'attendance', '/work-portal/public/employee/regularization-request.php', NULL, NULL, 1, '2026-10-08 00:34:08', '2026-10-07 17:52:08'),
(15, 1, '📝 New Regularization Request', 'sk requested correction for 01 Oct 2026', 'info', 'attendance', '/work-portal/admin/regularization-requests.php', NULL, NULL, 1, '2026-10-08 00:48:47', '2026-10-07 17:52:21');

-- --------------------------------------------------------

--
-- Table structure for table `notification_settings`
--

CREATE TABLE `notification_settings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `event_type` varchar(50) NOT NULL,
  `in_app` tinyint(1) DEFAULT 1,
  `email` tinyint(1) DEFAULT 1,
  `sms` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `offer_activity`
--

CREATE TABLE `offer_activity` (
  `id` int(11) NOT NULL,
  `offer_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `details` text DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `offer_activity`
--

INSERT INTO `offer_activity` (`id`, `offer_id`, `action`, `details`, `user_id`, `created_at`) VALUES
(1, 1, 'email_sent', 'Sent to: sahilthakur4114@gmail.com (with PDF)', 1, '2026-10-13 15:57:11'),
(2, 1, 'status_change', 'Status → sent', 1, '2026-10-13 15:58:21'),
(3, 1, 'status_change', 'Status → sent', 1, '2026-10-13 15:58:27'),
(4, 1, 'status_change', 'Status → sent', 1, '2026-10-13 15:58:27');

-- --------------------------------------------------------

--
-- Table structure for table `offer_letters`
--

CREATE TABLE `offer_letters` (
  `id` int(11) NOT NULL,
  `offer_number` varchar(30) DEFAULT NULL,
  `template_id` int(11) DEFAULT NULL,
  `candidate_name` varchar(150) NOT NULL,
  `candidate_email` varchar(255) NOT NULL,
  `candidate_mobile` varchar(20) DEFAULT NULL,
  `candidate_address` text DEFAULT NULL,
  `designation` varchar(150) NOT NULL,
  `department` varchar(150) DEFAULT NULL,
  `joining_date` date DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `reporting_to` varchar(150) DEFAULT NULL,
  `ctc` decimal(12,2) DEFAULT 0.00,
  `gross_salary` decimal(12,2) DEFAULT 0.00,
  `probation_period` varchar(50) DEFAULT '3 months',
  `notice_period` varchar(50) DEFAULT '30 days',
  `additional_terms` text DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `body` longtext DEFAULT NULL,
  `status` enum('draft','sent','accepted','declined','expired') DEFAULT 'draft',
  `valid_until` date DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `responded_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `viewed_at` datetime DEFAULT NULL,
  `accepted_at` datetime DEFAULT NULL,
  `sent_to_email` varchar(255) DEFAULT NULL,
  `sent_count` int(11) DEFAULT 0,
  `last_sent_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `public_token` varchar(64) DEFAULT NULL,
  `accepted_name` varchar(150) DEFAULT NULL,
  `accepted_signature` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `offer_letters`
--

INSERT INTO `offer_letters` (`id`, `offer_number`, `template_id`, `candidate_name`, `candidate_email`, `candidate_mobile`, `candidate_address`, `designation`, `department`, `joining_date`, `location`, `reporting_to`, `ctc`, `gross_salary`, `probation_period`, `notice_period`, `additional_terms`, `subject`, `body`, `status`, `valid_until`, `sent_at`, `responded_at`, `created_by`, `created_at`, `viewed_at`, `accepted_at`, `sent_to_email`, `sent_count`, `last_sent_at`, `notes`, `public_token`, `accepted_name`, `accepted_signature`) VALUES
(1, 'OFR-00001', 1, 'Sahil', 'sahilthakur4114@gmail.com', '987410662', 'New Delhi', 'Abc', 'HR', '2026-10-28', 'Delhi', 'Satvir Sir', 600000.00, 54000.00, '3 months', '30 days', NULL, 'Offer of Employment - Abc at Work Management Portal', '<p>Dear <strong>Sahil</strong>,</p>\r\n<p>We are delighted to offer you the position of <strong>Abc</strong> at <strong>Work Management Portal</strong>. Based on your qualifications, skills, and experience, we believe you will be a valuable addition to our team.</p>\r\n<p><strong>Position Details:</strong></p>\r\n<ul>\r\n<li><strong>Position:</strong> Abc</li>\r\n<li><strong>Department:</strong> HR</li>\r\n<li><strong>Date of Joining:</strong> 28 Oct 2026</li>\r\n<li><strong>Work Location:</strong> Delhi</li>\r\n<li><strong>Reporting To:</strong> Satvir Sir</li>\r\n<li><strong>Annual CTC:</strong> ₹600,000</li>\r\n<li><strong>Monthly Gross:</strong> ₹54,000</li>\r\n</ul>\r\n<p><strong>Terms & Conditions:</strong></p>\r\n<ol>\r\n<li>This offer is contingent upon successful completion of background verification.</li>\r\n<li>You will be on probation for a period of 3 months from the date of joining.</li>\r\n<li>Either party may terminate the employment with 30 days written notice.</li>\r\n<li>You will be required to maintain confidentiality of all company information.</li>\r\n</ol>\r\n<p>Please confirm your acceptance by signing and returning a copy of this letter.</p>\r\n<p>We look forward to welcoming you to our team.</p>\r\n<p>Warm Regards,<br>\r\n<strong>Sahil Thakur</strong><br>\r\nHR Department<br>\r\nWork Management Portal</p>', 'sent', '2026-10-29', '2026-10-13 15:41:55', NULL, 1, '2026-10-13 10:11:19', '2026-10-13 15:56:42', NULL, 'sahilthakur4114@gmail.com', 1, '2026-10-13 15:57:11', NULL, '13817ac9de59e80cfe98990baf8387fc', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `offer_templates`
--

CREATE TABLE `offer_templates` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('fresher','experienced','intern','contract') DEFAULT 'experienced',
  `subject` varchar(255) NOT NULL,
  `body` longtext NOT NULL,
  `footer_notes` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `is_default` tinyint(1) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `description` varchar(255) DEFAULT NULL,
  `usage_count` int(11) DEFAULT 0,
  `last_used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `offer_templates`
--

INSERT INTO `offer_templates` (`id`, `name`, `type`, `subject`, `body`, `footer_notes`, `is_active`, `is_default`, `created_by`, `created_at`, `updated_at`, `description`, `usage_count`, `last_used_at`) VALUES
(1, 'Standard Experienced Offer', 'experienced', 'Offer of Employment - {{designation}} at {{company_name}}', '<p>Dear <strong>{{candidate_name}}</strong>,</p>\r\n<p>We are delighted to offer you the position of <strong>{{designation}}</strong> at <strong>{{company_name}}</strong>. Based on your qualifications, skills, and experience, we believe you will be a valuable addition to our team.</p>\r\n<p><strong>Position Details:</strong></p>\r\n<ul>\r\n<li><strong>Position:</strong> {{designation}}</li>\r\n<li><strong>Department:</strong> {{department}}</li>\r\n<li><strong>Date of Joining:</strong> {{joining_date}}</li>\r\n<li><strong>Work Location:</strong> {{location}}</li>\r\n<li><strong>Reporting To:</strong> {{reporting_to}}</li>\r\n<li><strong>Annual CTC:</strong> ₹{{ctc}}</li>\r\n<li><strong>Monthly Gross:</strong> ₹{{gross_salary}}</li>\r\n</ul>\r\n<p><strong>Terms & Conditions:</strong></p>\r\n<ol>\r\n<li>This offer is contingent upon successful completion of background verification.</li>\r\n<li>You will be on probation for a period of {{probation_period}} from the date of joining.</li>\r\n<li>Either party may terminate the employment with {{notice_period}} written notice.</li>\r\n<li>You will be required to maintain confidentiality of all company information.</li>\r\n</ol>\r\n<p>Please confirm your acceptance by signing and returning a copy of this letter.</p>\r\n<p>We look forward to welcoming you to our team.</p>\r\n<p>Warm Regards,<br>\r\n<strong>{{sender_name}}</strong><br>\r\n{{sender_designation}}<br>\r\n{{company_name}}</p>', '', 1, 1, NULL, '2026-10-05 10:35:19', '2026-10-05 10:37:01', NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `onboarding_templates`
--

CREATE TABLE `onboarding_templates` (
  `id` int(11) NOT NULL,
  `name` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `role_type` varchar(50) DEFAULT NULL,
  `icon` varchar(60) DEFAULT 'bi-clipboard-check',
  `color` varchar(20) DEFAULT '#2563EB',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `onboarding_templates`
--

INSERT INTO `onboarding_templates` (`id`, `name`, `description`, `department_id`, `role_type`, `icon`, `color`, `is_active`, `created_at`) VALUES
(1, 'Standard Employee Onboarding', 'Default checklist for all new hires — documents, IT setup, orientation, training', NULL, NULL, 'bi-clipboard-check-fill', '#2563EB', 1, '2026-10-07 20:06:53');

-- --------------------------------------------------------

--
-- Table structure for table `onboarding_template_tasks`
--

CREATE TABLE `onboarding_template_tasks` (
  `id` int(11) NOT NULL,
  `template_id` int(11) DEFAULT NULL,
  `title` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(80) DEFAULT NULL,
  `icon` varchar(60) DEFAULT NULL,
  `assigned_to_role` varchar(50) DEFAULT NULL,
  `days_after_join` int(11) DEFAULT 0,
  `is_required` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `onboarding_template_tasks`
--

INSERT INTO `onboarding_template_tasks` (`id`, `template_id`, `title`, `description`, `category`, `icon`, `assigned_to_role`, `days_after_join`, `is_required`, `sort_order`) VALUES
(1, 1, 'Welcome Email Sent', 'Send welcome email with employee handbook', 'hr', 'bi-check2-circle', 'employee', 0, 1, 1),
(2, 1, 'Submit ID Proof', 'Upload Aadhaar/PAN/Passport copy', 'documents', 'bi-person-vcard-fill', 'employee', 0, 1, 2),
(3, 1, 'Submit Education Docs', 'Upload degree certificates', 'documents', 'bi-mortarboard-fill', 'employee', 0, 1, 3),
(4, 1, 'Submit Bank Details', 'Provide bank account + IFSC for salary', 'documents', 'bi-bank', 'employee', 1, 1, 4),
(5, 1, 'Sign Offer Letter', 'Digitally sign the offer letter', 'hr', 'bi-file-earmark-text-fill', 'employee', 0, 1, 5),
(6, 1, 'Laptop Allocation', 'Assign laptop with required software', 'it_setup', 'bi-laptop-fill', 'it', 1, 1, 6),
(7, 1, 'Email Account Setup', 'Create official email + add to groups', 'it_setup', 'bi-envelope-at-fill', 'it', 1, 1, 7),
(8, 1, 'System Access', 'Provide access to internal tools (Slack, Jira, etc.)', 'it_setup', 'bi-key-fill', 'it', 2, 1, 8),
(9, 1, 'ID Card Issuance', 'Generate and issue employee ID card', 'hr', 'bi-person-badge-fill', 'hr', 2, 1, 9),
(10, 1, 'Seat Allocation', 'Assign workstation/desk', 'orientation', 'bi-grid-3x3-gap-fill', 'admin', 1, 1, 10),
(11, 1, 'Team Introduction', 'Introduce to team members', 'orientation', 'bi-people-fill', 'manager', 1, 1, 11),
(12, 1, 'Office Tour', 'Tour of office & facilities', 'orientation', 'bi-building', 'manager', 2, 0, 12),
(13, 1, 'HR Policy Briefing', 'Session on company policies', 'training', 'bi-book-fill', 'hr', 3, 1, 13),
(14, 1, 'Attend Orientation', 'Company culture & values session', 'training', 'bi-mortarboard-fill', 'hr', 3, 1, 14),
(15, 1, 'Complete Security Training', 'Data & privacy awareness', 'training', 'bi-shield-check', 'employee', 5, 1, 15),
(16, 1, '30-Day Check-in', 'First month feedback discussion', 'training', 'bi-chat-dots-fill', 'hr', 30, 1, 16);

-- --------------------------------------------------------

--
-- Table structure for table `otp_tokens`
--

CREATE TABLE `otp_tokens` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `otp_tokens`
--

INSERT INTO `otp_tokens` (`id`, `email`, `otp_code`, `expires_at`, `is_used`, `created_at`) VALUES
(22, 'kbdsahil9@gmail.com', '347894', '2026-10-08 12:52:42', 1, '2026-10-08 07:12:43'),
(31, 'sahilthakur4114@gmail.com', '799988', '2026-10-23 21:05:55', 1, '2026-10-23 15:25:55');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `email`, `token`, `expires_at`, `is_used`, `ip_address`, `user_agent`, `created_at`, `used_at`) VALUES
(3, 8, 'kbdsahil9@gmail.com', 'acb5f0cc5dcdcc8270303a7615f01d63cd7f87c97f0c513c4a26024d708aacb2', '2026-10-07 17:38:29', 0, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 14:38:29', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `payroll_runs`
--

CREATE TABLE `payroll_runs` (
  `id` int(11) NOT NULL,
  `run_code` varchar(30) DEFAULT NULL,
  `month` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `payment_date` date DEFAULT NULL,
  `total_employees` int(11) DEFAULT 0,
  `total_gross` decimal(14,2) DEFAULT 0.00,
  `total_deductions` decimal(14,2) DEFAULT 0.00,
  `total_net` decimal(14,2) DEFAULT 0.00,
  `status` enum('draft','processing','processed','paid','cancelled') DEFAULT 'draft',
  `processed_by` int(11) DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll_runs`
--

INSERT INTO `payroll_runs` (`id`, `run_code`, `month`, `year`, `period_start`, `period_end`, `payment_date`, `total_employees`, `total_gross`, `total_deductions`, `total_net`, `status`, `processed_by`, `processed_at`, `notes`, `created_by`, `created_at`) VALUES
(1, 'PR-202610-1791287051', 10, 2026, '2026-10-01', '2026-10-31', '2026-10-31', 2, 230700.00, 20130.26, 210569.74, 'paid', 1, '2026-10-06 17:14:11', NULL, 1, '2026-10-06 11:44:11');

-- --------------------------------------------------------

--
-- Table structure for table `payslips`
--

CREATE TABLE `payslips` (
  `id` int(11) NOT NULL,
  `payslip_number` varchar(30) DEFAULT NULL,
  `payroll_run_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `month` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `payment_date` date DEFAULT NULL,
  `working_days` int(11) DEFAULT 0,
  `present_days` decimal(5,1) DEFAULT 0.0,
  `paid_leave_days` decimal(5,1) DEFAULT 0.0,
  `lop_days` decimal(5,1) DEFAULT 0.0,
  `basic` decimal(12,2) DEFAULT 0.00,
  `gross_earnings` decimal(12,2) DEFAULT 0.00,
  `total_deductions` decimal(12,2) DEFAULT 0.00,
  `net_pay` decimal(12,2) DEFAULT 0.00,
  `in_words` varchar(255) DEFAULT NULL,
  `status` enum('draft','generated','paid','on_hold') DEFAULT 'generated',
  `paid_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payslips`
--

INSERT INTO `payslips` (`id`, `payslip_number`, `payroll_run_id`, `user_id`, `month`, `year`, `period_start`, `period_end`, `payment_date`, `working_days`, `present_days`, `paid_leave_days`, `lop_days`, `basic`, `gross_earnings`, `total_deductions`, `net_pay`, `in_words`, `status`, `paid_at`, `notes`, `created_at`) VALUES
(1, 'PS-202610-0004', 1, 4, 10, 2026, '2026-10-01', '2026-10-31', '2026-10-31', 22, 22.0, 0.0, 0.0, 150000.00, 227850.00, 19908.88, 207941.12, NULL, 'paid', '2026-10-06 17:21:56', NULL, '2026-10-06 11:44:11'),
(2, 'PS-202610-0005', 1, 5, 10, 2026, '2026-10-01', '2026-10-31', '2026-10-31', 22, 22.0, 0.0, 0.0, 0.00, 2850.00, 221.38, 2628.62, NULL, 'paid', '2026-10-06 17:21:56', NULL, '2026-10-06 11:44:11');

-- --------------------------------------------------------

--
-- Table structure for table `payslip_items`
--

CREATE TABLE `payslip_items` (
  `id` int(11) NOT NULL,
  `payslip_id` int(11) NOT NULL,
  `component_id` int(11) NOT NULL,
  `component_name` varchar(100) NOT NULL,
  `component_code` varchar(30) NOT NULL,
  `type` enum('earning','deduction') NOT NULL,
  `amount` decimal(12,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payslip_items`
--

INSERT INTO `payslip_items` (`id`, `payslip_id`, `component_id`, `component_name`, `component_code`, `type`, `amount`) VALUES
(1, 1, 1, 'Basic Salary', 'BASIC', 'earning', 150000.00),
(2, 1, 2, 'House Rent Allowance', 'HRA', 'earning', 60000.00),
(3, 1, 3, 'Dearness Allowance', 'DA', 'earning', 15000.00),
(4, 1, 4, 'Conveyance Allowance', 'CONV', 'earning', 1600.00),
(5, 1, 5, 'Medical Allowance', 'MED', 'earning', 1250.00),
(6, 1, 6, 'Special Allowance', 'SPEC', 'earning', 0.00),
(7, 1, 7, 'Performance Bonus', 'BONUS', 'earning', 0.00),
(8, 1, 8, 'Provident Fund', 'PF', 'deduction', 18000.00),
(9, 1, 9, 'ESI', 'ESI', 'deduction', 1708.88),
(10, 1, 10, 'Professional Tax', 'PT', 'deduction', 200.00),
(11, 1, 11, 'Income Tax (TDS)', 'TDS', 'deduction', 0.00),
(12, 1, 12, 'Loan EMI', 'LOAN', 'deduction', 0.00),
(13, 1, 13, 'Advance Recovery', 'ADV', 'deduction', 0.00),
(14, 2, 1, 'Basic Salary', 'BASIC', 'earning', 0.00),
(15, 2, 2, 'House Rent Allowance', 'HRA', 'earning', 0.00),
(16, 2, 3, 'Dearness Allowance', 'DA', 'earning', 0.00),
(17, 2, 4, 'Conveyance Allowance', 'CONV', 'earning', 1600.00),
(18, 2, 5, 'Medical Allowance', 'MED', 'earning', 1250.00),
(19, 2, 6, 'Special Allowance', 'SPEC', 'earning', 0.00),
(20, 2, 7, 'Performance Bonus', 'BONUS', 'earning', 0.00),
(21, 2, 8, 'Provident Fund', 'PF', 'deduction', 0.00),
(22, 2, 9, 'ESI', 'ESI', 'deduction', 21.38),
(23, 2, 10, 'Professional Tax', 'PT', 'deduction', 200.00),
(24, 2, 11, 'Income Tax (TDS)', 'TDS', 'deduction', 0.00),
(25, 2, 12, 'Loan EMI', 'LOAN', 'deduction', 0.00),
(26, 2, 13, 'Advance Recovery', 'ADV', 'deduction', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `pdf_report_presets`
--

CREATE TABLE `pdf_report_presets` (
  `id` int(11) NOT NULL,
  `preset_name` varchar(120) NOT NULL,
  `config_json` longtext NOT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `category` varchar(50) DEFAULT 'general',
  `tags` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pdf_report_presets`
--

INSERT INTO `pdf_report_presets` (`id`, `preset_name`, `config_json`, `is_default`, `created_by`, `created_at`, `updated_at`, `category`, `tags`) VALUES
(2, 'abc', '{\"report_title\":\"DIC OFFICE — MONTHLY ATTENDANCE SHEET\",\"report_subtitle\":\"Monthly Attendance Report\",\"company_name\":\"DIC Office\",\"logo_url\":\"\",\"show_logo\":true,\"show_generated_at\":true,\"show_signatures\":true,\"signature1\":\"Prepared By - Sahil\",\"signature2\":\"Verified By- Sahil \",\"signature3\":\"Approved By\",\"footer_text\":\"This is a computer-generated report.\",\"watermark_text\":\"CONFIDENTIAL\",\"show_watermark\":false,\"paper_size\":\"A4\",\"paper_orientation\":\"landscape\",\"margin_top\":8,\"margin_bottom\":10,\"margin_left\":6,\"margin_right\":6,\"font_size\":8,\"density\":\"relaxed\",\"header_bg\":\"#f0f4f8\",\"header_text\":\"#1B365D\",\"vertical_labels\":false,\"label_height\":130,\"columns\":[{\"id\":\"sno\",\"label\":\"S.No\",\"enabled\":true,\"width\":24,\"align\":\"center\"},{\"id\":\"project\",\"label\":\"Project\",\"enabled\":true,\"width\":70,\"align\":\"left\"},{\"id\":\"name\",\"label\":\"Employee Name\",\"enabled\":true,\"width\":160,\"align\":\"left\"},{\"id\":\"designation\",\"label\":\"Designation\",\"enabled\":true,\"width\":150,\"align\":\"left\"},{\"id\":\"location\",\"label\":\"Location\",\"enabled\":true,\"width\":60,\"align\":\"left\"}],\"merged_columns\":[],\"status_colors\":{\"P\":{\"bg\":\"#ecfdf5\",\"fg\":\"#000000\"},\"A\":{\"bg\":\"#fef2f2\",\"fg\":\"#b91c1c\"},\"L\":{\"bg\":\"#f5f3ff\",\"fg\":\"#6d28d9\"},\"WFH\":{\"bg\":\"#f0f9ff\",\"fg\":\"#0369a1\"},\"HD\":{\"bg\":\"#ecfeff\",\"fg\":\"#0e7490\"},\"HO\":{\"bg\":\"#fed7aa\",\"fg\":\"#9a3412\"},\"SATURDAY\":{\"bg\":\"#fef3c7\",\"fg\":\"#b45309\"},\"SUNDAY\":{\"bg\":\"#fecaca\",\"fg\":\"#991b1b\"},\"WEEKEND\":{\"bg\":\"#fee2e2\",\"fg\":\"#991b1b\"}}}', 0, 1, '2026-10-09 19:57:35', '2026-10-09 19:57:35', 'general', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `module` varchar(50) NOT NULL,
  `action` varchar(50) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `module`, `action`, `slug`, `description`, `created_at`) VALUES
(1, 'dashboard', 'view', 'dashboard.view', 'View dashboard', '2026-10-04 14:50:34'),
(2, 'task', 'view', 'task.view', 'View tasks', '2026-10-04 14:50:34'),
(3, 'task', 'create', 'task.create', 'Create tasks', '2026-10-04 14:50:34'),
(4, 'task', 'edit', 'task.edit', 'Edit tasks', '2026-10-04 14:50:34'),
(5, 'task', 'delete', 'task.delete', 'Delete tasks', '2026-10-04 14:50:34'),
(6, 'task', 'assign', 'task.assign', 'Assign tasks', '2026-10-04 14:50:34'),
(7, 'task', 'approve', 'task.approve', 'Approve tasks', '2026-10-04 14:50:34'),
(8, 'task', 'reopen', 'task.reopen', 'Reopen tasks', '2026-10-04 14:50:34'),
(9, 'project', 'view', 'project.view', 'View projects', '2026-10-04 14:50:34'),
(10, 'project', 'create', 'project.create', 'Create projects', '2026-10-04 14:50:34'),
(11, 'project', 'edit', 'project.edit', 'Edit projects', '2026-10-04 14:50:34'),
(12, 'project', 'delete', 'project.delete', 'Delete projects', '2026-10-04 14:50:34'),
(13, 'employee', 'view', 'employee.view', 'View employees', '2026-10-04 14:50:34'),
(14, 'employee', 'create', 'employee.create', 'Create employees', '2026-10-04 14:50:34'),
(15, 'employee', 'edit', 'employee.edit', 'Edit employees', '2026-10-04 14:50:34'),
(16, 'employee', 'delete', 'employee.delete', 'Delete employees', '2026-10-04 14:50:34'),
(17, 'department', 'view', 'department.view', 'View departments', '2026-10-04 14:50:34'),
(18, 'department', 'manage', 'department.manage', 'Manage departments', '2026-10-04 14:50:34'),
(19, 'user', 'view', 'user.view', 'View users', '2026-10-04 14:50:34'),
(20, 'user', 'manage', 'user.manage', 'Manage users', '2026-10-04 14:50:34'),
(21, 'role', 'manage', 'role.manage', 'Manage roles/permissions', '2026-10-04 14:50:34'),
(22, 'report', 'view', 'report.view', 'View reports', '2026-10-04 14:50:34'),
(23, 'report', 'export', 'report.export', 'Export reports', '2026-10-04 14:50:34'),
(24, 'settings', 'manage', 'settings.manage', 'System settings', '2026-10-04 14:50:34'),
(25, 'audit', 'view', 'audit.view', 'View audit logs', '2026-10-04 14:50:34'),
(26, 'backup', 'manage', 'backup.manage', 'Database backup', '2026-10-04 14:50:34'),
(27, 'attendance', 'view', 'attendance.view', 'View attendance', '2026-10-04 14:50:34'),
(28, 'attendance', 'manage', 'attendance.manage', 'Manage attendance', '2026-10-04 14:50:34'),
(29, 'leave', 'request', 'leave.request', 'Request leave', '2026-10-04 14:50:34'),
(30, 'leave', 'approve', 'leave.approve', 'Approve leave', '2026-10-04 14:50:34'),
(31, 'chat', 'use', 'chat.use', 'Use internal chat', '2026-10-04 14:50:34'),
(32, 'announcement', 'view', 'announcement.view', 'View announcements', '2026-10-04 14:50:34'),
(33, 'announcement', 'manage', 'announcement.manage', 'Manage announcements', '2026-10-04 14:50:34'),
(34, 'knowledgebase', 'view', 'knowledgebase.view', 'View knowledge base', '2026-10-04 14:50:34'),
(35, 'knowledgebase', 'manage', 'knowledgebase.manage', 'Manage knowledge base', '2026-10-04 14:50:34'),
(36, 'payroll', 'view', 'payroll.view', 'View payroll dashboard', '2026-10-05 10:43:43'),
(37, 'payroll', 'manage', 'payroll.manage', 'Run payroll, generate payslips', '2026-10-05 10:43:43'),
(38, 'salary', 'view', 'salary.view', 'View salary structures', '2026-10-05 10:43:43'),
(39, 'salary', 'manage', 'salary.manage', 'Create/edit salary structures', '2026-10-05 10:43:43'),
(40, 'salary', 'components', 'salary.components', 'Manage salary components', '2026-10-05 10:43:43'),
(41, 'id_card', 'view', 'id_card.view', 'View ID cards', '2026-10-05 10:43:43'),
(42, 'id_card', 'manage', 'id_card.manage', 'Generate/print ID cards', '2026-10-05 10:43:43'),
(43, 'offer', 'view', 'offer.view', 'View offer letters', '2026-10-05 10:43:43'),
(44, 'offer', 'create', 'offer.create', 'Create offer letters', '2026-10-05 10:43:43'),
(45, 'offer', 'edit', 'offer.edit', 'Edit offer letters', '2026-10-05 10:43:43'),
(46, 'offer', 'delete', 'offer.delete', 'Delete offer letters', '2026-10-05 10:43:43'),
(47, 'offer', 'templates', 'offer.templates', 'Manage offer templates', '2026-10-05 10:43:43'),
(48, 'user', 'verify', 'user.verify', 'Verify user emails manually', '2026-10-05 10:43:43');

-- --------------------------------------------------------

--
-- Table structure for table `priorities`
--

CREATE TABLE `priorities` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `priorities`
--

INSERT INTO `priorities` (`id`, `name`) VALUES
(1, 'Critical'),
(2, 'High'),
(4, 'Low'),
(3, 'Medium');

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `project_code` varchar(20) DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `client_name` varchar(200) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `manager_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `budget` decimal(15,2) DEFAULT 0.00,
  `spent` decimal(15,2) DEFAULT 0.00,
  `status` enum('planning','active','on_hold','completed','cancelled') DEFAULT 'planning',
  `priority` enum('low','medium','high','critical') DEFAULT 'medium',
  `progress` decimal(5,2) DEFAULT 0.00,
  `color` varchar(20) DEFAULT '#2563EB',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `tags` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `project_code`, `name`, `description`, `client_name`, `department_id`, `manager_id`, `start_date`, `end_date`, `budget`, `spent`, `status`, `priority`, `progress`, `color`, `created_by`, `created_at`, `updated_at`, `deleted_at`, `tags`) VALUES
(1, 'PRJ-0001', 'Website Redesign', 'Complete redesign of company website with modern UI', 'Internal', 5, 1, '2026-10-04', '2027-01-02', 250000.00, 0.00, 'active', 'high', 0.00, '#eb24da', 1, '2026-10-04 16:28:03', '2026-10-06 11:50:04', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `project_activity`
--

CREATE TABLE `project_activity` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `project_members`
--

CREATE TABLE `project_members` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role_in_project` varchar(50) DEFAULT 'member',
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `project_members`
--

INSERT INTO `project_members` (`id`, `project_id`, `user_id`, `role_in_project`, `added_at`) VALUES
(2, 1, 1, 'member', '2026-10-06 13:05:41');

-- --------------------------------------------------------

--
-- Table structure for table `recurring_tasks`
--

CREATE TABLE `recurring_tasks` (
  `id` int(11) NOT NULL,
  `template_id` int(11) NOT NULL,
  `frequency` enum('daily','weekly','monthly','quarterly','yearly','custom') NOT NULL,
  `interval_value` int(11) DEFAULT 1,
  `day_of_week` tinyint(4) DEFAULT NULL,
  `day_of_month` tinyint(4) DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `next_run_at` datetime NOT NULL,
  `last_run_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `regularization_requests`
--

CREATE TABLE `regularization_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `request_type` enum('missed_punch_in','missed_punch_out','wrong_entry','wfh_claim','leave_claim','other') NOT NULL,
  `requested_status` varchar(30) DEFAULT NULL,
  `requested_check_in` time DEFAULT NULL,
  `requested_check_out` time DEFAULT NULL,
  `reason` text NOT NULL,
  `attachment_url` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') DEFAULT 'pending',
  `admin_remarks` text DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `regularization_requests`
--

INSERT INTO `regularization_requests` (`id`, `user_id`, `attendance_date`, `request_type`, `requested_status`, `requested_check_in`, `requested_check_out`, `reason`, `attachment_url`, `status`, `admin_remarks`, `approved_by`, `approved_at`, `created_at`, `updated_at`) VALUES
(1, 8, '2026-10-01', 'missed_punch_in', 'present', '09:00:00', '06:00:00', 'Nill nill nill', NULL, 'approved', '', 1, '2026-10-07 23:22:08', '2026-10-07 23:21:48', '2026-10-07 23:22:08'),
(2, 8, '2026-10-01', 'missed_punch_in', 'present', '09:00:00', '06:00:00', 'Nill nill nill', NULL, 'cancelled', NULL, NULL, NULL, '2026-10-07 23:22:21', '2026-10-07 23:26:12');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `level` int(11) DEFAULT 0 COMMENT 'Higher = more authority',
  `is_system` tinyint(1) DEFAULT 0 COMMENT 'Cannot be deleted',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `display_name`, `description`, `level`, `is_system`, `created_at`) VALUES
(1, 'super_admin', 'Super Admin', 'Complete system access', 100, 1, '2026-10-04 14:50:34'),
(2, 'admin', 'Admin', 'Manage employees, tasks, projects', 80, 1, '2026-10-04 14:50:34'),
(3, 'manager', 'Manager', 'Team lead - manage team tasks', 60, 1, '2026-10-04 14:50:34'),
(4, 'employee', 'Employee', 'Standard employee access', 40, 1, '2026-10-04 14:50:34'),
(5, 'viewer', 'Viewer', 'Read-only access', 20, 1, '2026-10-04 14:50:34');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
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
(2, 1),
(2, 2),
(2, 3),
(2, 4),
(2, 5),
(2, 6),
(2, 7),
(2, 8),
(2, 9),
(2, 10),
(2, 11),
(2, 12),
(2, 13),
(2, 14),
(2, 15),
(2, 16),
(2, 17),
(2, 18),
(2, 19),
(2, 20),
(2, 21),
(2, 22),
(2, 23),
(2, 24),
(2, 25),
(2, 26),
(2, 27),
(2, 28),
(2, 29),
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
(2, 46),
(2, 47),
(2, 48),
(5, 1),
(5, 2),
(5, 9),
(5, 22),
(5, 32),
(5, 34);

-- --------------------------------------------------------

--
-- Table structure for table `salary_components`
--

CREATE TABLE `salary_components` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(30) NOT NULL,
  `type` enum('earning','deduction') NOT NULL,
  `calculation_type` enum('fixed','percentage','formula') DEFAULT 'fixed',
  `percentage_of` varchar(30) DEFAULT NULL,
  `default_value` decimal(12,2) DEFAULT 0.00,
  `is_taxable` tinyint(1) DEFAULT 1,
  `is_statutory` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `salary_components`
--

INSERT INTO `salary_components` (`id`, `name`, `code`, `type`, `calculation_type`, `percentage_of`, `default_value`, `is_taxable`, `is_statutory`, `is_active`, `sort_order`, `description`, `created_at`) VALUES
(1, 'Basic Salary', 'BASIC', 'earning', 'fixed', NULL, 0.00, 1, 0, 1, 1, NULL, '2026-10-05 10:21:30'),
(2, 'House Rent Allowance', 'HRA', 'earning', 'percentage', 'BASIC', 40.00, 1, 0, 1, 2, NULL, '2026-10-05 10:21:30'),
(3, 'Dearness Allowance', 'DA', 'earning', 'percentage', 'BASIC', 10.00, 1, 0, 1, 3, NULL, '2026-10-05 10:21:30'),
(4, 'Conveyance Allowance', 'CONV', 'earning', 'fixed', NULL, 1600.00, 1, 0, 1, 4, NULL, '2026-10-05 10:21:30'),
(5, 'Medical Allowance', 'MED', 'earning', 'fixed', NULL, 1250.00, 1, 0, 1, 5, NULL, '2026-10-05 10:21:30'),
(6, 'Special Allowance', 'SPEC', 'earning', 'fixed', NULL, 0.00, 1, 0, 1, 6, NULL, '2026-10-05 10:21:30'),
(7, 'Performance Bonus', 'BONUS', 'earning', 'fixed', NULL, 0.00, 1, 0, 1, 7, NULL, '2026-10-05 10:21:30'),
(8, 'Provident Fund', 'PF', 'deduction', 'percentage', 'BASIC', 12.00, 0, 1, 1, 10, NULL, '2026-10-05 10:21:30'),
(9, 'ESI', 'ESI', 'deduction', 'percentage', 'GROSS', 0.75, 0, 1, 1, 11, NULL, '2026-10-05 10:21:30'),
(10, 'Professional Tax', 'PT', 'deduction', 'fixed', NULL, 200.00, 0, 1, 1, 12, NULL, '2026-10-05 10:21:30'),
(11, 'Income Tax (TDS)', 'TDS', 'deduction', 'fixed', NULL, 0.00, 0, 1, 1, 13, NULL, '2026-10-05 10:21:30'),
(12, 'Loan EMI', 'LOAN', 'deduction', 'fixed', NULL, 0.00, 0, 0, 1, 14, NULL, '2026-10-05 10:21:30'),
(13, 'Advance Recovery', 'ADV', 'deduction', 'fixed', NULL, 0.00, 0, 0, 1, 15, NULL, '2026-10-05 10:21:30');

-- --------------------------------------------------------

--
-- Table structure for table `salary_structures`
--

CREATE TABLE `salary_structures` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ctc` decimal(12,2) DEFAULT 0.00,
  `gross_salary` decimal(12,2) DEFAULT 0.00,
  `net_salary` decimal(12,2) DEFAULT 0.00,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `payment_mode` enum('bank_transfer','cash','cheque','upi') DEFAULT 'bank_transfer',
  `bank_name` varchar(100) DEFAULT NULL,
  `account_number` varchar(50) DEFAULT NULL,
  `ifsc_code` varchar(20) DEFAULT NULL,
  `pan_number` varchar(20) DEFAULT NULL,
  `pf_number` varchar(30) DEFAULT NULL,
  `esi_number` varchar(30) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `salary_structures`
--

INSERT INTO `salary_structures` (`id`, `user_id`, `ctc`, `gross_salary`, `net_salary`, `effective_from`, `effective_to`, `payment_mode`, `bank_name`, `account_number`, `ifsc_code`, `pan_number`, `pf_number`, `esi_number`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 4, 2734200.00, 227850.00, 207941.13, '2026-10-05', NULL, 'bank_transfer', NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-05 10:26:16', '2026-10-05 10:26:16'),
(2, 5, 34200.00, 2850.00, 2628.63, '2026-10-05', NULL, 'bank_transfer', NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-05 10:34:46', '2026-10-05 10:34:46');

-- --------------------------------------------------------

--
-- Table structure for table `salary_structure_items`
--

CREATE TABLE `salary_structure_items` (
  `id` int(11) NOT NULL,
  `structure_id` int(11) NOT NULL,
  `component_id` int(11) NOT NULL,
  `amount` decimal(12,2) DEFAULT 0.00,
  `percentage` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `salary_structure_items`
--

INSERT INTO `salary_structure_items` (`id`, `structure_id`, `component_id`, `amount`, `percentage`) VALUES
(1, 1, 1, 150000.00, NULL),
(2, 1, 2, 60000.00, 40.00),
(3, 1, 3, 15000.00, 10.00),
(4, 1, 4, 1600.00, NULL),
(5, 1, 5, 1250.00, NULL),
(6, 1, 6, 0.00, NULL),
(7, 1, 7, 0.00, NULL),
(8, 1, 8, 18000.00, 12.00),
(9, 1, 9, 1708.88, 0.75),
(10, 1, 10, 200.00, NULL),
(11, 1, 11, 0.00, NULL),
(12, 1, 12, 0.00, NULL),
(13, 1, 13, 0.00, NULL),
(14, 2, 1, 0.00, NULL),
(15, 2, 2, 0.00, 40.00),
(16, 2, 3, 0.00, 10.00),
(17, 2, 4, 1600.00, NULL),
(18, 2, 5, 1250.00, NULL),
(19, 2, 6, 0.00, NULL),
(20, 2, 7, 0.00, NULL),
(21, 2, 8, 0.00, 12.00),
(22, 2, 9, 21.38, 0.75),
(23, 2, 10, 200.00, NULL),
(24, 2, 11, 0.00, NULL),
(25, 2, 12, 0.00, NULL),
(26, 2, 13, 0.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `shifts`
--

CREATE TABLE `shifts` (
  `id` int(11) NOT NULL,
  `shift_name` varchar(80) NOT NULL,
  `shift_code` varchar(20) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `break_minutes` int(11) DEFAULT 60,
  `grace_minutes` int(11) DEFAULT 15,
  `late_threshold` time DEFAULT NULL,
  `early_threshold` time DEFAULT NULL,
  `overtime_starts` time DEFAULT NULL,
  `color` varchar(20) DEFAULT '#2563EB',
  `icon` varchar(60) DEFAULT 'bi-sun-fill',
  `description` varchar(255) DEFAULT '',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shifts`
--

INSERT INTO `shifts` (`id`, `shift_name`, `shift_code`, `start_time`, `end_time`, `break_minutes`, `grace_minutes`, `late_threshold`, `early_threshold`, `overtime_starts`, `color`, `icon`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Morning Shift', 'MORN', '09:00:00', '18:00:00', 60, 15, '09:45:00', '17:30:00', '18:30:00', '#f59e0b', 'bi-sun-fill', 'Standard 9 AM - 6 PM', 1, '2026-10-07 23:34:21', '2026-10-07 23:34:21'),
(2, 'Evening Shift', 'EVE', '14:00:00', '23:00:00', 60, 15, '14:45:00', '22:30:00', '23:30:00', '#8b5cf6', 'bi-sunset-fill', '2 PM - 11 PM', 1, '2026-10-07 23:34:21', '2026-10-07 23:34:21'),
(3, 'Night Shift', 'NIGHT', '22:00:00', '07:00:00', 60, 15, '22:45:00', '06:30:00', '07:30:00', '#1e293b', 'bi-moon-stars-fill', '10 PM - 7 AM', 1, '2026-10-07 23:34:21', '2026-10-07 23:34:21'),
(4, 'General Shift', 'GEN', '09:30:00', '18:30:00', 60, 15, '10:15:00', '18:00:00', '19:00:00', '#2563EB', 'bi-briefcase-fill', 'Standard 9:30 AM - 6:30 PM', 1, '2026-10-07 23:34:21', '2026-10-07 23:34:21'),
(5, 'Flexible', 'FLEX', '10:00:00', '19:00:00', 60, 30, '10:30:00', '18:30:00', '19:30:00', '#10b981', 'bi-clock-fill', 'Flexible hours', 1, '2026-10-07 23:34:21', '2026-10-07 23:34:21');

-- --------------------------------------------------------

--
-- Table structure for table `sidebar_groups`
--

CREATE TABLE `sidebar_groups` (
  `id` int(11) NOT NULL,
  `group_key` varchar(60) NOT NULL,
  `group_title` varchar(120) NOT NULL,
  `group_icon` varchar(60) DEFAULT 'bi-folder-fill',
  `permission_slug` varchar(100) DEFAULT NULL,
  `badge_source` varchar(60) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sidebar_groups`
--

INSERT INTO `sidebar_groups` (`id`, `group_key`, `group_title`, `group_icon`, `permission_slug`, `badge_source`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'analytics', 'Analytics', 'bi-bar-chart-fill', 'report.view', NULL, 10, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(2, 'work', 'Work', 'bi-list-check', 'task.view', NULL, 20, 0, '2026-10-07 02:47:35', '2026-10-08 00:28:46'),
(3, 'attendance', 'Attendance', 'bi-clock-fill', 'attendance.view', NULL, 30, 1, '2026-10-07 02:47:35', '2026-10-08 00:28:51'),
(4, 'leave', 'Leave', 'bi-calendar-x', NULL, 'pending_leaves', 40, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(5, 'people', 'People / HR', 'bi-people-fill', 'employee.view', 'unverified', 50, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(6, 'finance', 'Finance', 'bi-cash-stack', 'payroll.view', NULL, 60, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(7, 'careers', 'Careers', 'bi-briefcase-fill', 'offer.view', 'pending_offers', 70, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(8, 'communication', 'Communication', 'bi-chat-dots-fill', NULL, 'unread', 80, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(9, 'website', 'Website', 'bi-globe2', 'user.manage', NULL, 90, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(10, 'reports', 'Reports', 'bi-file-bar-graph', 'report.view', NULL, 100, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(11, 'admin', 'Administration', 'bi-shield-lock', NULL, NULL, 110, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(12, 'account', 'Account', 'bi-person-circle', NULL, NULL, 120, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(13, 'dashboard', 'dashboard', 'bi-gear', NULL, NULL, 0, 1, '2026-10-07 23:47:04', '2026-10-07 23:47:04');

-- --------------------------------------------------------

--
-- Table structure for table `sidebar_items`
--

CREATE TABLE `sidebar_items` (
  `id` int(11) NOT NULL,
  `group_id` int(11) DEFAULT NULL,
  `item_label` varchar(120) NOT NULL,
  `item_url` varchar(255) NOT NULL,
  `item_icon` varchar(60) DEFAULT 'bi-circle',
  `permission_slug` varchar(100) DEFAULT NULL,
  `active_pages` text DEFAULT NULL,
  `badge_source` varchar(60) DEFAULT NULL,
  `open_new_tab` tinyint(1) DEFAULT 0,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sidebar_items`
--

INSERT INTO `sidebar_items` (`id`, `group_id`, `item_label`, `item_url`, `item_icon`, `permission_slug`, `active_pages`, `badge_source`, `open_new_tab`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Analytics', '/work-portal/admin/analytics.php', 'bi-graph-up', 'report.view', NULL, NULL, 0, 1, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(2, 1, 'Leaderboard', '/work-portal/admin/leaderboard.php', 'bi-trophy', 'report.view', NULL, NULL, 0, 2, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(3, 2, 'All Tasks', '/work-portal/admin/tasks.php', 'bi-list-ul', 'task.view', 'tasks.php', NULL, 0, 1, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(4, 2, 'Create Task', '/work-portal/admin/task-add.php', 'bi-plus-square', 'task.create', 'task-add.php', NULL, 0, 2, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(5, 2, 'Kanban Board', '/work-portal/admin/tasks-kanban.php', 'bi-kanban', 'task.view', 'tasks-kanban.php', NULL, 0, 3, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(6, 2, 'Calendar', '/work-portal/admin/calendar.php', 'bi-calendar3', 'task.view', 'calendar.php', NULL, 0, 4, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(7, 2, 'Projects', '/work-portal/admin/projects.php', 'bi-folder', 'project.view', 'projects.php', NULL, 0, 5, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(8, 2, 'New Project', '/work-portal/admin/project-add.php', 'bi-folder-plus', 'project.create', 'project-add.php', NULL, 0, 6, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(9, 3, 'Check In/Out', '/work-portal/admin/attendance.php', 'bi-box-arrow-in-right', 'attendance.view', 'attendance.php', NULL, 0, 1, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(10, 3, 'My Attendance', '/work-portal/admin/my-attendance.php', 'bi-calendar-check', 'attendance.view', 'my-attendance.php', NULL, 0, 2, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(11, 3, 'All Attendance', '/work-portal/admin/all-attendance.php', 'bi-people-fill', 'attendance.manage', 'all-attendance.php', NULL, 0, 3, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(12, 3, 'Monthly Report', '/work-portal/admin/monthly_attendance-report_manage.php', 'bi-table', 'attendance.manage', 'monthly_attendance-report_manage.php', NULL, 0, 4, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(13, 3, 'Reports', '/work-portal/admin/attendance-report.php', 'bi-file-bar-graph', 'attendance.manage', 'attendance-report.php', NULL, 0, 5, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(14, 4, 'My Leaves', '/work-portal/admin/leave.php', 'bi-list-ul', 'leave.request', 'leave.php', NULL, 0, 1, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(15, 4, 'Request Leave', '/work-portal/admin/leave-request.php', 'bi-plus-square', 'leave.request', 'leave-request.php', NULL, 0, 2, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(16, 4, 'Leave Balance Mgmt', '/work-portal/admin/leave-balance-manage.php', 'bi-wallet2', 'leave.request', 'leave-balance-manage.php', NULL, 0, 3, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(17, 4, 'My Balance', '/work-portal/admin/leave-balance.php', 'bi-wallet2', 'leave.request', 'leave-balance.php', NULL, 0, 4, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(18, 4, 'Approve Leaves', '/work-portal/admin/leave-approvals.php', 'bi-check2-square', 'leave.approve', 'leave-approvals.php', 'pending_leaves', 0, 5, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(19, 4, 'Leave Types', '/work-portal/admin/leave-types.php', 'bi-gear', 'settings.manage', 'leave-types.php', NULL, 0, 6, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(20, 5, 'Employees', '/work-portal/admin/employees.php', 'bi-people', 'employee.view', 'employees.php', NULL, 0, 1, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(21, 5, 'Departments', '/work-portal/admin/departments.php', 'bi-building', 'department.view', 'departments.php', NULL, 0, 2, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(22, 5, 'Users', '/work-portal/admin/users.php', 'bi-person-badge', 'user.view', 'users.php', NULL, 0, 3, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(23, 5, 'ID Cards', '/work-portal/admin/id-cards.php', 'bi-person-vcard-fill', 'id_card.view', 'id-cards.php,id-card-generate.php,id-card-print.php,id-card-bulk.php', NULL, 0, 4, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(24, 5, 'Verify Users', '/work-portal/admin/verify-users.php', 'bi-shield-check', 'user.verify', 'verify-users.php', 'unverified', 0, 5, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(25, 6, 'Payroll Dashboard', '/work-portal/admin/payroll.php', 'bi-speedometer2', 'payroll.view', 'payroll.php', NULL, 0, 1, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(26, 6, 'Payroll History', '/work-portal/admin/payroll-runs.php', 'bi-clock-history', 'payroll.view', 'payroll-runs.php,payroll-run-view.php,payslip-view.php,payslip-bulk.php', NULL, 0, 2, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(27, 6, 'Salary Structures', '/work-portal/admin/salary-structure.php', 'bi-person-badge', 'salary.view', 'salary-structure.php,salary-structure-edit.php,salary-structure-view.php', NULL, 0, 3, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(28, 6, 'Salary Components', '/work-portal/admin/salary-components.php', 'bi-gear-fill', 'salary.components', 'salary-components.php', NULL, 0, 4, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(29, 6, 'Run Payroll', '/work-portal/admin/payroll-run.php', 'bi-play-circle-fill', 'payroll.manage', 'payroll-run.php', NULL, 0, 5, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(30, 7, 'Job Openings', '/work-portal/admin/careers.php', 'bi-briefcase', 'offer.view', 'careers.php,career-add.php,career-edit.php', NULL, 0, 1, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(31, 7, 'Manage Careers', '/work-portal/admin/manage_career.php', 'bi-sliders', 'offer.view', 'manage_career.php', NULL, 0, 2, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(32, 7, 'Applications', '/work-portal/admin/applications.php', 'bi-file-person-fill', 'offer.view', 'applications.php,application-view.php', NULL, 0, 3, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(33, 7, 'Offer Letters', '/work-portal/admin/offers.php', 'bi-file-earmark-text-fill', 'offer.view', 'offers.php,offer-create.php,offer-edit.php,offer-view.php', 'pending_offers', 0, 4, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(34, 7, 'Offer Templates', '/work-portal/admin/offer-templates.php', 'bi-file-earmark-code-fill', 'offer.templates', 'offer-templates.php', NULL, 0, 5, 1, '2026-10-07 02:47:35', '2026-10-07 02:47:35'),
(35, 8, 'Chat', '/work-portal/admin/chat.php', 'bi-chat-dots', 'chat.use', 'chat.php', NULL, 0, 1, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(36, 8, 'Announcements', '/work-portal/admin/announcements.php', 'bi-megaphone', 'announcement.view', 'announcements.php', NULL, 0, 2, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(37, 8, 'Knowledge Base', '/work-portal/admin/knowledge-base.php', 'bi-journal-text', 'knowledgebase.view', 'knowledge-base.php', NULL, 0, 3, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(38, 8, 'Notifications', '/work-portal/admin/notifications.php', 'bi-bell', NULL, 'notifications.php', 'unread', 0, 4, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(39, 9, 'Homepage Manager', '/work-portal/admin/homepage.php', 'bi-house-gear-fill', 'user.manage', 'homepage.php', NULL, 0, 1, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(40, 9, 'Homepage Builder', '/work-portal/admin/homepage-builder.php', 'bi-house-gear-fill', 'user.manage', 'homepage-builder.php', NULL, 0, 2, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(41, 9, 'Header Settings', '/work-portal/admin/site-header.php', 'bi-layout-text-window-reverse', 'user.manage', 'site-header.php', NULL, 0, 3, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(42, 9, 'Footer Settings', '/work-portal/admin/footer-settings.php', 'bi-file-text-fill', 'user.manage', 'footer-settings.php', NULL, 0, 4, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(43, 9, 'Manage FAQs', '/work-portal/admin/manage-faqs.php', 'bi-question-circle-fill', 'user.manage', 'manage-faqs.php', NULL, 0, 5, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(44, 9, 'FAQ Settings', '/work-portal/admin/faq-settings.php', 'bi-gear-fill', 'user.manage', 'faq-settings.php', NULL, 0, 6, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(45, 9, 'Blog Posts', '/work-portal/admin/manage-blog.php', 'bi-journal-richtext', 'user.manage', 'manage-blog.php,blog.php,blog-add.php,blog-edit.php', NULL, 0, 7, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(46, 9, 'Blog Page Settings', '/work-portal/admin/blog-settings.php', 'bi-gear-fill', 'user.manage', 'blog-settings.php', NULL, 0, 8, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(47, 9, 'FAQs (old)', '/work-portal/admin/faqs.php', 'bi-question-circle', 'user.manage', 'faqs.php', NULL, 0, 9, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(48, 9, 'Testimonials', '/work-portal/admin/testimonials.php', 'bi-chat-quote', 'user.manage', 'testimonials.php', NULL, 0, 10, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(49, 9, 'About Page', '/work-portal/admin/about-page.php', 'bi-info-circle-fill', 'user.manage', 'about-page.php', NULL, 0, 11, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(50, 9, 'Contact Settings', '/work-portal/admin/contact-settings.php', 'bi-telephone-fill', 'user.manage', 'contact-settings.php', NULL, 0, 12, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(51, 9, 'Content Pages', '/work-portal/admin/pages.php', 'bi-file-text-fill', 'user.manage', 'pages.php', NULL, 0, 13, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(52, 9, 'Contact Messages', '/work-portal/admin/contact-messages.php', 'bi-envelope-fill', 'user.manage', 'contact-messages.php', NULL, 0, 14, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(53, 9, 'Newsletter', '/work-portal/admin/subscribers.php', 'bi-envelope-paper', 'user.manage', 'subscribers.php', NULL, 0, 15, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(54, 9, 'Job Alerts', '/work-portal/admin/job-alerts.php', 'bi-bell-fill', 'user.manage', 'job-alerts.php', NULL, 0, 16, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(55, 9, 'Footer Settings', '/work-portal/admin/footer-settings.php', 'bi-file-text-fill', 'user.manage', 'footer-settings.php', NULL, 0, 17, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(56, 10, 'Reports', '/work-portal/admin/reports.php', 'bi-file-bar-graph', 'report.view', 'reports.php', NULL, 0, 1, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(57, 10, 'Export Data', '/work-portal/admin/export.php', 'bi-download', 'report.export', 'export.php', NULL, 0, 2, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(58, 11, 'Roles & Permissions', '/work-portal/admin/roles.php', 'bi-shield-check', 'role.manage', 'roles.php,role-permissions.php', NULL, 0, 1, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(59, 11, 'System Settings', '/work-portal/admin/settings.php', 'bi-gear', 'settings.manage', 'settings.php', NULL, 0, 2, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(60, 11, 'Dashboard Sections', '/work-portal/admin/dashboard-sections.php', 'bi-layout-text-window-reverse', 'settings.manage', 'dashboard-sections.php', NULL, 0, 3, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(61, 11, 'Audit Logs', '/work-portal/admin/audit-logs.php', 'bi-journal-text', 'audit.view', 'audit-logs.php', NULL, 0, 4, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(62, 11, 'Backup', '/work-portal/admin/backup.php', 'bi-download', 'backup.manage', 'backup.php', NULL, 0, 5, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(63, 11, 'System Status', '/work-portal/admin/system-status.php', 'bi-heart-pulse', NULL, 'system-status.php', NULL, 0, 6, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(64, 12, 'My Profile', '/work-portal/admin/profile.php', 'bi-person', NULL, 'profile.php', NULL, 0, 1, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(65, 12, 'Logout', '/work-portal/admin/logout.php', 'bi-box-arrow-right', NULL, NULL, NULL, 0, 2, 1, '2026-10-07 02:47:36', '2026-10-07 02:47:36'),
(66, 1, 'manage-sidebar.', 'manage-sidebar.php', 'bi-folder-fill', NULL, 'manage-sidebar.php', NULL, 0, 1, 1, '2026-10-07 02:48:56', '2026-10-07 02:48:56'),
(68, 1, 'manage-pages.php', 'manage-pages.php', 'bi-people-fill', NULL, 'manage-pages.php', NULL, 0, 0, 1, '2026-10-07 10:53:17', '2026-10-07 10:53:17'),
(69, 5, 'manage-onboarding.php', 'manage-onboarding.php', 'bi-people-fill', NULL, 'manage-onboarding.php', NULL, 0, 0, 1, '2026-10-07 20:06:42', '2026-10-07 20:06:42'),
(70, 3, 'regularization request', 'regularization-requests.php', 'bi-bar-chart-fill', NULL, NULL, NULL, 0, 0, 1, '2026-10-07 23:09:49', '2026-10-07 23:20:45'),
(71, 3, 'Analytics', 'attendance-analytics.php', 'bi-file-bar-graph', NULL, NULL, NULL, 0, 6, 1, '2026-10-07 23:30:01', '2026-10-07 23:30:01'),
(72, 3, 'shifts', 'manage-shifts.php', 'bi-bar-chart-fill', NULL, 'manage-shifts.php', NULL, 0, 7, 1, '2026-10-07 23:32:43', '2026-10-07 23:32:43'),
(73, 13, 'dashboard', 'dashboard.php', 'bi-gear', NULL, 'dashboard.php', NULL, 0, 0, 1, '2026-10-07 23:47:44', '2026-10-07 23:47:44'),
(74, 9, 'manage-videos', 'manage-videos.php', 'bi-circle', NULL, NULL, NULL, 0, 0, 1, '2026-10-08 12:33:17', '2026-10-08 12:33:17'),
(75, 9, 'manage videos', 'manage-videos.php', 'bi-cash-stack', NULL, NULL, NULL, 0, 10, 1, '2026-10-08 12:33:55', '2026-10-08 12:33:55'),
(76, 3, 'attendance-import', 'attendance-import.php', 'bi-people', NULL, 'attendance-import.php', NULL, 0, 0, 1, '2026-10-08 14:18:35', '2026-10-08 14:18:35'),
(77, 3, 'Excel_monthly_attendance', 'Excel_monthly_attendance.php', 'bi-people-fill', NULL, 'Excel_monthly_attendance.php', NULL, 0, -3, 1, '2026-10-12 12:36:33', '2026-10-12 12:36:33'),
(78, 13, 'dashboard (Copy)', 'dashboard.php', 'bi-gear', NULL, 'dashboard.php', NULL, 0, 1, 1, '2026-10-13 15:37:56', '2026-10-13 15:37:56');

-- --------------------------------------------------------

--
-- Table structure for table `sidebar_permission_rules`
--

CREATE TABLE `sidebar_permission_rules` (
  `id` int(11) NOT NULL,
  `rule_key` varchar(60) NOT NULL,
  `rule_label` varchar(120) NOT NULL,
  `rule_slug` varchar(100) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sidebar_permission_rules`
--

INSERT INTO `sidebar_permission_rules` (`id`, `rule_key`, `rule_label`, `rule_slug`, `sort_order`) VALUES
(1, 'user.manage', 'User Management', 'user.manage', 1),
(2, 'settings.manage', 'Settings Management', 'settings.manage', 2),
(3, 'role.manage', 'Role Management', 'role.manage', 3),
(4, 'report.view', 'Reports View', 'report.view', 4),
(5, 'task.view', 'Tasks View', 'task.view', 5),
(6, 'project.view', 'Projects View', 'project.view', 6),
(7, 'attendance.view', 'Attendance View', 'attendance.view', 7),
(8, 'leave.request', 'Leave Request', 'leave.request', 8),
(9, 'leave.approve', 'Leave Approve', 'leave.approve', 9),
(10, 'payroll.view', 'Payroll View', 'payroll.view', 10),
(11, 'offer.view', 'Offers View', 'offer.view', 11),
(12, 'chat.use', 'Chat Use', 'chat.use', 12),
(13, 'announcement.view', 'Announcements', 'announcement.view', 13),
(14, 'knowledgebase.view', 'Knowledge Base', 'knowledgebase.view', 14),
(15, 'audit.view', 'Audit Logs', 'audit.view', 15),
(16, 'backup.manage', 'Backup Management', 'backup.manage', 16);

-- --------------------------------------------------------

--
-- Table structure for table `sidebar_settings`
--

CREATE TABLE `sidebar_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sidebar_settings`
--

INSERT INTO `sidebar_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('brand_icon', 'bi-bar-chart-fill', '2026-10-08 00:28:19'),
('brand_logo', '/work-portal/uploads/branding/brand_logo_1791399409_bc4aa19b.svg', '2026-10-08 00:26:49'),
('brand_name', 'DIC ADMIN PANLE', '2026-10-08 00:28:19'),
('brand_subtitle', 'Admin Panel', '2026-10-07 02:47:35'),
('expand_all_btn', '1', '2026-10-13 15:39:24'),
('favicon', '/work-portal/uploads/branding/favicon_1791399416_50dc0766.svg', '2026-10-08 00:26:56'),
('mini_mode_enabled', '1', '2026-10-13 15:39:24'),
('search_enabled', '1', '2026-10-13 15:39:24'),
('sidebar_accent', '#60a5fa', '2026-10-07 02:47:35'),
('sidebar_bg_from', '#c19e1f', '2026-10-07 23:39:12'),
('sidebar_bg_to', '#becae4', '2026-10-07 23:39:12'),
('sidebar_text', 'rgba(255,255,255,0.75)', '2026-10-07 02:47:35');

-- --------------------------------------------------------

--
-- Table structure for table `site_nav_links`
--

CREATE TABLE `site_nav_links` (
  `id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL,
  `url` varchar(255) NOT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `open_new_tab` tinyint(1) DEFAULT 0,
  `is_button` tinyint(1) DEFAULT 0,
  `button_style` varchar(30) DEFAULT 'primary',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `site_nav_links`
--

INSERT INTO `site_nav_links` (`id`, `label`, `url`, `icon`, `parent_id`, `sort_order`, `is_active`, `open_new_tab`, `is_button`, `button_style`, `created_at`) VALUES
(1, 'Home', 'index.php', 'bi-house', NULL, 1, 1, 0, 0, 'primary', '2026-10-05 05:46:36'),
(2, 'About', 'about.php', 'bi-info-circle', NULL, 2, 1, 0, 0, 'primary', '2026-10-05 05:46:36'),
(3, 'Careers', 'careers.php', 'bi-briefcase', NULL, 3, 1, 0, 0, 'primary', '2026-10-05 05:46:36'),
(4, 'Blog', 'blog.php', 'bi-journal-richtext', NULL, 4, 1, 0, 0, 'primary', '2026-10-05 05:46:36'),
(5, 'Testimonials', 'testimonials.php', 'bi-chat-quote', NULL, 5, 1, 0, 0, 'primary', '2026-10-05 05:46:36'),
(6, 'FAQ', 'faq.php', 'bi-question-circle', NULL, 6, 1, 0, 0, 'primary', '2026-10-05 05:46:36'),
(7, 'Contact', 'contact.php', 'bi-envelope', NULL, 7, 1, 0, 0, 'primary', '2026-10-05 05:46:36');

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` varchar(20) DEFAULT 'text',
  `setting_group` varchar(50) DEFAULT 'header',
  `description` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `site_settings`
--

INSERT INTO `site_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `setting_group`, `description`, `updated_at`) VALUES
(1, 'site_name', 'Technology Solutions', 'text', 'brand', 'Main company/site name', '2026-10-06 20:08:22'),
(2, 'site_tagline', '', 'text', 'brand', 'Small tagline below name', '2026-10-06 20:08:22'),
(3, 'site_logo', 'https://i.pinimg.com/1200x/01/6c/f0/016cf013dbbd50a5091ca0da1d230f40.jpg', 'image', 'brand', 'Logo image URL (leave blank for icon)', '2026-10-06 20:08:22'),
(4, 'site_favicon', 'https://i.pinimg.com/1200x/01/6c/f0/016cf013dbbd50a5091ca0da1d230f40.jpg', 'image', 'brand', 'Favicon URL', '2026-10-06 20:08:22'),
(5, 'logo_icon', 'bi-kanban-fill', 'icon', 'brand', 'Icon shown if no logo image', '2026-10-06 20:08:22'),
(6, 'header_bg', '#ffffff', 'color', 'colors', 'Header background', '2026-10-06 20:16:56'),
(7, 'header_text', '#064e3b', 'color', 'colors', 'Header text color', '2026-10-06 20:16:56'),
(8, 'header_accent', '#059669', 'color', 'colors', 'Primary accent color', '2026-10-06 20:16:56'),
(9, 'header_gradient_from', '#064e3b', 'color', 'colors', 'Gradient start color', '2026-10-06 20:16:56'),
(10, 'header_gradient_to', '#10b981', 'color', 'colors', 'Gradient end color', '2026-10-06 20:16:56'),
(11, 'header_style', 'solid', 'select', 'behavior', 'solid / transparent / glass', '2026-10-06 20:16:56'),
(12, 'header_sticky', '1', 'boolean', 'behavior', 'Keep header on scroll', '2026-10-05 05:46:36'),
(13, 'header_show_track', '1', 'boolean', 'behavior', 'Show Track Application button', '2026-10-05 05:46:36'),
(14, 'header_show_register', '1', 'boolean', 'behavior', 'Show Register button', '2026-10-05 05:46:36'),
(15, 'header_login_text', 'Login', 'text', 'behavior', 'Login button text', '2026-10-05 05:46:36'),
(16, 'header_login_link', 'login.php', 'text', 'behavior', 'Login button URL', '2026-10-05 05:46:36'),
(17, 'topbar_enabled', '1', 'boolean', 'topbar', 'Enable top notification bar', '2026-10-06 20:09:29'),
(18, 'topbar_text', 'We are hiring! View our latest openings', 'text', 'topbar', 'Top bar message', '2026-10-06 20:09:29'),
(19, 'topbar_link', 'careers.php', 'text', 'topbar', 'Top bar link', '2026-10-06 20:09:29'),
(20, 'topbar_bg', '#e28128', 'color', 'topbar', 'Top bar background', '2026-10-06 20:09:29'),
(21, 'topbar_text_color', '#ffffff', 'color', 'topbar', 'Top bar text color', '2026-10-06 20:09:29'),
(22, 'contact_email', 'careers@workportal.local', 'text', 'contact', 'Contact email', '2026-10-05 05:46:36'),
(23, 'contact_phone', '+91 98765 43210', 'text', 'contact', 'Contact phone', '2026-10-05 05:46:36'),
(24, 'social_linkedin', '', 'text', 'social', 'LinkedIn URL', '2026-10-05 05:46:36'),
(25, 'social_twitter', '', 'text', 'social', 'Twitter URL', '2026-10-05 05:46:36'),
(26, 'social_facebook', '', 'text', 'social', 'Facebook URL', '2026-10-05 05:46:36'),
(27, 'social_instagram', '', 'text', 'social', 'Instagram URL', '2026-10-05 05:46:36');

-- --------------------------------------------------------

--
-- Table structure for table `statuses`
--

CREATE TABLE `statuses` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `progress_value` decimal(3,2) DEFAULT 0.00,
  `sort_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `statuses`
--

INSERT INTO `statuses` (`id`, `name`, `progress_value`, `sort_order`) VALUES
(1, 'Not Started', 0.00, 0),
(2, 'In Progress', 0.50, 0),
(3, 'Under Review', 0.75, 0),
(4, 'On Hold', 0.25, 0),
(5, 'Blocked', 0.10, 0),
(6, 'Completed', 1.00, 0),
(7, 'Cancelled', 0.00, 0);

-- --------------------------------------------------------

--
-- Table structure for table `system_pages`
--

CREATE TABLE `system_pages` (
  `id` int(11) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` longtext DEFAULT NULL,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `is_published` tinyint(1) DEFAULT 1,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `subtitle` varchar(255) DEFAULT NULL,
  `hero_icon` varchar(60) DEFAULT 'bi-file-text-fill',
  `hero_badge` varchar(120) DEFAULT NULL,
  `meta_keywords` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `show_in_footer` tinyint(1) DEFAULT 0,
  `show_in_sidebar` tinyint(1) DEFAULT 1,
  `show_toc` tinyint(1) DEFAULT 1,
  `views_count` int(11) DEFAULT 0,
  `sort_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_pages`
--

INSERT INTO `system_pages` (`id`, `slug`, `title`, `content`, `meta_title`, `meta_description`, `is_published`, `updated_by`, `updated_at`, `subtitle`, `hero_icon`, `hero_badge`, `meta_keywords`, `is_featured`, `show_in_footer`, `show_in_sidebar`, `show_toc`, `views_count`, `sort_order`) VALUES
(1, 'about', 'About Us', '<h2>Welcome to Work Portal</h2>\r\n<p>We are a leading technology company focused on building innovative solutions...</p>', 'About Work Portal', NULL, 1, NULL, '2026-10-05 05:09:39', NULL, 'bi-file-text-fill', NULL, NULL, 0, 0, 1, 1, 0, 0),
(2, 'privacy', 'Privacy Policy', '<h2>Privacy Policy</h2>\r\n<p>Your privacy is important to us. This policy explains how we collect and use your data...</p>', 'Privacy Policy', NULL, 1, NULL, '2026-10-07 05:21:54', NULL, 'bi-file-text-fill', NULL, NULL, 0, 0, 1, 1, 1, 0),
(3, 'terms', 'Terms & Conditions', '<h2>Terms & Conditions</h2>\r\n<p>By using our services, you agree to the following terms...</p>', 'Terms & Conditions', NULL, 1, NULL, '2026-10-07 05:21:52', NULL, 'bi-file-text-fill', NULL, NULL, 0, 0, 1, 1, 2, 0);

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` varchar(20) DEFAULT 'string',
  `setting_group` varchar(50) DEFAULT 'general',
  `description` varchar(255) DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `setting_group`, `description`, `is_public`, `updated_at`, `updated_by`) VALUES
(1, 'company_name', 'Sahil Work', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(2, 'company_email', 'sahilthakur4114@gmail.com', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(3, 'company_phone', '', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(4, 'company_address', '', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(5, 'company_logo', '', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(6, 'company_favicon', '', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(7, 'timezone', 'Asia/Kolkata', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(8, 'date_format', 'd-m-Y', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(9, 'time_format', 'H:i', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(10, 'currency', 'INR', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(11, 'currency_symbol', '₹', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(12, 'primary_color', '#e15bc4', 'string', 'theme', NULL, 0, '2026-10-06 18:06:38', 1),
(13, 'sidebar_color', '#43410f', 'string', 'theme', NULL, 0, '2026-10-06 18:06:38', 1),
(14, 'default_theme', 'light', 'string', 'theme', NULL, 0, '2026-10-06 18:06:38', 1),
(15, 'smtp_host', 'smtp.gmail.com', 'string', 'email', NULL, 0, '2026-10-04 14:50:36', NULL),
(16, 'smtp_port', '587', 'string', 'email', NULL, 0, '2026-10-04 14:50:36', NULL),
(17, 'smtp_username', '', 'string', 'email', NULL, 0, '2026-10-04 14:50:36', NULL),
(18, 'smtp_password', '', 'string', 'email', NULL, 0, '2026-10-04 14:50:36', NULL),
(19, 'smtp_encryption', 'tls', 'string', 'email', NULL, 0, '2026-10-04 14:50:36', NULL),
(20, 'smtp_from_name', 'Work Portal', 'string', 'email', NULL, 0, '2026-10-04 14:50:36', NULL),
(21, 'smtp_from_email', '', 'string', 'email', NULL, 0, '2026-10-04 14:50:36', NULL),
(22, 'max_file_size_mb', '50', 'string', 'upload', NULL, 0, '2026-10-06 18:07:06', 1),
(23, 'allowed_extensions', 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png,zip', 'string', 'upload', NULL, 0, '2026-10-06 18:07:06', 1),
(24, 'session_timeout_minutes', '120', 'string', 'security', NULL, 0, '2026-10-04 14:50:36', NULL),
(25, 'max_login_attempts', '5', 'string', 'security', NULL, 0, '2026-10-04 14:50:36', NULL),
(26, 'lockout_duration_minutes', '30', 'string', 'security', NULL, 0, '2026-10-04 14:50:36', NULL),
(27, 'enable_2fa', '0', 'string', 'security', NULL, 0, '2026-10-04 14:50:36', NULL),
(28, 'reminder_before_hours', '24,2', 'string', 'notification', NULL, 0, '2026-10-04 14:50:36', NULL),
(29, 'notify_overdue', '1', 'string', 'notification', NULL, 0, '2026-10-04 14:50:36', NULL),
(30, 'company_website', 'https://workportal.local', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(31, 'language', 'en', 'string', 'general', NULL, 0, '2026-10-04 17:18:11', 1),
(32, 'dark_mode_enabled', '1', 'boolean', 'theme', NULL, 0, '2026-10-06 18:06:38', 1),
(33, 'notify_task_assigned', '1', 'boolean', 'notification', NULL, 0, '2026-10-04 16:28:03', NULL),
(34, 'notify_task_overdue', '1', 'boolean', 'notification', NULL, 0, '2026-10-04 16:28:03', NULL),
(35, 'notify_leave_request', '1', 'boolean', 'notification', NULL, 0, '2026-10-04 16:28:03', NULL),
(36, 'notify_announcement', '1', 'boolean', 'notification', NULL, 0, '2026-10-04 16:28:03', NULL),
(37, 'reminder_hours', '24,2', 'string', 'notification', NULL, 0, '2026-10-04 16:28:03', NULL),
(38, 'max_file_size', '200', 'integer', 'upload', NULL, 0, '2026-10-06 18:07:06', 1),
(39, 'session_timeout', '120', 'integer', 'security', NULL, 0, '2026-10-04 16:28:03', NULL),
(40, 'lockout_duration', '30', 'integer', 'security', NULL, 0, '2026-10-04 16:28:03', NULL),
(41, 'maintenance_mode', '1', 'boolean', 'system', NULL, 0, '2026-10-07 19:24:16', 1),
(42, 'maintenance_message', 'We are performing scheduled maintenance. Please check back soon.', 'text', 'system', NULL, 0, '2026-10-07 19:24:16', 1),
(43, 'app_version', '7.0.0', 'string', 'system', NULL, 0, '2026-10-07 19:24:16', 1),
(80, 'company_tagline', 'Building Tomorrow\'s Technology Today', 'string', 'general', NULL, 0, '2026-10-05 05:09:39', NULL),
(81, 'company_established', '2020', 'string', 'general', NULL, 0, '2026-10-05 05:09:39', NULL),
(82, 'company_employees', '150+', 'string', 'general', NULL, 0, '2026-10-05 05:09:39', NULL),
(83, 'company_clients', '50+', 'string', 'general', NULL, 0, '2026-10-05 05:09:39', NULL),
(84, 'social_linkedin', 'https://linkedin.com/company/workportal', 'string', 'social', NULL, 0, '2026-10-05 05:09:39', NULL),
(85, 'social_twitter', 'https://twitter.com/workportal', 'string', 'social', NULL, 0, '2026-10-05 05:09:39', NULL),
(86, 'social_facebook', 'https://facebook.com/workportal', 'string', 'social', NULL, 0, '2026-10-05 05:09:39', NULL),
(87, 'social_instagram', 'https://instagram.com/workportal', 'string', 'social', NULL, 0, '2026-10-05 05:09:39', NULL),
(88, 'careers_email', 'careers@workportal.local', 'string', 'careers', NULL, 0, '2026-10-05 05:09:39', NULL),
(89, 'hr_email', 'hr@workportal.local', 'string', 'careers', NULL, 0, '2026-10-05 05:09:39', NULL),
(100, 'login_hero_badge', 'Secure Sign-In', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:19', 0),
(101, 'login_hero_title', 'Welcome back to your workspace', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:19', 0),
(102, 'login_hero_subtitle', 'Manage tasks, teams, attendance, payroll and everything in between — all from one secure dashboard.', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(103, 'login_features_enabled', '1', 'boolean', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(104, 'login_feature_1_icon', 'bi-shield-lock-fill', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(105, 'login_feature_1_title', 'Bank-grade security', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(106, 'login_feature_1_desc', 'Two-factor authentication with email OTP', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(107, 'login_feature_2_icon', 'bi-lightning-charge-fill', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(108, 'login_feature_2_title', 'Built for speed', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(109, 'login_feature_2_desc', 'Snappy, responsive, keyboard-first', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(110, 'login_feature_3_icon', 'bi-people-fill', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(111, 'login_feature_3_title', 'Made for teams', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(112, 'login_feature_3_desc', 'Roles, permissions, full audit trail', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(113, 'login_trust_enabled', '1', 'boolean', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(114, 'login_trust_1', 'Encrypted', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(115, 'login_trust_2', 'SOC 2 Ready', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(116, 'login_trust_3', 'GDPR', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(117, 'login_form_title', 'Sign in to continue', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(118, 'login_form_subtitle', 'Enter your credentials. We\'ll email you a one-time code to verify it\'s really you.', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(119, 'login_email_placeholder', 'you@company.com', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(120, 'login_password_placeholder', 'Enter your password', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(121, 'login_button_text', 'Continue securely', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(122, 'login_remember_text', 'Remember this device', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(123, 'login_info_text', 'Your password is verified first. Then we send a 6-digit OTP to your email — valid for 10 minutes.', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(124, 'login_footer_text', 'Contact your system administrator', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0),
(125, 'login_footer_email', 'support@company.com', 'text', 'login', 'Login page customization', 0, '2026-10-08 06:55:20', 0);

-- --------------------------------------------------------

--
-- Table structure for table `tags`
--

CREATE TABLE `tags` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `color` varchar(20) DEFAULT '#3b82f6',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `task_id` varchar(20) DEFAULT NULL,
  `task_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `task_type` varchar(50) DEFAULT 'general',
  `assignee_id` int(11) DEFAULT NULL,
  `reviewer_id` int(11) DEFAULT NULL,
  `priority_id` int(11) DEFAULT NULL,
  `status_id` int(11) DEFAULT NULL,
  `completion_percent` decimal(5,2) DEFAULT 0.00,
  `department_id` int(11) DEFAULT NULL,
  `project_id` int(11) DEFAULT NULL,
  `parent_task_id` int(11) DEFAULT NULL,
  `quarter` varchar(5) DEFAULT NULL,
  `month` varchar(20) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `complexity` varchar(20) DEFAULT 'Medium',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by_user` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `estimated_hours` decimal(6,2) DEFAULT 0.00,
  `actual_hours` decimal(6,2) DEFAULT 0.00,
  `progress` decimal(5,2) DEFAULT 0.00,
  `tags` varchar(500) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `is_recurring` tinyint(1) DEFAULT 0,
  `recurrence_rule` varchar(100) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `accepted_at` datetime DEFAULT NULL,
  `last_updated_by` int(11) DEFAULT NULL,
  `is_archived` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id`, `task_id`, `task_date`, `due_date`, `title`, `description`, `category_id`, `task_type`, `assignee_id`, `reviewer_id`, `priority_id`, `status_id`, `completion_percent`, `department_id`, `project_id`, `parent_task_id`, `quarter`, `month`, `notes`, `complexity`, `created_by`, `created_at`, `updated_at`, `created_by_user`, `start_date`, `estimated_hours`, `actual_hours`, `progress`, `tags`, `approved_by`, `approved_at`, `rejection_reason`, `completed_at`, `is_recurring`, `recurrence_rule`, `deleted_at`, `accepted_at`, `last_updated_by`, `is_archived`) VALUES
(5, 'TSK-005', '2026-10-02', '2026-10-04', 'Monthly Report Preparation', 'Prepare monthly performance report for management review.', 7, 'general', 1, NULL, 1, 6, 1.00, 1, NULL, NULL, 'Q4', 'October', 'In progress - 50% done', 'Medium', 1, '2026-10-01 19:19:49', '2026-10-06 12:40:07', NULL, NULL, 0.00, 0.00, 100.00, NULL, NULL, NULL, NULL, '2026-10-06 17:18:36', 0, NULL, NULL, NULL, 1, 0),
(6, 'TSK-006', '2026-10-01', '2026-10-01', 'Client Follow-up Call', 'Follow up with client for pending documents.', 5, 'general', 1, NULL, 1, 6, 1.00, 1, NULL, NULL, 'Q4', 'October', 'Overdue - client not responding', 'High', 1, '2026-10-01 19:19:50', '2026-10-06 12:40:07', NULL, NULL, 0.00, 0.00, 0.00, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0),
(7, 'TSK-007', '2026-10-02', '2026-10-07', 'Team Training Session', 'Conduct training session on new process.', 8, 'general', 1, NULL, 1, 6, 1.00, 2, NULL, NULL, 'Q4', 'October', 'Scheduled for next week', 'Low', 1, '2026-10-01 19:19:50', '2026-10-06 12:40:15', NULL, NULL, 0.00, 0.00, 0.00, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0),
(8, 'TSK-008', '2026-09-29', '2026-10-05', 'System Maintenance Window', 'Database backup and server updates.', 10, 'general', 1, NULL, 1, 6, 1.00, 5, NULL, NULL, 'Q3', 'September', 'Waiting for maintenance window', 'Medium', 1, '2026-10-01 19:19:50', '2026-10-06 12:40:15', NULL, NULL, 0.00, 0.00, 0.00, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `task_assignees`
--

CREATE TABLE `task_assignees` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_attachments`
--

CREATE TABLE `task_attachments` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(11) NOT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `file_extension` varchar(10) DEFAULT NULL,
  `checksum` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_comments`
--

CREATE TABLE `task_comments` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `parent_comment_id` int(11) DEFAULT NULL,
  `comment` text NOT NULL,
  `mentions` varchar(500) DEFAULT NULL COMMENT 'JSON array of user IDs',
  `edited_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_status_history`
--

CREATE TABLE `task_status_history` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `from_status` varchar(50) DEFAULT NULL,
  `to_status` varchar(50) NOT NULL,
  `changed_by` int(11) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `task_status_history`
--

INSERT INTO `task_status_history` (`id`, `task_id`, `from_status`, `to_status`, `changed_by`, `comment`, `created_at`) VALUES
(1, 5, 'In Progress', 'Completed', 1, NULL, '2026-10-06 11:48:36');

-- --------------------------------------------------------

--
-- Table structure for table `task_subtasks`
--

CREATE TABLE `task_subtasks` (
  `id` int(11) NOT NULL,
  `parent_task_id` int(11) NOT NULL,
  `child_task_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_completed` tinyint(1) DEFAULT 0,
  `sort_order` int(11) DEFAULT 0,
  `assigned_to` int(11) DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_tags`
--

CREATE TABLE `task_tags` (
  `task_id` int(11) NOT NULL,
  `tag_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_templates`
--

CREATE TABLE `task_templates` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `default_priority` enum('low','medium','high','critical') DEFAULT 'medium',
  `default_due_days` int(11) DEFAULT 3,
  `estimated_hours` decimal(6,2) DEFAULT 0.00,
  `checklist` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`checklist`)),
  `created_by` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_time_logs`
--

CREATE TABLE `task_time_logs` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime DEFAULT NULL,
  `duration_seconds` int(11) DEFAULT 0,
  `description` text DEFAULT NULL,
  `is_billable` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_watchers`
--

CREATE TABLE `task_watchers` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `task_watchers`
--

INSERT INTO `task_watchers` (`id`, `task_id`, `user_id`, `created_at`) VALUES
(1, 8, 1, '2026-10-04 15:42:56'),
(3, 5, 1, '2026-10-04 15:53:36'),
(9, 6, 1, '2026-10-06 12:49:16');

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

CREATE TABLE `testimonials` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `designation` varchar(150) DEFAULT NULL,
  `company` varchar(150) DEFAULT NULL,
  `message` text NOT NULL,
  `rating` tinyint(4) DEFAULT 5,
  `photo` varchar(500) DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `is_published` tinyint(1) DEFAULT 0,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `email` varchar(150) DEFAULT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `category` varchar(60) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `testimonials`
--

INSERT INTO `testimonials` (`id`, `name`, `designation`, `company`, `message`, `rating`, `photo`, `is_featured`, `is_published`, `sort_order`, `created_at`, `email`, `avatar_url`, `category`, `updated_at`) VALUES
(1, 'Ria Khanna', 'Operations Executive', 'Work Portal', 'Amazing work culture! I have grown so much in the last 2 years. The team is supportive and leadership truly cares about employees.', 5, NULL, 1, 1, 1, '2026-10-05 05:29:26', NULL, NULL, NULL, '2026-10-07 02:22:54'),
(2, 'Satvir Singh', 'IT Manager', 'Work Portal', 'Great place to work with cutting-edge technology. Every day brings new challenges and learning opportunities.', 5, NULL, 1, 1, 2, '2026-10-05 05:29:26', NULL, NULL, NULL, '2026-10-07 02:22:54'),
(3, 'Anurrag Sharma', 'Administrative Head', 'Work Portal', 'The work-life balance here is excellent. Management respects personal time and encourages professional development.', 5, NULL, 0, 1, 3, '2026-10-05 05:29:26', NULL, NULL, NULL, '2026-10-07 02:22:54');

-- --------------------------------------------------------

--
-- Table structure for table `time_entries`
--

CREATE TABLE `time_entries` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `started_at` datetime NOT NULL,
  `ended_at` datetime DEFAULT NULL,
  `duration_seconds` int(11) DEFAULT 0,
  `description` text DEFAULT NULL,
  `is_manual` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `time_entries`
--

INSERT INTO `time_entries` (`id`, `task_id`, `user_id`, `started_at`, `ended_at`, `duration_seconds`, `description`, `is_manual`, `created_at`) VALUES
(1, 5, 1, '2026-10-04 21:23:40', '2026-10-04 21:23:47', 7, NULL, 0, '2026-10-04 15:53:40');

-- --------------------------------------------------------

--
-- Table structure for table `time_entries_backup`
--

CREATE TABLE `time_entries_backup` (
  `id` int(11) NOT NULL DEFAULT 0,
  `task_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `hours` decimal(5,2) NOT NULL,
  `description` text DEFAULT NULL,
  `entry_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `employee_code` varchar(20) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `manager_id` int(11) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `joining_date` date DEFAULT NULL,
  `avatar` varchar(500) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `emergency_contact` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `is_email_verified` tinyint(1) DEFAULT 0,
  `email_verified_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `failed_login_attempts` int(11) DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `theme` varchar(20) DEFAULT 'light',
  `timezone` varchar(50) DEFAULT 'Asia/Kolkata',
  `language` varchar(10) DEFAULT 'en',
  `two_factor_enabled` tinyint(1) DEFAULT 0,
  `two_factor_secret` varchar(255) DEFAULT NULL,
  `remember_token` varchar(255) DEFAULT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `blood_group` varchar(10) DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `emergency_contact_relation` varchar(50) DEFAULT NULL,
  `is_attendance_hidden` tinyint(1) DEFAULT 0,
  `attendance_hidden_reason` varchar(200) DEFAULT NULL,
  `attendance_hidden_at` datetime DEFAULT NULL,
  `org_emp_code` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `employee_code`, `full_name`, `email`, `mobile`, `password_hash`, `role_id`, `department_id`, `manager_id`, `designation`, `joining_date`, `avatar`, `date_of_birth`, `address`, `emergency_contact`, `is_active`, `is_email_verified`, `email_verified_at`, `last_login_at`, `last_login_ip`, `failed_login_attempts`, `locked_until`, `theme`, `timezone`, `language`, `two_factor_enabled`, `two_factor_secret`, `remember_token`, `password_changed_at`, `created_by`, `created_at`, `updated_at`, `deleted_at`, `blood_group`, `emergency_contact_name`, `emergency_contact_phone`, `emergency_contact_relation`, `is_attendance_hidden`, `attendance_hidden_reason`, `attendance_hidden_at`, `org_emp_code`) VALUES
(1, 'EMP001', 'Sahil Thakur', 'sahilthakur4114@gmail.com', '9871041160', '$2y$10$vc1VPCr..GWuwKT.lhAt0u0LpGpr259Nq/10csWn8csPk1V1GeWh.', 1, 2, NULL, 'System Administrator', '2019-09-01', 'avatar_20261008234129_637a45ae670be1e6.png', NULL, 'New Delhi', '9871041160', 1, 1, '2026-10-05 13:45:01', '2026-10-23 20:56:10', '::1', 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, 'bd9cd3c6f05dad0d798c63ef6a1949e17f6e08ab3d73d70aabc385ee3f80c4c6', '2026-10-23 20:55:35', NULL, '2026-10-04 14:50:35', '2026-10-23 15:26:10', NULL, NULL, NULL, NULL, NULL, 1, 'Long leave', '2026-10-07 22:53:46', NULL),
(2, 'EMP002', 'Ria Khanna', 'ria.khanna@example.com', '+91 9876543210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 4, 1, NULL, 'Operations Executive', '2026-10-04', NULL, NULL, NULL, NULL, 1, 1, NULL, NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-04 15:27:24', '2026-10-07 14:59:45', '2026-10-07 20:29:45', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(3, 'EMP003', 'Satvir Singh', 'satvir.singh@example.com', '+91 9876543211', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 5, NULL, 'IT Manager', '2026-10-04', NULL, NULL, NULL, NULL, 1, 1, NULL, NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-04 15:27:24', '2026-10-07 14:59:53', '2026-10-07 20:29:53', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(4, 'EMP004', 'Anurrag Sharma', 'anurrag.sharma@example.com', '+91 9876543212', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 4, NULL, 'Administrative Head', '2026-10-04', NULL, NULL, NULL, NULL, 1, 1, NULL, NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-04 15:27:24', '2026-10-07 15:00:00', '2026-10-07 20:30:00', 'A+', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(5, 'EMP0005', 'KBD Sahil', 'kbdsahil@gmail.com', '+91 9876543210', '$2y$10$wgRPBPqKVD7Wf/xq481Yjehw2M3sdpJlkBjlr2EshkX3kG7wDWh22', 4, 5, NULL, 'Administrator', '2026-10-04', 'avatar_20261004231122_0d2c2ff31c008d02.png', NULL, NULL, NULL, 1, 1, '2026-10-04 22:57:03', '2026-10-04 22:58:11', '::1', 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, '2026-10-07 20:09:54', NULL, '2026-10-04 17:27:03', '2026-10-08 18:03:21', '2026-10-08 23:33:21', NULL, NULL, NULL, NULL, 1, 'Long leave', '2026-10-07 22:53:46', NULL),
(6, 'EMP0006', 'sahil', 'jayshreyesh@gmail.com', '9871041560', '$2y$10$QTKxAR9dNpfRcxrVvD4h6efc63ckCHsHJ6Rx7Vv7mrDbHv/siZD2u', 4, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-05 14:40:23', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-05 06:41:13', '2026-10-08 18:03:21', '2026-10-08 23:33:21', NULL, NULL, NULL, NULL, 1, 'Long leave', '2026-10-08 15:36:46', NULL),
(8, 'EMP0007', 'sk', 'kbdsahil9@gmail.com', '9878523698', '$2y$10$BS8rIrPCsgRtGDyNtj2ksuW08f3OkAiIbCDpPJnQ/CniSt2csVJ8a', 3, 4, NULL, NULL, '2023-01-10', NULL, NULL, NULL, NULL, 1, 1, '2026-10-05 14:28:59', '2026-10-08 12:44:08', '::1', 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, '2026-10-06 23:48:36', NULL, '2026-10-05 08:04:59', '2026-10-23 06:11:41', NULL, NULL, NULL, NULL, NULL, 1, 'Long leave', '2026-10-07 22:53:20', NULL),
(11, 'DIC-AUTO-001', 'Neha Upadhyay', 'neha.upadhyay.1@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Programe Execution)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(12, 'DIC-AUTO-002', 'Vikas Singh', 'vikas.singh.2@dic.local', NULL, '', 4, 13, NULL, 'Manager (Data Analyst)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(13, 'DIC-AUTO-003', 'Ankit Goel', 'ankit.goel.3@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (UI/UX Designer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(14, 'DIC-AUTO-004', 'SATYA PRAKASH SINGH', 'satya.prakash.singh.4@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Magento Development)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(15, 'DIC-AUTO-005', 'KUMARI ANURADHA VATSA', 'kumari.anuradha.vatsa.5@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Software/Magento Dev.)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(16, 'DIC-AUTO-006', 'Tapeesh Sharma', 'tapeesh.sharma.6@dic.local', NULL, '', 4, 13, NULL, 'Manager (Business Analytics)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(17, 'DIC-AUTO-007', 'Sailu Pandula', 'sailu.pandula.7@dic.local', NULL, '', 4, 13, NULL, 'Manager (Project Management)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(18, 'DIC-AUTO-008', 'KM SAKSHI SINGH', 'km.sakshi.singh.8@dic.local', NULL, '', 4, 13, NULL, 'Support System Executive', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(19, 'DIC-AUTO-009', 'Ramyash Rajbhar', 'ramyash.rajbhar.9@dic.local', NULL, '', 4, 13, NULL, 'Sr. Manager (Software Tester)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(20, 'DIC-AUTO-010', 'DHEERAJ KUMAR SINGH', 'dheeraj.kumar.singh.10@dic.local', NULL, '', 4, 13, NULL, 'Fullstack Developer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(21, 'DIC-AUTO-011', 'Harish Kumar', 'harish.kumar.11@dic.local', NULL, '', 4, 13, NULL, 'Manager (PHP Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(22, 'DIC-AUTO-012', 'Ritu Pandey', 'ritu.pandey.12@dic.local', NULL, '', 4, 13, NULL, 'Graphic Designer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(23, 'DIC-AUTO-013', 'Prerna Tawar', 'prerna.tawar.13@dic.local', NULL, '', 4, 13, NULL, 'Executive (Tech. Support)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(24, 'DIC-AUTO-014', 'Prerna Jakhar', 'prerna.jakhar.14@dic.local', NULL, '', 4, 13, NULL, 'Tech Support Executive', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(25, 'DIC-AUTO-015', 'Sangeeta', 'sangeeta.15@dic.local', NULL, '', 4, 13, NULL, 'Executive (Accounts & Finance)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(26, 'DIC-AUTO-016', 'Ajay Mittal', 'ajay.mittal.16@dic.local', NULL, '', 4, 13, NULL, 'Senior Executive (GST/Taxation)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(27, 'DIC-AUTO-017', 'Sunita Devi', 'sunita.devi.17@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(28, 'DIC-AUTO-018', 'Priti Sharma', 'priti.sharma.18@dic.local', NULL, '', 4, 13, NULL, 'Sr. Research Scientist', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(29, 'DIC-AUTO-019', 'Sunaina Singh', 'sunaina.singh.19@dic.local', NULL, '', 4, 13, NULL, 'Content Manager/Writer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(30, 'DIC-AUTO-020', 'Ankita Kaushik', 'ankita.kaushik.20@dic.local', NULL, '', 4, 13, NULL, 'Content Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(31, 'DIC-AUTO-021', 'Manish Singh', 'manish.singh.21@dic.local', NULL, '', 4, 13, NULL, 'Senior Executive (Onboarding & Seller Support)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(32, 'DIC-AUTO-022', 'Gaurav Kumar', 'gaurav.kumar.22@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Onboarding & Seller Support)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(33, 'DIC-AUTO-023', 'Swamini Sanjay Binsale', 'swamini.sanjay.binsale.23@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Onboarding & Seller Support)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(34, 'DIC-AUTO-024', 'Kishor Bhikanrao Karlekar', 'kishor.bhikanrao.karlekar.24@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Graphic Designing)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(35, 'DIC-AUTO-025', 'Ram Chandra Chaurasia', 'ram.chandra.chaurasia.25@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Frontend Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(36, 'DIC-AUTO-026', 'Jayshreyesh Kaushik', 'jayshreyesh.kaushik.26@dic.local', NULL, '', 4, 13, NULL, 'Content Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(37, 'DIC-AUTO-027', 'Himanshu Gupta', 'himanshu.gupta.27@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Mobile App. Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(38, 'DIC-AUTO-028', 'Shefali Girotra', 'shefali.girotra.28@dic.local', NULL, '', 4, 13, NULL, 'Content Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(39, 'DIC-AUTO-029', 'Sahil Kumar', 'sahil.kumar.29@dic.local', NULL, '', 4, 13, NULL, 'Executive', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(40, 'DIC-AUTO-030', 'Anish Singh', 'anish.singh.30@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (SEO)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(41, 'DIC-AUTO-031', 'Anish Kumar', 'anish.kumar.31@dic.local', NULL, '', 4, 13, NULL, 'Designer (Web/UI)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(42, 'DIC-AUTO-032', 'Lakshmi Narayanan S', 'lakshmi.narayanan.s.32@dic.local', NULL, '', 4, 13, NULL, 'Software Tester', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(43, 'DIC-AUTO-033', 'Karan Singh Bisht', 'karan.singh.bisht.33@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (PHP Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(44, 'DIC-AUTO-034', 'Manoj Kumar', 'manoj.kumar.34@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Customer Support)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(45, 'DIC-AUTO-035', 'Nitish Kumar Ojha', 'nitish.kumar.ojha.35@dic.local', NULL, '', 4, 13, NULL, 'Manager, Backend Developer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(46, 'DIC-AUTO-036', 'Rohit Sindhu', 'rohit.sindhu.36@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Content Management)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(47, 'DIC-AUTO-037', 'Jitender Chauhan', 'jitender.chauhan.37@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (System Administration)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(48, 'DIC-AUTO-038', 'ADITYA RAJ SINGH', 'aditya.raj.singh.38@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Maintenance & Tech Dev.)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(49, 'DIC-AUTO-039', 'Govind Sharma', 'govind.sharma.39@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(50, 'DIC-AUTO-040', 'Shilpi Kumari', 'shilpi.kumari.40@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (T)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(51, 'DIC-AUTO-041', 'Vikas Tomar', 'vikas.tomar.41@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Web Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(52, 'DIC-AUTO-042', 'Preeti Thakur', 'preeti.thakur.42@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (UI/UX Designer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(53, 'DIC-AUTO-043', 'Dipankar Sarkar', 'dipankar.sarkar.43@dic.local', NULL, '', 4, 13, NULL, 'Manager (PHP Web Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(54, 'DIC-AUTO-044', 'Bindu K S', 'bindu.k.s.44@dic.local', NULL, '', 4, 13, NULL, 'Sr. Manager (PHP Development)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(55, 'DIC-AUTO-045', 'Govind Ramchandra Bhelonde', 'govind.ramchandra.bhelonde.45@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Software Tester)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(56, 'DIC-AUTO-046', 'Jaya Hari Singh', 'jaya.hari.singh.46@dic.local', NULL, '', 4, 13, NULL, 'Mobile App. Developer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(57, 'DIC-AUTO-047', 'Gaurav Raval', 'gaurav.raval.47@dic.local', NULL, '', 4, 13, NULL, 'Manager (Web Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(58, 'DIC-AUTO-048', 'Rahul Gupta (Trigyn)', 'rahul.gupta..trigyn..48@dic.local', NULL, '', 4, 13, NULL, 'Sr. Technical Analyst/Developer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(59, 'DIC-AUTO-049', 'Anamika Karki', 'anamika.karki.49@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Project Coordination)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(60, 'DIC-AUTO-050', 'Aditya Joshi', 'aditya.joshi.50@dic.local', NULL, '', 4, 13, NULL, 'Dy. Manager (Web)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(61, 'DIC-AUTO-051', 'Abhinav Srivastava', 'abhinav.srivastava.51@dic.local', NULL, '', 4, 13, NULL, 'Marketing And Operation Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(62, 'DIC-AUTO-052', 'RAHUL PATTANASHETTI', 'rahul.pattanashetti.52@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Cloud Administration)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(63, 'DIC-AUTO-053', 'Prashant Kumar', 'prashant.kumar.53@dic.local', NULL, '', 4, 13, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(64, 'DIC-AUTO-054', 'Swapnil vyas', 'swapnil.vyas.54@dic.local', NULL, '', 4, 13, NULL, 'Marketing Executive', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(65, 'DIC-AUTO-055', 'Varalika', 'varalika.55@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager - Technical Support', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(66, 'DIC-AUTO-056', 'Vaishali', 'vaishali.56@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager – Program Execution', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(67, 'DIC-AUTO-057', 'SAURABH KATYAL', 'saurabh.katyal.57@dic.local', NULL, '', 4, 13, NULL, 'General Manager - Product Cum Project', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(68, 'DIC-AUTO-058', 'Medoju Shiva Teja', 'medoju.shiva.teja.58@dic.local', NULL, '', 4, 13, NULL, 'Junior Developer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:40:00', '2026-10-07 14:58:10', '2026-10-06 23:34:27', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(72, 'DIC-320', 'Neha Upadhyay', '....320@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Programe Execution)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(73, 'DIC-542', 'Tapeesh Sharma', '....542@dic.local', NULL, '', 4, 13, NULL, 'Manager (Business Analytics)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(74, 'DIC-328', 'Sailu Pandula', '....328@dic.local', NULL, '', 4, 13, NULL, 'Manager (Project Management)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(75, 'DIC-558', 'Km Sakshi Singh', '....558@dic.local', NULL, '', 4, 13, NULL, 'Tech Support Executive', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(76, 'DIC-451', 'Dheeraj Kumar Singh', '....451@dic.local', NULL, '', 4, 13, NULL, 'Fullstack Developer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(77, 'DIC-361', 'Harish Kumar', '....361@dic.local', NULL, '', 4, 13, NULL, 'Manager (PHP Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(78, 'DIC-305', 'Ritu Pandey', '....305@dic.local', NULL, '', 4, 13, NULL, 'Graphic Designer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(79, 'DIC-578', 'Prerna Tawar', '....578@dic.local', NULL, '', 4, 13, NULL, 'Executive (Tech. Support)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(80, 'DIC-582', 'Ankit Jain', '....582@dic.local', NULL, '', 4, 13, NULL, 'Product Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-08 18:16:52', '2026-10-08 23:46:52', NULL, NULL, NULL, NULL, 1, 'Long leave', '2026-10-08 15:35:41', NULL),
(81, 'DIC-610', 'Prerna Jakhar', '....610@dic.local', NULL, '', 4, 13, NULL, 'Tech Support Executive', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(82, 'DIC-541', 'Vikas Singh', '....541@dic.local', NULL, '', 4, 13, NULL, 'Manager (Data Analyst)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(83, 'DIC-395', 'Ankit Goel', '....395@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (UI/UX Designer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(84, 'DIC-492', 'Satya Prakash Singh', '....492@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Magento Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(85, 'DIC-431', 'Kumari Anuradha Vatsa', '....431@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Software/Magento Dev.)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(86, 'DIC-203', 'Ramyash Rajbhar', '....203@dic.local', NULL, '', 4, 13, NULL, 'Sr. Manager (Software Tester)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(87, 'DIC-455', 'Sangeeta', '....455@dic.local', NULL, '', 4, 13, NULL, 'Executive (Accounts & Finance)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(88, 'DIC-458', 'Ajay Mittal', '....458@dic.local', NULL, '', 4, 13, NULL, 'Senior Executive (GST/Taxation)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(89, 'DIC-326', 'Sunita Devi', '....326@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(90, 'DIC-R062', 'Priti Sharma', '.....062@dic.local', NULL, '', 4, 13, NULL, 'Sr. Research Scientist', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-12 07:13:46', NULL, NULL, NULL, NULL, NULL, 1, 'Hidden from Excel sheet', '2026-10-12 12:43:46', NULL),
(91, 'DIC-449', 'Sumitra', '....449@dic.local', NULL, '', 4, 13, NULL, 'Content Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-08 18:03:21', '2026-10-08 23:33:21', NULL, NULL, NULL, NULL, 1, 'Long leave', '2026-10-08 15:39:54', NULL),
(92, 'DIC-440', 'Sunaina Singh', '....440@dic.local', NULL, '', 4, 13, NULL, 'Content Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(93, 'DIC-442', 'Ankita Kaushik', '....442@dic.local', NULL, '', 4, 13, NULL, 'Content Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(94, 'DIC-499', 'Manish Singh', '....499@dic.local', NULL, '', 4, 13, NULL, 'Sr. Executive (Onboarding & Seller Support)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(95, 'DIC-462', 'Gaurav Kumar', '....462@dic.local', NULL, '', 4, 13, NULL, 'Executive (Onboarding & Seller Support)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(96, 'DIC-454', 'Swamini Sanjay Binsale', '....454@dic.local', NULL, '', 4, 13, NULL, 'Executive (Onboarding and Seller Support)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(97, 'DIC-423', 'Kishor Bhikanrao Karlekar', '....423@dic.local', NULL, '', 4, 13, NULL, 'Graphics Designer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(98, 'DIC-311', 'Ram Chandra Chaurasia', '....311@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Frontend Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(99, 'DIC-416', 'Jayshreyesh Kaushik', '....416@dic.local', NULL, '', 4, 13, NULL, 'Content Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(100, 'DIC-318', 'Himanshu Gupta', '....318@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Mobile App. Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(101, 'DIC-315', 'Shefali Girotra', '....315@dic.local', NULL, '', 4, 13, NULL, 'Content Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(102, 'DIC-366', 'Sahil Kumar', '....366@dic.local', NULL, '', 4, 13, NULL, 'Executive', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-08 10:10:12', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(103, 'DIC-393', 'Anish Singh', '....393@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (SEO)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(104, 'DIC-425', 'Anish Kumar', '....425@dic.local', NULL, '', 4, 13, NULL, 'Designer (Web/UI)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(105, 'DIC-430', 'Lakshmi Narayanan S', '....430@dic.local', NULL, '', 4, 13, NULL, 'Software Tester', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(106, 'DIC-383', 'Karan Singh Bisht', '....383@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (PHP Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(107, 'DIC-456', 'Manoj Kumar', '....456@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Customer Support)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(108, 'DIC-443', 'Ritu', '....443@dic.local', NULL, '', 4, 13, NULL, 'Graphics Designer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(109, 'DIC-360', 'Govind Sharma', '....360@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(110, 'DIC-357', 'Dipankar Sarkar', '....357@dic.local', NULL, '', 4, 13, NULL, 'Manager (PHP Web Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(111, 'DIC-401', 'Bindu K S', '....401@dic.local', NULL, '', 4, 13, NULL, 'Sr. Manager (PHP Development)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(112, 'DIC-428', 'Govind Ramchandra Bhelonde', '....428@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Software Tester)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(113, 'DIC-307', 'Jaya Hari Singh', '....307@dic.local', NULL, '', 4, 13, NULL, 'Mobile App. Developer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(114, 'DIC-364', 'Gaurav Raval', '....364@dic.local', NULL, '', 4, 13, NULL, 'Manager (Web Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(115, 'DIC-420', 'Anamika Karki', '....420@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Project Coordination)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(116, 'DIC-595', 'Aditya Joshi', '....595@dic.local', NULL, '', 4, 13, NULL, 'Dy. Manager (Web)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(117, 'DIC-604', 'Abhinav Srivastava', '....604@dic.local', NULL, '', 4, 13, NULL, 'Manager Marketing', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(118, 'DIC-583', 'Brijendra Singh', '....583@dic.local', NULL, '', 4, 13, NULL, 'Product Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(119, 'DIC-457', 'Nitish Kumar Ojha', '....457@dic.local', NULL, '', 4, 13, NULL, 'Manager, Backend Developer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(120, 'DIC-523', 'Rohit Sindhu', '....523@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Content Management)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(121, 'DIC-566', 'Jitender Chauhan', '....566@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (System Administration)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(122, 'DIC-545', 'Aditya Raj Singh', '....545@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Maintenance & Tech Dev.)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(123, 'DIC-485', 'Jatinder Singh Bhambra', '....485@dic.local', NULL, '', 4, 13, NULL, 'Tech. Manager', NULL, NULL, NULL, NULL, NULL, 0, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-08 17:58:16', '2026-10-08 23:28:16', NULL, NULL, NULL, NULL, 1, 'Long leave', '2026-10-08 15:36:08', NULL),
(124, 'DIC-410', 'Mohit Pargai', '....410@dic.local', NULL, '', 4, 13, NULL, 'Technical Support', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(125, 'DIC-374', 'Shilpi Kumari', '....374@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (T)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(126, 'DIC-556', 'Vanshika Lamba', '....556@dic.local', NULL, '', 4, 13, NULL, 'Manager (Dashboard Data Analytics)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(127, 'DIC-310', 'Vikas Tomar', '....310@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Web Developer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(128, 'DIC-415', 'Preeti Thakur', '....415@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (UI/UX Designer)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(129, 'DIC-502', 'Neeraj Yadav', '....502@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager - Business Development', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(130, 'DIC-498', 'Meenakshi Gautam', '....498@dic.local', NULL, '', 4, 13, NULL, 'Executive - Business Development', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(131, 'DIC-501', 'Laxmi Gurung', '....501@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Awareness & Communication)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(132, 'DIC-487', 'Nishant Sharma', '....487@dic.local', NULL, '', 4, 13, NULL, 'Manager (Qa)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(133, 'DIC-504', 'Ankita Kumari', '....504@dic.local', NULL, '', 4, 13, NULL, 'Senior Manager (Mobile Development)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(134, 'DIC-507', 'Abhishek Kumar', '....507@dic.local', NULL, '', 4, 13, NULL, 'Deputy General Manager - Data Analyst', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(135, 'DIC-481', 'Sunder Lal Samota', '....481@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Frontend Development)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(136, 'DIC-479', 'Barkha Rani', '....479@dic.local', NULL, '', 4, 13, NULL, 'Deputy General Manager (Backend Development)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(137, 'DIC-510', 'Mohd Junaid', '....510@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(138, 'DIC-483', 'Pooja Gupta', '....483@dic.local', NULL, '', 4, 13, NULL, 'General Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(139, 'DIC-490', 'Priyadarshini Dey', '....490@dic.local', NULL, '', 4, 13, NULL, 'Deputy General Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(140, 'DIC-540', 'Abhay Kumar Singh', '....540@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Tech. Support)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL);
INSERT INTO `users` (`id`, `employee_code`, `full_name`, `email`, `mobile`, `password_hash`, `role_id`, `department_id`, `manager_id`, `designation`, `joining_date`, `avatar`, `date_of_birth`, `address`, `emergency_contact`, `is_active`, `is_email_verified`, `email_verified_at`, `last_login_at`, `last_login_ip`, `failed_login_attempts`, `locked_until`, `theme`, `timezone`, `language`, `two_factor_enabled`, `two_factor_secret`, `remember_token`, `password_changed_at`, `created_by`, `created_at`, `updated_at`, `deleted_at`, `blood_group`, `emergency_contact_name`, `emergency_contact_phone`, `emergency_contact_relation`, `is_attendance_hidden`, `attendance_hidden_reason`, `attendance_hidden_at`, `org_emp_code`) VALUES
(141, 'DIC-538', 'Merlin Arul Rajan', '....538@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Tech. Support)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(142, 'DIC-NeGD-080', 'Prashant Kumar', '.....e...080@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(143, 'DIC-NeGD-229', 'Shashank Tayal', '.....e...229@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager (Development)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(144, 'DIC-589', 'Mritunjay', '....589@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager - Digital Marketing', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(145, 'DIC-323', 'Pratap Narayan', '....323@dic.local', NULL, '', 4, 13, NULL, 'Manager (Programme Management)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(146, 'DIC-306', 'Bidwan Kishore Raymohapatra', '....306@dic.local', NULL, '', 4, 13, NULL, 'Manager (Project Management)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(147, 'DIC-543', 'Shivalika Dev', '....543@dic.local', NULL, '', 4, 13, NULL, 'Manager - Business Analytics', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:27:42', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(148, 'DIC-544', 'Babita Arora', '....544@dic.local', NULL, '', 4, 13, NULL, 'Manager - UI/UX Designing', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:26:06', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(149, 'DIC-525', 'Athira Babu', '....525@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Frontend & Backend Dev.)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:26:06', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(150, 'DIC-527', 'Mohit Kumar', '....527@dic.local', NULL, '', 4, 13, NULL, 'Assistant Manager (Qa Testing)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:26:06', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(151, 'DIC-614', 'Kajal Mishra', '....614@dic.local', NULL, '', 4, 13, NULL, 'IT Support Engineer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:26:06', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(152, 'DIC-616', 'Sonali Kumari', '....616@dic.local', NULL, '', 4, 13, NULL, 'Front End Developer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:26:06', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(153, 'DIC-617', 'Ashu Sood', '....617@dic.local', NULL, '', 4, 13, NULL, 'IT Support Engineer (Senior Manager)', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:26:06', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(154, 'DIC-619', 'Aishwarya Singh', '....619@dic.local', NULL, '', 4, 13, NULL, 'Front-End Developer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:26:06', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(155, 'DIC-613', 'Simran Joshi', '....613@dic.local', NULL, '', 4, 13, NULL, 'Business Analyst', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:26:06', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(156, 'DIC-627', 'Sonam Srivastava', '....627@dic.local', NULL, '', 4, 13, NULL, '', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:26:06', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(157, 'DIC-629', 'Sagar Chauhan', '....629@dic.local', NULL, '', 4, 13, NULL, '', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:26:06', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(158, 'DIC-624', 'Swapnil vyas', '....624@dic.local', NULL, '', 4, 13, NULL, 'Marketing Executive', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(159, 'DIC-625', 'Varalika', '....625@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager - Technical Support', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(160, 'DIC-626', 'Vaishali', '....626@dic.local', NULL, '', 4, 13, NULL, 'Deputy Manager – Program Execution', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', '2026-10-07 20:26:06', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(161, 'DIC-621', 'Saurabh Katyal', '....621@dic.local', NULL, '', 4, 13, NULL, 'General Manager - Product Cum Project', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-07 14:58:10', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(162, 'DIC-622', 'Medoju Shiva Teja', '....622@dic.local', NULL, '', 4, 13, NULL, 'Junior Developer', NULL, NULL, NULL, NULL, NULL, 1, 1, '2026-10-07 20:28:10', NULL, NULL, 0, NULL, 'light', 'Asia/Kolkata', 'en', 0, NULL, NULL, NULL, NULL, '2026-10-06 17:53:46', '2026-10-08 18:01:33', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_dashboard_permissions`
--

CREATE TABLE `user_dashboard_permissions` (
  `user_id` int(11) NOT NULL,
  `section_key` varchar(50) NOT NULL,
  `is_allowed` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_dashboard_permissions`
--

INSERT INTO `user_dashboard_permissions` (`user_id`, `section_key`, `is_allowed`) VALUES
(8, 'activity-feeds', 1),
(8, 'charts-row-1', 1),
(8, 'charts-row-2', 1),
(8, 'finance-payroll', 1),
(8, 'quick-access', 1),
(8, 'system-activity', 1),
(8, 'tasks-performers', 1),
(8, 'user-login-stats', 1);

-- --------------------------------------------------------

--
-- Table structure for table `user_dashboard_settings`
--

CREATE TABLE `user_dashboard_settings` (
  `user_id` int(11) NOT NULL,
  `mode` enum('inherit','custom') DEFAULT 'inherit',
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_dashboard_settings`
--

INSERT INTO `user_dashboard_settings` (`user_id`, `mode`, `updated_at`) VALUES
(8, 'custom', '2026-10-07 00:41:32');

-- --------------------------------------------------------

--
-- Table structure for table `user_shifts`
--

CREATE TABLE `user_shifts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `shift_id` int(11) NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_shifts`
--

INSERT INTO `user_shifts` (`id`, `user_id`, `shift_id`, `effective_from`, `effective_to`, `assigned_by`, `notes`, `created_at`) VALUES
(1, 117, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(2, 88, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(4, 104, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(6, 83, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(7, 80, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(8, 93, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(9, 111, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(10, 76, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(11, 110, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(12, 95, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(13, 114, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(14, 112, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(15, 109, 1, '2026-10-07', '2026-10-12', 1, NULL, '2026-10-07 23:34:47'),
(16, 77, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(17, 100, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(18, 123, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(19, 113, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(20, 99, 1, '2026-10-07', '2026-10-12', 1, NULL, '2026-10-07 23:34:47'),
(21, 121, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(22, 106, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(23, 5, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(24, 97, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(25, 75, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(26, 85, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(27, 105, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(28, 94, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(29, 107, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(30, 162, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(31, 72, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(32, 119, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(33, 142, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(34, 128, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(35, 81, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(36, 79, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(37, 90, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(38, 98, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(39, 86, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(40, 108, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(41, 78, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(42, 120, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(43, 6, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(44, 102, 1, '2026-10-07', '2026-10-12', 1, NULL, '2026-10-07 23:34:47'),
(45, 1, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(46, 74, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(47, 87, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(48, 84, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(49, 161, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(50, 101, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(51, 125, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(52, 8, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(53, 91, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(54, 92, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(55, 89, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(56, 96, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(57, 158, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(58, 73, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(59, 159, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(60, 82, 1, '2026-10-07', NULL, 1, NULL, '2026-10-07 23:34:47'),
(62, 109, 4, '2026-10-13', '2026-10-20', 1, 'jay', '2026-10-13 15:35:57'),
(63, 102, 4, '2026-10-13', '2026-10-20', 1, 'jay', '2026-10-13 15:35:57'),
(64, 99, 4, '2026-10-13', NULL, 1, NULL, '2026-10-13 15:36:17');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `about_milestones`
--
ALTER TABLE `about_milestones`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `about_page_settings`
--
ALTER TABLE `about_page_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `about_team`
--
ALTER TABLE `about_team`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `about_values`
--
ALTER TABLE `about_values`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_action` (`action_type`);

--
-- Indexes for table `admin_password_resets`
--
ALTER TABLE `admin_password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_token` (`reset_token`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_publish` (`publish_at`);

--
-- Indexes for table `announcement_views`
--
ALTER TABLE `announcement_views`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_ann_user` (`announcement_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `application_history`
--
ALTER TABLE `application_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `changed_by` (`changed_by`),
  ADD KEY `idx_app` (`application_id`);

--
-- Indexes for table `assignees`
--
ALTER TABLE `assignees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_user_date` (`user_id`,`attendance_date`),
  ADD KEY `idx_date` (`attendance_date`),
  ADD KEY `idx_user_date` (`user_id`,`attendance_date`);

--
-- Indexes for table `attendance_holidays`
--
ALTER TABLE `attendance_holidays`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `holiday_date` (`holiday_date`);

--
-- Indexes for table `attendance_imports`
--
ALTER TABLE `attendance_imports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `attendance_leave_requests`
--
ALTER TABLE `attendance_leave_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `attendance_regularizations`
--
ALTER TABLE `attendance_regularizations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_user_date` (`user_id`,`attendance_date`);

--
-- Indexes for table `attendance_report_history`
--
ALTER TABLE `attendance_report_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_dates` (`date_from`,`date_to`);

--
-- Indexes for table `attendance_report_settings`
--
ALTER TABLE `attendance_report_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_module` (`module`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_entity` (`entity_type`,`entity_id`);

--
-- Indexes for table `blog_page_settings`
--
ALTER TABLE `blog_page_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `blog_posts`
--
ALTER TABLE `blog_posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `author_id` (`author_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_published` (`published_at`),
  ADD KEY `idx_category` (`category`);

--
-- Indexes for table `blog_settings`
--
ALTER TABLE `blog_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `idx_group` (`setting_group`);

--
-- Indexes for table `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_start` (`start_datetime`);

--
-- Indexes for table `careers_page_settings`
--
ALTER TABLE `careers_page_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `chat_members`
--
ALTER TABLE `chat_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_room_user` (`room_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_room` (`room_id`,`created_at`);

--
-- Indexes for table `chat_rooms`
--
ALTER TABLE `chat_rooms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `chat_typing`
--
ALTER TABLE `chat_typing`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_room_user` (`room_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_read` (`is_read`);

--
-- Indexes for table `contact_page_settings`
--
ALTER TABLE `contact_page_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `dashboard_sections`
--
ALTER TABLE `dashboard_sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `section_key` (`section_key`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_to_email` (`to_email`),
  ADD KEY `idx_type` (`email_type`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `email_templates`
--
ALTER TABLE `email_templates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `template_key` (`template_key`);

--
-- Indexes for table `email_verifications`
--
ALTER TABLE `email_verifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `employee_activities`
--
ALTER TABLE `employee_activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `employee_id_cards`
--
ALTER TABLE `employee_id_cards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `card_number` (`card_number`);

--
-- Indexes for table `employee_notes`
--
ALTER TABLE `employee_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `employee_onboarding`
--
ALTER TABLE `employee_onboarding`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `employee_onboarding_progress`
--
ALTER TABLE `employee_onboarding_progress`
  ADD PRIMARY KEY (`id`),
  ADD KEY `onboarding_id` (`onboarding_id`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `faq_page_settings`
--
ALTER TABLE `faq_page_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `holiday_date` (`holiday_date`),
  ADD KEY `idx_year` (`year`);

--
-- Indexes for table `homepage_blocks`
--
ALTER TABLE `homepage_blocks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `block_key` (`block_key`);

--
-- Indexes for table `homepage_media`
--
ALTER TABLE `homepage_media`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `media_key` (`media_key`);

--
-- Indexes for table `homepage_sections`
--
ALTER TABLE `homepage_sections`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `homepage_settings`
--
ALTER TABLE `homepage_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `homepage_theme`
--
ALTER TABLE `homepage_theme`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `homepage_videos`
--
ALTER TABLE `homepage_videos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_active_sort` (`is_active`,`sort_order`);

--
-- Indexes for table `interviews`
--
ALTER TABLE `interviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `interviewer_id` (`interviewer_id`),
  ADD KEY `idx_app` (`application_id`),
  ADD KEY `idx_date` (`scheduled_at`);

--
-- Indexes for table `job_alerts`
--
ALTER TABLE `job_alerts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_email` (`email`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_freq` (`frequency`),
  ADD KEY `idx_dept` (`department_id`);

--
-- Indexes for table `job_alert_logs`
--
ALTER TABLE `job_alert_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_alert` (`alert_id`),
  ADD KEY `idx_job` (`job_id`);

--
-- Indexes for table `job_applications`
--
ALTER TABLE `job_applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `application_code` (`application_code`),
  ADD KEY `reviewed_by` (`reviewed_by`),
  ADD KEY `idx_job` (`job_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_applied` (`created_at`);

--
-- Indexes for table `job_openings`
--
ALTER TABLE `job_openings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `job_code` (`job_code`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `posted_by` (`posted_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_posted` (`posted_at`),
  ADD KEY `idx_location` (`location`);

--
-- Indexes for table `knowledge_base`
--
ALTER TABLE `knowledge_base`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `created_by` (`created_by`);
ALTER TABLE `knowledge_base` ADD FULLTEXT KEY `ft_search` (`title`,`content`);

--
-- Indexes for table `leave_balance`
--
ALTER TABLE `leave_balance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_user_type_year` (`user_id`,`leave_type_id`,`year`),
  ADD KEY `leave_type_id` (`leave_type_id`);

--
-- Indexes for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `leave_type_id` (`leave_type_id`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_dates` (`from_date`,`to_date`);

--
-- Indexes for table `leave_types`
--
ALTER TABLE `leave_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_unread` (`user_id`,`is_read`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `notification_settings`
--
ALTER TABLE `notification_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_user_event` (`user_id`,`event_type`);

--
-- Indexes for table `offer_activity`
--
ALTER TABLE `offer_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_offer` (`offer_id`);

--
-- Indexes for table `offer_letters`
--
ALTER TABLE `offer_letters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `offer_number` (`offer_number`),
  ADD KEY `template_id` (`template_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `offer_templates`
--
ALTER TABLE `offer_templates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `onboarding_templates`
--
ALTER TABLE `onboarding_templates`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `onboarding_template_tasks`
--
ALTER TABLE `onboarding_template_tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `template_id` (`template_id`);

--
-- Indexes for table `otp_tokens`
--
ALTER TABLE `otp_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `payroll_runs`
--
ALTER TABLE `payroll_runs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_month_year` (`month`,`year`),
  ADD UNIQUE KEY `run_code` (`run_code`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `payslips`
--
ALTER TABLE `payslips`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payslip_number` (`payslip_number`),
  ADD KEY `idx_user_month` (`user_id`,`year`,`month`),
  ADD KEY `idx_payroll_run` (`payroll_run_id`);

--
-- Indexes for table `payslip_items`
--
ALTER TABLE `payslip_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payslip` (`payslip_id`);

--
-- Indexes for table `pdf_report_presets`
--
ALTER TABLE `pdf_report_presets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_module` (`module`);

--
-- Indexes for table `priorities`
--
ALTER TABLE `priorities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `project_code` (`project_code`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `manager_id` (`manager_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_dates` (`start_date`,`end_date`);

--
-- Indexes for table `project_activity`
--
ALTER TABLE `project_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_project` (`project_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `project_members`
--
ALTER TABLE `project_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_project_user` (`project_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `recurring_tasks`
--
ALTER TABLE `recurring_tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `template_id` (`template_id`),
  ADD KEY `assigned_to` (`assigned_to`),
  ADD KEY `idx_next_run` (`next_run_at`,`is_active`);

--
-- Indexes for table `regularization_requests`
--
ALTER TABLE `regularization_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `permission_id` (`permission_id`);

--
-- Indexes for table `salary_components`
--
ALTER TABLE `salary_components`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `salary_structures`
--
ALTER TABLE `salary_structures`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `salary_structure_items`
--
ALTER TABLE `salary_structure_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `component_id` (`component_id`),
  ADD KEY `idx_structure` (`structure_id`);

--
-- Indexes for table `shifts`
--
ALTER TABLE `shifts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `shift_code` (`shift_code`);

--
-- Indexes for table `sidebar_groups`
--
ALTER TABLE `sidebar_groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `group_key` (`group_key`);

--
-- Indexes for table `sidebar_items`
--
ALTER TABLE `sidebar_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_group` (`group_id`);

--
-- Indexes for table `sidebar_permission_rules`
--
ALTER TABLE `sidebar_permission_rules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `rule_key` (`rule_key`);

--
-- Indexes for table `sidebar_settings`
--
ALTER TABLE `sidebar_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `site_nav_links`
--
ALTER TABLE `site_nav_links`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_parent` (`parent_id`),
  ADD KEY `idx_sort` (`sort_order`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `statuses`
--
ALTER TABLE `statuses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `system_pages`
--
ALTER TABLE `system_pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `tags`
--
ALTER TABLE `tags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `task_id` (`task_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `priority_id` (`priority_id`),
  ADD KEY `status_id` (`status_id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `idx_project` (`project_id`),
  ADD KEY `idx_parent` (`parent_task_id`),
  ADD KEY `idx_progress` (`progress`),
  ADD KEY `idx_completed` (`completed_at`),
  ADD KEY `idx_due_date` (`due_date`),
  ADD KEY `idx_archived` (`is_archived`),
  ADD KEY `idx_assignee_status` (`assignee_id`,`status_id`);

--
-- Indexes for table `task_assignees`
--
ALTER TABLE `task_assignees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_task_user` (`task_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `task_attachments`
--
ALTER TABLE `task_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_task` (`task_id`);

--
-- Indexes for table `task_comments`
--
ALTER TABLE `task_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `parent_comment_id` (`parent_comment_id`),
  ADD KEY `idx_task` (`task_id`);

--
-- Indexes for table `task_status_history`
--
ALTER TABLE `task_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `changed_by` (`changed_by`),
  ADD KEY `idx_task` (`task_id`);

--
-- Indexes for table `task_subtasks`
--
ALTER TABLE `task_subtasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_task_id` (`parent_task_id`),
  ADD KEY `assigned_to` (`assigned_to`);

--
-- Indexes for table `task_tags`
--
ALTER TABLE `task_tags`
  ADD PRIMARY KEY (`task_id`,`tag_id`),
  ADD KEY `tag_id` (`tag_id`);

--
-- Indexes for table `task_templates`
--
ALTER TABLE `task_templates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `task_time_logs`
--
ALTER TABLE `task_time_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_task` (`task_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `task_watchers`
--
ALTER TABLE `task_watchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_task_user` (`task_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `time_entries`
--
ALTER TABLE `time_entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_task` (`task_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_active` (`ended_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `employee_code` (`employee_code`),
  ADD KEY `manager_id` (`manager_id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_role` (`role_id`),
  ADD KEY `idx_dept` (`department_id`),
  ADD KEY `idx_org_code` (`org_emp_code`);

--
-- Indexes for table `user_dashboard_permissions`
--
ALTER TABLE `user_dashboard_permissions`
  ADD PRIMARY KEY (`user_id`,`section_key`);

--
-- Indexes for table `user_dashboard_settings`
--
ALTER TABLE `user_dashboard_settings`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `user_shifts`
--
ALTER TABLE `user_shifts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_shift` (`shift_id`),
  ADD KEY `idx_dates` (`effective_from`,`effective_to`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `about_milestones`
--
ALTER TABLE `about_milestones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `about_team`
--
ALTER TABLE `about_team`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `about_values`
--
ALTER TABLE `about_values`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admin_password_resets`
--
ALTER TABLE `admin_password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `announcement_views`
--
ALTER TABLE `announcement_views`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `application_history`
--
ALTER TABLE `application_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `assignees`
--
ALTER TABLE `assignees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2275;

--
-- AUTO_INCREMENT for table `attendance_holidays`
--
ALTER TABLE `attendance_holidays`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `attendance_imports`
--
ALTER TABLE `attendance_imports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `attendance_leave_requests`
--
ALTER TABLE `attendance_leave_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `attendance_regularizations`
--
ALTER TABLE `attendance_regularizations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `attendance_report_history`
--
ALTER TABLE `attendance_report_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=129;

--
-- AUTO_INCREMENT for table `blog_posts`
--
ALTER TABLE `blog_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `blog_settings`
--
ALTER TABLE `blog_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `calendar_events`
--
ALTER TABLE `calendar_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `chat_members`
--
ALTER TABLE `chat_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `chat_rooms`
--
ALTER TABLE `chat_rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `chat_typing`
--
ALTER TABLE `chat_typing`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dashboard_sections`
--
ALTER TABLE `dashboard_sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_templates`
--
ALTER TABLE `email_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `email_verifications`
--
ALTER TABLE `email_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `employee_activities`
--
ALTER TABLE `employee_activities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_id_cards`
--
ALTER TABLE `employee_id_cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `employee_notes`
--
ALTER TABLE `employee_notes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_onboarding`
--
ALTER TABLE `employee_onboarding`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `employee_onboarding_progress`
--
ALTER TABLE `employee_onboarding_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `holidays`
--
ALTER TABLE `holidays`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `homepage_blocks`
--
ALTER TABLE `homepage_blocks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `homepage_media`
--
ALTER TABLE `homepage_media`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `homepage_sections`
--
ALTER TABLE `homepage_sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `homepage_settings`
--
ALTER TABLE `homepage_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `homepage_videos`
--
ALTER TABLE `homepage_videos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `interviews`
--
ALTER TABLE `interviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `job_alerts`
--
ALTER TABLE `job_alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `job_alert_logs`
--
ALTER TABLE `job_alert_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `job_applications`
--
ALTER TABLE `job_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `job_openings`
--
ALTER TABLE `job_openings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `knowledge_base`
--
ALTER TABLE `knowledge_base`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `leave_balance`
--
ALTER TABLE `leave_balance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `leave_requests`
--
ALTER TABLE `leave_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `leave_types`
--
ALTER TABLE `leave_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `login_logs`
--
ALTER TABLE `login_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `notification_settings`
--
ALTER TABLE `notification_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `offer_activity`
--
ALTER TABLE `offer_activity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `offer_letters`
--
ALTER TABLE `offer_letters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `offer_templates`
--
ALTER TABLE `offer_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `onboarding_templates`
--
ALTER TABLE `onboarding_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `onboarding_template_tasks`
--
ALTER TABLE `onboarding_template_tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `otp_tokens`
--
ALTER TABLE `otp_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payroll_runs`
--
ALTER TABLE `payroll_runs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payslips`
--
ALTER TABLE `payslips`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payslip_items`
--
ALTER TABLE `payslip_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `pdf_report_presets`
--
ALTER TABLE `pdf_report_presets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `priorities`
--
ALTER TABLE `priorities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `project_activity`
--
ALTER TABLE `project_activity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `project_members`
--
ALTER TABLE `project_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `recurring_tasks`
--
ALTER TABLE `recurring_tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `regularization_requests`
--
ALTER TABLE `regularization_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `salary_components`
--
ALTER TABLE `salary_components`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `salary_structures`
--
ALTER TABLE `salary_structures`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `salary_structure_items`
--
ALTER TABLE `salary_structure_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `shifts`
--
ALTER TABLE `shifts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `sidebar_groups`
--
ALTER TABLE `sidebar_groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `sidebar_items`
--
ALTER TABLE `sidebar_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=79;

--
-- AUTO_INCREMENT for table `sidebar_permission_rules`
--
ALTER TABLE `sidebar_permission_rules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1105;

--
-- AUTO_INCREMENT for table `site_nav_links`
--
ALTER TABLE `site_nav_links`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `site_settings`
--
ALTER TABLE `site_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `statuses`
--
ALTER TABLE `statuses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `system_pages`
--
ALTER TABLE `system_pages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=126;

--
-- AUTO_INCREMENT for table `tags`
--
ALTER TABLE `tags`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `task_assignees`
--
ALTER TABLE `task_assignees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_attachments`
--
ALTER TABLE `task_attachments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_comments`
--
ALTER TABLE `task_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_status_history`
--
ALTER TABLE `task_status_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `task_subtasks`
--
ALTER TABLE `task_subtasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_templates`
--
ALTER TABLE `task_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_time_logs`
--
ALTER TABLE `task_time_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_watchers`
--
ALTER TABLE `task_watchers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `time_entries`
--
ALTER TABLE `time_entries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=163;

--
-- AUTO_INCREMENT for table `user_shifts`
--
ALTER TABLE `user_shifts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `announcement_views`
--
ALTER TABLE `announcement_views`
  ADD CONSTRAINT `announcement_views_ibfk_1` FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `announcement_views_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `application_history`
--
ALTER TABLE `application_history`
  ADD CONSTRAINT `application_history_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `job_applications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `application_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `blog_posts`
--
ALTER TABLE `blog_posts`
  ADD CONSTRAINT `blog_posts_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD CONSTRAINT `calendar_events_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `chat_members`
--
ALTER TABLE `chat_members`
  ADD CONSTRAINT `chat_members_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `chat_rooms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `chat_rooms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_messages_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_rooms`
--
ALTER TABLE `chat_rooms`
  ADD CONSTRAINT `chat_rooms_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `chat_typing`
--
ALTER TABLE `chat_typing`
  ADD CONSTRAINT `chat_typing_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `chat_rooms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_typing_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `email_verifications`
--
ALTER TABLE `email_verifications`
  ADD CONSTRAINT `email_verifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_activities`
--
ALTER TABLE `employee_activities`
  ADD CONSTRAINT `employee_activities_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_id_cards`
--
ALTER TABLE `employee_id_cards`
  ADD CONSTRAINT `employee_id_cards_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `interviews`
--
ALTER TABLE `interviews`
  ADD CONSTRAINT `interviews_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `job_applications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `interviews_ibfk_2` FOREIGN KEY (`interviewer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `job_alert_logs`
--
ALTER TABLE `job_alert_logs`
  ADD CONSTRAINT `job_alert_logs_ibfk_1` FOREIGN KEY (`alert_id`) REFERENCES `job_alerts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `job_alert_logs_ibfk_2` FOREIGN KEY (`job_id`) REFERENCES `job_openings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `job_applications`
--
ALTER TABLE `job_applications`
  ADD CONSTRAINT `job_applications_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `job_openings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `job_applications_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `job_openings`
--
ALTER TABLE `job_openings`
  ADD CONSTRAINT `job_openings_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `job_openings_ibfk_2` FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `knowledge_base`
--
ALTER TABLE `knowledge_base`
  ADD CONSTRAINT `knowledge_base_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `leave_balance`
--
ALTER TABLE `leave_balance`
  ADD CONSTRAINT `leave_balance_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leave_balance_ibfk_2` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD CONSTRAINT `leave_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leave_requests_ibfk_2` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`),
  ADD CONSTRAINT `leave_requests_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD CONSTRAINT `login_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notification_settings`
--
ALTER TABLE `notification_settings`
  ADD CONSTRAINT `notification_settings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `offer_letters`
--
ALTER TABLE `offer_letters`
  ADD CONSTRAINT `offer_letters_ibfk_1` FOREIGN KEY (`template_id`) REFERENCES `offer_templates` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `offer_letters_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `offer_templates`
--
ALTER TABLE `offer_templates`
  ADD CONSTRAINT `offer_templates_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payroll_runs`
--
ALTER TABLE `payroll_runs`
  ADD CONSTRAINT `payroll_runs_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payslips`
--
ALTER TABLE `payslips`
  ADD CONSTRAINT `payslips_ibfk_1` FOREIGN KEY (`payroll_run_id`) REFERENCES `payroll_runs` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payslips_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payslip_items`
--
ALTER TABLE `payslip_items`
  ADD CONSTRAINT `payslip_items_ibfk_1` FOREIGN KEY (`payslip_id`) REFERENCES `payslips` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `projects`
--
ALTER TABLE `projects`
  ADD CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `projects_ibfk_2` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `project_activity`
--
ALTER TABLE `project_activity`
  ADD CONSTRAINT `project_activity_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `project_activity_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `project_members`
--
ALTER TABLE `project_members`
  ADD CONSTRAINT `project_members_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `project_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `recurring_tasks`
--
ALTER TABLE `recurring_tasks`
  ADD CONSTRAINT `recurring_tasks_ibfk_1` FOREIGN KEY (`template_id`) REFERENCES `task_templates` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `recurring_tasks_ibfk_2` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `salary_structures`
--
ALTER TABLE `salary_structures`
  ADD CONSTRAINT `salary_structures_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `salary_structure_items`
--
ALTER TABLE `salary_structure_items`
  ADD CONSTRAINT `salary_structure_items_ibfk_1` FOREIGN KEY (`structure_id`) REFERENCES `salary_structures` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `salary_structure_items_ibfk_2` FOREIGN KEY (`component_id`) REFERENCES `salary_components` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `system_pages`
--
ALTER TABLE `system_pages`
  ADD CONSTRAINT `system_pages_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`assignee_id`) REFERENCES `assignees` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tasks_ibfk_3` FOREIGN KEY (`priority_id`) REFERENCES `priorities` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tasks_ibfk_4` FOREIGN KEY (`status_id`) REFERENCES `statuses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tasks_ibfk_5` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `task_assignees`
--
ALTER TABLE `task_assignees`
  ADD CONSTRAINT `task_assignees_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_assignees_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_attachments`
--
ALTER TABLE `task_attachments`
  ADD CONSTRAINT `task_attachments_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_attachments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_comments`
--
ALTER TABLE `task_comments`
  ADD CONSTRAINT `task_comments_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_comments_ibfk_3` FOREIGN KEY (`parent_comment_id`) REFERENCES `task_comments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_status_history`
--
ALTER TABLE `task_status_history`
  ADD CONSTRAINT `task_status_history_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `task_subtasks`
--
ALTER TABLE `task_subtasks`
  ADD CONSTRAINT `task_subtasks_ibfk_1` FOREIGN KEY (`parent_task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_subtasks_ibfk_2` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `task_tags`
--
ALTER TABLE `task_tags`
  ADD CONSTRAINT `task_tags_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_tags_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_templates`
--
ALTER TABLE `task_templates`
  ADD CONSTRAINT `task_templates_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `task_time_logs`
--
ALTER TABLE `task_time_logs`
  ADD CONSTRAINT `task_time_logs_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_time_logs_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_watchers`
--
ALTER TABLE `task_watchers`
  ADD CONSTRAINT `task_watchers_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_watchers_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `time_entries`
--
ALTER TABLE `time_entries`
  ADD CONSTRAINT `time_entries_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `time_entries_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  ADD CONSTRAINT `users_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_ibfk_3` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
