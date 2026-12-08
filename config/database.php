<?php
/**
 * Secure PDO MySQL Database Connection
 * - Reads environment variables (or config/env.local.php in local mode).
 * - Supports either DATABASE_URL / MYSQL_URL or individual DB_* variables.
 * - Never falls back to default root/localhost credentials in production.
 */

require_once __DIR__ . '/config.php';

class Database
{
    private static ?PDO $instance = null;
    private static ?string $lastError = null;

    public static function getConnection(): ?PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $isLocal = (APP_ENV === 'local');
        $dbUrl = (string) (js_env('DATABASE_URL', '') ?: js_env('MYSQL_URL', ''));

        if ($dbUrl !== '') {
            $parsed = parse_url($dbUrl);
            if ($parsed === false || empty($parsed['host']) || empty($parsed['path'])) {
                self::$lastError = 'Invalid database URL configuration.';
                error_log('[JalSathi DB Error] Invalid DATABASE_URL/MYSQL_URL format.');
                return null;
            }
            $host   = (string) $parsed['host'];
            $port   = (string) ($parsed['port'] ?? '3306');
            $dbname = ltrim((string) $parsed['path'], '/');
            $user   = isset($parsed['user']) ? rawurldecode($parsed['user']) : '';
            $pass   = isset($parsed['pass']) ? rawurldecode($parsed['pass']) : '';
        } else {
            $host   = (string) js_env('DB_HOST', $isLocal ? '127.0.0.1' : '');
            $port   = (string) js_env('DB_PORT', '3306');
            $dbname = (string) js_env('DB_NAME', $isLocal ? 'jalsathi_db' : '');
            $user   = (string) js_env('DB_USER', $isLocal ? 'root' : '');
            $pass   = (string) js_env('DB_PASS', '');
        }

        $charset = (string) js_env('DB_CHARSET', 'utf8mb4');

        if ($host === '' || $dbname === '' || $user === '') {
            self::$lastError = 'Database environment variables are not configured.';
            error_log('[JalSathi DB Error] Missing required DB_HOST, DB_NAME, or DB_USER.');
            return null;
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $useSsl = filter_var(js_env('DB_SSL', !$isLocal), FILTER_VALIDATE_BOOLEAN);
        if ($useSsl) {
            $sslCa = (string) js_env('DB_SSL_CA', '');
            if ($sslCa !== '' && file_exists($sslCa) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
            }
            if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }
        }

        try {
            self::$instance = new PDO($dsn, $user, $pass, $options);
            self::$lastError = null;
            return self::$instance;
        } catch (PDOException $e) {
            // Never expose raw credentials or stack traces to end users
            self::$lastError = APP_DEBUG
                ? 'Database connection failed: ' . $e->getMessage()
                : 'Unable to connect to the database service. Please check your configuration.';
            error_log('[JalSathi DB Error] ' . $e->getMessage());
            return null;
        }
    }

    public static function getLastError(): ?string
    {
        return self::$lastError;
    }

    public static function isConnected(): bool
    {
        return self::getConnection() !== null;
    }
}
