<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/init.php';

$pdo = Database::getConnection();
if (!$pdo) {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => 'Database unavailable']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $code = strtoupper(trim($_GET['code'] ?? ''));
    if ($code !== '') {
        $stmt = $pdo->prepare(
            'SELECT complaint_code, title, category, village_name, district, state, location_details,
                    submission_date, priority, status, resolution_remarks, rejection_reason, is_demo, created_at
             FROM complaints WHERE complaint_code = ? LIMIT 1'
        );
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Complaint not found']);
            exit;
        }
        echo json_encode(['success' => true, 'data' => $row]);
        exit;
    }

    if (!is_logged_in()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Authentication required']);
        exit;
    }

    $user = current_user();
    if ($user['role'] === 'admin') {
        $rows = $pdo->query('SELECT * FROM complaints ORDER BY created_at DESC LIMIT 100')->fetchAll();
    } else {
        $stmt = $pdo->prepare('SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC LIMIT 100');
        $stmt->execute([$user['id']]);
        $rows = $stmt->fetchAll();
    }
    echo json_encode(['success' => true, 'data' => $rows]);
    exit;
}

if ($method === 'POST') {
    if (!is_logged_in() || current_role() !== 'villager') {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Only logged-in villagers can submit complaints.']);
        exit;
    }

    $csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf($csrfHeader)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid CSRF token.']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid JSON payload.']);
        exit;
    }

    $title = trim($input['title'] ?? '');
    $category = trim($input['category'] ?? '');
    $description = trim($input['description'] ?? '');
    $villageId = (int) ($input['village_id'] ?? 0);
    $locationDetails = trim($input['location_details'] ?? '');
    $contactDetails = trim($input['contact_details'] ?? '');
    $submissionDate = trim($input['submission_date'] ?? date('Y-m-d'));
    $priority = in_array($input['priority'] ?? '', COMPLAINT_PRIORITIES, true) ? $input['priority'] : 'Medium';
    $waterSourceId = !empty($input['water_source_id']) ? (int) $input['water_source_id'] : null;
    $lat = isset($input['latitude']) && $input['latitude'] !== null ? (float) $input['latitude'] : null;
    $lng = isset($input['longitude']) && $input['longitude'] !== null ? (float) $input['longitude'] : null;

    if ($title === '' || $description === '' || $villageId <= 0 || $locationDetails === '' || $contactDetails === '' || !in_array($category, COMPLAINT_CATEGORIES, true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Missing or invalid required complaint fields.']);
        exit;
    }

    $vStmt = $pdo->prepare('SELECT name, district, state FROM villages WHERE id = ? LIMIT 1');
    $vStmt->execute([$villageId]);
    $vRow = $vStmt->fetch();
    if (!$vRow) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Invalid village ID.']);
        exit;
    }

    $user = current_user();
    $code = generate_complaint_code($pdo);

    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare(
            'INSERT INTO complaints
             (complaint_code, user_id, village_id, water_source_id, title, category, description,
              village_name, district, state, location_details, latitude, longitude, contact_details,
              submission_date, priority, status, is_demo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "PENDING", 0)'
        );
        $ins->execute([
            $code,
            $user['id'],
            $villageId,
            $waterSourceId,
            $title,
            $category,
            $description,
            $vRow['name'],
            trim($input['district'] ?? '') ?: $vRow['district'],
            trim($input['state'] ?? '') ?: $vRow['state'],
            $locationDetails,
            $lat,
            $lng,
            $contactDetails,
            $submissionDate,
            $priority,
        ]);
        $complaintId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            'INSERT INTO complaint_updates (complaint_id, updated_by, old_status, new_status, remarks)
             VALUES (?, ?, NULL, "PENDING", "Complaint synced from offline draft.")'
        )->execute([$complaintId, $user['id']]);

        create_notification($pdo, (int)$user['id'], "Synced Complaint: {$code}", "Your offline complaint '{$title}' is now registered.", 'complaint_submitted', $complaintId);
        notify_admins($pdo, "New Complaint: {$code}", "Synced complaint in {$vRow['name']}.", 'complaint_submitted', $complaintId);

        $pdo->commit();
        http_response_code(201);
        echo json_encode(['success' => true, 'complaint_code' => $code, 'id' => $complaintId]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to save complaint.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
