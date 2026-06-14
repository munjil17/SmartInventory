document.addEventListener("DOMContentLoaded", function () {
    function setupFilter(options) {
        const searchInput = document.getElementById(options.searchInputId);
        const statusFilter = document.getElementById(options.statusFilterId);
        const branchFilter = document.getElementById(options.branchFilterId);
        const tableBody = document.getElementById(options.tableBodyId);

        if (!tableBody) return;

        function filterRows() {
            const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
            const statusValue = statusFilter ? statusFilter.value.toLowerCase() : "all";
            const branchValue = branchFilter ? branchFilter.value.toLowerCase() : "all";

            const rows = tableBody.querySelectorAll("tr");

            rows.forEach(function (row) {
                const rowText = row.innerText.toLowerCase();
                const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();
                const rowBranch = (row.getAttribute("data-branch") || "").toLowerCase();

                const matchesSearch = rowText.includes(searchValue);
                const matchesStatus = statusValue === "all" || rowStatus === statusValue;
                const matchesBranch = !branchFilter || branchValue === "all" || rowBranch === branchValue;

                row.style.display = (matchesSearch && matchesStatus && matchesBranch) ? "" : "none";
            });
        }

        if (searchInput) {
            searchInput.addEventListener("input", filterRows);
        }

        if (statusFilter) {
            statusFilter.addEventListener("change", filterRows);
        }

        if (branchFilter) {
            branchFilter.addEventListener("change", filterRows);
        }
    }

    setupFilter({
        searchInputId: "overviewStockSearch",
        statusFilterId: "overviewStatusFilter",
        branchFilterId: null,
        tableBodyId: "overviewStockTableBody"
    });

    setupFilter({
        searchInputId: "branchStockSearch",
        statusFilterId: "branchStockStatusFilter",
        branchFilterId: "branchSelector",
        tableBodyId: "branchStockTableBody"
    });
});