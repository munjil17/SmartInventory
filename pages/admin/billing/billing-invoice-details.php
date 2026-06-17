<?php
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

if ($_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    exit('Forbidden');
}

$invoice_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($invoice_id <= 0) {
    echo "Invalid invoice ID.";
    exit;
}

function format_bdt($amount): string {
    return '৳' . number_format((float)$amount, 2);
}

// Fetch invoice
$sql = "SELECT si.*, o.outlet_name, u.full_name as cashier_name, c.full_name as customer_name, c.phone_number 
        FROM sales_invoices si
        LEFT JOIN outlets o ON o.id = si.outlet_id
        LEFT JOIN users u ON u.user_id = si.cashier_user_id
        LEFT JOIN customers c ON c.customer_id = si.customer_id
        WHERE si.invoice_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $invoice_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$invoice = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$invoice) {
    echo "Invoice not found.";
    exit;
}

// Fetch items
$itemsSql = "SELECT si.*, p.product_name, p.sku_code as sku 
             FROM sales_items si
             JOIN products p ON p.id = si.product_id
             WHERE si.invoice_id = ?";
$stmt = mysqli_prepare($conn, $itemsSql);
mysqli_stmt_bind_param($stmt, "i", $invoice_id);
mysqli_stmt_execute($stmt);
$itemsRes = mysqli_stmt_get_result($stmt);
$items = [];
while ($row = mysqli_fetch_assoc($itemsRes)) {
    $items[] = $row;
}
mysqli_stmt_close($stmt);

$custName = $invoice['customer_name'] ?: 'Walk-in Customer';
if ($custName === 'Walk-in Customer' && $invoice['phone_number']) {
    $custName = $invoice['phone_number'];
}
?>

<div class="invoice-detail-wrapper p-2">
    <div class="invoice-detail-header-card">
        <div class="row invoice-meta-grid">
            <div class="col-md-6 mb-3 mb-md-0">
                <h6>Invoice Number</h6>
                <h5 class="text-info"><?php echo htmlspecialchars($invoice['invoice_number']); ?></h5>
                <p class="mb-1"><i class="bi bi-buildings text-muted me-2"></i> <strong>Branch:</strong> <?php echo htmlspecialchars($invoice['outlet_name']); ?></p>
                <p class="mb-0"><i class="bi bi-person-badge text-muted me-2"></i> <strong>Cashier:</strong> <?php echo htmlspecialchars($invoice['cashier_name']); ?></p>
            </div>
            <div class="col-md-6 text-md-end">
                <h6>Date</h6>
                <h5><?php echo date('d M Y, h:i A', strtotime($invoice['invoice_date'])); ?></h5>
                <p class="mb-0 mt-3"><i class="bi bi-person text-muted me-2"></i> <strong>Customer:</strong> <?php echo htmlspecialchars($custName); ?></p>
            </div>
        </div>
    </div>

    <div class="invoice-badge-row">
        <span class="invoice-status-badge">
            <i class="bi bi-credit-card"></i> Payment: <strong class="text-light"><?php echo htmlspecialchars($invoice['payment_method']); ?></strong>
        </span>
        <span class="invoice-status-badge">
            <i class="bi bi-check-circle"></i> Status: <strong class="<?php echo $invoice['payment_status'] === 'Paid' ? 'text-success' : 'text-warning'; ?>"><?php echo htmlspecialchars($invoice['payment_status']); ?></strong>
        </span>
        <span class="invoice-status-badge">
            <i class="bi bi-receipt"></i> Invoice: <strong class="<?php echo $invoice['invoice_status'] === 'Completed' ? 'text-success' : 'text-danger'; ?>"><?php echo htmlspecialchars($invoice['invoice_status']); ?></strong>
        </span>
    </div>

    <div class="invoice-items-table-container">
        <div class="table-responsive">
            <table class="table invoice-items-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Price</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr><td colspan="4" class="text-center">No items found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-light"><?php echo htmlspecialchars($it['product_name']); ?></div>
                                    <small class="text-muted">SKU: <?php echo htmlspecialchars($it['sku']); ?></small>
                                </td>
                                <td class="text-center fw-bold text-info align-middle"><?php echo (float)$it['quantity']; ?></td>
                                <td class="text-end text-muted align-middle"><?php echo format_bdt($it['unit_price']); ?></td>
                                <td class="text-end fw-bold text-light align-middle"><?php echo format_bdt($it['line_total']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 offset-md-6 col-sm-12">
            <div class="invoice-summary-card">
                <table class="table invoice-summary-table">
                    <tr class="invoice-summary-row">
                        <td class="text-end text-muted">Subtotal:</td>
                        <td class="text-end fw-bold text-light"><?php echo format_bdt($invoice['subtotal_amount']); ?></td>
                    </tr>
                    <tr class="invoice-summary-row">
                        <td class="text-end text-muted">Discount:</td>
                        <td class="text-end fw-bold text-danger">-<?php echo format_bdt($invoice['discount_amount']); ?></td>
                    </tr>
                    <tr class="invoice-summary-row">
                        <td class="text-end text-muted">VAT:</td>
                        <td class="text-end fw-bold text-light"><?php echo format_bdt($invoice['vat_amount']); ?></td>
                    </tr>
                    <tr class="invoice-grand-total">
                        <td class="text-end text-muted align-middle">Grand Total:</td>
                        <td class="text-end invoice-total-value"><?php echo format_bdt($invoice['total_amount']); ?></td>
                    </tr>
                    <tr class="invoice-summary-row">
                        <td class="text-end text-muted pt-3">Paid Amount:</td>
                        <td class="text-end pt-3 fw-bold invoice-paid"><?php echo format_bdt($invoice['paid_amount']); ?></td>
                    </tr>
                    <tr class="invoice-summary-row">
                        <td class="text-end text-muted">Due Amount:</td>
                        <td class="text-end fw-bold invoice-due"><?php echo format_bdt($invoice['due_amount']); ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
