<?php
require_once __DIR__ . '/../includes/init.php';
require_role(['tester']);

$pageTitle = 'Water Tester Dashboard';
$useChartJs = true;
require_once __DIR__ . '/../includes/header.php';

$user = current_user();
$pdo = Database::getConnection();

$totalTests = 0;
$pendingReview = 0;
$followUpCount = 0;
$recentTests = [];
$sourceHistory = [];
$notifications = [];

if ($pdo) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM water_quality_tests WHERE tester_id = ?');
    $stmt->execute([$user['id']]);
    $totalTests = (int) $stmt->fetchColumn();

    $stmtP = $pdo->prepare("SELECT COUNT(*) FROM water_quality_tests WHERE tester_id = ? AND review_status = 'Submitted for Review'");
    $stmtP->execute([$user['id']]);
    $pendingReview = (int) $stmtP->fetchColumn();

    $stmtF = $pdo->prepare("SELECT COUNT(*) FROM water_quality_tests WHERE tester_id = ? AND review_status = 'Follow-up Required'");
    $stmtF->execute([$user['id']]);
    $followUpCount = (int) $stmtF->fetchColumn();

    $rec = $pdo->prepare(
        'SELECT wq.*, ws.source_code, ws.name AS source_name, v.name AS village_name
         FROM water_quality_tests wq
         JOIN water_sources ws ON wq.water_source_id = ws.id
         JOIN villages v ON ws.village_id = v.id
         WHERE wq.tester_id = ?
         ORDER BY wq.test_date DESC, wq.created_at DESC
         LIMIT 12'
    );
    $rec->execute([$user['id']]);
    $recentTests = $rec->fetchAll();

    $srcHist = $pdo->query(
        'SELECT ws.source_code, ws.name, COUNT(wq.id) AS test_count, MAX(wq.test_date) AS last_tested
         FROM water_sources ws
         LEFT JOIN water_quality_tests wq ON ws.id = wq.water_source_id
         GROUP BY ws.id
         ORDER BY last_tested DESC'
    )->fetchAll();

    $notifications = get_unread_notifications($pdo, (int) $user['id'], 6);
}

$chartTests = array_reverse(array_slice($recentTests, 0, 10));
$chartLabels = array_map(fn($t) => $t['test_date'], $chartTests);
$chartPh = array_map(fn($t) => (float)$t['ph_value'], $chartTests);
$chartTurb = array_map(fn($t) => (float)$t['turbidity_ntu'], $chartTests);
?>

<section class="py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="fw-bold mb-1">Water Quality Tester Dashboard</h1>
                <p class="text-muted mb-0">Log field screening results, inspect water-source history, and submit reports for administrator review.</p>
            </div>
            <a href="<?= e(url('tester/add_test.php')) ?>" class="btn btn-primary-blue">
                <i class="bi bi-plus-circle me-1"></i> Record New Water Test
            </a>
        </div>

        <div class="alert alert-warning small mb-4">
            <strong><i class="bi bi-exclamation-triangle-fill me-1"></i><?= e(__('wq_disclaimer_title')) ?>:</strong>
            <?= e(__('wq_disclaimer_text')) ?>
        </div>

        <!-- KPIs -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card p-3 h-100">
                    <div class="small text-muted fw-medium">Total Tests Conducted</div>
                    <div class="display-6 fw-bold text-primary-blue"><?= $totalTests ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card stat-amber p-3 h-100">
                    <div class="small text-muted fw-medium">Pending Admin Review</div>
                    <div class="display-6 fw-bold text-warning-emphasis"><?= $pendingReview ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card stat-sky p-3 h-100">
                    <div class="small text-muted fw-medium">Follow-up Flagged</div>
                    <div class="display-6 fw-bold text-danger"><?= $followUpCount ?></div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="card card-modern p-3 p-md-4 h-100">
                    <h6 class="fw-bold mb-3">Historical Screening Trends (pH & Turbidity)</h6>
                    <canvas id="testerTrendChart" height="165"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card card-modern p-3 p-md-4 h-100">
                    <h6 class="fw-bold mb-3">Source-wise Testing Summary</h6>
                    <div class="list-group list-group-flush small">
                        <?php foreach ($srcHist as $sh): ?>
                        <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold"><?= e($sh['name']) ?></div>
                                <div class="text-muted xsmall">Last: <?= $sh['last_tested'] ? e(date('d M Y', strtotime($sh['last_tested']))) : 'Never' ?></div>
                            </div>
                            <span class="badge bg-primary-subtle text-primary-blue"><?= (int)$sh['test_count'] ?> tests</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Test Records -->
        <div class="card card-modern p-3 p-md-4">
            <h5 class="fw-bold mb-3">Recent Field Test Records</h5>
            <?php if (empty($recentTests)): ?>
                <p class="text-muted text-center py-4 mb-0">No tests recorded yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-modern">
                        <thead>
                            <tr>
                                <th>Test Code & Date</th>
                                <th>Water Source</th>
                                <th>pH</th>
                                <th>Turbidity</th>
                                <th>Method</th>
                                <th>Review Status</th>
                                <th>Attachment</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentTests as $t): ?>
                            <tr>
                                <td>
                                    <code><?= e($t['test_code']) ?></code>
                                    <div class="xsmall text-muted"><?= e(date('d M Y', strtotime($t['test_date']))) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= e($t['source_name']) ?></div>
                                    <div class="xsmall text-muted"><?= e($t['village_name']) ?></div>
                                </td>
                                <td><?= e($t['ph_value']) ?></td>
                                <td><?= e($t['turbidity_ntu']) ?> NTU</td>
                                <td class="small"><?= e($t['testing_method']) ?></td>
                                <td>
                                    <span class="badge <?= $t['review_status'] === 'Reviewed by Admin' ? 'bg-success' : ($t['review_status'] === 'Follow-up Required' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                                        <?= e($t['review_status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($t['attachment_path'])): ?>
                                        <a href="<?= e(url($t['attachment_path'])) ?>" target="_blank" class="btn btn-sm btn-outline-primary-blue">View</a>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('testerTrendChart');
    if (!ctx || typeof Chart === 'undefined') return;
    const labels = <?= json_encode($chartLabels) ?>;
    if (labels.length === 0) return;

    new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'pH Value',
                    data: <?= json_encode($chartPh) ?>,
                    borderColor: '#1565C0',
                    tension: 0.3
                },
                {
                    label: 'Turbidity (NTU)',
                    data: <?= json_encode($chartTurb) ?>,
                    borderColor: '#2E7D32',
                    tension: 0.3
                }
            ]
        },
        options: { responsive: true }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
