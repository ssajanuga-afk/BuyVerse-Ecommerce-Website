<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/validation.php';

$pdo = getPDO();
bootstrapAuth($pdo);

$errors = [];
$old = [
    'name'    => '',
    'email'   => '',
    'subject' => '',
    'message' => '',
];

if ($user = currentUser($pdo)) {
    $old['name'] = $user['full_name'];
    $old['email'] = $user['email'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $old['name'] = trim((string)($_POST['name'] ?? ''));
    $old['email'] = trim((string)($_POST['email'] ?? ''));
    $old['subject'] = trim((string)($_POST['subject'] ?? ''));
    $old['message'] = trim((string)($_POST['message'] ?? ''));

    if ($err = validateName($old['name'], 'Name')) $errors['name'] = $err;
    if ($err = validateEmailAddress($old['email'])) $errors['email'] = $err;
    if ($err = validateSubject($old['subject'])) $errors['subject'] = $err;
    if ($err = validateMessageBody($old['message'], 10)) $errors['message'] = $err;

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$old['name'], $old['email'], $old['subject'], $old['message']]);
        setFlash('success', 'Thank you! Your message has been sent to our support team.');
        redirect(url('contact.php'));
    }
}

$pageTitle = 'Contact Us — BuyVerse.lk';
$extraHeadHtml = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">';
require_once __DIR__ . '/includes/header.php';
?>

<section class="bg-bv-dark text-white py-5">
    <div class="container text-center">
        <h1 class="display-5 fw-bold mb-3">Contact BuyVerse.lk</h1>
        <p class="lead text-light opacity-75 mb-4">Have a question about laptops, custom builds, or an existing order? Reach out to our Colombo team.</p>
        <div class="row g-3 justify-content-center">
            <div class="col-md-3">
                <div class="bv-dark-card p-3">
                    <i class="fa fa-envelope text-info mb-2"></i>
                    <div class="small fw-semibold"><?= e($settings['store_email']) ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="bv-dark-card p-3">
                    <i class="fa fa-phone text-info mb-2"></i>
                    <div class="small fw-semibold"><?= e($settings['store_phone']) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bv-dark-card p-3">
                    <i class="fa fa-map-marker-alt text-info mb-2"></i>
                    <div class="small fw-semibold"><?= e($settings['store_address']) ?></div>
                </div>
            </div>
        </div>
    </div>
</section>

<div id="mapid" style="width: 100%; height: 320px;"></div>

<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm p-4 p-md-5">
                <h2 class="h3 text-bv-primary mb-4">Send Us a Message</h2>
                <form action="<?= e(url('contact.php')) ?>" method="post" class="js-validate" novalidate>
                    <?= csrfField() ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" data-validate="name" placeholder="Your full name" value="<?= e($old['name']) ?>" required>
                            <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" id="email" name="email" data-validate="email" placeholder="user@gmail.com" value="<?= e($old['email']) ?>" required>
                            <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= isset($errors['subject']) ? 'is-invalid' : '' ?>" id="subject" name="subject" data-validate="subject" placeholder="How can we help?" value="<?= e($old['subject']) ?>" required>
                        <?php if (isset($errors['subject'])): ?><div class="invalid-feedback"><?= e($errors['subject']) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-4">
                        <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                        <textarea class="form-control <?= isset($errors['message']) ? 'is-invalid' : '' ?>" id="message" name="message" data-validate="message" rows="6" placeholder="Write your message (minimum 10 characters)..." required><?= e($old['message']) ?></textarea>
                        <?php if (isset($errors['message'])): ?><div class="invalid-feedback"><?= e($errors['message']) ?></div><?php endif; ?>
                    </div>
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary btn-lg px-5">
                            <i class="fa fa-paper-plane me-2"></i>Send Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<?php
$extraFooterHtml = <<<'HTML'
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var mapEl = document.getElementById('mapid');
    if (mapEl && typeof L !== 'undefined') {
        var mymap = L.map('mapid').setView([6.9271, 79.8612], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(mymap);
        L.marker([6.9271, 79.8612]).addTo(mymap)
            .bindPopup('<b>BuyVerse.lk</b><br>No. 6, Colombo Main Street, Sri Lanka.').openPopup();
        mymap.scrollWheelZoom.disable();
    }
});
</script>
HTML;
require_once __DIR__ . '/includes/footer.php';
?>
