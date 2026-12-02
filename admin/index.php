<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$user = requireRole(['admin']);
$base = baseUrl();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | WOW Inasal</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(baseUrl('assets/css/style.css')) ?>">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand">
            <div>
                <h1>ADMIN CONTROL PANEL</h1>
                <div class="topbar-sub">Signed in as <?= htmlspecialchars($user['full_name']) ?></div>
            </div>
        </div>
        <nav class="topbar-nav">
            <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('index.php')) ?>">Kiosk</a>
            <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('queue.php')) ?>">Queue</a>
            <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('cashier/index.php')) ?>">Cashier</a>
            <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('kitchen/index.php')) ?>">Kitchen</a>
            <a class="nav-pill active" href="<?= htmlspecialchars(baseUrl('admin/index.php')) ?>">Admin</a>
            <a class="nav-pill" href="<?= htmlspecialchars(baseUrl('logout.php')) ?>">Logout</a>
        </nav>
    </header>

    <main class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Daily Income</div>
                <div class="stat-value" id="adm-daily">₱0.00</div>
                <div class="stat-sub" id="adm-daily-cnt">0 orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Weekly Income</div>
                <div class="stat-value" id="adm-weekly">₱0.00</div>
                <div class="stat-sub" id="adm-weekly-cnt">0 orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Monthly Income</div>
                <div class="stat-value" id="adm-monthly">₱0.00</div>
                <div class="stat-sub" id="adm-monthly-cnt">0 orders</div>
            </div>
            <div class="stat-card" id="low-stock-card">
                <div class="stat-label">Low Stock Alerts</div>
                <div class="stat-value" id="adm-low-stock">0</div>
                <div class="stat-sub" id="adm-total-ing">0 tracked ingredients</div>
            </div>
        </div>

        <div class="tabs">
            <button type="button" class="tab-btn active" data-tab="menu-tab">Menu &amp; Images (CRUD)</button>
            <button type="button" class="tab-btn" data-tab="inventory-tab">Inventory Monitoring</button>
            <button type="button" class="tab-btn" data-tab="ewallet-tab">E-Wallet / GCash Settings</button>
        </div>

        <div id="admin-alert"></div>

        <section id="menu-tab" class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
                <h2>Menu Management</h2>
                <button type="button" class="btn btn-primary" id="btn-add-menu">+ Add Menu Item</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="admin-menu-body"></tbody>
                </table>
            </div>
        </section>

        <section id="inventory-tab" class="card" style="display:none;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
                <h2>Ingredient Stock Monitoring</h2>
                <span class="badge badge-muted">Auto-deduction scheduled in Phase 2</span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Ingredient</th>
                            <th>Unit</th>
                            <th>Current Stock</th>
                            <th>Minimum Threshold</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="admin-inventory-body"></tbody>
                </table>
            </div>
        </section>

        <section id="ewallet-tab" class="card" style="display:none;">
            <h2 style="margin-bottom:0.85rem;">Owner E-Wallet / GCash Account Settings</h2>
            <p style="color:#6b7280; margin-bottom:1rem;">Configured account details and QR code appear automatically on the Cashier screen when E-Wallet payment is selected.</p>
            <form id="ewallet-form" enctype="multipart/form-data" style="max-width:560px;">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="ew-provider">E-Wallet Provider</label>
                        <select id="ew-provider" name="ewallet_provider">
                            <option value="GCash">GCash</option>
                            <option value="Maya">Maya</option>
                            <option value="GCash / Maya">GCash / Maya</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="ew-number">Owner Account Number</label>
                        <input type="text" id="ew-number" name="account_number" placeholder="09XXXXXXXXX" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="ew-name">Owner Account Name</label>
                    <input type="text" id="ew-name" name="account_name" placeholder="Owner Full Name / Store Name" required>
                </div>
                <div class="form-group">
                    <label for="ew-qr">Upload Official E-Wallet QR Code Image</label>
                    <input type="file" id="ew-qr" name="qr_image" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="qr-preview-box" id="ew-qr-preview">
                    <span style="color:#6b7280; font-size:0.88rem;">No QR image uploaded yet</span>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top:0.85rem;">Save E-Wallet Settings</button>
            </form>
        </section>
    </main>

    <div class="modal-backdrop" id="menu-modal">
        <div class="modal-box">
            <div class="modal-header">
                <h2 id="menu-modal-title">Add Menu Item</h2>
                <button type="button" class="btn btn-outline btn-sm" id="btn-close-menu-modal">Close</button>
            </div>
            <form id="menu-form" enctype="multipart/form-data">
                <input type="hidden" id="m-id" name="id">
                <input type="hidden" id="m-action" name="action" value="create">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="m-category">Category</label>
                        <select id="m-category" name="category_id" required></select>
                    </div>
                    <div class="form-group">
                        <label for="m-code">Code</label>
                        <input type="text" id="m-code" name="code" placeholder="e.g. S1">
                    </div>
                </div>

                <div class="form-group">
                    <label for="m-name">Item Name</label>
                    <input type="text" id="m-name" name="name" required>
                </div>

                <div class="form-group">
                    <label for="m-desc">Description</label>
                    <input type="text" id="m-desc" name="description">
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="m-price">Price (₱)</label>
                        <input type="number" step="0.01" min="1" id="m-price" name="price" required>
                    </div>
                    <div class="form-group">
                        <label for="m-available">Availability</label>
                        <select id="m-available" name="is_available">
                            <option value="1">Available</option>
                            <option value="0">Unavailable</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="m-image">Menu Photo (Auto-fits card dimensions)</label>
                    <input type="file" id="m-image" name="image" accept="image/jpeg,image/png,image/webp">
                </div>

                <div class="menu-img-box" id="m-preview-box" style="margin-bottom:0.75rem; border-radius:8px; border:1px solid #e5e7eb;">
                    <div class="menu-placeholder">Image Preview</div>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn btn-primary btn-block" id="btn-save-menu">Save Menu Item</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-backdrop" id="stock-alarm-popup">
        <div class="modal-box stock-alarm-box">
            <div class="modal-header">
                <div class="stock-alarm-head">
                    <span class="stock-alarm-icon">!</span>
                    <h2>Low Stock Alert</h2>
                </div>
                <button type="button" class="btn btn-outline btn-sm" id="stock-alarm-close">Close</button>
            </div>
            <p class="stock-alarm-text">The following ingredients have reached or dropped below their minimum threshold.</p>
            <ul class="stock-alarm-list" id="stock-alarm-list"></ul>
            <div class="modal-actions">
                <button type="button" class="btn btn-danger btn-block" id="stock-alarm-dismiss">Dismiss</button>
            </div>
        </div>
    </div>

    <script>window.BASE_URL = <?= json_encode($base) ?>;</script>
    <script src="<?= htmlspecialchars(baseUrl('assets/js/app.js')) ?>"></script>
    <script src="<?= htmlspecialchars(baseUrl('assets/js/admin.js')) ?>"></script>
</body>
</html>