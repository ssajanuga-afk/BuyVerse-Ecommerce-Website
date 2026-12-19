<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/payment.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = getPDO();
$user = requireCustomerLogin($pdo);

$orderId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$orderId) {
    redirect(url('customer/orders.php'));
}

$stmt = $pdo->prepare(
    'SELECT o.*, p.id AS payment_id, p.payment_status, p.transaction_ref, p.receipt_path, p.paid_at
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.id = ? AND o.user_id = ?
     LIMIT 1'
);
$stmt->execute([$orderId, (int)$user['id']]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('danger', 'Order not found or access denied.');
    redirect(url('customer/orders.php'));
}

$itemsStmt = $pdo->prepare(
    'SELECT oi.*, pr.image
     FROM order_items oi
     LEFT JOIN products pr ON pr.id = oi.product_id
     WHERE oi.order_id = ?'
);
$itemsStmt->execute([(int)$order['id']]);
$orderItems = $itemsStmt->fetchAll();

$pageTitle = 'Order ' . $order['order_number'] . ' — BuyVerse.lk';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="bv-dashboard-banner">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h2 fw-bold mb-0">Order #<?= e($order['order_number']) ?></h1>
            <p class="small text-light opacity-75 mb-0">Placed on <?= e(date('M d, Y h:i A', strtotime($order['created_at']))) ?></p>
        </div>
        <a href="<?= e(url('customer/orders.php')) ?>" class="btn btn-outline-light btn-sm">Back to Orders</a>
    </div>
</section>

<section class="container py-5">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php include __DIR__ . '/../includes/customer-nav.php'; ?>
        </div>

        <div class="col-lg-9">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm p-3 h-100">
                        <h3 class="h6 text-bv-primary fw-bold mb-2">Delivery Information</h3>
                        <p class="mb-1"><strong><?= e($order['customer_name']) ?></strong></p>
                        <p class="mb-1 small"><?= e($order['delivery_address']) ?></p>
                        <p class="mb-1 small">Phone: <?= e($order['customer_phone']) ?></p>
                        <p class="mb-0 small">Email: <?= e($order['customer_email']) ?></p>
                        <?php if (!empty($order['notes'])): ?>
                            <p class="mt-2 mb-0 small text-muted">Notes: <?= e($order['notes']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm p-3 h-100">
                        <h3 class="h6 text-bv-primary fw-bold mb-2">Status &amp; Payment</h3>
                        <p class="mb-2">Order Status: <span class="badge <?= orderStatusBadgeClass($order['order_status']) ?>"><?= e($order['order_status']) ?></span></p>
                        <p class="mb-2">Payment Method: <strong><?= e($order['payment_method']) ?></strong></p>
                        <p class="mb-2">Payment Status: <span class="badge <?= paymentStatusBadgeClass((string)($order['payment_status'] ?? 'Pending')) ?>"><?= e($order['payment_status'] ?? 'Pending') ?></span></p>
                        <?php if (!empty($order['transaction_ref'])): ?>
                            <p class="mb-2 small">Transaction Ref: <code><?= e($order['transaction_ref']) ?></code></p>
                        <?php endif; ?>
                        <?php if (!empty($order['receipt_path']) && !empty($order['payment_id'])): ?>
                            <p class="mb-2 small"><a href="<?= e(url('receipt.php?payment_id=' . (int)$order['payment_id'])) ?>" target="_blank" class="text-bv-primary fw-semibold"><i class="fa fa-file-invoice me-1"></i>View Payment Receipt</a></p>
                        <?php endif; ?>
                        <?php if (in_array($order['payment_method'], ['Visa Card', 'MasterCard'], true) && ($order['payment_status'] ?? 'Pending') === 'Pending' && isCardGatewayConfigured()): ?>
                            <a href="<?= e(url('payment-gateway.php?order=' . urlencode($order['order_number']))) ?>" class="btn btn-sm btn-primary mt-1">Complete Card Payment</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h5 text-bv-primary fw-bold mb-0">Order Items</h2>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderItems as $oi): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if (!empty($oi['image'])): ?>
                                                <img src="<?= e(url($oi['image'])) ?>" alt="" style="width:44px;height:36px;object-fit:cover;" class="rounded">
                                            <?php endif; ?>
                                            <span><?= e($oi['product_name']) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-center"><?= (int)$oi['quantity'] ?></td>
                                    <td class="text-end"><?= e(formatPrice($oi['unit_price'])) ?></td>
                                    <td class="text-end fw-semibold"><?= e(formatPrice($oi['line_total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Subtotal</th>
                                <th class="text-end"><?= e(formatPrice($order['subtotal'])) ?></th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">Delivery Fee</th>
                                <th class="text-end"><?= e(formatPrice($order['shipping_fee'])) ?></th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end text-bv-primary">Total Amount</th>
                                <th class="text-end text-bv-primary"><?= e(formatPrice($order['total_amount'])) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
