
CREATE TABLE IF NOT EXISTS `Admin` (
    `user_id` INT PRIMARY KEY,
    `admin_id` VARCHAR(20) NOT NULL UNIQUE,
    `department` VARCHAR(100),
    FOREIGN KEY (`user_id`) REFERENCES `User`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `Admin` (`user_id`, `admin_id`, `department`) VALUES
(1, 'ADMIN001', 'Administration');
