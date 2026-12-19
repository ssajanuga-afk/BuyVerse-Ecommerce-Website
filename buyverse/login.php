<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/validation.php';

$pdo = getPDO();
bootstrapAuth($pdo);

if ($existingUser = currentUser($pdo)) {
    if ($existingUser['role'] === 'admin') {
        redirect(url('admin/dashboard.php'));
    }
    redirect(url('customer/dashboard.php'));
}

$errors = [];
$email = '';
$rememberMe = false;
$redirectTarget = (string)($_GET['redirect'] ?? $_POST['redirect'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $rememberMe = !empty($_POST['remember_me']);

    if ($err = validateEmailAddress($email)) {
        $errors['email'] = $err;
    }
    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors['general'] = 'Invalid email address or password.';
        } elseif ((int)$user['is_active'] !== 1) {
            $errors['general'] = 'Your account has been deactivated. Please contact support.';
        } elseif ($user['role'] === 'admin') {
            loginUserSession($pdo, $user, $rememberMe);
            setFlash('success', 'Welcome to BuyVerse.lk Admin Panel, ' . $user['full_name'] . '!');
            redirect(url('admin/dashboard.php'));
        } elseif ($user['role'] === 'customer') {
            loginUserSession($pdo, $user, $rememberMe);
            setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
            if ($redirectTarget !== '' && str_starts_with($redirectTarget, '/') && !str_contains($redirectTarget, '/admin/')) {
                redirect($redirectTarget);
            }
            redirect(url('customer/dashboard.php'));
        } else {
            $errors['general'] = 'Your account role is not permitted to sign in.';
        }
    }
}

$pageTitle = 'Login — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-lg p-4 p-md-5">
                <div class="text-center mb-4">
                    <h1 class="h2 text-bv-primary fw-bold mb-1">BuyVerse.lk</h1>
                    <p class="text-muted mb-0">Sign in to your BuyVerse.lk account</p>
                </div>

                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
                <?php endif; ?>

                <form action="<?= e(url('login.php')) ?>" method="post" class="js-validate" novalidate>
                    <?= csrfField() ?>
                    <?php if ($redirectTarget !== ''): ?>
                        <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control form-control-lg <?= isset($errors['email']) ? 'is-invalid' : '' ?>" id="email" name="email" data-validate="email" placeholder="user@gmail.com" value="<?= e($email) ?>" required>
                        <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control form-control-lg <?= isset($errors['password']) ? 'is-invalid' : '' ?>" id="password" name="password" data-validate="password-required" placeholder="Enter your password" required>
                        <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="rememberMe" name="remember_me" value="1" <?= $rememberMe ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="rememberMe">Remember me</label>
                        </div>
                        <a href="<?= e(url('forgot-password.php')) ?>" class="small text-bv-primary text-decoration-none fw-semibold">Forgot Password?</a>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                        <i class="fa fa-sign-in-alt me-2"></i>Login
                    </button>
                </form>

                <div class="text-center pt-3 border-top">
                    <p class="text-muted small mb-0">Don't have an account? <a href="<?= e(url('register.php')) ?>" class="text-bv-primary fw-bold text-decoration-none">Create Account</a></p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
