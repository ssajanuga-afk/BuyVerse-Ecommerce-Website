<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';

$pdo = getPDO();
$adminUser = requireAdminLogin($pdo);

$productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$productId) {
    redirect(url('admin/products.php'));
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
$product = $stmt->fetch();
if (!$product) {
    setFlash('warning', 'Product not found.');
    redirect(url('admin/products.php'));
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
$errors = [];

$old = [
    'name'              => $product['name'],
    'category_id'       => (string)$product['category_id'],
    'brand'             => $product['brand'],
    'sku'               => $product['sku'],
    'price'             => (string)$product['price'],
    'offer_price'       => (string)($product['offer_price'] ?? ''),
    'stock'             => (string)$product['stock'],
    'short_description' => $product['short_description'],
    'description'       => $product['description'],
    'specifications'    => (string)($product['specifications'] ?? ''),
    'is_featured'       => (int)$product['is_featured'],
    'is_best_seller'    => (int)$product['is_best_seller'],
    'is_special_offer'  => (int)$product['is_special_offer'],
    'is_active'         => (int)$product['is_active'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    foreach (['name', 'category_id', 'brand', 'sku', 'price', 'offer_price', 'stock', 'short_description', 'description', 'specifications'] as $f) {
        $old[$f] = trim((string)($_POST[$f] ?? ''));
    }
    $old['is_featured'] = !empty($_POST['is_featured']) ? 1 : 0;
    $old['is_best_seller'] = !empty($_POST['is_best_seller']) ? 1 : 0;
    $old['is_special_offer'] = !empty($_POST['is_special_offer']) ? 1 : 0;
    $old['is_active'] = !empty($_POST['is_active']) ? 1 : 0;

    $imageFile = $_FILES['image'] ?? null;
    $errors = validateProductFields($old, $imageFile, false);

    if (empty($errors)) {
        try {
            $imagePath = $product['image'];
            if ($imageFile && ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $imagePath = uploadProductImage($imageFile);
            }

            $upd = $pdo->prepare(
                'UPDATE products
                 SET category_id = ?, name = ?, brand = ?, sku = ?, short_description = ?, description = ?, specifications = ?,
                     price = ?, offer_price = ?, stock = ?, image = ?, is_featured = ?, is_best_seller = ?, is_special_offer = ?, is_active = ?
                 WHERE id = ?'
            );
            $upd->execute([
                (int)$old['category_id'],
                $old['name'],
                $old['brand'] ?: 'BuyVerse Tech',
                $old['sku'] ?: $product['sku'],
                $old['short_description'] ?: mb_strimwidth($old['description'], 0, 140, '...'),
                $old['description'],
                $old['specifications'] !== '' ? $old['specifications'] : null,
                (float)$old['price'],
                $old['offer_price'] !== '' ? (float)$old['offer_price'] : null,
                (int)$old['stock'],
                $imagePath,
                $old['is_featured'],
                $old['is_best_seller'],
                $old['is_special_offer'],
                $old['is_active'],
                $productId,
            ]);

            if ($imagePath !== $product['image']) {
                $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = ?')->execute([$productId]);
                $pdo->prepare('INSERT INTO product_images (product_id, image_path, is_primary, sort_order) VALUES (?, ?, 1, 1)')->execute([$productId, $imagePath]);
            }

            setFlash('success', 'Product updated successfully.');
            redirect(url('admin/products.php'));
        } catch (Throwable $e) {
            $errors['general'] = 'Failed to update product: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Edit Product — BuyVerse.lk Admin';
$adminHeading = 'Edit Product';
require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="card border-0 shadow-sm p-4">
    <?php if (isset($errors['general'])): ?>
        <div class="alert alert-danger"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="js-validate" novalidate>
        <?= csrfField() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Product Name <span class="text-danger">*</span></label>
                <input type="text" name="name" data-validate="required" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" value="<?= e($old['name']) ?>" required>
                <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Category <span class="text-danger">*</span></label>
                <select name="category_id" data-validate="required" class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= (string)$cat['id'] === (string)$old['category_id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?><div class="invalid-feedback"><?= e($errors['category_id']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Brand</label>
                <input type="text" name="brand" class="form-control" value="<?= e($old['brand']) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label">SKU</label>
                <input type="text" name="sku" class="form-control" value="<?= e($old['sku']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Price (Rs.) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0.01" name="price" data-validate="price" class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>" value="<?= e($old['price']) ?>" required>
                <?php if (isset($errors['price'])): ?><div class="invalid-feedback"><?= e($errors['price']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Offer Price (Rs.)</label>
                <input type="number" step="0.01" min="0" name="offer_price" class="form-control <?= isset($errors['offer_price']) ? 'is-invalid' : '' ?>" value="<?= e($old['offer_price']) ?>">
                <?php if (isset($errors['offer_price'])): ?><div class="invalid-feedback"><?= e($errors['offer_price']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Stock Quantity <span class="text-danger">*</span></label>
                <input type="number" min="0" step="1" name="stock" data-validate="stock" class="form-control <?= isset($errors['stock']) ? 'is-invalid' : '' ?>" value="<?= e($old['stock']) ?>" required>
                <?php if (isset($errors['stock'])): ?><div class="invalid-feedback"><?= e($errors['stock']) ?></div><?php endif; ?>
            </div>

            <div class="col-12">
                <label class="form-label">Short Summary</label>
                <input type="text" name="short_description" class="form-control" value="<?= e($old['short_description']) ?>">
            </div>

            <div class="col-12">
                <label class="form-label">Description <span class="text-danger">*</span></label>
                <textarea name="description" rows="4" data-validate="required" class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" required><?= e($old['description']) ?></textarea>
                <?php if (isset($errors['description'])): ?><div class="invalid-feedback"><?= e($errors['description']) ?></div><?php endif; ?>
            </div>

            <div class="col-12">
                <label class="form-label">Specifications (Separate with | )</label>
                <input type="text" name="specifications" class="form-control" value="<?= e($old['specifications']) ?>">
            </div>

            <div class="col-md-6">
                <label class="form-label">Replace Image (Optional — JPG/PNG/WEBP, Max 2MB)</label>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" data-validate="image-optional" class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>">
                <?php if (isset($errors['image'])): ?><div class="invalid-feedback"><?= e($errors['image']) ?></div><?php endif; ?>
                <div class="mt-2">
                    <img src="<?= e(url($product['image'])) ?>" alt="" class="rounded border" style="height:70px;object-fit:cover;">
                </div>
            </div>

            <div class="col-md-6 d-flex flex-wrap align-items-center gap-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_featured" id="isFeatured" value="1" <?= $old['is_featured'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="isFeatured">Featured</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_best_seller" id="isBest" value="1" <?= $old['is_best_seller'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="isBest">Best Seller</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_special_offer" id="isOffer" value="1" <?= $old['is_special_offer'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="isOffer">Special Offer</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1" <?= $old['is_active'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="isActive">Active</label>
                </div>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4"><i class="fa fa-save me-1"></i>Update Product</button>
            <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-outline-bv">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
