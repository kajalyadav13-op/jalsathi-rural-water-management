<?php
require_once __DIR__ . '/../includes/init.php';
require_role(['admin']);

$admin = current_user();
$pdo = Database::getConnection();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = __('msg_csrf_invalid');
    } else {
        $sourceId = (int) ($_POST['source_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $sourceType = trim($_POST['source_type'] ?? '');
        $villageId = (int) ($_POST['village_id'] ?? 0);
        $district = trim($_POST['district'] ?? '');
        $landmark = trim($_POST['landmark'] ?? '');
        $lat = (float) ($_POST['latitude'] ?? 0);
        $lng = (float) ($_POST['longitude'] ?? 0);
        $status = trim($_POST['operational_status'] ?? 'Working');
        $inspectionDate = trim($_POST['last_inspection_date'] ?? '') ?: null;
        $description = trim($_POST['description'] ?? '');

        if ($name === '' || $villageId <= 0 || $district === '' || $lat == 0.0 || $lng == 0.0) {
            $errors[] = 'Please fill in source name, village, district, and valid coordinates.';
        } elseif (!in_array($sourceType, WATER_SOURCE_TYPES, true) || !in_array($status, WATER_SOURCE_STATUSES, true)) {
            $errors[] = 'Invalid source type or operational status.';
        } else {
            if ($sourceId > 0) {
                $upd = $pdo->prepare(
                    'UPDATE water_sources
                     SET name = ?, source_type = ?, village_id = ?, district = ?, landmark = ?,
                         latitude = ?, longitude = ?, operational_status = ?, last_inspection_date = ?, description = ?
                     WHERE id = ?'
                );
                $upd->execute([$name, $sourceType, $villageId, $district, $landmark, $lat, $lng, $status, $inspectionDate, $description, $sourceId]);
                set_flash('success', 'Water source updated successfully.');
            } else {
                $code = generate_source_code($pdo);
                $ins = $pdo->prepare(
                    'INSERT INTO water_sources
                     (source_code, name, source_type, village_id, district, landmark, latitude, longitude,
                      operational_status, last_inspection_date, description, is_demo, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)'
                );
                $ins->execute([$code, $name, $sourceType, $villageId, $district, $landmark, $lat, $lng, $status, $inspectionDate, $description, $admin['id']]);
                set_flash('success', "Water source {$code} added successfully.");
            }
            redirect('admin/manage_sources.php');
        }
    }
}

$villages = $pdo ? $pdo->query('SELECT id, name, district FROM villages ORDER BY name')->fetchAll() : [];
$sources = $pdo ? $pdo->query(
    'SELECT ws.*, v.name AS village_name FROM water_sources ws JOIN villages v ON ws.village_id = v.id ORDER BY ws.created_at DESC'
)->fetchAll() : [];

$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
foreach ($sources as $s) {
    if ((int)$s['id'] === $editId) {
        $editing = $s;
        break;
    }
}
$pageTitle = 'Manage Water Sources';
$useLeaflet = true;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="fw-bold mb-1">Manage Village Water Sources</h1>
                <p class="text-muted mb-0">Add new sources or update operational status and inspection dates.</p>
            </div>
            <a href="<?= e(url('admin/dashboard.php')) ?>" class="btn btn-outline-secondary">Back to Dashboard</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card card-modern p-4">
                    <h5 class="fw-bold mb-3"><?= $editing ? 'Edit Water Source: ' . e($editing['source_code']) : 'Add New Water Source' ?></h5>
                    <form method="POST" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="source_id" value="<?= (int)($editing['id'] ?? 0) ?>">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Source Name *</label>
                            <input type="text" name="name" class="form-control" required value="<?= e($editing['name'] ?? '') ?>">
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Source Type *</label>
                                <select name="source_type" class="form-select" required>
                                    <?php foreach (WATER_SOURCE_TYPES as $t): ?>
                                        <option value="<?= e($t) ?>" <?= ($editing['source_type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Operational Status *</label>
                                <select name="operational_status" class="form-select" required>
                                    <?php foreach (WATER_SOURCE_STATUSES as $st): ?>
                                        <option value="<?= e($st) ?>" <?= ($editing['operational_status'] ?? '') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Village *</label>
                                <select name="village_id" id="srcVillage" class="form-select" required>
                                    <option value="">-- Select --</option>
                                    <?php foreach ($villages as $v): ?>
                                        <option value="<?= (int)$v['id'] ?>" data-district="<?= e($v['district']) ?>" <?= (int)($editing['village_id'] ?? 0) === (int)$v['id'] ? 'selected' : '' ?>>
                                            <?= e($v['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">District *</label>
                                <input type="text" name="district" id="srcDistrict" class="form-control" required value="<?= e($editing['district'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Landmark</label>
                            <input type="text" name="landmark" class="form-control" value="<?= e($editing['landmark'] ?? '') ?>">
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Latitude *</label>
                                <input type="number" step="0.0000001" name="latitude" id="srcLat" class="form-control" required value="<?= e($editing['latitude'] ?? '18.5204') ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Longitude *</label>
                                <input type="number" step="0.0000001" name="longitude" id="srcLng" class="form-control" required value="<?= e($editing['longitude'] ?? '73.8567') ?>">
                            </div>
                        </div>
                        <div id="adminSourceMap" style="height:190px;border-radius:10px;border:1px solid #CBD5E1;" class="mb-2"></div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Last Inspection Date</label>
                            <input type="date" name="last_inspection_date" class="form-control" value="<?= e($editing['last_inspection_date'] ?? date('Y-m-d')) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Description</label>
                            <textarea name="description" rows="2" class="form-control"><?= e($editing['description'] ?? '') ?></textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary-blue"><?= $editing ? 'Update Source' : 'Add Water Source' ?></button>
                            <?php if ($editing): ?>
                                <a href="<?= e(url('admin/manage_sources.php')) ?>" class="btn btn-outline-secondary">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card card-modern p-4">
                    <h5 class="fw-bold mb-3">Water Sources Registry (<?= count($sources) ?>)</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle table-modern">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Name & Village</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sources as $s): ?>
                                <tr>
                                    <td><code><?= e($s['source_code']) ?></code></td>
                                    <td>
                                        <div class="fw-semibold"><?= e($s['name']) ?></div>
                                        <div class="xsmall text-muted"><?= e($s['village_name']) ?>, <?= e($s['district']) ?></div>
                                    </td>
                                    <td class="small"><?= e($s['source_type']) ?></td>
                                    <td><span class="badge <?= e(source_status_badge_class($s['operational_status'])) ?>"><?= e($s['operational_status']) ?></span></td>
                                    <td>
                                        <a href="<?= e(url('admin/manage_sources.php?edit=' . (int)$s['id'])) ?>" class="btn btn-sm btn-outline-primary-blue">Edit</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const vSel = document.getElementById('srcVillage');
    const dInp = document.getElementById('srcDistrict');
    vSel.addEventListener('change', () => {
        const opt = vSel.options[vSel.selectedIndex];
        if (opt && opt.dataset.district) dInp.value = opt.dataset.district;
    });

    if (typeof L !== 'undefined') {
        const lat = parseFloat(document.getElementById('srcLat').value || '18.5204');
        const lng = parseFloat(document.getElementById('srcLng').value || '73.8567');
        const map = L.map('adminSourceMap').setView([lat, lng], 10);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
        let marker = L.marker([lat, lng]).addTo(map);
        map.on('click', (e) => {
            document.getElementById('srcLat').value = e.latlng.lat.toFixed(6);
            document.getElementById('srcLng').value = e.latlng.lng.toFixed(6);
            marker.setLatLng([e.latlng.lat, e.latlng.lng]);
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
