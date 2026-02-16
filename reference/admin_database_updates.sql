-- SQL script to add missing columns for admin functionality
-- Run this in your MySQL database to update the schema

-- Add status column to customers table
ALTER TABLE `customers` ADD COLUMN `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active' AFTER `address`;

-- Add additional customer fields that the admin system expects
ALTER TABLE `customers` ADD COLUMN `phone` VARCHAR(15) DEFAULT NULL AFTER `phone_number`;
ALTER TABLE `customers` ADD COLUMN `city` VARCHAR(100) DEFAULT NULL AFTER `address`;
ALTER TABLE `customers` ADD COLUMN `state` VARCHAR(100) DEFAULT NULL AFTER `city`;
ALTER TABLE `customers` ADD COLUMN `zip_code` VARCHAR(20) DEFAULT NULL AFTER `state`;
ALTER TABLE `customers` ADD COLUMN `country` VARCHAR(100) DEFAULT NULL AFTER `zip_code`;

-- Update the orders table to use more standard status names
ALTER TABLE `orders` CHANGE COLUMN `order_status` `status` ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending';

-- Add missing columns to products table if they don't exist
CREATE TABLE IF NOT EXISTS `products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `category` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive','out_of_stock') NOT NULL DEFAULT 'active',
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Update the order_items table to include price field
ALTER TABLE `order_items` ADD COLUMN `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `quantity`;

-- Update existing order_items with prices (you may need to adjust this based on your current data)
UPDATE `order_items` oi 
JOIN `products` p ON oi.product_id = p.product_id 
SET oi.price = p.price 
WHERE oi.price = 0.00;