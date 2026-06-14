<?php
$activePage  = 'stock';
$pageTitle   = 'Stock Management';
$pageParent  = 'Stock Management';
$pageChild   = 'History';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function getTransferBadgeClass($status) {
    switch ($status) {
        case 'Completed':  return 'approved-badge';
        case 'Rejected':   return 'rejected-badge';
        case 'Cancelled':  return 'cancelled-badge';
        default:           return 'pending-badge';
    }
}

function fmtQty($q) {
    $q = (float)$q;
    return (floor($q) == $q) ? number_format($q, 0) : number_format($q, 2);
}

function fmtDate($d) {
    if (empty($d) || $d === '0000-00-00' || $d === '0000-00-00 00:00:00') return 'N/A';
    $ts = strtotime($d);
    return $ts ? date('d M Y', $ts) : 'N/A';
}

/* Fetch history: Completed, Rejected, Cancelled */
$sql = "
    SELECT
        st.transfer_id,
        st.transfer_code,
        st.requested_quantity,
        st.approved_quantity,
        st.status,
        st.reason,
        st.admin_note,
        st.requested_at,
        st.approved_at,
        st.dispatched_at,
        st.received_at,
        st.cancelled_at,

        p.product_name,
        p.sku_code,
        p.unit,

        from_o.outlet_name AS from_outlet_name,
        from_o.outlet_code AS from_outlet_code,

        to_o.outlet_name AS to_outlet_name,
        to_o.outlet_code AS to_outlet_code,

        req_u.full_name AS requested_by_name
    FROM stock_transfers st
    LEFT JOIN products p        ON p.id    = st.product_id
    LEFT JOIN outlets  from_o   ON from_o.id = st.from_outlet_id
    LEFT JOIN outlets  to_o     ON to_o.id   = st.to_outlet_id
    LEFT JOIN users    req_u    ON req_u.user_id = st.requested_by
    WHERE st.status IN ('Completed', 'Rejected', 'Cancelled')
    ORDER BY st.requested_at DESC, st.transfer_id DESC
";

$stmt = mysqli_prepare($conn, $sql);
$rows = [];
if ($stmt) {
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) $rows[] = $row;
    mysqli_stmt_close($stmt);
}

$totalTransfers     = count($rows);
$completedTransfers = 0;
$rejectedTransfers  = 0;
$cancelledTransfers = 0;

foreach ($rows as $r) {
    if ($r['status'] === 'Completed')  $completedTransfers++;
    if ($r['status'] === 'Rejected')   $rejectedTransfers++;
    if ($r['status'] === 'Cancelled')  $cancelledTransfers++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer History</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/stock-management.css?v=3">
    <style>
        .cancelled-badge { background: rgba(249,115,22,0.15); color: #fb923c; border: 1px solid rgba(249,115,22,0.3); border-radius: 6px; padding: 3px 10px; font-size: 12px; font-weight: 600; }
        tr.highlight-row { animation: highlightFade 5s ease forwards; }
        @keyframes highlightFade {
            0%   { background-color: rgba(79,125,243,0.30); }
            70%  { background-color: rgba(79,125,243,0.12); }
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
                <a href="transfers.php"        class="stock-tab"><i class="bi bi-arrow-left-right"></i> Transfers</a>
                <a href="transfer-history.php" class="stock-tab active"><i class="bi bi-arrow-counterclockwise"></i> Transfer History</a>
            </div>

            <div class="transfer-mini-kpi">
                <div class="transfer-card">
                    <div class="label"><i class="bi bi-arrow-left-right"></i> Total</div>
                    <div class="value"><?php echo h($totalTransfers); ?></div>
                </div>
                <div class="transfer-card">
                    <div class="label"><i class="bi bi-check-circle text-success"></i> Completed</div>
                    <div class="value"><?php echo h($completedTransfers); ?></div>
                </div>
                <div class="transfer-card">
                    <div class="label"><i class="bi bi-x-circle text-danger"></i> Rejected</div>
                    <div class="value"><?php echo h($rejectedTransfers); ?></div>
                </div>
                <div class="transfer-card">
                    <div class="label"><i class="bi bi-slash-circle text-warning"></i> Cancelled</div>
                    <div class="value"><?php echo h($cancelledTransfers); ?></div>
                </div>
            </div>

            <div class="stock-panel">
                <div class="stock-panel-header">
                    <h3 class="stock-panel-title">Transfer History</h3>
                </div>

                <div class="stock-toolbar with-status">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="transferHistorySearch" placeholder="Search transfer, product, branch, requested by...">
                    </div>
                    <div class="select-wrap">
                        <i class="bi bi-funnel"></i>
                        <select class="toolbar-select has-icon" id="transferHistoryStatusFilter">
                            <option value="all">All Status</option>
                            <option value="completed">Completed</option>
                            <option value="rejected">Rejected</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table stock-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>TRANSFER ID</th>
                                <th>PRODUCT</th>
                                <th>FROM</th>
                                <th>TO</th>
                                <th>QTY</th>
                                <th>DATE</th>
                                <th>STATUS</th>
                                <th>NOTE</th>
                                <th>REQUESTED BY</th>
                            </tr>
                        </thead>
                        <tbody id="transferHistoryTableBody">
                        <?php if (empty($rows)): ?>
                            <tr class="no-data-row">
                                <td colspan="9" class="text-center py-4">No transfer history found.</td>
                            </tr>
                        <?php else: ?>
                        <?php foreach ($rows as $row):
                            $code        = $row['transfer_code'] ?: ('TR-' . $row['transfer_id']);
                            $productName = $row['product_name'] ?: 'Unknown Product';
                            $sku         = $row['sku_code'] ?: 'N/A';
                            $fromName    = $row['from_outlet_name'] ?: 'Unknown';
                            $toName      = $row['to_outlet_name'] ?: 'Unknown';
                            $qty         = !empty($row['approved_quantity']) ? $row['approved_quantity'] : $row['requested_quantity'];
                            $unit        = $row['unit'] ?? '';
                            $displayDate = $row['received_at'] ?: ($row['cancelled_at'] ?: ($row['approved_at'] ?: $row['requested_at']));
                            $badge       = getTransferBadgeClass($row['status']);
                            $reqBy       = $row['requested_by_name'] ?: 'Manager';
                        ?>
                            <tr data-status="<?php echo h(strtolower($row['status'])); ?>"
                                data-transfer-id="<?php echo (int)$row['transfer_id']; ?>">
                                <td>
                                    <div class="name-cell">
                                        <h6><?php echo h($code); ?></h6>
                                    </div>
                                </td>
                                <td>
                                    <div class="name-cell">
                                        <h6><?php echo h($productName); ?></h6>
                                        <p><?php echo h($sku); ?></p>
                                    </div>
                                </td>
                                <td>
                                    <i class="bi bi-buildings meta-icon"></i>
                                    <?php echo h($fromName); ?>
                                    <?php if ($row['from_outlet_code']): ?>
                                        <div class="name-cell"><p><?php echo h($row['from_outlet_code']); ?></p></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <i class="bi bi-buildings meta-icon"></i>
                                    <?php echo h($toName); ?>
                                    <?php if ($row['to_outlet_code']): ?>
                                        <div class="name-cell"><p><?php echo h($row['to_outlet_code']); ?></p></div>
                                    <?php endif; ?>
                                </td>
                                <td class="qty-info"><?php echo h(fmtQty($qty)); ?> <?php echo h($unit); ?></td>
                                <td><?php echo h(fmtDate($displayDate)); ?></td>
                                <td>
                                    <span class="stock-badge <?php echo h($badge); ?>">
                                        <?php echo h($row['status']); ?>
                                    </span>
                                </td>
                                <td style="font-size:12px; color:#94a3b8; max-width:160px;">
                                    <?php echo h($row['admin_note'] ?: '—'); ?>
                                </td>
                                <td><?php echo h($reqBy); ?></td>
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

<script src="../../../js/admin/sidebar.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput  = document.getElementById('transferHistorySearch');
    const statusFilter = document.getElementById('transferHistoryStatusFilter');
    const tableBody    = document.getElementById('transferHistoryTableBody');

    function filterRows() {
        const search = searchInput ? searchInput.value.toLowerCase().trim() : '';
        const status = statusFilter ? statusFilter.value.toLowerCase().trim() : 'all';
        const rows   = tableBody ? tableBody.querySelectorAll('tr') : [];

        rows.forEach(row => {
            if (row.classList.contains('no-data-row')) return;
            const rowText   = row.innerText.toLowerCase();
            const rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
            const matchS    = (status === 'all' || rowStatus === status);
            const matchT    = rowText.includes(search);
            row.style.display = (matchS && matchT) ? '' : 'none';
        });
    }

    if (searchInput)  searchInput.addEventListener('input', filterRows);
    if (statusFilter) statusFilter.addEventListener('change', filterRows);

    /* Highlight from URL param */
    const urlParams   = new URLSearchParams(window.location.search);
    const highlightId = urlParams.get('highlight_transfer_id');
    if (highlightId && tableBody) {
        const targetRow = tableBody.querySelector(`tr[data-transfer-id="${highlightId}"]`);
        if (targetRow) {
            // Make all rows visible first
            tableBody.querySelectorAll('tr').forEach(r => r.style.display = '');
            targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
            targetRow.classList.add('highlight-row');
            setTimeout(() => targetRow.classList.remove('highlight-row'), 5000);
        }
    }
});
</script>
</body>
</html>