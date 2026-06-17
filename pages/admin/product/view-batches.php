<?php
$activePage = 'products';
$pageTitle = 'Product Stock';
$pageParent = 'Product Management';
$pageChild = 'Stock';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");
require_once(__DIR__ . "/../../../includes/admin/product_status_helper.php");
require_once(__DIR__ . "/../../../includes/stock_summary_helper.php");

$product_id = (int)($_GET["id"] ?? 0);

if ($product_id <= 0) {
    header("Location: product-management.php?error=not_found");
    exit;
}

/* FETCH PRODUCT */
$product_sql = "
    SELECT 
        p.id,
        p.product_name,
        p.sku_code,
        p.unit,
        p.reorder_threshold,
        c.category_name
    FROM products p
    LEFT JOIN product_categories c ON p.category_id = c.id
    WHERE p.id = ?
";

$product_stmt = mysqli_prepare($conn, $product_sql);
mysqli_stmt_bind_param($product_stmt, "i", $product_id);
mysqli_stmt_execute($product_stmt);
$product_res = mysqli_stmt_get_result($product_stmt);
$product = mysqli_fetch_assoc($product_res);
mysqli_stmt_close($product_stmt);

if (!$product) {
    header("Location: product-management.php?error=not_found");
    exit;
}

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

if (isset($_GET['success']) && $_GET['success'] === 'added') {
    $success_message = "Stock added successfully!";
}

/* ADD STOCK */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_stock_submit'])) {
    $outlet_id         = trim($_POST["outlet_id"] ?? "");
    $supplier_id       = trim($_POST["supplier_id"] ?? "");
    $quantity          = trim($_POST["quantity"] ?? "");
    $buying_price      = trim($_POST["buying_price"] ?? "");
    $selling_price     = trim($_POST["selling_price"] ?? "");
    $expiry_date       = trim($_POST["expiry_date"] ?? "");
    $reorder_threshold = trim($_POST["reorder_threshold"] ?? "");
    $received_date     = date("Y-m-d");

    if ($outlet_id === "" || $quantity === "" || $buying_price === "" || $selling_price === "") {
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
            /* Update product threshold if provided */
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

            /* Insert temporary batch first */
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

            /* Generate final batch code */
            $cleanProductName = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $product['product_name']));
            $prodPart = str_pad(substr($cleanProductName, 0, 4), 4, 'X', STR_PAD_RIGHT);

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

            header("Location: view-batches.php?id=" . $product_id . "&success=added");
            exit;

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = $e->getMessage();
        }
    }
}

/* FETCH DROPDOWNS */
$outlet_options = [];
$or = mysqli_query($conn, "SELECT id, outlet_name FROM outlets WHERE status = 'Active' ORDER BY outlet_name ASC");
if ($or) {
    while ($row = mysqli_fetch_assoc($or)) {
        $outlet_options[] = $row;
    }
}

$supplier_options = [];
$sr = mysqli_query($conn, "SELECT id, supplier_name FROM suppliers WHERE status = 'Active' ORDER BY supplier_name ASC");
if ($sr) {
    while ($row = mysqli_fetch_assoc($sr)) {
        $supplier_options[] = $row;
    }
}

/* FETCH BATCHES */
$batches_sql = "
    SELECT
        pb.batch_id,
        pb.batch_code,
        pb.received_date,
        pb.expiry_date,
        pb.quantity_received,
        pb.quantity_available,
        pb.buying_price,
        pb.selling_price,
        pb.total_in_stock_price,
        pb.total_stock_price,
        pb.status,
        p.product_name,
        p.sku_code,
        p.unit,
        o.outlet_name,
        COALESCE(s.supplier_name, 'N/A') AS supplier_name
    FROM product_batches pb
    JOIN products p ON p.id = pb.product_id
    JOIN outlets o ON o.id = pb.outlet_id
    LEFT JOIN suppliers s ON s.id = pb.supplier_id
    WHERE pb.product_id = ?
    ORDER BY pb.received_date DESC, pb.batch_id DESC
";

$batches_stmt = mysqli_prepare($conn, $batches_sql);
mysqli_stmt_bind_param($batches_stmt, "i", $product_id);
mysqli_stmt_execute($batches_stmt);
$batches_result = mysqli_stmt_get_result($batches_stmt);

$db_error = false;
$db_error_msg = "";

if (!$batches_result) {
    $db_error = true;
    $db_error_msg = "Database Error: " . mysqli_error($conn) . ". Please make sure the 'product_batches' table exists.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Stock</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/product-management.css?v=300">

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

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="d-flex align-items-center gap-3">
                    <a href="product-management.php" class="btn btn-outline-light rounded-circle" style="width:40px; height:40px; padding:0; display:flex; align-items:center; justify-content:center;">
                        <i class="bi bi-arrow-left"></i>
                    </a>

                    <div>
                        <h3 class="mb-0 text-white">
                            <?php echo htmlspecialchars($product['product_name']); ?> - Stock
                        </h3>
                        <p class="text-secondary mb-0">
                            SKU: <?php echo htmlspecialchars($product['sku_code']); ?>
                        </p>
                    </div>
                </div>

                <div>
                    <button
                        type="button"
                        class="add-product-btn border-0 d-flex align-items-center justify-content-center"
                        data-bs-toggle="modal"
                        data-bs-target="#addStockModal"
                        style="width: 160px; height: 52px;"
                    >
                        <i class="bi bi-box-seam me-2"></i>
                        Add Stock
                    </button>
                </div>
            </div>

            <?php if (!empty($error_message)) { ?>
                <div class="alert alert-danger mb-4">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php } ?>

            <?php if (!empty($success_message)) { ?>
                <div class="alert alert-success mb-4">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php } ?>

            <div class="product-table-wrap">
                <?php if ($db_error) { ?>
                    <div class="alert alert-danger mb-4">
                        <?php echo htmlspecialchars($db_error_msg); ?>
                    </div>
                <?php } ?>

                <div class="table-responsive">
                    <table class="table product-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>BATCH CODE</th>
                                <th>RECEIVED ON</th>
                                <th>EXPIRY DATE</th>
                                <th>BRANCH</th>
                                <th>SUPPLIER</th>
                                <th>TOTAL STOCK</th>
                                <th>AVAILABLE STOCK</th>
                                <th>SELLING PRICE/UNIT</th>
                                <th>BUYING PRICE/UNIT</th>
                                <th>IN STOCK VALUE</th>
                                <th>TOTAL STOCK VALUE</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if ($batches_result && mysqli_num_rows($batches_result) > 0) { ?>
                                <?php while ($row = mysqli_fetch_assoc($batches_result)) { ?>
                                    <?php
                                    $category_name = $product['category_name'] ?? '';
                                    $computed_status = computeBatchStatus($row, $category_name);

                                    $status_class = "average-badge";

                                    if ($computed_status === 'Sold Out') {
                                        $status_class = "danger-badge";
                                    } elseif ($computed_status === 'Expired') {
                                        $status_class = "expired-badge";
                                    } elseif ($computed_status === 'Expire Soon') {
                                        $status_class = "soon-expiry-badge";
                                    } elseif ($computed_status === 'Aged Product') {
                                        $status_class = "aged-badge";
                                    } elseif ($computed_status === 'Available') {
                                        $status_class = "top-badge";
                                    }

                                    $display_status = $computed_status;
                                    ?>

                                    <tr>
                                        <td>
                                            <div class="product-name-cell">
                                                <div>
                                                    <h6>
                                                        <?php echo htmlspecialchars($row["batch_code"]); ?>
                                                    </h6>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <?php echo formatInventoryDate($row["received_date"] ?? null); ?>
                                        </td>

                                        <td>
                                            <?php echo formatInventoryDate($row["expiry_date"] ?? null); ?>
                                        </td>

                                        <td>
                                            <?php echo !empty($row["outlet_name"]) ? htmlspecialchars($row["outlet_name"]) : 'N/A'; ?>
                                        </td>

                                        <td>
                                            <?php echo !empty($row["supplier_name"]) ? htmlspecialchars($row["supplier_name"]) : 'N/A'; ?>
                                        </td>

                                        <td>
                                            <?php echo number_format((float)$row["quantity_received"], 2); ?>
                                            <?php echo htmlspecialchars($row["unit"] ?? ''); ?>
                                        </td>

                                        <td>
                                            <?php echo number_format((float)$row["quantity_available"], 2); ?>
                                            <?php echo htmlspecialchars($row["unit"] ?? ''); ?>
                                        </td>

                                        <td>
                                            ৳<?php echo number_format((float)$row["selling_price"], 2); ?>
                                        </td>

                                        <td>
                                            ৳<?php echo number_format((float)$row["buying_price"], 2); ?>
                                        </td>

                                        <td>
                                            ৳<?php echo number_format((float)$row["total_in_stock_price"], 2); ?>
                                        </td>

                                        <td>
                                            ৳<?php echo number_format((float)$row["total_stock_price"], 2); ?>
                                        </td>

                                        <td>
                                            <span class="product-status-badge <?php echo $status_class; ?>">
                                                <?php echo htmlspecialchars($display_status); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="12" class="text-center py-4 text-light">
                                        No stock found for this product.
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

<!-- Add Stock Modal -->
<div class="modal fade stock-bootstrap-modal" id="addStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content stock-modal-card">

            <div class="stock-modal-header">
                <h5 class="stock-modal-title">
                    Add Stock: <span><?php echo htmlspecialchars($product['product_name']); ?></span>
                </h5>

                <button type="button" class="stock-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <form method="POST" action="" id="viewBatchAddStockForm">
                <input type="hidden" name="add_stock_submit" value="1">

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
                                    id="vb_qty"
                                    required
                                    placeholder="0"
                                >
                                <strong><?php echo htmlspecialchars($product['unit']); ?></strong>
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
                                    id="vb_price"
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
                                    id="vb_selling_price"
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
                                    id="vb_total"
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
                                    id="vb_threshold"
                                    placeholder="Current: <?php echo (float)($product['reorder_threshold'] ?? 0); ?>"
                                >
                                <strong><?php echo htmlspecialchars($product['unit']); ?></strong>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/product-management.js?v=30"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('viewBatchAddStockForm');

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

    if (form) {
        const vbQty = form.querySelector('#vb_qty');
        const vbPrice = form.querySelector('#vb_price');
        const vbSellingPrice = form.querySelector('#vb_selling_price');
        const vbTotal = form.querySelector('#vb_total');
        const vbThreshold = form.querySelector('#vb_threshold');

        blockInvalidNumberInput(vbQty);
        blockInvalidNumberInput(vbPrice);
        blockInvalidNumberInput(vbSellingPrice);
        blockInvalidNumberInput(vbThreshold);

        function calcVbTotal() {
            if (vbQty && vbPrice && vbTotal) {
                let q = parseFloat(vbQty.value) || 0;
                let p = parseFloat(vbPrice.value) || 0;
                vbTotal.value = (q * p).toFixed(2);
            }
        }

        if (vbQty) {
            vbQty.addEventListener('input', calcVbTotal);
        }

        if (vbPrice) {
            vbPrice.addEventListener('input', calcVbTotal);
        }

        if (vbSellingPrice) {
            vbSellingPrice.addEventListener("input", function () {
                vbSellingPrice.setCustomValidity("");
            });
        }

        form.addEventListener("submit", function (e) {
            const sellingPrice = vbSellingPrice ? parseFloat(vbSellingPrice.value) : NaN;

            if (!vbSellingPrice || vbSellingPrice.value.trim() === "" || Number.isNaN(sellingPrice) || sellingPrice < 0) {
                if (vbSellingPrice) {
                    vbSellingPrice.setCustomValidity("Selling price must be 0 or greater.");
                    vbSellingPrice.reportValidity();
                }

                e.preventDefault();
                return;
            }

            vbSellingPrice.setCustomValidity("");
        });
    }

    <?php if (isset($_GET['add_stock']) && $_GET['add_stock'] == '1') { ?>
        const addStockModal = document.getElementById('addStockModal');
        if (addStockModal) {
            const myModal = new bootstrap.Modal(addStockModal, { keyboard: false });
            myModal.show();
        }
    <?php } ?>
});
</script>

</body>
</html>
