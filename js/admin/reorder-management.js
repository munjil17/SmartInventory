document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("reorderSearch");
    const branchFilter = document.getElementById("branchFilter");
    const tableBody = document.getElementById("reorderTableBody");
    const tabs = document.querySelectorAll(".filter-btn[data-status]");
    const noFilterResult = document.getElementById("noFilterResult");
    const actionForms = document.querySelectorAll(".reorder-action-form");

    if (!tableBody) return;

    let currentStatus = "all";

    function getDataRows() {
        return Array.from(tableBody.querySelectorAll("tr")).filter(function (row) {
            return !row.classList.contains("empty-row");
        });
    }

    function filterRows() {
        const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
        const branchValue = branchFilter ? branchFilter.value.toLowerCase() : "all";
        const rows = getDataRows();

        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowBranch = (row.getAttribute("data-branch") || "").toLowerCase();
            const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

            const matchSearch = searchValue === "" || rowText.includes(searchValue);
            const matchBranch = branchValue === "all" || rowBranch === branchValue;
            const matchStatus = currentStatus === "all" || rowStatus === currentStatus;

            const shouldShow = matchSearch && matchBranch && matchStatus;

            row.style.display = shouldShow ? "" : "none";

            if (shouldShow) {
                visibleCount++;
            }
        });

        if (noFilterResult) {
            if (rows.length > 0 && visibleCount === 0) {
                noFilterResult.classList.add("show");
            } else {
                noFilterResult.classList.remove("show");
            }
        }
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

    actionForms.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            const actionInput = form.querySelector('input[name="action"]');
            const action = actionInput ? actionInput.value : "";

            let message = "Are you sure?";

            if (action === "approve") {
                message = "Approve this reorder request?";
            }

            if (action === "reject") {
                message = "Reject this reorder request?";
            }

            if (!confirm(message)) {
                event.preventDefault();
            }
        });
    });

    filterRows();

    // Modal Logic
    const viewButtons = document.querySelectorAll(".js-view-details");
    const detailsModal = document.getElementById("detailsModal");
    const closeButtons = document.querySelectorAll("[data-close]");

    viewButtons.forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("detId").textContent = this.getAttribute("data-id") || "-";
            document.getElementById("detProduct").textContent = this.getAttribute("data-product") || "-";
            document.getElementById("detSku").textContent = this.getAttribute("data-sku") || "-";
            document.getElementById("detBranch").textContent = this.getAttribute("data-branch") || "-";
            document.getElementById("detStock").textContent = this.getAttribute("data-stock") || "-";
            document.getElementById("detThreshold").textContent = this.getAttribute("data-threshold") || "-";
            document.getElementById("detQty").textContent = this.getAttribute("data-qty") || "-";
            document.getElementById("detManager").textContent = this.getAttribute("data-manager") || "-";
            document.getElementById("detManagerNote").textContent = this.getAttribute("data-manager-note") || "N/A";
            document.getElementById("detCreated").textContent = this.getAttribute("data-created") || "N/A";

            const status = this.getAttribute("data-status");
            const detStatus = document.getElementById("detStatus");
            detStatus.textContent = status;
            detStatus.className = "";
            if (status.toLowerCase() === 'approved') detStatus.style.color = '#4ade80';
            else if (status.toLowerCase() === 'rejected') detStatus.style.color = '#f87171';
            else detStatus.style.color = '#fbbf24';

            const adminWrap = document.getElementById("adminDecisionWrap");
            const reviewed = this.getAttribute("data-reviewed");
            if (status.toLowerCase() !== 'pending' && reviewed) {
                adminWrap.style.display = "block";
                document.getElementById("detReviewed").textContent = reviewed;
                const adminNote = this.getAttribute("data-admin-note");
                const adminNoteWrap = document.getElementById("adminNoteWrap");
                if (adminNote) {
                    adminNoteWrap.style.display = "block";
                    document.getElementById("detAdminNote").textContent = adminNote;
                } else {
                    adminNoteWrap.style.display = "none";
                }
            } else {
                adminWrap.style.display = "none";
            }

            if (detailsModal) detailsModal.classList.add("show");
        });
    });

    closeButtons.forEach(btn => {
        btn.addEventListener("click", function() {
            const targetId = this.getAttribute("data-close");
            const modal = document.getElementById(targetId);
            if (modal) modal.classList.remove("show");
        });
    });

    if (detailsModal) {
        detailsModal.addEventListener("click", function(event) {
            if (event.target === detailsModal) {
                detailsModal.classList.remove("show");
            }
        });
    }

    // Scroll to Highlighted Row
    const highlightedRow = document.querySelector(".highlight-row");
    if (highlightedRow) {
        // Change tab context to show the row if needed
        const rowStatus = highlightedRow.getAttribute("data-status");
        if (rowStatus) {
            tabs.forEach(btn => btn.classList.remove("active"));
            const targetTab = document.querySelector(`.filter-btn[data-status="${rowStatus}"]`);
            if (targetTab) {
                targetTab.classList.add("active");
                currentStatus = rowStatus;
                filterRows();
            }
        }
        
        setTimeout(() => {
            highlightedRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 300);
    }
});