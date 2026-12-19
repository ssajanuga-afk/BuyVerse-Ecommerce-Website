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
    'SELECT o.*, p.payment_status, p.transaction_ref
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.order_number = ? AND o.user_id = ?
     LIMIT 1'
);
$stmt->execute([$orderNumber, (int)$user['id']]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('warning', 'Order not found.');
    redirect(url('customer/orders.php'));
}

$payStatus = (string)($order['payment_status'] ?? 'Pending');
if ($payStatus === 'Paid') {
    redirect(url('order-success.php?order=' . urlencode($orderNumber)));
}

$pageTitle = ($payStatus === 'Failed' ? 'Payment Failed' : 'Payment Verification Pending') . ' — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-lg p-4 p-md-5 text-center">
                <?php if ($payStatus === 'Failed'): ?>
                    <div class="mb-3 text-danger">
                        <i class="fa fa-exclamation-circle fa-3x"></i>
                    </div>
                    <h1 class="h3 text-danger fw-bold mb-2">Card Payment Failed or Declined</h1>
                    <p class="text-muted mb-4">
                        The payment gateway reported that the transaction for order <strong><?= e($order['order_number']) ?></strong> was not completed. No funds were captured.
                    </p>
                <?php else: ?>
                    <div class="mb-3 text-warning">
                        <i class="fa fa-hourglass-half fa-3x"></i>
                    </div>
                    <h1 class="h3 text-bv-primary fw-bold mb-2">Awaiting Gateway Confirmation</h1>
                    <p class="text-muted mb-4">
                        Your order <strong><?= e($order['order_number']) ?></strong> has been recorded. Payment confirmation is only marked
                        <strong>Paid</strong> once the payment gateway verifies the transaction via webhook notification.
                    </p>
                <?php endif; ?>

                <div class="bg-light rounded p-3 mb-4 text-start small">
                    <div><strong>Order Number:</strong> <?= e($order['order_number']) ?></div>
                    <div><strong>Payment Method:</strong> <?= e($order['payment_method']) ?></div>
                    <div><strong>Current Payment Status:</strong> <span class="badge <?= paymentStatusBadgeClass($payStatus) ?>"><?= e($payStatus) ?></span></div>
                    <?php if (!empty($order['transaction_ref'])): ?>
                        <div><strong>Transaction ID:</strong> <code><?= e($order['transaction_ref']) ?></code></div>
                    <?php endif; ?>
                </div>

                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <?php if ($order['order_status'] !== 'Cancelled'): ?>
                        <a href="<?= e(url('payment-gateway.php?order=' . urlencode($order['order_number']))) ?>" class="btn btn-primary">Retry Card Payment</a>
                    <?php endif; ?>
                    <a href="<?= e(url('customer/order-details.php?id=' . (int)$order['id'])) ?>" class="btn btn-outline-bv">View Order Status</a>
                    <a href="<?= e(url('shop.php')) ?>" class="btn btn-outline-secondary">Continue Shopping</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
