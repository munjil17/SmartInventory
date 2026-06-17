document.addEventListener("DOMContentLoaded", function () {
    const tabs = document.querySelectorAll(".filter-btn[data-status]");
    const searchInput = document.getElementById("reorderSearch");
    const tableBody = document.getElementById("reorderTableBody");
    const requestNoResult = document.getElementById("requestNoResult");

    let currentStatus = "all";

    function getRequestRows() {
        if (!tableBody) return [];

        return Array.from(tableBody.querySelectorAll("tr")).filter(function (row) {
            return !row.classList.contains("empty-row");
        });
    }

    function filterRequestRows() {
        const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
        const rows = getRequestRows();

        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

            const matchSearch = searchValue === "" || rowText.includes(searchValue);
            const matchStatus = currentStatus === "all" || rowStatus === currentStatus;

            const shouldShow = matchSearch && matchStatus;

            row.style.display = shouldShow ? "" : "none";

            if (shouldShow) {
                visibleCount++;
            }
        });

        if (requestNoResult) {
            if (rows.length > 0 && visibleCount === 0) {
                requestNoResult.classList.add("show");
            } else {
                requestNoResult.classList.remove("show");
            }
        }
    }

    tabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
            tabs.forEach(function (btn) {
                btn.classList.remove("active");
            });

            this.classList.add("active");
            currentStatus = this.getAttribute("data-status") || "all";

            filterRequestRows();
        });
    });

    if (searchInput) {
        searchInput.addEventListener("input", filterRequestRows);
    }

    filterRequestRows();

    const eligibleSearch = document.getElementById("eligibleSearch");
    const eligibleTableBody = document.getElementById("eligibleTableBody");
    const eligibleNoResult = document.getElementById("eligibleNoResult");

    function getEligibleRows() {
        if (!eligibleTableBody) return [];

        return Array.from(eligibleTableBody.querySelectorAll("tr")).filter(function (row) {
            return !row.classList.contains("empty-row");
        });
    }

    function filterEligibleRows() {
        const searchValue = eligibleSearch ? eligibleSearch.value.toLowerCase().trim() : "";
        const rows = getEligibleRows();

        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const shouldShow = searchValue === "" || rowText.includes(searchValue);

            row.style.display = shouldShow ? "" : "none";

            if (shouldShow) {
                visibleCount++;
            }
        });

        if (eligibleNoResult) {
            if (rows.length > 0 && visibleCount === 0) {
                eligibleNoResult.classList.add("show");
            } else {
                eligibleNoResult.classList.remove("show");
            }
        }
    }

    if (eligibleSearch) {
        eligibleSearch.addEventListener("input", filterEligibleRows);
    }

    filterEligibleRows();

    const reorderModal = document.getElementById("reorderModal");
    const openBtn = document.getElementById("openReorderModal");
    const closeButtons = document.querySelectorAll("[data-close]");
    const productSelect = document.getElementById("productSelect");
    const modalStock = document.getElementById("modalStock");
    const modalThreshold = document.getElementById("modalThreshold");
    const rowCreateButtons = document.querySelectorAll(".js-row-create");
    const reorderForm = document.getElementById("reorderRequestForm");

    function showModal() {
        if (reorderModal) {
            reorderModal.classList.add("show");
        }
    }

    function hideModal() {
        if (reorderModal) {
            reorderModal.classList.remove("show");
        }
    }

    function updateProductInfo() {
        if (!productSelect) return;

        const selectedOption = productSelect.options[productSelect.selectedIndex];

        if (!selectedOption || !selectedOption.value) {
            if (modalStock) modalStock.textContent = "-";
            if (modalThreshold) modalThreshold.textContent = "-";
            return;
        }

        const stock = selectedOption.getAttribute("data-stock") || "0";
        const threshold = selectedOption.getAttribute("data-threshold") || "0";
        const unit = selectedOption.getAttribute("data-unit") || "";

        if (modalStock) {
            modalStock.textContent = stock + " " + unit;
        }

        if (modalThreshold) {
            modalThreshold.textContent = threshold + " " + unit;
        }
    }

    if (openBtn) {
        openBtn.addEventListener("click", function () {
            if (productSelect) {
                productSelect.value = "";
                updateProductInfo();
            }

            showModal();
        });
    }

    rowCreateButtons.forEach(function (button) {
        button.addEventListener("click", function () {
            const productId = this.getAttribute("data-product-id");

            if (productSelect && productId) {
                productSelect.value = productId;
                updateProductInfo();
            }

            showModal();
        });
    });

    if (productSelect) {
        productSelect.addEventListener("change", updateProductInfo);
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
                hideModal();
            }
        });
    }

    if (reorderForm) {
        reorderForm.addEventListener("submit", function (event) {
            if (!confirm("Submit this reorder request to admin?")) {
                event.preventDefault();
            }
        });
    }

    // View Details Modal Logic
    const viewButtons = document.querySelectorAll(".js-view-details");
    const detailsModal = document.getElementById("detailsModal");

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
            const tabsNav = document.querySelectorAll(".filter-btn[data-status]");
            tabsNav.forEach(btn => btn.classList.remove("active"));
            const targetTab = document.querySelector(`.filter-btn[data-status="${rowStatus}"]`);
            if (targetTab) {
                targetTab.classList.add("active");
                currentStatus = rowStatus;
                filterRequestRows();
            }
        }
        
        setTimeout(() => {
            highlightedRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 300);
    }
});