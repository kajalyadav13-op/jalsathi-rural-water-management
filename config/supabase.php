<?php
/**
 * Supabase REST & Auth Client for JalSathi (PHP)
 *
 * Reads configuration from .env.local / environment variables:
 *   - NEXT_PUBLIC_SUPABASE_URL (or SUPABASE_URL)
 *   - NEXT_PUBLIC_SUPABASE_ANON_KEY (or SUPABASE_ANON_KEY)
 *
 * Note: Supports both legacy JWT anon keys (eyJ...) and new publishable keys (sb_publishable_...).
 * Never exposes or prints API keys.
 */

require_once __DIR__ . '/config.php';

class SupabaseClient
{
    public static function getUrl(): string
    {
        $url = (string) (js_env('NEXT_PUBLIC_SUPABASE_URL', '') ?: js_env('SUPABASE_URL', ''));
        return rtrim(trim($url), '/');
    }

    public static function getAnonKey(): string
    {
        return trim((string) (js_env('NEXT_PUBLIC_SUPABASE_ANON_KEY', '') ?: js_env('SUPABASE_ANON_KEY', '')));
    }

    /**
     * Server-side ONLY secret / service_role key (never expose in HTML/JS or Git).
     */
    public static function getSecretKey(): string
    {
        return trim((string) (js_env('SUPABASE_SECRET_KEY', '') ?: js_env('SUPABASE_SERVICE_ROLE_KEY', '')));
    }

    public static function hasSecretKey(): bool
    {
        return self::getSecretKey() !== '';
    }

    public static function isConfigured(): bool
    {
        $url = self::getUrl();
        $key = self::getAnonKey();
        return $url !== '' && filter_var($url, FILTER_VALIDATE_URL) !== false && $key !== '';
    }

    /**
     * Perform an HTTPS request to Supabase Auth (/auth/v1/*) or PostgREST (/rest/v1/*).
     * Never sends a non-JWT sb_publishable_* key inside Authorization: Bearer.
     */
    public static function request(
        string $method,
        string $path,
        ?array $body = null,
        ?string $accessToken = null,
        array $extraHeaders = [],
        bool $useSecretKey = false
    ): array {
        if (!self::isConfigured()) {
            return [
                'ok' => false,
                'status' => 0,
                'data' => null,
                'error' => 'Supabase environment variables are not configured.',
            ];
        }

        $url = self::getUrl() . '/' . ltrim($path, '/');
        $apiKey = ($useSecretKey && self::hasSecretKey()) ? self::getSecretKey() : self::getAnonKey();

        $headers = [
            'apikey: ' . $apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        // Attach Authorization: Bearer only for JWT tokens (user access token or legacy eyJ... key)
        if ($accessToken !== null && $accessToken !== '') {
            $headers[] = 'Authorization: Bearer ' . $accessToken;
        } elseif (str_starts_with($apiKey, 'eyJ')) {
            $headers[] = 'Authorization: Bearer ' . $apiKey;
        }

        foreach ($extraHeaders as $h) {
            $headers[] = $h;
        }

        $payload = $body !== null ? json_encode($body) : null;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST  => strtoupper($method),
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_TIMEOUT        => 12,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            if ($payload !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            }
            $raw = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($raw === false) {
                return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'Connection error: ' . $curlErr];
            }
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'method'        => strtoupper($method),
                    'header'        => implode("\r\n", $headers),
                    'content'       => $payload ?? '',
                    'timeout'       => 12,
                    'ignore_errors' => true,
                ],
            ]);
            $raw = @file_get_contents($url, false, $ctx);
            $status = 0;
            if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                $status = (int) $m[1];
            }
            if ($raw === false) {
                return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'HTTP stream connection failed.'];
            }
        }

        $decoded = json_decode((string) $raw, true);
        $ok = ($status >= 200 && $status < 300);

        return [
            'ok'     => $ok,
            'status' => $status,
            'data'   => is_array($decoded) ? $decoded : $raw,
            'error'  => $ok ? null : (is_array($decoded) ? ($decoded['msg'] ?? $decoded['message'] ?? $decoded['error_description'] ?? "HTTP {$status}") : "HTTP {$status}"),
        ];
    }

    public static function authHealth(): array
    {
        return self::request('GET', '/auth/v1/health');
    }

    public static function authSettings(): array
    {
        return self::request('GET', '/auth/v1/settings');
    }

    public static function signUp(string $email, string $password, array $userMetadata = []): array
    {
        return self::request('POST', '/auth/v1/signup', [
            'email'    => $email,
            'password' => $password,
            'data'     => $userMetadata,
        ]);
    }

    /**
     * Server-side Admin user creation (requires SUPABASE_SECRET_KEY / SUPABASE_SERVICE_ROLE_KEY).
     * Avoids public email rate limits and confirms the user immediately when $emailConfirm = true.
     */
    public static function adminCreateUser(
        string $email,
        string $password,
        array $userMetadata = [],
        bool $emailConfirm = true
    ): array {
        if (!self::hasSecretKey()) {
            return [
                'ok' => false,
                'status' => 0,
                'data' => null,
                'error' => 'SUPABASE_SECRET_KEY is not configured.',
            ];
        }
        return self::request('POST', '/auth/v1/admin/users', [
            'email'         => $email,
            'password'      => $password,
            'email_confirm' => $emailConfirm,
            'user_metadata' => $userMetadata,
        ], null, [], true);
    }

    public static function signInWithPassword(string $email, string $password): array
    {
        return self::request('POST', '/auth/v1/token?grant_type=password', [
            'email'    => $email,
            'password' => $password,
        ]);
    }

    public static function getUser(string $accessToken): array
    {
        return self::request('GET', '/auth/v1/user', null, $accessToken);
    }

    public static function signOut(string $accessToken): array
    {
        return self::request('POST', '/auth/v1/logout', null, $accessToken);
    }

    public static function select(string $table, string $query = 'select=*&limit=10', ?string $accessToken = null): array
    {
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        return self::request('GET', "/rest/v1/{$table}?{$query}", null, $accessToken);
    }

    public static function insert(string $table, array $row, ?string $accessToken = null): array
    {
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        return self::request(
            'POST',
            "/rest/v1/{$table}",
            $row,
            $accessToken,
            ['Prefer: return=representation']
        );
    }
}
