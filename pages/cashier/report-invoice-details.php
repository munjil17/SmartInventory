<?php
$allowed_roles = ['cashier'];
$allowed_role = 'cashier';

require_once(__DIR__ . "/../../config.php");
include(__DIR__ . "/../../auth/session_check.php");

function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_bdt($amount): string {
    return '৳' . number_format((float)$amount, 2);
}

$invoiceId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$cashierUserId = (int)$_SESSION['user_id'];

if ($invoiceId <= 0) {
    echo '<div class="alert alert-danger m-3">Invalid Invoice ID.</div>';
    exit;
}

// Fetch invoice summary - restrict to the logged-in cashier!
$sql = "SELECT 
    si.*,
    o.outlet_name, o.city,
    u.full_name as cashier_name,
    c.full_name as customer_name, c.phone_number, c.email
    FROM sales_invoices si
    LEFT JOIN outlets o ON o.id = si.outlet_id
    LEFT JOIN users u ON u.user_id = si.cashier_user_id
    LEFT JOIN customers c ON c.customer_id = si.customer_id
    WHERE si.invoice_id = ? AND si.cashier_user_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $invoiceId, $cashierUserId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$invoice = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$invoice) {
    echo '<div class="alert alert-danger m-3">Invoice not found or you do not have permission to view it.</div>';
    exit;
}

$custName = $invoice['customer_name'] ?: 'Walk-in Customer';
if ($custName === 'Walk-in Customer' && $invoice['phone_number']) {
    $custName = $invoice['phone_number'];
}

// Fetch items
$itemsSql = "SELECT 
    s.*,
    p.product_name, p.sku_code, p.unit
    FROM sales_items s
    JOIN products p ON p.id = s.product_id
    WHERE s.invoice_id = ?";
$stmtItem = mysqli_prepare($conn, $itemsSql);
mysqli_stmt_bind_param($stmtItem, "i", $invoiceId);
mysqli_stmt_execute($stmtItem);
$itemsRes = mysqli_stmt_get_result($stmtItem);
$items = [];
while ($row = mysqli_fetch_assoc($itemsRes)) {
    $items[] = $row;
}
mysqli_stmt_close($stmtItem);
?>

<div class="container-fluid p-0">
    <div class="row mb-4 border-bottom border-secondary pb-3">
        <div class="col-md-6">
            <h6 class="text-uppercase text-muted mb-1" style="font-size:12px; letter-spacing:0.5px;">Invoice Number</h6>
            <h4 class="text-white mb-0" style="color: #FF7A3D !important;"><?php echo h($invoice['invoice_number']); ?></h4>
            <div class="text-muted" style="font-size:13px; margin-top:4px;">
                <?php echo date('d M Y, h:i A', strtotime($invoice['invoice_date'])); ?>
            </div>
        </div>
        <div class="col-md-6 text-md-end mt-3 mt-md-0">
            <span class="badge" style="background:rgba(255,122,61,0.15); color:#FF7A3D; border:1px solid rgba(255,122,61,0.3); padding:8px 12px; font-size:13px;">
                <?php echo h($invoice['invoice_status']); ?>
            </span>
        </div>
    </div>

    <div class="row mb-4 g-4">
        <div class="col-sm-6 col-md-3">
            <div style="background: rgba(17,24,39,0.5); padding:15px; border-radius:12px; height:100%; border:1px solid #374151;">
                <small class="d-block text-muted text-uppercase mb-2" style="font-size:11px; font-weight:700;">Branch</small>
                <div class="text-white font-weight-bold" style="font-size:14px;"><?php echo h($invoice['outlet_name']); ?></div>
                <div class="text-muted" style="font-size:12px;"><?php echo h($invoice['city']); ?></div>
            </div>
        </div>
        
        <div class="col-sm-6 col-md-3">
            <div style="background: rgba(17,24,39,0.5); padding:15px; border-radius:12px; height:100%; border:1px solid #374151;">
                <small class="d-block text-muted text-uppercase mb-2" style="font-size:11px; font-weight:700;">Customer</small>
                <div class="text-white font-weight-bold" style="font-size:14px;"><?php echo h($custName); ?></div>
                <?php if($invoice['phone_number']): ?>
                    <div class="text-muted" style="font-size:12px;"><?php echo h($invoice['phone_number']); ?></div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="col-sm-6 col-md-3">
            <div style="background: rgba(17,24,39,0.5); padding:15px; border-radius:12px; height:100%; border:1px solid #374151;">
                <small class="d-block text-muted text-uppercase mb-2" style="font-size:11px; font-weight:700;">Cashier</small>
                <div class="text-white font-weight-bold" style="font-size:14px;"><?php echo h($invoice['cashier_name']); ?></div>
            </div>
        </div>
        
        <div class="col-sm-6 col-md-3">
            <div style="background: rgba(17,24,39,0.5); padding:15px; border-radius:12px; height:100%; border:1px solid #374151;">
                <small class="d-block text-muted text-uppercase mb-2" style="font-size:11px; font-weight:700;">Payment</small>
                <div class="text-white font-weight-bold" style="font-size:14px;">
                    <?php echo h($invoice['payment_method']); ?> 
                    <span class="ms-1" style="color: <?php echo strtolower($invoice['payment_status']) === 'paid' ? '#10b981' : '#f43f5e'; ?>">
                        (<?php echo h($invoice['payment_status']); ?>)
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive mb-4" style="border: 1px solid #374151; border-radius:12px;">
        <table class="table table-dark table-hover mb-0" style="background: transparent;">
            <thead style="background: rgba(17,24,39,0.8);">
                <tr>
                    <th style="font-size:12px; color:#9ca3af; padding:15px; border-bottom:1px solid #374151;">PRODUCT</th>
                    <th style="font-size:12px; color:#9ca3af; padding:15px; border-bottom:1px solid #374151;" class="text-center">QTY</th>
                    <th style="font-size:12px; color:#9ca3af; padding:15px; border-bottom:1px solid #374151;" class="text-end">UNIT PRICE</th>
                    <th style="font-size:12px; color:#9ca3af; padding:15px; border-bottom:1px solid #374151;" class="text-end">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $item): ?>
                <tr>
                    <td style="padding:15px; border-color:#374151;">
                        <div class="text-white" style="font-weight:600; font-size:14px;"><?php echo h($item['product_name']); ?></div>
                        <div class="text-muted" style="font-size:12px;">SKU: <?php echo h($item['sku_code']); ?></div>
                    </td>
                    <td style="padding:15px; border-color:#374151;" class="text-center align-middle">
                        <span style="background:rgba(255,255,255,0.05); padding:4px 10px; border-radius:6px; font-size:13px;">
                            <?php echo (float)$item['quantity']; ?> <?php echo h($item['unit']); ?>
                        </span>
                    </td>
                    <td style="padding:15px; border-color:#374151;" class="text-end align-middle" style="font-size:14px;">
                        <?php echo format_bdt($item['unit_price']); ?>
                        <?php if($item['discount_amount'] > 0): ?>
                            <div style="font-size:11px; color:#f43f5e;">Dis: -<?php echo format_bdt($item['discount_amount']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="padding:15px; border-color:#374151; color:#FF7A3D !important; font-weight:700;" class="text-end align-middle">
                        <?php echo format_bdt($item['line_total']); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="row">
        <div class="col-md-5 offset-md-7">
            <div style="background: rgba(17,24,39,0.5); padding:20px; border-radius:12px; border:1px solid #374151;">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted" style="font-size:14px;">Subtotal</span>
                    <span class="text-white" style="font-weight:600;"><?php echo format_bdt($invoice['subtotal_amount']); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted" style="font-size:14px;">Discount</span>
                    <span style="color:#f43f5e; font-weight:600;">-<?php echo format_bdt($invoice['discount_amount']); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3 border-bottom border-secondary pb-3">
                    <span class="text-muted" style="font-size:14px;">VAT</span>
                    <span class="text-white" style="font-weight:600;"><?php echo format_bdt($invoice['vat_amount']); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-white" style="font-size:16px; font-weight:700;">Grand Total</span>
                    <span style="color:#FF7A3D; font-size:18px; font-weight:800;"><?php echo format_bdt($invoice['total_amount']); ?></span>
                </div>
                
                <div class="mt-3 pt-3 border-top border-secondary">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted" style="font-size:13px;">Paid Amount</span>
                        <span style="color:#10b981; font-weight:600; font-size:14px;"><?php echo format_bdt($invoice['paid_amount']); ?></span>
                    </div>
                    <?php if($invoice['due_amount'] > 0): ?>
                    <div class="d-flex justify-content-between mt-1">
                        <span class="text-muted" style="font-size:13px;">Due Amount</span>
                        <span style="color:#f43f5e; font-weight:600; font-size:14px;"><?php echo format_bdt($invoice['due_amount']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
