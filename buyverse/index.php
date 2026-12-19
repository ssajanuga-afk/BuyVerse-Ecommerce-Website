<?php
declare(strict_types=1);

$pageTitle = 'BuyVerse.lk — Electronics & Computer Accessories Sri Lanka';
require_once __DIR__ . '/includes/header.php';

$categories = getActiveCategories($pdo);

$baseSelect = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
    COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1), 5) AS avg_rating,
    (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.is_active = 1';

$featuredProducts = $pdo->query($baseSelect . ' AND p.is_featured = 1 ORDER BY p.id DESC LIMIT 6')->fetchAll();
$latestProducts = $pdo->query($baseSelect . ' ORDER BY p.created_at DESC, p.id DESC LIMIT 4')->fetchAll();
$bestSellers = $pdo->query($baseSelect . ' AND p.is_best_seller = 1 ORDER BY p.id ASC LIMIT 4')->fetchAll();
$specialOffers = $pdo->query($baseSelect . ' AND (p.is_special_offer = 1 OR (p.offer_price IS NOT NULL AND p.offer_price < p.price)) ORDER BY p.id DESC LIMIT 4')->fetchAll();

$reviewsStmt = $pdo->query(
    'SELECT r.*, p.name AS product_name, p.id AS prod_id
     FROM reviews r
     JOIN products p ON p.id = r.product_id
     WHERE r.is_approved = 1
     ORDER BY r.created_at DESC
     LIMIT 3'
);
$homeReviews = $reviewsStmt->fetchAll();
?>

<!-- Start Search Bar Strip -->
<section class="bv-search-strip py-3">
    <div class="container">
        <form action="<?= e(url('shop.php')) ?>" method="get" class="row g-2 align-items-center justify-content-center">
            <div class="col-12 col-md-7 col-lg-6">
                <div class="input-group">
                    <span class="input-group-text bg-white border-0"><i class="fa fa-search text-bv-primary"></i></span>
                    <input type="text" name="q" class="form-control border-0" placeholder="Search laptops, monitors, gaming mouse, speakers, adapters...">
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <select name="category" class="form-select border-0">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2 col-lg-2 d-grid">
                <button type="submit" class="btn btn-accent">Search Store</button>
            </div>
        </form>
    </div>
</section>
<!-- End Search Bar Strip -->

<!-- Start Banner Hero -->
<div id="template-mo-buyverse-hero-carousel" class="carousel slide" data-bs-ride="carousel">
    <ol class="carousel-indicators">
        <li data-bs-target="#template-mo-buyverse-hero-carousel" data-bs-slide-to="0" class="active"></li>
        <li data-bs-target="#template-mo-buyverse-hero-carousel" data-bs-slide-to="1"></li>
        <li data-bs-target="#template-mo-buyverse-hero-carousel" data-bs-slide-to="2"></li>
    </ol>
    <div class="carousel-inner">
        <div class="carousel-item active">
            <div class="container py-5">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6 order-lg-last text-center">
                        <img class="img-fluid bv-hero-img" src="<?= e(url('assets/img/products/laptop-zenbook.svg')) ?>" alt="BuyVerse Laptops">
                    </div>
                    <div class="col-lg-6">
                        <span class="badge bg-info text-dark mb-3 px-3 py-2">Sri Lanka's Tech Destination</span>
                        <h1 class="display-5 fw-bold text-white mb-3">Power Your Passion With Smarter Technology</h1>
                        <p class="lead text-light opacity-75 mb-4">
                            Genuine laptops, 4K monitors, GaN fast adapters, and esports peripherals with islandwide Cash on Delivery and official warranty.
                        </p>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="<?= e(url('shop.php')) ?>" class="btn btn-accent btn-lg px-4">Shop All Products</a>
                            <a href="<?= e(url('shop.php?filter=offers')) ?>" class="btn btn-outline-light btn-lg px-4">View Deals</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="carousel-item">
            <div class="container py-5">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6 order-lg-last text-center">
                        <img class="img-fluid bv-hero-img" src="<?= e(url('assets/img/products/monitor-lg.svg')) ?>" alt="Gaming Monitors & Peripherals">
                    </div>
                    <div class="col-lg-6">
                        <span class="badge bg-warning text-dark mb-3 px-3 py-2">Pro Gaming Gear</span>
                        <h1 class="display-5 fw-bold text-white mb-3">High-Refresh Monitors &amp; Esports Mice</h1>
                        <p class="lead text-light opacity-75 mb-4">
                            Upgrade your desk setup with 180Hz IPS monitors, ultra-lightweight 60g wireless mice, and zero-drift Hall-Effect joysticks.
                        </p>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="<?= e(url('shop.php?category=monitors')) ?>" class="btn btn-accent btn-lg px-4">Browse Monitors</a>
                            <a href="<?= e(url('shop.php?category=gaming-mouse')) ?>" class="btn btn-outline-light btn-lg px-4">Gaming Mice</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="carousel-item">
            <div class="container py-5">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6 order-lg-last text-center">
                        <img class="img-fluid bv-hero-img" src="<?= e(url('assets/img/products/speaker-edifier.svg')) ?>" alt="Studio Audio & Accessories">
                    </div>
                    <div class="col-lg-6">
                        <span class="badge bg-info text-dark mb-3 px-3 py-2">Smart Accessories</span>
                        <h1 class="display-5 fw-bold text-white mb-3">Crystal Audio &amp; GaN Fast Charging</h1>
                        <p class="lead text-light opacity-75 mb-4">
                            Studio bookshelf speakers, portable Bluetooth audio, and 100W GaN multi-port adapters built for modern workflows.
                        </p>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="<?= e(url('shop.php?category=speakers')) ?>" class="btn btn-accent btn-lg px-4">Shop Speakers</a>
                            <a href="<?= e(url('shop.php?category=adapters')) ?>" class="btn btn-outline-light btn-lg px-4">Shop Adapters</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <a class="carousel-control-prev text-decoration-none w-auto ps-3" href="#template-mo-buyverse-hero-carousel" role="button" data-bs-slide="prev">
        <i class="fas fa-chevron-left"></i>
    </a>
    <a class="carousel-control-next text-decoration-none w-auto pe-3" href="#template-mo-buyverse-hero-carousel" role="button" data-bs-slide="next">
        <i class="fas fa-chevron-right"></i>
    </a>
</div>
<!-- End Banner Hero -->

<!-- Start Product Categories -->
<section class="container py-5">
    <div class="row text-center mb-4">
        <div class="col-lg-7 mx-auto">
            <h2 class="h1 text-bv-primary mb-2">Shop by Category</h2>
            <p class="text-muted">Explore our curated range of genuine electronics and computer accessories.</p>
        </div>
    </div>
    <div class="row g-4">
        <?php foreach ($categories as $cat): ?>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="<?= e(url('shop.php?category=' . urlencode($cat['slug']))) ?>" class="text-decoration-none">
                    <div class="bv-category-card">
                        <img src="<?= e(url($cat['image'] ?: 'assets/img/products/cat-laptops.svg')) ?>" alt="<?= e($cat['name']) ?>" class="mb-3">
                        <h3 class="h6 fw-bold text-dark mb-1"><?= e($cat['name']) ?></h3>
                        <span class="small text-bv-primary fw-semibold">Explore <i class="fa fa-arrow-right ms-1"></i></span>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<!-- End Product Categories -->

<!-- Start Featured Products -->
<section class="bg-light py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
            <div>
                <h2 class="h1 text-bv-primary mb-1">Featured Products</h2>
                <p class="text-muted mb-0">Top-rated hardware handpicked by our tech specialists.</p>
            </div>
            <a href="<?= e(url('shop.php')) ?>" class="btn btn-outline-bv mt-2 mt-sm-0">View All Products</a>
        </div>
        <div class="row g-4">
            <?php foreach ($featuredProducts as $product): ?>
                <div class="col-12 col-sm-6 col-lg-4">
                    <?php include __DIR__ . '/includes/product-card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<!-- End Featured Products -->

<!-- Start Trusted Global Brands -->
<?php
$trustedBrands = [
    ['name' => 'Apple',    'file' => 'apple.svg'],
    ['name' => 'Samsung',  'file' => 'samsung.svg'],
    ['name' => 'HP',       'file' => 'hp.svg'],
    ['name' => 'Dell',     'file' => 'dell.svg'],
    ['name' => 'Lenovo',   'file' => 'lenovo.svg'],
    ['name' => 'ASUS',     'file' => 'asus.svg'],
    ['name' => 'Acer',     'file' => 'acer.svg'],
    ['name' => 'Logitech', 'file' => 'logitech.svg'],
];
?>
<section id="trusted-brands" class="bv-brands-section py-5" aria-label="Trusted Global Brands">
    <div class="container py-2">
        <div class="text-center mb-4 pb-2">
            <h2 class="bv-brands-heading mb-3">Trusted Global Brands</h2>
            <p class="bv-brands-subtitle mb-0">
                We partner with globally recognized electronics manufacturers, delivering quality technology products across Sri Lanka.
            </p>
        </div>

        <div class="bv-brands-carousel-wrap">
            <button type="button" class="bv-brands-arrow bv-brands-prev" aria-label="Previous brand">
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
            </button>

            <div class="bv-brands-viewport">
                <div class="bv-brands-track">
                    <?php foreach ($trustedBrands as $brand): ?>
                        <div class="bv-brand-slide">
                            <a href="<?= e(url('shop.php?q=' . urlencode($brand['name']))) ?>" class="bv-brand-logo-link" title="Shop <?= e($brand['name']) ?> products">
                                <img
                                    src="<?= e(url('assets/img/brands/' . $brand['file'])) ?>"
                                    alt="<?= e($brand['name']) ?> logo"
                                    class="bv-brand-logo-img"
                                    width="220"
                                    height="70"
                                    loading="lazy"
                                >
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="button" class="bv-brands-arrow bv-brands-next" aria-label="Next brand">
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</section>
<!-- End Trusted Global Brands -->

<!-- Start Special Offers -->
<?php if (!empty($specialOffers)): ?>
<section class="bv-dark-section py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
            <div>
                <span class="badge bg-danger mb-2">Limited Time Offers</span>
                <h2 class="h1 text-white mb-1">Special Offers</h2>
                <p class="text-light opacity-75 mb-0">Exclusive savings on laptops, displays, and accessories.</p>
            </div>
            <a href="<?= e(url('shop.php?filter=offers')) ?>" class="btn btn-outline-light mt-2 mt-sm-0">All Deals</a>
        </div>
        <div class="row g-4">
            <?php foreach ($specialOffers as $product): ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <?php include __DIR__ . '/includes/product-card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<!-- End Special Offers -->

<!-- Start Latest & Best-Selling Products -->
<section class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
        <div>
            <h2 class="h1 text-bv-primary mb-1">Latest Arrivals</h2>
            <p class="text-muted mb-0">Freshly stocked electronics ready for islandwide delivery.</p>
        </div>
        <a href="<?= e(url('shop.php?sort=newest')) ?>" class="btn btn-outline-bv mt-2 mt-sm-0">See Newest</a>
    </div>
    <div class="row g-4 mb-5">
        <?php foreach ($latestProducts as $product): ?>
            <div class="col-12 col-sm-6 col-lg-3">
                <?php include __DIR__ . '/includes/product-card.php'; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 pt-3 border-top">
        <div>
            <h2 class="h1 text-bv-primary mb-1">Best-Selling Gear</h2>
            <p class="text-muted mb-0">Customer favorites trusted across Sri Lanka.</p>
        </div>
        <a href="<?= e(url('shop.php?filter=bestseller')) ?>" class="btn btn-outline-bv mt-2 mt-sm-0">Shop Best Sellers</a>
    </div>
    <div class="row g-4">
        <?php foreach ($bestSellers as $product): ?>
            <div class="col-12 col-sm-6 col-lg-3">
                <?php include __DIR__ . '/includes/product-card.php'; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<!-- End Latest & Best-Selling Products -->

<!-- Start Customer Reviews & Newsletter -->
<section class="bg-light py-5 border-top">
    <div class="container">
        <div class="row text-center mb-4">
            <div class="col-lg-6 mx-auto">
                <h2 class="h1 text-bv-primary mb-2">Customer Reviews</h2>
                <p class="text-muted">Verified feedback from BuyVerse.lk shoppers.</p>
            </div>
        </div>
        <div class="row g-4 mb-5">
            <?php if (!empty($homeReviews)): ?>
                <?php foreach ($homeReviews as $rev): ?>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm p-4">
                            <div class="mb-2">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <i class="fa fa-star <?= $s <= (int)$rev['rating'] ? 'text-warning' : 'text-muted' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <p class="text-dark mb-3">"<?= e($rev['comment']) ?>"</p>
                            <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                                <strong class="small text-bv-primary"><?= e($rev['reviewer_name']) ?></strong>
                                <a href="<?= e(url('shop-single.php?id=' . (int)$rev['prod_id'])) ?>" class="small text-muted text-decoration-none"><?= e($rev['product_name']) ?></a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center text-muted">Customer reviews will appear here as orders are reviewed.</div>
            <?php endif; ?>
        </div>

        <div class="card bg-bv-dark text-white p-4 p-md-5 border-0 shadow">
            <div class="row align-items-center g-4">
                <div class="col-lg-6">
                    <h3 class="h2 text-white mb-2">Stay Updated on Tech Drops &amp; Flash Deals</h3>
                    <p class="text-light opacity-75 mb-0">Subscribe to our newsletter for restock alerts, exclusive coupon drops, and new hardware launches.</p>
                </div>
                <div class="col-lg-6">
                    <form action="<?= e(url('api/newsletter.php')) ?>" method="post" class="js-newsletter-form js-validate" novalidate>
                        <?= csrfField() ?>
                        <div class="input-group input-group-lg">
                            <input type="email" name="email" data-validate="email" class="form-control" placeholder="Enter your email (e.g., user@gmail.com)" required>
                            <button type="submit" class="btn btn-accent px-4">Subscribe</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- End Customer Reviews & Newsletter -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
