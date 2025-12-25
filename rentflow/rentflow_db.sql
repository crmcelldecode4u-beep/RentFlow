-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2025 at 10:31 PM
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
-- Database: `rentflow_db`
--

-- --------------------------------------------------------

--
-- Stand-in structure for view `active_tenants_view`
-- (See below for the actual view)
--
CREATE TABLE `active_tenants_view` (
`tenant_id` int(11)
,`tenant_name` varchar(100)
,`phone_number` varchar(15)
,`building_name` varchar(100)
,`unit_name` varchar(50)
,`monthly_rent` decimal(10,2)
,`start_date` date
,`assignment_id` int(11)
);

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `activity_type` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_log`
--

INSERT INTO `activity_log` (`id`, `user_id`, `activity_type`, `description`, `ip_address`, `created_at`) VALUES
(1, 1, 'logout', 'User logged out', '::1', '2025-12-13 11:59:20'),
(2, 1, 'login', 'User logged in', '::1', '2025-12-13 12:06:51'),
(3, 1, 'logout', 'User logged out', '::1', '2025-12-13 12:12:41'),
(4, 1, 'login', 'User logged in', '::1', '2025-12-13 12:12:57'),
(5, 1, 'logout', 'User logged out', '::1', '2025-12-13 12:13:06'),
(6, 1, 'login', 'User logged in', '::1', '2025-12-13 12:15:49'),
(7, 1, 'login', 'User logged in', '::1', '2025-12-13 14:52:09'),
(8, 1, 'logout', 'User logged out', '::1', '2025-12-13 15:45:27'),
(9, 1, 'login', 'User logged in', '::1', '2025-12-13 15:45:36'),
(10, 1, 'logout', 'User logged out', '::1', '2025-12-13 15:50:47'),
(11, 1, 'login', 'User logged in', '::1', '2025-12-13 15:50:57'),
(12, 1, 'login', 'User logged in', '::1', '2025-12-13 17:13:59'),
(13, 1, 'login', 'User logged in', '::1', '2025-12-13 18:38:13'),
(14, 1, 'login', 'User logged in', '::1', '2025-12-13 19:14:27'),
(15, 1, 'login', 'User logged in', '::1', '2025-12-14 06:01:24'),
(16, 1, 'login', 'User logged in', '::1', '2025-12-14 07:45:10'),
(17, 1, 'login', 'User logged in', '::1', '2025-12-14 08:19:54'),
(18, 1, 'login', 'User logged in', '::1', '2025-12-14 09:11:30'),
(19, 1, 'login', 'User logged in', '::1', '2025-12-14 09:11:57'),
(20, 1, 'login', 'User logged in', '::1', '2025-12-14 09:22:41'),
(21, 1, 'login', 'User logged in', '::1', '2025-12-14 09:25:08'),
(22, 1, 'login', 'User logged in', '::1', '2025-12-14 09:31:12'),
(23, 1, 'login', 'User logged in', '::1', '2025-12-15 19:48:47'),
(24, 1, 'login', 'User logged in', '::1', '2025-12-17 15:38:24'),
(25, 1, 'logout', 'User logged out', '::1', '2025-12-17 21:08:14'),
(26, 1, 'login', 'User logged in', '::1', '2025-12-17 21:08:24');

-- --------------------------------------------------------

--
-- Table structure for table `bills`
--

CREATE TABLE `bills` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `bill_type` enum('Electricity','Water','Maintenance','Gas','Internet','Other') DEFAULT 'Electricity',
  `amount` decimal(10,2) NOT NULL,
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `status` enum('Pending','Paid','Overdue','Partially Paid') DEFAULT 'Pending',
  `bill_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `meter_reading_start` decimal(10,2) DEFAULT NULL,
  `meter_reading_end` decimal(10,2) DEFAULT NULL,
  `units_consumed` decimal(10,2) DEFAULT NULL,
  `rate_per_unit` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bills`
--

INSERT INTO `bills` (`id`, `assignment_id`, `bill_type`, `amount`, `amount_paid`, `status`, `bill_date`, `due_date`, `description`, `meter_reading_start`, `meter_reading_end`, `units_consumed`, `rate_per_unit`, `created_at`, `updated_at`) VALUES
(1, 1, 'Electricity', 1200.00, 1200.00, 'Paid', '2025-01-05', '2025-01-20', 'Electricity bill for January', 1000.00, 1150.00, 150.00, 8.00, '2025-12-13 11:22:17', '2025-12-13 11:22:17'),
(2, 2, 'Electricity', 1440.00, 1440.00, 'Paid', '2025-01-05', '2025-01-20', 'Electricity bill for January', 2000.00, 2180.00, 180.00, 8.00, '2025-12-13 11:22:17', '2025-12-13 11:22:17'),
(3, 1, 'Water', 300.00, 0.00, 'Pending', '2025-01-10', '2025-01-25', 'Water bill for January', NULL, NULL, NULL, NULL, '2025-12-13 11:22:17', '2025-12-13 11:22:17'),
(4, 4, 'Electricity', 800.00, 0.00, 'Pending', '2025-12-14', '2025-12-21', 'Electricity bill for December 2025', 100.00, 200.00, 100.00, 8.00, '2025-12-14 06:45:48', '2025-12-14 06:45:48'),
(5, 4, 'Electricity', 400.00, 0.00, 'Pending', '2025-12-14', '2025-12-21', 'Electricity bill for December 2025', 200.00, 250.00, 50.00, 8.00, '2025-12-14 06:52:48', '2025-12-14 06:52:48'),
(6, 4, 'Electricity', 320.00, 0.00, 'Pending', '2025-12-17', '2025-12-24', 'Electricity bill for December 2025', 250.00, 290.00, 40.00, 8.00, '2025-12-17 15:40:34', '2025-12-17 15:40:34');

-- --------------------------------------------------------

--
-- Table structure for table `buildings`
--

CREATE TABLE `buildings` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `city` varchar(50) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `total_units` int(11) DEFAULT 0,
  `description` text DEFAULT NULL,
  `owner_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `buildings`
--

INSERT INTO `buildings` (`id`, `name`, `address`, `city`, `state`, `pincode`, `total_units`, `description`, `owner_id`, `created_at`, `updated_at`) VALUES
(1, 'Green Valley Apartments', '123 MG Road, Near City Mall', 'Bangalore', 'Karnataka', '560001', 12, NULL, 1, '2025-12-13 11:22:13', '2025-12-13 11:22:13'),
(2, 'Sunshine Plaza', '45 Park Street, Commercial Area', 'Bangalore', 'Karnataka', '560002', 8, NULL, 1, '2025-12-13 11:22:13', '2025-12-13 11:22:13'),
(3, 'Old Building', 'Chotki Nawada Near GBPM College', 'Gaya', 'Bihar', '823002', 0, NULL, 1, '2025-12-13 11:22:13', '2025-12-13 11:22:13'),
(4, 'New Building', 'Chotki Nawada Near Leprosy Hospital', 'Gaya', 'Bihar', '823001', 11, NULL, 1, '2025-12-13 11:22:13', '2025-12-13 11:22:13'),
(6, 'Test', 'address', 'gaya', 'bihar', '12345', 2, '', 1, '2025-12-13 16:34:52', '2025-12-13 16:34:52');

-- --------------------------------------------------------

--
-- Table structure for table `owners`
--

CREATE TABLE `owners` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone_number` varchar(15) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `owners`
--

INSERT INTO `owners` (`id`, `username`, `password`, `full_name`, `email`, `phone_number`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin123', 'Deepak', 'admin@rentflow.com', '7603005827', '2025-12-13 11:22:13', '2025-12-13 11:22:13');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('Cash','Online','UPI','Cheque','Bank Transfer','In Kind') DEFAULT 'Cash',
  `transaction_id` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `assignment_id`, `tenant_id`, `payment_date`, `amount`, `payment_method`, `transaction_id`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2025-01-05', 16200.00, 'UPI', 'UPI2025010512345', 'Rent + Electricity for January', '2025-12-13 11:22:18', '2025-12-13 11:22:18'),
(2, 2, 2, '2024-12-05', 16000.00, 'Online', 'TXN2024120567890', 'December rent', '2025-12-13 11:22:18', '2025-12-13 11:22:18'),
(3, 2, 2, '2025-01-05', 17440.00, 'Online', 'TXN2025010598765', 'January rent + electricity', '2025-12-13 11:22:18', '2025-12-13 11:22:18'),
(5, 4, 5, '2025-12-14', 1200.00, 'Cash', '', '', '2025-12-14 08:11:11', '2025-12-14 08:11:11');

-- --------------------------------------------------------

--
-- Table structure for table `payment_allocations`
--

CREATE TABLE `payment_allocations` (
  `id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `item_type` enum('RENT','BILL') NOT NULL,
  `item_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `item_total_amount` decimal(10,2) NOT NULL COMMENT 'Original rent/bill total amount',
  `item_description` varchar(255) DEFAULT NULL COMMENT 'Description of what this is for',
  `month_start` date DEFAULT NULL COMMENT 'Rent period start date',
  `month_end` date DEFAULT NULL COMMENT 'Rent period end date',
  `bill_type` enum('Electricity','Water','Maintenance','Gas','Internet','Other') DEFAULT NULL COMMENT 'Type of bill',
  `due_date` date DEFAULT NULL COMMENT 'Original due date',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Enhanced payment allocations with complete item details for receipts and reports';

--
-- Dumping data for table `payment_allocations`
--

INSERT INTO `payment_allocations` (`id`, `payment_id`, `item_type`, `item_id`, `amount`, `item_total_amount`, `item_description`, `month_start`, `month_end`, `bill_type`, `due_date`, `created_at`) VALUES
(1, 1, 'RENT', 1, 15000.00, 15000.00, 'Rent for January 2025', '2025-01-01', '2025-01-31', NULL, '2025-01-05', '2025-12-13 11:22:18'),
(2, 1, 'BILL', 1, 1200.00, 1200.00, 'Electricity bill for January', NULL, NULL, 'Electricity', '2025-01-20', '2025-12-13 11:22:18'),
(3, 2, 'RENT', 3, 16000.00, 16000.00, 'Rent for December 2024', '2024-12-01', '2024-12-31', NULL, '2024-12-05', '2025-12-13 11:22:18'),
(4, 3, 'RENT', 4, 16000.00, 16000.00, 'Rent for January 2025', '2025-01-01', '2025-01-31', NULL, '2025-01-05', '2025-12-13 11:22:18'),
(5, 3, 'BILL', 2, 1440.00, 1440.00, 'Electricity bill for January', NULL, NULL, 'Electricity', '2025-01-20', '2025-12-13 11:22:18');

--
-- Triggers `payment_allocations`
--
DELIMITER $$
CREATE TRIGGER `update_bill_status` AFTER INSERT ON `payment_allocations` FOR EACH ROW BEGIN
    IF NEW.item_type = 'BILL' THEN
        UPDATE bills 
        SET 
            amount_paid = COALESCE((
                SELECT SUM(amount) 
                FROM payment_allocations 
                WHERE item_type = 'BILL' AND item_id = NEW.item_id
            ), 0),
            status = CASE 
                WHEN COALESCE((
                    SELECT SUM(amount) 
                    FROM payment_allocations 
                    WHERE item_type = 'BILL' AND item_id = NEW.item_id
                ), 0) >= amount THEN 'Paid'
                WHEN COALESCE((
                    SELECT SUM(amount) 
                    FROM payment_allocations 
                    WHERE item_type = 'BILL' AND item_id = NEW.item_id
                ), 0) > 0 THEN 'Partially Paid'
                WHEN due_date < CURDATE() THEN 'Overdue'
                ELSE 'Pending'
            END
        WHERE id = NEW.item_id;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `update_rent_status` AFTER INSERT ON `payment_allocations` FOR EACH ROW BEGIN
    IF NEW.item_type = 'RENT' THEN
        UPDATE rent_items 
        SET 
            amount_paid = COALESCE((
                SELECT SUM(amount) 
                FROM payment_allocations 
                WHERE item_type = 'RENT' AND item_id = NEW.item_id
            ), 0),
            status = CASE 
                WHEN COALESCE((
                    SELECT SUM(amount) 
                    FROM payment_allocations 
                    WHERE item_type = 'RENT' AND item_id = NEW.item_id
                ), 0) >= amount THEN 'Paid'
                WHEN COALESCE((
                    SELECT SUM(amount) 
                    FROM payment_allocations 
                    WHERE item_type = 'RENT' AND item_id = NEW.item_id
                ), 0) > 0 THEN 'Partially Paid'
                WHEN due_date < CURDATE() THEN 'Overdue'
                ELSE 'Pending'
            END
        WHERE id = NEW.item_id;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Stand-in structure for view `rent_collection_summary`
-- (See below for the actual view)
--
CREATE TABLE `rent_collection_summary` (
`assignment_id` int(11)
,`tenant_name` varchar(100)
,`building_name` varchar(100)
,`unit_name` varchar(50)
,`total_rent_due` decimal(32,2)
,`total_rent_paid` decimal(32,2)
,`rent_balance` decimal(33,2)
,`overdue_count` bigint(21)
,`pending_count` bigint(21)
);

-- --------------------------------------------------------

--
-- Table structure for table `rent_items`
--

CREATE TABLE `rent_items` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `month_start` date NOT NULL,
  `month_end` date NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `status` enum('Pending','Paid','Overdue','Partially Paid') DEFAULT 'Pending',
  `due_date` date DEFAULT NULL,
  `description` varchar(255) DEFAULT 'Monthly Rent',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rent_items`
--

INSERT INTO `rent_items` (`id`, `assignment_id`, `month_start`, `month_end`, `amount`, `amount_paid`, `status`, `due_date`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, '2025-01-01', '2025-01-31', 15000.00, 15000.00, 'Paid', '2025-01-05', 'Rent for January 2025', '2025-12-13 11:22:16', '2025-12-13 11:22:16'),
(2, 1, '2025-02-01', '2025-02-28', 15000.00, 0.00, 'Pending', '2025-02-05', 'Rent for February 2025', '2025-12-13 11:22:16', '2025-12-13 11:22:16'),
(3, 2, '2024-12-01', '2024-12-31', 16000.00, 16000.00, 'Paid', '2024-12-05', 'Rent for December 2024', '2025-12-13 11:22:16', '2025-12-13 11:22:16'),
(4, 2, '2025-01-01', '2025-01-31', 16000.00, 16000.00, 'Paid', '2025-01-05', 'Rent for January 2025', '2025-12-13 11:22:16', '2025-12-13 11:22:16'),
(5, 3, '2025-01-15', '2025-02-14', 25000.00, 0.00, 'Pending', '2025-01-20', 'Rent for January 2025', '2025-12-13 11:22:16', '2025-12-13 11:22:16'),
(6, 4, '2025-12-14', '2025-12-31', 15000.00, 0.00, 'Pending', '2025-12-05', 'Monthly Rent - December 2025', '2025-12-13 19:00:44', '2025-12-13 19:00:44');

-- --------------------------------------------------------

--
-- Table structure for table `tenants`
--

CREATE TABLE `tenants` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `father_name` varchar(100) DEFAULT NULL,
  `phone_number` varchar(15) NOT NULL,
  `alternate_phone` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `permanent_address` text DEFAULT NULL,
  `id_proof_type` enum('Aadhar','PAN','Voter ID','Driving License','Passport','Ration Card','Other') DEFAULT 'Aadhar',
  `id_proof_number` varchar(50) DEFAULT NULL,
  `id_proof_file` varchar(255) DEFAULT NULL,
  `tenant_status` enum('New','Active','Inactive','Blacklisted') DEFAULT 'Active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tenants`
--

INSERT INTO `tenants` (`id`, `full_name`, `father_name`, `phone_number`, `alternate_phone`, `email`, `permanent_address`, `id_proof_type`, `id_proof_number`, `id_proof_file`, `tenant_status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'Rajesh Kumar', 'Mohan Kumar', '9876543211', NULL, 'rajesh@example.com', 'Village Rampur, District Patna, Bihar', 'Aadhar', '1234-5678-9012', NULL, 'Active', NULL, '2025-12-13 11:22:15', '2025-12-13 11:22:15'),
(2, 'Priya Sharma', 'Vijay Sharma', '9876543212', NULL, 'priya@example.com', 'House No 45, Sector 12, Noida, UP', 'PAN', 'ABCDE1234F', NULL, 'Active', NULL, '2025-12-13 11:22:15', '2025-12-13 11:22:15'),
(3, 'Amit Patel', 'Ramesh Patel', '9876543213', NULL, 'amit@example.com', 'Plot 67, Gandhi Nagar, Ahmedabad, Gujarat', 'Voter ID', 'VOT1234567', NULL, 'Active', NULL, '2025-12-13 11:22:15', '2025-12-13 11:22:15'),
(5, 'Khushbu', 'Om', '7603005827', '88092352413', '', '', 'Aadhar', '1234567890', NULL, 'Active', '', '2025-12-13 18:32:44', '2025-12-13 18:39:35'),
(6, 'test', 'tette', 'gggg', 'ggg', 'ggeg@test.com', '', 'Aadhar', '', NULL, 'Blacklisted', '', '2025-12-13 18:59:42', '2025-12-13 19:01:56');

-- --------------------------------------------------------

--
-- Table structure for table `units`
--

CREATE TABLE `units` (
  `id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL,
  `unit_name` varchar(50) NOT NULL,
  `unit_type` enum('Room','Shop','Flat','Office') DEFAULT 'Room',
  `floor` varchar(20) DEFAULT NULL,
  `size_sqft` decimal(10,2) DEFAULT NULL,
  `monthly_rent` decimal(10,2) NOT NULL DEFAULT 0.00,
  `security_deposit` decimal(10,2) DEFAULT 0.00,
  `status` enum('Vacant','Occupied','Under Maintenance') DEFAULT 'Vacant',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `units`
--

INSERT INTO `units` (`id`, `building_id`, `unit_name`, `unit_type`, `floor`, `size_sqft`, `monthly_rent`, `security_deposit`, `status`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'A-101', 'Flat', 'Ground Floor', 850.00, 15000.00, 30000.00, 'Occupied', NULL, '2025-12-13 11:22:14', '2025-12-13 19:00:44'),
(2, 1, 'A-102', 'Flat', 'Ground Floor', 850.00, 15000.00, 30000.00, 'Occupied', NULL, '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(3, 1, 'A-201', 'Flat', 'First Floor', 900.00, 16000.00, 32000.00, 'Vacant', NULL, '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(4, 1, 'A-202', 'Flat', 'First Floor', 900.00, 16000.00, 32000.00, 'Occupied', NULL, '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(5, 2, 'Shop-1', 'Shop', 'Ground Floor', 450.00, 25000.00, 50000.00, 'Occupied', NULL, '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(6, 2, 'Shop-2', 'Shop', 'Ground Floor', 450.00, 25000.00, 50000.00, 'Vacant', NULL, '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(7, 4, 'NB-G1', 'Shop', 'Ground Floor (0)', NULL, 0.00, 0.00, 'Occupied', 'Shop Only without water and electricity', '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(8, 4, 'NB-G2', 'Room', 'Ground Floor (0)', NULL, 0.00, 0.00, 'Vacant', 'Single Room only with Access to Common Hall and Common Bathroom', '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(9, 4, 'NB-G3', 'Room', 'Ground Floor (0)', NULL, 0.00, 0.00, 'Occupied', 'Single Room with Kitchen with Access to Common Hall and Common Bathroom', '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(10, 4, 'NB-G4', 'Room', 'Ground Floor (0)', NULL, 0.00, 0.00, 'Occupied', 'Single Room only with Access to Common Hall and Common Bathroom', '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(11, 4, 'NB-1F1', 'Flat', 'First Floor (1)', NULL, 0.00, 0.00, 'Vacant', '2RK Bathroom may be used by 1F2', '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(12, 4, 'NB-1F2', 'Room', 'First Floor (1)', NULL, 0.00, 0.00, 'Vacant', 'Single Room with Access to 1F1 or 1F3 Bathroom', '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(13, 4, 'NB-1F3', 'Flat', 'First Floor (1)', NULL, 0.00, 0.00, 'Vacant', '2RK Bathroom may be used by 1F2', '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(14, 4, 'NB-2F1', 'Flat', 'Second Floor (2)', NULL, 0.00, 0.00, 'Vacant', '2RK Bathroom may be used by 2F2', '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(15, 4, 'NB-2F2', 'Room', 'Second Floor (2)', NULL, 0.00, 0.00, 'Vacant', 'Single Room with Access to 2F1 or 2F3 Bathroom', '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(16, 4, 'NB-2F3', 'Flat', 'Second Floor (2)', NULL, 0.00, 0.00, 'Vacant', '2RK Bathroom may be used by 2F2', '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(17, 4, 'NB-3F1', 'Room', 'Third Floor (3)', NULL, 0.00, 0.00, 'Vacant', '1 Room with 1 personal Bathroom', '2025-12-13 11:22:14', '2025-12-13 11:22:14'),
(19, 6, 'Unit Name', 'Room', '5', 1500.00, 2000.00, 2000.00, 'Vacant', 'For Demo Only', '2025-12-13 16:47:29', '2025-12-13 16:47:29');

-- --------------------------------------------------------

--
-- Table structure for table `unit_assignments`
--

CREATE TABLE `unit_assignments` (
  `id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `monthly_rent` decimal(10,2) NOT NULL,
  `security_deposit` decimal(10,2) DEFAULT 0.00,
  `agreement_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `unit_assignments`
--

INSERT INTO `unit_assignments` (`id`, `building_id`, `unit_id`, `tenant_id`, `start_date`, `end_date`, `monthly_rent`, `security_deposit`, `agreement_notes`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 1, '2025-01-01', NULL, 15000.00, 30000.00, 'Agreement for 11 months', '2025-12-13 11:22:15', '2025-12-13 11:22:15'),
(2, 1, 4, 2, '2024-12-01', NULL, 16000.00, 32000.00, 'Family of 4 members', '2025-12-13 11:22:15', '2025-12-13 11:22:15'),
(3, 2, 5, 3, '2025-01-15', NULL, 25000.00, 50000.00, 'Electronics shop', '2025-12-13 11:22:15', '2025-12-13 11:22:15'),
(4, 1, 1, 5, '2025-12-14', NULL, 15000.00, 30000.00, '', '2025-12-13 19:00:44', '2025-12-13 19:00:44');

-- --------------------------------------------------------

--
-- Structure for view `active_tenants_view`
--
DROP TABLE IF EXISTS `active_tenants_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `active_tenants_view`  AS SELECT `t`.`id` AS `tenant_id`, `t`.`full_name` AS `tenant_name`, `t`.`phone_number` AS `phone_number`, `b`.`name` AS `building_name`, `u`.`unit_name` AS `unit_name`, `ua`.`monthly_rent` AS `monthly_rent`, `ua`.`start_date` AS `start_date`, `ua`.`id` AS `assignment_id` FROM (((`tenants` `t` join `unit_assignments` `ua` on(`t`.`id` = `ua`.`tenant_id`)) join `units` `u` on(`ua`.`unit_id` = `u`.`id`)) join `buildings` `b` on(`ua`.`building_id` = `b`.`id`)) WHERE `ua`.`end_date` is null ;

-- --------------------------------------------------------

--
-- Structure for view `rent_collection_summary`
--
DROP TABLE IF EXISTS `rent_collection_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `rent_collection_summary`  AS SELECT `ua`.`id` AS `assignment_id`, `t`.`full_name` AS `tenant_name`, `b`.`name` AS `building_name`, `u`.`unit_name` AS `unit_name`, coalesce(sum(`ri`.`amount`),0) AS `total_rent_due`, coalesce(sum(`ri`.`amount_paid`),0) AS `total_rent_paid`, coalesce(sum(`ri`.`amount`),0) - coalesce(sum(`ri`.`amount_paid`),0) AS `rent_balance`, count(case when `ri`.`status` = 'Overdue' then 1 end) AS `overdue_count`, count(case when `ri`.`status` = 'Pending' then 1 end) AS `pending_count` FROM ((((`unit_assignments` `ua` join `tenants` `t` on(`ua`.`tenant_id` = `t`.`id`)) join `units` `u` on(`ua`.`unit_id` = `u`.`id`)) join `buildings` `b` on(`ua`.`building_id` = `b`.`id`)) left join `rent_items` `ri` on(`ua`.`id` = `ri`.`assignment_id`)) WHERE `ua`.`end_date` is null GROUP BY `ua`.`id`, `t`.`full_name`, `b`.`name`, `u`.`unit_name` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_type` (`activity_type`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `bills`
--
ALTER TABLE `bills`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_assignment` (`assignment_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_bill_date` (`bill_date`),
  ADD KEY `idx_due_date` (`due_date`),
  ADD KEY `idx_bill_type` (`bill_type`);

--
-- Indexes for table `buildings`
--
ALTER TABLE `buildings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_owner` (`owner_id`),
  ADD KEY `idx_name` (`name`);

--
-- Indexes for table `owners`
--
ALTER TABLE `owners`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_username` (`username`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_assignment` (`assignment_id`),
  ADD KEY `idx_tenant` (`tenant_id`),
  ADD KEY `idx_payment_date` (`payment_date`);

--
-- Indexes for table `payment_allocations`
--
ALTER TABLE `payment_allocations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payment` (`payment_id`),
  ADD KEY `idx_item` (`item_type`,`item_id`),
  ADD KEY `idx_month` (`month_start`,`month_end`),
  ADD KEY `idx_bill_type` (`bill_type`);

--
-- Indexes for table `rent_items`
--
ALTER TABLE `rent_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_assignment` (`assignment_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_due_date` (`due_date`),
  ADD KEY `idx_month` (`month_start`,`month_end`);

--
-- Indexes for table `tenants`
--
ALTER TABLE `tenants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_phone` (`phone_number`),
  ADD KEY `idx_name` (`full_name`),
  ADD KEY `idx_status` (`tenant_status`);

--
-- Indexes for table `units`
--
ALTER TABLE `units`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_building` (`building_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_unit_name` (`unit_name`);

--
-- Indexes for table `unit_assignments`
--
ALTER TABLE `unit_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `building_id` (`building_id`),
  ADD KEY `idx_unit` (`unit_id`),
  ADD KEY `idx_tenant` (`tenant_id`),
  ADD KEY `idx_dates` (`start_date`,`end_date`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `bills`
--
ALTER TABLE `bills`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `buildings`
--
ALTER TABLE `buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `owners`
--
ALTER TABLE `owners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payment_allocations`
--
ALTER TABLE `payment_allocations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `rent_items`
--
ALTER TABLE `rent_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tenants`
--
ALTER TABLE `tenants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `units`
--
ALTER TABLE `units`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `unit_assignments`
--
ALTER TABLE `unit_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD CONSTRAINT `activity_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `owners` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bills`
--
ALTER TABLE `bills`
  ADD CONSTRAINT `bills_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `unit_assignments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `buildings`
--
ALTER TABLE `buildings`
  ADD CONSTRAINT `buildings_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `unit_assignments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payment_allocations`
--
ALTER TABLE `payment_allocations`
  ADD CONSTRAINT `payment_allocations_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rent_items`
--
ALTER TABLE `rent_items`
  ADD CONSTRAINT `rent_items_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `unit_assignments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `units`
--
ALTER TABLE `units`
  ADD CONSTRAINT `units_ibfk_1` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `unit_assignments`
--
ALTER TABLE `unit_assignments`
  ADD CONSTRAINT `unit_assignments_ibfk_1` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `unit_assignments_ibfk_2` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `unit_assignments_ibfk_3` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
