CREATE DATABASE IF NOT EXISTS pharmacy_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pharmacy_portal;

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(80) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pharmacy_pages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pharmacy_name VARCHAR(190) NOT NULL,
  slug VARCHAR(190) NOT NULL UNIQUE,
  address TEXT NULL,
  phone VARCHAR(80) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_uploaded_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS pharmacy_details (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pharmacy_page_id INT UNSIGNED NOT NULL UNIQUE,
  licence_holder VARCHAR(190) NULL,
  drug_license_20 VARCHAR(120) NULL,
  drug_license_21 VARCHAR(120) NULL,
  gstin VARCHAR(30) NULL,
  pharmacist_name VARCHAR(190) NULL,
  pharmacist_registration_no VARCHAR(120) NULL,
  email VARCHAR(190) NULL,
  opening_hours VARCHAR(80) NULL,
  closing_hours VARCHAR(80) NULL,
  weekly_off VARCHAR(80) NULL,
  additional_info TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_pharmacy_details_page FOREIGN KEY (pharmacy_page_id) REFERENCES pharmacy_pages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS medicines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pharmacy_page_id INT UNSIGNED NOT NULL,
  serial_no VARCHAR(40) NULL,
  company_name VARCHAR(190) NULL,
  medicine_name VARCHAR(255) NOT NULL,
  hsn VARCHAR(60) NULL,
  type VARCHAR(100) NULL,
  salt_name VARCHAR(255) NULL,
  batch_no VARCHAR(100) NULL,
  expiry_date DATE NULL,
  purchase_rate DECIMAL(14,4) NULL,
  mrp DECIMAL(14,4) NULL,
  sale_rate DECIMAL(14,4) NULL,
  quantity DECIMAL(14,3) NULL,
  total_stock DECIMAL(16,4) NULL,
  gst_percent DECIMAL(7,3) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_medicine_page_name (pharmacy_page_id, medicine_name),
  INDEX idx_medicine_batch (pharmacy_page_id, batch_no),
  CONSTRAINT fk_medicines_page FOREIGN KEY (pharmacy_page_id) REFERENCES pharmacy_pages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS upload_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pharmacy_page_id INT UNSIGNED NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  total_records INT UNSIGNED NOT NULL DEFAULT 0,
  status VARCHAR(30) NOT NULL,
  message TEXT NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_upload_page (pharmacy_page_id, uploaded_at),
  CONSTRAINT fk_upload_page FOREIGN KEY (pharmacy_page_id) REFERENCES pharmacy_pages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Default login: admin / ChangeMe123! (change immediately after login)
INSERT INTO admins (username, password_hash)
SELECT 'admin', '$2y$12$//QkkGg3LLHX8rgEPgtd0uV6lJdf6Pi1uJjH275GQPFQSOpNyYppK'
WHERE NOT EXISTS (SELECT 1 FROM admins WHERE username = 'admin');
