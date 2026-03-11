-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 11, 2026 at 09:57 PM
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
-- Database: `appane_fonda`
--

-- --------------------------------------------------------

--
-- Table structure for table `ingredients`
--

CREATE TABLE `ingredients` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `supplier` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ingredients`
--

INSERT INTO `ingredients` (`id`, `name`, `supplier`) VALUES
(1, 'Farina ', 'Mulino Bianco'),
(2, 'Uova ', 'Rtl'),
(3, 'Zucchero', 'Eurospin'),
(4, 'Formaggio', 'Prato'),
(5, 'Salsa', 'Despar');

-- --------------------------------------------------------

--
-- Table structure for table `menu_history`
--

CREATE TABLE `menu_history` (
  `id` int(11) NOT NULL,
  `menu_name` varchar(200) NOT NULL,
  `product_ids` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_history`
--

INSERT INTO `menu_history` (`id`, `menu_name`, `product_ids`, `created_at`) VALUES
(1, 'Menu Pasquale', '1,2,3,6,4,5', '2026-03-11 21:28:19');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `is_read`, `created_at`, `read_at`) VALUES
(1, 3, 'ciao', 1, '2026-03-11 21:46:50', '2026-03-11 21:48:34'),
(2, 2, 'ciao', 1, '2026-03-11 21:47:26', '2026-03-11 21:48:16');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `guest_name` varchar(120) DEFAULT NULL,
  `guest_email` varchar(180) DEFAULT NULL,
  `guest_phone` varchar(30) DEFAULT NULL,
  `delivery_address` varchar(255) NOT NULL,
  `delivery_cap` varchar(10) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `actual_amount` decimal(10,2) DEFAULT NULL,
  `status` enum('Da confermare','Confermato','In preparazione','Consegnato','Annullato') NOT NULL DEFAULT 'Confermato',
  `admin_note` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `guest_name`, `guest_email`, `guest_phone`, `delivery_address`, `delivery_cap`, `total_amount`, `actual_amount`, `status`, `admin_note`, `created_at`) VALUES
(1, NULL, 'Mario Rossi', 'mario@email.it', '1231234567', 'Via Morosini 12, Trieste', '34100', 27.50, NULL, 'Consegnato', '', '2026-03-11 21:29:54'),
(2, 2, NULL, NULL, NULL, 'via gorizia 2, Trieste', '34100', 27.00, NULL, 'Consegnato', '', '2026-03-11 21:31:17'),
(3, 3, NULL, NULL, NULL, 'via venezia 3, Monfalcone', '34074', 19.50, NULL, 'Consegnato', '', '2026-03-11 21:32:47'),
(4, 3, NULL, NULL, NULL, 'via venezia 3, Monfalcone', '34074', 24.00, NULL, 'Consegnato', 'CAP 34074 — fuori zona 34100, richiede approvazione manuale', '2026-03-11 21:48:58'),
(5, 4, NULL, NULL, NULL, 'via trieste 32, Gorizia', '34098', 69.00, NULL, 'Consegnato', 'CAP 34098 — fuori zona 34100, richiede approvazione manuale', '2026-03-11 21:51:18');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `price_at_order` decimal(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price_at_order`) VALUES
(1, 1, 2, 1, 6.50),
(2, 1, 3, 2, 8.00),
(3, 1, 6, 1, 5.00),
(4, 2, 1, 1, 4.50),
(5, 2, 2, 1, 6.50),
(6, 2, 3, 1, 8.00),
(7, 2, 4, 1, 2.00),
(8, 2, 5, 1, 6.00),
(9, 3, 2, 1, 6.50),
(10, 3, 3, 1, 8.00),
(11, 3, 6, 1, 5.00),
(12, 4, 1, 1, 4.50),
(13, 4, 2, 1, 6.50),
(14, 4, 3, 1, 8.00),
(15, 4, 6, 1, 5.00),
(16, 5, 1, 11, 4.50),
(17, 5, 2, 1, 6.50),
(18, 5, 3, 1, 8.00),
(19, 5, 6, 1, 5.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `price` decimal(8,2) NOT NULL,
  `category` enum('Pane','Pizze','La Briocha') NOT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `category`, `image_url`, `is_deleted`, `created_at`) VALUES
(1, 'Pane Bianco', 4.50, 'Pane', 'photo/1773260634_pane_bianco.jpg', 0, '2026-03-11 21:23:54'),
(2, 'Pane Segale', 6.50, 'Pane', 'photo/1773260678_pane_segale.jpg', 0, '2026-03-11 21:24:38'),
(3, 'Pizza Formaggio', 8.00, 'Pizze', 'photo/1773260751_pizza_formaggi.jpg', 0, '2026-03-11 21:25:51'),
(4, 'Brioche', 2.00, 'La Briocha', 'photo/1773260785_brioche_semplice.jpg', 0, '2026-03-11 21:26:25'),
(5, 'Brioche Integrale', 6.00, 'La Briocha', 'photo/1773260819_brioche_integrale.jpg', 0, '2026-03-11 21:26:59'),
(6, 'Pizza Margharita', 5.00, 'Pizze', 'photo/1773260861_pizza_margherita_bio.png', 0, '2026-03-11 21:27:41');

-- --------------------------------------------------------

--
-- Table structure for table `product_ingredients`
--

CREATE TABLE `product_ingredients` (
  `product_id` int(11) NOT NULL,
  `ingredient_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_ingredients`
--

INSERT INTO `product_ingredients` (`product_id`, `ingredient_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(2, 1),
(2, 2),
(2, 3),
(3, 1),
(3, 2),
(3, 4),
(3, 5),
(4, 1),
(4, 4),
(4, 5),
(5, 1),
(5, 4),
(5, 5),
(6, 1),
(6, 2),
(6, 4),
(6, 5);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(180) NOT NULL,
  `password` varchar(255) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `cap` varchar(10) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `address`, `cap`, `phone`, `role`, `created_at`) VALUES
(1, 'Signora Fane', 'admin@appane.it', '$2y$10$T7z/uMtXC8Z8EgiYVtUUQ.NFykZD4dF8qCAyhzD7m50APuF6SvYHm', NULL, NULL, NULL, 'admin', '2026-03-11 20:56:58'),
(2, 'Ratul', 'ratul@email.it', '$2y$10$08ctA3XCfO1pBZ1f1NgW2uDdLVCTsIiY/Nl/7lbs9jy/xIMUnA0rK', 'via gorizia 2, Trieste', '34100', '3331234567', 'user', '2026-03-11 21:31:17'),
(3, 'Andrew', 'hu@gmail.it', '$2y$10$OssTTln45x8QEc.5F4AHFulnD2E9DJOag5IasElcJ.xhzV6aFFtOG', 'via venezia 3, Monfalcone', '34074', '1234567123', 'user', '2026-03-11 21:32:47'),
(4, 'cesare', 'cesare@email.it', '$2y$10$VJgSlISyfxCfpI7F9xkvGu7LPuGDCYKfzCBow/LrmAKSFWOC4E3mO', 'via trieste 32, Gorizia', '34098', '1234567123', 'user', '2026-03-11 21:50:23');

-- --------------------------------------------------------

--
-- Table structure for table `weekly_menu`
--

CREATE TABLE `weekly_menu` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `weekly_menu`
--

INSERT INTO `weekly_menu` (`id`, `product_id`) VALUES
(1, 1),
(2, 2),
(3, 3),
(5, 4),
(6, 5),
(4, 6);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ingredients`
--
ALTER TABLE `ingredients`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `menu_history`
--
ALTER TABLE `menu_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notif_user` (`user_id`),
  ADD KEY `idx_notif_is_read` (`is_read`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_orders_user` (`user_id`),
  ADD KEY `idx_orders_status` (`status`),
  ADD KEY `idx_orders_created` (`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_oi_order` (`order_id`),
  ADD KEY `idx_oi_product` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_products_category` (`category`),
  ADD KEY `idx_products_is_deleted` (`is_deleted`);

--
-- Indexes for table `product_ingredients`
--
ALTER TABLE `product_ingredients`
  ADD PRIMARY KEY (`product_id`,`ingredient_id`),
  ADD KEY `ingredient_id` (`ingredient_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `weekly_menu`
--
ALTER TABLE `weekly_menu`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ingredients`
--
ALTER TABLE `ingredients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `menu_history`
--
ALTER TABLE `menu_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `weekly_menu`
--
ALTER TABLE `weekly_menu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `product_ingredients`
--
ALTER TABLE `product_ingredients`
  ADD CONSTRAINT `product_ingredients_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_ingredients_ibfk_2` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `weekly_menu`
--
ALTER TABLE `weekly_menu`
  ADD CONSTRAINT `weekly_menu_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
