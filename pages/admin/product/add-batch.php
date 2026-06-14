<?php
$activePage = 'products';
$pageTitle = 'Add Stock';
$pageParent = 'Product Management';
$pageChild = 'Add Stock';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");
require_once(__DIR__ . "/../../../includes/stock_summary_helper.php");

$error_message = "";

function makeBatchProductPart($value) {
    $clean = preg_replace('/[^a-zA-Z0-9]/', '', $value);
    $clean = strtoupper($clean);
    return str_pad(substr($clean, 0, 4), 4, 'X');
}

/* PRODUCT DROPDOWN */
$product_options = [];
$product_sql = "SELECT id, product_name, sku_code FROM products WHERE status = 'Active' ORDER BY product_name ASC";
$product_result = mysqli_query($conn, $product_sql);

if ($product_result) {
    while ($row = mysqli_fetch_assoc($product_result)) {
        $product_options[] = $row;
    }
}

/* SUPPLIER DROPDOWN */
$supplier_options = [];
$supplier_sql = "SELECT id, supplier_name FROM suppliers WHERE status = 'Active' ORDER BY supplier_name ASC";
$supplier_result = mysqli_query($conn, $supplier_sql);

if ($supplier_result) {
    while ($row = mysqli_fetch_assoc($supplier_result)) {
        $supplier_options[] = $row;
    }
}

/* OUTLET DROPDOWN */
$outlet_options = [];
$outlet_sql = "SELECT id, outlet_name FROM outlets WHERE status = 'Active' ORDER BY outlet_name ASC";
$outlet_result = mysqli_query($conn, $outlet_sql);

if ($outlet_result) {
    while ($row = mysqli_fetch_assoc($outlet_result)) {
        $outlet_options[] = $row;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $product_id         = trim($_POST["product_id"] ?? "");
    $outlet_id          = trim($_POST["outlet_id"] ?? "");
    $supplier_id        = trim($_POST["supplier_id"] ?? "");
    $quantity_received  = trim($_POST["quantity_received"] ?? "");
    $buying_price       = trim($_POST["buying_price"] ?? "");
    $selling_price      = trim($_POST["selling_price"] ?? "");
    $expiry_date        = trim($_POST["expiry_date"] ?? "");
    $reorder_threshold  = trim($_POST["reorder_threshold"] ?? "");
    $received_date      = trim($_POST["received_date"] ?? date("Y-m-d"));

    if ($product_id === "" || $outlet_id === "" || $quantity_received === "" || $buying_price === "") {
        $error_message = "Please fill up all required fields.";
    }

    if ($error_message === "" && !is_numeric($quantity_received)) {
        $error_message = "Quantity must be a valid number.";
    }

    if ($error_message === "" && !is_numeric($buying_price)) {
        $error_message = "Buying price must be a valid number.";
    }

    $selling_price = "0.00"; // Defaulting to 0 since it's removed from form

    if ($error_message === "") {
        $supplier_val = ($supplier_id === "") ? null : (int)$supplier_id;
        $expiry_val = ($expiry_date === "") ? null : $expiry_date;
        $reorder_val = ($reorder_threshold === "") ? 0 : (float)$reorder_threshold;
        $product_val = (int)$product_id;
        $outlet_val = (int)$outlet_id;

        // Fetch product name for batch code
        $p_name = "UNKN";
        $p_query = mysqli_query($conn, "SELECT product_name FROM products WHERE id = " . $product_val);
        if ($p_query && $pr = mysqli_fetch_assoc($p_query)) {
            $p_name = $pr['product_name'];
        }

        mysqli_begin_transaction($conn);

        try {
            $temp_batch_code = "TEMP-" . uniqid();
            
            // Calculate totals for new batch
            $q_recv = (float)$quantity_received;
            $b_price = (float)$buying_price;
            $total_stock_price = $q_recv * $b_price;
            $total_in_stock_price = $q_recv * $b_price; // initially received == available
            
            $insert_sql = "INSERT INTO product_batches (
                                product_id, outlet_id, supplier_id, batch_code,
                                quantity_received, quantity_available, buying_price,
                                total_in_stock_price, total_stock_price, expiry_date, received_date, status
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Available')";

            $insert_stmt = mysqli_prepare($conn, $insert_sql);
            if (!$insert_stmt) throw new Exception("Insert preparation failed.");

            mysqli_stmt_bind_param(
                $insert_stmt,
                "iiisdddddds",
                $product_val,
                $outlet_val,
                $supplier_val,
                $temp_batch_code,
                $q_recv,
                $q_recv,
                $b_price,
                $total_in_stock_price,
                $total_stock_price,
                $expiry_val,
                $received_date
            );

            if (!mysqli_stmt_execute($insert_stmt)) {
                throw new Exception("Insert failed: " . mysqli_stmt_error($insert_stmt));
            }

            $insertedBatchId = mysqli_insert_id($conn);
            mysqli_stmt_close($insert_stmt);

            $prodPart = makeBatchProductPart($p_name);
            $idPart = str_pad($product_val, 3, '0', STR_PAD_LEFT);
            $batchIdPart = str_pad($insertedBatchId, 3, '0', STR_PAD_LEFT);
            $final_batch_code = $prodPart . '-' . $idPart . '-' . $batchIdPart;

            $update_sql = "UPDATE product_batches SET batch_code = ? WHERE batch_id = ?";
            $update_stmt = mysqli_prepare($conn, $update_sql);
            if (!$update_stmt) throw new Exception("Update preparation failed.");
            
            mysqli_stmt_bind_param($update_stmt, "si", $final_batch_code, $insertedBatchId);
            if (!mysqli_stmt_execute($update_stmt)) {
                throw new Exception("Update final batch code failed.");
            }
            mysqli_stmt_close($update_stmt);

            if ($reorder_val > 0) {
                $update_th_sql = "UPDATE products SET reorder_threshold = ? WHERE id = ?";
                $update_th_stmt = mysqli_prepare($conn, $update_th_sql);
                mysqli_stmt_bind_param($update_th_stmt, "di", $reorder_val, $product_val);
                mysqli_stmt_execute($update_th_stmt);
                mysqli_stmt_close($update_th_stmt);
            }

            // Sync outlet_products and products global summary
            updateStockSummaries($conn, $product_val, $outlet_val);

            mysqli_commit($conn);
            header("Location: product-management.php?success=batch_added");
            exit;

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Stock</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/product-management.css?v=23">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>
    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content product-page">

            <?php if (!empty($error_message)) { ?>
                <div class="alert alert-danger mb-4"><?php echo htmlspecialchars($error_message); ?></div>
            <?php } ?>

            <div class="add-product-modal">
                <div class="modal-dialog modal-dialog-centered modal-lg" style="max-width: 900px; margin: 0 auto;">
                    <div class="modal-content management-panel p-0 border-0">
                        <div class="modal-header no-close-header border-bottom border-dark">
                            <h5 class="modal-title text-light">Add New Stock</h5>
                        </div>

                        <form method="POST" action="" autocomplete="off">
                            <div class="modal-body p-4">
                                <div class="row g-4">

                                    <div class="col-md-6">
                                        <label class="form-label text-light">Product <span class="text-danger">*</span></label>
                                        <select name="product_id" class="premium-select" required>
                                            <option value="">Select product</option>
                                            <?php foreach ($product_options as $product) { ?>
                                                <option value="<?php echo (int)$product['id']; ?>" <?php echo (($_POST['product_id'] ?? '') == $product['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($product['product_name'] . ' (' . $product['sku_code'] . ')'); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">Branch <span class="text-danger">*</span></label>
                                        <select name="outlet_id" class="premium-select" required>
                                            <option value="">Select branch</option>
                                            <?php foreach ($outlet_options as $outlet) { ?>
                                                <option value="<?php echo (int)$outlet['id']; ?>" <?php echo (($_POST['outlet_id'] ?? '') == $outlet['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($outlet['outlet_name']); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">Supplier</label>
                                        <select name="supplier_id" class="premium-select">
                                            <option value="">Select supplier</option>
                                            <?php foreach ($supplier_options as $supplier) { ?>
                                                <option value="<?php echo (int)$supplier['id']; ?>" <?php echo (($_POST['supplier_id'] ?? '') == $supplier['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($supplier['supplier_name']); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">Quantity Received <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" name="quantity_received" id="quantity_received" class="premium-form-control" placeholder="e.g. 100" value="<?php echo htmlspecialchars($_POST['quantity_received'] ?? ''); ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">Buying Price / Unit <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" name="buying_price" id="buying_price" class="premium-form-control" placeholder="e.g. 350" value="<?php echo htmlspecialchars($_POST['buying_price'] ?? ''); ?>" required>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label text-light">Total Buying Price</label>
                                        <input type="number" step="0.01" id="total_buying_price" class="premium-form-control" placeholder="Auto calculated">
                                    </div>



                                    <div class="col-md-6">
                                        <label class="form-label text-light">Received Date <span class="text-danger">*</span></label>
                                        <input type="date" name="received_date" class="premium-form-control" value="<?php echo htmlspecialchars($_POST['received_date'] ?? date('Y-m-d')); ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">Expiry Date</label>
                                        <input type="date" name="expiry_date" class="premium-form-control" value="<?php echo htmlspecialchars($_POST['expiry_date'] ?? ''); ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">Reorder Threshold</label>
                                        <input type="number" step="0.01" name="reorder_threshold" class="premium-form-control" placeholder="e.g. 20" value="<?php echo htmlspecialchars($_POST['reorder_threshold'] ?? ''); ?>">
                                    </div>

                                </div>
                            </div>

                            <div class="modal-footer border-top border-dark p-4">
                                <a href="product-management.php" class="btn btn-cancel" style="background: transparent; color: #F8FAFC; border: 1px solid #2C3A5F; height:52px; display:inline-flex; align-items:center; border-radius:12px; padding:0 24px;">Cancel</a>
                                <button type="submit" class="btn add-product-btn" style="width: auto;">Save Stock</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/product-management.js?v=20"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const qtyInput = document.getElementById('quantity_received');
    const unitPriceInput = document.getElementById('buying_price');
    const totalPriceInput = document.getElementById('total_buying_price');

    if (qtyInput && unitPriceInput && totalPriceInput) {
        function calculateTotal() {
            const qty = parseFloat(qtyInput.value) || 0;
            const unit = parseFloat(unitPriceInput.value) || 0;
            if (qty > 0 && unit > 0) {
                totalPriceInput.value = (qty * unit).toFixed(2);
            } else if (!unit) {
                totalPriceInput.value = '';
            }
        }

        function calculateUnit() {
            const qty = parseFloat(qtyInput.value) || 0;
            const total = parseFloat(totalPriceInput.value) || 0;
            if (qty > 0 && total > 0) {
                unitPriceInput.value = (total / qty).toFixed(2);
            } else if (!total) {
                unitPriceInput.value = '';
            }
        }

        qtyInput.addEventListener('input', calculateTotal);
        unitPriceInput.addEventListener('input', calculateTotal);
        totalPriceInput.addEventListener('input', calculateUnit);
    }
});
</script>

</body>
</html>