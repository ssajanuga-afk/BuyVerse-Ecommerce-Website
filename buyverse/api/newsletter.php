<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';

$pdo = getPDO();
bootstrapAuth($pdo);

$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

$respond = function (bool $success, string $message) use ($isAjax): never {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($success ? 200 : 400);
        echo json_encode(['success' => $success, 'message' => $message]);
        exit;
    }
    setFlash($success ? 'success' : 'danger', $message);
    redirect($_SERVER['HTTP_REFERER'] ?? url('index.php'));
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('index.php'));
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    $respond(false, 'Security verification failed. Please refresh the page.');
}

$email = trim((string)($_POST['email'] ?? ''));
$err = validateEmailAddress($email);
if ($err !== null) {
    $respond(false, $err);
}

$stmt = $pdo->prepare('SELECT id, is_active FROM newsletter_subscribers WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing) {
    if ((int)$existing['is_active'] === 1) {
        $respond(true, 'You are already subscribed to BuyVerse.lk tech updates!');
    }
    $upd = $pdo->prepare('UPDATE newsletter_subscribers SET is_active = 1 WHERE id = ?');
    $upd->execute([$existing['id']]);
    $respond(true, 'Your BuyVerse.lk newsletter subscription has been reactivated!');
}

$ins = $pdo->prepare('INSERT INTO newsletter_subscribers (email, is_active) VALUES (?, 1)');
$ins->execute([$email]);

$respond(true, 'Thank you for subscribing to BuyVerse.lk deals and tech updates!');
