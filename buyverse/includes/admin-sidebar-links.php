<?php
declare(strict_types=1);
?>
<nav class="nav flex-column">
    <a class="nav-link <?= $adminPage === 'dashboard.php' ? 'active' : '' ?>" href="<?= e(url('admin/dashboard.php')) ?>">
        <i class="fa fa-tachometer-alt fa-fw"></i> Dashboard
    </a>
    <a class="nav-link <?= in_array($adminPage, ['products.php', 'edit-product.php'], true) ? 'active' : '' ?>" href="<?= e(url('admin/products.php')) ?>">
        <i class="fa fa-laptop fa-fw"></i> Products
    </a>
    <a class="nav-link <?= $adminPage === 'add-product.php' ? 'active' : '' ?>" href="<?= e(url('admin/add-product.php')) ?>">
        <i class="fa fa-plus-circle fa-fw"></i> Add Product
    </a>
    <a class="nav-link <?= $adminPage === 'categories.php' ? 'active' : '' ?>" href="<?= e(url('admin/categories.php')) ?>">
        <i class="fa fa-tags fa-fw"></i> Categories
    </a>
    <a class="nav-link <?= in_array($adminPage, ['orders.php', 'order-details.php'], true) ? 'active' : '' ?>" href="<?= e(url('admin/orders.php')) ?>">
        <i class="fa fa-shopping-bag fa-fw"></i> Orders
    </a>
    <a class="nav-link <?= $adminPage === 'customers.php' ? 'active' : '' ?>" href="<?= e(url('admin/customers.php')) ?>">
        <i class="fa fa-users fa-fw"></i> Customers
    </a>
    <a class="nav-link <?= $adminPage === 'payments.php' ? 'active' : '' ?>" href="<?= e(url('admin/payments.php')) ?>">
        <i class="fa fa-credit-card fa-fw"></i> Payments
    </a>
    <a class="nav-link <?= $adminPage === 'reviews.php' ? 'active' : '' ?>" href="<?= e(url('admin/reviews.php')) ?>">
        <i class="fa fa-star fa-fw"></i> Reviews
    </a>
    <a class="nav-link <?= $adminPage === 'messages.php' ? 'active' : '' ?>" href="<?= e(url('admin/messages.php')) ?>">
        <i class="fa fa-envelope fa-fw"></i> Messages
    </a>
    <a class="nav-link <?= $adminPage === 'settings.php' ? 'active' : '' ?>" href="<?= e(url('admin/settings.php')) ?>">
        <i class="fa fa-cog fa-fw"></i> Settings
    </a>
    <hr class="border-secondary my-2">
    <a class="nav-link text-warning" href="<?= e(url('admin/logout.php')) ?>">
        <i class="fa fa-sign-out-alt fa-fw"></i> Logout
    </a>
</nav>
