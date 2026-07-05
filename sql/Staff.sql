-- Staff Table SQL
-- Import this file into PhpMyAdmin

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `Staff` (
    `user_id` INT PRIMARY KEY,
    `staff_id` VARCHAR(20) NOT NULL UNIQUE,
    `department` VARCHAR(100),
    FOREIGN KEY (`user_id`) REFERENCES `User`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `Staff` (`user_id`, `staff_id`, `department`) VALUES
(4, 'STAFF001', 'Campus Store');

COMMIT;
