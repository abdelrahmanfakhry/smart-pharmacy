-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 09, 2026 at 02:09 PM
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
-- Database: `software_engg`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `image_name` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `image_path`, `image_name`, `description`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'General Medicines', 'general_purpose', 'general_purpose_meds.jpg', 'general_purpose_meds.jpg', 'Pain relief, cold, fever and daily essentials.', 1, 1, '2026-03-07 17:45:39'),
(2, 'Personal Care', 'personal_care', 'toothbrush-soap-bath-bomb-pink-salt-cosmetics-products-white-background_23-2147818067.jpg', 'toothbrush-soap-bath-bomb-pink-salt-cosmetics-products-white-background_23-2147818067.jpg', 'Hair, skin and hygiene care products.', 2, 1, '2026-03-07 17:45:39'),
(3, 'Medical Equipment', 'medical_equipments', 'medical equipments.jpg', 'medical equipments.jpg', 'Thermometers, masks and monitoring tools.', 3, 1, '2026-03-07 17:45:39'),
(4, 'Health Condition Based', 'health_conditions', 'hands-cardiology_23-2147661828.jpg', 'hands-cardiology_23-2147661828.jpg', 'Products grouped by specific health needs.', 4, 1, '2026-03-07 17:45:39'),
(5, 'Homeopathy', 'homeopathy', 'medical-treatment_23-2148108989.jpg', 'medical-treatment_23-2148108989.jpg', 'Alternative care and homeopathy products.', 5, 1, '2026-03-07 17:45:39'),
(7, 'Wellness Essentials', 'wellness_essentials', 'ss-pharmaceuticals-pills-drugs-medical-health.jpg', NULL, 'Daily wellness picks, supplements and routine essentials.', 6, 1, '2026-03-07 18:15:31');

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `c_email` varchar(120) NOT NULL,
  `c_username` varchar(80) NOT NULL,
  `c_fname` varchar(80) NOT NULL,
  `c_lname` varchar(80) NOT NULL,
  `c_password` varchar(120) NOT NULL,
  `c_address` varchar(255) DEFAULT NULL,
  `c_phnno` varchar(25) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `zip_code` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`c_email`, `c_username`, `c_fname`, `c_lname`, `c_password`, `c_address`, `c_phnno`, `city`, `country`, `zip_code`, `created_at`) VALUES
('demo@smartpharmacy.com', 'demo_user', 'Demo', 'User', '123456', '8 Nasr Street', '01011111111', 'Cairo', 'Egypt', '11765', '2026-03-07 13:27:23'),
('sara@test.com', 'sara', 'Sara', 'Mahmoud', '123456', '12 University St', '01022222222', 'Mansoura', 'Egypt', '35516', '2026-03-07 13:27:23');

-- --------------------------------------------------------

--
-- Table structure for table `diseases`
--

CREATE TABLE `diseases` (
  `dis_id` int(11) NOT NULL,
  `disease` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `diseases`
--

INSERT INTO `diseases` (`dis_id`, `disease`) VALUES
(1, 'Common Cold'),
(2, 'Viral Fever'),
(3, 'Flu'),
(4, 'Sinus Infection');

-- --------------------------------------------------------

--
-- Table structure for table `editorial`
--

CREATE TABLE `editorial` (
  `id` int(11) NOT NULL,
  `a_name` varchar(255) NOT NULL,
  `a_ct` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `editorial`
--

INSERT INTO `editorial` (`id`, `a_name`, `a_ct`, `created_at`) VALUES
(1, 'How to Store Medicines Safely', 'Keep medicines away from direct sunlight and heat. Check expiry dates regularly and keep tablets in dry conditions.', '2026-03-07 13:27:23'),
(2, 'When to Visit a Doctor', 'If symptoms persist or become severe, contact a healthcare professional instead of relying on self-medication.', '2026-03-07 13:27:23');

-- --------------------------------------------------------

--
-- Table structure for table `medical_info`
--

CREATE TABLE `medical_info` (
  `id` int(11) NOT NULL,
  `cust_id` varchar(120) NOT NULL,
  `ongoing_meds` varchar(255) DEFAULT NULL,
  `medical_cond` varchar(255) DEFAULT NULL,
  `allergies` varchar(255) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `weight` decimal(6,2) DEFAULT NULL,
  `height` decimal(6,2) DEFAULT NULL,
  `blood_grp` varchar(10) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medical_info`
--

INSERT INTO `medical_info` (`id`, `cust_id`, `ongoing_meds`, `medical_cond`, `allergies`, `age`, `weight`, `height`, `blood_grp`, `created_at`) VALUES
(1, 'demo@smartpharmacy.com', 'Vitamin C', 'Seasonal flu', 'paracetamol', 24, 62.50, 168.00, 'A+', '2026-03-07 13:27:23'),
(2, 'sara@test.com', 'None', 'Migraine', 'menthol', 22, 55.00, 165.00, 'O+', '2026-03-07 13:27:23');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `cust_id` varchar(120) NOT NULL,
  `customer_name` varchar(200) NOT NULL,
  `address` varchar(500) NOT NULL,
  `date` timestamp NOT NULL DEFAULT current_timestamp(),
  `order_no` bigint(20) NOT NULL,
  `total` decimal(10,3) NOT NULL DEFAULT 0.000,
  `item_name` varchar(200) NOT NULL,
  `price` decimal(10,3) NOT NULL DEFAULT 0.000,
  `qty` int(11) NOT NULL DEFAULT 1,
  `total_price` decimal(10,3) NOT NULL DEFAULT 0.000,
  `pid` varchar(20) NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'pending',
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `cust_id`, `customer_name`, `address`, `date`, `order_no`, `total`, `item_name`, `price`, `qty`, `total_price`, `pid`, `status`, `updated_at`) VALUES
(1, 'demo@smartpharmacy.com', 'Demo User', '8 Nasr Street', '2026-03-01 08:30:00', 500001, 128.000, 'Calpol 650 mg tablet', 30.000, 2, 60.000, 'p101', 'pending', '2026-03-07 23:44:01'),
(2, 'demo@smartpharmacy.com', 'Demo User', '8 Nasr Street', '2026-03-01 08:30:00', 500001, 128.000, 'Dabur Honitus Herbal Remedy', 98.000, 1, 98.000, 'p101', 'pending', '2026-03-07 23:44:01'),
(3, 'sara@test.com', 'Sara Mahmoud', '12 University St', '2026-03-03 13:45:00', 500002, 270.000, 'Dabur Almond Shampoo', 270.000, 1, 270.000, 'p103', 'pending', '2026-03-07 23:44:01'),
(4, 'demo@smartpharmacy.com', 'Demo User', '8 Nasr Street', '2026-03-07 21:10:49', 2026030790, 30.000, 'Calpol 650 mg tablet', 30.000, 1, 30.000, 'p101', 'pending', '2026-03-07 23:44:01'),
(5, 'demo@smartpharmacy.com', 'Demo User', '8 Nasr Street', '2026-03-07 21:10:49', 2026030790, 370.000, 'Vicks Cough Drops Honey Flavour', 185.000, 2, 370.000, 'p101', 'confirmed', '2026-03-07 23:46:50'),
(6, 'demo@smartpharmacy.com', 'Demo User', '8 Nasr Street', '2026-03-08 00:24:27', 2026030837, 60.000, 'Calpol 650 mg tablet', 30.000, 2, 60.000, 'p101', 'pending', '2026-03-08 00:24:27'),
(7, 'demo@smartpharmacy.com', 'Demo User', '8 Nasr Street', '2026-03-08 21:34:45', 2026030863, 468.000, 'Scalpe Plus Expert Anti Dandruff Shampoo', 234.000, 2, 468.000, 'p101', 'pending', '2026-03-08 21:34:45');

-- --------------------------------------------------------

--
-- Table structure for table `pharmacy`
--

CREATE TABLE `pharmacy` (
  `p_id` varchar(20) NOT NULL,
  `p_username` varchar(80) NOT NULL,
  `p_name` varchar(120) NOT NULL,
  `p_email` varchar(120) NOT NULL,
  `p_password` varchar(120) NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `p_address` varchar(255) DEFAULT NULL,
  `p_city` varchar(100) DEFAULT NULL,
  `p_zipcode` varchar(20) DEFAULT NULL,
  `p_phno` varchar(25) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `maps_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pharmacy`
--

INSERT INTO `pharmacy` (`p_id`, `p_username`, `p_name`, `p_email`, `p_password`, `is_admin`, `p_address`, `p_city`, `p_zipcode`, `p_phno`, `latitude`, `longitude`, `maps_url`, `created_at`) VALUES
('p101', 'medicare_hub', 'Medicare Hub Pharmacy', 'pharmacy@smartpharmacy.com', '123456', 0, '15 Tahrir Street', 'Cairo', '11511', '01000000001', 30.27107840, 31.51953920, 'https://www.google.com/maps?q=30.27107840,31.51953920', '2026-03-07 13:27:23'),
('p102', 'health_plus', 'Health Plus Pharmacy', 'healthplus@smartpharmacy.com', '123456', 0, '22 Sea Road', 'Alexandria', '21500', '01000000002', NULL, NULL, NULL, '2026-03-07 13:27:23'),
('p103', 'care_first', 'Care First Pharmacy', 'carefirst@smartpharmacy.com', '123456', 0, '7 El Gomhoria St', 'Mansoura', '35511', '01000000003', NULL, NULL, NULL, '2026-03-07 13:27:23'),
('p999', 'admin_panel', 'Smart Pharmacy Admin', 'admin@smartpharmacy.com', '123456', 1, 'Admin Office', 'Cairo', '11511', '01099999999', NULL, NULL, NULL, '2026-03-08 21:56:10');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` varchar(12) NOT NULL,
  `pharmacy_id` varchar(20) NOT NULL DEFAULT 'p101',
  `med_name` varchar(150) NOT NULL,
  `med_qty_type` varchar(100) NOT NULL,
  `med_qty` int(11) NOT NULL DEFAULT 0,
  `med_type` varchar(80) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `company` varchar(150) NOT NULL,
  `chemicals` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `mfd_date` date DEFAULT NULL,
  `category` varchar(100) NOT NULL,
  `image_name` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `pharmacy_id`, `med_name`, `med_qty_type`, `med_qty`, `med_type`, `price`, `company`, `chemicals`, `description`, `mfd_date`, `category`, `image_name`) VALUES
('m101', 'p101', 'Dabur Honitus Herbal Remedy', 'bottle of 200 ml syrup', 40, 'syrup', 98.00, 'Dabur India Ltd.', 'Tulsi, Yashti, Kantakari, Banaphsa, Shunthi, Pippali, Vasa', 'Herbal syrup for cough and throat irritation.', '2020-10-16', 'general_purpose', 'image1.jpg'),
('m102', 'p101', 'Himalaya Respiratory Wellness Tulsi Syrup', 'bottle of 200 ml syrup', 28, 'syrup', 90.00, 'Himalaya', 'Tulsi blend', 'Supportive syrup for seasonal cold and cough.', '2020-10-16', 'general_purpose', 'image2.jpg'),
('m103', 'p101', 'Crocin Cold And Flu Max', 'strip of 10 tablets', 18, 'tablets', 65.00, 'GSK', 'paracetamol, caffeine, phenylephrine', 'Tablet for cold, headache and fever relief.', '2020-10-10', 'general_purpose', 'crocin-cold-flu-max-tablet.jpg'),
('m104', 'p101', 'Vicks Cough Drops Honey Flavour', 'jar of 190 lozenges', 33, 'lozenges', 185.00, 'Procter and Gamble', 'menthol, eucalyptus oil', 'Lozenges for cough soothing.', '2020-10-12', 'general_purpose', 'image4.jpg'),
('m105', 'p101', 'Calpol 650 mg tablet', 'strip of 15 tablets', 14, 'tablets', 30.00, 'GlaxoSmithKline Pharmaceuticals Ltd', 'paracetamol', 'Pain relief and fever reducer.', '2020-10-08', 'general_purpose', 'image5.jpg'),
('m106', 'p101', 'Parachute Coconut Hair Oil', 'bottle of 600 ml', 25, 'oil', 225.00, 'Marico Ltd', 'coconut', 'Hair oil enriched with vitamin E.', '2020-10-08', 'personal_care', 'pc1.jpg'),
('m107', 'p101', 'Scalpe Plus Expert Anti Dandruff Shampoo', 'bottle of 75 ml', 21, 'shampoo', 234.00, 'Glenmark Pharmaceuticals Ltd', 'Ketoconazole', 'Used in treatment of dandruff.', '2020-10-01', 'personal_care', 'pc2.jpg'),
('m108', 'p101', 'Dr Juneja Cough Rahat Ayurvedic Syrup', 'bottle of 100 ml', 17, 'syrup', 93.00, 'Divisa Herbal Care Pvt Ltd', 'Herbal extract blend', 'Helps in treatment of cough and congestion.', '2020-10-08', 'general_purpose', 'image5.png'),
('m109', 'p102', 'Dencorub Menthol Gel', '220 g tub', 12, 'gel', 150.00, 'Dencorub', 'menthol, methylsalicylate, camphor', 'Pain relief gel.', '2020-08-14', 'general_purpose', 'deno.jpg'),
('m110', 'p102', 'Eucalyptus Oil', '250 ml bottle', 19, 'essential oil', 98.00, 'Nilgiri', 'Eucalyptus essential oil', 'Antiseptic and aromatic oil.', '2020-09-11', 'personal_care', 'euca.jpg'),
('m111', 'p102', 'Dispirin Tablets', '300 mg strip', 26, 'tablet', 56.00, 'Dispirin', 'NSAID', 'Reduction of temperature in feverishness and colds.', '2020-06-17', 'general_purpose', 'dis.jpg'),
('m112', 'p103', 'Mucosolvan', '100 ml bottle', 31, 'syrup', 112.00, 'Mucosolvan', 'Ambroxol hydrochloride', 'Helps treat cough with phlegm.', '2020-10-01', 'general_purpose', 'muco.png'),
('m113', 'p103', 'Dabur Almond Shampoo', '350 ml bottle', 22, 'shampoo', 270.00, 'Dabur', 'Almond extract', 'Strengthens hair fibres.', '2020-10-09', 'personal_care', 'dabsh.jpg'),
('m114', 'p103', 'Boroplus Cream', '40 ml tube', 29, 'cream', 68.00, 'Boro Plus', 'Natural herbs', 'Antiseptic and moisturising cream.', '2020-10-01', 'personal_care', 'boro.jpg'),
('m115', 'p101', 'Pulse Oximeter', 'single device', 9, 'device', 799.00, 'HealthTrack', 'digital sensor', 'Portable oxygen saturation monitor.', '2023-06-01', 'medical_equipments', 'image6.jpg'),
('m116', 'p102', 'Infrared Thermometer', 'single device', 7, 'device', 950.00, 'MediTemp', 'infrared sensor', 'Non-contact body thermometer.', '2023-08-10', 'medical_equipments', 'ther.jpg'),
('m117', 'p103', 'Surgical Mask Pack', 'pack of 50 masks', 50, 'mask', 120.00, 'SafeCare', '3-ply fabric', 'Disposable protective masks.', '2023-04-15', 'medical_equipments', 'mask.jpg');

--
-- Triggers `products`
--
DELIMITER $$
CREATE TRIGGER `trg_products_before_insert` BEFORE INSERT ON `products` FOR EACH ROW BEGIN
    DECLARE next_num INT;
    IF NEW.id IS NULL OR NEW.id = '' THEN
        SELECT COALESCE(MAX(CAST(SUBSTRING(id, 2) AS UNSIGNED)), 100) + 1 INTO next_num FROM products;
        SET NEW.id = CONCAT('m', next_num);
    END IF;
    IF NEW.pharmacy_id IS NULL OR NEW.pharmacy_id = '' THEN
        SET NEW.pharmacy_id = 'p101';
    END IF;
    IF NEW.med_qty IS NULL THEN
        SET NEW.med_qty = 0;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Stand-in structure for view `products2`
-- (See below for the actual view)
--
CREATE TABLE `products2` (
`id` varchar(12)
,`pharmacy_id` varchar(20)
,`med_name` varchar(150)
,`med_qty_type` varchar(100)
,`med_qty` int(11)
,`med_type` varchar(80)
,`price` decimal(10,2)
,`company` varchar(150)
,`chemicals` varchar(255)
,`description` text
,`mfd_date` date
,`category` varchar(100)
,`image_name` varchar(500)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `stock`
-- (See below for the actual view)
--
CREATE TABLE `stock` (
`pharmacy_id` varchar(20)
,`product_id` varchar(12)
,`med_name` varchar(150)
,`med_qty` int(11)
,`price` decimal(10,2)
,`category` varchar(100)
);

-- --------------------------------------------------------

--
-- Table structure for table `symptoms`
--

CREATE TABLE `symptoms` (
  `id` int(11) NOT NULL,
  `symptoms` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `symptoms`
--

INSERT INTO `symptoms` (`id`, `symptoms`) VALUES
(1, 'runny nose'),
(2, 'sore throat'),
(3, 'body ache'),
(4, 'mild headache'),
(5, 'cough'),
(6, 'fatigue');

-- --------------------------------------------------------

--
-- Table structure for table `symp_dis_relation`
--

CREATE TABLE `symp_dis_relation` (
  `relation_id` int(11) NOT NULL,
  `id` int(11) NOT NULL,
  `dis_id` int(11) NOT NULL,
  `main_symp` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `symp_dis_relation`
--

INSERT INTO `symp_dis_relation` (`relation_id`, `id`, `dis_id`, `main_symp`) VALUES
(1, 1, 1, 'fever less than 100.4 F'),
(2, 2, 1, 'fever less than 100.4 F'),
(3, 5, 1, 'fever less than 100.4 F'),
(4, 6, 1, 'fever less than 100.4 F'),
(5, 3, 2, 'fever less than 100.4 F'),
(6, 4, 2, 'fever less than 100.4 F'),
(7, 6, 2, 'fever less than 100.4 F'),
(8, 1, 3, 'fever less than 100.4 F'),
(9, 3, 3, 'fever less than 100.4 F'),
(10, 4, 3, 'fever less than 100.4 F'),
(11, 5, 3, 'fever less than 100.4 F'),
(12, 1, 4, 'fever less than 100.4 F'),
(13, 2, 4, 'fever less than 100.4 F'),
(14, 4, 4, 'fever less than 100.4 F');

-- --------------------------------------------------------

--
-- Structure for view `products2`
--
DROP TABLE IF EXISTS `products2`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `products2`  AS SELECT `products`.`id` AS `id`, `products`.`pharmacy_id` AS `pharmacy_id`, `products`.`med_name` AS `med_name`, `products`.`med_qty_type` AS `med_qty_type`, `products`.`med_qty` AS `med_qty`, `products`.`med_type` AS `med_type`, `products`.`price` AS `price`, `products`.`company` AS `company`, `products`.`chemicals` AS `chemicals`, `products`.`description` AS `description`, `products`.`mfd_date` AS `mfd_date`, `products`.`category` AS `category`, `products`.`image_name` AS `image_name` FROM `products` ;

-- --------------------------------------------------------

--
-- Structure for view `stock`
--
DROP TABLE IF EXISTS `stock`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `stock`  AS SELECT `products`.`pharmacy_id` AS `pharmacy_id`, `products`.`id` AS `product_id`, `products`.`med_name` AS `med_name`, `products`.`med_qty` AS `med_qty`, `products`.`price` AS `price`, `products`.`category` AS `category` FROM `products` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`c_email`),
  ADD UNIQUE KEY `uq_customer_username` (`c_username`);

--
-- Indexes for table `diseases`
--
ALTER TABLE `diseases`
  ADD PRIMARY KEY (`dis_id`);

--
-- Indexes for table `editorial`
--
ALTER TABLE `editorial`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `medical_info`
--
ALTER TABLE `medical_info`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_medical_info_customer` (`cust_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_orders_customer` (`cust_id`),
  ADD KEY `idx_orders_order_no` (`order_no`),
  ADD KEY `idx_orders_pid` (`pid`);

--
-- Indexes for table `pharmacy`
--
ALTER TABLE `pharmacy`
  ADD PRIMARY KEY (`p_id`),
  ADD UNIQUE KEY `uq_pharmacy_email` (`p_email`),
  ADD UNIQUE KEY `uq_pharmacy_username` (`p_username`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_products_pharmacy` (`pharmacy_id`),
  ADD KEY `idx_products_name` (`med_name`),
  ADD KEY `idx_products_category` (`category`);

--
-- Indexes for table `symptoms`
--
ALTER TABLE `symptoms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `symp_dis_relation`
--
ALTER TABLE `symp_dis_relation`
  ADD PRIMARY KEY (`relation_id`),
  ADD KEY `idx_sdr_symptom` (`id`),
  ADD KEY `idx_sdr_disease` (`dis_id`),
  ADD KEY `idx_sdr_main_symp` (`main_symp`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `editorial`
--
ALTER TABLE `editorial`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `medical_info`
--
ALTER TABLE `medical_info`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `symp_dis_relation`
--
ALTER TABLE `symp_dis_relation`
  MODIFY `relation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `medical_info`
--
ALTER TABLE `medical_info`
  ADD CONSTRAINT `fk_medical_info_customer` FOREIGN KEY (`cust_id`) REFERENCES `customer` (`c_email`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_customer` FOREIGN KEY (`cust_id`) REFERENCES `customer` (`c_email`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_orders_pharmacy` FOREIGN KEY (`pid`) REFERENCES `pharmacy` (`p_id`) ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_pharmacy` FOREIGN KEY (`pharmacy_id`) REFERENCES `pharmacy` (`p_id`) ON UPDATE CASCADE;

--
-- Constraints for table `symp_dis_relation`
--
ALTER TABLE `symp_dis_relation`
  ADD CONSTRAINT `fk_sdr_disease` FOREIGN KEY (`dis_id`) REFERENCES `diseases` (`dis_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sdr_symptom` FOREIGN KEY (`id`) REFERENCES `symptoms` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
