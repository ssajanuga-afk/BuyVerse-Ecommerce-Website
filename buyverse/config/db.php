<?php
/**
 * PDO Database Connection
 * Loads credentials from environment variables or gitignored config/env.php.
 */

declare(strict_types=1);

function getDbConfig(): array
{
    $envFile = __DIR__ . '/env.php';
    $fileConfig = is_file($envFile) ? (require $envFile) : [];

    return [
        'host' => getenv('BUYVERSE_DB_HOST') ?: ($fileConfig['DB_HOST'] ?? '127.0.0.1'),
        'port' => getenv('BUYVERSE_DB_PORT') ?: ($fileConfig['DB_PORT'] ?? '3306'),
        'name' => getenv('BUYVERSE_DB_NAME') ?: ($fileConfig['DB_NAME'] ?? 'buyverse_db'),
        'user' => getenv('BUYVERSE_DB_USER') ?: ($fileConfig['DB_USER'] ?? 'root'),
        'pass' => getenv('BUYVERSE_DB_PASS') !== false ? getenv('BUYVERSE_DB_PASS') : ($fileConfig['DB_PASS'] ?? ''),
        'env'  => getenv('BUYVERSE_APP_ENV') ?: ($fileConfig['APP_ENV'] ?? 'production'),
    ];
}

function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = getDbConfig();
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $cfg['host'],
        $cfg['port'],
        $cfg['name']
    );

    try {
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log('BuyVerse DB Connection Error: ' . $e->getMessage());
        http_response_code(500);
        exit('Service temporarily unavailable. Please verify database configuration.');
    }

    return $pdo;
}
