<?php
$activePage = 'reorder';
$pageTitle = 'Reorder Eligible Items';
$pageParent = 'Reorder Management';
$pageChild = 'Eligible Items';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

function h($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_qty($value)
{
    $number = (float)($value ?? 0);

    if (floor($number) == $number) {
        return (string)(int)$number;
    }

    return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
}

/*
    Reorder Eligible Rule:
    Outlet-wise product will show when:
    available_stock <= reorder_threshold

    Source table:
    outlet_products
*/

$eligibleRows = [];
$branchOptions = [];
$productIds = [];

$totalEligible = 0;
$criticalItems = 0;

$sql = "
    SELECT
        op.id AS outlet_product_id,
        op.product_id,
        op.outlet_id,
        op.total_stock,
        op.available_stock,
        op.reorder_threshold,
        op.status AS stock_status,
        op.updated_at,

        p.product_name,
        p.sku_code,
        p.brand,
        p.variant_size,
        p.unit,

        o.outlet_name,
        o.outlet_code

    FROM outlet_products op
    INNER JOIN products p ON p.id = op.product_id
    INNER JOIN outlets o ON o.id = op.outlet_id

    WHERE p.status = 'Active'
      AND o.status = 'Active'
      AND op.reorder_threshold > 0
      AND op.available_stock <= op.reorder_threshold

    ORDER BY
        op.available_stock ASC,
        op.reorder_threshold DESC,
        o.outlet_name ASC,
        p.product_name ASC
";

$result = mysqli_query($conn, $sql);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $availableStock = (float)$row['available_stock'];
        $threshold = (float)$row['reorder_threshold'];

        $eligibleRows[] = $row;
        $totalEligible++;

        if ($availableStock <= ($threshold * 0.5)) {
            $criticalItems++;
        }

        if (!in_array($row['outlet_name'], $branchOptions, true)) {
            $branchOptions[] = $row['outlet_name'];
        }

        if (!in_array($row['product_id'], $productIds, true)) {
            $productIds[] = $row['product_id'];
        }
    }
}

sort($branchOptions);

$affectedBranches = count($branchOptions);
$affectedProducts = count($productIds);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reorder Eligible Items</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/reorder-management.css?v=4">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content reorder-page">

            <div class="reorder-head">
                <h1>Reorder Eligible Items</h1>
                <p>Reorder Management <span>&gt;</span> Eligible Items</p>
            </div>

            <div class="alert-strip">
                <i class="bi bi-exclamation-triangle"></i>
                <div>
                    <h6><?php echo h($totalEligible); ?> outlet-wise products are reorder eligible</h6>
                    <p>Products are listed when outlet stock is less than or equal to reorder threshold.</p>
                </div>
            </div>

            <div class="kpi-grid">
                <div class="reorder-kpi-card">
                    <div class="kpi-icon lowstock-icon"><i class="bi bi-exclamation-triangle"></i></div>
                    <h5>Eligible Items</h5>
                    <h2><?php echo h($totalEligible); ?></h2>
                    <p>Stock ≤ threshold</p>
                </div>

                <div class="reorder-kpi-card">
                    <div class="kpi-icon pending-icon"><i class="bi bi-fire"></i></div>
                    <h5>Critical Items</h5>
                    <h2><?php echo h($criticalItems); ?></h2>
                    <p>Stock ≤ 50% threshold</p>
                </div>

                <div class="reorder-kpi-card">
                    <div class="kpi-icon total-icon"><i class="bi bi-box-seam"></i></div>
                    <h5>Affected Products</h5>
                    <h2><?php echo h($affectedProducts); ?></h2>
                    <p>Unique products</p>
                </div>

                <div class="reorder-kpi-card">
                    <div class="kpi-icon approved-icon"><i class="bi bi-shop"></i></div>
                    <h5>Affected Branches</h5>
                    <h2><?php echo h($affectedBranches); ?></h2>
                    <p>Branches with low stock</p>
                </div>
            </div>

            <div class="module-main-nav mt-4">
                <div class="main-nav-tabs">
                    <a href="reorder-management.php" class="main-nav-btn">
                        <i class="bi bi-list-check"></i>
                        Reorder Requests
                    </a>
                    <a href="reorder-eligible-items.php" class="main-nav-btn active">
                        <i class="bi bi-exclamation-triangle"></i>
                        Reorder Eligible Items
                    </a>
                </div>
            </div>

            <div class="reorder-panel">
                <div class="reorder-toolbar">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="eligibleSearch" placeholder="Search by product name, SKU, branch, or brand...">
                    </div>

                    <div class="filter-wrap">
                        <i class="bi bi-funnel"></i>
                        <select id="eligibleBranchFilter" class="toolbar-select has-icon">
                            <option value="all">All Branches</option>
                            <?php foreach ($branchOptions as $branchName) { ?>
                                <option value="<?php echo h($branchName); ?>"><?php echo h($branchName); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table reorder-table eligible-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>PRODUCT</th>
                                <th>BRANCH</th>
                                <th>AVAILABLE STOCK</th>
                                <th>THRESHOLD</th>
                                <th>STATUS</th>
                                <th>LAST UPDATED</th>
                            </tr>
                        </thead>

                        <tbody id="eligibleTableBody">
                            <?php if (empty($eligibleRows)) { ?>
                                <tr class="empty-row">
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <i class="bi bi-check-circle"></i>
                                            <strong>No reorder eligible item found</strong>
                                            <span>Items will appear here when outlet stock is less than or equal to threshold.</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>

                            <?php foreach ($eligibleRows as $row) {
                                $availableStock = (float)$row['available_stock'];
                                $threshold = (float)$row['reorder_threshold'];

                                $criticalClass = $availableStock <= ($threshold * 0.5) ? 'critical-eligible' : 'warning-eligible';
                                $eligibilityText = $criticalClass === 'critical-eligible' ? 'Critical' : 'Eligible';
                            ?>
                                <tr data-branch="<?php echo h($row['outlet_name']); ?>">
                                    <td>
                                        <div class="product-cell">
                                            <strong><?php echo h($row['product_name']); ?></strong>
                                            <small><?php echo h($row['sku_code']); ?></small>

                                            <?php if (!empty($row['brand'])) { ?>
                                                <small>Brand: <?php echo h($row['brand']); ?></small>
                                            <?php } ?>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="branch-cell">
                                            <i class="bi bi-buildings"></i>
                                            <span><?php echo h($row['outlet_name']); ?></span>
                                        </div>
                                    </td>

                                    <td class="stock-danger">
                                        <?php echo h(format_qty($row['available_stock'])); ?>
                                        <?php echo h($row['unit']); ?>
                                    </td>

                                    <td>
                                        <?php echo h(format_qty($row['reorder_threshold'])); ?>
                                        <?php echo h($row['unit']); ?>
                                    </td>

                                    <td>
                                        <span class="eligibility-badge <?php echo h($criticalClass); ?>">
                                            <?php echo h($eligibilityText); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php echo h(date('Y-m-d', strtotime($row['updated_at']))); ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="no-filter-result" id="eligibleNoResult">
                    <i class="bi bi-search"></i>
                    <strong>No matching eligible item found</strong>
                    <span>Try changing the search text or branch filter.</span>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/reorder-eligible-items.js?v=3"></script>
</body>
</html>
