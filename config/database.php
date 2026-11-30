<?php
declare(strict_types=1);

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'wow_inasal_kiosk');
define('DB_USER', 'root');
define('DB_PASS', '');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        ensureSchemaBootstrapped($pdo);
        return $pdo;
    } catch (PDOException $e) {
        if ((int)$e->getCode() === 1049 || str_contains($e->getMessage(), 'Unknown database')) {
            $rootPdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
            $schemaFile = dirname(__DIR__) . '/database/schema.sql';
            if (is_file($schemaFile)) {
                $sql = file_get_contents($schemaFile);
                $rootPdo->exec($sql);
            }
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            return $pdo;
        }
        throw $e;
    }
}

function ensureSchemaBootstrapped(PDO $pdo): void
{
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->fetchColumn() === false) {
        $schemaFile = dirname(__DIR__) . '/database/schema.sql';
        if (is_file($schemaFile)) {
            $sql = file_get_contents($schemaFile);
            $pdo->exec($sql);
        }
        return;
    }

    $ps = $pdo->query("SHOW TABLES LIKE 'payment_settings'");
    if ($ps->fetchColumn() === false) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS payment_settings (
                id INT PRIMARY KEY,
                ewallet_provider VARCHAR(60) NOT NULL DEFAULT 'GCash',
                account_name VARCHAR(120) NOT NULL,
                account_number VARCHAR(40) NOT NULL,
                qr_image_path VARCHAR(255) DEFAULT '',
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB"
        );
        $pdo->exec(
            "INSERT IGNORE INTO payment_settings (id, ewallet_provider, account_name, account_number, qr_image_path)
             VALUES (1, 'GCash', 'Eves Food House - WOW INASAL', '09155813239', '')"
        );
    }

    $colRef = $pdo->query("SHOW COLUMNS FROM orders LIKE 'payment_reference'")->fetch();
    if (!$colRef) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN payment_reference VARCHAR(100) DEFAULT '' AFTER payment_method");
    }

    $colAcc = $pdo->query("SHOW COLUMNS FROM orders LIKE 'ewallet_account'")->fetch();
    if (!$colAcc) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN ewallet_account VARCHAR(150) DEFAULT '' AFTER payment_reference");
    }
}
