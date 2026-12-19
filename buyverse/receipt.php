<?php
/**
 * Secure Payment Receipt Viewer
 * Serves uploaded Bank Transfer receipts only to admins or the owning customer.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = getPDO();
bootstrapAuth($pdo);
$user = currentUser($pdo);

if (!$user) {
    http_response_code(403);
    exit('Authentication required.');
}

$paymentId = filter_var($_GET['payment_id'] ?? null, FILTER_VALIDATE_INT);
if (!$paymentId) {
    http_response_code(400);
    exit('Invalid payment ID.');
}

$stmt = $pdo->prepare(
    'SELECT p.receipt_path, o.user_id
     FROM payments p
     JOIN orders o ON o.id = p.order_id
     WHERE p.id = ? LIMIT 1'
);
$stmt->execute([$paymentId]);
$row = $stmt->fetch();

if (!$row || empty($row['receipt_path'])) {
    http_response_code(404);
    exit('Receipt not found.');
}

if ($user['role'] !== 'admin' && (int)$row['user_id'] !== (int)$user['id']) {
    http_response_code(403);
    exit('Access denied.');
}

$baseDir = realpath(__DIR__ . '/uploads/receipts');
$filePath = realpath(__DIR__ . '/' . $row['receipt_path']);

if (!$baseDir || !$filePath || !str_starts_with($filePath, $baseDir) || !is_file($filePath)) {
    http_response_code(404);
    exit('Receipt file missing.');
}

$ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$mime = match ($ext) {
    'jpg', 'jpeg' => 'image/jpeg',
    'png'         => 'image/png',
    'webp'        => 'image/webp',
    'pdf'         => 'application/pdf',
    default       => 'application/octet-stream',
};

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
header('X-Content-Type-Options: nosniff');
readfile($filePath);
exit;
