<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';

$pdo = getPDO();
$user = requireCustomerLogin($pdo);

$errors = [];
$old = [
    'full_name' => $user['full_name'],
    'phone'     => $user['phone'],
    'address'   => (string)($user['address'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $old['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $old['phone'] = trim((string)($_POST['phone'] ?? ''));
    $old['address'] = trim((string)($_POST['address'] ?? ''));

    if ($err = validateName($old['full_name'], 'Full name')) $errors['full_name'] = $err;
    if ($err = validateSriLankanPhone($old['phone'])) $errors['phone'] = $err;
    if ($old['address'] !== '') {
        if ($err = validateAddress($old['address'])) $errors['address'] = $err;
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?');
        $stmt->execute([
            $old['full_name'],
            $old['phone'],
            $old['address'] !== '' ? $old['address'] : null,
            (int)$user['id'],
        ]);
        $_SESSION['user_name'] = $old['full_name'];
        setFlash('success', 'Your profile has been updated.');
        redirect(url('customer/profile.php'));
    }
}

$pageTitle = 'My Profile — BuyVerse.lk';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="bv-dashboard-banner">
    <div class="container">
        <h1 class="h2 fw-bold mb-0">My Profile</h1>
    </div>
</section>

<section class="container py-5">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php include __DIR__ . '/../includes/customer-nav.php'; ?>
        </div>

        <div class="col-lg-9">
            <div class="card border-0 shadow-sm p-4">
                <h2 class="h4 text-bv-primary fw-bold mb-4">Update Personal Information</h2>
                <form action="<?= e(url('customer/profile.php')) ?>" method="post" class="js-validate" novalidate>
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" id="email" class="form-control bg-light" value="<?= e($user['email']) ?>" disabled>
                        <div class="form-text">Email address cannot be changed.</div>
                    </div>

                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" id="full_name" name="full_name" data-validate="name" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" value="<?= e($old['full_name']) ?>" required>
                        <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Mobile Number <span class="text-danger">*</span></label>
                        <input type="tel" id="phone" name="phone" data-validate="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" value="<?= e($old['phone']) ?>" required>
                        <?php if (isset($errors['phone'])): ?><div class="invalid-feedback"><?= e($errors['phone']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="address" class="form-label">Default Delivery Address</label>
                        <textarea id="address" name="address" rows="3" class="form-control <?= isset($errors['address']) ? 'is-invalid' : '' ?>" placeholder="House No, Street, City"><?= e($old['address']) ?></textarea>
                        <?php if (isset($errors['address'])): ?><div class="invalid-feedback"><?= e($errors['address']) ?></div><?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary px-4">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
