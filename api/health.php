<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/init.php';

$pdo = Database::getConnection();
echo json_encode([
    'success' => true,
    'app' => APP_NAME,
    'version' => APP_VERSION,
    'database_connected' => $pdo !== null,
    'timestamp' => date('c'),
]);
