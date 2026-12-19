<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/validation.php';

$pdo = getPDO();
$adminUser = requireAdminLogin($pdo);
$settings = getSiteSettings($pdo);
$adminPage = basename($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php');
$pageTitle = $pageTitle ?? 'Admin Panel — BuyVerse.lk';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?= e($pageTitle) ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" type="image/x-icon" href="<?= e(url('assets/img/favicon.ico')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/fontawesome.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/buyverse-theme.css')) ?>">
</head>
<body class="bv-admin-body">

<div class="d-flex">
    <!-- Desktop Sidebar -->
    <aside class="bv-admin-sidebar d-none d-lg-flex flex-column p-3">
        <a href="<?= e(url('admin/dashboard.php')) ?>" class="text-white text-decoration-none fs-4 fw-bold px-2 py-3 mb-3 border-bottom border-secondary">
            BuyVerse<span class="text-info">.lk</span>
            <div class="small fw-normal text-info" style="font-size:0.75rem !important;">Administrator Panel</div>
        </a>
        <div class="flex-grow-1">
            <?php include __DIR__ . '/admin-sidebar-links.php'; ?>
        </div>
        <div class="pt-3 border-top border-secondary small text-light opacity-75 px-2">
            Signed in as:<br>
            <strong class="text-white"><?= e($adminUser['full_name']) ?></strong>
        </div>
    </aside>

    <div class="flex-grow-1 d-flex flex-column min-vh-100 overflow-hidden">
        <header class="bv-admin-topbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-bv btn-sm d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#adminMobileNav" aria-controls="adminMobileNav" aria-expanded="false" aria-label="Toggle Menu">
                    <i class="fa fa-bars"></i>
                </button>
                <h1 class="h5 mb-0 fw-bold text-bv-primary"><?= e($adminHeading ?? 'Admin Panel') ?></h1>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="<?= e(url('index.php')) ?>" target="_blank" class="btn btn-sm btn-outline-bv d-none d-sm-inline-block">
                    <i class="fa fa-external-link-alt me-1"></i>View Store
                </a>
                <a href="<?= e(url('admin/logout.php')) ?>" class="btn btn-sm btn-outline-danger">
                    <i class="fa fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </header>

        <!-- Mobile Collapsible Navigation -->
        <div class="collapse d-lg-none bg-bv-dark text-white p-3" id="adminMobileNav">
            <?php include __DIR__ . '/admin-sidebar-links.php'; ?>
        </div>

        <main class="p-3 p-md-4 flex-grow-1">
            <?php foreach (getFlashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
