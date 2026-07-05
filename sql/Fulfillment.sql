-- Fulfillment Table SQL
-- Import this file into PhpMyAdmin

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `Fulfillment` (
    `fulfillment_id` INT AUTO_INCREMENT PRIMARY KEY,
    `type` ENUM('delivery','pickup') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `Fulfillment` (`type`) VALUES
('delivery'),
('delivery'),
('pickup'),
('delivery');

COMMIT;
