<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

const QR_MAX_BYTES = 5 * 1024 * 1024;
const QR_ALLOWED_MIMES = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

function qrUploadError(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'QR image must not exceed 5 MB.',
        UPLOAD_ERR_PARTIAL => 'QR image was only partially uploaded. Please try again.',
        UPLOAD_ERR_NO_TMP_DIR => 'Server is missing a temporary folder for uploads.',
        UPLOAD_ERR_CANT_WRITE => 'Server could not write the uploaded file to disk.',
        UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the QR image upload.',
        default => 'QR image upload failed.',
    };
}

function ensureQrDirectory(string $dir): ?string
{
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return 'Could not create the uploads/qr folder on the server.';
    }

    if (!is_writable($dir)) {
        @chmod($dir, 0775);
        clearstatcache(true, $dir);

        if (!is_writable($dir)) {
            return 'The uploads/qr folder is not writable by the web server. Check its folder permissions.';
        }
    }

    return null;
}

function storeQrImage(array $file): array
{
    $errorCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => qrUploadError($errorCode), 'status' => 400];
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Invalid upload source.', 'status' => 400];
    }

    if ((int)$file['size'] > QR_MAX_BYTES) {
        return ['ok' => false, 'error' => 'QR image must not exceed 5 MB.', 'status' => 422];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($file['tmp_name']);
    if (!isset(QR_ALLOWED_MIMES[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, and WEBP images are allowed.', 'status' => 422];
    }

    $uploadDir = dirname(__DIR__) . '/uploads/qr';
    $dirError = ensureQrDirectory($uploadDir);
    if ($dirError !== null) {
        return ['ok' => false, 'error' => $dirError, 'status' => 500];
    }

    $filename = 'ewallet_qr_' . bin2hex(random_bytes(6)) . '.' . QR_ALLOWED_MIMES[$mime];
    $destination = $uploadDir . '/' . $filename;

    $saved = move_uploaded_file($file['tmp_name'], $destination);
    if (!$saved) {
        $saved = @copy($file['tmp_name'], $destination);
    }

    if (!$saved) {
        return [
            'ok' => false,
            'error' => 'Failed to save QR image. Check the uploads/qr folder permissions.',
            'status' => 500,
        ];
    }

    @chmod($destination, 0644);

    return ['ok' => true, 'path' => 'uploads/qr/' . $filename];
}

function removeOldQrImage(string $oldPath, string $newPath): void
{
    if ($oldPath === '' || $oldPath === $newPath || !str_starts_with($oldPath, 'uploads/qr/')) {
        return;
    }

    $oldFile = dirname(__DIR__) . '/' . $oldPath;
    if (is_file($oldFile)) {
        @unlink($oldFile);
    }
}

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireRole(['cashier', 'admin'], true);

    $stmt = $pdo->query('SELECT id, ewallet_provider, account_name, account_number, qr_image_path, updated_at FROM payment_settings WHERE id = 1 LIMIT 1');
    $settings = $stmt->fetch();

    if (!$settings) {
        $settings = [
            'id' => 1,
            'ewallet_provider' => 'GCash',
            'account_name' => 'Eves Food House - WOW INASAL',
            'account_number' => '09155813239',
            'qr_image_path' => '',
        ];
    }

    jsonResponse(['ok' => true, 'settings' => $settings]);
}

if ($method === 'POST') {
    requireRole(['admin'], true);

    $provider = trim((string)($_POST['ewallet_provider'] ?? 'GCash'));
    $accountName = trim((string)($_POST['account_name'] ?? ''));
    $accountNumber = trim((string)($_POST['account_number'] ?? ''));

    if ($provider === '' || $accountName === '' || $accountNumber === '') {
        jsonResponse(['ok' => false, 'error' => 'Provider, owner account name, and account number are required.'], 422);
    }

    $existingStmt = $pdo->query('SELECT qr_image_path FROM payment_settings WHERE id = 1 LIMIT 1');
    $existing = $existingStmt->fetch();
    $oldQrPath = (string)($existing['qr_image_path'] ?? '');
    $qrPath = $oldQrPath;

    if (isset($_FILES['qr_image']) && (int)($_FILES['qr_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $result = storeQrImage($_FILES['qr_image']);
        if (!$result['ok']) {
            jsonResponse(['ok' => false, 'error' => $result['error']], $result['status']);
        }
        $qrPath = $result['path'];
    }

    $stmt = $pdo->prepare(
        'INSERT INTO payment_settings (id, ewallet_provider, account_name, account_number, qr_image_path)
         VALUES (1, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            ewallet_provider = VALUES(ewallet_provider),
            account_name = VALUES(account_name),
            account_number = VALUES(account_number),
            qr_image_path = VALUES(qr_image_path)'
    );
    $stmt->execute([$provider, $accountName, $accountNumber, $qrPath]);

    removeOldQrImage($oldQrPath, $qrPath);

    jsonResponse([
        'ok' => true,
        'message' => 'E-Wallet settings saved.',
        'settings' => [
            'id' => 1,
            'ewallet_provider' => $provider,
            'account_name' => $accountName,
            'account_number' => $accountNumber,
            'qr_image_path' => $qrPath,
        ],
    ]);
}

jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);