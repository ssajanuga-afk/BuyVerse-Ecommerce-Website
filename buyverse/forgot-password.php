<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/validation.php';

$pdo = getPDO();
bootstrapAuth($pdo);

$errors = [];
$email = '';
$resetLinkPreview = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $email = trim((string)($_POST['email'] ?? ''));

    if ($err = validateEmailAddress($email)) {
        $errors['email'] = $err;
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id, role, is_active FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && (int)$user['is_active'] === 1 && $user['role'] === 'customer') {
            $token = bin2hex(random_bytes(32));
            $tokenHash = password_hash($token, PASSWORD_DEFAULT);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);

            $ins = $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)');
            $ins->execute([(int)$user['id'], $tokenHash, $expiresAt]);
            $resetId = (int)$pdo->lastInsertId();

            $resetUrl = url('reset-password.php?id=' . $resetId . '&token=' . urlencode($token));
            $cfg = getDbConfig();
            if (($cfg['env'] ?? 'production') === 'development' || ($_SERVER['SERVER_NAME'] ?? '') === 'localhost' || ($_SERVER['SERVER_NAME'] ?? '') === '127.0.0.1') {
                $resetLinkPreview = $resetUrl;
            }
        }

        setFlash('success', 'If an account matches that email, password reset instructions have been generated.');
    }
}

$pageTitle = 'Forgot Password — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-lg p-4 p-md-5">
                <div class="text-center mb-4">
                    <h1 class="h3 text-bv-primary fw-bold mb-1">Forgot Password</h1>
                    <p class="text-muted small mb-0">Enter your registered email to reset your password.</p>
                </div>

                <?php if ($resetLinkPreview !== null): ?>
                    <div class="alert alert-info small">
                        <strong>Local Development Reset Link:</strong><br>
                        <a href="<?= e($resetLinkPreview) ?>" class="text-break"><?= e($resetLinkPreview) ?></a>
                    </div>
                <?php endif; ?>

                <form action="<?= e(url('forgot-password.php')) ?>" method="post" class="js-validate" novalidate>
                    <?= csrfField() ?>
                    <div class="mb-4">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" name="email" id="email" data-validate="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" placeholder="user@gmail.com" value="<?= e($email) ?>" required>
                        <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mb-3">Send Reset Link</button>
                </form>

                <div class="text-center pt-2 border-top">
                    <a href="<?= e(url('login.php')) ?>" class="small text-bv-primary text-decoration-none">Back to Login</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
