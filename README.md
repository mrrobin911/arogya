# Medical Store Information & Compliance Website (UP, India)

A clean, responsive **PHP 8.5 + MySQL + Bootstrap 5** web application for a Medical Store in Uttar Pradesh, India, designed to publicly display pharmacy details, drug licence information, registered pharmacist details, and administrator-verified medicine stock availability.

> **Compliance Note:** This is an information and transparency portal only. It does **not** include online medicine ordering, cart, checkout, or payment features, and does not claim to be an official government website.

## Project Structure

- `index.php` — Public Medical Store homepage (Hero, Pharmacy Info, Optional Hospital PTR/PTC Disclosure, Registered Pharmacists, Medicine Stock Table with Search/Filter/Pagination, Contact, Footer & Disclaimer)
- `api/medicines.php` — JSON endpoint for public medicine stock search, category filtering, and pagination
- `config/db.php` — PDO MySQL database configuration
- `includes/helpers.php` — Escaping, stock status calculation, CSRF, flash messages, and logging helpers
- `includes/auth.php` — Session-based admin authentication
- `database.sql` — MySQL schema with 6 tables (`admins`, `pharmacy_details`, `pharmacists`, `medicine_categories`, `medicines`, `stock_update_history`)
- `admin/login.php` & `admin/logout.php` — Secure Admin authentication
- `admin/dashboard.php` — Stock summary cards, weekly update reminder, and recent history
- `admin/pharmacy.php` — Manage Pharmacy Name, Drug Licence, Address, Hours, Low-Stock Threshold, and Hospital PTR/PTC Disclosure
- `admin/pharmacists.php` — Manage Registered Pharmacists with validated photo uploads
- `admin/medicines.php` — Manage Medicine Stock & Categories with automatic stock status calculation
- `admin/stock_updates.php` — Stock update history, CSV Export, CSV Bulk Import, and sample CSV template
- `admin/qrcode.php` — Public Website QR Code generator with PNG download and print poster

## Setup Instructions

1. **Import the Database:**
   - Open phpMyAdmin or MySQL CLI and import `database.sql`.
   - This creates the `up_medical_store` database and all 6 tables.
2. **Configure Database Connection:**
   - Edit `config/db.php` (or set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` environment variables) to match your MySQL credentials.
3. **Run the Website:**
   - Serve the folder using Apache/XAMPP/Laragon or PHP's built-in server:
     ```bash
     php -S localhost:8000
     ```
4. **First Admin Login:**
   - Open `admin/login.php`.
   - Default username: `admin`
   - Default password: `Admin@123`
   - Enter your store's actual Pharmacy Details, Registered Pharmacist(s), and Medicine Stock in the Admin Panel.
