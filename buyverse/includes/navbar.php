<?php
declare(strict_types=1);
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
?>
<!-- Start Top Nav -->
<nav class="navbar navbar-expand-lg bg-dark navbar-light d-none d-lg-block py-1" id="templatemo_nav_top">
    <div class="container text-light">
        <div class="w-100 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <span>
                    <i class="fa fa-envelope me-1 text-info"></i>
                    <a class="navbar-sm-brand text-light text-decoration-none" href="mailto:<?= e($settings['store_email']) ?>"><?= e($settings['store_email']) ?></a>
                </span>
                <span>
                    <i class="fa fa-phone me-1 text-info"></i>
                    <a class="navbar-sm-brand text-light text-decoration-none" href="tel:0112345678"><?= e($settings['store_phone']) ?></a>
                </span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="text-info small d-none d-xl-inline"><?= e($settings['announcement_text']) ?></span>
                <div>
                    <a class="text-light me-2" href="https://facebook.com" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f fa-sm fa-fw"></i></a>
                    <a class="text-light me-2" href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram"><i class="fab fa-instagram fa-sm fa-fw"></i></a>
                    <a class="text-light me-2" href="https://twitter.com" target="_blank" rel="noopener" aria-label="Twitter"><i class="fab fa-twitter fa-sm fa-fw"></i></a>
                    <a class="text-light" href="https://linkedin.com" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fab fa-linkedin fa-sm fa-fw"></i></a>
                </div>
            </div>
        </div>
    </div>
</nav>
<!-- Close Top Nav -->

<!-- Header -->
<nav class="navbar navbar-expand-lg navbar-light bv-navbar shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="navbar-brand logo h1 align-self-center mb-0" href="<?= e(url('index.php')) ?>">
            BuyVerse<span class="logo-dot">.lk</span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#templatemo_main_nav" aria-controls="templatemo_main_nav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="align-self-center collapse navbar-collapse flex-fill d-lg-flex justify-content-lg-between" id="templatemo_main_nav">
            <div class="flex-fill">
                <ul class="nav navbar-nav d-flex justify-content-center mx-lg-auto gap-lg-2">
                    <li class="nav-item">
                        <a class="nav-link <?= $currentScript === 'index.php' ? 'active' : '' ?>" href="<?= e(url('index.php')) ?>">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentScript === 'about.php' ? 'active' : '' ?>" href="<?= e(url('about.php')) ?>">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= in_array($currentScript, ['shop.php', 'shop-single.php'], true) ? 'active' : '' ?>" href="<?= e(url('shop.php')) ?>">Shop</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentScript === 'contact.php' ? 'active' : '' ?>" href="<?= e(url('contact.php')) ?>">Contact</a>
                    </li>
                    <?php if ($currentUser && $currentUser['role'] === 'customer'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= e(url('customer/dashboard.php')) ?>">My Account</a>
                        </li>
                    <?php elseif ($currentUser && $currentUser['role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= e(url('admin/dashboard.php')) ?>">Admin Panel</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentScript === 'login.php' ? 'active' : '' ?>" href="<?= e(url('login.php')) ?>">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentScript === 'register.php' ? 'active' : '' ?>" href="<?= e(url('register.php')) ?>">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="navbar align-self-center d-flex align-items-center gap-3 mt-3 mt-lg-0">
                <form action="<?= e(url('shop.php')) ?>" method="get" class="d-lg-none flex-grow-1">
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" name="q" placeholder="Search electronics..." value="<?= e($_GET['q'] ?? '') ?>">
                        <button class="btn btn-primary" type="submit" aria-label="Search"><i class="fa fa-search"></i></button>
                    </div>
                </form>

                <a class="nav-icon d-none d-lg-inline text-dark" href="#" data-bs-toggle="modal" data-bs-target="#templatemo_search" title="Search Products" aria-label="Search Products">
                    <i class="fa fa-fw fa-search"></i>
                </a>

                <a class="nav-icon position-relative text-decoration-none text-dark" href="<?= e(url('cart.php')) ?>" title="Shopping Cart" aria-label="Shopping Cart">
                    <i class="fa fa-fw fa-shopping-cart"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary text-white js-cart-badge"><?= $cartCount ?></span>
                </a>

                <?php if ($currentUser): ?>
                    <div class="dropdown">
                        <a class="nav-icon text-decoration-none text-dark dropdown-toggle d-flex align-items-center gap-1" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa fa-fw fa-user-circle"></i>
                            <span class="small fw-semibold d-none d-xl-inline"><?= e(explode(' ', $currentUser['full_name'])[0]) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="userDropdown">
                            <?php if ($currentUser['role'] === 'admin'): ?>
                                <li><a class="dropdown-item" href="<?= e(url('admin/dashboard.php')) ?>"><i class="fa fa-tachometer-alt me-2"></i>Admin Dashboard</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="<?= e(url('admin/logout.php')) ?>"><i class="fa fa-sign-out-alt me-2"></i>Logout</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?= e(url('customer/dashboard.php')) ?>"><i class="fa fa-tachometer-alt me-2"></i>Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?= e(url('customer/orders.php')) ?>"><i class="fa fa-box me-2"></i>My Orders</a></li>
                                <li><a class="dropdown-item" href="<?= e(url('customer/profile.php')) ?>"><i class="fa fa-user-edit me-2"></i>Profile</a></li>
                                <li><a class="dropdown-item" href="<?= e(url('customer/change-password.php')) ?>"><i class="fa fa-key me-2"></i>Change Password</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="<?= e(url('logout.php')) ?>"><i class="fa fa-sign-out-alt me-2"></i>Logout</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php else: ?>
                    <a class="nav-icon position-relative text-decoration-none text-dark" href="<?= e(url('login.php')) ?>" title="Login / Account" aria-label="Login">
                        <i class="fa fa-fw fa-user"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<!-- Close Header -->

<!-- Search Modal -->
<div class="modal fade bg-white" id="templatemo_search" tabindex="-1" role="dialog" aria-labelledby="searchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="w-100 pt-1 mb-4 text-end">
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="<?= e(url('shop.php')) ?>" method="get" class="modal-content modal-body border-0 p-0 shadow-none">
            <h5 class="mb-3 fw-bold text-bv-primary" id="searchModalLabel">Search BuyVerse.lk Electronics</h5>
            <div class="input-group mb-2">
                <input type="text" class="form-control form-control-lg" id="inputModalSearch" name="q" placeholder="Search laptops, monitors, gaming mouse, speakers..." value="<?= e($_GET['q'] ?? '') ?>">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="fa fa-fw fa-search text-white"></i>
                </button>
            </div>
        </form>
    </div>
</div>
