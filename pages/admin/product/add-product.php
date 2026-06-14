<?php
$activePage = 'products';
$pageTitle = 'Add Product';
$pageParent = 'Product Management';
$pageChild = 'Add Product';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

$error_message = "";

/* Normalize normal text */
function normalizeText($value) {
    $value = trim((string)$value);
    $value = strtolower($value);
    $value = preg_replace('/\s+/', ' ', $value);
    return $value;
}

/* Normalize unit aliases */
function normalizeUnit($unit) {
    $unit = normalizeText($unit);
    $unit = str_replace(['.', '-', '_'], '', $unit);

    $map = [
        'kgs' => 'kg',
        'kilogram' => 'kg',
        'kilograms' => 'kg',
        'kg' => 'kg',

        'g' => 'gm',
        'gram' => 'gm',
        'grams' => 'gm',
        'gm' => 'gm',
        'gms' => 'gm',

        'ml' => 'ml',
        'milliliter' => 'ml',
        'milliliters' => 'ml',

        'l' => 'litre',
        'ltr' => 'litre',
        'liter' => 'litre',
        'liters' => 'litre',
        'litre' => 'litre',
        'litres' => 'litre',

        'piece' => 'pc',
        'pieces' => 'pc',
        'pcs' => 'pc',
        'pc' => 'pc',

        'pound' => 'pound',
        'pounds' => 'pound',
        'lb' => 'pound',
        'lbs' => 'pound',

        'dozen' => 'dozen',
        'packet' => 'packet',
        'packets' => 'packet',
        'pack' => 'pack',
        'box' => 'box',
        'boxes' => 'box'
    ];

    return $map[$unit] ?? $unit;
}

/* Normalize variant/size */
function normalizeVariant($variant) {
    $variant = trim((string)$variant);
    $variant = strtolower($variant);
    $variant = preg_replace('/\s+/', '', $variant);
    return $variant;
}

/* SKU part */
function skuPart($value) {
    $value = strtoupper((string)$value);
    $value = preg_replace('/[^A-Z0-9]/', '', $value);
    return $value;
}

/* Generate stable SKU without ID */
function generateSku($product_name, $brand, $variant_size, $unit) {
    $productPart = skuPart($product_name);
    $brandPart = skuPart($brand);
    $variantPart = skuPart($variant_size);
    $unitPart = skuPart($unit);

    if ($variantPart !== "") {
        return $productPart . "-" . $brandPart . "-" . $variantPart . $unitPart;
    }

    return $productPart . "-" . $brandPart . "-" . $unitPart;
}

/* Detect size/unit inside product name */
function productNameHasSizeUnit($product_name) {
    $name = strtolower((string)$product_name);

    $pattern = '/\b\d+(\.\d+)?\s*(kg|kgs|kilogram|kilograms|g|gm|gms|gram|grams|ml|l|ltr|liter|litre|liters|litres|pc|pcs|piece|pieces|pound|pounds|lb|lbs)\b/i';

    return preg_match($pattern, $name) === 1;
}

/* FETCH ACTIVE CATEGORIES */
$categories = [];
$cat_res = mysqli_query($conn, "SELECT id, category_name FROM product_categories WHERE status = 'Active' ORDER BY category_name ASC");
if ($cat_res) {
    while ($r = mysqli_fetch_assoc($cat_res)) {
        $categories[] = $r;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $category_id        = trim($_POST["category_id"] ?? "");
    $subcategory_id     = trim($_POST["subcategory_id"] ?? "");
    $product_name_raw   = trim($_POST["product_name"] ?? "");
    $brand_raw          = trim($_POST["brand"] ?? "");
    $variant_raw        = trim($_POST["variant_size"] ?? "");
    $unit_raw           = trim($_POST["unit"] ?? "");
    $status             = trim($_POST["status"] ?? "Active");
    $reorder_threshold  = trim($_POST["reorder_threshold"] ?? "0");

    $product_name      = normalizeText($product_name_raw);
    $brand             = normalizeText($brand_raw);
    $variant_size      = normalizeVariant($variant_raw);
    $unit              = normalizeUnit($unit_raw);

    if ($category_id === "" || $subcategory_id === "" || $product_name === "" || $brand === "" || $unit === "") {
        $error_message = "Please fill up all required fields.";
    }

    if ($error_message === "" && !is_numeric($category_id)) {
        $error_message = "Please select a valid category.";
    }

    if ($error_message === "" && !is_numeric($subcategory_id)) {
        $error_message = "Please select a valid subcategory.";
    }

    if ($error_message === "" && productNameHasSizeUnit($product_name_raw)) {
        $error_message = "Do not include size or unit in product name. Example: write Product Name = rice, Variant/Size = 5, Unit = kg.";
    }

    if ($error_message === "" && $reorder_threshold !== "" && !is_numeric($reorder_threshold)) {
        $error_message = "Reorder threshold must be a valid number.";
    }

    if ($error_message === "") {
        $subcat_val = (int)$subcategory_id;
        $reorder_val = ($reorder_threshold === "") ? 0 : (float)$reorder_threshold;
        $final_sku = generateSku($product_name, $brand, $variant_size, $unit);

        /*
            Product identity:
            product_name + brand + variant_size + unit

            Same identity = same product.
            Add stock instead of creating duplicate product.
        */
        $check_sql = "
            SELECT id, sku_code
            FROM products
            WHERE product_name = ?
              AND brand = ?
              AND variant_size = ?
              AND unit = ?
            LIMIT 1
        ";

        $check_stmt = mysqli_prepare($conn, $check_sql);

        if ($check_stmt) {
            mysqli_stmt_bind_param($check_stmt, "ssss", $product_name, $brand, $variant_size, $unit);
            mysqli_stmt_execute($check_stmt);
            mysqli_stmt_store_result($check_stmt);

            if (mysqli_stmt_num_rows($check_stmt) > 0) {
                $error_message = "This product already exists. Add stock to the existing product instead.";
            }

            mysqli_stmt_close($check_stmt);
        } else {
            $error_message = "Duplicate check failed.";
        }
    }

    if ($error_message === "") {
        mysqli_begin_transaction($conn);

        try {
            $insert_sql = "
                INSERT INTO products 
                (
                    product_name,
                    sku_code,
                    category_id,
                    subcategory_id,
                    brand,
                    variant_size,
                    unit,
                    status,
                    reorder_threshold,
                    description
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)
            ";

            $insert_stmt = mysqli_prepare($conn, $insert_sql);

            if (!$insert_stmt) {
                throw new Exception("Insert preparation failed: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $insert_stmt,
                "ssiissssd",
                $product_name,
                $final_sku,
                $category_id,
                $subcat_val,
                $brand,
                $variant_size,
                $unit,
                $status,
                $reorder_val
            );

            if (!mysqli_stmt_execute($insert_stmt)) {
                throw new Exception("Insert failed: " . mysqli_stmt_error($insert_stmt));
            }

            mysqli_stmt_close($insert_stmt);

            mysqli_commit($conn);
            header("Location: product-management.php?success=added");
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
    <title>Add Product</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/product-management.css?v=24">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content product-page">

            <?php if (!empty($error_message)) { ?>
                <div class="alert alert-danger mb-4">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php } ?>

            <div class="add-product-modal">
                <div class="modal-dialog modal-dialog-centered modal-lg" style="max-width: 900px; margin: 0 auto;">
                    <div class="modal-content management-panel p-0 border-0">
                        <div class="modal-header no-close-header border-bottom border-dark">
                            <h5 class="modal-title text-light">Add New Product</h5>
                        </div>

                        <form method="POST" action="" autocomplete="off">
                            <div class="modal-body p-4">
                                <div class="row g-4">

                                    <div class="col-md-6">
                                        <label class="form-label text-light">
                                            Category <span class="text-danger">*</span>
                                        </label>
                                        <select name="category_id" id="category_id" class="premium-select" required>
                                            <option value="">Select category</option>
                                            <?php foreach ($categories as $c) { ?>
                                                <option value="<?php echo $c['id']; ?>" <?php echo (($_POST['category_id'] ?? '') == $c['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($c['category_name']); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">
                                            Subcategory <span class="text-danger">*</span>
                                        </label>
                                        <select name="subcategory_id" id="subcategory_id" class="premium-select" required>
                                            <option value="">Select category first</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">
                                            Product Name <span class="text-danger">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            name="product_name"
                                            class="premium-form-control"
                                            placeholder="e.g. rice"
                                            value="<?php echo htmlspecialchars($_POST['product_name'] ?? ''); ?>"
                                            required
                                        >
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">
                                            Brand <span class="text-danger">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            name="brand"
                                            class="premium-form-control"
                                            placeholder="e.g. pran"
                                            value="<?php echo htmlspecialchars($_POST['brand'] ?? ''); ?>"
                                            required
                                        >
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">
                                            Variant / Size <span class="text-secondary">(Optional)</span>
                                        </label>
                                        <input
                                            type="text"
                                            name="variant_size"
                                            class="premium-form-control"
                                            placeholder="e.g. 5, 10, 500, 140"
                                            value="<?php echo htmlspecialchars($_POST['variant_size'] ?? ''); ?>"
                                        >
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">
                                            Unit <span class="text-danger">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            name="unit"
                                            class="premium-form-control"
                                            placeholder="e.g. kg, gm, ml, litre, pc, pound"
                                            value="<?php echo htmlspecialchars($_POST['unit'] ?? ''); ?>"
                                            required
                                        >
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">Reorder Threshold</label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            name="reorder_threshold"
                                            class="premium-form-control"
                                            placeholder="e.g. 10"
                                            value="<?php echo htmlspecialchars($_POST['reorder_threshold'] ?? ''); ?>"
                                        >
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-light">Status</label>
                                        <select name="status" class="premium-select">
                                            <option value="Active" <?php echo (($_POST['status'] ?? 'Active') == 'Active') ? 'selected' : ''; ?>>
                                                Active
                                            </option>
                                            <option value="Inactive" <?php echo (($_POST['status'] ?? '') == 'Inactive') ? 'selected' : ''; ?>>
                                                Inactive
                                            </option>
                                        </select>
                                    </div>

                                </div>
                            </div>

                            <div class="modal-footer border-top border-dark p-4">
                                <a href="product-management.php" class="btn btn-cancel" style="background: transparent; color: #F8FAFC; border: 1px solid #2C3A5F; height:52px; display:inline-flex; align-items:center; border-radius:12px; padding:0 24px;">
                                    Cancel
                                </a>
                                <button type="submit" class="btn add-product-btn" style="width: auto;">
                                    Save Product
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/product-management.js?v=21"></script>

<script>
    const initialCategory = "<?php echo $_POST['category_id'] ?? ''; ?>";
    const initialSubcategory = "<?php echo $_POST['subcategory_id'] ?? ''; ?>";

    if (initialCategory) {
        window.initialSubcategoryId = initialSubcategory;
    }
</script>

</body>
</html>