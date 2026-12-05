<?php
require_once __DIR__ . '/../includes/init.php';
require_role(['admin']);

$admin = current_user();
$pdo = Database::getConnection();
$errors = [];

// Handle status update & technician assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = __('msg_csrf_invalid');
    } else {
        $complaintId = (int) ($_POST['complaint_id'] ?? 0);
        $newStatus = trim($_POST['status'] ?? '');
        $newPriority = trim($_POST['priority'] ?? 'Medium');
        $remarks = trim($_POST['resolution_remarks'] ?? '');
        $rejectionReason = trim($_POST['rejection_reason'] ?? '');
        $assigneeName = trim($_POST['assignee_name'] ?? '');
        $assigneeRole = trim($_POST['assignee_role'] ?? 'Field Technician');
        $assigneePhone = trim($_POST['assignee_phone'] ?? '');
        $expectedDate = trim($_POST['expected_completion_date'] ?? '') ?: null;

        $cStmt = $pdo->prepare('SELECT * FROM complaints WHERE id = ? LIMIT 1');
        $cStmt->execute([$complaintId]);
        $existing = $cStmt->fetch();

        if (!$existing) {
            $errors[] = 'Complaint record not found.';
        } elseif (!in_array($newStatus, COMPLAINT_STATUSES, true)) {
            $errors[] = 'Invalid complaint status selected.';
        } elseif ($newStatus === 'REJECTED' && $rejectionReason === '') {
            $errors[] = 'Please provide a rejection reason when rejecting a complaint.';
        } else {
            $resPhotoPath = $existing['resolution_photo_path'];
            try {
                if (isset($_FILES['resolution_photo']) && $_FILES['resolution_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $resPhotoPath = handle_secure_upload($_FILES['resolution_photo'], 'resolutions', false);
                }
            } catch (RuntimeException $ex) {
                $errors[] = $ex->getMessage();
            }

            if (empty($errors)) {
                $pdo->beginTransaction();
                try {
                    $resolvedAt = $newStatus === 'RESOLVED' ? date('Y-m-d H:i:s') : $existing['resolved_at'];
                    $upd = $pdo->prepare(
                        'UPDATE complaints
                         SET status = ?, priority = ?, resolution_remarks = ?, rejection_reason = ?, resolution_photo_path = ?, resolved_at = ?
                         WHERE id = ?'
                    );
                    $upd->execute([
                        $newStatus,
                        in_array($newPriority, COMPLAINT_PRIORITIES, true) ? $newPriority : $existing['priority'],
                        $remarks !== '' ? $remarks : $existing['resolution_remarks'],
                        $newStatus === 'REJECTED' ? $rejectionReason : $existing['rejection_reason'],
                        $resPhotoPath,
                        $resolvedAt,
                        $complaintId,
                    ]);

                    if ($assigneeName !== '') {
                        $pdo->prepare("UPDATE assignments SET status = 'Reassigned' WHERE complaint_id = ? AND status = 'Active'")
                            ->execute([$complaintId]);
                        $aIns = $pdo->prepare(
                            'INSERT INTO assignments (complaint_id, assigned_by, assignee_name, assignee_role, assignee_phone, expected_completion_date, notes, status)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                        );
                        $aIns->execute([
                            $complaintId,
                            $admin['id'],
                            $assigneeName,
                            $assigneeRole,
                            $assigneePhone,
                            $expectedDate,
                            $remarks,
                            $newStatus === 'RESOLVED' ? 'Completed' : 'Active',
                        ]);
                    }

                    $logText = $newStatus === 'REJECTED' ? $rejectionReason : ($remarks !== '' ? $remarks : "Status updated to {$newStatus}.");
                    if ($assigneeName !== '') {
                        $logText .= " Assigned to: {$assigneeName} ({$assigneeRole}).";
                    }
                    $pdo->prepare(
                        'INSERT INTO complaint_updates (complaint_id, updated_by, old_status, new_status, remarks, photo_path)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    )->execute([$complaintId, $admin['id'], $existing['status'], $newStatus, $logText, $resPhotoPath]);

                    $notifType = match ($newStatus) {
                        'ASSIGNED' => 'complaint_assigned',
                        'RESOLVED' => 'complaint_resolved',
                        default    => 'status_updated',
                    };
                    create_notification(
                        $pdo,
                        (int) $existing['user_id'],
                        "Complaint {$existing['complaint_code']}: {$newStatus}",
                        $logText,
                        $notifType,
                        $complaintId
                    );

                    $pdo->commit();
                    set_flash('success', "Complaint {$existing['complaint_code']} updated to {$newStatus}.");
                    redirect('admin/manage_complaints.php');
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    error_log('[JalSathi Admin Update Complaint] ' . $e->getMessage());
                    $errors[] = 'Failed to update complaint.';
                }
            }
        }
    }
}

$villages = $pdo ? $pdo->query('SELECT id, name FROM villages ORDER BY name')->fetchAll() : [];
$vFilter = (int) ($_GET['village_id'] ?? 0);
$catFilter = trim($_GET['category'] ?? '');
$priFilter = trim($_GET['priority'] ?? '');
$statFilter = trim($_GET['status'] ?? '');
$editId = (int) ($_GET['edit'] ?? 0);

$complaints = [];
$editingComplaint = null;
$editingAssignment = null;

if ($pdo) {
    $sql = 'SELECT c.*, u.full_name AS reporter_name
            FROM complaints c
            JOIN users u ON c.user_id = u.id
            WHERE 1=1';
    $params = [];
    if ($vFilter > 0) { $sql .= ' AND c.village_id = ?'; $params[] = $vFilter; }
    if ($catFilter !== '') { $sql .= ' AND c.category = ?'; $params[] = $catFilter; }
    if ($priFilter !== '') { $sql .= ' AND c.priority = ?'; $params[] = $priFilter; }
    if ($statFilter !== '') { $sql .= ' AND c.status = ?'; $params[] = $statFilter; }
    $sql .= ' ORDER BY c.created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $complaints = $stmt->fetchAll();

    if ($editId > 0) {
        $eStmt = $pdo->prepare('SELECT * FROM complaints WHERE id = ? LIMIT 1');
        $eStmt->execute([$editId]);
        $editingComplaint = $eStmt->fetch();
        if ($editingComplaint) {
            $aStmt = $pdo->prepare('SELECT * FROM assignments WHERE complaint_id = ? ORDER BY created_at DESC LIMIT 1');
            $aStmt->execute([$editId]);
            $editingAssignment = $aStmt->fetch();
        }
    }
}
$pageTitle = 'Manage Complaints';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="fw-bold mb-1">Complaint Management</h1>
                <p class="text-muted mb-0">Filter complaints, assign technicians, update status, and attach resolution proof.</p>
            </div>
            <a href="<?= e(url('admin/dashboard.php')) ?>" class="btn btn-outline-secondary">Back to Dashboard</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div>
        <?php endif; ?>

        <!-- Edit / Update Panel when ?edit=ID is selected -->
        <?php if ($editingComplaint): ?>
        <div class="card card-modern border-primary p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold text-primary-blue mb-0">
                    Update Complaint: <code><?= e($editingComplaint['complaint_code']) ?></code>
                </h4>
                <a href="<?= e(url('admin/manage_complaints.php')) ?>" class="btn btn-sm btn-outline-secondary">Close</a>
            </div>
            <p class="mb-3">
                <strong><?= e($editingComplaint['title']) ?></strong><br>
                <span class="small text-muted"><?= e($editingComplaint['description']) ?></span>
            </p>
            <form method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="complaint_id" value="<?= (int)$editingComplaint['id'] ?>">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Update Status *</label>
                        <select name="status" class="form-select" required>
                            <?php foreach (COMPLAINT_STATUSES as $st): ?>
                                <option value="<?= e($st) ?>" <?= $editingComplaint['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Priority</label>
                        <select name="priority" class="form-select">
                            <?php foreach (COMPLAINT_PRIORITIES as $pr): ?>
                                <option value="<?= e($pr) ?>" <?= $editingComplaint['priority'] === $pr ? 'selected' : '' ?>><?= e($pr) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Expected Completion Date</label>
                        <input type="date" name="expected_completion_date" class="form-control" value="<?= e($editingAssignment['expected_completion_date'] ?? '') ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Assign To (Personnel Name)</label>
                        <input type="text" name="assignee_name" class="form-control" placeholder="e.g., Ganesh Shinde" value="<?= e($editingAssignment['assignee_name'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Assignee Role</label>
                        <input type="text" name="assignee_role" class="form-control" value="<?= e($editingAssignment['assignee_role'] ?? 'Field Technician') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Assignee Phone</label>
                        <input type="text" name="assignee_phone" class="form-control" value="<?= e($editingAssignment['assignee_phone'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Repair / Resolution Remarks</label>
                        <textarea name="resolution_remarks" rows="3" class="form-control"><?= e($editingComplaint['resolution_remarks'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Rejection Reason (Required if status is REJECTED)</label>
                        <textarea name="rejection_reason" rows="3" class="form-control"><?= e($editingComplaint['rejection_reason'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Upload Resolution Photograph (Optional)</label>
                        <input type="file" name="resolution_photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary-blue px-4">Save Status & Notify Villager</button>
                    </div>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- Filters -->
        <form method="GET" class="card card-modern p-3 mb-4">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Village</label>
                    <select name="village_id" class="form-select">
                        <option value="0">All Villages</option>
                        <?php foreach ($villages as $v): ?>
                            <option value="<?= (int)$v['id'] ?>" <?= $vFilter === (int)$v['id'] ? 'selected' : '' ?>><?= e($v['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Category</label>
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach (COMPLAINT_CATEGORIES as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $catFilter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Priority</label>
                    <select name="priority" class="form-select">
                        <option value="">All Priorities</option>
                        <?php foreach (COMPLAINT_PRIORITIES as $pr): ?>
                            <option value="<?= e($pr) ?>" <?= $priFilter === $pr ? 'selected' : '' ?>><?= e($pr) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <?php foreach (COMPLAINT_STATUSES as $st): ?>
                            <option value="<?= e($st) ?>" <?= $statFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary-blue">Filter</button>
                </div>
            </div>
        </form>

        <!-- Complaints List -->
        <div class="card card-modern p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-modern">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Title & Reporter</th>
                            <th>Village</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $c): ?>
                        <tr>
                            <td><code><?= e($c['complaint_code']) ?></code></td>
                            <td>
                                <div class="fw-semibold"><?= e($c['title']) ?></div>
                                <div class="xsmall text-muted">By <?= e($c['reporter_name']) ?> • <?= e(date('d M Y', strtotime($c['submission_date']))) ?></div>
                            </td>
                            <td class="small"><?= e($c['village_name']) ?></td>
                            <td class="small"><?= e($c['category']) ?></td>
                            <td><span class="badge <?= e(priority_badge_class($c['priority'])) ?>"><?= e($c['priority']) ?></span></td>
                            <td><span class="badge <?= e(status_badge_class($c['status'])) ?>"><?= e($c['status']) ?></span></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="<?= e(url('admin/manage_complaints.php?edit=' . (int)$c['id'])) ?>" class="btn btn-sm btn-primary-blue">Manage</a>
                                    <a href="<?= e(url('villager/track_complaint.php?code=' . urlencode($c['complaint_code']))) ?>" class="btn btn-sm btn-light border">View</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
