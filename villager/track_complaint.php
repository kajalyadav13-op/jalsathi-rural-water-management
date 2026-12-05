<?php
$pageTitle = 'Track Complaint';
require_once __DIR__ . '/../includes/header.php';

$code = strtoupper(trim($_GET['code'] ?? ''));
$pdo = Database::getConnection();
$complaint = null;
$updates = [];
$assignment = null;

if ($code !== '' && $pdo) {
    $stmt = $pdo->prepare(
        'SELECT c.*, ws.name AS source_name, ws.source_code
         FROM complaints c
         LEFT JOIN water_sources ws ON c.water_source_id = ws.id
         WHERE c.complaint_code = ? LIMIT 1'
    );
    $stmt->execute([$code]);
    $complaint = $stmt->fetch();

    if ($complaint) {
        $uStmt = $pdo->prepare(
            'SELECT cu.*, u.full_name AS actor_name, u.role AS actor_role
             FROM complaint_updates cu
             LEFT JOIN users u ON cu.updated_by = u.id
             WHERE cu.complaint_id = ?
             ORDER BY cu.created_at ASC'
        );
        $uStmt->execute([$complaint['id']]);
        $updates = $uStmt->fetchAll();

        $aStmt = $pdo->prepare(
            'SELECT assignee_name, assignee_role, expected_completion_date, status
             FROM assignments WHERE complaint_id = ? ORDER BY created_at DESC LIMIT 1'
        );
        $aStmt->execute([$complaint['id']]);
        $assignment = $aStmt->fetch();
    }
}

$pipelineSteps = ['PENDING', 'UNDER REVIEW', 'ASSIGNED', 'IN PROGRESS', 'RESOLVED'];
$currentUser = current_user();
$canSeePrivateContact = $complaint && $currentUser && (
    $currentUser['role'] === 'admin' || (int)$currentUser['id'] === (int)$complaint['user_id']
);
?>

<section class="py-4 bg-white border-bottom">
    <div class="container">
        <h1 class="fw-bold mb-1">Track Water Complaint</h1>
        <p class="text-muted mb-0">Enter your unique JalSathi Complaint ID (e.g., <code>JS-2026-100001</code>) to check live status.</p>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <form method="GET" class="card card-modern p-3 p-md-4 mb-4">
            <div class="row g-2 align-items-center">
                <div class="col-md-9">
                    <input type="text" name="code" class="form-control form-control-lg" placeholder="Enter Complaint ID (e.g., JS-2026-100001)" value="<?= e($code) ?>" required>
                </div>
                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-primary-blue btn-lg">
                        <i class="bi bi-search me-1"></i> <?= e(__('btn_track_complaint')) ?>
                    </button>
                </div>
            </div>
        </form>

        <?php if ($code !== '' && !$complaint): ?>
            <div class="alert alert-warning">
                No complaint found with tracking ID <strong><?= e($code) ?></strong>. Please double-check the ID and try again.
            </div>
        <?php elseif ($complaint): ?>
            <div class="card card-modern p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <code class="fs-5"><?= e($complaint['complaint_code']) ?></code>
                            <span class="badge <?= e(status_badge_class($complaint['status'])) ?> fs-6"><?= e($complaint['status']) ?></span>
                            <?php if ((int)$complaint['is_demo'] === 1): ?>
                                <span class="badge bg-light text-muted border">DEMO DATA</span>
                            <?php endif; ?>
                        </div>
                        <h3 class="fw-bold mb-1"><?= e($complaint['title']) ?></h3>
                        <div class="text-muted small">
                            <?= e($complaint['category']) ?> • <?= e($complaint['village_name']) ?>, <?= e($complaint['district']) ?>, <?= e($complaint['state']) ?>
                        </div>
                    </div>
                    <div class="text-md-end small text-muted">
                        <div>Submitted: <strong><?= e(date('d M Y', strtotime($complaint['submission_date']))) ?></strong></div>
                        <div>Priority: <span class="badge <?= e(priority_badge_class($complaint['priority'])) ?>"><?= e($complaint['priority']) ?></span></div>
                    </div>
                </div>

                <!-- Visual Complaint Timeline -->
                <?php if ($complaint['status'] === 'REJECTED'): ?>
                    <div class="tracking-steps">
                        <div class="tracking-step completed">
                            <div class="tracking-step-icon"><i class="bi bi-check"></i></div>
                            <div class="small">PENDING</div>
                        </div>
                        <div class="tracking-step rejected">
                            <div class="tracking-step-icon"><i class="bi bi-x-lg"></i></div>
                            <div class="small">REJECTED</div>
                        </div>
                    </div>
                    <div class="alert alert-danger mt-2 mb-3">
                        <strong>Rejection Reason:</strong> <?= e($complaint['rejection_reason'] ?: 'No reason provided.') ?>
                    </div>
                <?php else: ?>
                    <?php $activeIdx = array_search($complaint['status'], $pipelineSteps, true); ?>
                    <div class="tracking-steps">
                        <?php foreach ($pipelineSteps as $idx => $step): ?>
                            <?php
                                $cls = '';
                                $icon = 'bi-circle';
                                if ($activeIdx !== false) {
                                    if ($idx < $activeIdx || ($step === 'RESOLVED' && $complaint['status'] === 'RESOLVED')) {
                                        $cls = 'completed';
                                        $icon = 'bi-check-lg';
                                    } elseif ($idx === $activeIdx) {
                                        $cls = 'current';
                                        $icon = 'bi-arrow-repeat';
                                    }
                                }
                            ?>
                            <div class="tracking-step <?= $cls ?>">
                                <div class="tracking-step-icon"><i class="bi <?= $icon ?>"></i></div>
                                <div class="small"><?= e($step) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="row g-4 mt-2">
                    <div class="col-md-7">
                        <h6 class="fw-bold">Problem Details</h6>
                        <p class="text-muted"><?= nl2br(e($complaint['description'])) ?></p>

                        <ul class="list-unstyled small text-muted">
                            <li><strong>Location:</strong> <?= e($complaint['location_details']) ?></li>
                            <?php if (!empty($complaint['source_name'])): ?>
                                <li><strong>Linked Water Source:</strong> <?= e($complaint['source_code']) ?> — <?= e($complaint['source_name']) ?></li>
                            <?php endif; ?>
                            <?php if ($canSeePrivateContact): ?>
                                <li><strong>Contact Details:</strong> <?= e($complaint['contact_details']) ?></li>
                            <?php endif; ?>
                            <?php if ($assignment): ?>
                                <li><strong>Assigned Personnel:</strong> <?= e($assignment['assignee_name']) ?> (<?= e($assignment['assignee_role']) ?>)</li>
                            <?php endif; ?>
                        </ul>

                        <?php if (!empty($complaint['resolution_remarks'])): ?>
                            <div class="alert alert-success small">
                                <strong>Resolution / Repair Remarks:</strong> <?= e($complaint['resolution_remarks']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-5">
                        <?php if (!empty($complaint['photo_path'])): ?>
                            <div class="mb-3">
                                <h6 class="fw-bold small">Submitted Photo</h6>
                                <img src="<?= e(url($complaint['photo_path'])) ?>" alt="Complaint Photo" class="img-fluid rounded border">
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($complaint['resolution_photo_path'])): ?>
                            <div>
                                <h6 class="fw-bold small">Resolution Photo</h6>
                                <img src="<?= e(url($complaint['resolution_photo_path'])) ?>" alt="Resolution Photo" class="img-fluid rounded border">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Update History Log -->
            <div class="card card-modern p-4">
                <h5 class="fw-bold mb-3">Status History Log</h5>
                <?php if (empty($updates)): ?>
                    <p class="text-muted small mb-0">No timeline entries logged yet.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($updates as $u): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between flex-wrap gap-2">
                                <div>
                                    <span class="badge <?= e(status_badge_class($u['new_status'])) ?>"><?= e($u['new_status']) ?></span>
                                    <span class="small ms-2 fw-semibold"><?= e($u['actor_name'] ?: 'System') ?></span>
                                </div>
                                <span class="small text-muted"><?= e(date('d M Y, H:i', strtotime($u['created_at']))) ?></span>
                            </div>
                            <?php if (!empty($u['remarks'])): ?>
                                <div class="small text-muted mt-1"><?= e($u['remarks']) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
