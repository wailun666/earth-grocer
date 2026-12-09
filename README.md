# 🌱 Earth Grocer


## 🚀 Quick start

1. Place the project in your web root (e.g., `C:\xampp\htdocs\earth_grocer`) or clone the repository there.
2. Install PHP dependencies using Composer:

   ```bash
   composer install
   ```

3. Configure your environment:
   - `app/config/db.php` reads `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
     from environment variables (defaults: `localhost` / `earthgrocer` /
     `root` / empty password), so local XAMPP works out of the box.

4. Create the database (example):

   ```sql
   CREATE DATABASE earthgrocer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

   Import earthgrocer.sql (attached in zip)

5. Start Apache and MySQL in XAMPP

6. Open the app in the browser:
   - Frontend portal (`http://localhost/earth_grocer/`)
   - Admin portal (`http://localhost/earth_grocer/cms`)

7. Frontend Portal Login
   - Email: jacktan88@gmail.com
   - Password: password

8. Admin Portal Login
   - Username: Admin
   - Password: password

---

## 🧭 Project structure

- `index.php` — Frontend entry point
- `cms/index.php` — Admin CMS entry point
- `app/controllers/` — Controllers (handle requests)
- `app/models/` — Data models (database interactions)
- `app/views/` — View templates (frontend & `cms/` views)
- `app/config/` — Configuration files (`db.php`, `email.php`, `stripe.php`, `recaptcha.php`)
- `public/` — Static assets (`css`, `js`, `images`, `audio`)

Routing is configured in `routes.php` and handled by `index.php` / `cms/index.php` (routing table + role checks).

---

## 🛠️ Requirements

- PHP 7.4+ (PHP 8.x recommended)
- MySQL / MariaDB
- Composer
- Web server (Apache via XAMPP, Nginx, or PHP built-in server)

Composer packages used:
- `phpmailer/phpmailer` for emails
- `stripe/stripe-php` for payment integration
- `tecnickcom/tcpdf` for PDF generation
- `endroid/qr-code` for QR generation

---

## ⚙️ Configuration notes & security

- `app/config/db.php` currently uses a singleton `Database` class. Update the credentials for your environment.
- Several config files contain keys/placeholders in the repo (`email.php`, `stripe.php`, `recaptcha.php`). These are sensitive — rotate them and move to environment variables before deploying to production.

---

Authors: Liew Jie Er, Wong Yan Thong, Tan Wai Lun, Jeff Wong Wei Quan
Tutorial Group: G7


## Live demo

- https://earth-grocer.onrender.com
