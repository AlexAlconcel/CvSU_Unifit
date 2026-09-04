-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 23, 2025 at 05:39 AM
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
-- Database: `cvsu_unifit_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `adminlog_tbl`
--

CREATE TABLE `adminlog_tbl` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `pin_num` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `adminlog_tbl`
--

INSERT INTO `adminlog_tbl` (`id`, `username`, `password`, `email`, `name`, `pin_num`) VALUES
(1, 'admin', '123', 'emart@gmail.com', 'Emart', 11111);

-- --------------------------------------------------------

--
-- Table structure for table `gcash_otp`
--

CREATE TABLE `gcash_otp` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `gcash_number` varchar(15) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `expires_at` datetime NOT NULL,
  `verified` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gcash_otp`
--

INSERT INTO `gcash_otp` (`id`, `user_id`, `gcash_number`, `otp_code`, `expires_at`, `verified`, `created_at`) VALUES
(1, 2, '09568860401', '789749', '2025-08-23 05:05:29', 0, '2025-08-23 11:00:29'),
(66, 2, '09481759676', '050627', '2025-08-23 05:16:17', 0, '2025-08-23 11:11:17');

-- --------------------------------------------------------

--
-- Table structure for table `gcash_payments`
--

CREATE TABLE `gcash_payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `gcash_number` varchar(15) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_reference` varchar(50) NOT NULL,
  `status` enum('pending','completed','failed') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gcash_payments`
--

INSERT INTO `gcash_payments` (`id`, `order_id`, `gcash_number`, `amount`, `payment_reference`, `status`, `created_at`) VALUES
(1, 25, '09568860401', 500.00, 'GCASH-68A90F6AA1DA8', 'completed', '2025-08-23 08:46:34'),
(2, 23, '09568860401', 500.00, 'GCASH-68A9108195D80', 'completed', '2025-08-23 08:51:13'),
(3, 24, '09568860401', 500.00, 'GCASH-68A91094792B2', 'completed', '2025-08-23 08:51:32'),
(4, 26, '09568860401', 500.00, 'GCASH-68A91B922EC19', 'completed', '2025-08-23 09:38:26'),
(5, 27, '09568860401', 500.00, 'GCASH-68A91C3B538B6', 'completed', '2025-08-23 09:41:15'),
(6, 28, '09568860401', 500.00, 'GCASH-68A91EB3348DA', 'completed', '2025-08-23 09:51:47'),
(7, 31, '09481759676', 500.00, 'GCASH-68A92CB27AE4E', 'completed', '2025-08-23 10:51:30'),
(8, 33, '09568860401', 500.00, 'GCASH-68A92EEA16F73', 'completed', '2025-08-23 11:00:58'),
(9, 35, '09481759676', 500.00, 'GCASH-68A9316031D69', 'completed', '2025-08-23 11:11:28');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `size` varchar(50) NOT NULL,
  `color` varchar(50) NOT NULL,
  `payment_method` varchar(100) NOT NULL,
  `gcash_number` varchar(15) DEFAULT NULL,
  `phone_number` varchar(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `order_status` varchar(50) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `pickup_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `product_id`, `quantity`, `size`, `color`, `payment_method`, `gcash_number`, `phone_number`, `email`, `total_amount`, `order_status`, `created_at`, `pickup_date`) VALUES
(19, 2, 79, 3, 'medium', '', 'Cash on Pickup', NULL, '1231231231', 'emarito@gmail.com', 1500.00, 'refunded', '2025-08-22 23:22:00', '2025-08-24'),
(20, 2, 79, 3, 'medium', '', 'Cash on Pickup', NULL, '1231231231', 'emarito@gmail.com', 1500.00, 'picked up', '2025-08-22 23:25:28', '2025-08-24'),
(21, 2, 80, 1, 'medium', '', 'Cash on Pickup', NULL, '1231231231', 'alexanderalconcel5@gmail.com', 500.00, 'cancelled', '2025-08-22 23:28:46', NULL),
(22, 2, 81, 1, 'small', '', 'Cash on Pickup', NULL, '1231231231', 'joebethcalagos@gmail.com', 350.00, 'refunded', '2025-08-22 23:29:31', '2025-08-24'),
(23, 2, 79, 1, 'small', '', 'GCash', '09568860401', '1231231231', 'alexanderalconcel5@gmail.com', 500.00, 'paid', '2025-08-23 00:13:34', '2025-08-24'),
(24, 2, 79, 1, 'small', '', 'GCash', '09568860401', '1231231231', 'joebethcalagos@gmail.com', 500.00, 'paid', '2025-08-23 00:17:23', '2025-08-24'),
(25, 2, 79, 1, 'small', '', 'GCash', '09568860401', '09568860401', 'alexander.alconcel@cvsu.edu.ph', 500.00, 'picked up', '2025-08-23 00:19:41', '2025-08-24'),
(26, 2, 79, 1, 'small', '', 'GCash', '09568860401', '09481759676', 'alexander.alconcel@cvsu.edu.ph', 500.00, 'paid', '2025-08-23 01:38:07', NULL),
(27, 2, 79, 1, 'small', '', 'GCash', '09568860401', '09568860401', 'alexanderalconcel5@gmail.com', 500.00, 'refunded', '2025-08-23 01:40:49', NULL),
(28, 2, 79, 1, 'small', '', 'GCash', '09568860401', '09481759676', 'joebethcalagos@gmail.com', 500.00, 'picked up', '2025-08-23 01:51:04', '2025-08-24'),
(29, 2, 80, 1, 'small', '', 'Cash on Pickup', NULL, '09481759676', 'bernardinolvgeneile@gmail.com', 500.00, 'verified', '2025-08-23 02:19:51', '2025-08-24'),
(30, 2, 79, 1, 'small', '', 'Cash on Pickup', NULL, '1231231231', 'joebethcalagos@gmail.com', 500.00, 'verified', '2025-08-23 02:48:32', '2025-08-24'),
(31, 2, 80, 1, 'xl', '', 'GCash', '09481759676', '09481759676', 'emarito@gmail.com', 500.00, 'paid', '2025-08-23 02:50:57', NULL),
(32, 2, 79, 1, 'small', '', 'Cash on Pickup', NULL, '1231231231', 'alexanderalconcel5@gmail.com', 500.00, 'pending', '2025-08-23 02:58:59', NULL),
(33, 2, 79, 1, 'small', '', 'GCash', '09568860401', '09481759676', 'bernardinolvgeneile@gmail.com', 500.00, 'paid', '2025-08-23 03:00:03', NULL),
(34, 2, 79, 1, 'small', '', 'Cash on Pickup', NULL, '09481759676', 'alexander.alconcel@cvsu.edu.ph', 500.00, 'refunded', '2025-08-23 03:09:06', '2025-08-24'),
(35, 2, 79, 1, 'large', '', 'GCash', '09481759676', '09481759676', 'emarito@gmail.com', 500.00, 'picked up', '2025-08-23 03:10:50', '2025-08-24');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','disabled') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `image_url`, `description`, `category`, `created_at`, `status`) VALUES
(79, 'CvSU College Uniform Polo - Men', 500.00, 'assets/men-polo.png', 'Official CvSU college uniform for male students. Made from high-quality fabric with comfortable fit.', 'Men', '2025-08-22 19:04:01', 'disabled'),
(80, 'CvSU College Uniform Polo - Women', 500.00, 'assets/women-polo.png', 'Official CvSU college uniform for female students. Elegant design with proper fit.', 'Women', '2025-08-22 19:04:01', 'active'),
(81, 'CvSU College PE Uniform Shirt', 350.00, 'assets/pe-shirtt.png', 'Junior High School uniform for male students. Durable and comfortable for daily wear.', 'Unisex', '2025-08-22 19:04:01', 'active'),
(82, 'CvSU DIT Department Shirt', 600.00, 'assets/it-shirttt.png', 'Junior High School uniform for female students. Stylish and comfortable design.', 'Unisex', '2025-08-22 19:04:01', 'active'),
(83, 'CvSU College Uniform Pants - Men', 250.00, 'assets/pants-men.png', 'Physical Education uniform for all students. Lightweight and breathable fabric.', 'Men', '2025-08-22 19:04:01', 'active'),
(84, 'CvSU College Uniform Pants - Women', 250.00, 'assets/pants-womne.png', 'Official CvSU ID lace for student identification. High-quality material.', 'Women', '2025-08-22 19:04:01', 'active'),
(85, 'CvSU College PE Uniform Pants Design 1', 300.00, 'assets/pe-design1.png', 'CvSU branded cap. Perfect for outdoor activities and events.', 'Unisex', '2025-08-22 19:04:01', 'active'),
(86, 'CvSU College PE Uniform Pants Design 2', 300.00, 'assets/pe-design2.png', 'CvSU branded bag. Spacious and durable for carrying books and supplies.', 'Unisex', '2025-08-22 19:04:01', 'active');

--
-- Triggers `products`
--
DELIMITER $$
CREATE TRIGGER `products_au_stockname` AFTER UPDATE ON `products` FOR EACH ROW UPDATE product_stock SET product_name = NEW.name WHERE product_id = NEW.id
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `product_stock`
--

CREATE TABLE `product_stock` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL DEFAULT '',
  `design` varchar(50) NOT NULL DEFAULT '',
  `size` varchar(50) NOT NULL DEFAULT '',
  `quantity` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_stock`
--

INSERT INTO `product_stock` (`id`, `product_id`, `product_name`, `design`, `size`, `quantity`, `created_at`, `updated_at`) VALUES
(729, 79, 'CvSU College Uniform Polo - Men', '', 'small', 4, '2025-08-22 23:09:02', '2025-08-23 03:18:04'),
(730, 79, 'CvSU College Uniform Polo - Men', '', 'medium', 20, '2025-08-22 23:09:02', '2025-08-23 03:21:38'),
(731, 79, 'CvSU College Uniform Polo - Men', '', 'large', 5, '2025-08-22 23:09:02', '2025-08-23 03:21:37'),
(732, 79, 'CvSU College Uniform Polo - Men', '', 'xl', 5, '2025-08-22 23:09:02', '2025-08-22 23:09:02'),
(733, 80, 'CvSU College Uniform Polo - Women', '', 'small', 4, '2025-08-22 23:27:20', '2025-08-23 02:21:38'),
(734, 80, 'CvSU College Uniform Polo - Women', '', 'medium', 5, '2025-08-22 23:27:20', '2025-08-22 23:27:20'),
(735, 80, 'CvSU College Uniform Polo - Women', '', 'large', 5, '2025-08-22 23:27:20', '2025-08-22 23:27:20'),
(736, 80, 'CvSU College Uniform Polo - Women', '', 'xl', 5, '2025-08-22 23:27:20', '2025-08-22 23:27:20'),
(737, 81, 'CvSU College PE Uniform Shirt', '', 'small', 12, '2025-08-22 23:28:07', '2025-08-23 02:03:01'),
(738, 81, 'CvSU College PE Uniform Shirt', '', 'medium', 12, '2025-08-22 23:28:07', '2025-08-22 23:28:07'),
(739, 81, 'CvSU College PE Uniform Shirt', '', 'large', 15, '2025-08-22 23:28:07', '2025-08-23 02:28:32'),
(740, 81, 'CvSU College PE Uniform Shirt', '', 'xl', 5, '2025-08-22 23:28:07', '2025-08-22 23:28:07'),
(741, 82, 'CvSU DIT Department Shirt', '', 'small', 5, '2025-08-23 02:29:00', '2025-08-23 02:29:00'),
(742, 82, 'CvSU DIT Department Shirt', '', 'medium', 5, '2025-08-23 02:29:00', '2025-08-23 02:29:00'),
(743, 82, 'CvSU DIT Department Shirt', '', 'large', 8, '2025-08-23 02:29:00', '2025-08-23 02:29:00'),
(744, 82, 'CvSU DIT Department Shirt', '', 'xl', 14, '2025-08-23 02:29:00', '2025-08-23 02:29:00'),
(745, 83, 'CvSU College Uniform Pants - Men', '', 'small', 13, '2025-08-23 02:29:15', '2025-08-23 02:29:15'),
(746, 83, 'CvSU College Uniform Pants - Men', '', 'medium', 43, '2025-08-23 02:29:15', '2025-08-23 02:29:15'),
(747, 83, 'CvSU College Uniform Pants - Men', '', 'large', 23, '2025-08-23 02:29:15', '2025-08-23 02:29:15'),
(748, 83, 'CvSU College Uniform Pants - Men', '', 'xl', 2, '2025-08-23 02:29:15', '2025-08-23 02:29:15');

--
-- Triggers `product_stock`
--
DELIMITER $$
CREATE TRIGGER `product_stock_bi` BEFORE INSERT ON `product_stock` FOR EACH ROW SET NEW.product_name = (SELECT name FROM products WHERE id = NEW.product_id)
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `product_stock_bu` BEFORE UPDATE ON `product_stock` FOR EACH ROW SET NEW.product_name = (SELECT name FROM products WHERE id = NEW.product_id)
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `studlog_tbl`
--

CREATE TABLE `studlog_tbl` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `course` varchar(255) NOT NULL,
  `student_number` bigint(20) NOT NULL,
  `level` varchar(255) NOT NULL,
  `contact_number` bigint(20) NOT NULL,
  `status` enum('active','disabled') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `studlog_tbl`
--

INSERT INTO `studlog_tbl` (`id`, `name`, `password`, `email`, `course`, `student_number`, `level`, `contact_number`, `status`) VALUES
(2, 'Alex Alconcel', '$2y$10$F0HXjQtXsBExM21IEXFdyeuJ/IPnMgbiovtpeFESw9yXOxTtkENDS', 'emarito@gmail.com', 'BSIS', 202310455, '3rd Year', 1231231231, 'active'),
(3, 'Emart Rome', '$2y$10$ulwmC8AObdoyd2Eo/eUsUe6rPvmM4Sj2MWvDT8GD5o/kq3dP2aWI.', 'alexander.alconcel@cvsu.edu.ph', 'BSIT', 202310457, '3rd Year', 1231231231, 'active'),
(4, 'Andrey Bernardinos', '$2y$10$CtcqVn1Gi10ZORpJyF43Pe8blDFZ6b.Um6LnQ8J5iARlxb8MX.Fxq', 'joebethcalagos@gmail.com', 'BSIT', 2023104561, '3rd Year', 1231231231, 'active'),
(5, 'Emart Salazar', '$2y$10$cNVK/3C00h1J0.Ic8b4j.uyQduxFO7b5o9XiqVujGAYGHsf9l72fu', 'bernardinolvgeneile@gmail.com', 'BSIT', 202310488, '3rd Year', 9568860401, 'active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `adminlog_tbl`
--
ALTER TABLE `adminlog_tbl`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `gcash_otp`
--
ALTER TABLE `gcash_otp`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_gcash` (`user_id`,`gcash_number`),
  ADD KEY `idx_user_gcash` (`user_id`,`gcash_number`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `gcash_payments`
--
ALTER TABLE `gcash_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_reference` (`payment_reference`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_payment_ref` (`payment_reference`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_payment_method` (`payment_method`),
  ADD KEY `idx_gcash_number` (`gcash_number`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_stock`
--
ALTER TABLE `product_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_design_size` (`product_id`,`design`,`size`),
  ADD UNIQUE KEY `product_size` (`product_id`,`size`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `studlog_tbl`
--
ALTER TABLE `studlog_tbl`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `adminlog_tbl`
--
ALTER TABLE `adminlog_tbl`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `gcash_otp`
--
ALTER TABLE `gcash_otp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `gcash_payments`
--
ALTER TABLE `gcash_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=98;

--
-- AUTO_INCREMENT for table `product_stock`
--
ALTER TABLE `product_stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=749;

--
-- AUTO_INCREMENT for table `studlog_tbl`
--
ALTER TABLE `studlog_tbl`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `studlog_tbl` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_stock`
--
ALTER TABLE `product_stock`
  ADD CONSTRAINT `product_stock_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
