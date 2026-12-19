<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$pdo = getPDO();
$adminUser = requireAdminLogin($pdo);

$errors = [];
$editCat = null;

if (isset($_GET['edit'])) {
    $eid = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($eid) {
        $s = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
        $s->execute([$eid]);
        $editCat = $s->fetch();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $catId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') < 2) {
            $errors['name'] = 'Category name is required (min 2 chars).';
        }

        if (empty($errors)) {
            $slug = uniqueSlug($pdo, 'categories', slugify($name), $catId ?: null);
            if ($catId) {
                $upd = $pdo->prepare('UPDATE categories SET name = ?, slug = ?, description = ?, is_active = ? WHERE id = ?');
                $upd->execute([$name, $slug, $description, $isActive, $catId]);
                setFlash('success', 'Category updated successfully.');
            } else {
                $ins = $pdo->prepare('INSERT INTO categories (name, slug, description, image, is_active) VALUES (?, ?, ?, ?, ?)');
                $ins->execute([$name, $slug, $description, 'assets/img/products/cat-laptops.svg', $isActive]);
                setFlash('success', 'Category created successfully.');
            }
            redirect(url('admin/categories.php'));
        }
    }

    if ($action === 'delete') {
        $delId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
        if ($delId) {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
            $chk->execute([$delId]);
            if ((int)$chk->fetchColumn() > 0) {
                setFlash('danger', 'Cannot delete category while products are assigned to it.');
            } else {
                $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$delId]);
                setFlash('success', 'Category deleted.');
            }
        }
        redirect(url('admin/categories.php'));
    }
}

$categories = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
     FROM categories c ORDER BY c.id ASC'
)->fetchAll();

$pageTitle = 'Categories — BuyVerse.lk Admin';
$adminHeading = 'Category Management';
require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm p-4">
            <h2 class="h5 text-bv-primary fw-bold mb-3"><?= $editCat ? 'Edit Category' : 'Add Category' ?></h2>
            <form method="post" class="js-validate" novalidate>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="save">
                <?php if ($editCat): ?>
                    <input type="hidden" name="category_id" value="<?= (int)$editCat['id'] ?>">
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label">Category Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" data-validate="required" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" value="<?= e($editCat['name'] ?? '') ?>" required>
                    <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" rows="3" class="form-control"><?= e($editCat['description'] ?? '') ?></textarea>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="is_active" id="catActive" value="1" <?= !isset($editCat) || (int)$editCat['is_active'] === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="catActive">Active</label>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?= $editCat ? 'Update' : 'Add Category' ?></button>
                    <?php if ($editCat): ?>
                        <a href="<?= e(url('admin/categories.php')) ?>" class="btn btn-outline-bv">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Slug</th>
                            <th>Products</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($cat['name']) ?></td>
                                <td class="small text-muted"><?= e($cat['slug']) ?></td>
                                <td><span class="badge bg-light text-dark"><?= (int)$cat['product_count'] ?></span></td>
                                <td><?= (int)$cat['is_active'] === 1 ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Hidden</span>' ?></td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="<?= e(url('admin/categories.php?edit=' . (int)$cat['id'])) ?>" class="btn btn-sm btn-outline-bv">Edit</a>
                                        <form method="post" onsubmit="return confirm('Delete this category?');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" <?= (int)$cat['product_count'] > 0 ? 'disabled title="Has assigned products"' : '' ?>>Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
