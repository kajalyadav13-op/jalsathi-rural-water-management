 # JalSathi Production Deployment Guide

This guide explains how to prepare and deploy **JalSathi** from local XAMPP development to an online PHP + MySQL hosting environment.

---

## 1. Hosting Compatibility

JalSathi requires standard **LAMP / LEMP** hosting with:
- **PHP 8.0 or higher** (recommended PHP 8.2+)
- Enabled PHP extensions: `pdo_mysql`, `fileinfo`, `mbstring`, `json`
- **MySQL 8.0+** or **MariaDB 10.4+**
- Apache (`.htaccess` support) or Nginx

Compatible hosting options include shared cPanel PHP/MySQL hosts (Hostinger, Namecheap, A2 Hosting), VPS servers (DigitalOcean, AWS Lightsail, Linode), or managed cloud stacks (Google Cloud Compute Engine / Cloud SQL). Note that static-only hosts (GitHub Pages, Netlify static) **cannot** run PHP or MySQL.

---

## 2. Production Configuration

1. **Create `config/env.local.php` (or set server environment variables):**
   Copy `config/env.example.php` to `config/env.local.php` on the server (never commit it to Git) and configure:
   ```php
   return [
       'APP_ENV'    => 'production',
       'APP_DEBUG'  => false,
       'DB_HOST'    => 'your-db-host',
       'DB_PORT'    => '3306',
       'DB_NAME'    => 'jalsathi_db',
       'DB_USER'    => 'jalsathi_app_user',
       'DB_PASS'    => 'STRONG_UNIQUE_PASSWORD',
       'DB_CHARSET' => 'utf8mb4',
   ];
   ```
2. **Use a dedicated least-privilege MySQL user** (not `root`) with `SELECT, INSERT, UPDATE, DELETE` permissions on `jalsathi_db`.
3. **Remove Demo Data Before Production Launch:**
   Delete or replace all rows where `is_demo = 1`, and create real administrator and tester accounts with strong unique passwords.

---

## 3. Database Import / Migration

1. Create an empty database `jalsathi_db` (`utf8mb4_unicode_ci`) in your hosting panel (cPanel phpMyAdmin or CLI).
2. Import the schema from `database/jalsathi_db.sql`:
   ```bash
   mysql -u jalsathi_app_user -p jalsathi_db < database/jalsathi_db.sql
   ```
3. If launching for real villages, remove demo rows:
   ```sql
   DELETE FROM notifications;
   DELETE FROM complaint_updates;
   DELETE FROM assignments;
   DELETE FROM water_quality_tests WHERE is_demo = 1;
   DELETE FROM complaints WHERE is_demo = 1;
   DELETE FROM water_sources WHERE is_demo = 1;
   DELETE FROM users WHERE is_demo = 1;
   DELETE FROM villages WHERE is_demo = 1;
   ```

---

## 4. Upload Directory Permissions & Security

Ensure the web server user (e.g., `www-data` on Linux) can write to `uploads/` subdirectories (`complaints/`, `resolutions/`, `water_tests/`):
```bash
chmod -R 755 uploads/
```
Keep `uploads/.htaccess` intact so uploaded files cannot be executed as PHP scripts.

---

## 5. HTTPS & Security Hardening

- **Always serve over HTTPS** (e.g., Let's Encrypt SSL certificate).
  - PWA Service Workers (`service-worker.js`) require HTTPS in production (localhost is exempt during development).
  - Session cookies automatically set `secure => true` when HTTPS is active.
- Remove or restrict access to `setup.php` once deployment verification is complete.
- Never store SMS/WhatsApp API keys inside tracked files; load them via `env.local.php` or server environment variables if integrated later.
