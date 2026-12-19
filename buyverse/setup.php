<?php
/**
 * BuyVerse.lk Secure Initial Setup & Admin Installer
 * - Imports database/database.sql if tables are missing.
 * - Allows creating the initial administrator account ONLY when zero admins exist.
 * - Automatically locks admin creation once an admin account is present.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/validation.php';

startSecureSession();

$cfg = getDbConfig();
$setupError = null;
$schemaReady = false;
$adminExists = false;
$pdo = null;

try {
    $dsnServer = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $cfg['host'], $cfg['port']);
    $serverPdo = new PDO($dsnServer, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$cfg['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = getPDO();

    $tableCheck = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    $schemaReady = (bool)$tableCheck;

    if ($schemaReady) {
        $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        $adminExists = $adminCount > 0;
    }
} catch (Throwable $e) {
    $setupError = 'Database connection failed: ' . $e->getMessage();
}

$errors = [];
$old = [
    'full_name' => '',
    'email'     => '',
    'phone'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo instanceof PDO) {
    requireValidCsrf();
    $step = (string)($_POST['step'] ?? '');

    if ($step === 'install_schema' && !$schemaReady) {
        $sqlFile = __DIR__ . '/database/database.sql';
        if (!is_file($sqlFile)) {
            $errors['general'] = 'database/database.sql file not found.';
        } else {
            $sql = file_get_contents($sqlFile);
            $pdo->exec($sql);
            setFlash('success', 'Database schema and sample electronics catalog imported successfully!');
            redirect(url('setup.php'));
        }
    }

    if ($step === 'create_admin') {
        if (!$schemaReady) {
            $errors['general'] = 'Please import the database schema first.';
        } elseif ($adminExists) {
            $errors['general'] = 'Setup is locked: an administrator account already exists.';
        } else {
            $old['full_name'] = trim((string)($_POST['full_name'] ?? ''));
            $old['email'] = trim((string)($_POST['email'] ?? ''));
            $old['phone'] = trim((string)($_POST['phone'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $confirm = (string)($_POST['confirm_password'] ?? '');

            if ($err = validateName($old['full_name'], 'Admin name')) $errors['full_name'] = $err;
            if ($err = validateEmailAddress($old['email'])) $errors['email'] = $err;
            if ($err = validateSriLankanPhone($old['phone'])) $errors['phone'] = $err;
            if ($err = validatePasswordStrength($password)) $errors['password'] = $err;
            if ($err = validatePasswordMatch($password, $confirm)) $errors['confirm_password'] = $err;

            if (empty($errors['email'])) {
                $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                $dup->execute([$old['email']]);
                if ($dup->fetch()) {
                    $errors['email'] = 'This email is already registered.';
                }
            }

            if (empty($errors)) {
                $ins = $pdo->prepare(
                    'INSERT INTO users (full_name, email, phone, password_hash, role, is_active)
                     VALUES (?, ?, ?, ?, "admin", 1)'
                );
                $ins->execute([
                    $old['full_name'],
                    $old['email'],
                    $old['phone'],
                    password_hash($password, PASSWORD_DEFAULT),
                ]);
                setFlash('success', 'Initial Administrator account created! You can now sign in via the Login page.');
                redirect(url('login.php'));
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Setup — BuyVerse.lk</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="<?= e(url('assets/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/fontawesome.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/buyverse-theme.css')) ?>">
</head>
<body class="bg-bv-dark min-vh-100 d-flex align-items-center py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-lg p-4 p-md-5">
                <div class="text-center mb-4">
                    <h1 class="h2 text-bv-primary fw-bold mb-1">BuyVerse<span class="text-info">.lk</span> Setup</h1>
                    <p class="text-muted small mb-0">Secure Database &amp; Initial Admin Configuration</p>
                </div>

                <?php foreach (getFlashes() as $flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                <?php endforeach; ?>

                <?php if ($setupError): ?>
                    <div class="alert alert-danger"><?= e($setupError) ?></div>
                <?php endif; ?>
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
                <?php endif; ?>

                <?php if (!$setupError): ?>
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center p-3 rounded border mb-2">
                            <span>1. Database Schema &amp; Sample Catalog</span>
                            <?php if ($schemaReady): ?>
                                <span class="badge bg-success">Ready</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Pending</span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center p-3 rounded border">
                            <span>2. Initial Administrator Account</span>
                            <?php if ($adminExists): ?>
                                <span class="badge bg-success">Configured &amp; Locked</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Required</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!$schemaReady): ?>
                        <form method="post">
                            <?= csrfField() ?>
                            <input type="hidden" name="step" value="install_schema">
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="fa fa-database me-2"></i>Import Database Schema &amp; Sample Products
                            </button>
                        </form>
                    <?php elseif (!$adminExists): ?>
                        <form method="post" class="js-validate" novalidate>
                            <?= csrfField() ?>
                            <input type="hidden" name="step" value="create_admin">

                            <div class="mb-3">
                                <label class="form-label">Admin Full Name</label>
                                <input type="text" name="full_name" data-validate="name" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" value="<?= e($old['full_name']) ?>" required>
                                <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Admin Email</label>
                                <input type="email" name="email" data-validate="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= e($old['email']) ?>" required>
                                <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Mobile Number (07XXXXXXXX)</label>
                                <input type="tel" name="phone" data-validate="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" value="<?= e($old['phone']) ?>" required>
                                <?php if (isset($errors['phone'])): ?><div class="invalid-feedback"><?= e($errors['phone']) ?></div><?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" id="password" name="password" data-validate="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" required>
                                <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" data-validate="confirm-password" data-match="#password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" required>
                                <?php if (isset($errors['confirm_password'])): ?><div class="invalid-feedback"><?= e($errors['confirm_password']) ?></div><?php endif; ?>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100">Create Admin Account</button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-success">
                            BuyVerse.lk is fully configured! Public admin creation is locked for security.
                        </div>
                        <div class="d-grid gap-2">
                            <a href="<?= e(url('login.php')) ?>" class="btn btn-primary">Go to Login</a>
                            <a href="<?= e(url('index.php')) ?>" class="btn btn-outline-bv">Visit Storefront</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="<?= e(url('assets/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/buyverse.js')) ?>"></script>
</body>
</html>
