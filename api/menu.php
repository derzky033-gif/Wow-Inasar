<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $includeAll = isset($_GET['all']) && $_GET['all'] === '1';
    if ($includeAll) {
        requireRole(['admin'], true);
    }

    $categories = $pdo->query('SELECT id, name, sort_order FROM categories ORDER BY sort_order ASC, id ASC')->fetchAll();

    if ($includeAll) {
        $items = $pdo->query(
            'SELECT m.*, c.name AS category_name
             FROM menu_items m
             JOIN categories c ON c.id = m.category_id
             ORDER BY c.sort_order ASC, m.id ASC'
        )->fetchAll();
    } else {
        $items = $pdo->query(
            'SELECT m.*, c.name AS category_name
             FROM menu_items m
             JOIN categories c ON c.id = m.category_id
             WHERE m.is_available = 1
             ORDER BY c.sort_order ASC, m.id ASC'
        )->fetchAll();
    }

    jsonResponse([
        'ok' => true,
        'categories' => $categories,
        'items' => $items,
    ]);
}

if ($method === 'POST') {
    requireRole(['admin'], true);

    $action = $_POST['action'] ?? '';
    if ($action === '') {
        $raw = json_decode(file_get_contents('php://input') ?: '', true);
        if (is_array($raw)) {
            $action = $raw['action'] ?? '';
            $_POST = $raw;
        }
    }

    if ($action === 'create') {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $code = trim((string)($_POST['code'] ?? ''));
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $price = (float)($_POST['price'] ?? 0);
        $isAvailable = isset($_POST['is_available']) ? (int)$_POST['is_available'] : 1;

        if ($categoryId <= 0 || $name === '' || $price <= 0) {
            jsonResponse(['ok' => false, 'error' => 'Category, item name, and valid price are required.'], 422);
        }

        $imagePath = handleImageUpload($_FILES['image'] ?? null);

        $stmt = $pdo->prepare(
            'INSERT INTO menu_items (category_id, code, name, description, price, image_path, is_available)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$categoryId, $code, $name, $description, $price, $imagePath, $isAvailable ? 1 : 0]);

        jsonResponse(['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Menu item added.']);
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $code = trim((string)($_POST['code'] ?? ''));
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $price = (float)($_POST['price'] ?? 0);
        $isAvailable = isset($_POST['is_available']) ? (int)$_POST['is_available'] : 1;

        if ($id <= 0 || $categoryId <= 0 || $name === '' || $price <= 0) {
            jsonResponse(['ok' => false, 'error' => 'Valid item ID, category, name, and price are required.'], 422);
        }

        $existing = $pdo->prepare('SELECT image_path FROM menu_items WHERE id = ?');
        $existing->execute([$id]);
        $row = $existing->fetch();
        if (!$row) {
            jsonResponse(['ok' => false, 'error' => 'Menu item not found.'], 404);
        }

        $imagePath = $row['image_path'];
        if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $newImage = handleImageUpload($_FILES['image']);
            if ($imagePath !== '' && str_starts_with($imagePath, 'uploads/menu/')) {
                $oldFile = dirname(__DIR__) . '/' . $imagePath;
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $imagePath = $newImage;
        }

        $stmt = $pdo->prepare(
            'UPDATE menu_items
             SET category_id = ?, code = ?, name = ?, description = ?, price = ?, image_path = ?, is_available = ?
             WHERE id = ?'
        );
        $stmt->execute([$categoryId, $code, $name, $description, $price, $imagePath, $isAvailable ? 1 : 0, $id]);

        jsonResponse(['ok' => true, 'message' => 'Menu item updated.']);
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['ok' => false, 'error' => 'Invalid menu item ID.'], 422);
        }

        $existing = $pdo->prepare('SELECT image_path FROM menu_items WHERE id = ?');
        $existing->execute([$id]);
        $row = $existing->fetch();
        if (!$row) {
            jsonResponse(['ok' => false, 'error' => 'Menu item not found.'], 404);
        }

        if ($row['image_path'] !== '' && str_starts_with($row['image_path'], 'uploads/menu/')) {
            $oldFile = dirname(__DIR__) . '/' . $row['image_path'];
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        $stmt = $pdo->prepare('DELETE FROM menu_items WHERE id = ?');
        $stmt->execute([$id]);

        jsonResponse(['ok' => true, 'message' => 'Menu item deleted.']);
    }

    jsonResponse(['ok' => false, 'error' => 'Unsupported action.'], 400);
}

jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);

function handleImageUpload(?array $file): string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['ok' => false, 'error' => 'Image upload failed.'], 400);
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        jsonResponse(['ok' => false, 'error' => 'Image size must not exceed 5 MB.'], 422);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        jsonResponse(['ok' => false, 'error' => 'Only JPG, PNG, and WEBP images are allowed.'], 422);
    }

    $uploadDir = dirname(__DIR__) . '/uploads/menu';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $filename = 'menu_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        jsonResponse(['ok' => false, 'error' => 'Failed to save uploaded image.'], 500);
    }

    return 'uploads/menu/' . $filename;
}
