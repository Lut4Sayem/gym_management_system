-- New features (check-in, sessions, trainer notes, enquiries, password resets, receipt voiding).
-- Run once on an existing database. A fresh import of gym_management_system.sql already includes this.

ALTER TABLE `receipt` ADD COLUMN `Voided_on` date DEFAULT NULL;

CREATE TABLE `attendance` (
  `Attendance_ID` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `Member_ID` int(11) NOT NULL,
  `Check_in` datetime NOT NULL,
  `Recorded_by` int(11) DEFAULT NULL,
  KEY `Member_ID` (`Member_ID`),
  CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`Member_ID`) REFERENCES `member` (`Member_ID`),
  CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`Recorded_by`) REFERENCES `user` (`ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `training_session` (
  `Session_ID` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `Member_ID` int(11) NOT NULL,
  `Trainer_ID` int(11) NOT NULL,
  `Session_date` date NOT NULL,
  `Session_time` time NOT NULL,
  `Focus` varchar(100) DEFAULT NULL,
  `Status` enum('Booked','Done','Cancelled') NOT NULL DEFAULT 'Booked',
  KEY `Member_ID` (`Member_ID`),
  KEY `Trainer_ID` (`Trainer_ID`),
  CONSTRAINT `training_session_ibfk_1` FOREIGN KEY (`Member_ID`) REFERENCES `member` (`Member_ID`),
  CONSTRAINT `training_session_ibfk_2` FOREIGN KEY (`Trainer_ID`) REFERENCES `trainer` (`Trainer_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `trainer_note` (
  `Note_ID` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `Member_ID` int(11) NOT NULL,
  `Trainer_ID` int(11) NOT NULL,
  `Title` varchar(100) NOT NULL,
  `Body` text NOT NULL,
  `Created_at` datetime NOT NULL DEFAULT current_timestamp(),
  KEY `Member_ID` (`Member_ID`),
  CONSTRAINT `trainer_note_ibfk_1` FOREIGN KEY (`Member_ID`) REFERENCES `member` (`Member_ID`),
  CONSTRAINT `trainer_note_ibfk_2` FOREIGN KEY (`Trainer_ID`) REFERENCES `trainer` (`Trainer_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `enquiry` (
  `Enquiry_ID` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `Name` varchar(100) NOT NULL,
  `Phone` varchar(30) NOT NULL,
  `Email` varchar(255) DEFAULT NULL,
  `Plan_id` int(11) DEFAULT NULL,
  `Message` text DEFAULT NULL,
  `Member_ID` int(11) DEFAULT NULL COMMENT 'Set when an existing member asks to renew',
  `Status` enum('New','Contacted','Joined','Closed') NOT NULL DEFAULT 'New',
  `Created_at` datetime NOT NULL DEFAULT current_timestamp(),
  CONSTRAINT `enquiry_ibfk_1` FOREIGN KEY (`Plan_id`) REFERENCES `membership_plan` (`Plan_id`) ON DELETE SET NULL,
  CONSTRAINT `enquiry_ibfk_2` FOREIGN KEY (`Member_ID`) REFERENCES `member` (`Member_ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `password_reset_request` (
  `Request_ID` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `User_ID` int(11) NOT NULL,
  `Requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `Resolved_at` datetime DEFAULT NULL,
  CONSTRAINT `password_reset_request_ibfk_1` FOREIGN KEY (`User_ID`) REFERENCES `user` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample data, dated relative to the import day so the demo always looks current.
INSERT INTO `attendance` (`Member_ID`, `Check_in`, `Recorded_by`) VALUES
(7, CURDATE() - INTERVAL 1 DAY + INTERVAL 7 HOUR, 27), (7, CURDATE() - INTERVAL 3 DAY + INTERVAL 18 HOUR, 27),
(7, CURDATE() - INTERVAL 5 DAY + INTERVAL 8 HOUR, 27), (12, CURDATE() - INTERVAL 1 DAY + INTERVAL 9 HOUR, 27),
(12, CURDATE() - INTERVAL 2 DAY + INTERVAL 10 HOUR, 28), (17, CURDATE() - INTERVAL 2 DAY + INTERVAL 17 HOUR, 28),
(22, CURDATE() - INTERVAL 4 DAY + INTERVAL 19 HOUR, 27), (9, CURDATE() - INTERVAL 6 DAY + INTERVAL 12 HOUR, 28);

INSERT INTO `training_session` (`Member_ID`, `Trainer_ID`, `Session_date`, `Session_time`, `Focus`, `Status`) VALUES
(7, 2, CURDATE() + INTERVAL 1 DAY, '09:00:00', 'Deadlift form check', 'Booked'),
(12, 2, CURDATE() + INTERVAL 2 DAY, '10:00:00', 'Upper body strength', 'Booked'),
(7, 2, CURDATE() - INTERVAL 4 DAY, '08:30:00', 'Mobility and core', 'Done');

INSERT INTO `trainer_note` (`Member_ID`, `Trainer_ID`, `Title`, `Body`, `Created_at`) VALUES
(7, 2, 'Weekly plan', 'Mon: squat 5x5, Wed: bench 5x5 and rows, Fri: deadlift 3x5. 20 minutes of incline walking after each session.', NOW() - INTERVAL 4 DAY),
(7, 2, 'Diet', 'Aim for 120 g protein a day and 3 litres of water. Cut sugary drinks.', NOW() - INTERVAL 2 DAY);

INSERT INTO `enquiry` (`Name`, `Phone`, `Email`, `Plan_id`, `Message`, `Status`, `Created_at`) VALUES
('Arif Hossain', '01711-234567', 'arif.h@example.com', 102, 'Can I come for a trial session first?', 'New', NOW() - INTERVAL 5 HOUR),
('Nadia Karim', '01822-345678', NULL, 101, 'Do you have female trainers in the evening?', 'Contacted', NOW() - INTERVAL 2 DAY);
