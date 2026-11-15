<<<<<<< HEAD
# TourRide — Tourism Vehicle Booking and Trip Tracking System

A role-based PHP web application for managing tourism vehicle bookings, trip tracking, drivers, and fleet maintenance.

---

## 🏗️ Project Structure

```
├── config/
│   └── database.php          # Root DB config (delegates to src/)
├── src/
│   ├── config/
│   │   ├── app.php           # App constants, role definitions
│   │   ├── database.php      # PDO singleton
│   │   └── session.php       # Session helpers, flash messages, CSRF
│   ├── controllers/
│   │   └── AuthController.php
│   ├── helpers/
│   │   └── validation.php
│   ├── middleware/
│   │   └── auth.php          # Route guard
│   └── models/
│       └── User.php
├── public/
│   ├── index.php             # Entry point (redirects)
│   ├── login.php             # Login page
│   ├── signup.php            # Customer registration
│   ├── logout.php
│   ├── dashboard.php         # Role-based redirect hub
│   ├── api/
│   │   └── check_email.php   # AJAX email uniqueness
│   ├── admin/dashboard.php
│   ├── customer/dashboard.php
│   ├── driver/dashboard.php
│   └── maintenance/dashboard.php
├── assets/
│   ├── css/
│   │   ├── auth.css
│   │   ├── dashboard.css
│   │   └── style.css
│   └── js/
│       └── auth.js
└── database/
    └── schema.sql
```

---

## ⚙️ Setup

### 1. Database
```sql
CREATE DATABASE tourride_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tourride_db;
SOURCE database/schema.sql;
```

### 2. Configuration
Edit **`src/config/database.php`** and set your credentials:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'tourride_db');
define('DB_USER', 'root');       // ← your MySQL user
define('DB_PASS', '');           // ← your MySQL password
```

Edit **`src/config/app.php`** and set your base URL:
```php
define('BASE_URL', '/TourRide_Tourism_Vehicle_Booking_And_Trip_Tracking_System/public');
```

### 3. Web Server
- Place the project in your Apache `htdocs/` or `www/` folder
- Ensure `mod_rewrite` is enabled (for `.htaccess`)
- Visit: `http://localhost/TourRide_Tourism_Vehicle_Booking_And_Trip_Tracking_System/public/signup.php`

---

## 👤 Roles

| Role | Access | Registration |
|------|--------|-------------|
| Customer | Book trips, track rides | Self-register (Signup page) |
| Transport Officer | Admin dashboard, manage everything | Created by admin |
| Driver | View assigned trips | Created by admin |
| Maintenance Officer | Vehicle maintenance records | Created by admin |

---

## 🔐 Security Features
- CSRF token protection on all forms
- bcrypt password hashing (cost=12)
- PDO prepared statements (SQL injection prevention)
- Session fixation prevention (`session_regenerate_id`)
- HttpOnly, SameSite=Strict session cookies
- Role-based access control on all dashboard pages
=======
# Tour Ride-Tourism Vehicle Booking and Trip Tracking System
>>>>>>> 558f306f51c01c9fbe7c7a8acb6005c1596e1b6f
