<?php
$activePage = 'stock';
$pageTitle = 'Stock Management';
$pageParent = 'Stock Management';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

$current_tab = $_GET['tab'] ?? 'overview';
if ($current_tab === 'overview') {
    $pageChild = 'Overview';
} else {
    $pageChild = 'Branch Stock';
}

if ($current_tab === 'overview') {
    // Calculate Total Products
    $total_products = 0;
    $tp_res = mysqli_query($conn, "SELECT COUNT(id) as c FROM products WHERE status = 'Active'");
    if ($tp_res && $row = mysqli_fetch_assoc($tp_res)) {
        $total_products = (int)$row['c'];
    }

    // Fetch stock overview from outlet_products (pre-aggregated per product+outlet)
    $sql = "SELECT 
                op.product_id,
                p.product_name,
                p.sku_code,
                p.unit,
                o.outlet_name,
                op.available_stock AS total_qty,
                op.reorder_threshold AS threshold,
                op.status AS op_status,
                COALESCE(s.supplier_name, 'N/A') AS supplier_name
            FROM outlet_products op
            JOIN products p ON p.id = op.product_id
            JOIN outlets o ON o.id = op.outlet_id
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
            ORDER BY p.product_name ASC, o.outlet_name ASC";

    $result = mysqli_query($conn, $sql);

    $rows = [];
    $total_available_qty = 0;
    $in_stock = 0;
    $low_stock = 0;
    $out_of_stock = 0;

    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $qty    = (float)$r['total_qty'];
            $thresh = (float)$r['threshold'];
            $status = $r['op_status'];

            $badge = 'outstock-badge';
            $qty_class = 'qty-danger';
            if ($status === 'In Stock') {
                $badge = 'instock-badge'; $qty_class = '';
            } elseif ($status === 'Low Stock') {
                $badge = 'lowstock-badge'; $qty_class = 'qty-danger';
            }

            if ($status === 'In Stock')    $in_stock++;
            elseif ($status === 'Low Stock') $low_stock++;
            else                             $out_of_stock++;

            $total_available_qty += $qty;

            $rows[] = [
                "name"      => $r['product_name'],
                "sku"       => $r['sku_code'],
                "branch"    => $r['outlet_name'],
                "supplier"  => $r['supplier_name'] ?? 'N/A',
                "qty"       => $qty,
                "unit"      => $r['unit'],
                "threshold" => $thresh,
                "status"    => $status,
                "badge"     => $badge,
                "qty_class" => $qty_class
            ];
        }
    }
} else if ($current_tab === 'branch-stock') {
    // 1. Load active outlets
    $outlets = [];
    $out_sql = "SELECT id, outlet_name FROM outlets WHERE status = 'Active' ORDER BY id ASC";
    $out_res = mysqli_query($conn, $out_sql);
    if ($out_res) {
        while($o = mysqli_fetch_assoc($out_res)) {
            $outlets[] = $o;
        }
    }
    
    // 2. Determine selected outlet
    $selected_outlet_id = isset($_GET['outlet_id']) ? (int)$_GET['outlet_id'] : ($outlets[0]['id'] ?? 0);
    $selected_outlet_name = "Branch";
    foreach($outlets as $o) {
        if($o['id'] == $selected_outlet_id) {
            $selected_outlet_name = $o['outlet_name'];
            break;
        }
    }
    
    // 3. Fetch branch stock from outlet_products
    $rows = [];
    if ($selected_outlet_id > 0) {
        $branch_sql = "SELECT 
                    op.product_id,
                    p.product_name,
                    p.sku_code,
                    p.unit,
                    op.available_stock AS total_quantity,
                    op.reorder_threshold,
                    op.status AS op_status,
                    COALESCE(s.supplier_name, 'N/A') AS supplier_name
                FROM outlet_products op
                JOIN products p ON p.id = op.product_id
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
                WHERE op.outlet_id = ? AND p.status = 'Active'
                ORDER BY p.product_name ASC";

        $stmt = mysqli_prepare($conn, $branch_sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $selected_outlet_id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            while($r = mysqli_fetch_assoc($res)) {
                $qty    = (float)$r['total_quantity'];
                $thresh = (float)$r['reorder_threshold'];
                $status = $r['op_status'];

                $badge = 'outstock-badge'; $qty_class = 'qty-danger';
                if ($status === 'In Stock')    { $badge = 'instock-badge';  $qty_class = ''; }
                elseif ($status === 'Low Stock') { $badge = 'lowstock-badge'; $qty_class = 'qty-danger'; }

                $rows[] = [
                    "name"      => $r['product_name'],
                    "sku"       => $r['sku_code'],
                    "unit"      => $r['unit'],
                    "supplier"  => $r['supplier_name'] ?? 'N/A',
                    "qty"       => $qty,
                    "threshold" => $thresh,
                    "status"    => $status,
                    "badge"     => $badge,
                    "qty_class" => $qty_class
                ];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Management</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/stock-management.css?v=99">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content stock-page">

            <div class="stock-tabs">
                <a href="stock-management.php?tab=overview" class="stock-tab <?php echo $current_tab === 'overview' ? 'active' : ''; ?>"><i class="bi bi-grid"></i> Overview</a>
                <a href="stock-management.php?tab=branch-stock" class="stock-tab <?php echo $current_tab === 'branch-stock' ? 'active' : ''; ?>"><i class="bi bi-buildings"></i> Branch Stock</a>
                <a href="transfers.php" class="stock-tab"><i class="bi bi-arrow-left-right"></i> Transfers</a>
                <a href="transfer-history.php" class="stock-tab"><i class="bi bi-arrow-counterclockwise"></i> Transfer History</a>
            </div>

            <?php if ($current_tab === 'overview'): ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-4">
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-box-seam"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Total Products</h5>
                            <h2><?php echo number_format($total_products); ?></h2>
                            <p>All branches</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon" style="background:rgba(34,211,238,.12);">
                                <i class="bi bi-layers" style="color:#22d3ee;"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Total Available Qty</h5>
                            <h2><?php echo number_format($total_available_qty, 0); ?></h2>
                            <p>All branches combined</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon success-icon">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>In Stock</h5>
                            <h2><?php echo number_format($in_stock); ?></h2>
                            <p>Available</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon warning-icon">
                                <i class="bi bi-exclamation-triangle"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Low Stock</h5>
                            <h2><?php echo number_format($low_stock); ?></h2>
                            <p>Needs reorder</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon danger-icon">
                                <i class="bi bi-x-circle"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Out of Stock</h5>
                            <h2><?php echo number_format($out_of_stock); ?></h2>
                            <p>Urgent action</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="stock-panel">
                <div class="stock-panel-header">
                    <h3 class="stock-panel-title">All Branches Stock Overview</h3>
                </div>

                <div class="stock-toolbar with-status">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="overviewStockSearch" placeholder="Search products...">
                    </div>

                    <div class="select-wrap">
                        <select class="toolbar-select" id="overviewStatusFilter">
                            <option value="all">All Status</option>
                            <option value="in stock">In Stock</option>
                            <option value="low stock">Low Stock</option>
                            <option value="out of stock">Out of Stock</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table stock-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>PRODUCT</th>
                                <th>BRANCH</th>
                                <th>SUPPLIER</th>
                                <th>QUANTITY</th>
                                <th>THRESHOLD</th>
                                
                                <th>STATUS</th>
                            </tr>
                        </thead>

                        <tbody id="overviewStockTableBody">
                            <?php foreach ($rows as $row) { ?>
                                <tr
                                    data-status="<?php echo strtolower(htmlspecialchars($row['status'])); ?>"
                                >
                                    <td>
                                        <div class="name-cell">
                                            <h6><?php echo htmlspecialchars($row["name"]); ?></h6>
                                            <p><?php echo htmlspecialchars($row["sku"]); ?></p>
                                        </div>
                                    </td>

                                    <td>
                                        <i class="bi bi-buildings meta-icon"></i><?php echo htmlspecialchars($row["branch"]); ?>
                                    </td>

                                    <td>
                                        <i class="bi bi-truck meta-icon"></i><?php echo htmlspecialchars($row["supplier"]); ?>
                                    </td>

                                    <td class="<?php echo htmlspecialchars($row["qty_class"] ?? ""); ?>">
                                        <?php echo htmlspecialchars($row["qty"]); ?>
                                    </td>

                                    <td><?php echo htmlspecialchars($row["threshold"]); ?></td>
                                    <td>
                                        <span class="stock-badge <?php echo htmlspecialchars($row["badge"]); ?>">
                                            <?php echo htmlspecialchars($row["status"]); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <?php else: // Branch Stock Tab ?>
            
            <div class="stock-panel" style="padding:18px; position:relative; z-index:60;">
                <div class="select-wrap" style="max-width:380px;">
                    <i class="bi bi-buildings"></i>
                    <select class="toolbar-select has-icon" id="branchSelector" onchange="window.location.href='stock-management.php?tab=branch-stock&outlet_id='+this.value">
                        <?php foreach($outlets as $o): ?>
                            <option value="<?php echo $o['id']; ?>" <?php echo $o['id'] == $selected_outlet_id ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($o['outlet_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="stock-panel">
                <div class="stock-panel-header">
                    <h3 class="stock-panel-title"><?php echo htmlspecialchars($selected_outlet_name); ?> - Stock Details</h3>
                </div>

                <div class="stock-toolbar with-status">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="branchStockSearch" placeholder="Search products...">
                    </div>

                    <div class="select-wrap">
                        <select class="toolbar-select" id="branchStockStatusFilter">
                            <option value="all">All Status</option>
                            <option value="in stock">In Stock</option>
                            <option value="low stock">Low Stock</option>
                            <option value="out of stock">Out of Stock</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table stock-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>PRODUCT</th>
                                <th>SUPPLIER</th>
                                <th>QUANTITY</th>
                                <th>THRESHOLD</th>
                                
                                <th>STATUS</th>
                            </tr>
                        </thead>

                        <tbody id="branchStockTableBody">
                            <?php if (empty($rows)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No stock data found for this branch.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($rows as $row) { ?>
                                    <tr
                                        data-status="<?php echo strtolower(htmlspecialchars($row['status'])); ?>"
                                    >
                                        <td>
                                            <div class="name-cell">
                                                <h6><?php echo htmlspecialchars($row["name"]); ?></h6>
                                                <p><?php echo htmlspecialchars($row["sku"]); ?></p>
                                            </div>
                                        </td>

                                        <td>
                                            <i class="bi bi-truck meta-icon"></i><?php echo htmlspecialchars($row["supplier"]); ?>
                                        </td>

                                        <td class="<?php echo htmlspecialchars($row["qty_class"] ?? ""); ?>">
                                            <?php echo htmlspecialchars($row["qty"]); ?>
                                        </td>

                                        <td><?php echo htmlspecialchars($row["threshold"]); ?></td>
                                        <td>
                                            <span class="stock-badge <?php echo htmlspecialchars($row["badge"]); ?>">
                                                <?php echo htmlspecialchars($row["status"]); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php } ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <?php endif; ?>

        </div>
    </div>
</div>

<script src="../../../js/admin/stock-management.js"></script>
<script src="../../../js/admin/sidebar.js"></script>
</body>
</html>
