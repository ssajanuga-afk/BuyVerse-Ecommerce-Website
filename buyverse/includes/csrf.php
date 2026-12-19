<?php
/**
 * CSRF Protection Helpers
 */

declare(strict_types=1);

function csrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function verifyCsrfToken(?string $token): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }

    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

function requireValidCsrf(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!verifyCsrfToken(is_string($token) ? $token : null)) {
        http_response_code(403);
        setFlash('danger', 'Security verification failed (CSRF). Please refresh the page and try again.');
        $referer = $_SERVER['HTTP_REFERER'] ?? url('index.php');
        redirect($referer);
    }
}
