-- Pickup Table SQL
-- Import this file into PhpMyAdmin

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `Pickup` (
    `fulfillment_id` INT PRIMARY KEY,
    `pickup_counter` VARCHAR(100) NOT NULL,
    `estimated_time` VARCHAR(100),
    FOREIGN KEY (`fulfillment_id`) REFERENCES `Fulfillment`(`fulfillment_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `Pickup` (`fulfillment_id`, `pickup_counter`, `estimated_time`) VALUES
(3, 'Counter 2, Campus Store', '20 minutes');

COMMIT;
