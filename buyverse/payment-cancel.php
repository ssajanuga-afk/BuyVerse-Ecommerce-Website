<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = getPDO();
$user = requireCustomerLogin($pdo);

$orderNumber = trim((string)($_GET['order'] ?? ''));
if ($orderNumber === '') {
    redirect(url('customer/orders.php'));
}

$stmt = $pdo->prepare(
    'SELECT o.*, p.payment_status
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.order_number = ? AND o.user_id = ?
     LIMIT 1'
);
$stmt->execute([$orderNumber, (int)$user['id']]);
$order = $stmt->fetch();

if (!$order) {
    redirect(url('customer/orders.php'));
}

$pageTitle = 'Payment Cancelled — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-lg p-4 p-md-5 text-center">
                <div class="mb-3 text-danger">
                    <i class="fa fa-times-circle fa-3x"></i>
                </div>
                <h1 class="h3 text-bv-primary fw-bold mb-2">Card Payment Cancelled</h1>
                <p class="text-muted mb-4">
                    The card payment for order <strong><?= e($order['order_number']) ?></strong> was cancelled before completion. No payment was captured.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <?php if (($order['payment_status'] ?? 'Pending') === 'Pending'): ?>
                        <a href="<?= e(url('payment-gateway.php?order=' . urlencode($order['order_number']))) ?>" class="btn btn-primary">Retry Card Payment</a>
                    <?php endif; ?>
                    <a href="<?= e(url('customer/order-details.php?id=' . (int)$order['id'])) ?>" class="btn btn-outline-bv">View Order</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
