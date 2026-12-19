<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/validation.php';

$pdo = getPDO();
bootstrapAuth($pdo);
$settings = getSiteSettings($pdo);
$currentUser = currentUser($pdo);
$cartCount = getCartCount($pdo, $currentUser ? (int)$currentUser['id'] : null);
$pageTitle = $pageTitle ?? 'BuyVerse.lk — Electronics & Computer Accessories';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?= e($pageTitle) ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="BuyVerse.lk - Sri Lanka's trusted online store for laptops, monitors, gaming mice, speakers, adapters, and wireless joysticks.">

    <link rel="apple-touch-icon" href="<?= e(url('assets/img/apple-icon.png')) ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= e(url('assets/img/favicon.ico')) ?>">

    <link rel="stylesheet" href="<?= e(url('assets/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/buttons.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/bootstrap-custom.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/templatemo.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/custom.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/buyverse-theme.css')) ?>">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap">
    <link rel="stylesheet" href="<?= e(url('assets/css/fontawesome.min.css')) ?>">
    <?php if (!empty($extraHeadHtml)) echo $extraHeadHtml; ?>
</head>
<body class="d-flex flex-column min-vh-100">
<?php include __DIR__ . '/navbar.php'; ?>
<main class="flex-grow-1">
<?php
$flashes = getFlashes();
if (!empty($flashes)): ?>
<div class="container mt-3">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
