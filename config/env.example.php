<?php
/**
 * Example Environment Configuration for JalSathi
 * Copy this file to config/env.local.php for local development or set
 * corresponding environment variables in production.
 * NEVER commit config/env.local.php with real credentials to Git!
 */

return [
    'APP_ENV'   => 'local', // 'local' or 'production'
    'APP_DEBUG' => true,    // Set false in production
    'DB_HOST'   => '127.0.0.1',
    'DB_PORT'   => '3306',
    'DB_NAME'   => 'jalsathi_db',
    'DB_USER'   => 'root',
    'DB_PASS'   => '', // Set your MySQL password
    'DB_CHARSET'=> 'utf8mb4',
];
