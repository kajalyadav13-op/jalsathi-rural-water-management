<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../config/supabase.php';

if (APP_ENV !== 'local' && current_role() !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Restricted in production mode']);
    exit;
}

$configured = SupabaseClient::isConfigured();
$authHealth = $configured ? SupabaseClient::authHealth() : ['ok' => false, 'status' => 0];
$authSettings = $configured ? SupabaseClient::authSettings() : ['ok' => false, 'status' => 0];

$tableChecks = [];
if ($configured) {
    foreach (['villages', 'profiles', 'water_sources', 'complaints', 'water_quality_tests', 'notifications'] as $tbl) {
        $res = SupabaseClient::select($tbl, 'select=*&limit=1');
        $tableChecks[$tbl] = [
            'exists' => ($res['status'] !== 404),
            'http_status' => $res['status'],
            'error' => $res['ok'] ? null : $res['error'],
        ];
    }
}

echo json_encode([
    'success' => $configured && $authHealth['ok'],
    'supabase_configured' => $configured,
    'secret_key_configured' => SupabaseClient::hasSecretKey(),
    'auth_health_ok' => $authHealth['ok'],
    'auth_http_status' => $authHealth['status'],
    'signup_enabled' => $authSettings['ok'] ? !($authSettings['data']['disable_signup'] ?? true) : null,
    'email_autoconfirm' => $authSettings['ok'] ? ($authSettings['data']['mailer_autoconfirm'] ?? null) : null,
    'tables' => $tableChecks,
]);
