document.addEventListener("DOMContentLoaded", function () {
    const filterForm = document.getElementById("managerBillingFilterForm");
    const searchInput = document.querySelector(".billing-search-input");
    const periodSelect = document.getElementById("managerBillingPeriod");
    const monthInput = document.getElementById("managerBillingSpecificMonth");
    const yearInput = document.getElementById("managerBillingSpecificYear");

    window.handleManagerBillingPeriodChange = function () {
        if (!periodSelect || !filterForm) {
            return;
        }

        if (monthInput) {
            monthInput.style.display = periodSelect.value === "specific_month" ? "" : "none";
        }

        if (yearInput) {
            yearInput.style.display = periodSelect.value === "specific_year" ? "" : "none";
        }

        filterForm.submit();
    };

    if (searchInput && filterForm) {
        searchInput.addEventListener("keydown", function (event) {
            if (event.key === "Enter") {
                event.preventDefault();
                filterForm.submit();
            }
        });
    }

    const openButtons = document.querySelectorAll(".view-invoice-btn");
    const closeButtons = document.querySelectorAll(".invoice-modal-close");
    const overlays = document.querySelectorAll(".invoice-modal-overlay");

    openButtons.forEach(function (button) {
        button.addEventListener("click", function () {
            const modalId = this.getAttribute("data-modal-id");
            const modal = document.getElementById(modalId);

            if (modal) {
                modal.classList.add("active");
                document.body.style.overflow = "hidden";
            }
        });
    });

    closeButtons.forEach(function (button) {
        button.addEventListener("click", function () {
            const modal = this.closest(".invoice-modal-overlay");

            if (modal) {
                modal.classList.remove("active");
                document.body.style.overflow = "";
            }
        });
    });

    overlays.forEach(function (overlay) {
        overlay.addEventListener("click", function (event) {
            if (event.target === overlay) {
                overlay.classList.remove("active");
                document.body.style.overflow = "";
            }
        });
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            overlays.forEach(function (overlay) {
                overlay.classList.remove("active");
            });

            document.body.style.overflow = "";
        }
    });
});