(() => {
    const base = window.BASE_URL || '';
    const colPrepare = document.getElementById('col-prepare');
    const colCooking = document.getElementById('col-cooking');
    const colReady = document.getElementById('col-ready');
    const cntPrepare = document.getElementById('cnt-prepare');
    const cntCooking = document.getElementById('cnt-cooking');
    const cntReady = document.getElementById('cnt-ready');
    const alertBox = document.getElementById('kitchen-alert');

    async function loadKitchen() {
        try {
            const data = await WowApp.request(`${base}/api/orders.php?scope=kitchen`);
            const orders = data.orders || [];

            const prepare = orders.filter((o) => o.order_status === 'prepare');
            const cooking = orders.filter((o) => o.order_status === 'cooking');
            const ready = orders.filter((o) => o.order_status === 'ready');

            cntPrepare.textContent = String(prepare.length);
            cntCooking.textContent = String(cooking.length);
            cntReady.textContent = String(ready.length);

            colPrepare.innerHTML = renderColumn(prepare, 'prepare');
            colCooking.innerHTML = renderColumn(cooking, 'cooking');
            colReady.innerHTML = renderColumn(ready, 'ready');

            bindActions();
        } catch (err) {
            alertBox.innerHTML = `<div class="alert alert-danger">${WowApp.escapeHtml(err.message)}</div>`;
        }
    }

    function renderColumn(list, status) {
        if (list.length === 0) {
            return '<p style="color:#6b7280; text-align:center; padding:1rem 0;">No orders.</p>';
        }

        return list.map((o) => {
            let actionHtml = '';
            if (status === 'prepare') {
                actionHtml = `<button type="button" class="btn btn-warning btn-sm btn-step" data-id="${o.id}" data-next="cooking">Start Cooking</button>`;
            } else if (status === 'cooking') {
                actionHtml = `<button type="button" class="btn btn-success btn-sm btn-step" data-id="${o.id}" data-next="ready">Mark Ready</button>`;
            } else if (status === 'ready') {
                actionHtml = `
                    <button type="button" class="btn btn-info btn-sm btn-ring" data-id="${o.id}">Ring Bell</button>
                    <button type="button" class="btn btn-primary btn-sm btn-step" data-id="${o.id}" data-next="claimed">Claimed</button>
                `;
            }

            return `
                <article class="order-ticket status-${status}">
                    <div class="ticket-top">
                        <span class="ticket-queue">${WowApp.escapeHtml(o.queue_number)}</span>
                        <span class="badge badge-${status}">${o.order_type === 'dine_in' ? 'Dine In' : 'Take Out'}</span>
                    </div>
                    <ul class="ticket-items">
                        ${(o.items || []).map((i) => `
                            <li><strong>${i.quantity}x</strong> ${WowApp.escapeHtml(i.item_name)}</li>
                        `).join('')}
                    </ul>
                    <div class="ticket-actions">${actionHtml}</div>
                </article>
            `;
        }).join('');
    }

    function bindActions() {
        document.querySelectorAll('.btn-step').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const orderId = Number(btn.dataset.id);
                const nextStatus = btn.dataset.next;
                btn.disabled = true;
                try {
                    await WowApp.request(`${base}/api/orders.php`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            action: 'update_kitchen_status',
                            order_id: orderId,
                            next_status: nextStatus
                        })
                    });
                    if (nextStatus === 'ready') {
                        WowApp.playKitchenBell();
                    }
                    loadKitchen();
                } catch (err) {
                    alert(err.message);
                    btn.disabled = false;
                }
            });
        });

        document.querySelectorAll('.btn-ring').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const orderId = Number(btn.dataset.id);
                WowApp.playKitchenBell();
                try {
                    await WowApp.request(`${base}/api/orders.php`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            action: 'ring_order',
                            order_id: orderId
                        })
                    });
                } catch (err) {
                    alert(err.message);
                }
            });
        });
    }

    loadKitchen();
    setInterval(loadKitchen, 3000);
})();
