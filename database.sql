-- ============================================================
--  MASTERCARD PHISHING SIMULATION SYSTEM
--  Database: phishing_db
--  Import this file in phpMyAdmin (http://localhost/phpmyadmin)
-- ============================================================
--  Default admin login:
--    Email    : admin@mastercard.com
--    Password : admin123
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `phishing_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `phishing_db`;

-- ------------------------------------------------------------
-- Drop in reverse dependency order so the script can be re-run
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `results`;
DROP TABLE IF EXISTS `campaigns`;
DROP TABLE IF EXISTS `employees`;
DROP TABLE IF EXISTS `admins`;

-- ------------------------------------------------------------
-- Table: admins
-- ------------------------------------------------------------
CREATE TABLE `admins` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Password below is a bcrypt hash of: admin123
INSERT INTO `admins` (`id`, `name`, `email`, `password`) VALUES
(1, 'Security Administrator', 'admin@mastercard.com', '$2y$10$sjvXowpvHViRiohMwOZDdu0P39qfXwgiZZuQ9OBJ5/yYanbv4p6g6');

-- ------------------------------------------------------------
-- Table: employees
-- ------------------------------------------------------------
CREATE TABLE `employees` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `team` ENUM('HR','Marketing','IT','Engineering') NOT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('Not Sent','Sent','Opened','Clicked','Phished','Reported') NOT NULL DEFAULT 'Not Sent',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employee_email` (`email`),
  KEY `idx_employee_team` (`team`),
  KEY `idx_employee_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `employees` (`id`, `name`, `email`, `team`, `department`, `status`) VALUES
(1,  'Ayesha Khan',   'ayesha.khan@mastercard-demo.com',   'HR',          'People & Culture',      'Phished'),
(2,  'Daniel Osei',   'daniel.osei@mastercard-demo.com',   'HR',          'People & Culture',      'Phished'),
(3,  'Priya Nair',    'priya.nair@mastercard-demo.com',    'HR',          'Talent Acquisition',    'Phished'),
(4,  'Marcus Lee',    'marcus.lee@mastercard-demo.com',    'HR',          'Learning & Development','Reported'),
(5,  'Sofia Rossi',   'sofia.rossi@mastercard-demo.com',   'Marketing',   'Brand & Marketing',     'Phished'),
(6,  'James Carter',  'james.carter@mastercard-demo.com',  'Marketing',   'Digital Marketing',     'Clicked'),
(7,  'Elena Petrova', 'elena.petrova@mastercard-demo.com', 'Marketing',   'Campaigns',             'Reported'),
(8,  'Rajesh Kumar',  'rajesh.kumar@mastercard-demo.com',  'IT',          'Technology Operations', 'Sent'),
(9,  'Chloe Dubois',  'chloe.dubois@mastercard-demo.com',  'IT',          'Infrastructure',        'Reported'),
(10, 'Tom Becker',    'tom.becker@mastercard-demo.com',    'Engineering', 'Platform Engineering',  'Clicked');

-- ------------------------------------------------------------
-- Table: campaigns
-- ------------------------------------------------------------
CREATE TABLE `campaigns` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `body` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `campaigns` (`id`, `title`, `subject`, `body`, `created_at`) VALUES
(1, 'Account Verification Alert', 'Urgent: Your Mastercard access is suspended',
'<p>Dear {{name}},</p>
<p>We detected unusual sign-in activity on your Mastercard online account on {{date}}.</p>
<p>For your protection, online access has been temporarily limited. <strong>Your account will be closed in 24 hours</strong> unless you verify your identity.</p>
<p>Please confirm your account details now to restore full access to your statements, card controls and rewards.</p>
<p>Thank you,<br>Mastercard Security Team</p>',
DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 'Salary Revision Notice', 'Your salary revision letter is ready to download',
'<p>Dear {{name}},</p>
<p>Your annual salary revision letter has been published on the HR portal.</p>
<p>Please review and acknowledge the document before the deadline. Unacknowledged letters will be escalated to your people manager.</p>
<p>Regards,<br>People &amp; Culture Team</p>',
DATE_SUB(NOW(), INTERVAL 6 HOUR));

-- ------------------------------------------------------------
-- Table: results
-- One row = one simulation email sent to one employee
-- ------------------------------------------------------------
CREATE TABLE `results` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `employee_id` INT(11) NOT NULL,
  `campaign_id` INT(11) NOT NULL,
  `opened_at` DATETIME DEFAULT NULL,
  `clicked_at` DATETIME DEFAULT NULL,
  `submitted_password` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_result_employee` (`employee_id`),
  KEY `idx_result_campaign` (`campaign_id`),
  CONSTRAINT `fk_result_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_result_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- HR: 3 of 4 phished = 75%
-- Marketing: 1 of 3 phished (closest whole number to 38%)
-- IT: 0 of 2 phished, Engineering: 0 of 1 phished
INSERT INTO `results` (`employee_id`, `campaign_id`, `opened_at`, `clicked_at`, `submitted_password`) VALUES
(1,  1, DATE_SUB(NOW(), INTERVAL 3 DAY),                                                    DATE_ADD(DATE_SUB(NOW(), INTERVAL 3 DAY), INTERVAL 2 MINUTE),  'Ayesha@MC2026'),
(2,  1, DATE_ADD(DATE_SUB(NOW(), INTERVAL 3 DAY), INTERVAL 8 MINUTE),                       DATE_ADD(DATE_SUB(NOW(), INTERVAL 3 DAY), INTERVAL 9 MINUTE),  'Dan0sei!2026'),
(3,  1, DATE_SUB(NOW(), INTERVAL 2 DAY),                                                    DATE_ADD(DATE_SUB(NOW(), INTERVAL 2 DAY), INTERVAL 1 MINUTE),  'Priya@1234'),
(4,  1, DATE_SUB(NOW(), INTERVAL 3 DAY),                                                    NULL,                                                          NULL),
(5,  1, DATE_SUB(NOW(), INTERVAL 2 DAY),                                                    DATE_ADD(DATE_SUB(NOW(), INTERVAL 2 DAY), INTERVAL 4 MINUTE),  'Sofia#Mastercard'),
(6,  1, DATE_ADD(DATE_SUB(NOW(), INTERVAL 1 DAY), INTERVAL 3 HOUR),                         DATE_ADD(DATE_SUB(NOW(), INTERVAL 1 DAY), INTERVAL 4 HOUR),    NULL),
(7,  1, DATE_SUB(NOW(), INTERVAL 1 DAY),                                                    NULL,                                                          NULL),
(8,  1, NULL,                                                                               NULL,                                                          NULL),
(9,  1, DATE_SUB(NOW(), INTERVAL 1 DAY),                                                    NULL,                                                          NULL),
(10, 1, DATE_ADD(DATE_SUB(NOW(), INTERVAL 6 HOUR), INTERVAL 20 MINUTE),                     NULL,                                                          NULL);
