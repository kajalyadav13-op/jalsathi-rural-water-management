<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/init.php';

$pdo = Database::getConnection();
if (!$pdo) {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => 'Database unavailable']);
    exit;
}

$sourceId = (int) ($_GET['source_id'] ?? 0);
$sql = 'SELECT wq.test_code, wq.water_source_id, ws.source_code, ws.name AS source_name,
               wq.test_date, wq.testing_location, wq.ph_value, wq.turbidity_ntu, wq.tds_ppm,
               wq.residual_chlorine_mgl, wq.testing_method, wq.review_status, wq.is_demo
        FROM water_quality_tests wq
        JOIN water_sources ws ON wq.water_source_id = ws.id
        WHERE 1=1';
$params = [];
if ($sourceId > 0) {
    $sql .= ' AND wq.water_source_id = ?';
    $params[] = $sourceId;
}
$sql .= ' ORDER BY wq.test_date DESC LIMIT 50';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

echo json_encode([
    'success' => true,
    'disclaimer' => __('wq_disclaimer_text'),
    'data' => $stmt->fetchAll(),
]);
