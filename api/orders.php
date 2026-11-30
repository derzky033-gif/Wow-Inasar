<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $scope = $_GET['scope'] ?? 'queue';

    if ($scope === 'queue') {
        $stmt = $pdo->query(
            "SELECT id, queue_number, order_type, order_status, last_rung_at, paid_at
             FROM orders
             WHERE payment_status = 'paid'
               AND order_status IN ('prepare', 'cooking', 'ready')
               AND DATE(created_at) = CURDATE()
             ORDER BY id ASC"
        );
        jsonResponse(['ok' => true, 'orders' => $stmt->fetchAll()]);
    }

    if ($scope === 'cashier') {
        requireRole(['cashier', 'admin'], true);

        $pending = $pdo->query(
            "SELECT id, queue_number, order_type, total_amount, payment_status, order_status, created_at
             FROM orders
             WHERE payment_status = 'pending' AND order_status = 'pending_payment'
             ORDER BY id ASC"
        )->fetchAll();

        $recent = $pdo->query(
            "SELECT id, queue_number, order_type, total_amount, payment_status, payment_method, payment_reference, ewallet_account, amount_tendered, change_amount, order_status, paid_at, created_at
             FROM orders
             WHERE payment_status IN ('paid', 'cancelled')
               AND DATE(created_at) = CURDATE()
             ORDER BY id DESC
             LIMIT 30"
        )->fetchAll();

        $pending = attachOrderItems($pdo, $pending);
        $recent = attachOrderItems($pdo, $recent);

        jsonResponse([
            'ok' => true,
            'pending' => $pending,
            'recent' => $recent,
        ]);
    }

    if ($scope === 'kitchen') {
        requireRole(['kitchen', 'admin'], true);

        $orders = $pdo->query(
            "SELECT id, queue_number, order_type, total_amount, order_status, last_rung_at, paid_at, created_at
             FROM orders
             WHERE payment_status = 'paid'
               AND order_status IN ('prepare', 'cooking', 'ready')
             ORDER BY id ASC"
        )->fetchAll();

        $orders = attachOrderItems($pdo, $orders);

        jsonResponse(['ok' => true, 'orders' => $orders]);
    }

    jsonResponse(['ok' => false, 'error' => 'Invalid scope.'], 400);
}

if ($method === 'POST') {
    $payload = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $action = $payload['action'] ?? '';

    if ($action === 'place_order') {
        $orderType = ($payload['order_type'] ?? 'dine_in') === 'take_out' ? 'take_out' : 'dine_in';
        $items = $payload['items'] ?? [];

        if (!is_array($items) || count($items) === 0) {
            jsonResponse(['ok' => false, 'error' => 'Cart cannot be empty.'], 422);
        }

        $cleanItems = [];
        foreach ($items as $entry) {
            $menuId = (int)($entry['menu_item_id'] ?? 0);
            $qty = (int)($entry['quantity'] ?? 0);
            if ($menuId > 0 && $qty > 0) {
                $cleanItems[$menuId] = ($cleanItems[$menuId] ?? 0) + $qty;
            }
        }

        if (count($cleanItems) === 0) {
            jsonResponse(['ok' => false, 'error' => 'No valid items in order.'], 422);
        }

        $pdo->beginTransaction();
        try {
            $ids = array_keys($cleanItems);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT id, name, price, is_available FROM menu_items WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $menuRows = [];
            foreach ($stmt->fetchAll() as $row) {
                $menuRows[(int)$row['id']] = $row;
            }

            $total = 0.0;
            $orderLines = [];
            foreach ($cleanItems as $menuId => $qty) {
                if (!isset($menuRows[$menuId]) || (int)$menuRows[$menuId]['is_available'] !== 1) {
                    throw new RuntimeException('Selected menu item is unavailable.');
                }
                $unitPrice = (float)$menuRows[$menuId]['price'];
                $subtotal = round($unitPrice * $qty, 2);
                $total += $subtotal;
                $orderLines[] = [
                    'menu_item_id' => $menuId,
                    'item_name' => $menuRows[$menuId]['name'],
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ];
            }

            $countStmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE() FOR UPDATE");
            $nextNumber = (int)$countStmt->fetchColumn() + 1;
            $queueNumber = 'Q-' . str_pad((string)$nextNumber, 3, '0', STR_PAD_LEFT);

            $insertOrder = $pdo->prepare(
                "INSERT INTO orders (queue_number, order_type, total_amount, payment_status, order_status)
                 VALUES (?, ?, ?, 'pending', 'pending_payment')"
            );
            $insertOrder->execute([$queueNumber, $orderType, round($total, 2)]);
            $orderId = (int)$pdo->lastInsertId();

            $insertItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, menu_item_id, item_name, unit_price, quantity, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($orderLines as $line) {
                $insertItem->execute([
                    $orderId,
                    $line['menu_item_id'],
                    $line['item_name'],
                    $line['unit_price'],
                    $line['quantity'],
                    $line['subtotal'],
                ]);
            }

            $pdo->commit();

            jsonResponse([
                'ok' => true,
                'order' => [
                    'id' => $orderId,
                    'queue_number' => $queueNumber,
                    'order_type' => $orderType,
                    'total_amount' => round($total, 2),
                    'created_at' => date('Y-m-d H:i:s'),
                    'items' => $orderLines,
                ],
            ]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            jsonResponse(['ok' => false, 'error' => $e->getMessage()], 400);
        }
    }

    if ($action === 'pay_order') {
        $user = requireRole(['cashier', 'admin'], true);

        $orderId = (int)($payload['order_id'] ?? 0);
        $method = ($payload['payment_method'] ?? 'cash') === 'ewallet' ? 'ewallet' : 'cash';
        $tendered = (float)($payload['amount_tendered'] ?? 0);
        $paymentReference = trim((string)($payload['payment_reference'] ?? ''));
        $ewalletConfirmed = !empty($payload['ewallet_confirmed']);

        if ($orderId <= 0) {
            jsonResponse(['ok' => false, 'error' => 'Invalid order ID.'], 422);
        }

        $stmt = $pdo->prepare('SELECT id, total_amount, payment_status, order_status FROM orders WHERE id = ?');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            jsonResponse(['ok' => false, 'error' => 'Order not found.'], 404);
        }
        if ($order['payment_status'] !== 'pending') {
            jsonResponse(['ok' => false, 'error' => 'Order is already processed.'], 409);
        }

        $total = (float)$order['total_amount'];
        $ewalletAccount = '';

        if ($method === 'ewallet') {
            if (!$ewalletConfirmed) {
                jsonResponse(['ok' => false, 'error' => 'Please verify that the E-Wallet payment has been received.'], 422);
            }
            $tendered = $total;
            $psStmt = $pdo->query('SELECT ewallet_provider, account_name, account_number FROM payment_settings WHERE id = 1 LIMIT 1');
            $ps = $psStmt->fetch();
            if ($ps) {
                $ewalletAccount = $ps['ewallet_provider'] . ' | ' . $ps['account_name'] . ' (' . $ps['account_number'] . ')';
            }
            if ($paymentReference === '') {
                $paymentReference = 'QR-VERIFIED';
            }
        }

        if ($tendered < $total) {
            jsonResponse(['ok' => false, 'error' => 'Amount tendered is less than order total.'], 422);
        }

        $change = round($tendered - $total, 2);

        $upd = $pdo->prepare(
            "UPDATE orders
             SET payment_status = 'paid',
                 payment_method = ?,
                 payment_reference = ?,
                 ewallet_account = ?,
                 amount_tendered = ?,
                 change_amount = ?,
                 order_status = 'prepare',
                 cashier_id = ?,
                 paid_at = NOW()
             WHERE id = ?"
        );
        $upd->execute([$method, $paymentReference, $ewalletAccount, $tendered, $change, $user['id'], $orderId]);

        jsonResponse([
            'ok' => true,
            'message' => 'Payment confirmed. Order sent to Kitchen.',
            'change_amount' => $change,
        ]);
    }

    if ($action === 'cancel_order') {
        requireRole(['cashier', 'admin'], true);

        $orderId = (int)($payload['order_id'] ?? 0);
        if ($orderId <= 0) {
            jsonResponse(['ok' => false, 'error' => 'Invalid order ID.'], 422);
        }

        $stmt = $pdo->prepare("SELECT order_status FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            jsonResponse(['ok' => false, 'error' => 'Order not found.'], 404);
        }
        if ($order['order_status'] === 'claimed') {
            jsonResponse(['ok' => false, 'error' => 'Claimed orders cannot be cancelled.'], 409);
        }

        $upd = $pdo->prepare(
            "UPDATE orders SET payment_status = 'cancelled', order_status = 'cancelled' WHERE id = ?"
        );
        $upd->execute([$orderId]);

        jsonResponse(['ok' => true, 'message' => 'Order cancelled.']);
    }

    if ($action === 'update_kitchen_status') {
        requireRole(['kitchen', 'admin'], true);

        $orderId = (int)($payload['order_id'] ?? 0);
        $nextStatus = $payload['next_status'] ?? '';

        $allowedTransitions = [
            'prepare' => 'cooking',
            'cooking' => 'ready',
            'ready' => 'claimed',
        ];

        $stmt = $pdo->prepare("SELECT payment_status, order_status FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            jsonResponse(['ok' => false, 'error' => 'Order not found.'], 404);
        }
        if ($order['payment_status'] !== 'paid') {
            jsonResponse(['ok' => false, 'error' => 'Unpaid orders cannot be processed in Kitchen.'], 403);
        }

        $current = $order['order_status'];
        if (!isset($allowedTransitions[$current]) || $allowedTransitions[$current] !== $nextStatus) {
            jsonResponse(['ok' => false, 'error' => 'Invalid kitchen status transition.'], 422);
        }

        if ($nextStatus === 'ready') {
            $upd = $pdo->prepare("UPDATE orders SET order_status = 'ready', last_rung_at = NOW() WHERE id = ?");
            $upd->execute([$orderId]);
        } elseif ($nextStatus === 'claimed') {
            $upd = $pdo->prepare("UPDATE orders SET order_status = 'claimed', claimed_at = NOW() WHERE id = ?");
            $upd->execute([$orderId]);
        } else {
            $upd = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
            $upd->execute([$nextStatus, $orderId]);
        }

        jsonResponse(['ok' => true, 'order_status' => $nextStatus]);
    }

    if ($action === 'ring_order') {
        requireRole(['kitchen', 'admin'], true);

        $orderId = (int)($payload['order_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT order_status FROM orders WHERE id = ? AND payment_status = 'paid'");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order || $order['order_status'] !== 'ready') {
            jsonResponse(['ok' => false, 'error' => 'Only Ready orders can be rung.'], 422);
        }

        $upd = $pdo->prepare("UPDATE orders SET last_rung_at = NOW() WHERE id = ?");
        $upd->execute([$orderId]);

        jsonResponse(['ok' => true, 'message' => 'Bell rung for order.']);
    }

    jsonResponse(['ok' => false, 'error' => 'Unsupported action.'], 400);
}

jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);

function attachOrderItems(PDO $pdo, array $orders): array
{
    if (count($orders) === 0) {
        return $orders;
    }

    $ids = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT order_id, menu_item_id, item_name, unit_price, quantity, subtotal
         FROM order_items
         WHERE order_id IN ($placeholders)
         ORDER BY id ASC"
    );
    $stmt->execute($ids);

    $grouped = [];
    foreach ($stmt->fetchAll() as $item) {
        $grouped[(int)$item['order_id']][] = $item;
    }

    foreach ($orders as &$order) {
        $order['items'] = $grouped[(int)$order['id']] ?? [];
    }

    return $orders;
}
