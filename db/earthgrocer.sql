-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 26, 2025 at 02:34 PM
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
-- Database: `earthgrocer`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `role` varchar(50) DEFAULT NULL,
  `is_default_password` tinyint(1) DEFAULT 1,
  `phone_number` varchar(20) NOT NULL,
  `trash` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `username`, `email`, `password`, `name`, `gender`, `role`, `is_default_password`, `phone_number`, `trash`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@earthgrocer.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Wong Yi Tong', 'Female', 'Super Admin', 0, '+60123456789', 0, '2025-12-23 12:50:59', '2025-12-26 12:49:28'),
(2, 'xyz123', 'lee@earthgrocer.com', '$2y$10$7RGE6Lx9/FkS8e9yY6FzCOlO3U/NInFzI1K9GzJzZ1W2M4K3L6U7i', 'Lee Wei Kiat', 'Male', 'Accountant', 1, '+60139876543', 0, '2025-12-23 12:50:59', '2025-12-23 12:50:59'),
(3, 'abc456', 'siti@earthgrocer.com', '$2y$10$7RGE6Lx9/FkS8e9yY6FzCOlO3U/NInFzI1K9GzJzZ1W2M4K3L6U7i', 'Siti Aminah', 'Female', 'Cashier', 1, '+601122334455', 0, '2025-12-23 12:50:59', '2025-12-23 12:50:59'),
(4, 'pqr789', 'tan@earthgrocer.com', '$2y$10$7RGE6Lx9/FkS8e9yY6FzCOlO3U/NInFzI1K9GzJzZ1W2M4K3L6U7i', 'Tan Ah Kow', 'Male', 'Warehouse Staff', 1, '+60145566778', 0, '2025-12-23 12:50:59', '2025-12-23 12:50:59'),
(5, 'mno012', 'muni@earthgrocer.com', '$2y$10$7RGE6Lx9/FkS8e9yY6FzCOlO3U/NInFzI1K9GzJzZ1W2M4K3L6U7i', 'Munisamy R.', 'Male', 'Store Manager', 0, '+60161122334', 0, '2025-12-23 12:50:59', '2025-12-23 12:50:59'),
(6, 'ghi345', 'elena@earthgrocer.com', '$2y$10$7RGE6Lx9/FkS8e9yY6FzCOlO3U/NInFzI1K9GzJzZ1W2M4K3L6U7i', 'Elena Gilbert', 'Female', 'Accountant', 1, '+60174455667', 0, '2025-12-23 12:50:59', '2025-12-23 12:50:59'),
(7, 'jkl678', 'raj@earthgrocer.com', '$2y$10$7RGE6Lx9/FkS8e9yY6FzCOlO3U/NInFzI1K9GzJzZ1W2M4K3L6U7i', 'Rajesh Kumar', 'Male', 'Cashier', 1, '+60189988776', 0, '2025-12-23 12:50:59', '2025-12-23 12:50:59'),
(8, 'stu901', 'meiling@earthgrocer.com', '$2y$10$7RGE6Lx9/FkS8e9yY6FzCOlO3U/NInFzI1K9GzJzZ1W2M4K3L6U7i', 'Wong Mei Ling', 'Female', 'Store Manager', 0, '+60192233441', 0, '2025-12-23 12:50:59', '2025-12-23 12:50:59'),
(9, 'vwx234', 'retired@earthgrocer.com', '$2y$10$7RGE6Lx9/FkS8e9yY6FzCOlO3U/NInFzI1K9GzJzZ1W2M4K3L6U7i', 'Old Staff', 'Female', 'Warehouse Staff', 1, '+60100000000', 1, '2025-12-23 12:50:59', '2025-12-23 12:50:59'),
(10, 'def567', 'test@earthgrocer.com', '$2y$10$7RGE6Lx9/FkS8e9yY6FzCOlO3U/NInFzI1K9GzJzZ1W2M4K3L6U7i', 'Test Staff', 'Male', 'Cashier', 1, '+60120001112', 0, '2025-12-23 12:50:59', '2025-12-23 12:50:59'),
(11, 'ethan', 'wailun.wt@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ethan', 'Male', 'Store Manager', 1, '104052045', 0, '2025-12-22 00:27:02', '2025-12-23 12:54:17');

-- --------------------------------------------------------

--
-- Table structure for table `attempts`
--

CREATE TABLE `attempts` (
  `attempts_id` int(11) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `is_successful` tinyint(1) NOT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attempts`
--

INSERT INTO `attempts` (`attempts_id`, `member_id`, `ip_address`, `is_successful`, `attempt_time`, `user_agent`) VALUES
(4, 11, '::1', 1, '2025-12-22 09:17:14', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36'),
(5, 10, '::1', 1, '2025-12-22 09:18:46', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36'),
(6, 1, '::1', 1, '2025-12-26 12:42:00', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36'),
(7, 2, '::1', 1, '2025-12-26 12:51:29', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36'),
(8, 3, '::1', 1, '2025-12-26 12:58:28', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36'),
(9, 5, '::1', 1, '2025-12-26 13:08:19', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36'),
(10, 3, '::1', 1, '2025-12-26 13:10:16', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36'),
(11, 2, '::1', 1, '2025-12-26 13:12:11', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36'),
(12, 1, '::1', 1, '2025-12-26 13:13:15', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36');

-- --------------------------------------------------------

--
-- Table structure for table `brand`
--

CREATE TABLE `brand` (
  `brand_id` int(11) NOT NULL,
  `brand_name` varchar(255) NOT NULL,
  `trash` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `brand`
--

INSERT INTO `brand` (`brand_id`, `brand_name`, `trash`, `created_at`, `updated_at`) VALUES
(3, 'Earth Grocer', 0, '2025-12-15 12:44:26', '2025-12-15 12:44:26'),
(4, 'QL', 0, '2025-12-15 12:53:34', '2025-12-15 12:53:34'),
(5, 'Dutch Lady', 0, '2025-12-15 12:55:36', '2025-12-15 12:55:36'),
(6, 'Goodday', 0, '2025-12-15 12:59:19', '2025-12-15 12:59:19'),
(7, 'NutriPlus', 0, '2025-12-15 13:03:11', '2025-12-15 13:03:11'),
(8, 'Naturel', 0, '2025-12-15 13:23:57', '2025-12-15 13:23:57'),
(9, 'Buruh', 0, '2025-12-15 13:26:50', '2025-12-15 13:26:50'),
(10, 'Maggi', 0, '2025-12-15 13:50:56', '2025-12-15 13:50:56'),
(11, 'Prego', 0, '2025-12-15 13:51:45', '2025-12-15 13:51:45'),
(12, 'Mie Sedaap', 0, '2025-12-15 13:52:32', '2025-12-15 13:52:32'),
(13, 'San Remo', 0, '2025-12-15 13:54:16', '2025-12-15 13:54:16'),
(14, 'Ferrero Rocher', 0, '2025-12-15 13:55:51', '2025-12-15 13:55:51'),
(15, 'Nutella', 0, '2025-12-15 13:56:51', '2025-12-15 13:56:51'),
(16, 'Mister Potato', 0, '2025-12-15 14:21:23', '2025-12-15 14:21:23'),
(17, 'Pocky', 0, '2025-12-15 14:21:54', '2025-12-15 14:21:54'),
(18, 'Munchy\'s', 0, '2025-12-15 14:25:58', '2025-12-15 14:25:58'),
(19, 'Tong Garden', 0, '2025-12-15 14:28:02', '2025-12-15 14:28:02'),
(20, 'Tai Sun', 0, '2025-12-15 14:28:53', '2025-12-15 14:28:53'),
(21, 'Tropicana', 0, '2025-12-15 14:35:08', '2025-12-15 14:35:08'),
(22, 'Marigold', 0, '2025-12-15 14:36:07', '2025-12-15 14:36:07'),
(23, 'Ahmad Tea', 0, '2025-12-15 14:37:57', '2025-12-15 14:37:57'),
(24, 'Boh', 0, '2025-12-15 14:38:55', '2025-12-15 14:38:55'),
(25, 'Carlsberg', 0, '2025-12-15 14:40:24', '2025-12-15 14:40:24'),
(26, 'Guinness', 0, '2025-12-15 14:41:26', '2025-12-15 14:41:26'),
(27, 'Tiger', 0, '2025-12-15 14:41:44', '2025-12-15 14:41:44'),
(28, 'Suntory', 0, '2025-12-15 14:44:43', '2025-12-15 14:44:43'),
(29, 'Bénédictine', 0, '2025-12-15 14:47:10', '2025-12-15 14:47:10');

-- --------------------------------------------------------

--
-- Table structure for table `brand_category`
--

CREATE TABLE `brand_category` (
  `brand_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `brand_category`
--

INSERT INTO `brand_category` (`brand_id`, `category_id`) VALUES
(3, 3),
(3, 4),
(3, 9),
(3, 10),
(3, 12),
(3, 14),
(4, 3),
(4, 15),
(4, 26),
(5, 3),
(5, 7),
(5, 15),
(6, 3),
(6, 7),
(6, 15),
(7, 3),
(7, 15),
(7, 26),
(8, 27),
(9, 27),
(10, 28),
(11, 28),
(12, 28),
(13, 28),
(14, 5),
(14, 19),
(15, 5),
(15, 19),
(16, 5),
(16, 18),
(17, 5),
(17, 19),
(18, 5),
(18, 18),
(18, 19),
(19, 5),
(19, 20),
(20, 5),
(20, 20),
(21, 7),
(21, 21),
(22, 7),
(22, 15),
(22, 21),
(23, 7),
(23, 23),
(24, 7),
(24, 23),
(25, 8),
(25, 24),
(26, 8),
(26, 24),
(27, 8),
(27, 24),
(28, 8),
(28, 25),
(29, 8),
(29, 25);

-- --------------------------------------------------------

--
-- Table structure for table `cart_item`
--

CREATE TABLE `cart_item` (
  `item_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

CREATE TABLE `category` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(255) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `trash` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`category_id`, `category_name`, `parent_id`, `trash`, `created_at`, `updated_at`) VALUES
(3, 'Fresh Market', NULL, 0, '2025-12-15 12:25:57', '2025-12-15 12:25:57'),
(4, 'Chilled & Frozen', NULL, 0, '2025-12-15 12:26:21', '2025-12-15 12:26:21'),
(5, 'Snacks', NULL, 0, '2025-12-15 12:26:28', '2025-12-15 12:26:28'),
(6, 'Breakfast', NULL, 1, '2025-12-15 12:26:41', '2025-12-15 12:36:22'),
(7, 'Beverages', NULL, 0, '2025-12-15 12:26:50', '2025-12-15 12:26:50'),
(8, 'Alcohol', NULL, 0, '2025-12-15 12:27:21', '2025-12-15 12:27:21'),
(9, 'Fresh Fruits', 3, 0, '2025-12-15 12:28:46', '2025-12-15 12:28:46'),
(10, 'Dried Produce', 3, 0, '2025-12-15 12:29:23', '2025-12-15 12:29:23'),
(11, 'Dried Fruits', 10, 1, '2025-12-15 12:29:42', '2025-12-15 12:30:40'),
(12, 'Poultry', 3, 0, '2025-12-15 12:31:18', '2025-12-15 12:31:18'),
(13, 'Meat', 3, 0, '2025-12-15 12:31:31', '2025-12-15 12:31:31'),
(14, 'Seafood', 3, 0, '2025-12-15 12:33:59', '2025-12-15 12:33:59'),
(15, 'Daily Produce', 4, 0, '2025-12-15 12:35:09', '2025-12-15 12:35:09'),
(16, 'Frozen Food', 4, 0, '2025-12-15 12:35:49', '2025-12-15 12:35:49'),
(17, 'Ice Cream', 4, 0, '2025-12-15 12:36:02', '2025-12-15 12:36:02'),
(18, 'Chips & Crisps', 5, 0, '2025-12-15 12:36:53', '2025-12-15 12:36:53'),
(19, 'Chocolate & Candies', 5, 0, '2025-12-15 12:37:11', '2025-12-15 12:37:11'),
(20, 'Nuts & Dried Snacks', 5, 0, '2025-12-15 12:37:46', '2025-12-15 12:37:46'),
(21, 'Juice', 7, 0, '2025-12-15 12:38:21', '2025-12-15 12:38:21'),
(22, 'Coffee', 7, 0, '2025-12-15 12:38:30', '2025-12-15 12:38:30'),
(23, 'Tea', 7, 0, '2025-12-15 12:38:37', '2025-12-15 12:38:37'),
(24, 'Beer & Cider', 8, 0, '2025-12-15 12:40:26', '2025-12-15 12:40:26'),
(25, 'Spirits', 8, 0, '2025-12-15 12:40:39', '2025-12-15 12:40:39'),
(26, 'Eggs', 3, 0, '2025-12-15 13:02:21', '2025-12-15 13:02:21'),
(27, 'Cooking oil', NULL, 0, '2025-12-15 13:19:27', '2025-12-15 13:19:27'),
(28, 'Noodles & Pasta', NULL, 0, '2025-12-15 13:50:20', '2025-12-15 13:50:20');

-- --------------------------------------------------------

--
-- Table structure for table `member`
--

CREATE TABLE `member` (
  `member_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `phone_number` varchar(15) DEFAULT NULL,
  `profile_picture` varchar(512) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `email_verified` tinyint(1) DEFAULT 0,
  `trash` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `member`
--

INSERT INTO `member` (`member_id`, `name`, `email`, `password`, `phone_number`, `profile_picture`, `date_of_birth`, `gender`, `email_verified`, `trash`, `created_at`, `updated_at`) VALUES
(1, 'Jack Tan', 'jacktan88@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+60123456789', NULL, '1990-05-15', 'male', 1, 0, '2025-01-15 01:30:00', '2025-12-22 09:16:30'),
(2, 'Sarah Lim', 'sarahlim95@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+60198765432', NULL, '1985-08-22', 'female', 1, 0, '2025-02-20 06:45:00', '2025-12-22 09:16:30'),
(3, 'Ahmad Razak', 'ahmadrazak92@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+60177654321', NULL, '1995-12-03', 'male', 1, 0, '2025-03-10 03:20:00', '2025-12-26 12:51:18'),
(4, 'Emily Ng', 'emilyng.shop@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+60134567890', NULL, '1992-03-18', 'female', 0, 0, '2025-04-05 08:00:00', '2025-12-22 09:16:30'),
(5, 'Kumar Raj', 'kumarraj.my@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+60165432109', NULL, '1988-07-30', 'male', 1, 0, '2025-05-18 00:15:00', '2025-12-22 09:16:30'),
(6, 'Michelle Ong', 'michelleong@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+60112233445', NULL, '1993-11-08', 'female', 1, 0, '2025-06-22 02:30:00', '2025-12-22 09:16:30'),
(7, 'David Lee', 'davidlee.kl@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+60145678901', NULL, '1987-02-25', 'male', 1, 0, '2025-07-14 05:45:00', '2025-12-22 09:16:30'),
(8, 'Priya Menon', 'priyamenon88@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+60156789012', NULL, '1991-06-14', 'female', 1, 0, '2025-08-30 07:20:00', '2025-12-22 09:16:30'),
(9, 'James Wong', 'jameswong.biz@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+60167890123', NULL, '1989-09-02', 'male', 0, 0, '2025-10-08 01:00:00', '2025-12-22 09:16:30'),
(10, 'Nurul Aisyah', 'nurulaisyah@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+60178901234', NULL, '1994-04-20', 'female', 1, 0, '2025-11-25 09:30:00', '2025-12-22 09:16:30'),
(11, 'Jeff Wong', 'wongjeff1229@gmail.com', '$2y$10$vnKF6cI28htLNoDb9kW0oOmL1.emTna3XLp2Sj.5iZyzmOwiQEnfu', '+60102089662', NULL, '2005-11-11', 'male', 1, 0, '2025-12-22 09:16:59', '2025-12-22 09:17:09'),
(12, 'Ethan Tan Wai Lun', 'wailun.wt@gmail.com', '$2y$10$8fqZJxACNUoU6MAKIIAs0.yKzevUNX2zjrT7SN13T/2lVxMQe9DvO', '+60104052045', 'public/images/member/profile_1.png', '2000-11-15', 'male', 1, 0, '2025-12-13 06:24:34', '2025-12-18 04:01:15');

-- --------------------------------------------------------

--
-- Table structure for table `membership_levels`
--

CREATE TABLE `membership_levels` (
  `level_id` int(11) NOT NULL,
  `level_name` varchar(50) NOT NULL,
  `min_spend` decimal(10,2) NOT NULL,
  `benefits` text DEFAULT NULL,
  `image_open` varchar(255) DEFAULT NULL,
  `image_closed` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `membership_levels`
--

INSERT INTO `membership_levels` (`level_id`, `level_name`, `min_spend`, `benefits`, `image_open`, `image_closed`, `created_at`) VALUES
(1, 'Seed', 0.00, 'Welcome gift upon registration', 'public/images/member/membership_level/seed_open.png', 'public/images/member/membership_level/seed_closed.png', '2025-11-20 15:24:25'),
(2, 'Sprout', 500.00, 'Welcome gift and seasonal small gift', 'public/images/member/membership_level/sprout_open.png', 'public/images/member/membership_level/sprout_closed.png', '2025-11-20 15:24:25'),
(3, 'Harvest', 1500.00, 'Annual loyalty gift and birthday gift', 'public/images/member/membership_level/harvest_open.png', 'public/images/member/membership_level/harvest_closed.png', '2025-11-20 15:24:25'),
(4, 'Orchard', 3000.00, 'Premium annual gift and festive gift', 'public/images/member/membership_level/orchard_open.png', 'public/images/member/membership_level/orchard_closed.png', '2025-11-20 15:24:25'),
(5, 'Evergreen', 5000.00, 'Exclusive premium gift, annual gift, and festive gifts', 'public/images/member/membership_level/evergreen_open.png', 'public/images/member/membership_level/evergreen_closed.png', '2025-11-20 15:24:25');

-- --------------------------------------------------------

--
-- Table structure for table `member_membership`
--

CREATE TABLE `member_membership` (
  `membership_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `current_level_id` int(11) NOT NULL,
  `total_spent_to_date` decimal(10,2) DEFAULT 0.00,
  `membership_start_date` date DEFAULT NULL,
  `membership_expiry_date` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `member_membership`
--

INSERT INTO `member_membership` (`membership_id`, `member_id`, `current_level_id`, `total_spent_to_date`, `membership_start_date`, `membership_expiry_date`, `is_active`, `last_updated`) VALUES
(24, 1, 1, 234.51, '2025-06-15', '2026-06-15', 1, '2025-12-26 12:48:23'),
(25, 2, 2, 1262.22, '2025-03-22', '2026-03-22', 1, '2025-12-26 12:53:50'),
(26, 3, 4, 3638.99, '2025-01-10', '2026-01-10', 1, '2025-12-26 13:05:14'),
(27, 4, 1, 50.00, '2025-11-01', '2026-11-01', 1, '2025-12-22 09:16:30'),
(28, 5, 5, 6068.68, '2024-12-01', '2025-12-01', 1, '2025-12-26 13:09:15'),
(29, 6, 2, 650.00, '2025-04-18', '2026-04-18', 1, '2025-12-22 09:16:30'),
(30, 7, 3, 3200.00, '2025-02-25', '2026-02-25', 1, '2025-12-22 09:16:30'),
(31, 8, 1, 280.00, '2025-08-14', '2026-08-14', 1, '2025-12-22 09:16:30'),
(32, 9, 4, 5500.00, '2025-05-02', '2026-05-02', 1, '2025-12-22 09:16:30'),
(33, 10, 2, 920.00, '2025-07-20', '2026-07-20', 1, '2025-12-22 09:16:30'),
(34, 11, 1, 0.00, '2025-12-22', '2026-12-22', 1, '2025-12-22 09:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `member_wallet`
--

CREATE TABLE `member_wallet` (
  `wallet_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `balance` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `member_wallet`
--

INSERT INTO `member_wallet` (`wallet_id`, `member_id`, `balance`, `created_at`, `updated_at`) VALUES
(26, 1, 50.00, '2025-12-22 09:16:30', '2025-12-22 09:16:30'),
(27, 2, 198.20, '2025-12-22 09:16:30', '2025-12-26 12:52:14'),
(28, 3, 71.01, '2025-12-22 09:16:30', '2025-12-26 13:03:25'),
(29, 4, 0.00, '2025-12-22 09:16:30', '2025-12-22 09:16:30'),
(30, 5, 449.76, '2025-12-22 09:16:30', '2025-12-26 13:09:15'),
(31, 6, 85.30, '2025-12-22 09:16:30', '2025-12-22 09:16:30'),
(32, 7, 320.00, '2025-12-22 09:16:30', '2025-12-22 09:16:30'),
(33, 8, 45.50, '2025-12-22 09:16:30', '2025-12-22 09:16:30'),
(34, 9, 180.25, '2025-12-22 09:16:30', '2025-12-22 09:16:30'),
(35, 10, 75.00, '2025-12-22 09:16:30', '2025-12-22 09:16:30'),
(36, 11, 0.00, '2025-12-22 09:17:14', '2025-12-22 09:17:14');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `date` datetime NOT NULL DEFAULT current_timestamp(),
  `total_amount` decimal(10,2) NOT NULL,
  `sst_amount` decimal(10,2) DEFAULT 0.00,
  `shipping_fee` decimal(10,2) DEFAULT 0.00,
  `order_status` varchar(50) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `tracking_code` varchar(50) DEFAULT NULL,
  `receiver_name` varchar(100) NOT NULL,
  `receiver_phone` varchar(20) DEFAULT NULL,
  `receiver_address` varchar(255) DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `promotion_code` varchar(100) DEFAULT NULL,
  `promotion_value` decimal(10,2) DEFAULT 0.00,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `member_id`, `date`, `total_amount`, `sst_amount`, `shipping_fee`, `order_status`, `payment_method`, `tracking_code`, `receiver_name`, `receiver_phone`, `receiver_address`, `remarks`, `promotion_code`, `promotion_value`, `created_at`, `updated_at`) VALUES
(1, 1, '2025-12-26 20:42:57', 52.63, 2.70, 5.00, 'Processing', 'cod', 'SPX0000000001', 'Jack Tan', '+60123456789', 'No 12, Jalan SS15/4, Taman Subang Jaya, Subang Jaya, Selangor, 47500, Malaysia', '', '', 0.00, '2025-12-26 20:42:57', '2025-12-26 20:43:01'),
(2, 1, '2025-12-26 20:44:38', 52.63, 2.70, 5.00, 'Cancelled', 'card', 'SPX0000000002', 'Jack Tan', '+60123456789', 'No 12, Jalan SS15/4, Taman Subang Jaya, Subang Jaya, Selangor, 47500, Malaysia', '', '', 0.00, '2025-12-26 20:44:38', '2025-12-26 20:47:48'),
(3, 1, '2025-12-26 20:48:20', 31.88, 1.52, 5.00, 'Completed', 'cod', 'SPX0000000003', 'Liew', '+601234567890', 'Unit 99, Floor 8, PV99, Setapak, Selangor, 48000, Malaysia', '', '', 0.00, '2025-12-26 20:48:20', '2025-12-26 21:13:24'),
(4, 2, '2025-12-26 20:52:10', 52.55, 2.69, 5.00, 'Completed', 'wallet', 'SPX0000000004', 'Sarah Lim', '+60198765432', 'No 20, Jalan Bangsar, Bangsar Baru, Kuala Lumpur, Wilayah Persekutuan Kuala Lumpur, 59100, Malaysia', '', '', 0.00, '2025-12-26 20:52:10', '2025-12-26 21:12:17'),
(5, 2, '2025-12-26 20:53:37', 409.67, 25.19, 15.00, 'Shipped', 'card', 'SPX0000000005', 'Sarah Lim', '+60198765432', 'Unit 8-3, Jalan Bukit Bintang, Pavilion Residence, Kuala Lumpur, Wilayah Persekutuan Kuala Lumpur, 55100, Malaysia', '', 'DEALS1212', 50.38, '2025-12-26 20:53:37', '2025-12-26 21:07:23'),
(6, 3, '2025-12-26 20:58:57', 237.39, 14.83, 5.00, 'Completed', 'cod', 'SPX0000000006', 'Ahmad Razak', '+60177654321', 'No 45, Jalan Setia 3, Taman Setia Indah, Johor Bahru, Johor, 81100, Malaysia', '', 'DEALS1212', 29.67, '2025-12-26 20:58:57', '2025-12-26 21:10:27'),
(7, 3, '2025-12-26 20:59:24', 416.81, 23.31, 5.00, 'Completed', 'card', 'SPX0000000007', 'Ahmad Razak', '+60177654321', 'No 45, Jalan Setia 3, Taman Setia Indah, Johor Bahru, Johor, 81100, Malaysia', '', '', 0.00, '2025-12-26 20:59:24', '2025-12-26 21:10:32'),
(8, 3, '2025-12-26 20:59:58', 16.06, 0.63, 5.00, 'Completed', 'wallet', 'SPX0000000008', 'Ahmad Razak', '+60177654321', 'No 45, Jalan Setia 3, Taman Setia Indah, Johor Bahru, Johor, 81100, Malaysia', '', '', 0.00, '2025-12-26 20:59:58', '2025-12-26 21:10:37'),
(9, 3, '2025-12-26 21:03:21', 433.43, 24.25, 5.00, 'Cancelled', 'wallet', 'SPX0000000009', 'Ahmad Razak', '+60177654321', 'No 45, Jalan Setia 3, Taman Setia Indah, Johor Bahru, Johor, 81100, Malaysia', '', '', 0.00, '2025-12-26 21:03:21', '2025-12-26 21:03:40'),
(10, 3, '2025-12-26 21:04:43', 17.65, 0.72, 5.00, 'Delivered', 'cod', 'SPX0000000010', 'Ahmad Razak', '+60177654321', 'No 45, Jalan Setia 3, Taman Setia Indah, Johor Bahru, Johor, 81100, Malaysia', '', '', 0.00, '2025-12-26 21:04:43', '2025-12-26 21:06:02'),
(11, 3, '2025-12-26 21:05:10', 17.65, 0.72, 5.00, 'Cancelled', 'cod', 'SPX0000000011', 'Ahmad Razak', '+60177654321', 'No 45, Jalan Setia 3, Taman Setia Indah, Johor Bahru, Johor, 81100, Malaysia', '', '', 0.00, '2025-12-26 21:05:10', '2025-12-26 21:05:27'),
(12, 5, '2025-12-26 21:08:34', 18.44, 0.76, 5.00, 'Out Of Delivery', 'cod', 'SPX0000000012', 'Kumar Raj', '+60165432109', 'No 88, Jalan Raja Nong, Bandar Klang, Klang, Selangor, 41000, Malaysia', '', '', 0.00, '2025-12-26 21:08:34', '2025-12-26 21:09:26'),
(13, 5, '2025-12-26 21:09:12', 50.24, 2.56, 5.00, 'Processing', 'wallet', 'SPX0000000013', 'Kumar Raj', '+60165432109', 'No 9, Jalan Sentosa, Taman Sentosa, Klang, Selangor, 41200, Malaysia', '', '', 0.00, '2025-12-26 21:09:12', '2025-12-26 21:09:15');

-- --------------------------------------------------------

--
-- Table structure for table `order_item`
--

CREATE TABLE `order_item` (
  `order_item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `discounted_price` decimal(10,2) DEFAULT 0.00,
  `subtotal` decimal(10,2) NOT NULL,
  `is_rated` tinyint(1) DEFAULT 0,
  `specification` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_item`
--

INSERT INTO `order_item` (`order_item_id`, `order_id`, `product_id`, `quantity`, `unit_price`, `discounted_price`, `subtotal`, `is_rated`, `specification`, `created_at`, `updated_at`) VALUES
(1, 1, 21, 1, 59.90, 44.93, 44.93, 0, NULL, '2025-12-26 20:42:57', '2025-12-26 20:42:57'),
(2, 2, 21, 1, 59.90, 44.93, 44.93, 0, NULL, '2025-12-26 20:44:38', '2025-12-26 20:44:38'),
(3, 3, 12, 2, 16.90, 12.68, 25.36, 1, NULL, '2025-12-26 20:48:20', '2025-12-26 21:14:16'),
(4, 4, 9, 2, 13.00, 9.75, 19.50, 1, NULL, '2025-12-26 20:52:10', '2025-12-26 21:12:22'),
(5, 4, 10, 2, 16.90, 12.68, 25.36, 1, NULL, '2025-12-26 20:52:10', '2025-12-26 21:12:56'),
(6, 5, 8, 2, 20.90, 15.68, 31.36, 0, NULL, '2025-12-26 20:53:37', '2025-12-26 20:53:37'),
(7, 5, 5, 2, 259.00, 194.25, 388.50, 0, NULL, '2025-12-26 20:53:37', '2025-12-26 20:53:37'),
(8, 6, 10, 3, 16.90, 12.68, 38.04, 1, NULL, '2025-12-26 20:58:57', '2025-12-26 21:11:20'),
(9, 6, 5, 1, 259.00, 194.25, 194.25, 1, NULL, '2025-12-26 20:58:58', '2025-12-26 21:11:38'),
(10, 6, 14, 1, 19.90, 14.93, 14.93, 0, NULL, '2025-12-26 20:58:58', '2025-12-26 20:58:58'),
(11, 7, 5, 2, 259.00, 194.25, 388.50, 1, NULL, '2025-12-26 20:59:24', '2025-12-26 21:10:56'),
(12, 8, 16, 1, 13.90, 10.43, 10.43, 1, NULL, '2025-12-26 20:59:58', '2025-12-26 21:11:50'),
(13, 9, 5, 2, 259.00, 194.25, 388.50, 0, NULL, '2025-12-26 21:03:21', '2025-12-26 21:03:21'),
(14, 9, 6, 1, 20.90, 15.68, 15.68, 0, NULL, '2025-12-26 21:03:21', '2025-12-26 21:03:21'),
(15, 10, 22, 1, 15.90, 11.93, 11.93, 0, NULL, '2025-12-26 21:04:43', '2025-12-26 21:04:43'),
(16, 11, 22, 1, 15.90, 11.93, 11.93, 0, NULL, '2025-12-26 21:05:10', '2025-12-26 21:05:10'),
(17, 12, 10, 1, 16.90, 12.68, 12.68, 0, NULL, '2025-12-26 21:08:34', '2025-12-26 21:08:34'),
(18, 13, 9, 2, 13.00, 9.75, 19.50, 0, NULL, '2025-12-26 21:09:12', '2025-12-26 21:09:12'),
(19, 13, 17, 1, 30.90, 23.18, 23.18, 0, NULL, '2025-12-26 21:09:12', '2025-12-26 21:09:12');

-- --------------------------------------------------------

--
-- Table structure for table `order_status_log`
--

CREATE TABLE `order_status_log` (
  `log_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `status` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_status_log`
--

INSERT INTO `order_status_log` (`log_id`, `order_id`, `status`, `created_at`) VALUES
(1, 1, 'Processing', '2025-12-26 20:42:57'),
(2, 2, 'Processing', '2025-12-26 20:44:38'),
(3, 2, 'Cancelled', '2025-12-26 20:47:48'),
(4, 3, 'Processing', '2025-12-26 20:48:20'),
(5, 4, 'Processing', '2025-12-26 20:52:10'),
(6, 5, 'Processing', '2025-12-26 20:53:37'),
(7, 6, 'Processing', '2025-12-26 20:58:58'),
(8, 7, 'Processing', '2025-12-26 20:59:24'),
(9, 8, 'Processing', '2025-12-26 20:59:58'),
(10, 9, 'Processing', '2025-12-26 21:03:21'),
(11, 9, 'Cancelled', '2025-12-26 21:03:40'),
(12, 10, 'Processing', '2025-12-26 21:04:43'),
(13, 11, 'Processing', '2025-12-26 21:05:10'),
(14, 11, 'Cancelled', '2025-12-26 21:05:27'),
(15, 10, 'Shipped', '2025-12-26 21:06:00'),
(16, 10, 'Out Of Delivery', '2025-12-26 21:06:01'),
(17, 10, 'Delivered', '2025-12-26 21:06:02'),
(18, 8, 'Shipped', '2025-12-26 21:06:18'),
(19, 8, 'Out Of Delivery', '2025-12-26 21:06:18'),
(20, 8, 'Delivered', '2025-12-26 21:06:19'),
(21, 3, 'Shipped', '2025-12-26 21:06:30'),
(22, 3, 'Out Of Delivery', '2025-12-26 21:06:30'),
(23, 3, 'Delivered', '2025-12-26 21:06:31'),
(24, 4, 'Shipped', '2025-12-26 21:06:42'),
(25, 4, 'Out Of Delivery', '2025-12-26 21:06:43'),
(26, 4, 'Delivered', '2025-12-26 21:06:44'),
(27, 6, 'Shipped', '2025-12-26 21:06:57'),
(28, 6, 'Out Of Delivery', '2025-12-26 21:06:58'),
(29, 6, 'Delivered', '2025-12-26 21:06:59'),
(30, 7, 'Shipped', '2025-12-26 21:07:12'),
(31, 7, 'Out Of Delivery', '2025-12-26 21:07:13'),
(32, 7, 'Delivered', '2025-12-26 21:07:13'),
(33, 5, 'Shipped', '2025-12-26 21:07:23'),
(34, 12, 'Processing', '2025-12-26 21:08:34'),
(35, 13, 'Processing', '2025-12-26 21:09:12'),
(36, 12, 'Shipped', '2025-12-26 21:09:25'),
(37, 12, 'Out Of Delivery', '2025-12-26 21:09:26'),
(38, 6, 'Completed', '2025-12-26 21:10:27'),
(39, 7, 'Completed', '2025-12-26 21:10:32'),
(40, 8, 'Completed', '2025-12-26 21:10:37'),
(41, 4, 'Completed', '2025-12-26 21:12:17'),
(42, 3, 'Completed', '2025-12-26 21:13:24');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(11) NOT NULL,
  `payment_method` enum('card','cod','wallet') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'myr',
  `stripe_payment_intent_id` varchar(255) DEFAULT NULL,
  `stripe_charge_id` varchar(255) DEFAULT NULL,
  `status` enum('pending','succeeded','failed','refunded') NOT NULL DEFAULT 'pending',
  `failure_reason` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`id`, `order_id`, `payment_method`, `amount`, `currency`, `stripe_payment_intent_id`, `stripe_charge_id`, `status`, `failure_reason`, `created_at`, `updated_at`) VALUES
(1, 4, 'wallet', 52.55, 'myr', 'null', NULL, '', NULL, '2025-12-26 20:52:14', '2025-12-26 20:52:14'),
(2, 5, 'card', 409.67, 'myr', 'pi_3SiaWfErwUY2a7pw147F9f9y', NULL, '', NULL, '2025-12-26 20:53:50', '2025-12-26 20:53:50'),
(3, 7, 'card', 416.81, 'myr', 'pi_3SiacIErwUY2a7pw14T6dApp', NULL, '', NULL, '2025-12-26 20:59:39', '2025-12-26 20:59:39'),
(4, 8, 'wallet', 16.06, 'myr', 'null', NULL, '', NULL, '2025-12-26 21:00:02', '2025-12-26 21:00:02'),
(5, 9, 'wallet', 433.43, 'myr', 'null', NULL, '', NULL, '2025-12-26 21:03:25', '2025-12-26 21:03:25'),
(6, 13, 'wallet', 50.24, 'myr', 'null', NULL, '', NULL, '2025-12-26 21:09:15', '2025-12-26 21:09:15');

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `product_id` int(11) NOT NULL,
  `product_sku` varchar(50) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `product_description` text DEFAULT NULL,
  `product_price` decimal(10,2) NOT NULL,
  `product_quantity` int(11) NOT NULL DEFAULT 0,
  `stock_status` enum('in_stock','out_of_stock','low_stock') DEFAULT 'in_stock',
  `product_brand_id` int(11) NOT NULL,
  `product_category_id` int(11) NOT NULL,
  `trash` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`product_id`, `product_sku`, `product_name`, `product_description`, `product_price`, `product_quantity`, `stock_status`, `product_brand_id`, `product_category_id`, `trash`, `created_at`, `updated_at`) VALUES
(2, 'SUN-ROK-627', 'Roku Gin Sakura Bloom Edition', 'The first release in the Seasonal Festival Collection, the Roku Gin Sakura Bloom Edition is crafted to capture the essence of Sakura in bloom, a fleeting phenomenon that transforms Japan into a sea of color and delicate fragrances each spring. Lasting only two weeks, the Sakura bloom is enjoyed at its peak by millions of Japanese people in a ritual known as Hanami, or ‘flower viewing’. Taking inspiration from the ephemeral beauty of cherry blossom, this special edition Roku Gin harnesses the brightness and freshness of Sakura for you to enjoy year-round. The blossom imparts an elegant floral taste layered with hints of saltiness, underpinned by a delicately complex blend of botanicals that enhances this Japanese gin’s natural flavors. This limited edition bottling is the first in a series which celebrates Japanese festivals inspired by “Shun” – the sensibility of enjoying seasonal moments at their peak.', 259.00, 0, 'in_stock', 28, 25, 0, '2025-12-22 11:03:14', '2025-12-26 13:04:19'),
(3, 'SUN-SUI-477', 'Sui Japanese Gin 700ml', 'A wonderful new premium gin expression from drinks giant Suntory that was created using three of Japan\'s most famous flavours: Yuzu, Green Tea and Ginger, along with 8 traditional gin botanicals: juniper berry, coriander seed, angelica root, angelica seed, cardamom seed, cinnamon, bitter orange peel, and lemon peel. The results are a refreshing, unique and all-round delicious drinking experience that is perfect on the rocks, with tonic water, or in cocktails. If you liked the Suntory Roku, you\'ll love this.', 229.00, 100, 'in_stock', 28, 25, 0, '2025-12-15 15:21:56', '2025-12-15 16:11:50'),
(4, 'SUN-ROK-692', 'Roku Gin', 'Roku means “six” in Japanese which refers to the six local, seasonal botanicals which complement the eight traditional gin botanicals (juniper, coriander seed, angelica root & seed, cardamom, cinnamon, bitter orange, lemon peel). This gives this type of alcohol a distinctly Japanese character. Japanese botanicals are the sakura flower (cherry blossom), sakura leaf, sencha tea, gyokuro tea, sansho pepper and yuzu peel.\r\n\r\nThe complex and multi-layered taste of traditional gin in the base plus Japanese botanical notes with yuzu as the top note makes the texture smooth and silky. Take a deep breath as you inhale the first whiffs of Roku Gin and it will transport you back to spring in Japan with its sweet, floral aroma.\r\n\r\nDrinking this gin gives you a sense of calmness and peace – like a walk in the Japanese botanical gardens.', 225.00, 100, 'in_stock', 28, 25, 0, '2025-12-15 15:59:20', '2025-12-15 15:59:20'),
(5, 'SUN-HAK-381', 'Haku Japanese Craft Vodka', 'Distilled from 100% Japanese white rice, the name Haku® translates to “brilliance” and “white”– a tribute to the dedication and ingenuity of craftsmanship that can create wonder from the simplest of ingredients. Filtered through bamboo charcoal, Haku® Vodka has an unparalleled soft, silky and smooth finish.', 259.00, 95, 'in_stock', 28, 25, 0, '2025-12-16 03:34:31', '2025-12-26 13:03:40'),
(6, 'AHM-GRE-162', 'Green Tea 200g', 'Experience the exquisite taste of Ahmad Tea Green Tea, crafted with the finest green tea leaves. Perfect for a refreshing and healthy beverage choice.', 20.90, 100, 'in_stock', 23, 23, 0, '2025-12-22 10:33:10', '2025-12-26 13:03:40'),
(7, 'AHM-ENG-340', 'English Breakfast Tea 200g', 'Experience the exquisite blend of Ahmad Tea English Breakfast Tea, offering a delicate floral aroma and refreshing taste. Perfect for tea lovers seeking a moment of tranquility and elegance in every sip. Enjoy the premium quality of 100 tagged tea bags, ideal for any occasion.', 20.90, 100, 'in_stock', 23, 23, 0, '2025-12-22 10:35:28', '2025-12-22 10:35:28'),
(8, 'AHM-JAS-826', 'Jasmine Green Tea 200g', 'Experience the exquisite blend of Ahmad Tea Jasmine Green Tea, offering a delicate floral aroma and refreshing taste. Perfect for tea lovers seeking a moment of tranquility and elegance in every sip. Enjoy the premium quality of 100 tagged tea bags, ideal for any occasion.', 20.90, 98, 'in_stock', 23, 23, 0, '2025-12-22 10:36:52', '2025-12-26 12:53:37'),
(9, 'AHM-LEM-382', 'Lemon & Lime Black Tea', NULL, 13.00, 96, 'in_stock', 23, 23, 0, '2025-12-22 10:38:28', '2025-12-26 13:09:12'),
(10, 'BOH-TEA-221', 'Tea Tarik Kurang Manis 12s x 27g', 'Experience the delightful taste of Boh Tea Tarik Kurang Manis, a perfect blend of creamy goodness and rich tea flavor with less sugar. Ideal for those who love a traditional Malaysian tea experience with a modern twist. Enjoy the convenience of 12 stick packs, perfect for any time of the day.', 16.90, 94, 'in_stock', 24, 23, 0, '2025-12-22 10:41:48', '2025-12-26 13:08:34'),
(11, 'BOH-TEA-122', 'Tea Potbags 120s x 2g', 'Experience the rich, golden taste of Boh Tea Potbags, perfect for a delightful Teh Tarik Kaw. Made from the finest tea leaves of Cameron Highlands, Malaysia, each potbag promises a unique and satisfying flavor.', 14.90, 100, 'in_stock', 24, 23, 0, '2025-12-22 10:43:38', '2025-12-22 10:43:38'),
(12, 'BOH-GRE-760', 'Green Tea Latte 12s x 27g', 'Boh Green Tea Latte combines the authentic taste of Japanese matcha with the convenience of an instant tea mix. Perfect for enjoying hot or cold, this latte offers a creamy texture and rich flavor, enhanced by Stevia for a lower sugar option. Ideal for tea lovers seeking a quick yet satisfying beverage.', 16.90, 98, 'in_stock', 24, 23, 0, '2025-12-22 10:45:20', '2025-12-26 12:48:20'),
(13, 'BOH-INI-178', '3 In 1 Instant Tea Mix Original 30s x 20g', 'Experience the rich taste of Boh 3 In 1 Instant Tea Mix Original. Conveniently packed for a quick and delightful tea experience, perfect for any time of the day. Enjoy the authentic flavor of Boh tea with every sip.', 16.90, 100, 'in_stock', 24, 23, 0, '2025-12-22 10:47:13', '2025-12-22 10:47:13'),
(14, 'BUR-COO-789', 'Cooking Oil 3kg', 'Buruh Cooking Oil is a versatile and refined cooking oil rich in Vitamin E, perfect for various cooking methods. It contains no cholesterol, making it a healthier choice for your family. With a high smoke point, it\'s ideal for frying, baking, and more, ensuring delicious results every time.', 19.90, 99, 'in_stock', 9, 27, 0, '2025-12-22 10:48:39', '2025-12-26 12:58:58'),
(15, 'BUR-COO-649', 'Cooking Oil 1kg', 'Buruh Cooking Oil is a versatile and refined cooking oil rich in Vitamin E, perfect for various cooking methods. It contains no cholesterol, making it a healthier choice for your family. With a high smoke point, it\'s ideal for frying, baking, and more, ensuring delicious results every time.', 6.90, 100, 'in_stock', 9, 27, 0, '2025-12-22 10:49:37', '2025-12-22 10:49:37'),
(16, 'BUR-COO-487', 'Cooking Oil 2kg', 'Buruh Cooking Oil is a versatile and refined cooking oil rich in Vitamin E, perfect for various cooking methods. It contains no cholesterol, making it a healthier choice for your family. With a high smoke point, it\'s ideal for frying, baking, and more, ensuring delicious results every time.', 13.90, 99, 'in_stock', 9, 27, 0, '2025-12-22 10:54:03', '2025-12-26 12:59:58'),
(17, 'BUR-COO-465', 'Cooking Oil 5kg', 'Buruh Cooking Oil is a versatile and refined cooking oil rich in Vitamin E, perfect for various cooking methods. It contains no cholesterol, making it a healthier choice for your family. With a high smoke point, it\'s ideal for frying, baking, and more, ensuring delicious results every time.', 30.90, 99, 'in_stock', 9, 27, 0, '2025-12-22 10:57:04', '2025-12-26 13:09:12'),
(19, 'NAT-BLE-953', 'Blend Oil 1kg', 'Naturel Blend Oil is a versatile cooking oil made from canola and sunflower seeds, rich in Omega 3 and 6. Ideal for frying, baking, and salad dressings, it offers a healthy, cholesterol-free option for all your culinary needs. Suitable for vegetarians, it enhances the flavor and texture of your dishes.', 15.90, 100, 'in_stock', 8, 27, 0, '2025-12-22 11:13:43', '2025-12-22 11:13:43'),
(20, 'NAT-SUN-024', 'Sunflower Oil 1kg', 'Naturel Sunflower Oil 1 kg is a light and healthy cooking oil made from quality sunflower seeds, ideal for frying, baking, and everyday meals.', 14.90, 100, 'in_stock', 8, 27, 0, '2025-12-22 11:14:35', '2025-12-22 11:14:35'),
(21, 'NAT-PUR-143', 'Pure Olive Oil 750ml', 'Naturel Pure Olive Oil is made from quality Spanish olives, offering a mild and fruity flavor. Ideal for marinades, stir-fry, grilling, and roasting.', 59.90, 99, 'in_stock', 8, 27, 0, '2025-12-22 11:15:34', '2025-12-26 12:47:48'),
(22, 'NAT-CAN-201', 'Canola Oil 1kg', 'Naturel Canola Oil offers a light, versatile flavor perfect for various culinary uses. Enriched with Omega-3, it supports heart health while enhancing every meal effortlessly.', 15.90, 99, 'in_stock', 8, 27, 0, '2025-12-22 11:16:42', '2025-12-26 13:05:27');

-- --------------------------------------------------------

--
-- Table structure for table `product_image`
--

CREATE TABLE `product_image` (
  `image_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `brand_id` int(11) DEFAULT NULL,
  `image_url` varchar(255) NOT NULL,
  `trash` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_image`
--

INSERT INTO `product_image` (`image_id`, `product_id`, `brand_id`, `image_url`, `trash`, `created_at`, `updated_at`) VALUES
(16, NULL, 4, 'images/brand/ql_15122025.png', 0, '2025-12-15 12:53:34', '2025-12-15 12:53:34'),
(17, NULL, 5, 'images/brand/dutch_lady_15122025.png', 0, '2025-12-15 12:55:36', '2025-12-15 12:55:36'),
(18, NULL, 6, 'images/brand/goodday_15122025.png', 0, '2025-12-15 12:59:19', '2025-12-15 12:59:19'),
(19, NULL, 7, 'images/brand/nutriplus_15122025.png', 0, '2025-12-15 13:03:11', '2025-12-15 13:03:11'),
(20, NULL, 8, 'images/brand/naturel_15122025.png', 0, '2025-12-15 13:24:42', '2025-12-15 13:24:42'),
(21, NULL, 9, 'images/brand/buruh_15122025.png', 0, '2025-12-15 13:26:50', '2025-12-15 13:26:50'),
(22, NULL, 10, 'images/brand/maggi_15122025.png', 0, '2025-12-15 13:50:56', '2025-12-15 13:50:56'),
(23, NULL, 11, 'images/brand/prego_15122025.png', 0, '2025-12-15 13:51:45', '2025-12-15 13:51:45'),
(24, NULL, 12, 'images/brand/mie_sedaap_15122025.png', 0, '2025-12-15 13:52:32', '2025-12-15 13:52:32'),
(25, NULL, 13, 'images/brand/san_remo_15122025.png', 0, '2025-12-15 13:54:16', '2025-12-15 13:54:16'),
(26, NULL, 14, 'images/brand/ferrero_rocher_15122025.png', 0, '2025-12-15 13:55:51', '2025-12-15 13:55:51'),
(27, NULL, 15, 'images/brand/nutella_15122025.png', 0, '2025-12-15 13:56:51', '2025-12-15 13:56:51'),
(28, NULL, 16, 'images/brand/mister_potato_15122025.png', 0, '2025-12-15 14:21:23', '2025-12-15 14:21:23'),
(29, NULL, 18, 'images/brand/munchy_s_15122025.jpg', 0, '2025-12-15 14:25:58', '2025-12-15 14:25:58'),
(30, NULL, 19, 'images/brand/tong_garden_15122025.jpg', 0, '2025-12-15 14:28:02', '2025-12-15 14:28:02'),
(31, NULL, 20, 'images/brand/tai_sun_15122025.jpg', 0, '2025-12-15 14:28:53', '2025-12-15 14:28:53'),
(32, NULL, 21, 'images/brand/tropicana_15122025.png', 0, '2025-12-15 14:35:08', '2025-12-15 14:35:08'),
(33, NULL, 22, 'images/brand/marigold_15122025.png', 0, '2025-12-15 14:36:07', '2025-12-15 14:36:07'),
(34, NULL, 23, 'images/brand/ahmad_tea_15122025.png', 0, '2025-12-15 14:37:57', '2025-12-15 14:37:57'),
(35, NULL, 24, 'images/brand/boh_15122025.png', 0, '2025-12-15 14:38:55', '2025-12-15 14:38:55'),
(36, NULL, 25, 'images/brand/carlsberg_15122025.png', 0, '2025-12-15 14:40:24', '2025-12-15 14:40:24'),
(37, NULL, 26, 'images/brand/guinness_15122025.png', 0, '2025-12-15 14:41:26', '2025-12-15 14:41:26'),
(38, NULL, 27, 'images/brand/tiger_15122025.png', 0, '2025-12-15 14:41:44', '2025-12-15 14:41:44'),
(39, NULL, 28, 'images/brand/suntory_15122025.png', 0, '2025-12-15 14:44:43', '2025-12-15 14:44:43'),
(40, NULL, 29, 'images/brand/b_n_dictine_15122025.jpg', 0, '2025-12-15 14:47:10', '2025-12-15 14:47:10'),
(46, 3, NULL, 'images/product/sui_japanese_gin_700ml_20251215_162828_013f6b.png', 0, '2025-12-15 15:28:28', '2025-12-15 15:28:28'),
(47, 3, NULL, 'images/product/sui_japanese_gin_700ml_20251215_164858_e9a385.png', 0, '2025-12-15 15:48:58', '2025-12-15 15:48:58'),
(48, 3, NULL, 'images/product/sui_japanese_gin_700ml_20251215_164909_141264.jpg', 0, '2025-12-15 15:49:09', '2025-12-15 15:49:09'),
(49, 4, NULL, 'images/product/roku_gin_20251215_165920_f67f49_1.png', 0, '2025-12-15 15:59:20', '2025-12-15 15:59:20'),
(51, 4, NULL, 'images/product/roku_gin_20251215_165920_c7d143_3.png', 0, '2025-12-15 15:59:20', '2025-12-15 15:59:20'),
(52, 5, NULL, 'images/product/haku_japanese_craft_vodka_20251216_043431_13dc67.png', 0, '2025-12-16 03:34:31', '2025-12-16 03:34:31'),
(53, 6, NULL, 'images/product/green_tea_200g_20251222_113310_54004d.webp', 0, '2025-12-22 10:33:10', '2025-12-22 10:33:10'),
(54, 7, NULL, 'images/product/english_breakfast_tea_200g_20251222_113528_d547a4_1.webp', 0, '2025-12-22 10:35:28', '2025-12-22 10:35:28'),
(55, 7, NULL, 'images/product/english_breakfast_tea_200g_20251222_113528_5c7de7_2.webp', 0, '2025-12-22 10:35:28', '2025-12-22 10:35:28'),
(56, 8, NULL, 'images/product/jasmine_green_tea_200g_20251222_113652_78ef34_1.webp', 0, '2025-12-22 10:36:52', '2025-12-22 10:36:52'),
(57, 8, NULL, 'images/product/jasmine_green_tea_200g_20251222_113652_8aa45a_2.webp', 0, '2025-12-22 10:36:52', '2025-12-22 10:36:52'),
(58, 9, NULL, 'images/product/lemon_lime_black_tea_20251222_113828_e57b70_1.webp', 0, '2025-12-22 10:38:28', '2025-12-22 10:38:28'),
(59, 9, NULL, 'images/product/lemon_lime_black_tea_20251222_113828_fa6fbb_2.webp', 0, '2025-12-22 10:38:28', '2025-12-22 10:38:28'),
(60, 10, NULL, 'images/product/tea_tarik_kurang_manis_12s_x_27g_20251222_114148_b9d788.webp', 0, '2025-12-22 10:41:48', '2025-12-22 10:41:48'),
(61, 11, NULL, 'images/product/tea_potbags_120s_x_2g_20251222_114338_36cec8.webp', 0, '2025-12-22 10:43:38', '2025-12-22 10:43:38'),
(62, 12, NULL, 'images/product/green_tea_latte_12s_x_27g_20251222_114520_cae3d8.webp', 0, '2025-12-22 10:45:20', '2025-12-22 10:45:20'),
(63, 13, NULL, 'images/product/3_in_1_instant_tea_mix_original_30s_x_20g_20251222_114713_d96fe9.webp', 0, '2025-12-22 10:47:13', '2025-12-22 10:47:13'),
(64, 14, NULL, 'images/product/cooking_oil_3kg_20251222_114839_9f67ae.webp', 0, '2025-12-22 10:48:39', '2025-12-22 10:48:39'),
(65, 15, NULL, 'images/product/cooking_oil_1kg_20251222_114937_2bd9b2.webp', 0, '2025-12-22 10:49:37', '2025-12-22 10:49:37'),
(66, 16, NULL, 'images/product/cooking_oil_2kg_20251222_115403_2725bc.webp', 0, '2025-12-22 10:54:03', '2025-12-22 10:54:03'),
(67, 17, NULL, 'images/product/cooking_oil_5kg_20251222_115704_e482b3.webp', 0, '2025-12-22 10:57:04', '2025-12-22 10:57:04'),
(68, 2, NULL, 'images/product/roku_gin_sakura_bloom_edition_20251222_120314_6e5df9.jpg', 0, '2025-12-22 11:03:14', '2025-12-22 11:04:40'),
(69, 19, NULL, 'images/product/blend_oil_1kg_20251222_121343_17fe7c.webp', 0, '2025-12-22 11:13:43', '2025-12-22 11:13:43'),
(70, 20, NULL, 'images/product/sunflower_oil_1kg_20251222_121435_966aa3.webp', 0, '2025-12-22 11:14:35', '2025-12-22 11:14:35'),
(71, 21, NULL, 'images/product/pure_olive_oil_750ml_20251222_121534_776cbf.webp', 0, '2025-12-22 11:15:34', '2025-12-22 11:15:34'),
(72, 22, NULL, 'images/product/canola_oil_1kg_20251222_121642_9768e8.webp', 0, '2025-12-22 11:16:42', '2025-12-22 11:16:42');

-- --------------------------------------------------------

--
-- Table structure for table `promotion`
--

CREATE TABLE `promotion` (
  `promotion_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `banner` varchar(255) DEFAULT NULL,
  `code` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `type` enum('Percentage','Fixed') NOT NULL,
  `value` decimal(10,2) DEFAULT 0.00,
  `category_id` int(11) DEFAULT NULL,
  `min_spend` decimal(10,2) DEFAULT 0.00,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `trash` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `promotion`
--

INSERT INTO `promotion` (`promotion_id`, `title`, `banner`, `code`, `description`, `type`, `value`, `category_id`, `min_spend`, `start_date`, `end_date`, `trash`, `created_at`, `updated_at`) VALUES
(1, 'Christmas', 'christmas.png', NULL, 'Discount 25% on all items within 21–31 December 2025.', 'Percentage', 25.00, NULL, 0.00, '2025-11-01', '2025-12-31', 0, '2025-11-14 12:22:17', '2025-12-26 20:37:56'),
(2, '12.12 Deals', 'deals1212.png', 'DEALS1212', '12% discount using code DEALS1212 with min spend RM1000.', 'Percentage', 12.00, NULL, 100.00, '2025-11-01', '2025-12-31', 0, '2025-11-14 12:22:17', '2025-12-26 20:38:03'),
(3, 'Fresh Fruit Fiesta', 'freshfruitfiesta.png', NULL, '10% discount on fruit category items until 31 January 2026.', 'Percentage', 30.00, 6, 0.00, '2025-11-14', '2026-01-31', 0, '2025-11-14 12:23:46', '2025-12-26 20:38:07');

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `rating_id` int(11) NOT NULL,
  `order_item_id` int(11) NOT NULL,
  `rating_score` int(11) NOT NULL,
  `review_text` text DEFAULT NULL,
  `admin_reply` text DEFAULT NULL,
  `reply_at` datetime DEFAULT NULL,
  `is_anonymous` tinyint(1) DEFAULT 0,
  `is_modified` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ratings`
--

INSERT INTO `ratings` (`rating_id`, `order_item_id`, `rating_score`, `review_text`, `admin_reply`, `reply_at`, `is_anonymous`, `is_modified`, `created_at`, `updated_at`) VALUES
(1, 11, 5, 'Good, fast delivery.', 'Thank you for your comment and rating!', '2025-12-26 21:14:46', 0, 0, '2025-12-26 21:10:56', '2025-12-26 21:14:46'),
(2, 8, 4, 'My favorite drink!', 'Thank you for your comment and rating!', '2025-12-26 21:15:11', 0, 0, '2025-12-26 21:11:20', '2025-12-26 21:15:11'),
(3, 9, 4, 'Very local!', NULL, NULL, 0, 0, '2025-12-26 21:11:38', '2025-12-26 21:11:38'),
(4, 12, 5, 'Cheap', NULL, NULL, 0, 0, '2025-12-26 21:11:50', '2025-12-26 21:11:50'),
(5, 4, 5, '', NULL, NULL, 0, 0, '2025-12-26 21:12:22', '2025-12-26 21:12:22'),
(6, 5, 5, 'Price in earth grocer is cheaper than others! I love here!', 'Happy to hear that! Thanks for your purchase.', '2025-12-26 21:15:31', 0, 0, '2025-12-26 21:12:56', '2025-12-26 21:15:31'),
(7, 3, 2, 'I think delivery is quite slow, maybe because of the peak season.', 'Sorry to hear that. We are working to improve and thanks for your feedback!', '2025-12-26 21:16:11', 0, 0, '2025-12-26 21:14:16', '2025-12-26 21:16:11');

-- --------------------------------------------------------

--
-- Table structure for table `remember_sessions`
--

CREATE TABLE `remember_sessions` (
  `session_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `session_token` varchar(255) NOT NULL,
  `token_expiry` datetime NOT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_used` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shipping_address`
--

CREATE TABLE `shipping_address` (
  `address_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `recipient_name` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `address_line1` varchar(255) NOT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `postal_code` varchar(20) NOT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'Malaysia',
  `is_default` tinyint(1) DEFAULT 0,
  `trash` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shipping_address`
--

INSERT INTO `shipping_address` (`address_id`, `member_id`, `recipient_name`, `phone`, `address_line1`, `address_line2`, `city`, `state`, `postal_code`, `country`, `is_default`, `trash`, `created_at`, `updated_at`) VALUES
(10, 1, 'Jack Tan', '+60123456789', 'No 12, Jalan SS15/4', 'Taman Subang Jaya', 'Subang Jaya', 'Selangor', '47500', 'Malaysia', 0, 0, '2025-12-23 13:52:31', '2025-12-26 12:42:53'),
(11, 2, 'Sarah Lim', '+60198765432', 'Unit 8-3, Jalan Bukit Bintang', 'Pavilion Residence', 'Kuala Lumpur', 'Wilayah Persekutuan Kuala Lumpur', '55100', 'Malaysia', 1, 0, '2025-12-23 13:52:31', '2025-12-23 13:52:31'),
(12, 2, 'Sarah Lim', '+60198765432', 'No 20, Jalan Bangsar', 'Bangsar Baru', 'Kuala Lumpur', 'Wilayah Persekutuan Kuala Lumpur', '59100', 'Malaysia', 0, 0, '2025-12-23 13:52:31', '2025-12-23 13:52:31'),
(13, 3, 'Ahmad Razak', '+60177654321', 'No 45, Jalan Setia 3', 'Taman Setia Indah', 'Johor Bahru', 'Johor', '81100', 'Malaysia', 1, 0, '2025-12-23 13:52:31', '2025-12-23 13:52:31'),
(14, 5, 'Kumar Raj', '+60165432109', 'No 9, Jalan Sentosa', 'Taman Sentosa', 'Klang', 'Selangor', '41200', 'Malaysia', 1, 0, '2025-12-23 13:52:31', '2025-12-23 13:52:31'),
(15, 5, 'Kumar Raj', '+60165432109', 'No 88, Jalan Raja Nong', 'Bandar Klang', 'Klang', 'Selangor', '41000', 'Malaysia', 0, 0, '2025-12-23 13:52:31', '2025-12-23 13:52:31'),
(16, 11, 'Jeff', '+60102089662', 'No 88, Jalan Cheras', 'Taman Midah', 'Cheras', 'Selangor', '56000', 'Malaysia', 1, 0, '2025-12-23 13:52:31', '2025-12-23 13:52:31'),
(17, 11, 'Jeff', '+60102089662', 'Unit 12-5, Jalan Imbi', 'Times Square Residence', 'Kuala Lumpur', 'Wilayah Persekutuan Kuala Lumpur', '55100', 'Malaysia', 0, 0, '2025-12-23 13:52:31', '2025-12-23 13:52:31'),
(18, 11, 'Jeff', '+60102089662', 'No 5, Jalan SS2/72', 'Petaling Jaya', 'Petaling Jaya', 'Selangor', '47300', 'Malaysia', 0, 0, '2025-12-23 13:52:31', '2025-12-23 13:52:31'),
(19, 1, 'Liew', '+601234567890', 'Unit 99, Floor 8', 'PV99', 'Setapak', 'Selangor', '48000', 'Malaysia', 1, 0, '2025-12-26 12:42:53', '2025-12-26 12:42:53');

-- --------------------------------------------------------

--
-- Table structure for table `verification_tokens`
--

CREATE TABLE `verification_tokens` (
  `token_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `token_type` enum('email_verification','password_reset') NOT NULL,
  `token` varchar(128) NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `verification_tokens`
--

INSERT INTO `verification_tokens` (`token_id`, `member_id`, `token_type`, `token`, `expires_at`, `is_used`, `user_agent`, `created_at`) VALUES
(4, 11, 'email_verification', '6ae509cffda1a41f191245cf7372dc76b4a04546c7344dfaa80397ffe9e1d9de', '2025-12-23 17:16:59', 1, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-22 09:16:59'),
(5, 9, 'email_verification', '295ebb77ab83b9fecdbe72b9d1f8ea67b924938b0fe96281dec2269652f66017', '2025-12-23 17:18:07', 0, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-22 09:18:07'),
(6, 4, 'email_verification', 'd19c0e8f1a436bc9e822b5718317d8406979eaceb93d11bac39fe23619649fa1', '2025-12-27 21:07:57', 0, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-26 13:07:57');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_transactions`
--

CREATE TABLE `wallet_transactions` (
  `transaction_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `transaction_type` enum('topup','purchase','refund','cashback','adjustment','withdrawal') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `balance_before` decimal(10,2) NOT NULL,
  `balance_after` decimal(10,2) NOT NULL,
  `related_order_id` int(11) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_reference` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallet_transactions`
--

INSERT INTO `wallet_transactions` (`transaction_id`, `member_id`, `transaction_type`, `amount`, `balance_before`, `balance_after`, `related_order_id`, `payment_method`, `payment_reference`, `description`, `created_at`) VALUES
(57, 1, 'topup', 100.00, 0.00, 100.00, NULL, 'fpx', 'FPX20251201001', 'Wallet top-up via FPX', '2025-12-01 02:30:00'),
(58, 1, 'withdrawal', 65.00, 100.00, 35.00, NULL, NULL, NULL, 'Grocery purchase', '2025-12-05 06:22:00'),
(59, 1, 'cashback', 15.00, 35.00, 50.00, NULL, NULL, NULL, '5% cashback reward', '2025-12-05 06:22:01'),
(60, 2, 'topup', 300.00, 0.00, 300.00, NULL, 'card', 'CARD20251115001', 'Wallet top-up via card', '2025-11-15 01:15:00'),
(61, 2, 'withdrawal', 89.25, 300.00, 210.75, NULL, NULL, NULL, 'Weekly shopping', '2025-11-20 08:45:00'),
(62, 2, 'cashback', 40.00, 210.75, 250.75, NULL, NULL, NULL, 'Birthday reward', '2025-11-21 16:00:00'),
(63, 3, 'topup', 200.00, 0.00, 200.00, NULL, 'fpx', 'FPX20251101001', 'Wallet top-up via FPX', '2025-11-01 03:00:00'),
(64, 3, 'withdrawal', 120.50, 200.00, 79.50, NULL, NULL, NULL, 'Order payment', '2025-11-10 05:30:00'),
(65, 3, 'refund', 41.00, 79.50, 120.50, NULL, NULL, NULL, 'Product return refund', '2025-11-12 02:00:00'),
(66, 5, 'topup', 500.00, 0.00, 500.00, NULL, 'fpx', 'FPX20251001001', 'Wallet top-up via FPX', '2025-10-01 00:00:00'),
(67, 5, 'withdrawal', 150.00, 500.00, 350.00, NULL, NULL, NULL, 'Grocery purchase', '2025-10-15 07:20:00'),
(68, 5, 'cashback', 50.00, 350.00, 400.00, NULL, NULL, NULL, 'Member bonus cashback', '2025-10-15 07:20:01'),
(69, 5, 'topup', 100.00, 400.00, 500.00, NULL, 'card', 'CARD20251201001', 'Wallet top-up via card', '2025-12-01 09:45:00'),
(70, 6, 'topup', 150.00, 0.00, 150.00, NULL, 'fpx', 'FPX20251110001', 'Wallet top-up via FPX', '2025-11-10 04:30:00'),
(71, 6, 'withdrawal', 78.70, 150.00, 71.30, NULL, NULL, NULL, 'Weekly shopping', '2025-11-25 03:15:00'),
(72, 6, 'cashback', 14.00, 71.30, 85.30, NULL, NULL, NULL, 'Loyalty points conversion', '2025-11-29 16:00:00'),
(73, 7, 'topup', 400.00, 0.00, 400.00, NULL, 'card', 'CARD20251005001', 'Wallet top-up via card', '2025-10-05 06:00:00'),
(74, 7, 'withdrawal', 95.00, 400.00, 305.00, NULL, NULL, NULL, 'Order payment', '2025-10-20 08:30:00'),
(75, 7, 'cashback', 15.00, 305.00, 320.00, NULL, NULL, NULL, '5% cashback reward', '2025-10-20 08:30:01'),
(76, 8, 'topup', 80.00, 0.00, 80.00, NULL, 'fpx', 'FPX20251201002', 'Wallet top-up via FPX', '2025-12-01 01:00:00'),
(77, 8, 'withdrawal', 42.50, 80.00, 37.50, NULL, NULL, NULL, 'Grocery purchase', '2025-12-10 02:45:00'),
(78, 8, 'cashback', 8.00, 37.50, 45.50, NULL, NULL, NULL, 'Promotional cashback', '2025-12-10 02:45:01'),
(79, 9, 'topup', 250.00, 0.00, 250.00, NULL, 'fpx', 'FPX20251101002', 'Wallet top-up via FPX', '2025-11-01 05:00:00'),
(80, 9, 'withdrawal', 112.75, 250.00, 137.25, NULL, NULL, NULL, 'Weekly shopping', '2025-11-15 06:20:00'),
(81, 9, 'refund', 43.00, 137.25, 180.25, NULL, NULL, NULL, 'Cancelled order refund', '2025-11-16 03:00:00'),
(82, 10, 'cashback', 50.00, 0.00, 50.00, NULL, NULL, NULL, 'Welcome bonus', '2025-07-19 16:00:00'),
(83, 10, 'topup', 50.00, 50.00, 100.00, NULL, 'fpx', 'FPX20251115002', 'Wallet top-up via FPX', '2025-11-15 00:30:00'),
(84, 10, 'withdrawal', 25.00, 100.00, 75.00, NULL, NULL, NULL, 'Grocery purchase', '2025-12-05 09:00:00'),
(85, 2, 'purchase', -52.55, 250.75, 303.30, NULL, 'Wallet', NULL, 'Make Order Payment via Wallet', '2025-12-26 12:52:14'),
(86, 3, 'purchase', -16.06, 120.50, 136.56, NULL, 'Wallet', NULL, 'Make Order Payment via Wallet', '2025-12-26 13:00:02'),
(87, 3, 'topup', 200.00, 104.44, 304.44, NULL, 'Stripe', 'pi_3SiadGErwUY2a7pw1eqUO4XD', 'Wallet Top Up via Stripe', '2025-12-26 13:00:40'),
(88, 3, 'topup', 200.00, 304.44, 504.44, NULL, 'Stripe', 'pi_3SiaffErwUY2a7pw1zu8rMqr', 'Wallet Top Up via Stripe', '2025-12-26 13:03:09'),
(89, 3, 'purchase', -433.43, 504.44, 937.87, NULL, 'Wallet', NULL, 'Make Order Payment via Wallet', '2025-12-26 13:03:25'),
(90, 5, 'purchase', -50.24, 500.00, 550.24, NULL, 'Wallet', NULL, 'Make Order Payment via Wallet', '2025-12-26 13:09:15');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `wishlist_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `price_when_added` decimal(10,2) DEFAULT NULL,
  `trash` tinyint(1) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wishlist`
--

INSERT INTO `wishlist` (`wishlist_id`, `member_id`, `product_id`, `price_when_added`, `trash`, `created_at`) VALUES
(5, 2, 2, 259.00, 0, '2025-12-26 20:53:09'),
(6, 2, 17, 30.90, 0, '2025-12-26 20:53:11'),
(7, 5, 12, 16.90, 0, '2025-12-26 21:09:43'),
(8, 5, 9, 13.00, 0, '2025-12-26 21:09:44');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `attempts`
--
ALTER TABLE `attempts`
  ADD PRIMARY KEY (`attempts_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `brand`
--
ALTER TABLE `brand`
  ADD PRIMARY KEY (`brand_id`);

--
-- Indexes for table `brand_category`
--
ALTER TABLE `brand_category`
  ADD PRIMARY KEY (`brand_id`,`category_id`),
  ADD KEY `idx_bc_cat` (`category_id`);

--
-- Indexes for table `cart_item`
--
ALTER TABLE `cart_item`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`category_id`),
  ADD KEY `fk_category_parent` (`parent_id`);

--
-- Indexes for table `member`
--
ALTER TABLE `member`
  ADD PRIMARY KEY (`member_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `membership_levels`
--
ALTER TABLE `membership_levels`
  ADD PRIMARY KEY (`level_id`);

--
-- Indexes for table `member_membership`
--
ALTER TABLE `member_membership`
  ADD PRIMARY KEY (`membership_id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `current_level_id` (`current_level_id`);

--
-- Indexes for table `member_wallet`
--
ALTER TABLE `member_wallet`
  ADD PRIMARY KEY (`wallet_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `fk_orders_member` (`member_id`);

--
-- Indexes for table `order_item`
--
ALTER TABLE `order_item`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `fk_order_item_product` (`product_id`),
  ADD KEY `fk_order_item_order` (`order_id`);

--
-- Indexes for table `order_status_log`
--
ALTER TABLE `order_status_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `fk_status_log_order` (`order_id`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `product_sku` (`product_sku`),
  ADD KEY `fk_product_brand` (`product_brand_id`),
  ADD KEY `fk_product_category` (`product_category_id`);

--
-- Indexes for table `product_image`
--
ALTER TABLE `product_image`
  ADD PRIMARY KEY (`image_id`),
  ADD KEY `fk_image_product` (`product_id`),
  ADD KEY `fk_image_brand` (`brand_id`);

--
-- Indexes for table `promotion`
--
ALTER TABLE `promotion`
  ADD PRIMARY KEY (`promotion_id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`rating_id`),
  ADD KEY `fk_ratings_order_item` (`order_item_id`);

--
-- Indexes for table `remember_sessions`
--
ALTER TABLE `remember_sessions`
  ADD PRIMARY KEY (`session_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `shipping_address`
--
ALTER TABLE `shipping_address`
  ADD PRIMARY KEY (`address_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `verification_tokens`
--
ALTER TABLE `verification_tokens`
  ADD PRIMARY KEY (`token_id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`wishlist_id`),
  ADD UNIQUE KEY `member_id` (`member_id`,`product_id`),
  ADD KEY `fk_wishlist_product` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `attempts`
--
ALTER TABLE `attempts`
  MODIFY `attempts_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `brand`
--
ALTER TABLE `brand`
  MODIFY `brand_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `cart_item`
--
ALTER TABLE `cart_item`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `category`
--
ALTER TABLE `category`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `member`
--
ALTER TABLE `member`
  MODIFY `member_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `membership_levels`
--
ALTER TABLE `membership_levels`
  MODIFY `level_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `member_membership`
--
ALTER TABLE `member_membership`
  MODIFY `membership_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `member_wallet`
--
ALTER TABLE `member_wallet`
  MODIFY `wallet_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `order_item`
--
ALTER TABLE `order_item`
  MODIFY `order_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `order_status_log`
--
ALTER TABLE `order_status_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `product`
--
ALTER TABLE `product`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `product_image`
--
ALTER TABLE `product_image`
  MODIFY `image_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT for table `promotion`
--
ALTER TABLE `promotion`
  MODIFY `promotion_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `rating_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `remember_sessions`
--
ALTER TABLE `remember_sessions`
  MODIFY `session_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `shipping_address`
--
ALTER TABLE `shipping_address`
  MODIFY `address_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `verification_tokens`
--
ALTER TABLE `verification_tokens`
  MODIFY `token_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=91;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `wishlist_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attempts`
--
ALTER TABLE `attempts`
  ADD CONSTRAINT `attempts_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE;

--
-- Constraints for table `brand_category`
--
ALTER TABLE `brand_category`
  ADD CONSTRAINT `fk_bc_brand` FOREIGN KEY (`brand_id`) REFERENCES `brand` (`brand_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bc_cat` FOREIGN KEY (`category_id`) REFERENCES `category` (`category_id`) ON DELETE CASCADE;

--
-- Constraints for table `cart_item`
--
ALTER TABLE `cart_item`
  ADD CONSTRAINT `cart_item_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`),
  ADD CONSTRAINT `cart_item_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`);

--
-- Constraints for table `category`
--
ALTER TABLE `category`
  ADD CONSTRAINT `fk_category_parent` FOREIGN KEY (`parent_id`) REFERENCES `category` (`category_id`);

--
-- Constraints for table `member_membership`
--
ALTER TABLE `member_membership`
  ADD CONSTRAINT `member_membership_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `member_membership_ibfk_2` FOREIGN KEY (`current_level_id`) REFERENCES `membership_levels` (`level_id`);

--
-- Constraints for table `member_wallet`
--
ALTER TABLE `member_wallet`
  ADD CONSTRAINT `member_wallet_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_member` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `order_item`
--
ALTER TABLE `order_item`
  ADD CONSTRAINT `fk_order_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_item_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`) ON DELETE NO ACTION ON UPDATE CASCADE;

--
-- Constraints for table `order_status_log`
--
ALTER TABLE `order_status_log`
  ADD CONSTRAINT `fk_status_log_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `fk_product_brand` FOREIGN KEY (`product_brand_id`) REFERENCES `brand` (`brand_id`),
  ADD CONSTRAINT `fk_product_category` FOREIGN KEY (`product_category_id`) REFERENCES `category` (`category_id`);

--
-- Constraints for table `product_image`
--
ALTER TABLE `product_image`
  ADD CONSTRAINT `fk_image_brand` FOREIGN KEY (`brand_id`) REFERENCES `brand` (`brand_id`),
  ADD CONSTRAINT `fk_image_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`);

--
-- Constraints for table `promotion`
--
ALTER TABLE `promotion`
  ADD CONSTRAINT `promotion_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `category` (`category_id`);

--
-- Constraints for table `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `fk_ratings_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_item` (`order_item_id`) ON DELETE CASCADE;

--
-- Constraints for table `remember_sessions`
--
ALTER TABLE `remember_sessions`
  ADD CONSTRAINT `remember_sessions_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE;

--
-- Constraints for table `shipping_address`
--
ALTER TABLE `shipping_address`
  ADD CONSTRAINT `shipping_address_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE;

--
-- Constraints for table `verification_tokens`
--
ALTER TABLE `verification_tokens`
  ADD CONSTRAINT `verification_tokens_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE;

--
-- Constraints for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD CONSTRAINT `wallet_transactions_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE;

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `fk_wishlist_member` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_wishlist_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
