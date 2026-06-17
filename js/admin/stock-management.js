document.addEventListener("DOMContentLoaded", function () {

        // 2. Table Filter Logic function
    function setupFilter(searchInputId, statusFilterId, tableBodyId) {
        const searchInput = document.getElementById(searchInputId);
        const statusFilter = document.getElementById(statusFilterId);
        const tableBody = document.getElementById(tableBodyId);

        if (!tableBody) return;

        function filterRows() {
            const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
            const statusValue = statusFilter ? statusFilter.value.toLowerCase() : "all";

            const rows = tableBody.querySelectorAll("tr");

            rows.forEach(function (row) {
                // If it's a "no data" row, ignore filter
                if(row.querySelector('td') && row.querySelector('td').colSpan > 1) return;
                
                const rowText = row.innerText.toLowerCase();
                const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

                const matchesSearch = rowText.includes(searchValue);
                const matchesStatus = statusValue === "all" || rowStatus === statusValue;

                row.style.display = (matchesSearch && matchesStatus) ? "" : "none";
            });
        }

        if (searchInput) searchInput.addEventListener("input", filterRows);
        if (statusFilter) statusFilter.addEventListener("change", filterRows);
    }

    // Setup for Overview Tab
    setupFilter('overviewStockSearch', 'overviewStatusFilter', 'overviewStockTableBody');
    
    // Setup for Branch Stock Tab
    setupFilter('branchStockSearch', 'branchStockStatusFilter', 'branchStockTableBody');
});