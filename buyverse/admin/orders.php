<?php
declare(strict_types=1);

$pageTitle = 'Orders Management — BuyVerse.lk Admin';
$adminHeading = 'Orders Management';
require_once __DIR__ . '/../includes/admin-header.php';

$statusFilter = trim((string)($_GET['status'] ?? ''));
$search = trim((string)($_GET['q'] ?? ''));

$where = ['1=1'];
$params = [];
if ($statusFilter !== '') {
    $where[] = 'o.order_status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[] = '(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ? OR o.customer_phone LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql = 'SELECT o.*, p.payment_status,
        (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
        FROM orders o
        LEFT JOIN payments p ON p.order_id = o.id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY o.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statuses = ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="get" class="d-flex flex-wrap gap-2">
        <input type="text" name="q" class="form-control" style="width:240px;" placeholder="Order #, customer, phone..." value="<?= e($search) ?>">
        <select name="status" class="form-select" style="width:170px;">
            <option value="">All Statuses</option>
            <?php foreach ($statuses as $st): ?>
                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline-bv">Filter</button>
    </form>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Order Status</th>
                    <th>Payment</th>
                    <th>Date</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No orders match your filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($ord['order_number']) ?></td>
                            <td>
                                <div><?= e($ord['customer_name']) ?></div>
                                <small class="text-muted"><?= e($ord['customer_phone']) ?></small>
                            </td>
                            <td><?= (int)$ord['item_count'] ?></td>
                            <td class="fw-semibold"><?= e(formatPrice($ord['total_amount'])) ?></td>
                            <td><span class="badge <?= orderStatusBadgeClass($ord['order_status']) ?>"><?= e($ord['order_status']) ?></span></td>
                            <td><span class="badge <?= paymentStatusBadgeClass((string)($ord['payment_status'] ?? 'Pending')) ?>"><?= e($ord['payment_status'] ?? 'Pending') ?></span></td>
                            <td class="small"><?= e(date('M d, Y H:i', strtotime($ord['created_at']))) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/order-details.php?id=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-primary">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
