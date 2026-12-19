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
    'SELECT o.*, p.id AS payment_id, p.payment_status, p.transaction_ref, p.receipt_path
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.order_number = ? AND o.user_id = ?
     LIMIT 1'
);
$stmt->execute([$orderNumber, (int)$user['id']]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('warning', 'Order confirmation not found.');
    redirect(url('customer/orders.php'));
}

$itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemStmt->execute([(int)$order['id']]);
$orderItems = $itemStmt->fetchAll();

$pageTitle = 'Order Confirmed — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-lg p-4 p-md-5 text-center">
                <div class="mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success text-white" style="width:72px;height:72px;">
                        <i class="fa fa-check fa-2x"></i>
                    </span>
                </div>
                <h1 class="h2 text-bv-primary fw-bold mb-2">Order Placed Successfully!</h1>
                <p class="text-muted mb-4">Thank you for shopping with BuyVerse.lk. Your order has been recorded and is now pending confirmation.</p>

                <div class="bg-light rounded-3 p-3 mb-4 text-start">
                    <div class="row g-2">
                        <div class="col-sm-6"><strong>Order Number:</strong> <?= e($order['order_number']) ?></div>
                        <div class="col-sm-6"><strong>Order Status:</strong> <span class="badge <?= orderStatusBadgeClass($order['order_status']) ?>"><?= e($order['order_status']) ?></span></div>
                        <div class="col-sm-6"><strong>Payment Method:</strong> <?= e($order['payment_method']) ?></div>
                        <div class="col-sm-6"><strong>Payment Status:</strong> <span class="badge <?= paymentStatusBadgeClass((string)($order['payment_status'] ?? 'Pending')) ?>"><?= e($order['payment_status'] ?? 'Pending') ?></span></div>
                        <?php if (!empty($order['transaction_ref'])): ?>
                            <div class="col-sm-6"><strong>Transaction Ref:</strong> <?= e($order['transaction_ref']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($order['receipt_path']) && !empty($order['payment_id'])): ?>
                            <div class="col-sm-6"><strong>Payment Receipt:</strong> <a href="<?= e(url('receipt.php?payment_id=' . (int)$order['payment_id'])) ?>" target="_blank" class="text-bv-primary fw-semibold">View Uploaded Receipt</a></div>
                        <?php endif; ?>
                        <div class="col-12"><strong>Deliver To:</strong> <?= e($order['customer_name']) ?>, <?= e($order['delivery_address']) ?> (<?= e($order['customer_phone']) ?>)</div>
                    </div>
                </div>

                <div class="table-responsive text-start mb-4">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Price</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderItems as $oi): ?>
                                <tr>
                                    <td><?= e($oi['product_name']) ?></td>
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
                                <th colspan="3" class="text-end">Shipping</th>
                                <th class="text-end"><?= e(formatPrice($order['shipping_fee'])) ?></th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end text-bv-primary">Total</th>
                                <th class="text-end text-bv-primary"><?= e(formatPrice($order['total_amount'])) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="<?= e(url('customer/order-details.php?id=' . (int)$order['id'])) ?>" class="btn btn-primary">View Order Details</a>
                    <a href="<?= e(url('shop.php')) ?>" class="btn btn-outline-bv">Continue Shopping</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
