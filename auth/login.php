<?php
require_once __DIR__ . '/../includes/init.php';

if (is_logged_in()) {
    redirect(dashboard_path_for_role((string) current_role()));
}

$errors = [];
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = __('msg_csrf_invalid');
    } else {
        $emailInput = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($emailInput === '' || $password === '') {
            $errors[] = 'Please enter both email and password.';
        } else {
            $pdo = Database::getConnection();
            if (!$pdo) {
                $errors[] = __('msg_db_unavailable');
            } else {
                ensure_demo_hashes_initialized($pdo);

                $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([$emailInput]);
                $user = $stmt->fetch();

                if (!$user || !password_verify($password, $user['password_hash'])) {
                    $errors[] = 'Invalid email or password.';
                } elseif (APP_ENV !== 'local' && (int) ($user['is_demo'] ?? 0) === 1) {
                    $errors[] = 'Invalid email or password.';
                } elseif ((int) $user['is_active'] !== 1) {
                    $errors[] = 'This account is inactive. Please contact your Village Administrator.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id' => (int) $user['id'],
                        'full_name' => $user['full_name'],
                        'email' => $user['email'],
                        'phone' => $user['phone'],
                        'role' => $user['role'],
                        'village_id' => $user['village_id'] ? (int) $user['village_id'] : null,
                        'address' => $user['address'],
                        'preferred_language' => $user['preferred_language'],
                    ];
                    $_SESSION['lang'] = in_array($user['preferred_language'], SUPPORTED_LANGUAGES, true)
                        ? $user['preferred_language']
                        : DEFAULT_LANGUAGE;

                    if (SupabaseClient::isConfigured() && (int) ($user['is_demo'] ?? 0) === 0) {
                        $sbLogin = SupabaseClient::signInWithPassword($emailInput, $password);
                        if (!$sbLogin['ok'] && SupabaseClient::hasSecretKey()) {
                            // Backfill user into Supabase Auth if previously blocked by rate limit or created before Supabase setup
                            $sbCreated = SupabaseClient::adminCreateUser($emailInput, $password, [
                                'full_name' => $user['full_name'],
                                'phone' => $user['phone'],
                                'preferred_language' => $user['preferred_language'],
                            ], true);
                            if ($sbCreated['ok']) {
                                $sbLogin = SupabaseClient::signInWithPassword($emailInput, $password);
                            }
                        }
                        if ($sbLogin['ok'] && !empty($sbLogin['data']['access_token'])) {
                            $_SESSION['supabase_access_token'] = $sbLogin['data']['access_token'];
                            $_SESSION['supabase_user_id'] = $sbLogin['data']['user']['id'] ?? null;
                        }
                    }

                    $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
                    set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
                    redirect(dashboard_path_for_role($user['role']));
                }
            }
        }
    }
}
$pageTitle = 'Login';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center g-4">
            <div class="col-md-7 col-lg-5">
                <div class="card card-modern p-4 p-md-5">
                    <div class="text-center mb-4">
                        <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="JalSathi" width="52" height="52" class="mb-2">
                        <h2 class="fw-bold text-primary-blue mb-1"><?= e(__('login_title')) ?></h2>
                        <p class="text-muted small mb-0"><?= e(__('login_subtitle')) ?></p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger small"><?= e(implode(' ', $errors)) ?></div>
                    <?php endif; ?>

                    <form method="POST" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label fw-medium"><?= e(__('email_label')) ?></label>
                            <input type="email" name="email" id="loginEmail" class="form-control" required value="<?= e($emailInput) ?>" placeholder="name@example.com">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium"><?= e(__('password_label')) ?></label>
                            <input type="password" name="password" id="loginPassword" class="form-control" required placeholder="••••••••">
                        </div>
                        <button type="submit" class="btn btn-primary-blue w-100 py-2 fw-semibold"><?= e(__('nav_login')) ?></button>
                    </form>

                    <div class="text-center mt-4 small">
                        New villager? <a href="<?= e(url('auth/register.php')) ?>" class="fw-semibold text-primary-blue">Create an account</a>
                    </div>
                </div>
            </div>

            <?php if (APP_ENV === 'local'): ?>
            <div class="col-md-7 col-lg-5">
                <div class="card card-modern p-4 h-100 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="fw-bold mb-0"><i class="bi bi-key-fill text-secondary-green me-2"></i>Demo Accounts</h5>
                        <span class="badge bg-warning-subtle text-warning-emphasis border">LOCAL DEV ONLY</span>
                    </div>
                    <p class="text-muted small">
                        For local XAMPP testing after importing <code>database/jalsathi_db.sql</code>. Default demo password: <code>JalSathi@123</code>
                    </p>
                    <div class="list-group small">
                        <button type="button" class="list-group-item list-group-item-action demo-fill-btn" data-email="villager1@demo.jalsathi.local">
                            <div class="d-flex justify-content-between">
                                <strong>Villager Account</strong>
                                <span class="badge bg-primary-blue">villager</span>
                            </div>
                            <span class="text-muted">villager1@demo.jalsathi.local</span>
                        </button>
                        <button type="button" class="list-group-item list-group-item-action demo-fill-btn" data-email="admin@demo.jalsathi.local">
                            <div class="d-flex justify-content-between">
                                <strong>Village Administrator</strong>
                                <span class="badge bg-dark">admin</span>
                            </div>
                            <span class="text-muted">admin@demo.jalsathi.local</span>
                        </button>
                        <button type="button" class="list-group-item list-group-item-action demo-fill-btn" data-email="tester@demo.jalsathi.local">
                            <div class="d-flex justify-content-between">
                                <strong>Water Quality Tester</strong>
                                <span class="badge bg-secondary-green">tester</span>
                            </div>
                            <span class="text-muted">tester@demo.jalsathi.local</span>
                        </button>
                    </div>
                    <div class="form-text mt-3">Click any demo role above to autofill the login form.</div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if (APP_ENV === 'local'): ?>
<script>
document.querySelectorAll('.demo-fill-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.getElementById('loginEmail').value = btn.dataset.email;
        document.getElementById('loginPassword').value = 'JalSathi@123';
    });
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
