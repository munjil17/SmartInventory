<?php
$allowed_role = "manager";
require_once("../../config.php");
include("../../auth/session_check.php");
require_once("../../includes/manager/manager_branch_resolver.php");

$activePage  = 'branch-stock';
$pageTitle   = 'Branch Stock Management';
$pageParent  = 'Branch Stock Management';
$pageChild   = 'Overview';

/* ---------------------------------------------------------------
 * 1. Get Manager's Assigned Branch
 * --------------------------------------------------------------- */
$user_id = (int)$_SESSION['user_id'];
$manager_outlet_id  = null;
$manager_outlet_name = "Assigned Branch";
$manager_outlet_code = null;

$managerOutletRow = resolve_manager_outlet($conn, $user_id);
if ($managerOutletRow) {
    $manager_outlet_id = (int)$managerOutletRow['id'];
    $manager_outlet_name = $managerOutletRow['outlet_name'];
    $manager_outlet_code = $managerOutletRow['outlet_code'];
}

/* ---------------------------------------------------------------
 * 2. Overview KPIs and Table
 * --------------------------------------------------------------- */
$total_products      = 0;
$total_available_qty = 0;
$in_stock   = 0;
$low_stock  = 0;
$out_of_stock = 0;
$overviewRows = [];

$stock_sql = "SELECT
                op.product_id,
                p.product_name,
                p.sku_code,
                p.unit,
                op.reorder_threshold,
                o.id AS outlet_id,
                o.outlet_name,
                op.available_stock AS total_quantity,
                op.status AS op_status,
                COALESCE(s.supplier_name, 'N/A') AS supplier_name
              FROM outlet_products op
              JOIN products p ON p.id = op.product_id
              JOIN outlets o  ON o.id = op.outlet_id
              LEFT JOIN product_batches latest_batch
                ON latest_batch.batch_id = (
                    SELECT pb.batch_id
                    FROM product_batches pb
                    WHERE pb.product_id = op.product_id
                      AND pb.outlet_id = op.outlet_id
                    ORDER BY
                        CASE
                            WHEN pb.quantity_available > 0 AND pb.status = 'Available' THEN 0
                            WHEN pb.quantity_available > 0 THEN 1
                            WHEN pb.status = 'Available' THEN 2
                            ELSE 3
                        END,
                        pb.received_date DESC,
                        pb.batch_id DESC
                    LIMIT 1
                )
              LEFT JOIN suppliers s ON s.id = latest_batch.supplier_id
              WHERE p.status = 'Active'
              ORDER BY o.outlet_name ASC, p.product_name ASC";

$stock_res      = mysqli_query($conn, $stock_sql);
$unique_products = [];

while ($row = mysqli_fetch_assoc($stock_res)) {
    $qty       = (float)$row['total_quantity'];
    $status    = $row['op_status'];
    $total_available_qty += $qty;
    $unique_products[$row['product_id']] = true;

    if ($status === 'In Stock')      { $sc = 'status-instock';  $qc = ''; $in_stock++; }
    elseif ($status === 'Low Stock') { $sc = 'status-lowstock'; $qc = 'qty-danger'; $low_stock++; }
    else                             { $sc = 'status-outstock'; $qc = 'qty-danger'; $out_of_stock++; }

    $overviewRows[] = [
        'product'      => $row['product_name'],
        'sku'          => $row['sku_code'],
        'branch'       => $row['outlet_name'],
        'supplier'     => $row['supplier_name'] ?? 'N/A',
        'quantity'     => $qty,
        'unit'         => $row['unit'],
        'threshold'    => $row['reorder_threshold'],
        'status'       => $status,
        'status_class' => $sc,
        'qty_class'    => $qc,
    ];
}
$total_products = count($unique_products);

/* ---------------------------------------------------------------
 * 3. Branch Stock (my outlet)
 * --------------------------------------------------------------- */
$branchRows = [];
if ($manager_outlet_id) {
    $branch_sql  = "SELECT
                        op.product_id, p.product_name, p.sku_code, p.unit,
                        c.category_name, sc.subcategory_name,
                        o.outlet_name, op.available_stock AS total_quantity,
                        op.reorder_threshold, op.status AS op_status,
                        COALESCE(s.supplier_name, 'N/A') AS supplier_name
                    FROM outlet_products op
                    JOIN products p ON p.id = op.product_id
                    JOIN outlets o  ON o.id = op.outlet_id
                    LEFT JOIN product_batches latest_batch
                        ON latest_batch.batch_id = (
                            SELECT pb.batch_id
                            FROM product_batches pb
                            WHERE pb.product_id = op.product_id
                              AND pb.outlet_id = op.outlet_id
                            ORDER BY
                                CASE
                                    WHEN pb.quantity_available > 0 AND pb.status = 'Available' THEN 0
                                    WHEN pb.quantity_available > 0 THEN 1
                                    WHEN pb.status = 'Available' THEN 2
                                    ELSE 3
                                END,
                                pb.received_date DESC,
                                pb.batch_id DESC
                            LIMIT 1
                        )
                    LEFT JOIN suppliers s ON s.id = latest_batch.supplier_id
                    LEFT JOIN product_categories pc    ON pc.id = p.category_id
                    LEFT JOIN product_categories c     ON c.id = p.category_id
                    LEFT JOIN product_subcategories sc ON sc.id = p.subcategory_id
                    WHERE op.outlet_id = ? AND p.status = 'Active'
                    ORDER BY p.product_name ASC";
    $branch_stmt = mysqli_prepare($conn, $branch_sql);
    mysqli_stmt_bind_param($branch_stmt, "i", $manager_outlet_id);
    mysqli_stmt_execute($branch_stmt);
    $branch_res = mysqli_stmt_get_result($branch_stmt);

    while ($row = mysqli_fetch_assoc($branch_res)) {
        $qty    = (float)$row['total_quantity'];
        $status = $row['op_status'];
        if ($status === 'In Stock')      { $sc = 'status-instock';  $qc = ''; }
        elseif ($status === 'Low Stock') { $sc = 'status-lowstock'; $qc = 'qty-danger'; }
        else                             { $sc = 'status-outstock'; $qc = 'qty-danger'; }

        $branchRows[] = [
            'product'      => $row['product_name'],
            'sku'          => $row['sku_code'],
            'unit'         => $row['unit'],
            'category'     => $row['category_name'] ?: 'Uncategorized',
            'subcategory'  => $row['subcategory_name'] ?: '',
            'branch'       => $row['outlet_name'],
            'supplier'     => $row['supplier_name'] ?? 'N/A',
            'quantity'     => $qty,
            'threshold'    => $row['reorder_threshold'],
            'status'       => $status,
            'status_class' => $sc,
            'qty_class'    => $qc,
        ];
    }
}

/* ---------------------------------------------------------------
 * 4. Other outlets (for From Branch dropdown)
 * --------------------------------------------------------------- */
$other_outlets = [];
if ($manager_outlet_id) {
    $oo_sql  = "SELECT id, outlet_name FROM outlets WHERE id != ? AND status = 'Active' ORDER BY outlet_name ASC";
    $oo_stmt = mysqli_prepare($conn, $oo_sql);
    mysqli_stmt_bind_param($oo_stmt, "i", $manager_outlet_id);
    mysqli_stmt_execute($oo_stmt);
    $oo_res = mysqli_stmt_get_result($oo_stmt);
    while ($row = mysqli_fetch_assoc($oo_res)) $other_outlets[] = $row;
}

/* ---------------------------------------------------------------
 * 5. Active Transfers & History for this manager
 *    Active  = Pending, Admin Approved, Dispatch Confirmed
 *    History = Completed, Rejected, Cancelled
 * --------------------------------------------------------------- */
$transferRows = [];
$historyRows  = [];
if ($manager_outlet_id) {
    $tr_sql  = "SELECT t.*, p.product_name, p.sku_code, p.unit,
                       o_from.outlet_name AS from_branch, o_to.outlet_name AS to_branch
                FROM stock_transfers t
                JOIN products p       ON p.id    = t.product_id
                JOIN outlets  o_from  ON o_from.id = t.from_outlet_id
                JOIN outlets  o_to    ON o_to.id   = t.to_outlet_id
                WHERE t.from_outlet_id = ? OR t.to_outlet_id = ? OR t.requested_by = ?
                ORDER BY t.created_at DESC";
    $tr_stmt = mysqli_prepare($conn, $tr_sql);
    mysqli_stmt_bind_param($tr_stmt, "iii", $manager_outlet_id, $manager_outlet_id, $user_id);
    mysqli_stmt_execute($tr_stmt);
    $tr_res = mysqli_stmt_get_result($tr_stmt);
    while ($row = mysqli_fetch_assoc($tr_res)) {
        if (in_array($row['status'], ['Pending', 'Admin Approved', 'Dispatch Confirmed'])) {
            $transferRows[] = $row;
        } else {
            $historyRows[] = $row;
        }
    }
}

/* ---------------------------------------------------------------
 * Read URL param for initial panel / highlight
 * --------------------------------------------------------------- */
$initial_panel    = $_GET['panel'] ?? 'overviewPanel';
$allowed_panels   = ['overviewPanel', 'branchPanel', 'transferPanel', 'historyPanel'];
if (!in_array($initial_panel, $allowed_panels)) $initial_panel = 'overviewPanel';
$highlight_id = isset($_GET['highlight_transfer_id']) ? (int)$_GET['highlight_transfer_id'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branch Stock Management</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/manager/sidebar.css">
    <link rel="stylesheet" href="../../css/manager/topbar.css">
    <link rel="stylesheet" href="../../css/manager/dashboard.css">
    <link rel="stylesheet" href="../../css/manager/branch-stock-management.css?v=2">
    <style>
        tr.highlight-row { animation: highlightFade 5s ease forwards; }
        @keyframes highlightFade {
            0%   { background-color: rgba(79,125,243,0.30); }
            70%  { background-color: rgba(79,125,243,0.12); }
            100% { background-color: transparent; }
        }
        .usable-stock-info { font-size:11px; color:#64748b; margin-top:3px; }
        .usable-stock-val  { color:#4ade80; font-weight:700; }
    </style>
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../includes/manager/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/manager/topbar.php"); ?>

        <div class="dashboard-content branch-stock-page stock-management-page">

            <div class="stock-tabs">
                <button type="button" class="stock-tab" data-panel="overviewPanel">
                    <i class="bi bi-grid"></i> Overview
                </button>
                <button type="button" class="stock-tab" data-panel="branchPanel">
                    <i class="bi bi-file-earmark-text"></i> Branch Stock
                </button>
                <button type="button" class="stock-tab" data-panel="transferPanel">
                    <i class="bi bi-arrow-left-right"></i> Transfers
                </button>
                <button type="button" class="stock-tab" data-panel="historyPanel">
                    <i class="bi bi-arrow-counterclockwise"></i> Transfer History
                </button>
            </div>

            <!-- ====================================================
                 PANEL: OVERVIEW
                 ==================================================== -->
            <div class="stock-panel-content" id="overviewPanel">
                <div class="manager-kpi-grid">
                    <div class="manager-kpi-card">
                        <div class="kpi-icon stock-blue"><i class="bi bi-box-seam"></i></div>
                        <h5>Total Products</h5>
                        <h2><?php echo number_format($total_products); ?></h2>
                        <p>All branches</p>
                    </div>
                    <div class="manager-kpi-card">
                        <div class="kpi-icon stock-blue"><i class="bi bi-layers"></i></div>
                        <h5>Total Available Qty</h5>
                        <h2><?php echo number_format($total_available_qty); ?></h2>
                        <p>Units in stock</p>
                    </div>
                    <div class="manager-kpi-card">
                        <div class="kpi-icon stock-green"><i class="bi bi-graph-up-arrow"></i></div>
                        <h5>In Stock</h5>
                        <h2><?php echo number_format($in_stock); ?></h2>
                        <p>Available</p>
                    </div>
                    <div class="manager-kpi-card">
                        <div class="kpi-icon stock-warning"><i class="bi bi-exclamation-triangle"></i></div>
                        <h5>Low Stock</h5>
                        <h2><?php echo number_format($low_stock); ?></h2>
                        <p>Needs reorder</p>
                    </div>
                    <div class="manager-kpi-card">
                        <div class="kpi-icon stock-danger"><i class="bi bi-x-circle"></i></div>
                        <h5>Out of Stock</h5>
                        <h2><?php echo number_format($out_of_stock); ?></h2>
                        <p>Urgent action</p>
                    </div>
                </div>

                <div class="manager-panel stock-card filter-card">
                    <div class="panel-header"><h3>All Branches - Stock Overview</h3></div>
                    <div class="panel-toolbar two-col">
                        <div class="table-search">
                            <i class="bi bi-search"></i>
                            <input type="text" class="overview-search" id="managerStockSearch" placeholder="Search products, SKU...">
                        </div>
                        <div class="filter-wrap">
                            <select class="toolbar-select overview-status" id="managerStockStatusFilter">
                                <option value="all">All Status</option>
                                <option value="in stock">In Stock</option>
                                <option value="low stock">Low Stock</option>
                                <option value="out of stock">Out of Stock</option>
                            </select>
                        </div>
                    </div>
                    <div class="table-responsive stock-table-wrapper">
                        <table class="table manager-table align-middle mb-0">
                            <thead><tr>
                                <th>PRODUCT</th><th>BRANCH</th><th>SUPPLIER</th>
                                <th>QUANTITY</th><th>THRESHOLD</th><th>STATUS</th>
                            </tr></thead>
                            <tbody class="overview-tbody" id="managerStockTableBody">
                            <?php if (empty($overviewRows)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">No stock data found.</td></tr>
                            <?php else: ?>
                            <?php foreach ($overviewRows as $row): ?>
                                <tr data-status="<?php echo strtolower(htmlspecialchars($row['status'])); ?>">
                                    <td>
                                        <div class="product-cell">
                                            <strong><?php echo htmlspecialchars($row['product']); ?></strong>
                                            <small><?php echo htmlspecialchars($row['sku']); ?></small>
                                        </div>
                                    </td>
                                    <td><div class="inline-cell"><i class="bi bi-buildings"></i><span><?php echo htmlspecialchars($row['branch']); ?></span></div></td>
                                    <td><div class="inline-cell"><i class="bi bi-truck"></i><span><?php echo htmlspecialchars($row['supplier']); ?></span></div></td>
                                    <td class="<?php echo htmlspecialchars($row['qty_class'] ?? ''); ?>"><?php echo htmlspecialchars($row['quantity']); ?></td>
                                    <td><?php echo htmlspecialchars($row['threshold']); ?></td>
                                    <td><span class="status-badge <?php echo htmlspecialchars($row['status_class']); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ====================================================
                 PANEL: BRANCH STOCK
                 ==================================================== -->
            <div class="stock-panel-content" id="branchPanel">
                <?php if (!$manager_outlet_id): ?>
                    <div class="alert alert-warning m-4">No branch assigned to this manager.</div>
                <?php else: ?>
                    <div class="branch-strip">
                        <div class="inline-cell"><i class="bi bi-file-earmark-text"></i><span>Assigned Branch:</span></div>
                        <div class="branch-badge"><?php echo htmlspecialchars($manager_outlet_name); ?></div>
                    </div>
                    <div class="manager-panel stock-card filter-card">
                        <div class="panel-header"><h3><?php echo htmlspecialchars($manager_outlet_name); ?> - Detailed Stock</h3></div>
                        <div class="panel-toolbar two-col">
                            <div class="table-search"><i class="bi bi-search"></i><input type="text" class="branch-search" placeholder="Search products, category, SKU..."></div>
                            <div class="filter-wrap"><select class="toolbar-select branch-status"><option value="all">All Status</option><option value="in stock">In Stock</option><option value="low stock">Low Stock</option><option value="out of stock">Out of Stock</option></select></div>
                        </div>
                        <div class="table-responsive stock-table-wrapper">
                            <table class="table manager-table align-middle mb-0">
                                <thead><tr>
                                    <th>PRODUCT</th><th>CATEGORY &amp; SUB</th><th>BRANCH</th>
                                    <th>SUPPLIER</th><th>QUANTITY</th><th>THRESHOLD</th><th>STATUS</th>
                                </tr></thead>
                                <tbody class="branch-tbody">
                                <?php if (empty($branchRows)): ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">No stock data found for your branch.</td></tr>
                                <?php else: ?>
                                <?php foreach ($branchRows as $row): ?>
                                    <tr data-status="<?php echo strtolower(htmlspecialchars($row['status'])); ?>">
                                        <td><div class="product-cell"><strong><?php echo htmlspecialchars($row['product']); ?></strong><small><?php echo htmlspecialchars($row['sku']); ?></small></div></td>
                                        <td><div class="product-cell"><strong><?php echo htmlspecialchars($row['category']); ?></strong><?php if ($row['subcategory']): ?><small><?php echo htmlspecialchars($row['subcategory']); ?></small><?php endif; ?></div></td>
                                        <td><div class="inline-cell"><i class="bi bi-buildings"></i><span><?php echo htmlspecialchars($row['branch']); ?></span></div></td>
                                        <td><div class="inline-cell"><i class="bi bi-truck"></i><span><?php echo htmlspecialchars($row['supplier']); ?></span></div></td>
                                        <td class="<?php echo htmlspecialchars($row['qty_class'] ?? ''); ?>"><?php echo htmlspecialchars($row['quantity']) . ' ' . htmlspecialchars($row['unit']); ?></td>
                                        <td><?php echo htmlspecialchars($row['threshold']) . ' ' . htmlspecialchars($row['unit']); ?></td>
                                        <td><span class="status-badge <?php echo htmlspecialchars($row['status_class']); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ====================================================
                 PANEL: TRANSFERS (active)
                 ==================================================== -->
            <div class="stock-panel-content" id="transferPanel">

                <!-- Create Transfer Request Form -->
                <div class="manager-panel mb-4" style="overflow: visible;">
                    <div class="panel-header"><h3>Create Transfer Request</h3></div>
                    <form id="createTransferForm">
                        <input type="hidden" name="action" value="create_transfer">
                        <input type="hidden" name="to_outlet_id" value="<?php echo (int)$manager_outlet_id; ?>">

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6 col-lg">
                                <label class="premium-label">My Branch (Receiver)</label>
                                <input type="text" class="premium-input readonly-input" value="<?php echo htmlspecialchars($manager_outlet_name); ?>" readonly>
                            </div>
                            <div class="col-12 col-md-6 col-lg">
                                <label class="premium-label">From Branch (Source)</label>
                                <div class="custom-select-wrapper">
                                    <select class="premium-select" name="from_outlet_id" id="transferFromBranch" required>
                                        <option value="">Select Source...</option>
                                        <?php foreach ($other_outlets as $oo): ?>
                                            <option value="<?php echo (int)$oo['id']; ?>"><?php echo htmlspecialchars($oo['outlet_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-12 col-md-6 col-lg">
                                <label class="premium-label">Product</label>
                                <div class="custom-select-wrapper">
                                    <select class="premium-select" name="product_id" id="transferProductSelect" required disabled>
                                        <option value="">Select Product...</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-12 col-md-6 col-lg">
                                <label class="premium-label">Usable Available Stock</label>
                                <div class="premium-input-group">
                                    <input type="text" class="premium-input readonly-green" id="transferAvailableStock" readonly>
                                    <span class="premium-unit" id="transferAvailableUnit" style="display:none;"></span>
                                </div>
                                <div class="usable-stock-info" id="stockBreakdown"></div>
                            </div>
                            <div class="col-12 col-md-6 col-lg">
                                <label class="premium-label">Transfer Quantity</label>
                                <input type="number" class="premium-input" name="requested_quantity" id="transferRequestedQty"
                                       min="0.01" step="0.01" required disabled>
                                <div id="qtyValidation" style="display:none;"></div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label class="premium-label">Reason / Note</label>
                                <input type="text" class="premium-input" name="reason" placeholder="Optional notes...">
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-4 col-lg-3">
                                <button type="submit" class="premium-submit-btn" id="btnSubmitTransfer" disabled>Submit Request</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Active Transfers Table -->
                <div class="manager-panel stock-card">
                    <div class="panel-header"><h3>Active Transfers</h3></div>
                    <div class="table-responsive stock-table-wrapper">
                        <table class="table manager-table align-middle mb-0">
                            <thead><tr>
                                <th>CODE / DATE</th>
                                <th>PRODUCT</th>
                                <th>FROM</th>
                                <th>TO</th>
                                <th>QTY</th>
                                <th>STATUS</th>
                                <th>ACTION</th>
                            </tr></thead>
                            <tbody id="activeTransferTableBody">
                            <?php if (empty($transferRows)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">No active transfers.</td></tr>
                            <?php else: ?>
                            <?php foreach ($transferRows as $row):
                                $sb = 'bg-secondary';
                                if ($row['status'] === 'Pending')            $sb = 'bg-warning text-dark';
                                if ($row['status'] === 'Admin Approved')     $sb = 'bg-info text-dark';
                                if ($row['status'] === 'Dispatch Confirmed') $sb = 'bg-primary';
                                $display_qty = ($row['approved_quantity'] !== null) ? (float)$row['approved_quantity'] : (float)$row['requested_quantity'];
                            ?>
                                <tr data-transfer-id="<?php echo (int)$row['transfer_id']; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['transfer_code']); ?></strong>
                                        <br><small class="text-muted"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['product_name']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($row['sku_code']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['from_branch']); ?></td>
                                    <td><?php echo htmlspecialchars($row['to_branch']); ?></td>
                                    <td>
                                        <strong><?php echo $display_qty . ' ' . htmlspecialchars($row['unit'] ?? ''); ?></strong>
                                        <?php if ($row['approved_quantity'] !== null && (float)$row['approved_quantity'] != (float)$row['requested_quantity']): ?>
                                            <br><small class="text-warning" style="font-size:10px;">Adj. from <?php echo (float)$row['requested_quantity']; ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?php echo $sb; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                    <td>
                                        <?php if ((int)$row['from_outlet_id'] === $manager_outlet_id && $row['status'] === 'Admin Approved'): ?>
                                            <button class="btn btn-sm btn-primary btn-action-transfer"
                                                    data-id="<?php echo (int)$row['transfer_id']; ?>"
                                                    data-action="confirm_dispatch">
                                                <i class="bi bi-truck me-1"></i> Confirm Dispatch
                                            </button>
                                        <?php elseif ((int)$row['to_outlet_id'] === $manager_outlet_id && $row['status'] === 'Dispatch Confirmed'): ?>
                                            <button class="btn btn-sm btn-success btn-action-transfer"
                                                    data-id="<?php echo (int)$row['transfer_id']; ?>"
                                                    data-action="confirm_received">
                                                <i class="bi bi-check2-all me-1"></i> Confirm Received
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size:12px;"><i class="bi bi-hourglass-split"></i> Waiting...</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ====================================================
                 PANEL: HISTORY
                 ==================================================== -->
            <div class="stock-panel-content" id="historyPanel">
                <div class="manager-panel stock-card">
                    <div class="panel-header"><h3>Transfer History</h3></div>
                    <div class="table-responsive stock-table-wrapper">
                        <table class="table manager-table align-middle mb-0">
                            <thead><tr>
                                <th>CODE / DATE</th>
                                <th>PRODUCT</th>
                                <th>FROM</th>
                                <th>TO</th>
                                <th>QTY</th>
                                <th>STATUS</th>
                                <th>NOTE</th>
                            </tr></thead>
                            <tbody id="historyTransferTableBody">
                            <?php if (empty($historyRows)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">No transfer history.</td></tr>
                            <?php else: ?>
                            <?php foreach ($historyRows as $row):
                                $sb = 'bg-secondary';
                                if ($row['status'] === 'Completed')  $sb = 'bg-success';
                                if ($row['status'] === 'Rejected')   $sb = 'bg-danger';
                                if ($row['status'] === 'Cancelled')  $sb = 'bg-warning text-dark';
                                $qty = ($row['approved_quantity'] !== null) ? (float)$row['approved_quantity'] : (float)$row['requested_quantity'];
                            ?>
                                <tr data-transfer-id="<?php echo (int)$row['transfer_id']; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['transfer_code']); ?></strong>
                                        <br><small class="text-muted"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['product_name']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($row['sku_code']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['from_branch']); ?></td>
                                    <td><?php echo htmlspecialchars($row['to_branch']); ?></td>
                                    <td><strong><?php echo $qty . ' ' . htmlspecialchars($row['unit'] ?? ''); ?></strong></td>
                                    <td><span class="badge <?php echo $sb; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                    <td style="font-size:12px; color:#94a3b8;"><?php echo htmlspecialchars($row['admin_note'] ?? '—'); ?></td>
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
</div>

<script src="../../js/manager/sidebar.js"></script>
<script>
    window.INITIAL_PANEL = '<?php echo htmlspecialchars($initial_panel); ?>';
    window.HIGHLIGHT_TRANSFER_ID = <?php echo $highlight_id ?: 0; ?>;
</script>
<script src="../../js/manager/branch-stock-management.js?v=5"></script>
</body>
</html>
