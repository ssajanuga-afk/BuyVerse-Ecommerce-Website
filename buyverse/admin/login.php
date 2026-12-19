<?php
/**
 * Unified Login Redirect
 * BuyVerse.lk uses /login.php for both customers and administrators.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = getPDO();
bootstrapAuth($pdo);

if ($existing = currentUser($pdo)) {
    if ($existing['role'] === 'admin') {
        redirect(url('admin/dashboard.php'));
    }
    redirect(url('customer/dashboard.php'));
}

redirect(url('login.php'));
