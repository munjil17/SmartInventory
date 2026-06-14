document.addEventListener("DOMContentLoaded", function () {
    const tabs = document.querySelectorAll(".returns-tab");
    const panels = document.querySelectorAll(".returns-panel-content");

    tabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
            const target = this.getAttribute("data-panel");

            tabs.forEach(function (btn) {
                btn.classList.remove("active");
            });

            panels.forEach(function (panel) {
                panel.classList.remove("active");
            });

            this.classList.add("active");

            const targetPanel = document.getElementById(target);
            if (targetPanel) {
                targetPanel.classList.add("active");
            }
        });
    });

    const returnSearch = document.getElementById("returnSearch");
    const returnStatusFilter = document.getElementById("returnStatusFilter");
    const returnRows = document.querySelectorAll("#returnRequestsBody tr");

    function filterReturns() {
        const searchValue = returnSearch ? returnSearch.value.toLowerCase().trim() : "";
        const statusValue = returnStatusFilter ? returnStatusFilter.value.toLowerCase() : "all";

        returnRows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

            const matchSearch = rowText.includes(searchValue);
            const matchStatus = statusValue === "all" || rowStatus === statusValue;

            row.style.display = (matchSearch && matchStatus) ? "" : "none";
        });
    }

    if (returnSearch) {
        returnSearch.addEventListener("input", filterReturns);
    }

    if (returnStatusFilter) {
        returnStatusFilter.addEventListener("change", filterReturns);
    }

    const issueSearch = document.getElementById("issueSearch");
    const issueRows = document.querySelectorAll("#branchIssuesBody tr");

    function filterIssues() {
        const searchValue = issueSearch ? issueSearch.value.toLowerCase().trim() : "";

        issueRows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            row.style.display = rowText.includes(searchValue) ? "" : "none";
        });
    }

    if (issueSearch) {
        issueSearch.addEventListener("input", filterIssues);
    }
});