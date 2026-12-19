<?php
/**
 * PayHere Server-to-Server IPN Notification Handler
 * Verifies merchant_id, MD5 signature, currency, and order amount before updating payment_status and order_status.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/payment.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$gw = getPaymentGatewayConfig();
if ($gw['merchant_id'] === '' || $gw['merchant_secret'] === '') {
    http_response_code(503);
    exit('Gateway not configured');
}

if (!verifyPayHereNotifySignature($_POST, $gw['merchant_secret'], $gw['merchant_id'])) {
    http_response_code(403);
    exit('Invalid signature');
}

$orderNumber = trim((string)($_POST['order_id'] ?? ''));
$paymentIdRef = trim((string)($_POST['payment_id'] ?? ''));
$statusCode = (string)($_POST['status_code'] ?? '');
$paidAmount = (float)($_POST['payhere_amount'] ?? 0);
$currency = (string)($_POST['payhere_currency'] ?? '');

$pdo = getPDO();
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'SELECT o.id AS order_id, o.total_amount, o.order_status, p.id AS pay_row_id, p.payment_status
         FROM orders o
         JOIN payments p ON p.order_id = o.id
         WHERE o.order_number = ?
         LIMIT 1
         FOR UPDATE'
    );
    $stmt->execute([$orderNumber]);
    $row = $stmt->fetch();

    if (!$row) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Order not found');
    }

    if ($currency !== $gw['currency'] || abs($paidAmount - (float)$row['total_amount']) > 0.01) {
        $pdo->rollBack();
        http_response_code(400);
        exit('Amount mismatch');
    }

    if ($statusCode === '2') {
        $pdo->prepare('UPDATE payments SET payment_status = "Paid", transaction_ref = ?, paid_at = COALESCE(paid_at, NOW()) WHERE id = ?')
            ->execute([$paymentIdRef !== '' ? $paymentIdRef : ('PH-' . $orderNumber), $row['pay_row_id']]);
        if ($row['order_status'] === 'Pending') {
            $pdo->prepare('UPDATE orders SET order_status = "Confirmed" WHERE id = ?')
                ->execute([$row['order_id']]);
        }
    } elseif ($statusCode === '0') {
        if ($row['payment_status'] !== 'Paid') {
            $pdo->prepare('UPDATE payments SET payment_status = "Pending", transaction_ref = ? WHERE id = ?')
                ->execute([$paymentIdRef !== '' ? $paymentIdRef : ('PH-PEND-' . $orderNumber), $row['pay_row_id']]);
        }
    } elseif (in_array($statusCode, ['-1', '-2', '-3'], true)) {
        if ($row['payment_status'] !== 'Paid') {
            $pdo->prepare('UPDATE payments SET payment_status = "Failed", transaction_ref = ? WHERE id = ?')
                ->execute([$paymentIdRef !== '' ? $paymentIdRef : ('PH-FAIL-' . $orderNumber), $row['pay_row_id']]);
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('PayHere IPN Error: ' . $e->getMessage());
    http_response_code(500);
    exit('Server error');
}

http_response_code(200);
echo 'OK';
