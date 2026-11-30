<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$base = baseUrl();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Monitor | WOW Inasal</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(baseUrl('assets/css/style.css')) ?>">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand">
            <div>
                <h1>WOW INASAL - LIVE QUEUE</h1>
                <div class="topbar-sub">Real-Time Order Status Display</div>
            </div>
        </div>
        <nav class="topbar-nav">
            <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('index.php')) ?>">Kiosk</a>
            <a class="nav-pill active" href="<?= htmlspecialchars(baseUrl('queue.php')) ?>">Queue Monitor</a>
            <?php if (isLoggedIn()): ?>
                <a class="nav-pill" href="<?= htmlspecialchars(roleHomePath($_SESSION['user']['role'])) ?>">Staff Panel</a>
            <?php else: ?>
                <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('login.php')) ?>">Staff Login</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="container">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
            <p style="color:#4b5563;">Orders appear here once payment is confirmed at the Cashier.</p>
            <button type="button" class="btn btn-outline btn-sm" id="btn-enable-sound">Enable Bell Sound</button>
        </div>

        <div class="queue-display-grid">
            <section class="queue-board-col">
                <h2 style="color:#9a3412;">Preparing / Cooking</h2>
                <div class="queue-numbers-wrap" id="queue-preparing"></div>
            </section>

            <section class="queue-board-col">
                <h2 style="color:#166534;">Ready for Pickup</h2>
                <div class="queue-numbers-wrap" id="queue-ready"></div>
            </section>
        </div>
    </main>

    <script>window.BASE_URL = <?= json_encode($base) ?>;</script>
    <script src="<?= htmlspecialchars(baseUrl('assets/js/app.js')) ?>"></script>
    <script src="<?= htmlspecialchars(baseUrl('assets/js/queue.js')) ?>"></script>
</body>
</html>
