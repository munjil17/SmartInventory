<?php
$activePage  = 'stock';
$pageTitle   = 'Stock Management';
$pageParent  = 'Stock Management';
$pageChild   = 'Transfers';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

/* ------------------------------------------------------------------
 * Fetch all active transfers (Pending, Admin Approved, Dispatch Confirmed)
 * with reserved stock calculation for each row
 * ------------------------------------------------------------------ */
$sql = "SELECT
    st.transfer_id,
    st.transfer_code,
    st.product_id,
    st.from_outlet_id,
    st.to_outlet_id,
    st.requested_quantity,
    st.approved_quantity,
    st.status,
    st.reason,
    st.admin_note,
    st.requested_at,
    st.created_at,

    p.product_name,
    p.sku_code,
    p.unit,

    from_o.outlet_name AS from_branch,
    to_o.outlet_name   AS to_branch,

    COALESCE(op.available_stock, 0) AS source_actual_stock,

    (SELECT COALESCE(SUM(st2.approved_quantity), 0)
     FROM stock_transfers st2
     WHERE st2.product_id     = st.product_id
       AND st2.from_outlet_id = st.from_outlet_id
       AND st2.status         IN ('Admin Approved', 'Dispatch Confirmed')
       AND st2.transfer_id   != st.transfer_id
    ) AS reserved_qty

FROM stock_transfers st
JOIN products p        ON p.id    = st.product_id
JOIN outlets  from_o   ON from_o.id = st.from_outlet_id
JOIN outlets  to_o     ON to_o.id   = st.to_outlet_id
LEFT JOIN outlet_products op
    ON op.product_id = st.product_id
   AND op.outlet_id  = st.from_outlet_id
WHERE st.status IN ('Pending', 'Admin Approved', 'Dispatch Confirmed')
ORDER BY st.requested_at DESC";

$res  = mysqli_query($conn, $sql);
$rows = [];
while ($row = mysqli_fetch_assoc($res)) {
    $row['usable_qty'] = max(0, (float)$row['source_actual_stock'] - (float)$row['reserved_qty']);
    $rows[] = $row;
}

/* KPI */
$pending_cnt  = 0;
$approved_cnt = 0;
$dispatch_cnt = 0;

foreach ($rows as $r) {
    if ($r['status'] === 'Pending')           $pending_cnt++;
    if ($r['status'] === 'Admin Approved')    $approved_cnt++;
    if ($r['status'] === 'Dispatch Confirmed') $dispatch_cnt++;
}

$all_cnt = count($rows);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfers</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/stock-management.css?v=3">
    <style>
        .custom-modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.55); z-index:1060; align-items:center; justify-content:center; }
        .custom-modal.show { display:flex; }
        .custom-modal-content { background:#1e2642; border:1px solid #2c3757; border-radius:12px; width:100%; max-width:520px; padding:24px; color:#f8fafc; }
        .custom-modal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid #2c3757; padding-bottom:10px; }
        .custom-modal-title { font-size:16px; font-weight:600; margin:0; }
        .btn-close-modal { background:none; border:none; color:#94a3b8; font-size:22px; cursor:pointer; line-height:1; }
        .info-row { display:flex; gap:8px; margin-bottom:6px; font-size:13px; }
        .info-label { color:#94a3b8; min-width:130px; }
        .info-val { color:#f1f5f9; font-weight:600; }
        .stock-info-grid { display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px; margin-bottom:12px; }
        .stock-info-box { background:#11172a; border:1px solid #2c3757; border-radius:8px; padding:10px; text-align:center; }
        .stock-info-box .sib-label { font-size:11px; color:#94a3b8; margin-bottom:4px; }
        .stock-info-box .sib-val { font-size:18px; font-weight:700; color:#f1f5f9; }
        .stock-info-box.usable .sib-val { color:#4ade80; }
        tr.highlight-row { animation: highlightFade 4s ease forwards; }
        @keyframes highlightFade {
            0%   { background-color: rgba(79,125,243,0.30); }
            70%  { background-color: rgba(79,125,243,0.15); }
            100% { background-color: transparent; }
        }
    </style>
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>
    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>
        <div class="dashboard-content stock-page">

            <div class="stock-tabs">
                <a href="stock-management.php" class="stock-tab"><i class="bi bi-grid"></i> Overview</a>
                <a href="branch-stock.php"     class="stock-tab"><i class="bi bi-buildings"></i> Branch Stock</a>
                <a href="transfers.php"        class="stock-tab active"><i class="bi bi-arrow-left-right"></i> Transfers</a>
                <a href="transfer-history.php" class="stock-tab"><i class="bi bi-arrow-counterclockwise"></i> Transfer History</a>
            </div>

            <?php if ($pending_cnt > 0): ?>
            <div class="alert-strip">
                <i class="bi bi-exclamation-circle"></i>
                <div>
                    <h6><?php echo $pending_cnt; ?> Pending Transfer Request(s)</h6>
                    <p>Review and approve/reject branch transfer requests to manage stock distribution.</p>
                </div>
            </div>
            <?php endif; ?>

            <div class="transfer-mini-kpi">
                <div class="transfer-card">
                    <div class="label"><i class="bi bi-clock-history text-warning"></i> Pending</div>
                    <div class="value"><?php echo $pending_cnt; ?></div>
                </div>
                <div class="transfer-card">
                    <div class="label"><i class="bi bi-check-circle text-info"></i> Approved</div>
                    <div class="value"><?php echo $approved_cnt; ?></div>
                </div>
                <div class="transfer-card">
                    <div class="label"><i class="bi bi-truck text-primary"></i> Dispatched</div>
                    <div class="value"><?php echo $dispatch_cnt; ?></div>
                </div>
            </div>

            <div class="sub-tabs">
                <a href="#" class="sub-tab active pending" data-filter="Pending">
                    <i class="bi bi-clock-history"></i> Pending (<?php echo $pending_cnt; ?>)
                </a>
                <a href="#" class="sub-tab" data-filter="Admin Approved">
                    <i class="bi bi-check-circle"></i> Approved (<?php echo $approved_cnt; ?>)
                </a>
                <a href="#" class="sub-tab" data-filter="Dispatch Confirmed">
                    <i class="bi bi-truck"></i> Dispatched (<?php echo $dispatch_cnt; ?>)
                </a>
                <a href="#" class="sub-tab" data-filter="all">
                    <i class="bi bi-arrow-left-right"></i> All Active (<?php echo $all_cnt; ?>)
                </a>
            </div>

            <div class="stock-panel">
                <div class="stock-toolbar">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="transferSearch" placeholder="Search by product, SKU, or branch...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table stock-table align-middle mb-0" id="transferTable">
                        <thead>
                            <tr>
                                <th>TRANSFER ID / DATE</th>
                                <th>PRODUCT</th>
                                <th>FROM BRANCH</th>
                                <th>TO BRANCH</th>
                                <th>REQUESTED QTY</th>
                                <th>USABLE STOCK</th>
                                <th>APPROVED QTY</th>
                                <th>STATUS</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows)): ?>
                                <tr><td colspan="9" class="text-center text-muted py-4">No active transfers found.</td></tr>
                            <?php else: ?>
                            <?php foreach ($rows as $row):
                                $status_badge = 'pending-badge';
                                if ($row['status'] === 'Admin Approved')    $status_badge = 'bg-info text-dark';
                                if ($row['status'] === 'Dispatch Confirmed') $status_badge = 'bg-primary text-white';

                                $req_qty  = (float)$row['requested_quantity'];
                                $app_qty  = ($row['approved_quantity'] !== null) ? (float)$row['approved_quantity'] : null;
                                $unit     = $row['unit'];
                                $usable   = (float)$row['usable_qty'];
                                $actual   = (float)$row['source_actual_stock'];
                                $reserved = (float)$row['reserved_qty'];
                                $is_adj   = ($app_qty !== null && $app_qty != $req_qty);
                            ?>
                                <tr class="transfer-row"
                                    data-status="<?php echo htmlspecialchars($row['status']); ?>"
                                    data-transfer-id="<?php echo (int)$row['transfer_id']; ?>">
                                    <td>
                                        <div class="name-cell">
                                            <h6><?php echo htmlspecialchars($row['transfer_code']); ?></h6>
                                            <p><?php echo date('M d, Y', strtotime($row['requested_at'])); ?></p>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="name-cell">
                                            <h6><?php echo htmlspecialchars($row['product_name']); ?></h6>
                                            <p><?php echo htmlspecialchars($row['sku_code']); ?></p>
                                        </div>
                                    </td>
                                    <td><i class="bi bi-buildings meta-icon"></i><?php echo htmlspecialchars($row['from_branch']); ?></td>
                                    <td><i class="bi bi-buildings meta-icon"></i><?php echo htmlspecialchars($row['to_branch']); ?></td>
                                    <td><strong><?php echo $req_qty . ' ' . $unit; ?></strong></td>
                                    <td>
                                        <strong><?php echo $usable . ' ' . $unit; ?></strong>
                                        <?php if ($reserved > 0): ?>
                                            <br><small class="text-warning" style="font-size:10px;">
                                                <?php echo $reserved; ?> reserved
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($app_qty === null && $row['status'] === 'Pending'): ?>
                                            <span class="text-muted">-</span>
                                        <?php else: ?>
                                            <strong><?php echo $app_qty . ' ' . $unit; ?></strong>
                                            <?php if ($is_adj): ?><br><span class="badge bg-warning text-dark" style="font-size:10px;">Adjusted</span><?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $status_badge; ?>">
                                            <?php echo htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-btn-group">
                                        <?php if ($row['status'] === 'Pending'): ?>
                                            <button class="action-btn btn-approve"
                                                data-id="<?php echo $row['transfer_id']; ?>"
                                                data-req="<?php echo $req_qty; ?>"
                                                data-actual="<?php echo $actual; ?>"
                                                data-reserved="<?php echo $reserved; ?>"
                                                data-usable="<?php echo $usable; ?>"
                                                data-unit="<?php echo htmlspecialchars($unit); ?>"
                                                data-product="<?php echo htmlspecialchars($row['product_name']); ?>"
                                                data-from="<?php echo htmlspecialchars($row['from_branch']); ?>"
                                                data-to="<?php echo htmlspecialchars($row['to_branch']); ?>"
                                                data-reason="<?php echo htmlspecialchars($row['reason'] ?? ''); ?>"
                                                style="border-color:#22c55e; color:#4ade80;" title="Approve">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                            <button class="action-btn btn-reject"
                                                data-id="<?php echo $row['transfer_id']; ?>"
                                                style="border-color:#ef4444; color:#f87171;" title="Reject">
                                                <i class="bi bi-x-lg"></i>
                                            </button>

                                        <?php elseif (in_array($row['status'], ['Admin Approved', 'Dispatch Confirmed'])): ?>
                                            <button class="action-btn btn-cancel"
                                                data-id="<?php echo $row['transfer_id']; ?>"
                                                data-code="<?php echo htmlspecialchars($row['transfer_code']); ?>"
                                                data-status="<?php echo htmlspecialchars($row['status']); ?>"
                                                style="border-color:#f97316; color:#fb923c;" title="Cancel Transfer">
                                                <i class="bi bi-slash-circle"></i>
                                            </button>

                                        <?php else: ?>
                                            <span class="text-muted" style="font-size:12px;"><i class="bi bi-eye"></i> View</span>
                                        <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ==================== APPROVE MODAL ==================== -->
<div class="custom-modal" id="approveModal">
    <div class="custom-modal-content">
        <div class="custom-modal-header">
            <h5 class="custom-modal-title"><i class="bi bi-check-circle text-success me-2"></i>Approve Transfer</h5>
            <button class="btn-close-modal" id="closeApproveModal"><i class="bi bi-x"></i></button>
        </div>

        <!-- Transfer info -->
        <div id="approveInfoBlock" class="mb-3" style="font-size:13px;">
            <div class="info-row"><span class="info-label">Product:</span><span class="info-val" id="apv_product"></span></div>
            <div class="info-row"><span class="info-label">From Branch:</span><span class="info-val" id="apv_from"></span></div>
            <div class="info-row"><span class="info-label">To Branch:</span><span class="info-val" id="apv_to"></span></div>
            <div class="info-row"><span class="info-label">Reason:</span><span class="info-val" id="apv_reason"></span></div>
        </div>

        <!-- Stock summary -->
        <div class="stock-info-grid mb-3">
            <div class="stock-info-box">
                <div class="sib-label">Actual Stock</div>
                <div class="sib-val" id="apv_actual">-</div>
            </div>
            <div class="stock-info-box">
                <div class="sib-label">Reserved</div>
                <div class="sib-val" id="apv_reserved" style="color:#f97316;">-</div>
            </div>
            <div class="stock-info-box usable">
                <div class="sib-label">Usable Stock</div>
                <div class="sib-val" id="apv_usable">-</div>
            </div>
        </div>

        <form id="approveForm">
            <input type="hidden" name="action" value="approve">
            <input type="hidden" name="transfer_id" id="approveTransferId">

            <div class="mb-3">
                <label style="font-size:12px; font-weight:600; color:#94a3b8;">Requested Quantity</label>
                <div class="input-group">
                    <input type="text" class="form-control" id="approveReqQty" readonly
                           style="background:#11172a; border-color:#2c3757; color:#f8fafc;">
                    <span class="input-group-text apv-unit-span" style="background:#1e2642; border-color:#2c3757; color:#94a3b8;"></span>
                </div>
            </div>

            <div class="mb-3">
                <label style="font-size:12px; font-weight:600; color:#94a3b8;">Approved Quantity</label>
                <div class="input-group">
                    <input type="number" class="form-control" name="approved_quantity" id="approveAppQty"
                           min="0.01" step="0.01" required
                           style="background:#11172a; border-color:#2c3757; color:#f8fafc;">
                    <span class="input-group-text apv-unit-span" style="background:#1e2642; border-color:#2c3757; color:#94a3b8;"></span>
                </div>
                <div id="qtyWarning" class="text-danger mt-1" style="font-size:12px; display:none;">
                    <i class="bi bi-exclamation-triangle"></i> Quantity exceeds usable stock.
                </div>
            </div>

            <div class="mb-3">
                <label style="font-size:12px; font-weight:600; color:#94a3b8;">Adjustment Reason <span style="color:#94a3b8; font-weight:400;">(required if quantity differs)</span></label>
                <textarea class="form-control" name="admin_note" id="approveReason" rows="2"
                          style="background:#11172a; border-color:#2c3757; color:#f8fafc;"></textarea>
            </div>

            <div class="text-end">
                <button type="submit" class="btn btn-success" id="btnSubmitApprove">Confirm Approve</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== REJECT MODAL ==================== -->
<div class="custom-modal" id="rejectModal">
    <div class="custom-modal-content">
        <div class="custom-modal-header">
            <h5 class="custom-modal-title"><i class="bi bi-x-circle text-danger me-2"></i>Reject Transfer</h5>
            <button class="btn-close-modal" id="closeRejectModal"><i class="bi bi-x"></i></button>
        </div>
        <form id="rejectForm">
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="transfer_id" id="rejectTransferId">

            <div class="mb-3">
                <label style="font-size:12px; font-weight:600; color:#94a3b8;">Rejection Reason (optional)</label>
                <textarea class="form-control" name="admin_note" rows="3"
                          style="background:#11172a; border-color:#2c3757; color:#f8fafc;"
                          placeholder="Provide a reason for rejection..."></textarea>
            </div>

            <div class="text-end">
                <button type="submit" class="btn btn-danger" id="btnSubmitReject">Confirm Reject</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== CANCEL MODAL ==================== -->
<div class="custom-modal" id="cancelModal">
    <div class="custom-modal-content">
        <div class="custom-modal-header">
            <h5 class="custom-modal-title"><i class="bi bi-slash-circle text-warning me-2"></i>Cancel Transfer</h5>
            <button class="btn-close-modal" id="closeCancelModal"><i class="bi bi-x"></i></button>
        </div>
        <p style="font-size:13px; color:#94a3b8; margin-bottom:12px;">
            Cancelling a transfer releases any reserved stock. This cannot be undone.
        </p>
        <p style="font-size:13px; color:#f1f5f9; margin-bottom:16px;">
            Transfer: <strong id="cancelTransferCode"></strong> — Status: <strong id="cancelTransferStatus"></strong>
        </p>
        <form id="cancelForm">
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="transfer_id" id="cancelTransferId">

            <div class="mb-3">
                <label style="font-size:12px; font-weight:600; color:#94a3b8;">Cancellation Reason <span style="color:#ef4444;">*</span></label>
                <textarea class="form-control" name="admin_note" id="cancelReason" rows="3" required
                          style="background:#11172a; border-color:#2c3757; color:#f8fafc;"
                          placeholder="Required: reason for cancellation..."></textarea>
            </div>

            <div class="text-end">
                <button type="submit" class="btn btn-warning text-dark fw-600" id="btnSubmitCancel">Confirm Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="../../../js/admin/sidebar.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    /* ---- Tab filtering ---- */
    const subTabs  = document.querySelectorAll('.sub-tab');
    const tableRows = document.querySelectorAll('.transfer-row');
    const searchInput = document.getElementById('transferSearch');

    function applyFilters() {
        const activeTab = document.querySelector('.sub-tab.active');
        const filter    = activeTab ? activeTab.getAttribute('data-filter') : 'all';
        const search    = searchInput ? searchInput.value.toLowerCase().trim() : '';

        tableRows.forEach(row => {
            const status    = row.getAttribute('data-status');
            const text      = row.innerText.toLowerCase();
            const matchFilt = (filter === 'all' || status === filter);
            const matchSrch = text.includes(search);
            row.style.display = (matchFilt && matchSrch) ? '' : 'none';
        });
    }

    subTabs.forEach(tab => {
        tab.addEventListener('click', function (e) {
            e.preventDefault();
            subTabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            applyFilters();
        });
    });

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    applyFilters();

    /* ---- Highlight from URL param ---- */
    const urlParams      = new URLSearchParams(window.location.search);
    const highlightId    = urlParams.get('highlight_transfer_id');
    if (highlightId) {
        const targetRow = document.querySelector(`tr[data-transfer-id="${highlightId}"]`);
        if (targetRow) {
            // Make sure its tab is visible: show "all" filter
            subTabs.forEach(t => t.classList.remove('active'));
            document.querySelector('.sub-tab[data-filter="all"]').classList.add('active');
            applyFilters();
            targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
            targetRow.classList.add('highlight-row');
            setTimeout(() => targetRow.classList.remove('highlight-row'), 5000);
        }
    }

    /* ---- Modal helpers ---- */
    const approveModal = document.getElementById('approveModal');
    const rejectModal  = document.getElementById('rejectModal');
    const cancelModal  = document.getElementById('cancelModal');

    document.getElementById('closeApproveModal').addEventListener('click', () => approveModal.classList.remove('show'));
    document.getElementById('closeRejectModal').addEventListener('click',  () => rejectModal.classList.remove('show'));
    document.getElementById('closeCancelModal').addEventListener('click',  () => cancelModal.classList.remove('show'));

    /* ---- Approve button ---- */
    document.querySelectorAll('.btn-approve').forEach(btn => {
        btn.addEventListener('click', function () {
            const id       = this.dataset.id;
            const req      = parseFloat(this.dataset.req);
            const actual   = parseFloat(this.dataset.actual);
            const reserved = parseFloat(this.dataset.reserved);
            const usable   = parseFloat(this.dataset.usable);
            const unit     = this.dataset.unit;

            document.getElementById('approveTransferId').value = id;
            document.getElementById('approveReqQty').value     = req;
            document.getElementById('approveAppQty').value     = Math.min(req, usable);
            document.getElementById('approveAppQty').max       = usable;
            document.getElementById('approveReason').value     = '';

            document.getElementById('apv_product').textContent  = this.dataset.product;
            document.getElementById('apv_from').textContent     = this.dataset.from;
            document.getElementById('apv_to').textContent       = this.dataset.to;
            document.getElementById('apv_reason').textContent   = this.dataset.reason || '—';
            document.getElementById('apv_actual').textContent   = actual + ' ' + unit;
            document.getElementById('apv_reserved').textContent = reserved + ' ' + unit;
            document.getElementById('apv_usable').textContent   = usable + ' ' + unit;

            document.querySelectorAll('.apv-unit-span').forEach(el => el.textContent = unit);

            const warn    = document.getElementById('qtyWarning');
            const btnApv  = document.getElementById('btnSubmitApprove');
            warn.style.display    = (req > usable) ? 'block' : 'none';
            btnApv.disabled       = (usable <= 0);

            approveModal.classList.add('show');
        });
    });

    /* Qty change warning */
    document.getElementById('approveAppQty').addEventListener('input', function () {
        const val    = parseFloat(this.value) || 0;
        const usable = parseFloat(this.max) || 0;
        const warn   = document.getElementById('qtyWarning');
        warn.style.display = (val > usable) ? 'block' : 'none';
        document.getElementById('btnSubmitApprove').disabled = (val > usable || val <= 0);
    });

    /* ---- Reject button ---- */
    document.querySelectorAll('.btn-reject').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('rejectTransferId').value = this.dataset.id;
            rejectModal.classList.add('show');
        });
    });

    /* ---- Cancel button ---- */
    document.querySelectorAll('.btn-cancel').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('cancelTransferId').value    = this.dataset.id;
            document.getElementById('cancelTransferCode').textContent   = this.dataset.code;
            document.getElementById('cancelTransferStatus').textContent = this.dataset.status;
            document.getElementById('cancelReason').value        = '';
            cancelModal.classList.add('show');
        });
    });

    /* ---- Form submissions ---- */
    function submitAction(fd, btn) {
        const orig = btn.textContent;
        btn.disabled    = true;
        btn.textContent = 'Processing...';

        fetch('/SmartInventory/pages/admin/stock/admin-transfer-actions.php', {
            method : 'POST',
            body   : fd
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                window.location.reload();
            } else {
                alert('Error: ' + (res.message || 'Unknown error.'));
                btn.disabled    = false;
                btn.textContent = orig;
            }
        })
        .catch(() => {
            alert('Network error. Please try again.');
            btn.disabled    = false;
            btn.textContent = orig;
        });
    }

    document.getElementById('approveForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const reqQty  = parseFloat(document.getElementById('approveReqQty').value);
        const appQty  = parseFloat(document.getElementById('approveAppQty').value);
        const reason  = document.getElementById('approveReason').value.trim();
        if (appQty !== reqQty && reason === '') {
            alert('Adjustment reason is required when approved quantity differs from requested quantity.');
            return;
        }
        submitAction(new FormData(this), document.getElementById('btnSubmitApprove'));
    });

    document.getElementById('rejectForm').addEventListener('submit', function (e) {
        e.preventDefault();
        submitAction(new FormData(this), document.getElementById('btnSubmitReject'));
    });

    document.getElementById('cancelForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const reason = document.getElementById('cancelReason').value.trim();
        if (!reason) {
            alert('Cancellation reason is required.');
            return;
        }
        submitAction(new FormData(this), document.getElementById('btnSubmitCancel'));
    });
});
</script>
</body>
</html>
