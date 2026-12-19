<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$pdo = getPDO();
$adminUser = requireAdminLogin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    requireValidCsrf();
    $delId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    if ($delId) {
        try {
            $ordCheck = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
            $ordCheck->execute([$delId]);
            if ((int)$ordCheck->fetchColumn() > 0) {
                // Soft-deactivate if referenced by historical orders so order records stay intact
                $upd = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
                $upd->execute([$delId]);
                setFlash('warning', 'Product has existing order history, so it was archived (deactivated) instead of permanently deleted.');
            } else {
                $del = $pdo->prepare('DELETE FROM products WHERE id = ?');
                $del->execute([$delId]);
                setFlash('success', 'Product deleted successfully.');
            }
        } catch (Throwable $e) {
            setFlash('danger', 'Unable to delete product: ' . $e->getMessage());
        }
    }
    redirect(url('admin/products.php'));
}

$search = trim((string)($_GET['q'] ?? ''));
$catFilter = filter_var($_GET['category'] ?? null, FILTER_VALIDATE_INT);

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.brand LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($catFilter) {
    $where[] = 'p.category_id = ?';
    $params[] = $catFilter;
}

$sql = 'SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY p.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$pageTitle = 'Manage Products — BuyVerse.lk Admin';
$adminHeading = 'Products Management';
require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="get" class="d-flex flex-wrap gap-2">
        <input type="text" name="q" class="form-control" style="width:220px;" placeholder="Search name, SKU, brand..." value="<?= e($search) ?>">
        <select name="category" class="form-select" style="width:180px;">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= $catFilter === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline-bv">Filter</button>
    </form>
    <a href="<?= e(url('admin/add-product.php')) ?>" class="btn btn-primary">
        <i class="fa fa-plus me-1"></i>Add New Product
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No products found.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $prod): ?>
                        <tr>
                            <td>
                                <img src="<?= e(url($prod['image'])) ?>" alt="<?= e($prod['name']) ?>" class="rounded" style="width:56px;height:42px;object-fit:cover;">
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($prod['name']) ?></div>
                                <small class="text-muted"><?= e($prod['sku']) ?> &bull; <?= e($prod['brand']) ?></small>
                            </td>
                            <td><?= e($prod['category_name']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e(formatPrice(effectivePrice($prod))) ?></div>
                                <?php if (!empty($prod['offer_price']) && (float)$prod['offer_price'] < (float)$prod['price']): ?>
                                    <small class="text-muted text-decoration-line-through"><?= e(formatPrice($prod['price'])) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= (int)$prod['stock'] <= 5 ? ((int)$prod['stock'] === 0 ? 'bg-danger' : 'bg-warning text-dark') : 'bg-success' ?>">
                                    <?= (int)$prod['stock'] ?>
                                </span>
                            </td>
                            <td>
                                <?= (int)$prod['is_active'] === 1 ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Archived</span>' ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= e(url('admin/edit-product.php?id=' . (int)$prod['id'])) ?>" class="btn btn-sm btn-outline-bv">Edit</a>
                                    <form method="post" action="<?= e(url('admin/products.php')) ?>" onsubmit="return confirm('Delete or archive this product?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="product_id" value="<?= (int)$prod['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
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
