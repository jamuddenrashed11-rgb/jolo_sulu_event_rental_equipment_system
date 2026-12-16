# SULU EVENT EQUIPMENT RENTAL MANAGEMENT SYSTEM

A complete PHP 8 + MySQL (XAMPP) web application for renting event equipment in Sulu, Philippines.
Three roles — **Admin**, **Lessor**, **Customer** — with a marketplace, cart/checkout,
date-based availability, payments, maps, messaging, notifications, favorites, and reports.

## Features

- **Public**: homepage, equipment catalog with filters/sort, shop profiles with interactive maps.
- **Customer**: register/login, cart grouped by shop, checkout with delivery/pickup + GCash/Bank
  payment proof upload, rental tracking, payments, favorites, followed shops, messaging, receipts,
  notifications, profile.
- **Lessor**: dashboard, equipment CRUD with uploads, shop profile, incoming rentals with
  one-click approve (re-checks availability), payments verification, customer messaging, reviews,
  reports, payment-method settings.
- **Admin**: dashboard, user management, lessor approvals, equipment/category management,
  rentals, payment verification, reviews, reports, activity logs, system settings.
- AJAX availability check, favorites/follows, live maps, CSRF protection, bcrypt auth,
  PDO prepared statements, server-side ownership checks.

## Requirements

- XAMPP with PHP 8.1+, MySQL 5.7+/8, Apache
- Extensions: `pdo_mysql`, `fileinfo`, `mbstring`, `session`

## Installation

1. Copy the `sulu_event_rental` folder into `C:\xampp\htdocs\`.
   (Or adjust `BASE_URL` in `config/config.php` if you place it elsewhere.)

2. Start **Apache** and **MySQL** from the XAMPP Control Panel.

3. Open phpMyAdmin, then **Import** the database:
   - File: `database/sulu_event_rental.sql`
   - It creates the `sulu_event_rental` database with tables and sample data.

   Or via CLI:
   ```
   mysql -u root < database/sulu_event_rental.sql
   ```

4. Optionally update DB credentials in `config/database.php`:
   ```php
   $host = 'localhost'; $db   = 'sulu_event_rental';
   $user = 'root';      $pass = '';
   ```

5. Open the site:
   - http://localhost/sulu_event_rental/

## Default Accounts

| Role     | Username       | Password      |
|----------|----------------|---------------|
| Admin    | `admin`        | `admin123`    |
| Lessor   | `jolo_events`  | `lessor123`   |
| Lessor   | `sulu_sound`   | `lessor123`   |
| Lessor   | `sulu_party`   | `lessor123`   |
| Customer | `juan_cruz`    | `customer123` |
| Customer | `maria_santos` | `customer123` |

## Directory Layout

```
sulu_event_rental/
├─ config/          database + app config
├─ includes/        auth guards, helpers, layouts
├─ auth/            login / register / logout
├─ customer/        customer-facing pages
├─ lessor/          lessor dashboard pages
├─ admin/           admin dashboard pages
├─ shop/            public shop profiles
├─ api/             JSON endpoints (availability, search, products, rentals,
│                   payments, notifications, favorites, cart)
├─ assets/
│  ├─ css/style.css
│  ├─ js/app.js
│  └─ uploads/      uploaded images (customers, lessors, products, payments…)
└─ database/        sulu_event_rental.sql (schema + sample data)
```

## Notes

- Uploaded files are stored under `assets/uploads/` (3MB max, jpg/png/webp).
- Availability is enforced server-side inside transactions with row locks on approval
  and checkout; the API availability check is a guideline for the UI.
- Change the demo passwords after your first login.