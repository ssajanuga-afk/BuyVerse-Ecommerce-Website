<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = getPDO();
$user = requireCustomerLogin($pdo);

$stmt = $pdo->prepare(
    'SELECT o.*, p.payment_status,
        (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.user_id = ?
     ORDER BY o.created_at DESC'
);
$stmt->execute([(int)$user['id']]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders — BuyVerse.lk';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="bv-dashboard-banner">
    <div class="container">
        <h1 class="h2 fw-bold mb-0">Order History</h1>
    </div>
</section>

<section class="container py-5">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php include __DIR__ . '/../includes/customer-nav.php'; ?>
        </div>

        <div class="col-lg-9">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h5 text-bv-primary fw-bold mb-0">All Orders (<?= count($orders) ?>)</h2>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($orders)): ?>
                        <div class="p-5 text-center text-muted">
                            You have not placed any orders yet. <a href="<?= e(url('shop.php')) ?>">Explore the store</a>.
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
                                        <th>Order Status</th>
                                        <th>Payment</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $ord): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= e($ord['order_number']) ?></td>
                                            <td><?= e(date('M d, Y', strtotime($ord['created_at']))) ?></td>
                                            <td><?= (int)$ord['item_count'] ?></td>
                                            <td class="fw-semibold"><?= e(formatPrice($ord['total_amount'])) ?></td>
                                            <td><span class="badge <?= orderStatusBadgeClass($ord['order_status']) ?>"><?= e($ord['order_status']) ?></span></td>
                                            <td><span class="badge <?= paymentStatusBadgeClass((string)($ord['payment_status'] ?? 'Pending')) ?>"><?= e($ord['payment_status'] ?? 'Pending') ?></span></td>
                                            <td class="text-end">
                                                <a href="<?= e(url('customer/order-details.php?id=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-outline-bv">Details</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
