-- User Table SQL
-- Import this file into PhpMyAdmin

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `User` (
    `user_id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) UNIQUE NOT NULL,
    `phone` VARCHAR(20),
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('student','staff','admin') NOT NULL,
    `verified` TINYINT(1) NOT NULL DEFAULT 0,
    `blocked` TINYINT(1) NOT NULL DEFAULT 0,
    `remember_token` VARCHAR(255),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `User` (`name`, `email`, `phone`, `password_hash`, `role`, `verified`) VALUES
('Irvin', 'admin@example.com', '012-3456789', 'admin123', 'admin', 1),
('John Doe', 'john@example.com', '012-1111111', 'student123', 'student', 1),
('Jane Smith', 'jane@example.com', '012-2222222', 'student123', 'student', 1),
('Dr. Sarah', 'sarah@example.com', '012-3333333', 'staff123', 'staff', 1);

COMMIT;
