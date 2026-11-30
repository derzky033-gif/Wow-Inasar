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
    <title>Self-Ordering Kiosk | WOW Inasal</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(baseUrl('assets/css/style.css')) ?>">
</head>

<script>
(function () {
    const IDLE_MS = 30000;
    const EVENTS = ['mousemove', 'mousedown', 'keydown', 'touchstart', 'touchmove', 'scroll', 'click'];
    let lastActivity = Date.now();

    function resetTimer() {
        lastActivity = Date.now();
    }

    EVENTS.forEach(function (eventName) {
        document.addEventListener(eventName, resetTimer, true);
    });

    setInterval(function () {
        if (Date.now() - lastActivity < IDLE_MS) {
            return;
        }

        const cartIsEmpty = document.body.innerText.indexOf('No items selected yet') !== -1;
        if (cartIsEmpty) {
            window.location.href = 'landing.php';
        }
    }, 1000);
})();
</script>

<body>
    <header class="topbar">
        <div class="topbar-brand">
            <div>
                <h1>EVE'S FOOD HOUSE - WOW INASAL</h1>
                <div class="topbar-sub">Self-Service Ordering Kiosk &bull; San Pedro City, Laguna</div>
            </div>
        </div>
    </header>

    <main class="kiosk-shell">
        <section>
            <div class="kiosk-controls">
                <div class="order-type-switch">
                    <button type="button" class="type-btn active" data-type="dine_in">Dine In</button>
                    <button type="button" class="type-btn" data-type="take_out">Take Out</button>
                </div>
                <div style="flex:1; min-width: 200px; max-width: 320px;">
                    <input type="search" id="menu-search" placeholder="Search menu..." style="width:100%; padding:0.55rem 0.75rem; min-height:44px; border:1px solid #d1d5db; border-radius:8px;">
                </div>
            </div>

            <div class="category-bar" id="category-bar"></div>
            <div class="menu-grid" id="menu-grid"></div>
        </section>

        <aside class="cart-panel" id="cart-panel">
            <div class="cart-header">
                <h2>Your Order</h2>
                <span class="badge badge-paid" id="cart-type-label">Dine In</span>
            </div>

            <div class="cart-items" id="cart-items">
                <p style="color:#6b7280; text-align:center; padding:1rem 0;">No items selected yet.</p>
            </div>

            <div class="cart-summary">
                <div class="cart-total-row">
                    <span>Total</span>
                    <span id="cart-total">₱0.00</span>
                </div>
                <div class="cart-actions">
                    <button type="button" class="btn btn-primary btn-block" id="btn-review-order" disabled>Proceed to Order</button>
                    <button type="button" class="btn btn-outline btn-block" id="btn-cancel-cart" disabled>Cancel Order</button>
                </div>
            </div>
        </aside>
    </main>

    <div class="mobile-cart-bar" id="mobile-cart-bar">
        <div>
            <strong id="mobile-cart-count">0 items</strong>
            <div id="mobile-cart-total" style="font-size:0.9rem;">₱0.00</div>
        </div>
        <button type="button" class="btn btn-warning btn-sm" id="btn-jump-cart">View Order</button>
    </div>

    <div class="modal-backdrop" id="confirm-modal">
        <div class="modal-box">
            <div class="modal-header">
                <h2>Confirm Your Order</h2>
            </div>
            <div id="confirm-summary"></div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" id="btn-confirm-back">Back</button>
                <button type="button" class="btn btn-primary" id="btn-order-now">Order Now</button>
            </div>
        </div>
    </div>

    <div class="modal-backdrop" id="receipt-modal">
        <div class="modal-box">
            <div class="thermal-receipt" id="receipt-print-area">
                <div class="receipt-center">
                    <strong>EVE'S FOOD HOUSE</strong><br>
                    <strong>"WOW INASAL"</strong><br>
                    <small>Blk 1 Lot 30 T. Pili St., Chrysanthemum Village</small><br>
                    <small>San Pedro City, Laguna</small><br>
                    <small>CP# 0915-581-3239 | Tel: 02-8-868-0127</small>
                    <div class="receipt-divider"></div>
                    <div>QUEUE NUMBER</div>
                    <div class="receipt-queue" id="r-queue">Q-001</div>
                    <div id="r-type">DINE IN</div>
                    <small id="r-date"></small>
                </div>
                <div class="receipt-divider"></div>
                <div id="r-items"></div>
                <div class="receipt-divider"></div>
                <div class="receipt-line" style="font-weight:700; font-size:1rem;">
                    <span>TOTAL</span>
                    <span id="r-total">₱0.00</span>
                </div>
                <div class="receipt-divider"></div>
                <div class="receipt-center">
                    <small>Please present this slip to the Cashier for payment.</small><br>
                    <small>Paid orders proceed automatically to Kitchen.</small>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-primary btn-block" id="btn-order-again">Order Again / New Order</button>
            </div>
        </div>
    </div>

    <script>window.BASE_URL = <?= json_encode($base) ?>;</script>
    <script src="<?= htmlspecialchars(baseUrl('assets/js/app.js')) ?>"></script>
    <script src="<?= htmlspecialchars(baseUrl('assets/js/kiosk.js')) ?>"></script>
</body>
</html>
