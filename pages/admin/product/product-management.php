<?php
$activePage = 'products';
$pageTitle = 'Product Management';
$pageParent = 'Product Management';
$pageChild = 'Overview';

$allowed_role = 'admin';
include(__DIR__ . '/../../../auth/session_check.php');
require_once(__DIR__ . '/../../../config.php');
require_once(__DIR__ . '/../../../includes/stock_summary_helper.php');

$error_message = "";
$success_message = "";

function stockSupplierExists(mysqli $conn, int $supplier_id): bool
{
    $stmt = mysqli_prepare($conn, "SELECT id FROM suppliers WHERE id = ? LIMIT 1");

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "i", $supplier_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $exists = mysqli_stmt_num_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    return $exists;
}

if (isset($_GET['success']) && $_GET['success'] === 'stock_added') {
    $success_message = "Stock added successfully!";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['main_add_stock_submit'])) {
    $product_id         = (int)($_POST["product_id"] ?? 0);
    $outlet_id          = trim($_POST["outlet_id"] ?? "");
    $supplier_id        = trim($_POST["supplier_id"] ?? "");
    $quantity           = trim($_POST["quantity"] ?? "");
    $buying_price       = trim($_POST["buying_price"] ?? "");
    $selling_price      = trim($_POST["selling_price"] ?? "");
    $expiry_date        = trim($_POST["expiry_date"] ?? "");
    $reorder_threshold  = trim($_POST["reorder_threshold"] ?? "");
    $received_date      = date("Y-m-d");

    if ($product_id <= 0 || $outlet_id === "" || $quantity === "" || $buying_price === "" || $selling_price === "") {
        $error_message = "Please fill up all required fields.";
    } elseif (!is_numeric($outlet_id) || (int)$outlet_id <= 0) {
        $error_message = "Please select a valid branch.";
    } elseif ($supplier_id !== "" && (!is_numeric($supplier_id) || (int)$supplier_id <= 0 || !stockSupplierExists($conn, (int)$supplier_id))) {
        $error_message = "Please select a valid supplier.";
    } elseif (!is_numeric($quantity) || (float)$quantity <= 0) {
        $error_message = "Quantity must be greater than 0.";
    } elseif (!is_numeric($buying_price) || (float)$buying_price < 0) {
        $error_message = "Buying price must be 0 or greater.";
    } elseif (!is_numeric($selling_price) || (float)$selling_price < 0) {
        $error_message = "Selling price must be 0 or greater.";
    } elseif ($reorder_threshold !== "" && (!is_numeric($reorder_threshold) || (float)$reorder_threshold < 0)) {
        $error_message = "Reorder threshold must be 0 or greater.";
    } else {
        $outlet_val   = (int)$outlet_id;
        $supplier_val = ($supplier_id === "") ? null : (int)$supplier_id;
        $expiry_val   = ($expiry_date === "") ? null : $expiry_date;
        $reorder_val  = ($reorder_threshold === "") ? null : (float)$reorder_threshold;

        $q_val       = (float)$quantity;
        $b_price     = (float)$buying_price;
        $s_price     = (float)$selling_price;
        $total_price = $q_val * $b_price;

        mysqli_begin_transaction($conn);

        try {
            if ($reorder_val !== null) {
                $update_th = mysqli_prepare($conn, "UPDATE products SET reorder_threshold = ? WHERE id = ?");

                if (!$update_th) {
                    throw new Exception("Threshold update prepare failed: " . mysqli_error($conn));
                }

                mysqli_stmt_bind_param($update_th, "di", $reorder_val, $product_id);

                if (!mysqli_stmt_execute($update_th)) {
                    throw new Exception("Threshold update failed: " . mysqli_stmt_error($update_th));
                }

                mysqli_stmt_close($update_th);
            }

            $product_name = "PROD";

            $p_stmt = mysqli_prepare($conn, "SELECT product_name FROM products WHERE id = ? LIMIT 1");

            if (!$p_stmt) {
                throw new Exception("Product fetch prepare failed: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param($p_stmt, "i", $product_id);
            mysqli_stmt_execute($p_stmt);
            $p_result = mysqli_stmt_get_result($p_stmt);
            $p_row = mysqli_fetch_assoc($p_result);
            mysqli_stmt_close($p_stmt);

            if ($p_row && !empty($p_row['product_name'])) {
                $product_name = $p_row['product_name'];
            }

            $cleanProductName = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $product_name));
            $prodPart = str_pad(substr($cleanProductName, 0, 4), 4, 'X', STR_PAD_RIGHT);

            $temp_batch_code = "TEMP-" . uniqid();

            $insert_sql = "
                INSERT INTO product_batches (
                    product_id,
                    outlet_id,
                    supplier_id,
                    batch_code,
                    quantity_received,
                    quantity_available,
                    buying_price,
                    selling_price,
                    total_in_stock_price,
                    total_stock_price,
                    expiry_date,
                    received_date,
                    status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Available')
            ";

            $insert_stmt = mysqli_prepare($conn, $insert_sql);

            if (!$insert_stmt) {
                throw new Exception("Batch insert prepare failed: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $insert_stmt,
                "iiisddddddss",
                $product_id,
                $outlet_val,
                $supplier_val,
                $temp_batch_code,
                $q_val,
                $q_val,
                $b_price,
                $s_price,
                $total_price,
                $total_price,
                $expiry_val,
                $received_date
            );

            if (!mysqli_stmt_execute($insert_stmt)) {
                throw new Exception("Batch insert failed: " . mysqli_stmt_error($insert_stmt));
            }

            $insertedBatchId = mysqli_insert_id($conn);
            mysqli_stmt_close($insert_stmt);

            $final_batch_code =
                $prodPart . '-' .
                str_pad($product_id, 3, '0', STR_PAD_LEFT) . '-' .
                str_pad($insertedBatchId, 3, '0', STR_PAD_LEFT);

            $update_sql = "UPDATE product_batches SET batch_code = ? WHERE batch_id = ?";
            $update_stmt = mysqli_prepare($conn, $update_sql);

            if (!$update_stmt) {
                throw new Exception("Batch code update prepare failed: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param($update_stmt, "si", $final_batch_code, $insertedBatchId);

            if (!mysqli_stmt_execute($update_stmt)) {
                throw new Exception("Batch code update failed: " . mysqli_stmt_error($update_stmt));
            }

            mysqli_stmt_close($update_stmt);

            /*
                Correct stock flow:
                product_batches -> outlet_products -> products
            */
            updateStockSummaries($conn, $product_id, $outlet_val);

            mysqli_commit($conn);

            header("Location: product-management.php?success=stock_added");
            exit;

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = $e->getMessage();
        }
    }
}

/* FETCH DROPDOWNS */
$outlet_options = [];
$outlet_result = mysqli_query($conn, "SELECT id, outlet_name FROM outlets WHERE status = 'Active' ORDER BY outlet_name ASC");
if ($outlet_result) {
    while ($row = mysqli_fetch_assoc($outlet_result)) {
        $outlet_options[] = $row;
    }
}

$supplier_options = [];
$supplier_result = mysqli_query($conn, "SELECT id, supplier_name FROM suppliers WHERE status = 'Active' ORDER BY supplier_name ASC");
if ($supplier_result) {
    while ($row = mysqli_fetch_assoc($supplier_result)) {
        $supplier_options[] = $row;
    }
}

require_once(__DIR__ . '/../../../includes/admin/product_list_fetcher.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/product-management.css?v=302">
    <link rel="stylesheet" href="../../../css/admin/product-filter-pages.css?v=2">

    <style>
        /* Expiry Date calendar icon visibility */
        .stock-expiry-date {
            color-scheme: dark !important;
            position: relative !important;
            padding-right: 46px !important;
            background-color: #0f172a !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%23F8FAFC' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='4' width='18' height='18' rx='2' ry='2'/%3E%3Cline x1='16' y1='2' x2='16' y2='6'/%3E%3Cline x1='8' y1='2' x2='8' y2='6'/%3E%3Cline x1='3' y1='10' x2='21' y2='10'/%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: calc(100% - 14px) center !important;
            background-size: 18px 18px !important;
        }

        .stock-expiry-date::-webkit-calendar-picker-indicator {
            opacity: 0 !important;
            display: block !important;
            position: absolute !important;
            right: 0 !important;
            width: 46px !important;
            height: 48px !important;
            cursor: pointer !important;
        }

        .stock-expiry-date::-webkit-date-and-time-value,
        .stock-expiry-date::-webkit-datetime-edit,
        .stock-expiry-date::-webkit-datetime-edit-text,
        .stock-expiry-date::-webkit-datetime-edit-month-field,
        .stock-expiry-date::-webkit-datetime-edit-day-field,
        .stock-expiry-date::-webkit-datetime-edit-year-field {
            color: #f8fafc !important;
        }

        .stock-readonly-date {
            background: #1e293b !important;
            color: #94a3b8 !important;
            cursor: not-allowed !important;
        }
    </style>
</head>
<body>

<div class="dashboard-layout">

    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">

        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content product-page">

            <?php if (!empty($success_message)) { ?>
                <div class="alert alert-success mb-4">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>

                <script>
                    if (window.history.replaceState) {
                        const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                        window.history.replaceState({}, document.title, cleanUrl);
                    }
                </script>
            <?php } ?>

            <?php if (!empty($error_message)) { ?>
                <div class="alert alert-danger mb-4">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>

                <script>
                    if (window.history.replaceState) {
                        const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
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
                    <a href="product-management.php" class="filter-tab active">
                        All Products (<?php echo count($all_products); ?>)
                    </a>

                    <a href="top-selling-products.php" class="filter-tab">
                        Top Selling (<?php echo $top_selling; ?>)
                    </a>

                    <a href="low-selling-products.php" class="filter-tab">
                        Low Selling (<?php echo $low_selling; ?>)
                    </a>

                    <a href="aged-products.php" class="filter-tab">
                        Aged Products (<?php echo $aged_products; ?>)
                    </a>

                    <a href="soon-expiry-products.php" class="filter-tab">
                        Soon Expiry (<?php echo $soon_expiry; ?>)
                    </a>

                    <a href="expired-products.php" class="filter-tab">
                        Expired Batches (<?php echo $expired_products; ?>)
                    </a>
                </div>

                <div class="product-toolbar d-flex flex-column gap-3 mb-4 border-0 p-0 mt-4">

                    <div class="w-100">
                        <div class="product-search-box premium-form-control p-0 m-0" style="overflow: hidden; height: 52px; background: #0F172A; border: 1px solid #2C3A5F; display:flex; align-items:center;">
                            <i class="bi bi-search ms-3 me-2" style="color: #7C89A6;"></i>

                            <input
                                type="text"
                                id="productSearch"
                                placeholder="Search by product name, SKU, category, subcategory or brand..."
                                class="border-0 bg-transparent text-light px-2 h-100 w-100"
                                style="outline: none; font-size: 14px;"
                            >
                        </div>
                    </div>

                    <div class="product-filter-row">

                        <div class="filter-col">
                            <select class="premium-select w-100" id="categoryFilter">
                                <option value="all">All Categories</option>

                                <?php foreach ($cat_options as $cat) { ?>
                                    <option value="<?php echo (int)$cat['id']; ?>">
                                        <?php echo htmlspecialchars($cat['category_name']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="filter-col">
                            <select class="premium-select w-100" id="subcategoryFilter">
                                <option value="all">All Subcategories</option>

                                <?php foreach ($subcat_options as $subcat) { ?>
                                    <option value="<?php echo (int)$subcat['id']; ?>">
                                        <?php echo htmlspecialchars($subcat['subcategory_name']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="filter-col">
                            <a href="add-product.php" class="btn add-product-btn w-100 d-flex align-items-center justify-content-center m-0 text-decoration-none">
                                <i class="bi bi-plus-lg me-2"></i>
                                Add Product
                            </a>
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
                                    $available_stock = (float)($row['total_available_stock'] ?? 0);
                                ?>
                                    <tr>
                                        <td>
                                            <span class="rank-badge">
                                                <?php echo $rank; ?>
                                            </span>
                                        </td>

                                        <td>
                                            <div class="product-name-cell">
                                                <div>
                                                    <h6 class="mb-0 fw-bold">
                                                        <?php echo htmlspecialchars($row['product_name']); ?>
                                                    </h6>

                                                    <p class="mb-0" style="font-size:13px; color: #7C89A6; font-weight: 400; margin-top: 2px;">
                                                        <?php echo htmlspecialchars($row['sku_code']); ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="text-light">
                                            <div style="line-height: 1.4;">
                                                <div>
                                                    <?php echo htmlspecialchars($row["category_name"] ?? 'Unknown'); ?>
                                                </div>

                                                <?php if (!empty($row["subcategory_name"])) { ?>
                                                    <div style="font-size: 12px; color: #7C89A6;">
                                                        <?php echo htmlspecialchars($row["subcategory_name"]); ?>
                                                    </div>
                                                <?php } ?>
                                            </div>
                                        </td>

                                        <td class="text-light">
                                            <?php echo htmlspecialchars($row["brand"] ?? 'N/A'); ?>
                                        </td>

                                        <td>
                                            <?php echo number_format($available_stock, 0); ?>
                                            <span style="font-size: 12px; color: #7C89A6;">
                                                <?php echo htmlspecialchars($row['unit'] ?? ''); ?>
                                            </span>
                                        </td>

                                        <td>
                                            ৳<?php echo number_format((float)($row['total_in_stock_price'] ?? 0), 2); ?>
                                        </td>

                                        <td>
                                            ৳<?php echo number_format((float)($row['total_stock_price'] ?? 0), 2); ?>
                                        </td>

                                        <td>
                                            <?php echo (float)($row["reorder_threshold"] ?? 0); ?>
                                            <span style="font-size: 12px; color: #7C89A6;">
                                                <?php echo htmlspecialchars($row["unit"] ?? ""); ?>
                                            </span>
                                        </td>

                                        <td class="actions-column">
                                            <div class="action-buttons">
                                                <a class="product-action-btn view-btn" href="view-batches.php?id=<?php echo (int)$row['id']; ?>">
                                                    <i class="bi bi-eye"></i>
                                                    View
                                                </a>

                                                <?php if ($available_stock <= 0) { ?>
                                                    <button
                                                        type="button"
                                                        class="product-action-btn add-stock-row-btn"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#mainAddStockModal"
                                                        data-product-id="<?php echo (int)$row['id']; ?>"
                                                        data-product-name="<?php echo htmlspecialchars($row['product_name']); ?>"
                                                        data-unit="<?php echo htmlspecialchars($row['unit'] ?? ''); ?>"
                                                        data-threshold="<?php echo (float)($row['reorder_threshold'] ?? 0); ?>"
                                                    >
                                                        <i class="bi bi-plus-circle"></i>
                                                        Add Stock
                                                    </button>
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
                                    <td colspan="9" class="text-center py-4 text-light">
                                        No products found.
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>

                    </table>
                </div>

            </div>

        </div>

    </div>

</div>

<!-- Main Page Add Stock Modal -->
<div class="modal fade stock-bootstrap-modal" id="mainAddStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content stock-modal-card">

            <div class="stock-modal-header">
                <h5 class="stock-modal-title">
                    Add Stock: <span id="modalProductName"></span>
                </h5>

                <button type="button" class="stock-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <form method="POST" action="" id="mainAddStockForm">
                <input type="hidden" name="main_add_stock_submit" value="1">
                <input type="hidden" name="product_id" id="modalProductId" value="">

                <div class="stock-modal-body">
                    <div class="stock-form-grid">

                        <div class="stock-form-group">
                            <label>
                                Branch <span>*</span>
                            </label>

                            <select name="outlet_id" class="stock-form-control stock-select" required>
                                <option value="">Select branch</option>

                                <?php foreach ($outlet_options as $outlet) { ?>
                                    <option value="<?php echo (int)$outlet['id']; ?>">
                                        <?php echo htmlspecialchars($outlet['outlet_name']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="stock-form-group">
                            <label>Supplier</label>

                            <select name="supplier_id" class="stock-form-control stock-select">
                                <option value="">Select supplier</option>

                                <?php foreach ($supplier_options as $supplier) { ?>
                                    <option value="<?php echo (int)$supplier['id']; ?>">
                                        <?php echo htmlspecialchars($supplier['supplier_name']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="stock-form-group">
                            <label>
                                Quantity <span>*</span>
                            </label>

                            <div class="stock-addon-input">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    inputmode="decimal"
                                    name="quantity"
                                    id="main_qty"
                                    required
                                    placeholder="0"
                                >

                                <strong class="modalUnit"></strong>
                            </div>

                            <small>Saved as received and available stock.</small>
                        </div>

                        <div class="stock-form-group">
                            <label>
                                Buying Price / Unit <span>*</span>
                            </label>

                            <div class="stock-addon-input">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    inputmode="decimal"
                                    name="buying_price"
                                    id="main_price"
                                    required
                                    placeholder="0.00"
                                >

                                <strong>৳</strong>
                            </div>
                        </div>

                        <div class="stock-form-group">
                            <label>
                                Selling Price / Unit <span>*</span>
                            </label>

                            <div class="stock-addon-input">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    inputmode="decimal"
                                    name="selling_price"
                                    id="main_selling_price"
                                    required
                                    placeholder="0.00"
                                >

                                <strong>৳</strong>
                            </div>
                        </div>

                        <div class="stock-form-group">
                            <label>
                                Total Cost Price <em>(Auto)</em>
                            </label>

                            <div class="stock-addon-input readonly">
                                <input
                                    type="number"
                                    step="0.01"
                                    id="main_total_price"
                                    readonly
                                    placeholder="0.00"
                                >

                                <strong>৳</strong>
                            </div>
                        </div>

                        <div class="stock-form-group">
                            <label>
                                Update Threshold <em>(Optional)</em>
                            </label>

                            <div class="stock-addon-input">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    inputmode="decimal"
                                    name="reorder_threshold"
                                    id="modalThreshold"
                                >

                                <strong class="modalUnit"></strong>
                            </div>
                        </div>

                        <div class="stock-form-group">
                            <label>Received Date</label>

                            <input
                                type="text"
                                class="stock-form-control stock-readonly-date"
                                value="<?php echo date('m/d/Y'); ?>"
                                readonly
                            >

                            <input
                                type="hidden"
                                name="received_date"
                                value="<?php echo date('Y-m-d'); ?>"
                            >
                        </div>

                        <div class="stock-form-group">
                            <label>Expiry Date</label>

                            <input
                                type="date"
                                name="expiry_date"
                                class="stock-form-control stock-expiry-date"
                            >
                        </div>

                    </div>
                </div>

                <div class="stock-modal-footer">
                    <button type="button" class="stock-cancel-btn" data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="stock-save-btn">
                        Save Stock
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/product-management.js?v=31"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const mainQty = document.getElementById("main_qty");
    const mainPrice = document.getElementById("main_price");
    const mainSellingPrice = document.getElementById("main_selling_price");
    const mainTotal = document.getElementById("main_total_price");
    const mainThreshold = document.getElementById("modalThreshold");
    const mainForm = document.getElementById("mainAddStockForm");

    function blockInvalidNumberInput(input) {
        if (!input) return;

        input.addEventListener("keydown", function (e) {
            const blockedKeys = ["e", "E", "+", "-"];

            if (blockedKeys.includes(e.key)) {
                e.preventDefault();
            }
        });

        input.addEventListener("paste", function (e) {
            const pasted = (e.clipboardData || window.clipboardData).getData("text");

            if (!/^\d*\.?\d*$/.test(pasted)) {
                e.preventDefault();
            }
        });

        input.addEventListener("input", function () {
            this.value = this.value.replace(/[^0-9.]/g, "");

            const parts = this.value.split(".");
            if (parts.length > 2) {
                this.value = parts[0] + "." + parts.slice(1).join("");
            }
        });
    }

    blockInvalidNumberInput(mainQty);
    blockInvalidNumberInput(mainPrice);
    blockInvalidNumberInput(mainSellingPrice);
    blockInvalidNumberInput(mainThreshold);

    function calcTotal() {
        if (mainQty && mainPrice && mainTotal) {
            const q = parseFloat(mainQty.value) || 0;
            const p = parseFloat(mainPrice.value) || 0;

            mainTotal.value = (q * p).toFixed(2);
        }
    }

    if (mainQty) {
        mainQty.addEventListener("input", calcTotal);
    }

    if (mainPrice) {
        mainPrice.addEventListener("input", calcTotal);
    }

    if (mainSellingPrice) {
        mainSellingPrice.addEventListener("input", function () {
            mainSellingPrice.setCustomValidity("");
        });
    }

    if (mainForm && mainSellingPrice) {
        mainForm.addEventListener("submit", function (e) {
            const sellingPrice = parseFloat(mainSellingPrice.value);

            if (mainSellingPrice.value.trim() === "" || Number.isNaN(sellingPrice) || sellingPrice < 0) {
                mainSellingPrice.setCustomValidity("Selling price must be 0 or greater.");
                e.preventDefault();
                mainSellingPrice.reportValidity();
                return;
            }

            mainSellingPrice.setCustomValidity("");
        });
    }

    const mainModal = document.getElementById("mainAddStockModal");

    if (mainModal) {
        mainModal.addEventListener("show.bs.modal", function (event) {
            const button = event.relatedTarget;

            if (!button) return;

            const pid = button.getAttribute("data-product-id") || "";
            const pname = button.getAttribute("data-product-name") || "";
            const punit = button.getAttribute("data-unit") || "";
            const pthresh = button.getAttribute("data-threshold") || "0";

            const productIdInput = document.getElementById("modalProductId");
            const productNameText = document.getElementById("modalProductName");
            const thresholdInput = document.getElementById("modalThreshold");
            const form = document.getElementById("mainAddStockForm");

            if (form) {
                form.reset();
            }

            if (productIdInput) {
                productIdInput.value = pid;
            }

            if (productNameText) {
                productNameText.textContent = pname;
            }

            if (thresholdInput) {
                thresholdInput.placeholder = "Current: " + pthresh;
                thresholdInput.value = "";
            }

            document.querySelectorAll(".modalUnit").forEach(function (el) {
                el.textContent = punit;
            });

            if (mainTotal) {
                mainTotal.value = "";
            }
        });
    }
});
</script>

</body>
</html>
