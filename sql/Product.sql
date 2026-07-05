-- Product Table SQL
-- Import this file into PhpMyAdmin

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `Product` (
    `product_id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_name` VARCHAR(150) NOT NULL,
    `description` TEXT,
    `price` DECIMAL(10,2) NOT NULL,
    `availability` INT DEFAULT 0,
    `category_id` INT,
    `photo` VARCHAR(255),
    `status` ENUM('Available', 'Unavailable') NOT NULL DEFAULT 'Available',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `Category`(`category_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `Product` (`product_name`, `description`, `price`, `availability`, `category_id`, `photo`, `status`) VALUES
('O Coco Milk Tea', 'Creamy milk tea with coconut flavoring', 7.00, 50, 1, 'o_coco_milk_tea.jpg', 'Available'),
('Brown Sugar Pearl Milk Tea', 'Classic milk tea with brown sugar pearls', 8.00, 40, 1, 'brown_sugar_pearl_milk_tea.jpg', 'Available'),
('Coconut Jelly Milk Tea', 'Milk tea with coconut jelly', 7.00, 35, 1, 'coconut_jelly_milk_tea.jpg', 'Available'),
('Original Milk Tea', 'Classic original milk tea', 5.00, 60, 1, 'original_milk_tea.jpg', 'Available'),
('Pearl Milk Tea', 'Milk tea with pearls', 5.00, 45, 1, 'pearl_milk_tea.jpg', 'Available'),
('Creamy Mango Boba', 'Creamy mango fruit tea with boba', 7.00, 30, 1, 'creamy_mango_boba.jpg', 'Available'),
('Lemonade', 'Fresh lemonade', 3.00, 50, 1, 'lemonade.jpg', 'Available'),
('Passion Fruit Jasmine Tea', 'Passion fruit jasmine tea', 6.00, 40, 1, 'passion_fruit_jasmine_tea.jpg', 'Available'),
('Grape Fruit Tea', 'Grape fruit flavored tea', 5.00, 35, 1, 'grape_fruit_tea.jpg', 'Available'),
('Hawaiian Fruit Tea', 'Hawaiian tropical fruit tea', 7.00, 25, 1, 'hawaiian_fruit_tea.jpg', 'Available'),
('Kiwi Fruit Tea', 'Kiwi flavored fruit tea', 7.00, 28, 1, 'kiwi_fruit_tea.jpg', 'Available'),
('Peach Jasmine Tea', 'Peach jasmine tea', 6.00, 32, 1, 'peach_jasmine_tea.jpg', 'Available'),
('Chocolate Sundae', 'Rich chocolate ice cream sundae', 5.00, 60, 2, 'chocolate_sundae.jpg', 'Available'),
('Mango Sundae', 'Fresh mango ice cream sundae', 5.00, 45, 2, 'mango_sundae.jpg', 'Available'),
('Strawberry Sundae', 'Strawberry ice cream sundae', 5.00, 30, 2, 'strawberry_sundae.jpg', 'Available'),
('Lychee Sundae', 'Lychee ice cream sundae', 5.00, 40, 2, 'lychee_sundae.jpg', 'Available'),
('Supreme Chocolate Sundae', 'Supreme chocolate ice cream sundae', 8.00, 25, 2, 'supreme_chocolate_sundae.jpg', 'Available'),
('Vanilla Ice Cream', 'Classic vanilla ice cream', 3.00, 50, 2, 'vanilla_ice_cream.jpg', 'Available'),
('Matcha Ice Cream', 'Matcha flavored ice cream', 3.00, 35, 2, 'matcha_ice_cream.jpg', 'Available'),
('Chocolate Ice Cream', 'Dark chocolate ice cream', 3.00, 45, 2, 'chocolate_ice_cream.jpg', 'Available');

COMMIT;
