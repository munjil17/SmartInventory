document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("reorderSearch");
    const branchFilter = document.getElementById("branchFilter");
    const tableBody = document.getElementById("reorderTableBody");
    const tabs = document.querySelectorAll(".reorder-tab");

    if (!tableBody) return;

    let currentStatus = "all";

    function filterRows() {
        const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
        const branchValue = branchFilter ? branchFilter.value.toLowerCase() : "all";
        const rows = tableBody.querySelectorAll("tr");

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowBranch = (row.getAttribute("data-branch") || "").toLowerCase();
            const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

            const matchSearch = rowText.includes(searchValue);
            const matchBranch = branchValue === "all" || rowBranch === branchValue;
            const matchStatus = currentStatus === "all" || rowStatus === currentStatus;

            row.style.display = (matchSearch && matchBranch && matchStatus) ? "" : "none";
        });
    }

    if (searchInput) {
        searchInput.addEventListener("input", filterRows);
    }

    if (branchFilter) {
        branchFilter.addEventListener("change", filterRows);
    }

    tabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
            tabs.forEach(function (btn) {
                btn.classList.remove("active");
            });

            this.classList.add("active");
            currentStatus = this.getAttribute("data-status") || "all";
            filterRows();
        });
    });
});