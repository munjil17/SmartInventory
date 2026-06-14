document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("billingSearch");
    const branchFilter = document.getElementById("branchFilter");
    const paymentFilter = document.getElementById("paymentFilter");
    const statusFilter = document.getElementById("statusFilter");
    const tableBody = document.getElementById("billingTableBody");

    if (!tableBody) return;

    function filterRows() {
        const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
        const branchValue = branchFilter ? branchFilter.value.toLowerCase() : "all";
        const paymentValue = paymentFilter ? paymentFilter.value.toLowerCase() : "all";
        const statusValue = statusFilter ? statusFilter.value.toLowerCase() : "all";

        const rows = tableBody.querySelectorAll("tr");

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowBranch = (row.getAttribute("data-branch") || "").toLowerCase();
            const rowPayment = (row.getAttribute("data-payment") || "").toLowerCase();
            const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

            const matchSearch = rowText.includes(searchValue);
            const matchBranch = branchValue === "all" || rowBranch === branchValue;
            const matchPayment = paymentValue === "all" || rowPayment === paymentValue;
            const matchStatus = statusValue === "all" || rowStatus === statusValue;

            row.style.display = (matchSearch && matchBranch && matchPayment && matchStatus) ? "" : "none";
        });
    }

    if (searchInput) searchInput.addEventListener("input", filterRows);
    if (branchFilter) branchFilter.addEventListener("change", filterRows);
    if (paymentFilter) paymentFilter.addEventListener("change", filterRows);
    if (statusFilter) statusFilter.addEventListener("change", filterRows);
});