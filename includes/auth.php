<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function baseUrl(string $path = ''): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/'));
    $appDir = str_replace('\\', '/', dirname(__DIR__));

    if ($docRoot !== '' && str_starts_with($appDir, $docRoot)) {
        $base = substr($appDir, strlen($docRoot));
    } else {
        $segments = explode('/', trim($scriptName, '/'));
        $base = isset($segments[0]) && $segments[0] !== '' ? '/' . $segments[0] : '';
    }

    $base = rtrim($base, '/');
    if ($path === '') {
        return $base;
    }
    return $base . '/' . ltrim($path, '/');
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user']['id'], $_SESSION['user']['role']);
}

function roleHomePath(string $role): string
{
    return match ($role) {
        'admin' => baseUrl('admin/index.php'),
        'cashier' => baseUrl('cashier/index.php'),
        'kitchen' => baseUrl('kitchen/index.php'),
        default => baseUrl('index.php'),
    };
}

function requireRole(array $allowedRoles, bool $jsonResponse = false): array
{
    if (!isLoggedIn()) {
        if ($jsonResponse) {
            jsonResponse(['ok' => false, 'error' => 'Authentication required.'], 401);
        }
        header('Location: ' . baseUrl('login.php'));
        exit;
    }

    $user = $_SESSION['user'];
    if (!in_array($user['role'], $allowedRoles, true)) {
        if ($jsonResponse) {
            jsonResponse(['ok' => false, 'error' => 'Access denied for your role.'], 403);
        }
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Access Denied</title><link rel="stylesheet" href="' . htmlspecialchars(baseUrl('assets/css/style.css')) . '"></head><body class="auth-body"><div class="auth-card"><h1>403 - Access Denied</h1><p>You do not have permission to access this module.</p><a class="btn btn-primary" href="' . htmlspecialchars(roleHomePath($user['role'])) . '">Go to Your Workspace</a></div></body></html>';
        exit;
    }

    return $user;
}

function jsonResponse(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}
