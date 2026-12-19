<?php
/**
 * BuyVerse.lk End-to-End HTTP + MySQL Integration Test Suite
 * Usage: php tests/integration_test.php http://127.0.0.1:8089
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8089', '/');

require_once __DIR__ . '/../config/db.php';

class HttpClient
{
    private string $cookieFile;

    public function __construct(string $name)
    {
        $this->cookieFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bv_test_' . $name . '_' . getmypid() . '.cookies';
        if (is_file($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    public function __destruct()
    {
        if (is_file($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    public function request(string $method, string $url, array $postFields = [], array $headers = []): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_COOKIEJAR      => $this->cookieFile,
            CURLOPT_COOKIEFILE     => $this->cookieFile,
            CURLOPT_HEADER         => true,
            CURLOPT_TIMEOUT        => 15,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        }
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException("cURL error for {$url}: {$err}");
        }

        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $effectiveUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);

        $body = substr($raw, $headerSize);
        return [
            'status' => $status,
            'url'    => $effectiveUrl,
            'body'   => $body,
        ];
    }

    public function get(string $url): array
    {
        return $this->request('GET', $url);
    }

    public function post(string $url, array $data, array $headers = []): array
    {
        return $this->request('POST', $url, $data, $headers);
    }
}

function extractInputValue(string $html, string $name): string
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

function check(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

function hasNoPhpErrors(string $html): bool
{
    return !preg_match('/(Fatal error|Parse error|Warning:|Notice:|Uncaught PDOException)/i', $html);
}

try {
    $pdo = getPDO();
    check(true, 'Connected to MySQL buyverse_db');

    $anon = new HttpClient('anon');
    $cust = new HttpClient('cust');
    $cust2 = new HttpClient('cust2');
    $admin = new HttpClient('admin');

    // 1. Setup page & initial admin creation (if no admin exists yet)
    $setupPage = $anon->get($baseUrl . '/setup.php');
    check($setupPage['status'] === 200 && hasNoPhpErrors($setupPage['body']), 'GET /setup.php returns 200 cleanly');

    $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($adminCount === 0) {
        $csrf = extractInputValue($setupPage['body'], 'csrf_token');
        $res = $anon->post($baseUrl . '/setup.php', [
            'csrf_token'       => $csrf,
            'step'             => 'create_admin',
            'full_name'        => 'BuyVerse Admin',
            'email'            => 'admin.test@buyverse.lk',
            'phone'            => '0770000001',
            'password'         => 'AdminPass1!',
            'confirm_password' => 'AdminPass1!',
        ]);
        check(str_contains($res['url'], 'login.php'), 'Initial admin created via setup.php and redirected to login.php');
    }
    $lockedSetup = $anon->get($baseUrl . '/setup.php');
    check(str_contains($lockedSetup['body'], 'Locked'), 'setup.php locks admin creation once admin exists');

    // 2. Public pages HTTP 200 + zero PHP errors
    foreach (['index.php', 'about.php', 'contact.php', 'shop.php', 'login.php', 'register.php', 'forgot-password.php', 'cart.php'] as $p) {
        $r = $anon->get($baseUrl . '/' . $p);
        check($r['status'] === 200 && hasNoPhpErrors($r['body']), "Public page /{$p} loads HTTP 200 without PHP errors");
        if ($p === 'about.php') {
            check(!str_contains($r['body'], 'brand_01.png') && !str_contains($r['body'], 'brand_02.png'), 'About page no longer references old fashion brand images');
            foreach (['hp.svg', 'dell.svg', 'lenovo.svg', 'asus.svg', 'acer.svg', 'apple.svg', 'samsung.svg', 'logitech.svg'] as $aboutSvg) {
                check(str_contains($r['body'], 'assets/img/brands/' . $aboutSvg), "About page renders {$aboutSvg}");
            }
        }
        if ($p === 'index.php') {
            check(str_contains($r['body'], 'Trusted Global Brands'), 'Homepage renders Trusted Global Brands section');
            foreach (['apple.svg', 'samsung.svg', 'hp.svg', 'dell.svg', 'lenovo.svg', 'asus.svg', 'acer.svg', 'logitech.svg'] as $brandSvg) {
                $br = $anon->get($baseUrl . '/assets/img/brands/' . $brandSvg);
                check($br['status'] === 200 && str_contains($br['body'], '<svg'), "Brand logo /assets/img/brands/{$brandSvg} serves HTTP 200");
            }
        }
    }

    // 3. Shop search, filter, sort, detail
    $shopSearch = $anon->get($baseUrl . '/shop.php?q=ZenBook');
    check(str_contains($shopSearch['body'], 'ASUS ZenBook 14 OLED Ultra'), 'Search ?q=ZenBook finds ASUS ZenBook');

    $shopCat = $anon->get($baseUrl . '/shop.php?category=gaming-mouse&sort=price_asc');
    check(str_contains($shopCat['body'], 'Logitech G Pro X Superlight 2') && str_contains($shopCat['body'], 'Razer DeathAdder V3'), 'Category filter gaming-mouse works');

    $prodId = (int)$pdo->query("SELECT id FROM products WHERE sku = 'BV-MOU-001' LIMIT 1")->fetchColumn();
    $detail = $anon->get($baseUrl . '/shop-single.php?id=' . $prodId);
    check($detail['status'] === 200 && str_contains($detail['body'], 'Related Products') && hasNoPhpErrors($detail['body']), 'shop-single.php renders product & related products');

    // 4. Customer Registration Validation + Duplicate Email
    $regPage = $cust->get($baseUrl . '/register.php');
    $csrf = extractInputValue($regPage['body'], 'csrf_token');

    $badReg = $cust->post($baseUrl . '/register.php', [
        'csrf_token'       => $csrf,
        'full_name'        => 'Bad123',
        'email'            => 'usergmail.com',
        'phone'            => '0111234567',
        'password'         => 'weak',
        'confirm_password' => 'other',
    ]);
    check(
        str_contains($badReg['body'], 'letters and spaces') &&
        str_contains($badReg['body'], 'valid email') &&
        str_contains($badReg['body'], 'starting with 07') &&
        str_contains($badReg['body'], 'at least 8 characters'),
        'Registration rejects invalid name, email, phone, and weak password'
    );

    $testEmail = 'customer.test.' . time() . '@gmail.com';
    $csrf = extractInputValue($badReg['body'], 'csrf_token');
    $goodReg = $cust->post($baseUrl . '/register.php', [
        'csrf_token'       => $csrf,
        'full_name'        => 'Kasun Test',
        'email'            => $testEmail,
        'phone'            => '0771234567',
        'password'         => 'CustPass1!',
        'confirm_password' => 'CustPass1!',
    ]);
    check(str_contains($goodReg['url'], 'customer/dashboard.php'), 'Valid registration creates customer and logs in');

    // Duplicate email test
    $regPage2 = $cust2->get($baseUrl . '/register.php');
    $csrf2 = extractInputValue($regPage2['body'], 'csrf_token');
    $dupReg = $cust2->post($baseUrl . '/register.php', [
        'csrf_token'       => $csrf2,
        'full_name'        => 'Another User',
        'email'            => $testEmail,
        'phone'            => '0779999999',
        'password'         => 'CustPass1!',
        'confirm_password' => 'CustPass1!',
    ]);
    check(str_contains($dupReg['body'], 'already exists'), 'Registration prevents duplicate email');

    // 5. Customer blocked from Admin Panel
    $custAdminAttempt = $cust->get($baseUrl . '/admin/dashboard.php');
    check(str_contains($custAdminAttempt['url'], 'customer/dashboard.php') && !str_contains($custAdminAttempt['url'], 'admin/dashboard.php'), 'Logged-in customer cannot access /admin/dashboard.php');

    // 6. Add to Cart, Update Cart, Stock Guard, Checkout & Stock Deduction
    $stockBefore = (int)$pdo->query("SELECT stock FROM products WHERE id = {$prodId}")->fetchColumn();
    $shopPageForCsrf = $cust->get($baseUrl . '/shop-single.php?id=' . $prodId);
    $cartCsrf = extractInputValue($shopPageForCsrf['body'], 'csrf_token');

    $addRes = $cust->post($baseUrl . '/api/cart.php', [
        'csrf_token' => $cartCsrf,
        'action'     => 'add',
        'product_id' => (string)$prodId,
        'quantity'   => '2',
        'ajax'       => '1',
    ]);
    $addJson = json_decode($addRes['body'], true);
    check(!empty($addJson['success']) && (int)$addJson['cart_count'] === 2, 'AJAX Add to Cart adds 2 units and returns cart_count=2');

    // Exceeding stock rejected
    $overRes = $cust->post($baseUrl . '/api/cart.php', [
        'csrf_token' => $cartCsrf,
        'action'     => 'update',
        'product_id' => (string)$prodId,
        'quantity'   => (string)($stockBefore + 50),
        'ajax'       => '1',
    ]);
    $overJson = json_decode($overRes['body'], true);
    check(isset($overJson['success']) && $overJson['success'] === false, 'Cart rejects quantity exceeding available stock');

    // Checkout page & order placement
    $chkPage = $cust->get($baseUrl . '/checkout.php');
    $chkCsrf = extractInputValue($chkPage['body'], 'csrf_token');
    $chkNonce = extractInputValue($chkPage['body'], 'checkout_nonce');
    $ordRes = $cust->post($baseUrl . '/checkout.php', [
        'csrf_token'       => $chkCsrf,
        'checkout_nonce'   => $chkNonce,
        'customer_name'    => 'Kasun Test',
        'customer_email'   => $testEmail,
        'customer_phone'   => '0771234567',
        'delivery_address' => 'No 12, Galle Road, Colombo 03',
        'notes'            => 'Call on arrival',
        'payment_method'   => 'Cash on Delivery',
    ]);
    check(str_contains($ordRes['url'], 'order-success.php') && str_contains($ordRes['body'], 'Order Placed Successfully'), 'Checkout places order and redirects to order-success.php');

    $stockAfter = (int)$pdo->query("SELECT stock FROM products WHERE id = {$prodId}")->fetchColumn();
    check($stockAfter === ($stockBefore - 2), "Stock safely deducted from {$stockBefore} to {$stockAfter}");

    // Duplicate checkout submission blocked
    $dupOrd = $cust->post($baseUrl . '/checkout.php', [
        'csrf_token'       => $chkCsrf,
        'checkout_nonce'   => $chkNonce,
        'customer_name'    => 'Kasun Test',
        'customer_email'   => $testEmail,
        'customer_phone'   => '0771234567',
        'delivery_address' => 'No 12, Galle Road, Colombo 03',
        'payment_method'   => 'Cash on Delivery',
    ]);
    check(!str_contains($dupOrd['url'], 'order-success.php'), 'Duplicate checkout submission prevented');

    // Customer order history & isolation
    $ordersPage = $cust->get($baseUrl . '/customer/orders.php');
    check(str_contains($ordersPage['body'], 'BV-'), 'Customer order history shows placed order');

    $placedOrderId = (int)$pdo->query("SELECT id FROM orders WHERE customer_email = " . $pdo->quote($testEmail) . " ORDER BY id DESC LIMIT 1")->fetchColumn();

    // Register second customer and verify isolation
    $testEmail2 = 'other.test.' . time() . '@gmail.com';
    $r2 = $cust2->get($baseUrl . '/register.php');
    $cust2->post($baseUrl . '/register.php', [
        'csrf_token'       => extractInputValue($r2['body'], 'csrf_token'),
        'full_name'        => 'Other Customer',
        'email'            => $testEmail2,
        'phone'            => '0775554444',
        'password'         => 'CustPass1!',
        'confirm_password' => 'CustPass1!',
    ]);
    $isoCheck = $cust2->get($baseUrl . '/customer/order-details.php?id=' . $placedOrderId);
    check(str_contains($isoCheck['url'], 'customer/orders.php') || str_contains($isoCheck['body'], 'access denied'), 'Customer 2 cannot view Customer 1 order details');

    // 7. Contact form & Newsletter
    $cPage = $anon->get($baseUrl . '/contact.php');
    $cRes = $anon->post($baseUrl . '/contact.php', [
        'csrf_token' => extractInputValue($cPage['body'], 'csrf_token'),
        'name'       => 'Saman Silva',
        'email'      => 'saman@gmail.com',
        'subject'    => 'Laptop Availability',
        'message'    => 'Is the ASUS ZenBook available for immediate pickup in Colombo?',
    ]);
    check(str_contains($cRes['body'], 'message has been sent'), 'Contact form saves valid message');

    // 8. Unified Login (/login.php) for Admin & Customer + Admin Panel CRUD
    $admLegacyRedirect = $admin->get($baseUrl . '/admin/login.php');
    check(str_contains($admLegacyRedirect['url'], '/login.php') && !str_contains($admLegacyRedirect['url'], 'admin/login.php'), '/admin/login.php redirects to unified /login.php');

    $admLoginPage = $admin->get($baseUrl . '/login.php');
    check(!str_contains($admLoginPage['body'], 'Staff / Admin Login') && !str_contains($admLoginPage['body'], 'Admin Login portal'), 'Unified /login.php has no separate admin login portal message or link');
    $admCsrf = extractInputValue($admLoginPage['body'], 'csrf_token');

    // Customer logging in via unified /login.php redirects to /customer/dashboard.php
    $custViaUnified = new HttpClient('cust_unified');
    $cLoginPage = $custViaUnified->get($baseUrl . '/login.php');
    $cLoginRes = $custViaUnified->post($baseUrl . '/login.php', [
        'csrf_token' => extractInputValue($cLoginPage['body'], 'csrf_token'),
        'email'      => $testEmail,
        'password'   => 'CustPass1!',
    ]);
    check(str_contains($cLoginRes['url'], 'customer/dashboard.php'), 'Customer login via /login.php redirects to /customer/dashboard.php');

    // Valid admin login via unified /login.php (using an ephemeral test admin row cleaned up at the end)
    $admEmail = 'admin.ephemeral.' . time() . '@buyverse.test';
    $admPass = 'TmpAdm_' . bin2hex(random_bytes(6)) . '1!';
    $pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash, role, is_active) VALUES (?, ?, ?, ?, "admin", 1)')
        ->execute(['Temp Test Admin', $admEmail, '0770000099', password_hash($admPass, PASSWORD_DEFAULT)]);

    $admGood = $admin->post($baseUrl . '/login.php', [
        'csrf_token' => $admCsrf,
        'email'      => $admEmail,
        'password'   => $admPass,
    ]);
    check(str_contains($admGood['url'], 'admin/dashboard.php'), 'Admin login via unified /login.php redirects to /admin/dashboard.php');

    $admCustAttempt = $admin->get($baseUrl . '/customer/dashboard.php');
    check(str_contains($admCustAttempt['url'], 'admin/dashboard.php'), 'Admin cannot access customer-only /customer/dashboard.php');

    foreach (['dashboard.php', 'products.php', 'add-product.php', 'categories.php', 'orders.php', 'customers.php', 'payments.php', 'messages.php', 'reviews.php', 'settings.php'] as $ap) {
        $ar = $admin->get($baseUrl . '/admin/' . $ap);
        check($ar['status'] === 200 && hasNoPhpErrors($ar['body']) && !str_contains($ar['body'], 'offcanvas') && str_contains($ar['body'], 'bv-admin-sidebar'), "Admin page /admin/{$ap} loads HTTP 200 cleanly without duplicate offcanvas nav");
    }

    // Admin cancels the test order and verifies stock is restored
    $aOrdPage = $admin->get($baseUrl . '/admin/order-details.php?id=' . $placedOrderId);
    $aOrdRes = $admin->post($baseUrl . '/admin/order-details.php?id=' . $placedOrderId, [
        'csrf_token'      => extractInputValue($aOrdPage['body'], 'csrf_token'),
        'order_status'    => 'Cancelled',
        'payment_status'  => 'Failed',
        'transaction_ref' => '',
    ]);
    $stockRestored = (int)$pdo->query("SELECT stock FROM products WHERE id = {$prodId}")->fetchColumn();
    check($stockRestored === $stockBefore, "Cancelling order restores stock back to {$stockBefore} (got {$stockRestored})");

    // Admin add product with real temp PNG
    $tmpPng = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bv_test_prod.png';
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFElEQVR42mNk+M9Qz0AEYBxVSF+FAAhKDveksOjmAAAAAElFTkSuQmCC');
    file_put_contents($tmpPng, $pngBytes);

    $addProdPage = $admin->get($baseUrl . '/admin/add-product.php');
    $catId = (int)$pdo->query("SELECT id FROM categories LIMIT 1")->fetchColumn();
    $addProdRes = $admin->post($baseUrl . '/admin/add-product.php', [
        'csrf_token'  => extractInputValue($addProdPage['body'], 'csrf_token'),
        'name'        => 'Test USB-C Adapter Pro',
        'category_id' => (string)$catId,
        'brand'       => 'Anker',
        'price'       => '9500',
        'stock'       => '15',
        'description' => 'Automated test product description.',
        'is_active'   => '1',
        'image'       => new CURLFile($tmpPng, 'image/png', 'test.png'),
    ]);
    check(str_contains($addProdRes['url'], 'admin/products.php') && str_contains($addProdRes['body'], 'Test USB-C Adapter Pro'), 'Admin can add a product with validated PNG image upload');

    $addedProd = $pdo->query("SELECT id, image FROM products WHERE name = 'Test USB-C Adapter Pro' ORDER BY id DESC LIMIT 1")->fetch();
    if ($addedProd) {
        // Delete test uploaded image & product via admin/products.php
        $delRes = $admin->post($baseUrl . '/admin/products.php', [
            'csrf_token' => extractInputValue($addProdRes['body'], 'csrf_token'),
            'action'     => 'delete',
            'product_id' => (string)$addedProd['id'],
        ]);
        check(str_contains($delRes['body'], 'deleted'), 'Admin can delete test product');
        $imgAbs = __DIR__ . '/../' . $addedProd['image'];
        if (is_file($imgAbs)) @unlink($imgAbs);
    }
    @unlink($tmpPng);

    // Clean up test rows created during integration test so DB remains spotless
    $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$placedOrderId]);
    $pdo->prepare("DELETE FROM users WHERE email IN (?, ?, ?, 'admin.test@buyverse.lk')")->execute([$testEmail, $testEmail2, $admEmail]);
    $pdo->prepare("DELETE FROM contact_messages WHERE email = 'saman@gmail.com'")->execute();

} catch (Throwable $e) {
    $failed++;
    echo "[FAIL] Exception: {$e->getMessage()}\n";
}

echo "\nIntegration Summary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
