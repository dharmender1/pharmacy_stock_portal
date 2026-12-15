-- Run this ONCE in phpMyAdmin against the existing pharmacy_portal database.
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
