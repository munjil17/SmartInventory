document.addEventListener("DOMContentLoaded", function () {
    const tabs = document.querySelectorAll(".return-tab");
    const panels = document.querySelectorAll(".tab-panel");

    tabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
            const target = this.getAttribute("data-target");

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

    const productSearchInput = document.getElementById("productSearchInput");
    const productRows = document.querySelectorAll("#productSearchTableBody tr");

    function filterProducts() {
        const searchValue = productSearchInput ? productSearchInput.value.toLowerCase().trim() : "";

        productRows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            row.style.display = rowText.includes(searchValue) ? "" : "none";
        });
    }

    if (productSearchInput) {
        productSearchInput.addEventListener("input", filterProducts);
    }

    const returnForm = document.getElementById("customerReturnForm");
    const returnFormCancel = document.getElementById("returnFormCancel");

    if (returnForm) {
        returnForm.addEventListener("submit", function (event) {
            event.preventDefault();

            const product = document.getElementById("returnProduct").value.trim();
            const customer = document.getElementById("customerName").value.trim();
            const quantity = document.getElementById("returnQuantity").value.trim();
            const reason = document.getElementById("returnReason").value.trim();

            if (!product || !customer || !quantity || !reason) {
                alert("Please fill in all required fields.");
                return;
            }

            alert("Customer return request submitted successfully.");
            returnForm.reset();
        });
    }

    if (returnFormCancel) {
        returnFormCancel.addEventListener("click", function () {
            if (returnForm) {
                returnForm.reset();
            }
        });
    }
});