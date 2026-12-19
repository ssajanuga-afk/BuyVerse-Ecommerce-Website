<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/payment.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/validation.php';

$pdo = getPDO();
$user = requireCustomerLogin($pdo);
$settings = getSiteSettings($pdo);
$gatewayReady = isCardGatewayConfigured();
$gatewayCfg = getPaymentGatewayConfig();

$items = getCartItems($pdo, (int)$user['id']);
if (empty($items)) {
    setFlash('warning', 'Your shopping cart is empty. Add items before checking out.');
    redirect(url('shop.php'));
}

if (empty($_SESSION['checkout_nonce'])) {
    $_SESSION['checkout_nonce'] = bin2hex(random_bytes(16));
}

$allowedMethods = ['Cash on Delivery', 'Visa Card', 'MasterCard', 'Bank Transfer'];
$errors = [];
$old = [
    'customer_name'    => $user['full_name'],
    'customer_email'   => $user['email'],
    'customer_phone'   => $user['phone'],
    'delivery_address' => (string)($user['address'] ?? ''),
    'notes'            => '',
    'payment_method'   => 'Cash on Delivery',
    'transaction_ref'  => '',
];

$subtotal = 0.0;
foreach ($items as $item) {
    $subtotal += (float)$item['line_total'];
}
$shippingFee = calculateShippingFee($subtotal, $settings);
$totalAmount = $subtotal + $shippingFee;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $postedNonce = (string)($_POST['checkout_nonce'] ?? '');
    if ($postedNonce === '' || !hash_equals($_SESSION['checkout_nonce'], $postedNonce)) {
        setFlash('warning', 'This order was already submitted or your checkout session expired.');
        redirect(url('customer/orders.php'));
    }

    $old['customer_name'] = trim((string)($_POST['customer_name'] ?? ''));
    $old['customer_email'] = trim((string)($_POST['customer_email'] ?? ''));
    $old['customer_phone'] = trim((string)($_POST['customer_phone'] ?? ''));
    $old['delivery_address'] = trim((string)($_POST['delivery_address'] ?? ''));
    $old['notes'] = trim((string)($_POST['notes'] ?? ''));
    $old['payment_method'] = (string)($_POST['payment_method'] ?? 'Cash on Delivery');
    $old['transaction_ref'] = trim((string)($_POST['transaction_ref'] ?? ''));

    if ($err = validateName($old['customer_name'], 'Customer name')) $errors['customer_name'] = $err;
    if ($err = validateEmailAddress($old['customer_email'])) $errors['customer_email'] = $err;
    if ($err = validateSriLankanPhone($old['customer_phone'])) $errors['customer_phone'] = $err;
    if ($err = validateAddress($old['delivery_address'])) $errors['delivery_address'] = $err;

    $paymentMethod = $old['payment_method'];
    if (!in_array($paymentMethod, $allowedMethods, true)) {
        $errors['payment_method'] = 'Please select a valid payment method.';
    } elseif (in_array($paymentMethod, ['Visa Card', 'MasterCard'], true) && !$gatewayReady) {
        $errors['payment_method'] = $paymentMethod . ' gateway credentials are not configured yet. Please choose Cash on Delivery or Bank Transfer.';
    }

    $receiptFile = $_FILES['receipt_file'] ?? null;
    if ($paymentMethod === 'Bank Transfer') {
        if ($err = validateTransactionRef($old['transaction_ref'])) {
            $errors['transaction_ref'] = $err;
        }
        if ($err = validateReceiptUpload($receiptFile, true)) {
            $errors['receipt_file'] = $err;
        }
    }

    if (empty($errors)) {
        $uploadedReceiptPath = null;
        $pdo->beginTransaction();
        try {
            $cartId = getOrCreateCartId($pdo, (int)$user['id']);
            $cartStmt = $pdo->prepare('SELECT product_id, quantity FROM cart_items WHERE cart_id = ?');
            $cartStmt->execute([$cartId]);
            $cartRows = $cartStmt->fetchAll();

            if (empty($cartRows)) {
                throw new RuntimeException('Your cart is empty.');
            }

            $serverSubtotal = 0.0;
            $lockedProducts = [];

            foreach ($cartRows as $cr) {
                $pid = (int)$cr['product_id'];
                $qty = (int)$cr['quantity'];
                if ($qty <= 0) {
                    throw new RuntimeException('Invalid quantity in cart.');
                }

                $pStmt = $pdo->prepare('SELECT id, name, price, offer_price, stock, is_active FROM products WHERE id = ? FOR UPDATE');
                $pStmt->execute([$pid]);
                $prod = $pStmt->fetch();

                if (!$prod || (int)$prod['is_active'] !== 1) {
                    throw new RuntimeException('One of the items in your cart is no longer available.');
                }
                if ($qty > (int)$prod['stock']) {
                    throw new RuntimeException("Insufficient stock for {$prod['name']} (Available: {$prod['stock']}).");
                }

                $unitPrice = effectivePrice($prod);
                $lineTotal = $unitPrice * $qty;
                $serverSubtotal += $lineTotal;

                $lockedProducts[] = [
                    'product_id'   => $pid,
                    'product_name' => $prod['name'],
                    'unit_price'   => $unitPrice,
                    'quantity'     => $qty,
                    'line_total'   => $lineTotal,
                ];
            }

            $serverShipping = calculateShippingFee($serverSubtotal, $settings);
            $serverTotal = $serverSubtotal + $serverShipping;
            $orderNumber = 'BV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $txRefToStore = null;
            if ($paymentMethod === 'Bank Transfer') {
                $uploadedReceiptPath = uploadPaymentReceipt($receiptFile);
                $txRefToStore = $old['transaction_ref'];
            } elseif (in_array($paymentMethod, ['Visa Card', 'MasterCard'], true)) {
                $txRefToStore = 'PH-INIT-' . $orderNumber;
            }

            $ordStmt = $pdo->prepare(
                'INSERT INTO orders (order_number, user_id, customer_name, customer_email, customer_phone, delivery_address, notes, subtotal, shipping_fee, total_amount, order_status, payment_method)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "Pending", ?)'
            );
            $ordStmt->execute([
                $orderNumber,
                (int)$user['id'],
                $old['customer_name'],
                $old['customer_email'],
                $old['customer_phone'],
                $old['delivery_address'],
                $old['notes'] !== '' ? $old['notes'] : null,
                $serverSubtotal,
                $serverShipping,
                $serverTotal,
                $paymentMethod,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $itemIns = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stockUpd = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');

            foreach ($lockedProducts as $lp) {
                $itemIns->execute([
                    $orderId,
                    $lp['product_id'],
                    $lp['product_name'],
                    $lp['unit_price'],
                    $lp['quantity'],
                    $lp['line_total'],
                ]);
                $stockUpd->execute([$lp['quantity'], $lp['product_id'], $lp['quantity']]);
                if ($stockUpd->rowCount() === 0) {
                    throw new RuntimeException("Stock conflict for {$lp['product_name']}.");
                }
            }

            $payIns = $pdo->prepare(
                'INSERT INTO payments (order_id, payment_method, transaction_ref, receipt_path, amount, payment_status)
                 VALUES (?, ?, ?, ?, ?, "Pending")'
            );
            $payIns->execute([$orderId, $paymentMethod, $txRefToStore, $uploadedReceiptPath, $serverTotal]);

            if (empty($user['address'])) {
                $addrUpd = $pdo->prepare('UPDATE users SET address = ? WHERE id = ?');
                $addrUpd->execute([$old['delivery_address'], (int)$user['id']]);
            }

            $clearCart = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?');
            $clearCart->execute([$cartId]);

            $pdo->commit();
            unset($_SESSION['checkout_nonce']);
            $_SESSION['last_order_id'] = $orderId;

            if (in_array($paymentMethod, ['Visa Card', 'MasterCard'], true)) {
                redirect(url('payment-gateway.php?order=' . urlencode($orderNumber)));
            }

            redirect(url('order-success.php?order=' . urlencode($orderNumber)));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($uploadedReceiptPath !== null) {
                $abs = __DIR__ . '/' . $uploadedReceiptPath;
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
            $errors['general'] = $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';
?>

<section class="bg-bv-dark text-white py-4">
    <div class="container">
        <h1 class="h2 mb-1">Checkout</h1>
        <p class="small text-light opacity-75 mb-0">Complete your delivery details and choose your payment method.</p>
    </div>
</section>

<section class="container py-5">
    <?php if (isset($errors['general'])): ?>
        <div class="alert alert-danger"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <form action="<?= e(url('checkout.php')) ?>" method="post" enctype="multipart/form-data" class="js-validate" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="checkout_nonce" value="<?= e($_SESSION['checkout_nonce']) ?>">

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm p-4">
                    <h2 class="h4 text-bv-primary fw-bold mb-4">Delivery Details</h2>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="customer_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" id="customer_name" name="customer_name" data-validate="name" class="form-control <?= isset($errors['customer_name']) ? 'is-invalid' : '' ?>" value="<?= e($old['customer_name']) ?>" required>
                            <?php if (isset($errors['customer_name'])): ?><div class="invalid-feedback"><?= e($errors['customer_name']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="customer_email" class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" id="customer_email" name="customer_email" data-validate="email" class="form-control <?= isset($errors['customer_email']) ? 'is-invalid' : '' ?>" value="<?= e($old['customer_email']) ?>" required>
                            <?php if (isset($errors['customer_email'])): ?><div class="invalid-feedback"><?= e($errors['customer_email']) ?></div><?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="customer_phone" class="form-label">Sri Lankan Mobile Number <span class="text-danger">*</span></label>
                        <input type="tel" id="customer_phone" name="customer_phone" data-validate="phone" class="form-control <?= isset($errors['customer_phone']) ? 'is-invalid' : '' ?>" placeholder="0771234567" value="<?= e($old['customer_phone']) ?>" required>
                        <?php if (isset($errors['customer_phone'])): ?><div class="invalid-feedback"><?= e($errors['customer_phone']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="delivery_address" class="form-label">Delivery Address <span class="text-danger">*</span></label>
                        <textarea id="delivery_address" name="delivery_address" data-validate="address" rows="3" class="form-control <?= isset($errors['delivery_address']) ? 'is-invalid' : '' ?>" placeholder="House No, Street, City, District" required><?= e($old['delivery_address']) ?></textarea>
                        <?php if (isset($errors['delivery_address'])): ?><div class="invalid-feedback"><?= e($errors['delivery_address']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="notes" class="form-label">Additional Notes (Optional)</label>
                        <textarea id="notes" name="notes" rows="2" class="form-control" placeholder="Landmark, preferred delivery time, etc."><?= e($old['notes']) ?></textarea>
                    </div>

                    <h3 class="h5 text-bv-primary fw-bold mb-3">Payment Method</h3>

                    <!-- 1. Cash on Delivery -->
                    <div class="border rounded p-3 mb-2 bg-light">
                        <div class="form-check">
                            <input class="form-check-input js-payment-radio" type="radio" name="payment_method" id="payCod" value="Cash on Delivery" <?= $old['payment_method'] === 'Cash on Delivery' ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="payCod">
                                <i class="fa fa-money-bill-wave text-success me-2"></i>Cash on Delivery (COD)
                            </label>
                            <div class="small text-muted ms-4">Pay in cash upon delivery anywhere in Sri Lanka.</div>
                        </div>
                    </div>

                    <?php if ($gatewayReady): ?>
                    <!-- 2. Visa Card (PayHere Hosted Checkout) -->
                    <div class="border rounded p-3 mb-2 bg-light">
                        <div class="form-check">
                            <input class="form-check-input js-payment-radio" type="radio" name="payment_method" id="payVisa" value="Visa Card" <?= $old['payment_method'] === 'Visa Card' ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="payVisa">
                                <i class="fab fa-cc-visa text-primary me-2"></i>Visa Card (<?= e($gatewayCfg['provider']) ?> Secure Checkout)
                            </label>
                            <div class="small text-muted ms-4">Redirects to <?= e($gatewayCfg['provider']) ?> hosted checkout. No card details are stored on BuyVerse.lk.</div>
                        </div>
                    </div>

                    <!-- 3. MasterCard (PayHere Hosted Checkout) -->
                    <div class="border rounded p-3 mb-2 bg-light">
                        <div class="form-check">
                            <input class="form-check-input js-payment-radio" type="radio" name="payment_method" id="payMastercard" value="MasterCard" <?= $old['payment_method'] === 'MasterCard' ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="payMastercard">
                                <i class="fab fa-cc-mastercard text-danger me-2"></i>MasterCard (<?= e($gatewayCfg['provider']) ?> Secure Checkout)
                            </label>
                            <div class="small text-muted ms-4">Redirects to <?= e($gatewayCfg['provider']) ?> hosted checkout. No card details are stored on BuyVerse.lk.</div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- 4. Bank Transfer -->
                    <div class="border rounded p-3 mb-2 bg-light">
                        <div class="form-check">
                            <input class="form-check-input js-payment-radio" type="radio" name="payment_method" id="payBank" value="Bank Transfer" <?= $old['payment_method'] === 'Bank Transfer' ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="payBank">
                                <i class="fa fa-university text-bv-primary me-2"></i>Bank Transfer
                            </label>
                            <div class="small text-muted ms-4">Transfer the order total to our Sri Lankan bank account and upload your transfer receipt.</div>
                        </div>

                        <div id="bankTransferBox" class="mt-3 pt-3 border-top <?= $old['payment_method'] === 'Bank Transfer' ? '' : 'd-none' ?>">
                            <div class="alert alert-info small mb-3">
                                <div class="fw-bold mb-1"><i class="fa fa-landmark me-1"></i>BuyVerse.lk Bank Account Details</div>
                                <div><strong>Bank:</strong> <?= e($settings['bank_name']) ?></div>
                                <div><strong>Account Name:</strong> <?= e($settings['bank_account_name']) ?></div>
                                <div><strong>Account Number:</strong> <?= e($settings['bank_account_number']) ?></div>
                                <div><strong>Branch:</strong> <?= e($settings['bank_branch']) ?></div>
                            </div>

                            <div class="mb-3">
                                <label for="transaction_ref" class="form-label">Bank Transfer Reference Number <span class="text-danger">*</span></label>
                                <input type="text" id="transaction_ref" name="transaction_ref" class="form-control <?= isset($errors['transaction_ref']) ? 'is-invalid' : '' ?>" placeholder="e.g., FT-20261218-0091" value="<?= e($old['transaction_ref']) ?>">
                                <?php if (isset($errors['transaction_ref'])): ?><div class="invalid-feedback"><?= e($errors['transaction_ref']) ?></div><?php endif; ?>
                            </div>

                            <div class="mb-1">
                                <label for="receipt_file" class="form-label">Upload Payment Receipt (JPG, PNG, WEBP, or PDF — Max 2MB) <span class="text-danger">*</span></label>
                                <input type="file" id="receipt_file" name="receipt_file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-control <?= isset($errors['receipt_file']) ? 'is-invalid' : '' ?>">
                                <?php if (isset($errors['receipt_file'])): ?><div class="invalid-feedback"><?= e($errors['receipt_file']) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($errors['payment_method'])): ?><div class="invalid-feedback d-block mt-2"><?= e($errors['payment_method']) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm p-4">
                    <h2 class="h4 text-bv-primary fw-bold mb-4">Order Summary</h2>
                    <ul class="list-group list-group-flush mb-3">
                        <?php foreach ($items as $item): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold"><?= e($item['name']) ?></div>
                                    <small class="text-muted">Qty: <?= (int)$item['quantity'] ?> &times; <?= e(formatPrice($item['unit_price'])) ?></small>
                                </div>
                                <span class="fw-semibold"><?= e(formatPrice($item['line_total'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span><?= e(formatPrice($subtotal)) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Delivery Fee</span>
                        <span><?= $shippingFee > 0 ? e(formatPrice($shippingFee)) : '<span class="text-success fw-semibold">FREE</span>' ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-4">
                        <span class="h5 fw-bold">Total Payable</span>
                        <span class="h5 fw-bold text-bv-primary"><?= e(formatPrice($totalAmount)) ?></span>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="fa fa-check-circle me-2"></i>Place Order
                    </button>
                    <a href="<?= e(url('cart.php')) ?>" class="btn btn-outline-bv w-100 mt-2">Return to Cart</a>
                </div>
            </div>
        </div>
    </form>
</section>

<?php
$extraFooterHtml = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    const bankBox = document.getElementById('bankTransferBox');
    const txInput = document.getElementById('transaction_ref');
    const rcptInput = document.getElementById('receipt_file');
    const radios = document.querySelectorAll('.js-payment-radio');

    function syncPaymentFields() {
        const selected = document.querySelector('.js-payment-radio:checked');
        const isBank = selected && selected.value === 'Bank Transfer';
        if (bankBox) {
            bankBox.classList.toggle('d-none', !isBank);
        }
        if (txInput) {
            if (isBank) {
                txInput.setAttribute('data-validate', 'required');
                txInput.dataset.msg = 'Bank transfer reference number is required.';
            } else {
                txInput.removeAttribute('data-validate');
                txInput.classList.remove('is-invalid', 'is-valid');
            }
        }
        if (rcptInput) {
            rcptInput.required = !!isBank;
        }
    }

    radios.forEach(function (r) {
        r.addEventListener('change', syncPaymentFields);
    });
    syncPaymentFields();
});
</script>
HTML;
require_once __DIR__ . '/includes/footer.php';
?>
