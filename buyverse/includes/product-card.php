<?php
/**
 * Reusable Product Card Component
 * Expects $product array with id, name, slug, brand, category_name, price, offer_price, stock, image, avg_rating, review_count
 */
declare(strict_types=1);

$inStock = (int)$product['stock'] > 0;
$hasOffer = !empty($product['offer_price']) && (float)$product['offer_price'] > 0 && (float)$product['offer_price'] < (float)$product['price'];
$avgRating = round((float)($product['avg_rating'] ?? 5), 1);
$revCount = (int)($product['review_count'] ?? 0);
$prodUrl = url('shop-single.php?id=' . (int)$product['id']);
?>
<div class="bv-product-card">
    <div class="bv-product-img-wrap">
        <a href="<?= e($prodUrl) ?>">
            <img src="<?= e(url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
        </a>
        <?php if ($hasOffer): ?>
            <?php $pct = (int)round((1 - ((float)$product['offer_price'] / (float)$product['price'])) * 100); ?>
            <span class="bv-badge-offer">-<?= $pct ?>% OFF</span>
        <?php endif; ?>
        <?php if ($inStock): ?>
            <span class="bv-badge-stock badge bg-success">In Stock (<?= (int)$product['stock'] ?>)</span>
        <?php else: ?>
            <span class="bv-badge-stock badge bg-danger">Out of Stock</span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="small text-muted text-uppercase fw-semibold"><?= e($product['category_name'] ?? '') ?></span>
            <span class="small text-muted"><?= e($product['brand'] ?? '') ?></span>
        </div>
        <a href="<?= e($prodUrl) ?>" class="bv-product-title mb-2"><?= e($product['name']) ?></a>
        <p class="small text-muted mb-3 flex-grow-1"><?= e(mb_strimwidth((string)($product['short_description'] ?? ''), 0, 88, '...')) ?></p>
        <div class="d-flex align-items-center justify-content-between mb-2">
            <div>
                <?php for ($s = 1; $s <= 5; $s++): ?>
                    <i class="fa fa-star small <?= $s <= round($avgRating) ? 'text-warning' : 'text-secondary opacity-25' ?>"></i>
                <?php endfor; ?>
                <span class="small text-muted ms-1">(<?= $revCount ?>)</span>
            </div>
        </div>
        <div class="d-flex align-items-baseline justify-content-between mb-3">
            <div>
                <span class="bv-price"><?= e(formatPrice(effectivePrice($product))) ?></span>
                <?php if ($hasOffer): ?>
                    <div class="bv-old-price"><?= e(formatPrice($product['price'])) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="d-flex gap-2 mt-auto">
            <a href="<?= e($prodUrl) ?>" class="btn btn-outline-bv btn-sm flex-grow-1">Details</a>
            <?php if ($inStock): ?>
                <form action="<?= e(url('api/cart.php')) ?>" method="post" class="js-add-to-cart-form flex-grow-1 d-grid">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa fa-cart-plus me-1"></i>Add
                    </button>
                </form>
            <?php else: ?>
                <button type="button" class="btn btn-secondary btn-sm flex-grow-1" disabled>Sold Out</button>
            <?php endif; ?>
        </div>
    </div>
</div>
