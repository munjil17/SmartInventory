document.addEventListener("DOMContentLoaded", function () {
    const tabs = document.querySelectorAll(".reorder-tab");
    const rows = document.querySelectorAll("#reorderTableBody tr");
    const searchInput = document.getElementById("reorderSearch");

    let currentStatus = "pending";

    function filterRows() {
        const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

            const matchSearch = rowText.includes(searchValue);
            const matchStatus = currentStatus === "all" || rowStatus === currentStatus;

            row.style.display = (matchSearch && matchStatus) ? "" : "none";
        });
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

    if (searchInput) {
        searchInput.addEventListener("input", filterRows);
    }

    filterRows();

    const reorderModal = document.getElementById("reorderModal");
    const openBtn = document.getElementById("openReorderModal");
    const closeButtons = document.querySelectorAll("[data-close]");

    if (openBtn && reorderModal) {
        openBtn.addEventListener("click", function () {
            reorderModal.classList.add("show");
        });
    }

    closeButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
            const target = this.getAttribute("data-close");
            const modal = document.getElementById(target);
            if (modal) {
                modal.classList.remove("show");
            }
        });
    });

    if (reorderModal) {
        reorderModal.addEventListener("click", function (event) {
            if (event.target === reorderModal) {
                reorderModal.classList.remove("show");
            }
        });
    }
});