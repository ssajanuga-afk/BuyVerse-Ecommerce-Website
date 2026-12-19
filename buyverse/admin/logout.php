<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = getPDO();
bootstrapAuth($pdo);
logoutUser($pdo);

startSecureSession();
setFlash('success', 'You have been logged out securely.');
redirect(url('login.php'));
