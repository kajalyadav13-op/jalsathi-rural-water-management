<?php
/**
 * Reusable Domain & Security Helpers for JalSathi
 */

/**
 * Validate and store an uploaded image or PDF safely using MIME inspection.
 * Returns relative path from project root (e.g. 'uploads/complaints/file.jpg') or null.
 * Throws RuntimeException with user-friendly message on invalid file.
 */
function handle_secure_upload(array $file, string $subDir = 'complaints', bool $allowPdf = false): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed (error code ' . (int) $file['error'] . ').');
    }

    if ($file['size'] > MAX_UPLOAD_SIZE_BYTES) {
        throw new RuntimeException('Uploaded file exceeds the 5 MB limit.');
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid file upload request.');
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if ($allowPdf) {
        $allowedMimes['application/pdf'] = 'pdf';
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) {
        throw new RuntimeException($allowPdf
            ? 'Only JPG, PNG, WEBP images or PDF documents are allowed.'
            : 'Only JPG, PNG, or WEBP images are allowed.');
    }

    $safeDir = preg_replace('/[^a-z0-9_-]/i', '', $subDir);
    $targetFolder = UPLOAD_PATH . DIRECTORY_SEPARATOR . $safeDir;
    if (!is_dir($targetFolder) && !mkdir($targetFolder, 0755, true)) {
        throw new RuntimeException('Unable to create upload directory.');
    }

    $filename = $safeDir . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $allowedMimes[$mime];
    $destination = $targetFolder . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Failed to save uploaded file.');
    }

    return 'uploads/' . $safeDir . '/' . $filename;
}

/**
 * Generate a unique Complaint ID: JS-YYYY-XXXXXX
 */
function generate_complaint_code(PDO $pdo): string
{
    $year = date('Y');
    for ($i = 0; $i < 10; $i++) {
        $num = random_int(100000, 999999);
        $code = "JS-{$year}-{$num}";
        $stmt = $pdo->prepare('SELECT id FROM complaints WHERE complaint_code = ?');
        $stmt->execute([$code]);
        if (!$stmt->fetch()) {
            return $code;
        }
    }
    return 'JS-' . $year . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Generate a unique Water Quality Test ID: WQ-YYYY-XXXXXX
 */
function generate_test_code(PDO $pdo): string
{
    $year = date('Y');
    for ($i = 0; $i < 10; $i++) {
        $num = random_int(100000, 999999);
        $code = "WQ-{$year}-{$num}";
        $stmt = $pdo->prepare('SELECT id FROM water_quality_tests WHERE test_code = ?');
        $stmt->execute([$code]);
        if (!$stmt->fetch()) {
            return $code;
        }
    }
    return 'WQ-' . $year . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Generate a unique Water Source Code: WS-YYYY-XXXX
 */
function generate_source_code(PDO $pdo): string
{
    $year = date('Y');
    for ($i = 0; $i < 10; $i++) {
        $num = random_int(1000, 9999);
        $code = "WS-{$year}-{$num}";
        $stmt = $pdo->prepare('SELECT id FROM water_sources WHERE source_code = ?');
        $stmt->execute([$code]);
        if (!$stmt->fetch()) {
            return $code;
        }
    }
    return 'WS-' . $year . '-' . strtoupper(bin2hex(random_bytes(2)));
}

/**
 * Create an in-app notification
 */
function create_notification(
    PDO $pdo,
    int $userId,
    string $title,
    string $message,
    string $type = 'system',
    ?int $complaintId = null,
    ?int $testId = null
): void {
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, title, message, type, related_complaint_id, related_test_id)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $title, $message, $type, $complaintId, $testId]);
    } catch (Throwable $e) {
        error_log('[JalSathi Notification Error] ' . $e->getMessage());
    }
}

/**
 * Notify all active administrators
 */
function notify_admins(
    PDO $pdo,
    string $title,
    string $message,
    string $type = 'system',
    ?int $complaintId = null,
    ?int $testId = null
): void {
    try {
        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1")->fetchAll();
        foreach ($admins as $admin) {
            create_notification($pdo, (int) $admin['id'], $title, $message, $type, $complaintId, $testId);
        }
    } catch (Throwable $e) {
        error_log('[JalSathi Admin Notify Error] ' . $e->getMessage());
    }
}

/**
 * Bootstrap badge class for complaint status
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'PENDING'      => 'bg-secondary',
        'UNDER REVIEW' => 'bg-info text-dark',
        'ASSIGNED'     => 'bg-primary',
        'IN PROGRESS'  => 'bg-warning text-dark',
        'RESOLVED'     => 'bg-success',
        'REJECTED'     => 'bg-danger',
        default        => 'bg-secondary',
    };
}

/**
 * Bootstrap badge class for priority
 */
function priority_badge_class(string $priority): string
{
    return match ($priority) {
        'Critical' => 'bg-danger',
        'High'     => 'bg-warning text-dark',
        'Medium'   => 'bg-info text-dark',
        'Low'      => 'bg-light text-dark border',
        default    => 'bg-secondary',
    };
}

/**
 * Bootstrap badge class for water source operational status
 */
function source_status_badge_class(string $status): string
{
    return match ($status) {
        'Working'           => 'bg-success',
        'Not Working'       => 'bg-danger',
        'Under Maintenance' => 'bg-warning text-dark',
        default             => 'bg-secondary',
    };
}

/**
 * Unread notifications count for current user
 */
function get_unread_notifications(PDO $pdo, int $userId, int $limit = 6): array
{
    try {
        $stmt = $pdo->prepare(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY is_read ASC, created_at DESC LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function get_unread_notification_count(PDO $pdo, int $userId): int
{
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}
