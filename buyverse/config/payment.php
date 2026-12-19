<?php
/**
 * Payment Gateway Configuration & PayHere Signature Helpers
 * Supports Visa Card & MasterCard via PayHere Hosted Checkout without touching or storing card numbers/CVV.
 */

declare(strict_types=1);

function getPaymentGatewayConfig(): array
{
    $envFile = __DIR__ . '/env.php';
    $fileConfig = is_file($envFile) ? (require $envFile) : [];

    $merchantId = getenv('BUYVERSE_PAYHERE_MERCHANT_ID') ?: (string)($fileConfig['PAYHERE_MERCHANT_ID'] ?? '');
    $merchantSecret = getenv('BUYVERSE_PAYHERE_MERCHANT_SECRET') ?: (string)($fileConfig['PAYHERE_MERCHANT_SECRET'] ?? '');
    $sandboxEnv = getenv('BUYVERSE_PAYHERE_SANDBOX');
    $isSandbox = $sandboxEnv !== false
        ? filter_var($sandboxEnv, FILTER_VALIDATE_BOOLEAN)
        : (bool)($fileConfig['PAYHERE_SANDBOX'] ?? true);

    return [
        'provider'        => 'PayHere',
        'merchant_id'     => trim($merchantId),
        'merchant_secret' => trim($merchantSecret),
        'sandbox'         => $isSandbox,
        'checkout_url'    => $isSandbox
            ? 'https://sandbox.payhere.lk/pay/checkout'
            : 'https://www.payhere.lk/pay/checkout',
        'currency'        => 'LKR',
    ];
}

function isCardGatewayConfigured(): bool
{
    $cfg = getPaymentGatewayConfig();
    return $cfg['merchant_id'] !== '' && $cfg['merchant_secret'] !== '';
}

function generatePayHereCheckoutHash(string $merchantId, string $orderNumber, float $amount, string $currency, string $merchantSecret): string
{
    $formattedAmount = number_format($amount, 2, '.', '');
    $hashedSecret = strtoupper(md5($merchantSecret));
    return strtoupper(md5($merchantId . $orderNumber . $formattedAmount . $currency . $hashedSecret));
}

function verifyPayHereNotifySignature(array $post, string $merchantSecret, ?string $expectedMerchantId = null): bool
{
    $merchantId = (string)($post['merchant_id'] ?? '');
    $orderId = (string)($post['order_id'] ?? '');
    $payhereAmount = (string)($post['payhere_amount'] ?? '');
    $payhereCurrency = (string)($post['payhere_currency'] ?? '');
    $statusCode = (string)($post['status_code'] ?? '');
    $md5Sig = strtoupper((string)($post['md5sig'] ?? ''));

    if ($merchantId === '' || $orderId === '' || $md5Sig === '' || $merchantSecret === '') {
        return false;
    }

    if ($expectedMerchantId !== null && $expectedMerchantId !== '' && !hash_equals($expectedMerchantId, $merchantId)) {
        return false;
    }

    $localSig = strtoupper(md5(
        $merchantId .
        $orderId .
        $payhereAmount .
        $payhereCurrency .
        $statusCode .
        strtoupper(md5($merchantSecret))
    ));

    return hash_equals($localSig, $md5Sig);
}
