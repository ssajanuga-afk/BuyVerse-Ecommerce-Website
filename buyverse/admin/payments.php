<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$pdo = getPDO();
$adminUser = requireAdminLogin($pdo);

$validStatuses = ['Pending', 'Paid', 'Failed', 'Refunded'];
$validMethods = ['Cash on Delivery', 'Visa Card', 'MasterCard', 'Bank Transfer'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $payId = filter_var($_POST['payment_id'] ?? null, FILTER_VALIDATE_INT);
    $status = (string)($_POST['payment_status'] ?? '');
    if ($payId && in_array($status, $validStatuses, true)) {
        $paidAtSql = $status === 'Paid' ? 'COALESCE(paid_at, NOW())' : 'NULL';
        $upd = $pdo->prepare("UPDATE payments SET payment_status = ?, paid_at = {$paidAtSql} WHERE id = ?");
        $upd->execute([$status, $payId]);
        setFlash('success', 'Payment status updated.');
    }
    redirect(url('admin/payments.php'));
}

$methodFilter = trim((string)($_GET['method'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));

$where = ['1=1'];
$params = [];
if ($methodFilter !== '' && in_array($methodFilter, $validMethods, true)) {
    $where[] = 'p.payment_method = ?';
    $params[] = $methodFilter;
}
if ($statusFilter !== '' && in_array($statusFilter, $validStatuses, true)) {
    $where[] = 'p.payment_status = ?';
    $params[] = $statusFilter;
}

$sql = 'SELECT p.*, o.order_number, o.customer_name, o.id AS ord_id
        FROM payments p
        JOIN orders o ON o.id = p.order_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY p.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$pageTitle = 'Payments — BuyVerse.lk Admin';
$adminHeading = 'Payments Management';
require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="get" class="d-flex flex-wrap gap-2">
        <select name="method" class="form-select" style="width:190px;">
            <option value="">All Payment Methods</option>
            <?php foreach ($validMethods as $m): ?>
                <option value="<?= e($m) ?>" <?= $methodFilter === $m ? 'selected' : '' ?>><?= e($m) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="form-select" style="width:160px;">
            <option value="">All Statuses</option>
            <?php foreach ($validStatuses as $st): ?>
                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline-bv">Filter</button>
        <?php if ($methodFilter !== '' || $statusFilter !== ''): ?>
            <a href="<?= e(url('admin/payments.php')) ?>" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Method</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Transaction ID &amp; Receipt</th>
                    <th class="text-end">Update</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No payment records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($payments as $pay): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/order-details.php?id=' . (int)$pay['ord_id'])) ?>" class="fw-semibold text-decoration-none"><?= e($pay['order_number']) ?></a></td>
                            <td><?= e($pay['customer_name']) ?></td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= e($pay['payment_method']) ?></span>
                            </td>
                            <td class="fw-semibold"><?= e(formatPrice($pay['amount'])) ?></td>
                            <td>
                                <span class="badge <?= paymentStatusBadgeClass($pay['payment_status']) ?>"><?= e($pay['payment_status']) ?></span>
                                <?php if (!empty($pay['paid_at'])): ?>
                                    <div class="small text-muted mt-1"><?= e(date('M d, Y H:i', strtotime($pay['paid_at']))) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <div class="text-muted"><?= e($pay['transaction_ref'] ?: '-') ?></div>
                                <?php if (!empty($pay['receipt_path'])): ?>
                                    <a href="<?= e(url('receipt.php?payment_id=' . (int)$pay['id'])) ?>" target="_blank" class="text-bv-primary fw-semibold text-decoration-none">
                                        <i class="fa fa-file-invoice me-1"></i>View Receipt
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <form method="post" class="d-inline-flex gap-1 align-items-center">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="payment_id" value="<?= (int)$pay['id'] ?>">
                                    <select name="payment_status" class="form-select form-select-sm" style="width:120px;">
                                        <?php foreach ($validStatuses as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $pay['payment_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-bv">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
