-- Delivery Table SQL
-- Import this file into PhpMyAdmin

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


CREATE TABLE IF NOT EXISTS `Delivery` (
    `fulfillment_id` INT PRIMARY KEY,
    `delivery_location` VARCHAR(255) NOT NULL,
    `delivery_time_estimate` VARCHAR(100),
    FOREIGN KEY (`fulfillment_id`) REFERENCES `Fulfillment`(`fulfillment_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `Delivery` (`fulfillment_id`, `delivery_location`, `delivery_time_estimate`) VALUES
(1, 'Student Hostel Block A', '30 minutes'),
(2, 'Engineering Building Room 203', '45 minutes'),
(4, 'Science Faculty Main Entrance', '25 minutes');

COMMIT;
