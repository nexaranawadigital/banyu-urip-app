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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username_attempted` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ip_time` (`ip_address`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `phone_wa`, `password_hash`, `role`, `customer_id`, `is_active`, `last_login_at`, `created_at`, `updated_at`) VALUES ('1', 'Owner Banyu Urip', 'owner', 'nexaranawadigital@gmail.com', '082110007896', '$2y$10$ELgB9FrXJPLryLEOWYovnOmCkZA./HdhxQq5QgQnHEMQGWRWqsv7a', 'super_admin', NULL, '1', '2026-12-10 08:44:01', '2026-12-06 04:26:20', '2026-12-15 09:31:14');

SET FOREIGN_KEY_CHECKS = 1;
