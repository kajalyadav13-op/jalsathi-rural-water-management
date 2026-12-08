<?php
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';

$pdo = Database::getConnection();
$stats = [
    'villages' => 0,
    'complaints_total' => 0,
    'complaints_resolved' => 0,
    'sources_total' => 0,
    'tests_total' => 0,
    'is_demo_only' => true,
];
$latestUpdates = [];

if ($pdo) {
    try {
        $stats['villages'] = (int) $pdo->query('SELECT COUNT(*) FROM villages')->fetchColumn();
        $stats['complaints_total'] = (int) $pdo->query('SELECT COUNT(*) FROM complaints')->fetchColumn();
        $stats['complaints_resolved'] = (int) $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'RESOLVED'")->fetchColumn();
        $stats['sources_total'] = (int) $pdo->query('SELECT COUNT(*) FROM water_sources')->fetchColumn();
        $stats['tests_total'] = (int) $pdo->query('SELECT COUNT(*) FROM water_quality_tests')->fetchColumn();

        $stmt = $pdo->query(
            'SELECT c.complaint_code, c.title, c.village_name, c.status, c.submission_date, c.is_demo
             FROM complaints c
             ORDER BY c.created_at DESC
             LIMIT 4'
        );
        $latestUpdates = $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[JalSathi Home Stats] ' . $e->getMessage());
    }
}
?>

<?php if (!$pdo): ?>
<div class="container mt-3">
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <strong>Setup Notice:</strong> <?= e(__('msg_db_unavailable')) ?>
        </div>
        <a href="<?= e(url('setup.php')) ?>" class="btn btn-sm btn-dark">Run Setup Check</a>
    </div>
</div>
<?php endif; ?>

<!-- Hero Section -->
<section class="hero-section py-5">
    <div class="container py-lg-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <span class="badge bg-primary-subtle text-primary-blue border border-primary-subtle px-3 py-2 rounded-pill mb-3">
                    <i class="bi bi-droplet-half me-1"></i> <?= e(__('hero_badge')) ?>
                </span>
                <h1 class="display-5 fw-bold text-dark mb-3">
                    <?= e(__('hero_heading')) ?>
                </h1>
                <p class="lead text-secondary mb-4">
                    <?= e(__('hero_desc')) ?>
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= e(url(is_logged_in() && current_role() === 'villager' ? 'villager/submit_complaint.php' : 'villager/submit_complaint.php')) ?>" class="btn btn-primary-blue btn-lg px-4 shadow-xs">
                        <i class="bi bi-megaphone me-2"></i><?= e(__('btn_report_problem')) ?>
                    </a>
                    <a href="<?= e(url('water_sources.php')) ?>" class="btn btn-outline-primary-blue btn-lg px-4">
                        <i class="bi bi-geo-alt me-2"></i><?= e(__('btn_explore_sources')) ?>
                    </a>
                </div>
                <div class="mt-4 d-flex flex-wrap gap-4 small text-muted">
                    <span><i class="bi bi-check-circle-fill text-secondary-green me-1"></i> English • हिन्दी • मराठी</span>
                    <span><i class="bi bi-wifi-off text-primary-blue me-1"></i> Offline Draft Support</span>
                    <span><i class="bi bi-shield-lock text-secondary-green me-1"></i> Role-Based Portal</span>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <img src="<?= e(url('assets/images/hero-water.svg')) ?>" alt="Rural community clean water illustration" class="img-fluid rounded-4 shadow-sm border">
            </div>
        </div>
    </div>
</section>

<!-- Community Impact Statistics (Database-Driven) -->
<section class="py-5 bg-white border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
            <div>
                <h2 class="fw-bold mb-1"><?= e(__('sec_impact_title')) ?></h2>
                <p class="text-muted mb-0">
                    <?= e(__('sec_impact_sub')) ?>
                    <?php if (APP_ENV === 'local'): ?>
                        <span class="badge bg-light text-dark border ms-1">Includes DEMO DATA</span>
                    <?php endif; ?>
                </p>
            </div>
            <a href="<?= e(url('villager/track_complaint.php')) ?>" class="btn btn-sm btn-outline-primary-blue">
                <i class="bi bi-search me-1"></i> <?= e(__('btn_track_complaint')) ?>
            </a>
        </div>
        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="stat-card p-3 p-md-4 h-100">
                    <div class="text-muted small fw-medium"><?= e(__('stat_villages')) ?></div>
                    <div class="display-6 fw-bold text-primary-blue my-1"><?= $stats['villages'] ?></div>
                    <div class="xsmall text-muted">Gram Panchayat zones</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card stat-sky p-3 p-md-4 h-100">
                    <div class="text-muted small fw-medium"><?= e(__('stat_sources')) ?></div>
                    <div class="display-6 fw-bold text-info-emphasis my-1"><?= $stats['sources_total'] ?></div>
                    <div class="xsmall text-muted">Handpumps, taps, borewells, tanks</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card stat-amber p-3 p-md-4 h-100">
                    <div class="text-muted small fw-medium"><?= e(__('stat_complaints')) ?></div>
                    <div class="display-6 fw-bold text-dark my-1"><?= $stats['complaints_total'] ?></div>
                    <div class="xsmall text-muted">Tracked with unique IDs</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card stat-green p-3 p-md-4 h-100">
                    <div class="text-muted small fw-medium"><?= e(__('stat_resolved')) ?></div>
                    <div class="display-6 fw-bold text-secondary-green my-1"><?= $stats['complaints_resolved'] ?></div>
                    <div class="xsmall text-muted"><?= $stats['tests_total'] ?> water screening logs</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About & Mission -->
<section class="py-5">
    <div class="container">
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-6">
                <div class="card card-modern p-4 h-100">
                    <div class="feature-icon-box mb-3"><i class="bi bi-people-fill"></i></div>
                    <h3 class="fw-bold mb-2"><?= e(__('sec_about_title')) ?></h3>
                    <p class="text-muted">
                        <?= e(__('sec_about_desc')) ?>
                    </p>
                    <a href="<?= e(url('about.php')) ?>" class="fw-semibold text-primary-blue text-decoration-none mt-auto">
                        Learn more about our platform <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card card-modern p-4 h-100">
                    <div class="feature-icon-box green mb-3"><i class="bi bi-bullseye"></i></div>
                    <h3 class="fw-bold mb-2"><?= e(__('sec_mission_title')) ?></h3>
                    <p class="text-muted">
                        <?= e(__('sec_mission_desc')) ?>
                    </p>
                    <a href="<?= e(url('how_it_works.php')) ?>" class="fw-semibold text-secondary-green text-decoration-none mt-auto">
                        See how JalSathi works <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold"><?= e(__('sec_how_title')) ?></h2>
            <p class="text-muted mb-0"><?= e(__('sec_how_sub')) ?></p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="card card-modern card-modern-hover p-4 h-100 text-center">
                    <div class="badge bg-primary-blue rounded-circle p-3 mx-auto mb-3 fs-5" style="width:52px;height:52px;">1</div>
                    <h5 class="fw-bold">Report Issue</h5>
                    <p class="text-muted small mb-0">Villagers submit water problems with village, category, photo, and location—even saving drafts offline.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card card-modern card-modern-hover p-4 h-100 text-center">
                    <div class="badge bg-primary-blue rounded-circle p-3 mx-auto mb-3 fs-5" style="width:52px;height:52px;">2</div>
                    <h5 class="fw-bold">Get Tracking ID</h5>
                    <p class="text-muted small mb-0">Each registered complaint receives a unique code (e.g., <code>JS-2026-100001</code>) for live status tracking.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card card-modern card-modern-hover p-4 h-100 text-center">
                    <div class="badge bg-secondary-green rounded-circle p-3 mx-auto mb-3 fs-5" style="width:52px;height:52px;">3</div>
                    <h5 class="fw-bold">Assign & Repair</h5>
                    <p class="text-muted small mb-0">Village Administrators review, assign field technicians, and post progress updates and repair photos.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card card-modern card-modern-hover p-4 h-100 text-center">
                    <div class="badge bg-secondary-green rounded-circle p-3 mx-auto mb-3 fs-5" style="width:52px;height:52px;">4</div>
                    <h5 class="fw-bold">Monitor Quality</h5>
                    <p class="text-muted small mb-0">Water Testers log indicative pH and turbidity field readings for admin review and lab follow-up.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Key Features -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold"><?= e(__('sec_features_title')) ?></h2>
            <p class="text-muted"><?= e(__('sec_features_sub')) ?></p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="card card-modern p-4 h-100">
                    <div class="feature-icon-box mb-3"><i class="bi bi-clipboard2-pulse"></i></div>
                    <h5 class="fw-bold">End-to-End Complaint Tracking</h5>
                    <p class="text-muted small mb-0">Visual timeline from Pending → Under Review → Assigned → In Progress → Resolved, with full remarks history.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card card-modern p-4 h-100">
                    <div class="feature-icon-box green mb-3"><i class="bi bi-map"></i></div>
                    <h5 class="fw-bold">Interactive Water Source Map</h5>
                    <p class="text-muted small mb-0">Explore handpumps, borewells, public taps, and community tanks on OpenStreetMap with live operational status.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card card-modern p-4 h-100">
                    <div class="feature-icon-box mb-3"><i class="bi bi-droplet-half"></i></div>
                    <h5 class="fw-bold">Water Quality Screening Logs</h5>
                    <p class="text-muted small mb-0">Track pH, turbidity, TDS, and field test remarks with trend charts and responsible lab-testing disclaimers.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card card-modern p-4 h-100">
                    <div class="feature-icon-box green mb-3"><i class="bi bi-translate"></i></div>
                    <h5 class="fw-bold">Multilingual Interface</h5>
                    <p class="text-muted small mb-0">Switch instantly between English, Hindi (हिन्दी), and Marathi (मराठी) with saved user preference.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card card-modern p-4 h-100">
                    <div class="feature-icon-box mb-3"><i class="bi bi-wifi-off"></i></div>
                    <h5 class="fw-bold">Low-Internet & PWA Drafts</h5>
                    <p class="text-muted small mb-0">Installable web app that caches core assets, saves offline drafts clearly, and syncs when signal returns.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card card-modern p-4 h-100">
                    <div class="feature-icon-box green mb-3"><i class="bi bi-bar-chart-fill"></i></div>
                    <h5 class="fw-bold">Role-Specific Analytics</h5>
                    <p class="text-muted small mb-0">Dedicated dashboards with Chart.js visualizations for Villagers, Village Administrators, and Water Testers.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Latest Water Updates -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h2 class="fw-bold mb-1"><?= e(__('sec_updates_title')) ?></h2>
                <p class="text-muted mb-0"><?= e(__('sec_updates_sub')) ?></p>
            </div>
            <a href="<?= e(url('water_quality.php')) ?>" class="btn btn-outline-primary-blue btn-sm">View Water Quality Reports</a>
        </div>
        <div class="row g-3">
            <?php if (empty($latestUpdates)): ?>
                <div class="col-12">
                    <div class="card card-modern p-4 text-center text-muted">
                        No updates available yet. Import <code>database/jalsathi_db.sql</code> to load demonstration records.
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($latestUpdates as $u): ?>
                <div class="col-md-6 col-lg-3">
                    <div class="card card-modern p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge <?= e(status_badge_class($u['status'])) ?>"><?= e($u['status']) ?></span>
                            <?php if ((int)$u['is_demo'] === 1): ?>
                                <span class="badge bg-light text-muted border demo-badge">DEMO</span>
                            <?php endif; ?>
                        </div>
                        <h6 class="fw-bold mb-1"><?= e($u['title']) ?></h6>
                        <p class="text-muted xsmall mb-2"><i class="bi bi-geo-alt me-1"></i><?= e($u['village_name']) ?></p>
                        <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top xsmall">
                            <code><?= e($u['complaint_code']) ?></code>
                            <a href="<?= e(url('villager/track_complaint.php?code=' . urlencode($u['complaint_code']))) ?>">Track &rarr;</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <h2 class="fw-bold text-center mb-4"><?= e(__('sec_faq_title')) ?></h2>
                <div class="accordion shadow-xs" id="faqAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                How do I report a broken handpump or water leakage?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                Register or log in with a Villager account, open <strong>Submit Complaint</strong>, select the category and village, describe the location, optionally attach a photo, and submit. You will immediately get a unique tracking ID like <code>JS-2026-XXXXXX</code>.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                What happens if my village has poor internet connectivity?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                JalSathi supports offline complaint drafts stored securely on your phone's browser. When offline, the app clearly informs you that your draft is saved locally (not yet submitted to the server) and lets you sync it once internet connectivity returns.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                Do JalSathi water quality records certify water as safe to drink?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                <strong>No.</strong> Field screening measurements (such as portable pH or turbidity checks) are indicative only. Drinking-water potability must be verified through authorized laboratory testing according to applicable official standards.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                Can any villager change the status of a complaint?
                            </button>
                        </h2>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                No. JalSathi enforces strict role-based access control. Only authorized Village Administrators can review complaints, assign technicians, and update official complaint statuses.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
