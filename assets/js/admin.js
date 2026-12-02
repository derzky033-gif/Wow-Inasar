(() => {
    const base = window.BASE_URL || '';
    const menuBody = document.getElementById('admin-menu-body');
    const invBody = document.getElementById('admin-inventory-body');
    const alertBox = document.getElementById('admin-alert');
    const menuModal = document.getElementById('menu-modal');
    const menuForm = document.getElementById('menu-form');
    const previewBox = document.getElementById('m-preview-box');
    const imageInput = document.getElementById('m-image');
    const ewalletForm = document.getElementById('ewallet-form');
    const ewProvider = document.getElementById('ew-provider');
    const ewNumber = document.getElementById('ew-number');
    const ewName = document.getElementById('ew-name');
    const ewQrInput = document.getElementById('ew-qr');
    const ewQrPreview = document.getElementById('ew-qr-preview');

    let categories = [];
    let menuItems = [];

    function showNotice(msg, type = 'success') {
        alertBox.innerHTML = `<div class="alert alert-${type}">${WowApp.escapeHtml(msg)}</div>`;
        alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => { alertBox.innerHTML = ''; }, 4000);
    }

    document.querySelectorAll('.tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            const target = btn.dataset.tab;
            document.getElementById('menu-tab').style.display = target === 'menu-tab' ? 'block' : 'none';
            document.getElementById('inventory-tab').style.display = target === 'inventory-tab' ? 'block' : 'none';
            document.getElementById('ewallet-tab').style.display = target === 'ewallet-tab' ? 'block' : 'none';
        });
    });

    const lowStockCard = document.getElementById('low-stock-card');
    const stockPopup = document.getElementById('stock-alarm-popup');
    const stockAlarmList = document.getElementById('stock-alarm-list');
    let lowStockSignature = null;

    document.getElementById('stock-alarm-close').addEventListener('click', () => stockPopup.classList.remove('open'));
    document.getElementById('stock-alarm-dismiss').addEventListener('click', () => stockPopup.classList.remove('open'));
    stockPopup.addEventListener('click', (e) => {
        if (e.target === stockPopup) {
            stockPopup.classList.remove('open');
        }
    });

    async function loadDashboard() {
        try {
            const [salesData, invData] = await Promise.all([
                WowApp.request(`${base}/api/sales.php`),
                WowApp.request(`${base}/api/inventory.php`)
            ]);

            const s = salesData.summary;
            document.getElementById('adm-daily').textContent = WowApp.formatPeso(s.daily_income);
            document.getElementById('adm-daily-cnt').textContent = `${s.daily_orders} orders`;
            document.getElementById('adm-weekly').textContent = WowApp.formatPeso(s.weekly_income);
            document.getElementById('adm-weekly-cnt').textContent = `${s.weekly_orders} orders`;
            document.getElementById('adm-monthly').textContent = WowApp.formatPeso(s.monthly_income);
            document.getElementById('adm-monthly-cnt').textContent = `${s.monthly_orders} orders`;

            applyInventory(invData);
        } catch (err) {
        }
    }

    async function refreshInventoryAlarm() {
        try {
            const invData = await WowApp.request(`${base}/api/inventory.php`);
            applyInventory(invData);
        } catch (err) {
        }
    }

    function applyInventory(invData) {
        const items = invData.items || [];
        document.getElementById('adm-low-stock').textContent = String(invData.low_stock_count);
        document.getElementById('adm-total-ing').textContent = `${invData.total_count} tracked ingredients`;
        renderInventory(items);
        updateLowStockAlarm(items);
    }

    function updateLowStockAlarm(items) {
        const lowItems = items.filter((i) => Number(i.is_low_stock) === 1);
        lowStockCard.classList.toggle('alarm-active', lowItems.length > 0);

        if (lowItems.length === 0) {
            lowStockSignature = null;
            stockPopup.classList.remove('open');
            return;
        }

        const signature = lowItems.map((i) => `${i.id}:${i.stock_qty}`).join('|');
        if (signature !== lowStockSignature) {
            lowStockSignature = signature;
            openStockPopup(lowItems);
        }
    }

    function openStockPopup(lowItems) {
        stockAlarmList.innerHTML = lowItems.map((i) => `
            <li>
                <strong>${WowApp.escapeHtml(i.name)}</strong>
                <span>${Number(i.stock_qty).toFixed(2)} / ${Number(i.min_stock_qty).toFixed(2)} ${WowApp.escapeHtml(i.unit)}</span>
            </li>
        `).join('');
        stockPopup.classList.add('open');
        playAlarmBeep();
    }

    function playAlarmBeep() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) {
                return;
            }
            const ctx = new AudioCtx();
            const now = ctx.currentTime;
            [0, 0.35, 0.7].forEach((offset) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'square';
                osc.frequency.setValueAtTime(880, now + offset);
                gain.gain.setValueAtTime(0.12, now + offset);
                gain.gain.setValueAtTime(0, now + offset + 0.2);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now + offset);
                osc.stop(now + offset + 0.22);
            });
        } catch (err) {
        }
    }

    async function loadMenu() {
        try {
            const data = await WowApp.request(`${base}/api/menu.php?all=1`);
            categories = data.categories || [];
            menuItems = data.items || [];

            const catSelect = document.getElementById('m-category');
            catSelect.innerHTML = categories.map((c) => `
                <option value="${c.id}">${WowApp.escapeHtml(c.name)}</option>
            `).join('');

            renderMenuTable();
        } catch (err) {
            menuBody.innerHTML = `<tr><td colspan="7">${WowApp.escapeHtml(err.message)}</td></tr>`;
        }
    }

    function renderMenuTable() {
        if (menuItems.length === 0) {
            menuBody.innerHTML = '<tr><td colspan="7">No menu items yet.</td></tr>';
            return;
        }

        menuBody.innerHTML = menuItems.map((item) => {
            const thumb = item.image_path
                ? `<img src="${base}/${WowApp.escapeHtml(item.image_path)}" alt="">`
                : 'No Image';

            return `
                <tr>
                    <td><div class="thumb-box">${thumb}</div></td>
                    <td><strong>${WowApp.escapeHtml(item.code || '-')}</strong></td>
                    <td>${WowApp.escapeHtml(item.name)}</td>
                    <td>${WowApp.escapeHtml(item.category_name)}</td>
                    <td><strong>${WowApp.formatPeso(item.price)}</strong></td>
                    <td>
                        <span class="badge ${Number(item.is_available) === 1 ? 'badge-success' : 'badge-danger'}">
                            ${Number(item.is_available) === 1 ? 'Available' : 'Hidden'}
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; gap:0.4rem;">
                            <button type="button" class="btn btn-outline btn-sm btn-edit-menu" data-id="${item.id}">Edit</button>
                            <button type="button" class="btn btn-danger btn-sm btn-del-menu" data-id="${item.id}">Delete</button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        menuBody.querySelectorAll('.btn-edit-menu').forEach((btn) => {
            btn.addEventListener('click', () => openEditModal(Number(btn.dataset.id)));
        });

        menuBody.querySelectorAll('.btn-del-menu').forEach((btn) => {
            btn.addEventListener('click', () => deleteMenu(Number(btn.dataset.id)));
        });
    }

    function renderInventory(items) {
        if (items.length === 0) {
            invBody.innerHTML = '<tr><td colspan="5">No ingredients found.</td></tr>';
            return;
        }

        invBody.innerHTML = items.map((i) => {
            const low = Number(i.is_low_stock) === 1;
            return `
                <tr class="${low ? 'row-low' : ''}">
                    <td><strong>${WowApp.escapeHtml(i.name)}</strong></td>
                    <td>${WowApp.escapeHtml(i.unit)}</td>
                    <td>${Number(i.stock_qty).toFixed(2)}</td>
                    <td>${Number(i.min_stock_qty).toFixed(2)}</td>
                    <td>
                        <span class="badge ${low ? 'badge-danger badge-low-blink' : 'badge-success'}">
                            ${low ? 'Low Stock' : 'In Stock'}
                        </span>
                    </td>
                </tr>
            `;
        }).join('');
    }

    document.getElementById('btn-add-menu').addEventListener('click', () => {
        menuForm.reset();
        document.getElementById('menu-modal-title').textContent = 'Add Menu Item';
        document.getElementById('m-action').value = 'create';
        document.getElementById('m-id').value = '';
        previewBox.innerHTML = '<div class="menu-placeholder">Image Preview</div>';
        menuModal.classList.add('open');
    });

    function openEditModal(id) {
        const item = menuItems.find((m) => Number(m.id) === id);
        if (!item) return;

        document.getElementById('menu-modal-title').textContent = 'Edit Menu Item';
        document.getElementById('m-action').value = 'update';
        document.getElementById('m-id').value = item.id;
        document.getElementById('m-category').value = item.category_id;
        document.getElementById('m-code').value = item.code || '';
        document.getElementById('m-name').value = item.name;
        document.getElementById('m-desc').value = item.description || '';
        document.getElementById('m-price').value = item.price;
        document.getElementById('m-available').value = String(item.is_available);
        imageInput.value = '';

        previewBox.innerHTML = item.image_path
            ? `<img src="${base}/${WowApp.escapeHtml(item.image_path)}" alt="">`
            : '<div class="menu-placeholder">No Image Uploaded</div>';

        menuModal.classList.add('open');
    }

    imageInput.addEventListener('change', () => {
        const file = imageInput.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            previewBox.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
        };
        reader.readAsDataURL(file);
    });

    document.getElementById('btn-close-menu-modal').addEventListener('click', () => {
        menuModal.classList.remove('open');
    });

    menuForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(menuForm);
        try {
            const data = await WowApp.request(`${base}/api/menu.php`, {
                method: 'POST',
                body: fd
            });
            menuModal.classList.remove('open');
            showNotice(data.message || 'Menu saved.');
            loadMenu();
        } catch (err) {
            alert(err.message);
        }
    });

    async function deleteMenu(id) {
        if (!confirm('Delete this menu item permanently?')) return;
        try {
            const data = await WowApp.request(`${base}/api/menu.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id })
            });
            showNotice(data.message || 'Menu item deleted.', 'danger');
            loadMenu();
        } catch (err) {
            alert(err.message);
        }
    }

    async function loadEwalletSettings() {
        try {
            const data = await WowApp.request(`${base}/api/settings.php`);
            const s = data.settings;
            if (!s) return;
            ewProvider.value = s.ewallet_provider || 'GCash';
            ewNumber.value = s.account_number || '';
            ewName.value = s.account_name || '';
            if (s.qr_image_path) {
                ewQrPreview.innerHTML = `<img src="${base}/${WowApp.escapeHtml(s.qr_image_path)}" alt="E-Wallet QR">`;
            } else {
                ewQrPreview.innerHTML = '<span style="color:#6b7280; font-size:0.88rem;">No QR image uploaded yet</span>';
            }
        } catch (err) {
        }
    }

    ewQrInput.addEventListener('change', () => {
        const file = ewQrInput.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            ewQrPreview.innerHTML = `<img src="${e.target.result}" alt="QR Preview">`;
        };
        reader.readAsDataURL(file);
    });

    ewalletForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(ewalletForm);
        try {
            const data = await WowApp.request(`${base}/api/settings.php`, {
                method: 'POST',
                body: fd
            });
            alert(data.message || 'E-Wallet settings saved successfully.');
            showNotice(data.message || 'E-Wallet settings saved.');
            loadEwalletSettings();
        } catch (err) {
            alert(err.message);
        }
    });

    loadDashboard();
    setInterval(refreshInventoryAlarm, 60000);
    loadMenu();
    loadEwalletSettings();
})();