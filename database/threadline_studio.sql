-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 21, 2026 at 03:25 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

-- Create and select the ThreadLine Studio database first.
-- On shared hosting, the hosting control panel may require you
-- to create the database there before importing this file.
CREATE DATABASE IF NOT EXISTS `threadline_studio`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `threadline_studio`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `threadline_studio`
--

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `item_name` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`id`, `item_name`, `category`, `description`, `quantity`, `unit_price`, `image_path`, `created_at`, `updated_at`) VALUES
(1, 'Classic White T-Shirt', 'T-Shirts', 'Basic cotton white t-shirt suitable for everyday wear.', 15, 29.90, 'uploads/white-tshirt.jpg', '2026-12-20 04:40:38', '2026-12-20 04:40:38'),
(2, 'Oversized Black Hoodie', 'Hoodies', 'Comfortable oversized hoodie with a minimal design.', 3, 89.90, 'uploads/black-hoodie.jpg', '2026-12-20 04:40:38', '2026-12-20 04:40:38'),
(3, 'Blue Denim Jeans', 'Jeans', 'Classic blue denim jeans with a slim-fit design.', 8, 119.90, 'uploads/blue-jeans.jpg', '2026-12-20 04:40:38', '2026-12-20 04:40:38'),
(4, 'Floral Summer Dress', 'Dresses', 'Lightweight floral dress suitable for casual outings.', 0, 79.90, 'uploads/floral-dress.jpg', '2026-12-20 04:40:38', '2026-12-20 04:40:38'),
(5, 'Beige Casual Jacket', 'Jackets', 'Stylish beige jacket suitable for daily outfits.', 2, 139.90, 'uploads/beige-jacket.jpg', '2026-12-20 04:40:38', '2026-12-20 04:40:38'),
(6, 'Black Straight Leg Pants', 'Pants', 'Comfortable straight-leg trousers for casual and formal wear.', 12, 69.90, 'uploads/black-pants.jpg', '2026-12-20 04:40:38', '2026-12-20 04:40:38'),
(7, 'Pink Cropped Blouse', 'Blouses', 'Elegant pink cropped blouse with a modern design.', 1, 49.90, 'uploads/pink-blouse.jpg', '2026-12-20 04:40:38', '2026-12-20 04:40:38'),
(8, 'Grey Knit Cardigan', 'Cardigans', 'Soft knitted cardigan suitable for layering.', 6, 99.90, 'uploads/grey-cardigan.jpg', '2026-12-20 04:40:38', '2026-12-20 04:40:38');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `created_at`) VALUES
(1, 'Qaizatu Roslan', 'qaizaroslan@gmail.com', '$2y$10$w1x0Mnw7.IoWjSUzsyDQXuBpOzeClmH3EZzFIUVkonfPdBOMsrNru', '2026-12-21 14:24:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`),
  ADD KEY `fk_password_resets_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
