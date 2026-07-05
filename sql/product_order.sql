-- Product Order Junction Table SQL
-- Import this file into PhpMyAdmin

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `product_order` (
    `order_id` INT,
    `product_id` INT,
    `quantity` INT NOT NULL,
    `subtotal_price` DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (`order_id`, `product_id`),
    FOREIGN KEY (`order_id`) REFERENCES `Order`(`order_id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `Product`(`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `product_order` (`order_id`, `product_id`, `quantity`, `subtotal_price`) VALUES
(1, 1, 2, 14.00),
(1, 13, 1, 5.00),
(1, 18, 1, 3.00),
(2, 4, 1, 5.00),
(2, 7, 1, 3.00),
(2, 19, 1, 3.50),
(3, 2, 2, 16.00),
(3, 5, 1, 5.00),
(3, 15, 2, 10.00),
(4, 6, 2, 14.00),
(4, 14, 1, 5.00),
(4, 20, 1, 3.00);

COMMIT;
