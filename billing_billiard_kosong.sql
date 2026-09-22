-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Aug 28, 2026 at 06:07 AM
-- Server version: 10.4.27-MariaDB
-- PHP Version: 8.0.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `billing_billiard`
--

-- --------------------------------------------------------

--
-- Table structure for table `absensi`
--

CREATE TABLE `absensi` (
  `absensi_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `absensi_date` date NOT NULL,
  `absensi_time_in` time DEFAULT NULL,
  `absensi_time_out` time DEFAULT NULL,
  `absensi_note` varchar(250) DEFAULT NULL,
  `absensi_active` enum('Y','N') NOT NULL DEFAULT 'Y',
  `created_by` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `absensi_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

CREATE TABLE `category` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(250) NOT NULL,
  `is_active` enum('Y','N') NOT NULL DEFAULT 'Y',
  `category_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`category_id`, `category_name`, `is_active`, `category_upload_status`) VALUES
(1, 'Minuman', 'Y', 'N');

-- --------------------------------------------------------

--
-- Table structure for table `category_meja`
--

CREATE TABLE `category_meja` (
  `category_meja_id` int(11) NOT NULL,
  `category_meja_name` varchar(100) NOT NULL,
  `category_meja_price` tinyint(1) NOT NULL DEFAULT 1,
  `category_meja_active` enum('Y','N') NOT NULL DEFAULT 'Y',
  `category_meja_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category_meja`
--

INSERT INTO `category_meja` (`category_meja_id`, `category_meja_name`, `category_meja_price`, `category_meja_active`, `category_meja_upload_status`) VALUES
(1, 'Reguler', 1, 'Y', 'N');

-- --------------------------------------------------------

--
-- Table structure for table `history_hit_api_logs`
--

CREATE TABLE `history_hit_api_logs` (
  `history_hit_api_logs_id` int(11) NOT NULL,
  `module` varchar(50) NOT NULL,
  `action` varchar(20) NOT NULL,
  `function_name` varchar(100) NOT NULL,
  `status` enum('success','gagal') NOT NULL DEFAULT 'gagal',
  `endpoint_url` varchar(255) DEFAULT NULL,
  `payload` text DEFAULT NULL,
  `ref_table` varchar(100) DEFAULT NULL,
  `ref_id` int(11) DEFAULT NULL,
  `http_code` int(11) DEFAULT NULL,
  `response_message` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `history_query`
--

CREATE TABLE `history_query` (
  `history_query_id` int(11) NOT NULL,
  `query_text` text NOT NULL,
  `query_type` varchar(20) NOT NULL,
  `table_name` varchar(100) DEFAULT NULL,
  `status` enum('success','gagal') NOT NULL DEFAULT 'gagal',
  `execution_time` decimal(10,6) DEFAULT NULL,
  `error_message` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `keep_transaction`
--

CREATE TABLE `keep_transaction` (
  `keep_transaction_id` int(11) NOT NULL,
  `keep_transaction_inv` varchar(100) NOT NULL,
  `keep_transaction_name` varchar(100) DEFAULT NULL,
  `keep_transaction_date` date NOT NULL,
  `keep_transaction_table` int(11) DEFAULT NULL,
  `keep_transaction_customer_id` int(11) DEFAULT NULL,
  `keep_transaction_payment_id` int(11) NOT NULL DEFAULT 0,
  `keep_transaction_promo_id` int(11) NOT NULL DEFAULT 0,
  `keep_transaction_sub_total` int(11) NOT NULL DEFAULT 0,
  `keep_transaction_discount` int(11) NOT NULL DEFAULT 0,
  `keep_transaction_tax` int(11) NOT NULL DEFAULT 0,
  `keep_transaction_total_bill` int(11) NOT NULL DEFAULT 0,
  `keep_transaction_status` enum('Keep','Paid','Cancel') NOT NULL DEFAULT 'Keep',
  `created_by` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `keep_transaction_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `keep_transaction_detail`
--

CREATE TABLE `keep_transaction_detail` (
  `keep_transaction_detail_id` int(11) NOT NULL,
  `keep_transaction_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(250) NOT NULL,
  `product_price` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `sub_total` int(11) NOT NULL,
  `note` varchar(250) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `keep_transaction_detail_addon`
--

CREATE TABLE `keep_transaction_detail_addon` (
  `keep_transaction_detail_addon_id` int(11) NOT NULL,
  `keep_transaction_detail_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(250) NOT NULL,
  `product_price` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `sub_total` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `minute_setting`
--

CREATE TABLE `minute_setting` (
  `minute_setting_id` int(11) NOT NULL,
  `minute_setting_time` enum('1','6') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `minute_setting`
--

INSERT INTO `minute_setting` (`minute_setting_id`, `minute_setting_time`) VALUES
(1, '6');

-- --------------------------------------------------------

--
-- Table structure for table `movement_stock`
--

CREATE TABLE `movement_stock` (
  `movement_stock_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(250) NOT NULL,
  `movement_type` enum('IN','OUT') NOT NULL,
  `qty` int(11) NOT NULL,
  `stock_before` int(11) NOT NULL,
  `stock_after` int(11) NOT NULL,
  `ref_type` varchar(100) NOT NULL,
  `ref_id` int(11) DEFAULT NULL,
  `description` varchar(250) DEFAULT NULL,
  `created_by` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ms_customer`
--

CREATE TABLE `ms_customer` (
  `customer_id` int(11) NOT NULL,
  `customer_id_number` varchar(10) NOT NULL,
  `customer_name` varchar(250) NOT NULL,
  `customer_phone` varchar(259) NOT NULL,
  `customer_address` text DEFAULT NULL,
  `customer_pass` varchar(250) NOT NULL,
  `customer_email` varchar(250) DEFAULT NULL,
  `customer_saldo` int(11) NOT NULL DEFAULT 0,
  `customer_verification` enum('Y','N') NOT NULL DEFAULT 'N',
  `customer_pin` varchar(250) NOT NULL,
  `customer_active` enum('Y','N') NOT NULL DEFAULT 'Y',
  `customer_created_at` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ms_master_price`
--

CREATE TABLE `ms_master_price` (
  `master_price_id` int(11) NOT NULL,
  `master_price_days` enum('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  `master_price_time` int(11) NOT NULL,
  `master_price_price` int(11) NOT NULL,
  `master_price_price_2` int(11) NOT NULL,
  `master_price_price_3` int(11) NOT NULL,
  `master_price_price_4` int(11) NOT NULL,
  `master_price_price_5` int(11) NOT NULL,
  `ms_master_price_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `ms_master_price`
--

INSERT INTO `ms_master_price` (`master_price_id`, `master_price_days`, `master_price_time`, `master_price_price`, `master_price_price_2`, `master_price_price_3`, `master_price_price_4`, `master_price_price_5`, `ms_master_price_upload_status`) VALUES
(1, 'Sunday', 0, 40000, 35000, 25000, 10000, 0, 'N'),
(2, 'Sunday', 1, 40000, 35000, 25000, 10000, 0, 'N'),
(3, 'Sunday', 2, 40000, 35000, 25000, 10000, 0, 'N'),
(4, 'Sunday', 3, 40000, 35000, 25000, 10000, 0, 'N'),
(5, 'Sunday', 4, 40000, 35000, 25000, 10000, 0, 'N'),
(6, 'Sunday', 5, 40000, 35000, 25000, 10000, 0, 'N'),
(7, 'Sunday', 6, 40000, 35000, 25000, 10000, 0, 'N'),
(8, 'Sunday', 7, 40000, 35000, 25000, 10000, 0, 'N'),
(9, 'Sunday', 8, 40000, 35000, 25000, 10000, 0, 'N'),
(10, 'Sunday', 9, 40000, 35000, 25000, 10000, 0, 'N'),
(11, 'Sunday', 10, 40000, 35000, 25000, 10000, 0, 'N'),
(12, 'Sunday', 11, 40000, 35000, 25000, 10000, 0, 'N'),
(13, 'Sunday', 12, 40000, 35000, 25000, 10000, 0, 'N'),
(14, 'Sunday', 13, 40000, 35000, 25000, 10000, 0, 'N'),
(15, 'Sunday', 14, 40000, 35000, 25000, 10000, 0, 'N'),
(16, 'Sunday', 15, 40000, 35000, 25000, 10000, 0, 'N'),
(17, 'Sunday', 16, 40000, 35000, 25000, 10000, 0, 'N'),
(18, 'Sunday', 17, 40000, 35000, 25000, 10000, 0, 'N'),
(19, 'Sunday', 18, 40000, 35000, 25000, 10000, 0, 'N'),
(20, 'Sunday', 19, 40000, 35000, 25000, 10000, 0, 'N'),
(21, 'Sunday', 20, 40000, 35000, 25000, 10000, 0, 'N'),
(22, 'Sunday', 21, 40000, 35000, 25000, 10000, 0, 'N'),
(23, 'Sunday', 22, 40000, 35000, 25000, 10000, 0, 'N'),
(24, 'Sunday', 23, 40000, 35000, 25000, 10000, 0, 'N'),
(25, 'Monday', 0, 40000, 35000, 25000, 10000, 0, 'N'),
(26, 'Monday', 1, 40000, 35000, 25000, 10000, 0, 'N'),
(27, 'Monday', 2, 40000, 35000, 25000, 10000, 0, 'N'),
(28, 'Monday', 3, 40000, 35000, 25000, 10000, 0, 'N'),
(29, 'Monday', 4, 40000, 35000, 25000, 10000, 0, 'N'),
(30, 'Monday', 5, 40000, 35000, 25000, 10000, 0, 'N'),
(31, 'Monday', 6, 40000, 35000, 25000, 10000, 0, 'N'),
(32, 'Monday', 7, 40000, 35000, 25000, 10000, 0, 'N'),
(33, 'Monday', 8, 40000, 35000, 25000, 10000, 0, 'N'),
(34, 'Monday', 9, 40000, 35000, 25000, 10000, 0, 'N'),
(35, 'Monday', 10, 40000, 35000, 25000, 10000, 0, 'N'),
(36, 'Monday', 11, 40000, 35000, 25000, 10000, 0, 'N'),
(37, 'Monday', 12, 40000, 35000, 25000, 10000, 0, 'N'),
(38, 'Monday', 13, 40000, 35000, 25000, 10000, 0, 'N'),
(39, 'Monday', 14, 40000, 35000, 25000, 10000, 0, 'N'),
(40, 'Monday', 15, 40000, 35000, 25000, 10000, 0, 'N'),
(41, 'Monday', 16, 40000, 35000, 25000, 10000, 0, 'N'),
(42, 'Monday', 17, 40000, 35000, 25000, 10000, 0, 'N'),
(43, 'Monday', 18, 40000, 35000, 25000, 10000, 0, 'N'),
(44, 'Monday', 19, 40000, 35000, 25000, 10000, 0, 'N'),
(45, 'Monday', 20, 40000, 35000, 25000, 10000, 0, 'N'),
(46, 'Monday', 21, 40000, 35000, 25000, 10000, 0, 'N'),
(47, 'Monday', 22, 40000, 35000, 25000, 10000, 0, 'N'),
(48, 'Monday', 23, 40000, 35000, 25000, 10000, 0, 'N'),
(49, 'Tuesday', 0, 40000, 35000, 25000, 10000, 0, 'N'),
(50, 'Tuesday', 1, 40000, 35000, 25000, 10000, 0, 'N'),
(51, 'Tuesday', 2, 40000, 35000, 25000, 10000, 0, 'N'),
(52, 'Tuesday', 3, 40000, 35000, 25000, 10000, 0, 'N'),
(53, 'Tuesday', 4, 40000, 35000, 25000, 10000, 0, 'N'),
(54, 'Tuesday', 5, 40000, 35000, 25000, 10000, 0, 'N'),
(55, 'Tuesday', 6, 40000, 35000, 25000, 10000, 0, 'N'),
(56, 'Tuesday', 7, 40000, 35000, 25000, 10000, 0, 'N'),
(57, 'Tuesday', 8, 40000, 35000, 25000, 10000, 0, 'N'),
(58, 'Tuesday', 9, 40000, 35000, 25000, 10000, 0, 'N'),
(59, 'Tuesday', 10, 40000, 35000, 25000, 10000, 0, 'N'),
(60, 'Tuesday', 11, 40000, 35000, 25000, 10000, 0, 'N'),
(61, 'Tuesday', 12, 40000, 35000, 25000, 10000, 0, 'N'),
(62, 'Tuesday', 13, 40000, 35000, 25000, 10000, 0, 'N'),
(63, 'Tuesday', 14, 40000, 35000, 25000, 10000, 0, 'N'),
(64, 'Tuesday', 15, 40000, 35000, 25000, 10000, 0, 'N'),
(65, 'Tuesday', 16, 40000, 35000, 25000, 10000, 0, 'N'),
(66, 'Tuesday', 17, 40000, 35000, 25000, 10000, 0, 'N'),
(67, 'Tuesday', 18, 40000, 35000, 25000, 10000, 0, 'N'),
(68, 'Tuesday', 19, 40000, 35000, 25000, 10000, 0, 'N'),
(69, 'Tuesday', 20, 40000, 35000, 25000, 10000, 0, 'N'),
(70, 'Tuesday', 21, 40000, 35000, 25000, 10000, 0, 'N'),
(71, 'Tuesday', 22, 40000, 35000, 25000, 10000, 0, 'N'),
(72, 'Tuesday', 23, 40000, 35000, 25000, 10000, 0, 'N'),
(73, 'Wednesday', 0, 40000, 35000, 25000, 10000, 0, 'N'),
(74, 'Wednesday', 1, 40000, 35000, 25000, 10000, 0, 'N'),
(75, 'Wednesday', 2, 40000, 35000, 25000, 10000, 0, 'N'),
(76, 'Wednesday', 3, 40000, 35000, 25000, 10000, 0, 'N'),
(77, 'Wednesday', 4, 40000, 35000, 25000, 10000, 0, 'N'),
(78, 'Wednesday', 5, 40000, 35000, 25000, 10000, 0, 'N'),
(79, 'Wednesday', 6, 40000, 35000, 25000, 10000, 0, 'N'),
(80, 'Wednesday', 7, 40000, 35000, 25000, 10000, 0, 'N'),
(81, 'Wednesday', 8, 40000, 35000, 25000, 10000, 0, 'N'),
(82, 'Wednesday', 9, 40000, 35000, 25000, 10000, 0, 'N'),
(83, 'Wednesday', 10, 40000, 35000, 25000, 10000, 0, 'N'),
(84, 'Wednesday', 11, 40000, 35000, 25000, 10000, 0, 'N'),
(85, 'Wednesday', 12, 40000, 35000, 25000, 10000, 0, 'N'),
(86, 'Wednesday', 13, 40000, 35000, 25000, 10000, 0, 'N'),
(87, 'Wednesday', 14, 40000, 35000, 25000, 10000, 0, 'N'),
(88, 'Wednesday', 15, 40000, 35000, 25000, 10000, 0, 'N'),
(89, 'Wednesday', 16, 40000, 35000, 25000, 10000, 0, 'N'),
(90, 'Wednesday', 17, 40000, 35000, 25000, 10000, 0, 'N'),
(91, 'Wednesday', 18, 40000, 35000, 25000, 10000, 0, 'N'),
(92, 'Wednesday', 19, 40000, 35000, 25000, 10000, 0, 'N'),
(93, 'Wednesday', 20, 40000, 35000, 25000, 10000, 0, 'N'),
(94, 'Wednesday', 21, 40000, 35000, 25000, 10000, 0, 'N'),
(95, 'Wednesday', 22, 40000, 35000, 25000, 10000, 0, 'N'),
(96, 'Wednesday', 23, 40000, 35000, 25000, 10000, 0, 'N'),
(97, 'Thursday', 0, 40000, 35000, 25000, 10000, 0, 'N'),
(98, 'Thursday', 1, 40000, 35000, 25000, 10000, 0, 'N'),
(99, 'Thursday', 2, 40000, 35000, 25000, 10000, 0, 'N'),
(100, 'Thursday', 3, 40000, 35000, 25000, 10000, 0, 'N'),
(101, 'Thursday', 4, 40000, 35000, 25000, 10000, 0, 'N'),
(102, 'Thursday', 5, 40000, 35000, 25000, 10000, 0, 'N'),
(103, 'Thursday', 6, 40000, 35000, 25000, 10000, 0, 'N'),
(104, 'Thursday', 7, 40000, 35000, 25000, 10000, 0, 'N'),
(105, 'Thursday', 8, 40000, 35000, 25000, 10000, 0, 'N'),
(106, 'Thursday', 9, 40000, 35000, 25000, 10000, 0, 'N'),
(107, 'Thursday', 10, 40000, 35000, 25000, 10000, 0, 'N'),
(108, 'Thursday', 11, 40000, 35000, 25000, 10000, 0, 'N'),
(109, 'Thursday', 12, 40000, 35000, 25000, 10000, 0, 'N'),
(110, 'Thursday', 13, 40000, 35000, 25000, 10000, 0, 'N'),
(111, 'Thursday', 14, 40000, 35000, 25000, 10000, 0, 'N'),
(112, 'Thursday', 15, 40000, 35000, 25000, 10000, 0, 'N'),
(113, 'Thursday', 16, 40000, 35000, 25000, 10000, 0, 'N'),
(114, 'Thursday', 17, 40000, 35000, 25000, 10000, 0, 'N'),
(115, 'Thursday', 18, 40000, 35000, 25000, 10000, 0, 'N'),
(116, 'Thursday', 19, 40000, 35000, 25000, 10000, 0, 'N'),
(117, 'Thursday', 20, 40000, 35000, 25000, 10000, 0, 'N'),
(118, 'Thursday', 21, 40000, 35000, 25000, 10000, 0, 'N'),
(119, 'Thursday', 22, 40000, 35000, 25000, 10000, 0, 'N'),
(120, 'Thursday', 23, 40000, 35000, 25000, 10000, 0, 'N'),
(121, 'Friday', 0, 40000, 35000, 25000, 10000, 0, 'N'),
(122, 'Friday', 1, 40000, 35000, 25000, 10000, 0, 'N'),
(123, 'Friday', 2, 40000, 35000, 25000, 10000, 0, 'N'),
(124, 'Friday', 3, 40000, 35000, 25000, 10000, 0, 'N'),
(125, 'Friday', 4, 40000, 35000, 25000, 10000, 0, 'N'),
(126, 'Friday', 5, 40000, 35000, 25000, 10000, 0, 'N'),
(127, 'Friday', 6, 40000, 35000, 25000, 10000, 0, 'N'),
(128, 'Friday', 7, 40000, 35000, 25000, 10000, 0, 'N'),
(129, 'Friday', 8, 40000, 35000, 25000, 10000, 0, 'N'),
(130, 'Friday', 9, 40000, 35000, 25000, 10000, 0, 'N'),
(131, 'Friday', 10, 40000, 35000, 25000, 10000, 0, 'N'),
(132, 'Friday', 11, 40000, 35000, 25000, 10000, 0, 'N'),
(133, 'Friday', 12, 40000, 35000, 25000, 10000, 0, 'N'),
(134, 'Friday', 13, 40000, 35000, 25000, 10000, 0, 'N'),
(135, 'Friday', 14, 40000, 35000, 25000, 10000, 0, 'N'),
(136, 'Friday', 15, 40000, 35000, 25000, 10000, 0, 'N'),
(137, 'Friday', 16, 40000, 35000, 25000, 10000, 0, 'N'),
(138, 'Friday', 17, 40000, 35000, 25000, 10000, 0, 'N'),
(139, 'Friday', 18, 40000, 35000, 25000, 10000, 0, 'N'),
(140, 'Friday', 19, 40000, 35000, 25000, 10000, 0, 'N'),
(141, 'Friday', 20, 40000, 35000, 25000, 10000, 0, 'N'),
(142, 'Friday', 21, 40000, 35000, 25000, 10000, 0, 'N'),
(143, 'Friday', 22, 40000, 35000, 25000, 10000, 0, 'N'),
(144, 'Friday', 23, 40000, 35000, 25000, 10000, 0, 'N'),
(145, 'Saturday', 0, 40000, 35000, 25000, 10000, 0, 'N'),
(146, 'Saturday', 1, 40000, 35000, 25000, 10000, 0, 'N'),
(147, 'Saturday', 2, 40000, 35000, 25000, 10000, 0, 'N'),
(148, 'Saturday', 3, 40000, 35000, 25000, 10000, 0, 'N'),
(149, 'Saturday', 4, 40000, 35000, 25000, 10000, 0, 'N'),
(150, 'Saturday', 5, 40000, 35000, 25000, 10000, 0, 'N'),
(151, 'Saturday', 6, 40000, 35000, 25000, 10000, 0, 'N'),
(152, 'Saturday', 7, 40000, 35000, 25000, 10000, 0, 'N'),
(153, 'Saturday', 8, 40000, 35000, 25000, 10000, 0, 'N'),
(154, 'Saturday', 9, 40000, 35000, 25000, 10000, 0, 'N'),
(155, 'Saturday', 10, 40000, 35000, 25000, 10000, 0, 'N'),
(156, 'Saturday', 11, 40000, 35000, 25000, 10000, 0, 'N'),
(157, 'Saturday', 12, 40000, 35000, 25000, 10000, 0, 'N'),
(158, 'Saturday', 13, 40000, 35000, 25000, 10000, 0, 'N'),
(159, 'Saturday', 14, 40000, 35000, 25000, 10000, 0, 'N'),
(160, 'Saturday', 15, 40000, 35000, 25000, 10000, 0, 'N'),
(161, 'Saturday', 16, 40000, 35000, 25000, 10000, 0, 'N'),
(162, 'Saturday', 17, 40000, 35000, 25000, 10000, 0, 'N'),
(163, 'Saturday', 18, 40000, 35000, 25000, 10000, 0, 'N'),
(164, 'Saturday', 19, 40000, 35000, 25000, 10000, 0, 'N'),
(165, 'Saturday', 20, 40000, 35000, 25000, 10000, 0, 'N'),
(166, 'Saturday', 21, 40000, 35000, 25000, 10000, 0, 'N'),
(167, 'Saturday', 22, 40000, 35000, 25000, 10000, 0, 'N'),
(168, 'Saturday', 23, 40000, 35000, 25000, 10000, 0, 'N');

-- --------------------------------------------------------

--
-- Table structure for table `ms_menu`
--

CREATE TABLE `ms_menu` (
  `menu_id` int(11) NOT NULL,
  `menu_code` varchar(100) NOT NULL,
  `menu_name` varchar(150) NOT NULL,
  `menu_active` enum('Y','N') NOT NULL DEFAULT 'Y',
  `ms_menu_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `ms_menu`
--

INSERT INTO `ms_menu` (`menu_id`, `menu_code`, `menu_name`, `menu_active`, `ms_menu_upload_status`) VALUES
(1, 'meja', 'Meja', 'Y', 'N'),
(2, 'pos', 'Pos', 'Y', 'N'),
(3, 'transaksi', 'Transaksi', 'Y', 'N'),
(4, 'master_pengguna', 'Master Pengguna', 'Y', 'N'),
(5, 'master_role', 'Master Role', 'Y', 'N'),
(6, 'master_promo', 'Master Promo', 'Y', 'N'),
(7, 'produk', 'Produk', 'Y', 'N'),
(8, 'pembelian', 'Pembelian', 'Y', 'N'),
(9, 'unit', 'Unit', 'Y', 'N'),
(10, 'kategori', 'Kategori', 'Y', 'N'),
(11, 'Laporan', 'Laporan', 'Y', 'N'),
(12, 'harga_meja', 'Harga Meja', 'Y', 'N'),
(13, 'setting_table', 'Setting Table', 'Y', 'N');

-- --------------------------------------------------------

--
-- Table structure for table `ms_payment`
--

CREATE TABLE `ms_payment` (
  `payment_id` int(11) NOT NULL,
  `payment_name` varchar(250) NOT NULL,
  `payment_active` enum('Y','N') NOT NULL DEFAULT 'Y'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ms_payment`
--

INSERT INTO `ms_payment` (`payment_id`, `payment_name`, `payment_active`) VALUES
(1, 'CASH', 'Y'),
(2, 'Qris', 'Y'),
(3, 'Transafer', 'Y'),
(5, 'Potong Saldo', 'Y');

-- --------------------------------------------------------

--
-- Table structure for table `ms_product`
--

CREATE TABLE `ms_product` (
  `product_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `product_code` varchar(250) NOT NULL,
  `product_name` varchar(250) NOT NULL,
  `product_cogs` int(11) NOT NULL,
  `product_price` int(11) NOT NULL,
  `product_image` varchar(250) NOT NULL,
  `product_stock` int(11) NOT NULL,
  `reduce_stock` enum('Y','N') NOT NULL DEFAULT 'Y',
  `is_active` enum('Y','N') NOT NULL,
  `ms_product_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ms_promo`
--

CREATE TABLE `ms_promo` (
  `ms_promo_id` int(11) NOT NULL,
  `ms_promo_name` varchar(250) NOT NULL,
  `ms_promo_tipe` enum('Diskon','Fix') NOT NULL,
  `ms_promo_value` int(11) NOT NULL,
  `hour` int(11) DEFAULT NULL,
  `valid_days` varchar(20) DEFAULT NULL,
  `valid_time_start` tinyint(4) DEFAULT NULL,
  `valid_time_end` tinyint(4) DEFAULT NULL,
  `ms_promo_active` enum('Y','N') NOT NULL DEFAULT 'Y',
  `ms_promo_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ms_role`
--

CREATE TABLE `ms_role` (
  `role_id` int(11) NOT NULL,
  `role_name` varchar(100) NOT NULL,
  `role_active` enum('Y','N') NOT NULL DEFAULT 'Y',
  `ms_role_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `ms_role`
--

INSERT INTO `ms_role` (`role_id`, `role_name`, `role_active`, `ms_role_upload_status`) VALUES
(1, 'Owner', 'Y', 'N');

-- --------------------------------------------------------

--
-- Table structure for table `ms_saldo`
--

CREATE TABLE `ms_saldo` (
  `ms_saldo_id` int(11) NOT NULL,
  `ms_saldo_nominal` int(11) NOT NULL,
  `ms_saldo_price` int(11) NOT NULL,
  `ms_saldo_discount` int(11) NOT NULL DEFAULT 0,
  `ms_saldo_active` enum('Y','N') NOT NULL DEFAULT 'Y',
  `ms_saldo_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ms_user`
--

CREATE TABLE `ms_user` (
  `user_id` int(11) NOT NULL,
  `username` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `userrole` int(11) NOT NULL,
  `is_active` enum('Y','N') DEFAULT 'Y',
  `created_at` datetime NOT NULL,
  `ms_user_upload_status` enum('Y','N') NOT NULL DEFAULT 'N',
  `user_branch` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `ms_user`
--

INSERT INTO `ms_user` (`user_id`, `username`, `password`, `userrole`, `is_active`, `created_at`, `ms_user_upload_status`, `user_branch`) VALUES
(1, 'owner', '827ccb0eea8a706c4c34a16891f84e7b', 1, 'Y', '2026-08-28 10:56:35', 'N', 1);

-- --------------------------------------------------------

--
-- Table structure for table `online_report_sync_log`
--

CREATE TABLE `online_report_sync_log` (
  `id` int(11) NOT NULL,
  `table_name` varchar(64) NOT NULL,
  `action` enum('insert','update','delete') NOT NULL,
  `record_id` varchar(64) NOT NULL,
  `http_code` int(11) DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `response` text DEFAULT NULL,
  `error` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `online_report_sync_queue`
--

CREATE TABLE `online_report_sync_queue` (
  `id` int(11) NOT NULL,
  `table_name` varchar(64) NOT NULL,
  `action` enum('insert','update','delete') NOT NULL,
  `record_id` varchar(64) NOT NULL,
  `payload` longtext DEFAULT NULL,
  `status` enum('pending','resolved') NOT NULL DEFAULT 'pending',
  `attempts` int(11) NOT NULL DEFAULT 1,
  `last_error` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pin_setting`
--

CREATE TABLE `pin_setting` (
  `pin_setting_id` int(11) NOT NULL,
  `pin_code` varchar(255) DEFAULT NULL,
  `pin_active` enum('Y','N') NOT NULL DEFAULT 'N',
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pin_setting`
--

INSERT INTO `pin_setting` (`pin_setting_id`, `pin_code`, `pin_active`, `updated_at`) VALUES
(1, NULL, 'N', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `purchase`
--

CREATE TABLE `purchase` (
  `purchase_id` int(11) NOT NULL,
  `purchase_inv` varchar(100) NOT NULL,
  `purchase_date` date NOT NULL,
  `purchase_supplier` varchar(250) DEFAULT NULL,
  `purchase_supplier_invoice` varchar(100) DEFAULT NULL,
  `purchase_sub_total` int(11) NOT NULL DEFAULT 0,
  `purchase_discount` int(11) NOT NULL DEFAULT 0,
  `purchase_total` int(11) NOT NULL DEFAULT 0,
  `purchase_status` enum('Done','Cancel') NOT NULL DEFAULT 'Done',
  `created_by` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `cancelled_by` varchar(100) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_detail`
--

CREATE TABLE `purchase_detail` (
  `purchase_detail_id` int(11) NOT NULL,
  `purchase_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(250) NOT NULL,
  `price` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `sub_total` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `role_access`
--

CREATE TABLE `role_access` (
  `role_access_id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `can_view` enum('Y','N') NOT NULL DEFAULT 'N',
  `can_add` enum('Y','N') NOT NULL DEFAULT 'N',
  `can_edit` enum('Y','N') NOT NULL DEFAULT 'N',
  `can_delete` enum('Y','N') NOT NULL DEFAULT 'N',
  `role_access_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `role_access`
--

INSERT INTO `role_access` (`role_access_id`, `role_id`, `menu_id`, `can_view`, `can_add`, `can_edit`, `can_delete`, `role_access_upload_status`) VALUES
(1, 1, 12, 'Y', 'Y', 'Y', 'Y', 'N'),
(2, 1, 10, 'Y', 'Y', 'Y', 'Y', 'N'),
(3, 1, 11, 'Y', 'Y', 'Y', 'Y', 'N'),
(4, 1, 4, 'Y', 'Y', 'Y', 'Y', 'N'),
(5, 1, 6, 'Y', 'Y', 'Y', 'Y', 'N'),
(6, 1, 5, 'Y', 'Y', 'Y', 'Y', 'N'),
(7, 1, 1, 'Y', 'Y', 'Y', 'Y', 'N'),
(8, 1, 8, 'Y', 'Y', 'Y', 'Y', 'N'),
(9, 1, 2, 'Y', 'Y', 'Y', 'Y', 'N'),
(10, 1, 7, 'Y', 'Y', 'Y', 'Y', 'N'),
(11, 1, 13, 'Y', 'Y', 'Y', 'Y', 'N'),
(12, 1, 3, 'Y', 'Y', 'Y', 'Y', 'N'),
(13, 1, 9, 'Y', 'Y', 'Y', 'Y', 'N');

-- --------------------------------------------------------

--
-- Table structure for table `stock_opname`
--

CREATE TABLE `stock_opname` (
  `stock_opname_id` int(11) NOT NULL,
  `stock_opname_inv` varchar(100) NOT NULL,
  `stock_opname_date` date NOT NULL,
  `note` varchar(250) DEFAULT NULL,
  `created_by` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_opname_detail`
--

CREATE TABLE `stock_opname_detail` (
  `stock_opname_detail_id` int(11) NOT NULL,
  `stock_opname_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(250) NOT NULL,
  `system_stock` int(11) NOT NULL,
  `physical_stock` int(11) NOT NULL,
  `difference` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `table_active`
--

CREATE TABLE `table_active` (
  `table_id` int(11) NOT NULL,
  `relay_number` int(11) NOT NULL,
  `table_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `table_customer_id` int(11) DEFAULT NULL,
  `table_promo_id` int(11) DEFAULT NULL,
  `table_mode` enum('Reguler','Timer') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `table_start_time` datetime DEFAULT NULL,
  `table_end_time` datetime DEFAULT NULL,
  `table_duration` time DEFAULT NULL,
  `table_bill` int(11) NOT NULL DEFAULT 0,
  `table_category` int(11) NOT NULL,
  `table_active` bit(1) NOT NULL DEFAULT b'0',
  `is_active` bit(1) NOT NULL DEFAULT b'1',
  `table_active_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `table_active`
--

INSERT INTO `table_active` (`table_id`, `relay_number`, `table_number`, `table_customer_id`, `table_promo_id`, `table_mode`, `table_start_time`, `table_end_time`, `table_duration`, `table_bill`, `table_category`, `table_active`, `is_active`, `table_active_upload_status`) VALUES
(1, 1, '01', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(2, 2, '02', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(3, 3, '03', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(4, 4, '04', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(5, 5, '05', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(6, 6, '06', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(7, 7, '07', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(8, 8, '08', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(9, 9, '09', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(10, 10, '10', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(11, 11, '11', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(12, 12, '12', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(13, 13, '13', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(14, 14, '14', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(15, 15, '15', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(16, 16, '16', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(17, 17, '17', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(18, 18, '18', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(19, 19, '19', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(20, 20, '20', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(21, 21, '21', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(22, 22, '22', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(23, 23, '23', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(24, 24, '24', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(25, 25, '25', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(26, 26, '26', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(27, 27, '27', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(28, 28, '28', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(29, 29, '29', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N'),
(30, 30, '30', NULL, 0, NULL, NULL, NULL, NULL, 0, 1, b'0', b'1', 'N');

-- --------------------------------------------------------

--
-- Table structure for table `transaction`
--

CREATE TABLE `transaction` (
  `transaction_id` int(11) NOT NULL,
  `transaction_inv` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `transaction_date` date NOT NULL,
  `transaction_mode` enum('Reguler','Timer') DEFAULT NULL,
  `transaction_customer_id` int(11) DEFAULT NULL,
  `transaction_payment_id` int(11) NOT NULL DEFAULT 1,
  `transaction_payment_edited_by` varchar(100) DEFAULT NULL,
  `transaction_payment_edited_at` datetime DEFAULT NULL,
  `transaction_promo_id` int(11) NOT NULL,
  `transaction_start_time` time NOT NULL,
  `transaction_end_time` time DEFAULT NULL,
  `transaction_duration` time DEFAULT NULL,
  `start_at` datetime DEFAULT NULL,
  `transaction_sub_total` int(11) NOT NULL,
  `transaction_discount` int(11) NOT NULL,
  `transaction_tax` int(11) NOT NULL,
  `transaction_total_bill` int(11) NOT NULL,
  `transaction_table` int(11) NOT NULL,
  `transaction_status` enum('Done','Pending','Cancel') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Pending',
  `transaction_type` enum('Normal','Used Save Time') NOT NULL DEFAULT 'Normal',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `paid_by` int(11) NOT NULL,
  `transaction_upload_status` enum('Y','N') NOT NULL DEFAULT 'N',
  `branch` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transaction_cafe`
--

CREATE TABLE `transaction_cafe` (
  `transaction_cafe_id` int(11) NOT NULL,
  `transaction_cafe_inv` varchar(100) NOT NULL,
  `transaction_cafe_date` date NOT NULL,
  `transaction_cafe_table` int(11) DEFAULT NULL,
  `transaction_cafe_customer_id` int(11) DEFAULT NULL,
  `transaction_cafe_customer_name` varchar(100) DEFAULT NULL,
  `transaction_cafe_payment_id` int(11) NOT NULL DEFAULT 0,
  `transaction_cafe_payment_edited_by` varchar(100) DEFAULT NULL,
  `transaction_cafe_payment_edited_at` datetime DEFAULT NULL,
  `transaction_cafe_promo_id` int(11) NOT NULL DEFAULT 0,
  `transaction_cafe_sub_total` int(11) NOT NULL DEFAULT 0,
  `transaction_cafe_discount` int(11) NOT NULL DEFAULT 0,
  `transaction_cafe_tax` int(11) NOT NULL DEFAULT 0,
  `transaction_cafe_total_bill` int(11) NOT NULL DEFAULT 0,
  `transaction_cafe_status` enum('Done','Pending','Cancel') NOT NULL DEFAULT 'Pending',
  `transaction_cafe_cancelled_by` varchar(100) DEFAULT NULL,
  `transaction_cafe_cancelled_at` datetime DEFAULT NULL,
  `created_by` varchar(100) NOT NULL,
  `paid_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `transaction_cafe_upload_status` enum('Y','N') NOT NULL DEFAULT 'N',
  `branch` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transaction_cafe_detail`
--

CREATE TABLE `transaction_cafe_detail` (
  `transaction_cafe_detail_id` int(11) NOT NULL,
  `transaction_cafe_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(250) NOT NULL,
  `product_price` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `sub_total` int(11) NOT NULL,
  `note` varchar(250) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transaction_cafe_detail_addon`
--

CREATE TABLE `transaction_cafe_detail_addon` (
  `transaction_cafe_detail_addon_id` int(11) NOT NULL,
  `transaction_cafe_detail_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(250) NOT NULL,
  `product_price` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `sub_total` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_saldo`
--

CREATE TABLE `transaksi_saldo` (
  `transaksi_saldo_id` int(11) NOT NULL,
  `transaksi_saldo_inv` varchar(100) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `transaksi_saldo_amount` int(11) NOT NULL,
  `transaksi_saldo_nominal` int(11) NOT NULL DEFAULT 0,
  `transaction_saldo_pay` int(11) NOT NULL DEFAULT 0,
  `transaction_discount_pay` int(11) NOT NULL DEFAULT 0,
  `transaksi_saldo_payment_id` int(11) NOT NULL,
  `transaksi_saldo_status` enum('Done','Pending','Cancel') NOT NULL DEFAULT 'Done',
  `created_by` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `paid_by` int(11) NOT NULL,
  `transaksi_saldo_upload_status` enum('Y','N') NOT NULL DEFAULT 'N',
  `branch` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `unit`
--

CREATE TABLE `unit` (
  `unit_id` int(11) NOT NULL,
  `unit_name` varchar(250) NOT NULL,
  `is_active` enum('Y','N') NOT NULL,
  `unit_upload_status` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `unit`
--

INSERT INTO `unit` (`unit_id`, `unit_name`, `is_active`, `unit_upload_status`) VALUES
(1, 'Pcs', 'Y', 'N');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `absensi`
--
ALTER TABLE `absensi`
  ADD PRIMARY KEY (`absensi_id`),
  ADD KEY `idx_absensi_user_id` (`user_id`);

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `category_meja`
--
ALTER TABLE `category_meja`
  ADD PRIMARY KEY (`category_meja_id`);

--
-- Indexes for table `history_hit_api_logs`
--
ALTER TABLE `history_hit_api_logs`
  ADD PRIMARY KEY (`history_hit_api_logs_id`),
  ADD KEY `idx_module_action` (`module`,`action`),
  ADD KEY `idx_ref` (`ref_table`,`ref_id`);

--
-- Indexes for table `history_query`
--
ALTER TABLE `history_query`
  ADD PRIMARY KEY (`history_query_id`),
  ADD KEY `idx_table_status` (`table_name`,`status`);

--
-- Indexes for table `keep_transaction`
--
ALTER TABLE `keep_transaction`
  ADD PRIMARY KEY (`keep_transaction_id`);

--
-- Indexes for table `keep_transaction_detail`
--
ALTER TABLE `keep_transaction_detail`
  ADD PRIMARY KEY (`keep_transaction_detail_id`),
  ADD KEY `keep_transaction_id` (`keep_transaction_id`);

--
-- Indexes for table `keep_transaction_detail_addon`
--
ALTER TABLE `keep_transaction_detail_addon`
  ADD PRIMARY KEY (`keep_transaction_detail_addon_id`),
  ADD KEY `keep_transaction_detail_id` (`keep_transaction_detail_id`);

--
-- Indexes for table `minute_setting`
--
ALTER TABLE `minute_setting`
  ADD PRIMARY KEY (`minute_setting_id`);

--
-- Indexes for table `movement_stock`
--
ALTER TABLE `movement_stock`
  ADD PRIMARY KEY (`movement_stock_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `ms_customer`
--
ALTER TABLE `ms_customer`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `customer_id_number` (`customer_id_number`);

--
-- Indexes for table `ms_master_price`
--
ALTER TABLE `ms_master_price`
  ADD PRIMARY KEY (`master_price_id`);

--
-- Indexes for table `ms_menu`
--
ALTER TABLE `ms_menu`
  ADD PRIMARY KEY (`menu_id`),
  ADD UNIQUE KEY `uq_menu_code` (`menu_code`);

--
-- Indexes for table `ms_payment`
--
ALTER TABLE `ms_payment`
  ADD PRIMARY KEY (`payment_id`);

--
-- Indexes for table `ms_product`
--
ALTER TABLE `ms_product`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `ms_promo`
--
ALTER TABLE `ms_promo`
  ADD PRIMARY KEY (`ms_promo_id`);

--
-- Indexes for table `ms_role`
--
ALTER TABLE `ms_role`
  ADD PRIMARY KEY (`role_id`);

--
-- Indexes for table `ms_saldo`
--
ALTER TABLE `ms_saldo`
  ADD PRIMARY KEY (`ms_saldo_id`);

--
-- Indexes for table `ms_user`
--
ALTER TABLE `ms_user`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `online_report_sync_log`
--
ALTER TABLE `online_report_sync_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `table_name` (`table_name`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `online_report_sync_queue`
--
ALTER TABLE `online_report_sync_queue`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status` (`status`),
  ADD KEY `table_name` (`table_name`);

--
-- Indexes for table `pin_setting`
--
ALTER TABLE `pin_setting`
  ADD PRIMARY KEY (`pin_setting_id`);

--
-- Indexes for table `purchase`
--
ALTER TABLE `purchase`
  ADD PRIMARY KEY (`purchase_id`);

--
-- Indexes for table `purchase_detail`
--
ALTER TABLE `purchase_detail`
  ADD PRIMARY KEY (`purchase_detail_id`),
  ADD KEY `purchase_id` (`purchase_id`);

--
-- Indexes for table `role_access`
--
ALTER TABLE `role_access`
  ADD PRIMARY KEY (`role_access_id`),
  ADD UNIQUE KEY `uq_role_access_role_menu` (`role_id`,`menu_id`),
  ADD KEY `idx_role_access_menu_id` (`menu_id`);

--
-- Indexes for table `stock_opname`
--
ALTER TABLE `stock_opname`
  ADD PRIMARY KEY (`stock_opname_id`);

--
-- Indexes for table `stock_opname_detail`
--
ALTER TABLE `stock_opname_detail`
  ADD PRIMARY KEY (`stock_opname_detail_id`),
  ADD KEY `stock_opname_id` (`stock_opname_id`);

--
-- Indexes for table `table_active`
--
ALTER TABLE `table_active`
  ADD PRIMARY KEY (`table_id`);

--
-- Indexes for table `transaction`
--
ALTER TABLE `transaction`
  ADD PRIMARY KEY (`transaction_id`);

--
-- Indexes for table `transaction_cafe`
--
ALTER TABLE `transaction_cafe`
  ADD PRIMARY KEY (`transaction_cafe_id`);

--
-- Indexes for table `transaction_cafe_detail`
--
ALTER TABLE `transaction_cafe_detail`
  ADD PRIMARY KEY (`transaction_cafe_detail_id`),
  ADD KEY `transaction_cafe_id` (`transaction_cafe_id`);

--
-- Indexes for table `transaction_cafe_detail_addon`
--
ALTER TABLE `transaction_cafe_detail_addon`
  ADD PRIMARY KEY (`transaction_cafe_detail_addon_id`),
  ADD KEY `transaction_cafe_detail_id` (`transaction_cafe_detail_id`);

--
-- Indexes for table `transaksi_saldo`
--
ALTER TABLE `transaksi_saldo`
  ADD PRIMARY KEY (`transaksi_saldo_id`),
  ADD KEY `idx_transaksi_saldo_customer_id` (`customer_id`),
  ADD KEY `idx_transaksi_saldo_payment_id` (`transaksi_saldo_payment_id`);

--
-- Indexes for table `unit`
--
ALTER TABLE `unit`
  ADD PRIMARY KEY (`unit_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `absensi`
--
ALTER TABLE `absensi`
  MODIFY `absensi_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `category`
--
ALTER TABLE `category`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `category_meja`
--
ALTER TABLE `category_meja`
  MODIFY `category_meja_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `history_hit_api_logs`
--
ALTER TABLE `history_hit_api_logs`
  MODIFY `history_hit_api_logs_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `history_query`
--
ALTER TABLE `history_query`
  MODIFY `history_query_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `keep_transaction`
--
ALTER TABLE `keep_transaction`
  MODIFY `keep_transaction_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `keep_transaction_detail`
--
ALTER TABLE `keep_transaction_detail`
  MODIFY `keep_transaction_detail_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `keep_transaction_detail_addon`
--
ALTER TABLE `keep_transaction_detail_addon`
  MODIFY `keep_transaction_detail_addon_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `minute_setting`
--
ALTER TABLE `minute_setting`
  MODIFY `minute_setting_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `movement_stock`
--
ALTER TABLE `movement_stock`
  MODIFY `movement_stock_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ms_customer`
--
ALTER TABLE `ms_customer`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ms_master_price`
--
ALTER TABLE `ms_master_price`
  MODIFY `master_price_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=169;

--
-- AUTO_INCREMENT for table `ms_menu`
--
ALTER TABLE `ms_menu`
  MODIFY `menu_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `ms_payment`
--
ALTER TABLE `ms_payment`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `ms_product`
--
ALTER TABLE `ms_product`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ms_promo`
--
ALTER TABLE `ms_promo`
  MODIFY `ms_promo_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ms_role`
--
ALTER TABLE `ms_role`
  MODIFY `role_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ms_saldo`
--
ALTER TABLE `ms_saldo`
  MODIFY `ms_saldo_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ms_user`
--
ALTER TABLE `ms_user`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `online_report_sync_log`
--
ALTER TABLE `online_report_sync_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `online_report_sync_queue`
--
ALTER TABLE `online_report_sync_queue`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pin_setting`
--
ALTER TABLE `pin_setting`
  MODIFY `pin_setting_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `purchase`
--
ALTER TABLE `purchase`
  MODIFY `purchase_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchase_detail`
--
ALTER TABLE `purchase_detail`
  MODIFY `purchase_detail_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `role_access`
--
ALTER TABLE `role_access`
  MODIFY `role_access_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `stock_opname`
--
ALTER TABLE `stock_opname`
  MODIFY `stock_opname_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_opname_detail`
--
ALTER TABLE `stock_opname_detail`
  MODIFY `stock_opname_detail_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `table_active`
--
ALTER TABLE `table_active`
  MODIFY `table_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `transaction`
--
ALTER TABLE `transaction`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transaction_cafe`
--
ALTER TABLE `transaction_cafe`
  MODIFY `transaction_cafe_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transaction_cafe_detail`
--
ALTER TABLE `transaction_cafe_detail`
  MODIFY `transaction_cafe_detail_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transaction_cafe_detail_addon`
--
ALTER TABLE `transaction_cafe_detail_addon`
  MODIFY `transaction_cafe_detail_addon_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transaksi_saldo`
--
ALTER TABLE `transaksi_saldo`
  MODIFY `transaksi_saldo_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `unit`
--
ALTER TABLE `unit`
  MODIFY `unit_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
