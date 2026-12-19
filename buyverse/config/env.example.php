<?php
/**
 * Local Environment Configuration Example
 * Copy this file to config/env.php and update with your local credentials.
 * Never commit config/env.php to version control.
 */

return [
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => 'buyverse_db',
    'DB_USER' => 'root',
    'DB_PASS' => '',
    'APP_ENV' => 'development',

    // PayHere Sri Lanka Hosted Payment Gateway (Visa & MasterCard)
    // Leave blank to keep card gateway disabled until real merchant credentials are configured.
    'PAYHERE_MERCHANT_ID'     => '',
    'PAYHERE_MERCHANT_SECRET' => '',
    'PAYHERE_SANDBOX'         => true,
];
