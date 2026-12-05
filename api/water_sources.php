<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/init.php';

$pdo = Database::getConnection();
if (!$pdo) {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => 'Database unavailable']);
    exit;
}

$villageId = (int) ($_GET['village_id'] ?? 0);
$sql = 'SELECT ws.*, v.name AS village_name
        FROM water_sources ws
        JOIN villages v ON ws.village_id = v.id
        WHERE 1=1';
$params = [];
if ($villageId > 0) {
    $sql .= ' AND ws.village_id = ?';
    $params[] = $villageId;
}
$sql .= ' ORDER BY ws.name ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
