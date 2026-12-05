<?php
$pageTitle = 'Water Quality Reports';
$useChartJs = true;
require_once __DIR__ . '/includes/header.php';

$pdo = Database::getConnection();
$sourceFilter = (int) ($_GET['source_id'] ?? 0);
$sources = [];
$tests = [];

if ($pdo) {
    try {
        $sources = $pdo->query('SELECT id, source_code, name FROM water_sources ORDER BY name')->fetchAll();

        $sql = 'SELECT wq.*, ws.source_code, ws.name AS source_name, ws.source_type, v.name AS village_name
                FROM water_quality_tests wq
                JOIN water_sources ws ON wq.water_source_id = ws.id
                JOIN villages v ON ws.village_id = v.id
                WHERE 1=1';
        $params = [];
        if ($sourceFilter > 0) {
            $sql .= ' AND wq.water_source_id = ?';
            $params[] = $sourceFilter;
        }
        $sql .= ' ORDER BY wq.test_date DESC, wq.created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $tests = $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[JalSathi Water Quality] ' . $e->getMessage());
    }
}

// Prepare chronological trend data for Chart.js
$chartRecords = array_reverse(array_slice($tests, 0, 12));
$chartLabels = array_map(fn($t) => $t['test_date'] . ' (' . $t['source_code'] . ')', $chartRecords);
$chartPh = array_map(fn($t) => (float) $t['ph_value'], $chartRecords);
$chartTurb = array_map(fn($t) => (float) $t['turbidity_ntu'], $chartRecords);
?>

<section class="py-4 bg-white border-bottom">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="fw-bold mb-1">Water Quality Screening Records</h1>
            <p class="text-muted mb-0">Indicative field screening measurements and historical trends by water source.</p>
        </div>
        <?php if (current_role() === 'tester'): ?>
            <a href="<?= e(url('tester/add_test.php')) ?>" class="btn btn-primary-blue">
                <i class="bi bi-plus-circle me-1"></i> Record New Field Test
            </a>
        <?php endif; ?>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <!-- Mandatory Drinking-Water Disclaimer -->
        <div class="alert alert-warning border-warning shadow-xs mb-4" role="alert">
            <h6 class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e(__('wq_disclaimer_title')) ?></h6>
            <p class="mb-0 small"><?= e(__('wq_disclaimer_text')) ?></p>
        </div>

        <!-- Source Filter -->
        <form method="GET" class="card card-modern p-3 mb-4">
            <div class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Filter by Water Source</label>
                    <select name="source_id" class="form-select">
                        <option value="0">All Water Sources</option>
                        <?php foreach ($sources as $s): ?>
                            <option value="<?= (int)$s['id'] ?>" <?= $sourceFilter === (int)$s['id'] ? 'selected' : '' ?>>
                                <?= e($s['source_code']) ?> — <?= e($s['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary-blue">Apply Filter</button>
                </div>
                <?php if ($sourceFilter > 0): ?>
                <div class="col-md-2 d-grid">
                    <a href="<?= e(url('water_quality.php')) ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
                <?php endif; ?>
            </div>
        </form>

        <!-- Trend Charts -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card card-modern p-3 p-md-4 h-100">
                    <h6 class="fw-bold mb-3">pH Screening Trend (Indicative)</h6>
                    <canvas id="phTrendChart" height="190"></canvas>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card card-modern p-3 p-md-4 h-100">
                    <h6 class="fw-bold mb-3">Turbidity (NTU) Screening Trend</h6>
                    <canvas id="turbTrendChart" height="190"></canvas>
                </div>
            </div>
        </div>

        <!-- Records Table -->
        <div class="card card-modern p-3 p-md-4">
            <h5 class="fw-bold mb-3">Test History (<?= count($tests) ?> records)</h5>
            <?php if (empty($tests)): ?>
                <p class="text-muted text-center py-4 mb-0">No water quality test records found for the selected filter.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-modern">
                        <thead>
                            <tr>
                                <th>Test ID & Date</th>
                                <th>Water Source</th>
                                <th>pH</th>
                                <th>Turbidity (NTU)</th>
                                <th>TDS / Chlorine</th>
                                <th>Method & Tester</th>
                                <th>Review Status</th>
                                <th>Remarks / Attachment</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tests as $t): ?>
                            <tr>
                                <td>
                                    <code><?= e($t['test_code']) ?></code>
                                    <div class="small text-muted"><?= e(date('d M Y', strtotime($t['test_date']))) ?></div>
                                    <?php if ((int)$t['is_demo'] === 1): ?>
                                        <span class="badge bg-light text-muted border demo-badge">DEMO DATA</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= e($t['source_name']) ?></div>
                                    <div class="small text-muted"><?= e($t['village_name']) ?> • <?= e($t['testing_location']) ?></div>
                                </td>
                                <td><span class="fw-semibold"><?= e($t['ph_value']) ?></span></td>
                                <td>
                                    <span class="fw-semibold <?= (float)$t['turbidity_ntu'] > 5.0 ? 'text-danger' : '' ?>">
                                        <?= e($t['turbidity_ntu']) ?> NTU
                                    </span>
                                </td>
                                <td class="small">
                                    TDS: <?= $t['tds_ppm'] !== null ? e($t['tds_ppm']) . ' ppm' : '—' ?><br>
                                    Cl₂: <?= $t['residual_chlorine_mgl'] !== null ? e($t['residual_chlorine_mgl']) . ' mg/L' : '—' ?>
                                </td>
                                <td class="small">
                                    <div><?= e($t['testing_method']) ?></div>
                                    <div class="text-muted"><?= e($t['tester_name']) ?></div>
                                </td>
                                <td>
                                    <?php
                                        $revClass = match ($t['review_status']) {
                                            'Reviewed by Admin' => 'bg-success',
                                            'Follow-up Required' => 'bg-danger',
                                            default => 'bg-warning text-dark',
                                        };
                                    ?>
                                    <span class="badge <?= $revClass ?>"><?= e($t['review_status']) ?></span>
                                </td>
                                <td class="small">
                                    <div><?= e($t['remarks'] ?: '—') ?></div>
                                    <?php if (!empty($t['attachment_path'])): ?>
                                        <a href="<?= e(url($t['attachment_path'])) ?>" target="_blank" class="btn btn-link btn-sm p-0">View Attachment</a>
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
    if (typeof Chart === 'undefined') return;
    const labels = <?= json_encode($chartLabels) ?>;
    const phData = <?= json_encode($chartPh) ?>;
    const turbData = <?= json_encode($chartTurb) ?>;

    const phCtx = document.getElementById('phTrendChart');
    if (phCtx && labels.length > 0) {
        new Chart(phCtx, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'pH Level (Indicative)',
                    data: phData,
                    borderColor: '#1565C0',
                    backgroundColor: 'rgba(21, 101, 192, 0.12)',
                    tension: 0.3,
                    fill: true
                }]
            },
            options: { responsive: true, scales: { y: { suggestedMin: 5, suggestedMax: 9 } } }
        });
    }

    const turbCtx = document.getElementById('turbTrendChart');
    if (turbCtx && labels.length > 0) {
        new Chart(turbCtx, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Turbidity (NTU)',
                    data: turbData,
                    backgroundColor: turbData.map(v => v > 5 ? '#D32F2F' : '#2E7D32'),
                    borderRadius: 6
                }]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true } } }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
