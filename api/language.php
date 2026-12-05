<?php
require_once __DIR__ . '/../includes/init.php';

$lang = trim((string) ($_REQUEST['lang'] ?? DEFAULT_LANGUAGE));
$isJson = (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if (!in_array($lang, SUPPORTED_LANGUAGES, true)) {
    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Unsupported language']);
        exit;
    }
    $lang = DEFAULT_LANGUAGE;
}

$_SESSION['lang'] = $lang;
if (is_logged_in()) {
    $pdo = Database::getConnection();
    if ($pdo) {
        try {
            $pdo->prepare('UPDATE users SET preferred_language = ? WHERE id = ?')
                ->execute([$lang, current_user()['id']]);
            $_SESSION['user']['preferred_language'] = $lang;
        } catch (Throwable $e) {
            error_log('[JalSathi Lang API] ' . $e->getMessage());
        }
    }
}

if ($isJson) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => true, 'lang' => $lang]);
    exit;
}

$referer = $_SERVER['HTTP_REFERER'] ?? '';
if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '')) {
    header('Location: ' . $referer);
    exit;
}
redirect('index.php');
