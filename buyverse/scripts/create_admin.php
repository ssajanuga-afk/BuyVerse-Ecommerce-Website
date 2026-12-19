<?php
/**
 * Secure CLI Setup Script for Initial BuyVerse.lk Administrator Account
 *
 * Usage (CLI only):
 *   php scripts/create_admin.php --email="admin@buyverse.lk" --password="YourStrongPassword1!"
 *   or run interactively:
 *   php scripts/create_admin.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: This setup script may only be executed from the command line.');
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/validation.php';

$options = getopt('', ['email:', 'password:', 'name::', 'phone::']);

$email = trim((string)($options['email'] ?? getenv('BUYVERSE_ADMIN_EMAIL') ?: ''));
$password = (string)($options['password'] ?? getenv('BUYVERSE_ADMIN_PASS') ?: '');
$fullName = trim((string)($options['name'] ?? getenv('BUYVERSE_ADMIN_NAME') ?: 'BuyVerse Administrator'));
$phone = trim((string)($options['phone'] ?? getenv('BUYVERSE_ADMIN_PHONE') ?: '0770000000'));

if ($email === '') {
    echo 'Admin Email: ';
    $email = trim((string)fgets(STDIN));
}

if ($password === '') {
    echo 'Temporary Password: ';
    $password = rtrim((string)fgets(STDIN), "\r\n");
}

if ($err = validateName($fullName, 'Admin name')) {
    fwrite(STDERR, "Validation Error: {$err}\n");
    exit(1);
}
if ($err = validateEmailAddress($email)) {
    fwrite(STDERR, "Validation Error: {$err}\n");
    exit(1);
}
if ($err = validateSriLankanPhone($phone)) {
    fwrite(STDERR, "Validation Error: {$err}\n");
    exit(1);
}
if ($err = validatePasswordStrength($password)) {
    fwrite(STDERR, "Validation Error: {$err}\n");
    exit(1);
}

$pdo = getPDO();

// Prevent duplicate admin account creation
$existingAdminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
if ($existingAdminCount > 0) {
    fwrite(STDERR, "Aborted: An administrator account already exists. Duplicate admin creation is disabled.\n");
    exit(2);
}

// Prevent duplicate email
$dupEmail = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$dupEmail->execute([$email]);
if ($dupEmail->fetch()) {
    fwrite(STDERR, "Aborted: A user with email '{$email}' already exists.\n");
    exit(2);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    'INSERT INTO users (full_name, email, phone, password_hash, role, is_active)
     VALUES (?, ?, ?, ?, ?, 1)'
);
$stmt->execute([$fullName, $email, $phone, $passwordHash, 'admin']);

echo "Administrator account created successfully.\n";
echo "ID: " . $pdo->lastInsertId() . "\n";
echo "Email: {$email}\n";
echo "Role: admin\n";
echo "Password stored using password_hash() (" . substr($passwordHash, 0, 7) . "...)\n";
exit(0);
