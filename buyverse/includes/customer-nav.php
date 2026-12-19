<?php
declare(strict_types=1);
$custPage = basename($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php');
?>
<div class="card border-0 shadow-sm p-3 mb-4">
    <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom">
        <div class="rounded-circle bg-bv-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width:48px;height:48px;">
            <?= e(strtoupper(substr($user['full_name'], 0, 1))) ?>
        </div>
        <div class="overflow-hidden">
            <div class="fw-bold text-truncate"><?= e($user['full_name']) ?></div>
            <div class="small text-muted text-truncate"><?= e($user['email']) ?></div>
        </div>
    </div>
    <nav class="nav flex-column gap-1">
        <a class="nav-link rounded <?= $custPage === 'dashboard.php' ? 'bg-bv-primary text-white' : 'text-dark' ?>" href="<?= e(url('customer/dashboard.php')) ?>">
            <i class="fa fa-tachometer-alt me-2"></i>Dashboard
        </a>
        <a class="nav-link rounded <?= in_array($custPage, ['orders.php', 'order-details.php'], true) ? 'bg-bv-primary text-white' : 'text-dark' ?>" href="<?= e(url('customer/orders.php')) ?>">
            <i class="fa fa-box me-2"></i>My Orders
        </a>
        <a class="nav-link rounded <?= $custPage === 'profile.php' ? 'bg-bv-primary text-white' : 'text-dark' ?>" href="<?= e(url('customer/profile.php')) ?>">
            <i class="fa fa-user-edit me-2"></i>Edit Profile
        </a>
        <a class="nav-link rounded <?= $custPage === 'change-password.php' ? 'bg-bv-primary text-white' : 'text-dark' ?>" href="<?= e(url('customer/change-password.php')) ?>">
            <i class="fa fa-key me-2"></i>Change Password
        </a>
        <a class="nav-link rounded text-dark" href="<?= e(url('shop.php')) ?>">
            <i class="fa fa-shopping-bag me-2"></i>Continue Shopping
        </a>
        <hr class="my-2">
        <a class="nav-link rounded text-danger" href="<?= e(url('logout.php')) ?>">
            <i class="fa fa-sign-out-alt me-2"></i>Logout
        </a>
    </nav>
</div>
