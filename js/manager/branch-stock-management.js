document.addEventListener("DOMContentLoaded", function () {
    /* =========================================================
       STOCK TAB SWITCHING
       ========================================================= */
    const stockTabs = document.querySelectorAll(".stock-tab");
    const stockPanels = document.querySelectorAll(".stock-panel-content");

    function showPanel(panelId) {
        stockTabs.forEach(t => t.classList.remove("active"));
        stockPanels.forEach(p => p.classList.remove("active"));
        
        const targetPanel = document.getElementById(panelId);
        const targetTab = document.querySelector(`.stock-tab[data-panel="${panelId}"]`);
        
        if (targetPanel) targetPanel.classList.add("active");
        if (targetTab) targetTab.classList.add("active");
    }

    stockTabs.forEach(tab => {
        tab.addEventListener("click", function () {
            showPanel(this.getAttribute("data-panel"));
        });
    });

    // Handle initial panel
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get("tab");
    if (tabParam === "transfers") showPanel("transferPanel");
    else if (tabParam === "history") showPanel("historyPanel");
    else if (window.INITIAL_PANEL) showPanel(window.INITIAL_PANEL);

    /* =========================================================
       CUSTOM SELECT UI
       ========================================================= */
    function closeAllCustomSelects(exceptUi = null) {
        document.querySelectorAll(".custom-select-ui.open").forEach(ui => {
            if (ui !== exceptUi) ui.classList.remove("open");
        });
    }

    function refreshCustomSelect(select) {
        if (!select || select.dataset.customSelectInit !== "1") return;
        const wrapper = select.closest(".custom-select-wrapper");
        if (!wrapper) return;

        const ui = wrapper.querySelector(".custom-select-ui");
        const triggerText = wrapper.querySelector(".custom-select-trigger span");
        const menu = wrapper.querySelector(".custom-select-menu");
        if (!ui || !triggerText || !menu) return;

        const selectedOption = select.options[select.selectedIndex] || select.options[0];
        triggerText.textContent = selectedOption ? selectedOption.textContent : "Select...";
        ui.classList.toggle("is-disabled", select.disabled);
        
        menu.innerHTML = "";
        Array.from(select.options).forEach((option, index) => {
            const item = document.createElement("div");
            item.className = "custom-select-option";
            item.textContent = option.textContent;
            item.dataset.value = option.value;

            if (option.selected || select.selectedIndex === index) item.classList.add("selected");
            if (option.disabled || select.disabled) item.classList.add("disabled");

            item.addEventListener("click", function (e) {
                e.stopPropagation();
                if (select.disabled || option.disabled) return;
                
                select.selectedIndex = index;
                menu.querySelectorAll(".custom-select-option").forEach(o => o.classList.remove("selected"));
                item.classList.add("selected");
                triggerText.textContent = option.textContent;
                ui.classList.remove("open");
                
                select.dispatchEvent(new Event("change", { bubbles: true }));
            });
            menu.appendChild(item);
        });
    }

    window.initCustomSelect = function(select) {
        if (!select || select.dataset.customSelectInit === "1") return;
        select.dataset.customSelectInit = "1";
        select.classList.add("native-select-hidden");

        let wrapper = select.closest(".custom-select-wrapper");
        if (!wrapper) {
            wrapper = document.createElement("div");
            wrapper.className = "custom-select-wrapper";
            select.parentNode.insertBefore(wrapper, select);
            wrapper.appendChild(select);
        }

        const ui = document.createElement("div");
        ui.className = "custom-select-ui";
        if (select.disabled) ui.classList.add("is-disabled");

        const trigger = document.createElement("div");
        trigger.className = "custom-select-trigger";

        const triggerText = document.createElement("span");
        triggerText.textContent = select.options[select.selectedIndex]?.textContent || "Select...";

        const icon = document.createElement("i");
        icon.className = "bi bi-chevron-down";

        trigger.appendChild(triggerText);
        trigger.appendChild(icon);

        const menu = document.createElement("div");
        menu.className = "custom-select-menu";

        ui.appendChild(trigger);
        ui.appendChild(menu);
        wrapper.appendChild(ui);

        trigger.addEventListener("click", function (e) {
            e.stopPropagation();
            if (select.disabled) return;
            closeAllCustomSelects(ui);
            ui.classList.toggle("open");
        });

        refreshCustomSelect(select);
    };

    document.querySelectorAll("select.overview-status, select.branch-status, select.toolbar-select, #transferFromBranch, #transferProductSelect").forEach(s => {
        initCustomSelect(s);
    });

    document.addEventListener("click", () => closeAllCustomSelects());

    /* =========================================================
       TABLE FILTERS
       ========================================================= */
    function setupFilter(searchSelector, statusSelector, tbodySelector) {
        const searchInput = document.querySelector(searchSelector);
        const statusFilter = document.querySelector(statusSelector);
        const tbody = document.querySelector(tbodySelector);
        
        if (!tbody) return;

        function applyFilter() {
            const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
            const statusValue = statusFilter ? statusFilter.value.toLowerCase() : "all";
            
            tbody.querySelectorAll("tr").forEach(row => {
                if (row.querySelector("td") && row.querySelector("td").colSpan > 1) return;
                const text = row.innerText.toLowerCase();
                const status = (row.getAttribute("data-status") || "").toLowerCase();
                
                const matchSearch = text.includes(searchValue);
                const matchStatus = statusValue === "all" || status === statusValue;
                row.style.display = (matchSearch && matchStatus) ? "" : "none";
            });
        }

        if (searchInput) searchInput.addEventListener("input", applyFilter);
        if (statusFilter) statusFilter.addEventListener("change", applyFilter);
    }

    setupFilter(".overview-search", ".overview-status", ".overview-tbody");
    setupFilter(".branch-search", ".branch-status", ".branch-tbody");

    /* =========================================================
       TRANSFER REQUEST FORM
       ========================================================= */
    const fromBranchSel   = document.getElementById("transferFromBranch");
    const productSel      = document.getElementById("transferProductSelect");
    const availInput      = document.getElementById("transferAvailableStock");
    const availUnit       = document.getElementById("transferAvailableUnit");
    const stockBreakdown  = document.getElementById("stockBreakdown");
    const qtyInput        = document.getElementById("transferRequestedQty");
    const qtyValidation   = document.getElementById("qtyValidation");
    const submitBtn       = document.getElementById("btnSubmitTransfer");
    const createForm      = document.getElementById("createTransferForm");

    let currentUsableStock = 0;

    function resetStockAndQty() {
        if (availInput) availInput.value = "";
        if (availUnit) {
            availUnit.textContent = "";
            availUnit.style.display = "none";
        }
        if (stockBreakdown) stockBreakdown.textContent = "";
        if (qtyInput) {
            qtyInput.value = "";
            qtyInput.disabled = true;
        }
        currentUsableStock = 0;
        updateSubmitState();
    }

    function updateSubmitState() {
        if (!submitBtn || !qtyInput || !productSel || !fromBranchSel) return;
        
        const branchId = fromBranchSel.value;
        const productId = productSel.value;
        const qty = parseFloat(qtyInput.value) || 0;

        let valid = true;
        let msg = "";

        if (!branchId || !productId) valid = false;
        else if (currentUsableStock <= 0) {
            valid = false;
            msg = "No usable stock available.";
        } else if (qty <= 0) {
            valid = false;
            if (qtyInput.value !== "") msg = "Quantity must be > 0.";
        } else if (qty > currentUsableStock) {
            valid = false;
            msg = `Max usable stock is ${currentUsableStock}.`;
        }

        submitBtn.disabled = !valid;
        if (qtyValidation) {
            qtyValidation.textContent = msg;
            qtyValidation.style.display = msg ? "block" : "none";
        }
    }

    if (fromBranchSel) {
        fromBranchSel.addEventListener("change", function () {
            const outletId = this.value;
            
            if (productSel) {
                productSel.innerHTML = '<option value="">Loading...</option>';
                productSel.disabled = true;
                refreshCustomSelect(productSel);
            }
            resetStockAndQty();

            if (!outletId) {
                if (productSel) {
                    productSel.innerHTML = '<option value="">Select Product...</option>';
                    refreshCustomSelect(productSel);
                }
                return;
            }

            const fd = new FormData();
            fd.append("action", "get_source_products");
            fd.append("from_outlet_id", outletId);

            fetch("/SmartInventory/pages/manager/manager-transfer-actions.php", {
                method: "POST", body: fd
            })
            .then(r => r.json())
            .then(res => {
                if (!productSel) return;
                productSel.innerHTML = '<option value="">Select Product...</option>';
                
                if (res.success && res.products && res.products.length > 0) {
                    res.products.forEach(p => {
                        const opt = document.createElement("option");
                        opt.value = p.product_id;
                        opt.textContent = p.sku_code ? `${p.product_name} (${p.sku_code})` : p.product_name;
                        opt.dataset.usable = p.usable_stock;
                        opt.dataset.actual = p.actual_stock;
                        opt.dataset.reserved = p.reserved;
                        opt.dataset.unit = p.unit;
                        productSel.appendChild(opt);
                    });
                    productSel.disabled = false;
                } else {
                    productSel.innerHTML = '<option value="">No products with usable stock</option>';
                    productSel.disabled = true;
                }
                refreshCustomSelect(productSel);
            })
            .catch(err => {
                console.error(err);
                if (productSel) {
                    productSel.innerHTML = '<option value="">Error loading products</option>';
                    refreshCustomSelect(productSel);
                }
            });
        });
    }

    if (productSel) {
        productSel.addEventListener("change", function () {
            const opt = this.options[this.selectedIndex];
            resetStockAndQty();

            if (!this.value || !opt) return;

            const usable = parseFloat(opt.dataset.usable) || 0;
            const actual = parseFloat(opt.dataset.actual) || 0;
            const reserved = parseFloat(opt.dataset.reserved) || 0;
            const unit = opt.dataset.unit || "";

            currentUsableStock = usable;
            
            if (availInput) availInput.value = usable;
            if (availUnit && unit) {
                availUnit.textContent = unit;
                availUnit.style.display = "flex";
            }

            if (stockBreakdown && reserved > 0) {
                stockBreakdown.innerHTML = `Actual: <span>${actual}</span> | Reserved: <span style="color:#f97316;">${reserved}</span>`;
            }

            if (qtyInput) {
                qtyInput.max = usable;
                qtyInput.disabled = (usable <= 0);
            }
            
            updateSubmitState();
        });
    }

    if (qtyInput) {
        qtyInput.addEventListener("input", updateSubmitState);
    }

    if (createForm) {
        createForm.addEventListener("submit", function (e) {
            e.preventDefault();
            const qty = parseFloat(qtyInput.value) || 0;
            if (qty <= 0 || qty > currentUsableStock) return;

            submitBtn.disabled = true;
            submitBtn.textContent = "Submitting...";

            const fd = new FormData(this);
            fetch("/SmartInventory/pages/manager/manager-transfer-actions.php", {
                method: "POST", body: fd
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    alert("Transfer request submitted successfully!");
                    window.location.reload();
                } else {
                    alert("Error: " + (res.message || "Failed"));
                    submitBtn.disabled = false;
                    submitBtn.textContent = "Submit Request";
                }
            })
            .catch(err => {
                console.error(err);
                alert("Network error.");
                submitBtn.disabled = false;
                submitBtn.textContent = "Submit Request";
            });
        });
    }

    /* =========================================================
       TRANSFER ACTION BUTTONS
       ========================================================= */
    document.querySelectorAll(".btn-action-transfer").forEach(btn => {
        btn.addEventListener("click", function () {
            const id = this.getAttribute("data-id");
            const action = this.getAttribute("data-action");
            const msg = action === "confirm_dispatch" ? "Confirm product dispatch?" : "Confirm product received? This permanently updates stock.";

            if (!confirm(msg)) return;

            const orig = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

            const fd = new FormData();
            fd.append("action", action);
            fd.append("transfer_id", id);

            fetch("/SmartInventory/pages/manager/manager-transfer-actions.php", {
                method: "POST", body: fd
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    window.location.reload();
                } else {
                    alert("Error: " + res.message);
                    this.disabled = false;
                    this.innerHTML = orig;
                }
            })
            .catch(err => {
                console.error(err);
                alert("Network error.");
                this.disabled = false;
                this.innerHTML = orig;
            });
        });
    });

    /* =========================================================
       HIGHLIGHT ROW
       ========================================================= */
    const highlightId = urlParams.get("highlight_transfer_id") || window.HIGHLIGHT_TRANSFER_ID;
    if (highlightId) {
        const targetRow = document.querySelector(`tr[data-transfer-id="${highlightId}"]`);
        if (targetRow) {
            setTimeout(() => {
                targetRow.scrollIntoView({ behavior: "smooth", block: "center" });
                targetRow.classList.add("highlight-row");
                setTimeout(() => targetRow.classList.remove("highlight-row"), 5000);
            }, 300);
        }
    }
});