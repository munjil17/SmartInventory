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
                <div class="spinner-border text-info" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>`;
        
        bsModal.show();

        fetch(`billing-invoice-details.php?id=${invoiceId}`)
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
                        Failed to load invoice details.
                    </div>`;
            });
    };

    // Client-side CSV export removed in favor of robust server-side export.
});