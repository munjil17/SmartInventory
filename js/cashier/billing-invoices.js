document.addEventListener("DOMContentLoaded", function () {
    const productSearchInput = document.getElementById("productSearchInput");
    const categoryFilter = document.getElementById("categoryFilter");
    const subcategoryFilter = document.getElementById("subcategoryFilter");
    const productResults = document.getElementById("productResults");
    const cartList = document.getElementById("cartList");
    const emptyCart = document.getElementById("emptyCart");
    const vatPercentInput = document.getElementById("vatPercentInput");
    const paymentMethod = document.getElementById("paymentMethod");
    const customerPhone = document.getElementById("customerPhone");
    const invoiceMessage = document.getElementById("invoiceMessage");

    const subtotalAmount = document.getElementById("subtotalAmount");
    const discountAmount = document.getElementById("discountAmount");
    const autoDiscountTotal = document.getElementById("autoDiscountTotal");
    const discountNotes = document.getElementById("discountNotes");
    const vatAmount = document.getElementById("vatAmount");
    const totalAmount = document.getElementById("totalAmount");
    const cartCount = document.getElementById("cartCount");
    const generateInvoiceBtn = document.getElementById("generateInvoiceBtn");

    const products = Array.isArray(window.billingProducts) ? window.billingProducts : [];
    const subcategories = Array.isArray(window.billingSubcategories) ? window.billingSubcategories : [];
    const discountRules = Array.isArray(window.billingDiscountRules) ? window.billingDiscountRules : [];
    const cart = [];

    function formatCurrency(value) {
        return "\u09F3" + Number(value || 0).toFixed(2);
    }

    function escapeHtml(value) {
        return String(value || "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function getCartItem(productId) {
        return cart.find(item => Number(item.id) === Number(productId));
    }

    function getRemainingStock(productId) {
        const product = products.find(p => Number(p.id) === Number(productId));
        if (!product) return 0;
        const cartItem = getCartItem(productId);
        return Number(product.stock || 0) - (cartItem ? Number(cartItem.quantity || 0) : 0);
    }

    function updateSubcategories() {
        const categoryId = categoryFilter.value;
        subcategoryFilter.innerHTML = `<option value="all">All Subcategories</option>`;
        if (categoryId === "all") {
            subcategoryFilter.disabled = true;
            subcategoryFilter.value = "all";
            return;
        }
        subcategories
            .filter(item => String(item.category_id) === String(categoryId))
            .forEach(item => {
                const option = document.createElement("option");
                option.value = item.id;
                option.textContent = item.name;
                subcategoryFilter.appendChild(option);
            });
        subcategoryFilter.disabled = false;
    }

    function filteredProducts() {
        const search = productSearchInput.value.toLowerCase().trim();
        const categoryId = categoryFilter.value;
        const subcategoryId = subcategoryFilter.value;
        return products.filter(product => {
            const matchesSearch = `${product.name} ${product.sku}`.toLowerCase().includes(search);
            const matchesCategory = categoryId === "all" || String(product.category_id) === String(categoryId);
            const matchesSubcategory = subcategoryId === "all" || String(product.subcategory_id) === String(subcategoryId);
            return matchesSearch && matchesCategory && matchesSubcategory;
        });
    }

    function renderProductResults() {
        const rows = filteredProducts();
        productResults.innerHTML = "";

        rows.forEach(product => {
            const remainingStock = getRemainingStock(product.id);
            const button = document.createElement("button");
            button.type = "button";
            button.className = "product-card";
            button.disabled = remainingStock <= 0;
            button.innerHTML = `
                <strong>${escapeHtml(product.name)}</strong>
                <small>SKU: ${escapeHtml(product.sku)}</small>
                <div class="product-card-meta">
                    <span>Price: ${formatCurrency(product.price)}</span>
                    <span>Stock: ${remainingStock}</span>
                </div>
            `;
            button.addEventListener("click", () => addToCart(product.id));
            productResults.appendChild(button);
        });

        if (!rows.length) {
            productResults.innerHTML = `<div class="empty-products">No product found for this filter.</div>`;
        }
    }

    function addToCart(productId) {
        const product = products.find(p => Number(p.id) === Number(productId));
        if (!product || getRemainingStock(productId) <= 0) return;
        const existing = getCartItem(productId);
        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({
                id: Number(product.id),
                product_id: Number(product.id),
                name: product.name,
                sku: product.sku,
                category_id: Number(product.category_id || 0),
                subcategory_id: Number(product.subcategory_id || 0),
                price: Number(product.price || 0),
                stock: Number(product.stock || 0),
                batch_id: Number(product.batch_id || 0),
                batch_code: product.batch_code || "",
                quantity: 1
            });
        }
        renderAll();
    }

    function increaseQty(productId) {
        if (getRemainingStock(productId) <= 0) return;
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
        const index = cart.findIndex(item => Number(item.id) === Number(productId));
        if (index >= 0) cart.splice(index, 1);
        renderAll();
    }

    function renderCart() {
        cartList.innerHTML = "";
        if (!cart.length) {
            cartList.appendChild(emptyCart);
            emptyCart.style.display = "flex";
            return;
        }
        emptyCart.style.display = "none";
        const totals = calculateTotals();
        cart.forEach(item => {
            const lineTotal = item.price * item.quantity;
            const discountInfo = totals.lineDiscounts[cart.indexOf(item)] || { amount: 0, label: "" };
            const card = document.createElement("div");
            card.className = "cart-item";
            card.innerHTML = `
                <div class="cart-top">
                    <div>
                        <strong>${escapeHtml(item.name)}</strong>
                        <small>SKU: ${escapeHtml(item.sku)}${item.batch_code ? ` · Batch: ${escapeHtml(item.batch_code)}` : ""}</small>
                    </div>
                    <button type="button" class="remove-btn" data-remove="${item.id}"><i class="bi bi-trash"></i></button>
                </div>
                <div class="cart-mid">
                    <span>Unit Price: ${formatCurrency(item.price)}</span>
                    ${discountInfo.amount > 0 ? `<span class="cart-discount">Discount: -${formatCurrency(discountInfo.amount)}</span>` : ""}
                </div>
                <div class="cart-bottom">
                    <div class="qty-box">
                        <button type="button" class="qty-btn" data-minus="${item.id}"><i class="bi bi-dash"></i></button>
                        <span class="qty-value">${item.quantity}</span>
                        <button type="button" class="qty-btn" data-plus="${item.id}"><i class="bi bi-plus"></i></button>
                    </div>
                    <div class="cart-price">${formatCurrency(lineTotal - discountInfo.amount)}</div>
                </div>
            `;
            cartList.appendChild(card);
        });

        cartList.querySelectorAll("[data-plus]").forEach(btn => btn.addEventListener("click", () => increaseQty(Number(btn.dataset.plus))));
        cartList.querySelectorAll("[data-minus]").forEach(btn => btn.addEventListener("click", () => decreaseQty(Number(btn.dataset.minus))));
        cartList.querySelectorAll("[data-remove]").forEach(btn => btn.addEventListener("click", () => removeItem(Number(btn.dataset.remove))));
    }

    function ruleAppliesToItem(rule, item) {
        // Combo with required items are handled separately by comboDiscountAllocations
        if (rule.discount_type === "Combo" && (rule.combo_items || []).length > 0) return false;

        const products = (rule.products || []).map(Number);
        const categories = (rule.categories || []).map(Number);
        const batches = (rule.batches || []).map(Number);

        // General min quantity check for simple discounts
        const minQty = Number(rule.min_quantity || 0);
        if (minQty > 0 && item.quantity < minQty && rule.discount_value_type !== "BOGO" && rule.discount_value_type !== "Bundle") {
            return false;
        }

        // 1. Batch matching has highest specificity
        if (batches.length > 0) return batches.includes(Number(item.batch_id));
        
        // 2. Product matching
        if (products.length > 0) return products.includes(Number(item.id));
        
        // 3. Category matching
        if (categories.length > 0) return categories.includes(Number(item.category_id));

        // 4. Store-wide discount (no mapping)
        return true;
    }

    function discountByRule(base, qty, rule) {
        const value = Number(rule.discount_value || 0);
        if (rule.discount_value_type === "Percent") return base * (value / 100);
        if (rule.discount_value_type === "Fixed") return Math.min(base, value); // Fixed amount per line, cannot exceed subtotal
        if (rule.discount_value_type === "BOGO") {
            const minQty = Math.max(1, Number(rule.min_quantity || 1));
            const freeQty = Math.max(1, value);
            const sets = Math.floor(qty / (minQty + freeQty));
            return Math.min(base, sets * freeQty * (base / Math.max(qty, 1)));
        }
        if (rule.discount_value_type === "Bundle" && qty >= Number(rule.min_quantity || 1)) {
            const sets = Math.floor(qty / Number(rule.min_quantity || 1));
            const normal = (base / Math.max(qty, 1)) * Number(rule.min_quantity || 1);
            return Math.max(0, sets * (normal - value));
        }
        return 0;
    }

    function bestItemDiscount(item) {
        const base = item.price * item.quantity;
        let best = { amount: 0, label: "" };
        discountRules.forEach(rule => {
            if (!ruleAppliesToItem(rule, item)) return;
            const amount = discountByRule(base, item.quantity, rule);
            if (amount > best.amount) best = { amount, label: rule.discount_name || rule.discount_type };
        });
        return best;
    }

    function comboDiscountAllocations() {
        const shares = cart.map(() => ({ amount: 0, label: "" }));
        discountRules.forEach(rule => {
            if (rule.discount_type !== "Combo" || !(rule.combo_items || []).length) return;
            const required = rule.combo_items.filter(item => item.reward_type === "Required");
            const free = rule.combo_items.filter(item => item.reward_type === "Free Item");
            const matchedIndexes = new Set();
            let requiredSubtotal = 0;
            const eligible = required.every(req => {
                const itemIndex = cart.findIndex(item => Number(item.id) === Number(req.product_id));
                const cartItem = itemIndex >= 0 ? cart[itemIndex] : null;
                if (!cartItem || cartItem.quantity < Number(req.quantity || 1)) return false;
                matchedIndexes.add(itemIndex);
                requiredSubtotal += cartItem.price * Number(req.quantity || 1);
                return true;
            });
            if (!eligible) return;
            let amount = 0;
            if (rule.discount_value_type === "Percent") amount = requiredSubtotal * (Number(rule.discount_value || 0) / 100);
            if (rule.discount_value_type === "Fixed") amount = Math.min(requiredSubtotal, Number(rule.discount_value || 0));
            if (rule.discount_value_type === "Bundle") amount = Math.max(0, requiredSubtotal - Number(rule.discount_value || 0));
            if (rule.discount_value_type === "BOGO") {
                free.forEach(freeItem => {
                    const itemIndex = cart.findIndex(item => Number(item.id) === Number(freeItem.product_id));
                    const cartItem = itemIndex >= 0 ? cart[itemIndex] : null;
                    if (cartItem) {
                        matchedIndexes.add(itemIndex);
                        amount += Math.min(cartItem.price * cartItem.quantity, cartItem.price * Number(freeItem.quantity || 1));
                    }
                });
            }
            if (amount <= 0 || !matchedIndexes.size) return;

            let shareBase = 0;
            matchedIndexes.forEach(index => {
                shareBase += cart[index].price * cart[index].quantity;
            });
            matchedIndexes.forEach(index => {
                const lineBase = cart[index].price * cart[index].quantity;
                const share = shareBase > 0 ? amount * (lineBase / shareBase) : 0;
                if (share > shares[index].amount) shares[index] = { amount: Math.min(lineBase, share), label: "Combo" };
            });
        });
        return shares;
    }

    function calculateTotals() {
        const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const itemDiscounts = cart.map(bestItemDiscount);
        const comboDiscounts = comboDiscountAllocations();
        const lineDiscounts = cart.map((item, index) => {
            const itemDiscount = itemDiscounts[index] || { amount: 0, label: "" };
            const comboDiscount = comboDiscounts[index] || { amount: 0, label: "" };
            return comboDiscount.amount > itemDiscount.amount ? comboDiscount : itemDiscount;
        });
        const discount = Math.min(subtotal, lineDiscounts.reduce((sum, item) => sum + item.amount, 0));
        let vatPercent = Number(vatPercentInput.value || 0);
        if (vatPercent < 0) vatPercent = 0;
        if (vatPercent > 100) vatPercent = 100;
        const taxable = Math.max(0, subtotal - discount);
        const vat = taxable * (vatPercent / 100);
        const total = taxable + vat;
        return { subtotal, discount, vat, total, itemDiscounts, comboDiscounts, lineDiscounts };
    }

    function renderDiscountNotes(totals) {
        const notes = {};
        totals.lineDiscounts.forEach(discount => {
            if (discount && discount.amount > 0) notes[discount.label] = (notes[discount.label] || 0) + discount.amount;
        });
        const entries = Object.entries(notes);
        if (!entries.length) {
            discountNotes.textContent = "No active discount applied";
            return;
        }
        discountNotes.innerHTML = entries.map(([label, amount]) => `<div>${escapeHtml(label)}: <strong>${formatCurrency(amount)}</strong></div>`).join("") +
            `<div class="discount-grand">Total Discount: <strong>${formatCurrency(totals.discount)}</strong></div>`;
    }

    function updateSummary() {
        const totals = calculateTotals();
        subtotalAmount.textContent = formatCurrency(totals.subtotal);
        discountAmount.textContent = "-" + formatCurrency(totals.discount);
        autoDiscountTotal.textContent = formatCurrency(totals.discount);
        vatAmount.textContent = formatCurrency(totals.vat);
        totalAmount.textContent = formatCurrency(totals.total);
        cartCount.textContent = cart.reduce((sum, item) => sum + item.quantity, 0);
        generateInvoiceBtn.disabled = cart.length === 0;
        renderDiscountNotes(totals);
    }

    function renderAll() {
        renderCart();
        updateSummary();
        renderProductResults();
    }

    function resetInvoiceMessage() {
        invoiceMessage.className = "invoice-message";
        invoiceMessage.textContent = "";
    }

    async function generateInvoice() {
        if (!cart.length) return;
        resetInvoiceMessage();
        generateInvoiceBtn.disabled = true;
        generateInvoiceBtn.innerHTML = `<i class="bi bi-hourglass-split"></i> Generating...`;

        const payload = new URLSearchParams();
        payload.set("action", "generate_invoice");
        payload.set("customer_phone", customerPhone.value.trim());
        payload.set("vat_percent", vatPercentInput.value || "0");
        payload.set("payment_method", paymentMethod.value);
        payload.set("cart_json", JSON.stringify(cart.map(item => ({
            product_id: item.id,
            category_id: item.category_id,
            quantity: item.quantity
        }))));

        try {
            const response = await fetch(window.billingEndpoint || "billing-invoices.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: payload.toString()
            });
            const data = await response.json();
            if (!data.success) throw new Error(data.message || "Invoice generation failed.");
            cart.length = 0;
            invoiceMessage.className = "invoice-message success";
            invoiceMessage.textContent = data.message || "Invoice generated successfully.";
            renderAll();
        } catch (error) {
            invoiceMessage.className = "invoice-message error";
            invoiceMessage.textContent = error.message;
            updateSummary();
        } finally {
            generateInvoiceBtn.innerHTML = `<i class="bi bi-receipt"></i> Generate Invoice`;
            generateInvoiceBtn.disabled = cart.length === 0;
        }
    }

    productSearchInput.addEventListener("input", renderProductResults);
    categoryFilter.addEventListener("change", function () {
        updateSubcategories();
        renderProductResults();
    });
    subcategoryFilter.addEventListener("change", renderProductResults);
    vatPercentInput.addEventListener("input", function () {
        if (Number(this.value) < 0) this.value = 0;
        if (Number(this.value) > 100) this.value = 100;
        updateSummary();
    });
    generateInvoiceBtn.addEventListener("click", generateInvoice);

    updateSubcategories();
    renderAll();
});
