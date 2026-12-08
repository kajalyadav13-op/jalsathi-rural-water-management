<?php
/**
 * CLI-Only Production User Provisioning Script
 * Creates an Admin or Water Quality Tester account with a secure bcrypt hash.
 *
 * Usage (e.g. inside Render Shell):
 *   php scripts/create_admin.php "Admin Name" "admin@yourdomain.org" "9876543210" "StrongPassword!123" admin
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/../config/database.php';

if ($argc < 5) {
    fwrite(STDERR, "Usage: php scripts/create_admin.php <full_name> <email> <phone> <password> [role: admin|tester]\n");
    exit(1);
}

$fullName = trim($argv[1]);
$email    = trim($argv[2]);
$phone    = trim($argv[3]);
$password = $argv[4];
$role     = isset($argv[5]) && in_array($argv[5], ['admin', 'tester'], true) ? $argv[5] : 'admin';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Error: Invalid email address.\n");
    exit(1);
}
if (strlen($password) < 10) {
    fwrite(STDERR, "Error: Production admin/tester password must be at least 10 characters.\n");
    exit(1);
}

$pdo = Database::getConnection();
if (!$pdo) {
    fwrite(STDERR, "Error: Could not connect to MySQL database. Check DB_* environment variables.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_BCRYPT);

$check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$check->execute([$email]);
if ($check->fetch()) {
    fwrite(STDERR, "Error: A user with email {$email} already exists.\n");
    exit(1);
}

$stmt = $pdo->prepare(
    'INSERT INTO users (full_name, email, phone, password_hash, role, preferred_language, is_active, is_demo)
     VALUES (?, ?, ?, ?, ?, "en", 1, 0)'
);
$stmt->execute([$fullName, $email, $phone, $hash, $role]);

fwrite(STDOUT, "Success: Created {$role} account for {$email} (ID: " . $pdo->lastInsertId() . ").\n");
