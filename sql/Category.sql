-- Category Table SQL
-- Import this file into PhpMyAdmin

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `Category` (
    `category_id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_name` VARCHAR(100) NOT NULL,
    `description` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `Category` (`category_name`, `description`) VALUES
('Beverages', 'All drinks, milk tea and fruit tea'),
('Ice Cream', 'Ice cream and frozen desserts');

COMMIT;
