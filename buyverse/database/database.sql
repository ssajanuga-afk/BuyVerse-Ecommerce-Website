-- BuyVerse.lk Database Schema & Seed Data
-- Engine: InnoDB | Charset: utf8mb4

CREATE DATABASE IF NOT EXISTS `buyverse_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `buyverse_db`;

SET NAMES utf8mb4;
SET time_zone = '+05:30';

-- --------------------------------------------------------
-- 1. Users (Customers & Admins)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(15) NOT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `remember_selector` VARCHAR(64) DEFAULT NULL,
  `remember_token_hash` VARCHAR(255) DEFAULT NULL,
  `remember_expires_at` DATETIME DEFAULT NULL,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_remember_selector` (`remember_selector`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Password Resets
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_password_resets_user` (`user_id`),
  KEY `idx_password_resets_expires` (`expires_at`),
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Categories
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_categories_name` (`name`),
  UNIQUE KEY `uniq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Products
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(170) NOT NULL,
  `sku` VARCHAR(50) NOT NULL,
  `brand` VARCHAR(80) NOT NULL DEFAULT 'BuyVerse Tech',
  `short_description` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `specifications` TEXT DEFAULT NULL,
  `price` DECIMAL(12,2) NOT NULL,
  `offer_price` DECIMAL(12,2) DEFAULT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `image` VARCHAR(255) NOT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_best_seller` TINYINT(1) NOT NULL DEFAULT 0,
  `is_special_offer` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_products_slug` (`slug`),
  UNIQUE KEY `uniq_products_sku` (`sku`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_flags` (`is_active`, `is_featured`, `is_best_seller`, `is_special_offer`),
  KEY `idx_products_price` (`price`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Product Images
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product_images_product` (`product_id`),
  CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Shopping Cart
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cart` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `session_id` VARCHAR(128) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_cart_user` (`user_id`),
  KEY `idx_cart_session` (`session_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Cart Items
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cart_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cart_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_cart_item` (`cart_id`, `product_id`),
  KEY `idx_cart_items_product` (`product_id`),
  CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `cart` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cart_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. Orders
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(40) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `customer_name` VARCHAR(50) NOT NULL,
  `customer_email` VARCHAR(150) NOT NULL,
  `customer_phone` VARCHAR(15) NOT NULL,
  `delivery_address` VARCHAR(255) NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL,
  `shipping_fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `order_status` ENUM('Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `payment_method` VARCHAR(50) NOT NULL DEFAULT 'Cash on Delivery',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_orders_number` (`order_number`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`order_status`),
  KEY `idx_orders_created` (`created_at`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 9. Order Items
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `unit_price` DECIMAL(12,2) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `line_total` DECIMAL(12,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 10. Payments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL DEFAULT 'Cash on Delivery',
  `transaction_ref` VARCHAR(100) DEFAULT NULL,
  `receipt_path` VARCHAR(255) DEFAULT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `payment_status` ENUM('Pending', 'Paid', 'Failed', 'Refunded') NOT NULL DEFAULT 'Pending',
  `paid_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_payments_order` (`order_id`),
  KEY `idx_payments_status` (`payment_status`),
  KEY `idx_payments_method` (`payment_method`),
  CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 11. Product Reviews
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `reviewer_name` VARCHAR(60) NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reviews_product` (`product_id`),
  KEY `idx_reviews_user` (`user_id`),
  KEY `idx_reviews_approved` (`is_approved`),
  CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 12. Contact Messages
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `subject` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `admin_reply` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 13. Newsletter Subscribers
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_newsletter_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 14. Site Settings
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(60) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Seed Categories (6 required electronics categories)
-- --------------------------------------------------------
INSERT INTO `categories` (`name`, `slug`, `description`, `image`, `is_active`) VALUES
('Laptops', 'laptops', 'High-performance business, creator, and gaming laptops.', 'assets/img/products/cat-laptops.svg', 1),
('Adapters', 'adapters', 'Fast GaN USB-C chargers, laptop power adapters, and multi-port hubs.', 'assets/img/products/cat-adapters.svg', 1),
('Gaming Mouse', 'gaming-mouse', 'Precision optical and wireless esports gaming mice.', 'assets/img/products/cat-gaming-mouse.svg', 1),
('Speakers', 'speakers', 'Desktop studio monitors, soundbars, and portable Bluetooth speakers.', 'assets/img/products/cat-speakers.svg', 1),
('Monitors', 'monitors', '4K IPS creator displays and high-refresh-rate gaming monitors.', 'assets/img/products/cat-monitors.svg', 1),
('Wireless Joysticks', 'wireless-joysticks', 'Ergonomic dual-mode wireless gamepads for PC and console.', 'assets/img/products/cat-joysticks.svg', 1)
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);

-- --------------------------------------------------------
-- Seed Sample Electronics Products
-- --------------------------------------------------------
INSERT INTO `products`
(`category_id`, `name`, `slug`, `sku`, `brand`, `short_description`, `description`, `specifications`, `price`, `offer_price`, `stock`, `image`, `is_featured`, `is_best_seller`, `is_special_offer`, `is_active`)
VALUES
(
  (SELECT `id` FROM `categories` WHERE `slug` = 'laptops'),
  'ASUS ZenBook 14 OLED Ultra',
  'asus-zenbook-14-oled-ultra',
  'BV-LAP-001',
  'ASUS',
  '14-inch 2.8K OLED laptop with Intel Core Ultra 7, 16GB RAM, and 1TB NVMe SSD.',
  'Engineered for creators, developers, and mobile professionals across Sri Lanka. The ASUS ZenBook 14 OLED Ultra pairs a vibrant 120Hz OLED display with all-day battery life in an ultra-slim aluminum chassis.',
  'Processor: Intel Core Ultra 7 155H|RAM: 16GB LPDDR5X|Storage: 1TB PCIe 4.0 NVMe SSD|Display: 14" 2.8K OLED 120Hz|Weight: 1.28 kg|Warranty: 2 Years Official',
  345000.00, 319000.00, 12, 'assets/img/products/laptop-zenbook.svg', 1, 1, 1, 1
),
(
  (SELECT `id` FROM `categories` WHERE `slug` = 'laptops'),
  'Lenovo Legion Slim 5 Gaming',
  'lenovo-legion-slim-5-gaming',
  'BV-LAP-002',
  'Lenovo',
  'AMD Ryzen 7, RTX 4060 8GB, 16GB DDR5, and 165Hz WQXGA gaming display.',
  'Built for serious gaming and 3D rendering with ColdFront 5.0 thermal architecture, full-power NVIDIA GeForce RTX 4060 graphics, and a crisp 16-inch 165Hz panel.',
  'Processor: AMD Ryzen 7 8845HS|GPU: NVIDIA RTX 4060 8GB|RAM: 16GB DDR5-5600|Storage: 1TB SSD|Display: 16" WQXGA 165Hz|Keyboard: 4-Zone RGB',
  425000.00, NULL, 7, 'assets/img/products/laptop-legion.svg', 1, 1, 0, 1
),
(
  (SELECT `id` FROM `categories` WHERE `slug` = 'adapters'),
  'Anker Prime 100W GaN II USB-C Adapter',
  'anker-prime-100w-gan-adapter',
  'BV-ADP-001',
  'Anker',
  'Compact 3-port 100W GaN fast charger for laptops, tablets, and smartphones.',
  'Power your MacBook Pro, Windows ultrabook, and phone simultaneously with ActiveShield 2.0 temperature protection and ultra-compact foldable prongs.',
  'Max Output: 100W PD 3.0|Ports: 2x USB-C + 1x USB-A|Technology: GaN II|Safety: ActiveShield 2.0|Input: 100-240V Worldwide|Plug: UK/SL 3-Pin Adapter Included',
  14900.00, 12500.00, 28, 'assets/img/products/adapter-anker-100w.svg', 1, 1, 1, 1
),
(
  (SELECT `id` FROM `categories` WHERE `slug` = 'adapters'),
  'UGREEN Revodok 7-in-1 USB-C Hub Adapter',
  'ugreen-revodok-7in1-usbc-hub',
  'BV-ADP-002',
  'UGREEN',
  '4K 60Hz HDMI, 100W PD pass-through, Gigabit Ethernet, and SD/TF card reader.',
  'Expand a single USB-C port into a full workstation hub with crisp 4K 60Hz HDMI output, ultra-fast 5Gbps USB data ports, and 100W pass-through charging.',
  'Video: HDMI 4K@60Hz|Power Delivery: 100W PD|Data: 2x USB 3.0 5Gbps|Network: 1000Mbps RJ45|Card Slots: SD & MicroSD|Body: Anodized Aluminum',
  11500.00, NULL, 4, 'assets/img/products/adapter-usbc-hub.svg', 0, 0, 0, 1
),
(
  (SELECT `id` FROM `categories` WHERE `slug` = 'gaming-mouse'),
  'Logitech G Pro X Superlight 2',
  'logitech-g-pro-x-superlight-2',
  'BV-MOU-001',
  'Logitech G',
  '60g ultra-lightweight wireless esports mouse with HERO 2 32K sensor.',
  'Co-engineered with pro esports players, featuring LIGHTFORCE hybrid optical-mechanical switches, 95-hour battery life, and zero-additive PTFE feet.',
  'Weight: 60g|Sensor: HERO 2 (32,000 DPI)|Polling Rate: Up to 4000Hz|Switches: LIGHTFORCE Hybrid|Battery: 95 Hours|Connectivity: LIGHTSPEED Wireless & USB-C',
  44500.00, 39900.00, 15, 'assets/img/products/mouse-superlight.svg', 1, 1, 1, 1
),
(
  (SELECT `id` FROM `categories` WHERE `slug` = 'gaming-mouse'),
  'Razer DeathAdder V3 Wired Gaming Mouse',
  'razer-deathadder-v3-wired',
  'BV-MOU-002',
  'Razer',
  '59g ergonomic esports mouse with Focus Pro 30K Optical Sensor and 8KHz polling.',
  'Refined iconic ergonomics with Speedflex cable, 8000Hz HyperPolling technology, and Gen-3 optical mouse switches rated for 90 million clicks.',
  'Weight: 59g|Sensor: Focus Pro 30K|Polling Rate: 8000Hz HyperPolling|Switches: Optical Gen-3|Buttons: 5 Programmable|Cable: Razer Speedflex',
  21900.00, NULL, 20, 'assets/img/products/mouse-deathadder.svg', 0, 1, 0, 1
),
(
  (SELECT `id` FROM `categories` WHERE `slug` = 'speakers'),
  'Edifier R1280DBs Studio Bluetooth Speakers',
  'edifier-r1280dbs-studio-speakers',
  'BV-SPK-001',
  'Edifier',
  '42W RMS active bookshelf speakers with Bluetooth 5.0, optical, and sub-out.',
  'Rich warm studio sound in a classic dark wood finish with wireless remote, dual RCA, optical, coaxial, and Bluetooth inputs for PC or TV setups.',
  'Power: 42W RMS|Drivers: 4" Woofer + 13mm Silk Tweeter|Inputs: Bluetooth 5.0, Optical, Coaxial, Dual RCA|Subwoofer Out: Yes|Controls: Side Bass/Treble/Volume + Remote',
  38500.00, 34900.00, 9, 'assets/img/products/speaker-edifier.svg', 1, 0, 1, 1
),
(
  (SELECT `id` FROM `categories` WHERE `slug` = 'speakers'),
  'JBL Charge 5 Portable Wireless Speaker',
  'jbl-charge-5-portable-speaker',
  'BV-SPK-002',
  'JBL',
  'IP67 waterproof & dustproof Bluetooth speaker with 20-hour battery and powerbank.',
  'Take bold JBL Original Pro Sound anywhere with dual passive bass radiators, PartyBoost pairing, and built-in USB powerbank output.',
  'Output: 30W Woofer + 10W Tweeter|Battery: Up to 20 Hours|Protection: IP67 Waterproof|Bluetooth: v5.1|Extra: Built-in Powerbank',
  49500.00, NULL, 3, 'assets/img/products/speaker-jbl.svg', 0, 1, 0, 1
),
(
  (SELECT `id` FROM `categories` WHERE `slug` = 'monitors'),
  'LG UltraGear 27" QHD 180Hz IPS Monitor',
  'lg-ultragear-27-qhd-180hz',
  'BV-MON-001',
  'LG',
  '27-inch 2560x1440 Nano IPS, 1ms GtG, 180Hz, HDR10, and G-Sync Compatible.',
  'Ultra-responsive QHD gaming and productivity monitor with sRGB 99% color accuracy, height/pivot/tilt ergonomic stand, and virtually borderless design.',
  'Size: 27" QHD (2560x1440)|Panel: IPS 1ms GtG|Refresh Rate: 180Hz|Color: sRGB 99% HDR10|Ports: 2x HDMI, 1x DisplayPort 1.4|Stand: Height, Tilt, Pivot',
  118000.00, 109500.00, 8, 'assets/img/products/monitor-lg.svg', 1, 1, 1, 1
),
(
  (SELECT `id` FROM `categories` WHERE `slug` = 'monitors'),
  'Dell UltraSharp 27" 4K USB-C Hub Monitor',
  'dell-ultrasharp-27-4k-usbc',
  'BV-MON-002',
  'Dell',
  '4K UHD IPS Black monitor with 90W USB-C power delivery and RJ45 Ethernet.',
  'Designed for software engineers and designers needing crisp 4K text clarity, 98% DCI-P3 color precision, and single-cable 90W laptop docking.',
  'Size: 27" 4K UHD (3840x2160)|Panel: IPS Black 2000:1|USB-C PD: 90W|Color: 98% DCI-P3|Connectivity: USB-C, HDMI, DP, RJ45, USB Hub',
  198000.00, NULL, 5, 'assets/img/products/monitor-dell.svg', 0, 0, 0, 1
),
(
  (SELECT `id` FROM `categories` WHERE `slug` = 'wireless-joysticks'),
  '8BitDo Ultimate 2.4G Wireless Joystick',
  '8bitdo-ultimate-24g-wireless-joystick',
  'BV-JOY-001',
  '8BitDo',
  'Hall-Effect joysticks, charging dock, and dual 2.4GHz + Bluetooth connectivity.',
  'Zero-drift Hall-Effect thumbsticks paired with a weighted charging dock, customizable back paddles, and seamless PC/Steam/Android support.',
  'Sticks: Hall-Effect Anti-Drift|Connectivity: 2.4GHz Adapter, Bluetooth, USB-C|Battery: 15 Hours + Charging Dock|Buttons: 2 Pro Back Paddles|Compatibility: Windows, Android, SteamOS',
  19500.00, 16900.00, 18, 'assets/img/products/joystick-8bitdo.svg', 1, 1, 1, 1
),
(
  (SELECT `id` FROM `categories` WHERE `slug` = 'wireless-joysticks'),
  'Sony DualSense Wireless Controller Midnight',
  'sony-dualsense-wireless-midnight',
  'BV-JOY-002',
  'Sony',
  'Adaptive triggers, haptic feedback, built-in mic, and USB-C fast charging.',
  'Experience immersive haptic feedback and dynamic adaptive triggers on PS5 and compatible PC games via Bluetooth or USB-C.',
  'Connectivity: Bluetooth 5.1 & USB-C|Features: Haptic Feedback & Adaptive Triggers|Audio: Built-in Mic + 3.5mm Jack|Color: Midnight Black|Compatibility: PS5, Windows PC, Mac',
  26500.00, NULL, 11, 'assets/img/products/joystick-dualsense.svg', 0, 1, 0, 1
)
ON DUPLICATE KEY UPDATE `price` = VALUES(`price`), `stock` = VALUES(`stock`);

-- --------------------------------------------------------
-- Seed Product Gallery Images
-- --------------------------------------------------------
INSERT INTO `product_images` (`product_id`, `image_path`, `is_primary`, `sort_order`)
SELECT `id`, `image`, 1, 1 FROM `products`
WHERE NOT EXISTS (
  SELECT 1 FROM `product_images` pi WHERE pi.`product_id` = `products`.`id`
);

-- --------------------------------------------------------
-- Seed Sample Customer Reviews
-- --------------------------------------------------------
INSERT INTO `reviews` (`product_id`, `user_id`, `reviewer_name`, `rating`, `comment`, `is_approved`)
SELECT p.`id`, NULL, 'Kasun Perera', 5, 'Super fast delivery to Colombo! Genuine product with sealed warranty.', 1
FROM `products` p WHERE p.`sku` = 'BV-LAP-001'
AND NOT EXISTS (SELECT 1 FROM `reviews` r WHERE r.`product_id` = p.`id` AND r.`reviewer_name` = 'Kasun Perera');

INSERT INTO `reviews` (`product_id`, `user_id`, `reviewer_name`, `rating`, `comment`, `is_approved`)
SELECT p.`id`, NULL, 'Nadeesha Silva', 5, 'Lightweight, crisp sensor, and zero latency. Best gaming mouse upgrade I have made.', 1
FROM `products` p WHERE p.`sku` = 'BV-MOU-001'
AND NOT EXISTS (SELECT 1 FROM `reviews` r WHERE r.`product_id` = p.`id` AND r.`reviewer_name` = 'Nadeesha Silva');

INSERT INTO `reviews` (`product_id`, `user_id`, `reviewer_name`, `rating`, `comment`, `is_approved`)
SELECT p.`id`, NULL, 'Tharindu Jayasinghe', 5, 'The 180Hz QHD panel looks stunning and BuyVerse packed it very securely.', 1
FROM `products` p WHERE p.`sku` = 'BV-MON-001'
AND NOT EXISTS (SELECT 1 FROM `reviews` r WHERE r.`product_id` = p.`id` AND r.`reviewer_name` = 'Tharindu Jayasinghe');

INSERT INTO `reviews` (`product_id`, `user_id`, `reviewer_name`, `rating`, `comment`, `is_approved`)
SELECT p.`id`, NULL, 'Dilshan Fernando', 4, 'Charges my laptop and phone together without getting hot. Very convenient.', 1
FROM `products` p WHERE p.`sku` = 'BV-ADP-001'
AND NOT EXISTS (SELECT 1 FROM `reviews` r WHERE r.`product_id` = p.`id` AND r.`reviewer_name` = 'Dilshan Fernando');

-- --------------------------------------------------------
-- Seed Default Site Settings
-- --------------------------------------------------------
INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('store_name', 'BuyVerse.lk'),
('store_email', 'order@buyverse.lk'),
('store_phone', '011-234-5678 / 077-456-7890'),
('store_address', 'No. 6, Colombo Main Street, Colombo 03, Sri Lanka'),
('shipping_fee', '500.00'),
('free_shipping_threshold', '25000.00'),
('low_stock_threshold', '5'),
('announcement_text', 'Islandwide Cash on Delivery available — Free shipping on orders over Rs. 25,000!'),
('bank_name', 'Commercial Bank of Ceylon PLC'),
('bank_account_name', 'BuyVerse Electronics (Pvt) Ltd'),
('bank_account_number', '100045892301'),
('bank_branch', 'Colombo 03 - Kollupitiya Branch')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);
