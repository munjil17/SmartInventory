document.addEventListener("DOMContentLoaded", function () {
    const supplierSearch = document.getElementById("supplierSearch");
    const cityFilter = document.getElementById("cityFilter");
    const statusFilter = document.getElementById("statusFilter");
    const tableBody = document.getElementById("supplierTableBody");

    function filterSuppliers() {
        if (!tableBody) return;

        const searchValue = supplierSearch ? supplierSearch.value.toLowerCase().trim() : "";
        const cityValue = cityFilter ? cityFilter.value.toLowerCase() : "all";
        const statusValue = statusFilter ? statusFilter.value.toLowerCase() : "all";
        const rows = tableBody.querySelectorAll("tr");

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowCity = row.getAttribute("data-city") || "";
            const rowStatus = row.getAttribute("data-status") || "";

            const matchesSearch = rowText.includes(searchValue);
            const matchesCity = cityValue === "all" || rowCity === cityValue;
            const matchesStatus = statusValue === "all" || rowStatus === statusValue;

            row.style.display = (matchesSearch && matchesCity && matchesStatus) ? "" : "none";
        });
    }

    if (supplierSearch) {
        supplierSearch.addEventListener("input", filterSuppliers);
    }

    if (cityFilter) {
        cityFilter.addEventListener("change", filterSuppliers);
    }

    if (statusFilter) {
        statusFilter.addEventListener("change", filterSuppliers);
    }

});