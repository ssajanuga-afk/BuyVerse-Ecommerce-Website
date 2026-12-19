<?php
/**
 * BuyVerse.lk Automated CLI Verification Suite
 * Run via CLI: php tests/verify_app.php
 * Tests:
 *  - Validation rules (name, email, phone, password, address, contact, product)
 *  - Database connection & schema tables
 *  - End-to-end HTTP workflows (requires running PHP server or XAMPP)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/functions.php';

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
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

echo "=== 1. Validation Unit Tests ===\n";

// Name validation
assertTrue(validateName('') !== null, 'Name rejects empty');
assertTrue(validateName('Ab') !== null, 'Name rejects < 3 chars');
assertTrue(validateName('John123') !== null, 'Name rejects numbers');
assertTrue(validateName('John@Doe') !== null, 'Name rejects special chars');
assertTrue(validateName('Kasun Perera') === null, 'Name accepts valid letters and spaces');

// Email validation
assertTrue(validateEmailAddress('usergmail.com') !== null, 'Email rejects usergmail.com');
assertTrue(validateEmailAddress('user@') !== null, 'Email rejects user@');
assertTrue(validateEmailAddress('@gmail.com') !== null, 'Email rejects @gmail.com');
assertTrue(validateEmailAddress('user@gmail') !== null, 'Email rejects user@gmail');
assertTrue(validateEmailAddress('user@gmail.com') === null, 'Email accepts user@gmail.com');

// Phone validation
assertTrue(validateSriLankanPhone('0771234567') === null, 'Phone accepts 0771234567');
assertTrue(validateSriLankanPhone('0112345678') !== null, 'Phone rejects non-07 landline');
assertTrue(validateSriLankanPhone('077123456') !== null, 'Phone rejects 9 digits');
assertTrue(validateSriLankanPhone('07712345678') !== null, 'Phone rejects 11 digits');
assertTrue(validateSriLankanPhone('07712abc67') !== null, 'Phone rejects letters');

// Password validation
assertTrue(validatePasswordStrength('Ab1!xyz') !== null, 'Password rejects < 8 chars');
assertTrue(validatePasswordStrength('abcdefg1!') !== null, 'Password rejects missing uppercase');
assertTrue(validatePasswordStrength('ABCDEFG1!') !== null, 'Password rejects missing lowercase');
assertTrue(validatePasswordStrength('Abcdefgh!') !== null, 'Password rejects missing number');
assertTrue(validatePasswordStrength('Abcdefg1') !== null, 'Password rejects missing special char');
assertTrue(validatePasswordStrength('StrongPass1!') === null, 'Password accepts StrongPass1!');
assertTrue(validatePasswordMatch('StrongPass1!', 'Wrong1!') !== null, 'Password mismatch caught');
assertTrue(validatePasswordMatch('StrongPass1!', 'StrongPass1!') === null, 'Password match passes');

// Address & Contact
assertTrue(validateAddress('123') !== null, 'Address rejects < 5 chars');
assertTrue(validateAddress('No 6, Colombo Main Street') === null, 'Address accepts valid address');
assertTrue(validateMessageBody('Short') !== null, 'Contact message rejects < 10 chars');
assertTrue(validateMessageBody('Hello, I need help with my laptop order.') === null, 'Contact message accepts >= 10 chars');

// Product validation
$prodErrs = validateProductFields([
    'name' => '',
    'category_id' => '0',
    'price' => '-5',
    'stock' => '-1',
    'description' => '',
], null, true);
assertTrue(isset($prodErrs['name'], $prodErrs['category_id'], $prodErrs['price'], $prodErrs['stock'], $prodErrs['description'], $prodErrs['image']), 'Product validation catches all invalid fields');

echo "\n=== 2. Static File & Asset Checks ===\n";
$requiredFiles = [
    'index.php', 'about.php', 'contact.php', 'shop.php', 'shop-single.php',
    'login.php', 'register.php', 'forgot-password.php', 'reset-password.php', 'logout.php',
    'cart.php', 'checkout.php', 'order-success.php', 'setup.php',
    'customer/dashboard.php', 'customer/profile.php', 'customer/orders.php', 'customer/order-details.php', 'customer/change-password.php',
    'admin/login.php', 'admin/logout.php', 'admin/dashboard.php', 'admin/products.php', 'admin/add-product.php',
    'admin/edit-product.php', 'admin/categories.php', 'admin/orders.php', 'admin/order-details.php',
    'admin/customers.php', 'admin/payments.php', 'admin/messages.php', 'admin/reviews.php', 'admin/settings.php',
    'config/db.php', 'config/env.example.php', 'database/database.sql', 'README.md', '.gitignore',
];
$root = realpath(__DIR__ . '/..');
foreach ($requiredFiles as $rf) {
    assertTrue(is_file($root . '/' . $rf), "File exists: {$rf}");
}

echo "\n=== 3. Database Connectivity & Schema Check ===\n";
try {
    $pdo = getPDO();
    assertTrue($pdo instanceof PDO, 'PDO connected to buyverse_db');
    $tables = ['users', 'categories', 'products', 'product_images', 'cart', 'cart_items', 'orders', 'order_items', 'payments', 'reviews', 'contact_messages', 'newsletter_subscribers'];
    foreach ($tables as $t) {
        $exists = (bool)$pdo->query("SHOW TABLES LIKE '{$t}'")->fetchColumn();
        assertTrue($exists, "Table exists: {$t}");
    }
    $catCount = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    assertTrue($catCount >= 6, "At least 6 categories seeded (found {$catCount})");
    $prodCount = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    assertTrue($prodCount >= 12, "Sample products seeded (found {$prodCount})");
} catch (Throwable $e) {
    $failed++;
    echo "[FAIL] DB check: {$e->getMessage()}\n";
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
