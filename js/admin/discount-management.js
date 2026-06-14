document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("discountSearch");
    const statusFilter = document.getElementById("discountStatusFilter");
    const tableBody = document.getElementById("discountTableBody");
    const tabs = document.querySelectorAll(".discount-tab");

    if (!tableBody) return;

    let currentType = "all";

    function filterRows() {
        const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
        const statusValue = statusFilter ? statusFilter.value.toLowerCase() : "all";
        const rows = tableBody.querySelectorAll("tr");

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowType = (row.getAttribute("data-type") || "").toLowerCase();
            const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

            const matchSearch = rowText.includes(searchValue);
            const matchType = currentType === "all" || rowType === currentType;
            const matchStatus = statusValue === "all" || rowStatus === statusValue;

            row.style.display = (matchSearch && matchType && matchStatus) ? "" : "none";
        });
    }

    if (searchInput) {
        searchInput.addEventListener("input", filterRows);
    }

    if (statusFilter) {
        statusFilter.addEventListener("change", filterRows);
    }

    tabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
            tabs.forEach(function (btn) {
                btn.classList.remove("active");
            });

            this.classList.add("active");
            currentType = this.getAttribute("data-type") || "all";
            filterRows();
        });
    });
});