<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getDB();
    echo 'DB OK<br>';
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        echo $table . '<br>';
    }
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage();
}