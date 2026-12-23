-- Royal Palace - Digital Queue Management System
-- MySQL Database Schema & Realistic Seed Data

CREATE DATABASE IF NOT EXISTS `royal_palace_queue`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `royal_palace_queue`;

-- Admin users table (bcrypt password hashing)
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hospitality services table
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `code` VARCHAR(10) NOT NULL,
  `description` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Queue tokens table
CREATE TABLE IF NOT EXISTS `queue_tokens` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `token_number` VARCHAR(16) NOT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `mobile_number` VARCHAR(25) NULL,
  `service` VARCHAR(100) NOT NULL,
  `queue_date` DATE NOT NULL,
  `timing` VARCHAR(20) NOT NULL,
  `status` ENUM('Waiting', 'Serving', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Waiting',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `served_at` DATETIME NULL,
  `completed_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_queue_token_number` (`token_number`),
  KEY `idx_queue_status_id` (`status`, `id`),
  KEY `idx_queue_date_status` (`queue_date`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WhatsApp alert delivery logs table
CREATE TABLE IF NOT EXISTS `whatsapp_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `token_id` INT UNSIGNED NULL,
  `token_number` VARCHAR(16) NOT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `mobile_number` VARCHAR(25) NOT NULL,
  `message_body` TEXT NOT NULL,
  `delivery_method` ENUM('click_to_chat', 'cloud_api') NOT NULL DEFAULT 'click_to_chat',
  `delivery_status` VARCHAR(40) NOT NULL DEFAULT 'Opened',
  `api_response` TEXT NULL,
  `sent_by` VARCHAR(60) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_wa_token_id` (`token_id`),
  CONSTRAINT `fk_wa_token`
    FOREIGN KEY (`token_id`) REFERENCES `queue_tokens` (`id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default admin account
-- Default credentials: username = admin, password = royalpalace
INSERT IGNORE INTO `admins` (`username`, `password_hash`, `full_name`) VALUES
  ('admin', '$2y$12$AsCBrBpkmQlWwWlXvMAM6uWvWdlMLiHHxK.5XSGKgV//h/5yu5tua', 'Royal Palace Manager');

-- Seed hospitality services
INSERT IGNORE INTO `services` (`name`, `code`, `description`, `sort_order`) VALUES
  ('Check-In / Reception', 'CHK', 'Express hotel check-in and key handover', 1),
  ('Room Booking & Reservation', 'RES', 'New room bookings, upgrades, and date changes', 2),
  ('Dining / Restaurant Table', 'DIN', 'Fine dining table seating and reservations', 3),
  ('Banquet & Event Inquiry', 'BNQ', 'Weddings, conferences, and banquet hall bookings', 4),
  ('Concierge & Guest Assistance', 'CON', 'Travel desk, sightseeing, and special requests', 5),
  ('Check-Out & Billing', 'OUT', 'Invoice settlement and express check-out', 6),
  ('Spa & Wellness Booking', 'SPA', 'Royal spa treatments and wellness appointments', 7);

-- Reset seed tokens only when queue_tokens is empty to stay idempotent
-- 34 completed tokens from yesterday (P001 - P034) + 11 completed today (A001 - A011) = 45 Total Served
-- 1 serving token today (A012 Likitha)
-- 23 waiting tokens today (A013 Usha, A014 Maggi, A015 Jyostna, A016 - A035) = 23 Waiting Customers

INSERT IGNORE INTO `queue_tokens`
  (`token_number`, `customer_name`, `mobile_number`, `service`, `queue_date`, `timing`, `status`, `created_at`, `served_at`, `completed_at`)
VALUES
  -- Yesterday completed (34 records: P001 - P034)
  ('P001', 'Aarav Sharma', '+919848010001', 'Check-In / Reception', CURDATE() - INTERVAL 1 DAY, '09:00 AM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:00:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:03:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:10:00')),
  ('P002', 'Meera Nair', '+919848010002', 'Room Booking & Reservation', CURDATE() - INTERVAL 1 DAY, '09:10 AM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:10:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:14:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:22:00')),
  ('P003', 'Rohan Kapoor', '+919848010003', 'Dining / Restaurant Table', CURDATE() - INTERVAL 1 DAY, '09:20 AM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:20:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:25:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:30:00')),
  ('P004', 'Ananya Reddy', '+919848010004', 'Concierge & Guest Assistance', CURDATE() - INTERVAL 1 DAY, '09:35 AM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:35:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:39:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:47:00')),
  ('P005', 'Vikram Patel', '+919848010005', 'Check-Out & Billing', CURDATE() - INTERVAL 1 DAY, '09:50 AM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:50:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 09:54:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 10:02:00')),
  ('P006', 'Priya Menon', '+919848010006', 'Spa & Wellness Booking', CURDATE() - INTERVAL 1 DAY, '10:05 AM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 10:05:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 10:09:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 10:15:00')),
  ('P007', 'Siddharth Rao', '+919848010007', 'Check-In / Reception', CURDATE() - INTERVAL 1 DAY, '10:20 AM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 10:20:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 10:25:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 10:33:00')),
  ('P008', 'Kavya Iyer', '+919848010008', 'Banquet & Event Inquiry', CURDATE() - INTERVAL 1 DAY, '10:35 AM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 10:35:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 10:40:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 10:50:00')),
  ('P009', 'Aditya Verma', '+919848010009', 'Check-In / Reception', CURDATE() - INTERVAL 1 DAY, '10:55 AM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 10:55:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 11:00:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 11:08:00')),
  ('P010', 'Neha Kulkarni', '+919848010010', 'Room Booking & Reservation', CURDATE() - INTERVAL 1 DAY, '11:10 AM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 11:10:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 11:14:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 11:22:00')),
  ('P011', 'Karthik Bhat', '+919848010011', 'Dining / Restaurant Table', CURDATE() - INTERVAL 1 DAY, '11:25 AM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 11:25:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 11:30:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 11:37:00')),
  ('P012', 'Sneha Joshi', '+919848010012', 'Check-Out & Billing', CURDATE() - INTERVAL 1 DAY, '11:40 AM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 11:40:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 11:45:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 11:51:00')),
  ('P013', 'Rahul Deshmukh', '+919848010013', 'Concierge & Guest Assistance', CURDATE() - INTERVAL 1 DAY, '12:00 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:00:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:04:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:12:00')),
  ('P014', 'Divya Krishnan', '+919848010014', 'Spa & Wellness Booking', CURDATE() - INTERVAL 1 DAY, '12:15 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:15:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:20:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:28:00')),
  ('P015', 'Arjun Mehta', '+919848010015', 'Check-In / Reception', CURDATE() - INTERVAL 1 DAY, '12:30 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:30:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:35:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:42:00')),
  ('P016', 'Pooja Gupta', '+919848010016', 'Dining / Restaurant Table', CURDATE() - INTERVAL 1 DAY, '12:45 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:45:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:50:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 12:59:00')),
  ('P017', 'Nikhil Rao', '+919848010017', 'Room Booking & Reservation', CURDATE() - INTERVAL 1 DAY, '01:10 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 13:10:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 13:15:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 13:22:00')),
  ('P018', 'Riya Banerjee', '+919848010018', 'Check-In / Reception', CURDATE() - INTERVAL 1 DAY, '01:30 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 13:30:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 13:34:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 13:41:00')),
  ('P019', 'Manish Tiwari', '+919848010019', 'Banquet & Event Inquiry', CURDATE() - INTERVAL 1 DAY, '01:50 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 13:50:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 13:55:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 14:04:00')),
  ('P020', 'Shreya Malhotra', '+919848010020', 'Check-Out & Billing', CURDATE() - INTERVAL 1 DAY, '02:10 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 14:10:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 14:15:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 14:22:00')),
  ('P021', 'Varun Shetty', '+919848010021', 'Concierge & Guest Assistance', CURDATE() - INTERVAL 1 DAY, '02:30 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 14:30:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 14:36:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 14:44:00')),
  ('P022', 'Tanvi Agarwal', '+919848010022', 'Spa & Wellness Booking', CURDATE() - INTERVAL 1 DAY, '02:50 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 14:50:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 14:54:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 15:02:00')),
  ('P023', 'Deepak Kumar', '+919848010023', 'Check-In / Reception', CURDATE() - INTERVAL 1 DAY, '03:10 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 15:10:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 15:15:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 15:23:00')),
  ('P024', 'Aishwarya Rao', '+919848010024', 'Room Booking & Reservation', CURDATE() - INTERVAL 1 DAY, '03:30 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 15:30:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 15:35:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 15:43:00')),
  ('P025', 'Suresh Babu', '+919848010025', 'Dining / Restaurant Table', CURDATE() - INTERVAL 1 DAY, '03:50 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 15:50:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 15:55:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 16:02:00')),
  ('P026', 'Lakshmi Devi', '+919848010026', 'Check-Out & Billing', CURDATE() - INTERVAL 1 DAY, '04:10 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 16:10:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 16:15:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 16:23:00')),
  ('P027', 'Pranav Singh', '+919848010027', 'Check-In / Reception', CURDATE() - INTERVAL 1 DAY, '04:30 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 16:30:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 16:34:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 16:40:00')),
  ('P028', 'Bhavana Reddy', '+919848010028', 'Concierge & Guest Assistance', CURDATE() - INTERVAL 1 DAY, '04:50 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 16:50:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 16:56:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 17:04:00')),
  ('P029', 'Kiran Prasad', '+919848010029', 'Banquet & Event Inquiry', CURDATE() - INTERVAL 1 DAY, '05:10 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 17:10:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 17:15:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 17:25:00')),
  ('P030', 'Swathi Menon', '+919848010030', 'Spa & Wellness Booking', CURDATE() - INTERVAL 1 DAY, '05:30 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 17:30:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 17:34:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 17:42:00')),
  ('P031', 'Gaurav Saxena', '+919848010031', 'Dining / Restaurant Table', CURDATE() - INTERVAL 1 DAY, '05:50 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 17:50:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 17:55:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 18:03:00')),
  ('P032', 'Nandini Rao', '+919848010032', 'Room Booking & Reservation', CURDATE() - INTERVAL 1 DAY, '06:10 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 18:10:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 18:14:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 18:22:00')),
  ('P033', 'Harish Chander', '+919848010033', 'Check-In / Reception', CURDATE() - INTERVAL 1 DAY, '06:30 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 18:30:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 18:35:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 18:42:00')),
  ('P034', 'Keerthi Suresh', '+919848010034', 'Check-Out & Billing', CURDATE() - INTERVAL 1 DAY, '06:50 PM', 'Completed', CONCAT(CURDATE() - INTERVAL 1 DAY, ' 18:50:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 18:54:00'), CONCAT(CURDATE() - INTERVAL 1 DAY, ' 19:01:00')),

  -- Earlier today completed (11 records: A001 - A011) -> Total Completed = 45 Customers
  ('A001', 'Ramesh Nair', '+919849000001', 'Check-In / Reception', CURDATE(), '10:00 AM', 'Completed', CONCAT(CURDATE(), ' 10:00:00'), CONCAT(CURDATE(), ' 10:02:00'), CONCAT(CURDATE(), ' 10:08:00')),
  ('A002', 'Sita Ram', '+919849000002', 'Room Booking & Reservation', CURDATE(), '10:08 AM', 'Completed', CONCAT(CURDATE(), ' 10:08:00'), CONCAT(CURDATE(), ' 10:10:00'), CONCAT(CURDATE(), ' 10:16:00')),
  ('A003', 'Mahesh Babu', '+919849000003', 'Dining / Restaurant Table', CURDATE(), '10:15 AM', 'Completed', CONCAT(CURDATE(), ' 10:15:00'), CONCAT(CURDATE(), ' 10:18:00'), CONCAT(CURDATE(), ' 10:24:00')),
  ('A004', 'Anitha Rao', '+919849000004', 'Check-Out & Billing', CURDATE(), '10:22 AM', 'Completed', CONCAT(CURDATE(), ' 10:22:00'), CONCAT(CURDATE(), ' 10:25:00'), CONCAT(CURDATE(), ' 10:31:00')),
  ('A005', 'Vijay Kumar', '+919849000005', 'Concierge & Guest Assistance', CURDATE(), '10:30 AM', 'Completed', CONCAT(CURDATE(), ' 10:30:00'), CONCAT(CURDATE(), ' 10:33:00'), CONCAT(CURDATE(), ' 10:40:00')),
  ('A006', 'Padma Sri', '+919849000006', 'Spa & Wellness Booking', CURDATE(), '10:40 AM', 'Completed', CONCAT(CURDATE(), ' 10:40:00'), CONCAT(CURDATE(), ' 10:43:00'), CONCAT(CURDATE(), ' 10:49:00')),
  ('A007', 'Srinivas Rao', '+919849000007', 'Banquet & Event Inquiry', CURDATE(), '10:50 AM', 'Completed', CONCAT(CURDATE(), ' 10:50:00'), CONCAT(CURDATE(), ' 10:53:00'), CONCAT(CURDATE(), ' 11:00:00')),
  ('A008', 'Latha Mangesh', '+919849000008', 'Check-In / Reception', CURDATE(), '11:00 AM', 'Completed', CONCAT(CURDATE(), ' 11:00:00'), CONCAT(CURDATE(), ' 11:03:00'), CONCAT(CURDATE(), ' 11:09:00')),
  ('A009', 'Prakash Raj', '+919849000009', 'Room Booking & Reservation', CURDATE(), '11:08 AM', 'Completed', CONCAT(CURDATE(), ' 11:08:00'), CONCAT(CURDATE(), ' 11:11:00'), CONCAT(CURDATE(), ' 11:17:00')),
  ('A010', 'Geetha Rani', '+919849000010', 'Dining / Restaurant Table', CURDATE(), '11:15 AM', 'Completed', CONCAT(CURDATE(), ' 11:15:00'), CONCAT(CURDATE(), ' 11:18:00'), CONCAT(CURDATE(), ' 11:23:00')),
  ('A011', 'Venkat Rao', '+919849000011', 'Check-Out & Billing', CURDATE(), '11:22 AM', 'Completed', CONCAT(CURDATE(), ' 11:22:00'), CONCAT(CURDATE(), ' 11:24:00'), CONCAT(CURDATE(), ' 11:29:00')),

  -- Currently Serving (1 record: A012 Likitha)
  ('A012', 'Likitha', '+919849000012', 'Check-In / Reception', CURDATE(), '11:30 AM', 'Serving', CONCAT(CURDATE(), ' 11:30:00'), CONCAT(CURDATE(), ' 11:30:00'), NULL),

  -- Waiting Queue (23 records: A013 - A035) -> Total Waiting = 23 Customers
  ('A013', 'Usha', '+919849000013', 'Room Booking & Reservation', CURDATE(), '11:35 AM', 'Waiting', CONCAT(CURDATE(), ' 11:35:00'), NULL, NULL),
  ('A014', 'Maggi', '+919849000014', 'Dining / Restaurant Table', CURDATE(), '11:40 AM', 'Waiting', CONCAT(CURDATE(), ' 11:40:00'), NULL, NULL),
  ('A015', 'Jyostna', '+919849000015', 'Concierge & Guest Assistance', CURDATE(), '11:45 AM', 'Waiting', CONCAT(CURDATE(), ' 11:45:00'), NULL, NULL),
  ('A016', 'Sailaja', '+919849000016', 'Check-In / Reception', CURDATE(), '11:50 AM', 'Waiting', CONCAT(CURDATE(), ' 11:50:00'), NULL, NULL),
  ('A017', 'Naveen', '+919849000017', 'Banquet & Event Inquiry', CURDATE(), '11:55 AM', 'Waiting', CONCAT(CURDATE(), ' 11:55:00'), NULL, NULL),
  ('A018', 'Harika', '+919849000018', 'Spa & Wellness Booking', CURDATE(), '12:00 PM', 'Waiting', CONCAT(CURDATE(), ' 12:00:00'), NULL, NULL),
  ('A019', 'Sandeep', '+919849000019', 'Check-Out & Billing', CURDATE(), '12:05 PM', 'Waiting', CONCAT(CURDATE(), ' 12:05:00'), NULL, NULL),
  ('A020', 'Mounika', '+919849000020', 'Room Booking & Reservation', CURDATE(), '12:10 PM', 'Waiting', CONCAT(CURDATE(), ' 12:10:00'), NULL, NULL),
  ('A021', 'Teja', '+919849000021', 'Check-In / Reception', CURDATE(), '12:15 PM', 'Waiting', CONCAT(CURDATE(), ' 12:15:00'), NULL, NULL),
  ('A022', 'Sowmya', '+919849000022', 'Dining / Restaurant Table', CURDATE(), '12:20 PM', 'Waiting', CONCAT(CURDATE(), ' 12:20:00'), NULL, NULL),
  ('A023', 'Tarun', '+919849000023', 'Concierge & Guest Assistance', CURDATE(), '12:25 PM', 'Waiting', CONCAT(CURDATE(), ' 12:25:00'), NULL, NULL),
  ('A024', 'Bhargavi', '+919849000024', 'Spa & Wellness Booking', CURDATE(), '12:30 PM', 'Waiting', CONCAT(CURDATE(), ' 12:30:00'), NULL, NULL),
  ('A025', 'Charan', '+919849000025', 'Check-In / Reception', CURDATE(), '12:35 PM', 'Waiting', CONCAT(CURDATE(), ' 12:35:00'), NULL, NULL),
  ('A026', 'Divyasri', '+919849000026', 'Room Booking & Reservation', CURDATE(), '12:40 PM', 'Waiting', CONCAT(CURDATE(), ' 12:40:00'), NULL, NULL),
  ('A027', 'Ganesh', '+919849000027', 'Check-Out & Billing', CURDATE(), '12:45 PM', 'Waiting', CONCAT(CURDATE(), ' 12:45:00'), NULL, NULL),
  ('A028', 'Indira', '+919849000028', 'Dining / Restaurant Table', CURDATE(), '12:50 PM', 'Waiting', CONCAT(CURDATE(), ' 12:50:00'), NULL, NULL),
  ('A029', 'Jagadish', '+919849000029', 'Banquet & Event Inquiry', CURDATE(), '12:55 PM', 'Waiting', CONCAT(CURDATE(), ' 12:55:00'), NULL, NULL),
  ('A030', 'Kalyani', '+919849000030', 'Check-In / Reception', CURDATE(), '01:00 PM', 'Waiting', CONCAT(CURDATE(), ' 13:00:00'), NULL, NULL),
  ('A031', 'Lokesh', '+919849000031', 'Concierge & Guest Assistance', CURDATE(), '01:05 PM', 'Waiting', CONCAT(CURDATE(), ' 13:05:00'), NULL, NULL),
  ('A032', 'Madhavi', '+919849000032', 'Spa & Wellness Booking', CURDATE(), '01:10 PM', 'Waiting', CONCAT(CURDATE(), ' 13:10:00'), NULL, NULL),
  ('A033', 'Naga Sai', '+919849000033', 'Room Booking & Reservation', CURDATE(), '01:15 PM', 'Waiting', CONCAT(CURDATE(), ' 13:15:00'), NULL, NULL),
  ('A034', 'Oruganti Devi', '+919849000034', 'Dining / Restaurant Table', CURDATE(), '01:20 PM', 'Waiting', CONCAT(CURDATE(), ' 13:20:00'), NULL, NULL),
  ('A035', 'Pavani', '+919849000035', 'Check-In / Reception', CURDATE(), '01:25 PM', 'Waiting', CONCAT(CURDATE(), ' 13:25:00'), NULL, NULL);
