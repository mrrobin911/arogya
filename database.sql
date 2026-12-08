-- ============================================================================
-- UP Medical Store Information & Compliance Website
-- Database Schema & Complete Sample Data (MySQL 8.0+ / MariaDB 10.5+)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `up_medical_store`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `up_medical_store`;

-- ----------------------------------------------------------------------------
-- 1. Admins Table
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin login: username = admin, password = Admin@123
INSERT INTO `admins` (`id`, `username`, `full_name`, `email`, `password_hash`) VALUES
(1, 'admin', 'Rajesh Kumar Sharma', 'admin@aarogyacarepharmacy.in', '$2y$12$uf5IMxnw8RS.g7055Nl5IuikFuCXkEHMZHpfiu0rIVAyf6/l0.k3C')
ON DUPLICATE KEY UPDATE
  `full_name` = VALUES(`full_name`),
  `email` = VALUES(`email`);

-- ----------------------------------------------------------------------------
-- 2. Pharmacy Details Table
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pharmacy_details` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pharmacy_name` VARCHAR(200) NOT NULL DEFAULT '',
  `tagline` VARCHAR(255) DEFAULT '',
  `short_description` TEXT DEFAULT NULL,
  `drug_licence_number` VARCHAR(120) NOT NULL DEFAULT '',
  `licence_holder_name` VARCHAR(150) NOT NULL DEFAULT '',
  `licence_validity` VARCHAR(100) DEFAULT '',
  `licensed_address` TEXT DEFAULT NULL,
  `contact_phone` VARCHAR(30) NOT NULL DEFAULT '',
  `contact_email` VARCHAR(150) DEFAULT '',
  `opening_hours` VARCHAR(150) NOT NULL DEFAULT '',
  `google_maps_url` VARCHAR(500) DEFAULT '',
  `low_stock_threshold` INT UNSIGNED NOT NULL DEFAULT 10,
  `is_hospital_pharmacy` TINYINT(1) NOT NULL DEFAULT 0,
  `ptr_ptc_applicable` TINYINT(1) NOT NULL DEFAULT 0,
  `ptr_ptc_details` TEXT DEFAULT NULL,
  `public_website_url` VARCHAR(300) DEFAULT '',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pharmacy_details` (
  `id`, `pharmacy_name`, `tagline`, `short_description`,
  `drug_licence_number`, `licence_holder_name`, `licence_validity`,
  `licensed_address`, `contact_phone`, `contact_email`,
  `opening_hours`, `google_maps_url`, `low_stock_threshold`,
  `is_hospital_pharmacy`, `ptr_ptc_applicable`, `ptr_ptc_details`,
  `public_website_url`
) VALUES (
  1,
  'Aarogya Care Medical Store',
  'Licensed Retail & Dispensing Pharmacy',
  'Aarogya Care Medical Store is a licensed community pharmacy in Lucknow providing genuine medicines, transparent stock availability, and qualified pharmacist guidance.',
  'UP-LKO-20B/21B-DEMO-2026',
  'Rajesh Kumar Sharma',
  'Valid up to 31 Dec 2029',
  'Shop No. 14, Ground Floor, Hazratganj Main Market, Lucknow, Uttar Pradesh - 226001',
  '+91 98765 43210',
  'contact@aarogyacarepharmacy.in',
  'Mon - Sat: 8:30 AM - 10:00 PM | Sun: 9:30 AM - 2:00 PM',
  'https://maps.google.com/?q=Hazratganj+Lucknow+Uttar+Pradesh',
  15,
  0,
  0,
  'Not applicable for standalone retail pharmacy. Enable this option in Admin Panel if operating as an attached hospital pharmacy.',
  'http://localhost/up-medical-store-compliance/'
)
ON DUPLICATE KEY UPDATE
  `pharmacy_name` = VALUES(`pharmacy_name`),
  `tagline` = VALUES(`tagline`),
  `short_description` = VALUES(`short_description`),
  `drug_licence_number` = VALUES(`drug_licence_number`),
  `licence_holder_name` = VALUES(`licence_holder_name`),
  `licence_validity` = VALUES(`licence_validity`),
  `licensed_address` = VALUES(`licensed_address`),
  `contact_phone` = VALUES(`contact_phone`),
  `contact_email` = VALUES(`contact_email`),
  `opening_hours` = VALUES(`opening_hours`),
  `google_maps_url` = VALUES(`google_maps_url`),
  `low_stock_threshold` = VALUES(`low_stock_threshold`),
  `ptr_ptc_details` = VALUES(`ptr_ptc_details`),
  `public_website_url` = VALUES(`public_website_url`);

-- ----------------------------------------------------------------------------
-- 3. Pharmacists Table
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pharmacists` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `qualification` VARCHAR(150) NOT NULL,
  `registration_number` VARCHAR(120) NOT NULL,
  `registration_authority` VARCHAR(200) DEFAULT '',
  `photo_path` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pharmacists_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pharmacists` (`id`, `full_name`, `qualification`, `registration_number`, `registration_authority`, `photo_path`, `is_active`) VALUES
(1, 'Rohan Verma', 'B.Pharm (Bachelor of Pharmacy)', 'UPPC-DEMO-45821', 'Uttar Pradesh Pharmacy Council, Lucknow', 'assets/uploads/pharmacists/sample-pharmacist-1.svg', 1),
(2, 'Priya Mishra', 'D.Pharm (Diploma in Pharmacy)', 'UPPC-DEMO-51904', 'Uttar Pradesh Pharmacy Council, Lucknow', 'assets/uploads/pharmacists/sample-pharmacist-2.svg', 1)
ON DUPLICATE KEY UPDATE
  `full_name` = VALUES(`full_name`),
  `qualification` = VALUES(`qualification`),
  `registration_number` = VALUES(`registration_number`),
  `registration_authority` = VALUES(`registration_authority`),
  `photo_path` = VALUES(`photo_path`),
  `is_active` = VALUES(`is_active`);

-- ----------------------------------------------------------------------------
-- 4. Medicine Categories Table
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medicine_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `medicine_categories` (`id`, `category_name`, `description`) VALUES
(1, 'Tablets', 'Oral solid dosage tablets'),
(2, 'Capsules', 'Oral capsule formulations'),
(3, 'Syrups & Suspensions', 'Oral liquid formulations'),
(4, 'Injections', 'Parenteral ampoules and vials'),
(5, 'Ointments & Creams', 'Topical dermatological preparations'),
(6, 'Drops', 'Eye, ear, and nasal drops'),
(7, 'Inhalers & Nebulizers', 'Respiratory care formulations'),
(8, 'First Aid & Surgical', 'Dressings, bandages, and medical consumables'),
(9, 'Other', 'General medical supplies')
ON DUPLICATE KEY UPDATE `category_name` = VALUES(`category_name`);

-- ----------------------------------------------------------------------------
-- 5. Medicines Table
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medicines` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicine_name` VARCHAR(200) NOT NULL,
  `generic_name` VARCHAR(200) NOT NULL,
  `brand_name` VARCHAR(150) DEFAULT '',
  `category_id` INT UNSIGNED NOT NULL,
  `available_quantity` INT NOT NULL DEFAULT 0,
  `low_stock_limit` INT UNSIGNED DEFAULT NULL,
  `mrp` DECIMAL(10,2) DEFAULT NULL,
  `stock_status` ENUM('In Stock', 'Low Stock', 'Out of Stock') NOT NULL DEFAULT 'Out of Stock',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_medicines_category` (`category_id`),
  KEY `idx_medicines_status` (`stock_status`),
  KEY `idx_medicines_name` (`medicine_name`),
  CONSTRAINT `fk_medicines_category`
    FOREIGN KEY (`category_id`) REFERENCES `medicine_categories` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `medicines` (`id`, `medicine_name`, `generic_name`, `brand_name`, `category_id`, `available_quantity`, `low_stock_limit`, `mrp`, `stock_status`) VALUES
(1, 'Dolo 650 Tablet', 'Paracetamol 650 mg', 'Micro Labs', 1, 140, 20, 33.60, 'In Stock'),
(2, 'Calpol 500 Tablet', 'Paracetamol 500 mg', 'GSK', 1, 95, 15, 16.50, 'In Stock'),
(3, 'Azithral 500 Tablet', 'Azithromycin 500 mg', 'Alembic', 1, 12, 15, 131.00, 'Low Stock'),
(4, 'Augmentin 625 Duo', 'Amoxycillin 500 mg + Clavulanic Acid 125 mg', 'GSK', 1, 48, 15, 201.00, 'In Stock'),
(5, 'Pan 40 Tablet', 'Pantoprazole 40 mg', 'Alkem', 1, 110, 20, 155.00, 'In Stock'),
(6, 'Metformin 500 SR', 'Metformin Hydrochloride 500 mg', 'USV Ltd', 1, 75, 15, 42.00, 'In Stock'),
(7, 'Telma 40 Tablet', 'Telmisartan 40 mg', 'Glenmark', 1, 9, 15, 189.00, 'Low Stock'),
(8, 'Omez 20 Capsule', 'Omeprazole 20 mg', 'Dr. Reddy''s', 2, 85, 15, 59.00, 'In Stock'),
(9, 'Becosules Capsule', 'Vitamin B-Complex + Vitamin C', 'Pfizer', 2, 120, 20, 54.00, 'In Stock'),
(10, 'Benadryl Cough Syrup 150ml', 'Diphenhydramine + Ammonium Chloride', 'Johnson & Johnson', 3, 28, 10, 129.00, 'In Stock'),
(11, 'Digene Gel Mint 200ml', 'Dried Aluminium Hydroxide + Magnesium', 'Abbott', 3, 18, 10, 156.00, 'In Stock'),
(12, 'Moxikind-CV Dry Syrup', 'Amoxycillin + Clavulanate Oral Suspension', 'Mankind', 3, 6, 10, 68.00, 'Low Stock'),
(13, 'Monocef 1g Injection', 'Ceftriaxone 1000 mg', 'Aristo', 4, 24, 10, 61.50, 'In Stock'),
(14, 'Betadine Ointment 20g', 'Povidone-Iodine 5% w/w', 'Win-Medicare', 5, 34, 10, 118.00, 'In Stock'),
(15, 'Volini Gel 30g', 'Diclofenac Diethylamine Gel', 'Sun Pharma', 5, 0, 10, 130.00, 'Out of Stock'),
(16, 'Refresh Tears Eye Drop 10ml', 'Carboxymethylcellulose Sodium 0.5%', 'Allergan', 6, 22, 10, 152.00, 'In Stock'),
(17, 'Asthalin Inhaler 100mcg', 'Salbutamol 100 mcg', 'Cipla', 7, 14, 10, 168.00, 'In Stock'),
(18, 'Budecort 200 Inhaler', 'Budesonide 200 mcg', 'Cipla', 7, 0, 10, 395.00, 'Out of Stock'),
(19, 'Electral ORS Sachet 21.8g', 'Oral Rehydration Salts IP', 'FDC Ltd', 9, 160, 25, 22.00, 'In Stock'),
(20, 'Sterile Cotton Bandage Roll', 'Absorbent Gauze Bandage 10cm x 4m', 'Medisafe', 8, 45, 15, 35.00, 'In Stock')
ON DUPLICATE KEY UPDATE
  `medicine_name` = VALUES(`medicine_name`),
  `generic_name` = VALUES(`generic_name`),
  `brand_name` = VALUES(`brand_name`),
  `category_id` = VALUES(`category_id`),
  `available_quantity` = VALUES(`available_quantity`),
  `low_stock_limit` = VALUES(`low_stock_limit`),
  `mrp` = VALUES(`mrp`),
  `stock_status` = VALUES(`stock_status`);

-- ----------------------------------------------------------------------------
-- 6. Stock Update History Table
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stock_update_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `update_type` ENUM('Manual Add', 'Manual Edit', 'Manual Delete', 'CSV Import', 'Weekly Verification') NOT NULL,
  `items_affected` INT UNSIGNED NOT NULL DEFAULT 1,
  `notes` VARCHAR(255) DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stock_history_date` (`updated_at`),
  CONSTRAINT `fk_stock_history_admin`
    FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stock_update_history` (`id`, `updated_by`, `update_type`, `items_affected`, `notes`, `updated_at`) VALUES
(1, 1, 'CSV Import', 20, 'Initial verified medicine inventory imported', NOW() - INTERVAL 3 DAY),
(2, 1, 'Weekly Verification', 20, 'Weekly stock availability verified by administrator', NOW() - INTERVAL 1 HOUR)
ON DUPLICATE KEY UPDATE
  `notes` = VALUES(`notes`);
