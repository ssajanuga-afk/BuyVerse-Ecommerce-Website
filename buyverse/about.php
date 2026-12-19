<?php
declare(strict_types=1);

$pageTitle = 'About Us — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';
?>

<section class="bg-bv-dark py-5 text-white">
    <div class="container">
        <div class="row align-items-center py-4 g-4">
            <div class="col-md-8">
                <span class="badge bg-info text-dark mb-3">Since 2024 • Sri Lanka</span>
                <h1 class="display-5 fw-bold mb-3">About BuyVerse.lk</h1>
                <p class="lead text-light opacity-75">
                    At <strong>BuyVerse.lk</strong>, technology meets trust. We deliver genuine laptops, high-refresh monitors,
                    GaN power adapters, studio speakers, and esports peripherals designed to elevate your digital lifestyle.
                </p>
                <p class="text-light opacity-75 mb-0">
                    Quality performance, transparent pricing in LKR, and dedicated customer support are at the heart of everything we do.
                </p>
            </div>
            <div class="col-md-4 text-center">
                <img src="<?= e(url('assets/img/about-hero.svg')) ?>" class="img-fluid" alt="About BuyVerse.lk">
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="row text-center pt-3 pb-4">
        <div class="col-lg-6 m-auto">
            <h2 class="h1 text-bv-primary">Our Services</h2>
            <p class="text-muted">
                We provide high-performance computers, genuine accessories, and reliable technical support across Sri Lanka.
            </p>
        </div>
    </div>
    <div class="row g-4">
        <div class="col-md-6 col-lg-3">
            <div class="h-100 py-5 px-3 services-icon-wap shadow-sm rounded-3 bg-white text-center">
                <div class="h1 text-bv-primary"><i class="fa fa-truck fa-lg"></i></div>
                <h3 class="h5 mt-4 fw-bold">Islandwide Delivery</h3>
                <p class="small text-muted mb-0">Fast doorstep shipping with Cash on Delivery support.</p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="h-100 py-5 px-3 services-icon-wap shadow-sm rounded-3 bg-white text-center">
                <div class="h1 text-bv-primary"><i class="fas fa-exchange-alt fa-lg"></i></div>
                <h3 class="h5 mt-4 fw-bold">Warranty &amp; Returns</h3>
                <p class="small text-muted mb-0">Official brand warranty &amp; hassle-free replacements.</p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="h-100 py-5 px-3 services-icon-wap shadow-sm rounded-3 bg-white text-center">
                <div class="h1 text-bv-primary"><i class="fa fa-percent fa-lg"></i></div>
                <h3 class="h5 mt-4 fw-bold">Seasonal Promotions</h3>
                <p class="small text-muted mb-0">Exclusive bundle deals and student tech discounts.</p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="h-100 py-5 px-3 services-icon-wap shadow-sm rounded-3 bg-white text-center">
                <div class="h1 text-bv-primary"><i class="fa fa-headset fa-lg"></i></div>
                <h3 class="h5 mt-4 fw-bold">Expert Tech Support</h3>
                <p class="small text-muted mb-0">Pre-sale advice and after-sales hardware guidance.</p>
            </div>
        </div>
    </div>
</section>

<!-- Start Trusted Global Brands -->
<?php
$trustedBrands = [
    ['name' => 'HP',       'file' => 'hp.svg'],
    ['name' => 'Dell',     'file' => 'dell.svg'],
    ['name' => 'Lenovo',   'file' => 'lenovo.svg'],
    ['name' => 'ASUS',     'file' => 'asus.svg'],
    ['name' => 'Acer',     'file' => 'acer.svg'],
    ['name' => 'Apple',    'file' => 'apple.svg'],
    ['name' => 'Samsung',  'file' => 'samsung.svg'],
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
