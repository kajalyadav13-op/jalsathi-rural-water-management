<?php
require_once __DIR__ . '/../includes/init.php';
require_role(['admin']);

$admin = current_user();
$pdo = Database::getConnection();

// CSV Export Handler
if (isset($_GET['export']) && $pdo) {
    $type = $_GET['export'];
    if ($type === 'complaints') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="jalsathi_complaints_' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Complaint Code', 'Title', 'Category', 'Village', 'District', 'Priority', 'Status', 'Submission Date']);
        foreach ($pdo->query('SELECT complaint_code, title, category, village_name, district, priority, status, submission_date FROM complaints ORDER BY created_at DESC') as $r) {
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    } elseif ($type === 'water_quality') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="jalsathi_water_quality_' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Test Code', 'Source Code', 'Test Date', 'pH', 'Turbidity NTU', 'TDS ppm', 'Method', 'Tester', 'Review Status']);
        foreach ($pdo->query('SELECT wq.test_code, ws.source_code, wq.test_date, wq.ph_value, wq.turbidity_ntu, wq.tds_ppm, wq.testing_method, wq.tester_name, wq.review_status FROM water_quality_tests wq JOIN water_sources ws ON wq.water_source_id = ws.id ORDER BY wq.test_date DESC') as $r) {
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    }
}

// Admin Review of Water Quality Tests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', __('msg_csrf_invalid'));
        redirect('admin/reports.php');
    }
    $testId = (int) ($_POST['test_id'] ?? 0);
    $reviewStatus = trim($_POST['review_status'] ?? 'Reviewed by Admin');
    $reviewNotes = trim($_POST['admin_review_notes'] ?? '');
    if (in_array($reviewStatus, ['Reviewed by Admin', 'Follow-up Required'], true) && $testId > 0) {
        $stmt = $pdo->prepare(
            'UPDATE water_quality_tests SET review_status = ?, admin_review_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$reviewStatus, $reviewNotes, $admin['id'], $testId]);
        set_flash('success', 'Water quality record review updated.');
        redirect('admin/reports.php');
    }
}

$pageTitle = 'Reports & Analytics';
$useChartJs = true;
require_once __DIR__ . '/../includes/header.php';

$pendingTests = [];
$sourceStatusCounts = ['Working' => 0, 'Not Working' => 0, 'Under Maintenance' => 0];
$resolutionStats = ['avg_days' => 'N/A', 'resolved' => 0, 'total' => 0];

if ($pdo) {
    $pendingTests = $pdo->query(
        'SELECT wq.*, ws.source_code, ws.name AS source_name
         FROM water_quality_tests wq
         JOIN water_sources ws ON wq.water_source_id = ws.id
         ORDER BY FIELD(wq.review_status, "Submitted for Review", "Follow-up Required", "Reviewed by Admin"), wq.test_date DESC'
    )->fetchAll();

    foreach ($pdo->query('SELECT operational_status, COUNT(*) AS cnt FROM water_sources GROUP BY operational_status')->fetchAll() as $r) {
        $sourceStatusCounts[$r['operational_status']] = (int) $r['cnt'];
    }

    $resolutionStats['total'] = (int) $pdo->query('SELECT COUNT(*) FROM complaints')->fetchColumn();
    $resolutionStats['resolved'] = (int) $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'RESOLVED'")->fetchColumn();
    $avgDays = $pdo->query("SELECT ROUND(AVG(DATEDIFF(resolved_at, submission_date)), 1) FROM complaints WHERE status = 'RESOLVED' AND resolved_at IS NOT NULL")->fetchColumn();
    $resolutionStats['avg_days'] = $avgDays !== null ? $avgDays . ' days' : 'N/A';
}
?>

<section class="py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="fw-bold mb-1">Reports & Analytics</h1>
                <p class="text-muted mb-0">Export CSV reports, inspect resolution performance, and review submitted field water tests.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="<?= e(url('admin/reports.php?export=complaints')) ?>" class="btn btn-outline-primary-blue">
                    <i class="bi bi-download me-1"></i> Export Complaints CSV
                </a>
                <a href="<?= e(url('admin/reports.php?export=water_quality')) ?>" class="btn btn-outline-primary-blue">
                    <i class="bi bi-download me-1"></i> Export Water Quality CSV
                </a>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card p-4 h-100">
                    <div class="small text-muted">Resolution Rate</div>
                    <?php $rate = $resolutionStats['total'] > 0 ? round(($resolutionStats['resolved'] / $resolutionStats['total']) * 100, 1) : 0; ?>
                    <div class="display-6 fw-bold text-secondary-green"><?= $rate ?>%</div>
                    <div class="small text-muted"><?= $resolutionStats['resolved'] ?> of <?= $resolutionStats['total'] ?> complaints resolved</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card stat-sky p-4 h-100">
                    <div class="small text-muted">Avg. Time to Resolve</div>
                    <div class="display-6 fw-bold text-primary-blue"><?= e((string)$resolutionStats['avg_days']) ?></div>
                    <div class="small text-muted">Across resolved complaints</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-modern p-3 h-100">
                    <h6 class="fw-bold mb-2">Water Source Status Summary</h6>
                    <canvas id="sourceStatusChart" height="130"></canvas>
                </div>
            </div>
        </div>

        <!-- Admin Review of Water Quality Records -->
        <div class="card card-modern p-3 p-md-4">
            <h5 class="fw-bold mb-2">Water Quality Field Tests — Administrator Review</h5>
            <p class="small text-muted mb-3"><?= e(__('wq_disclaimer_text')) ?></p>
            <div class="table-responsive">
                <table class="table table-hover align-middle table-modern">
                    <thead>
                        <tr>
                            <th>Test ID & Date</th>
                            <th>Water Source</th>
                            <th>Readings</th>
                            <th>Tester</th>
                            <th>Status</th>
                            <th>Admin Review</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingTests as $t): ?>
                        <tr>
                            <td>
                                <code><?= e($t['test_code']) ?></code>
                                <div class="xsmall text-muted"><?= e(date('d M Y', strtotime($t['test_date']))) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($t['source_name']) ?></div>
                                <div class="xsmall text-muted"><?= e($t['testing_location']) ?></div>
                            </td>
                            <td class="small">
                                pH: <strong><?= e($t['ph_value']) ?></strong> | Turbidity: <strong><?= e($t['turbidity_ntu']) ?> NTU</strong>
                            </td>
                            <td class="small"><?= e($t['tester_name']) ?></td>
                            <td>
                                <span class="badge <?= $t['review_status'] === 'Reviewed by Admin' ? 'bg-success' : ($t['review_status'] === 'Follow-up Required' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                                    <?= e($t['review_status']) ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="d-flex flex-wrap gap-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="test_id" value="<?= (int)$t['id'] ?>">
                                    <select name="review_status" class="form-select form-select-sm" style="width:auto;">
                                        <option value="Reviewed by Admin" <?= $t['review_status'] === 'Reviewed by Admin' ? 'selected' : '' ?>>Reviewed</option>
                                        <option value="Follow-up Required" <?= $t['review_status'] === 'Follow-up Required' ? 'selected' : '' ?>>Follow-up Required</option>
                                    </select>
                                    <input type="text" name="admin_review_notes" class="form-control form-control-sm" style="width:160px;" placeholder="Notes..." value="<?= e($t['admin_review_notes'] ?? '') ?>">
                                    <button type="submit" class="btn btn-sm btn-primary-blue">Save</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;
    new Chart(document.getElementById('sourceStatusChart'), {
        type: 'bar',
        data: {
            labels: ['Working', 'Not Working', 'Maintenance'],
            datasets: [{
                data: [<?= $sourceStatusCounts['Working'] ?>, <?= $sourceStatusCounts['Not Working'] ?>, <?= $sourceStatusCounts['Under Maintenance'] ?>],
                backgroundColor: ['#2E7D32', '#D32F2F', '#ED6C02'],
                borderRadius: 6
            }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
