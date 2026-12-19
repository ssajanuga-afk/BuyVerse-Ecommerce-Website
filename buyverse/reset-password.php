<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/validation.php';

$pdo = getPDO();
bootstrapAuth($pdo);

$resetId = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$errors = [];
$validReset = null;

if ($resetId && $token !== '') {
    $stmt = $pdo->prepare(
        'SELECT pr.*, u.email
         FROM password_resets pr
         JOIN users u ON u.id = pr.user_id
         WHERE pr.id = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()
         LIMIT 1'
    );
    $stmt->execute([$resetId]);
    $row = $stmt->fetch();
    if ($row && password_verify($token, $row['token_hash'])) {
        $validReset = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validReset) {
    requireValidCsrf();

    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($err = validatePasswordStrength($password)) $errors['password'] = $err;
    if ($err = validatePasswordMatch($password, $confirmPassword)) $errors['confirm_password'] = $err;

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $updUser = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $updUser->execute([password_hash($password, PASSWORD_DEFAULT), (int)$validReset['user_id']]);

            $updReset = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
            $updReset->execute([(int)$validReset['id']]);

            $pdo->commit();
            setFlash('success', 'Your password has been updated. Please sign in.');
            redirect(url('login.php'));
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors['general'] = 'Unable to reset password right now.';
        }
    }
}

$pageTitle = 'Reset Password — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-lg p-4 p-md-5">
                <h1 class="h3 text-bv-primary fw-bold text-center mb-3">Reset Password</h1>
                <?php if (!$validReset): ?>
                    <div class="alert alert-danger">This password reset link is invalid or has expired.</div>
                    <a href="<?= e(url('forgot-password.php')) ?>" class="btn btn-primary w-100">Request New Link</a>
                <?php else: ?>
                    <?php if (isset($errors['general'])): ?><div class="alert alert-danger"><?= e($errors['general']) ?></div><?php endif; ?>
                    <form action="<?= e(url('reset-password.php')) ?>" method="post" class="js-validate" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int)$resetId ?>">
                        <input type="hidden" name="token" value="<?= e($token) ?>">

                        <div class="mb-3">
                            <label for="password" class="form-label">New Password</label>
                            <input type="password" name="password" id="password" data-validate="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" required>
                            <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" data-validate="confirm-password" data-match="#password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" required>
                            <?php if (isset($errors['confirm_password'])): ?><div class="invalid-feedback"><?= e($errors['confirm_password']) ?></div><?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Update Password</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
