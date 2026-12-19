<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';

$pdo = getPDO();
$user = requireCustomerLogin($pdo);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($currentPassword === '') {
        $errors['current_password'] = 'Current password is required.';
    }
    if ($err = validatePasswordStrength($newPassword)) {
        $errors['new_password'] = $err;
    }
    if ($err = validatePasswordMatch($newPassword, $confirmPassword)) {
        $errors['confirm_password'] = $err;
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$user['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
            $errors['current_password'] = 'Current password is incorrect.';
        } else {
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int)$user['id']]);
            setFlash('success', 'Your password has been changed successfully.');
            redirect(url('customer/change-password.php'));
        }
    }
}

$pageTitle = 'Change Password — BuyVerse.lk';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="bv-dashboard-banner">
    <div class="container">
        <h1 class="h2 fw-bold mb-0">Change Password</h1>
    </div>
</section>

<section class="container py-5">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php include __DIR__ . '/../includes/customer-nav.php'; ?>
        </div>

        <div class="col-lg-9">
            <div class="card border-0 shadow-sm p-4">
                <h2 class="h4 text-bv-primary fw-bold mb-4">Update Account Password</h2>
                <form action="<?= e(url('customer/change-password.php')) ?>" method="post" class="js-validate" novalidate>
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                        <input type="password" id="current_password" name="current_password" data-validate="password-required" class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>" required>
                        <?php if (isset($errors['current_password'])): ?><div class="invalid-feedback"><?= e($errors['current_password']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                        <input type="password" id="new_password" name="new_password" data-validate="password" class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>" required>
                        <?php if (isset($errors['new_password'])): ?><div class="invalid-feedback"><?= e($errors['new_password']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" id="confirm_password" name="confirm_password" data-validate="confirm-password" data-match="#new_password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" required>
                        <?php if (isset($errors['confirm_password'])): ?><div class="invalid-feedback"><?= e($errors['confirm_password']) ?></div><?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary px-4">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
