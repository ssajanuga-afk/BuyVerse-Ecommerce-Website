<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/validation.php';

$pdo = getPDO();
bootstrapAuth($pdo);

$productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$slug = trim((string)($_GET['slug'] ?? ''));

if ($productId) {
    $stmt = $pdo->prepare(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.id = ? AND p.is_active = 1 LIMIT 1'
    );
    $stmt->execute([$productId]);
} elseif ($slug !== '') {
    $stmt = $pdo->prepare(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.slug = ? AND p.is_active = 1 LIMIT 1'
    );
    $stmt->execute([$slug]);
} else {
    setFlash('warning', 'Please select a product to view details.');
    redirect(url('shop.php'));
}

$product = $stmt->fetch();
if (!$product) {
    setFlash('warning', 'Product not found.');
    redirect(url('shop.php'));
}

$reviewErrors = [];
$reviewComment = '';
$reviewRating = 5;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'submit_review') {
    requireValidCsrf();
    $user = currentUser($pdo);
    if (!$user) {
        setFlash('warning', 'Please login to leave a product review.');
        redirect(url('login.php?redirect=' . urlencode(url('shop-single.php?id=' . (int)$product['id']))));
    }

    $reviewRating = (int)($_POST['rating'] ?? 5);
    $reviewComment = trim((string)($_POST['comment'] ?? ''));

    if ($reviewRating < 1 || $reviewRating > 5) {
        $reviewErrors['rating'] = 'Rating must be between 1 and 5 stars.';
    }
    if (mb_strlen($reviewComment, 'UTF-8') < 5) {
        $reviewErrors['comment'] = 'Review comment must be at least 5 characters.';
    }

    if (empty($reviewErrors)) {
        $ins = $pdo->prepare(
            'INSERT INTO reviews (product_id, user_id, reviewer_name, rating, comment, is_approved)
             VALUES (?, ?, ?, ?, ?, 1)'
        );
        $ins->execute([(int)$product['id'], (int)$user['id'], $user['full_name'], $reviewRating, $reviewComment]);
        setFlash('success', 'Thank you! Your review has been published.');
        redirect(url('shop-single.php?id=' . (int)$product['id'] . '#reviews'));
    }
}

$imgStmt = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC');
$imgStmt->execute([$product['id']]);
$gallery = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
if (empty($gallery)) {
    $gallery = [$product['image']];
}

$revStmt = $pdo->prepare('SELECT * FROM reviews WHERE product_id = ? AND is_approved = 1 ORDER BY created_at DESC');
$revStmt->execute([$product['id']]);
$reviews = $revStmt->fetchAll();

$avgRating = 5.0;
if (!empty($reviews)) {
    $avgRating = round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
}

$relStmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
     COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1), 5) AS avg_rating,
     (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1
     ORDER BY p.id DESC LIMIT 4'
);
$relStmt->execute([$product['category_id'], $product['id']]);
$relatedProducts = $relStmt->fetchAll();

$pageTitle = $product['name'] . ' — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';

$hasOffer = !empty($product['offer_price']) && (float)$product['offer_price'] > 0 && (float)$product['offer_price'] < (float)$product['price'];
$inStock = (int)$product['stock'] > 0;
$specs = array_filter(array_map('trim', explode('|', (string)($product['specifications'] ?? ''))));
?>

<section class="bg-light py-5">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url('shop.php')) ?>">Shop</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url('shop.php?category=' . urlencode($product['category_slug']))) ?>"><?= e($product['category_name']) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($product['name']) ?></li>
            </ol>
        </nav>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm overflow-hidden mb-3 bg-dark">
                    <img class="img-fluid w-100" src="<?= e(url($gallery[0])) ?>" alt="<?= e($product['name']) ?>" id="product-detail" style="max-height:420px;object-fit:contain;">
                </div>
                <?php if (count($gallery) > 1): ?>
                    <div class="row g-2 product-links-wap">
                        <?php foreach ($gallery as $gImg): ?>
                            <div class="col-3">
                                <a href="#" class="d-block border rounded overflow-hidden bg-white">
                                    <img class="img-fluid" src="<?= e(url($gImg)) ?>" alt="Thumbnail" style="height:72px;width:100%;object-fit:cover;">
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-7">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                        <span class="badge bg-bv-primary"><?= e($product['category_name']) ?></span>
                        <span class="small text-muted">SKU: <?= e($product['sku']) ?></span>
                    </div>
                    <h1 class="h2 fw-bold text-dark mb-2"><?= e($product['name']) ?></h1>
                    <p class="small text-muted mb-3">Brand: <strong class="text-dark"><?= e($product['brand']) ?></strong></p>

                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div>
                            <span class="h2 fw-bold text-bv-primary mb-0"><?= e(formatPrice(effectivePrice($product))) ?></span>
                            <?php if ($hasOffer): ?>
                                <span class="text-muted text-decoration-line-through ms-2"><?= e(formatPrice($product['price'])) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($inStock): ?>
                            <span class="badge bg-success">In Stock (<?= (int)$product['stock'] ?> available)</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Out of Stock</span>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                            <i class="fa fa-star <?= $s <= round($avgRating) ? 'text-warning' : 'text-secondary opacity-25' ?>"></i>
                        <?php endfor; ?>
                        <span class="ms-2 small text-muted">Rating <?= number_format($avgRating, 1) ?> | <?= count($reviews) ?> Review<?= count($reviews) === 1 ? '' : 's' ?></span>
                    </div>

                    <p class="text-dark mb-4"><?= nl2br(e($product['description'])) ?></p>

                    <?php if (!empty($specs)): ?>
                        <h6 class="fw-bold text-bv-primary">Specifications</h6>
                        <ul class="list-group list-group-flush mb-4">
                            <?php foreach ($specs as $sp): ?>
                                <li class="list-group-item px-0 py-1 small"><i class="fa fa-check-circle text-bv-primary me-2"></i><?= e($sp) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ($inStock): ?>
                        <form action="<?= e(url('api/cart.php')) ?>" method="post" class="js-add-to-cart-form mt-auto">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">

                            <div class="row align-items-center g-3 mb-3">
                                <div class="col-auto">
                                    <label for="qtyInput" class="form-label mb-0 fw-semibold">Quantity:</label>
                                </div>
                                <div class="col-auto">
                                    <div class="input-group" style="width: 140px;">
                                        <button type="button" class="btn btn-outline-secondary" id="qtyMinus">-</button>
                                        <input type="number" id="qtyInput" name="quantity" class="form-control text-center" value="1" min="1" max="<?= (int)$product['stock'] ?>">
                                        <button type="button" class="btn btn-outline-secondary" id="qtyPlus">+</button>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-2">
                                <div class="col-sm-6 d-grid">
                                    <button type="submit" name="submit_type" value="buy" class="btn btn-accent btn-lg">
                                        <i class="fa fa-bolt me-2"></i>Buy Now
                                    </button>
                                </div>
                                <div class="col-sm-6 d-grid">
                                    <button type="submit" name="submit_type" value="add" class="btn btn-primary btn-lg">
                                        <i class="fa fa-cart-plus me-2"></i>Add to Cart
                                    </button>
                                </div>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-danger mt-auto mb-0">This item is currently out of stock. Check back soon or explore related items below.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Customer Reviews -->
<section class="container py-5" id="reviews">
    <div class="row g-4">
        <div class="col-lg-7">
            <h2 class="h3 text-bv-primary mb-4">Customer Reviews (<?= count($reviews) ?>)</h2>
            <?php if (empty($reviews)): ?>
                <p class="text-muted">No reviews yet. Be the first to review this product!</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($reviews as $rev): ?>
                        <div class="card border-0 shadow-sm p-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong><?= e($rev['reviewer_name']) ?></strong>
                                <span class="small text-muted"><?= e(date('M d, Y', strtotime($rev['created_at']))) ?></span>
                            </div>
                            <div class="mb-2">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <i class="fa fa-star small <?= $s <= (int)$rev['rating'] ? 'text-warning' : 'text-secondary opacity-25' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <p class="mb-0 text-dark"><?= nl2br(e($rev['comment'])) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm p-4">
                <h3 class="h5 text-bv-primary mb-3">Write a Review</h3>
                <?php if ($currentUser): ?>
                    <form action="<?= e(url('shop-single.php?id=' . (int)$product['id'])) ?>" method="post" class="js-validate" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="form_action" value="submit_review">
                        <div class="mb-3">
                            <label for="rating" class="form-label">Rating</label>
                            <select name="rating" id="rating" class="form-select">
                                <?php for ($r = 5; $r >= 1; $r--): ?>
                                    <option value="<?= $r ?>" <?= $reviewRating === $r ? 'selected' : '' ?>><?= $r ?> Star<?= $r > 1 ? 's' : '' ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="comment" class="form-label">Your Review</label>
                            <textarea name="comment" id="comment" rows="4" data-validate="required" data-msg="Please write your review." class="form-control <?= isset($reviewErrors['comment']) ? 'is-invalid' : '' ?>" placeholder="Share your experience with this product..." required><?= e($reviewComment) ?></textarea>
                            <?php if (isset($reviewErrors['comment'])): ?><div class="invalid-feedback"><?= e($reviewErrors['comment']) ?></div><?php endif; ?>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Submit Review</button>
                    </form>
                <?php else: ?>
                    <p class="text-muted small mb-3">Sign in with your customer account to submit a verified product review.</p>
                    <a href="<?= e(url('login.php?redirect=' . urlencode(url('shop-single.php?id=' . (int)$product['id'])))) ?>" class="btn btn-outline-bv w-100">Login to Review</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Related Products -->
<?php if (!empty($relatedProducts)): ?>
<section class="bg-light py-5 border-top">
    <div class="container">
        <h2 class="h3 text-bv-primary mb-4">Related Products</h2>
        <div class="row g-4">
            <?php foreach ($relatedProducts as $product): ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <?php include __DIR__ . '/includes/product-card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php
$maxStock = (int)$product['stock'];
$extraFooterHtml = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
    const qtyInput = document.getElementById('qtyInput');
    const minus = document.getElementById('qtyMinus');
    const plus = document.getElementById('qtyPlus');
    const maxStock = {$maxStock};
    if (qtyInput && minus && plus) {
        minus.addEventListener('click', function () {
            const v = parseInt(qtyInput.value || '1', 10);
            qtyInput.value = Math.max(1, v - 1);
        });
        plus.addEventListener('click', function () {
            const v = parseInt(qtyInput.value || '1', 10);
            qtyInput.value = Math.min(maxStock, v + 1);
        });
    }
});
</script>
HTML;
require_once __DIR__ . '/includes/footer.php';
?>
