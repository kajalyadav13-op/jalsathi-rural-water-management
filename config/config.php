<?php
/**
 * Core Application Configuration for JalSathi
 */

define('APP_NAME', 'JalSathi');
define('APP_TAGLINE', 'Every Drop Matters, Every Village Deserves Clean Water.');
define('APP_VERSION', '1.0.0');

// Load .env.local (for Supabase / optional environment variables) without overwriting real env vars
$dotEnvLocalPath = __DIR__ . '/../.env.local';
if (file_exists($dotEnvLocalPath) && is_readable($dotEnvLocalPath)) {
    $lines = file($dotEnvLocalPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (is_array($lines)) {
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim(trim($v), "\"'");
            if ($k !== '' && getenv($k) === false) {
                putenv("{$k}={$v}");
                $_ENV[$k] = $v;
            }
        }
    }
}

// Load local config only when not explicitly overridden to production
$forcedEnv = getenv('APP_ENV');
$localEnvPath = __DIR__ . '/env.local.php';
$envConfig = ($forcedEnv !== 'production' && file_exists($localEnvPath)) ? require $localEnvPath : [];

function js_env(string $key, $default = null)
{
    global $envConfig;
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    if (is_array($envConfig) && array_key_exists($key, $envConfig)) {
        return $envConfig[$key];
    }
    return $default;
}

define('APP_ENV', (string) js_env('APP_ENV', 'production'));
define('APP_DEBUG', filter_var(js_env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN));

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
}

// Compute project root path and dynamic BASE_URL
define('ROOT_PATH', realpath(__DIR__ . '/..'));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_SIZE_BYTES', 5 * 1024 * 1024); // 5 MB

// Auto-detect BASE_URL relative to DocumentRoot so it works under
// http://localhost/JalSathi/ or http://localhost/ or root on Render.
// Optional APP_BASE_URL env var overrides auto-detection if needed.
$envBaseUrl = js_env('APP_BASE_URL', null);
if ($envBaseUrl !== null) {
    $baseUrl = rtrim((string) $envBaseUrl, '/');
} else {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: '') : '';
    $appRoot = str_replace('\\', '/', ROOT_PATH ?: '');
    $baseUrl = '';
    if ($docRoot !== '' && $appRoot !== '' && strpos(strtolower($appRoot), strtolower($docRoot)) === 0) {
        $relative = trim(substr($appRoot, strlen($docRoot)), '/');
        if ($relative !== '') {
            $segments = array_map('rawurlencode', explode('/', $relative));
            $baseUrl = '/' . implode('/', $segments);
        }
    }
}
define('BASE_URL', $baseUrl);

define('SUPPORT_EMAIL', (string) js_env('SUPPORT_EMAIL', APP_ENV === 'local' ? 'support@demo.jalsathi.local' : 'support@jalsathi.org'));
define('SUPPORT_PHONE', (string) js_env('SUPPORT_PHONE', APP_ENV === 'local' ? '1800-000-WATER (Demo Helpline)' : 'Contact your local Gram Panchayat office'));

// Supported languages
define('SUPPORTED_LANGUAGES', ['en', 'hi', 'mr']);
define('DEFAULT_LANGUAGE', 'en');

// Allowed enums matching database schema
define('COMPLAINT_CATEGORIES', [
    'Broken Handpump',
    'No Water Supply',
    'Water Leakage',
    'Dirty or Contaminated Water',
    'Damaged Pipeline',
    'Water Tank Problems',
    'Other Water-Related Issues',
]);

define('COMPLAINT_STATUSES', [
    'PENDING',
    'UNDER REVIEW',
    'ASSIGNED',
    'IN PROGRESS',
    'RESOLVED',
    'REJECTED',
]);

define('COMPLAINT_PRIORITIES', ['Low', 'Medium', 'High', 'Critical']);

define('WATER_SOURCE_TYPES', [
    'Handpump',
    'Public Tap',
    'Borewell',
    'Community Water Tank',
    'Well',
    'Other',
]);

define('WATER_SOURCE_STATUSES', [
    'Working',
    'Not Working',
    'Under Maintenance',
]);
