document.addEventListener("DOMContentLoaded", function () {
    const discountModal = document.getElementById("discountModal");
    const deleteModal = document.getElementById("deleteDiscountModal");
    const form = document.getElementById("discountForm");

    const products = window.discountProducts || [];
    const categories = window.discountCategories || [];
    const outlets = window.discountOutlets || [];
    const batches = window.discountBatches || [];
    const suggestions = window.discountSuggestions || {};

    const state = {
        products: [],
        categories: [],
        outlets: [],
        batches: []
    };

    const ruleMap = {
        percent: "Percent",
        fixed: "Fixed",
        free: "BOGO",
        bundle: "Bundle"
    };

    const byId = (id) => document.getElementById(id);
    const taka = (value) => `\u09F3${Number(value || 0).toFixed(2)}`;

    function escapeHtml(value) {
        return String(value || "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function findById(collection, id) {
        return collection.find((item) => String(item.id) === String(id));
    }

    function rowLabel(item) {
        if (!item) return "";
        if (item.batch_code) return `${item.product_name} · ${item.batch_code} · ${item.outlet_name}`;
        if (item.sku) return `${item.name || item.product_name} · ${item.sku}`;
        if (item.city) return `${item.name} · ${item.city}`;
        return item.label || item.name || "";
    }

    function productName(product) {
        if (!product) return "No combo products selected yet.";
        return product.name || product.product_name || product.label || "";
    }

    function installPremiumModal() {
        if (!form || form.dataset.comboReady === "1") return;

        const body = form.querySelector(".discount-modal-body");
        const dialog = discountModal ? discountModal.querySelector(".modal-dialog") : null;
        if (dialog) {
            dialog.classList.remove("modal-xl");
            dialog.classList.add("discount-modal-wide");
        }

        body.innerHTML = `
            <div class="discount-modal-grid">
                <section class="discount-rule-panel">
                    <div class="discount-section-title"><span>1</span><div><h6>Discount Rule</h6><p>Define rule, schedule, and workflow state.</p></div></div>
                    <div class="discount-form-group"><label>Discount Name <span>*</span></label><input type="text" name="discount_name" id="discountName" class="discount-input" placeholder="Enter discount name" required></div>
                    <div class="discount-form-group"><label>Discount Type <span>*</span></label><select name="discount_type" id="discountType" class="discount-input" required><option>Low Selling</option><option>Aged</option><option>Soon Expiry</option><option>Seasonal</option><option>Combo</option><option>Manual</option></select></div>
                    <div class="discount-form-group" id="discountMethodGroup"><label>Discount Method <span>*</span></label><select name="discount_value_type" id="discountValueType" class="discount-input" required><option value="Percent">Percent</option><option value="Fixed">Fixed Amount</option><option value="BOGO">BOGO</option><option value="Bundle">Bundle</option></select></div>
                    <div class="discount-form-group" id="discountValueGroup"><label id="discountValueLabel">Discount Value <span>*</span></label><input type="number" name="discount_value" id="discountValue" class="discount-input" min="0" step="0.01" placeholder="Enter discount value"></div>
                    <div class="discount-form-group" id="minQuantityGroup"><label id="minQuantityLabel">Minimum / Required Quantity <span>*</span></label><input type="number" name="min_quantity" id="minQuantity" class="discount-input" min="1" step="0.01" placeholder="Enter required quantity"></div>
                    <div class="discount-date-grid"><div class="discount-form-group"><label>Start Date <span>*</span></label><input type="date" name="start_date" id="startDate" class="discount-input" required></div><div class="discount-form-group"><label>End Date <span>*</span></label><input type="date" name="end_date" id="endDate" class="discount-input" required></div></div>
                    <div class="discount-form-group"><label>Status <span>*</span></label><select name="status" id="discountStatus" class="discount-input" required><option value="Draft">Draft</option><option value="Active">Active</option><option value="Inactive">Inactive</option></select></div>
                </section>

                <section class="discount-target-panel">
                    <div class="discount-section-title"><span>2</span><div><h6>Target Selection</h6><p id="targetHelperText">Search, select, and review targets before saving.</p></div></div>
                    <div class="discount-form-group target-section" id="scopeSection"><label>Apply Scope <span>*</span></label><select name="apply_scope" id="applyScope" class="discount-input"><option value="all">All Products</option><option value="products">Specific Products</option><option value="categories">Specific Categories</option><option value="outlets">Specific Branches/Outlets</option><option value="product_outlets">Product + Branch Combination</option><option value="category_outlets">Category + Branch Combination</option></select></div>
                    <div class="discount-info-box d-none" id="globalWarning">This discount will apply to all active products.</div>
                    ${pickerTemplate("product", "Select Products", "Search and select products...", "Selected Products")}
                    ${pickerTemplate("category", "Select Categories", "Search and select categories...", "Selected Categories")}
                    ${pickerTemplate("outlet", "Select Branches / Outlets", "Search and select branches...", "Selected Branches / Outlets")}
                    ${pickerTemplate("batch", "Select Batches", "Search by product, SKU, batch, or branch...", "Selected Batches")}
                    <div class="target-section" id="suggestionBox"><div class="suggestion-title" id="suggestionTitle">Suggestions</div><div id="suggestionList" class="suggestion-list"></div><button type="button" class="suggestion-apply-btn" id="applySuggestionsBtn">Apply Suggestions</button></div>

                    <div class="target-section combo-shell" id="comboSection">
                        <div class="combo-grid-two">
                            <div class="discount-form-group"><label>Combo Mode <span>*</span></label><select name="combo_mode" id="comboMode" class="discount-input"><option value="Same Product">Same Product Combo</option><option value="Different Products">Different Product Combo</option></select></div>
                            <div class="discount-form-group"><label>Combo Offer Rule <span>*</span></label><select name="combo_offer_rule" id="comboOfferRule" class="discount-input"><option value="percent">Percentage Discount</option><option value="fixed">Fixed Amount Discount</option><option value="free">Buy X Get Y Free</option><option value="bundle">Bundle Price</option></select></div>
                        </div>
                        <div class="combo-rule-note" id="comboRuleNote">Same Product Combo applies one rule to one selected product.</div>
                        <div class="discount-form-group" id="comboSharedValueGroup"><label id="comboValueLabel">Discount Percent <span>*</span></label><input type="number" id="comboRuleValue" class="discount-input" min="0" step="0.01" placeholder="Enter discount percent"></div>

                        <div id="sameProductCombo">
                            <div class="combo-field-grid">
                                <div class="discount-form-group"><label>Buy Quantity <span>*</span></label><input type="number" name="buy_quantity" id="buyQuantity" class="discount-input" min="1" step="1" placeholder="Enter buy quantity"></div>
                            </div>
                        </div>

                        <div id="differentProductCombo">
                            <div class="discount-form-group"><label>Combo Rule Type</label><select name="combo_rule_type" id="comboRuleType" class="discount-input"><option>All Required</option><option>Any Selected</option></select></div>
                            <div class="combo-builder-section">
                                <div class="combo-builder-head"><div><strong>Required Items</strong><small>Products the customer must buy.</small></div><button type="button" class="suggestion-apply-btn" id="addRequiredItemBtn"><i class="bi bi-plus-lg"></i> Add Required Item</button></div>
                                <div class="combo-rows" id="requiredItemRows"></div>
                            </div>
                            <div class="combo-builder-section" id="freeItemsSection">
                                <div class="combo-builder-head"><div><strong>Free Items</strong><small>Products received for free.</small></div><button type="button" class="suggestion-apply-btn" id="addFreeItemBtn"><i class="bi bi-plus-lg"></i> Add Free Item</button></div>
                                <div class="combo-rows" id="freeItemRows"></div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="discount-preview-panel">
                    <div class="discount-section-title"><span>3</span><div><h6>Preview</h6><p>Live summary before saving.</p></div></div>
                    <div class="discount-preview-card" id="discountPreview">Start selecting discount details to preview the rule.</div>
                </section>
            </div>
        `;

        form.dataset.comboReady = "1";
        bindModalEvents();
    }

    function pickerTemplate(kind, label, placeholder, selectedLabel) {
        const idPrefix = kind.charAt(0).toUpperCase() + kind.slice(1);
        return `
            <div class="target-section" id="${kind}Section">
                <label class="target-label" id="${kind}PickerLabel">${label}</label>
                <div class="discount-search-select">
                    <i class="bi bi-search"></i>
                    <input type="text" id="${kind}SearchInput" placeholder="${placeholder}" autocomplete="off">
                    <div class="discount-dropdown-menu" id="${kind}Dropdown"></div>
                </div>
                <div class="selected-heading">${selectedLabel}</div>
                <div class="discount-selected-list" id="selected${idPrefix}s"></div>
                <div id="${kind}HiddenInputs"></div>
            </div>
        `;
    }

    function bindModalEvents() {
        [
            "discountType", "discountValueType", "discountValue", "minQuantity", "buyQuantity",
            "comboRuleValue", "comboMode", "comboOfferRule", "comboRuleType", "discountName",
            "startDate", "endDate", "discountStatus", "applyScope"
        ].forEach((id) => {
            const el = byId(id);
            if (!el) return;
            el.addEventListener("input", onFormChange);
            el.addEventListener("change", onFormChange);
        });

        setupPicker("product", products, "products", "product_ids[]");
        setupPicker("category", categories, "categories", "category_ids[]");
        setupPicker("outlet", outlets, "outlets", "outlet_ids[]");
        setupPicker("batch", batches, "batches", "batch_ids[]");

        byId("addRequiredItemBtn").addEventListener("click", () => addRequiredItemRow());
        byId("addFreeItemBtn").addEventListener("click", () => addFreeItemRow());
        byId("applySuggestionsBtn").addEventListener("click", applySuggestions);

        document.addEventListener("click", function (event) {
            if (!event.target.closest(".discount-search-select")) closeDropdowns();
        });
    }

    function setupPicker(kind, options, stateKey, inputName) {
        const input = byId(`${kind}SearchInput`);
        const dropdown = byId(`${kind}Dropdown`);
        if (!input || !dropdown) return;

        function renderMenu() {
            const query = input.value.trim().toLowerCase();
            const visible = options.filter((item) => searchableText(item).includes(query)).slice(0, 80);
            dropdown.innerHTML = visible.length ? visible.map((item) => dropdownItem(item, state[stateKey].includes(String(item.id)))).join("") : `<div class="discount-dropdown-empty">No matches found.</div>`;
            dropdown.classList.add("open");
            dropdown.querySelectorAll(".discount-dropdown-item").forEach((button) => {
                button.addEventListener("mousedown", function (event) {
                    event.preventDefault();
                    addUnique(stateKey, this.dataset.id);
                    input.value = "";
                    closeDropdowns();
                    renderAll();
                });
            });
        }

        input.addEventListener("focus", renderMenu);
        input.addEventListener("input", renderMenu);
        input.dataset.inputName = inputName;
    }

    function searchableText(item) {
        return [item.label, item.name, item.product_name, item.sku, item.batch_code, item.outlet_name, item.city].filter(Boolean).join(" ").toLowerCase();
    }

    function dropdownItem(item, selected) {
        const meta = item.batch_code ? batchMeta(item) : (item.meta || "");
        return `
            <button type="button" class="discount-dropdown-item ${selected ? "is-selected" : ""}" data-id="${item.id}">
                <strong>${escapeHtml(rowLabel(item))}</strong>
                ${meta ? `<small>${escapeHtml(meta)}</small>` : ""}
            </button>
        `;
    }

    function batchMeta(batch) {
        const type = byId("discountType") ? byId("discountType").value : "";
        const date = type === "Soon Expiry" ? `Expiry: ${batch.expiry_date || "N/A"}` : `Received: ${batch.received_date || "N/A"}`;
        return `${date} · Stock: ${batch.quantity_available || 0} ${batch.unit || ""} · Price: ${taka(batch.selling_price)}`;
    }

    function addUnique(key, id) {
        const value = String(id);
        if (key === "products" && byId("discountType") && byId("discountType").value === "Combo" && byId("comboMode").value === "Same Product") {
            state.products = [];
        }
        if (!state[key].includes(value)) state[key].push(value);
    }

    function closeDropdowns() {
        document.querySelectorAll(".discount-dropdown-menu.open").forEach((menu) => menu.classList.remove("open"));
    }

    function renderAll() {
        renderSelection("product", "products", products, "product_ids[]");
        renderSelection("category", "categories", categories, "category_ids[]");
        renderSelection("outlet", "outlets", outlets, "outlet_ids[]");
        renderSelection("batch", "batches", batches, "batch_ids[]");
        syncComboRuleFields();
        updateComboPreview();
    }

    function renderSelection(kind, stateKey, collection, hiddenName) {
        const list = byId(`selected${kind.charAt(0).toUpperCase() + kind.slice(1)}s`);
        const hidden = byId(`${kind}HiddenInputs`);
        if (!list || !hidden) return;

        const rows = state[stateKey].map((id) => findById(collection, id)).filter(Boolean);
        list.innerHTML = rows.length ? rows.map((item) => `
            <div class="discount-selected-row">
                <span>${escapeHtml(rowLabel(item))}</span>
                <button type="button" class="discount-row-remove" data-key="${stateKey}" data-id="${item.id}" aria-label="Remove"><i class="bi bi-x-lg"></i></button>
            </div>
        `).join("") : `<div class="discount-selected-empty">${emptyText(stateKey)}</div>`;
        hidden.innerHTML = state[stateKey].map((id) => `<input type="hidden" name="${hiddenName}" value="${escapeHtml(id)}">`).join("");
        list.querySelectorAll(".discount-row-remove").forEach((button) => {
            button.addEventListener("click", () => {
                state[button.dataset.key] = state[button.dataset.key].filter((value) => value !== String(button.dataset.id));
                renderAll();
            });
        });
    }

    function emptyText(key) {
        if (key === "batches") return "No batches selected yet.";
        if (key === "outlets") return "No branches selected yet.";
        if (key === "categories") return "No categories selected yet.";
        return "No products selected yet.";
    }

    function addRequiredItemRow(item) {
        addComboItemRow("requiredItemRows", "Required", item || {});
    }

    function addFreeItemRow(item) {
        addComboItemRow("freeItemRows", "Free Item", item || {});
    }

    function addComboItemRow(containerId, rewardType, item) {
        const container = byId(containerId);
        if (!container) return;
        const row = document.createElement("div");
        row.className = "combo-item-card";
        row.innerHTML = `
            <select name="combo_product_ids[]" class="discount-input combo-product" required>
                <option value="">Search and select product...</option>
                ${products.map((product) => `<option value="${product.id}" ${String(product.id) === String(item.product_id || "") ? "selected" : ""}>${escapeHtml(rowLabel(product))}</option>`).join("")}
            </select>
            <input type="number" name="combo_required_quantities[]" class="discount-input combo-qty" min="1" step="1" value="${escapeHtml(item.required_quantity || 1)}" required>
            <input type="hidden" name="combo_reward_types[]" value="${escapeHtml(rewardType)}">
            <button type="button" class="delete-btn combo-remove" title="Remove row"><i class="bi bi-trash"></i></button>
        `;
        row.querySelector(".combo-remove").addEventListener("click", function () {
            row.remove();
            updateComboPreview();
        });
        row.querySelectorAll("select, input").forEach((el) => {
            el.addEventListener("input", updateComboPreview);
            el.addEventListener("change", updateComboPreview);
        });
        container.appendChild(row);
    }

    function comboRows(containerId) {
        return Array.from(byId(containerId).querySelectorAll(".combo-item-card")).map((row) => {
            const productId = row.querySelector(".combo-product").value;
            const product = findById(products, productId);
            const qty = row.querySelector(".combo-qty").value || 1;
            return { productId, product, qty };
        }).filter((item) => item.productId);
    }

    function setComboRows(items) {
        byId("requiredItemRows").innerHTML = "";
        byId("freeItemRows").innerHTML = "";
        const required = (items || []).filter((item) => item.reward_type === "Required");
        const free = (items || []).filter((item) => item.reward_type === "Free Item");
        (required.length ? required : [{}, {}]).forEach(addRequiredItemRow);
        free.forEach(addFreeItemRow);
    }

    function showSection(id, visible) {
        const el = byId(id);
        if (!el) return;
        el.classList.toggle("d-none", !visible);
        el.querySelectorAll("input, select, textarea, button").forEach((control) => {
            if (control.type !== "button") control.disabled = !visible;
        });
    }

    function onFormChange() {
        updateLayout();
        renderAll();
    }

    function updateLayout() {
        const type = byId("discountType").value;
        const scope = byId("applyScope").value;
        const comboMode = byId("comboMode").value;
        const offerRule = byId("comboOfferRule").value;
        const isCombo = type === "Combo";
        const freeOption = byId("comboOfferRule").querySelector('option[value="free"]');
        if (freeOption) freeOption.textContent = comboMode === "Different Products" ? "Buy Set Get Free Item" : "Buy X Get Y Free";

        if (!isCombo && !(type === "Low Selling") && !(["Seasonal", "Manual"].includes(type) && ["products", "product_outlets"].includes(scope))) state.products = [];
        if (!(["Seasonal", "Manual"].includes(type) && ["categories", "category_outlets"].includes(scope))) state.categories = [];
        if (!(["Seasonal", "Manual"].includes(type) && ["outlets", "product_outlets", "category_outlets"].includes(scope))) state.outlets = [];
        if (type !== "Aged" && type !== "Soon Expiry") state.batches = [];

        byId("discountMethodGroup").classList.toggle("d-none", isCombo);
        setVisualOnlyHidden("discountValueGroup", isCombo);
        if (isCombo) setVisualOnlyHidden("minQuantityGroup", true);
        else showSection("minQuantityGroup", ["BOGO", "Bundle"].includes(byId("discountValueType").value));
        showSection("scopeSection", type === "Seasonal" || type === "Manual");
        showSection("globalWarning", (type === "Seasonal" || type === "Manual") && scope === "all");
        showSection("productSection", type === "Low Selling" || (isCombo && comboMode === "Same Product") || (["Seasonal", "Manual"].includes(type) && ["products", "product_outlets"].includes(scope)));
        showSection("categorySection", ["Seasonal", "Manual"].includes(type) && ["categories", "category_outlets"].includes(scope));
        showSection("outletSection", ["Seasonal", "Manual"].includes(type) && ["outlets", "product_outlets", "category_outlets"].includes(scope));
        showSection("batchSection", type === "Aged" || type === "Soon Expiry");
        showSection("suggestionBox", ["Low Selling", "Aged", "Soon Expiry"].includes(type));
        showSection("comboSection", isCombo);
        showSection("sameProductCombo", isCombo && comboMode === "Same Product");
        showSection("differentProductCombo", isCombo && comboMode === "Different Products");
        showSection("freeItemsSection", isCombo && comboMode === "Different Products" && offerRule === "free");
        showSection("comboSharedValueGroup", isCombo && !(comboMode === "Different Products" && offerRule === "free"));

        byId("productPickerLabel").textContent = isCombo && comboMode === "Same Product" ? "Select Product" : "Select Products";
        byId("batchPickerLabel").textContent = type === "Soon Expiry" ? "Select Soon-Expiry Batches" : "Select Aged Batches";
        byId("targetHelperText").textContent = helperText(type, scope, comboMode, offerRule);

        syncComboRuleFields();
        renderSuggestions();
    }

    function helperText(type, scope, comboMode, offerRule) {
        if (type === "Combo") {
            if (comboMode === "Same Product") return "Build offers like Buy 1 Get 1, Buy 3 Get 20% off, or Buy 3 for a bundle price.";
            if (offerRule === "free") return "Add required items and free items for a buy-set-get-free-item offer.";
            return "Add the products that make up this combo set.";
        }
        if (type === "Aged") return "Aged discounts apply only to selected batches.";
        if (type === "Soon Expiry") return "Soon-expiry discounts apply only to selected batches.";
        if (type === "Seasonal" && scope === "all") return "All active products will be targeted.";
        return "Search, select, and review targets before saving.";
    }

    function setVisualOnlyHidden(id, hidden) {
        const el = byId(id);
        if (!el) return;
        el.classList.toggle("d-none", hidden);
        el.querySelectorAll("input, select, textarea").forEach((control) => {
            control.disabled = false;
        });
    }

    function syncComboRuleFields() {
        const type = byId("discountType").value;
        if (type !== "Combo") return;
        const rule = byId("comboOfferRule").value;
        byId("discountValueType").value = ruleMap[rule];
        byId("minQuantity").value = byId("buyQuantity").value || "";
        byId("discountValue").value = byId("comboRuleValue").value || (rule === "free" && byId("comboMode").value === "Different Products" ? "0" : "");

        const valueLabel = byId("comboValueLabel");
        const valueInput = byId("comboRuleValue");
        const rules = {
            percent: ["Discount Percent", "Enter discount percent", "1", "100"],
            fixed: ["Fixed Discount Amount", "Enter fixed amount", "0.01", ""],
            free: [byId("comboMode").value === "Same Product" ? "Free Quantity" : "Free item discount value", "Enter free quantity", "1", ""],
            bundle: ["Bundle Price", "Enter bundle price", "0.01", ""]
        };
        const [label, placeholder, min, max] = rules[rule];
        valueLabel.innerHTML = `${label} <span>*</span>`;
        valueInput.placeholder = placeholder;
        valueInput.min = min;
        if (max) valueInput.max = max;
        else valueInput.removeAttribute("max");
        valueInput.disabled = rule === "free" && byId("comboMode").value === "Different Products";
        if (valueInput.disabled) valueInput.value = "";
        byId("discountValue").value = valueInput.disabled ? "0" : valueInput.value;
    }

    function renderSuggestions() {
        const type = byId("discountType").value;
        const box = byId("suggestionBox");
        const list = byId("suggestionList");
        const title = byId("suggestionTitle");
        if (!box || box.classList.contains("d-none")) return;

        const rows = suggestions[type] || [];
        title.textContent = type === "Low Selling" ? "Suggested Low-Selling Products" : type === "Aged" ? "Suggested Aged Batches" : "Suggested Soon-Expiry Batches";
        list.innerHTML = rows.length ? rows.map((item) => {
            const target = item.kind === "batch" ? findById(batches, item.id) : findById(products, item.id);
            const label = target ? rowLabel(target) : String(item.label || "").replace(/\s*\|\s*/g, " · ");
            return `<button type="button" class="suggestion-card" data-kind="${escapeHtml(item.kind)}" data-id="${escapeHtml(item.id)}"><strong>${escapeHtml(label)}</strong>${item.meta ? `<small>${escapeHtml(item.meta)}</small>` : ""}</button>`;
        }).join("") : `<div class="discount-selected-empty">No suggestions available.</div>`;
        list.querySelectorAll(".suggestion-card").forEach((card) => {
            card.addEventListener("click", function () {
                addUnique(this.dataset.kind === "batch" ? "batches" : "products", this.dataset.id);
                renderAll();
            });
        });
    }

    function applySuggestions() {
        const type = byId("discountType").value;
        (suggestions[type] || []).forEach((item) => addUnique(item.kind === "batch" ? "batches" : "products", item.id));
        renderAll();
    }

    function clearState() {
        state.products = [];
        state.categories = [];
        state.outlets = [];
        state.batches = [];
    }

    function clearForm() {
        installPremiumModal();
        form.reset();
        clearState();
        byId("discountId").value = "";
        byId("discountFormAction").value = "create_discount";
        byId("discountModalTitle").textContent = "Add Discount";
        byId("discountType").value = "Low Selling";
        byId("discountValueType").value = "Percent";
        byId("comboOfferRule").value = "percent";
        byId("comboMode").value = "Same Product";
        byId("comboRuleType").value = "All Required";
        byId("discountValue").value = "";
        byId("comboRuleValue").value = "";
        byId("buyQuantity").value = "";
        byId("discountStatus").value = "Draft";
        byId("applyScope").value = "products";
        setComboRows([]);
        updateLayout();
        renderAll();
    }

    function populateForm(discountId) {
        const data = (window.discountData || {})[discountId];
        if (!data) return;
        byId("discountModalTitle").textContent = "Edit Discount";
        byId("discountFormAction").value = "update_discount";
        byId("discountId").value = data.discount_id;
        byId("discountName").value = data.discount_name || "";
        byId("discountType").value = data.discount_type || "Manual";
        byId("discountValueType").value = data.discount_value_type || "Percent";
        byId("comboOfferRule").value = inferOfferRule(data.discount_value_type || "Percent");
        byId("discountValue").value = data.discount_value || "";
        byId("comboRuleValue").value = data.discount_value || "";
        byId("minQuantity").value = data.min_quantity || "";
        byId("buyQuantity").value = data.min_quantity || "";
        byId("startDate").value = data.start_date || "";
        byId("endDate").value = data.end_date || "";
        byId("discountStatus").value = ["Draft", "Active", "Inactive"].includes(data.status) ? data.status : "Draft";
        byId("applyScope").value = data.apply_scope || "all";
        byId("comboMode").value = data.combo_mode || "Same Product";
        byId("comboRuleType").value = data.combo_rule_type || "All Required";
        state.products = (data.product_ids || []).map(String);
        state.categories = (data.category_ids || []).map(String);
        state.outlets = (data.outlet_ids || []).map(String);
        state.batches = (data.batch_ids || []).map(String);
        setComboRows(data.combo_items || []);
        updateLayout();
        renderAll();
    }

    function inferOfferRule(valueType) {
        if (valueType === "Fixed") return "fixed";
        if (valueType === "BOGO") return "free";
        if (valueType === "Bundle") return "bundle";
        return "percent";
    }

    function targetNames(key, collection) {
        return state[key].map((id) => findById(collection, id)).filter(Boolean).map(rowLabel);
    }

    function updateComboPreview() {
        const preview = byId("discountPreview");
        if (!preview) return;
        const name = byId("discountName").value.trim();
        const type = byId("discountType").value;
        const status = byId("discountStatus").value;
        const start = byId("startDate").value;
        const end = byId("endDate").value;

        if (!name && !state.products.length && !state.batches.length && !state.categories.length && !state.outlets.length && !comboRows("requiredItemRows").length) {
            preview.textContent = "Start selecting discount details to preview the rule.";
            return;
        }

        const lines = [`<h6>${escapeHtml(name || "Untitled discount")}</h6>`];
        lines.push(`<p><strong>Type:</strong> ${escapeHtml(type)}</p>`);

        if (type === "Combo") {
            lines.push(`<p><strong>Combo Mode:</strong> ${escapeHtml(byId("comboMode").selectedOptions[0].textContent)}</p>`);
            lines.push(`<p><strong>Offer Rule:</strong> ${escapeHtml(byId("comboOfferRule").selectedOptions[0].textContent)}</p>`);
            lines.push(`<div class="preview-rule-line">${escapeHtml(comboPreviewText())}</div>`);
        } else {
            lines.push(`<p><strong>Method:</strong> ${escapeHtml(methodLabel(byId("discountValueType").value))}</p>`);
            addPreviewList(lines, "Targets", currentTargets(type));
        }

        lines.push(`<p><strong>Dates:</strong> ${escapeHtml(start || "Select start date")} to ${escapeHtml(end || "Select end date")}</p>`);
        lines.push(`<p><strong>Status:</strong> ${escapeHtml(status || "Draft")}</p>`);
        preview.innerHTML = lines.join("");
        addWarnings(preview, type, status, start);
    }

    function comboPreviewText() {
        const mode = byId("comboMode").value;
        const rule = byId("comboOfferRule").value;
        const value = byId("comboRuleValue").value;
        if (mode === "Same Product") {
            const product = findById(products, state.products[0]);
            if (!product) return "No combo products selected yet.";
            const buyQty = byId("buyQuantity").value || "0";
            if (rule === "percent") return `Buy ${buyQty} ${productName(product)} and get ${value || 0}% off`;
            if (rule === "fixed") return `Buy ${buyQty} ${productName(product)} and get ${taka(value)} off`;
            if (rule === "free") return `Buy ${buyQty} ${productName(product)} and get ${value || 0} free`;
            return `Buy ${buyQty} ${productName(product)} for ${taka(value)}`;
        }

        const required = comboRows("requiredItemRows").map((item) => `${productName(item.product)} x${item.qty}`);
        if (!required.length) return "No combo products selected yet.";
        if (rule === "percent") return `${required.join(" + ")} = ${value || 0}% off`;
        if (rule === "fixed") return `${required.join(" + ")} = ${taka(value)} off`;
        if (rule === "bundle") return `${required.join(" + ")} bundle price ${taka(value)}`;
        const free = comboRows("freeItemRows").map((item) => `${productName(item.product)} x${item.qty}`);
        return free.length ? `Buy ${required.join(" + ")} and get ${free.join(" + ")} free` : `Buy ${required.join(" + ")} and get a free item`;
    }

    function currentTargets(type) {
        if (type === "Aged" || type === "Soon Expiry") return targetNames("batches", batches);
        if ((type === "Seasonal" || type === "Manual") && byId("applyScope").value === "all") return ["All active products"];
        return [...targetNames("products", products), ...targetNames("categories", categories), ...targetNames("outlets", outlets)];
    }

    function addPreviewList(lines, title, items) {
        lines.push(`<p><strong>${title}:</strong></p>`);
        if (!items.length) {
            lines.push(`<p class="preview-muted">No targets selected yet.</p>`);
            return;
        }
        lines.push(`<ul>${items.map((item) => `<li>${escapeHtml(item)}</li>`).join("")}</ul>`);
    }

    function methodLabel(method) {
        if (method === "Fixed") return "Fixed Amount";
        if (method === "BOGO") return "Buy X Get Y Free";
        if (method === "Bundle") return "Bundle Price";
        return "Percent";
    }

    function addWarnings(preview, type, status, start) {
        const warnings = [];
        if (type === "Combo" && byId("comboMode").value === "Same Product" && !state.products.length) warnings.push("No combo products selected yet.");
        if (type === "Combo" && byId("comboMode").value === "Different Products" && !comboRows("requiredItemRows").length) warnings.push("No combo products selected yet.");
        if (status === "Draft") warnings.push("This discount is saved as Draft and will not apply in billing.");
        if (start && new Date(start) > new Date()) warnings.push("This discount will not apply until the date range is active.");
        warnings.forEach((warning) => {
            const box = document.createElement("div");
            box.className = "preview-warning";
            box.textContent = warning;
            preview.appendChild(box);
        });
    }

    function validateForm() {
        const type = byId("discountType").value;
        const start = byId("startDate").value;
        const end = byId("endDate").value;
        if (!byId("discountName").value.trim()) return "Please enter a discount name.";
        if (!start) return "Please select a start date.";
        if (!end) return "Please select an end date.";
        if (end < start) return "End date cannot be earlier than start date.";
        if (type !== "Combo") return validateNonCombo();
        return validateComboBeforeSubmit();
    }

    function validateNonCombo() {
        const type = byId("discountType").value;
        const method = byId("discountValueType").value;
        const value = Number(byId("discountValue").value || 0);
        const scope = byId("applyScope").value;
        if ((method === "Percent" || method === "Fixed") && !byId("discountValue").value) return "Please enter a discount value.";
        if (method === "Percent" && (value < 1 || value > 100)) return "Discount percent must be between 1 and 100.";
        if (method === "Fixed" && value <= 0) return "Fixed amount must be greater than 0.";
        if (type === "Low Selling" && !state.products.length) return "Please select at least one product.";
        if ((type === "Aged" || type === "Soon Expiry") && !state.batches.length) return "Please select at least one batch.";
        if ((type === "Seasonal" || type === "Manual") && scope !== "all" && !state.products.length && !state.categories.length && !state.outlets.length) return "Please select at least one target.";
        return "";
    }

    function validateComboBeforeSubmit() {
        const mode = byId("comboMode").value;
        const rule = byId("comboOfferRule").value;
        const value = Number(byId("comboRuleValue").value || 0);
        if (mode === "Same Product") {
            if (!state.products.length) return "Please select a product for this combo.";
            if (Number(byId("buyQuantity").value || 0) < 1) return "Please enter buy quantity.";
            if (rule === "percent" && (value < 1 || value > 100)) return "Discount percent must be between 1 and 100.";
            if (rule === "fixed" && value <= 0) return "Fixed amount must be greater than 0.";
            if (rule === "free" && value < 1) return "Please enter free quantity.";
            if (rule === "bundle" && value <= 0) return "Bundle price must be greater than 0.";
            return "";
        }

        const required = comboRows("requiredItemRows");
        const free = comboRows("freeItemRows");
        if (rule === "free") {
            if (!required.length) return "Please add at least one required product.";
            if (!free.length) return "Please select at least one free item.";
        } else if (required.length < 2) {
            return "Please add at least two products for this combo.";
        }
        if (hasDuplicates(required.map((item) => item.productId))) return "Duplicate required products are not allowed.";
        if (hasDuplicates(free.map((item) => item.productId))) return "Duplicate free products are not allowed.";
        if (free.some((freeItem) => required.some((requiredItem) => requiredItem.productId === freeItem.productId))) return "Free item should be different from required items.";
        if (required.some((item) => Number(item.qty) < 1) || free.some((item) => Number(item.qty) < 1)) return "Each combo quantity must be at least 1.";
        if (rule === "percent" && (value < 1 || value > 100)) return "Discount percent must be between 1 and 100.";
        if (rule === "fixed" && value <= 0) return "Fixed amount must be greater than 0.";
        if (rule === "bundle" && value <= 0) return "Bundle price must be greater than 0.";
        return "";
    }

    function hasDuplicates(values) {
        return new Set(values).size !== values.length;
    }

    if (discountModal) {
        discountModal.addEventListener("show.bs.modal", function (event) {
            const button = event.relatedTarget;
            const mode = button ? button.getAttribute("data-mode") : "create";
            clearForm();
            if (mode === "edit") populateForm(button.getAttribute("data-discount-id"));
            updateLayout();
            renderAll();
        });
    }

    if (deleteModal) {
        deleteModal.addEventListener("show.bs.modal", function (event) {
            const button = event.relatedTarget;
            if (!button) return;
            byId("deleteDiscountId").value = button.getAttribute("data-discount-id") || "";
            byId("deleteDiscountName").textContent = button.getAttribute("data-discount-name") || "";
        });
    }

    if (form) {
        installPremiumModal();
        form.addEventListener("submit", function (event) {
            syncComboRuleFields();
            const message = validateForm();
            if (message) {
                event.preventDefault();
                window.alert(message);
            }
        });
    }

    const searchInput = byId("discountSearch");
    if (searchInput) {
        searchInput.addEventListener("keydown", function (event) {
            if (event.key === "Escape") searchInput.value = "";
        });
    }
});
