document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("eligibleSearch");
    const branchFilter = document.getElementById("eligibleBranchFilter");
    const tableBody = document.getElementById("eligibleTableBody");
    const noResult = document.getElementById("eligibleNoResult");

    if (!tableBody) return;

    function getRows() {
        return Array.from(tableBody.querySelectorAll("tr")).filter(function (row) {
            return !row.classList.contains("empty-row");
        });
    }

    function filterRows() {
        const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
        const branchValue = branchFilter ? branchFilter.value.toLowerCase() : "all";
        const rows = getRows();

        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowBranch = (row.getAttribute("data-branch") || "").toLowerCase();

            const matchSearch = searchValue === "" || rowText.includes(searchValue);
            const matchBranch = branchValue === "all" || rowBranch === branchValue;

            const shouldShow = matchSearch && matchBranch;

            row.style.display = shouldShow ? "" : "none";

            if (shouldShow) {
                visibleCount++;
            }
        });

        if (noResult) {
            if (rows.length > 0 && visibleCount === 0) {
                noResult.classList.add("show");
            } else {
                noResult.classList.remove("show");
            }
        }
    }

    if (searchInput) {
        searchInput.addEventListener("input", filterRows);
    }

    if (branchFilter) {
        branchFilter.addEventListener("change", filterRows);
    }

    filterRows();
});