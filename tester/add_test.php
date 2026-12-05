<?php
require_once __DIR__ . '/../includes/init.php';
require_role(['tester']);

$tester = current_user();
$pdo = Database::getConnection();
$sources = $pdo ? $pdo->query(
    'SELECT ws.id, ws.source_code, ws.name, v.name AS village_name
     FROM water_sources ws JOIN villages v ON ws.village_id = v.id ORDER BY ws.name'
)->fetchAll() : [];

$errors = [];
$form = [
    'water_source_id' => '',
    'test_date' => date('Y-m-d'),
    'testing_location' => '',
    'ph_value' => '',
    'turbidity_ntu' => '',
    'tds_ppm' => '',
    'residual_chlorine_mgl' => '',
    'temperature_c' => '',
    'coliform_observed' => 'Not Tested',
    'testing_method' => 'Field Test Kit (FTK)',
    'remarks' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = __('msg_csrf_invalid');
    } else {
        foreach ($form as $k => $v) {
            $form[$k] = trim($_POST[$k] ?? (string)$v);
        }

        $sourceId = (int) $form['water_source_id'];
        $ph = (float) $form['ph_value'];
        $turb = (float) $form['turbidity_ntu'];

        if ($sourceId <= 0 || $form['test_date'] === '' || $form['testing_location'] === '' || $form['testing_method'] === '') {
            $errors[] = 'Please fill in water source, test date, testing location, and method.';
        } elseif ($form['ph_value'] === '' || $ph < 0 || $ph > 14) {
            $errors[] = 'Please enter a valid pH reading between 0 and 14.';
        } elseif ($form['turbidity_ntu'] === '' || $turb < 0) {
            $errors[] = 'Please enter a valid turbidity value (NTU >= 0).';
        }

        $attachmentPath = null;
        if (empty($errors)) {
            try {
                if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $attachmentPath = handle_secure_upload($_FILES['attachment'], 'water_tests', true);
                }
            } catch (RuntimeException $ex) {
                $errors[] = $ex->getMessage();
            }
        }

        if (empty($errors)) {
            $testCode = generate_test_code($pdo);
            $coliform = in_array($form['coliform_observed'], ['Not Tested', 'Absent in Screening', 'Suspected / Present'], true)
                ? $form['coliform_observed']
                : 'Not Tested';

            $ins = $pdo->prepare(
                'INSERT INTO water_quality_tests
                 (test_code, water_source_id, tester_id, tester_name, test_date, testing_location,
                  ph_value, turbidity_ntu, tds_ppm, residual_chlorine_mgl, temperature_c,
                  coliform_observed, testing_method, remarks, attachment_path, review_status, is_demo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "Submitted for Review", 0)'
            );
            $ins->execute([
                $testCode,
                $sourceId,
                $tester['id'],
                $tester['full_name'],
                $form['test_date'],
                $form['testing_location'],
                $ph,
                $turb,
                $form['tds_ppm'] !== '' ? (float) $form['tds_ppm'] : null,
                $form['residual_chlorine_mgl'] !== '' ? (float) $form['residual_chlorine_mgl'] : null,
                $form['temperature_c'] !== '' ? (float) $form['temperature_c'] : null,
                $coliform,
                $form['testing_method'],
                $form['remarks'],
                $attachmentPath,
            ]);
            $testId = (int) $pdo->lastInsertId();

            notify_admins(
                $pdo,
                "New Water Quality Screening: {$testCode}",
                "Tester {$tester['full_name']} submitted field screening results for review.",
                'water_quality_report',
                null,
                $testId
            );

            set_flash('success', "Water quality screening {$testCode} submitted for administrator review.");
            redirect('tester/dashboard.php');
        }
    }
}
$pageTitle = 'Record Water Quality Test';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-4">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h1 class="fw-bold mb-1">Record Water Quality Screening</h1>
                        <p class="text-muted mb-0">Log indicative field measurements and submit for Village Administrator review.</p>
                    </div>
                    <a href="<?= e(url('tester/dashboard.php')) ?>" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>

                <div class="alert alert-warning small mb-4">
                    <strong><i class="bi bi-exclamation-triangle-fill me-1"></i><?= e(__('wq_disclaimer_title')) ?>:</strong>
                    <?= e(__('wq_disclaimer_text')) ?>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger small"><?= e(implode(' ', $errors)) ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="card card-modern p-4 needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Select Water Source *</label>
                            <select name="water_source_id" class="form-select" required>
                                <option value="">-- Choose Water Source --</option>
                                <?php foreach ($sources as $s): ?>
                                    <option value="<?= (int)$s['id'] ?>" <?= (int)$form['water_source_id'] === (int)$s['id'] ? 'selected' : '' ?>>
                                        <?= e($s['source_code']) ?> — <?= e($s['name']) ?> (<?= e($s['village_name']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Test Date *</label>
                            <input type="date" name="test_date" class="form-control" required value="<?= e($form['test_date']) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Tester Name</label>
                            <input type="text" class="form-control bg-light" value="<?= e($tester['full_name']) ?>" disabled>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-medium">Testing Location *</label>
                            <input type="text" name="testing_location" class="form-control" required placeholder="e.g., Handpump Spout / Standpost #2" value="<?= e($form['testing_location']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Testing Method *</label>
                            <input type="text" name="testing_method" class="form-control" required value="<?= e($form['testing_method']) ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-medium">pH Value (0–14) *</label>
                            <input type="number" step="0.01" min="0" max="14" name="ph_value" class="form-control" required value="<?= e($form['ph_value']) ?>" placeholder="e.g., 7.20">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Turbidity (NTU) *</label>
                            <input type="number" step="0.01" min="0" name="turbidity_ntu" class="form-control" required value="<?= e($form['turbidity_ntu']) ?>" placeholder="e.g., 2.40">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">TDS (ppm)</label>
                            <input type="number" step="0.1" min="0" name="tds_ppm" class="form-control" value="<?= e($form['tds_ppm']) ?>" placeholder="Optional">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Residual Chlorine (mg/L)</label>
                            <input type="number" step="0.01" min="0" name="residual_chlorine_mgl" class="form-control" value="<?= e($form['residual_chlorine_mgl']) ?>" placeholder="Optional">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-medium">Temperature (°C)</label>
                            <input type="number" step="0.1" name="temperature_c" class="form-control" value="<?= e($form['temperature_c']) ?>" placeholder="Optional">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">H₂S / Coliform Screening</label>
                            <select name="coliform_observed" class="form-select">
                                <option value="Not Tested" <?= $form['coliform_observed'] === 'Not Tested' ? 'selected' : '' ?>>Not Tested</option>
                                <option value="Absent in Screening" <?= $form['coliform_observed'] === 'Absent in Screening' ? 'selected' : '' ?>>Absent in Screening</option>
                                <option value="Suspected / Present" <?= $form['coliform_observed'] === 'Suspected / Present' ? 'selected' : '' ?>>Suspected / Present</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Report Photo / PDF (max 5MB)</label>
                            <input type="file" name="attachment" class="form-control" accept="image/jpeg,image/png,image/webp,application/pdf">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-medium">Field Remarks & Observations</label>
                            <textarea name="remarks" rows="3" class="form-control" placeholder="Note color, odor, recent rainfall, or whether lab sample dispatch is advised..."><?= e($form['remarks']) ?></textarea>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-primary-blue px-4">Submit Screening Results for Admin Review</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
