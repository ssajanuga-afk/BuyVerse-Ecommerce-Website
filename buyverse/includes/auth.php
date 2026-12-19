<?php
/**
 * Authentication, Session Security, and Authorization Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('BUYVERSE_SESSID');
    session_start();
}

function bootstrapAuth(PDO $pdo): void
{
    startSecureSession();
    if (empty($_SESSION['user_id']) && !empty($_COOKIE['buyverse_remember'])) {
        restoreUserFromRememberCookie($pdo);
    }
}

function isLoggedIn(): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }
    return !empty($_SESSION['user_id']);
}

function isAdmin(): bool
{
    if (!isLoggedIn()) {
        return false;
    }
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

function currentUserId(): ?int
{
    return isLoggedIn() ? (int)$_SESSION['user_id'] : null;
}

function currentUser(PDO $pdo): ?array
{
    $uid = currentUserId();
    if ($uid === null) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, full_name, email, phone, address, role, is_active, last_login_at, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $user = $stmt->fetch();
    if (!$user || (int)$user['is_active'] !== 1) {
        clearSessionAuth();
        return null;
    }
    return $user;
}

function loginUserSession(PDO $pdo, array $user, bool $rememberMe = false): void
{
    startSecureSession();
    $oldSessionId = session_id();

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];

    // Update last login timestamp
    $upd = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
    $upd->execute([$user['id']]);

    // Merge guest cart into customer's MySQL cart
    if ($user['role'] === 'customer') {
        mergeGuestCartToUser($pdo, $oldSessionId, (int)$user['id']);
    }

    if ($rememberMe) {
        issueRememberMeCookie($pdo, (int)$user['id']);
    }
}

function issueRememberMeCookie(PDO $pdo, int $userId): void
{
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $validatorHash = password_hash($validator, PASSWORD_DEFAULT);
    $expiresAt = date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 30); // 30 days

    $stmt = $pdo->prepare(
        'UPDATE users SET remember_selector = ?, remember_token_hash = ?, remember_expires_at = ? WHERE id = ?'
    );
    $stmt->execute([$selector, $validatorHash, $expiresAt, $userId]);

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie('buyverse_remember', $selector . ':' . $validator, [
        'expires'  => time() + 60 * 60 * 24 * 30,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function restoreUserFromRememberCookie(PDO $pdo): void
{
    $cookie = $_COOKIE['buyverse_remember'] ?? '';
    if (!is_string($cookie) || !str_contains($cookie, ':')) {
        return;
    }

    [$selector, $validator] = explode(':', $cookie, 2);
    if ($selector === '' || $validator === '') {
        return;
    }

    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, role, is_active, remember_token_hash, remember_expires_at
         FROM users
         WHERE remember_selector = ? AND remember_expires_at > NOW()
         LIMIT 1'
    );
    $stmt->execute([$selector]);
    $user = $stmt->fetch();

    if (!$user || (int)$user['is_active'] !== 1 || empty($user['remember_token_hash'])) {
        clearRememberCookie();
        return;
    }

    if (!password_verify($validator, $user['remember_token_hash'])) {
        // Possible token tampering: revoke token
        $revoke = $pdo->prepare('UPDATE users SET remember_selector = NULL, remember_token_hash = NULL, remember_expires_at = NULL WHERE id = ?');
        $revoke->execute([$user['id']]);
        clearRememberCookie();
        return;
    }

    // Rotate validator on successful restore
    loginUserSession($pdo, $user, true);
}

function clearRememberCookie(): void
{
    setcookie('buyverse_remember', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clearSessionAuth(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    clearRememberCookie();
}

function logoutUser(PDO $pdo): void
{
    $uid = currentUserId();
    if ($uid !== null) {
        $stmt = $pdo->prepare('UPDATE users SET remember_selector = NULL, remember_token_hash = NULL, remember_expires_at = NULL WHERE id = ?');
        $stmt->execute([$uid]);
    }
    clearSessionAuth();
}

function requireCustomerLogin(PDO $pdo): array
{
    bootstrapAuth($pdo);
    $user = currentUser($pdo);
    if (!$user) {
        setFlash('warning', 'Please log in to access your account.');
        $returnTo = $_SERVER['REQUEST_URI'] ?? '';
        redirect(url('login.php') . ($returnTo ? '?redirect=' . urlencode($returnTo) : ''));
    }
    if ($user['role'] === 'admin') {
        setFlash('info', 'Admin accounts must use the Admin Panel.');
        redirect(url('admin/dashboard.php'));
    }
    return $user;
}

function requireAdminLogin(PDO $pdo): array
{
    bootstrapAuth($pdo);
    $user = currentUser($pdo);
    if (!$user) {
        setFlash('danger', 'Please sign in with an administrator account.');
        redirect(url('login.php'));
    }
    if ($user['role'] !== 'admin') {
        setFlash('danger', 'Unauthorized access. Administrator privileges are required.');
        redirect(url('customer/dashboard.php'));
    }
    return $user;
}
