-- Payment Table SQL
-- Import this file into PhpMyAdmin

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `Payment` (
    `payment_id` INT AUTO_INCREMENT PRIMARY KEY,
    `amount` DECIMAL(10,2) NOT NULL,
    `payment_time` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `transaction_reference` VARCHAR(200),
    `order_id` INT NOT NULL,
    FOREIGN KEY (`order_id`) REFERENCES `Order`(`order_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `Payment` (`amount`, `payment_time`, `transaction_reference`, `order_id`) VALUES
(25.00, '2024-11-01 10:35:00', 'TXN20241101001', 1),
(15.50, '2024-11-05 14:20:00', 'TXN20241105002', 2),
(20.00, '2024-11-15 16:25:00', 'TXN20241115004', 4);

COMMIT;
