<?php
declare(strict_types=1);

$pageTitle = 'Admin Dashboard — BuyVerse.lk';
$adminHeading = 'Dashboard Overview';
require_once __DIR__ . '/../includes/admin-header.php';

$lowThreshold = (int)($settings['low_stock_threshold'] ?? 5);

$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'Pending'")->fetchColumn();
$totalRevenue = (float)$pdo->query(
    "SELECT COALESCE(SUM(o.total_amount), 0)
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.order_status != 'Cancelled' AND (p.payment_status = 'Paid' OR o.order_status = 'Delivered')"
)->fetchColumn();

$recentOrders = $pdo->query(
    'SELECT o.*, p.payment_status
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     ORDER BY o.created_at DESC
     LIMIT 6'
)->fetchAll();

$recentCustomers = $pdo->query(
    "SELECT id, full_name, email, phone, created_at
     FROM users
     WHERE role = 'customer'
     ORDER BY created_at DESC
     LIMIT 5"
)->fetchAll();

$lowStockStmt = $pdo->prepare(
    'SELECT p.id, p.name, p.sku, p.stock, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.stock <= ?
     ORDER BY p.stock ASC, p.id ASC
     LIMIT 8'
);
$lowStockStmt->execute([$lowThreshold]);
$lowStockProducts = $lowStockStmt->fetchAll();
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-2 col-md-4">
        <div class="bv-stat-card">
            <div class="stat-value"><?= $totalCustomers ?></div>
            <div class="stat-label">Total Customers</div>
        </div>
    </div>
    <div class="col-6 col-xl-2 col-md-4">
        <div class="bv-stat-card">
            <div class="stat-value"><?= $totalProducts ?></div>
            <div class="stat-label">Total Products</div>
        </div>
    </div>
    <div class="col-6 col-xl-2 col-md-4">
        <div class="bv-stat-card">
            <div class="stat-value"><?= $totalOrders ?></div>
            <div class="stat-label">Total Orders</div>
        </div>
    </div>
    <div class="col-6 col-xl-2 col-md-4">
        <div class="bv-stat-card">
            <div class="stat-value text-warning"><?= $pendingOrders ?></div>
            <div class="stat-label">Pending Orders</div>
        </div>
    </div>
    <div class="col-12 col-xl-4 col-md-8">
        <div class="bv-stat-card">
            <div class="stat-value text-success"><?= e(formatPrice($totalRevenue)) ?></div>
            <div class="stat-label">Total Revenue (Paid / Delivered)</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Orders -->
    <div class="col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h2 class="h6 text-bv-primary fw-bold mb-0"><i class="fa fa-shopping-bag me-2"></i>Recent Orders</h2>
                <a href="<?= e(url('admin/orders.php')) ?>" class="btn btn-sm btn-outline-bv">All Orders</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th class="text-end">View</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentOrders)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No orders placed yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentOrders as $ord): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($ord['order_number']) ?></td>
                                    <td><?= e($ord['customer_name']) ?></td>
                                    <td><?= e(formatPrice($ord['total_amount'])) ?></td>
                                    <td><span class="badge <?= orderStatusBadgeClass($ord['order_status']) ?>"><?= e($ord['order_status']) ?></span></td>
                                    <td><span class="badge <?= paymentStatusBadgeClass((string)($ord['payment_status'] ?? 'Pending')) ?>"><?= e($ord['payment_status'] ?? 'Pending') ?></span></td>
                                    <td class="text-end">
                                        <a href="<?= e(url('admin/order-details.php?id=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-outline-bv">Manage</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Low Stock Products -->
    <div class="col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h2 class="h6 text-danger fw-bold mb-0"><i class="fa fa-exclamation-triangle me-2"></i>Low-Stock Products (&le; <?= $lowThreshold ?>)</h2>
                <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-sm btn-outline-bv">Inventory</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th class="text-end">Edit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lowStockProducts)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">All products are well stocked.</td></tr>
                        <?php else: ?>
                            <?php foreach ($lowStockProducts as $lp): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($lp['name']) ?></div>
                                        <small class="text-muted"><?= e($lp['sku']) ?></small>
                                    </td>
                                    <td><?= e($lp['category_name']) ?></td>
                                    <td><span class="badge <?= (int)$lp['stock'] === 0 ? 'bg-danger' : 'bg-warning text-dark' ?>"><?= (int)$lp['stock'] ?></span></td>
                                    <td class="text-end">
                                        <a href="<?= e(url('admin/edit-product.php?id=' . (int)$lp['id'])) ?>" class="btn btn-sm btn-outline-bv">Restock</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Customers -->
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h2 class="h6 text-bv-primary fw-bold mb-0"><i class="fa fa-users me-2"></i>Recent Customers</h2>
                <a href="<?= e(url('admin/customers.php')) ?>" class="btn btn-sm btn-outline-bv">Manage Customers</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentCustomers)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">No registered customers yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentCustomers as $cust): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($cust['full_name']) ?></td>
                                    <td><?= e($cust['email']) ?></td>
                                    <td><?= e($cust['phone']) ?></td>
                                    <td><?= e(date('M d, Y', strtotime($cust['created_at']))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
