<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$pdo = getPDO();
$adminUser = requireAdminLogin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_active') {
    requireValidCsrf();
    $custId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    if ($custId) {
        $upd = $pdo->prepare("UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = ? AND role = 'customer'");
        $upd->execute([$custId]);
        setFlash('success', 'Customer account status updated.');
    }
    redirect(url('admin/customers.php'));
}

$search = trim((string)($_GET['q'] ?? ''));
$viewId = filter_var($_GET['view'] ?? null, FILTER_VALIDATE_INT);

$where = ["u.role = 'customer'"];
$params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}

$sql = 'SELECT u.*,
        (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count,
        (SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o WHERE o.user_id = u.id AND o.order_status != "Cancelled") AS total_spent
        FROM users u
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY u.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$inspectedCustomer = null;
$inspectedOrders = [];
if ($viewId) {
    $cStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'customer' LIMIT 1");
    $cStmt->execute([$viewId]);
    $inspectedCustomer = $cStmt->fetch();
    if ($inspectedCustomer) {
        $oStmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
        $oStmt->execute([$viewId]);
        $inspectedOrders = $oStmt->fetchAll();
    }
}

$pageTitle = 'Customers — BuyVerse.lk Admin';
$adminHeading = 'Customer Management';
require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="get" class="d-flex gap-2">
        <input type="text" name="q" class="form-control" style="width:260px;" placeholder="Search name, email, phone..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-outline-bv">Search</button>
        <?php if ($search !== ''): ?><a href="<?= e(url('admin/customers.php')) ?>" class="btn btn-outline-secondary">Reset</a><?php endif; ?>
    </form>
</div>

<?php if ($inspectedCustomer): ?>
    <div class="card border-0 shadow-sm p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="h5 text-bv-primary fw-bold mb-0"><?= e($inspectedCustomer['full_name']) ?> — Order History</h2>
                <small class="text-muted"><?= e($inspectedCustomer['email']) ?> &bull; <?= e($inspectedCustomer['phone']) ?></small>
            </div>
            <a href="<?= e(url('admin/customers.php')) ?>" class="btn btn-sm btn-outline-secondary">Close</a>
        </div>
        <?php if (empty($inspectedOrders)): ?>
            <p class="text-muted mb-0">No orders placed by this customer yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Order #</th><th>Total</th><th>Status</th><th>Date</th><th class="text-end">View</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inspectedOrders as $io): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($io['order_number']) ?></td>
                                <td><?= e(formatPrice($io['total_amount'])) ?></td>
                                <td><span class="badge <?= orderStatusBadgeClass($io['order_status']) ?>"><?= e($io['order_status']) ?></span></td>
                                <td><?= e(date('M d, Y', strtotime($io['created_at']))) ?></td>
                                <td class="text-end"><a href="<?= e(url('admin/order-details.php?id=' . (int)$io['id'])) ?>" class="btn btn-sm btn-outline-bv">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>Orders</th>
                    <th>Total Spent</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No customers found.</td></tr>
                <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($c['full_name']) ?></div>
                                <small class="text-muted"><?= e($c['email']) ?></small>
                            </td>
                            <td><?= e($c['phone']) ?></td>
                            <td><?= (int)$c['order_count'] ?></td>
                            <td><?= e(formatPrice($c['total_spent'])) ?></td>
                            <td><?= (int)$c['is_active'] === 1 ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Disabled</span>' ?></td>
                            <td class="small"><?= e(date('M d, Y', strtotime($c['created_at']))) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= e(url('admin/customers.php?view=' . (int)$c['id'])) ?>" class="btn btn-sm btn-outline-bv">Orders</a>
                                    <form method="post" onsubmit="return confirm('Toggle account status for this customer?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="toggle_active">
                                        <input type="hidden" name="user_id" value="<?= (int)$c['id'] ?>">
                                        <button type="submit" class="btn btn-sm <?= (int)$c['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                            <?= (int)$c['is_active'] === 1 ? 'Disable' : 'Enable' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
