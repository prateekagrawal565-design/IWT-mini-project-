-- ==========================================================
-- MobiGear - Mobile Accessories Shopping Portal
-- Database Setup Script for MySQL / MariaDB (XAMPP phpMyAdmin)
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `mobigear_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `mobigear_db`;

-- Drop tables in dependency order if re-importing
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- ----------------------------------------------------------
-- 1. Users table
-- ----------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `phone` VARCHAR(15) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `address` VARCHAR(255) DEFAULT '',
  `city` VARCHAR(80) DEFAULT '',
  `pincode` VARCHAR(10) DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 2. Categories table
-- ----------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `slug` VARCHAR(60) NOT NULL UNIQUE,
  `icon` VARCHAR(20) DEFAULT '📱',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 3. Products table (prices in Indian Rupees - INR)
-- ----------------------------------------------------------
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL UNIQUE,
  `sku` VARCHAR(40) NOT NULL,
  `description` TEXT NOT NULL,
  `specs` VARCHAR(255) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `mrp` DECIMAL(10,2) NOT NULL,
  `stock` INT UNSIGNED NOT NULL DEFAULT 25,
  `rating` DECIMAL(2,1) NOT NULL DEFAULT 4.5,
  `image` VARCHAR(150) NOT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 4. Orders table
-- ----------------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_code` VARCHAR(32) NOT NULL UNIQUE,
  `user_id` INT UNSIGNED NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(15) NOT NULL,
  `shipping_address` VARCHAR(255) NOT NULL,
  `city` VARCHAR(80) NOT NULL,
  `pincode` VARCHAR(10) NOT NULL,
  `payment_method` VARCHAR(30) NOT NULL,
  `coupon_code` VARCHAR(30) DEFAULT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `shipping_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `gst_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'Confirmed',
  `invoice_file` VARCHAR(120) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_orders_user` (`user_id`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 5. Order Items table
-- ----------------------------------------------------------
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(120) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `line_total` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================================
-- Sample Categories
-- ==========================================================
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`) VALUES
(1, 'Cases & Covers', 'cases-covers', '🛡️'),
(2, 'Chargers & Cables', 'chargers-cables', '⚡'),
(3, 'Audio', 'audio', '🎧'),
(4, 'Power Banks', 'power-banks', '🔋'),
(5, 'Accessories', 'accessories', '📱');

-- ==========================================================
-- Sample Products (Prices in INR ₹)
-- ==========================================================
INSERT INTO `products`
(`id`, `category_id`, `name`, `slug`, `sku`, `description`, `specs`, `price`, `mrp`, `stock`, `rating`, `image`, `is_featured`)
VALUES
(1, 1, 'MagSafe Clear Protective Case', 'magsafe-clear-protective-case', 'CAS-MAGS-001',
 'Crystal-clear anti-yellowing polycarbonate back cover with built-in magnetic alignment ring and raised camera bezel protection.',
 'TPU Bumper | MagSafe Ring | 1.8m Drop Protection | Anti-Yellow Coating',
 799.00, 1299.00, 40, 4.7, 'assets/images/products/case-magsafe-clear.jpg', 1),

(2, 1, 'Rugged Armor Matte Back Cover', 'rugged-armor-matte-back-cover', 'CAS-RUGG-002',
 'Heavy-duty matte black shockproof case featuring textured grip edges, air-cushion corners, and tactile button covers.',
 'Dual-Layer PC+TPU | Anti-Slip Grip | Raised Screen Lip | Matte Finish',
 599.00, 999.00, 35, 4.6, 'assets/images/products/case-rugged-armor.jpg', 0),

(3, 2, '65W GaN Fast Wall Charger', '65w-gan-fast-wall-charger', 'CHA-65WG-003',
 'Compact Gallium Nitride dual-port fast charger that powers smartphones, tablets, and ultrabooks with intelligent temperature control.',
 '65W PD 3.0 | Dual Port (USB-C + USB-A) | Indian 2-Pin | Surge Protection',
 1899.00, 2999.00, 28, 4.8, 'assets/images/products/charger-65w-gan.jpg', 1),

(4, 2, 'Braided USB-C Fast Charge Cable', 'braided-usb-c-fast-charge-cable', 'CHA-BRAI-004',
 'Durable 1.5-meter nylon braided USB-C to USB-C cable tested for 20,000+ bends with aluminum alloy connector shells.',
 '100W E-Marker | 1.5m Length | 480Mbps Data | Tangle-Free Nylon',
 399.00, 699.00, 60, 4.5, 'assets/images/products/cable-usb-c-braided.jpg', 0),

(5, 3, 'AirPulse True Wireless Earbuds', 'airpulse-true-wireless-earbuds', 'AUD-AIRP-005',
 'Ergonomic TWS earbuds with deep bass 13mm dynamic drivers, environmental noise cancellation for calls, and 36-hour total playback.',
 'Bluetooth 5.3 | 36H Battery | ENC Mic | IPX5 Water Resistant | Fast Charge',
 2499.00, 4499.00, 22, 4.7, 'assets/images/products/audio-tws-earbuds.jpg', 1),

(6, 3, 'BassWave Bluetooth Neckband', 'basswave-bluetooth-neckband', 'AUD-BASS-006',
 'Lightweight magnetic wireless neckband designed for workouts and daily commutes with quick switch dual pairing.',
 'Bluetooth 5.3 | 28H Playback | Magnetic Buds | Low Latency Mode',
 1199.00, 1999.00, 30, 4.4, 'assets/images/products/audio-neckband.jpg', 0),

(7, 4, 'VoltMax 20000mAh Power Bank', 'voltmax-20000mah-power-bank', 'POW-VOLT-007',
 'High-capacity lithium-polymer power bank capable of charging most smartphones 4 times with LED percentage indicator and triple output.',
 '20000mAh | 22.5W Fast Charge | 2 USB-A + 1 USB-C | BIS Certified',
 1999.00, 3499.00, 18, 4.6, 'assets/images/products/powerbank-20000mah.jpg', 1),

(8, 4, 'SlimCore 10000mAh Power Bank', 'slimcore-10000mah-power-bank', 'POW-SLIM-008',
 'Pocket-friendly slim aluminum power bank built for everyday travel with two-way USB-C fast charging and safety cut-off.',
 '10000mAh | 20W PD | Slim 14mm Body | Multi-Layer Safety',
 1299.00, 2199.00, 32, 4.5, 'assets/images/products/powerbank-10000mah.jpg', 0),

(9, 5, '9H Edge-to-Edge Tempered Glass', '9h-edge-to-edge-tempered-glass', 'ACC-9HED-009',
 'Ultra-clear scratch-resistant tempered glass screen protector with oleophobic coating and bubble-free alignment kit.',
 '9H Hardness | 0.33mm Ultra-Thin | Smudge Resistant | Installation Kit',
 299.00, 599.00, 75, 4.4, 'assets/images/products/acc-tempered-glass.jpg', 0),

(10, 5, 'Adjustable Aluminum Desk Stand', 'adjustable-aluminum-desk-stand', 'ACC-ADJU-010',
 'Foldable anodized aluminum phone and tablet holder with 270-degree viewing angle adjustment and anti-slip silicone pads.',
 'Aluminum Alloy | Foldable | Charging Cutout | Fits 4"-10" Devices',
 549.00, 999.00, 42, 4.8, 'assets/images/products/acc-phone-stand.jpg', 1);

-- Note: The demo customer account (prateek@example.com / Demo@123)
-- and one sample order are automatically seeded on first login page visit
-- using PHP's password_hash() inside includes/functions.php so the hash
-- is always 100% compatible with your installed PHP version.
