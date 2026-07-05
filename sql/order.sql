-- Order Table SQL
-- Import this file into PhpMyAdmin

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `Order` (
    `order_id` INT AUTO_INCREMENT PRIMARY KEY,
    `timestamp` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `status` VARCHAR(50) DEFAULT 'Pending',
    `total_price` DECIMAL(10,2),
    `total_quantity` INT,
    `payment_method` VARCHAR(50),
    `fulfillment_id` INT,
    `user_id` INT NOT NULL,
    `action_by` INT,
    `action_at` DATETIME,
    `payment_completed` TINYINT(1) DEFAULT 0,
    `delivery_time` VARCHAR(50),
    FOREIGN KEY (`user_id`) REFERENCES `User`(`user_id`) ON DELETE CASCADE,
    FOREIGN KEY (`action_by`) REFERENCES `User`(`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `Order` (`timestamp`, `status`, `total_price`, `total_quantity`, `payment_method`, `fulfillment_id`, `user_id`) VALUES
('2024-11-01 10:30:00', 'Completed', 25.00, 4, 'Credit Card', NULL, 2),
('2024-11-05 14:15:00', 'Completed', 15.50, 2, 'Cash', NULL, 3),
('2024-11-10 09:45:00', 'Pending', 35.00, 5, 'Online Banking', NULL, 2),
('2024-11-15 16:20:00', 'Completed', 20.00, 3, 'Credit Card', NULL, 3);

COMMIT;
