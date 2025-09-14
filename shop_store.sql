-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Sep 14, 2025 at 11:36 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `shop_store`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_user`
--

CREATE TABLE `admin_user` (
  `id` int NOT NULL,
  `user_name` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin_user`
--

INSERT INTO `admin_user` (`id`, `user_name`, `password_hash`, `is_active`, `created_at`, `last_login`) VALUES
(1, 'Admin01', '$2y$10$O8pxs5eMmC9VPEA6LCHzRuV2hq3jGfcAKp3FxH66L7DbCfVqV7mG.', 1, '2025-09-06 15:52:56', '2025-09-14 16:40:27'),
(3, 'admin03', '$2y$10$YdcawNkWQ5.eRXmoiLmQKuKdKAtjNP3eNAKYyYBEcUT0P3L3m1OLK', 1, '2025-09-14 10:18:30', '2025-09-14 17:18:42');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` int NOT NULL,
  `user_id` varchar(13) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`cart_id`, `user_id`, `status`, `created_at`, `updated_at`) VALUES
(1, '68BC714CC9432', 'active', '2025-09-10 14:05:00', '2025-09-10 14:05:00'),
(2, '68C3495611F9F', 'active', '2025-09-13 14:07:41', '2025-09-13 14:07:41'),
(5, '68C695AAC8D05', 'active', '2025-09-14 10:15:29', '2025-09-14 10:15:29');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `cart_item_id` int NOT NULL,
  `cart_id` int NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `variant_id` bigint UNSIGNED DEFAULT NULL,
  `qty` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` bigint UNSIGNED NOT NULL,
  `user_id` char(13) NOT NULL,
  `seller_user_id` char(13) DEFAULT NULL,
  `status` enum('pending','processing','ready_to_ship','shipped','delivered','canceled','refund') NOT NULL DEFAULT 'pending',
  `total_amount` decimal(12,2) NOT NULL,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `shipping_fee` decimal(12,2) NOT NULL DEFAULT '0.00',
  `net_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` datetime DEFAULT NULL,
  `packed_at` datetime DEFAULT NULL,
  `shipped_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `seller_user_id`, `status`, `total_amount`, `discount_amount`, `shipping_fee`, `net_amount`, `created_at`, `paid_at`, `packed_at`, `shipped_at`, `delivered_at`, `updated_at`) VALUES
(44, '68C3495611F9F', '68BC714CC9432', 'shipped', 109.00, 0.00, 35.00, 109.00, '2025-09-14 13:29:24', NULL, NULL, NULL, NULL, '2025-09-14 15:33:05'),
(45, '68BC714CC9432', '68C3495611F9F', 'delivered', 135.00, 0.00, 35.00, 135.00, '2025-09-14 14:48:31', NULL, NULL, NULL, NULL, '2025-09-14 16:34:45'),
(47, '68C695AAC8D05', '68BC714CC9432', 'pending', 72.00, 0.00, 35.00, 72.00, '2025-09-14 17:15:48', NULL, NULL, NULL, NULL, '2025-09-14 17:15:48'),
(48, '68C695AAC8D05', '68C3495611F9F', 'pending', 139.00, 0.00, 35.00, 139.00, '2025-09-14 17:16:58', NULL, NULL, NULL, NULL, '2025-09-14 17:16:58'),
(49, '68BC714CC9432', '68C695AAC8D05', 'delivered', 55.00, 0.00, 35.00, 55.00, '2025-09-14 17:22:09', NULL, NULL, NULL, NULL, '2025-09-14 17:23:38');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `user_id` char(13) NOT NULL,
  `qty` int NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `variant_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `user_id`, `qty`, `price`, `subtotal`, `created_at`, `updated_at`, `variant_id`) VALUES
(15, 44, 14, '68C3495611F9F', 2, 35.00, 70.00, '2025-09-14 13:29:24', '2025-09-14 13:29:24', 27),
(16, 45, 17, '68BC714CC9432', 1, 95.00, 95.00, '2025-09-14 14:48:31', '2025-09-14 14:48:31', 34),
(18, 47, 14, '68C695AAC8D05', 1, 35.00, 35.00, '2025-09-14 17:15:48', '2025-09-14 17:15:48', 27),
(19, 48, 15, '68C695AAC8D05', 1, 99.00, 99.00, '2025-09-14 17:16:58', '2025-09-14 17:16:58', 28),
(20, 49, 19, '68BC714CC9432', 1, 19.00, 19.00, '2025-09-14 17:22:09', '2025-09-14 17:22:09', 38);

--
-- Triggers `order_items`
--
DELIMITER $$
CREATE TRIGGER `trg_order_items_bi` BEFORE INSERT ON `order_items` FOR EACH ROW BEGIN
  DECLARE v_user CHAR(13);
  SELECT user_id INTO v_user FROM orders WHERE order_id = NEW.order_id LIMIT 1;
  SET NEW.user_id = v_user;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_order_items_bu` BEFORE UPDATE ON `order_items` FOR EACH ROW BEGIN
  DECLARE v_user CHAR(13);
  SELECT user_id INTO v_user FROM orders WHERE order_id = NEW.order_id LIMIT 1;
  SET NEW.user_id = v_user;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` bigint UNSIGNED NOT NULL,
  `seller_user_id` char(13) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` mediumtext,
  `category` enum('ความงามและของใช้ส่วนตัว','เครื่องใช้ไฟฟ้า & อิเล็กทรอนิกส์','บ้าน & ของตกแต่ง','อาหาร & เครื่องดื่ม','กีฬา & กิจกรรมกลางแจ้ง','เด็ก & ของเล่น','หนังสือ & ความบันเทิง','สัตว์เลี้ยง','ยานยนต์ & อุปกรณ์เสริม','ผลิตภัณฑ์เพื่อสุขภาพ','เกม & อุปกรณ์เสริม','สินค้าแม่ & เด็ก','สินค้าประเภทอื่น ๆ') NOT NULL DEFAULT 'สินค้าประเภทอื่น ๆ',
  `sku` varchar(100) DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `stock_qty` int NOT NULL DEFAULT '0',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `is_in_stock` tinyint(1) NOT NULL DEFAULT '1',
  `main_image_url` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `in_stock` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `seller_user_id`, `name`, `description`, `category`, `sku`, `price`, `stock_qty`, `status`, `is_in_stock`, `main_image_url`, `created_at`, `updated_at`, `deleted_at`, `in_stock`) VALUES
(9, '68BC714CC9432', 'ฟุตบอล', '-', 'กีฬา & กิจกรรมกลางแจ้ง', 'SPORT-250913-F601BC', 200.00, 0, 'active', 1, '/shop/img_products/68BC714CC9432/9/28db4e106df1d733.webp', '2025-09-13 23:42:00', '2025-09-13 23:42:00', NULL, 1),
(10, '68BC714CC9432', 'เสื้อแจ็คเก็ตผ้าร่ม งานดี ใส่สบาย เสื้อแจ็คเก็ตเสื้อเบสบอลกันลมคุณภาพสูงแบบเข้ารูปสําห รับผู้ชาย มีซิป มีกระเป๋า2 JK039', '-', 'ความงามและของใช้ส่วนตัว', 'BEAU-250914-721AFB', 158.00, 0, 'active', 1, '/shop/img_products/68BC714CC9432/10/70dc8c642ecc4073.webp', '2025-09-14 00:15:15', '2025-09-14 00:15:15', NULL, 1),
(12, '68BC714CC9432', 'ผู้ชายกันน้ํากีฬานาฬิกาสายซิลิโคนน้ําหนักเบานาฬิกาเวลาดิจิตอลนาฬิกาข้อมือของขวัญผู้ชาย', '-', 'ความงามและของใช้ส่วนตัว', 'BEAU-250914-151A86', 88.00, 0, 'active', 1, '/shop/img_products/68BC714CC9432/12/ed88faac1338fa11.webp', '2025-09-14 00:19:25', '2025-09-14 00:19:25', NULL, 1),
(13, '68BC714CC9432', 'คุณภาพสูง หนัง PU เข็มขัด สำหรับผู้ชาย ด้วย หัวเข็มขัดอัตโนมัติ ทนต่อการสึกหรอ เหมาะสำหรับธุรกิจทุกประเภทฉากชีวิต', '-', 'ความงามและของใช้ส่วนตัว', 'BEAU-250914-627692', 55.00, 0, 'active', 1, '/shop/img_products/68BC714CC9432/13/34aeef8c9b1b0395.webp', '2025-09-14 00:21:35', '2025-09-14 00:21:35', NULL, 1),
(14, '68BC714CC9432', 'เหมือนฝัน แว่นกันแดดโพลาไรซ์สีสันสดใส - ไม่จํากัดเพศ สําหรับขับรถ/ตกปลา/เดินป่า', '-', 'ความงามและของใช้ส่วนตัว', 'BEAU-250914-1BB7AA', 35.00, 0, 'active', 1, '/shop/img_products/68BC714CC9432/14/6b7e6f0450ab9dbc.webp', '2025-09-14 00:25:21', '2025-09-14 00:25:21', NULL, 1),
(15, '68C3495611F9F', 'แป้งคุมมัน Maybelline FIT ME MATTE+PORELESS POWDER', '-', 'ความงามและของใช้ส่วนตัว', 'BEAU-250914-ADA191', 99.00, 0, 'active', 1, '/shop/img_products/68C3495611F9F/15/d99cae5919dbdc38.webp', '2025-09-14 00:29:56', '2025-09-14 00:29:56', NULL, 1),
(16, '68C3495611F9F', 'Sasi ศศิ ชูการ์ รัช ลิป ทิ้นท์ ขนาด 2 กรัม และ 3 กรัม', 'New‼️sasi Sugar Rush Lip Tint #ทินท์เนื้อน้ำsasi❣️ชุ่มฉ่ำ สีชัด สดใสทั้งวัน❣️\r\nลิปทิ้นท์เนื้อน้ำสีสวยสดใส ให้ความสดชื่นชุ่มฉ่ำ ทาง่าย ลื่นเรียบเนียนไม่สะดุด สีชัดเคลือบแนบสนิทไปกับริมฝีปากด้วย Oil-based coating technology เบาสบาย ไม่เหนียวเหนอะหนะ แห้งไว ติดทน พร้อมการบำรุงให้ริมฝีปากดูชุ่มฉ่ำไม่แห้งกร้านด้วยโอลีฟออยล์   \r\nโจโจบาออยล์ วิตามิน E และสารสกัดจากว่านหางจระเข้ มีกลิ่นหอมจากผลไม้ ที่จะทำให้คุณสดชื่นสดใสทุกครั้งที่ทา พร้อมแจกความสดชื่นสดใส กับ 5 เฉดสี สนุกได้ไม่ซ้ำ ชุ่มฉ่ำสดใส\r\n01 Berry​\r\n02 Carrot​\r\n03 Papaya \r\n04 Cantaloupe ​หมดอายุ 02.26\r\n05 Watermelon​', 'ความงามและของใช้ส่วนตัว', 'BEAU-250914-9D3A45', 109.00, 0, 'active', 1, '/shop/img_products/68C3495611F9F/16/a2a446514daec4e5.webp', '2025-09-14 00:32:53', '2025-09-14 00:37:29', NULL, 1),
(17, '68C3495611F9F', 'มาส์กหน้า VC น้องฉัตร Ratcha Vit c bio facial mask Mask / Vit C Glassy Facial Mask', 'วิธีใช้ \r\n1.วางแผ่นมาส์กลงบนผิวหน้าที่สะอาด โดยให้แผ่นรองสีขาวอยู่ด้านนอก\r\n2.ลอกแผ่นรองสีขาวออกใช้นิ้วมือเกลี่ยแผ่นมาส์กไล่ฟองอากาศ\r\n3.ทิ้งไว้ประมาณ 15-20 นาที จากนั้นนำแผ่นมาส์กออก\r\n4.ใช้นิ้วนวดเบาๆ ่วใบหน้าเพื่อให้สารอาหารเข้าสู่ผิวโดยไม่ต้องล้างออก', 'ความงามและของใช้ส่วนตัว', 'BEAU-250914-3B49CC', 95.00, 0, 'active', 1, '/shop/img_products/68C3495611F9F/17/66b80bcc9cff7adb.webp', '2025-09-14 00:43:47', '2025-09-14 00:44:50', NULL, 1),
(18, '68C3495611F9F', 'กระเป๋าสะพายข้าง สะพายไหล่แฟชั่น หนังPU', 'กระเป๋าสะพายข้าง ทรงคลาสสิค ที่ใช้ได้ทุกงาน ทุกโอกาส ดีไซด์หูจับเป็นงานหนังคุณภาพ สาวๆถือเป็นพร๊พไปเที่ยวได้เก๋ๆ สะพายน่ารักกันไปเลย #ตรงปกด้วยกล้าการันตี.\r\n▶️ วัสดุทำจากหนัง PU ใช้งานทนทาน\r\n▶️ ขนาด กว้าง 5ซม. สูง 13 ซม.  ยาว 20ซม.\r\n▶️ มีให้เลือก 2สี ( ขาว,  ดำ)', 'ความงามและของใช้ส่วนตัว', 'BEAU-250914-537E2C', 99.00, 0, 'active', 1, '/shop/img_products/68C3495611F9F/18/bdaab33ca84df2a0.webp', '2025-09-14 15:23:34', '2025-09-14 15:23:34', NULL, 1),
(19, '68C695AAC8D05', 'จานอาหารหมา', 'จานดีๆทนทาน รับประกัน100%', 'สัตว์เลี้ยง', 'PET-250914-D607EC', 19.00, 0, 'active', 1, '/shop/img_products/68C695AAC8D05/19/2d78839655a37678.png', '2025-09-14 17:20:36', '2025-09-14 17:21:11', NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `image_id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `seller_user_id` char(13) NOT NULL,
  `image_url` varchar(500) NOT NULL,
  `sort_order` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`image_id`, `product_id`, `seller_user_id`, `image_url`, `sort_order`, `is_primary`, `created_at`) VALUES
(20, 9, '68BC714CC9432', '/shop/img_products/68BC714CC9432/9/28db4e106df1d733.webp', 0, 1, '2025-09-13 23:42:00'),
(21, 9, '68BC714CC9432', '/shop/img_products/68BC714CC9432/9/2a2d0f01de3b1d7d.png', 1, 0, '2025-09-13 23:42:00'),
(22, 9, '68BC714CC9432', '/shop/img_products/68BC714CC9432/9/2ca13059107cc461.jpg', 2, 0, '2025-09-13 23:42:00'),
(23, 10, '68BC714CC9432', '/shop/img_products/68BC714CC9432/10/70dc8c642ecc4073.webp', 0, 1, '2025-09-14 00:15:15'),
(24, 10, '68BC714CC9432', '/shop/img_products/68BC714CC9432/10/9eb8226d1f7e1cb2.webp', 1, 0, '2025-09-14 00:15:15'),
(25, 12, '68BC714CC9432', '/shop/img_products/68BC714CC9432/12/ed88faac1338fa11.webp', 0, 1, '2025-09-14 00:19:25'),
(26, 12, '68BC714CC9432', '/shop/img_products/68BC714CC9432/12/c0f06f3c152d61c7.webp', 1, 0, '2025-09-14 00:19:25'),
(27, 13, '68BC714CC9432', '/shop/img_products/68BC714CC9432/13/34aeef8c9b1b0395.webp', 0, 1, '2025-09-14 00:21:35'),
(28, 13, '68BC714CC9432', '/shop/img_products/68BC714CC9432/13/473021034f16296f.webp', 1, 0, '2025-09-14 00:21:35'),
(29, 14, '68BC714CC9432', '/shop/img_products/68BC714CC9432/14/6b7e6f0450ab9dbc.webp', 0, 1, '2025-09-14 00:25:21'),
(30, 14, '68BC714CC9432', '/shop/img_products/68BC714CC9432/14/b11fe3b7e066db7c.webp', 1, 0, '2025-09-14 00:25:21'),
(31, 14, '68BC714CC9432', '/shop/img_products/68BC714CC9432/14/a4d55622a314805d.webp', 2, 0, '2025-09-14 00:25:21'),
(32, 15, '68C3495611F9F', '/shop/img_products/68C3495611F9F/15/d99cae5919dbdc38.webp', 0, 1, '2025-09-14 00:29:56'),
(33, 16, '68C3495611F9F', '/shop/img_products/68C3495611F9F/16/a2a446514daec4e5.webp', 0, 1, '2025-09-14 00:32:53'),
(34, 16, '68C3495611F9F', '/shop/img_products/68C3495611F9F/16/15d4ecc67b1d5d96.webp', 1, 0, '2025-09-14 00:32:53'),
(35, 16, '68C3495611F9F', '/shop/img_products/68C3495611F9F/16/0610ead05bab1996.webp', 2, 0, '2025-09-14 00:32:53'),
(36, 16, '68C3495611F9F', '/shop/img_products/68C3495611F9F/16/99b3b747989eb77a.webp', 3, 0, '2025-09-14 00:32:53'),
(37, 16, '68C3495611F9F', '/shop/img_products/68C3495611F9F/16/ef40840e4d01dcb8.webp', 4, 0, '2025-09-14 00:32:53'),
(38, 17, '68C3495611F9F', '/shop/img_products/68C3495611F9F/17/66b80bcc9cff7adb.webp', 0, 1, '2025-09-14 00:43:47'),
(39, 17, '68C3495611F9F', '/shop/img_products/68C3495611F9F/17/e5e192d6ceeb7de5.webp', 1, 0, '2025-09-14 00:43:47'),
(40, 17, '68C3495611F9F', '/shop/img_products/68C3495611F9F/17/1c5947c6e717ad88.webp', 2, 0, '2025-09-14 00:43:47'),
(41, 18, '68C3495611F9F', '/shop/img_products/68C3495611F9F/18/bdaab33ca84df2a0.webp', 0, 1, '2025-09-14 15:23:34'),
(42, 18, '68C3495611F9F', '/shop/img_products/68C3495611F9F/18/481cb9cd1e81148c.webp', 1, 0, '2025-09-14 15:23:34'),
(43, 18, '68C3495611F9F', '/shop/img_products/68C3495611F9F/18/e1d48694b855846e.webp', 2, 0, '2025-09-14 15:23:34'),
(44, 19, '68C695AAC8D05', '/shop/img_products/68C695AAC8D05/19/2d78839655a37678.png', 0, 1, '2025-09-14 17:20:36');

-- --------------------------------------------------------

--
-- Table structure for table `product_variants`
--

CREATE TABLE `product_variants` (
  `variant_id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `user_id` char(13) NOT NULL,
  `sku` varchar(64) NOT NULL,
  `attributes_json` json NOT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `stock_qty` int NOT NULL DEFAULT '0',
  `is_available` tinyint(1) NOT NULL DEFAULT '1',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `in_stock` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `product_variants`
--

INSERT INTO `product_variants` (`variant_id`, `product_id`, `user_id`, `sku`, `attributes_json`, `price`, `stock_qty`, `is_available`, `status`, `created_at`, `updated_at`, `in_stock`) VALUES
(20, 9, '68BC714CC9432', 'SPORT-250913-348B1A', '{\"ตัวเลือก\": \"1\"}', 200.00, 0, 1, 'active', '2025-09-13 23:42:00', '2025-09-13 23:42:00', 1),
(21, 9, '68BC714CC9432', 'SPORT-250913-7A40EB', '{\"ตัวเลือก\": \"2\"}', 250.00, 0, 1, 'active', '2025-09-13 23:42:00', '2025-09-13 23:42:00', 1),
(22, 9, '68BC714CC9432', 'SPORT-250913-4374A6', '{\"ตัวเลือก\": \"3\"}', 300.00, 0, 1, 'active', '2025-09-13 23:42:00', '2025-09-13 23:42:00', 1),
(23, 10, '68BC714CC9432', 'BEAU-250914-6906C9', '{\"ตัวเลือก\": \"jk039-gy\"}', 158.00, 0, 1, 'active', '2025-09-14 00:15:15', '2025-09-14 00:15:15', 1),
(25, 12, '68BC714CC9432', 'BEAU-250914-809AD8', '{\"ตัวเลือก\": \"1\"}', 88.00, 0, 1, 'active', '2025-09-14 00:19:25', '2025-09-14 00:19:25', 1),
(26, 13, '68BC714CC9432', 'BEAU-250914-EBE3DF', '{\"ตัวเลือก\": \"1\"}', 55.00, 0, 1, 'active', '2025-09-14 00:21:35', '2025-09-14 00:21:35', 1),
(27, 14, '68BC714CC9432', 'BEAU-250914-622D25', '{\"ตัวเลือก\": \"1\"}', 35.00, 0, 1, 'active', '2025-09-14 00:25:21', '2025-09-14 00:25:21', 1),
(28, 15, '68C3495611F9F', 'BEAU-250914-E1AC26', '{\"ตัวเลือก\": \"1\"}', 99.00, 0, 1, 'active', '2025-09-14 00:29:56', '2025-09-14 00:29:56', 1),
(29, 16, '68C3495611F9F', 'BEAU-250914-127C49', '{\"ตัวเลือก\": \"1\"}', 109.00, 0, 1, 'active', '2025-09-14 00:32:53', '2025-09-14 00:37:29', 1),
(30, 16, '68C3495611F9F', 'BEAU-250914-C300D3', '{\"ตัวเลือก\": \"2\"}', 109.00, 0, 1, 'active', '2025-09-14 00:32:53', '2025-09-14 00:37:29', 1),
(31, 16, '68C3495611F9F', 'BEAU-250914-AA81D1', '{\"ตัวเลือก\": \"3\"}', 109.00, 0, 1, 'active', '2025-09-14 00:32:53', '2025-09-14 00:37:29', 1),
(32, 16, '68C3495611F9F', 'BEAU-250914-D3D4D2', '{\"ตัวเลือก\": \"4\"}', 109.00, 0, 1, 'active', '2025-09-14 00:32:53', '2025-09-14 00:37:29', 1),
(33, 16, '68C3495611F9F', 'BEAU-250914-BE18F6', '{\"ตัวเลือก\": \"5\"}', 109.00, 0, 1, 'active', '2025-09-14 00:32:53', '2025-09-14 00:37:29', 1),
(34, 17, '68C3495611F9F', 'BEAU-250914-09C711', '{\"ตัวเลือก\": \"สีส้ม\"}', 95.00, 0, 1, 'active', '2025-09-14 00:43:47', '2025-09-14 00:44:50', 1),
(35, 17, '68C3495611F9F', 'BEAU-250914-C62A21', '{\"ตัวเลือก\": \"สีชมพู\"}', 95.00, 0, 1, 'active', '2025-09-14 00:43:47', '2025-09-14 00:44:50', 1),
(36, 18, '68C3495611F9F', 'BEAU-250914-6B1A6A', '{\"ตัวเลือก\": \"สีดำ\"}', 99.00, 0, 1, 'active', '2025-09-14 15:23:34', '2025-09-14 15:23:34', 1),
(37, 18, '68C3495611F9F', 'BEAU-250914-DB82B9', '{\"ตัวเลือก\": \"สีขาว\"}', 99.00, 0, 1, 'active', '2025-09-14 15:23:34', '2025-09-14 15:23:34', 1),
(38, 19, '68C695AAC8D05', 'PET-250914-A33F9B', '{\"ตัวเลือก\": \"1\"}', 19.00, 0, 1, 'active', '2025-09-14 17:20:36', '2025-09-14 17:21:11', 1);

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `review_id` bigint UNSIGNED NOT NULL,
  `user_id` char(13) NOT NULL,
  `order_id` bigint UNSIGNED DEFAULT NULL,
  `rating` tinyint NOT NULL,
  `comment` text,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `gender` enum('ชาย','หญิง','อื่นๆ') NOT NULL,
  `birthdate` date NOT NULL,
  `email` varchar(255) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `house_number` varchar(100) DEFAULT NULL,
  `soi` varchar(100) NOT NULL,
  `street` varchar(100) NOT NULL,
  `tambon_kwaeng` varchar(100) NOT NULL,
  `district` varchar(100) NOT NULL,
  `province` varchar(100) NOT NULL,
  `postal_code` varchar(10) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `user_id` varchar(13) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `profile_img` varchar(255) NOT NULL DEFAULT 'default.png',
  `type` enum('normal','seller') NOT NULL DEFAULT 'normal',
  `last_login` datetime DEFAULT NULL,
  `last_logout` datetime DEFAULT NULL,
  `is_banned` tinyint(1) DEFAULT '0',
  `ban_start` datetime DEFAULT NULL,
  `ban_end` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `firstname`, `lastname`, `gender`, `birthdate`, `email`, `username`, `password`, `house_number`, `soi`, `street`, `tambon_kwaeng`, `district`, `province`, `postal_code`, `created_at`, `updated_at`, `user_id`, `phone`, `profile_img`, `type`, `last_login`, `last_logout`, `is_banned`, `ban_start`, `ban_end`) VALUES
(1, 'ธนกฤต', 'วงศ์เจริญ', 'ชาย', '2025-09-07', 'thanakrit.wc54@example.com', 'thanakrit54', '$2y$10$WEm.6GP5klUKxY3oXEcBp.FawGQMtxk99jhKKGHCP3ewGtHTbBkRi', '129/47', 'รามอินทรา 39 แยก 3', 'รามอินทรา', 'อนุสาวรีย์', 'บางเขน', 'กรุงเทพมหานคร', '10220', '2025-09-06 17:37:16', '2025-09-14 10:23:24', '68BC714CC9432', '0622543369', 'profile_68BC714CC9432_1757222502.jpg', 'seller', '2025-09-14 17:23:24', '2025-09-14 17:22:22', 0, NULL, NULL),
(2, 'กนกวรรณ', 'ศรีพงษ์', 'หญิง', '2005-06-12', 'kanokwan.sp50@example.com', 'kanokwan50', '$2y$10$Cb3qdmvA2vu8FMXUMFejQ.G1kHHlUBuNv5lruVya.KGGdNsBG35nK', '55/89', 'ลาดปลาเค้า 52', 'ลาดปลาเค้า', 'จระเข้บัว', 'ลาดพร้าว', 'กรุงเทพมหานคร', '10230', '2025-09-11 22:12:38', '2025-09-14 08:53:24', '68C3495611F9F', '0967124453', 'profile_68C3495611F9F_1757628922.jpg', 'seller', '2025-09-14 14:48:42', '2025-09-14 15:53:24', 0, NULL, NULL),
(3, 'ภาคิน', 'ดวงใจ', 'ชาย', '2008-06-06', 'pakin.dj51@example.com', 'pakin51', '$2y$10$reXiAgQcHliz0PFCLqumfue8rgZHT1CKtiqDg2As.O4JT0ECRwWHK', '88/23', 'ประชาชื่น 19', 'ประชาชื่น', 'บางซื่อ', 'บางซื่อ', 'กรุงเทพมหานคร', '10800', '2025-09-14 10:15:06', '2025-09-14 10:23:18', '68C695AAC8D05', '0902786645', 'profile_68C695AAC8D05_1757844977.jpg', 'seller', '2025-09-14 17:22:26', '2025-09-14 17:23:18', 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_seller`
--

CREATE TABLE `user_seller` (
  `seller_id` int NOT NULL,
  `user_id` varchar(64) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `account_type` enum('ส่วนบุคคล','องค์กร') NOT NULL,
  `referral_source` enum('recommend','social','other') NOT NULL,
  `categories_json` json NOT NULL,
  `bank_name` varchar(120) NOT NULL,
  `bank_account_name` varchar(200) NOT NULL,
  `bank_account_number` varchar(30) NOT NULL,
  `bank_account_type` enum('ออมทรัพย์','กระแสรายวัน') NOT NULL,
  `bank_branch` varchar(120) DEFAULT NULL,
  `national_id` char(13) NOT NULL,
  `agreement_1` tinyint(1) NOT NULL DEFAULT '0',
  `agreement_2` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_remark` text,
  `approved_by` varchar(64) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user_seller`
--

INSERT INTO `user_seller` (`seller_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `account_type`, `referral_source`, `categories_json`, `bank_name`, `bank_account_name`, `bank_account_number`, `bank_account_type`, `bank_branch`, `national_id`, `agreement_1`, `agreement_2`, `status`, `admin_remark`, `approved_by`, `approved_at`, `created_at`, `updated_at`) VALUES
(1, '68BC714CC9432', 'ธนกฤต', 'วงศ์เจริญ', 'thanakrit.wc54@example.com', '0622543369', 'ส่วนบุคคล', 'other', '[\"ความงามและของใช้ส่วนตัว\", \"ผลิตภัณฑ์เพื่อสุขภาพ\"]', 'กสิกรไทย', 'ธนกฤต วงศ์เจริญ', '1234567890', 'ออมทรัพย์', 'สยามสแควร์', '1103701234567', 1, 1, 'approved', NULL, 'Admin01', '2025-09-07 14:43:50', '2025-09-07 10:38:02', '2025-09-07 14:43:50'),
(4, '68C3495611F9F', 'กนกวรรณ', 'ศรีพงษ์', 'kanokwan.sp50@example.com', '0967124453', 'ส่วนบุคคล', 'social', '[\"ความงามและของใช้ส่วนตัว\"]', 'กสิกรไทย', 'กนกวรรณ ศรีพงษ์', '4567890123', 'ออมทรัพย์', '-', '3210987654321', 1, 1, 'approved', NULL, 'Admin01', '2025-09-12 11:44:26', '2025-09-12 05:29:44', '2025-09-12 11:44:26'),
(7, '68C695AAC8D05', 'ภาคิน', 'ดวงใจ', 'pakin.dj51@example.com', '0902786645', 'ส่วนบุคคล', 'other', '[\"เกม & อุปกรณ์เสริม\"]', 'กรุงไทย', 'ภาคิน ดวงใจ', '0021234568', 'ออมทรัพย์', '-', '5678901234567', 1, 1, 'approved', NULL, 'admin03', '2025-09-14 17:19:04', '2025-09-14 17:17:50', '2025-09-14 17:19:04');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_user`
--
ALTER TABLE `admin_user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_name` (`user_name`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `user_id_idx` (`user_id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`cart_item_id`),
  ADD KEY `cart_id_idx` (`cart_id`),
  ADD KEY `product_id_idx` (`product_id`),
  ADD KEY `variant_id_idx` (`variant_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `idx_orders_user_created` (`user_id`,`created_at`),
  ADD KEY `idx_orders_status` (`status`),
  ADD KEY `idx_seller_user_id` (`seller_user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `idx_items_order` (`order_id`),
  ADD KEY `idx_items_product` (`product_id`),
  ADD KEY `idx_items_user` (`user_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD UNIQUE KEY `uq_products_seller_sku` (`seller_user_id`,`sku`),
  ADD KEY `idx_products_status` (`status`),
  ADD KEY `idx_products_sku` (`sku`),
  ADD KEY `idx_products_category` (`category`),
  ADD KEY `idx_products_seller` (`seller_user_id`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`image_id`),
  ADD KEY `idx_img_product` (`product_id`),
  ADD KEY `idx_img_seller` (`seller_user_id`);

--
-- Indexes for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD PRIMARY KEY (`variant_id`),
  ADD UNIQUE KEY `uq_variant_user_sku` (`user_id`,`sku`),
  ADD KEY `idx_variant_product` (`product_id`),
  ADD KEY `idx_variant_user` (`user_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `idx_reviews_user` (`user_id`),
  ADD KEY `idx_reviews_order` (`order_id`),
  ADD KEY `idx_reviews_created` (`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `user_seller`
--
ALTER TABLE `user_seller`
  ADD PRIMARY KEY (`seller_id`),
  ADD UNIQUE KEY `uq_user_once` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_user` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_user`
--
ALTER TABLE `admin_user`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `cart_item_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `image_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `product_variants`
--
ALTER TABLE `product_variants`
  MODIFY `variant_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `review_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `user_seller`
--
ALTER TABLE `user_seller`
  MODIFY `seller_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cartitems_cart` FOREIGN KEY (`cart_id`) REFERENCES `cart` (`cart_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cartitems_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cartitems_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`variant_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_order_seller` FOREIGN KEY (`seller_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_orders_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_items_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_seller` FOREIGN KEY (`seller_user_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `fk_img_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_img_seller` FOREIGN KEY (`seller_user_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD CONSTRAINT `fk_variant_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_variant_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
