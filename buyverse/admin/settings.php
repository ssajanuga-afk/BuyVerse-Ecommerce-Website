<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/payment.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';

$pdo = getPDO();
$adminUser = requireAdminLogin($pdo);
$settings = getSiteSettings($pdo);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $newSettings = [
        'store_name'              => trim((string)($_POST['store_name'] ?? '')),
        'store_email'             => trim((string)($_POST['store_email'] ?? '')),
        'store_phone'             => trim((string)($_POST['store_phone'] ?? '')),
        'store_address'           => trim((string)($_POST['store_address'] ?? '')),
        'shipping_fee'            => trim((string)($_POST['shipping_fee'] ?? '0')),
        'free_shipping_threshold' => trim((string)($_POST['free_shipping_threshold'] ?? '0')),
        'low_stock_threshold'     => trim((string)($_POST['low_stock_threshold'] ?? '5')),
        'announcement_text'       => trim((string)($_POST['announcement_text'] ?? '')),
        'bank_name'               => trim((string)($_POST['bank_name'] ?? '')),
        'bank_account_name'       => trim((string)($_POST['bank_account_name'] ?? '')),
        'bank_account_number'     => trim((string)($_POST['bank_account_number'] ?? '')),
        'bank_branch'             => trim((string)($_POST['bank_branch'] ?? '')),
    ];

    if ($newSettings['store_name'] === '') $errors['store_name'] = 'Store name is required.';
    if ($err = validateEmailAddress($newSettings['store_email'])) $errors['store_email'] = $err;
    if (!is_numeric($newSettings['shipping_fee']) || (float)$newSettings['shipping_fee'] < 0) $errors['shipping_fee'] = 'Invalid shipping fee.';
    if (!is_numeric($newSettings['free_shipping_threshold']) || (float)$newSettings['free_shipping_threshold'] < 0) $errors['free_shipping_threshold'] = 'Invalid threshold.';
    if (filter_var($newSettings['low_stock_threshold'], FILTER_VALIDATE_INT) === false || (int)$newSettings['low_stock_threshold'] < 0) $errors['low_stock_threshold'] = 'Invalid low stock threshold.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($newSettings as $k => $v) {
            $stmt->execute([$k, $v]);
        }
        setFlash('success', 'Store settings updated successfully.');
        redirect(url('admin/settings.php'));
    }
    $settings = array_merge($settings, $newSettings);
}

$pageTitle = 'Store Settings — BuyVerse.lk Admin';
$adminHeading = 'Store Settings';
require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="card border-0 shadow-sm p-4">
    <form method="post" class="js-validate" novalidate>
        <?= csrfField() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Store Name</label>
                <input type="text" name="store_name" data-validate="required" class="form-control <?= isset($errors['store_name']) ? 'is-invalid' : '' ?>" value="<?= e($settings['store_name']) ?>" required>
                <?php if (isset($errors['store_name'])): ?><div class="invalid-feedback"><?= e($errors['store_name']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label">Support Email</label>
                <input type="email" name="store_email" data-validate="email" class="form-control <?= isset($errors['store_email']) ? 'is-invalid' : '' ?>" value="<?= e($settings['store_email']) ?>" required>
                <?php if (isset($errors['store_email'])): ?><div class="invalid-feedback"><?= e($errors['store_email']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label">Contact Phone(s)</label>
                <input type="text" name="store_phone" class="form-control" value="<?= e($settings['store_phone']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Store Address</label>
                <input type="text" name="store_address" class="form-control" value="<?= e($settings['store_address']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Flat Shipping Fee (Rs.)</label>
                <input type="number" step="0.01" min="0" name="shipping_fee" class="form-control <?= isset($errors['shipping_fee']) ? 'is-invalid' : '' ?>" value="<?= e($settings['shipping_fee']) ?>">
                <?php if (isset($errors['shipping_fee'])): ?><div class="invalid-feedback"><?= e($errors['shipping_fee']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Free Shipping Threshold (Rs.)</label>
                <input type="number" step="0.01" min="0" name="free_shipping_threshold" class="form-control <?= isset($errors['free_shipping_threshold']) ? 'is-invalid' : '' ?>" value="<?= e($settings['free_shipping_threshold']) ?>">
                <?php if (isset($errors['free_shipping_threshold'])): ?><div class="invalid-feedback"><?= e($errors['free_shipping_threshold']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
                <label class="form-label">Low Stock Alert Threshold</label>
                <input type="number" min="0" name="low_stock_threshold" class="form-control <?= isset($errors['low_stock_threshold']) ? 'is-invalid' : '' ?>" value="<?= e($settings['low_stock_threshold']) ?>">
                <?php if (isset($errors['low_stock_threshold'])): ?><div class="invalid-feedback"><?= e($errors['low_stock_threshold']) ?></div><?php endif; ?>
            </div>
            <div class="col-12">
                <label class="form-label">Top Bar Announcement</label>
                <input type="text" name="announcement_text" class="form-control" value="<?= e($settings['announcement_text']) ?>">
            </div>

            <div class="col-12 pt-3 border-top">
                <h3 class="h6 text-bv-primary fw-bold mb-0">Bank Transfer Account Details</h3>
            </div>
            <div class="col-md-6">
                <label class="form-label">Bank Name</label>
                <input type="text" name="bank_name" class="form-control" value="<?= e($settings['bank_name']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Account Holder Name</label>
                <input type="text" name="bank_account_name" class="form-control" value="<?= e($settings['bank_account_name']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Account Number</label>
                <input type="text" name="bank_account_number" class="form-control" value="<?= e($settings['bank_account_number']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Branch</label>
                <input type="text" name="bank_branch" class="form-control" value="<?= e($settings['bank_branch']) ?>">
            </div>

            <div class="col-12 pt-3 border-top">
                <div class="alert <?= isCardGatewayConfigured() ? 'alert-success' : 'alert-warning' ?> mb-0 small">
                    <strong>PayHere Visa &amp; MasterCard Gateway:</strong>
                    <?php if (isCardGatewayConfigured()): ?>
                        Configured (Merchant ID present). Sandbox mode: <?= getPaymentGatewayConfig()['sandbox'] ? 'ON' : 'OFF' ?>.
                    <?php else: ?>
                        Not configured. Set <code>PAYHERE_MERCHANT_ID</code> and <code>PAYHERE_MERCHANT_SECRET</code> in <code>config/env.php</code> to enable Visa &amp; MasterCard checkout.
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="mt-4">
            <button type="submit" class="btn btn-primary px-4">Save Settings</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
