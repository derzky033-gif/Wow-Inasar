<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$user = requireRole(['cashier', 'admin']);
$base = baseUrl();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier &amp; Sales | WOW Inasal</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(baseUrl('assets/css/style.css')) ?>">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand">
            <div>
                <h1>CASHIER COUNTER</h1>
                <div class="topbar-sub">Signed in as <?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars(strtoupper($user['role'])) ?>)</div>
            </div>
        </div>
        <nav class="topbar-nav">
            <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('index.php')) ?>">Kiosk</a>
            <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('queue.php')) ?>">Queue</a>
            <a class="nav-pill active" href="<?= htmlspecialchars(baseUrl('cashier/index.php')) ?>">Cashier</a>
            <?php if ($user['role'] === 'admin'): ?>
                <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('kitchen/index.php')) ?>">Kitchen</a>
                <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('admin/index.php')) ?>">Admin</a>
            <?php endif; ?>
            <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('logout.php')) ?>">Logout</a>
        </nav>
    </header>

    <main class="container">
        <div class="tabs">
            <button type="button" class="tab-btn active" data-tab="orders-tab">Pending Payments</button>
            <button type="button" class="tab-btn" data-tab="sales-tab">Sales Cashier (Daily / Weekly / Monthly)</button>
        </div>

        <section id="orders-tab">
            <div id="cashier-alert"></div>
            <div class="panel-grid-2">
                <div class="card">
                    <h2 style="margin-bottom:0.85rem;">Unpaid Kiosk Orders</h2>
                    <div id="pending-orders-list"></div>
                </div>

                <div class="card">
                    <h2 style="margin-bottom:0.85rem;">Today's Processed Orders</h2>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Queue</th>
                                    <th>Total</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="recent-orders-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <section id="sales-tab" style="display:none;">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Daily Income (Today)</div>
                    <div class="stat-value" id="sale-daily">₱0.00</div>
                    <div class="stat-sub" id="sale-daily-cnt">0 paid orders</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Weekly Income (This Week)</div>
                    <div class="stat-value" id="sale-weekly">₱0.00</div>
                    <div class="stat-sub" id="sale-weekly-cnt">0 paid orders</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Monthly Income (This Month)</div>
                    <div class="stat-value" id="sale-monthly">₱0.00</div>
                    <div class="stat-sub" id="sale-monthly-cnt">0 paid orders</div>
                </div>
            </div>

            <div class="card">
                <h2 style="margin-bottom:0.85rem;">Recent Paid Transactions</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Queue #</th>
                                <th>Type</th>
                                <th>Method</th>
                                <th>Total</th>
                                <th>Tendered</th>
                                <th>Change</th>
                                <th>Cashier</th>
                                <th>Paid At</th>
                            </tr>
                        </thead>
                        <tbody id="sales-transactions-body"></tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <div class="modal-backdrop" id="pay-modal">
        <div class="modal-box">
            <div class="modal-header">
                <h2>Process Payment <span class="badge badge-pending" id="pay-queue-label"></span></h2>
                <button type="button" class="btn btn-outline btn-sm" id="btn-close-pay">Close</button>
            </div>
            <form id="pay-form">
                <input type="hidden" id="pay-order-id">
                <input type="hidden" id="pay-method" value="cash">

                <div class="pay-summary-box">
                    <span class="pay-summary-label">Order Total</span>
                    <span class="pay-summary-amount" id="pay-total-display">₱0.00</span>
                </div>

                <div class="form-group">
                    <label>Payment Method</label>
                    <div class="pay-method-group">
                        <button type="button" class="pay-method-btn active" data-method="cash">Cash</button>
                        <button type="button" class="pay-method-btn" data-method="ewallet">E-Wallet (GCash / Maya)</button>
                    </div>
                </div>

                <div class="form-group" id="cash-section">
                    <label for="pay-tendered">Amount Tendered (₱)</label>
                    <input type="number" step="0.01" min="0" id="pay-tendered" class="pay-tendered-input" placeholder="Enter cash amount" required>
                    <div class="quick-cash-row" id="quick-cash-row">
                        <button type="button" class="quick-cash-btn" data-cash="exact">Exact</button>
                        <button type="button" class="quick-cash-btn" data-cash="100">₱100</button>
                        <button type="button" class="quick-cash-btn" data-cash="200">₱200</button>
                        <button type="button" class="quick-cash-btn" data-cash="500">₱500</button>
                        <button type="button" class="quick-cash-btn" data-cash="1000">₱1000</button>
                    </div>
                </div>

                <div id="ewallet-section" style="display:none;">
                    <div class="ewallet-qr-panel" id="ewallet-qr-panel">
                        <p style="color:#6b7280; text-align:center;">Loading E-Wallet QR...</p>
                    </div>
                    <div class="form-group" style="margin-top:0.75rem;">
                        <label for="pay-reference">Reference / Transaction No. (optional)</label>
                        <input type="text" id="pay-reference" placeholder="e.g. GCash Ref #123456">
                    </div>
                    <div style="margin-top:0.65rem;">
                        <label class="ewallet-confirm-label">
                            <input type="checkbox" id="ewallet-confirmed">
                            <span>I confirm the customer's E-Wallet payment has been received</span>
                        </label>
                    </div>
                </div>

                <div class="pay-change-box" id="pay-change-box">
                    <span class="pay-change-label" id="pay-change-label">Change</span>
                    <span class="pay-change-value" id="pay-change-display">₱0.00</span>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn btn-success btn-block" id="btn-confirm-pay" disabled>Confirm Paid &amp; Send to Kitchen</button>
                </div>
            </form>
        </div>
    </div>

    <script>window.BASE_URL = <?= json_encode($base) ?>;</script>
    <script src="<?= htmlspecialchars(baseUrl('assets/js/app.js')) ?>"></script>
    <script src="<?= htmlspecialchars(baseUrl('assets/js/cashier.js')) ?>"></script>
</body>
</html>
