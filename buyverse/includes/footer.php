<?php
declare(strict_types=1);
$footerCategories = getActiveCategories($pdo);
?>
</main>

<!-- Start Footer -->
<footer class="mt-auto" id="tempaltemo_footer">
    <div class="container">
        <div class="row">
            <div class="col-md-4 pt-5">
                <h2 class="h2 border-bottom pb-3 border-secondary logo">BuyVerse<span class="text-info">.lk</span></h2>
                <ul class="list-unstyled text-light footer-link-list">
                    <li class="mb-2">
                        <i class="fas fa-map-marker-alt fa-fw text-info me-2"></i>
                        <?= e($settings['store_address']) ?>
                    </li>
                    <li class="mb-2">
                        <i class="fa fa-phone fa-fw text-info me-2"></i>
                        <a class="text-decoration-none" href="tel:0112345678"><?= e($settings['store_phone']) ?></a>
                    </li>
                    <li class="mb-2">
                        <i class="fa fa-envelope fa-fw text-info me-2"></i>
                        <a class="text-decoration-none" href="mailto:<?= e($settings['store_email']) ?>"><?= e($settings['store_email']) ?></a>
                    </li>
                </ul>
            </div>

            <div class="col-md-4 pt-5">
                <h2 class="h2 text-light border-bottom pb-3 border-secondary">Categories</h2>
                <ul class="list-unstyled text-light footer-link-list">
                    <?php foreach ($footerCategories as $fCat): ?>
                        <li>
                            <a class="text-decoration-none" href="<?= e(url('shop.php?category=' . urlencode($fCat['slug']))) ?>">
                                <?= e($fCat['name']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="col-md-4 pt-5">
                <h2 class="h2 text-light border-bottom pb-3 border-secondary">Quick Links</h2>
                <ul class="list-unstyled text-light footer-link-list">
                    <li><a class="text-decoration-none" href="<?= e(url('index.php')) ?>">Home</a></li>
                    <li><a class="text-decoration-none" href="<?= e(url('about.php')) ?>">About Us</a></li>
                    <li><a class="text-decoration-none" href="<?= e(url('shop.php')) ?>">Shop Electronics</a></li>
                    <li><a class="text-decoration-none" href="<?= e(url('cart.php')) ?>">Shopping Cart</a></li>
                    <li><a class="text-decoration-none" href="<?= e(url('contact.php')) ?>">Contact Support</a></li>
                    <li><a class="text-decoration-none" href="<?= e(url('login.php')) ?>">Account Login</a></li>
                </ul>
            </div>
        </div>

        <div class="row text-light mb-4 align-items-center">
            <div class="col-12 mb-3">
                <div class="w-100 my-3 border-top border-secondary"></div>
            </div>
            <div class="col-md-6 mb-3 mb-md-0">
                <ul class="list-inline text-left footer-icons mb-0">
                    <li class="list-inline-item border border-secondary rounded-circle text-center">
                        <a class="text-light text-decoration-none" target="_blank" rel="noopener" href="https://facebook.com/"><i class="fab fa-facebook-f fa-lg fa-fw"></i></a>
                    </li>
                    <li class="list-inline-item border border-secondary rounded-circle text-center">
                        <a class="text-light text-decoration-none" target="_blank" rel="noopener" href="https://instagram.com/"><i class="fab fa-instagram fa-lg fa-fw"></i></a>
                    </li>
                    <li class="list-inline-item border border-secondary rounded-circle text-center">
                        <a class="text-light text-decoration-none" target="_blank" rel="noopener" href="https://twitter.com/"><i class="fab fa-twitter fa-lg fa-fw"></i></a>
                    </li>
                    <li class="list-inline-item border border-secondary rounded-circle text-center">
                        <a class="text-light text-decoration-none" target="_blank" rel="noopener" href="https://linkedin.com/"><i class="fab fa-linkedin fa-lg fa-fw"></i></a>
                    </li>
                </ul>
            </div>
            <div class="col-md-6">
                <form action="<?= e(url('api/newsletter.php')) ?>" method="post" class="js-newsletter-form js-validate" novalidate>
                    <?= csrfField() ?>
                    <label class="visually-hidden" for="footerSubscribeEmail">Email address</label>
                    <div class="input-group">
                        <input type="email" name="email" data-validate="email" class="form-control bg-dark text-white border-secondary" id="footerSubscribeEmail" placeholder="Subscribe for tech deals (email)">
                        <button type="submit" class="btn btn-primary px-4">Subscribe</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="w-100 bg-black py-3">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="text-start text-light mb-0 small">
                        &copy; <?= date('Y') ?> BuyVerse.lk | Electronics &amp; Computer Accessories Sri Lanka. All Rights Reserved.
                    </p>
                </div>
                <div class="col-md-6 text-md-end mt-2 mt-md-0">
                    <a class="small text-secondary text-decoration-none" href="<?= e(url('login.php')) ?>">Sign In</a>
                </div>
            </div>
        </div>
    </div>
</footer>
<!-- End Footer -->

<script src="<?= e(url('assets/js/jquery-1.11.0.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/jquery-migrate-1.2.1.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/buttons.js')) ?>"></script>
<script src="<?= e(url('assets/js/templatemo.js')) ?>"></script>
<script src="<?= e(url('assets/js/buyverse.js')) ?>"></script>
<?php if (!empty($extraFooterHtml)) echo $extraFooterHtml; ?>
</body>
</html>
