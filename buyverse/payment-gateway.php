<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/payment.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = getPDO();
$user = requireCustomerLogin($pdo);

if (!isCardGatewayConfigured()) {
    setFlash('danger', 'Online card payment gateway is not configured.');
    redirect(url('customer/orders.php'));
}

$orderNumber = trim((string)($_GET['order'] ?? ''));
if ($orderNumber === '') {
    redirect(url('customer/orders.php'));
}

$stmt = $pdo->prepare(
    'SELECT o.*, p.payment_status, p.payment_method AS pay_method
     FROM orders o
     JOIN payments p ON p.order_id = o.id
     WHERE o.order_number = ? AND o.user_id = ?
     LIMIT 1'
);
$stmt->execute([$orderNumber, (int)$user['id']]);
$order = $stmt->fetch();

if (!$order || !in_array($order['pay_method'], ['Visa Card', 'MasterCard'], true)) {
    setFlash('warning', 'Card payment order not found.');
    redirect(url('customer/orders.php'));
}

if ($order['payment_status'] === 'Paid') {
    redirect(url('order-success.php?order=' . urlencode($orderNumber)));
}
if ($order['order_status'] === 'Cancelled') {
    setFlash('danger', 'This order has been cancelled and cannot be paid.');
    redirect(url('customer/order-details.php?id=' . (int)$order['id']));
}

$gw = getPaymentGatewayConfig();
$amountFormatted = number_format((float)$order['total_amount'], 2, '.', '');
$hash = generatePayHereCheckoutHash(
    $gw['merchant_id'],
    $order['order_number'],
    (float)$order['total_amount'],
    $gw['currency'],
    $gw['merchant_secret']
);

$nameParts = preg_split('/\s+/', trim($order['customer_name']), 2);
$firstName = $nameParts[0] ?? 'Customer';
$lastName = $nameParts[1] ?? 'BuyVerse';

$pageTitle = 'Redirecting to Payment Gateway — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-lg p-4 p-md-5 text-center">
                <div class="mb-3 text-bv-primary">
                    <i class="fa fa-lock fa-3x"></i>
                </div>
                <h1 class="h3 text-bv-primary fw-bold mb-2">Secure Card Payment</h1>
                <p class="text-muted small mb-4">
                    You are being redirected to <?= e($gw['provider']) ?> to complete your
                    <strong><?= e($order['pay_method']) ?></strong> payment of
                    <strong><?= e(formatPrice($order['total_amount'])) ?></strong> for order <strong><?= e($order['order_number']) ?></strong>.
                </p>

                <form id="payhereCheckoutForm" method="post" action="<?= e($gw['checkout_url']) ?>">
                    <input type="hidden" name="merchant_id" value="<?= e($gw['merchant_id']) ?>">
                    <input type="hidden" name="return_url" value="<?= e(absoluteUrl('payment-return.php?order=' . urlencode($order['order_number']))) ?>">
                    <input type="hidden" name="cancel_url" value="<?= e(absoluteUrl('payment-cancel.php?order=' . urlencode($order['order_number']))) ?>">
                    <input type="hidden" name="notify_url" value="<?= e(absoluteUrl('api/payhere-notify.php')) ?>">
                    <input type="hidden" name="order_id" value="<?= e($order['order_number']) ?>">
                    <input type="hidden" name="items" value="BuyVerse.lk Order <?= e($order['order_number']) ?>">
                    <input type="hidden" name="currency" value="<?= e($gw['currency']) ?>">
                    <input type="hidden" name="amount" value="<?= e($amountFormatted) ?>">
                    <input type="hidden" name="first_name" value="<?= e($firstName) ?>">
                    <input type="hidden" name="last_name" value="<?= e($lastName) ?>">
                    <input type="hidden" name="email" value="<?= e($order['customer_email']) ?>">
                    <input type="hidden" name="phone" value="<?= e($order['customer_phone']) ?>">
                    <input type="hidden" name="address" value="<?= e($order['delivery_address']) ?>">
                    <input type="hidden" name="city" value="Colombo">
                    <input type="hidden" name="country" value="Sri Lanka">
                    <input type="hidden" name="hash" value="<?= e($hash) ?>">

                    <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                        Proceed to <?= e($gw['provider']) ?> Checkout
                    </button>
                </form>

                <a href="<?= e(url('payment-cancel.php?order=' . urlencode($order['order_number']))) ?>" class="small text-muted text-decoration-none">Cancel Payment</a>
            </div>
        </div>
    </div>
</section>

<?php
$extraFooterHtml = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    const f = document.getElementById('payhereCheckoutForm');
    if (f) {
        setTimeout(function () { f.submit(); }, 1200);
    }
});
</script>
HTML;
require_once __DIR__ . '/includes/footer.php';
?>
