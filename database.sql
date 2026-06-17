-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 17, 2026 at 05:10 PM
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
-- Database: `smart_inventory`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `activity_log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `outlet_id` int(11) DEFAULT NULL,
  `action_type` varchar(100) NOT NULL,
  `reference_type` varchar(100) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`activity_log_id`, `user_id`, `outlet_id`, `action_type`, `reference_type`, `reference_id`, `description`, `ip_address`, `created_at`) VALUES
(1, 6, NULL, 'Discount Created', 'discount', 1, 'Discount Created: combo offer', NULL, '2026-06-16 17:28:42'),
(2, 6, NULL, 'Discount Deleted', 'discount', 1, 'Deleted discount #1', NULL, '2026-06-16 17:28:47'),
(3, 6, NULL, 'Discount Created', 'discount', 2, 'Discount Created: low selling', NULL, '2026-06-16 17:44:54'),
(4, 9, 6, 'Invoice Created', 'invoice', 1, 'Cashier generated invoice INV-20260617-004813-852', '::1', '2026-06-16 18:48:13'),
(5, 9, 6, 'Invoice Created', 'invoice', 2, 'Cashier generated invoice INV-20260617-025453-840', '::1', '2026-06-16 20:54:53'),
(6, 6, NULL, 'Discount Created', 'discount', 3, 'Discount Created: input', NULL, '2026-06-16 21:41:58'),
(7, 9, 6, 'Invoice Created', 'invoice', 3, 'Cashier generated invoice INV-20260617-105920-230', '::1', '2026-06-17 04:59:20'),
(8, 6, NULL, 'Discount Created', 'discount', 4, 'Discount Created: new product', NULL, '2026-06-17 08:18:49'),
(9, 6, NULL, 'Discount Created', 'discount', 5, 'Discount Created: low', NULL, '2026-06-17 08:26:50'),
(10, 14, 7, 'Invoice Created', 'invoice', 4, 'Cashier generated invoice INV-20260617-143035-796', '::1', '2026-06-17 08:30:36'),
(11, 14, 7, 'Invoice Created', 'invoice', 5, 'Cashier generated invoice INV-20260617-143111-489', '::1', '2026-06-17 08:31:11'),
(12, 14, 7, 'Invoice Created', 'invoice', 6, 'Cashier generated invoice INV-20260617-143137-617', '::1', '2026-06-17 08:31:37'),
(13, 14, 7, 'Invoice Created', 'invoice', 7, 'Cashier generated invoice INV-20260617-160255-296', '::1', '2026-06-17 10:02:56');

-- --------------------------------------------------------

--
-- Table structure for table `admin_notifications`
--

CREATE TABLE `admin_notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `notification_type` varchar(100) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `reference_type` varchar(100) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `redirect_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_notifications`
--

INSERT INTO `admin_notifications` (`notification_id`, `user_id`, `notification_type`, `title`, `message`, `reference_type`, `reference_id`, `redirect_url`, `is_read`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Transfer Request', 'New Transfer Request', 'Receiver branch requested product transfer from source branch.', 'branch_transfer', 1, '/SmartInventory/pages/admin/stock/transfers.php', 1, '2026-06-12 06:34:46', '2026-06-12 06:35:12'),
(2, NULL, 'Dispatch Confirmed', 'Dispatch Confirmed', 'Sender branch confirmed dispatch for TR-9F1C98C5.', 'branch_transfer', 1, '/SmartInventory/pages/admin/stock/transfers.php', 1, '2026-06-12 07:02:47', '2026-06-13 20:47:26'),
(3, NULL, 'Transfer Completed', 'Transfer Completed', 'Receiver branch confirmed receiving product TR-9F1C98C5.', 'branch_transfer', 1, '/SmartInventory/pages/admin/stock/transfer-history.php', 1, '2026-06-12 07:24:31', '2026-06-13 20:47:19'),
(4, NULL, 'Reorder Request', 'New Reorder Request', 'Manager submitted a reorder request from Dhanmondi Branch.', 'reorder_request', 2, '/SmartInventory/pages/admin/reorder/reorder-management.php', 1, '2026-06-16 12:50:28', '2026-06-16 19:35:09'),
(5, NULL, 'Reorder Request', 'New Reorder Request', 'Manager submitted a reorder request from Dhanmondi Branch.', 'reorder_request', 3, '/SmartInventory/pages/admin/reorder/reorder-management.php', 1, '2026-06-16 12:57:29', '2026-06-16 19:35:11'),
(6, NULL, 'Reorder Request', 'New Reorder Request', 'Manager submitted a reorder request from UIU Branch.', 'reorder_request', 4, '/SmartInventory/pages/admin/reorder/reorder-management.php', 1, '2026-06-16 13:42:46', '2026-06-16 13:43:03'),
(9, NULL, 'Transfer Completed', 'Stock Transfer Completed', 'Transfer TR-C55FAF0B completed. 40 kg of atta moved from Mirpur Branch to Banashree Branch.', 'branch_transfer', 2, '/SmartInventory/pages/admin/stock/transfer-history.php?highlight_transfer_id=2', 0, '2026-06-17 08:06:07', '2026-06-17 08:06:07'),
(10, NULL, 'Reorder Request', 'New Reorder Request', 'Manager submitted a reorder request from Banashree Branch.', 'reorder_request', 5, '/SmartInventory/pages/admin/reorder/reorder-management.php', 0, '2026-06-17 08:34:39', '2026-06-17 08:34:39'),
(13, NULL, 'Transfer Completed', 'Stock Transfer Completed', 'Transfer TR-2D749CFE completed. 12 kg of washing powder moved from Mirpur Branch to Banashree Branch.', 'branch_transfer', 3, '/SmartInventory/pages/admin/stock/transfer-history.php?highlight_transfer_id=3', 1, '2026-06-17 08:44:33', '2026-06-17 09:51:05'),
(14, NULL, 'Transfer Request', 'New Transfer Request', 'Receiver branch (Banashree Branch) requested 23 unit(s) of atta from Mirpur Branch.', 'branch_transfer', 4, '/SmartInventory/pages/admin/stock/transfers.php?highlight_transfer_id=4', 1, '2026-06-17 09:58:11', '2026-06-17 09:58:27');

-- --------------------------------------------------------

--
-- Table structure for table `branch_expenses`
--

CREATE TABLE `branch_expenses` (
  `expense_id` int(11) NOT NULL,
  `outlet_id` int(11) NOT NULL,
  `expense_type` enum('Salary','Rent','Utility','Transport','Maintenance','Other') NOT NULL DEFAULT 'Other',
  `expense_title` varchar(150) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `expense_date` date NOT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `branch_expenses`
--

INSERT INTO `branch_expenses` (`expense_id`, `outlet_id`, `expense_type`, `expense_title`, `amount`, `expense_date`, `recorded_by`, `notes`, `created_at`, `updated_at`) VALUES
(1, 6, 'Rent', 'june rent', 20000.00, '2026-06-17', NULL, NULL, '2026-06-16 19:26:31', '2026-06-16 19:26:31'),
(2, 6, 'Utility', 'june utility', 15000.00, '2026-06-17', NULL, NULL, '2026-06-16 19:26:54', '2026-06-16 19:26:54'),
(3, 6, 'Transport', 'transport', 5000.00, '2026-06-17', NULL, NULL, '2026-06-16 19:27:16', '2026-06-16 19:27:16'),
(4, 4, 'Rent', 'rent', 21000.00, '2026-06-17', NULL, NULL, '2026-06-16 19:28:29', '2026-06-16 19:28:29');

-- --------------------------------------------------------

--
-- Table structure for table `cashier_notifications`
--

CREATE TABLE `cashier_notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `notification_type` varchar(100) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `reference_type` varchar(100) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `redirect_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL,
  `customer_code` varchar(50) DEFAULT NULL,
  `full_name` varchar(150) NOT NULL,
  `phone_number` varchar(30) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_memberships`
--

CREATE TABLE `customer_memberships` (
  `membership_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `membership_level` enum('Regular','Silver','Gold','Platinum') NOT NULL DEFAULT 'Regular',
  `points_balance` int(11) NOT NULL DEFAULT 0,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `total_visits` int(11) NOT NULL DEFAULT 0,
  `total_spent` decimal(12,2) NOT NULL DEFAULT 0.00,
  `last_purchase_at` datetime DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `discounts`
--

CREATE TABLE `discounts` (
  `discount_id` int(11) NOT NULL,
  `discount_name` varchar(150) NOT NULL,
  `discount_type` enum('Low Selling','Aged','Soon Expiry','Seasonal','Combo','Manual') NOT NULL DEFAULT 'Manual',
  `discount_value_type` enum('Percent','Fixed','BOGO','Bundle') NOT NULL DEFAULT 'Percent',
  `discount_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `min_quantity` decimal(10,2) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('Draft','Scheduled','Active','Inactive','Expired') NOT NULL DEFAULT 'Draft',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `discounts`
--

INSERT INTO `discounts` (`discount_id`, `discount_name`, `discount_type`, `discount_value_type`, `discount_value`, `min_quantity`, `start_date`, `end_date`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(2, 'low selling', 'Low Selling', 'Percent', 12.00, NULL, '2026-06-18', '2026-06-26', 'Active', 6, '2026-06-16 17:44:54', '2026-06-16 17:44:54'),
(3, 'input', 'Low Selling', 'Percent', 12.00, NULL, '2026-06-17', '2026-06-30', 'Active', 6, '2026-06-16 21:41:58', '2026-06-16 21:41:58'),
(4, 'new product', 'Manual', 'Percent', 10.00, NULL, '2026-06-17', '2026-06-20', 'Active', 6, '2026-06-17 08:18:49', '2026-06-17 08:18:49'),
(5, 'low', 'Low Selling', 'Percent', 15.00, NULL, '2026-06-16', '2026-06-26', 'Draft', 6, '2026-06-17 08:26:50', '2026-06-17 08:26:50');

-- --------------------------------------------------------

--
-- Table structure for table `discount_batches`
--

CREATE TABLE `discount_batches` (
  `discount_batch_id` int(11) NOT NULL,
  `discount_id` int(11) NOT NULL,
  `batch_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `discount_categories`
--

CREATE TABLE `discount_categories` (
  `discount_category_id` int(11) NOT NULL,
  `discount_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `discount_combo_groups`
--

CREATE TABLE `discount_combo_groups` (
  `combo_group_id` int(11) NOT NULL,
  `discount_id` int(11) NOT NULL,
  `combo_name` varchar(150) NOT NULL,
  `combo_mode` enum('Same Product','Different Products') NOT NULL DEFAULT 'Different Products',
  `combo_rule_type` enum('All Required','Any Selected') NOT NULL DEFAULT 'All Required',
  `min_total_quantity` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `discount_combo_items`
--

CREATE TABLE `discount_combo_items` (
  `combo_item_id` int(11) NOT NULL,
  `combo_group_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `required_quantity` decimal(10,2) NOT NULL DEFAULT 1.00,
  `reward_type` enum('Required','Free Item','Discounted Item') NOT NULL DEFAULT 'Required',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `discount_outlets`
--

CREATE TABLE `discount_outlets` (
  `discount_outlet_id` int(11) NOT NULL,
  `discount_id` int(11) NOT NULL,
  `outlet_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `discount_outlets`
--

INSERT INTO `discount_outlets` (`discount_outlet_id`, `discount_id`, `outlet_id`, `created_at`) VALUES
(1, 4, 7, '2026-06-17 08:18:49');

-- --------------------------------------------------------

--
-- Table structure for table `discount_products`
--

CREATE TABLE `discount_products` (
  `discount_product_id` int(11) NOT NULL,
  `discount_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `discount_products`
--

INSERT INTO `discount_products` (`discount_product_id`, `discount_id`, `product_id`, `created_at`) VALUES
(2, 2, 4, '2026-06-16 17:44:54'),
(3, 3, 3, '2026-06-16 21:41:58'),
(4, 3, 2, '2026-06-16 21:41:58'),
(5, 4, 8, '2026-06-17 08:18:49'),
(6, 5, 8, '2026-06-17 08:26:50');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `employee_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `designation` varchar(100) NOT NULL,
  `emp_code` varchar(20) NOT NULL,
  `assigned_branch` varchar(100) NOT NULL,
  `has_login_access` tinyint(1) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `salary` decimal(10,2) NOT NULL,
  `address` text DEFAULT NULL,
  `joining_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`employee_id`, `user_id`, `full_name`, `phone_number`, `email`, `designation`, `emp_code`, `assigned_branch`, `has_login_access`, `status`, `salary`, `address`, `joining_date`, `created_at`, `updated_at`) VALUES
(1, 4, 'munna', '01300453738', 'munna@gmail.com', 'Manager', 'MAN001', 'nan-003', 1, 'active', 12999.00, 'bhola,bangladesh', '2026-05-11', '2026-05-11 17:33:03', '2026-05-11 17:33:03'),
(2, 5, 'zubayer', '01300454042', 'zubayer@gmail.com', 'Cashier', 'CAS002', 'shah-004', 1, 'active', 20000.00, 'shahzadpur,sirajganj', '2026-05-11', '2026-05-11 20:34:39', '2026-05-11 20:34:39'),
(3, 7, 'Rakib Hasan', '01723456789', 'rakib.hasan@smartinventory.com', 'Manager', 'MAN003', 'dha-006', 1, 'active', 25000.00, 'House 18, Road 5, Dhanmondi, Dhaka', '2026-06-11', '2026-06-11 12:40:10', '2026-06-11 12:40:10'),
(5, 9, 'Md. Ariful Islam', '+8801792638451', 'arif@gmail.com', 'Cashier', 'CAS005', 'dha-006', 1, 'active', 34232.00, 'House 14, Road 3, Mohammadia Housing Society, Mohammadpur, Dhaka', '2026-06-12', '2026-06-12 04:37:54', '2026-06-12 04:37:54'),
(6, 10, 'Saif Hasan', '+8801725458930', 'saif@gmail.com', 'Manager', 'MAN006', 'uiu-001', 1, 'active', 43000.00, 'House 12, Road 3, near Abdullahpur Bus Stand, main road side drain.', '2026-06-12', '2026-06-12 07:01:01', '2026-06-12 07:01:01'),
(7, 11, 'Tanvir ahmed', '01345454545', 'tanvir@gmail.com', 'Manager', 'MAN007', 'ban-008', 1, 'active', 24000.00, 'house 18,road 10,section 10,mirpur,dhaka', '2026-06-17', '2026-06-17 06:33:19', '2026-06-17 06:33:19'),
(8, 12, 'nusfa jahan', '01888888888', 'nusfa@gmail.com', 'Manager', 'MAN008', 'mir-007', 1, 'active', 25000.00, 'house 35, road 6, block c, banashree , rampura', '2026-06-17', '2026-06-17 06:35:16', '2026-06-17 06:35:16'),
(9, 13, 'Rahat Hossain', '01712345606', 'rahat@gmail.com', 'Cashier', 'CAS009', 'ban-008', 1, 'active', 12000.00, 'house 20,road 5,section 11, mirpur', '2026-06-17', '2026-06-17 06:38:21', '2026-06-17 06:38:21'),
(10, 14, 'Farjana Akter', '01714556781', 'farjana@gmail.com', 'Cashier', 'CAS010', 'mir-007', 1, 'active', 12000.00, 'house 48,Road 9,Block D ,Rampursa', '2026-06-17', '2026-06-17 06:41:59', '2026-06-17 08:21:42');

-- --------------------------------------------------------

--
-- Table structure for table `manager_notifications`
--

CREATE TABLE `manager_notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `notification_type` varchar(100) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `reference_type` varchar(100) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `redirect_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `manager_notifications`
--

INSERT INTO `manager_notifications` (`notification_id`, `user_id`, `notification_type`, `title`, `message`, `reference_type`, `reference_id`, `redirect_url`, `is_read`, `created_at`, `updated_at`) VALUES
(4, 10, 'Transfer Completed', 'Transfer Completed', 'Receiver confirmed receiving product TR-9F1C98C5.', 'branch_transfer', 1, '/SmartInventory/pages/manager/branch-stock-management.php?tab=history', 0, '2026-06-12 07:24:31', '2026-06-12 07:24:31'),
(5, 7, 'Stock Received', 'Stock Received Successfully', 'Product stock has been added to your branch.', 'branch_transfer', 1, '/SmartInventory/pages/manager/branch-stock-management.php?tab=overview', 1, '2026-06-12 07:24:31', '2026-06-13 20:47:47'),
(6, 10, 'Reorder Approved', 'Reorder Request Approved', 'Your reorder request for chocolate has been approved.', 'reorder_request', 4, '/SmartInventory/pages/manager/reorder-requests.php?highlight_id=4', 1, '2026-06-16 13:43:09', '2026-06-16 13:44:20'),
(10, 12, 'Transfer Completed', 'Transfer Completed Successfully', 'Banashree Branch confirmed receipt of 40 kg of atta. Transfer TR-C55FAF0B is now completed.', 'branch_transfer', 2, '/SmartInventory/pages/manager/branch-stock-management.php?panel=historyPanel&highlight_transfer_id=2', 0, '2026-06-17 08:06:07', '2026-06-17 08:06:07'),
(11, 11, 'Stock Received', 'Stock Received Successfully', '40 kg of atta from Mirpur Branch has been added to your branch stock.', 'branch_transfer', 2, '/SmartInventory/pages/manager/branch-stock-management.php?panel=historyPanel&highlight_transfer_id=2', 0, '2026-06-17 08:06:07', '2026-06-17 08:06:07'),
(15, 12, 'Transfer Completed', 'Transfer Completed Successfully', 'Banashree Branch confirmed receipt of 12 kg of washing powder. Transfer TR-2D749CFE is now completed.', 'branch_transfer', 3, '/SmartInventory/pages/manager/branch-stock-management.php?panel=historyPanel&highlight_transfer_id=3', 0, '2026-06-17 08:44:33', '2026-06-17 08:44:33'),
(16, 11, 'Stock Received', 'Stock Received Successfully', '12 kg of washing powder from Mirpur Branch has been added to your branch stock.', 'branch_transfer', 3, '/SmartInventory/pages/manager/branch-stock-management.php?panel=historyPanel&highlight_transfer_id=3', 0, '2026-06-17 08:44:33', '2026-06-17 08:44:33'),
(17, 12, 'Dispatch Required', 'Transfer Approved – Dispatch Required', 'Admin approved transfer TR-FFE35C80: 23 kg of atta from Mirpur Branch to Banashree Branch. Please confirm dispatch.', 'branch_transfer', 4, '/SmartInventory/pages/manager/branch-stock-management.php?panel=transferPanel&highlight_transfer_id=4', 0, '2026-06-17 09:58:53', '2026-06-17 09:58:53'),
(18, 11, 'Transfer Approved', 'Transfer Request Approved', 'Admin approved 23 kg of atta from Mirpur Branch. Awaiting dispatch.', 'branch_transfer', 4, '/SmartInventory/pages/manager/branch-stock-management.php?panel=transferPanel&highlight_transfer_id=4', 0, '2026-06-17 09:58:53', '2026-06-17 09:58:53');

-- --------------------------------------------------------

--
-- Table structure for table `outlets`
--

CREATE TABLE `outlets` (
  `id` int(11) NOT NULL,
  `outlet_name` varchar(150) NOT NULL,
  `outlet_code` varchar(20) NOT NULL,
  `location_address` text NOT NULL,
  `city` varchar(100) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `emp_code` varchar(30) DEFAULT NULL,
  `manager_name` varchar(150) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `opening_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `outlets`
--

INSERT INTO `outlets` (`id`, `outlet_name`, `outlet_code`, `location_address`, `city`, `phone_number`, `email`, `emp_code`, `manager_name`, `status`, `opening_date`, `created_at`, `updated_at`) VALUES
(1, 'UIU Branch', 'uiu-001', 'madani avenue ,100 feet', 'Dhaka', '01300433211', 'uiu@gmail.com', 'MAN006', 'Saif Hasan', 'Active', NULL, '2026-05-11 14:46:19', '2026-06-12 07:01:01'),
(2, 'Shahzadpur branch', 'shah-002', 'Shahzadpur,Sirajganj', 'Rajshahi', '012337443235', 'shah@gmail.com', NULL, 'c', 'Active', NULL, '2026-05-11 14:49:16', '2026-06-11 12:54:37'),
(4, 'shaheb_bazar branch', 'shah-004', 'shaheb bazar', 'Rajshahi', '67389412018', 'shaheb@gmail.com', NULL, 'munna', 'Active', '2026-05-12', '2026-05-11 20:31:13', '2026-05-11 20:31:13'),
(5, 'Uttara Outlet', 'ban -101', 'House 15, Sector 11, Uttara, Dhaka', 'Dhaka', '01898765432', 'uttara.outlet@smartinventory.com', 'MAN001', 'munna', 'Active', '2025-01-01', '2026-06-11 11:09:14', '2026-06-11 12:23:21'),
(6, 'Dhanmondi Branch', 'dha-006', 'House 22, Road 7A, Dhanmondi, Dhaka', 'Dhaka', '01712345678', 'dhanmondi.branch@smartinventory.com', 'MAN003', 'Rakib Hasan', 'Active', '2026-06-11', '2026-06-11 12:21:40', '2026-06-11 12:52:05'),
(7, 'Mirpur Branch', 'mir-007', 'house 18,road 10,section 10,mirpur,dhaka', 'Dhaka', '01744556677', 'mirpur@gmail.com', 'MAN008', 'nusfa jahan', 'Active', '2026-06-17', '2026-06-17 06:28:00', '2026-06-17 06:35:16'),
(8, 'Banashree Branch', 'ban-008', 'House 43, Road 7, Block C, Rampura, Dhaka', 'Dhaka', '01855667788', 'banashree@gmail.com', 'MAN007', 'Tanvir ahmed', 'Active', '2026-06-17', '2026-06-17 06:30:28', '2026-06-17 06:33:19');

-- --------------------------------------------------------

--
-- Table structure for table `outlet_products`
--

CREATE TABLE `outlet_products` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `outlet_id` int(11) NOT NULL,
  `total_stock` decimal(10,2) NOT NULL DEFAULT 0.00,
  `available_stock` decimal(10,2) NOT NULL DEFAULT 0.00,
  `buying_price_per_unit` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_in_stock_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_stock_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reorder_threshold` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('In Stock','Low Stock','Out of Stock') NOT NULL DEFAULT 'Out of Stock',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `outlet_products`
--

INSERT INTO `outlet_products` (`id`, `product_id`, `outlet_id`, `total_stock`, `available_stock`, `buying_price_per_unit`, `total_in_stock_price`, `total_stock_price`, `reorder_threshold`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 6, 300.00, 294.00, 30.00, 9000.00, 9000.00, 50.00, 'In Stock', '2026-06-12 06:00:24', '2026-06-17 04:59:20'),
(2, 3, 4, 350.00, 350.00, 25.00, 8750.00, 8750.00, 50.00, 'In Stock', '2026-06-12 06:00:24', '2026-06-12 06:00:24'),
(3, 3, 6, 100.00, 94.00, 23.00, 2300.00, 2300.00, 50.00, 'In Stock', '2026-06-12 06:00:24', '2026-06-17 04:59:20'),
(4, 4, 1, 157.00, 123.00, 140.00, 17220.00, 35818.00, 23.00, 'In Stock', '2026-06-12 06:00:24', '2026-06-16 13:44:02'),
(5, 5, 2, 123.00, 123.00, 140.00, 17220.00, 17220.00, 20.00, 'In Stock', '2026-06-12 06:00:24', '2026-06-12 06:00:24'),
(9, 6, 2, 200.00, 200.00, 433.00, 86600.00, 86600.00, 23.00, 'In Stock', '2026-06-12 06:08:15', '2026-06-12 06:08:15'),
(11, 4, 6, 34.00, 27.00, 547.00, 18598.00, 18598.00, 12.00, 'In Stock', '2026-06-12 07:24:31', '2026-06-17 04:59:20'),
(13, 8, 7, 180.00, 130.00, 77.71, 10880.00, 13920.00, 40.00, 'In Stock', '2026-06-17 07:14:45', '2026-06-17 10:02:55'),
(15, 8, 6, 90.00, 90.00, 77.00, 6930.00, 6930.00, 40.00, 'In Stock', '2026-06-17 07:58:18', '2026-06-17 07:58:18'),
(16, 8, 8, 140.00, 140.00, 78.86, 11040.00, 11040.00, 40.00, 'In Stock', '2026-06-17 07:59:13', '2026-06-17 08:06:07'),
(19, 13, 7, 120.00, 99.00, 154.60, 15460.00, 18520.00, 35.00, 'In Stock', '2026-06-17 08:08:01', '2026-06-17 10:02:55'),
(20, 13, 8, 82.00, 82.00, 155.56, 12756.00, 12756.00, 35.00, 'In Stock', '2026-06-17 08:09:16', '2026-06-17 08:44:33'),
(21, 13, 6, 60.00, 60.00, 154.00, 9240.00, 9240.00, 35.00, 'In Stock', '2026-06-17 08:10:18', '2026-06-17 08:10:18');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `outlet_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `received_by` int(11) DEFAULT NULL,
  `payment_method` enum('Cash','bKash','Nagad','Card','Due','Mixed') NOT NULL DEFAULT 'Cash',
  `payment_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `transaction_reference` varchar(150) DEFAULT NULL,
  `payment_status` enum('Paid','Partial','Due','Refunded','Failed') NOT NULL DEFAULT 'Paid',
  `paid_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `invoice_id`, `outlet_id`, `customer_id`, `received_by`, `payment_method`, `payment_amount`, `transaction_reference`, `payment_status`, `paid_at`, `created_at`) VALUES
(1, 1, 6, NULL, 9, 'Cash', 897.90, NULL, 'Paid', '2026-06-17 00:48:13', '2026-06-16 18:48:13'),
(2, 2, 6, NULL, 9, 'Cash', 2215.50, NULL, 'Paid', '2026-06-17 02:54:53', '2026-06-16 20:54:53'),
(3, 3, 6, NULL, 9, 'Cash', 2269.26, NULL, 'Paid', '2026-06-17 10:59:20', '2026-06-17 04:59:20'),
(4, 4, 7, NULL, 14, 'Cash', 609.00, NULL, 'Paid', '2026-06-17 14:30:36', '2026-06-17 08:30:36'),
(5, 5, 7, NULL, 14, 'Cash', 609.00, NULL, 'Paid', '2026-06-17 14:31:11', '2026-06-17 08:31:11'),
(6, 6, 7, NULL, 14, 'Cash', 1218.00, NULL, 'Paid', '2026-06-17 14:31:37', '2026-06-17 08:31:37'),
(7, 7, 7, NULL, 14, 'Cash', 422.10, NULL, 'Paid', '2026-06-17 16:02:55', '2026-06-17 10:02:55');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `sku_code` varchar(50) NOT NULL,
  `category_id` int(11) NOT NULL,
  `subcategory_id` int(11) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `variant_size` varchar(50) NOT NULL DEFAULT '',
  `unit` varchar(50) NOT NULL,
  `total_stock` decimal(10,2) NOT NULL DEFAULT 0.00,
  `available_stock` decimal(10,2) NOT NULL DEFAULT 0.00,
  `reorder_threshold` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_in_stock_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_stock_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `product_name`, `sku_code`, `category_id`, `subcategory_id`, `brand`, `variant_size`, `unit`, `total_stock`, `available_stock`, `reorder_threshold`, `total_in_stock_price`, `total_stock_price`, `status`, `description`, `created_at`, `updated_at`) VALUES
(2, 'rice', 'RICE-PRAN-5KG', 1, 1, 'pran', '5', 'kg', 300.00, 294.00, 50.00, 9000.00, 9000.00, 'Active', NULL, '2026-06-11 14:57:51', '2026-06-17 04:59:20'),
(3, 'coca cola', 'COCACOLA-COCACOLA-PC', 2, 16, 'cocacola', '', 'pc', 450.00, 444.00, 50.00, 11050.00, 11050.00, 'Active', NULL, '2026-06-11 18:27:36', '2026-06-17 04:59:20'),
(4, 'chocolate', 'CHOCOLATE-ARABIAN-140GM', 4, 30, 'arabian', '140', 'gm', 191.00, 150.00, 23.00, 35818.00, 54416.00, 'Active', NULL, '2026-06-12 02:30:05', '2026-06-17 04:59:20'),
(5, 'hotcake', 'HOTCAKE-NOODLES-POUND', 4, 30, 'noodles', '', 'pound', 123.00, 123.00, 20.00, 17220.00, 17220.00, 'Active', NULL, '2026-06-12 02:43:21', '2026-06-13 14:32:44'),
(6, 'chicken', 'CHICKEN-DESI-KG', 6, 44, 'desi', '', 'kg', 200.00, 200.00, 23.00, 86600.00, 86600.00, 'Active', NULL, '2026-06-12 05:50:14', '2026-06-13 14:32:44'),
(7, 'hello', 'HELLO-WORLD-3KG', 12, 93, 'world', '3', 'kg', 0.00, 0.00, 23.00, 0.00, 0.00, 'Active', NULL, '2026-06-13 15:19:32', '2026-06-13 15:19:32'),
(8, 'atta', 'ATTA-FRESH-2KG', 1, 2, 'fresh', '2', 'kg', 410.00, 360.00, 40.00, 28850.00, 31890.00, 'Active', NULL, '2026-06-17 07:06:16', '2026-06-17 10:02:55'),
(9, 'soyabin oil', 'SOYABINOIL-RUPCHANDA-250ML', 1, 7, 'rupchanda', '250', 'ml', 0.00, 0.00, 60.00, 0.00, 0.00, 'Active', NULL, '2026-06-17 07:07:19', '2026-06-17 07:07:19'),
(10, 'mango juice', 'MANGOJUICE-PRAN-250ML', 2, 15, 'pran', '250', 'ml', 0.00, 0.00, 60.00, 0.00, 0.00, 'Active', NULL, '2026-06-17 07:08:03', '2026-06-17 07:08:03'),
(11, 'full cream milk', 'FULLCREAMMILK-AARONG-1LITRE', 3, 21, 'aarong', '1', 'litre', 0.00, 0.00, 25.00, 0.00, 0.00, 'Active', NULL, '2026-06-17 07:08:47', '2026-06-17 07:08:47'),
(12, 'potato chips', 'POTATOCHIPS-LAYS-40GM', 5, 36, 'lays', '40', 'gm', 0.00, 0.00, 80.00, 0.00, 0.00, 'Active', NULL, '2026-06-17 07:09:32', '2026-06-17 07:09:32'),
(13, 'washing powder', 'WASHINGPOWDER-WHEEL-1KG', 10, 73, 'wheel', '1', 'kg', 262.00, 241.00, 35.00, 37456.00, 40516.00, 'Active', NULL, '2026-06-17 07:10:28', '2026-06-17 10:02:55');

-- --------------------------------------------------------

--
-- Table structure for table `product_batches`
--

CREATE TABLE `product_batches` (
  `batch_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `outlet_id` int(11) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `batch_code` varchar(50) NOT NULL,
  `quantity_received` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantity_available` decimal(10,2) NOT NULL DEFAULT 0.00,
  `buying_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_in_stock_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_stock_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `expiry_date` date DEFAULT NULL,
  `received_date` date NOT NULL DEFAULT current_timestamp(),
  `status` enum('Available','Expired','Sold Out') NOT NULL DEFAULT 'Available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_batches`
--

INSERT INTO `product_batches` (`batch_id`, `product_id`, `outlet_id`, `supplier_id`, `batch_code`, `quantity_received`, `quantity_available`, `buying_price`, `selling_price`, `total_in_stock_price`, `total_stock_price`, `expiry_date`, `received_date`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 6, 1, 'RICE-002-001', 300.00, 294.00, 30.00, 45.00, 9000.00, 9000.00, '2027-02-01', '2026-06-12', 'Available', '2026-06-11 18:26:13', '2026-06-17 04:59:20'),
(2, 3, 4, 1, 'COCA-003-002', 350.00, 350.00, 25.00, 35.00, 8750.00, 8750.00, '2026-08-31', '2026-06-12', 'Available', '2026-06-11 18:28:29', '2026-06-16 16:14:24'),
(3, 3, 6, 1, 'COCA-003-003', 100.00, 94.00, 23.00, 35.00, 2300.00, 2300.00, '2026-12-16', '2026-06-12', 'Available', '2026-06-12 01:55:21', '2026-06-17 04:59:20'),
(4, 5, 2, 1, 'HOTC-005-004', 45.00, 45.00, 140.00, 0.00, 6300.00, 6300.00, '0000-00-00', '2026-06-12', 'Available', '2026-06-12 03:11:14', '2026-06-12 03:11:14'),
(7, 5, 2, 1, 'HOTC-005-007', 78.00, 78.00, 140.00, 0.00, 10920.00, 10920.00, '0000-00-00', '2026-06-12', 'Available', '2026-06-12 03:13:03', '2026-06-12 03:13:03'),
(8, 4, 1, 1, 'CHOC-004-008', 34.00, 0.00, 547.00, 650.00, 0.00, 18598.00, '0000-00-00', '2026-06-12', 'Available', '2026-06-12 03:13:36', '2026-06-16 16:14:24'),
(9, 6, 2, 1, 'CHIC-006-009', 200.00, 200.00, 433.00, 0.00, 86600.00, 86600.00, '2026-06-19', '2026-06-12', 'Available', '2026-06-12 06:08:15', '2026-06-12 06:10:50'),
(10, 4, 6, 1, 'TR-TR-9F1C98C5-8', 34.00, 27.00, 547.00, 650.00, 18598.00, 18598.00, '0000-00-00', '2026-06-12', 'Available', '2026-06-12 07:24:31', '2026-06-17 04:59:20'),
(11, 4, 1, 1, 'CHOC-004-011', 123.00, 123.00, 140.00, 0.00, 17220.00, 17220.00, '0000-00-00', '2026-06-16', 'Available', '2026-06-16 13:44:02', '2026-06-16 13:44:02'),
(12, 8, 7, 3, 'ATTA-008-012', 120.00, 120.00, 78.00, 110.00, 9360.00, 9360.00, '2026-12-20', '2026-06-17', 'Available', '2026-06-17 07:14:45', '2026-06-17 07:14:45'),
(13, 8, 7, 5, 'ATTA-008-013', 60.00, 10.00, 76.00, 112.00, 1520.00, 4560.00, '2026-08-30', '2026-06-17', 'Available', '2026-06-17 07:16:29', '2026-06-17 10:02:55'),
(14, 8, 6, 4, 'ATTA-008-014', 90.00, 90.00, 77.00, 110.00, 6930.00, 6930.00, '2026-06-18', '2026-06-17', 'Available', '2026-06-17 07:58:18', '2026-06-17 07:58:18'),
(15, 8, 8, 3, 'ATTA-008-015', 100.00, 100.00, 80.00, 112.00, 8000.00, 8000.00, '2026-06-26', '2026-06-17', 'Available', '2026-06-17 07:59:13', '2026-06-17 07:59:13'),
(16, 8, 8, 5, 'TR-TR-C55FAF0B-B13', 40.00, 40.00, 76.00, 0.00, 3040.00, 3040.00, '2026-08-30', '2026-06-17', 'Available', '2026-06-17 08:06:07', '2026-06-17 08:06:07'),
(17, 13, 7, 3, 'WASH-013-017', 80.00, 80.00, 155.00, 180.00, 12400.00, 12400.00, '2027-03-15', '2026-06-17', 'Available', '2026-06-17 08:08:01', '2026-06-17 08:08:01'),
(18, 13, 8, 3, 'WASH-013-018', 70.00, 70.00, 156.00, 182.00, 10920.00, 10920.00, '2026-11-17', '2026-06-17', 'Available', '2026-06-17 08:09:16', '2026-06-17 08:09:16'),
(19, 13, 6, 4, 'WASH-013-019', 60.00, 60.00, 154.00, 180.00, 9240.00, 9240.00, '2026-12-18', '2026-06-17', 'Available', '2026-06-17 08:10:18', '2026-06-17 08:10:18'),
(20, 13, 7, 5, 'WASH-013-020', 40.00, 19.00, 153.00, 178.00, 3060.00, 6120.00, '2026-07-10', '2026-06-17', 'Available', '2026-06-17 08:11:11', '2026-06-17 10:02:55'),
(21, 13, 8, 5, 'TR-TR-2D749CFE-B20', 12.00, 12.00, 153.00, 0.00, 1836.00, 1836.00, '2026-07-10', '2026-06-17', 'Available', '2026-06-17 08:44:33', '2026-06-17 08:44:33');

-- --------------------------------------------------------

--
-- Table structure for table `product_categories`
--

CREATE TABLE `product_categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `soon_expiry_days` int(11) DEFAULT NULL,
  `aged_days` int(11) NOT NULL DEFAULT 180,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_categories`
--

INSERT INTO `product_categories` (`id`, `category_name`, `status`, `soon_expiry_days`, `aged_days`, `created_at`, `updated_at`) VALUES
(1, 'Grocery', 'Active', 60, 180, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(2, 'Beverages', 'Active', 30, 90, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(3, 'Dairy & Eggs', 'Active', 7, 45, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(4, 'Bakery', 'Active', 7, 30, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(5, 'Snacks', 'Active', 30, 120, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(6, 'Frozen Foods', 'Active', 30, 120, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(7, 'Meat & Fish', 'Active', 7, 30, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(8, 'Fruits & Vegetables', 'Active', 3, 10, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(9, 'Personal Care', 'Active', 180, 365, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(10, 'Household Cleaning', 'Active', 180, 365, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(11, 'Baby Care', 'Active', 60, 180, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(12, 'Health & Wellness', 'Active', 90, 180, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(13, 'Stationery', 'Active', NULL, 365, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(14, 'Electronics & Accessories', 'Active', NULL, 365, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(15, 'Pet Care', 'Active', 180, 365, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(16, 'Home & Kitchen', 'Active', NULL, 365, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(17, 'Imported Products', 'Active', 180, 365, '2026-06-11 14:52:52', '2026-06-16 15:52:43'),
(18, 'Other', 'Active', 30, 180, '2026-06-11 14:52:52', '2026-06-16 15:52:43');

-- --------------------------------------------------------

--
-- Table structure for table `product_return_items`
--

CREATE TABLE `product_return_items` (
  `return_item_id` int(11) NOT NULL,
  `return_request_id` int(11) NOT NULL,
  `sales_item_id` int(11) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `batch_id` int(11) DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `refund_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `condition_status` enum('Resellable','Damaged','Expired','Wrong Item','Other') NOT NULL DEFAULT 'Other',
  `stock_action` enum('Restock','Discard','No Stock Change') NOT NULL DEFAULT 'No Stock Change',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_return_requests`
--

CREATE TABLE `product_return_requests` (
  `return_request_id` int(11) NOT NULL,
  `return_code` varchar(60) NOT NULL,
  `outlet_id` int(11) NOT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `requested_by` int(11) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  `reason` text DEFAULT NULL,
  `manager_note` text DEFAULT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_subcategories`
--

CREATE TABLE `product_subcategories` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `subcategory_name` varchar(100) NOT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_subcategories`
--

INSERT INTO `product_subcategories` (`id`, `category_id`, `subcategory_name`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Rice', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(2, 1, 'Flour', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(3, 1, 'Lentils / Pulses', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(4, 1, 'Sugar', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(5, 1, 'Salt', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(6, 1, 'Spices', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(7, 1, 'Cooking Oil', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(8, 1, 'Noodles', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(9, 1, 'Pasta', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(10, 1, 'Sauces', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(11, 1, 'Pickles', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(12, 1, 'Cooking Essentials', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(13, 2, 'Water', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(14, 2, 'Soft Drinks', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(15, 2, 'Juice', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(16, 2, 'Energy Drinks', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(17, 2, 'Tea', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(18, 2, 'Coffee', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(19, 2, 'Powder Drinks', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(20, 2, 'Milk Drinks', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(21, 3, 'Milk', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(22, 3, 'Yogurt', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(23, 3, 'Cheese', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(24, 3, 'Butter', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(25, 3, 'Cream', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(26, 3, 'Powder Milk', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(27, 3, 'Condensed Milk', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(28, 3, 'Eggs', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(29, 4, 'Bread', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(30, 4, 'Bun', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(31, 4, 'Cake', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(32, 4, 'Cookies', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(33, 4, 'Pastry', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(34, 4, 'Toast', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(35, 4, 'Muffin', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(36, 5, 'Chips', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(37, 5, 'Crackers', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(38, 5, 'Nuts', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(39, 5, 'Popcorn', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(40, 5, 'Chocolate', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(41, 5, 'Candy', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(42, 5, 'Chanachur', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(43, 5, 'Biscuits', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(44, 6, 'Frozen Chicken', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(45, 6, 'Frozen Fish', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(46, 6, 'Frozen Vegetables', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(47, 6, 'Nuggets', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(48, 6, 'Sausages', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(49, 6, 'Paratha', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(50, 6, 'Frozen Snacks', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(51, 7, 'Chicken', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(52, 7, 'Beef', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(53, 7, 'Mutton', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(54, 7, 'Fish', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(55, 7, 'Prawns', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(56, 7, 'Processed Meat', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(57, 8, 'Fresh Fruits', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(58, 8, 'Fresh Vegetables', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(59, 8, 'Leafy Vegetables', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(60, 8, 'Herbs', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(61, 8, 'Imported Fruits', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(62, 8, 'Salad Items', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(63, 9, 'Shampoo', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(64, 9, 'Soap', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(65, 9, 'Face Wash', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(66, 9, 'Toothpaste', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(67, 9, 'Toothbrush', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(68, 9, 'Lotion', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(69, 9, 'Perfume', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(70, 9, 'Deodorant', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(71, 9, 'Hair Oil', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(72, 9, 'Sanitary Products', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(73, 10, 'Detergent', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(74, 10, 'Dishwash', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(75, 10, 'Floor Cleaner', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(76, 10, 'Toilet Cleaner', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(77, 10, 'Glass Cleaner', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(78, 10, 'Tissue', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(79, 10, 'Napkin', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(80, 10, 'Air Freshener', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(81, 10, 'Cleaning Tools', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(82, 11, 'Diapers', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(83, 11, 'Baby Food', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(84, 11, 'Baby Wipes', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(85, 11, 'Baby Lotion', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(86, 11, 'Baby Shampoo', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(87, 11, 'Baby Soap', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(88, 11, 'Feeding Bottle', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(89, 12, 'First Aid', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(90, 12, 'Masks', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(91, 12, 'Hand Sanitizer', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(92, 12, 'OTC Medicine', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(93, 12, 'Bandage', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(94, 12, 'Antiseptic', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(95, 12, 'Health Drinks', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(96, 13, 'Pen', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(97, 13, 'Pencil', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(98, 13, 'Notebook', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(99, 13, 'Paper', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(100, 13, 'Glue', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(101, 13, 'Tape', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(102, 13, 'Marker', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(103, 13, 'File & Folder', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(104, 14, 'Battery', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(105, 14, 'Charger', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(106, 14, 'Cable', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(107, 14, 'Bulb', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(108, 14, 'Extension Cord', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(109, 14, 'Earphone', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(110, 14, 'Power Bank', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(111, 14, 'Adapter', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(112, 15, 'Cat Food', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(113, 15, 'Dog Food', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(114, 15, 'Pet Treats', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(115, 15, 'Pet Litter', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(116, 15, 'Pet Shampoo', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(117, 15, 'Pet Accessories', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(118, 16, 'Cookware', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(119, 16, 'Storage Box', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(120, 16, 'Kitchen Tools', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(121, 16, 'Disposable Plates', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(122, 16, 'Foil', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(123, 16, 'Napkins', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(124, 16, 'Mug & Glass', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(125, 17, 'Imported Snacks', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(126, 17, 'Imported Drinks', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(127, 17, 'Imported Sauces', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(128, 17, 'Imported Chocolates', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(129, 17, 'Imported Biscuits', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(130, 17, 'Imported Grocery', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(131, 18, 'Miscellaneous', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(132, 18, 'Seasonal Products', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(133, 18, 'Gift Items', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04'),
(134, 18, 'Uncategorized', 'Active', '2026-06-11 14:53:04', '2026-06-11 14:53:04');

-- --------------------------------------------------------

--
-- Table structure for table `reorder_requests`
--

CREATE TABLE `reorder_requests` (
  `request_id` int(11) NOT NULL,
  `request_code` varchar(50) NOT NULL,
  `product_id` int(11) NOT NULL,
  `outlet_id` int(11) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `current_stock` decimal(10,2) NOT NULL DEFAULT 0.00,
  `reorder_threshold` decimal(10,2) NOT NULL DEFAULT 0.00,
  `suggested_quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `requested_quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `triggered_type` enum('Auto','Manual') NOT NULL DEFAULT 'Auto',
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `admin_note` text DEFAULT NULL,
  `manager_note` text DEFAULT NULL,
  `requested_by` int(11) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reorder_requests`
--

INSERT INTO `reorder_requests` (`request_id`, `request_code`, `product_id`, `outlet_id`, `supplier_id`, `current_stock`, `reorder_threshold`, `suggested_quantity`, `requested_quantity`, `triggered_type`, `status`, `admin_note`, `manager_note`, `requested_by`, `reviewed_by`, `requested_at`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(2, 'RO-83E1916C', 2, 6, NULL, 300.00, 50.00, 50.00, 50.00, 'Manual', 'Approved', NULL, 'lagbe', 7, 7, '2026-06-16 12:50:28', '2026-06-16 18:51:19', '2026-06-16 12:50:28', '2026-06-16 12:51:19'),
(3, 'RO-424483B9', 2, 6, NULL, 300.00, 50.00, 45.00, 45.00, 'Manual', 'Pending', NULL, 'lagbe', 7, NULL, '2026-06-16 12:57:29', NULL, '2026-06-16 12:57:29', '2026-06-16 12:57:29'),
(4, 'RO-004A1D88', 4, 1, NULL, 0.00, 12.00, 123.00, 123.00, 'Manual', 'Approved', NULL, '', 10, 6, '2026-06-16 13:42:46', '2026-06-16 19:43:09', '2026-06-16 13:42:46', '2026-06-16 13:43:09'),
(5, 'RO-9C1E5495', 8, 8, NULL, 140.00, 40.00, 12.00, 12.00, 'Manual', 'Pending', NULL, '12', 11, NULL, '2026-06-17 08:34:39', NULL, '2026-06-17 08:34:39', '2026-06-17 08:34:39');

-- --------------------------------------------------------

--
-- Table structure for table `sales_invoices`
--

CREATE TABLE `sales_invoices` (
  `invoice_id` int(11) NOT NULL,
  `invoice_number` varchar(60) NOT NULL,
  `outlet_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `cashier_user_id` int(11) DEFAULT NULL,
  `subtotal_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('Cash','Bkash','Nagad','Rocket','Card') NOT NULL DEFAULT 'Cash',
  `payment_status` enum('Paid','Partial','Due','Cancelled','Refunded') NOT NULL DEFAULT 'Paid',
  `invoice_status` enum('Completed','Cancelled','Returned','Partially Returned') NOT NULL DEFAULT 'Completed',
  `invoice_date` datetime NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales_invoices`
--

INSERT INTO `sales_invoices` (`invoice_id`, `invoice_number`, `outlet_id`, `customer_id`, `cashier_user_id`, `subtotal_amount`, `discount_amount`, `vat_amount`, `total_amount`, `paid_amount`, `due_amount`, `payment_method`, `payment_status`, `invoice_status`, `invoice_date`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'INV-20260617-004813-852', 6, NULL, 9, 730.00, 0.00, 167.90, 897.90, 897.90, 0.00, 'Cash', 'Paid', 'Completed', '2026-06-17 00:48:13', NULL, '2026-06-16 18:48:13', '2026-06-16 18:48:13'),
(2, 'INV-20260617-025453-840', 6, NULL, 9, 2110.00, 0.00, 105.50, 2215.50, 2215.50, 0.00, 'Cash', 'Paid', 'Completed', '2026-06-17 02:54:53', NULL, '2026-06-16 20:54:53', '2026-06-16 20:54:53'),
(3, 'INV-20260617-105920-230', 6, NULL, 9, 2190.00, 28.80, 108.06, 2269.26, 2269.26, 0.00, 'Cash', 'Paid', 'Completed', '2026-06-17 10:59:20', NULL, '2026-06-17 04:59:20', '2026-06-17 04:59:20'),
(4, 'INV-20260617-143035-796', 7, NULL, 14, 580.00, 0.00, 29.00, 609.00, 609.00, 0.00, 'Cash', 'Paid', 'Completed', '2026-06-17 14:30:35', NULL, '2026-06-17 08:30:35', '2026-06-17 08:30:35'),
(5, 'INV-20260617-143111-489', 7, NULL, 14, 580.00, 0.00, 29.00, 609.00, 609.00, 0.00, 'Cash', 'Paid', 'Completed', '2026-06-17 14:31:11', NULL, '2026-06-17 08:31:11', '2026-06-17 08:31:11'),
(6, 'INV-20260617-143137-617', 7, NULL, 14, 1160.00, 0.00, 58.00, 1218.00, 1218.00, 0.00, 'Cash', 'Paid', 'Completed', '2026-06-17 14:31:37', NULL, '2026-06-17 08:31:37', '2026-06-17 08:31:37'),
(7, 'INV-20260617-160255-296', 7, NULL, 14, 402.00, 0.00, 20.10, 422.10, 422.10, 0.00, 'Cash', 'Paid', 'Completed', '2026-06-17 16:02:55', NULL, '2026-06-17 10:02:55', '2026-06-17 10:02:55');

-- --------------------------------------------------------

--
-- Table structure for table `sales_items`
--

CREATE TABLE `sales_items` (
  `sales_item_id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `outlet_id` int(11) NOT NULL,
  `batch_id` int(11) DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `unit_cost_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `return_quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales_items`
--

INSERT INTO `sales_items` (`sales_item_id`, `invoice_id`, `product_id`, `outlet_id`, `batch_id`, `quantity`, `unit_price`, `unit_cost_price`, `discount_amount`, `vat_amount`, `line_total`, `return_quantity`, `created_at`) VALUES
(1, 1, 4, 6, 10, 1.00, 650.00, 547.00, 0.00, 0.00, 650.00, 0.00, '2026-06-16 18:48:13'),
(2, 1, 3, 6, 3, 1.00, 35.00, 23.00, 0.00, 0.00, 35.00, 0.00, '2026-06-16 18:48:13'),
(3, 1, 2, 6, 1, 1.00, 45.00, 30.00, 0.00, 0.00, 45.00, 0.00, '2026-06-16 18:48:13'),
(4, 2, 4, 6, 10, 3.00, 650.00, 547.00, 0.00, 0.00, 1950.00, 0.00, '2026-06-16 20:54:53'),
(5, 2, 3, 6, 3, 2.00, 35.00, 23.00, 0.00, 0.00, 70.00, 0.00, '2026-06-16 20:54:53'),
(6, 2, 2, 6, 1, 2.00, 45.00, 30.00, 0.00, 0.00, 90.00, 0.00, '2026-06-16 20:54:53'),
(7, 3, 4, 6, 10, 3.00, 650.00, 547.00, 0.00, 0.00, 1950.00, 0.00, '2026-06-17 04:59:20'),
(8, 3, 3, 6, 3, 3.00, 35.00, 23.00, 12.60, 0.00, 92.40, 0.00, '2026-06-17 04:59:20'),
(9, 3, 2, 6, 1, 3.00, 45.00, 30.00, 16.20, 0.00, 118.80, 0.00, '2026-06-17 04:59:20'),
(10, 4, 8, 7, 13, 2.00, 112.00, 76.00, 0.00, 0.00, 224.00, 0.00, '2026-06-17 08:30:35'),
(11, 4, 13, 7, 20, 2.00, 178.00, 153.00, 0.00, 0.00, 356.00, 0.00, '2026-06-17 08:30:36'),
(12, 5, 8, 7, 13, 2.00, 112.00, 76.00, 0.00, 0.00, 224.00, 0.00, '2026-06-17 08:31:11'),
(13, 5, 13, 7, 20, 2.00, 178.00, 153.00, 0.00, 0.00, 356.00, 0.00, '2026-06-17 08:31:11'),
(14, 6, 8, 7, 13, 4.00, 112.00, 76.00, 0.00, 0.00, 448.00, 0.00, '2026-06-17 08:31:37'),
(15, 6, 13, 7, 20, 4.00, 178.00, 153.00, 0.00, 0.00, 712.00, 0.00, '2026-06-17 08:31:37'),
(16, 7, 8, 7, 13, 2.00, 112.00, 76.00, 0.00, 0.00, 224.00, 0.00, '2026-06-17 10:02:55'),
(17, 7, 13, 7, 20, 1.00, 178.00, 153.00, 0.00, 0.00, 178.00, 0.00, '2026-06-17 10:02:55');

-- --------------------------------------------------------

--
-- Table structure for table `stock_requests`
--

CREATE TABLE `stock_requests` (
  `stock_request_id` int(11) NOT NULL,
  `request_code` varchar(60) NOT NULL,
  `outlet_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `requested_by` int(11) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `current_stock` decimal(10,2) NOT NULL DEFAULT 0.00,
  `requested_quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Fulfilled','Cancelled') NOT NULL DEFAULT 'Pending',
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_transfers`
--

CREATE TABLE `stock_transfers` (
  `transfer_id` int(11) NOT NULL,
  `transfer_code` varchar(50) NOT NULL,
  `product_id` int(11) NOT NULL,
  `from_outlet_id` int(11) NOT NULL,
  `to_outlet_id` int(11) NOT NULL,
  `requested_quantity` decimal(10,2) NOT NULL,
  `approved_quantity` decimal(10,2) DEFAULT NULL,
  `status` enum('Pending','Admin Approved','Rejected','Dispatch Confirmed','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `reason` text DEFAULT NULL,
  `admin_note` text DEFAULT NULL,
  `requested_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `dispatched_by` int(11) DEFAULT NULL,
  `received_by` int(11) DEFAULT NULL,
  `cancelled_by` int(11) DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `approved_at` datetime DEFAULT NULL,
  `dispatched_at` datetime DEFAULT NULL,
  `received_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_transfers`
--

INSERT INTO `stock_transfers` (`transfer_id`, `transfer_code`, `product_id`, `from_outlet_id`, `to_outlet_id`, `requested_quantity`, `approved_quantity`, `status`, `reason`, `admin_note`, `requested_by`, `approved_by`, `dispatched_by`, `received_by`, `cancelled_by`, `requested_at`, `approved_at`, `dispatched_at`, `received_at`, `cancelled_at`, `created_at`, `updated_at`) VALUES
(1, 'TR-9F1C98C5', 4, 1, 6, 34.00, 34.00, 'Completed', 'btrtreewrbe', '', 7, 6, 10, 7, NULL, '2026-06-12 06:34:46', '2026-06-12 13:01:37', '2026-06-12 13:02:47', '2026-06-12 13:24:31', NULL, '2026-06-12 06:34:46', '2026-06-12 07:24:31'),
(2, 'TR-C55FAF0B', 8, 7, 8, 40.00, 40.00, 'Completed', 'emergency need', '', 11, 6, 12, 11, NULL, '2026-06-17 08:00:25', '2026-06-17 14:01:15', '2026-06-17 14:04:27', '2026-06-17 14:06:07', NULL, '2026-06-17 08:00:25', '2026-06-17 08:06:07'),
(3, 'TR-2D749CFE', 13, 7, 8, 12.00, 12.00, 'Completed', '', '', 11, 6, 12, 11, NULL, '2026-06-17 08:41:17', '2026-06-17 14:42:07', '2026-06-17 14:42:52', '2026-06-17 14:44:33', NULL, '2026-06-17 08:41:17', '2026-06-17 08:44:33'),
(4, 'TR-FFE35C80', 8, 7, 8, 23.00, 23.00, 'Admin Approved', '', '', 11, 6, NULL, NULL, NULL, '2026-06-17 09:58:11', '2026-06-17 15:58:53', NULL, NULL, NULL, '2026-06-17 09:58:11', '2026-06-17 09:58:53');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `supplier_name` varchar(150) NOT NULL,
  `supplier_code` varchar(50) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `email` varchar(150) NOT NULL,
  `address` text NOT NULL,
  `city` varchar(100) NOT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `supplier_name`, `supplier_code`, `phone_number`, `email`, `address`, `city`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Rahim Traders', 'SUP-001', '01344321234', 'rahim@gmail.com', 'Nawabpur,dhaka', 'Dhaka', 'Active', '2026-05-12 12:14:28', '2026-05-12 12:14:28'),
(3, 'Fresh Mart Distribution', 'fre-003', '01712345701', 'freshmart@gmail.com', '45 karwan bazar Whole sale market,Tejgoan,dhaka', 'dhaka', 'Active', '2026-06-17 06:45:57', '2026-06-17 06:45:57'),
(4, 'Dhaka Agro Supply', 'dha-004', '01712345702', 'dhakaagro@gmail.com', '18 kaptan bazar road,Wari,dhaka', 'Dhaka', 'Active', '2026-06-17 06:47:02', '2026-06-17 06:47:02'),
(5, 'Bengal Food Traders', 'ben-005', '01712345703', 'bengalfood@gmail.com', 'House 43, Road 7, Block C,Nawabpur, old dhaka', 'Dhaka', 'Active', '2026-06-17 07:02:26', '2026-06-17 07:02:26');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `user_email` varchar(100) NOT NULL,
  `user_password` varchar(255) NOT NULL,
  `user_role` enum('admin','manager','cashier') NOT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expire` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `user_email`, `user_password`, `user_role`, `reset_token`, `reset_token_expire`, `created_at`, `updated_at`) VALUES
(1, 'Munjil', 'munjil@gmail.com', '$2y$10$25ge4wLAZsTvYzwAiMOJBOzrq3qHj4ykK9yLvxV5yFTXaQDZtC80W', 'admin', NULL, NULL, '2026-05-10 18:39:37', '2026-06-11 03:05:51'),
(3, 'Rakib', 'rakib@gmail.com', '$2y$10$Wac9Dn4Jb6Ow1E4DK4LPquoX1YtydBZijcEowouWhtBJWpkQ4DLc2', 'admin', NULL, NULL, '2026-05-11 05:39:58', '2026-05-13 06:12:07'),
(4, 'Munna', 'munna@gmail.com', '$2y$10$7owLl2DwbDArmCBuzhqkQu55L4R34BykDtKyWCoBMtj9chfqHOXpe', 'manager', NULL, NULL, '2026-05-11 17:33:03', '2026-05-13 13:15:48'),
(5, 'Zubayer', 'zubayer@gmail.com', '$2y$10$vnJ8GX0.elT0LZMQPta88e/O532r5nwRB7TXT3TJdw8067UMiFbJq', 'cashier', NULL, NULL, '2026-05-11 20:34:39', '2026-05-13 13:41:33'),
(6, 'Munjil Islam Nahid', 'munjilislambd17@gmail.com', '$2y$10$1Qu6lGbDXe7T7SfpOJWxOuRpBgWLnsdVP0IUPSUzi3nt2bBkbRv.6', 'admin', NULL, NULL, '2026-06-11 03:52:30', '2026-06-11 04:09:41'),
(7, 'Rakib Hasan', 'rakib.hasan@smartinventory.com', '$2y$10$4MGncNIa5GKjqqt634p8s.zPDebRA479csXhE0TZm/xmAbiEEtsJm', 'manager', NULL, NULL, '2026-06-11 12:40:10', '2026-06-11 12:40:10'),
(9, 'Md. Ariful Islam', 'arif@gmail.com', '$2y$10$rHX/w5Z7d/UHXXHB0IDUnuk6jkAF7Iqj3oAT064puS1IP5oYRuuKS', 'cashier', NULL, NULL, '2026-06-12 04:37:54', '2026-06-12 04:37:54'),
(10, 'Saif Hasan', 'saif@gmail.com', '$2y$10$aZOr2VAkKQHH.75NXjtTk.g90zEKwnylU9cEDbT2zNZUuTh9OAjVy', 'manager', NULL, NULL, '2026-06-12 07:01:01', '2026-06-12 07:01:01'),
(11, 'Tanvir ahmed', 'tanvir@gmail.com', '$2y$10$N4IHdAy.2Xy4rGKgChkg/.puoSzYa/XkWNZ/JaV7aqodGZGRnnrHS', 'manager', NULL, NULL, '2026-06-17 06:33:19', '2026-06-17 06:33:19'),
(12, 'nusfa jahan', 'nusfa@gmail.com', '$2y$10$xtysKkRdxiQ93t4Zc9xXqu4f5oNN10LzdObYGhKEeGCW927Mcrdf2', 'manager', NULL, NULL, '2026-06-17 06:35:16', '2026-06-17 06:35:16'),
(13, 'Rahat Hossain', 'rahat@gmail.com', '$2y$10$Vh4vO3s14ABbdSDxWJuV9ueBke7VsyY7edCABs7E2PBnUGVQFpxIG', 'cashier', NULL, NULL, '2026-06-17 06:38:21', '2026-06-17 06:38:21'),
(14, 'Farjana Akter', 'farjana@gmail.com', '$2y$10$BuxQPnSW0eOJXq7RD7Da3eLPCNCDvcQvTo3oF0faUlxrdZGIAZ7pm', 'cashier', NULL, NULL, '2026-06-17 06:41:59', '2026-06-17 06:41:59');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`activity_log_id`),
  ADD KEY `idx_activity_user_date` (`user_id`,`created_at`),
  ADD KEY `idx_activity_outlet_date` (`outlet_id`,`created_at`),
  ADD KEY `idx_activity_reference` (`reference_type`,`reference_id`);

--
-- Indexes for table `admin_notifications`
--
ALTER TABLE `admin_notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `branch_expenses`
--
ALTER TABLE `branch_expenses`
  ADD PRIMARY KEY (`expense_id`),
  ADD KEY `fk_expense_recorded_by` (`recorded_by`),
  ADD KEY `idx_expense_outlet_date` (`outlet_id`,`expense_date`),
  ADD KEY `idx_expense_type` (`expense_type`);

--
-- Indexes for table `cashier_notifications`
--
ALTER TABLE `cashier_notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `phone_number` (`phone_number`),
  ADD UNIQUE KEY `customer_code` (`customer_code`),
  ADD KEY `fk_customers_created_by` (`created_by`),
  ADD KEY `idx_customers_full_name` (`full_name`),
  ADD KEY `idx_customers_status` (`status`);

--
-- Indexes for table `customer_memberships`
--
ALTER TABLE `customer_memberships`
  ADD PRIMARY KEY (`membership_id`),
  ADD UNIQUE KEY `uq_customer_membership` (`customer_id`),
  ADD KEY `idx_membership_level` (`membership_level`),
  ADD KEY `idx_membership_status` (`status`);

--
-- Indexes for table `discounts`
--
ALTER TABLE `discounts`
  ADD PRIMARY KEY (`discount_id`),
  ADD KEY `fk_discount_created_by` (`created_by`),
  ADD KEY `idx_discount_status_date` (`status`,`start_date`,`end_date`),
  ADD KEY `idx_discount_type` (`discount_type`);

--
-- Indexes for table `discount_batches`
--
ALTER TABLE `discount_batches`
  ADD PRIMARY KEY (`discount_batch_id`),
  ADD UNIQUE KEY `uq_discount_batch` (`discount_id`,`batch_id`),
  ADD KEY `idx_discount_batch_discount` (`discount_id`),
  ADD KEY `idx_discount_batch_batch` (`batch_id`);

--
-- Indexes for table `discount_categories`
--
ALTER TABLE `discount_categories`
  ADD PRIMARY KEY (`discount_category_id`),
  ADD UNIQUE KEY `uq_discount_category` (`discount_id`,`category_id`),
  ADD KEY `idx_discount_category_category` (`category_id`);

--
-- Indexes for table `discount_combo_groups`
--
ALTER TABLE `discount_combo_groups`
  ADD PRIMARY KEY (`combo_group_id`),
  ADD KEY `idx_combo_group_discount` (`discount_id`),
  ADD KEY `idx_combo_group_mode` (`combo_mode`);

--
-- Indexes for table `discount_combo_items`
--
ALTER TABLE `discount_combo_items`
  ADD PRIMARY KEY (`combo_item_id`),
  ADD UNIQUE KEY `uq_combo_group_product` (`combo_group_id`,`product_id`),
  ADD KEY `idx_combo_item_group` (`combo_group_id`),
  ADD KEY `idx_combo_item_product` (`product_id`);

--
-- Indexes for table `discount_outlets`
--
ALTER TABLE `discount_outlets`
  ADD PRIMARY KEY (`discount_outlet_id`),
  ADD UNIQUE KEY `uq_discount_outlet` (`discount_id`,`outlet_id`),
  ADD KEY `idx_discount_outlet_outlet` (`outlet_id`);

--
-- Indexes for table `discount_products`
--
ALTER TABLE `discount_products`
  ADD PRIMARY KEY (`discount_product_id`),
  ADD UNIQUE KEY `uq_discount_product` (`discount_id`,`product_id`),
  ADD KEY `idx_discount_product_product` (`product_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`employee_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `uq_employees_emp_code` (`emp_code`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `manager_notifications`
--
ALTER TABLE `manager_notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `outlets`
--
ALTER TABLE `outlets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `outlet_code` (`outlet_code`),
  ADD KEY `fk_outlet_emp_code` (`emp_code`);

--
-- Indexes for table `outlet_products`
--
ALTER TABLE `outlet_products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_product_outlet` (`product_id`,`outlet_id`),
  ADD KEY `fk_op_outlet` (`outlet_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `fk_payment_customer` (`customer_id`),
  ADD KEY `fk_payment_received_by` (`received_by`),
  ADD KEY `idx_payment_invoice` (`invoice_id`),
  ADD KEY `idx_payment_outlet_date` (`outlet_id`,`paid_at`),
  ADD KEY `idx_payment_method` (`payment_method`),
  ADD KEY `idx_payment_status` (`payment_status`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku_code` (`sku_code`),
  ADD UNIQUE KEY `unique_product_identity` (`product_name`,`brand`,`variant_size`,`unit`),
  ADD KEY `fk_products_category` (`category_id`),
  ADD KEY `fk_products_subcategory` (`subcategory_id`);

--
-- Indexes for table `product_batches`
--
ALTER TABLE `product_batches`
  ADD PRIMARY KEY (`batch_id`),
  ADD KEY `fk_batches_product` (`product_id`),
  ADD KEY `fk_batches_outlet` (`outlet_id`),
  ADD KEY `fk_batches_supplier` (`supplier_id`);

--
-- Indexes for table `product_categories`
--
ALTER TABLE `product_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `product_return_items`
--
ALTER TABLE `product_return_items`
  ADD PRIMARY KEY (`return_item_id`),
  ADD KEY `fk_return_item_batch` (`batch_id`),
  ADD KEY `idx_return_item_request` (`return_request_id`),
  ADD KEY `idx_return_item_product` (`product_id`),
  ADD KEY `idx_return_item_sales_item` (`sales_item_id`);

--
-- Indexes for table `product_return_requests`
--
ALTER TABLE `product_return_requests`
  ADD PRIMARY KEY (`return_request_id`),
  ADD UNIQUE KEY `return_code` (`return_code`),
  ADD KEY `fk_return_request_customer` (`customer_id`),
  ADD KEY `idx_return_outlet_status` (`outlet_id`,`status`),
  ADD KEY `idx_return_invoice` (`invoice_id`),
  ADD KEY `idx_return_requested_by` (`requested_by`),
  ADD KEY `idx_return_reviewed_by` (`reviewed_by`);

--
-- Indexes for table `product_subcategories`
--
ALTER TABLE `product_subcategories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_subcategory_per_category` (`category_id`,`subcategory_name`);

--
-- Indexes for table `reorder_requests`
--
ALTER TABLE `reorder_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD UNIQUE KEY `request_code` (`request_code`),
  ADD KEY `idx_reorder_status` (`status`),
  ADD KEY `idx_reorder_product_outlet` (`product_id`,`outlet_id`),
  ADD KEY `fk_reorder_outlet` (`outlet_id`),
  ADD KEY `fk_reorder_supplier` (`supplier_id`),
  ADD KEY `fk_reorder_requested_by` (`requested_by`),
  ADD KEY `fk_reorder_reviewed_by` (`reviewed_by`);

--
-- Indexes for table `sales_invoices`
--
ALTER TABLE `sales_invoices`
  ADD PRIMARY KEY (`invoice_id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `idx_invoice_outlet_date` (`outlet_id`,`invoice_date`),
  ADD KEY `idx_invoice_cashier_date` (`cashier_user_id`,`invoice_date`),
  ADD KEY `idx_invoice_customer` (`customer_id`),
  ADD KEY `idx_invoice_payment_status` (`payment_status`),
  ADD KEY `idx_invoice_status` (`invoice_status`);

--
-- Indexes for table `sales_items`
--
ALTER TABLE `sales_items`
  ADD PRIMARY KEY (`sales_item_id`),
  ADD KEY `fk_sales_item_outlet` (`outlet_id`),
  ADD KEY `idx_sales_item_invoice` (`invoice_id`),
  ADD KEY `idx_sales_item_product_outlet` (`product_id`,`outlet_id`),
  ADD KEY `idx_sales_item_batch` (`batch_id`);

--
-- Indexes for table `stock_requests`
--
ALTER TABLE `stock_requests`
  ADD PRIMARY KEY (`stock_request_id`),
  ADD UNIQUE KEY `request_code` (`request_code`),
  ADD KEY `fk_stock_request_reviewed_by` (`reviewed_by`),
  ADD KEY `idx_stock_request_outlet_status` (`outlet_id`,`status`),
  ADD KEY `idx_stock_request_product` (`product_id`),
  ADD KEY `idx_stock_request_requested_by` (`requested_by`);

--
-- Indexes for table `stock_transfers`
--
ALTER TABLE `stock_transfers`
  ADD PRIMARY KEY (`transfer_id`),
  ADD UNIQUE KEY `transfer_code` (`transfer_code`),
  ADD KEY `fk_transfer_from_outlet` (`from_outlet_id`),
  ADD KEY `fk_transfer_to_outlet` (`to_outlet_id`),
  ADD KEY `fk_transfer_requested_by` (`requested_by`),
  ADD KEY `fk_transfer_approved_by` (`approved_by`),
  ADD KEY `fk_transfer_dispatched_by` (`dispatched_by`),
  ADD KEY `fk_transfer_received_by` (`received_by`),
  ADD KEY `idx_transfer_reservation` (`product_id`,`from_outlet_id`,`status`),
  ADD KEY `fk_transfer_cancelled_by` (`cancelled_by`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `supplier_code` (`supplier_code`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `user_email` (`user_email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `activity_log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `admin_notifications`
--
ALTER TABLE `admin_notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `branch_expenses`
--
ALTER TABLE `branch_expenses`
  MODIFY `expense_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `cashier_notifications`
--
ALTER TABLE `cashier_notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_memberships`
--
ALTER TABLE `customer_memberships`
  MODIFY `membership_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `discounts`
--
ALTER TABLE `discounts`
  MODIFY `discount_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `discount_batches`
--
ALTER TABLE `discount_batches`
  MODIFY `discount_batch_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `discount_categories`
--
ALTER TABLE `discount_categories`
  MODIFY `discount_category_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `discount_combo_groups`
--
ALTER TABLE `discount_combo_groups`
  MODIFY `combo_group_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `discount_combo_items`
--
ALTER TABLE `discount_combo_items`
  MODIFY `combo_item_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `discount_outlets`
--
ALTER TABLE `discount_outlets`
  MODIFY `discount_outlet_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `discount_products`
--
ALTER TABLE `discount_products`
  MODIFY `discount_product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `employee_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `manager_notifications`
--
ALTER TABLE `manager_notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `outlets`
--
ALTER TABLE `outlets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `outlet_products`
--
ALTER TABLE `outlet_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `product_batches`
--
ALTER TABLE `product_batches`
  MODIFY `batch_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `product_categories`
--
ALTER TABLE `product_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `product_return_items`
--
ALTER TABLE `product_return_items`
  MODIFY `return_item_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_return_requests`
--
ALTER TABLE `product_return_requests`
  MODIFY `return_request_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_subcategories`
--
ALTER TABLE `product_subcategories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=136;

--
-- AUTO_INCREMENT for table `reorder_requests`
--
ALTER TABLE `reorder_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `sales_invoices`
--
ALTER TABLE `sales_invoices`
  MODIFY `invoice_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `sales_items`
--
ALTER TABLE `sales_items`
  MODIFY `sales_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `stock_requests`
--
ALTER TABLE `stock_requests`
  MODIFY `stock_request_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_transfers`
--
ALTER TABLE `stock_transfers`
  MODIFY `transfer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `admin_notifications`
--
ALTER TABLE `admin_notifications`
  ADD CONSTRAINT `admin_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `branch_expenses`
--
ALTER TABLE `branch_expenses`
  ADD CONSTRAINT `fk_expense_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_expense_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `cashier_notifications`
--
ALTER TABLE `cashier_notifications`
  ADD CONSTRAINT `cashier_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `fk_customers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `customer_memberships`
--
ALTER TABLE `customer_memberships`
  ADD CONSTRAINT `fk_membership_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `discounts`
--
ALTER TABLE `discounts`
  ADD CONSTRAINT `fk_discount_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `discount_batches`
--
ALTER TABLE `discount_batches`
  ADD CONSTRAINT `fk_discount_batch_batch` FOREIGN KEY (`batch_id`) REFERENCES `product_batches` (`batch_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_discount_batch_discount` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`discount_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `discount_categories`
--
ALTER TABLE `discount_categories`
  ADD CONSTRAINT `fk_discount_category_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_discount_category_discount` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`discount_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `discount_combo_groups`
--
ALTER TABLE `discount_combo_groups`
  ADD CONSTRAINT `fk_combo_group_discount` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`discount_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `discount_combo_items`
--
ALTER TABLE `discount_combo_items`
  ADD CONSTRAINT `fk_combo_item_group` FOREIGN KEY (`combo_group_id`) REFERENCES `discount_combo_groups` (`combo_group_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_combo_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `discount_outlets`
--
ALTER TABLE `discount_outlets`
  ADD CONSTRAINT `fk_discount_outlet_discount` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`discount_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_discount_outlet_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `discount_products`
--
ALTER TABLE `discount_products`
  ADD CONSTRAINT `fk_discount_product_discount` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`discount_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_discount_product_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `employees_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `manager_notifications`
--
ALTER TABLE `manager_notifications`
  ADD CONSTRAINT `manager_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `outlets`
--
ALTER TABLE `outlets`
  ADD CONSTRAINT `fk_outlet_emp_code` FOREIGN KEY (`emp_code`) REFERENCES `employees` (`emp_code`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `outlet_products`
--
ALTER TABLE `outlet_products`
  ADD CONSTRAINT `fk_op_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_op_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payment_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payment_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `sales_invoices` (`invoice_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payment_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payment_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_products_subcategory` FOREIGN KEY (`subcategory_id`) REFERENCES `product_subcategories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_batches`
--
ALTER TABLE `product_batches`
  ADD CONSTRAINT `fk_batches_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_batches_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_batches_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_return_items`
--
ALTER TABLE `product_return_items`
  ADD CONSTRAINT `fk_return_item_batch` FOREIGN KEY (`batch_id`) REFERENCES `product_batches` (`batch_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_return_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_return_item_request` FOREIGN KEY (`return_request_id`) REFERENCES `product_return_requests` (`return_request_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_return_item_sales_item` FOREIGN KEY (`sales_item_id`) REFERENCES `sales_items` (`sales_item_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `product_return_requests`
--
ALTER TABLE `product_return_requests`
  ADD CONSTRAINT `fk_return_request_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_return_request_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `sales_invoices` (`invoice_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_return_request_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_return_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_return_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `product_subcategories`
--
ALTER TABLE `product_subcategories`
  ADD CONSTRAINT `fk_subcategories_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reorder_requests`
--
ALTER TABLE `reorder_requests`
  ADD CONSTRAINT `fk_reorder_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reorder_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reorder_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reorder_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reorder_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `sales_invoices`
--
ALTER TABLE `sales_invoices`
  ADD CONSTRAINT `fk_invoice_cashier` FOREIGN KEY (`cashier_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_invoice_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_invoice_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `sales_items`
--
ALTER TABLE `sales_items`
  ADD CONSTRAINT `fk_sales_item_batch` FOREIGN KEY (`batch_id`) REFERENCES `product_batches` (`batch_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sales_item_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `sales_invoices` (`invoice_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sales_item_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sales_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `stock_requests`
--
ALTER TABLE `stock_requests`
  ADD CONSTRAINT `fk_stock_request_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_stock_request_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_stock_request_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_stock_request_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `stock_transfers`
--
ALTER TABLE `stock_transfers`
  ADD CONSTRAINT `fk_transfer_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_transfer_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_transfer_dispatched_by` FOREIGN KEY (`dispatched_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_transfer_from_outlet` FOREIGN KEY (`from_outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_transfer_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_transfer_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_transfer_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_transfer_to_outlet` FOREIGN KEY (`to_outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
