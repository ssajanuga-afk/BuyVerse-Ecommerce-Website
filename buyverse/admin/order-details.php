<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$pdo = getPDO();
$adminUser = requireAdminLogin($pdo);

$orderId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$orderId) {
    redirect(url('admin/orders.php'));
}

$validOrderStatuses = ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
$validPaymentStatuses = ['Pending', 'Paid', 'Failed', 'Refunded'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $newOrderStatus = (string)($_POST['order_status'] ?? '');
    $newPaymentStatus = (string)($_POST['payment_status'] ?? '');
    $txRef = trim((string)($_POST['transaction_ref'] ?? ''));

    if (!in_array($newOrderStatus, $validOrderStatuses, true) || !in_array($newPaymentStatus, $validPaymentStatuses, true)) {
        setFlash('danger', 'Invalid order or payment status.');
        redirect(url('admin/order-details.php?id=' . $orderId));
    }

    $pdo->beginTransaction();
    try {
        $ordStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
        $ordStmt->execute([$orderId]);
        $currentOrder = $ordStmt->fetch();
        if (!$currentOrder) {
            throw new RuntimeException('Order not found.');
        }

        $oldStatus = $currentOrder['order_status'];
        if ($oldStatus !== 'Cancelled' && $newOrderStatus === 'Cancelled') {
            // Restore stock
            $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
            $items->execute([$orderId]);
            $restock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            foreach ($items->fetchAll() as $it) {
                $restock->execute([(int)$it['quantity'], (int)$it['product_id']]);
            }
        } elseif ($oldStatus === 'Cancelled' && $newOrderStatus !== 'Cancelled') {
            // Re-deduct stock carefully
            $items = $pdo->prepare('SELECT product_id, quantity, product_name FROM order_items WHERE order_id = ?');
            $items->execute([$orderId]);
            $deduct = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            foreach ($items->fetchAll() as $it) {
                $deduct->execute([(int)$it['quantity'], (int)$it['product_id'], (int)$it['quantity']]);
                if ($deduct->rowCount() === 0) {
                    throw new RuntimeException("Insufficient stock to reactivate order for {$it['product_name']}.");
                }
            }
        }

        $updOrd = $pdo->prepare('UPDATE orders SET order_status = ? WHERE id = ?');
        $updOrd->execute([$newOrderStatus, $orderId]);

        $paidAtSql = $newPaymentStatus === 'Paid' ? 'COALESCE(paid_at, NOW())' : 'NULL';
        $updPay = $pdo->prepare("UPDATE payments SET payment_status = ?, transaction_ref = ?, paid_at = {$paidAtSql} WHERE order_id = ?");
        $updPay->execute([$newPaymentStatus, $txRef !== '' ? $txRef : null, $orderId]);

        $pdo->commit();
        setFlash('success', 'Order and payment statuses updated.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        setFlash('danger', $e->getMessage());
    }
    redirect(url('admin/order-details.php?id=' . $orderId));
}

$stmt = $pdo->prepare(
    'SELECT o.*, p.id AS payment_id, p.payment_status, p.transaction_ref, p.receipt_path, p.paid_at, u.full_name AS account_name
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     LEFT JOIN users u ON u.id = o.user_id
     WHERE o.id = ? LIMIT 1'
);
$stmt->execute([$orderId]);
$order = $stmt->fetch();
if (!$order) {
    setFlash('warning', 'Order not found.');
    redirect(url('admin/orders.php'));
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemsStmt->execute([$orderId]);
$orderItems = $itemsStmt->fetchAll();

$pageTitle = 'Order ' . $order['order_number'] . ' — BuyVerse.lk Admin';
$adminHeading = 'Order #' . $order['order_number'];
require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="mb-3">
    <a href="<?= e(url('admin/orders.php')) ?>" class="btn btn-sm btn-outline-bv"><i class="fa fa-arrow-left me-1"></i>Back to Orders</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 text-bv-primary fw-bold mb-0">Order Items</h2>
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
                                <td><?= e($oi['product_name']) ?></td>
                                <td class="text-center"><?= (int)$oi['quantity'] ?></td>
                                <td class="text-end"><?= e(formatPrice($oi['unit_price'])) ?></td>
                                <td class="text-end fw-semibold"><?= e(formatPrice($oi['line_total'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><th colspan="3" class="text-end">Subtotal</th><th class="text-end"><?= e(formatPrice($order['subtotal'])) ?></th></tr>
                        <tr><th colspan="3" class="text-end">Shipping</th><th class="text-end"><?= e(formatPrice($order['shipping_fee'])) ?></th></tr>
                        <tr><th colspan="3" class="text-end text-bv-primary">Total</th><th class="text-end text-bv-primary"><?= e(formatPrice($order['total_amount'])) ?></th></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm p-4">
            <h3 class="h6 text-bv-primary fw-bold mb-3">Customer &amp; Delivery Info</h3>
            <div class="row g-2 small">
                <div class="col-md-6"><strong>Name:</strong> <?= e($order['customer_name']) ?></div>
                <div class="col-md-6"><strong>Email:</strong> <?= e($order['customer_email']) ?></div>
                <div class="col-md-6"><strong>Phone:</strong> <?= e($order['customer_phone']) ?></div>
                <div class="col-md-6"><strong>Placed On:</strong> <?= e(date('M d, Y H:i', strtotime($order['created_at']))) ?></div>
                <div class="col-md-6"><strong>Payment Method:</strong> <?= e($order['payment_method']) ?></div>
                <div class="col-md-6">
                    <strong>Receipt:</strong>
                    <?php if (!empty($order['receipt_path']) && !empty($order['payment_id'])): ?>
                        <a href="<?= e(url('receipt.php?payment_id=' . (int)$order['payment_id'])) ?>" target="_blank" class="text-bv-primary fw-semibold">View Uploaded Receipt</a>
                    <?php else: ?>
                        <span class="text-muted">N/A</span>
                    <?php endif; ?>
                </div>
                <div class="col-12"><strong>Address:</strong> <?= e($order['delivery_address']) ?></div>
                <?php if (!empty($order['notes'])): ?>
                    <div class="col-12"><strong>Notes:</strong> <?= e($order['notes']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm p-4">
            <h2 class="h6 text-bv-primary fw-bold mb-3">Update Status</h2>
            <form method="post">
                <?= csrfField() ?>
                <div class="mb-3">
                    <label class="form-label">Order Status</label>
                    <select name="order_status" class="form-select">
                        <?php foreach ($validOrderStatuses as $st): ?>
                            <option value="<?= e($st) ?>" <?= $order['order_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Payment Status</label>
                    <select name="payment_status" class="form-select">
                        <?php foreach ($validPaymentStatuses as $pst): ?>
                            <option value="<?= e($pst) ?>" <?= ($order['payment_status'] ?? 'Pending') === $pst ? 'selected' : '' ?>><?= e($pst) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="form-label">Payment Reference / Receipt #</label>
                    <input type="text" name="transaction_ref" class="form-control" value="<?= e($order['transaction_ref'] ?? '') ?>" placeholder="Optional reference">
                </div>
                <button type="submit" class="btn btn-primary w-100">Save Updates</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
