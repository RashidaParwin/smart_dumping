-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 24, 2026 at 09:55 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `smart_dumping`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `ip_address`, `created_at`) VALUES
(1, 1, 'login', '::1', '2026-06-24 17:54:55'),
(2, 1, 'edit_profile', '::1', '2026-06-24 18:14:12'),
(3, 3, 'login', '::1', '2026-06-24 18:15:55'),
(4, 2, 'login', '::1', '2026-06-24 18:18:56'),
(5, 4, 'login', '::1', '2026-06-24 18:28:43');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `publish_date` date NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `articles`
--

CREATE TABLE `articles` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `language` enum('en','si','ta') NOT NULL DEFAULT 'en',
  `published_at` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `articles`
--

INSERT INTO `articles` (`id`, `title`, `content`, `language`, `published_at`, `created_at`, `updated_at`) VALUES
(1, 'Understanding Waste Management in Sri Lanka', 'Municipal solid waste management has become a critical environmental challenge in Sri Lanka. High urbanization, changes in consumer habits, and population growth contribute to rising dumping volumes. Proper segregation of organic, plastic, and electronic waste at the household level is key to minimizing landfill burdens and safeguarding natural ecosystems like the Kelani River.', 'en', '2026-06-24', '2026-06-24 16:07:03', '2026-06-24 16:07:03'),
(2, 'The Hazard of Illegal Dumping Sites', 'Illegal garbage dumping creates breeding grounds for disease vectors like dengue-carrying mosquitoes, contaminates groundwater supplies, and clogs urban drainage networks, leading to flash floods. Citizens must play an active role by reporting these sites through the Environmental Monitoring Portal to enable swift cleanup operations.', 'en', '2026-06-24', '2026-06-24 16:07:04', '2026-06-24 16:07:04'),
(3, 'ප්ලාස්ටික් ප්‍රතිචක්‍රීකරණය සහ එහි වැදගත්කම', 'ශ්‍රී ලංකාව තුළ ප්ලාස්ටික් භාවිතය දිනෙන් දින ඉහළ යමින් පවතී. නිසි ලෙස බැහැර නොකරන ප්ලාස්ටික් අපද්‍රව්‍ය පරිසර පද්ධතියට විශාල හානියක් සිදු කරයි. නිවස තුළදීම ප්ලාස්ටික් වෙන් කර ප්‍රතිචක්‍රීකරණය සඳහා ලබා දීමෙන් අපට මතු පරපුර උදෙසා සුන්දර ශ්‍රී ලංකාවක් ඉතිරි කළ හැකිය.', 'si', '2026-06-24', '2026-06-24 16:07:04', '2026-06-24 16:07:04');

-- --------------------------------------------------------

--
-- Table structure for table `cleanup_teams`
--

CREATE TABLE `cleanup_teams` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `leader_id` int(11) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `vehicle_number` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cleanup_teams`
--

INSERT INTO `cleanup_teams` (`id`, `name`, `leader_id`, `contact_number`, `vehicle_number`, `address`) VALUES
(1, 'Colombo Central Cleaners', 4, '+94771234567', 'WP CAD-4567', '12, D. R. Wijewardena Mawatha, Colombo 10');

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` int(11) NOT NULL,
  `complaint_number` varchar(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `waste_category_id` int(11) NOT NULL,
  `address` varchar(255) NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `status` enum('Pending','Under Review','Verified','Assigned','In Progress','Completed','Rejected') NOT NULL DEFAULT 'Pending',
  `priority` enum('Low','Medium','High','Critical') NOT NULL DEFAULT 'Low',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `complaints`
--

INSERT INTO `complaints` (`id`, `complaint_number`, `user_id`, `title`, `description`, `waste_category_id`, `address`, `latitude`, `longitude`, `status`, `priority`, `created_at`, `updated_at`) VALUES
(1, 'CMP202606240001', 3, 'Plastic Bottles Accumulation near Viharamahadevi Park', 'A large pile of plastic bottles and food containers has been dumped at the edge of the park fence. It is attracts stray dogs and blocks the sidewalk.', 1, 'Viharamahadevi Park, Colombo 07', 6.9128000, 79.8612000, 'Pending', 'Medium', '2026-06-24 16:07:04', '2026-06-24 16:07:04'),
(2, 'CMP202606240002', 3, 'Organic and Commercial Waste Dumped near School Road', 'Rotting organic waste dumped right next to the school gate. Severe bad smell and high risk of dengue. Needs immediate clean up.', 7, 'School Road, Kandy', 7.2906000, 80.6337000, 'Verified', 'High', '2026-06-24 16:07:04', '2026-06-24 16:07:04'),
(3, 'CMP202606240003', 3, 'Medical Waste Dumped near Local Hospital Entrance', 'Syringes, bandages, and expired medicine boxes dumped in a corner. Very critical biological hazard, close to children and public walk areas.', 4, 'Karapitiya Hospital Area, Galle', 6.0645000, 80.2248000, 'Completed', 'Critical', '2026-06-24 16:07:04', '2026-06-24 16:07:04');

-- --------------------------------------------------------

--
-- Table structure for table `complaint_images`
--

CREATE TABLE `complaint_images` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `complaint_images`
--

INSERT INTO `complaint_images` (`id`, `complaint_id`, `image_path`, `created_at`) VALUES
(1, 1, 'uploads/complaints/mock_dumping.jpg', '2026-06-24 16:07:04'),
(2, 2, 'uploads/complaints/mock_dumping.jpg', '2026-06-24 16:07:04'),
(3, 3, 'uploads/complaints/mock_dumping.jpg', '2026-06-24 16:07:04');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `complaint_id`, `user_id`, `rating`, `comment`, `created_at`) VALUES
(1, 3, 3, 5, 'Excellent cleanup! Very quick response and clean area now.', '2026-06-24 16:07:04');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `officer_verifications`
--

CREATE TABLE `officer_verifications` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `officer_id` int(11) NOT NULL,
  `verification_date` date NOT NULL,
  `remarks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `officer_verifications`
--

INSERT INTO `officer_verifications` (`id`, `complaint_id`, `officer_id`, `verification_date`, `remarks`) VALUES
(1, 3, 2, '2026-06-24', 'Verified onsite biological hazard and verified cleanup crew assignees.');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`) VALUES
(3, 'Citizen'),
(4, 'Cleanup Team Leader'),
(5, 'Cleanup Team Member'),
(2, 'Environmental Officer'),
(1, 'Super Administrator');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `site_name` varchar(100) NOT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `contact_info` text DEFAULT NULL,
  `email_settings` text DEFAULT NULL,
  `map_settings` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `site_name`, `logo_path`, `contact_info`, `email_settings`, `map_settings`, `created_at`, `updated_at`) VALUES
(1, 'Sri Lanka Environmental Protection Portal', 'assets/images/logo.png', '{\"phone\":\"+94112345678\",\"email\":\"support@dumping.lk\",\"address\":\"Central Environmental Authority, Parisara Piyasa, Battaramulla, Sri Lanka.\"}', '{\"smtp_host\":\"smtp.dumping.lk\",\"smtp_port\":587,\"smtp_user\":\"notifications@dumping.lk\"}', '{\"default_lat\":6.927179,\"default_lng\":79.861244,\"default_zoom\":12}', '2026-06-24 16:07:03', '2026-06-24 16:07:03');

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `assigned_by` int(11) NOT NULL,
  `priority` enum('Low','Medium','High','Critical') NOT NULL DEFAULT 'Low',
  `due_date` date DEFAULT NULL,
  `status` enum('Assigned','Accepted','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Assigned',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id`, `complaint_id`, `team_id`, `assigned_by`, `priority`, `due_date`, `status`, `created_at`, `updated_at`) VALUES
(1, 3, 1, 2, 'Critical', NULL, 'Accepted', '2026-06-24 16:07:04', '2026-06-24 19:09:15');

-- --------------------------------------------------------

--
-- Table structure for table `task_images`
--

CREATE TABLE `task_images` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `task_images`
--

INSERT INTO `task_images` (`id`, `task_id`, `image_path`, `created_at`) VALUES
(1, 1, 'uploads/tasks/mock_clean.jpg', '2026-06-24 16:07:04');

-- --------------------------------------------------------

--
-- Table structure for table `task_progress`
--

CREATE TABLE `task_progress` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `progress_percent` tinyint(4) NOT NULL,
  `progress_note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `task_progress`
--

INSERT INTO `task_progress` (`id`, `task_id`, `progress_percent`, `progress_note`, `created_at`) VALUES
(1, 1, 100, 'Cleanup completed. All garbage collected and site disinfected.', '2026-06-24 16:07:04');

-- --------------------------------------------------------

--
-- Table structure for table `team_members`
--

CREATE TABLE `team_members` (
  `id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nic` varchar(20) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `team_members`
--

INSERT INTO `team_members` (`id`, `team_id`, `user_id`, `nic`, `contact_number`, `address`) VALUES
(1, 1, 5, '199512345678', '+94778901234', '45, Galle Road, Colombo 03');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `name`, `profile_photo`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'admin@dumping.lk', '$2y$10$4g8j2mLVfRMFinmF7y2WQO7htyskJaoYoNrd96LPYEo8G3J5dIUiq', 'Super Administrator', NULL, 1, '2026-06-24 16:07:03', '2026-06-24 16:07:03'),
(2, 'officer@dumping.lk', '$2y$10$hSQhDS0tqUHb0pbySdyLy.x26tcebO1.YplftkpwV0l5xT2tJZFv.', 'Environmental Officer', NULL, 1, '2026-06-24 16:07:03', '2026-06-24 16:07:03'),
(3, 'citizen@dumping.lk', '$2y$10$LODLapyek0ojLkgPFu0.BeSBfUiTKJxiF0nEkNYcyI3Z.F8lezL7a', 'Amara Silva (Citizen)', NULL, 1, '2026-06-24 16:07:03', '2026-06-24 16:07:03'),
(4, 'leader@dumping.lk', '$2y$10$Unn8Xg0gO4h.xC.03G4wauEuRr6V37bozBO6k78JIZjIamu7pLZym', 'Ruwan Perera (Team Leader)', NULL, 1, '2026-06-24 16:07:03', '2026-06-24 16:07:03'),
(5, 'member@dumping.lk', '$2y$10$WqbRapggsTmJfVY9iKZfvePoooDze/8ibYlY9.4/YQbmy4HJrjBmq', 'Kusal Mendis (Team Member)', NULL, 1, '2026-06-24 16:07:03', '2026-06-24 16:07:03');

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `user_id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_roles`
--

INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES
(1, 1),
(2, 2),
(3, 3),
(4, 4),
(5, 5);

-- --------------------------------------------------------

--
-- Table structure for table `waste_categories`
--

CREATE TABLE `waste_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `waste_categories`
--

INSERT INTO `waste_categories` (`id`, `name`) VALUES
(3, 'Construction Waste'),
(5, 'Electronic Waste'),
(2, 'Household Waste'),
(6, 'Industrial Waste'),
(4, 'Medical Waste'),
(7, 'Organic Waste'),
(8, 'Other'),
(1, 'Plastic Waste');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `articles`
--
ALTER TABLE `articles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cleanup_teams`
--
ALTER TABLE `cleanup_teams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `leader_id` (`leader_id`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `complaint_number` (`complaint_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `waste_category_id` (`waste_category_id`);

--
-- Indexes for table `complaint_images`
--
ALTER TABLE `complaint_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `complaint_id` (`complaint_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `complaint_id` (`complaint_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `officer_verifications`
--
ALTER TABLE `officer_verifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `complaint_id` (`complaint_id`),
  ADD KEY `officer_id` (`officer_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `complaint_id` (`complaint_id`),
  ADD KEY `team_id` (`team_id`),
  ADD KEY `assigned_by` (`assigned_by`);

--
-- Indexes for table `task_images`
--
ALTER TABLE `task_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`);

--
-- Indexes for table `task_progress`
--
ALTER TABLE `task_progress`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`);

--
-- Indexes for table `team_members`
--
ALTER TABLE `team_members`
  ADD PRIMARY KEY (`id`),
  ADD KEY `team_id` (`team_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`user_id`,`role_id`),
  ADD KEY `role_id` (`role_id`);

--
-- Indexes for table `waste_categories`
--
ALTER TABLE `waste_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `articles`
--
ALTER TABLE `articles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `cleanup_teams`
--
ALTER TABLE `cleanup_teams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `complaint_images`
--
ALTER TABLE `complaint_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `officer_verifications`
--
ALTER TABLE `officer_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `task_images`
--
ALTER TABLE `task_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `task_progress`
--
ALTER TABLE `task_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `team_members`
--
ALTER TABLE `team_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `waste_categories`
--
ALTER TABLE `waste_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `cleanup_teams`
--
ALTER TABLE `cleanup_teams`
  ADD CONSTRAINT `cleanup_teams_ibfk_1` FOREIGN KEY (`leader_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `complaints_ibfk_2` FOREIGN KEY (`waste_category_id`) REFERENCES `waste_categories` (`id`);

--
-- Constraints for table `complaint_images`
--
ALTER TABLE `complaint_images`
  ADD CONSTRAINT `complaint_images_ibfk_1` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `officer_verifications`
--
ALTER TABLE `officer_verifications`
  ADD CONSTRAINT `officer_verifications_ibfk_1` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `officer_verifications_ibfk_2` FOREIGN KEY (`officer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`team_id`) REFERENCES `cleanup_teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tasks_ibfk_3` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_images`
--
ALTER TABLE `task_images`
  ADD CONSTRAINT `task_images_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_progress`
--
ALTER TABLE `task_progress`
  ADD CONSTRAINT `task_progress_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `team_members`
--
ALTER TABLE `team_members`
  ADD CONSTRAINT `team_members_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `cleanup_teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `team_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD CONSTRAINT `user_roles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_roles_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
