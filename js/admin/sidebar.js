document.addEventListener("DOMContentLoaded", function () {
    const mobileToggle = document.getElementById("mobileToggle");
    const sidebar = document.getElementById("sidebar");

    if (mobileToggle && sidebar) {
        mobileToggle.addEventListener("click", function () {
            sidebar.classList.toggle("active");
        });
    }

    document.addEventListener("click", function (event) {
        const clickedButton = event.target.closest(".dropdown-btn");
        if (!clickedButton) return;

        event.preventDefault();

        const parentDropdown = clickedButton.closest(".menu-dropdown");
        if (!parentDropdown) return;

        document.querySelectorAll(".menu-dropdown").forEach(function (dropdown) {
            if (dropdown !== parentDropdown) {
                dropdown.classList.remove("open");
            }
        });

        parentDropdown.classList.toggle("open");
    });

    /* ========================================
       GLOBAL CUSTOM SELECT AUTO-WRAPPER
       ======================================== */
    function getCustomSelectTargets() {
        return document.querySelectorAll(
            [
                "select.premium-select",
                "select.form-select",
                "select.toolbar-select",
                ".add-product-form select",
                ".add-stock-form select",
                ".modal-content select"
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
            select.style.display = "none";
        });
    }

    function buildCustomSelectUI(select, wrapper) {
        if (!select || !wrapper) return;

        const oldUi = wrapper.querySelector(".custom-select-ui");
        if (oldUi) oldUi.remove();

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

            if (!wasOpen) ui.classList.add("open");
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

    /* Ensure modals re-init custom selects when shown */
    document.querySelectorAll(".modal").forEach(function (modal) {
        modal.addEventListener("shown.bs.modal", function () {
            initCustomSelects();
            modal.querySelectorAll("select").forEach(function (select) {
                rebuildCustomSelect(select);
            });
        });
    });

    /* Fallback timeout to ensure late rendered content gets caught */
    setTimeout(function () {
        initCustomSelects();
    }, 300);
});