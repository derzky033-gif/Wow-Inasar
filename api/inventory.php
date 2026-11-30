<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireRole(['admin'], true);

$pdo = getDB();
$items = $pdo->query(
    'SELECT id, name, unit, stock_qty, min_stock_qty, updated_at,
            CASE WHEN stock_qty <= min_stock_qty THEN 1 ELSE 0 END AS is_low_stock
     FROM ingredients
     ORDER BY is_low_stock DESC, name ASC'
)->fetchAll();

$lowCount = 0;
foreach ($items as $item) {
    if ((int)$item['is_low_stock'] === 1) {
        $lowCount++;
    }
}

jsonResponse([
    'ok' => true,
    'items' => $items,
    'low_stock_count' => $lowCount,
    'total_count' => count($items),
]);
