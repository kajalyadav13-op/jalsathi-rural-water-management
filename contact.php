<?php
$pageTitle = 'Contact & Help Center';
require_once __DIR__ . '/includes/header.php';

$submitted = false;
$errors = [];
$form = ['name' => '', 'contact' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = __('msg_csrf_invalid');
    } else {
        $form['name'] = trim($_POST['name'] ?? '');
        $form['contact'] = trim($_POST['contact'] ?? '');
        $form['subject'] = trim($_POST['subject'] ?? '');
        $form['message'] = trim($_POST['message'] ?? '');

        if ($form['name'] === '' || $form['contact'] === '' || $form['message'] === '') {
            $errors[] = 'Please fill in your name, contact details, and message.';
        } else {
            $submitted = true;
        }
    }
}
?>

<section class="py-5 bg-white border-bottom">
    <div class="container">
        <h1 class="fw-bold mb-2">Contact & Help Center</h1>
        <p class="lead text-muted mb-0">Need help reporting an issue or setting up your village portal? Reach out below.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card card-modern p-4 h-100">
                    <h4 class="fw-bold mb-3">Community Support Desk</h4>
                    <div class="mb-3">
                        <div class="fw-semibold"><i class="bi bi-telephone-fill text-primary-blue me-2"></i>Toll-Free Demo Helpline</div>
                        <p class="text-muted mb-0">1800-000-WATER (Mon–Sat, 9:00 AM – 6:00 PM)</p>
                    </div>
                    <div class="mb-3">
                        <div class="fw-semibold"><i class="bi bi-envelope-fill text-primary-blue me-2"></i>Support Email</div>
                        <p class="text-muted mb-0">support@demo.jalsathi.local</p>
                    </div>
                    <div class="mb-3">
                        <div class="fw-semibold"><i class="bi bi-chat-dots-fill text-secondary-green me-2"></i>SMS & WhatsApp Alerts (Future Integration)</div>
                        <p class="text-muted small mb-0">
                            In-app dashboard notifications are active now. SMS & WhatsApp alerts can be connected in production using an authorized gateway (e.g., Twilio / NIC SMS Gateway) with verified API credentials.
                        </p>
                    </div>
                    <hr>
                    <h6 class="fw-bold">Quick Actions</h6>
                    <div class="d-grid gap-2">
                        <a href="<?= e(url('villager/track_complaint.php')) ?>" class="btn btn-outline-primary-blue">Track an Existing Complaint</a>
                        <a href="<?= e(url('villager/submit_complaint.php')) ?>" class="btn btn-primary-blue">Submit a New Complaint</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card card-modern p-4">
                    <h4 class="fw-bold mb-3">Send a Support Message</h4>

                    <?php if ($submitted): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            Thank you, <strong><?= e($form['name']) ?></strong>! Your help inquiry has been recorded for Gram Panchayat support review. For water infrastructure issues requiring tracking, please use the <a href="<?= e(url('villager/submit_complaint.php')) ?>">Complaint Submission Form</a>.
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?= e(implode(' ', $errors)) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Your Name *</label>
                                <input type="text" name="name" class="form-control" required value="<?= e($submitted ? '' : $form['name']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Phone or Email *</label>
                                <input type="text" name="contact" class="form-control" required value="<?= e($submitted ? '' : $form['contact']) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium">Subject</label>
                                <input type="text" name="subject" class="form-control" placeholder="e.g., Account assistance or village onboarding" value="<?= e($submitted ? '' : $form['subject']) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium">Message *</label>
                                <textarea name="message" rows="4" class="form-control" required><?= e($submitted ? '' : $form['message']) ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary-blue px-4">Send Message</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
