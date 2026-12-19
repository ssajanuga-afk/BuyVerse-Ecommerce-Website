<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';

$pdo = getPDO();
$adminUser = requireAdminLogin($pdo);

$categories = $pdo->query('SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name ASC')->fetchAll();

$errors = [];
$old = [
    'name'              => '',
    'category_id'       => '',
    'brand'             => '',
    'sku'               => '',
    'price'             => '',
    'offer_price'       => '',
    'stock'             => '10',
    'short_description' => '',
    'description'       => '',
    'specifications'    => '',
    'is_featured'       => 0,
    'is_best_seller'    => 0,
    'is_special_offer'  => 0,
    'is_active'         => 1,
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
    $errors = validateProductFields($old, $imageFile, true);

    if ($old['brand'] === '') $old['brand'] = 'BuyVerse Tech';
    if ($old['short_description'] === '') {
        $old['short_description'] = mb_strimwidth($old['description'], 0, 140, '...');
    }

    if (empty($errors)) {
        try {
            $imagePath = uploadProductImage($imageFile);
            $slug = uniqueSlug($pdo, 'products', slugify($old['name']));
            $sku = $old['sku'] !== '' ? strtoupper($old['sku']) : 'BV-' . strtoupper(bin2hex(random_bytes(3)));

            $pdo->beginTransaction();
            $ins = $pdo->prepare(
                'INSERT INTO products (category_id, name, slug, sku, brand, short_description, description, specifications, price, offer_price, stock, image, is_featured, is_best_seller, is_special_offer, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                (int)$old['category_id'],
                $old['name'],
                $slug,
                $sku,
                $old['brand'],
                $old['short_description'],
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
            ]);
            $prodId = (int)$pdo->lastInsertId();

            $imgIns = $pdo->prepare('INSERT INTO product_images (product_id, image_path, is_primary, sort_order) VALUES (?, ?, 1, 1)');
            $imgIns->execute([$prodId, $imagePath]);

            $pdo->commit();
            setFlash('success', 'Product "' . $old['name'] . '" added successfully.');
            redirect(url('admin/products.php'));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors['general'] = 'Failed to add product: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Add Product — BuyVerse.lk Admin';
$adminHeading = 'Add New Product';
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
                <input type="text" name="name" data-validate="required" data-msg="Product name is required." class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" value="<?= e($old['name']) ?>" required>
                <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Category <span class="text-danger">*</span></label>
                <select name="category_id" data-validate="required" data-msg="Please select a category." class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= (string)$cat['id'] === (string)$old['category_id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?><div class="invalid-feedback"><?= e($errors['category_id']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Brand</label>
                <input type="text" name="brand" class="form-control" placeholder="e.g., ASUS, Logitech" value="<?= e($old['brand']) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label">SKU (Optional)</label>
                <input type="text" name="sku" class="form-control" placeholder="Auto-generated if empty" value="<?= e($old['sku']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Price (Rs.) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0.01" name="price" data-validate="price" class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>" value="<?= e($old['price']) ?>" required>
                <?php if (isset($errors['price'])): ?><div class="invalid-feedback"><?= e($errors['price']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Offer Price (Rs., Optional)</label>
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
                <input type="text" name="short_description" class="form-control" placeholder="One-line highlight for product cards" value="<?= e($old['short_description']) ?>">
            </div>

            <div class="col-12">
                <label class="form-label">Description <span class="text-danger">*</span></label>
                <textarea name="description" rows="4" data-validate="required" data-msg="Product description is required." class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" required><?= e($old['description']) ?></textarea>
                <?php if (isset($errors['description'])): ?><div class="invalid-feedback"><?= e($errors['description']) ?></div><?php endif; ?>
            </div>

            <div class="col-12">
                <label class="form-label">Specifications (Separate each spec with | )</label>
                <input type="text" name="specifications" class="form-control" placeholder="CPU: Intel i7|RAM: 16GB|SSD: 1TB" value="<?= e($old['specifications']) ?>">
            </div>

            <div class="col-md-6">
                <label class="form-label">Product Image (JPG, JPEG, PNG, WEBP — Max 2MB) <span class="text-danger">*</span></label>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" data-validate="image-required" class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>" required>
                <?php if (isset($errors['image'])): ?><div class="invalid-feedback"><?= e($errors['image']) ?></div><?php endif; ?>
            </div>

            <div class="col-md-6 d-flex flex-wrap align-items-end gap-4 pb-2">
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
            <button type="submit" class="btn btn-primary px-4"><i class="fa fa-save me-1"></i>Save Product</button>
            <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-outline-bv">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
