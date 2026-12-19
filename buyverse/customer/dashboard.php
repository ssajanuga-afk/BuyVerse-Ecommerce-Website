<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = getPDO();
$user = requireCustomerLogin($pdo);

$statsStmt = $pdo->prepare(
    'SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(CASE WHEN order_status != "Cancelled" THEN total_amount ELSE 0 END), 0) AS total_spent,
        SUM(CASE WHEN order_status = "Delivered" THEN 1 ELSE 0 END) AS delivered_orders,
        SUM(CASE WHEN order_status IN ("Pending", "Confirmed", "Processing", "Shipped") THEN 1 ELSE 0 END) AS active_orders
     FROM orders
     WHERE user_id = ?'
);
$statsStmt->execute([(int)$user['id']]);
$stats = $statsStmt->fetch();

$recentStmt = $pdo->prepare(
    'SELECT o.*, p.payment_status,
        (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.user_id = ?
     ORDER BY o.created_at DESC
     LIMIT 5'
);
$recentStmt->execute([(int)$user['id']]);
$recentOrders = $recentStmt->fetchAll();

$pageTitle = 'Customer Dashboard — BuyVerse.lk';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="bv-dashboard-banner">
    <div class="container">
        <h1 class="h2 fw-bold mb-1">Welcome back, <?= e($user['full_name']) ?>!</h1>
        <p class="small text-light opacity-75 mb-0">
            <i class="fa fa-clock me-1"></i>
            Last login: <?= $user['last_login_at'] ? e(date('M d, Y h:i A', strtotime($user['last_login_at']))) : 'Just now' ?>
        </p>
    </div>
</section>

<section class="container py-5">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php include __DIR__ . '/../includes/customer-nav.php'; ?>
        </div>

        <div class="col-lg-9">
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="bv-stat-card">
                        <div class="stat-value"><?= (int)$stats['total_orders'] ?></div>
                        <div class="stat-label">Total Orders</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="bv-stat-card">
                        <div class="stat-value"><?= (int)$stats['active_orders'] ?></div>
                        <div class="stat-label">In Progress</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="bv-stat-card">
                        <div class="stat-value"><?= (int)$stats['delivered_orders'] ?></div>
                        <div class="stat-label">Delivered</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="bv-stat-card">
                        <div class="stat-value" style="font-size:1.2rem !important;"><?= e(formatPrice($stats['total_spent'])) ?></div>
                        <div class="stat-label">Total Spent</div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h2 class="h5 text-bv-primary fw-bold mb-0"><i class="fa fa-history me-2"></i>Recent Orders</h2>
                    <a href="<?= e(url('customer/orders.php')) ?>" class="btn btn-sm btn-outline-bv">View All Orders</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentOrders)): ?>
                        <div class="p-4 text-center text-muted">
                            You haven't placed any orders yet. <a href="<?= e(url('shop.php')) ?>">Start shopping</a>!
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Date</th>
                                        <th>Items</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th class="text-end">Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentOrders as $ord): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= e($ord['order_number']) ?></td>
                                            <td><?= e(date('M d, Y', strtotime($ord['created_at']))) ?></td>
                                            <td><?= (int)$ord['item_count'] ?></td>
                                            <td class="fw-semibold"><?= e(formatPrice($ord['total_amount'])) ?></td>
                                            <td><span class="badge <?= orderStatusBadgeClass($ord['order_status']) ?>"><?= e($ord['order_status']) ?></span></td>
                                            <td class="text-end">
                                                <a href="<?= e(url('customer/order-details.php?id=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-outline-bv">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card border-0 shadow-sm p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h3 class="h5 text-bv-primary fw-bold mb-1">Account Overview</h3>
                        <p class="small text-muted mb-0">
                            Phone: <strong><?= e($user['phone']) ?></strong> &bull;
                            Delivery Address: <strong><?= !empty($user['address']) ? e($user['address']) : 'Not saved yet' ?></strong>
                        </p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= e(url('customer/profile.php')) ?>" class="btn btn-sm btn-primary">Edit Profile</a>
                        <a href="<?= e(url('customer/change-password.php')) ?>" class="btn btn-sm btn-outline-bv">Change Password</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
