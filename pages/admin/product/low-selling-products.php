<?php
$activePage = 'products';
$pageTitle = 'Product Management';
$pageParent = 'Product Management';
$pageChild = 'Low Selling Products';

$allowed_role = 'admin';
include(__DIR__ . '/../../../auth/session_check.php');
require_once(__DIR__ . '/../../../config.php');

require_once(__DIR__ . '/../../../includes/admin/product_list_fetcher.php');


        $filtered_products = array_filter($all_products, function($p) { return $p['sales_count'] == 0 && $p['total_available_stock'] > 0; });
        usort($filtered_products, function($a, $b) { return $a['sales_count'] <=> $b['sales_count']; });
        $all_products = $filtered_products;
    
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Low Selling Products</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/product-management.css?v=1781233644">
    <link rel="stylesheet" href="../../../css/admin/product-filter-pages.css?v=2">
</head>
<body>

<div class="dashboard-layout">

    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">

        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content product-page">

            <?php if (!empty($success_message)) { ?>
                <div class="alert alert-success mb-4"><?php echo htmlspecialchars($success_message); ?></div>
                <script>
                    if (window.history.replaceState) {
                        const cleanUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
                        window.history.replaceState({}, document.title, cleanUrl);
                    }
                </script>
            <?php } ?>

            <?php if (!empty($error_message)) { ?>
                <div class="alert alert-danger mb-4"><?php echo htmlspecialchars($error_message); ?></div>
                <script>
                    if (window.history.replaceState) {
                        const cleanUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
                        window.history.replaceState({}, document.title, cleanUrl);
                    }
                </script>
            <?php } ?>

            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-4 product-kpi-row">
    <div class="col">
        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-icon" style="background: rgba(79,125,243,.12); color: #73a0ff;">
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
                <div class="kpi-icon warning-icon">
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
                <div class="kpi-icon danger-icon">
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
    <a href="product-management.php" class="filter-tab">All Products (<?php echo count($all_products); ?>)</a>
    <a href="top-selling-products.php" class="filter-tab">Top Selling (<?php echo $top_selling; ?>)</a>
    <a href="low-selling-products.php" class="filter-tab active">Low Selling (<?php echo $low_selling; ?>)</a>
    <a href="aged-products.php" class="filter-tab">Aged Products (<?php echo $aged_products; ?>)</a>
    <a href="soon-expiry-products.php" class="filter-tab">Soon Expiry (<?php echo $soon_expiry; ?>)</a>
    <a href="expired-products.php" class="filter-tab">Expired Batches (<?php echo $expired_products; ?>)</a>
</div>

                                <div class="product-toolbar d-flex flex-column gap-3 mb-4 border-0 p-0 mt-4">
                    <div class="w-100">
                        <div class="product-search-box premium-form-control p-0 m-0" style="overflow: hidden; height: 52px; background: #0F172A; border: 1px solid #2C3A5F; display:flex; align-items:center;">
                            <i class="bi bi-search ms-3 me-2" style="color: #7C89A6;"></i>
                            <input type="text" id="productSearch" placeholder="Search by product name, SKU, category, subcategory, brand or branch..." class="border-0 bg-transparent text-light px-2 h-100 w-100" style="outline: none; font-size: 14px;">
                        </div>
                    </div>
                    
                    <div class="product-filter-row">
                        <div class="filter-col">
                            <select class="premium-select w-100" id="branchFilter">
                                <option value="all">All Branches</option>
                                <?php foreach ($branch_options as $branch) { ?>
                                    <option value="<?php echo (int)$branch['id']; ?>"><?php echo htmlspecialchars($branch['outlet_name']); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        
                        <div class="filter-col">
                            <select class="premium-select w-100" id="categoryFilter">
                                <option value="all">All Categories</option>
                                <?php foreach ($cat_options as $cat) { ?>
                                    <option value="<?php echo (int)$cat['id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="filter-col">
                            <select class="premium-select w-100" id="subcategoryFilter">
                                <option value="all">All Subcategories</option>
                                <?php foreach ($subcat_options as $subcat) { ?>
                                    <option value="<?php echo (int)$subcat['id']; ?>"><?php echo htmlspecialchars($subcat['subcategory_name']); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        

                        
                    </div>
                </div>

                <div class="table-responsive product-table-wrap">
                    <table class="table product-table align-middle mb-0">
    <thead>
        <tr>
            <th>RANK</th>
            <th>PRODUCT</th>
            <th>CATEGORY</th>
            <th>BRAND</th>
            <th>IN STOCK</th>
            <th>TOTAL IN STOCK PRICE</th>
            <th>TOTAL STOCK PRICE</th>
            <th>THRESHOLD</th>
            <th>ACTION</th>
        </tr>
    </thead>
    <tbody id="productTableBody">
        <?php if (!empty($all_products)) { ?>
            <?php
            $rank = 1;
            foreach ($all_products as $row) {
                $status_class = "average-badge"; // default fallback class
                $display_status = $row['computed_status'];
                if ($display_status === 'Expired') $status_class = "expired-badge";
                elseif ($display_status === 'Expire Soon') $status_class = "soon-expiry-badge";
                elseif ($display_status === 'Aged Product') $status_class = "aged-badge";
                elseif ($display_status === 'Available') $status_class = "top-badge"; // Green for available
            ?>
                <tr data-branch="<?php echo htmlspecialchars($row['branch_ids'] ?? ''); ?>">
                    <td>
                        <span class="rank-badge"><?php echo $rank; ?></span>
                    </td>
                    <td>
                        <div class="product-name-cell">
                            <div>
                                <h6 class="mb-0 fw-bold">
                                    <?php echo htmlspecialchars($row['product_name']); ?>
                                    <span class="product-status-badge <?php echo $status_class; ?> ms-2" style="font-size: 10px; padding: 3px 6px;">
                                        <?php echo $display_status; ?>
                                    </span>
                                </h6>
                                <p class="mb-0" style="font-size:13px; color: #7C89A6; font-weight: 400; margin-top: 2px;">
                                    <?php echo htmlspecialchars($row['sku_code']); ?>
                                </p>
                            </div>
                        </div>
                    </td>
                    <td class="text-light">
                        <div style="line-height: 1.4;">
                            <div><?php echo htmlspecialchars($row["category_name"] ?? 'Unknown'); ?></div>
                            <?php if (!empty($row["subcategory_name"])) { ?>
                                <div style="font-size: 12px; color: #7C89A6;"><?php echo htmlspecialchars($row["subcategory_name"]); ?></div>
                            <?php } ?>
                        </div>
                    </td>
                    <td class="text-light">
                        <?php echo htmlspecialchars($row["brand"] ?? 'N/A'); ?>
                    </td>
                                        <td>
                        <?php echo number_format((float)($row['total_available_stock'] ?? 0), 0); ?> <span style="font-size: 12px; color: #7C89A6;"><?php echo htmlspecialchars($row['unit'] ?? ''); ?></span>
                    </td>
                    <td>
                        ৳<?php echo number_format((float)($row['total_in_stock_price'] ?? 0), 2); ?>
                    </td>
                    <td>
                        ৳<?php echo number_format((float)($row['total_stock_price'] ?? 0), 2); ?>
                    </td>
                                        <td>
                        <?php echo (float)($row["reorder_threshold"] ?? 0); ?> <span style="font-size: 12px; color: #7C89A6;"><?php echo htmlspecialchars($row["unit"] ?? ""); ?></span>
                    </td>
                    <td class="actions-column">
                        <div class="d-flex align-items-center gap-2">
                            <a class="view-stock-btn" href="view-batches.php?id=<?php echo (int)$row['id']; ?>" style="border: 1px solid #06b6d4; color: #22d3ee; padding: 6px 12px; border-radius: 8px; text-decoration: none; font-size: 13px; display: inline-flex; align-items: center; transition: all 0.2s;">
                                <i class="bi bi-eye me-1"></i> View
                            </a>
                            <?php if ((float)($row['total_available_stock'] ?? 0) <= 0) { ?>
                                <a class="add-stock-btn" href="view-batches.php?id=<?php echo (int)$row['id']; ?>&add_stock=1" style="background: linear-gradient(90deg, #24dcc5, #3c8df4); color: white; padding: 6px 12px; border-radius: 8px; text-decoration: none; font-size: 13px; display: inline-flex; align-items: center; transition: all 0.2s; border: none;">
                                    <i class="bi bi-plus-circle me-1"></i> Add Stock
                                </a>
                            <?php } ?>
                        </div>
                    </td>
                </tr>
            <?php
                $rank++;
            }
            ?>
        <?php } else { ?>
            <tr>
                <td colspan="9" class="text-center py-4 text-light">No products found.</td>
            </tr>
        <?php } ?>
    </tbody>
</table>
                </div>

            </div>

        </div>

    </div>

</div>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/product-management.js?v=20"></script>

</body>
</html>