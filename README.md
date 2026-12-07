# 💧 JalSathi – Rural Water Management & Community Support Platform

<p align="center">
  <strong>Every Drop Matters, Every Village Deserves Clean Water.</strong>
</p>

<p align="center">
  A smart, community-driven platform for rural water management, grievance tracking, water-source mapping, and water-quality screening.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" />
  <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white" />
  <img src="https://img.shields.io/badge/Bootstrap-5-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white" />
  <img src="https://img.shields.io/badge/JavaScript-ES6-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black" />
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" />
</p>

---

## 🌍 1. Problem Statement

Rural communities frequently experience problems such as:

- Broken handpumps and water pipelines.
- Pipeline leakages and irregular water supply.
- Lack of transparent complaint-tracking systems.
- Limited monitoring of local water sources.
- Difficulty accessing water-quality information.
- Delays in maintenance and repair activities.

Residents often lack a centralized platform to report issues and track their resolution, while Gram Panchayat administrators face challenges in monitoring complaints and prioritizing maintenance.

## 💡 2. Proposed Solution

**JalSathi** is a unified, mobile-first, multilingual web application designed to connect villagers, administrators, and water-quality testers through a single digital platform.

It provides three major user roles:

### 👨‍👩‍👧 Villagers / Citizens
- Register and log in securely.
- Report water-related problems with photographs and map coordinates.
- Receive unique complaint tracking IDs (`JS-YYYY-XXXXXX`).
- Track complaint status and repair timelines.
- Explore nearby water sources.
- View indicative water-quality records.

### 🏛️ Village Administrators
- Monitor and filter complaints.
- Assign field technicians.
- Update complaint and repair statuses.
- Upload resolution photographs.
- Manage village water-source records.
- Review water-quality test reports.
- Export complaint analytics in CSV format.

### 🧪 Water Quality Testers
- Record field water-quality screening results.
- Enter pH, turbidity, TDS, and chlorine values.
- Select testing methods.
- Upload test attachments.
- Submit results for administrator review.

---

## 🚀 3. Key Features

| Feature | Description |
|---|---|
| 🔐 Role-Based Access Control | Separate access for Villagers, Admins, and Testers |
| 📝 Complaint Management | Submit, assign, track, and resolve water-related complaints |
| 🆔 Unique Tracking ID | Automatic complaint IDs in `JS-YYYY-XXXXXX` format |
| 📍 Interactive Water Map | Leaflet.js and OpenStreetMap integration |
| 💧 Water Quality Screening | Record pH, turbidity, TDS, and chlorine readings |
| 📊 Analytics Dashboard | Visual reports and water-quality trends using Chart.js |
| 🌐 Multilingual Interface | English, Hindi, and Marathi |
| 🌙 Dark & Light Mode | Theme switching with localStorage persistence |
| 📱 PWA Support | Offline asset caching and application manifest |
| 📡 Low-Internet Support | Offline complaint draft queueing and sync status |
| 🔔 Notifications | Alerts for complaint updates and water-quality screenings |
| 📁 CSV Export | Download complaint analytics and reports |
| 🛡️ Security | Password hashing, CSRF protection, PDO, and upload validation |

### 📌 Complaint Tracking Workflow

`PENDING` → `UNDER REVIEW` → `ASSIGNED` → `IN PROGRESS` → `RESOLVED`

Additional status: `REJECTED` (with rejection reason).

### 🗺️ Interactive Water Source Mapping

- View registered water sources on an interactive map.
- Explore source locations using OpenStreetMap.
- Filter sources by operational status:
  - 🟢 Working
  - 🔴 Not Working
  - 🟡 Under Maintenance

### 📈 Water Quality Monitoring

- Record pH and turbidity trends.
- Store TDS and chlorine readings.
- Display historical screening records.
- Support administrator review of test results.

**Important:** Water-quality readings shown by JalSathi are indicative screening information only. They do not replace certified laboratory testing or establish drinking-water safety.

---

## 🛠️ 4. Technology Stack

| Layer | Technologies |
|---|---|
| Frontend | HTML5, CSS3, JavaScript (ES6) |
| UI Framework | Bootstrap 5 |
| Backend | PHP 8+ |
| Database | MySQL 8.0+ / MariaDB 10.4+ |
| Database Connectivity | PDO |
| Charts | Chart.js 4 |
| Maps | Leaflet.js + OpenStreetMap |
| Authentication | PHP Sessions |
| Security | CSRF Tokens, Password Hashing, Prepared Statements |
| Offline Support | PWA, Service Worker, localStorage |
| Local Development | XAMPP (Apache + MySQL + phpMyAdmin) |
| Deployment | Docker + Render + Cloud MySQL |

---

## 🏗️ 5. System Architecture & Folder Structure

```text
JalSathi/
│
├── index.php
├── about.php
├── how_it_works.php
├── water_sources.php
├── water_quality.php
├── contact.php
├── profile.php
├── setup.php
├── start_jalsathi.bat
│
├── Dockerfile
├── .dockerignore
├── manifest.json
├── service-worker.js
├── offline.html
│
├── config/
│   ├── config.php
│   ├── database.php
│   ├── env.example.php
│   └── env.local.php
│
├── includes/
│   ├── init.php
│   ├── helpers.php
│   ├── header.php
│   └── footer.php
│
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
│
├── villager/
│   ├── dashboard.php
│   ├── submit_complaint.php
│   ├── my_complaints.php
│   └── track_complaint.php
│
├── admin/
│   ├── dashboard.php
│   ├── manage_complaints.php
│   ├── manage_sources.php
│   └── reports.php
│
├── tester/
│   ├── dashboard.php
│   └── add_test.php
│
├── api/
│   ├── complaints.php
│   ├── water_sources.php
│   ├── water_quality.php
│   ├── notifications.php
│   ├── language.php
│   └── health.php
│
├── languages/
│   ├── en.php
│   ├── hi.php
│   └── mr.php
│
├── database/
│   └── jalsathi_db.sql
│
├── assets/
│   ├── css/style.css
│   ├── js/app.js
│   └── images/
│
├── uploads/
│
└── documentation/
    ├── DEPLOYMENT.md
    └── TESTING_CHECKLIST.md
```

---

## ⚙️ 6. Installation & Local Setup

### Prerequisites

- PHP 8.0 or higher
- MySQL 8.0+ / MariaDB 10.4+
- Apache Web Server
- XAMPP
- Web Browser

### Step 1: Install XAMPP

Download and install XAMPP from:

https://www.apachefriends.org/

### Step 2: Place Project Folder

Copy the JalSathi project folder into:

```text
C:\xampp\htdocs\JalSathi
```

### Step 3: Start Apache & MySQL

1. Open XAMPP Control Panel.
2. Start Apache.
3. Start MySQL.

Alternatively, use `start_jalsathi.bat`.

### Step 4: Import Database

1. Open `http://localhost/phpmyadmin`.
2. Click on Import.
3. Select `database/jalsathi_db.sql`.
4. Click Import.

This creates the `jalsathi_db` database, its 8 tables, relationships, indexes, and clearly labeled demo data.

### Step 5: Configure Environment

Copy:

```text
config/env.example.php
```

To:

```text
config/env.local.php
```

Verify the local database credentials:

```text
Host: 127.0.0.1
User: root
Password: (empty by default)
Database: jalsathi_db
```

### Step 6: Verify & Run

Open the setup diagnostic page:

```text
http://localhost/JalSathi/setup.php
```

Open the application:

```text
http://localhost/JalSathi/index.php
```

---

## 🔑 7. Demo Login Credentials

> ⚠️ **Important:** These credentials are strictly for local development and testing. Never use demo credentials on a production server.

**Common Demo Password:** `JalSathi@123`

| Role | Demo Email | Access |
|---|---|---|
| Villager | `villager1@demo.jalsathi.local` | Submit and track complaints |
| Administrator | `admin@demo.jalsathi.local` | Manage complaints, sources, and reports |
| Tester | `tester@demo.jalsathi.local` | Record water-quality screening results |

Demo password hashes are initialized using PHP's native `password_hash()` on the first visit to `setup.php` or `auth/login.php` in local mode.

---

## ☁️ 8. Deployment on Render

JalSathi supports Docker-based deployment with a cloud-hosted MySQL database.

### Deployment Steps

1. Provision a cloud MySQL database using a provider such as Aiven for MySQL or TiDB Cloud.
2. Import `database/jalsathi_db.sql`.
3. Push the project repository to GitHub.
4. Create a new Web Service on Render.
5. Connect your GitHub repository.
6. Select **Docker** as the runtime.
7. Configure the required environment variables.

### Environment Variables

```env
APP_ENV=production
APP_DEBUG=false

DB_HOST=your_database_host
DB_PORT=3306
DB_NAME=your_database_name
DB_USER=your_database_user
DB_PASS=your_database_password
DB_SSL=true
```

For additional hosting options, refer to:

`documentation/DEPLOYMENT.md`

---

## 🔒 9. Security Implementation

JalSathi incorporates several security practices:

- `password_hash()` and `password_verify()` for password security.
- PDO prepared statements to reduce SQL injection risks.
- CSRF tokens for form protection.
- Session-based authentication and role isolation.
- XSS output escaping.
- `finfo` MIME validation for uploaded files.
- `.htaccess` protection against script execution inside uploads.

---

## 🔮 10. Future Scope

JalSathi can be enhanced with the following features:

- 📩 Automated SMS and WhatsApp notifications through verified gateways.
- 🌊 IoT-based water-level and flow sensor integration.
- 🧪 Integration with certified BIS IS 10500 laboratory testing workflows.
- 📡 Improved offline photo synchronization using IndexedDB and Background Sync API.
- 🤖 Smart analytics for identifying recurring water-supply problems.
- 🌐 Expansion to more rural communities and regional languages.

---

## 💻 11. GitHub Setup

Clone the repository:

```bash
git clone https://github.com/<your-username>/jalsathi-rural-water-management.git
```

Or initialize and push your local project:

```bash
git init
git add .
git commit -m "Initial commit: JalSathi Rural Water Management Platform"
git branch -M main
git remote add origin https://github.com/<your-username>/jalsathi-rural-water-management.git
git push -u origin main
```

**Note:** Ensure `.gitignore` excludes `config/env.local.php` and sensitive user uploads before pushing.

---

## 🤝 12. Contributing

Contributions are welcome!

Developers and contributors can help improve:

- Rural civic technology.
- Regional language support.
- Accessibility and user experience.
- Water-management features.
- Community-driven improvements.

Feel free to fork the repository and submit a Pull Request.

---

## 📜 13. License

This project is released under the **MIT License** for educational and social-impact community use.

---

<p align="center">
  <strong>💧 JalSathi – Every Drop Matters, Every Village Deserves Clean Water.</strong>
  <br/>
  <sub>Building a smarter and more connected future for rural water management.</sub>
</p>
