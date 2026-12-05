<?php
require_once __DIR__ . '/includes/init.php';
require_login();

$pdo = Database::getConnection();
$user = current_user();
$villages = [];
$errors = [];

if ($pdo) {
    $villages = $pdo->query('SELECT id, name, district FROM villages ORDER BY name')->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf($_POST['csrf_token'] ?? '')) {
            $errors[] = __('msg_csrf_invalid');
        } else {
            $action = $_POST['action'] ?? 'update_profile';

            if ($action === 'update_profile') {
                $fullName = trim($_POST['full_name'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $villageId = (int) ($_POST['village_id'] ?? 0) ?: null;
                $address = trim($_POST['address'] ?? '');
                $lang = in_array($_POST['preferred_language'] ?? '', SUPPORTED_LANGUAGES, true)
                    ? $_POST['preferred_language']
                    : 'en';

                if ($fullName === '' || $phone === '') {
                    $errors[] = 'Full name and mobile number are required.';
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE users SET full_name = ?, phone = ?, village_id = ?, address = ?, preferred_language = ? WHERE id = ?'
                    );
                    $stmt->execute([$fullName, $phone, $villageId, $address, $lang, $user['id']]);

                    $_SESSION['user']['full_name'] = $fullName;
                    $_SESSION['user']['phone'] = $phone;
                    $_SESSION['user']['village_id'] = $villageId;
                    $_SESSION['user']['address'] = $address;
                    $_SESSION['user']['preferred_language'] = $lang;
                    $_SESSION['lang'] = $lang;

                    set_flash('success', 'Profile updated successfully.');
                    redirect('profile.php');
                }
            } elseif ($action === 'change_password') {
                $currentPass = $_POST['current_password'] ?? '';
                $newPass = $_POST['new_password'] ?? '';
                $confirmPass = $_POST['confirm_password'] ?? '';

                $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
                $stmt->execute([$user['id']]);
                $row = $stmt->fetch();

                if (!$row || !password_verify($currentPass, $row['password_hash'])) {
                    $errors[] = 'Current password is incorrect.';
                } elseif (strlen($newPass) < 8) {
                    $errors[] = 'New password must be at least 8 characters long.';
                } elseif ($newPass !== $confirmPass) {
                    $errors[] = 'New passwords do not match.';
                } else {
                    $newHash = password_hash($newPass, PASSWORD_BCRYPT);
                    $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                    $upd->execute([$newHash, $user['id']]);
                    set_flash('success', 'Password changed successfully.');
                    redirect('profile.php');
                }
            }
        }
    }

    // Refresh user from DB
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $dbUser = $stmt->fetch();
    if ($dbUser) {
        $user = $dbUser;
    }
}
$pageTitle = 'User Profile';
require_once __DIR__ . '/includes/header.php';
?>

<section class="py-4">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="fw-bold mb-1">My Profile</h1>
                <p class="text-muted mb-0">Manage your contact information, village, language preference, and password.</p>
            </div>
            <a href="<?= e(url(dashboard_path_for_role($user['role']))) ?>" class="btn btn-outline-primary-blue">Back to Dashboard</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card card-modern p-4">
                    <h5 class="fw-bold mb-3">Account Details</h5>
                    <form method="POST" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_profile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" required value="<?= e($user['full_name']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Email (Read-Only)</label>
                                <input type="email" class="form-control bg-light" value="<?= e($user['email']) ?>" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Mobile Number *</label>
                                <input type="text" name="phone" class="form-control" required value="<?= e($user['phone']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Role</label>
                                <input type="text" class="form-control bg-light text-uppercase" value="<?= e($user['role']) ?>" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Village</label>
                                <select name="village_id" class="form-select">
                                    <option value="">-- Select Village --</option>
                                    <?php foreach ($villages as $v): ?>
                                        <option value="<?= (int)$v['id'] ?>" <?= (int)($user['village_id'] ?? 0) === (int)$v['id'] ? 'selected' : '' ?>>
                                            <?= e($v['name']) ?> (<?= e($v['district']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Preferred Language</label>
                                <select name="preferred_language" class="form-select">
                                    <option value="en" <?= ($user['preferred_language'] ?? 'en') === 'en' ? 'selected' : '' ?>>English</option>
                                    <option value="hi" <?= ($user['preferred_language'] ?? 'en') === 'hi' ? 'selected' : '' ?>>हिन्दी (Hindi)</option>
                                    <option value="mr" <?= ($user['preferred_language'] ?? 'en') === 'mr' ? 'selected' : '' ?>>मराठी (Marathi)</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium">Address / Ward</label>
                                <input type="text" name="address" class="form-control" value="<?= e($user['address'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary-blue px-4">Save Changes</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-modern p-4">
                    <h5 class="fw-bold mb-3">Change Password</h5>
                    <form method="POST" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label class="form-label fw-medium">Current Password *</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">New Password (min 8 chars) *</label>
                            <input type="password" name="new_password" class="form-control" minlength="8" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Confirm New Password *</label>
                            <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                        </div>
                        <button type="submit" class="btn btn-secondary-green w-100">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
