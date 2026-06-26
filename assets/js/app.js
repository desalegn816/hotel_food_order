// assets/js/app.js
document.addEventListener('DOMContentLoaded', () => {
    let cart = JSON.parse(sessionStorage.getItem('hotel_cart')) || [];

    const cartCountEl      = document.getElementById('cart-count');
    const cartItemsEl      = document.getElementById('cart-items');
    const emptyMsgEl       = document.getElementById('empty-cart-msg');
    const totalSecEl       = document.getElementById('cart-total-section');
    const totalPriceEl     = document.getElementById('cart-total-price');
    const checkoutTotalEl  = document.getElementById('checkout-total-price');
    const checkoutBtn      = document.getElementById('checkout-btn');
    const cartDataInput    = document.getElementById('cart_data_input');

    updateCartUI();

    // Add to cart
    document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const id    = btn.dataset.id;
            const name  = btn.dataset.name;
            const price = parseFloat(btn.dataset.price);
            const image = btn.dataset.image;

            const existing = cart.find(i => i.id === id);
            if (existing) {
                existing.quantity++;
            } else {
                cart.push({ id, name, price, image, quantity: 1 });
            }
            saveCart();
            updateCartUI();
            showToast();
        });
    });

    function saveCart() {
        sessionStorage.setItem('hotel_cart', JSON.stringify(cart));
    }

    function updateCartUI() {
        let totalItems = 0, totalPrice = 0;
        cartItemsEl.innerHTML = '';

        if (cart.length === 0) {
            emptyMsgEl.classList.remove('d-none');
            totalSecEl.classList.add('d-none');
            checkoutBtn && checkoutBtn.classList.add('d-none');
        } else {
            emptyMsgEl.classList.add('d-none');
            totalSecEl.classList.remove('d-none');
            checkoutBtn && checkoutBtn.classList.remove('d-none');

            cart.forEach(item => {
                totalItems += item.quantity;
                totalPrice += item.price * item.quantity;

                cartItemsEl.insertAdjacentHTML('beforeend', `
                    <div class="cart-item d-flex align-items-center mb-2">
                        <img src="${item.image}" alt="${item.name}" width="50" height="50"
                             class="object-fit-cover me-3 rounded" loading="lazy">
                        <div class="flex-grow-1">
                            <h3 class="mb-0 fw-bold fs-6">${item.name}</h3>
                            <span class="text-primary small">${item.price.toFixed(2)} Birr</span>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <button class="btn btn-sm btn-outline-secondary qty-btn" onclick="updateQty('${item.id}', -1)"
                                    aria-label="Decrease quantity of ${item.name}">-</button>
                            <span class="mx-1 fw-bold" aria-live="polite">${item.quantity}</span>
                            <button class="btn btn-sm btn-outline-secondary qty-btn" onclick="updateQty('${item.id}', 1)"
                                    aria-label="Increase quantity of ${item.name}">+</button>
                        </div>
                    </div>
                `);
            });
        }

        if (cartCountEl) cartCountEl.textContent = totalItems;
        if (totalPriceEl) totalPriceEl.textContent = totalPrice.toFixed(2) + ' Birr';
        if (checkoutTotalEl) checkoutTotalEl.textContent = totalPrice.toFixed(2) + ' Birr';
        if (cartDataInput) cartDataInput.value = JSON.stringify(cart);
    }

    window.updateQty = function(id, change) {
        const item = cart.find(i => i.id === id);
        if (item) {
            item.quantity += change;
            if (item.quantity <= 0) cart = cart.filter(i => i.id !== id);
            saveCart();
            updateCartUI();
        }
    };

    function showToast() {
        const toastEl = document.getElementById('statusToast');
        if (toastEl) new bootstrap.Toast(toastEl, { delay: 2000 }).show();
    }

    // Order form submission → Chapa redirect
    const orderForm = document.getElementById('orderForm');
    if (orderForm) {
        orderForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            if (!orderForm.checkValidity()) {
                orderForm.classList.add('was-validated');
                return;
            }

            const submitBtn = document.getElementById('submitOrderBtn');
            const spinner   = document.getElementById('submitSpinner');
            submitBtn.disabled = true;
            spinner.classList.remove('d-none');

            try {
                const response = await fetch('api/place_order.php', {
                    method: 'POST',
                    body: new FormData(orderForm)
                });
                const result = await response.json();

                if (result.success && result.checkout_url) {
                    sessionStorage.removeItem('hotel_cart');
                    window.location.href = result.checkout_url; // Redirect to Chapa
                } else {
                    alert('Error: ' + (result.message || 'Unknown error'));
                    submitBtn.disabled = false;
                    spinner.classList.add('d-none');
                }
            } catch (err) {
                console.error('Order submission error:', err);
                alert('Network error. Please try again.');
                submitBtn.disabled = false;
                spinner.classList.add('d-none');
            }
        });
    }

    // Category filter
    document.querySelectorAll('#category-filters button').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#category-filters button').forEach(b => {
                b.classList.remove('btn-primary', 'active');
                b.classList.add('btn-outline-secondary');
                b.setAttribute('aria-selected', 'false');
            });
            btn.classList.remove('btn-outline-secondary');
            btn.classList.add('btn-primary', 'active');
            btn.setAttribute('aria-selected', 'true');

            const cat = btn.dataset.category;
            document.querySelectorAll('.menu-item-col').forEach(col => {
                col.style.display = (cat === 'all' || col.dataset.category === cat) ? '' : 'none';
            });
        });
    });
});
