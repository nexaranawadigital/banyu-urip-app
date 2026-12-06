-- Membuat Database Utama BANYU URIP APP
CREATE DATABASE IF NOT EXISTS banyu_urip_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE banyu_urip_db;

-- 1. Tabel Pengaturan Aplikasi Dinamis (Diatur Super Admin Tanpa Coding)
CREATE TABLE app_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    setting_group ENUM('identity', 'contact', 'finance', 'operational') NOT NULL DEFAULT 'identity',
    setting_label VARCHAR(150) NOT NULL,
    input_type ENUM('text', 'textarea', 'number', 'email', 'image') NOT NULL DEFAULT 'text',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Data Awal Identitas Resmi BANYU URIP APP
INSERT INTO app_settings (setting_key, setting_value, setting_group, setting_label, input_type) VALUES
('app_name', 'BANYU URIP APP', 'identity', 'Nama Brand Aplikasi', 'text'),
('company_name', 'Banyu Urip Mata Air Pegunungan', 'identity', 'Nama Badan Usaha / Perusahaan', 'text'),
('tagline', 'Distribusi Air Bersih Sumber Mata Air Pegunungan', 'identity', 'Slogan / Tagline Aplikasi', 'text'),
('app_logo', 'assets/img/logo-default.png', 'identity', 'Logo Aplikasi', 'image'),
('office_address', 'Sumber Mata Air Pegunungan, Jawa Tengah, Indonesia', 'contact', 'Alamat Kantor & Sumber Mata Air', 'textarea'),
('official_whatsapp', '082110007896', 'contact', 'Nomor WhatsApp Official', 'text'),
('official_email', 'banyuuripapp@gmail.com', 'contact', 'Email Official', 'email'),
('bank_name', 'Bank BCA', 'finance', 'Nama Bank Rekening Utama', 'text'),
('bank_account_number', '1234567890', 'finance', 'Nomor Rekening Pembayaran', 'text'),
('bank_account_holder', 'BANYU URIP', 'finance', 'Nama Pemilik Rekening', 'text'),
('default_price_per_tank', '350000', 'operational', 'Harga Standar per Tangki 8.000 L (Rp)', 'number'),
('invoice_footer_note', 'Terima kasih telah mempercayakan kebutuhan air bersih Anda kepada BANYU URIP APP.', 'finance', 'Catatan Kaki Invoice & Surat Jalan', 'textarea');

-- 2. Tabel Pengguna & Hak Akses (Super Admin, Admin Operasional, Sopir)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(120) NULL,
    phone_wa VARCHAR(25) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin', 'driver') NOT NULL DEFAULT 'driver',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Akun Super Admin Awal (Username: owner | Password default: password -> Segera ganti setelah login!)
INSERT INTO users (full_name, username, email, phone_wa, password_hash, role, is_active) VALUES
('Owner Banyu Urip', 'owner', 'banyuuripapp@gmail.com', '082110007896', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin', 1);

-- 3. Tabel Armada 3 Truk Tangki (Kapasitas 8.000 Liter)
CREATE TABLE trucks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plate_number VARCHAR(20) NOT NULL UNIQUE,
    truck_name VARCHAR(80) NOT NULL,
    capacity_liters INT NOT NULL DEFAULT 8000,
    default_driver_id INT NULL,
    status ENUM('available', 'on_delivery', 'maintenance') NOT NULL DEFAULT 'available',
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_truck_driver FOREIGN KEY (default_driver_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Data Awal 3 Truk Tangki Operasional
INSERT INTO trucks (plate_number, truck_name, capacity_liters, status) VALUES
('H 8001 BU', 'Armada 01 - Tangki 8.000 L', 8000, 'available'),
('H 8002 BU', 'Armada 02 - Tangki 8.000 L', 8000, 'available'),
('H 8003 BU', 'Armada 03 - Tangki 8.000 L', 8000, 'available');

-- 4. Tabel Pelanggan (Segmen B2B Korporasi & B2C Retail/UMKM)
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_code VARCHAR(30) NOT NULL UNIQUE,
    customer_type ENUM('B2B', 'B2C') NOT NULL DEFAULT 'B2C',
    name VARCHAR(150) NOT NULL,
    pic_name VARCHAR(120) NULL,
    phone_wa VARCHAR(25) NOT NULL,
    email VARCHAR(120) NULL,
    address TEXT NOT NULL,
    maps_url VARCHAR(255) NULL,
    custom_price_per_tank DECIMAL(12,2) NULL COMMENT 'NULL = menggunakan harga standar dari app_settings',
    credit_limit DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Batas maksimal piutang tempo (khusus B2B)',
    payment_terms_days INT NOT NULL DEFAULT 0 COMMENT '0 = Tunai/Transfer Langsung, 7/14/30 = Hari Tempo',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_customer_type (customer_type),
    INDEX idx_customer_phone (phone_wa)
) ENGINE=InnoDB;

-- 5. Tabel Transaksi Order & Surat Jalan Digital
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(40) NOT NULL UNIQUE,
    delivery_note_number VARCHAR(40) NOT NULL UNIQUE,
    customer_id INT NOT NULL,
    truck_id INT NULL,
    driver_id INT NULL,
    order_date DATE NOT NULL,
    scheduled_date DATE NOT NULL,
    tank_count INT NOT NULL DEFAULT 1,
    volume_liters INT NOT NULL DEFAULT 8000,
    unit_price DECIMAL(12,2) NOT NULL,
    total_amount DECIMAL(14,2) NOT NULL,
    payment_method ENUM('cash', 'transfer', 'tempo') NOT NULL DEFAULT 'cash',
    payment_status ENUM('unpaid', 'partial', 'paid', 'overdue') NOT NULL DEFAULT 'unpaid',
    due_date DATE NOT NULL,
    delivery_status ENUM('pending', 'assigned', 'on_the_way', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
    delivery_proof_photo VARCHAR(255) NULL,
    delivered_at DATETIME NULL,
    notes TEXT NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_schedule (scheduled_date, delivery_status),
    INDEX idx_order_payment (payment_status, due_date),
    CONSTRAINT fk_order_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
    CONSTRAINT fk_order_truck FOREIGN KEY (truck_id) REFERENCES trucks(id) ON DELETE SET NULL,
    CONSTRAINT fk_order_driver FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_order_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. Tabel Pencatatan Pembayaran (Tunai Sopir, Transfer Bank & Pelunasan Tempo)
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payment_number VARCHAR(40) NOT NULL UNIQUE,
    order_id INT NOT NULL,
    customer_id INT NOT NULL,
    payment_date DATE NOT NULL,
    amount DECIMAL(14,2) NOT NULL,
    method ENUM('cash', 'transfer') NOT NULL,
    proof_file VARCHAR(255) NULL,
    verified_by INT NULL,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payment_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
    CONSTRAINT fk_payment_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
    CONSTRAINT fk_payment_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 7. Tabel Pertahanan Anti Brute-Force Login
CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    username_attempted VARCHAR(50) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB;

-- 8. Tabel Jejak Audit Keamanan (Security Log)
CREATE TABLE security_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sec_created (created_at)
) ENGINE=InnoDB;