# JalSathi Testing & Verification Checklist

Run these checks after starting Apache + MySQL in XAMPP and importing `database/jalsathi_db.sql`:

1. **Setup Diagnostic (`setup.php`)**
   - Verify PHP 8.0+, `pdo_mysql`, `fileinfo`, writable `uploads/`, and all 8 tables connected.
2. **Multilingual Switching**
   - Switch header dropdown between English, हिन्दी, and मराठी; verify navigation, hero, and form labels update and persist across page reloads.
3. **Villager Workflow (`villager1@demo.jalsathi.local` / `JalSathi@123`)**
   - Register a new villager account via `auth/register.php`, log in, view `villager/dashboard.php`.
   - Submit a new complaint in `villager/submit_complaint.php` with an image (`< 5MB` JPG/PNG/WEBP); confirm unique `JS-YYYY-XXXXXX` ID is generated and appears in `villager/my_complaints.php` and `villager/track_complaint.php`.
   - Test offline mode: open DevTools → Network → Offline, submit a complaint, verify warning says saved locally (NOT submitted to server), restore Online, click **Sync Pending Offline Reports**, and confirm it appears on server.
4. **Role-Based Access Control (RBAC)**
   - While logged in as Villager, try visiting `admin/dashboard.php` or `tester/add_test.php`; confirm access is denied and redirected cleanly.
5. **Administrator Workflow (`admin@demo.jalsathi.local` / `JalSathi@123`)**
   - Filter complaints in `admin/manage_complaints.php`, assign a technician, update status to `IN PROGRESS` / `RESOLVED`, upload a resolution photo, and verify notification arrives on the villager's dashboard.
   - Add/edit a water source in `admin/manage_sources.php` and confirm it appears on `water_sources.php` Leaflet map.
   - Export CSV reports and review a tester's record in `admin/reports.php`.
6. **Water Quality Tester Workflow (`tester@demo.jalsathi.local` / `JalSathi@123`)**
   - Record a new field test in `tester/add_test.php` (pH, turbidity, method, optional PDF/photo).
   - Verify it appears on `tester/dashboard.php` and `water_quality.php` alongside the mandatory drinking-water safety disclaimer.
