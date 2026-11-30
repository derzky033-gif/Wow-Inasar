(() => {
    const base = window.BASE_URL || '';
    let categories = [];
    let menuItems = [];
    let activeCategory = 'all';
    let orderType = 'dine_in';
    let cart = [];

    const categoryBar = document.getElementById('category-bar');
    const menuGrid = document.getElementById('menu-grid');
    const cartItemsEl = document.getElementById('cart-items');
    const cartTotalEl = document.getElementById('cart-total');
    const cartTypeLabel = document.getElementById('cart-type-label');
    const searchInput = document.getElementById('menu-search');
    const btnReview = document.getElementById('btn-review-order');
    const btnCancelCart = document.getElementById('btn-cancel-cart');
    const mobileCount = document.getElementById('mobile-cart-count');
    const mobileTotal = document.getElementById('mobile-cart-total');
    const confirmModal = document.getElementById('confirm-modal');
    const confirmSummary = document.getElementById('confirm-summary');
    const receiptModal = document.getElementById('receipt-modal');

    async function loadMenu() {
        try {
            const data = await WowApp.request(`${base}/api/menu.php`);
            categories = data.categories || [];
            menuItems = data.items || [];
            renderCategories();
            renderMenu();
        } catch (err) {
            menuGrid.innerHTML = `<div class="alert alert-danger">${WowApp.escapeHtml(err.message)}</div>`;
        }
    }

    function renderCategories() {
        const allBtn = `<button type="button" class="cat-btn ${activeCategory === 'all' ? 'active' : ''}" data-cat="all">All Menu</button>`;
        const catBtns = categories.map((cat) => {
            const isActive = String(activeCategory) === String(cat.id) ? 'active' : '';
            return `<button type="button" class="cat-btn ${isActive}" data-cat="${cat.id}">${WowApp.escapeHtml(cat.name)}</button>`;
        }).join('');
        categoryBar.innerHTML = allBtn + catBtns;

        categoryBar.querySelectorAll('.cat-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                activeCategory = btn.dataset.cat;
                renderCategories();
                renderMenu();
            });
        });
    }

    function renderMenu() {
        const query = searchInput.value.trim().toLowerCase();
        const filtered = menuItems.filter((item) => {
            const matchCat = activeCategory === 'all' || String(item.category_id) === String(activeCategory);
            const matchSearch = query === '' ||
                item.name.toLowerCase().includes(query) ||
                (item.code && item.code.toLowerCase().includes(query));
            return matchCat && matchSearch;
        });

        if (filtered.length === 0) {
            menuGrid.innerHTML = '<div class="card" style="grid-column:1/-1;text-align:center;">No menu items found.</div>';
            return;
        }

        menuGrid.innerHTML = filtered.map((item) => {
            const imgHtml = item.image_path
                ? `<img src="${base}/${WowApp.escapeHtml(item.image_path)}" alt="${WowApp.escapeHtml(item.name)}">`
                : `<div class="menu-placeholder">${WowApp.escapeHtml(item.code || 'WOW')}<span>${WowApp.escapeHtml(item.category_name)}</span></div>`;

            return `
                <article class="menu-card" data-id="${item.id}" role="button" tabindex="0">
                    <div class="menu-img-box">${imgHtml}</div>
                    <div class="menu-card-body">
                        <div class="menu-code">${WowApp.escapeHtml(item.code || item.category_name)}</div>
                        <div class="menu-title">${WowApp.escapeHtml(item.name)}</div>
                        <div class="menu-desc">${WowApp.escapeHtml(item.description || '')}</div>
                        <div class="menu-footer">
                            <span class="menu-price">${WowApp.formatPeso(item.price)}</span>
                        </div>
                    </div>
                </article>
            `;
        }).join('');

        menuGrid.querySelectorAll('.menu-card').forEach((card) => {
            const triggerAdd = () => {
                addToCart(Number(card.dataset.id));
                card.classList.remove('added-flash');
                void card.offsetWidth;
                card.classList.add('added-flash');
                setTimeout(() => card.classList.remove('added-flash'), 260);
            };
            card.addEventListener('click', triggerAdd);
            card.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    triggerAdd();
                }
            });
        });
    }

    function addToCart(menuId) {
        const item = menuItems.find((m) => Number(m.id) === menuId);
        if (!item) return;

        const existing = cart.find((c) => c.menu_item_id === menuId);
        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({
                menu_item_id: menuId,
                name: item.name,
                price: Number(item.price),
                quantity: 1
            });
        }
        renderCart();
    }

    function updateQty(menuId, delta) {
        const entry = cart.find((c) => c.menu_item_id === menuId);
        if (!entry) return;
        entry.quantity += delta;
        if (entry.quantity <= 0) {
            cart = cart.filter((c) => c.menu_item_id !== menuId);
        }
        renderCart();
    }

    function renderCart() {
        const total = cart.reduce((sum, c) => sum + c.price * c.quantity, 0);
        const count = cart.reduce((sum, c) => sum + c.quantity, 0);

        cartTotalEl.textContent = WowApp.formatPeso(total);
        mobileCount.textContent = `${count} ${count === 1 ? 'item' : 'items'}`;
        mobileTotal.textContent = WowApp.formatPeso(total);
        btnReview.disabled = cart.length === 0;
        btnCancelCart.disabled = cart.length === 0;

        if (cart.length === 0) {
            cartItemsEl.innerHTML = '<p style="color:#6b7280; text-align:center; padding:1rem 0;">No items selected yet.</p>';
            return;
        }

        cartItemsEl.innerHTML = cart.map((c) => `
            <div class="cart-item">
                <div class="cart-item-info">
                    <div class="cart-item-name">${WowApp.escapeHtml(c.name)}</div>
                    <div class="cart-item-sub">${WowApp.formatPeso(c.price)} &times; ${c.quantity} = <strong>${WowApp.formatPeso(c.price * c.quantity)}</strong></div>
                </div>
                <div class="qty-controls">
                    <button type="button" class="qty-btn" data-id="${c.menu_item_id}" data-delta="-1">-</button>
                    <span>${c.quantity}</span>
                    <button type="button" class="qty-btn" data-id="${c.menu_item_id}" data-delta="1">+</button>
                </div>
            </div>
        `).join('');

        cartItemsEl.querySelectorAll('.qty-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                updateQty(Number(btn.dataset.id), Number(btn.dataset.delta));
            });
        });
    }

    document.querySelectorAll('.type-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            orderType = btn.dataset.type;
            document.querySelectorAll('.type-btn').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            cartTypeLabel.textContent = orderType === 'dine_in' ? 'Dine In' : 'Take Out';
        });
    });

    searchInput.addEventListener('input', renderMenu);

    btnCancelCart.addEventListener('click', () => {
        cart = [];
        renderCart();
    });

    document.getElementById('btn-jump-cart').addEventListener('click', () => {
        document.getElementById('cart-panel').scrollIntoView({ behavior: 'smooth' });
    });

    btnReview.addEventListener('click', () => {
        const total = cart.reduce((sum, c) => sum + c.price * c.quantity, 0);
        const typeText = orderType === 'dine_in' ? 'Dine In' : 'Take Out';
        confirmSummary.innerHTML = `
            <p style="margin-bottom:0.75rem;"><strong>Order Type:</strong> ${typeText}</p>
            <div style="border-top:1px solid #e5e7eb; border-bottom:1px solid #e5e7eb; padding:0.65rem 0;">
                ${cart.map((c) => `
                    <div style="display:flex; justify-content:space-between; margin-bottom:0.35rem;">
                        <span>${c.quantity}x ${WowApp.escapeHtml(c.name)}</span>
                        <strong>${WowApp.formatPeso(c.price * c.quantity)}</strong>
                    </div>
                `).join('')}
            </div>
            <div style="display:flex; justify-content:space-between; font-size:1.2rem; font-weight:800; margin-top:0.75rem;">
                <span>Total Amount</span>
                <span>${WowApp.formatPeso(total)}</span>
            </div>
        `;
        confirmModal.classList.add('open');
    });

    document.getElementById('btn-confirm-back').addEventListener('click', () => {
        confirmModal.classList.remove('open');
    });

    document.getElementById('btn-order-now').addEventListener('click', async () => {
        const btn = document.getElementById('btn-order-now');
        btn.disabled = true;
        btn.textContent = 'Submitting...';

        try {
            const data = await WowApp.request(`${base}/api/orders.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'place_order',
                    order_type: orderType,
                    items: cart.map((c) => ({
                        menu_item_id: c.menu_item_id,
                        quantity: c.quantity
                    }))
                })
            });

            confirmModal.classList.remove('open');
            showReceipt(data.order);
            cart = [];
            renderCart();
        } catch (err) {
            alert(err.message);
        } finally {
            btn.disabled = false;
            btn.textContent = 'Order Now';
        }
    });

    function showReceipt(order) {
        document.getElementById('r-queue').textContent = order.queue_number;
        document.getElementById('r-type').textContent = order.order_type === 'dine_in' ? 'DINE IN' : 'TAKE OUT';
        document.getElementById('r-date').textContent = order.created_at;
        document.getElementById('r-total').textContent = WowApp.formatPeso(order.total_amount);

        document.getElementById('r-items').innerHTML = (order.items || []).map((item) => `
            <div class="receipt-line">
                <span>${item.quantity}x ${WowApp.escapeHtml(item.item_name)}</span>
                <span>${WowApp.formatPeso(item.subtotal)}</span>
            </div>
        `).join('');

        receiptModal.classList.add('open');
        setTimeout(() => {
            window.print();
        }, 180);
    }

    document.getElementById('btn-order-again').addEventListener('click', () => {
        receiptModal.classList.remove('open');
    });

    loadMenu();
})();
