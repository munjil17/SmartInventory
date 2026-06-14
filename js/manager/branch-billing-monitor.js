document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("billingSearch");
    const paymentFilter = document.getElementById("paymentFilter");
    const statusFilter = document.getElementById("statusFilter");
    const rows = document.querySelectorAll("#billingTableBody tr");

    function filterRows() {
        const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
        const paymentValue = paymentFilter ? paymentFilter.value.toLowerCase() : "all";
        const statusValue = statusFilter ? statusFilter.value.toLowerCase() : "all";

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowPayment = (row.getAttribute("data-payment") || "").toLowerCase();
            const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

            const matchSearch = rowText.includes(searchValue);
            const matchPayment = paymentValue === "all" || rowPayment === paymentValue;
            const matchStatus = statusValue === "all" || rowStatus === statusValue;

            row.style.display = (matchSearch && matchPayment && matchStatus) ? "" : "none";
        });
    }

    if (searchInput) {
        searchInput.addEventListener("input", filterRows);
    }

    if (paymentFilter) {
        paymentFilter.addEventListener("change", filterRows);
    }

    if (statusFilter) {
        statusFilter.addEventListener("change", filterRows);
    }
});