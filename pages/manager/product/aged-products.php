<?php
$activePage = 'products';
$pageTitle = 'Product Management';
$pageParent = 'Product Management';
$pageChild = 'Aged Products';

$allowed_role = 'manager';
include(__DIR__ . '/../../../auth/session_check.php');
require_once(__DIR__ . '/../../../config.php');
require_once(__DIR__ . '/../../../includes/stock_summary_helper.php');

$error_message = "";
$success_message = "";

require_once(__DIR__ . '/../../../includes/manager/product_list_fetcher.php');

$filtered_batches = array_filter($all_active_batches, function($b) { return $b['computed_status'] === 'Aged Product'; });

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aged Products - Manager</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/manager/sidebar.css">
    <link rel="stylesheet" href="../../../css/manager/topbar.css">
    <link rel="stylesheet" href="../../../css/manager/dashboard.css">
    <link rel="stylesheet" href="../../../css/manager/product-management.css?v=1">
    <link rel="stylesheet" href="../../../css/manager/product-filter-pages.css?v=1">
</head>
<body>

<div class="dashboard-layout">

    <?php include("../../../includes/manager/sidebar.php"); ?>

    <div class="dashboard-main">

        <?php include("../../../includes/manager/topbar.php"); ?>

        <div class="dashboard-content product-page">

            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-4 product-kpi-row">
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon" style="background: rgba(79,125,243,.12); color: #4F7DF3;">
                                <i class="bi bi-box-seam"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>All Products</h5>
                            <h2><?php echo count($all_products); ?></h2>
                            <p>Total items</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon" style="background: rgba(34,197,94,.14); color: #4ade80;">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Top Selling</h5>
                            <h2><?php echo $top_selling; ?></h2>
                            <p>High sales products</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon" style="background: rgba(124,58,237,.18); color: #c084fc;">
                                <i class="bi bi-hourglass-split"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Aged Products</h5>
                            <h2><?php echo $aged_products; ?></h2>
                            <p>Old stock items</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon warning">
                                <i class="bi bi-exclamation-triangle"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Soon Expiry</h5>
                            <h2><?php echo $soon_expiry; ?></h2>
                            <p>Urgent action</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon" style="background: rgba(239,68,68,.14); color: #f87171;">
                                <i class="bi bi-x-circle"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Expired</h5>
                            <h2><?php echo $expired_products; ?></h2>
                            <p>Cannot sell</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="filter-tabs-wrap">

                <div class="filter-tabs">
                    <a href="product-management.php" class="filter-tab">All Products</a>
                    <a href="top-selling-products.php" class="filter-tab">Top Selling (<?php echo $top_selling; ?>)</a>
                    <a href="low-selling-products.php" class="filter-tab">Low Selling (<?php echo $low_selling; ?>)</a>
                    <a href="aged-products.php" class="filter-tab active">Aged Products (<?php echo $aged_products; ?>)</a>
                    <a href="soon-expiry-products.php" class="filter-tab">Soon Expiry (<?php echo $soon_expiry; ?>)</a>
                    <a href="expired-products.php" class="filter-tab">Expired Batches (<?php echo $expired_products; ?>)</a>
                </div>

                <div class="product-toolbar d-flex flex-column gap-3 mb-4 border-0 p-0 mt-4">
                    <div class="w-100">
                        <div class="product-search-box premium-form-control p-0 m-0" style="overflow: hidden; height: 52px; background: #0F172A; border: 1px solid #2C3A5F; display:flex; align-items:center;">
                            <i class="bi bi-search ms-3 me-2" style="color: #7C89A6;"></i>
                            <input type="text" id="productSearch" placeholder="Search by batch code, product name, SKU..." class="border-0 bg-transparent text-light px-2 h-100 w-100" style="outline: none; font-size: 14px;">
                        </div>
                    </div>
                </div>

                <div class="table-responsive product-table-wrap">
                    <table class="table product-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>BATCH CODE</th>
                                <th>PRODUCT</th>
                                <th>RECEIVED ON</th>
                                <th>EXPIRY DATE</th>
                                <th>TOTAL STOCK</th>
                                <th>AVAILABLE STOCK</th>
                                <th>REMAINING VALUE</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>
                        <tbody id="productTableBody">
                            <?php if (!empty($filtered_batches)) { ?>
                                <?php
                                foreach ($filtered_batches as $row) {
                                    $status_class = "average-badge";
                                    $display_status = $row['computed_status'];
                                    if ($display_status === 'Expired') $status_class = "expired-badge";
                                    elseif ($display_status === 'Expire Soon') $status_class = "soon-expiry-badge";
                                    elseif ($display_status === 'Aged Product') $status_class = "aged-badge";
                                    elseif ($display_status === 'Available') $status_class = "top-badge";
                                ?>
                                    <tr data-branch="<?php echo (int)$row['outlet_id']; ?>">
                                        <td>
                                            <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($row['batch_code']); ?></h6>
                                        </td>
                                        <td>
                                            <div class="product-name-cell">
                                                <div>
                                                    <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($row['product_name']); ?></h6>
                                                    <p class="mb-0" style="font-size:13px; color: #7C89A6; font-weight: 400; margin-top: 2px;">
                                                        <?php echo htmlspecialchars($row['sku_code']); ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-light">
                                            <?php echo formatInventoryDate($row['received_date'] ?? null); ?>
                                        </td>
                                        <td class="text-light">
                                            <?php echo formatInventoryDate($row['expiry_date'] ?? null); ?>
                                        </td>
                                        <td>
                                            <?php echo number_format((float)$row['quantity_received'], 2); ?> <span style="font-size: 12px; color: #7C89A6;"><?php echo htmlspecialchars($row['unit'] ?? ''); ?></span>
                                        </td>
                                        <td>
                                            <?php echo number_format((float)$row['quantity_available'], 2); ?> <span style="font-size: 12px; color: #7C89A6;"><?php echo htmlspecialchars($row['unit'] ?? ''); ?></span>
                                        </td>
                                        <td>
                                            ৳<?php echo number_format((float)$row['total_in_stock_price'], 2); ?>
                                        </td>
                                        <td>
                                            <span class="product-status-badge <?php echo $status_class; ?>">
                                                <?php echo $display_status; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-light">No batches found for this criteria.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../../js/manager/sidebar.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const productSearch = document.getElementById("productSearch");
    const tableBody = document.getElementById("productTableBody");

    function filterProducts() {
        if (!tableBody) return;
        const searchValue = productSearch ? productSearch.value.toLowerCase().trim() : "";
        const rows = tableBody.querySelectorAll("tr");

        rows.forEach(function (row) {
            if (row.querySelector("td[colspan]")) return;
            const rowText = row.innerText.toLowerCase();
            if (searchValue === "" || rowText.includes(searchValue)) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    }

    if (productSearch) {
        productSearch.addEventListener("input", filterProducts);
    }
});
</script>
</body>
</html>
