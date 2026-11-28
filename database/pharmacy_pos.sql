-- =========================================================
-- CureConnect / Pharmacy POS - MySQL 8.0 Setup Script
-- Synchronized with latest PHP (PDO) codebase
-- =========================================================

CREATE DATABASE IF NOT EXISTS `pharmacy_pos`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `pharmacy_pos`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;
SET time_zone = "+00:00";
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------
-- Table structure for table `admins`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Table structure for table `customers`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Table structure for table `couriers`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `couriers` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `district` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Table structure for table `pharmacists`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pharmacists` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Table structure for table `medicines`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medicines` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `category` VARCHAR(50) DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `requires_prescription` TINYINT(1) NOT NULL DEFAULT 0,
  `image` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_medicines_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Table structure for table `address`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `address` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `customer_id` INT NOT NULL,
  `house_name` VARCHAR(100) NOT NULL,
  `street` VARCHAR(255) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `pincode` VARCHAR(20) NOT NULL,
  `district` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_address_customer` (`customer_id`),
  CONSTRAINT `fk_address_customer`
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Table structure for table `cart_items`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cart_items` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `customer_id` INT NOT NULL,
  `medicine_id` INT NOT NULL,
  `added_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `quantity` INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `medicine_id` (`medicine_id`),
  CONSTRAINT `cart_items_ibfk_1`
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `cart_items_ibfk_2`
    FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Table structure for table `notifications`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `type` VARCHAR(50) NOT NULL,
  `message` TEXT NOT NULL,
  `customer_id` INT DEFAULT NULL,
  `pharmacist_id` INT DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `pharmacist_id` (`pharmacist_id`),
  CONSTRAINT `notifications_ibfk_2`
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `notifications_ibfk_3`
    FOREIGN KEY (`pharmacist_id`) REFERENCES `pharmacists` (`id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Table structure for table `orders`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `customer_id` INT DEFAULT NULL,
  `courier_id` INT DEFAULT NULL,
  `order_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Pending',
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `delivery_date` DATETIME DEFAULT NULL,
  `cancelled_at` DATETIME DEFAULT NULL,
  `platform_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `courier_charge` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `grand_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` VARCHAR(20) NOT NULL DEFAULT 'cod',
  `upi_id` VARCHAR(50) DEFAULT NULL,
  `card_last4` VARCHAR(4) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_orders_customer` (`customer_id`),
  KEY `fk_orders_courier` (`courier_id`),
  KEY `idx_orders_status_date` (`status`, `order_date`),
  CONSTRAINT `fk_orders_customer`
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_orders_courier`
    FOREIGN KEY (`courier_id`) REFERENCES `couriers` (`id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Table structure for table `order_items`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `medicine_id` INT NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `price` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `medicine_id` (`medicine_id`),
  CONSTRAINT `order_items_ibfk_1`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2`
    FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Table structure for table `prescriptions`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `prescriptions` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `customer_id` INT DEFAULT NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `filename` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `requested_at` DATETIME DEFAULT NULL,
  `used_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `prescriptions_ibfk_1` (`customer_id`),
  KEY `idx_prescriptions_status` (`status`),
  CONSTRAINT `prescriptions_ibfk_1`
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Table structure for table `prescription_logs`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `prescription_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `prescription_id` INT NOT NULL,
  `pharmacist_id` INT NOT NULL,
  `status` VARCHAR(20) DEFAULT NULL,
  `message` TEXT,
  `logged_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `pharmacist_id` (`pharmacist_id`),
  KEY `prescription_logs_ibfk_1` (`prescription_id`),
  CONSTRAINT `prescription_logs_ibfk_1`
    FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `prescription_logs_ibfk_2`
    FOREIGN KEY (`pharmacist_id`) REFERENCES `pharmacists` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Table structure for table `prescription_requests`
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `prescription_requests` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `prescription_id` INT NOT NULL,
  `medicine_id` INT NOT NULL,
  `quantity` INT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `prescription_id` (`prescription_id`),
  KEY `medicine_id` (`medicine_id`),
  CONSTRAINT `prescription_requests_ibfk_1`
    FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `prescription_requests_ibfk_2`
    FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- Seed Data (Idempotent)
-- Passwords:
--   admin                      -> Admin@1234
--   pharmacist1 / pharmacist2  -> Pharma@1234
--   courier1 / courier2        -> Courier@1234
--   customer1 / ananya / rahul -> Customer@1234
-- =========================================================

-- 1. Admins
INSERT IGNORE INTO `admins` (`id`, `username`, `email`, `phone`, `password`) VALUES
  (1, 'admin', 'admin@cureconnect.com', '9876543210', '$2y$10$AEViFa3iVtYOWvhNnerqJuCBSpMfxoYEY3OVQ6gPir5JIm1IC0iJq');

-- 2. Pharmacists
INSERT IGNORE INTO `pharmacists` (`id`, `username`, `email`, `password`, `phone`, `address`) VALUES
  (1, 'pharmacist1', 'pharmacist@cureconnect.com', '$2y$10$HcH66CQ2.yVGyYm3L2KkEeLcuvsvgOlWuOyePMfg5fgdJezcHDdV2', '9876543211', 'Main Pharmacy Branch'),
  (2, 'pharmacist2', 'pharmacist2@cureconnect.com', '$2y$10$HcH66CQ2.yVGyYm3L2KkEeLcuvsvgOlWuOyePMfg5fgdJezcHDdV2', '9876543221', 'North Avenue Branch');

-- 3. Couriers
INSERT IGNORE INTO `couriers` (`id`, `name`, `email`, `password`, `phone`, `district`, `status`) VALUES
  (1, 'courier1', 'courier@cureconnect.com', '$2y$10$r.htmJHKGk4JwUIguKEol.iJcHsGJh3JHxURQI7o7n7pHzY8EJXNK', '9876543212', 'Central', 'active'),
  (2, 'courier2', 'courier2@cureconnect.com', '$2y$10$r.htmJHKGk4JwUIguKEol.iJcHsGJh3JHxURQI7o7n7pHzY8EJXNK', '9876543222', 'North Zone', 'active');

-- 4. Customers & Addresses
INSERT IGNORE INTO `customers` (`id`, `name`, `email`, `password`, `phone`, `is_active`) VALUES
  (1, 'customer1', 'customer@cureconnect.com', '$2y$10$NdpdUrpZoiwB0yUXsojbLue/kYlCsZpnZbKVDkzWk.QGl1QquSeZe', '9876543213', 1),
  (2, 'ananya', 'ananya@example.com', '$2y$10$NdpdUrpZoiwB0yUXsojbLue/kYlCsZpnZbKVDkzWk.QGl1QquSeZe', '9876543214', 1),
  (3, 'rahul', 'rahul@example.com', '$2y$10$NdpdUrpZoiwB0yUXsojbLue/kYlCsZpnZbKVDkzWk.QGl1QquSeZe', '9876543215', 1);

INSERT IGNORE INTO `address` (`id`, `customer_id`, `house_name`, `street`, `city`, `pincode`, `district`) VALUES
  (1, 1, 'Demo House', 'Main Street', 'Metro City', '682001', 'Central'),
  (2, 2, 'Rose Villa', 'MG Road', 'Metro City', '682016', 'Central'),
  (3, 3, 'Green Nest', 'Park Avenue', 'North Town', '682024', 'North Zone');

-- 5. Medicines (mapped to existing image files in uploads/medicines/)
INSERT IGNORE INTO `medicines` (`id`, `name`, `description`, `category`, `price`, `stock`, `requires_prescription`, `image`) VALUES
  (1, 'Ibuprofen 400mg Tablets', 'Anti-inflammatory pain reliever for headaches, muscle aches, and fever.', 'Pain Relief', 45.00, 120, 0, '691c64aeb1d52_ibuprofen-400-mg-bp-tablets-1000x1000.webp'),
  (2, 'Cetirizine 10mg Tablets', 'Non-drowsy antihistamine for seasonal allergies, sneezing, and itching.', 'Allergy', 35.00, 150, 0, '691c6611e9d90_eyJidWNrZXQiOiJhcm9nZ2EiLCJrZXkiOiJQcm9kdWN0LXBfaW1hZ2VzXC8zODY4XC8zODY4LUNldGlyaXppbmUtMTAtY29weS1hb3R6YmUuanBlZyIsImVkaXRzIjpbXX0=.webp'),
  (3, 'Amoxicillin 500mg Capsules', 'Broad-spectrum antibiotic for bacterial infections. Take as prescribed.', 'Antibiotics', 110.00, 80, 1, '691c670da6f85_Amoxicillin_500mg-1-1000x1000.jpg'),
  (4, 'Azilife 500mg (Azithromycin)', 'Macrolide antibiotic tablet for respiratory and throat infections.', 'Antibiotics', 135.00, 65, 1, '691c67a248bb3_azilife-500-1-scaled.webp'),
  (5, 'Pantoprazole 40mg Tablets', 'Proton pump inhibitor for acid reflux, heartburn, and gastritis.', 'Digestive', 75.00, 95, 1, '691c6ae811f29_pantoprazole-tablets-1000x1000.webp'),
  (6, 'Vicks Cough Drops', 'Soothing menthol lozenges for sore throat and cough relief.', 'Cold & Cough', 25.00, 200, 0, '687d146d85017_vivks-cough-drops.webp'),
  (7, 'Truuth Crepe Bandage 6cm x 4m', 'Elastic support bandage for sprains, strains, and wound dressing.', 'First Aid', 85.00, 60, 0, '688e04cef0c2b_truuth_crepe_bandage_6_cm_x_4_mtr_1s_472634_0_4.jpg'),
  (8, 'Disposable Injection Syringe 5ml', 'Sterile single-use 5ml hypodermic syringe.', 'Medical Supplies', 15.00, 300, 0, '688e0a650e6f3_disposable-injection-syringe.jpg'),
  (9, 'Paracetamol 500mg Tablets', 'Fast-acting fever reducer and mild pain reliever.', 'Pain Relief', 30.00, 180, 0, '6872021cd6e89_2vfn43cb.png'),
  (10, 'Vitamin D3 60000 IU Capsules', 'Weekly vitamin D3 supplement for bone and immune health.', 'Vitamins & Supplements', 160.00, 70, 0, 'vitamin_d3_60000.jpg');

-- 6. Prescriptions, Requests & Logs (mapped to files in uploads/prescriptions/)
INSERT IGNORE INTO `prescriptions` (`id`, `customer_id`, `filename`, `uploaded_at`, `status`, `requested_at`, `used_at`) VALUES
  (1, 1, '1754442240_prescription.png', NOW() - INTERVAL 2 DAY, 'approved', NOW() - INTERVAL 2 DAY, NULL),
  (2, 2, '1754559038_prescription.png', NOW() - INTERVAL 4 HOUR, 'pending', NOW() - INTERVAL 4 HOUR, NULL),
  (3, 3, '1755580810_prescription.png', NOW() - INTERVAL 5 DAY, 'rejected', NOW() - INTERVAL 5 DAY, NULL);

INSERT IGNORE INTO `prescription_requests` (`id`, `prescription_id`, `medicine_id`, `quantity`) VALUES
  (1, 1, 3, 2),
  (2, 2, 4, 1),
  (3, 2, 5, 1),
  (4, 3, 3, 1);

INSERT IGNORE INTO `prescription_logs` (`id`, `prescription_id`, `pharmacist_id`, `status`, `message`, `logged_at`) VALUES
  (1, 1, 1, 'approved', 'Verified doctor signature and dosage. Approved for 2 strips of Amoxicillin 500mg.', NOW() - INTERVAL 1 DAY),
  (2, 3, 1, 'rejected', 'Prescription image is unclear; please upload a clearer copy.', NOW() - INTERVAL 4 DAY);

-- 7. Orders & Order Items
INSERT IGNORE INTO `orders` (`id`, `customer_id`, `courier_id`, `order_date`, `status`, `total`, `delivery_date`, `cancelled_at`, `platform_fee`, `courier_charge`, `grand_total`, `payment_method`, `upi_id`, `card_last4`) VALUES
  (1, 1, 1, NOW() - INTERVAL 3 DAY, 'Delivered', 125.00, NOW() - INTERVAL 2 DAY, NULL, 6.25, 50.00, 181.25, 'upi', 'customer1@okaxis', NULL),
  (2, 2, 1, NOW() - INTERVAL 1 DAY, 'processing', 260.00, NULL, NULL, 13.00, 50.00, 323.00, 'card', NULL, '4242'),
  (3, 3, NULL, NOW() - INTERVAL 2 HOUR, 'Pending', 135.00, NULL, NULL, 6.75, 50.00, 191.75, 'cod', NULL, NULL),
  (4, 1, 2, NOW() - INTERVAL 1 DAY, 'Delivered', 220.00, NOW() - INTERVAL 6 HOUR, NULL, 11.00, 50.00, 281.00, 'cod', NULL, NULL);

INSERT IGNORE INTO `order_items` (`id`, `order_id`, `medicine_id`, `quantity`, `price`) VALUES
  (1, 1, 1, 2, 45.00),
  (2, 1, 2, 1, 35.00),
  (3, 2, 3, 1, 110.00),
  (4, 2, 5, 2, 75.00),
  (5, 3, 6, 2, 25.00),
  (6, 3, 7, 1, 85.00),
  (7, 4, 10, 1, 160.00),
  (8, 4, 9, 2, 30.00);

-- 8. Cart Items (ready in customer1 cart)
INSERT IGNORE INTO `cart_items` (`id`, `customer_id`, `medicine_id`, `added_at`, `quantity`) VALUES
  (1, 1, 1, NOW(), 1),
  (2, 1, 6, NOW(), 2);

-- 9. Notifications
INSERT IGNORE INTO `notifications` (`id`, `type`, `message`, `customer_id`, `pharmacist_id`, `is_read`, `created_at`) VALUES
  (1, 'prescription_review', 'Prescription #1 marked as approved. Approved for 2 strips of Amoxicillin 500mg.', 1, 1, 0, NOW() - INTERVAL 1 DAY),
  (2, 'order_update', 'Your order #1 has been delivered.', 1, NULL, 1, NOW() - INTERVAL 2 DAY),
  (3, 'prescription_new', 'New prescription #2 uploaded by ananya awaiting review.', 2, 1, 0, NOW() - INTERVAL 4 HOUR);

SET FOREIGN_KEY_CHECKS = 1;
