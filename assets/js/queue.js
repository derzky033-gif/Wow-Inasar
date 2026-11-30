(() => {
    const base = window.BASE_URL || '';
    const preparingWrap = document.getElementById('queue-preparing');
    const readyWrap = document.getElementById('queue-ready');
    const soundBtn = document.getElementById('btn-enable-sound');

    let soundEnabled = false;
    let lastRungMap = {};

    soundBtn.addEventListener('click', () => {
        soundEnabled = true;
        WowApp.playKitchenBell();
        soundBtn.textContent = 'Bell Sound Active';
        soundBtn.classList.remove('btn-outline');
        soundBtn.classList.add('btn-success');
    });

    async function refreshQueue() {
        try {
            const data = await WowApp.request(`${base}/api/orders.php?scope=queue`);
            const orders = data.orders || [];

            const preparing = orders.filter((o) => o.order_status === 'prepare' || o.order_status === 'cooking');
            const ready = orders.filter((o) => o.order_status === 'ready');

            preparingWrap.innerHTML = preparing.length === 0
                ? '<p style="color:#6b7280;">No active orders preparing.</p>'
                : preparing.map((o) => `
                    <div class="queue-tile">
                        <div>${WowApp.escapeHtml(o.queue_number)}</div>
                        <div style="font-size:0.75rem; font-weight:700; color:#6b7280; margin-top:0.2rem;">
                            ${o.order_status === 'cooking' ? 'COOKING' : 'PREPARE'} &bull; ${o.order_type === 'dine_in' ? 'DINE IN' : 'TAKE OUT'}
                        </div>
                    </div>
                `).join('');

            let shouldRing = false;
            readyWrap.innerHTML = ready.length === 0
                ? '<p style="color:#6b7280;">No orders ready yet.</p>'
                : ready.map((o) => {
                    const prevRung = lastRungMap[o.id];
                    const isNewRing = o.last_rung_at && prevRung !== o.last_rung_at;
                    if (isNewRing) {
                        shouldRing = true;
                        lastRungMap[o.id] = o.last_rung_at;
                    }
                    return `
                        <div class="queue-tile ready ${isNewRing ? 'ring-pulse' : ''}">
                            <div>${WowApp.escapeHtml(o.queue_number)}</div>
                            <div style="font-size:0.75rem; font-weight:700; margin-top:0.2rem;">
                                READY &bull; ${o.order_type === 'dine_in' ? 'DINE IN' : 'TAKE OUT'}
                            </div>
                        </div>
                    `;
                }).join('');

            if (shouldRing && soundEnabled) {
                WowApp.playKitchenBell();
            }
        } catch (err) {
        }
    }

    refreshQueue();
    setInterval(refreshQueue, 3000);
})();
