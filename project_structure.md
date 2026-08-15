# Smart Dumping Spot Reporter & Environmental Monitoring System

**Project Root:** `C:/htdocs/smart_dumping`

---

## Directory Structure
```
smart_dumping/
├─ index.php                     # Landing page / dashboard router
├─ config/
│   ├─ config.php               # Global constants (site name, DB creds)
│   └─ db.php                   # PDO connection wrapper
├─ includes/
│   ├─ header.php               # HTML <head> and navigation bar
│   ├─ footer.php               # Footer and script includes
│   ├─ navbar.php               # Sidebar navigation based on role
│   ├─ auth.php                 # Session & role checks
│   └─ functions.php            # Re‑usable helper functions
├─ admin/
│   ├─ dashboard.php            # Admin overview + analytics cards
│   ├─ users/
│   │   ├─ list.php               # User list with pagination & filters
│   │   ├─ edit.php                # Edit user / assign roles
│   │   └─ delete.php              # Soft‑delete user
│   ├─ roles/
│   │   └─ manage.php             # CRUD for role definitions
│   ├─ complaints/
│   │   ├─ list.php               # All complaints, filters, status tabs
│   │   ├─ view.php               # Detailed view + verification actions
│   │   └─ delete.php             # Delete (admin only)
│   ├─ teams/
│   │   ├─ list.php               # Team CRUD UI
│   │   └─ edit.php
│   ├─ reports/
│   │   ├─ generate.php           # PDF/Excel export using TCPDF/PhpSpreadsheet
│   │   └─ templates/            # Blade‑like HTML snippets for export
│   ├─ announcements/
│   │   ├─ list.php               # CRUD for announcements
│   │   └─ edit.php
│   └─ settings/
│       └─ edit.php               # Site configuration (logo, contact, map API key)
├─ officer/
│   ├─ dashboard.php            # Officer overview + pending verification list
│   ├─ verify_complaints.php    # Verification form (status, remarks)
│   ├─ assign_tasks.php         # Assign complaint to a cleanup team
│   └─ reports.php               # Officer‑specific performance reports
├─ citizen/
│   ├─ dashboard.php            # My complaints list, submit new complaint
│   ├─ submit_complaint.php    # Form with Leaflet map, photo upload, waste type
│   └─ feedback.php            # Rate cleanup & comment
├─ team/
│   ├─ dashboard.php            # Team leader view of assigned tasks
│   ├─ tasks.php                # List & accept/decline tasks
│   ├─ progress.php             # Update progress percentage + photos
│   └─ completed.php            # Completed tasks archive
├─ public/
│   ├─ index.php                # Public transparency portal (read‑only)
│   └─ map.php                  # Public heat‑map of resolved/active complaints
├─ uploads/
│   ├─ complaints/               # Original complaint photos
│   ├─ tasks/                     # Before/after task photos
│   └─ profiles/                 # User avatar images
├─ assets/
│   ├─ css/
│   │   └─ style.css            # Custom Bootstrap overrides, dark mode, gradients
│   ├─ js/
│   │   ├─ main.js               # Global AJAX helpers & toast notifications
│   │   ├─ map.js                # Leaflet init, heat‑map layer, marker colours
│   │   └─ charts.js             # Chart.js config for dashboards
│   └─ images/                  # Logos, placeholders, icons
├─ ajax/
│   ├─ search.php               # Global live‑search endpoint (users, complaints…)
│   ├─ notifications.php        # Unread notification fetch (JSON)
│   └─ complaints.php            # CRUD actions via AJAX (create, update status)
├─ languages/
│   ├─ english.php               # Language array keys => English strings
│   ├─ sinhala.php               # Sinhala translations
│   └─ tamil.php                 # Tamil translations
├─ reports/
│   ├─ pdf/                      # Generated PDF files (runtime)
│   └─ excel/                    # Generated Excel files (runtime)
├─ sql/
│   └─ schema.sql                # Full MySQL schema with FK, indexes, seed data
└─ README.md                     # Installation, deployment & usage guide
```
---

## Core Files (selected snippets)

### `config/config.php`
```php
<?php
// ------------------------------------------------------------
// Global configuration for Smart Dumping System
// ------------------------------------------------------------
define('SITE_NAME', 'Smart Dumping Spot Reporter');
define('BASE_URL', 'http://localhost/smart_dumping'); // adjust for production

// Database credentials – replace with your actual values
define('DB_HOST', 'localhost');
define('DB_NAME', 'smart_dumping');
define('DB_USER', 'root');
define('DB_PASS', '');

// Other constants
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB per file
?>
```
---

### `config/db.php`
```php
<?php
require_once __DIR__ . '/config.php';
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}
?>
```
---

### `includes/header.php`
```php
<?php
session_start();
require_once __DIR__ . '/../config/config.php';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= SITE_NAME ?> – <?= $pageTitle ?? 'Dashboard' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container-fluid mt-4">
``` 
---

### `includes/footer.php`
```php
</div> <!-- end container -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
```
---

### `includes/auth.php`
```php
<?php
function requireLogin(){
    if(empty($_SESSION['user_id'])){
        header('Location: '.BASE_URL.'/login.php');
        exit();
    }
}

function hasRole($role){
    return in_array($role, $_SESSION['roles'] ?? []);
}
?>
```
---

### `index.php`
```php
<?php
require_once 'includes/header.php';
requireLogin();
// Simple router based on role
if(hasRole('Super Administrator')){
    include 'admin/dashboard.php';
} elseif(hasRole('Environmental Officer')){
    include 'officer/dashboard.php';
} elseif(hasRole('Citizen')){
    include 'citizen/dashboard.php';
} elseif(hasRole('Cleanup Team Leader') || hasRole('Cleanup Team Member')){
    include 'team/dashboard.php';
} else {
    echo '<div class="alert alert-danger">Unknown role.</div>';
}
include 'includes/footer.php';
?>
```
---

## Database Schema (excerpt)
The full `schema.sql` file lives in `smart_dumping/sql/schema.sql`. Below is a short excerpt showing the key tables:
```sql
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    profile_photo VARCHAR(255),
    status ENUM('active','inactive','blocked') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE user_roles (
    user_id INT NOT NULL,
    role_id INT NOT NULL,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- … other tables: complaints, complaint_images, waste_categories, officer_verifications,
-- cleanup_teams, team_members, tasks, task_progress, task_images, notifications,
-- announcements, feedback, activity_logs, settings, articles
```
---

## Deployment Steps (README excerpt)
```markdown
# Smart Dumping Spot Reporter – Installation Guide

## Prerequisites
- Apache (or Nginx) with PHP 8.2+ and PDO MySQL extension
- MySQL 8.0+ (or MariaDB)
- Composer (for third‑party libraries: phpqrcode, tcpdf, phpoffice/phpspreadsheet)

## 1. Copy the project
```bash
# From the location where you saved the artifact (the `smart_dumping` folder)
# Place it under your web root:
cp -R smart_dumping /c/htdocs/
```

## 2. Create the database
```sql
CREATE DATABASE smart_dumping CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_dumping;
SOURCE /c/htdocs/smart_dumping/sql/schema.sql;
```

## 3. Install PHP libraries
```bash
cd /c/htdocs/smart_dumping
composer require endroid/qr-code tcpdf phpoffice/phpspreadsheet
```

## 4. Configure `config/config.php`
- Edit DB credentials, `BASE_URL`, and any API keys (e.g., Google Maps if you switch from OSM).

## 5. Set file permissions
```bash
chmod -R 755 /c/htdocs/smart_dumping/uploads
chmod -R 755 /c/htdocs/smart_dumping/reports
```

## 6. Access the system
Open a browser and go to `http://localhost/smart_dumping`. Log in with the default accounts:
- **Super Admin** – admin@dumping.lk / Admin@123
- **Officer** – officer@dumping.lk / Officer@123
- **Citizen** – citizen@dumping.lk / Citizen@123
- **Team Leader** – leader@dumping.lk / Leader@123
- **Team Member** – member@dumping.lk / Member@123

## 7. Optional – Enable real email
If you want real email notifications, edit `config/config.php` and set:
```php
define('SMTP_HOST', 'smtp.example.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'you@example.com');
define('SMTP_PASS', 'yourpassword');
```
Then update `includes/functions.php` where `mail()` is called.

---

## What’s Next?
- Add the remaining UI pages (list, edit, delete) – they follow the same pattern as the examples above.
- Implement Ajax endpoints (`ajax/*.php`) for live search, notifications, and CRUD actions.
- Populate the `languages/` files with translation arrays to enable the language switcher.
- Extend the `reports/generate.php` file to build PDF/Excel using the installed libraries.
- Configure a cron job (or Windows Task Scheduler) to prune old notifications and generate daily summary reports.

Enjoy building a clean, secure, and feature‑rich environmental monitoring platform!
```
---

*All files are stored under the brain artifact directory. To deploy, copy the `smart_dumping` folder to `C:/htdocs/` as shown in the README.*
