<?php
require_once __DIR__ . '/../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('danger', __('msg_csrf_invalid'));
    redirect('index.php');
}

if (!empty($_SESSION['supabase_access_token']) && SupabaseClient::isConfigured()) {
    SupabaseClient::signOut((string) $_SESSION['supabase_access_token']);
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();

session_start();
set_flash('info', 'You have been securely logged out.');
redirect('auth/login.php');
