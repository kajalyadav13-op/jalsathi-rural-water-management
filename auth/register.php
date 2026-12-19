<?php
require_once __DIR__ . '/../includes/init.php';

if (is_logged_in()) {
    redirect(dashboard_path_for_role((string) current_role()));
}

$pdo = Database::getConnection();
$villages = $pdo ? $pdo->query('SELECT id, name, district FROM villages ORDER BY name')->fetchAll() : [];

$errors = [];
$form = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'village_id' => '',
    'address' => '',
    'preferred_language' => $_SESSION['lang'] ?? 'en',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = __('msg_csrf_invalid');
    } else {
        $form['full_name'] = trim($_POST['full_name'] ?? '');
        $form['email'] = trim($_POST['email'] ?? '');
        $form['phone'] = trim($_POST['phone'] ?? '');
        $form['village_id'] = (int) ($_POST['village_id'] ?? 0);
        $form['address'] = trim($_POST['address'] ?? '');
        $form['preferred_language'] = in_array($_POST['preferred_language'] ?? '', SUPPORTED_LANGUAGES, true)
            ? $_POST['preferred_language']
            : 'en';
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($form['full_name'] === '' || $form['email'] === '' || $form['phone'] === '') {
            $errors[] = 'Please fill in your full name, email, and mobile number.';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (!preg_match('/^[0-9+\-\s]{8,18}$/', $form['phone'])) {
            $errors[] = 'Please enter a valid mobile number (8-15 digits).';
        }
        if ($form['village_id'] <= 0) {
            $errors[] = 'Please select your village.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            if (!$pdo) {
                $errors[] = __('msg_db_unavailable');
            } else {
                $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                $check->execute([$form['email']]);
                if ($check->fetch()) {
                    $errors[] = 'An account with this email address already exists.';
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $ins = $pdo->prepare(
                        'INSERT INTO users (full_name, email, phone, password_hash, role, village_id, address, preferred_language, is_active, is_demo)
                         VALUES (?, ?, ?, ?, "villager", ?, ?, ?, 1, 0)'
                    );
                    $ins->execute([
                        $form['full_name'],
                        $form['email'],
                        $form['phone'],
                        $hash,
                        $form['village_id'],
                        $form['address'],
                        $form['preferred_language'],
                    ]);

                    // Sync registration to Supabase Auth if configured in .env.local
                    $sbWarning = null;
                    if (SupabaseClient::isConfigured()) {
                        $meta = [
                            'full_name' => $form['full_name'],
                            'phone' => $form['phone'],
                            'preferred_language' => $form['preferred_language'],
                        ];
                        $sbRes = SupabaseClient::hasSecretKey()
                            ? SupabaseClient::adminCreateUser($form['email'], $password, $meta, true)
                            : SupabaseClient::signUp($form['email'], $password, $meta);

                        if (!$sbRes['ok']) {
                            $errMsg = (string) ($sbRes['error'] ?? 'Unknown error');
                            error_log('[JalSathi Supabase SignUp] ' . $errMsg);
                            if (stripos($errMsg, 'already') === false) {
                                $sbWarning = 'Local account created, but Supabase Auth sync failed (' . $errMsg . '). Check Supabase email rate limit / Confirm email setting or add SUPABASE_SECRET_KEY in .env.local.';
                            }
                        }
                    }

                    if ($sbWarning !== null) {
                        set_flash('warning', $sbWarning);
                    } else {
                        set_flash('success', 'Registration successful! Please log in with your credentials.');
                    }
                    redirect('auth/login.php');
                }
            }
        }
    }
}
$pageTitle = 'Register';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card card-modern p-4 p-md-5">
                    <div class="text-center mb-4">
                        <h2 class="fw-bold text-primary-blue mb-1"><?= e(__('register_title')) ?></h2>
                        <p class="text-muted small mb-0"><?= e(__('register_subtitle')) ?></p>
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

                    <form method="POST" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-medium"><?= e(__('full_name_label')) ?> *</label>
                                <input type="text" name="full_name" class="form-control" required value="<?= e($form['full_name']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium"><?= e(__('email_label')) ?> *</label>
                                <input type="email" name="email" class="form-control" required value="<?= e($form['email']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium"><?= e(__('phone_label')) ?> *</label>
                                <input type="text" name="phone" class="form-control" required value="<?= e($form['phone']) ?>" placeholder="e.g., 9876543210">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium"><?= e(__('village_label')) ?> *</label>
                                <select name="village_id" class="form-select" required>
                                    <option value="">-- Select Village --</option>
                                    <?php foreach ($villages as $v): ?>
                                        <option value="<?= (int)$v['id'] ?>" <?= (int)$form['village_id'] === (int)$v['id'] ? 'selected' : '' ?>>
                                            <?= e($v['name']) ?> (<?= e($v['district']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium"><?= e(__('language_label')) ?></label>
                                <select name="preferred_language" class="form-select">
                                    <option value="en" <?= $form['preferred_language'] === 'en' ? 'selected' : '' ?>>English</option>
                                    <option value="hi" <?= $form['preferred_language'] === 'hi' ? 'selected' : '' ?>>हिन्दी (Hindi)</option>
                                    <option value="mr" <?= $form['preferred_language'] === 'mr' ? 'selected' : '' ?>>मराठी (Marathi)</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium">Ward / Address</label>
                                <input type="text" name="address" class="form-control" value="<?= e($form['address']) ?>" placeholder="Ward number or nearby landmark">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium"><?= e(__('password_label')) ?> *</label>
                                <input type="password" name="password" class="form-control" minlength="8" required>
                                <div class="form-text">Minimum 8 characters.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium"><?= e(__('confirm_password_label')) ?> *</label>
                                <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                            </div>
                            <div class="col-12 mt-3">
                                <button type="submit" class="btn btn-secondary-green w-100 py-2 fw-semibold"><?= e(__('nav_register')) ?></button>
                            </div>
                        </div>
                    </form>

                    <div class="text-center mt-4 small">
                        Already registered? <a href="<?= e(url('auth/login.php')) ?>" class="fw-semibold text-primary-blue">Login here</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
