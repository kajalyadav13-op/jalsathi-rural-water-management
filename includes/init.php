<?php
/**
 * Core Bootstrap: Session Security, CSRF, RBAC, Translations, and Helpers
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/supabase.php';

// Harden PHP session cookie settings before starting session
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('JALSATHI_SESSID');
    session_start();
}

// Language resolution: query (?lang=), session, user preference, default 'en'
if (isset($_GET['lang']) && in_array($_GET['lang'], SUPPORTED_LANGUAGES, true)) {
    $_SESSION['lang'] = $_GET['lang'];
    if (isset($_SESSION['user']['id'])) {
        $pdoLang = Database::getConnection();
        if ($pdoLang) {
            try {
                $stmt = $pdoLang->prepare('UPDATE users SET preferred_language = ? WHERE id = ?');
                $stmt->execute([$_GET['lang'], $_SESSION['user']['id']]);
                $_SESSION['user']['preferred_language'] = $_GET['lang'];
            } catch (Throwable $e) {
                // Non-fatal
            }
        }
    }
}

$activeLang = $_SESSION['lang'] ?? ($_SESSION['user']['preferred_language'] ?? DEFAULT_LANGUAGE);
if (!in_array($activeLang, SUPPORTED_LANGUAGES, true)) {
    $activeLang = DEFAULT_LANGUAGE;
}
$_SESSION['lang'] = $activeLang;

// Load centralized translation dictionary (with English fallback)
$GLOBALS['JS_LANG_EN'] = require __DIR__ . '/../languages/en.php';
$langFile = __DIR__ . '/../languages/' . $activeLang . '.php';
$GLOBALS['JS_LANG'] = ($activeLang !== 'en' && file_exists($langFile))
    ? array_merge($GLOBALS['JS_LANG_EN'], require $langFile)
    : $GLOBALS['JS_LANG_EN'];

/**
 * Translate key using active language dictionary
 */
function __(string $key, array $replace = []): string
{
    $text = $GLOBALS['JS_LANG'][$key] ?? $GLOBALS['JS_LANG_EN'][$key] ?? $key;
    foreach ($replace as $k => $v) {
        $text = str_replace(':' . $k, (string) $v, $text);
    }
    return $text;
}

/**
 * HTML-escape output safely (XSS protection)
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate URL relative to application BASE_URL
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . '/' . $path;
}

/**
 * Redirect helper
 */
function redirect(string $path): void
{
    $target = (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0)
        ? $path
        : url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * CSRF Token helpers
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Flash message helpers
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Authentication & Role-Based Access Control (RBAC)
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

function current_role(): ?string
{
    return $_SESSION['user']['role'] ?? null;
}

function dashboard_path_for_role(string $role): string
{
    return match ($role) {
        'admin'  => 'admin/dashboard.php',
        'tester' => 'tester/dashboard.php',
        default  => 'villager/dashboard.php',
    };
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', __('msg_login_required'));
        redirect('auth/login.php');
    }
}

function require_role(array $allowedRoles): void
{
    require_login();
    if (!in_array(current_role(), $allowedRoles, true)) {
        http_response_code(403);
        set_flash('danger', __('msg_access_denied'));
        redirect(dashboard_path_for_role((string) current_role()));
    }
}

/**
 * Initialize demo account bcrypt hashes once in local mode using native password_hash().
 * Ensures demo accounts have valid real bcrypt hashes without hardcoding guesses.
 */
function ensure_demo_hashes_initialized(PDO $pdo): void
{
    if (APP_ENV !== 'local') {
        return;
    }
    try {
        $check = $pdo->query("SELECT COUNT(*) FROM users WHERE is_demo = 1 AND password_hash = '__DEMO_INIT_HASH__'");
        if ($check && (int) $check->fetchColumn() > 0) {
            $hash = password_hash('JalSathi@123', PASSWORD_BCRYPT);
            $upd = $pdo->prepare("UPDATE users SET password_hash = ? WHERE is_demo = 1 AND password_hash = '__DEMO_INIT_HASH__'");
            $upd->execute([$hash]);
        }
    } catch (Throwable $e) {
        error_log('[JalSathi Demo Init] ' . $e->getMessage());
    }
}

require_once __DIR__ . '/helpers.php';
