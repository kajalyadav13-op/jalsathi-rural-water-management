<?php
require_once __DIR__ . '/../includes/init.php';
require_role(['admin']);

$pageTitle = 'Administrator Dashboard';
$useChartJs = true;
require_once __DIR__ . '/../includes/header.php';

$user = current_user();
$pdo = Database::getConnection();

$kpis = [
    'villagers' => 0,
    'complaints_total' => 0,
    'complaints_pending' => 0,
    'complaints_resolved' => 0,
    'sources_active' => 0,
    'sources_inactive' => 0,
];
$recentComplaints = [];
$villageChart = ['labels' => [], 'counts' => []];
$categoryChart = ['labels' => [], 'counts' => []];
$monthlyChart = ['labels' => [], 'counts' => []];
$notifications = [];

if ($pdo) {
    $kpis['villagers'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'villager'")->fetchColumn();
    $kpis['complaints_total'] = (int) $pdo->query('SELECT COUNT(*) FROM complaints')->fetchColumn();
    $kpis['complaints_pending'] = (int) $pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('PENDING','UNDER REVIEW','ASSIGNED','IN PROGRESS')")->fetchColumn();
    $kpis['complaints_resolved'] = (int) $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'RESOLVED'")->fetchColumn();
    $kpis['sources_active'] = (int) $pdo->query("SELECT COUNT(*) FROM water_sources WHERE operational_status = 'Working'")->fetchColumn();
    $kpis['sources_inactive'] = (int) $pdo->query("SELECT COUNT(*) FROM water_sources WHERE operational_status <> 'Working'")->fetchColumn();

    $recentComplaints = $pdo->query(
        'SELECT c.*, u.full_name AS reporter_name
         FROM complaints c
         JOIN users u ON c.user_id = u.id
         ORDER BY c.created_at DESC
         LIMIT 8'
    )->fetchAll();

    foreach ($pdo->query('SELECT village_name, COUNT(*) AS cnt FROM complaints GROUP BY village_name ORDER BY cnt DESC')->fetchAll() as $r) {
        $villageChart['labels'][] = $r['village_name'];
        $villageChart['counts'][] = (int) $r['cnt'];
    }

    foreach ($pdo->query('SELECT category, COUNT(*) AS cnt FROM complaints GROUP BY category ORDER BY cnt DESC')->fetchAll() as $r) {
        $categoryChart['labels'][] = $r['category'];
        $categoryChart['counts'][] = (int) $r['cnt'];
    }

    foreach ($pdo->query("SELECT DATE_FORMAT(submission_date, '%Y-%m') AS ym, COUNT(*) AS cnt FROM complaints GROUP BY ym ORDER BY ym ASC LIMIT 12")->fetchAll() as $r) {
        $monthlyChart['labels'][] = $r['ym'];
        $monthlyChart['counts'][] = (int) $r['cnt'];
    }

    $notifications = get_unread_notifications($pdo, (int) $user['id'], 6);
}
?>

<section class="py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="fw-bold mb-1">Village Administrator Dashboard</h1>
                <p class="text-muted mb-0">Monitor village complaints, repair assignments, water sources, and quality review alerts.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="<?= e(url('admin/manage_complaints.php')) ?>" class="btn btn-primary-blue">
                    <i class="bi bi-clipboard-check me-1"></i> Manage Complaints
                </a>
                <a href="<?= e(url('admin/manage_sources.php')) ?>" class="btn btn-secondary-green">
                    <i class="bi bi-geo-alt me-1"></i> Manage Water Sources
                </a>
                <a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-outline-primary-blue">
                    <i class="bi bi-bar-chart-line me-1"></i> Reports & Analytics
                </a>
            </div>
        </div>

        <!-- KPI Row -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card p-3 h-100">
                    <div class="xsmall text-muted fw-semibold">Registered Villagers</div>
                    <div class="fs-2 fw-bold text-primary-blue"><?= $kpis['villagers'] ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card stat-sky p-3 h-100">
                    <div class="xsmall text-muted fw-semibold">Total Complaints</div>
                    <div class="fs-2 fw-bold text-dark"><?= $kpis['complaints_total'] ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card stat-amber p-3 h-100">
                    <div class="xsmall text-muted fw-semibold">Open / Pending</div>
                    <div class="fs-2 fw-bold text-warning-emphasis"><?= $kpis['complaints_pending'] ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card stat-green p-3 h-100">
                    <div class="xsmall text-muted fw-semibold">Resolved Issues</div>
                    <div class="fs-2 fw-bold text-secondary-green"><?= $kpis['complaints_resolved'] ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card stat-green p-3 h-100">
                    <div class="xsmall text-muted fw-semibold">Active Sources</div>
                    <div class="fs-2 fw-bold text-secondary-green"><?= $kpis['sources_active'] ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="stat-card stat-amber p-3 h-100">
                    <div class="xsmall text-muted fw-semibold">Non-Operational</div>
                    <div class="fs-2 fw-bold text-danger"><?= $kpis['sources_inactive'] ?></div>
                </div>
            </div>
        </div>

        <!-- Analytics Charts -->
        <div class="row g-4 mb-4">
            <div class="col-lg-4">
                <div class="card card-modern p-3 p-md-4 h-100">
                    <h6 class="fw-bold mb-3">Village-wise Complaints</h6>
                    <canvas id="villageBarChart" height="220"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card card-modern p-3 p-md-4 h-100">
                    <h6 class="fw-bold mb-3">Complaints by Category</h6>
                    <canvas id="categoryDoughnutChart" height="220"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card card-modern p-3 p-md-4 h-100">
                    <h6 class="fw-bold mb-3">Monthly Complaint Trends</h6>
                    <canvas id="monthlyLineChart" height="220"></canvas>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Recent Complaints -->
            <div class="col-lg-8">
                <div class="card card-modern p-3 p-md-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Recent Complaints</h5>
                        <a href="<?= e(url('admin/manage_complaints.php')) ?>" class="btn btn-sm btn-outline-primary-blue">Manage All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle table-modern">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title & Village</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentComplaints as $c): ?>
                                <tr>
                                    <td><code><?= e($c['complaint_code']) ?></code></td>
                                    <td>
                                        <div class="fw-semibold"><?= e($c['title']) ?></div>
                                        <div class="xsmall text-muted"><?= e($c['village_name']) ?> • <?= e($c['category']) ?></div>
                                    </td>
                                    <td><span class="badge <?= e(priority_badge_class($c['priority'])) ?>"><?= e($c['priority']) ?></span></td>
                                    <td><span class="badge <?= e(status_badge_class($c['status'])) ?>"><?= e($c['status']) ?></span></td>
                                    <td>
                                        <a href="<?= e(url('admin/manage_complaints.php?edit=' . (int)$c['id'])) ?>" class="btn btn-sm btn-primary-blue">Update</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Notifications -->
            <div class="col-lg-4">
                <div class="card card-modern p-3 p-md-4 h-100">
                    <h5 class="fw-bold mb-3"><i class="bi bi-bell-fill text-primary-blue me-2"></i>Admin Alerts</h5>
                    <?php if (empty($notifications)): ?>
                        <p class="text-muted small mb-0">No alerts yet.</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($notifications as $n): ?>
                            <div class="list-group-item px-0">
                                <div class="small fw-semibold"><?= e($n['title']) ?></div>
                                <div class="xsmall text-muted"><?= e($n['message']) ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    new Chart(document.getElementById('villageBarChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($villageChart['labels']) ?>,
            datasets: [{
                label: 'Complaints',
                data: <?= json_encode($villageChart['counts']) ?>,
                backgroundColor: '#1565C0',
                borderRadius: 6
            }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    new Chart(document.getElementById('categoryDoughnutChart'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($categoryChart['labels']) ?>,
            datasets: [{
                data: <?= json_encode($categoryChart['counts']) ?>,
                backgroundColor: ['#1565C0', '#2E7D32', '#0288D1', '#ED6C02', '#6A1B9A', '#D32F2F', '#546E7A']
            }]
        },
        options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
    });

    new Chart(document.getElementById('monthlyLineChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode($monthlyChart['labels']) ?>,
            datasets: [{
                label: 'Monthly Volume',
                data: <?= json_encode($monthlyChart['counts']) ?>,
                borderColor: '#2E7D32',
                backgroundColor: 'rgba(46, 125, 50, 0.14)',
                tension: 0.3,
                fill: true
            }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
