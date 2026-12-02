(() => {
    const base = window.BASE_URL || '';
    const pendingList = document.getElementById('pending-orders-list');
    const recentBody = document.getElementById('recent-orders-body');
    const alertBox = document.getElementById('cashier-alert');
    const payModal = document.getElementById('pay-modal');
    const payForm = document.getElementById('pay-form');
    const payOrderId = document.getElementById('pay-order-id');
    const payQueueLabel = document.getElementById('pay-queue-label');
    const payTotalDisplay = document.getElementById('pay-total-display');
    const payMethod = document.getElementById('pay-method');
    const payTendered = document.getElementById('pay-tendered');
    const payChangeBox = document.getElementById('pay-change-box');
    const payChangeLabel = document.getElementById('pay-change-label');
    const payChangeDisplay = document.getElementById('pay-change-display');
    const btnConfirmPay = document.getElementById('btn-confirm-pay');
    const quickCashRow = document.getElementById('quick-cash-row');
    const methodBtns = document.querySelectorAll('.pay-method-btn');
    const cashSection = document.getElementById('cash-section');
    const ewalletSection = document.getElementById('ewallet-section');
    const ewalletQrPanel = document.getElementById('ewallet-qr-panel');
    const ewalletConfirmedCb = document.getElementById('ewallet-confirmed');
    const payReference = document.getElementById('pay-reference');

    let currentTotal = 0;

    function showNotice(msg, type = 'success') {
        alertBox.innerHTML = `<div class="alert alert-${type}">${WowApp.escapeHtml(msg)}</div>`;
        setTimeout(() => { alertBox.innerHTML = ''; }, 4000);
    }

    document.querySelectorAll('.tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            const target = btn.dataset.tab;
            document.getElementById('orders-tab').style.display = target === 'orders-tab' ? 'block' : 'none';
            document.getElementById('sales-tab').style.display = target === 'sales-tab' ? 'block' : 'none';
            if (target === 'sales-tab') {
                loadSales();
            }
        });
    });

    async function loadOrders() {
        try {
            const data = await WowApp.request(`${base}/api/orders.php?scope=cashier`);
            renderPending(data.pending || []);
            renderRecent(data.recent || []);
        } catch (err) {
            pendingList.innerHTML = `<div class="alert alert-danger">${WowApp.escapeHtml(err.message)}</div>`;
        }
    }

    function renderPending(orders) {
        if (orders.length === 0) {
            pendingList.innerHTML = '<p style="color:#6b7280;">No unpaid kiosk orders waiting.</p>';
            return;
        }

        pendingList.innerHTML = orders.map((order) => `
            <div class="order-ticket">
                <div class="ticket-top">
                    <span class="ticket-queue">${WowApp.escapeHtml(order.queue_number)}</span>
                    <span class="badge badge-pending">${order.order_type === 'dine_in' ? 'Dine In' : 'Take Out'}</span>
                </div>
                <ul class="ticket-items">
                    ${(order.items || []).map((i) => `
                        <li>${i.quantity}x ${WowApp.escapeHtml(i.item_name)} &mdash; ${WowApp.formatPeso(i.subtotal)}</li>
                    `).join('')}
                </ul>
                <div style="display:flex; justify-content:space-between; font-weight:800; font-size:1.05rem;">
                    <span>Total Due:</span>
                    <span>${WowApp.formatPeso(order.total_amount)}</span>
                </div>
                <div class="ticket-actions">
                    <button type="button" class="btn btn-success btn-sm btn-open-pay"
                        data-id="${order.id}"
                        data-queue="${WowApp.escapeHtml(order.queue_number)}"
                        data-total="${order.total_amount}">
                        Accept Payment
                    </button>
                    <button type="button" class="btn btn-danger btn-sm btn-cancel-order" data-id="${order.id}">
                        Cancel
                    </button>
                </div>
            </div>
        `).join('');

        pendingList.querySelectorAll('.btn-open-pay').forEach((btn) => {
            btn.addEventListener('click', () => {
                payOrderId.value = btn.dataset.id;
                payQueueLabel.textContent = btn.dataset.queue;
                currentTotal = Number(btn.dataset.total);
                payTotalDisplay.textContent = WowApp.formatPeso(currentTotal);
                setPaymentMethod('cash');
                payTendered.value = '';
                updateChange();
                payModal.classList.add('open');
                setTimeout(() => {
                    payTendered.focus();
                }, 40);
            });
        });

        pendingList.querySelectorAll('.btn-cancel-order').forEach((btn) => {
            btn.addEventListener('click', () => cancelOrder(Number(btn.dataset.id)));
        });
    }

    function renderRecent(orders) {
        if (orders.length === 0) {
            recentBody.innerHTML = '<tr><td colspan="4" style="color:#6b7280;">No processed orders today.</td></tr>';
            return;
        }

        recentBody.innerHTML = orders.map((o) => `
            <tr>
                <td><strong>${WowApp.escapeHtml(o.queue_number)}</strong></td>
                <td>${WowApp.formatPeso(o.total_amount)}</td>
                <td>${WowApp.escapeHtml((o.payment_method || '-').toUpperCase())}</td>
                <td><span class="badge badge-${o.payment_status === 'paid' ? 'paid' : 'danger'}">${WowApp.escapeHtml(o.order_status)}</span></td>
            </tr>
        `).join('');
    }

    function setPaymentMethod(method) {
        payMethod.value = method;
        methodBtns.forEach((b) => {
            b.classList.toggle('active', b.dataset.method === method);
        });
        if (method === 'ewallet') {
            cashSection.style.display = 'none';
            ewalletSection.style.display = 'block';
            payTendered.value = currentTotal.toFixed(2);
            payTendered.removeAttribute('required');
            ewalletConfirmedCb.checked = false;
            payReference.value = '';
            loadEwalletQr();
            payChangeBox.classList.remove('insufficient');
            payChangeLabel.textContent = 'E-Wallet Payment';
            payChangeDisplay.textContent = WowApp.formatPeso(currentTotal);
            btnConfirmPay.disabled = true;
        } else {
            cashSection.style.display = 'block';
            ewalletSection.style.display = 'none';
            payTendered.setAttribute('required', 'required');
            if (payTendered.value === currentTotal.toFixed(2)) {
                payTendered.value = '';
            }
            setTimeout(() => payTendered.focus(), 20);
        }
        updateChange();
    }

    async function loadEwalletQr() {
        ewalletQrPanel.innerHTML = '<p style="color:#6b7280; text-align:center;">Loading E-Wallet QR...</p>';
        try {
            const data = await WowApp.request(`${base}/api/settings.php?t=${Date.now()}`, { cache: 'no-store' });
            renderEwalletPanel(data.settings);
        } catch (err) {
            ewalletQrPanel.innerHTML = '<p style="color:#991b1b; text-align:center;">Failed to load E-Wallet settings. Set them up in Admin panel.</p>';
        }
    }

    function renderEwalletPanel(s) {
        if (!s || (!s.account_number && !s.qr_image_path)) {
            ewalletQrPanel.innerHTML = '<p style="color:#d97706; text-align:center; font-weight:600;">No E-Wallet account configured yet. Go to Admin &gt; E-Wallet Settings to set up.</p>';
            return;
        }

        const qrHtml = s.qr_image_path
            ? `<img class="ewallet-qr-img" src="${base}/${WowApp.escapeHtml(s.qr_image_path)}?v=${Date.now()}" alt="QR Code" style="display:block; max-width:220px; width:100%; margin:0 auto; border-radius:8px; border:2px solid #e5e7eb;">`
            : '<p style="color:#6b7280; font-size:0.85rem;">No QR code image uploaded (admin can upload in settings)</p>';

        ewalletQrPanel.innerHTML = `
            <div style="text-align:center;">
                <div style="font-weight:800; font-size:1.1rem; color:#1e40af; margin-bottom:0.4rem;">${WowApp.escapeHtml(s.ewallet_provider || 'E-Wallet')}</div>
                ${qrHtml}
                <div style="margin-top:0.65rem; font-weight:700; font-size:1rem;">${WowApp.escapeHtml(s.account_name)}</div>
                <div style="font-size:1.15rem; font-weight:800; color:#1e5631; letter-spacing:1px;">${WowApp.escapeHtml(s.account_number)}</div>
                <div style="font-size:0.82rem; color:#6b7280; margin-top:0.35rem;">Customer scans QR or sends to above number</div>
            </div>
        `;

        const img = ewalletQrPanel.querySelector('.ewallet-qr-img');
        if (img) {
            img.addEventListener('error', () => {
                const msg = document.createElement('p');
                msg.style.cssText = 'color:#991b1b; font-size:0.85rem;';
                msg.textContent = 'QR image file not found on server. Re-upload it in Admin > E-Wallet Settings.';
                img.replaceWith(msg);
            });
        }
    }

    ewalletConfirmedCb.addEventListener('change', () => {
        if (payMethod.value === 'ewallet') {
            btnConfirmPay.disabled = !ewalletConfirmedCb.checked;
        }
    });

    function updateChange() {
        if (payMethod.value === 'ewallet') {
            return;
        }

        const raw = payTendered.value.trim();
        if (raw === '') {
            payChangeBox.classList.remove('insufficient');
            payChangeLabel.textContent = 'Change';
            payChangeDisplay.textContent = WowApp.formatPeso(0);
            btnConfirmPay.disabled = true;
            return;
        }

        const tendered = Number(raw);
        if (Number.isNaN(tendered) || tendered < currentTotal) {
            const lacking = Math.max(0, currentTotal - (Number.isNaN(tendered) ? 0 : tendered));
            payChangeBox.classList.add('insufficient');
            payChangeLabel.textContent = 'Insufficient';
            payChangeDisplay.textContent = `Short by ${WowApp.formatPeso(lacking)}`;
            btnConfirmPay.disabled = true;
            return;
        }

        const change = tendered - currentTotal;
        payChangeBox.classList.remove('insufficient');
        payChangeLabel.textContent = 'Change';
        payChangeDisplay.textContent = WowApp.formatPeso(change);
        btnConfirmPay.disabled = false;
    }

    payTendered.addEventListener('input', updateChange);

    methodBtns.forEach((btn) => {
        btn.addEventListener('click', () => setPaymentMethod(btn.dataset.method));
    });

    quickCashRow.querySelectorAll('.quick-cash-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (btn.dataset.cash === 'exact') {
                payTendered.value = currentTotal.toFixed(2);
            } else {
                payTendered.value = Number(btn.dataset.cash).toFixed(2);
            }
            updateChange();
            payTendered.focus();
        });
    });

    document.getElementById('btn-close-pay').addEventListener('click', () => {
        payModal.classList.remove('open');
    });

    payForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const isEwallet = payMethod.value === 'ewallet';

        if (isEwallet && !ewalletConfirmedCb.checked) {
            alert('Please confirm the E-Wallet payment has been received first.');
            return;
        }

        btnConfirmPay.disabled = true;
        btnConfirmPay.textContent = 'Processing...';

        try {
            const payload = {
                action: 'pay_order',
                order_id: Number(payOrderId.value),
                payment_method: payMethod.value,
                amount_tendered: isEwallet ? currentTotal : Number(payTendered.value),
                payment_reference: isEwallet ? (payReference.value.trim() || '') : '',
                ewallet_confirmed: isEwallet
            };

            const data = await WowApp.request(`${base}/api/orders.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            payModal.classList.remove('open');
            showNotice(data.message || 'Payment confirmed.');
            loadOrders();
        } catch (err) {
            alert(err.message);
        } finally {
            btnConfirmPay.disabled = false;
            btnConfirmPay.textContent = 'Confirm Paid & Send to Kitchen';
        }
    });

    async function cancelOrder(orderId) {
        if (!confirm('Cancel this unpaid order?')) return;
        try {
            const data = await WowApp.request(`${base}/api/orders.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'cancel_order',
                    order_id: orderId
                })
            });
            showNotice(data.message || 'Order cancelled.', 'danger');
            loadOrders();
        } catch (err) {
            alert(err.message);
        }
    }

    async function loadSales() {
        try {
            const data = await WowApp.request(`${base}/api/sales.php`);
            const s = data.summary;
            document.getElementById('sale-daily').textContent = WowApp.formatPeso(s.daily_income);
            document.getElementById('sale-daily-cnt').textContent = `${s.daily_orders} paid orders`;
            document.getElementById('sale-weekly').textContent = WowApp.formatPeso(s.weekly_income);
            document.getElementById('sale-weekly-cnt').textContent = `${s.weekly_orders} paid orders`;
            document.getElementById('sale-monthly').textContent = WowApp.formatPeso(s.monthly_income);
            document.getElementById('sale-monthly-cnt').textContent = `${s.monthly_orders} paid orders`;

            const tbody = document.getElementById('sales-transactions-body');
            const tx = data.transactions || [];
            tbody.innerHTML = tx.length === 0
                ? '<tr><td colspan="8" style="color:#6b7280;">No paid transactions recorded yet.</td></tr>'
                : tx.map((t) => `
                    <tr>
                        <td><strong>${WowApp.escapeHtml(t.queue_number)}</strong></td>
                        <td>${t.order_type === 'dine_in' ? 'Dine In' : 'Take Out'}</td>
                        <td>${WowApp.escapeHtml((t.payment_method || '').toUpperCase())}</td>
                        <td><strong>${WowApp.formatPeso(t.total_amount)}</strong></td>
                        <td>${WowApp.formatPeso(t.amount_tendered)}</td>
                        <td>${WowApp.formatPeso(t.change_amount)}</td>
                        <td>${WowApp.escapeHtml(t.cashier_name || '-')}</td>
                        <td>${WowApp.escapeHtml(t.paid_at || '')}</td>
                    </tr>
                `).join('');
        } catch (err) {
        }
    }

    loadOrders();
    setInterval(loadOrders, 4000);
})();