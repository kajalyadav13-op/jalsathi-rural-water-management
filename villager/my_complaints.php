<?php
require_once __DIR__ . '/../includes/init.php';
require_role(['villager']);

$pageTitle = 'My Complaints';
require_once __DIR__ . '/../includes/header.php';

$user = current_user();
$pdo = Database::getConnection();
$statusFilter = trim($_GET['status'] ?? '');
$complaints = [];

if ($pdo) {
    $sql = 'SELECT * FROM complaints WHERE user_id = ?';
    $params = [$user['id']];
    if ($statusFilter !== '' && in_array($statusFilter, COMPLAINT_STATUSES, true)) {
        $sql .= ' AND status = ?';
        $params[] = $statusFilter;
    }
    $sql .= ' ORDER BY created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $complaints = $stmt->fetchAll();
}
?>

<section class="py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="fw-bold mb-1">My Complaints</h1>
                <p class="text-muted mb-0">View all submitted water complaints and any offline queued drafts.</p>
            </div>
            <a href="<?= e(url('villager/submit_complaint.php')) ?>" class="btn btn-primary-blue">
                <i class="bi bi-plus-circle me-1"></i> <?= e(__('btn_submit_complaint')) ?>
            </a>
        </div>

        <!-- Local Offline Queue Card (Populated by JS if items exist) -->
        <div id="offlineQueueCard" class="card card-modern border-warning p-3 p-md-4 mb-4 d-none">
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                <h5 class="fw-bold text-warning-emphasis mb-0">
                    <i class="bi bi-cloud-slash me-2"></i>Locally Saved Offline Complaints (Not Yet on Server)
                </h5>
                <button type="button" class="btn btn-sm btn-dark" onclick="window.JalSathiOffline.syncOfflineQueue()">
                    <i class="bi bi-arrow-repeat me-1"></i> Sync All Now
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0" id="offlineQueueTable">
                    <thead>
                        <tr>
                            <th>Local Ref</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Saved At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <!-- Filter -->
        <form method="GET" class="card card-modern p-3 mb-4">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Filter by Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <?php foreach (COMPLAINT_STATUSES as $st): ?>
                            <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary-blue">Filter</button>
                </div>
            </div>
        </form>

        <!-- Server Complaints -->
        <div class="card card-modern p-3 p-md-4">
            <?php if (empty($complaints)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    No submitted complaints found.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-modern">
                        <thead>
                            <tr>
                                <th>Tracking ID</th>
                                <th>Title & Location</th>
                                <th>Category</th>
                                <th>Priority</th>
                                <th>Submitted</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($complaints as $c): ?>
                            <tr>
                                <td><code><?= e($c['complaint_code']) ?></code></td>
                                <td>
                                    <div class="fw-semibold"><?= e($c['title']) ?></div>
                                    <div class="small text-muted"><?= e($c['village_name']) ?> • <?= e($c['location_details']) ?></div>
                                </td>
                                <td class="small"><?= e($c['category']) ?></td>
                                <td><span class="badge <?= e(priority_badge_class($c['priority'])) ?>"><?= e($c['priority']) ?></span></td>
                                <td class="small"><?= e(date('d M Y', strtotime($c['submission_date']))) ?></td>
                                <td><span class="badge <?= e(status_badge_class($c['status'])) ?>"><?= e($c['status']) ?></span></td>
                                <td class="text-end">
                                    <a href="<?= e(url('villager/track_complaint.php?code=' . urlencode($c['complaint_code']))) ?>" class="btn btn-sm btn-outline-primary-blue">View Timeline</a>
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
window.renderOfflineQueueTable = function () {
    if (!window.JalSathiOffline) return;
    const queue = window.JalSathiOffline.getQueue();
    const card = document.getElementById('offlineQueueCard');
    const tbody = document.querySelector('#offlineQueueTable tbody');
    if (!card || !tbody) return;

    if (queue.length === 0) {
        card.classList.add('d-none');
        return;
    }

    card.classList.remove('d-none');
    tbody.innerHTML = '';
    queue.forEach((item, idx) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><code>${item.local_id || 'LOCAL'}</code></td>
            <td></td>
            <td></td>
            <td class="small text-muted">${item.saved_at ? new Date(item.saved_at).toLocaleString() : ''}</td>
            <td><button type="button" class="btn btn-sm btn-outline-danger">Remove</button></td>
        `;
        tr.children[1].textContent = item.title;
        tr.children[2].textContent = item.category;
        tr.querySelector('button').addEventListener('click', () => {
            const updated = window.JalSathiOffline.getQueue().filter((_, i) => i !== idx);
            window.JalSathiOffline.saveQueue(updated);
            window.renderOfflineQueueTable();
        });
        tbody.appendChild(tr);
    });
};
document.addEventListener('DOMContentLoaded', window.renderOfflineQueueTable);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
