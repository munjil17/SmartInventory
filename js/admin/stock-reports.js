document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("productSearch");
    const branchFilter = document.getElementById("branchFilter");
    const statusFilter = document.getElementById("statusFilter");
    const tableBody = document.getElementById("productTableBody");

    if (!tableBody) return;

    function filterRows() {
        const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
        const branchValue = branchFilter ? branchFilter.value.toLowerCase() : "all";
        const statusValue = statusFilter ? statusFilter.value.toLowerCase() : "all";
        const rows = tableBody.querySelectorAll("tr");

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowBranch = (row.getAttribute("data-branch") || "").toLowerCase();
            const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

            const matchesSearch = rowText.includes(searchValue);
            const matchesBranch = branchValue === "all" || rowBranch === branchValue;
            const matchesStatus = statusValue === "all" || rowStatus === statusValue;

            row.style.display = (matchesSearch && matchesBranch && matchesStatus) ? "" : "none";
        });
    }

    if (searchInput) searchInput.addEventListener("input", filterRows);
    if (branchFilter) branchFilter.addEventListener("change", filterRows);
    if (statusFilter) statusFilter.addEventListener("change", filterRows);
});