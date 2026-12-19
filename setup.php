<?php
require_once __DIR__ . '/includes/init.php';

if (APP_ENV !== 'local' && current_role() !== 'admin') {
    http_response_code(403);
    exit('Setup diagnostic page is disabled in production mode.');
}

$pageTitle = 'System Setup Check';
require_once __DIR__ . '/includes/header.php';

$phpOk = version_compare(PHP_VERSION, '8.0.0', '>=');
$pdoMysqlOk = extension_loaded('pdo_mysql');
$fileinfoOk = extension_loaded('fileinfo');
$uploadsWritable = is_dir(UPLOAD_PATH) ? is_writable(UPLOAD_PATH) : @mkdir(UPLOAD_PATH, 0755, true);

$pdo = Database::getConnection();
$dbOk = $pdo !== null;
$supabaseConfigured = SupabaseClient::isConfigured();
$supabaseHealth = $supabaseConfigured ? SupabaseClient::authHealth() : ['ok' => false, 'status' => 0];
$supabaseOk = $supabaseConfigured && ($supabaseHealth['ok'] ?? false);
$tablesStatus = [];
if ($pdo) {
    ensure_demo_hashes_initialized($pdo);
    foreach (['villages', 'users', 'water_sources', 'complaints', 'water_quality_tests', 'complaint_updates', 'assignments', 'notifications'] as $tbl) {
        try {
            $cnt = (int) $pdo->query("SELECT COUNT(*) FROM `{$tbl}`")->fetchColumn();
            $tablesStatus[$tbl] = ['ok' => true, 'count' => $cnt];
        } catch (Throwable $e) {
            $tablesStatus[$tbl] = ['ok' => false, 'count' => 0];
        }
    }
}
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card card-modern p-4 p-md-5">
                    <h2 class="fw-bold text-primary-blue mb-2">JalSathi Environment & Database Check</h2>
                    <p class="text-muted mb-4">Use this checklist after starting Apache & MySQL in XAMPP to verify your local setup.</p>

                    <ul class="list-group mb-4">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>PHP Version (Required: 8.0+) — Detected: <strong><?= e(PHP_VERSION) ?></strong></span>
                            <span class="badge <?= $phpOk ? 'bg-success' : 'bg-danger' ?>"><?= $phpOk ? 'PASS' : 'FAIL' ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>PDO MySQL Extension (<code>pdo_mysql</code>)</span>
                            <span class="badge <?= $pdoMysqlOk ? 'bg-success' : 'bg-danger' ?>"><?= $pdoMysqlOk ? 'PASS' : 'FAIL' ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>Fileinfo Extension (<code>fileinfo</code> for safe uploads)</span>
                            <span class="badge <?= $fileinfoOk ? 'bg-success' : 'bg-danger' ?>"><?= $fileinfoOk ? 'PASS' : 'FAIL' ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>Uploads Directory Writable (<code>uploads/</code>)</span>
                            <span class="badge <?= $uploadsWritable ? 'bg-success' : 'bg-danger' ?>"><?= $uploadsWritable ? 'PASS' : 'FAIL' ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>MySQL Database Connection (<code>jalsathi_db</code>)</span>
                            <span class="badge <?= $dbOk ? 'bg-success' : 'bg-danger' ?>"><?= $dbOk ? 'CONNECTED' : 'NOT CONNECTED' ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>Supabase Auth &amp; REST Connection (<code>.env.local</code>)</span>
                            <?php if (!$supabaseConfigured): ?>
                                <span class="badge bg-secondary">NOT CONFIGURED</span>
                            <?php else: ?>
                                <span class="badge <?= $supabaseOk ? 'bg-success' : 'bg-danger' ?>"><?= $supabaseOk ? 'CONNECTED' : 'UNREACHABLE' ?></span>
                            <?php endif; ?>
                        </li>
                    </ul>

                    <?php if (!$dbOk): ?>
                        <div class="alert alert-warning">
                            <strong>Next Step:</strong> Ensure MySQL is running and <code>database/jalsathi_db.sql</code> (or <code>database/production_schema.sql</code>) is imported, then refresh this page.
                        </div>
                    <?php else: ?>
                        <h6 class="fw-bold mb-2">Database Tables Verification</h6>
                        <div class="row g-2 mb-4">
                            <?php foreach ($tablesStatus as $tbl => $st): ?>
                            <div class="col-6 col-md-3">
                                <div class="border rounded p-2 text-center bg-light">
                                    <div class="small fw-semibold"><?= e($tbl) ?></div>
                                    <?php if ($st['ok']): ?>
                                        <span class="badge bg-success"><?= $st['count'] ?> rows</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Missing</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="<?= e(url('index.php')) ?>" class="btn btn-primary-blue">Go to Home Page</a>
                            <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-secondary-green">Go to Login</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
