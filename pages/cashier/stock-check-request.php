<?php
$allowed_roles = ['cashier'];

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../auth/session_check.php';

/** @var mysqli|null $conn */
if (!isset($conn) || !($conn instanceof mysqli)) {
    die('Database connection is not available.');
}

$db = $conn;

$activePage = 'stock-check';
$pageTitle = 'Stock Check';
$pageParent = 'Stock Check';
$pageChild = 'Overview';

function h($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function stock_number($value)
{
    $number = (float)($value ?? 0);

    if (floor($number) == $number) {
        return number_format($number, 0);
    }

    return rtrim(rtrim(number_format($number, 2), '0'), '.');
}

function taka($value)
{
    $number = (float)($value ?? 0);

    if (floor($number) == $number) {
        return '৳' . number_format($number, 0);
    }

    return '৳' . number_format($number, 2);
}

function get_stock_status($availableStock, $threshold)
{
    $availableStock = (float)$availableStock;
    $threshold = (float)$threshold;

    if ($availableStock <= 0) {
        return [
            'label' => 'Out of Stock',
            'class' => 'status-outstock',
            'key' => 'out of stock',
            'qty_class' => 'qty-danger'
        ];
    }

    if ($threshold > 0 && $availableStock <= $threshold) {
        return [
            'label' => 'Low Stock',
            'class' => 'status-lowstock',
            'key' => 'low stock',
            'qty_class' => 'qty-warning'
        ];
    }

    return [
        'label' => 'In Stock',
        'class' => 'status-instock',
        'key' => 'in stock',
        'qty_class' => ''
    ];
}

function get_assigned_outlet(mysqli $conn, $userId)
{
    $sql = "SELECT e.employee_id, e.full_name, e.emp_code, e.assigned_branch,
                   o.id AS outlet_id, o.outlet_name, o.outlet_code, o.city
            FROM employees e
            LEFT JOIN outlets o
                ON o.outlet_code = e.assigned_branch
                OR o.outlet_name = e.assigned_branch
                OR o.emp_code = e.emp_code
            WHERE e.user_id = ? AND e.status = 'active'
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    if ($row && !empty($row['outlet_id'])) {
        return $row;
    }

    return $row ?: null;
}

function get_first_active_outlet(mysqli $conn)
{
    $sql = "SELECT id AS outlet_id, outlet_name, outlet_code, city
            FROM outlets
            WHERE status = 'Active'
            ORDER BY outlet_name ASC
            LIMIT 1";

    $result = mysqli_query($conn, $sql);

    return $result ? mysqli_fetch_assoc($result) : null;
}

function fetch_stock_rows(mysqli $conn, $outletId = null)
{
    $priceSubQuery = "COALESCE(
        (
            SELECT pb.selling_price
            FROM product_batches pb
            WHERE pb.product_id = p.id
              AND pb.outlet_id = op.outlet_id
              AND pb.quantity_available > 0
              AND pb.status = 'Available'
              AND (
                    pb.expiry_date IS NULL 
                    OR pb.expiry_date = '0000-00-00' 
                    OR pb.expiry_date >= CURDATE()
                  )
            ORDER BY
              CASE 
                WHEN pb.expiry_date IS NULL OR pb.expiry_date = '0000-00-00' 
                THEN 1 ELSE 0 
              END,
              pb.expiry_date ASC,
              pb.received_date ASC,
              pb.batch_id ASC
            LIMIT 1
        ),
        (
            SELECT pb2.selling_price
            FROM product_batches pb2
            WHERE pb2.product_id = p.id
              AND pb2.outlet_id = op.outlet_id
            ORDER BY pb2.received_date DESC, pb2.batch_id DESC
            LIMIT 1
        ),
        0
    )";

    $supplierSubQuery = "COALESCE(
        (
            SELECT s.supplier_name
            FROM product_batches pb
            LEFT JOIN suppliers s ON s.id = pb.supplier_id
            WHERE pb.product_id = p.id
              AND pb.outlet_id = op.outlet_id
              AND pb.quantity_available > 0
              AND pb.status = 'Available'
              AND (
                    pb.expiry_date IS NULL 
                    OR pb.expiry_date = '0000-00-00' 
                    OR pb.expiry_date >= CURDATE()
                  )
            ORDER BY
              CASE 
                WHEN pb.expiry_date IS NULL OR pb.expiry_date = '0000-00-00' 
                THEN 1 ELSE 0 
              END,
              pb.expiry_date ASC,
              pb.received_date ASC,
              pb.batch_id ASC
            LIMIT 1
        ),
        (
            SELECT s2.supplier_name
            FROM product_batches pb2
            LEFT JOIN suppliers s2 ON s2.id = pb2.supplier_id
            WHERE pb2.product_id = p.id
              AND pb2.outlet_id = op.outlet_id
            ORDER BY pb2.received_date DESC, pb2.batch_id DESC
            LIMIT 1
        ),
        'N/A'
    )";

    $sql = "SELECT op.id AS outlet_product_id,
                   op.product_id,
                   op.outlet_id,
                   op.available_stock,
                   op.reorder_threshold,
                   op.total_stock_price,
                   p.product_name,
                   p.sku_code,
                   p.unit,
                   p.category_id,
                   p.subcategory_id,
                   o.outlet_name,
                   o.outlet_code,
                   o.city,
                   pc.category_name,
                   ps.subcategory_name,
                   $priceSubQuery AS selling_price,
                   $supplierSubQuery AS supplier_name
            FROM outlet_products op
            INNER JOIN products p ON p.id = op.product_id
            INNER JOIN outlets o ON o.id = op.outlet_id
            LEFT JOIN product_categories pc ON pc.id = p.category_id
            LEFT JOIN product_subcategories ps ON ps.id = p.subcategory_id
            WHERE p.status = 'Active'
              AND o.status = 'Active'";

    if ($outletId !== null) {
        $sql .= " AND op.outlet_id = ?";
    }

    $sql .= " ORDER BY o.outlet_name ASC, p.product_name ASC, p.sku_code ASC";

    if ($outletId !== null) {
        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            return [];
        }

        mysqli_stmt_bind_param($stmt, 'i', $outletId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $result = mysqli_query($conn, $sql);
        $stmt = null;
    }

    $rows = [];

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $status = get_stock_status($row['available_stock'], $row['reorder_threshold']);

            $row['status_label'] = $status['label'];
            $row['status_class'] = $status['class'];
            $row['status_key'] = $status['key'];
            $row['qty_class'] = $status['qty_class'];
            $row['search_blob'] = strtolower(implode(' ', [
                $row['product_name'],
                $row['sku_code'],
                $row['outlet_name'],
                $row['outlet_code'],
                $row['city'],
                $row['supplier_name'],
                $row['category_name'],
                $row['subcategory_name'],
                $row['status_label'],
            ]));

            $rows[] = $row;
        }
    }

    if ($stmt) {
        mysqli_stmt_close($stmt);
    }

    return $rows;
}

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$assignedOutlet = get_assigned_outlet($db, $currentUserId);
$branchWarning = '';

if (!$assignedOutlet || empty($assignedOutlet['outlet_id'])) {
    $branchWarning = 'No assigned branch was found for this staff account. Showing the first active branch as fallback.';
    $assignedOutlet = get_first_active_outlet($db);
}

$assignedOutletId = isset($assignedOutlet['outlet_id']) ? (int)$assignedOutlet['outlet_id'] : 0;
$assignedBranchName = $assignedOutlet['outlet_name'] ?? 'Assigned Branch';
$assignedBranchCity = $assignedOutlet['city'] ?? '';
$assignedBranchCode = $assignedOutlet['outlet_code'] ?? '';

$overviewRows = fetch_stock_rows($db);
$branchRows = $assignedOutletId > 0 ? fetch_stock_rows($db, $assignedOutletId) : [];

$totalProducts = count($branchRows);
$totalStockValue = 0;
$inStockCount = 0;
$lowStockCount = 0;
$outStockCount = 0;

foreach ($branchRows as $row) {
    $rowValue = (float)($row['total_stock_price'] ?? 0);

    if ($rowValue <= 0) {
        $rowValue = (float)$row['available_stock'] * (float)$row['selling_price'];
    }

    $totalStockValue += $rowValue;

    if ($row['status_key'] === 'in stock') {
        $inStockCount++;
    } elseif ($row['status_key'] === 'low stock') {
        $lowStockCount++;
    } else {
        $outStockCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Check</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/cashier/sidebar.css">
    <link rel="stylesheet" href="../../css/cashier/topbar.css">
    <link rel="stylesheet" href="../../css/cashier/dashboard.css">
    <link rel="stylesheet" href="../../css/cashier/stock-check-request.css?v=3">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../includes/cashier/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/cashier/topbar.php"); ?>

        <div class="dashboard-content stock-check-page">

            <div class="stock-page-header">
                <div>
                    <h2>Stock Check &amp; Request</h2>
                    <p>Track live branch inventory, supplier source, threshold, and sellable price.</p>
                </div>

                <div class="staff-branch-pill">
                    <i class="bi bi-shop-window"></i>
                    <div>
                        <span>Assigned Branch</span>
                        <strong><?php echo h($assignedBranchName); ?></strong>
                    </div>
                </div>
            </div>

            <?php if ($branchWarning !== '') { ?>
                <div class="stock-alert">
                    <i class="bi bi-exclamation-triangle"></i>
                    <span><?php echo h($branchWarning); ?></span>
                </div>
            <?php } ?>

            <div class="stock-tabs">
                <button type="button" class="stock-tab active" data-panel="overviewPanel">
                    <i class="bi bi-grid"></i>
                    Overview
                </button>

                <button type="button" class="stock-tab" data-panel="branchPanel">
                    <i class="bi bi-file-earmark-text"></i>
                    Branch Stock
                </button>
            </div>

            <section id="overviewPanel" class="stock-panel active">
                <div class="stock-table-card">
                    <div class="stock-card-header">
                        <div>
                            <h3>All Branches Stock Overview</h3>
                            <p>Complete stock visibility across all active branches.</p>
                        </div>
                    </div>

                    <div class="stock-toolbar">
                        <div class="stock-search">
                            <i class="bi bi-search"></i>
                            <input
                                type="text"
                                class="js-stock-search"
                                data-table="overviewTable"
                                placeholder="Search products, SKU, branch, supplier..."
                            >
                        </div>

                        <select class="stock-filter js-status-filter" data-table="overviewTable">
                            <option value="all">All Status</option>
                            <option value="in stock">In Stock</option>
                            <option value="low stock">Low Stock</option>
                            <option value="out of stock">Out of Stock</option>
                        </select>
                    </div>

                    <div class="stock-table-wrap">
                        <table class="stock-table" id="overviewTable">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Branch</th>
                                    <th>Supplier</th>
                                    <th>Quantity</th>
                                    <th>Threshold</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (empty($overviewRows)) { ?>
                                    <tr class="empty-row">
                                        <td colspan="7">
                                            <div class="table-empty-state">
                                                <i class="bi bi-box-seam"></i>
                                                <strong>No stock data found</strong>
                                                <span>Products will appear here after stock is added to branches.</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php } else { ?>
                                    <?php foreach ($overviewRows as $row) { ?>
                                        <tr
                                            class="stock-data-row"
                                            data-search="<?php echo h($row['search_blob']); ?>"
                                            data-status="<?php echo h($row['status_key']); ?>"
                                        >
                                            <td>
                                                <div class="product-cell">
                                                    <strong><?php echo h($row['product_name']); ?></strong>
                                                    <span><?php echo h($row['sku_code']); ?></span>
                                                </div>
                                            </td>

                                            <td>
                                                <div class="branch-cell">
                                                    <i class="bi bi-building"></i>
                                                    <span><?php echo h($row['outlet_name']); ?></span>
                                                </div>
                                            </td>

                                            <td>
                                                <div class="supplier-cell">
                                                    <i class="bi bi-truck"></i>
                                                    <span><?php echo h($row['supplier_name']); ?></span>
                                                </div>
                                            </td>

                                            <td class="<?php echo h($row['qty_class']); ?>">
                                                <?php echo stock_number($row['available_stock']); ?>
                                                <?php echo h($row['unit']); ?>
                                            </td>

                                            <td>
                                                <?php echo stock_number($row['reorder_threshold']); ?>
                                                <?php echo h($row['unit']); ?>
                                            </td>

                                            <td><?php echo taka($row['selling_price']); ?></td>

                                            <td>
                                                <span class="stock-status <?php echo h($row['status_class']); ?>">
                                                    <?php echo h($row['status_label']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } ?>

                                <tr class="empty-row js-no-results d-none">
                                    <td colspan="7">
                                        <div class="table-empty-state">
                                            <i class="bi bi-search"></i>
                                            <strong>No matching stock found</strong>
                                            <span>Try another product, SKU, branch, supplier, or status filter.</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section id="branchPanel" class="stock-panel">
                <div class="stock-kpi-grid">
                    <div class="stock-kpi-card">
                        <div class="kpi-icon">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <span>Total Products</span>
                        <strong><?php echo number_format($totalProducts); ?></strong>
                        <small><?php echo h($assignedBranchName); ?></small>
                    </div>

                    <div class="stock-kpi-card">
                        <div class="kpi-icon">
                            <i class="bi bi-currency-dollar"></i>
                        </div>
                        <span>Total Stock Value</span>
                        <strong><?php echo taka($totalStockValue); ?></strong>
                        <small>Current inventory</small>
                    </div>

                    <div class="stock-kpi-card">
                        <div class="kpi-icon">
                            <i class="bi bi-graph-up-arrow"></i>
                        </div>
                        <span>In Stock</span>
                        <strong><?php echo number_format($inStockCount); ?></strong>
                        <small>Available</small>
                    </div>

                    <div class="stock-kpi-card">
                        <div class="kpi-icon warning">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                        <span>Low Stock</span>
                        <strong><?php echo number_format($lowStockCount); ?></strong>
                        <small>Needs reorder</small>
                    </div>

                    <div class="stock-kpi-card">
                        <div class="kpi-icon danger">
                            <i class="bi bi-x-circle"></i>
                        </div>
                        <span>Out of Stock</span>
                        <strong><?php echo number_format($outStockCount); ?></strong>
                        <small>Urgent action</small>
                    </div>
                </div>

                <div class="branch-summary-card">
                    <div class="branch-summary-label">
                        <i class="bi bi-file-earmark-text"></i>
                        <span>Branch:</span>
                    </div>

                    <div class="branch-summary-pill">
                        <strong><?php echo h($assignedBranchName); ?></strong>
                        <?php if ($assignedBranchCity !== '') { ?>
                            <small><?php echo h($assignedBranchCity); ?></small>
                        <?php } ?>
                    </div>
                </div>

                <div class="stock-table-card">
                    <div class="stock-card-header">
                        <div>
                            <h3><?php echo h($assignedBranchName); ?> - Stock Details</h3>
                            <p>Only products assigned to this branch are listed here.</p>
                        </div>
                    </div>

                    <div class="stock-toolbar">
                        <div class="stock-search">
                            <i class="bi bi-search"></i>
                            <input
                                type="text"
                                class="js-stock-search"
                                data-table="branchTable"
                                placeholder="Search products, SKU, supplier..."
                            >
                        </div>

                        <select class="stock-filter js-status-filter" data-table="branchTable">
                            <option value="all">All Status</option>
                            <option value="in stock">In Stock</option>
                            <option value="low stock">Low Stock</option>
                            <option value="out of stock">Out of Stock</option>
                        </select>
                    </div>

                    <div class="stock-table-wrap">
                        <table class="stock-table" id="branchTable">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Supplier</th>
                                    <th>Quantity</th>
                                    <th>Threshold</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (empty($branchRows)) { ?>
                                    <tr class="empty-row">
                                        <td colspan="6">
                                            <div class="table-empty-state">
                                                <i class="bi bi-box-seam"></i>
                                                <strong>No branch stock found</strong>
                                                <span>This branch has no active product stock yet.</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php } else { ?>
                                    <?php foreach ($branchRows as $row) { ?>
                                        <tr
                                            class="stock-data-row"
                                            data-search="<?php echo h($row['search_blob']); ?>"
                                            data-status="<?php echo h($row['status_key']); ?>"
                                        >
                                            <td>
                                                <div class="product-cell">
                                                    <strong><?php echo h($row['product_name']); ?></strong>
                                                    <span><?php echo h($row['sku_code']); ?></span>
                                                </div>
                                            </td>

                                            <td>
                                                <div class="supplier-cell">
                                                    <i class="bi bi-truck"></i>
                                                    <span><?php echo h($row['supplier_name']); ?></span>
                                                </div>
                                            </td>

                                            <td class="<?php echo h($row['qty_class']); ?>">
                                                <?php echo stock_number($row['available_stock']); ?>
                                                <?php echo h($row['unit']); ?>
                                            </td>

                                            <td>
                                                <?php echo stock_number($row['reorder_threshold']); ?>
                                                <?php echo h($row['unit']); ?>
                                            </td>

                                            <td><?php echo taka($row['selling_price']); ?></td>

                                            <td>
                                                <span class="stock-status <?php echo h($row['status_class']); ?>">
                                                    <?php echo h($row['status_label']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } ?>

                                <tr class="empty-row js-no-results d-none">
                                    <td colspan="6">
                                        <div class="table-empty-state">
                                            <i class="bi bi-search"></i>
                                            <strong>No matching branch stock found</strong>
                                            <span>Try another product, SKU, supplier, or status filter.</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

        </div>
    </div>
</div>

<script src="../../js/cashier/sidebar.js"></script>
<script src="../../js/cashier/stock-check-request.js?v=3"></script>
</body>
</html>