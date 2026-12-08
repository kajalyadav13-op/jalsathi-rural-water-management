# JalSathi – Rural Water Management & Community Support Platform

> **"Every Drop Matters, Every Village Deserves Clean Water."**

JalSathi is a full-stack rural water governance, grievance tracking, water-source mapping, and water-quality screening platform built with **PHP 8+**, **MySQL**, **Bootstrap 5**, **Chart.js**, and **Leaflet.js (OpenStreetMap)**.

---

## 1. Problem Statement

Rural communities frequently experience broken handpumps, pipeline leakages, irregular water supply, and unmonitored local water sources. Residents often have no transparent mechanism to track repair requests, while Gram Panchayat administrators lack centralized analytics to prioritize maintenance and monitor field water-quality screenings.

## 2. Proposed Solution

JalSathi provides a unified, mobile-first, multilingual web application (with Dark/Light mode and PWA offline draft support) connecting three key roles:
- **Villagers / Citizens**: Report water issues with photos and map coordinates, receive unique tracking IDs (`JS-YYYY-XXXXXX`), monitor repair timelines, explore local water sources, and view indicative water-quality records.
- **Village Administrators**: Filter complaints, assign field technicians, update repair status with resolution photos, manage the village water-source registry, review water tests, and export CSV analytics.
- **Water Quality Testers**: Record field screening parameters (pH, turbidity, TDS, chlorine, method), upload test attachments, and submit results for administrator review.

---

## 3. Main Features

- **Role-Based Access Control (RBAC)**: Strict session-based authentication and role isolation (`villager`, `admin`, `tester`).
- **Complaint Management & Visual Timeline**: `PENDING` -> `UNDER REVIEW` -> `ASSIGNED` -> `IN PROGRESS` -> `RESOLVED` (plus `REJECTED` with reason).
- **Interactive Water Source Map**: Leaflet.js + OpenStreetMap markers, popups, operational status filters (`Working`, `Not Working`, `Under Maintenance`).
- **Water Quality Screening & Trends**: Chart.js pH/turbidity trend visualizations with mandatory drinking-water potability disclaimer.
- **Multilingual UI**: Centralized translation system supporting **English**, **Hindi (हिन्दी)**, and **Marathi (मराठी)**.
- **Dark & Light Mode**: Instant theme switcher in the header with multilingual labels (`Dark Mode` / `Light Mode`, `डार्क मोड` / `लाइट मोड`) persisted in `localStorage`.
- **Low-Internet & PWA Support**: Service worker asset caching, `manifest.json`, online/offline indicator, and local complaint draft queueing with explicit sync status.
- **In-App Notifications**: Alerts on complaint submission, assignment, status changes, resolution, and new water-quality screenings.
- **Security**: `password_hash()` / `password_verify()`, PDO prepared statements, CSRF tokens, `finfo` MIME-validated file uploads, XSS output escaping, and `uploads/.htaccess` script execution blocking.

---

## 4. Technology Stack

| Layer | Technologies |
|---|---|
| Frontend | HTML5, CSS3, JavaScript (ES6), Bootstrap 5, Chart.js 4, Leaflet.js + OpenStreetMap |
| Backend | PHP 8+ (PDO, Sessions, REST-style JSON endpoints) |
| Database | MySQL 8.0+ / MariaDB 10.4+ (`jalsathi_db`) |
| Local Server | XAMPP (Apache + MySQL + phpMyAdmin) |
| Deployment | Docker (`php:8.2-apache`) + Cloud MySQL (or LAMP/cPanel hosting) |
| PWA | `manifest.json`, `service-worker.js`, `offline.html`, `localStorage` queue |

---

## 5. System Architecture & Folder Structure

```text
JalSathi/
├── index.php                  # Landing page
├── about.php                  # About JalSathi
├── how_it_works.php           # Platform guide
├── water_sources.php          # Searchable list + Leaflet OpenStreetMap
├── water_quality.php          # Water quality trends + screening records
├── contact.php                # Help center & contact form
├── profile.php                # User profile & password management
├── setup.php                  # Local environment & DB diagnostic check
├── start_jalsathi.bat         # Windows 1-click local server launcher
├── Dockerfile                 # Docker setup for Render / cloud deployment
├── .dockerignore
├── manifest.json              # PWA manifest
├── service-worker.js          # Offline caching service worker
├── offline.html               # Offline fallback screen
├── config/
│   ├── config.php             # App constants & dynamic BASE_URL
│   ├── database.php           # PDO connection singleton (supports DB_SSL)
│   ├── env.example.php        # Template config (tracked in Git)
│   └── env.local.php          # Local DB config (gitignored)
├── includes/
│   ├── init.php               # Session security, CSRF, RBAC, i18n
│   ├── helpers.php            # Upload validation, ID generators, notifications
│   ├── header.php             # Shared navbar, language & theme toggles
│   └── footer.php             # Shared footer & scripts
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── villager/
│   ├── dashboard.php
│   ├── submit_complaint.php
│   ├── my_complaints.php
│   └── track_complaint.php
├── admin/
│   ├── dashboard.php
│   ├── manage_complaints.php
│   ├── manage_sources.php
│   └── reports.php
├── tester/
│   ├── dashboard.php
│   └── add_test.php
├── api/
│   ├── complaints.php
│   ├── water_sources.php
│   ├── water_quality.php
│   ├── notifications.php
│   ├── language.php
│   └── health.php
├── languages/
│   ├── en.php
│   ├── hi.php
│   └── mr.php
├── database/
│   └── jalsathi_db.sql        # Schema + clearly labeled DEMO DATA
├── assets/
│   ├── css/style.css
│   ├── js/app.js
│   └── images/
├── uploads/
└── documentation/
    ├── DEPLOYMENT.md
    └── TESTING_CHECKLIST.md
```

---

## 6. XAMPP Installation & Local Setup Instructions

1. **Install XAMPP (PHP 8.0+)**
   Download and install XAMPP for Windows from [apachefriends.org](https://www.apachefriends.org/).
2. **Place the Project Folder**
   Copy this project folder into `C:\xampp\htdocs\JalSathi`.
3. **Start Apache and MySQL**
   Open **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL** (or run `start_jalsathi.bat`).
4. **Import the Database**
   - Open your browser and go to `http://localhost/phpmyadmin` (or `http://localhost:8080/phpmyadmin` if Apache uses port 8080).
   - Click **Import** -> **Choose File** -> select `database/jalsathi_db.sql`.
   - Click **Import** (this creates `jalsathi_db`, all 8 tables, relationships, indexes, and DEMO DATA).
5. **Configure Local Environment**
   - Copy `config/env.example.php` to `config/env.local.php` and verify DB credentials (default XAMPP: host `127.0.0.1`, user `root`, empty password, DB `jalsathi_db`).
6. **Verify Setup & Run**
   - Visit `http://localhost/JalSathi/setup.php` (or `:8080`) to verify PHP extensions, upload permissions, and database tables.
   - Visit `http://localhost/JalSathi/index.php` (or `:8080`) to start using the platform.

---

## 7. Demo Login Credentials (Local Development Only)

> **Warning:** These accounts and records are strictly **DEMO DATA** for local testing. Never deploy demo credentials to a live production server.

All demo accounts share the local development password: **`JalSathi@123`**

| Role | Email | Capabilities |
|---|---|---|
| **Villager** | `villager1@demo.jalsathi.local` | Submit complaints, upload photos, save offline drafts, track IDs |
| **Village Administrator** | `admin@demo.jalsathi.local` | Manage all complaints, assign staff, update water sources, export CSV |
| **Water Quality Tester** | `tester@demo.jalsathi.local` | Record field pH/turbidity/TDS tests and submit for admin review |

*(Demo password hashes are initialized using PHP's native `password_hash()` on first visit to `setup.php` or `auth/login.php` in local mode.)*

---

## 8. Deployment on Render (Docker + Cloud MySQL)

1. Provision a MySQL database (e.g., Aiven for MySQL or TiDB Cloud) and import `database/jalsathi_db.sql`.
2. Push this repository to GitHub (`.gitignore` automatically excludes `config/env.local.php` and user uploads).
3. On [render.com](https://render.com), create a **New Web Service** from your GitHub repository with **Runtime: Docker**.
4. Set environment variables: `APP_ENV=production`, `APP_DEBUG=false`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SSL=true`.
5. For additional hosting options (cPanel / LAMP), see `documentation/DEPLOYMENT.md`.

---

## 9. Future Scope

- SMS & WhatsApp automated alerts via verified telecom gateway credentials (e.g., Twilio / NIC SMS Gateway).
- Automated IoT water-level and flow sensor ingestion for overhead tanks.
- Official BIS IS 10500 laboratory integration for certified potability reports.
- Background Sync API enhancement for offline photo attachments via IndexedDB.

---

## 10. GitHub Setup (`jalsathi-rural-water-management`)

```bash
git init
git add .
git commit -m "Initial commit: JalSathi Rural Water Management Platform"
git branch -M main
git remote add origin https://github.com/<your-username>/jalsathi-rural-water-management.git
git push -u origin main
```

---

## 11. Contributing & License

Contributions for rural civic-tech improvements, translations, and accessibility are welcome via Pull Requests.
Released under the **MIT License** for educational and social-impact community use.