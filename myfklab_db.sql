-- MyFKLab Database Schema & Sample Data
-- Host: 127.0.0.1:3307 | Database: myfklab_db

CREATE DATABASE IF NOT EXISTS `myfklab_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `myfklab_db`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- 1. Table: users
CREATE TABLE `users` (
  `user_ID` varchar(20) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('Student','Staff','Admin') NOT NULL DEFAULT 'Student',
  `account_status` enum('Pending','Verified') NOT NULL DEFAULT 'Pending',
  PRIMARY KEY (`user_ID`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` (`user_ID`, `username`, `password_hash`, `full_name`, `role`, `account_status`) VALUES
('AD00001', 'admin_fk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. Kamaludin', 'Admin', 'Verified'),
('CB23001', 'ahmad_ali', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ahmad bin Ali', 'Student', 'Verified'),
('CB23045', 'siti_nurhaliza', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Siti Nurhaliza', 'Student', 'Verified'),
('CB24110', 'new_student', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nur Aisyah', 'Student', 'Pending'),
('ST10001', 'siti_staff', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Siti Aminah', 'Staff', 'Verified');

-- 2. Table: user_profiles
CREATE TABLE `user_profiles` (
  `profile_ID` int(11) NOT NULL AUTO_INCREMENT,
  `user_ID` varchar(20) NOT NULL,
  `program_or_dept` varchar(100) NOT NULL,
  `emergency_contact` varchar(50) NOT NULL,
  `student_id_doc` varchar(255) DEFAULT NULL,
  `enrollment_doc` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`profile_ID`),
  UNIQUE KEY `user_ID` (`user_ID`),
  CONSTRAINT `user_profiles_ibfk_1` FOREIGN KEY (`user_ID`) REFERENCES `users` (`user_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `user_profiles` (`profile_ID`, `user_ID`, `program_or_dept`, `emergency_contact`, `student_id_doc`, `enrollment_doc`) VALUES
(1, 'CB23001', 'BCS - Software Engineering', '012-3456789', 'uploads/cb23001_id.pdf', 'uploads/cb23001_enroll.pdf'),
(2, 'CB23045', 'BCS - Computer Systems', '011-2233445', 'uploads/cb23045_id.pdf', 'uploads/cb23045_enroll.pdf'),
(3, 'CB24110', 'BCS - Graphics & Multimedia', '017-5566778', 'uploads/cb24110_id.pdf', 'uploads/cb24110_enroll.pdf'),
(4, 'ST10001', 'FK Technical Unit', '013-9876543', NULL, NULL),
(5, 'AD00001', 'Faculty of Computing Admin', '019-1122334', NULL, NULL);

-- 3. Table: lab_venues
CREATE TABLE `lab_venues` (
  `venue_ID` int(11) NOT NULL AUTO_INCREMENT,
  `room_name` varchar(100) NOT NULL,
  `space_type` enum('Lab','Workstation') NOT NULL DEFAULT 'Lab',
  `capacity` int(11) NOT NULL,
  `venue_status` enum('Open','Closed') NOT NULL DEFAULT 'Open',
  `closure_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`venue_ID`),
  UNIQUE KEY `room_name` (`room_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `lab_venues` (`venue_ID`, `room_name`, `space_type`, `capacity`, `venue_status`, `closure_reason`) VALUES
(1, 'Networking Lab 1', 'Lab', 40, 'Open', NULL),
(2, 'IoT Innovation Lab', 'Lab', 30, 'Open', NULL),
(3, 'Workstation Pod A1', 'Workstation', 4, 'Closed', 'Scheduled PC hardware upgrade');

-- 4. Table: slot_bookings
CREATE TABLE `slot_bookings` (
  `booking_ID` int(11) NOT NULL AUTO_INCREMENT,
  `user_ID` varchar(20) NOT NULL,
  `venue_ID` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `booking_qr_code` varchar(100) NOT NULL,
  `booking_status` enum('Booked','CheckedIn','Completed','Cancelled') NOT NULL DEFAULT 'Booked',
  `actual_checkin` datetime DEFAULT NULL,
  `actual_checkout` datetime DEFAULT NULL,
  PRIMARY KEY (`booking_ID`),
  UNIQUE KEY `booking_qr_code` (`booking_qr_code`),
  KEY `user_ID` (`user_ID`),
  KEY `venue_ID` (`venue_ID`),
  CONSTRAINT `slot_bookings_ibfk_1` FOREIGN KEY (`user_ID`) REFERENCES `users` (`user_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `slot_bookings_ibfk_2` FOREIGN KEY (`venue_ID`) REFERENCES `lab_venues` (`venue_ID`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `slot_bookings` (`booking_ID`, `user_ID`, `venue_ID`, `booking_date`, `start_time`, `end_time`, `booking_qr_code`, `booking_status`, `actual_checkin`, `actual_checkout`) VALUES
(1, 'CB23001', 1, '2026-12-02', '10:00:00', '12:00:00', 'QR-BK-001', 'Booked', NULL, NULL),
(2, 'CB23045', 2, '2026-11-25', '14:00:00', '16:00:00', 'QR-BK-002', 'Completed', '2026-11-25 14:03:00', '2026-11-25 15:58:00'),
(3, 'CB23001', 2, '2026-12-03', '09:00:00', '11:00:00', 'QR-BK-003', 'Cancelled', NULL, NULL);

-- 5. Table: lab_equipment
CREATE TABLE `lab_equipment` (
  `equipment_ID` int(11) NOT NULL AUTO_INCREMENT,
  `owner_user_ID` varchar(20) NOT NULL,
  `equipment_name` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `specifications` text NOT NULL,
  `location` varchar(100) NOT NULL DEFAULT 'FK Technical Unit',
  `equipment_qr_tag` varchar(100) NOT NULL,
  `availability` enum('Available','Borrowed','Maintenance') NOT NULL DEFAULT 'Available',
  PRIMARY KEY (`equipment_ID`),
  UNIQUE KEY `equipment_qr_tag` (`equipment_qr_tag`),
  KEY `owner_user_ID` (`owner_user_ID`),
  CONSTRAINT `lab_equipment_ibfk_1` FOREIGN KEY (`owner_user_ID`) REFERENCES `users` (`user_ID`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `lab_equipment` (`equipment_ID`, `owner_user_ID`, `equipment_name`, `category`, `specifications`, `location`, `equipment_qr_tag`, `availability`) VALUES
(1, 'ST10001', 'Raspberry Pi 5 Starter Kit', 'IoT', '8GB RAM, 64GB SD Card, Power Supply', 'IoT Innovation Lab', 'QR-EQ-001', 'Available'),
(2, 'ST10001', 'Meta Quest 3 VR Headset', 'VR', '128GB Mixed Reality Headset + Controllers', 'FK Technical Unit', 'QR-EQ-002', 'Available'),
(3, 'ST10001', 'Arduino Uno Kit', 'Embedded', 'ATmega328P, USB cable, breadboard, sensors', 'IoT Innovation Lab', 'QR-EQ-003', 'Borrowed'),
(4, 'ST10001', 'Digital Oscilloscope', 'Electronics', '100MHz, 2-channel', 'FK Technical Unit', 'QR-EQ-004', 'Maintenance');

-- 6. Table: borrowing_records
CREATE TABLE `borrowing_records` (
  `borrow_ID` int(11) NOT NULL AUTO_INCREMENT,
  `equipment_ID` int(11) NOT NULL,
  `borrower_user_ID` varchar(20) NOT NULL,
  `staff_user_ID` varchar(20) DEFAULT NULL,
  `borrow_qr_code` varchar(100) NOT NULL,
  `pickup_datetime` datetime DEFAULT NULL,
  `expected_return` datetime NOT NULL,
  `actual_return` datetime DEFAULT NULL,
  `borrow_status` enum('Requested','CheckedOut','Returned') NOT NULL DEFAULT 'Requested',
  PRIMARY KEY (`borrow_ID`),
  UNIQUE KEY `borrow_qr_code` (`borrow_qr_code`),
  KEY `equipment_ID` (`equipment_ID`),
  KEY `borrower_user_ID` (`borrower_user_ID`),
  KEY `staff_user_ID` (`staff_user_ID`),
  CONSTRAINT `borrowing_records_ibfk_1` FOREIGN KEY (`equipment_ID`) REFERENCES `lab_equipment` (`equipment_ID`) ON UPDATE CASCADE,
  CONSTRAINT `borrowing_records_ibfk_2` FOREIGN KEY (`borrower_user_ID`) REFERENCES `users` (`user_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `borrowing_records_ibfk_3` FOREIGN KEY (`staff_user_ID`) REFERENCES `users` (`user_ID`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `borrowing_records` (`borrow_ID`, `equipment_ID`, `borrower_user_ID`, `staff_user_ID`, `borrow_qr_code`, `pickup_datetime`, `expected_return`, `actual_return`, `borrow_status`) VALUES
(1, 1, 'CB23001', 'ST10001', 'QR-BR-001', '2026-11-08 09:00:00', '2026-11-09 17:00:00', '2026-11-10 10:00:00', 'Returned'),
(2, 2, 'CB23001', 'ST10001', 'QR-BR-002', '2026-11-20 09:00:00', '2026-11-22 17:00:00', '2026-11-22 16:30:00', 'Returned'),
(3, 3, 'CB23045', 'ST10001', 'QR-BR-003', '2026-11-27 10:00:00', '2026-11-30 17:00:00', NULL, 'CheckedOut'),
(4, 1, 'CB23045', NULL, 'QR-BR-004', NULL, '2026-12-05 17:00:00', NULL, 'Requested');

-- 7. Table: equipment_condition_logs
CREATE TABLE `equipment_condition_logs` (
  `condition_log_ID` int(11) NOT NULL AUTO_INCREMENT,
  `borrow_ID` int(11) NOT NULL,
  `condition_status` enum('Good','Minor Damage','Severe Damage','Missing') NOT NULL DEFAULT 'Good',
  `inspection_notes` text DEFAULT NULL,
  PRIMARY KEY (`condition_log_ID`),
  UNIQUE KEY `borrow_ID` (`borrow_ID`),
  CONSTRAINT `equipment_condition_logs_ibfk_1` FOREIGN KEY (`borrow_ID`) REFERENCES `borrowing_records` (`borrow_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `equipment_condition_logs` (`condition_log_ID`, `borrow_ID`, `condition_status`, `inspection_notes`) VALUES
(1, 1, 'Good', 'Returned complete, no damage'),
(2, 2, 'Minor Damage', 'Left controller strap torn during return inspection');

-- 8. Table: violation_types
CREATE TABLE `violation_types` (
  `violation_type_ID` int(11) NOT NULL AUTO_INCREMENT,
  `violation_label` varchar(100) NOT NULL,
  `demerit_points` int(11) NOT NULL,
  PRIMARY KEY (`violation_type_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `violation_types` (`violation_type_ID`, `violation_label`, `demerit_points`) VALUES
(1, 'Late Return', 10),
(2, 'Minor Breach', 15),
(3, 'Hardware Damage/Loss', 20);

-- 9. Table: enforcement_rules
CREATE TABLE `enforcement_rules` (
  `rule_ID` int(11) NOT NULL AUTO_INCREMENT,
  `min_points` int(11) NOT NULL,
  `max_points` int(11) DEFAULT NULL,
  `enforcement_action` varchar(255) NOT NULL,
  PRIMARY KEY (`rule_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `enforcement_rules` (`rule_ID`, `min_points`, `max_points`, `enforcement_action`) VALUES
(1, 1, 19, 'Warning Given'),
(2, 20, 49, '1-Semester Borrowing Ban'),
(3, 50, 79, '2-Semester Borrowing and Room Booking Ban'),
(4, 80, NULL, 'Permanent Revocation of All Lab Privileges');

-- 10. Table: penalty_notices
CREATE TABLE `penalty_notices` (
  `penalty_ID` int(11) NOT NULL AUTO_INCREMENT,
  `borrow_ID` int(11) DEFAULT NULL,
  `offender_user_ID` varchar(20) NOT NULL,
  `issued_by_user_ID` varchar(20) NOT NULL,
  `violation_type_ID` int(11) NOT NULL,
  `penalty_qr_code` varchar(100) NOT NULL,
  `fine_amount` decimal(8,2) NOT NULL DEFAULT 0.00,
  `due_date` date NOT NULL,
  `payment_status` enum('Unpaid','Paid','Cleared') NOT NULL DEFAULT 'Unpaid',
  `remarks` text DEFAULT NULL,
  `issued_datetime` datetime NOT NULL,
  PRIMARY KEY (`penalty_ID`),
  UNIQUE KEY `penalty_qr_code` (`penalty_qr_code`),
  KEY `borrow_ID` (`borrow_ID`),
  KEY `offender_user_ID` (`offender_user_ID`),
  KEY `issued_by_user_ID` (`issued_by_user_ID`),
  KEY `violation_type_ID` (`violation_type_ID`),
  CONSTRAINT `penalty_notices_ibfk_1` FOREIGN KEY (`borrow_ID`) REFERENCES `borrowing_records` (`borrow_ID`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `penalty_notices_ibfk_2` FOREIGN KEY (`offender_user_ID`) REFERENCES `users` (`user_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `penalty_notices_ibfk_3` FOREIGN KEY (`issued_by_user_ID`) REFERENCES `users` (`user_ID`) ON UPDATE CASCADE,
  CONSTRAINT `penalty_notices_ibfk_4` FOREIGN KEY (`violation_type_ID`) REFERENCES `violation_types` (`violation_type_ID`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `penalty_notices` (`penalty_ID`, `borrow_ID`, `offender_user_ID`, `issued_by_user_ID`, `violation_type_ID`, `penalty_qr_code`, `fine_amount`, `due_date`, `payment_status`, `remarks`, `issued_datetime`) VALUES
(1, 1, 'CB23001', 'ST10001', 1, 'QR-PEN-001', 0.00, '2026-11-17', 'Cleared', 'Returned about 17 hours after deadline', '2026-11-10 10:05:00'),
(2, 2, 'CB23001', 'ST10001', 3, 'QR-PEN-002', 50.00, '2026-12-10', 'Unpaid', 'Controller strap torn', '2026-11-22 16:35:00'),
(3, NULL, 'CB23045', 'ST10001', 2, 'QR-PEN-003', 0.00, '2026-12-01', 'Cleared', 'Food and drink inside lab', '2026-11-25 15:59:00');

-- 11. Table: user_demerit_logs
CREATE TABLE `user_demerit_logs` (
  `demerit_log_ID` int(11) NOT NULL AUTO_INCREMENT,
  `user_ID` varchar(20) NOT NULL,
  `penalty_ID` int(11) NOT NULL,
  `rule_ID` int(11) NOT NULL,
  `points_added` int(11) NOT NULL,
  `cumulative_points` int(11) NOT NULL DEFAULT 0,
  `logged_datetime` datetime NOT NULL,
  PRIMARY KEY (`demerit_log_ID`),
  KEY `user_ID` (`user_ID`),
  KEY `penalty_ID` (`penalty_ID`),
  KEY `rule_ID` (`rule_ID`),
  CONSTRAINT `user_demerit_logs_ibfk_1` FOREIGN KEY (`user_ID`) REFERENCES `users` (`user_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `user_demerit_logs_ibfk_2` FOREIGN KEY (`penalty_ID`) REFERENCES `penalty_notices` (`penalty_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `user_demerit_logs_ibfk_3` FOREIGN KEY (`rule_ID`) REFERENCES `enforcement_rules` (`rule_ID`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `user_demerit_logs` (`demerit_log_ID`, `user_ID`, `penalty_ID`, `rule_ID`, `points_added`, `cumulative_points`, `logged_datetime`) VALUES
(1, 'CB23001', 1, 1, 10, 10, '2026-11-10 10:05:00'),
(2, 'CB23001', 2, 2, 20, 30, '2026-11-22 16:35:00'),
(3, 'CB23045', 3, 1, 15, 15, '2026-11-25 15:59:00');

-- 12. View: v_user_enforcement
DROP VIEW IF EXISTS `v_user_enforcement`;
CREATE VIEW `v_user_enforcement` AS
SELECT
    `u`.`user_ID` AS `user_ID`,
    `u`.`full_name` AS `full_name`,
    COALESCE(`t`.`total_points`, 0) AS `total_points`,
    `r`.`enforcement_action` AS `enforcement_action`
FROM `users` `u`
LEFT JOIN (
    SELECT `user_ID`, SUM(`points_added`) AS `total_points`
    FROM `user_demerit_logs`
    GROUP BY `user_ID`
) `t` ON `t`.`user_ID` = `u`.`user_ID`
LEFT JOIN `enforcement_rules` `r`
    ON `t`.`total_points` >= `r`.`min_points`
    AND (`r`.`max_points` IS NULL OR `t`.`total_points` <= `r`.`max_points`)
WHERE `u`.`role` = 'Student';

COMMIT;