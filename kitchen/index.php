<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$user = requireRole(['kitchen', 'admin']);
$base = baseUrl();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen Display | WOW Inasal</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(baseUrl('assets/css/style.css')) ?>">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand">
            <div>
                <h1>KITCHEN DISPLAY SYSTEM</h1>
                <div class="topbar-sub">Paid Orders Queue &bull; <?= htmlspecialchars($user['full_name']) ?></div>
            </div>
        </div>
        <nav class="topbar-nav">
            <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('queue.php')) ?>">Queue Monitor</a>
            <?php if ($user['role'] === 'admin'): ?>
                <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('cashier/index.php')) ?>">Cashier</a>
                <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('admin/index.php')) ?>">Admin</a>
            <?php endif; ?>
            <a class="nav-pill active" href="<?= htmlspecialchars(baseUrl('kitchen/index.php')) ?>">Kitchen</a>
            <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('logout.php')) ?>">Logout</a>
        </nav>
    </header>

    <main class="container">
        <div id="kitchen-alert"></div>
        <div class="kitchen-board">
            <section class="kitchen-col">
                <div class="kitchen-col-header">
                    <span>PREPARE</span>
                    <span class="badge badge-prepare" id="cnt-prepare">0</span>
                </div>
                <div id="col-prepare"></div>
            </section>

            <section class="kitchen-col">
                <div class="kitchen-col-header">
                    <span>COOKING</span>
                    <span class="badge badge-cooking" id="cnt-cooking">0</span>
                </div>
                <div id="col-cooking"></div>
            </section>

            <section class="kitchen-col">
                <div class="kitchen-col-header">
                    <span>READY &amp; RING</span>
                    <span class="badge badge-ready" id="cnt-ready">0</span>
                </div>
                <div id="col-ready"></div>
            </section>
        </div>
    </main>

    <script>window.BASE_URL = <?= json_encode($base) ?>;</script>
    <script src="<?= htmlspecialchars(baseUrl('assets/js/app.js')) ?>"></script>
    <script src="<?= htmlspecialchars(baseUrl('assets/js/kitchen.js')) ?>"></script>
</body>
</html>
