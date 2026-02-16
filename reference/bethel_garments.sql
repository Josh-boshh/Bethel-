-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 15, 2025 at 04:05 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `bethel_garments`
--

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone_number` varchar(15) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`customer_id`, `first_name`, `last_name`, `email`, `phone_number`, `password_hash`, `address`, `created_at`, `updated_at`) VALUES
(1, 'Joshua', 'David', 'joshbosh103@gmail.com', '09160652992', '$2y$10$EUJJjK99DS8QPybgtAnGnuTB1ChRbb8e4tBeI0YEBjI84k.WH0jiK', NULL, '2025-09-04 01:46:22', '2025-09-04 01:46:22'),
(2, 'Joshua', 'David', 'dan@gmail.com', '09160652993', '$2y$10$llK7sMLJq97.mTjkIpDI1.TIIQCkW7Hcw.TkgvHM07bPqJiuVkQr2', 'sunnyvale', '2025-09-04 08:32:53', '2025-09-15 11:21:28'),
(3, 'Zoe', 'Temple', 'zoetempleinschool@gmail.com', '07053530859', '$2y$10$IvYhfaRlND9NqUVlIni55eaR6fa681v5qRBQGV.HBAFzmB/jVuK4y', 'your cock', '2025-09-17 17:07:23', '2025-09-17 17:07:23'),
(4, 'Sonic', 'The Hedge', 'sonic@gmail.com', '0809111111', '$2y$10$xiOVIgVls3HZKcC.OqnT5en/w3PGTdph1cD8IF8wATrz37SZsvCmi', 'sonic-green-hil-zone', '2025-09-19 15:04:25', '2025-09-19 15:04:25');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `order_status` enum('Pending','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `total_amount` decimal(10,2) NOT NULL,
  `shipping_type` varchar(50) NOT NULL DEFAULT 'Delivery',
  `pickup_location` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `customer_id`, `order_date`, `order_status`, `total_amount`, `shipping_type`, `pickup_location`) VALUES
(16, 2, '2025-09-17 13:52:57', 'Cancelled', 60004.00, 'Delivery', NULL),
(17, 2, '2025-09-17 14:07:41', 'Pending', 20000.00, 'Pickup', 'Kaura market, opposite Prince and princess'),
(18, 2, '2025-09-17 14:10:11', 'Pending', 20000.00, 'Delivery', NULL),
(19, 2, '2025-09-17 14:11:14', 'Pending', 2.00, 'Pickup', 'Sahara market, lokogoma'),
(20, 2, '2025-09-17 14:12:58', 'Pending', 20002.00, 'Delivery', NULL),
(21, 3, '2025-09-17 17:13:00', 'Pending', 2.00, 'Pickup', 'Sahara market, lokogoma'),
(22, 3, '2025-09-17 18:35:37', 'Pending', 20000.00, 'Delivery', NULL),
(23, 3, '2025-09-17 18:39:33', 'Pending', 2.00, 'Delivery', NULL),
(24, 3, '2025-09-18 12:43:46', 'Pending', 20000.00, 'Pickup', 'Bethel Sheets & Garments Store'),
(25, 3, '2025-09-18 12:44:17', 'Pending', 20000.00, 'Delivery', NULL),
(26, 3, '2025-09-19 11:43:51', 'In Progress', 2.00, 'Delivery', NULL),
(27, 2, '2025-09-19 14:36:31', 'Cancelled', 120018.00, 'Pickup', 'Sahara market, lokogoma'),
(28, 2, '2025-09-22 08:33:58', 'Pending', 20000.00, 'Delivery', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `product_category` enum('Duvet','Bedding','Traditional Wear') NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock_level` int(11) NOT NULL DEFAULT 0,
  `fabric_type` varchar(100) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `original_image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `product_name`, `product_category`, `description`, `price`, `stock_level`, `fabric_type`, `image_path`, `original_image_path`, `created_at`, `updated_at`) VALUES
(14, 'Duvet', 'Duvet', 'soft', 20000.00, 1, 'Silk', 'uploads/images/68e398bec3233_thumb.jpeg', 'uploads/original_images/68e398bec3233_original.jpeg', '2025-10-06 10:23:58', '2025-10-06 10:23:58');

-- --------------------------------------------------------

--
-- Table structure for table `shipping`
--

CREATE TABLE `shipping` (
  `shipping_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shipping`
--

INSERT INTO `shipping` (`shipping_id`, `order_id`, `full_name`, `phone_number`, `address`, `city`, `state`) VALUES
(1, 16, 'Joshua David', '09160652993', 'sunnyvale', 'Abuja', 'FCT'),
(2, 18, 'Joshua David', '09160652993', 'sunnyvale', 'Abuja', 'FCT'),
(3, 20, 'Joshua David', '09160652993', 'sunnyvale', 'Abuja', 'FCT'),
(4, 22, 'Zoe Temple', '07053530859', 'your cock', 'Abuja', 'FCT'),
(5, 23, 'Zoe Temple', '07053530859', 'your cock', 'Abuja', 'FCT'),
(6, 25, 'Zoe Temple', '07053530859', 'your cock', 'abuja', 'fct'),
(7, 26, 'Zoe Temple', '07053530859', 'your cock', 'Abuja', 'FCT'),
(8, 28, 'Joshua David', '09160652993', 'sunnyvale', 'Abuja', 'FCT');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staff_id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone_number` varchar(15) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('Admin','Staff') NOT NULL DEFAULT 'Staff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`staff_id`, `username`, `email`, `phone_number`, `password_hash`, `role`, `created_at`, `updated_at`) VALUES
(0, 'notyourregulardan', 'joshbosh103@gmail.com', '09160652992', '$2y$10$llK7sMLJq97.mTjkIpDI1.TIIQCkW7Hcw.TkgvHM07bPqJiuVkQr2', 'Admin', '2025-09-04 01:31:52', '2025-09-15 11:09:47');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `shipping`
--
ALTER TABLE `shipping`
  ADD PRIMARY KEY (`shipping_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staff_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `shipping`
--
ALTER TABLE `shipping`
  MODIFY `shipping_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `staff_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `shipping`
--
ALTER TABLE `shipping`
  ADD CONSTRAINT `shipping_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
