document.addEventListener("DOMContentLoaded", function () {
    const stockTabs = document.querySelectorAll(".stock-tab");
    const stockPanels = document.querySelectorAll(".stock-content-panel");

    stockTabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
            const target = this.getAttribute("data-panel");

            stockTabs.forEach(function (btn) {
                btn.classList.remove("active");
            });

            stockPanels.forEach(function (panel) {
                panel.classList.remove("active");
            });

            this.classList.add("active");

            const targetPanel = document.getElementById(target);
            if (targetPanel) {
                targetPanel.classList.add("active");
            }
        });
    });

    function bindSearchOnly(searchSelector, tbodySelector) {
        const searchInput = document.querySelector(searchSelector);
        const tbody = document.querySelector(tbodySelector);

        if (!searchInput || !tbody) return;

        searchInput.addEventListener("input", function () {
            const searchValue = this.value.toLowerCase().trim();
            const rows = tbody.querySelectorAll("tr");

            rows.forEach(function (row) {
                const rowText = row.innerText.toLowerCase();
                row.style.display = rowText.includes(searchValue) ? "" : "none";
            });
        });
    }

    function bindSearchAndStatus(searchSelector, statusSelector, tbodySelector) {
        const searchInput = document.querySelector(searchSelector);
        const statusInput = document.querySelector(statusSelector);
        const tbody = document.querySelector(tbodySelector);

        if (!tbody) return;

        function applyFilter() {
            const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
            const statusValue = statusInput ? statusInput.value.toLowerCase() : "all";
            const rows = tbody.querySelectorAll("tr");

            rows.forEach(function (row) {
                const rowText = row.innerText.toLowerCase();
                const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

                const matchSearch = rowText.includes(searchValue);
                const matchStatus = statusValue === "all" || rowStatus === statusValue;

                row.style.display = (matchSearch && matchStatus) ? "" : "none";
            });
        }

        if (searchInput) {
            searchInput.addEventListener("input", applyFilter);
        }

        if (statusInput) {
            statusInput.addEventListener("change", applyFilter);
        }
    }

    bindSearchOnly("#overviewSearch", "#overviewTableBody");
    bindSearchAndStatus("#branchSearch", "#branchStatus", "#branchTableBody");
});