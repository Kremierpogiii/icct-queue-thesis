-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 18, 2026 at 10:55 PM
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
-- Database: `icct_queue_thesis`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password_hash`, `created_at`) VALUES
(1, 'admin', '$2y$10$WZMrRD38nAaqaCFw0J4xL.UO/12zRdgYPFqP4Ohqdv0hIlS9F7xTi', '2026-03-18 05:38:11');

-- --------------------------------------------------------

--
-- Table structure for table `queue_tickets`
--

CREATE TABLE `queue_tickets` (
  `id` int(11) NOT NULL,
  `ticket_no` varchar(32) NOT NULL,
  `service_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `source` enum('online','rfid') NOT NULL,
  `status` enum('waiting','called','serving','completed','cancelled','expired') NOT NULL DEFAULT 'waiting',
  `booked_for` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `called_at` datetime DEFAULT NULL,
  `served_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `token` varchar(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `queue_tickets`
--

INSERT INTO `queue_tickets` (`id`, `ticket_no`, `service_id`, `student_id`, `source`, `status`, `booked_for`, `created_at`, `called_at`, `served_at`, `completed_at`, `cancelled_at`, `token`) VALUES
(1, 'REG-20260318-001', 1, 2, 'online', 'waiting', NULL, '2026-03-18 05:47:43', NULL, NULL, NULL, NULL, '6fe24d9916161f7e2777220e8de34fe0'),
(2, 'ENR-20260318-001', 3, 2, 'online', 'waiting', NULL, '2026-03-18 06:35:10', NULL, NULL, NULL, NULL, 'f53ac2dcc4360fd44312da5d63b11a79'),
(3, 'PROS-20260406-001', 2, 2, 'online', 'waiting', '2026-04-07 16:52:00', '2026-04-06 16:52:09', NULL, NULL, NULL, NULL, '343bbe9995d28fa8d8367d8d690bf8d1'),
(4, 'REG-20260515-001', 1, 2, 'online', 'waiting', '2026-05-15 04:29:00', '2026-05-15 04:29:29', NULL, NULL, NULL, NULL, '993bb49e97f9bd568af6f95badef50d4'),
(5, 'ENR-20260515-001', 3, 2, 'online', 'waiting', '2026-05-29 04:35:00', '2026-05-15 04:35:28', NULL, NULL, NULL, NULL, 'e59916e946d915133e5f1a7befddccd4');

-- --------------------------------------------------------

--
-- Table structure for table `recommendation_nodes`
--

CREATE TABLE `recommendation_nodes` (
  `id` int(11) NOT NULL,
  `prompt` varchar(255) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `service_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `recommendation_nodes`
--

INSERT INTO `recommendation_nodes` (`id`, `prompt`, `parent_id`, `sort_order`, `service_id`) VALUES
(1, 'What do you need help with?', NULL, 0, NULL),
(2, 'I need my grades / TOR / certifications', 1, 1, 1),
(3, 'I need to evaluate my prospectus', 1, 2, 2),
(4, 'I have enrollment / adding / dropping concerns', 1, 3, 3);

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `code` varchar(16) NOT NULL,
  `name` varchar(120) NOT NULL,
  `window_no` int(11) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `code`, `name`, `window_no`, `is_active`) VALUES
(1, 'REG', 'Registrar Documents (TOR / Grades / Certifications)', 1, 1),
(2, 'PROS', 'Prospectus Evaluation / Advising', 2, 1),
(3, 'ENR', 'Enrollment / Adding / Dropping', 3, 1);

-- --------------------------------------------------------

--
-- Table structure for table `sms_outbox`
--

CREATE TABLE `sms_outbox` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `mobile` varchar(30) NOT NULL,
  `message` text NOT NULL,
  `status` varchar(30) NOT NULL,
  `created_at` datetime NOT NULL,
  `sent_at` datetime DEFAULT NULL,
  `error_text` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sms_outbox`
--

INSERT INTO `sms_outbox` (`id`, `student_id`, `mobile`, `message`, `status`, `created_at`, `sent_at`, `error_text`) VALUES
(1, 2, '09913791031', 'ICCT Queue Ticket: REG-20260318-001 | REG | Window 1', 'simulated', '2026-03-18 05:47:43', NULL, NULL),
(2, 2, '09913791031', 'ICCT Queue Ticket: ENR-20260318-001 | ENR | Window 3', 'simulated', '2026-03-18 06:35:10', NULL, NULL),
(3, 2, '09913791031', 'ICCT Queue Ticket: PROS-20260406-001 | PROS | Window 2', 'simulated', '2026-04-06 16:52:10', NULL, NULL),
(4, 2, '09913791031', 'ICCT Queue Ticket: REG-20260515-001 | REG | Window 1', 'simulated', '2026-05-15 04:29:29', NULL, NULL),
(5, 2, '09913791031', 'ICCT Queue Ticket: ENR-20260515-001 | ENR | Window 3', 'simulated', '2026-05-15 04:35:29', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `student_no` varchar(50) NOT NULL,
  `fullname` varchar(150) NOT NULL,
  `mobile` varchar(30) DEFAULT NULL,
  `rfid_uid` varchar(64) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `student_no`, `fullname`, `mobile`, `rfid_uid`, `password_hash`, `created_at`) VALUES
(1, '2026-0001', 'Demo Student', '09123456789', NULL, '$2y$10$I8TSlalOC/gEN3WLHeqG7eZ46Yqhb.gWO1Fqbs1BJ4xj4vfYeWCY.', '2026-03-18 05:40:47'),
(2, 'CA202303701', 'kremier rosina', '09913791031', NULL, '$2y$10$LinvWDk1pzBQTNUUzzoRJe2QjbZXjRnAcr5J3sA9gaTzHBHn9XiLu', '2026-03-18 05:46:44');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `queue_tickets`
--
ALTER TABLE `queue_tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_no` (`ticket_no`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `fk_ticket_student` (`student_id`),
  ADD KEY `idx_ticket_status` (`status`),
  ADD KEY `idx_ticket_service_status` (`service_id`,`status`),
  ADD KEY `idx_ticket_created` (`created_at`),
  ADD KEY `idx_ticket_booked_for` (`booked_for`);

--
-- Indexes for table `recommendation_nodes`
--
ALTER TABLE `recommendation_nodes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rec_parent` (`parent_id`),
  ADD KEY `fk_rec_service` (`service_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `sms_outbox`
--
ALTER TABLE `sms_outbox`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sms_student` (`student_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_no` (`student_no`),
  ADD UNIQUE KEY `rfid_uid` (`rfid_uid`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `queue_tickets`
--
ALTER TABLE `queue_tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `recommendation_nodes`
--
ALTER TABLE `recommendation_nodes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `sms_outbox`
--
ALTER TABLE `sms_outbox`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `queue_tickets`
--
ALTER TABLE `queue_tickets`
  ADD CONSTRAINT `fk_ticket_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `fk_ticket_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `recommendation_nodes`
--
ALTER TABLE `recommendation_nodes`
  ADD CONSTRAINT `fk_rec_parent` FOREIGN KEY (`parent_id`) REFERENCES `recommendation_nodes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rec_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `sms_outbox`
--
ALTER TABLE `sms_outbox`
  ADD CONSTRAINT `fk_sms_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
