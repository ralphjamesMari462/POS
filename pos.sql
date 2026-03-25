-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 15, 2026 at 08:58 AM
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
-- Database: `pos`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','archived') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `created_at`, `status`) VALUES
(1, 'Beverages', '2025-12-22 02:03:56', 'active'),
(2, 'Snacks', '2025-12-22 02:03:56', 'active'),
(3, 'Dairy', '2025-12-22 02:03:56', 'active'),
(4, 'Household', '2025-12-22 02:03:56', 'active'),
(9, 'Medicine', '2026-01-12 10:23:10', 'active'),
(10, 'Cakes', '2026-01-14 02:10:41', 'active'),
(12, 'Noodles', '2026-02-17 11:04:57', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`customer_id`, `customer_name`, `contact_number`, `created_at`, `status`) VALUES
(1, 'Juan Dela Cruz', '09112223333', '2025-12-22 02:03:56', 'active'),
(2, 'Maria Santos', '09223334444', '2025-12-22 02:03:56', 'active'),
(5, 'micah', NULL, '2025-12-30 07:30:58', 'active'),
(6, 'as', NULL, '2025-12-30 07:48:48', 'active'),
(7, 'asd', '123', '2025-12-30 15:45:47', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_transactions`
--

CREATE TABLE `inventory_transactions` (
  `transaction_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `transaction_type` enum('in','out') NOT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_transactions`
--

INSERT INTO `inventory_transactions` (`transaction_id`, `product_id`, `supplier_id`, `quantity`, `transaction_type`, `unit_price`, `expected_delivery_date`, `status`, `transaction_date`) VALUES
(1, 1, 1, 50, 'in', NULL, NULL, 'Pending', '2025-12-22 02:03:56'),
(2, 2, 1, 100, 'in', NULL, NULL, 'Pending', '2025-12-22 02:03:56'),
(3, 3, 2, 40, 'in', NULL, NULL, 'Pending', '2025-12-22 02:03:56'),
(4, 4, 2, 30, 'in', NULL, NULL, 'Pending', '2025-12-22 02:03:56'),
(5, 3, NULL, 5, 'out', NULL, NULL, 'Pending', '2025-12-22 02:03:56'),
(6, 1, 1, 50, 'in', NULL, NULL, 'Pending', '2025-12-22 02:05:50'),
(7, 2, 1, 100, 'in', NULL, NULL, 'Pending', '2025-12-22 02:05:50'),
(8, 3, 2, 40, 'in', NULL, NULL, 'Pending', '2025-12-22 02:05:50'),
(9, 4, 2, 30, 'in', NULL, NULL, 'Pending', '2025-12-22 02:05:50'),
(10, 3, NULL, 5, 'out', NULL, NULL, 'Pending', '2025-12-22 02:05:50'),
(11, 1, NULL, 2, 'out', NULL, NULL, 'Pending', '2025-12-30 07:30:58'),
(12, 6, NULL, 12, 'out', NULL, NULL, 'Pending', '2025-12-30 07:48:48'),
(13, 5, NULL, 2, 'out', NULL, NULL, 'Pending', '2025-12-30 07:48:48'),
(14, 9, NULL, 2, 'out', NULL, NULL, 'Pending', '2025-12-31 17:21:59'),
(15, 11, 1, 150, 'in', NULL, NULL, 'Pending', '2026-01-12 10:28:40'),
(16, 15, 1, 150, 'in', NULL, NULL, 'Pending', '2026-01-12 10:28:49'),
(17, 14, 1, 150, 'in', NULL, NULL, 'Pending', '2026-01-12 10:28:59'),
(18, 12, 1, 150, 'in', NULL, NULL, 'Pending', '2026-01-12 10:29:10'),
(19, 13, 1, 150, 'in', NULL, NULL, 'Pending', '2026-01-12 10:30:15'),
(20, 11, NULL, 30, 'out', NULL, NULL, 'Pending', '2026-01-12 10:31:01'),
(21, 12, NULL, 30, 'out', NULL, NULL, 'Pending', '2026-01-12 10:31:01'),
(22, 13, NULL, 10, 'out', NULL, NULL, 'Pending', '2026-01-12 10:31:27'),
(23, 7, NULL, 1, 'out', NULL, NULL, 'Pending', '2026-01-12 10:31:27'),
(24, 6, NULL, 3, 'out', NULL, NULL, 'Pending', '2026-01-12 10:31:55'),
(25, 3, NULL, 5, 'out', NULL, NULL, 'Pending', '2026-01-12 10:31:55'),
(26, 2, NULL, 1, 'out', NULL, NULL, 'Pending', '2026-01-12 10:31:55'),
(27, 15, NULL, 10, 'out', NULL, NULL, 'Pending', '2026-01-12 10:33:12'),
(28, 7, NULL, 1, 'out', NULL, NULL, 'Pending', '2026-01-12 10:33:12'),
(29, 1, NULL, 1, 'out', NULL, NULL, 'Pending', '2026-01-12 17:01:35'),
(30, 3, NULL, 3, 'out', NULL, NULL, 'Pending', '2026-01-12 17:01:35'),
(31, 2, NULL, 1, 'out', NULL, NULL, 'Pending', '2026-01-12 17:01:35'),
(32, 12, NULL, 10, 'out', NULL, NULL, 'Pending', '2026-01-12 17:01:50'),
(33, 13, NULL, 5, 'out', NULL, NULL, 'Pending', '2026-01-12 19:10:29'),
(34, 2, NULL, 1, 'out', NULL, NULL, 'Pending', '2026-01-12 19:10:29'),
(35, 15, NULL, 10, 'out', NULL, NULL, 'Pending', '2026-01-12 19:11:28'),
(36, 14, NULL, 25, 'out', NULL, NULL, 'Pending', '2026-01-12 19:11:28'),
(37, 16, 1, 200, 'in', NULL, NULL, 'Pending', '2026-01-24 08:32:07'),
(38, 16, NULL, 15, 'out', NULL, NULL, 'Pending', '2026-01-24 08:32:31'),
(39, 16, NULL, 1, 'out', NULL, NULL, 'Pending', '2026-01-24 08:42:51'),
(40, 11, NULL, 115, 'out', NULL, NULL, 'Pending', '2026-02-01 10:58:38'),
(41, 11, 1, 145, 'in', NULL, NULL, 'Pending', '2026-02-01 11:01:10'),
(42, 11, NULL, 10, 'out', NULL, NULL, 'Pending', '2026-02-17 11:06:58'),
(43, 19, NULL, 1, 'out', NULL, NULL, 'Pending', '2026-02-17 11:06:58'),
(44, 19, NULL, 5, 'out', NULL, NULL, 'Pending', '2026-02-17 11:33:22'),
(45, 6, NULL, 2, 'out', NULL, NULL, 'Pending', '2026-02-17 11:33:22'),
(46, 19, NULL, 100, 'out', NULL, NULL, 'Pending', '2026-02-17 17:29:33'),
(47, 7, NULL, 50, 'out', NULL, NULL, 'Pending', '2026-02-17 17:31:13'),
(48, 13, NULL, 60, 'out', NULL, NULL, 'Pending', '2026-02-17 17:31:13'),
(49, 4, NULL, 50, 'out', NULL, NULL, 'Pending', '2026-02-17 17:32:24'),
(50, 11, NULL, 40, 'out', NULL, NULL, 'Pending', '2026-03-05 13:14:24');

-- --------------------------------------------------------

--
-- Table structure for table `po_receiving`
--

CREATE TABLE `po_receiving` (
  `receiving_id` int(11) NOT NULL,
  `purchase_order_id` int(11) NOT NULL,
  `receiving_date` datetime NOT NULL DEFAULT current_timestamp(),
  `received_by` int(11) NOT NULL,
  `remarks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `po_receiving`
--

INSERT INTO `po_receiving` (`receiving_id`, `purchase_order_id`, `receiving_date`, `received_by`, `remarks`) VALUES
(1, 7, '2026-03-09 20:31:19', 1, 'Received via Pending Deliveries list');

-- --------------------------------------------------------

--
-- Table structure for table `po_receiving_boxes`
--

CREATE TABLE `po_receiving_boxes` (
  `box_id` int(11) NOT NULL,
  `receiving_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `box_number` varchar(50) DEFAULT NULL,
  `quantity_per_box` int(11) NOT NULL,
  `number_of_boxes` int(11) NOT NULL,
  `total_quantity` int(11) GENERATED ALWAYS AS (`quantity_per_box` * `number_of_boxes`) STORED,
  `manufacturing_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `batch_number` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `low_stock_threshold` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','archived','pending') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `price`, `stock`, `low_stock_threshold`, `created_at`, `status`) VALUES
(1, 1, 'Coca Cola 1.5L', 65.00, 47, 0, '2025-12-22 02:03:56', 'active'),
(2, 1, 'Mineral Water 500ml', 20.00, 97, 0, '2025-12-22 02:03:56', 'active'),
(3, 2, 'Potato Chips', 35.00, 32, 0, '2025-12-22 02:03:56', 'active'),
(4, 3, 'Fresh Milk 1L', 75.00, 22, 0, '2025-12-22 02:03:56', 'active'),
(5, 4, 'Laundry Detergent', 120.00, 23, 0, '2025-12-22 02:03:56', 'active'),
(6, 1, 'Coca Cola 1.5L', 65.00, 33, 0, '2025-12-22 02:05:37', 'active'),
(7, 1, 'Mineral Water 500ml', 20.00, 48, 0, '2025-12-22 02:05:37', 'active'),
(8, 2, 'Potato Chips', 35.00, 40, 0, '2025-12-22 02:05:37', 'active'),
(9, 3, 'Fresh Milk 1L', 75.00, 28, 0, '2025-12-22 02:05:37', 'active'),
(11, 9, 'Biogesic', 10.00, 100, 0, '2026-01-12 10:23:24', 'active'),
(12, 9, 'Neozep', 10.00, 110, 0, '2026-01-12 10:23:52', 'active'),
(13, 9, 'Twynsta 40/5', 25.00, 175, 0, '2026-01-12 10:24:08', 'active'),
(14, 9, 'Mefenamic', 10.00, 225, 0, '2026-01-12 10:25:57', 'active'),
(15, 9, 'Lipitor', 25.00, 130, 0, '2026-01-12 10:28:09', 'active'),
(16, 9, 'Citicoline', 15.00, 284, 0, '2026-01-24 08:31:04', 'active'),
(18, 9, 'Citerizine', 15.00, 150, 0, '2026-02-15 13:23:44', 'active'),
(19, 12, 'Buldak (Cheese', 100.00, 44, 0, '2026-02-17 11:05:25', 'active'),
(20, 4, 'tv', 10000.00, 0, 0, '2026-02-18 05:09:53', 'pending'),
(22, 9, 'Advil', 10.00, 160, 0, '2026-03-09 11:08:39', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `purchase_order_id` int(11) NOT NULL,
  `po_number` varchar(50) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `order_date` date NOT NULL,
  `status` enum('Pending','Received','Cancelled') NOT NULL DEFAULT 'Pending',
  `estimated_delivery_date` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_orders`
--

INSERT INTO `purchase_orders` (`purchase_order_id`, `po_number`, `supplier_id`, `order_date`, `status`, `estimated_delivery_date`, `remarks`, `total_amount`, `created_at`) VALUES
(1, 'PO-20260215-100921', 2, '2026-02-15', 'Received', '2026-02-16', '', 3150.00, '2026-02-15 09:09:21'),
(3, 'PO-20260215-150147', 3, '2026-02-15', 'Received', '2026-02-16', '', 1500.00, '2026-02-15 14:01:47'),
(4, 'PO-20260215-150530', 3, '2026-02-15', 'Received', NULL, NULL, 3500.00, '2026-02-15 14:05:30'),
(5, 'PO-20260217-120603', 6, '2026-02-17', 'Received', '2026-02-17', NULL, 15000.00, '2026-02-17 11:06:03'),
(6, 'PO-20260218-032530', 3, '2026-02-18', 'Received', '2026-02-18', NULL, 2250.00, '2026-02-18 02:25:30'),
(7, 'PO-20260309-120839', 3, '2026-03-09', 'Received', '2026-03-09', NULL, 2500.00, '2026-03-09 11:08:39');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_items`
--

CREATE TABLE `purchase_order_items` (
  `id` int(11) NOT NULL,
  `purchase_order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_order_items`
--

INSERT INTO `purchase_order_items` (`id`, `purchase_order_id`, `product_id`, `quantity`, `unit_cost`, `subtotal`) VALUES
(1, 1, 4, 42, 75.00, 3150.00),
(3, 3, 16, 100, 15.00, 1500.00),
(4, 4, 14, 100, 10.00, 1000.00),
(5, 4, 13, 100, 25.00, 2500.00),
(6, 5, 19, 150, 100.00, 15000.00),
(7, 6, 18, 150, 15.00, 2250.00),
(8, 7, 22, 250, 10.00, 2500.00);

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `sale_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `sale_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`sale_id`, `user_id`, `customer_id`, `total_amount`, `sale_date`) VALUES
(5, 1, 1, 135.00, '2025-12-22 02:06:27'),
(6, 1, 5, 130.00, '2025-12-30 07:30:58'),
(7, 1, 6, 1020.00, '2025-12-30 07:48:48'),
(8, 1, 7, 150.00, '2025-12-31 17:21:59'),
(9, 1, NULL, 600.00, '2026-01-12 10:31:01'),
(10, 1, NULL, 270.00, '2026-01-12 10:31:27'),
(11, 1, NULL, 390.00, '2026-01-12 10:31:55'),
(12, 1, NULL, 270.00, '2026-01-12 10:33:12'),
(13, 1, NULL, 190.00, '2026-01-12 17:01:35'),
(14, 1, NULL, 100.00, '2026-01-12 17:01:50'),
(15, 1, NULL, 145.00, '2026-01-12 19:10:29'),
(16, 1, NULL, 500.00, '2026-01-12 19:11:28'),
(17, 1, NULL, 225.00, '2026-01-24 08:32:31'),
(18, 1, NULL, 15.00, '2026-01-24 08:42:51'),
(19, 1, NULL, 1150.00, '2026-02-01 10:58:38'),
(20, 1, NULL, 200.00, '2026-02-17 11:06:58'),
(21, 1, NULL, 630.00, '2026-02-17 11:33:22'),
(22, 1, NULL, 10000.00, '2026-02-17 17:29:33'),
(23, 1, NULL, 2500.00, '2026-02-17 17:31:13'),
(24, 1, NULL, 3750.00, '2026-02-17 17:32:24'),
(25, 1, NULL, 400.00, '2026-03-05 13:14:24');

-- --------------------------------------------------------

--
-- Table structure for table `sale_details`
--

CREATE TABLE `sale_details` (
  `sale_detail_id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `product_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sale_details`
--

INSERT INTO `sale_details` (`sale_detail_id`, `sale_id`, `product_name`, `quantity`, `price`, `product_id`) VALUES
(1, 5, 'Coca Cola 1.5L', 1, 65.00, 1),
(2, 5, 'Potato Chips', 2, 35.00, 3),
(3, 6, 'Coca Cola 1.5L', 2, 65.00, 1),
(4, 7, 'Coca Cola 1.5L', 12, 65.00, 6),
(5, 7, 'Laundry Detergent', 2, 120.00, 5),
(6, 8, 'Fresh Milk 1L', 2, 75.00, 9),
(7, 9, 'Biogesic', 30, 10.00, 11),
(8, 9, 'Neozep', 30, 10.00, 12),
(9, 10, 'Twynsta 40/5', 10, 25.00, 13),
(10, 10, 'Mineral Water 500ml', 1, 20.00, 7),
(11, 11, 'Coca Cola 1.5L', 3, 65.00, 6),
(12, 11, 'Potato Chips', 5, 35.00, 3),
(13, 11, 'Mineral Water 500ml', 1, 20.00, 2),
(14, 12, 'Lipitor', 10, 25.00, 15),
(15, 12, 'Mineral Water 500ml', 1, 20.00, 7),
(16, 13, 'Coca Cola 1.5L', 1, 65.00, 1),
(17, 13, 'Potato Chips', 3, 35.00, 3),
(18, 13, 'Mineral Water 500ml', 1, 20.00, 2),
(19, 14, 'Neozep', 10, 10.00, 12),
(20, 15, 'Twynsta 40/5', 5, 25.00, 13),
(21, 15, 'Mineral Water 500ml', 1, 20.00, 2),
(22, 16, 'Lipitor', 10, 25.00, 15),
(23, 16, 'Mefenamic', 25, 10.00, 14),
(24, 17, 'Citicoline', 15, 15.00, 16),
(25, 18, 'Citicoline', 1, 15.00, 16),
(26, 19, 'Biogesic', 115, 10.00, 11),
(27, 20, 'Biogesic', 10, 10.00, 11),
(28, 20, 'Buldak (Cheese', 1, 100.00, 19),
(29, 21, 'Buldak (Cheese', 5, 100.00, 19),
(30, 21, 'Coca Cola 1.5L', 2, 65.00, 6),
(31, 22, 'Buldak (Cheese', 100, 100.00, 19),
(32, 23, 'Mineral Water 500ml', 50, 20.00, 7),
(33, 23, 'Twynsta 40/5', 60, 25.00, 13),
(34, 24, 'Fresh Milk 1L', 50, 75.00, 4),
(35, 25, 'Biogesic', 40, 10.00, 11);

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `movement_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `from_location` enum('supplier','warehouse','inventory') NOT NULL,
  `to_location` enum('warehouse','inventory','customer') NOT NULL,
  `quantity` int(11) NOT NULL,
  `reference_type` enum('purchase_order_receiving','stock_transfer','sale','return') NOT NULL,
  `reference_id` int(11) NOT NULL,
  `batch_number` varchar(100) DEFAULT NULL,
  `movement_date` datetime NOT NULL DEFAULT current_timestamp(),
  `performed_by` int(11) NOT NULL,
  `remarks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`movement_id`, `product_id`, `from_location`, `to_location`, `quantity`, `reference_type`, `reference_id`, `batch_number`, `movement_date`, `performed_by`, `remarks`) VALUES
(1, 11, 'inventory', 'customer', 40, 'sale', 25, NULL, '2026-03-05 21:14:24', 1, 'Sale completed'),
(2, 22, 'supplier', 'warehouse', 250, 'purchase_order_receiving', 1, NULL, '2026-03-09 20:31:19', 1, 'Received via list'),
(3, 22, 'warehouse', 'inventory', 150, 'stock_transfer', 1, NULL, '2026-03-09 20:38:37', 1, 'Transferred to sales inventory'),
(4, 22, 'warehouse', 'inventory', 10, 'stock_transfer', 2, NULL, '2026-03-11 19:11:25', 1, 'Transferred to sales inventory');

-- --------------------------------------------------------

--
-- Table structure for table `stock_transfers`
--

CREATE TABLE `stock_transfers` (
  `transfer_id` int(11) NOT NULL,
  `transfer_number` varchar(50) NOT NULL,
  `transfer_date` datetime NOT NULL DEFAULT current_timestamp(),
  `transferred_by` int(11) NOT NULL,
  `remarks` text DEFAULT NULL,
  `status` enum('pending','completed','cancelled') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_transfers`
--

INSERT INTO `stock_transfers` (`transfer_id`, `transfer_number`, `transfer_date`, `transferred_by`, `remarks`, `status`) VALUES
(1, 'TR-20260309-133837', '2026-03-09 20:38:37', 1, '', 'pending'),
(2, 'TR-20260311-121125', '2026-03-11 19:11:25', 1, '', 'pending');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `supplier_id` int(11) NOT NULL,
  `supplier_name` varchar(150) NOT NULL,
  `contact_info` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`supplier_id`, `supplier_name`, `contact_info`, `created_at`, `status`) VALUES
(1, 'ABC Distributors', '09123456789', '2025-12-22 02:03:56', 'inactive'),
(2, 'Fresh Goods Supply', '09987654321', '2025-12-22 02:03:56', 'active'),
(3, 'ABC Distributors', '09123456789', '2025-12-22 02:05:44', 'active'),
(5, 'Nestle', '09919199191', '2026-02-15 09:36:04', 'active'),
(6, 'Samyang Foods Corporation', '0956347852123', '2026-02-15 12:02:43', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `supplier_products`
--

CREATE TABLE `supplier_products` (
  `id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier_products`
--

INSERT INTO `supplier_products` (`id`, `supplier_id`, `product_id`, `is_active`, `created_at`) VALUES
(1, 3, 11, 1, '2026-02-15 08:11:03'),
(2, 3, 16, 1, '2026-02-15 08:11:03'),
(3, 3, 15, 1, '2026-02-15 08:11:03'),
(4, 3, 14, 1, '2026-02-15 08:11:03'),
(5, 3, 13, 1, '2026-02-15 08:11:03'),
(6, 2, 6, 1, '2026-02-15 08:29:25'),
(7, 2, 1, 1, '2026-02-15 08:29:25'),
(8, 2, 9, 1, '2026-02-15 08:29:25'),
(9, 2, 4, 1, '2026-02-15 08:29:25'),
(10, 2, 7, 1, '2026-02-15 08:29:25'),
(11, 2, 2, 1, '2026-02-15 08:29:25'),
(13, 3, 18, 1, '2026-02-15 13:23:44'),
(14, 6, 19, 1, '2026-02-17 11:05:25'),
(15, 2, 20, 1, '2026-02-18 05:09:53'),
(16, 3, 22, 1, '2026-03-09 11:08:39');

-- --------------------------------------------------------

--
-- Table structure for table `transfer_items`
--

CREATE TABLE `transfer_items` (
  `transfer_item_id` int(11) NOT NULL,
  `transfer_id` int(11) NOT NULL,
  `warehouse_stock_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `batch_number` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transfer_items`
--

INSERT INTO `transfer_items` (`transfer_item_id`, `transfer_id`, `warehouse_stock_id`, `product_id`, `quantity`, `batch_number`) VALUES
(1, 1, 1, 22, 150, NULL),
(2, 2, 1, 22, 10, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','cashier') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `role`, `created_at`, `status`) VALUES
(1, 'admin', '$2y$10$Wd9o834iXFefNVU4Zwtlb.pnfSsn55OiVf0tsqryRfta1Isg3UetS', 'admin', '2025-12-21 14:04:32', 'active'),
(2, 'cashier', '$2y$10$rwwgDXWc3dElOBxCKBrIW.oLv4s6ZVJEWOS7ItNXMu9V3E2Agvy6K', 'cashier', '2025-12-30 15:41:48', 'active'),
(3, 'cashier2', '$2y$10$JNfS3Ze.QcjzIVdcewr3MOlmCCxqYqVc3oOWy4dmLAMEmkO2jYgPu', 'cashier', '2025-12-30 15:46:22', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `warehouse_stock`
--

CREATE TABLE `warehouse_stock` (
  `warehouse_stock_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `batch_number` varchar(100) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `manufacturing_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `received_date` datetime NOT NULL DEFAULT current_timestamp(),
  `po_receiving_id` int(11) DEFAULT NULL,
  `po_receiving_box_id` int(11) DEFAULT NULL,
  `status` enum('available','partially_transferred','fully_transferred') DEFAULT 'available',
  `location_name` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `warehouse_stock`
--

INSERT INTO `warehouse_stock` (`warehouse_stock_id`, `product_id`, `batch_number`, `quantity`, `manufacturing_date`, `expiry_date`, `received_date`, `po_receiving_id`, `po_receiving_box_id`, `status`, `location_name`) VALUES
(1, 22, NULL, 90, NULL, NULL, '2026-03-09 20:31:19', 1, NULL, 'partially_transferred', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`);

--
-- Indexes for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `po_receiving`
--
ALTER TABLE `po_receiving`
  ADD PRIMARY KEY (`receiving_id`),
  ADD KEY `purchase_order_id` (`purchase_order_id`),
  ADD KEY `received_by` (`received_by`);

--
-- Indexes for table `po_receiving_boxes`
--
ALTER TABLE `po_receiving_boxes`
  ADD PRIMARY KEY (`box_id`),
  ADD KEY `receiving_id` (`receiving_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`purchase_order_id`),
  ADD UNIQUE KEY `po_number` (`po_number`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_order_id` (`purchase_order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`sale_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_sales_customer` (`customer_id`);

--
-- Indexes for table `sale_details`
--
ALTER TABLE `sale_details`
  ADD PRIMARY KEY (`sale_detail_id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`movement_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `performed_by` (`performed_by`);

--
-- Indexes for table `stock_transfers`
--
ALTER TABLE `stock_transfers`
  ADD PRIMARY KEY (`transfer_id`),
  ADD UNIQUE KEY `transfer_number` (`transfer_number`),
  ADD KEY `transferred_by` (`transferred_by`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`supplier_id`);

--
-- Indexes for table `supplier_products`
--
ALTER TABLE `supplier_products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `transfer_items`
--
ALTER TABLE `transfer_items`
  ADD PRIMARY KEY (`transfer_item_id`),
  ADD KEY `transfer_id` (`transfer_id`),
  ADD KEY `warehouse_stock_id` (`warehouse_stock_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `warehouse_stock`
--
ALTER TABLE `warehouse_stock`
  ADD PRIMARY KEY (`warehouse_stock_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `po_receiving_id` (`po_receiving_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `po_receiving`
--
ALTER TABLE `po_receiving`
  MODIFY `receiving_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `po_receiving_boxes`
--
ALTER TABLE `po_receiving_boxes`
  MODIFY `box_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `purchase_order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `sale_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `sale_details`
--
ALTER TABLE `sale_details`
  MODIFY `sale_detail_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `movement_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `stock_transfers`
--
ALTER TABLE `stock_transfers`
  MODIFY `transfer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `supplier_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `supplier_products`
--
ALTER TABLE `supplier_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `transfer_items`
--
ALTER TABLE `transfer_items`
  MODIFY `transfer_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `warehouse_stock`
--
ALTER TABLE `warehouse_stock`
  MODIFY `warehouse_stock_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD CONSTRAINT `inventory_transactions_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  ADD CONSTRAINT `inventory_transactions_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`);

--
-- Constraints for table `po_receiving`
--
ALTER TABLE `po_receiving`
  ADD CONSTRAINT `po_receiving_ibfk_1` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`purchase_order_id`),
  ADD CONSTRAINT `po_receiving_ibfk_2` FOREIGN KEY (`received_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `po_receiving_boxes`
--
ALTER TABLE `po_receiving_boxes`
  ADD CONSTRAINT `po_receiving_boxes_ibfk_1` FOREIGN KEY (`receiving_id`) REFERENCES `po_receiving` (`receiving_id`),
  ADD CONSTRAINT `po_receiving_boxes_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Constraints for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`);

--
-- Constraints for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD CONSTRAINT `purchase_order_items_ibfk_1` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`purchase_order_id`),
  ADD CONSTRAINT `purchase_order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`),
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `sale_details`
--
ALTER TABLE `sale_details`
  ADD CONSTRAINT `sale_details_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`sale_id`),
  ADD CONSTRAINT `sale_details_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `stock_movements_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  ADD CONSTRAINT `stock_movements_ibfk_2` FOREIGN KEY (`performed_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `stock_transfers`
--
ALTER TABLE `stock_transfers`
  ADD CONSTRAINT `stock_transfers_ibfk_1` FOREIGN KEY (`transferred_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `supplier_products`
--
ALTER TABLE `supplier_products`
  ADD CONSTRAINT `supplier_products_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `supplier_products_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `transfer_items`
--
ALTER TABLE `transfer_items`
  ADD CONSTRAINT `transfer_items_ibfk_1` FOREIGN KEY (`transfer_id`) REFERENCES `stock_transfers` (`transfer_id`),
  ADD CONSTRAINT `transfer_items_ibfk_2` FOREIGN KEY (`warehouse_stock_id`) REFERENCES `warehouse_stock` (`warehouse_stock_id`),
  ADD CONSTRAINT `transfer_items_ibfk_3` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `warehouse_stock`
--
ALTER TABLE `warehouse_stock`
  ADD CONSTRAINT `warehouse_stock_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  ADD CONSTRAINT `warehouse_stock_ibfk_2` FOREIGN KEY (`po_receiving_id`) REFERENCES `po_receiving` (`receiving_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
