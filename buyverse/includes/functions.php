<?php
/**
 * Shared Application Helper Functions
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function appBaseUrl(): string
{
    static $baseUrl = null;
    if ($baseUrl !== null) {
        return $baseUrl;
    }

    $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');

    if ($docRoot !== '' && $appRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $relative = substr($appRoot, strlen($docRoot));
        $baseUrl = rtrim($relative, '/');
        return $baseUrl;
    }

    $baseUrl = '';
    return $baseUrl;
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    $base = appBaseUrl();
    if ($clean === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $clean;
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function setFlash(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function getFlashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }
    $flashes = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $flashes;
}

function formatPrice(float|string $amount): string
{
    return 'Rs. ' . number_format((float)$amount, 2);
}

function effectivePrice(array $product): float
{
    if (!empty($product['offer_price']) && (float)$product['offer_price'] > 0 && (float)$product['offer_price'] < (float)$product['price']) {
        return (float)$product['offer_price'];
    }
    return (float)($product['price'] ?? 0);
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item-' . bin2hex(random_bytes(3));
}

function uniqueSlug(PDO $pdo, string $table, string $baseSlug, ?int $excludeId = null): string
{
    $slug = $baseSlug;
    $counter = 1;
    while (true) {
        $sql = "SELECT id FROM `{$table}` WHERE slug = ?";
        $params = [$slug];
        if ($excludeId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $counter++;
        $slug = $baseSlug . '-' . $counter;
    }
}

function uploadProductImage(array $file): string
{
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    $filename = 'prod_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    $destDir = __DIR__ . '/../uploads/products';
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    $destPath = $destDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new RuntimeException('Failed to store uploaded product image.');
    }
    return 'uploads/products/' . $filename;
}

function uploadPaymentReceipt(array $file): string
{
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    $filename = 'rcpt_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    $destDir = __DIR__ . '/../uploads/receipts';
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    $destPath = $destDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new RuntimeException('Failed to store uploaded payment receipt.');
    }
    return 'uploads/receipts/' . $filename;
}

function absoluteUrl(string $path = ''): string
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . url($path);
}

function getSiteSettings(PDO $pdo): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $defaults = [
        'store_name'              => 'BuyVerse.lk',
        'store_email'             => 'order@buyverse.lk',
        'store_phone'             => '011-234-5678 / 077-456-7890',
        'store_address'           => 'No. 6, Colombo Main Street, Colombo 03, Sri Lanka',
        'shipping_fee'            => '500.00',
        'free_shipping_threshold' => '25000.00',
        'low_stock_threshold'     => '5',
        'announcement_text'       => 'Islandwide Cash on Delivery available — Free shipping on orders over Rs. 25,000!',
        'bank_name'               => 'Commercial Bank of Ceylon PLC',
        'bank_account_name'       => 'BuyVerse Electronics (Pvt) Ltd',
        'bank_account_number'     => '100045892301',
        'bank_branch'             => 'Colombo 03 - Kollupitiya Branch',
    ];

    try {
        $stmt = $pdo->query('SELECT setting_key, setting_value FROM site_settings');
        foreach ($stmt->fetchAll() as $row) {
            $defaults[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        // Fallback to defaults if settings table is not yet initialized
    }

    $cached = $defaults;
    return $cached;
}

function getActiveCategories(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, name, slug, description, image FROM categories WHERE is_active = 1 ORDER BY id ASC');
    return $stmt->fetchAll();
}

function getOrCreateCartId(PDO $pdo, ?int $userId): int
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }

    if ($userId !== null) {
        $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if ($row) {
            return (int)$row['id'];
        }

        $ins = $pdo->prepare('INSERT INTO cart (user_id, session_id) VALUES (?, NULL)');
        $ins->execute([$userId]);
        return (int)$pdo->lastInsertId();
    }

    $sid = session_id();
    $stmt = $pdo->prepare('SELECT id FROM cart WHERE session_id = ? AND user_id IS NULL LIMIT 1');
    $stmt->execute([$sid]);
    $row = $stmt->fetch();
    if ($row) {
        return (int)$row['id'];
    }

    $ins = $pdo->prepare('INSERT INTO cart (user_id, session_id) VALUES (NULL, ?)');
    $ins->execute([$sid]);
    return (int)$pdo->lastInsertId();
}

function mergeGuestCartToUser(PDO $pdo, string $oldSessionId, int $userId): void
{
    if ($oldSessionId === '') {
        return;
    }

    $guestStmt = $pdo->prepare('SELECT id FROM cart WHERE session_id = ? AND user_id IS NULL LIMIT 1');
    $guestStmt->execute([$oldSessionId]);
    $guestCart = $guestStmt->fetch();
    if (!$guestCart) {
        return;
    }

    $guestCartId = (int)$guestCart['id'];
    $userCartId = getOrCreateCartId($pdo, $userId);

    $itemsStmt = $pdo->prepare(
        'SELECT ci.product_id, ci.quantity, p.stock
         FROM cart_items ci
         JOIN products p ON p.id = ci.product_id
         WHERE ci.cart_id = ? AND p.is_active = 1'
    );
    $itemsStmt->execute([$guestCartId]);
    $items = $itemsStmt->fetchAll();

    foreach ($items as $item) {
        $pid = (int)$item['product_id'];
        $qty = (int)$item['quantity'];
        $stock = (int)$item['stock'];
        if ($stock <= 0) {
            continue;
        }

        $existingStmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?');
        $existingStmt->execute([$userCartId, $pid]);
        $existing = $existingStmt->fetch();

        if ($existing) {
            $newQty = min($stock, (int)$existing['quantity'] + $qty);
            $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
            $upd->execute([$newQty, $existing['id']]);
        } else {
            $ins = $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
            $ins->execute([$userCartId, $pid, min($stock, $qty)]);
        }
    }

    $del = $pdo->prepare('DELETE FROM cart WHERE id = ?');
    $del->execute([$guestCartId]);
}

function getCartItems(PDO $pdo, ?int $userId): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }

    if ($userId !== null) {
        $cartStmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ? LIMIT 1');
        $cartStmt->execute([$userId]);
    } else {
        $cartStmt = $pdo->prepare('SELECT id FROM cart WHERE session_id = ? AND user_id IS NULL LIMIT 1');
        $cartStmt->execute([session_id()]);
    }

    $cart = $cartStmt->fetch();
    if (!$cart) {
        return [];
    }

    $stmt = $pdo->prepare(
        'SELECT ci.id AS cart_item_id, ci.quantity, p.id AS product_id, p.name, p.slug, p.price, p.offer_price, p.stock, p.image, p.brand, c.name AS category_name
         FROM cart_items ci
         JOIN products p ON p.id = ci.product_id
         JOIN categories c ON c.id = p.category_id
         WHERE ci.cart_id = ? AND p.is_active = 1
         ORDER BY ci.id DESC'
    );
    $stmt->execute([$cart['id']]);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $unit = effectivePrice($row);
        $row['unit_price'] = $unit;
        $row['line_total'] = $unit * (int)$row['quantity'];
    }
    return $rows;
}

function getCartCount(PDO $pdo, ?int $userId): int
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }

    if ($userId !== null) {
        $sql = 'SELECT COALESCE(SUM(ci.quantity), 0) FROM cart_items ci JOIN cart c ON c.id = ci.cart_id WHERE c.user_id = ?';
        $params = [$userId];
    } else {
        $sql = 'SELECT COALESCE(SUM(ci.quantity), 0) FROM cart_items ci JOIN cart c ON c.id = ci.cart_id WHERE c.session_id = ? AND c.user_id IS NULL';
        $params = [session_id()];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function calculateShippingFee(float $subtotal, array $settings): float
{
    if ($subtotal <= 0) {
        return 0.0;
    }
    $threshold = (float)($settings['free_shipping_threshold'] ?? 25000);
    $fee = (float)($settings['shipping_fee'] ?? 500);
    return $subtotal >= $threshold ? 0.0 : $fee;
}

function orderStatusBadgeClass(string $status): string
{
    return match ($status) {
        'Pending'    => 'bg-warning text-dark',
        'Confirmed'  => 'bg-info text-dark',
        'Processing' => 'bg-primary text-white',
        'Shipped'    => 'bg-secondary text-white',
        'Delivered'  => 'bg-success text-white',
        'Cancelled'  => 'bg-danger text-white',
        default      => 'bg-light text-dark',
    };
}

function paymentStatusBadgeClass(string $status): string
{
    return match ($status) {
        'Paid'     => 'bg-success text-white',
        'Pending'  => 'bg-warning text-dark',
        'Failed'   => 'bg-danger text-white',
        'Refunded' => 'bg-secondary text-white',
        default    => 'bg-light text-dark',
    };
}
