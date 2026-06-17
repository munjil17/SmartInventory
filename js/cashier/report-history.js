/* js/cashier/report-history.js v2 */
document.addEventListener("DOMContentLoaded", function () {
    const invoiceModal = document.getElementById("invoiceModal");
    const invoiceModalBody = document.getElementById("invoiceModalBody");
    let bsModal = null;

    if (invoiceModal) {
        bsModal = new bootstrap.Modal(invoiceModal);
    }

    // View Invoice AJAX logic
    window.viewInvoice = function(invoiceId) {
        if (!bsModal) return;
        
        // Show loading spinner
        invoiceModalBody.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-warning" role="status" style="color: #FF7A3D !important;">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>`;
        
        bsModal.show();

        // Call the cashier-specific invoice details endpoint
        fetch(`report-invoice-details.php?id=${invoiceId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(html => {
                invoiceModalBody.innerHTML = html;
            })
            .catch(error => {
                console.error("Error fetching invoice details:", error);
                invoiceModalBody.innerHTML = `
                    <div class="alert alert-danger" role="alert">
                        Failed to load invoice details. Please try again.
                    </div>`;
            });
    };

    window.handlePeriodChange = function() {
        var period = document.getElementById('periodFilter').value;
        document.getElementById('specificMonthWrap').style.display = (period === 'specific_month') ? '' : 'none';
        document.getElementById('specificYearWrap').style.display = (period === 'specific_year') ? '' : 'none';
        
        if (period === 'this_month' || period === 'last_month') {
            document.getElementById('filterForm').submit();
        }
    };
});
