-- BANYU URIP APP SQL Dump (Developer: Nexaranawa Digital)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `announcements`;
CREATE TABLE `announcements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_role` enum('all','customer','driver','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `priority` enum('info','warning','urgent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'info',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `expires_at` date DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_ann_creator` (`created_by`),
  CONSTRAINT `fk_ann_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `announcements` (`id`, `title`, `content`, `target_role`, `priority`, `is_active`, `expires_at`, `created_by`, `created_at`) VALUES ('1', 'penting semangat!!!', 'Ayo Lur luaskan pundi2mu', 'all', 'info', '1', '2026-12-06', '1', '2026-12-06 08:27:36');

DROP TABLE IF EXISTS `app_settings`;
CREATE TABLE `app_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci,
  `setting_group` enum('identity','contact','finance','operational') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'identity',
  `setting_label` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `input_type` enum('text','textarea','number','email','image') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('1', 'app_name', 'BANYU URIP APP', 'identity', 'Nama Brand Aplikasi', 'text', '2026-12-06 04:26:20');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('2', 'company_name', 'Banyu Urip Mata Air Pegunungan', 'identity', 'Nama Badan Usaha / Perusahaan', 'text', '2026-12-06 04:26:20');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('3', 'tagline', 'Distribusi Air Bersih Sumber Mata Air Pegunungan', 'identity', 'Slogan / Tagline Aplikasi', 'text', '2026-12-06 04:26:20');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('4', 'app_logo', 'assets/img/logo-default.png', 'identity', 'Logo Aplikasi', 'image', '2026-12-06 04:26:20');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('5', 'office_address', 'Sumber Mata Air Pegunungan, Jawa Tengah, Indonesia', 'contact', 'Alamat Kantor & Sumber Mata Air', 'textarea', '2026-12-06 04:26:20');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('6', 'official_whatsapp', '082110007896', 'contact', 'Nomor WhatsApp Official', 'text', '2026-12-06 04:26:20');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('7', 'official_email', 'banyuuripapp@gmail.com', 'contact', 'Email Official', 'email', '2026-12-06 04:26:20');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('8', 'bank_name', 'Bank BCA', 'finance', 'Nama Bank Rekening Utama', 'text', '2026-12-06 04:26:20');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('9', 'bank_account_number', '1234567890', 'finance', 'Nomor Rekening Pembayaran', 'text', '2026-12-06 04:26:20');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('10', 'bank_account_holder', 'BANYU URIP', 'finance', 'Nama Pemilik Rekening', 'text', '2026-12-06 04:26:20');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('11', 'default_price_per_tank', '350000', 'operational', 'Harga Standar per Tangki 8.000 L (Rp)', 'number', '2026-12-06 04:26:20');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('12', 'invoice_footer_note', 'Terima kasih telah mempercayakan kebutuhan air bersih Anda kepada BANYU URIP APP.', 'finance', 'Catatan Kaki Invoice & Surat Jalan', 'textarea', '2026-12-06 04:26:20');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('13', 'maintenance_mode', '0', 'operational', 'Status Mode Maintenance (0 = Normal, 1 = Maintenance)', 'text', '2026-12-06 08:11:03');
INSERT INTO `app_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `setting_label`, `input_type`, `updated_at`) VALUES ('14', 'maintenance_message', 'Sistem BANYU URIP APP sedang dalam pemeliharaan berkala untuk peningkatan layanan. Silakan coba beberapa saat lagi.', 'operational', 'Pesan Layar Maintenance', 'textarea', '2026-12-06 08:11:03');

DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `customer_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_type` enum('B2B','B2C') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'B2C',
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pic_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone_wa` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `maps_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `custom_price_per_tank` decimal(12,2) DEFAULT NULL COMMENT 'NULL = menggunakan harga standar dari app_settings',
  `credit_limit` decimal(14,2) NOT NULL DEFAULT '0.00' COMMENT 'Batas maksimal piutang tempo (khusus B2B)',
  `payment_terms_days` int NOT NULL DEFAULT '0' COMMENT '0 = Tunai/Transfer Langsung, 7/14/30 = Hari Tempo',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customer_code` (`customer_code`),
  KEY `idx_customer_type` (`customer_type`),
  KEY `idx_customer_phone` (`phone_wa`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `customers` (`id`, `customer_code`, `customer_type`, `name`, `pic_name`, `phone_wa`, `email`, `address`, `maps_url`, `custom_price_per_tank`, `credit_limit`, `payment_terms_days`, `is_active`, `created_at`) VALUES ('1', 'B2B-0001', 'B2B', 'abc', 'bapak abc', '082110007896', NULL, 'semarang', 'https://share.google/mhqGKLyszhRDX2RrK', '350000.00', '5000000.00', '14', '1', '2026-12-06 05:53:48');
INSERT INTO `customers` (`id`, `customer_code`, `customer_type`, `name`, `pic_name`, `phone_wa`, `email`, `address`, `maps_url`, `custom_price_per_tank`, `credit_limit`, `payment_terms_days`, `is_active`, `created_at`) VALUES ('2', 'B2C-0002', 'B2C', 'bmx', 'bapak bmx', '082110007896', NULL, 'Semarang', 'https://share.google/8ErcFMsCrXkXtP8zj', '400000.00', '0.00', '0', '1', '2026-12-06 05:55:00');

DROP TABLE IF EXISTS `driver_remittances`;
CREATE TABLE `driver_remittances` (
  `id` int NOT NULL AUTO_INCREMENT,
  `remittance_number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `driver_id` int NOT NULL,
  `remittance_date` date NOT NULL,
  `gross_cash_collected` decimal(14,2) NOT NULL,
  `expense_deducted` decimal(14,2) NOT NULL DEFAULT '0.00',
  `net_amount_submitted` decimal(14,2) NOT NULL,
  `transfer_proof` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','verified','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `verified_by` int DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remittance_number` (`remittance_number`),
  KEY `fk_remit_driver` (`driver_id`),
  KEY `fk_remit_verifier` (`verified_by`),
  CONSTRAINT `fk_remit_driver` FOREIGN KEY (`driver_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_remit_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `driver_remittances` (`id`, `remittance_number`, `driver_id`, `remittance_date`, `gross_cash_collected`, `expense_deducted`, `net_amount_submitted`, `transfer_proof`, `status`, `verified_by`, `verified_at`, `notes`, `created_at`) VALUES ('1', 'SETOR-20261206-0001', '2', '2026-12-06', '400000.00', '50000.00', '350000.00', NULL, 'verified', '3', '2026-12-06 10:12:43', 'cod', '2026-12-06 10:12:23');

DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username_attempted` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ip_time` (`ip_address`,`attempted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `operational_expenses`;
CREATE TABLE `operational_expenses` (
  `id` int NOT NULL AUTO_INCREMENT,
  `expense_number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expense_date` date NOT NULL,
  `expense_group` enum('field','fixed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'field',
  `truck_id` int DEFAULT NULL,
  `driver_id` int DEFAULT NULL,
  `order_id` int DEFAULT NULL,
  `category` enum('bbm','retribusi','tol_parkir','perawatan','operasional_lain','gaji','listrik_utilitas','pajak_kir','angsuran_asuransi','overhead_lain') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bbm',
  `amount` decimal(14,2) NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `receipt_photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recorded_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `expense_number` (`expense_number`),
  KEY `idx_exp_date` (`expense_date`),
  KEY `fk_exp_truck` (`truck_id`),
  KEY `fk_exp_driver` (`driver_id`),
  KEY `fk_exp_order` (`order_id`),
  KEY `fk_exp_recorder` (`recorded_by`),
  CONSTRAINT `fk_exp_driver` FOREIGN KEY (`driver_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_exp_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_exp_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_exp_truck` FOREIGN KEY (`truck_id`) REFERENCES `trucks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `operational_expenses` (`id`, `expense_number`, `expense_date`, `expense_group`, `truck_id`, `driver_id`, `order_id`, `category`, `amount`, `description`, `receipt_photo`, `recorded_by`, `created_at`) VALUES ('1', 'EXP-20261206-0001', '2026-12-06', 'field', '3', '2', NULL, 'bbm', '50000.00', 'bio solar spbu demak', NULL, '2', '2026-12-06 09:43:49');
INSERT INTO `operational_expenses` (`id`, `expense_number`, `expense_date`, `expense_group`, `truck_id`, `driver_id`, `order_id`, `category`, `amount`, `description`, `receipt_photo`, `recorded_by`, `created_at`) VALUES ('2', 'FIX-20261206-0002', '2026-12-06', 'fixed', NULL, '2', NULL, 'gaji', '100000.00', 'bonus', NULL, '1', '2026-12-06 10:36:39');
INSERT INTO `operational_expenses` (`id`, `expense_number`, `expense_date`, `expense_group`, `truck_id`, `driver_id`, `order_id`, `category`, `amount`, `description`, `receipt_photo`, `recorded_by`, `created_at`) VALUES ('3', 'FIX-20261206-0003', '2026-12-06', 'fixed', NULL, NULL, NULL, 'listrik_utilitas', '50000.00', 'token listrik', NULL, '3', '2026-12-06 10:52:33');

DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `delivery_note_number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` int NOT NULL,
  `order_source` enum('admin','customer_portal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'admin',
  `truck_id` int DEFAULT NULL,
  `driver_id` int DEFAULT NULL,
  `order_date` date NOT NULL,
  `scheduled_date` date NOT NULL,
  `tank_count` int NOT NULL DEFAULT '1',
  `volume_liters` int NOT NULL DEFAULT '8000',
  `unit_price` decimal(12,2) NOT NULL,
  `total_amount` decimal(14,2) NOT NULL,
  `payment_method` enum('cash','transfer','tempo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash',
  `payment_status` enum('unpaid','partial','paid','overdue') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `driver_cash_status` enum('none','held_by_driver','submitted','verified') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `due_date` date NOT NULL,
  `delivery_status` enum('pending','assigned','on_the_way','delivered','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `started_at` datetime DEFAULT NULL,
  `start_gps` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `delivery_proof_photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `delivered_gps` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recipient_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recipient_signature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_number` (`order_number`),
  UNIQUE KEY `delivery_note_number` (`delivery_note_number`),
  KEY `idx_order_schedule` (`scheduled_date`,`delivery_status`),
  KEY `idx_order_payment` (`payment_status`,`due_date`),
  KEY `fk_order_customer` (`customer_id`),
  KEY `fk_order_truck` (`truck_id`),
  KEY `fk_order_driver` (`driver_id`),
  KEY `fk_order_creator` (`created_by`),
  CONSTRAINT `fk_order_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_order_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_order_driver` FOREIGN KEY (`driver_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_order_truck` FOREIGN KEY (`truck_id`) REFERENCES `trucks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `orders` (`id`, `order_number`, `delivery_note_number`, `customer_id`, `order_source`, `truck_id`, `driver_id`, `order_date`, `scheduled_date`, `tank_count`, `volume_liters`, `unit_price`, `total_amount`, `payment_method`, `payment_status`, `driver_cash_status`, `due_date`, `delivery_status`, `started_at`, `start_gps`, `delivery_proof_photo`, `delivered_at`, `delivered_gps`, `recipient_name`, `recipient_signature`, `notes`, `created_by`, `created_at`) VALUES ('1', 'ORD-20261207-0001', 'SJ-20261207-0001', '1', 'admin', '1', '2', '2026-12-06', '2026-12-07', '7', '56000', '350000.00', '2450000.00', 'tempo', 'paid', 'none', '2026-12-21', 'delivered', NULL, NULL, NULL, '2026-12-06 06:56:47', NULL, NULL, NULL, 'kirim pagi, diterima satpam', '1', '2026-12-06 05:57:43');
INSERT INTO `orders` (`id`, `order_number`, `delivery_note_number`, `customer_id`, `order_source`, `truck_id`, `driver_id`, `order_date`, `scheduled_date`, `tank_count`, `volume_liters`, `unit_price`, `total_amount`, `payment_method`, `payment_status`, `driver_cash_status`, `due_date`, `delivery_status`, `started_at`, `start_gps`, `delivery_proof_photo`, `delivered_at`, `delivered_gps`, `recipient_name`, `recipient_signature`, `notes`, `created_by`, `created_at`) VALUES ('2', 'ORD-20261210-0002', 'SJ-20261210-0002', '2', 'admin', '2', '2', '2026-12-06', '2026-12-10', '1', '8000', '400000.00', '400000.00', 'cash', 'paid', 'none', '2026-12-10', 'delivered', NULL, NULL, NULL, '2026-12-06 06:56:56', NULL, NULL, NULL, 'kirim pagi, diterima satpam', '1', '2026-12-06 05:59:52');
INSERT INTO `orders` (`id`, `order_number`, `delivery_note_number`, `customer_id`, `order_source`, `truck_id`, `driver_id`, `order_date`, `scheduled_date`, `tank_count`, `volume_liters`, `unit_price`, `total_amount`, `payment_method`, `payment_status`, `driver_cash_status`, `due_date`, `delivery_status`, `started_at`, `start_gps`, `delivery_proof_photo`, `delivered_at`, `delivered_gps`, `recipient_name`, `recipient_signature`, `notes`, `created_by`, `created_at`) VALUES ('3', 'ORD-20261206-0003', 'SJ-20261206-0003', '1', 'customer_portal', '3', '2', '2026-12-06', '2026-12-06', '11', '88000', '350000.00', '3850000.00', 'tempo', 'unpaid', 'none', '2026-12-20', 'delivered', '2026-12-06 08:50:10', NULL, NULL, '2026-12-06 09:32:27', NULL, 'abc', 'uploads/ttd_20261206_093227_cd552c9fb4537b6a.png', 'kirim siang, diterima satpam', '4', '2026-12-06 08:46:52');
INSERT INTO `orders` (`id`, `order_number`, `delivery_note_number`, `customer_id`, `order_source`, `truck_id`, `driver_id`, `order_date`, `scheduled_date`, `tank_count`, `volume_liters`, `unit_price`, `total_amount`, `payment_method`, `payment_status`, `driver_cash_status`, `due_date`, `delivery_status`, `started_at`, `start_gps`, `delivery_proof_photo`, `delivered_at`, `delivered_gps`, `recipient_name`, `recipient_signature`, `notes`, `created_by`, `created_at`) VALUES ('4', 'ORD-20261206-0004', 'SJ-20261206-0004', '2', 'customer_portal', '3', '2', '2026-12-06', '2026-12-06', '1', '8000', '400000.00', '400000.00', 'transfer', 'overdue', 'none', '2026-12-06', 'delivered', '2026-12-06 09:34:55', '-6.951878,110.589024', NULL, '2026-12-06 09:36:02', '-6.951878,110.589024', 'sdsadasd', 'uploads/ttd_20261206_093602_85aed193f501c6a5.png', 'kirim siang, diterima tetangga', '5', '2026-12-06 09:34:02');
INSERT INTO `orders` (`id`, `order_number`, `delivery_note_number`, `customer_id`, `order_source`, `truck_id`, `driver_id`, `order_date`, `scheduled_date`, `tank_count`, `volume_liters`, `unit_price`, `total_amount`, `payment_method`, `payment_status`, `driver_cash_status`, `due_date`, `delivery_status`, `started_at`, `start_gps`, `delivery_proof_photo`, `delivered_at`, `delivered_gps`, `recipient_name`, `recipient_signature`, `notes`, `created_by`, `created_at`) VALUES ('5', 'ORD-20261206-0005', 'SJ-20261206-0005', '1', 'customer_portal', '3', '2', '2026-12-06', '2026-12-06', '1', '8000', '350000.00', '350000.00', 'transfer', 'paid', 'none', '2026-12-06', 'delivered', '2026-12-06 09:39:44', '-6.951878,110.589024', NULL, '2026-12-06 10:11:33', '-6.951878,110.589024', 'wqww', 'uploads/ttd_20261206_101133_2dc758703600d3ff.png', 'kabari kalo mau nyampe', '4', '2026-12-06 09:36:59');
INSERT INTO `orders` (`id`, `order_number`, `delivery_note_number`, `customer_id`, `order_source`, `truck_id`, `driver_id`, `order_date`, `scheduled_date`, `tank_count`, `volume_liters`, `unit_price`, `total_amount`, `payment_method`, `payment_status`, `driver_cash_status`, `due_date`, `delivery_status`, `started_at`, `start_gps`, `delivery_proof_photo`, `delivered_at`, `delivered_gps`, `recipient_name`, `recipient_signature`, `notes`, `created_by`, `created_at`) VALUES ('6', 'ORD-20261206-0006', 'SJ-20261206-0006', '2', 'customer_portal', '1', '2', '2026-12-06', '2026-12-06', '1', '8000', '400000.00', '400000.00', 'cash', 'paid', 'verified', '2026-12-06', 'delivered', '2026-12-06 10:11:14', '-6.951878,110.589024', NULL, '2026-12-06 10:11:51', '-6.951878,110.589024', 'e233232434', 'uploads/ttd_20261206_101151_49887cc387dc02e2.png', 'kabari kalo mau nyampe', '5', '2026-12-06 10:08:30');
INSERT INTO `orders` (`id`, `order_number`, `delivery_note_number`, `customer_id`, `order_source`, `truck_id`, `driver_id`, `order_date`, `scheduled_date`, `tank_count`, `volume_liters`, `unit_price`, `total_amount`, `payment_method`, `payment_status`, `driver_cash_status`, `due_date`, `delivery_status`, `started_at`, `start_gps`, `delivery_proof_photo`, `delivered_at`, `delivered_gps`, `recipient_name`, `recipient_signature`, `notes`, `created_by`, `created_at`) VALUES ('7', 'ORD-20261210-0007', 'SJ-20261210-0007', '1', 'admin', '1', '2', '2026-12-10', '2026-12-10', '2', '16000', '350000.00', '700000.00', 'transfer', 'unpaid', 'none', '2026-12-10', 'assigned', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', '2026-12-10 09:43:13');
INSERT INTO `orders` (`id`, `order_number`, `delivery_note_number`, `customer_id`, `order_source`, `truck_id`, `driver_id`, `order_date`, `scheduled_date`, `tank_count`, `volume_liters`, `unit_price`, `total_amount`, `payment_method`, `payment_status`, `driver_cash_status`, `due_date`, `delivery_status`, `started_at`, `start_gps`, `delivery_proof_photo`, `delivered_at`, `delivered_gps`, `recipient_name`, `recipient_signature`, `notes`, `created_by`, `created_at`) VALUES ('8', 'ORD-20261210-0008', 'SJ-20261210-0008', '2', 'admin', '1', '2', '2026-12-10', '2026-12-10', '1', '8000', '400000.00', '400000.00', 'cash', 'unpaid', 'none', '2026-12-10', 'assigned', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', '2026-12-10 09:43:35');

DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `payment_number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` int NOT NULL,
  `customer_id` int NOT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `method` enum('cash','transfer') COLLATE utf8mb4_unicode_ci NOT NULL,
  `proof_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verified_by` int DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_number` (`payment_number`),
  KEY `fk_payment_order` (`order_id`),
  KEY `fk_payment_customer` (`customer_id`),
  KEY `fk_payment_verifier` (`verified_by`),
  CONSTRAINT `fk_payment_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_payment_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_payment_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `payments` (`id`, `payment_number`, `order_id`, `customer_id`, `payment_date`, `amount`, `method`, `proof_file`, `verified_by`, `notes`, `created_at`) VALUES ('1', 'PAY-20261206-0001', '2', '2', '2026-12-06', '400000.00', 'cash', NULL, '1', NULL, '2026-12-06 07:09:26');
INSERT INTO `payments` (`id`, `payment_number`, `order_id`, `customer_id`, `payment_date`, `amount`, `method`, `proof_file`, `verified_by`, `notes`, `created_at`) VALUES ('2', 'PAY-20261206-0002', '1', '1', '2026-12-06', '2450000.00', 'transfer', NULL, '3', NULL, '2026-12-06 07:30:25');
INSERT INTO `payments` (`id`, `payment_number`, `order_id`, `customer_id`, `payment_date`, `amount`, `method`, `proof_file`, `verified_by`, `notes`, `created_at`) VALUES ('3', 'PAY-20261206-0003', '6', '2', '2026-12-06', '400000.00', 'cash', NULL, '3', 'Verifikasi otomatis dari SETOR-20261206-0001', '2026-12-06 10:12:43');
INSERT INTO `payments` (`id`, `payment_number`, `order_id`, `customer_id`, `payment_date`, `amount`, `method`, `proof_file`, `verified_by`, `notes`, `created_at`) VALUES ('4', 'PAY-20261210-0004', '5', '1', '2026-12-10', '350000.00', 'transfer', NULL, '3', 'BNI ybs', '2026-12-10 08:35:51');

DROP TABLE IF EXISTS `security_logs`;
CREATE TABLE `security_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sec_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=155 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('1', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 05:34:11');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('2', '1', 'CHANGE_PASSWORD', 'Pengguna memperbarui password akun.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 05:35:16');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('3', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 05:35:24');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('4', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 05:35:39');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('5', '1', 'CREATE_USER', 'Menambahkan akun baru: sopir1 (driver)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 05:49:59');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('6', '1', 'CREATE_CUSTOMER', 'Menambahkan pelanggan B2B-0001 - abc (B2B)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 05:53:48');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('7', '1', 'CREATE_CUSTOMER', 'Menambahkan pelanggan B2C-0002 - bmx (B2C)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 05:55:00');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('8', '1', 'CREATE_ORDER', 'Membuat order ORD-20261207-0001 untuk abc (7 tangki)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 05:57:43');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('9', '1', 'CREATE_ORDER', 'Membuat order ORD-20261210-0002 untuk bmx (1 tangki)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 05:59:52');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('10', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 06:00:55');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('11', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 06:01:10');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('12', '2', 'COMPLETE_DELIVERY', 'Menyelesaikan pengiriman order ORD-20261207-0001', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 06:56:47');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('13', '2', 'COMPLETE_DELIVERY', 'Menyelesaikan pengiriman order ORD-20261210-0002', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 06:56:56');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('14', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 06:57:31');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('15', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 06:57:36');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('16', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 06:58:09');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('17', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:07:47');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('18', '1', 'RECORD_PAYMENT', 'Verifikasi pembayaran PAY-20261206-0001 sebesar Rp 400.000 untuk order ORD-20261210-0002', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:09:26');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('19', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:26:03');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('20', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:26:13');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('21', '1', 'CREATE_USER', 'Menambahkan akun baru: operator1 (admin)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:27:46');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('22', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:27:50');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('23', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:28:02');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('24', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:29:21');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('25', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:29:25');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('26', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:30:05');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('27', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:30:08');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('28', '3', 'RECORD_PAYMENT', 'Verifikasi pembayaran PAY-20261206-0002 sebesar Rp 2.450.000 untuk order ORD-20261207-0001', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:30:25');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('29', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:35:43');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('30', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 07:35:48');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('31', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:23:33');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('32', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:23:39');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('33', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:25:22');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('34', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:25:27');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('35', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:25:44');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('36', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:25:47');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('37', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:25:58');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('38', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:26:04');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('39', '1', 'CREATE_ANNOUNCEMENT', 'Menerbitkan informasi: penting semangat!!!', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:27:36');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('40', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:40:46');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('41', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:40:49');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('42', '1', 'CREATE_USER', 'Menambahkan akun baru: abc (customer)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:43:18');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('43', '1', 'CREATE_USER', 'Menambahkan akun baru: bmx (customer)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:44:18');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('44', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:45:33');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('45', '4', 'LOGIN_SUCCESS', 'Login berhasil sebagai customer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:45:43');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('46', '4', 'CREATE_ORDER', 'Order ORD-20261206-0003 (customer_portal) untuk abc (11 tangki)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:46:52');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('47', '4', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:48:00');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('48', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:48:04');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('49', '3', 'UPDATE_TRUCK', 'Memperbarui data armada H 8003 BU (available)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:49:28');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('50', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:49:48');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('51', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:49:53');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('52', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:50:19');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('53', '4', 'LOGIN_SUCCESS', 'Login berhasil sebagai customer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:50:23');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('54', '4', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:51:25');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('55', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 08:51:30');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('56', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:28:15');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('57', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:28:18');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('58', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:29:14');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('59', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:29:18');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('60', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:31:04');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('61', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:31:09');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('62', '2', 'COMPLETE_DELIVERY', 'Selesai bongkar ORD-20261206-0003 diterima oleh abc', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:32:27');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('63', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:33:15');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('64', '5', 'LOGIN_SUCCESS', 'Login berhasil sebagai customer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:33:30');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('65', '5', 'CREATE_ORDER', 'Order ORD-20261206-0004 (customer_portal) untuk bmx (1 tangki)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:34:02');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('66', '5', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:34:26');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('67', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:34:31');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('68', '3', 'START_DELIVERY', 'Mulai kirim order ORD-20261206-0004 (GPS: -6.951878,110.589024)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:34:55');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('69', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:35:22');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('70', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:35:27');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('71', '2', 'COMPLETE_DELIVERY', 'Selesai bongkar ORD-20261206-0004 diterima oleh sdsadasd', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:36:02');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('72', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:36:05');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('73', NULL, 'LOGIN_FAILED', 'Gagal login dengan username: ktm', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:36:15');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('74', '4', 'LOGIN_SUCCESS', 'Login berhasil sebagai customer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:36:28');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('75', '4', 'CREATE_ORDER', 'Order ORD-20261206-0005 (customer_portal) untuk abc (1 tangki)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:36:59');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('76', '4', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:37:51');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('77', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:37:56');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('78', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:39:19');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('79', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:39:23');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('80', '2', 'START_DELIVERY', 'Mulai kirim order ORD-20261206-0005 (GPS: -6.951878,110.589024)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:39:44');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('81', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:40:25');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('82', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:40:30');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('83', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:41:26');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('84', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:41:31');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('85', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:41:41');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('86', '4', 'LOGIN_SUCCESS', 'Login berhasil sebagai customer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:41:46');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('87', '4', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:42:22');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('88', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:42:26');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('89', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:42:42');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('90', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:42:46');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('91', '2', 'CREATE_EXPENSE', 'Mencatat pengeluaran EXP-20261206-0001 (bbm) sebesar Rp 50.000', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:43:49');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('92', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:44:04');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('93', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:44:10');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('94', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:44:34');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('95', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 09:44:38');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('96', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:03:55');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('97', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:03:59');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('98', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:06:36');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('99', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:06:39');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('100', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:08:10');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('101', '5', 'LOGIN_SUCCESS', 'Login berhasil sebagai customer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:08:14');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('102', '5', 'CREATE_ORDER', 'Order ORD-20261206-0006 (customer_portal) untuk bmx (1 tangki)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:08:30');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('103', '5', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:08:34');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('104', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:08:37');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('105', '3', 'UPDATE_TRUCK', 'Memperbarui data armada H 8001 BU (available)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:09:27');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('106', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:10:27');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('107', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:10:30');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('108', '2', 'START_DELIVERY', 'Mulai kirim order ORD-20261206-0006 (GPS: -6.951878,110.589024)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:11:14');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('109', '2', 'COMPLETE_DELIVERY', 'Selesai bongkar ORD-20261206-0005 diterima oleh wqww', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:11:33');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('110', '2', 'COMPLETE_DELIVERY', 'Selesai bongkar ORD-20261206-0006 diterima oleh e233232434', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:11:51');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('111', '2', 'SUBMIT_REMITTANCE', 'Sopir mengajukan setoran SETOR-20261206-0001 bersih sebesar Rp 350.000', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:12:23');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('112', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:12:32');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('113', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:12:36');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('114', '3', 'VERIFY_REMITTANCE', 'Memverifikasi setoran SETOR-20261206-0001 sebesar Rp 350.000', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:12:43');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('115', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:13:34');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('116', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:14:46');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('117', '1', 'UPDATE_TRUCK', 'Memperbarui data armada H 8002 BU (available)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:15:04');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('118', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:19:10');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('119', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:19:13');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('120', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:19:37');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('121', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:19:39');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('122', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:32:03');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('123', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:32:08');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('124', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:33:44');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('125', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:33:49');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('126', '1', 'CREATE_EXPENSE', 'Mencatat Pengeluaran Pokok/Tetap FIX-20261206-0002 (gaji) sebesar Rp 100.000', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:36:39');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('127', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:51:27');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('128', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:51:36');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('129', '3', 'CREATE_EXPENSE', 'Mencatat Pengeluaran Pokok/Tetap FIX-20261206-0003 (listrik_utilitas) sebesar Rp 50.000', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 10:52:33');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('130', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0', '2026-12-06 18:57:08');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('131', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0', '2026-12-06 19:15:52');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('132', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '127.0.0.1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', '2026-12-06 19:19:01');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('133', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '127.0.0.1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', '2026-12-06 19:20:59');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('134', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 19:23:44');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('135', '2', 'LOGIN_FAILED', 'Gagal login dengan username: Sopir1', '127.0.0.1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Mobile Safari/537.36', '2026-12-06 20:16:30');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('136', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '127.0.0.1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Mobile Safari/537.36', '2026-12-06 20:16:39');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('137', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '127.0.0.1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', '2026-12-10 08:23:45');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('138', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:27:01');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('139', '1', 'LOGOUT', 'Pengguna keluar dari sistem.', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:28:56');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('140', '4', 'LOGIN_SUCCESS', 'Login berhasil sebagai customer', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:29:15');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('141', '4', 'LOGOUT', 'Pengguna keluar dari sistem.', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:30:24');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('142', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:31:06');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('143', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:31:56');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('144', '2', 'LOGIN_SUCCESS', 'Login berhasil sebagai driver', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:32:10');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('145', '2', 'LOGOUT', 'Pengguna keluar dari sistem.', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:33:16');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('146', '3', 'LOGIN_SUCCESS', 'Login berhasil sebagai admin', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:33:21');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('147', '3', 'RECORD_PAYMENT', 'Verifikasi pembayaran PAY-20261210-0004 sebesar Rp 350.000 untuk order ORD-20261206-0005', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:35:51');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('148', '3', 'LOGOUT', 'Pengguna keluar dari sistem.', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:36:53');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('149', '4', 'LOGIN_SUCCESS', 'Login berhasil sebagai customer', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:37:06');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('150', '4', 'LOGOUT', 'Pengguna keluar dari sistem.', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:38:06');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('151', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:38:15');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('152', '1', 'LOGIN_SUCCESS', 'Login berhasil sebagai super_admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:44:01');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('153', '1', 'CREATE_ORDER', 'Order ORD-20261210-0007 (admin) untuk abc (2 tangki)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:43:13');
INSERT INTO `security_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES ('154', '1', 'CREATE_ORDER', 'Order ORD-20261210-0008 (admin) untuk bmx (1 tangki)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:43:35');

DROP TABLE IF EXISTS `trucks`;
CREATE TABLE `trucks` (
  `id` int NOT NULL AUTO_INCREMENT,
  `plate_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `truck_name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacity_liters` int NOT NULL DEFAULT '8000',
  `default_driver_id` int DEFAULT NULL,
  `status` enum('available','on_delivery','maintenance') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plate_number` (`plate_number`),
  KEY `fk_truck_driver` (`default_driver_id`),
  CONSTRAINT `fk_truck_driver` FOREIGN KEY (`default_driver_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `trucks` (`id`, `plate_number`, `truck_name`, `capacity_liters`, `default_driver_id`, `status`, `notes`, `created_at`) VALUES ('1', 'H 8001 BU', 'Armada 01 - Tangki 8.000 L', '8000', '2', 'available', NULL, '2026-12-06 04:26:20');
INSERT INTO `trucks` (`id`, `plate_number`, `truck_name`, `capacity_liters`, `default_driver_id`, `status`, `notes`, `created_at`) VALUES ('2', 'H 8002 BU', 'Armada 02 - Tangki 8.000 L', '8000', '2', 'available', NULL, '2026-12-06 04:26:20');
INSERT INTO `trucks` (`id`, `plate_number`, `truck_name`, `capacity_liters`, `default_driver_id`, `status`, `notes`, `created_at`) VALUES ('3', 'H 8003 BU', 'Armada 03 - Tangki 8.000 L', '8000', '2', 'available', NULL, '2026-12-06 04:26:20');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone_wa` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('super_admin','admin','driver','customer') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'driver',
  `customer_id` int DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `fk_user_customer` (`customer_id`),
  CONSTRAINT `fk_user_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `phone_wa`, `password_hash`, `role`, `customer_id`, `is_active`, `last_login_at`, `created_at`, `updated_at`) VALUES ('1', 'Owner Banyu Urip', 'owner', 'nexaranawadigital@gmail.com', '082110007896', '$2y$10$ELgB9FrXJPLryLEOWYovnOmCkZA./HdhxQq5QgQnHEMQGWRWqsv7a', 'super_admin', NULL, '1', '2026-12-10 08:44:01', '2026-12-06 04:26:20', '2026-12-15 09:31:14');
INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `phone_wa`, `password_hash`, `role`, `customer_id`, `is_active`, `last_login_at`, `created_at`, `updated_at`) VALUES ('2', 'sopir1', 'sopir1', NULL, '082110007896', '$2y$10$zShDU7mpJY9qoHyx2JOmPuKlm1LcAMScXzM2e0Z.JHx47XpTAzkr.', 'driver', NULL, '1', '2026-12-10 08:32:10', '2026-12-06 05:49:59', '2026-12-10 08:32:10');
INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `phone_wa`, `password_hash`, `role`, `customer_id`, `is_active`, `last_login_at`, `created_at`, `updated_at`) VALUES ('3', 'operator', 'operator1', NULL, '082110007896', '$2y$10$sqrfbM4f9M5GT5kdwZUOE.roY2aBr.CwiqbPdfH96spNgECworMWG', 'admin', NULL, '1', '2026-12-10 08:33:21', '2026-12-06 07:27:46', '2026-12-10 08:33:21');
INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `phone_wa`, `password_hash`, `role`, `customer_id`, `is_active`, `last_login_at`, `created_at`, `updated_at`) VALUES ('4', 'mister abc', 'abc', NULL, '082110007896', '$2y$10$u0rxGQDd.VR0WxAupJ.HrO7eJzV1f7E.8C70cnTm/G1WjJ2zzzeqq', 'customer', '1', '1', '2026-12-10 08:37:06', '2026-12-06 08:43:18', '2026-12-10 08:37:06');
INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `phone_wa`, `password_hash`, `role`, `customer_id`, `is_active`, `last_login_at`, `created_at`, `updated_at`) VALUES ('5', 'mister bmx', 'bmx', NULL, '082110007896', '$2y$10$WncL7zPnYVveNCUJEKza4edkxl11UoZHsDtuFLK6VakDQBVG6T6Ua', 'customer', '2', '1', '2026-12-06 10:08:14', '2026-12-06 08:44:18', '2026-12-06 10:08:14');

SET FOREIGN_KEY_CHECKS = 1;
