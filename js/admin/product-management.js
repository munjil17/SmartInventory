document.addEventListener("DOMContentLoaded", function () {
    const productSearch = document.getElementById("productSearch");
    const categoryFilter = document.getElementById("categoryFilter");
    const subcategoryFilter = document.getElementById("subcategoryFilter");
    const tableBody = document.getElementById("productTableBody");

    function filterProducts() {
        if (!tableBody) return;

        const searchValue = productSearch ? productSearch.value.toLowerCase().trim() : "";
        const categoryValue = categoryFilter ? categoryFilter.options[categoryFilter.selectedIndex].text.toLowerCase() : "all";
        const subcategoryValue = subcategoryFilter ? subcategoryFilter.options[subcategoryFilter.selectedIndex].text.toLowerCase() : "all";

        const rows = tableBody.querySelectorAll("tr");

        rows.forEach(function (row) {
            if (row.querySelector("td[colspan]")) return;

            const rowText = row.innerText.toLowerCase();

            const categoryCell = row.querySelector("td:nth-child(3)");
            const rowCategoryText = categoryCell ? categoryCell.innerText.toLowerCase() : "";

            const matchesSearch = searchValue === "" || rowText.includes(searchValue);
            const matchesCategory = categoryValue === "all categories" || rowCategoryText.includes(categoryValue);
            const matchesSubcategory = subcategoryValue === "all subcategories" || rowCategoryText.includes(subcategoryValue);

            if (matchesSearch && matchesCategory && matchesSubcategory) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    }

    if (productSearch) {
        productSearch.addEventListener("input", filterProducts);
    }

    /* FILTER ROW CATEGORY → SUBCATEGORY */
    if (categoryFilter && subcategoryFilter) {
        categoryFilter.addEventListener("change", function () {
            filterProducts();

            const categoryId = this.value;
            fetchSubcategoriesForFilter(categoryId);
        });

        subcategoryFilter.addEventListener("change", filterProducts);
    }

    function fetchSubcategoriesForFilter(categoryId) {
        if (!subcategoryFilter) return;

        subcategoryFilter.innerHTML = '<option value="all">Loading...</option>';
        rebuildCustomSelect(subcategoryFilter);

        const url = "../../../pages/admin/product/get-subcategories.php?category_id=" + categoryId;

        fetch(url)
            .then(response => response.json())
            .then(data => {
                subcategoryFilter.innerHTML = '<option value="all">All Subcategories</option>';

                if (data.success && data.subcategories.length > 0) {
                    data.subcategories.forEach(sub => {
                        const option = document.createElement("option");
                        option.value = sub.id;
                        option.textContent = sub.subcategory_name;
                        subcategoryFilter.appendChild(option);
                    });
                }

                rebuildCustomSelect(subcategoryFilter);
                filterProducts();
            })
            .catch(() => {
                subcategoryFilter.innerHTML = '<option value="all">All Subcategories</option>';
                rebuildCustomSelect(subcategoryFilter);
                filterProducts();
            });
    }

    /* ADD PRODUCT CATEGORY → SUBCATEGORY */
    const addProductCategory = document.getElementById("category_id");
    const addProductSubcategory = document.getElementById("subcategory_id");

    function fetchSubcategoriesForAddProduct(catId, selectedSubId = null) {
        if (!addProductSubcategory) return;

        if (!catId) {
            addProductSubcategory.innerHTML = '<option value="">Select category first</option>';
            rebuildCustomSelect(addProductSubcategory);
            return;
        }

        addProductSubcategory.innerHTML = '<option value="">Loading...</option>';
        rebuildCustomSelect(addProductSubcategory);

        fetch("../../../pages/admin/product/get-subcategories.php?category_id=" + catId)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.subcategories.length > 0) {
                    addProductSubcategory.innerHTML = '<option value="">Select subcategory</option>';

                    data.subcategories.forEach(sub => {
                        const option = document.createElement("option");
                        option.value = sub.id;
                        option.textContent = sub.subcategory_name;

                        if (selectedSubId && selectedSubId == sub.id) {
                            option.selected = true;
                        }

                        addProductSubcategory.appendChild(option);
                    });
                } else {
                    addProductSubcategory.innerHTML = '<option value="">No subcategories found</option>';
                }

                rebuildCustomSelect(addProductSubcategory);
            })
            .catch(() => {
                addProductSubcategory.innerHTML = '<option value="">Error loading subcategories</option>';
                rebuildCustomSelect(addProductSubcategory);
            });
    }

    if (addProductCategory && addProductSubcategory) {
        addProductCategory.addEventListener("change", function () {
            fetchSubcategoriesForAddProduct(this.value);
        });

        if (addProductCategory.value && window.initialSubcategoryId) {
            fetchSubcategoriesForAddProduct(addProductCategory.value, window.initialSubcategoryId);
        }
    }

    /* CUSTOM SELECT AUTO-WRAPPER */
    function getCustomSelectTargets() {
        return document.querySelectorAll(
            [
                "select.premium-select",
                "select.form-select",
                ".product-page select",
                ".add-product-form select",
                ".add-stock-form select",
                ".stock-bootstrap-modal select",
                "#mainAddStockModal select",
                "#addStockModal select"
            ].join(", ")
        );
    }

    function initCustomSelects() {
        getCustomSelectTargets().forEach(function (select) {
            if (!select || select.dataset.customSelectInitialized === "true") return;

            select.dataset.customSelectInitialized = "true";

            const wrapper = document.createElement("div");
            wrapper.className = "custom-select-wrapper";

            select.parentNode.insertBefore(wrapper, select);
            wrapper.appendChild(select);

            buildCustomSelectUI(select, wrapper);
            
            // Hide native select only after custom wrapper is created
            select.style.display = "none";
        });
    }

    function buildCustomSelectUI(select, wrapper) {
        if (!select || !wrapper) return;

        const oldUi = wrapper.querySelector(".custom-select-ui");

        if (oldUi) {
            oldUi.remove();
        }

        const ui = document.createElement("div");
        ui.className = "custom-select-ui";

        const trigger = document.createElement("div");
        trigger.className = "custom-select-trigger";

        const span = document.createElement("span");

        const selectedOption = select.options[select.selectedIndex];
        span.textContent = selectedOption
            ? selectedOption.textContent
            : (select.options.length > 0 ? select.options[0].textContent : "");

        trigger.appendChild(span);

        const icon = document.createElement("i");
        icon.className = "bi bi-chevron-down";
        trigger.appendChild(icon);

        ui.appendChild(trigger);

        const menu = document.createElement("div");
        menu.className = "custom-select-menu";

        Array.from(select.options).forEach(function (option, index) {
            const opt = document.createElement("div");

            opt.className = "custom-select-option";

            if (option.selected || index === select.selectedIndex) {
                opt.classList.add("selected");
            }

            opt.textContent = option.textContent;
            opt.dataset.value = option.value;
            opt.dataset.index = index;

            opt.addEventListener("click", function (e) {
                e.stopPropagation();

                menu.querySelectorAll(".custom-select-option").forEach(function (item) {
                    item.classList.remove("selected");
                });

                this.classList.add("selected");
                span.textContent = this.textContent;

                select.selectedIndex = parseInt(this.dataset.index, 10);
                select.value = this.dataset.value;

                ui.classList.remove("open");

                select.dispatchEvent(new Event("change", { bubbles: true }));
            });

            menu.appendChild(opt);
        });

        ui.appendChild(menu);
        wrapper.appendChild(ui);

        trigger.addEventListener("click", function (e) {
            e.stopPropagation();

            const wasOpen = ui.classList.contains("open");

            document.querySelectorAll(".custom-select-ui").forEach(function (otherUi) {
                otherUi.classList.remove("open");
            });

            if (!wasOpen) {
                ui.classList.add("open");
            }
        });
    }

    window.rebuildCustomSelect = function (selectElement) {
        if (!selectElement) return;

        let wrapper = selectElement.parentNode;

        if (wrapper && wrapper.classList && wrapper.classList.contains("custom-select-wrapper")) {
            buildCustomSelectUI(selectElement, wrapper);
            selectElement.style.display = "none";
            return;
        }

        wrapper = document.createElement("div");
        wrapper.className = "custom-select-wrapper";

        selectElement.parentNode.insertBefore(wrapper, selectElement);
        wrapper.appendChild(selectElement);

        selectElement.dataset.customSelectInitialized = "true";

        buildCustomSelectUI(selectElement, wrapper);
        selectElement.style.display = "none";
    };

    document.addEventListener("click", function (e) {
        document.querySelectorAll(".custom-select-ui").forEach(function (ui) {
            if (!ui.contains(e.target)) {
                ui.classList.remove("open");
            }
        });
    });

    initCustomSelects();

    /* IMPORTANT: modal select init again when modal opens */
    document.querySelectorAll(".stock-bootstrap-modal, #mainAddStockModal, #addStockModal").forEach(function (modal) {
        modal.addEventListener("shown.bs.modal", function () {
            initCustomSelects();

            modal.querySelectorAll("select").forEach(function (select) {
                rebuildCustomSelect(select);
            });
        });
    });

    /* fallback for pages where Bootstrap modal event fires late */
    setTimeout(function () {
        initCustomSelects();
    }, 300);

    /* PREVENT INVALID CHARACTERS IN NUMBER INPUTS */
    document.addEventListener("keydown", function (e) {
        if (e.target && e.target.tagName === "INPUT" && e.target.type === "number") {
            if (["e", "E", "+", "-"].includes(e.key)) {
                e.preventDefault();
            }
        }
    });

    document.addEventListener("paste", function (e) {
        if (e.target && e.target.tagName === "INPUT" && e.target.type === "number") {
            const pasteData = (e.clipboardData || window.clipboardData).getData('text');
            if (!/^\d*\.?\d*$/.test(pasteData)) {
                e.preventDefault();
            }
        }
    });
});