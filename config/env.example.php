<?php
/**
 * Example Environment Configuration for JalSathi
 *
 * - For local XAMPP: copy to config/env.local.php (gitignored) and set APP_ENV => 'local'.
 * - For Render / Production: set these as Environment Variables in the Render dashboard.
 *   Do NOT commit config/env.local.php or real credentials to Git.
 */

return [
    'APP_ENV'       => 'production', // 'local' for XAMPP dev, 'production' for Render/live
    'APP_DEBUG'     => false,        // Always false in production
    'APP_BASE_URL'  => '',           // Leave empty for auto-detection ('' on Render root)
    'DB_HOST'       => '',           // e.g., your-mysql-host.aivencloud.com
    'DB_PORT'       => '3306',       // e.g., 3306 or provider-assigned port
    'DB_NAME'       => 'jalsathi_db',
    'DB_USER'       => '',
    'DB_PASS'       => '',
    'DB_CHARSET'    => 'utf8mb4',
    'DB_SSL'        => true,         // Enable SSL for cloud MySQL providers
    'DB_SSL_CA'     => '',           // Optional path to CA certificate
    'SUPPORT_EMAIL' => 'support@jalsathi.org',
    'SUPPORT_PHONE' => 'Contact your Gram Panchayat Water Committee',
];
