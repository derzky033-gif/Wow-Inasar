<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireRole(['cashier', 'admin'], true);

$pdo = getDB();

$daily = $pdo->query(
    "SELECT COALESCE(SUM(total_amount), 0) AS total, COUNT(*) AS orders_count
     FROM orders
     WHERE payment_status = 'paid' AND DATE(paid_at) = CURDATE()"
)->fetch();

$weekly = $pdo->query(
    "SELECT COALESCE(SUM(total_amount), 0) AS total, COUNT(*) AS orders_count
     FROM orders
     WHERE payment_status = 'paid' AND YEARWEEK(paid_at, 1) = YEARWEEK(CURDATE(), 1)"
)->fetch();

$monthly = $pdo->query(
    "SELECT COALESCE(SUM(total_amount), 0) AS total, COUNT(*) AS orders_count
     FROM orders
     WHERE payment_status = 'paid' AND YEAR(paid_at) = YEAR(CURDATE()) AND MONTH(paid_at) = MONTH(CURDATE())"
)->fetch();

$transactions = $pdo->query(
    "SELECT o.id, o.queue_number, o.order_type, o.total_amount, o.payment_method, o.payment_reference, o.ewallet_account, o.amount_tendered, o.change_amount, o.order_status, o.paid_at, u.full_name AS cashier_name
     FROM orders o
     LEFT JOIN users u ON u.id = o.cashier_id
     WHERE o.payment_status = 'paid'
     ORDER BY o.paid_at DESC
     LIMIT 25"
)->fetchAll();

jsonResponse([
    'ok' => true,
    'summary' => [
        'daily_income' => (float)$daily['total'],
        'daily_orders' => (int)$daily['orders_count'],
        'weekly_income' => (float)$weekly['total'],
        'weekly_orders' => (int)$weekly['orders_count'],
        'monthly_income' => (float)$monthly['total'],
        'monthly_orders' => (int)$monthly['orders_count'],
    ],
    'transactions' => $transactions,
]);
