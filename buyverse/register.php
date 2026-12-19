<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/validation.php';

$pdo = getPDO();
bootstrapAuth($pdo);

if ($existingUser = currentUser($pdo)) {
    redirect(url($existingUser['role'] === 'admin' ? 'admin/dashboard.php' : 'customer/dashboard.php'));
}

$errors = [];
$old = [
    'full_name' => '',
    'email'     => '',
    'phone'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $old['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $old['email'] = trim((string)($_POST['email'] ?? ''));
    $old['phone'] = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($err = validateName($old['full_name'], 'Full name')) $errors['full_name'] = $err;
    if ($err = validateEmailAddress($old['email'])) $errors['email'] = $err;
    if ($err = validateSriLankanPhone($old['phone'])) $errors['phone'] = $err;
    if ($err = validatePasswordStrength($password)) $errors['password'] = $err;
    if ($err = validatePasswordMatch($password, $confirmPassword)) $errors['confirm_password'] = $err;

    if (empty($errors['email'])) {
        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $dup->execute([$old['email']]);
        if ($dup->fetch()) {
            $errors['email'] = 'An account with this email address already exists.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ins = $pdo->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role, is_active)
             VALUES (?, ?, ?, ?, "customer", 1)'
        );
        $ins->execute([$old['full_name'], $old['email'], $old['phone'], $hash]);
        $newId = (int)$pdo->lastInsertId();

        $userStmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $userStmt->execute([$newId]);
        $newUser = $userStmt->fetch();

        loginUserSession($pdo, $newUser, false);
        setFlash('success', 'Welcome to BuyVerse.lk, ' . $newUser['full_name'] . '! Your account has been created.');
        redirect(url('customer/dashboard.php'));
    }
}

$pageTitle = 'Create Account — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-lg p-4 p-md-5">
                <div class="text-center mb-4">
                    <h1 class="h2 text-bv-primary fw-bold mb-1">Create Your Account</h1>
                    <p class="text-muted mb-0">Join BuyVerse.lk for fast checkout and order tracking</p>
                </div>

                <form action="<?= e(url('register.php')) ?>" method="post" class="js-validate" novalidate>
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" id="full_name" name="full_name" data-validate="name" placeholder="e.g., Kasun Perera" value="<?= e($old['full_name']) ?>" required>
                        <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" id="email" name="email" data-validate="email" placeholder="user@gmail.com" value="<?= e($old['email']) ?>" required>
                        <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Sri Lankan Mobile Number <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" id="phone" name="phone" data-validate="phone" placeholder="0771234567" value="<?= e($old['phone']) ?>" required>
                        <?php if (isset($errors['phone'])): ?><div class="invalid-feedback"><?= e($errors['phone']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" id="password" name="password" data-validate="password" placeholder="Min 8 chars, upper, lower, number & special" required>
                        <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" id="confirm_password" name="confirm_password" data-validate="confirm-password" data-match="#password" placeholder="Re-enter your password" required>
                        <?php if (isset($errors['confirm_password'])): ?><div class="invalid-feedback"><?= e($errors['confirm_password']) ?></div><?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                        <i class="fa fa-user-plus me-2"></i>Register Account
                    </button>
                </form>

                <div class="text-center pt-3 border-top">
                    <p class="text-muted small mb-0">Already have an account? <a href="<?= e(url('login.php')) ?>" class="text-bv-primary fw-bold text-decoration-none">Login Here</a></p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
