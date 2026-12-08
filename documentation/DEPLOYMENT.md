# JalSathi Production Deployment Guide (Render + Cloud MySQL)

This guide gives exact, step-by-step instructions for deploying **JalSathi** to **Render** while keeping your local **XAMPP** setup working unchanged.

---

## 1. Local vs. Production Separation (Built In)

| Behavior | Local (`APP_ENV=local` via `config/env.local.php`) | Production (`APP_ENV=production` via Render Env Vars) |
|---|---|---|
| Demo Accounts Card on Login | Visible for local testing | **Hidden** |
| Demo Accounts Login (`is_demo=1`) | Allowed | **Blocked** |
| Auto Demo Hash Initializer | Enabled | **Disabled** |
| `setup.php` Diagnostic Page | Accessible locally | **Restricted (403 unless logged in as Admin)** |
| Error Display (`APP_DEBUG`) | Enabled locally | **Off** (logged privately on server) |
| DB Defaults | Reads `config/env.local.php` | Requires `DB_*` or `DATABASE_URL` env vars (no `root@127.0.0.1` fallback) |

`config/env.local.php` is excluded from both Git (`.gitignore`) and Docker (`.dockerignore`), so your local XAMPP workflow is untouched and local secrets are never pushed.

---

## 2. Step 1 — Push Your Code to GitHub

1. Create a new empty repository on GitHub (e.g., `jalsathi-rural-water-management`).
2. From `C:\Users\Kajal Yadav\OneDrive\Desktop\Project 1`, push your changes:
   ```powershell
   git add .
   git commit -m "Prepare JalSathi for production deployment on Render"
   git remote set-url origin https://github.com/<YOUR-USERNAME>/jalsathi-rural-water-management.git
   git push -u origin main
   ```

---

## 3. Step 2 — Provision a Cloud MySQL Database

Render offers managed PostgreSQL, not MySQL. Create a managed MySQL 8+ database using a MySQL cloud provider (for example **Aiven for MySQL**, **TiDB Cloud Serverless**, or **Railway MySQL**):

1. Create a MySQL database instance and note:
   - `DB_HOST`
   - `DB_PORT` (e.g., `3306` or provider port)
   - `DB_NAME` (e.g., `jalsathi_db` or provider-assigned database name)
   - `DB_USER`
   - `DB_PASS`
2. Import the **clean production schema** (zero demo accounts/data) using your cloud MySQL client or XAMPP's `mysql.exe`:
   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -h <DB_HOST> -P <DB_PORT> -u <DB_USER> -p <DB_NAME> < "C:\Users\Kajal Yadav\OneDrive\Desktop\Project 1\database\production_schema.sql"
   ```
3. Seed at least one real village record in `villages` so villagers can register and select their village:
   ```sql
   INSERT INTO villages (name, gram_panchayat, block_taluka, district, state, is_demo)
   VALUES ('Your Village Name', 'Your GP', 'Your Block', 'Your District', 'Your State', 0);
   ```

---

## 4. Step 3 — Deploy the Web Service on Render

This repository includes a production **`Dockerfile`** (`php:8.2-apache` with `pdo_mysql`, `mysqli`, `gd`, `opcache`, `fileinfo`, `mbstring`, `mod_rewrite`, `mod_headers`, `AllowOverride All`, and `$PORT` binding) and **`render.yaml`**.

1. Sign in to **[render.com](https://render.com)** with GitHub.
2. Click **New +** -> **Web Service** -> select **`jalsathi-rural-water-management`**.
3. Configure service settings:
   - **Runtime:** `Docker`
   - **Health Check Path:** `/api/health.php`
   - **Instance Type:** `Free` (or Starter for persistent disk)
4. Add **Environment Variables**:

   | Key | Value |
   |---|---|
   | `APP_ENV` | `production` |
   | `APP_DEBUG` | `false` |
   | `DB_HOST` | `<your-cloud-mysql-host>` |
   | `DB_PORT` | `<your-cloud-mysql-port>` |
   | `DB_NAME` | `<your-database-name>` |
   | `DB_USER` | `<your-database-user>` |
   | `DB_PASS` | `<your-database-password>` |
   | `DB_SSL` | `true` |
   | `SUPPORT_EMAIL` | `support@yourdomain.org` |
   | `SUPPORT_PHONE` | `Your Gram Panchayat Helpline` |

   *(Alternatively, if your MySQL provider gives a single connection URI `mysql://user:pass@host:port/dbname`, you may set `DATABASE_URL` instead of `DB_HOST`/`DB_PORT`/`DB_NAME`/`DB_USER`/`DB_PASS`.)*

5. Click **Deploy Web Service**.

---

## 5. Step 4 — Create Your First Production Administrator Account

Never expose default admin credentials in SQL or source code. After your first Render deploy succeeds:

1. Open the **Shell** tab in your Render Web Service dashboard (or run against the remote DB locally using your `DB_*` env vars).
2. Run the CLI provisioning script (hashes password using `PASSWORD_BCRYPT`):
   ```bash
   php scripts/create_admin.php "Gram Panchayat Admin" "admin@yourdomain.org" "9876543210" "UseAStrongUniquePass!2026" admin
   ```
3. (Optional) Create a Water Quality Tester account the same way:
   ```bash
   php scripts/create_admin.php "Block Water Tester" "tester@yourdomain.org" "9876543211" "AnotherStrongPass!2026" tester
   ```

---

## 6. Step 5 — Post-Deploy Verification

1. Visit `https://<your-app>.onrender.com/api/health.php` -> confirm `"database_connected": true`.
2. Visit `https://<your-app>.onrender.com/auth/login.php` -> confirm the **Demo Accounts** box is **not shown**.
3. Visit `https://<your-app>.onrender.com/setup.php` while logged out -> confirm it returns **403** (`Setup diagnostic page is disabled in production mode.`).
4. Sign in with your newly created Admin account and verify dashboards, complaint management, and water sources.

---

## 7. Notes on Persistence & HTTPS

- **HTTPS & Cookies:** Render serves your app over HTTPS and forwards `X-Forwarded-Proto: https`. `includes/init.php` detects this automatically and marks session cookies `secure = true` and `httponly = true`.
- **Uploaded Files (`uploads/`):** Render's Free tier filesystem is ephemeral (files uploaded to `uploads/` are wiped when a container redeploys/restarts). For production file durability, attach a **Render Persistent Disk** mounted at `/var/www/html/uploads` (requires a paid Starter instance) or integrate object storage (S3/R2).
