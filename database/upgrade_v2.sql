USE banyu_urip_db;

-- 1. Tambah peran 'customer' dan relasi customer_id pada tabel users
ALTER TABLE users
    MODIFY COLUMN role ENUM('super_admin', 'admin', 'driver', 'customer') NOT NULL DEFAULT 'driver',
    ADD COLUMN customer_id INT NULL AFTER role,
    ADD CONSTRAINT fk_user_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL;

-- 2. Tambah kolom sumber order, stempel waktu, GPS, tanda tangan digital & status setoran sopir pada orders
ALTER TABLE orders
    ADD COLUMN order_source ENUM('admin', 'customer_portal') NOT NULL DEFAULT 'admin' AFTER customer_id,
    ADD COLUMN started_at DATETIME NULL AFTER delivery_status,
    ADD COLUMN start_gps VARCHAR(60) NULL AFTER started_at,
    ADD COLUMN delivered_gps VARCHAR(60) NULL AFTER delivered_at,
    ADD COLUMN recipient_name VARCHAR(120) NULL AFTER delivered_gps,
    ADD COLUMN recipient_signature VARCHAR(255) NULL AFTER recipient_name,
    ADD COLUMN driver_cash_status ENUM('none', 'held_by_driver', 'submitted', 'verified') NOT NULL DEFAULT 'none' AFTER payment_status;

-- 3. Tabel Pengeluaran Operasional (BBM, Retribusi, Tol/Parkir, Servis)
CREATE TABLE IF NOT EXISTS operational_expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expense_number VARCHAR(40) NOT NULL UNIQUE,
    expense_date DATE NOT NULL,
    truck_id INT NULL,
    driver_id INT NULL,
    order_id INT NULL,
    category ENUM('bbm', 'retribusi', 'tol_parkir', 'perawatan', 'operasional_lain') NOT NULL DEFAULT 'bbm',
    amount DECIMAL(14,2) NOT NULL,
    description VARCHAR(255) NOT NULL,
    receipt_photo VARCHAR(255) NULL,
    recorded_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_exp_date (expense_date),
    CONSTRAINT fk_exp_truck FOREIGN KEY (truck_id) REFERENCES trucks(id) ON DELETE SET NULL,
    CONSTRAINT fk_exp_driver FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_exp_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    CONSTRAINT fk_exp_recorder FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 4. Tabel Setoran Tunai Sopir ke Owner
CREATE TABLE IF NOT EXISTS driver_remittances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    remittance_number VARCHAR(40) NOT NULL UNIQUE,
    driver_id INT NOT NULL,
    remittance_date DATE NOT NULL,
    gross_cash_collected DECIMAL(14,2) NOT NULL,
    expense_deducted DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    net_amount_submitted DECIMAL(14,2) NOT NULL,
    transfer_proof VARCHAR(255) NULL,
    status ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    verified_by INT NULL,
    verified_at DATETIME NULL,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_remit_driver FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_remit_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. Tabel Informasi & Pengumuman Terpusat (Diatur Super Admin)
CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    content TEXT NOT NULL,
    target_role ENUM('all', 'customer', 'driver', 'admin') NOT NULL DEFAULT 'all',
    priority ENUM('info', 'warning', 'urgent') NOT NULL DEFAULT 'info',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    expires_at DATE NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ann_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. Tambah Pengaturan Mode Maintenance pada app_settings
INSERT IGNORE INTO app_settings (setting_key, setting_value, setting_group, setting_label, input_type) VALUES
('maintenance_mode', '0', 'operational', 'Status Mode Maintenance (0 = Normal, 1 = Maintenance)', 'text'),
('maintenance_message', 'Sistem BANYU URIP APP sedang dalam pemeliharaan berkala untuk peningkatan layanan. Silakan coba beberapa saat lagi.', 'operational', 'Pesan Layar Maintenance', 'textarea');