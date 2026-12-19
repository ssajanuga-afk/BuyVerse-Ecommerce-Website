<?php
declare(strict_types=1);

$pageTitle = 'Shopping Cart — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';

$items = getCartItems($pdo, $currentUser ? (int)$currentUser['id'] : null);
$subtotal = 0.0;
foreach ($items as $item) {
    $subtotal += (float)$item['line_total'];
}
$shippingFee = calculateShippingFee($subtotal, $settings);
$total = $subtotal + $shippingFee;
?>

<section class="bg-bv-dark text-white py-4">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h2 mb-1">Your Shopping Cart</h1>
            <p class="small text-light opacity-75 mb-0">Review items, adjust quantities, and proceed to checkout.</p>
        </div>
        <a href="<?= e(url('shop.php')) ?>" class="btn btn-outline-light btn-sm">Continue Shopping</a>
    </div>
</section>

<section class="container py-5">
    <?php if (empty($items)): ?>
        <div class="card border-0 shadow-sm p-5 text-center">
            <i class="fa fa-shopping-cart fa-3x text-muted mb-3"></i>
            <h2 class="h4 text-bv-primary mb-2">Your cart is empty</h2>
            <p class="text-muted mb-4">Discover laptops, monitors, gaming mice, and accessories in our store.</p>
            <div>
                <a href="<?= e(url('shop.php')) ?>" class="btn btn-primary px-4">Browse Products</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Unit Price</th>
                                    <th style="width: 170px;">Quantity</th>
                                    <th>Line Total</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= e(url($item['image'])) ?>" alt="<?= e($item['name']) ?>" class="rounded" style="width:64px;height:48px;object-fit:cover;">
                                                <div>
                                                    <a href="<?= e(url('shop-single.php?id=' . (int)$item['product_id'])) ?>" class="fw-semibold text-dark text-decoration-none">
                                                        <?= e($item['name']) ?>
                                                    </a>
                                                    <div class="small text-muted">
                                                        <?= e($item['category_name']) ?> &bull; Stock: <?= (int)$item['stock'] ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= e(formatPrice($item['unit_price'])) ?></td>
                                        <td>
                                            <form action="<?= e(url('api/cart.php')) ?>" method="post" class="d-flex gap-1 align-items-center">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                                                <input type="number" name="quantity" class="form-control form-control-sm text-center" min="1" max="<?= (int)$item['stock'] ?>" value="<?= (int)$item['quantity'] ?>" style="width:70px;">
                                                <button type="submit" class="btn btn-sm btn-outline-bv" title="Update Quantity">Update</button>
                                            </form>
                                        </td>
                                        <td class="fw-bold text-bv-primary"><?= e(formatPrice($item['line_total'])) ?></td>
                                        <td class="text-end">
                                            <form action="<?= e(url('api/cart.php')) ?>" method="post" class="d-inline">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove item" aria-label="Remove item">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-between align-items-center p-3">
                        <a href="<?= e(url('shop.php')) ?>" class="btn btn-outline-bv btn-sm">
                            <i class="fa fa-arrow-left me-1"></i>Continue Shopping
                        </a>
                        <form action="<?= e(url('api/cart.php')) ?>" method="post">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="clear">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Clear Cart</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-4">
                    <h2 class="h5 text-bv-primary fw-bold mb-3">Order Summary</h2>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-semibold"><?= e(formatPrice($subtotal)) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Delivery Fee</span>
                        <span class="fw-semibold"><?= $shippingFee > 0 ? e(formatPrice($shippingFee)) : '<span class="text-success">FREE</span>' ?></span>
                    </div>
                    <p class="small text-muted mb-3">
                        Free islandwide shipping on orders over <?= e(formatPrice($settings['free_shipping_threshold'])) ?>.
                    </p>
                    <hr>
                    <div class="d-flex justify-content-between mb-4">
                        <span class="h5 fw-bold mb-0">Total</span>
                        <span class="h5 fw-bold text-bv-primary mb-0"><?= e(formatPrice($total)) ?></span>
                    </div>
                    <div class="d-grid">
                        <a href="<?= e(url('checkout.php')) ?>" class="btn btn-primary btn-lg">
                            Proceed to Checkout <i class="fa fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
