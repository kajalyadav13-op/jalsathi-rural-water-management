<?php
/**
 * Secure PDO MySQL Database Connection
 * Uses prepared statements and throws exceptions on failure without leaking credentials.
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

        $host    = (string) js_env('DB_HOST', '127.0.0.1');
        $port    = (string) js_env('DB_PORT', '3306');
        $dbname  = (string) js_env('DB_NAME', 'jalsathi_db');
        $user    = (string) js_env('DB_USER', 'root');
        $pass    = (string) js_env('DB_PASS', '');
        $charset = (string) js_env('DB_CHARSET', 'utf8mb4');

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $useSsl = filter_var(js_env('DB_SSL', false), FILTER_VALIDATE_BOOLEAN);
        if ($useSsl && defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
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
