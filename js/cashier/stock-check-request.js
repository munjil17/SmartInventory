document.addEventListener("DOMContentLoaded", function () {
    const stockTabs = document.querySelectorAll(".stock-tab");
    const stockPanels = document.querySelectorAll(".stock-panel");

    function activatePanel(panelId) {
        stockTabs.forEach(function (tab) {
            const isActive = tab.getAttribute("data-panel") === panelId;
            tab.classList.toggle("active", isActive);
        });

        stockPanels.forEach(function (panel) {
            panel.classList.toggle("active", panel.id === panelId);
        });
    }

    stockTabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
            const panelId = tab.getAttribute("data-panel");
            if (panelId) {
                activatePanel(panelId);
            }
        });
    });

    function getSearchText(row) {
        return (row.getAttribute("data-search") || row.innerText || "").toLowerCase();
    }

    function getTableBody(tableId) {
        const table = document.getElementById(tableId);
        return table ? table.querySelector("tbody") : null;
    }

    function updateNoResults(tbody, visibleCount, hasRealRows) {
        const noResultRow = tbody.querySelector(".js-no-results");

        if (!noResultRow) {
            return;
        }

        noResultRow.classList.toggle("d-none", visibleCount !== 0 || !hasRealRows);
    }

    function applyTableFilter(tableId) {
        const tbody = getTableBody(tableId);

        if (!tbody) {
            return;
        }

        const searchInput = document.querySelector('.js-stock-search[data-table="' + tableId + '"]');
        const statusInput = document.querySelector('.js-status-filter[data-table="' + tableId + '"]');

        const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
        const statusValue = statusInput ? statusInput.value.toLowerCase().trim() : "all";

        const rows = tbody.querySelectorAll(".stock-data-row");
        let visibleCount = 0;
        let hasRealRows = rows.length > 0;

        rows.forEach(function (row) {
            const rowText = getSearchText(row);
            const rowStatus = (row.getAttribute("data-status") || "").toLowerCase().trim();

            const matchesSearch = rowText.includes(searchValue);
            const matchesStatus = statusValue === "all" || rowStatus === statusValue;

            const shouldShow = matchesSearch && matchesStatus;

            row.style.display = shouldShow ? "" : "none";

            if (shouldShow) {
                visibleCount++;
            }
        });

        updateNoResults(tbody, visibleCount, hasRealRows);
    }

    document.querySelectorAll(".js-stock-search").forEach(function (input) {
        input.addEventListener("input", function () {
            const tableId = input.getAttribute("data-table");
            if (tableId) {
                applyTableFilter(tableId);
            }
        });
    });

    document.querySelectorAll(".js-status-filter").forEach(function (select) {
        select.addEventListener("change", function () {
            const tableId = select.getAttribute("data-table");
            if (tableId) {
                applyTableFilter(tableId);
            }
        });
    });

    document.querySelectorAll(".stock-table").forEach(function (table) {
        if (table.id) {
            applyTableFilter(table.id);
        }
    });
});