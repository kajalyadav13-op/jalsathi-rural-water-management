<?php
$pageTitle = 'How It Works';
require_once __DIR__ . '/includes/header.php';
?>

<section class="py-5 bg-white border-bottom">
    <div class="container">
        <h1 class="fw-bold mb-2">How JalSathi Works</h1>
        <p class="lead text-muted mb-0">Three connected portals working together for reliable rural water management.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card card-modern p-4 h-100">
                    <div class="feature-icon-box mb-3"><i class="bi bi-person-raised-hand"></i></div>
                    <h4 class="fw-bold">1. For Villagers / Citizens</h4>
                    <ul class="text-muted ps-3 mb-4">
                        <li>Register quickly with your village and preferred language.</li>
                        <li>Submit water complaints with photos and landmark location.</li>
                        <li>Save drafts offline if mobile network drops and sync later.</li>
                        <li>Track progress step-by-step using your unique Complaint ID.</li>
                        <li>View nearby water sources and indicative screening logs.</li>
                    </ul>
                    <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-outline-primary-blue mt-auto">Register as Villager</a>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-modern p-4 h-100">
                    <div class="feature-icon-box green mb-3"><i class="bi bi-building-gear"></i></div>
                    <h4 class="fw-bold">2. For Village Administrators</h4>
                    <ul class="text-muted ps-3 mb-4">
                        <li>Monitor all complaints filtered by village, category, priority, and status.</li>
                        <li>Assign complaints to mechanics or pipeline operators.</li>
                        <li>Update repair status (<code>PENDING</code> → <code>RESOLVED</code>) with photos & remarks.</li>
                        <li>Maintain the village water-source registry and map coordinates.</li>
                        <li>Analyze village hotspots and monthly trends via Chart.js.</li>
                    </ul>
                    <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-primary-blue mt-auto">Admin Login</a>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-modern p-4 h-100">
                    <div class="feature-icon-box mb-3"><i class="bi bi-eyedropper"></i></div>
                    <h4 class="fw-bold">3. For Water Quality Testers</h4>
                    <ul class="text-muted ps-3 mb-4">
                        <li>Select a registered water source and record field visit details.</li>
                        <li>Log pH, turbidity (NTU), TDS, residual chlorine, and testing method.</li>
                        <li>Attach field test kit photos or lab report PDFs.</li>
                        <li>Submit records for administrator review and track historical trends.</li>
                    </ul>
                    <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-primary-blue mt-auto">Tester Login</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
