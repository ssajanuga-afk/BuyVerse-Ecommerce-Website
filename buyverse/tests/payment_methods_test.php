<?php
/**
 * BuyVerse.lk Payment Methods Verification Suite
 * Tests:
 *  1. Cash on Delivery (COD)
 *  2. Bank Transfer (validation, receipt upload, access control, admin payments view)
 *  3. Visa Card & MasterCard when gateway credentials are NOT configured (must block cleanly)
 *  4. Visa Card & MasterCard when gateway credentials ARE configured (hosted checkout form, return page, IPN signature verification)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$baseNoGw = rtrim($argv[1] ?? 'http://127.0.0.1:8089', '/');
$baseWithGw = rtrim($argv[2] ?? 'http://127.0.0.1:8090', '/');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/payment.php';

class PayClient
{
    private string $cookieFile;

    public function __construct(string $name)
    {
        $this->cookieFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bv_pay_' . $name . '_' . getmypid() . '.cookies';
        if (is_file($this->cookieFile)) @unlink($this->cookieFile);
    }

    public function __destruct()
    {
        if (is_file($this->cookieFile)) @unlink($this->cookieFile);
    }

    public function req(string $method, string $url, array $post = []): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_COOKIEJAR      => $this->cookieFile,
            CURLOPT_COOKIEFILE     => $this->cookieFile,
            CURLOPT_HEADER         => false,
            CURLOPT_TIMEOUT        => 15,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
        }
        $body = (string)curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $effUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);
        return ['status' => $status, 'url' => $effUrl, 'body' => $body];
    }
}

function fieldVal(string $html, string $name): string
{
    if (preg_match('/name=["\']' . preg_quote($name, '/') . '["\'][^>]*value=["\']([^"\']*)["\']/i', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    if (preg_match('/value=["\']([^"\']*)["\'][^>]*name=["\']' . preg_quote($name, '/') . '["\']/i', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    return '';
}

$passed = 0;
$failed = 0;
function ok(bool $cond, string $msg): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$msg}\n";
    } else {
        $failed++;
        echo "[FAIL] {$msg}\n";
    }
}

$pdo = getPDO();
$prodId = (int)$pdo->query("SELECT id FROM products WHERE stock >= 5 AND is_active = 1 LIMIT 1")->fetchColumn();

$c1 = new PayClient('c1');
$c2 = new PayClient('c2');
$adm = new PayClient('adm');

$email1 = 'paytest1.' . time() . '@gmail.com';
$email2 = 'paytest2.' . time() . '@gmail.com';
$admTestEmail = 'payadm.' . time() . '@buyverse.test';
$admTestPass = 'TmpPayAdm_' . bin2hex(random_bytes(5)) . '1!';
$merchantId = getenv('BUYVERSE_PAYHERE_MERCHANT_ID') ?: 'TEST_MERCHANT_ID';
$merchantSecret = getenv('BUYVERSE_PAYHERE_MERCHANT_SECRET') ?: 'TEST_MERCHANT_SECRET';
$createdOrderIds = [];
$createdReceipts = [];

try {
    // Register two test customers
    foreach ([[$c1, $email1, 'Pay Customer One'], [$c2, $email2, 'Pay Customer Two']] as [$cli, $em, $nm]) {
        $rp = $cli->req('GET', $baseNoGw . '/register.php');
        $cli->req('POST', $baseNoGw . '/register.php', [
            'csrf_token'       => fieldVal($rp['body'], 'csrf_token'),
            'full_name'        => $nm,
            'email'            => $em,
            'phone'            => '0771234567',
            'password'         => 'CustPass1!',
            'confirm_password' => 'CustPass1!',
        ]);
    }

    // Helper to add 1 item to cart on a given base URL
    $addItem = static function (PayClient $cli, string $base) use ($prodId): void {
        $sp = $cli->req('GET', $base . '/shop-single.php?id=' . $prodId);
        $cli->req('POST', $base . '/api/cart.php', [
            'csrf_token' => fieldVal($sp['body'], 'csrf_token'),
            'action'     => 'add',
            'product_id' => (string)$prodId,
            'quantity'   => '1',
            'ajax'       => '1',
        ]);
    };

    // 1. Test Checkout shows only COD & Bank Transfer (hides Visa/MasterCard & unavailable messages) when gateway credentials are NOT configured
    $addItem($c1, $baseNoGw);
    $chk = $c1->req('GET', $baseNoGw . '/checkout.php');
    ok(!str_contains($chk['body'], 'Visa Card') && !str_contains($chk['body'], 'MasterCard') && !str_contains($chk['body'], 'Unavailable:') && str_contains($chk['body'], 'Bank Transfer') && str_contains($chk['body'], 'Cash on Delivery'), 'Checkout shows COD & Bank Transfer cleanly without Visa/MasterCard or unavailable error messages');
    ok(!preg_match('/(card_number|cvv|card_cvv)/i', $chk['body']), 'Checkout contains no card number or CVV fields');

    $visaBlocked = $c1->req('POST', $baseNoGw . '/checkout.php', [
        'csrf_token'       => fieldVal($chk['body'], 'csrf_token'),
        'checkout_nonce'   => fieldVal($chk['body'], 'checkout_nonce'),
        'customer_name'    => 'Pay Customer One',
        'customer_email'   => $email1,
        'customer_phone'   => '0771234567',
        'delivery_address' => 'No 10, Galle Road, Colombo',
        'payment_method'   => 'Visa Card',
    ]);
    ok(!str_contains($visaBlocked['url'], 'order-success.php') && str_contains($visaBlocked['body'], 'not configured'), 'Visa Card blocked cleanly when gateway credentials are missing');

    // 2. Test Bank Transfer validation (missing receipt/ref rejected, bad extension rejected, valid PNG accepted)
    $badBank = $c1->req('POST', $baseNoGw . '/checkout.php', [
        'csrf_token'       => fieldVal($visaBlocked['body'], 'csrf_token'),
        'checkout_nonce'   => fieldVal($visaBlocked['body'], 'checkout_nonce'),
        'customer_name'    => 'Pay Customer One',
        'customer_email'   => $email1,
        'customer_phone'   => '0771234567',
        'delivery_address' => 'No 10, Galle Road, Colombo',
        'payment_method'   => 'Bank Transfer',
        'transaction_ref'  => '',
    ]);
    ok(str_contains($badBank['body'], 'reference number is required') && str_contains($badBank['body'], 'receipt upload is required'), 'Bank Transfer requires both transaction reference and receipt upload');

    $tmpPng = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bv_rcpt_' . time() . '.png';
    file_put_contents($tmpPng, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFElEQVR42mNk+M9Qz0AEYBxVSF+FAAhKDveksOjmAAAAAElFTkSuQmCC'));

    $goodBank = $c1->req('POST', $baseNoGw . '/checkout.php', [
        'csrf_token'       => fieldVal($badBank['body'], 'csrf_token'),
        'checkout_nonce'   => fieldVal($badBank['body'], 'checkout_nonce'),
        'customer_name'    => 'Pay Customer One',
        'customer_email'   => $email1,
        'customer_phone'   => '0771234567',
        'delivery_address' => 'No 10, Galle Road, Colombo',
        'payment_method'   => 'Bank Transfer',
        'transaction_ref'  => 'FT-2026-8812',
        'receipt_file'     => new CURLFile($tmpPng, 'image/png', 'slip.png'),
    ]);
    @unlink($tmpPng);

    ok(str_contains($goodBank['url'], 'order-success.php') && str_contains($goodBank['body'], 'FT-2026-8812'), 'Bank Transfer checkout succeeds and displays transaction ref & receipt link');

    $bankPayRow = $pdo->query("SELECT p.*, o.id AS oid FROM payments p JOIN orders o ON o.id = p.order_id WHERE o.customer_email = " . $pdo->quote($email1) . " ORDER BY p.id DESC LIMIT 1")->fetch();
    ok($bankPayRow && $bankPayRow['payment_method'] === 'Bank Transfer' && $bankPayRow['payment_status'] === 'Pending' && !empty($bankPayRow['receipt_path']), 'Bank Transfer payment row saved as Pending with receipt_path');
    if ($bankPayRow) {
        $createdOrderIds[] = (int)$bankPayRow['oid'];
        $createdReceipts[] = __DIR__ . '/../' . $bankPayRow['receipt_path'];

        // Owner can view receipt; Customer 2 is denied (HTTP 403)
        $rOwner = $c1->req('GET', $baseNoGw . '/receipt.php?payment_id=' . (int)$bankPayRow['id']);
        $rOther = $c2->req('GET', $baseNoGw . '/receipt.php?payment_id=' . (int)$bankPayRow['id']);
        ok($rOwner['status'] === 200, 'Owning customer can view uploaded Bank Transfer receipt');
        ok($rOther['status'] === 403, 'Other customer receives HTTP 403 for someone else receipt');
    }

    // 3. Test Cash on Delivery (COD)
    $addItem($c1, $baseNoGw);
    $chkCod = $c1->req('GET', $baseNoGw . '/checkout.php');
    $codRes = $c1->req('POST', $baseNoGw . '/checkout.php', [
        'csrf_token'       => fieldVal($chkCod['body'], 'csrf_token'),
        'checkout_nonce'   => fieldVal($chkCod['body'], 'checkout_nonce'),
        'customer_name'    => 'Pay Customer One',
        'customer_email'   => $email1,
        'customer_phone'   => '0771234567',
        'delivery_address' => 'No 10, Galle Road, Colombo',
        'payment_method'   => 'Cash on Delivery',
    ]);
    ok(str_contains($codRes['url'], 'order-success.php') && str_contains($codRes['body'], 'Cash on Delivery'), 'Cash on Delivery checkout succeeds');
    $codRow = $pdo->query("SELECT p.*, o.id AS oid FROM payments p JOIN orders o ON o.id = p.order_id WHERE o.customer_email = " . $pdo->quote($email1) . " AND p.payment_method = 'Cash on Delivery' ORDER BY p.id DESC LIMIT 1")->fetch();
    if ($codRow) $createdOrderIds[] = (int)$codRow['oid'];

    // 4. Test Visa Card & MasterCard when gateway credentials ARE configured (on $baseWithGw)
    $cGw = new PayClient('cgw');
    $lpGw = $cGw->req('GET', $baseWithGw . '/login.php');
    $cGw->req('POST', $baseWithGw . '/login.php', [
        'csrf_token' => fieldVal($lpGw['body'], 'csrf_token'),
        'email'      => $email1,
        'password'   => 'CustPass1!',
    ]);

    foreach (['Visa Card', 'MasterCard'] as $cardMethod) {
        $addItem($cGw, $baseWithGw);
        $chkCard = $cGw->req('GET', $baseWithGw . '/checkout.php');
        $cardRes = $cGw->req('POST', $baseWithGw . '/checkout.php', [
            'csrf_token'       => fieldVal($chkCard['body'], 'csrf_token'),
            'checkout_nonce'   => fieldVal($chkCard['body'], 'checkout_nonce'),
            'customer_name'    => 'Pay Customer One',
            'customer_email'   => $email1,
            'customer_phone'   => '0771234567',
            'delivery_address' => 'No 10, Galle Road, Colombo',
            'payment_method'   => $cardMethod,
        ]);
        ok(str_contains($cardRes['url'], 'payment-gateway.php') && str_contains($cardRes['body'], 'sandbox.payhere.lk/pay/checkout'), "{$cardMethod} redirects to PayHere hosted gateway form");

        $cardOrd = $pdo->query("SELECT o.id, o.order_number, o.total_amount, p.id AS pid, p.payment_status FROM orders o JOIN payments p ON p.order_id = o.id WHERE o.customer_email = " . $pdo->quote($email1) . " AND p.payment_method = " . $pdo->quote($cardMethod) . " ORDER BY o.id DESC LIMIT 1")->fetch();
        ok($cardOrd && $cardOrd['payment_status'] === 'Pending', "{$cardMethod} starts as Pending before IPN verification");

        if ($cardOrd) {
            $createdOrderIds[] = (int)$cardOrd['id'];

            // Return page before IPN must NOT pretend payment succeeded
            $retPage = $cGw->req('GET', $baseWithGw . '/payment-return.php?order=' . urlencode($cardOrd['order_number']));
            ok(str_contains($retPage['body'], 'Awaiting Gateway Confirmation'), "{$cardMethod} return page does not fake Paid status before IPN");

            // Invalid merchant_id rejected (HTTP 403)
            $badMerchantIpn = $cGw->req('POST', $baseWithGw . '/api/payhere-notify.php', [
                'merchant_id'      => '9999999',
                'order_id'         => $cardOrd['order_number'],
                'payment_id'       => '320029100',
                'payhere_amount'   => number_format((float)$cardOrd['total_amount'], 2, '.', ''),
                'payhere_currency' => 'LKR',
                'status_code'      => '2',
                'md5sig'           => 'ANY',
            ]);
            ok($badMerchantIpn['status'] === 403, "{$cardMethod} IPN rejects mismatched merchant_id");

            // Invalid IPN signature rejected (HTTP 403)
            $badIpn = $cGw->req('POST', $baseWithGw . '/api/payhere-notify.php', [
                'merchant_id'      => $merchantId,
                'order_id'         => $cardOrd['order_number'],
                'payment_id'       => '320029100',
                'payhere_amount'   => number_format((float)$cardOrd['total_amount'], 2, '.', ''),
                'payhere_currency' => 'LKR',
                'status_code'      => '2',
                'md5sig'           => 'INVALID_SIG',
            ]);
            ok($badIpn['status'] === 403, "{$cardMethod} IPN rejects invalid signature");

            // Failed/cancelled IPN (-2) updates payment_status=Failed and payment-return reflects failure without faking Paid
            $amtStr = number_format((float)$cardOrd['total_amount'], 2, '.', '');
            $failSig = strtoupper(md5($merchantId . $cardOrd['order_number'] . $amtStr . 'LKR' . '-2' . strtoupper(md5($merchantSecret))));
            $failIpn = $cGw->req('POST', $baseWithGw . '/api/payhere-notify.php', [
                'merchant_id'      => $merchantId,
                'order_id'         => $cardOrd['order_number'],
                'payment_id'       => 'PH-FAIL-' . $cardOrd['id'],
                'payhere_amount'   => $amtStr,
                'payhere_currency' => 'LKR',
                'status_code'      => '-2',
                'md5sig'           => $failSig,
            ]);
            ok($failIpn['status'] === 200, "{$cardMethod} IPN processes failed status_code=-2");
            $retFailed = $cGw->req('GET', $baseWithGw . '/payment-return.php?order=' . urlencode($cardOrd['order_number']));
            ok(str_contains($retFailed['body'], 'Failed or Declined') && !str_contains($retFailed['body'], 'Order Placed Successfully'), "{$cardMethod} return page displays Failed status and allows retry");

            // Valid IPN signature (status_code=2) marks Paid + Confirmed
            $validSig = strtoupper(md5($merchantId . $cardOrd['order_number'] . $amtStr . 'LKR' . '2' . strtoupper(md5($merchantSecret))));
            $goodIpn = $cGw->req('POST', $baseWithGw . '/api/payhere-notify.php', [
                'merchant_id'      => $merchantId,
                'order_id'         => $cardOrd['order_number'],
                'payment_id'       => 'PH-TX-' . $cardOrd['id'],
                'payhere_amount'   => $amtStr,
                'payhere_currency' => 'LKR',
                'status_code'      => '2',
                'md5sig'           => $validSig,
            ]);
            ok($goodIpn['status'] === 200, "{$cardMethod} IPN accepts valid signature (HTTP 200)");

            $updatedRow = $pdo->query("SELECT o.order_status, p.payment_status, p.transaction_ref FROM orders o JOIN payments p ON p.order_id = o.id WHERE o.id = " . (int)$cardOrd['id'])->fetch();
            ok($updatedRow && $updatedRow['payment_status'] === 'Paid' && $updatedRow['order_status'] === 'Confirmed' && $updatedRow['transaction_ref'] === 'PH-TX-' . $cardOrd['id'], "{$cardMethod} verified IPN sets payment_status=Paid, order_status=Confirmed, and stores transaction_ref");
        }
    }

    // 5. Admin Payments page filter & display check (using ephemeral admin row)
    $pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash, role, is_active) VALUES (?, ?, ?, ?, "admin", 1)')
        ->execute(['Temp Pay Admin', $admTestEmail, '0770000098', password_hash($admTestPass, PASSWORD_DEFAULT)]);
    $admLp = $adm->req('GET', $baseNoGw . '/login.php');
    $adm->req('POST', $baseNoGw . '/login.php', [
        'csrf_token' => fieldVal($admLp['body'], 'csrf_token'),
        'email'      => $admTestEmail,
        'password'   => $admTestPass,
    ]);
    $admPayAll = $adm->req('GET', $baseNoGw . '/admin/payments.php');
    ok($admPayAll['status'] === 200 && str_contains($admPayAll['body'], 'Bank Transfer') && str_contains($admPayAll['body'], 'Cash on Delivery') && str_contains($admPayAll['body'], 'Visa Card') && str_contains($admPayAll['body'], 'MasterCard') && str_contains($admPayAll['body'], 'View Receipt'), 'Admin Payments displays all 4 payment methods and Bank Transfer receipt link');

    $admPayBank = $adm->req('GET', $baseNoGw . '/admin/payments.php?method=Bank+Transfer');
    ok($admPayBank['status'] === 200 && str_contains($admPayBank['body'], 'FT-2026-8812'), 'Admin Payments method filter works');
} finally {
    // Restore product stock & remove test orders/users/receipts
    foreach ($createdOrderIds as $oid) {
        $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
        $items->execute([$oid]);
        $restock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
        foreach ($items->fetchAll() as $it) {
            $restock->execute([(int)$it['quantity'], (int)$it['product_id']]);
        }
        $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$oid]);
    }
    $pdo->prepare('DELETE FROM users WHERE email IN (?, ?, ?)')->execute([$email1, $email2, $admTestEmail]);
    foreach ($createdReceipts as $rf) {
        if (is_file($rf)) @unlink($rf);
    }
}

echo "\nPayment Methods Test Summary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
