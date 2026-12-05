<?php
require_once __DIR__ . '/../includes/init.php';
require_role(['villager']);

$pageTitle = 'Villager Dashboard';
$useChartJs = true;
require_once __DIR__ . '/../includes/header.php';

$user = current_user();
$pdo = Database::getConnection();

$summary = ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'resolved' => 0, 'rejected' => 0];
$recentComplaints = [];
$notifications = [];

if ($pdo) {
    $stmt = $pdo->prepare(
        'SELECT status, COUNT(*) AS cnt FROM complaints WHERE user_id = ? GROUP BY status'
    );
    $stmt->execute([$user['id']]);
    foreach ($stmt->fetchAll() as $row) {
        $summary['total'] += (int) $row['cnt'];
        if (in_array($row['status'], ['PENDING', 'UNDER REVIEW'], true)) {
            $summary['pending'] += (int) $row['cnt'];
        } elseif (in_array($row['status'], ['ASSIGNED', 'IN PROGRESS'], true)) {
            $summary['in_progress'] += (int) $row['cnt'];
        } elseif ($row['status'] === 'RESOLVED') {
            $summary['resolved'] += (int) $row['cnt'];
        } elseif ($row['status'] === 'REJECTED') {
            $summary['rejected'] += (int) $row['cnt'];
        }
    }

    $rec = $pdo->prepare(
        'SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC LIMIT 6'
    );
    $rec->execute([$user['id']]);
    $recentComplaints = $rec->fetchAll();

    $notifications = get_unread_notifications($pdo, (int) $user['id'], 8);
}
?>

<section class="py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="fw-bold mb-1">Welcome, <?= e($user['full_name']) ?></h1>
                <p class="text-muted mb-0">Villager Dashboard • Submit issues, track repairs, and view community alerts.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="<?= e(url('villager/submit_complaint.php')) ?>" class="btn btn-primary-blue">
                    <i class="bi bi-plus-circle me-1"></i> <?= e(__('btn_submit_complaint')) ?>
                </a>
                <a href="<?= e(url('water_sources.php')) ?>" class="btn btn-outline-primary-blue">
                    <i class="bi bi-geo-alt me-1"></i> Nearby Water Sources
                </a>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="stat-card p-3 h-100">
                    <div class="small text-muted fw-medium">Total Complaints</div>
                    <div class="display-6 fw-bold text-primary-blue"><?= $summary['total'] ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card stat-amber p-3 h-100">
                    <div class="small text-muted fw-medium">Pending / Under Review</div>
                    <div class="display-6 fw-bold text-warning-emphasis"><?= $summary['pending'] ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card stat-sky p-3 h-100">
                    <div class="small text-muted fw-medium">Assigned / In Progress</div>
                    <div class="display-6 fw-bold text-info-emphasis"><?= $summary['in_progress'] ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card stat-green p-3 h-100">
                    <div class="small text-muted fw-medium">Resolved</div>
                    <div class="display-6 fw-bold text-secondary-green"><?= $summary['resolved'] ?></div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Recent Complaints -->
            <div class="col-lg-8">
                <div class="card card-modern p-3 p-md-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Recent Complaint History</h5>
                        <a href="<?= e(url('villager/my_complaints.php')) ?>" class="btn btn-sm btn-outline-primary-blue">View All</a>
                    </div>
                    <?php if (empty($recentComplaints)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-clipboard2 fs-1 d-block mb-2"></i>
                            You haven't submitted any complaints yet.
                            <div class="mt-3">
                                <a href="<?= e(url('villager/submit_complaint.php')) ?>" class="btn btn-primary-blue btn-sm">Report First Issue</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle table-modern">
                                <thead>
                                    <tr>
                                        <th>Complaint ID</th>
                                        <th>Title & Category</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentComplaints as $c): ?>
                                    <tr>
                                        <td><code><?= e($c['complaint_code']) ?></code></td>
                                        <td>
                                            <div class="fw-semibold"><?= e($c['title']) ?></div>
                                            <div class="small text-muted"><?= e($c['category']) ?></div>
                                        </td>
                                        <td class="small"><?= e(date('d M Y', strtotime($c['submission_date']))) ?></td>
                                        <td><span class="badge <?= e(status_badge_class($c['status'])) ?>"><?= e($c['status']) ?></span></td>
                                        <td class="text-end">
                                            <a href="<?= e(url('villager/track_complaint.php?code=' . urlencode($c['complaint_code']))) ?>" class="btn btn-sm btn-light border">Track</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Notifications & Chart -->
            <div class="col-lg-4 d-flex flex-column gap-4">
                <div class="card card-modern p-3 p-md-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-bell-fill text-primary-blue me-2"></i>Notifications</h5>
                    <?php if (empty($notifications)): ?>
                        <p class="text-muted small mb-0">No notifications yet.</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($notifications as $n): ?>
                            <div class="list-group-item px-0 <?= (int)$n['is_read'] === 0 ? 'fw-semibold' : 'text-muted' ?>">
                                <div class="small"><?= e($n['title']) ?></div>
                                <div class="xsmall text-muted"><?= e($n['message']) ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card card-modern p-3 p-md-4">
                    <h6 class="fw-bold mb-3">My Complaints Breakdown</h6>
                    <canvas id="villagerStatusChart" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('villagerStatusChart');
    if (!ctx || typeof Chart === 'undefined') return;
    const dataVals = [<?= $summary['pending'] ?>, <?= $summary['in_progress'] ?>, <?= $summary['resolved'] ?>, <?= $summary['rejected'] ?>];
    const hasData = dataVals.some(v => v > 0);
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Pending/Review', 'Assigned/Progress', 'Resolved', 'Rejected'],
            datasets: [{
                data: hasData ? dataVals : [1, 0, 0, 0],
                backgroundColor: hasData ? ['#F59E0B', '#0288D1', '#2E7D32', '#D32F2F'] : ['#E2E8F0']
            }]
        },
        options: { plugins: { legend: { position: 'bottom' } } }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
