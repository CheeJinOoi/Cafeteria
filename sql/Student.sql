-- Student Table SQL
-- Import this file into PhpMyAdmin

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `Student` (
    `user_id` INT PRIMARY KEY,
    `student_id` VARCHAR(20) NOT NULL UNIQUE,
    `faculty` VARCHAR(100),
    FOREIGN KEY (`user_id`) REFERENCES `User`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `Student` (`user_id`, `student_id`, `faculty`) VALUES
(2, 'S0001', 'Faculty of Science'),
(3, 'S0002', 'Faculty of Engineering');

COMMIT;
