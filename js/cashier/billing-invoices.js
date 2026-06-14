document.addEventListener("DOMContentLoaded", function () {
    const productSearchInput = document.getElementById("productSearchInput");
    const productResults = document.getElementById("productResults");
    const cartList = document.getElementById("cartList");
    const emptyCart = document.getElementById("emptyCart");
    const discountInput = document.getElementById("discountInput");

    const subtotalAmount = document.getElementById("subtotalAmount");
    const discountAmount = document.getElementById("discountAmount");
    const discountPercentLabel = document.getElementById("discountPercentLabel");
    const vatAmount = document.getElementById("vatAmount");
    const totalAmount = document.getElementById("totalAmount");
    const cartCount = document.getElementById("cartCount");
    const generateInvoiceBtn = document.getElementById("generateInvoiceBtn");

    const products = Array.isArray(window.billingProducts) ? window.billingProducts : [];
    const cart = [];

    function formatCurrency(value) {
        return "৳" + Number(value).toFixed(2);
    }

    function getCartItem(productId) {
        return cart.find(item => item.id === productId);
    }

    function getRemainingStock(productId) {
        const product = products.find(p => p.id === productId);
        if (!product) return 0;

        const cartItem = getCartItem(productId);
        const usedQty = cartItem ? cartItem.quantity : 0;

        return product.stock - usedQty;
    }

    function renderProductResults(filterText = "") {
        const search = filterText.toLowerCase().trim();

        const filtered = products.filter(product => {
            const combined = `${product.name} ${product.sku}`.toLowerCase();
            return combined.includes(search);
        });

        productResults.innerHTML = "";

        filtered.forEach(product => {
            const remainingStock = getRemainingStock(product.id);

            const button = document.createElement("button");
            button.type = "button";
            button.className = "product-result-item";
            button.disabled = remainingStock <= 0;
            button.innerHTML = `
                <div class="product-result-left">
                    <strong>${product.name}</strong>
                    <small>${product.sku}</small>
                </div>
                <div class="product-result-right">
                    <strong>৳${product.price}</strong>
                    <small>Stock: <span class="result-stock">${remainingStock}</span></small>
                </div>
            `;

            button.addEventListener("click", function () {
                addToCart(product.id);
            });

            productResults.appendChild(button);
        });

        if (filtered.length === 0) {
            productResults.innerHTML = `<div class="empty-cart">No matching product found</div>`;
        }
    }

    function addToCart(productId) {
        const product = products.find(p => p.id === productId);
        if (!product) return;

        const remainingStock = getRemainingStock(productId);
        if (remainingStock <= 0) return;

        const existing = getCartItem(productId);

        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({
                id: product.id,
                name: product.name,
                sku: product.sku,
                price: product.price,
                quantity: 1
            });
        }

        renderAll();
    }

    function increaseQty(productId) {
        const remainingStock = getRemainingStock(productId);
        if (remainingStock <= 0) return;

        const item = getCartItem(productId);
        if (!item) return;

        item.quantity += 1;
        renderAll();
    }

    function decreaseQty(productId) {
        const item = getCartItem(productId);
        if (!item) return;

        item.quantity -= 1;

        if (item.quantity <= 0) {
            removeItem(productId);
            return;
        }

        renderAll();
    }

    function removeItem(productId) {
        const index = cart.findIndex(item => item.id === productId);
        if (index !== -1) {
            cart.splice(index, 1);
        }
        renderAll();
    }

    function renderCart() {
        cartList.innerHTML = "";

        if (cart.length === 0) {
            cartList.appendChild(emptyCart);
            emptyCart.style.display = "block";
            return;
        }

        emptyCart.style.display = "none";

        cart.forEach(item => {
            const itemTotal = item.price * item.quantity;

            const card = document.createElement("div");
            card.className = "cart-item";
            card.innerHTML = `
                <div class="cart-top">
                    <div>
                        <strong>${item.name}</strong>
                        <small>৳${item.price} each</small>
                    </div>
                    <button type="button" class="remove-btn" data-remove="${item.id}">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>

                <div class="cart-bottom">
                    <div class="qty-box">
                        <button type="button" class="qty-btn" data-minus="${item.id}">
                            <i class="bi bi-dash"></i>
                        </button>
                        <span class="qty-value">${item.quantity}</span>
                        <button type="button" class="qty-btn" data-plus="${item.id}">
                            <i class="bi bi-plus"></i>
                        </button>
                    </div>
                    <div class="cart-price">${formatCurrency(itemTotal)}</div>
                </div>
            `;

            cartList.appendChild(card);
        });

        cartList.querySelectorAll("[data-plus]").forEach(btn => {
            btn.addEventListener("click", function () {
                increaseQty(Number(this.dataset.plus));
            });
        });

        cartList.querySelectorAll("[data-minus]").forEach(btn => {
            btn.addEventListener("click", function () {
                decreaseQty(Number(this.dataset.minus));
            });
        });

        cartList.querySelectorAll("[data-remove]").forEach(btn => {
            btn.addEventListener("click", function () {
                removeItem(Number(this.dataset.remove));
            });
        });
    }

    function updateSummary() {
        const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);

        let discountPercent = Number(discountInput.value || 0);
        if (discountPercent < 0) discountPercent = 0;
        if (discountPercent > 100) discountPercent = 100;

        const discountValue = subtotal * (discountPercent / 100);
        const afterDiscount = subtotal - discountValue;
        const vat = afterDiscount * 0.05;
        const total = afterDiscount + vat;

        subtotalAmount.textContent = formatCurrency(subtotal);
        discountAmount.textContent = "-" + formatCurrency(discountValue);
        discountPercentLabel.textContent = discountPercent;
        vatAmount.textContent = formatCurrency(vat);
        totalAmount.textContent = formatCurrency(total);
        cartCount.textContent = cart.reduce((sum, item) => sum + item.quantity, 0);

        generateInvoiceBtn.disabled = cart.length === 0;
    }

    function renderAll() {
        renderCart();
        updateSummary();
        renderProductResults(productSearchInput.value);
    }

    if (productSearchInput) {
        productSearchInput.addEventListener("input", function () {
            renderProductResults(this.value);
        });
    }

    if (discountInput) {
        discountInput.addEventListener("input", function () {
            updateSummary();
        });
    }

    if (generateInvoiceBtn) {
        generateInvoiceBtn.addEventListener("click", function () {
            if (cart.length === 0) return;

            alert("Invoice generated successfully.");
            cart.length = 0;
            if (discountInput) discountInput.value = 0;
            renderAll();
        });
    }

    renderAll();
});