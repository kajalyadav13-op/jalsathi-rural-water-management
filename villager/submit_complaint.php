<?php
require_once __DIR__ . '/../includes/init.php';
require_role(['villager']);

$user = current_user();
$pdo = Database::getConnection();

$villages = [];
$sources = [];
if ($pdo) {
    $villages = $pdo->query('SELECT id, name, district, state, latitude, longitude FROM villages ORDER BY name')->fetchAll();
    $sources = $pdo->query('SELECT id, source_code, name, village_id FROM water_sources ORDER BY name')->fetchAll();
}

$errors = [];
$form = [
    'title' => '',
    'category' => '',
    'description' => '',
    'village_id' => $user['village_id'] ?? '',
    'district' => '',
    'state' => '',
    'water_source_id' => '',
    'location_details' => '',
    'latitude' => '',
    'longitude' => '',
    'contact_details' => $user['phone'] ?? '',
    'submission_date' => date('Y-m-d'),
    'priority' => 'Medium',
];

// Pre-fill district & state from user's default village
foreach ($villages as $v) {
    if ((int)$v['id'] === (int)$form['village_id']) {
        $form['district'] = $v['district'];
        $form['state'] = $v['state'];
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = __('msg_csrf_invalid');
    } else {
        $form['title'] = trim($_POST['title'] ?? '');
        $form['category'] = trim($_POST['category'] ?? '');
        $form['description'] = trim($_POST['description'] ?? '');
        $form['village_id'] = (int) ($_POST['village_id'] ?? 0);
        $form['district'] = trim($_POST['district'] ?? '');
        $form['state'] = trim($_POST['state'] ?? '');
        $form['water_source_id'] = (int) ($_POST['water_source_id'] ?? 0) ?: null;
        $form['location_details'] = trim($_POST['location_details'] ?? '');
        $form['latitude'] = trim($_POST['latitude'] ?? '') !== '' ? (float) $_POST['latitude'] : null;
        $form['longitude'] = trim($_POST['longitude'] ?? '') !== '' ? (float) $_POST['longitude'] : null;
        $form['contact_details'] = trim($_POST['contact_details'] ?? '');
        $form['submission_date'] = trim($_POST['submission_date'] ?? date('Y-m-d'));
        $form['priority'] = in_array($_POST['priority'] ?? '', COMPLAINT_PRIORITIES, true) ? $_POST['priority'] : 'Medium';

        if ($form['title'] === '' || $form['description'] === '' || $form['location_details'] === '' || $form['contact_details'] === '') {
            $errors[] = 'Please fill in all required fields.';
        }
        if (!in_array($form['category'], COMPLAINT_CATEGORIES, true)) {
            $errors[] = 'Please select a valid complaint category.';
        }
        if ($form['village_id'] <= 0) {
            $errors[] = 'Please select a village.';
        }

        if (empty($errors) && $pdo) {
            $vStmt = $pdo->prepare('SELECT name, district, state FROM villages WHERE id = ? LIMIT 1');
            $vStmt->execute([$form['village_id']]);
            $vRow = $vStmt->fetch();
            if (!$vRow) {
                $errors[] = 'Selected village was not found.';
            } else {
                $photoPath = null;
                try {
                    if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                        $photoPath = handle_secure_upload($_FILES['photo'], 'complaints', false);
                    }
                } catch (RuntimeException $ex) {
                    $errors[] = $ex->getMessage();
                }

                if (empty($errors)) {
                    $complaintCode = generate_complaint_code($pdo);
                    $districtVal = $form['district'] !== '' ? $form['district'] : $vRow['district'];
                    $stateVal = $form['state'] !== '' ? $form['state'] : $vRow['state'];

                    $pdo->beginTransaction();
                    try {
                        $ins = $pdo->prepare(
                            'INSERT INTO complaints
                             (complaint_code, user_id, village_id, water_source_id, title, category, description,
                              village_name, district, state, location_details, latitude, longitude, contact_details,
                              submission_date, priority, status, photo_path, is_demo)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "PENDING", ?, 0)'
                        );
                        $ins->execute([
                            $complaintCode,
                            $user['id'],
                            $form['village_id'],
                            $form['water_source_id'],
                            $form['title'],
                            $form['category'],
                            $form['description'],
                            $vRow['name'],
                            $districtVal,
                            $stateVal,
                            $form['location_details'],
                            $form['latitude'],
                            $form['longitude'],
                            $form['contact_details'],
                            $form['submission_date'],
                            $form['priority'],
                            $photoPath,
                        ]);
                        $complaintId = (int) $pdo->lastInsertId();

                        $upd = $pdo->prepare(
                            'INSERT INTO complaint_updates (complaint_id, updated_by, old_status, new_status, remarks)
                             VALUES (?, ?, NULL, "PENDING", "Complaint submitted by villager.")'
                        );
                        $upd->execute([$complaintId, $user['id']]);

                        create_notification(
                            $pdo,
                            (int) $user['id'],
                            "Complaint Submitted: {$complaintCode}",
                            "Your water complaint '{$form['title']}' has been registered and is pending review.",
                            'complaint_submitted',
                            $complaintId
                        );
                        notify_admins(
                            $pdo,
                            "New Complaint: {$complaintCode}",
                            "New {$form['category']} issue reported in {$vRow['name']}.",
                            'complaint_submitted',
                            $complaintId
                        );

                        $pdo->commit();

                        // Mirror complaint to Supabase PostgREST if configured & user has Supabase JWT
                        if (SupabaseClient::isConfigured() && !empty($_SESSION['supabase_access_token']) && !empty($_SESSION['supabase_user_id'])) {
                            $sbIns = SupabaseClient::insert('complaints', [
                                'complaint_code'   => $complaintCode,
                                'user_id'          => $_SESSION['supabase_user_id'],
                                'village_id'       => $form['village_id'],
                                'water_source_id'  => $form['water_source_id'],
                                'title'            => $form['title'],
                                'category'         => $form['category'],
                                'description'      => $form['description'],
                                'village_name'     => $vRow['name'],
                                'district'         => $districtVal,
                                'state'            => $stateVal,
                                'location_details' => $form['location_details'],
                                'latitude'         => $form['latitude'],
                                'longitude'        => $form['longitude'],
                                'contact_details'  => $form['contact_details'],
                                'submission_date'  => $form['submission_date'],
                                'priority'         => $form['priority'],
                                'status'           => 'PENDING',
                                'photo_path'       => $photoPath,
                            ], (string) $_SESSION['supabase_access_token']);
                            if (!$sbIns['ok']) {
                                error_log('[JalSathi Supabase Complaint Sync] ' . ($sbIns['error'] ?? 'Unknown error'));
                            }
                        }

                        set_flash('success', __('msg_complaint_success', ['code' => $complaintCode]));
                        redirect('villager/track_complaint.php?code=' . urlencode($complaintCode));
                    } catch (Throwable $e) {
                        $pdo->rollBack();
                        error_log('[JalSathi Submit Complaint] ' . $e->getMessage());
                        $errors[] = 'Could not save complaint. Please try again.';
                    }
                }
            }
        } elseif (!$pdo) {
            $errors[] = __('msg_db_unavailable');
        }
    }
}
$pageTitle = 'Submit Complaint';
$useLeaflet = true;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-4">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h1 class="fw-bold mb-1"><?= e(__('btn_submit_complaint')) ?></h1>
                        <p class="text-muted mb-0">Report broken handpumps, leakage, supply outages, or contamination.</p>
                    </div>
                    <a href="<?= e(url('villager/dashboard.php')) ?>" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>

                <div class="alert alert-info small d-flex align-items-center gap-2">
                    <i class="bi bi-wifi-off fs-5"></i>
                    <div>
                        <strong>Low-Internet Support:</strong> If you lose signal, click <em>Save Draft Offline</em> or submit while offline—your complaint will be safely saved on your device (not registered on server until synced).
                    </div>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger small">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" id="complaintForm" class="card card-modern p-4 needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-medium"><?= e(__('complaint_title_label')) ?> *</label>
                            <input type="text" name="title" id="cTitle" class="form-control" required maxlength="180" value="<?= e($form['title']) ?>" placeholder="e.g., Handpump broken near Ward 2 school">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium"><?= e(__('complaint_category_label')) ?> *</label>
                            <select name="category" id="cCategory" class="form-select" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach (COMPLAINT_CATEGORIES as $cat): ?>
                                    <option value="<?= e($cat) ?>" <?= $form['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-medium"><?= e(__('complaint_desc_label')) ?> *</label>
                            <textarea name="description" id="cDescription" rows="4" class="form-control" required placeholder="Describe the issue clearly (since when, severity, how many households affected)..."><?= e($form['description']) ?></textarea>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-medium"><?= e(__('village_label')) ?> *</label>
                            <select name="village_id" id="cVillage" class="form-select" required>
                                <option value="">-- Select Village --</option>
                                <?php foreach ($villages as $v): ?>
                                    <option value="<?= (int)$v['id'] ?>"
                                        data-district="<?= e($v['district']) ?>"
                                        data-state="<?= e($v['state']) ?>"
                                        data-lat="<?= e($v['latitude']) ?>"
                                        data-lng="<?= e($v['longitude']) ?>"
                                        <?= (int)$form['village_id'] === (int)$v['id'] ? 'selected' : '' ?>>
                                        <?= e($v['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium"><?= e(__('district_label')) ?> *</label>
                            <input type="text" name="district" id="cDistrict" class="form-control" required value="<?= e($form['district']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium"><?= e(__('state_label')) ?> *</label>
                            <input type="text" name="state" id="cState" class="form-control" required value="<?= e($form['state']) ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-medium"><?= e(__('water_source_label')) ?></label>
                            <select name="water_source_id" id="cWaterSource" class="form-select">
                                <option value="">-- Not Linked / General Pipeline --</option>
                                <?php foreach ($sources as $s): ?>
                                    <option value="<?= (int)$s['id'] ?>" <?= (int)$form['water_source_id'] === (int)$s['id'] ? 'selected' : '' ?>>
                                        <?= e($s['source_code']) ?> — <?= e($s['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium"><?= e(__('location_label')) ?> *</label>
                            <input type="text" name="location_details" id="cLocation" class="form-control" required value="<?= e($form['location_details']) ?>" placeholder="Ward name, road, or nearest landmark">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-medium"><?= e(__('contact_label')) ?> *</label>
                            <input type="text" name="contact_details" id="cContact" class="form-control" required value="<?= e($form['contact_details']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium"><?= e(__('submission_date_label')) ?> *</label>
                            <input type="date" name="submission_date" id="cDate" class="form-control" required value="<?= e($form['submission_date']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Urgency / Priority</label>
                            <select name="priority" id="cPriority" class="form-select">
                                <?php foreach (COMPLAINT_PRIORITIES as $p): ?>
                                    <option value="<?= e($p) ?>" <?= $form['priority'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-medium"><?= e(__('photo_label')) ?></label>
                            <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">Note: Photo uploads require an active internet connection. Offline queued complaints submit text details first.</div>
                        </div>

                        <!-- Optional Map Picker -->
                        <div class="col-12">
                            <label class="form-label fw-medium">Pin Exact Location on Map (Optional)</label>
                            <div id="complaintMapPicker" style="height:240px;border-radius:10px;border:1px solid #CBD5E1;"></div>
                            <div class="row g-2 mt-1">
                                <div class="col-6">
                                    <input type="text" name="latitude" id="cLat" class="form-control form-control-sm" placeholder="Latitude (optional)" value="<?= e((string)$form['latitude']) ?>">
                                </div>
                                <div class="col-6">
                                    <input type="text" name="longitude" id="cLng" class="form-control form-control-sm" placeholder="Longitude (optional)" value="<?= e((string)$form['longitude']) ?>">
                                </div>
                            </div>
                        </div>

                        <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                            <button type="submit" class="btn btn-primary-blue px-4">
                                <i class="bi bi-send me-1"></i> <?= e(__('btn_submit_complaint')) ?>
                            </button>
                            <button type="button" id="saveDraftBtn" class="btn btn-outline-secondary">
                                <i class="bi bi-bookmark me-1"></i> <?= e(__('btn_save_draft')) ?>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const villageSel = document.getElementById('cVillage');
    const distInput = document.getElementById('cDistrict');
    const stateInput = document.getElementById('cState');
    const latInput = document.getElementById('cLat');
    const lngInput = document.getElementById('cLng');

    function syncVillageMeta() {
        const opt = villageSel.options[villageSel.selectedIndex];
        if (!opt || !opt.value) return;
        if (opt.dataset.district) distInput.value = opt.dataset.district;
        if (opt.dataset.state) stateInput.value = opt.dataset.state;
    }
    villageSel.addEventListener('change', syncVillageMeta);

    // Initialize Leaflet Picker
    if (typeof L !== 'undefined') {
        const map = L.map('complaintMapPicker').setView([18.5204, 73.8567], 8);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);
        let marker = null;
        map.on('click', (e) => {
            const { lat, lng } = e.latlng;
            latInput.value = lat.toFixed(6);
            lngInput.value = lng.toFixed(6);
            if (marker) marker.setLatLng([lat, lng]);
            else marker = L.marker([lat, lng]).addTo(map);
        });
    }

    function readFormPayload() {
        return {
            title: document.getElementById('cTitle').value.trim(),
            category: document.getElementById('cCategory').value,
            description: document.getElementById('cDescription').value.trim(),
            village_id: parseInt(villageSel.value || '0', 10),
            district: distInput.value.trim(),
            state: stateInput.value.trim(),
            water_source_id: document.getElementById('cWaterSource').value ? parseInt(document.getElementById('cWaterSource').value, 10) : null,
            location_details: document.getElementById('cLocation').value.trim(),
            latitude: latInput.value ? parseFloat(latInput.value) : null,
            longitude: lngInput.value ? parseFloat(lngInput.value) : null,
            contact_details: document.getElementById('cContact').value.trim(),
            submission_date: document.getElementById('cDate').value,
            priority: document.getElementById('cPriority').value
        };
    }

    // Load saved draft if present
    if (window.JalSathiOffline) {
        const draft = window.JalSathiOffline.loadDraft();
        if (draft && !document.getElementById('cTitle').value) {
            if (draft.title) document.getElementById('cTitle').value = draft.title;
            if (draft.category) document.getElementById('cCategory').value = draft.category;
            if (draft.description) document.getElementById('cDescription').value = draft.description;
            if (draft.location_details) document.getElementById('cLocation').value = draft.location_details;
        }
    }

    document.getElementById('saveDraftBtn').addEventListener('click', () => {
        if (window.JalSathiOffline) {
            window.JalSathiOffline.saveDraft(readFormPayload());
        }
    });

    // Offline submission queueing
    const form = document.getElementById('complaintForm');
    form.addEventListener('submit', (e) => {
        if (!navigator.onLine) {
            e.preventDefault();
            e.stopPropagation();
            if (!form.checkValidity()) {
                form.classList.add('was-validated');
                return;
            }
            const payload = readFormPayload();
            window.JalSathiOffline.enqueueComplaint(payload);
            window.JalSathiOffline.clearDraft();
            alert(window.JALSATHI_CONFIG.i18n.savedOffline);
            window.location.href = `${window.JALSATHI_CONFIG.baseUrl}/villager/my_complaints.php`;
        } else if (form.checkValidity() && window.JalSathiOffline) {
            window.JalSathiOffline.clearDraft();
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
