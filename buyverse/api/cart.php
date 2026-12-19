<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$pdo = getPDO();
bootstrapAuth($pdo);

$isAjax = !empty($_POST['ajax']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

$respond = function (bool $success, string $message, array $extra = [], ?string $redirectUrl = null) use ($isAjax): never {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($success ? 200 : 400);
        echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
        exit;
    }
    setFlash($success ? 'success' : 'danger', $message);
    redirect($redirectUrl ?? url('cart.php'));
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('cart.php'));
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Session expired. Please refresh and try again.']);
        exit;
    }
    setFlash('danger', 'Security check failed. Please try again.');
    redirect(url('cart.php'));
}

$userId = currentUserId();
$action = (string)($_POST['action'] ?? 'add');
$submitType = (string)($_POST['submit_type'] ?? 'add');
$cartId = getOrCreateCartId($pdo, $userId);

if ($action === 'add') {
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);

    if ($productId === false || $productId <= 0 || $quantity === false || $quantity < 1) {
        $respond(false, 'Invalid product or quantity selected.');
    }

    $stmt = $pdo->prepare('SELECT id, name, stock, is_active FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product || (int)$product['is_active'] !== 1) {
        $respond(false, 'This product is no longer available.');
    }

    $stock = (int)$product['stock'];
    if ($stock <= 0) {
        $respond(false, 'Sorry, ' . $product['name'] . ' is currently out of stock.');
    }

    $checkStmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?');
    $checkStmt->execute([$cartId, $productId]);
    $existing = $checkStmt->fetch();

    $newQty = $existing ? ((int)$existing['quantity'] + (int)$quantity) : (int)$quantity;
    if ($newQty > $stock) {
        $respond(false, "Only {$stock} unit(s) available for {$product['name']}.");
    }

    if ($existing) {
        $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
        $upd->execute([$newQty, $existing['id']]);
    } else {
        $ins = $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
        $ins->execute([$cartId, $productId, $newQty]);
    }

    $count = getCartCount($pdo, $userId);
    if (!$isAjax && $submitType === 'buy') {
        redirect(url('checkout.php'));
    }

    $fallbackRedirect = $_SERVER['HTTP_REFERER'] ?? url('cart.php');
    $respond(true, "{$product['name']} added to your cart.", ['cart_count' => $count], $fallbackRedirect);
}

if ($action === 'update') {
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);

    if ($productId === false || $productId <= 0 || $quantity === false) {
        $respond(false, 'Invalid cart item update.');
    }

    if ($quantity <= 0) {
        $del = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?');
        $del->execute([$cartId, $productId]);
        $respond(true, 'Item removed from cart.', ['cart_count' => getCartCount($pdo, $userId)]);
    }

    $stmt = $pdo->prepare('SELECT name, stock, is_active FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    if (!$product || (int)$product['is_active'] !== 1) {
        $respond(false, 'Product unavailable.');
    }

    if ($quantity > (int)$product['stock']) {
        $respond(false, "Maximum available stock for {$product['name']} is {$product['stock']}.");
    }

    $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND product_id = ?');
    $upd->execute([$quantity, $cartId, $productId]);

    $respond(true, 'Cart updated successfully.', ['cart_count' => getCartCount($pdo, $userId)]);
}

if ($action === 'remove') {
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    if ($productId === false || $productId <= 0) {
        $respond(false, 'Invalid product specified.');
    }

    $del = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?');
    $del->execute([$cartId, $productId]);

    $respond(true, 'Item removed from your cart.', ['cart_count' => getCartCount($pdo, $userId)]);
}

if ($action === 'clear') {
    $del = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?');
    $del->execute([$cartId]);
    $respond(true, 'Your shopping cart has been cleared.', ['cart_count' => 0]);
}

$respond(false, 'Unsupported cart action.');
