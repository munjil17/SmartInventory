<?php
$activePage = 'categories';
$pageTitle = 'Category Management';
$pageParent = 'Product Management';
$pageChild = 'Categories';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

$success_message = "";
$error_message = "";

if (isset($_GET["success"])) {
    if ($_GET["success"] === "cat_added") $success_message = "Category added successfully.";
    if ($_GET["success"] === "cat_updated") $success_message = "Category updated successfully.";
    if ($_GET["success"] === "cat_deleted") $success_message = "Category deleted successfully.";
    if ($_GET["success"] === "sub_added") $success_message = "Subcategory added successfully.";
    if ($_GET["success"] === "sub_updated") $success_message = "Subcategory updated successfully.";
    if ($_GET["success"] === "sub_deleted") $success_message = "Subcategory deleted successfully.";
}

if (isset($_GET["error"])) {
    if ($_GET["error"] === "cat_exists") $error_message = "Category name already exists.";
    if ($_GET["error"] === "sub_exists") $error_message = "Subcategory name already exists under this category.";
    if ($_GET["error"] === "cat_in_use") $error_message = "Category has connected products and was marked Inactive instead of deleted.";
    if ($_GET["error"] === "sub_in_use") $error_message = "Subcategory has connected products and was marked Inactive instead of deleted.";
    if ($_GET["error"] === "query_failed") $error_message = "Database query failed.";
}

/* HANDLE POST ACTIONS */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"])) {
    $action = $_POST["action"];
    
    // ADD CATEGORY
    if ($action === "add_category") {
        $category_name = trim($_POST["category_name"] ?? "");
        $status = trim($_POST["status"] ?? "Active");
        
        if ($category_name !== "") {
            $check_sql = "SELECT id FROM product_categories WHERE category_name = ?";
            $check_stmt = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($check_stmt, "s", $category_name);
            mysqli_stmt_execute($check_stmt);
            $check_res = mysqli_stmt_get_result($check_stmt);
            
            if (mysqli_num_rows($check_res) > 0) {
                header("Location: category-management.php?error=cat_exists");
                exit;
            }
            
            $insert_sql = "INSERT INTO product_categories (category_name, status) VALUES (?, ?)";
            $insert_stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($insert_stmt, "ss", $category_name, $status);
            if (mysqli_stmt_execute($insert_stmt)) {
                header("Location: category-management.php?success=cat_added");
            } else {
                header("Location: category-management.php?error=query_failed");
            }
            exit;
        }
    }
    
    // EDIT CATEGORY
    if ($action === "edit_category") {
        $id = (int)$_POST["id"];
        $category_name = trim($_POST["category_name"] ?? "");
        $status = trim($_POST["status"] ?? "Active");
        
        if ($category_name !== "" && $id > 0) {
            $check_sql = "SELECT id FROM product_categories WHERE category_name = ? AND id != ?";
            $check_stmt = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($check_stmt, "si", $category_name, $id);
            mysqli_stmt_execute($check_stmt);
            if (mysqli_num_rows(mysqli_stmt_get_result($check_stmt)) > 0) {
                header("Location: category-management.php?error=cat_exists");
                exit;
            }
            
            $update_sql = "UPDATE product_categories SET category_name = ?, status = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($update_stmt, "ssi", $category_name, $status, $id);
            if (mysqli_stmt_execute($update_stmt)) {
                header("Location: category-management.php?success=cat_updated");
            } else {
                header("Location: category-management.php?error=query_failed");
            }
            exit;
        }
    }
    
    // DELETE CATEGORY
    if ($action === "delete_category") {
        $id = (int)$_POST["id"];
        if ($id > 0) {
            // Check if products exist
            $prod_check = "SELECT id FROM products WHERE category_id = ?";
            $stmt = mysqli_prepare($conn, $prod_check);
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
                // Soft delete
                $update = "UPDATE product_categories SET status = 'Inactive' WHERE id = ?";
                $ustmt = mysqli_prepare($conn, $update);
                mysqli_stmt_bind_param($ustmt, "i", $id);
                mysqli_stmt_execute($ustmt);
                header("Location: category-management.php?error=cat_in_use");
            } else {
                // Hard delete
                $del = "DELETE FROM product_categories WHERE id = ?";
                $dstmt = mysqli_prepare($conn, $del);
                mysqli_stmt_bind_param($dstmt, "i", $id);
                mysqli_stmt_execute($dstmt);
                header("Location: category-management.php?success=cat_deleted");
            }
            exit;
        }
    }
    
    // ADD SUBCATEGORY
    if ($action === "add_subcategory") {
        $category_id = (int)$_POST["category_id"];
        $subcategory_name = trim($_POST["subcategory_name"] ?? "");
        $status = trim($_POST["status"] ?? "Active");
        
        if ($category_id > 0 && $subcategory_name !== "") {
            $check_sql = "SELECT id FROM product_subcategories WHERE category_id = ? AND subcategory_name = ?";
            $check_stmt = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($check_stmt, "is", $category_id, $subcategory_name);
            mysqli_stmt_execute($check_stmt);
            if (mysqli_num_rows(mysqli_stmt_get_result($check_stmt)) > 0) {
                header("Location: category-management.php?error=sub_exists");
                exit;
            }
            
            $insert_sql = "INSERT INTO product_subcategories (category_id, subcategory_name, status) VALUES (?, ?, ?)";
            $insert_stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($insert_stmt, "iss", $category_id, $subcategory_name, $status);
            if (mysqli_stmt_execute($insert_stmt)) {
                header("Location: category-management.php?success=sub_added");
            } else {
                header("Location: category-management.php?error=query_failed");
            }
            exit;
        }
    }
    
    // EDIT SUBCATEGORY
    if ($action === "edit_subcategory") {
        $id = (int)$_POST["id"];
        $category_id = (int)$_POST["category_id"];
        $subcategory_name = trim($_POST["subcategory_name"] ?? "");
        $status = trim($_POST["status"] ?? "Active");
        
        if ($id > 0 && $category_id > 0 && $subcategory_name !== "") {
            $check_sql = "SELECT id FROM product_subcategories WHERE category_id = ? AND subcategory_name = ? AND id != ?";
            $check_stmt = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($check_stmt, "isi", $category_id, $subcategory_name, $id);
            mysqli_stmt_execute($check_stmt);
            if (mysqli_num_rows(mysqli_stmt_get_result($check_stmt)) > 0) {
                header("Location: category-management.php?error=sub_exists");
                exit;
            }
            
            $update_sql = "UPDATE product_subcategories SET category_id = ?, subcategory_name = ?, status = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($update_stmt, "issi", $category_id, $subcategory_name, $status, $id);
            if (mysqli_stmt_execute($update_stmt)) {
                header("Location: category-management.php?success=sub_updated");
            } else {
                header("Location: category-management.php?error=query_failed");
            }
            exit;
        }
    }
    
    // DELETE SUBCATEGORY
    if ($action === "delete_subcategory") {
        $id = (int)$_POST["id"];
        if ($id > 0) {
            $prod_check = "SELECT id FROM products WHERE subcategory_id = ?";
            $stmt = mysqli_prepare($conn, $prod_check);
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
                $update = "UPDATE product_subcategories SET status = 'Inactive' WHERE id = ?";
                $ustmt = mysqli_prepare($conn, $update);
                mysqli_stmt_bind_param($ustmt, "i", $id);
                mysqli_stmt_execute($ustmt);
                header("Location: category-management.php?error=sub_in_use");
            } else {
                $del = "DELETE FROM product_subcategories WHERE id = ?";
                $dstmt = mysqli_prepare($conn, $del);
                mysqli_stmt_bind_param($dstmt, "i", $id);
                mysqli_stmt_execute($dstmt);
                header("Location: category-management.php?success=sub_deleted");
            }
            exit;
        }
    }
}

/* KPI DATA */
$kpi_cats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t, SUM(CASE WHEN status='Active' THEN 1 ELSE 0 END) as a FROM product_categories"));
$kpi_subs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t, SUM(CASE WHEN status='Inactive' THEN 1 ELSE 0 END) as i FROM product_subcategories"));
$inactive_cats = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as i FROM product_categories WHERE status='Inactive'"))['i'];

$total_categories = (int)($kpi_cats['t'] ?? 0);
$active_categories = (int)($kpi_cats['a'] ?? 0);
$total_subcategories = (int)($kpi_subs['t'] ?? 0);
$inactive_items = (int)($kpi_subs['i'] ?? 0) + $inactive_cats;

/* FETCH CATEGORIES */
$categories = [];
$cat_res = mysqli_query($conn, "SELECT c.*, (SELECT COUNT(*) FROM product_subcategories sc WHERE sc.category_id = c.id) as sub_count FROM product_categories c ORDER BY c.category_name ASC");
if ($cat_res) {
    while ($r = mysqli_fetch_assoc($cat_res)) {
        $categories[] = $r;
    }
}

/* FETCH SUBCATEGORIES */
$subcategories = [];
$sub_res = mysqli_query($conn, "SELECT sc.*, c.category_name FROM product_subcategories sc LEFT JOIN product_categories c ON sc.category_id = c.id ORDER BY c.category_name ASC, sc.subcategory_name ASC");
if ($sub_res) {
    while ($r = mysqli_fetch_assoc($sub_res)) {
        $subcategories[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/category-management.css?v=5">
    <style>
        .nav-tabs {
            border-bottom: 1px solid var(--border-color);
            margin-top: 24px;
        }
        .nav-tabs .nav-link {
            color: var(--text-secondary);
            border: none;
            border-bottom: 2px solid transparent;
            font-weight: 600;
            padding: 12px 24px;
            background: transparent;
        }
        .nav-tabs .nav-link:hover {
            color: #fff;
        }
        .nav-tabs .nav-link.active {
            color: #22d3ee;
            border-bottom-color: #22d3ee;
            background: transparent;
        }
        .tab-content {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-top: none;
            border-radius: 0 0 18px 18px;
            overflow: hidden;
        }
        .add-category-btn, .add-subcategory-btn {
            height: 52px;
            border: none;
            border-radius: 12px;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            padding: 0 18px;
            white-space: nowrap;
            text-decoration: none;
        }
        .add-category-btn { background: linear-gradient(90deg, #24dcc5, #3c8df4); }
        .add-subcategory-btn { background: linear-gradient(90deg, #24dcc5, #3c8df4); }
    </style>
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>
    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>
        <div class="dashboard-content product-page">
            
            <?php if (!empty($success_message)) { ?>
                <div class="alert alert-success mb-4"><?php echo htmlspecialchars($success_message); ?></div>
            <?php } ?>
            <?php if (!empty($error_message)) { ?>
                <div class="alert alert-danger mb-4"><?php echo htmlspecialchars($error_message); ?></div>
            <?php } ?>

            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-4 product-kpi-row">
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon purple-icon"><i class="bi bi-tags"></i></div>
                        </div>
                        <div class="kpi-info">
                            <h5>Total Categories</h5>
                            <h2><?php echo $total_categories; ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon success-icon"><i class="bi bi-check-circle"></i></div>
                        </div>
                        <div class="kpi-info">
                            <h5>Active Categories</h5>
                            <h2><?php echo $active_categories; ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon" style="background: rgba(32,199,232,.14); color: #22d3ee;"><i class="bi bi-diagram-2"></i></div>
                        </div>
                        <div class="kpi-info">
                            <h5>Total Subcategories</h5>
                            <h2><?php echo $total_subcategories; ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon danger-icon"><i class="bi bi-x-circle"></i></div>
                        </div>
                        <div class="kpi-info">
                            <h5>Inactive Items</h5>
                            <h2><?php echo $inactive_items; ?></h2>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABS -->
            <ul class="nav nav-tabs" id="myTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="category-tab" data-bs-toggle="tab" data-bs-target="#category-pane" type="button" role="tab">Categories</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="subcategory-tab" data-bs-toggle="tab" data-bs-target="#subcategory-pane" type="button" role="tab">Subcategories</button>
                </li>
            </ul>

            <div class="tab-content" id="myTabContent">
                
                <!-- CATEGORIES PANE -->
                <div class="tab-pane fade show active" id="category-pane" role="tabpanel" tabindex="0">
                    <div class="product-toolbar row g-3 align-items-center m-0">
                        <div class="col-12 col-md-8">
                            <div class="product-search-box w-100" style="max-width: 100%;">
                                <i class="bi bi-search"></i>
                                <input type="text" id="catSearch" placeholder="Search categories...">
                            </div>
                        </div>
                        <div class="col-12 col-md-4 text-end">
                            <button class="add-category-btn w-100" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                                <i class="bi bi-plus-lg"></i> Add Category
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table product-table align-middle mb-0" id="catTable">
                            <thead>
                                <tr>
                                    <th>CATEGORY NAME</th>
                                    <th>SUBCATEGORIES</th>
                                    <th>CREATED AT</th>
                                    <th>STATUS</th>
                                    <th>ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat) { 
                                    $sClass = ($cat['status']==='Active') ? 'active-badge' : 'inactive-badge';
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($cat['category_name']); ?></strong></td>
                                    <td><?php echo (int)$cat['sub_count']; ?> items</td>
                                    <td><?php echo date("d M, Y", strtotime($cat['created_at'])); ?></td>
                                    <td><span class="status-badge <?php echo $sClass; ?>"><?php echo $cat['status']; ?></span></td>
                                    <td class="actions-column">
                                        <div class="action-btn-group">
                                            <button class="icon-action-btn edit-btn" onclick='editCategory(<?php echo json_encode($cat); ?>)'>
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <form action="" method="POST" onsubmit="return confirm('Delete this category?');" class="d-inline">
                                                <input type="hidden" name="action" value="delete_category">
                                                <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                                <button type="submit" class="icon-action-btn delete-btn"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- SUBCATEGORIES PANE -->
                <div class="tab-pane fade" id="subcategory-pane" role="tabpanel" tabindex="0">
                    <div class="product-toolbar row g-3 align-items-center m-0">
                        <div class="col-12 col-md-8">
                            <div class="product-search-box w-100" style="max-width: 100%;">
                                <i class="bi bi-search"></i>
                                <input type="text" id="subSearch" placeholder="Search subcategories...">
                            </div>
                        </div>
                        <div class="col-12 col-md-4 text-end">
                            <button class="add-subcategory-btn w-100" data-bs-toggle="modal" data-bs-target="#addSubcategoryModal">
                                <i class="bi bi-plus-lg"></i> Add Subcategory
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table product-table align-middle mb-0" id="subTable">
                            <thead>
                                <tr>
                                    <th>SUBCATEGORY NAME</th>
                                    <th>PARENT CATEGORY</th>
                                    <th>CREATED AT</th>
                                    <th>STATUS</th>
                                    <th>ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subcategories as $sub) { 
                                    $sClass = ($sub['status']==='Active') ? 'active-badge' : 'inactive-badge';
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($sub['subcategory_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($sub['category_name']); ?></td>
                                    <td><?php echo date("d M, Y", strtotime($sub['created_at'])); ?></td>
                                    <td><span class="status-badge <?php echo $sClass; ?>"><?php echo $sub['status']; ?></span></td>
                                    <td class="actions-column">
                                        <div class="action-btn-group">
                                            <button class="icon-action-btn edit-btn" onclick='editSubcategory(<?php echo json_encode($sub); ?>)'>
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <form action="" method="POST" onsubmit="return confirm('Delete this subcategory?');" class="d-inline">
                                                <input type="hidden" name="action" value="delete_subcategory">
                                                <input type="hidden" name="id" value="<?php echo $sub['id']; ?>">
                                                <button type="submit" class="icon-action-btn delete-btn"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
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
</div>

<!-- ADD CATEGORY MODAL -->
<div class="modal fade add-product-modal" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <input type="hidden" name="action" value="add_category">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Category Name <span class="required-star">*</span></label>
                        <input type="text" name="category_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status <span class="required-star">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-save">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT CATEGORY MODAL -->
<div class="modal fade add-product-modal" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <input type="hidden" name="action" value="edit_category">
                <input type="hidden" name="id" id="edit_cat_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Category Name <span class="required-star">*</span></label>
                        <input type="text" name="category_name" id="edit_cat_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status <span class="required-star">*</span></label>
                        <select name="status" id="edit_cat_status" class="form-select" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-save">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ADD SUBCATEGORY MODAL -->
<div class="modal fade add-product-modal" id="addSubcategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Subcategory</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <input type="hidden" name="action" value="add_subcategory">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Parent Category <span class="required-star">*</span></label>
                        <select name="category_id" class="form-select" required>
                            <option value="">Select Category</option>
                            <?php foreach($categories as $c) { if($c['status'] === 'Active') { ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['category_name']); ?></option>
                            <?php }} ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subcategory Name <span class="required-star">*</span></label>
                        <input type="text" name="subcategory_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status <span class="required-star">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-save">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT SUBCATEGORY MODAL -->
<div class="modal fade add-product-modal" id="editSubcategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Subcategory</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <input type="hidden" name="action" value="edit_subcategory">
                <input type="hidden" name="id" id="edit_sub_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Parent Category <span class="required-star">*</span></label>
                        <select name="category_id" id="edit_sub_cat" class="form-select" required>
                            <option value="">Select Category</option>
                            <?php foreach($categories as $c) { ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['category_name']); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subcategory Name <span class="required-star">*</span></label>
                        <input type="text" name="subcategory_name" id="edit_sub_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status <span class="required-star">*</span></label>
                        <select name="status" id="edit_sub_status" class="form-select" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-save">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/product-management.js?v=20"></script>
<script>
    function editCategory(cat) {
        document.getElementById('edit_cat_id').value = cat.id;
        document.getElementById('edit_cat_name').value = cat.category_name;
        document.getElementById('edit_cat_status').value = cat.status;
        var modal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
        modal.show();
    }
    
    function editSubcategory(sub) {
        document.getElementById('edit_sub_id').value = sub.id;
        document.getElementById('edit_sub_cat').value = sub.category_id;
        document.getElementById('edit_sub_name').value = sub.subcategory_name;
        document.getElementById('edit_sub_status').value = sub.status;
        var modal = new bootstrap.Modal(document.getElementById('editSubcategoryModal'));
        modal.show();
    }

    // Simple search filtering
    document.getElementById('catSearch').addEventListener('input', function(e) {
        const text = e.target.value.toLowerCase();
        const rows = document.querySelectorAll('#catTable tbody tr');
        rows.forEach(row => {
            const val = row.cells[0].innerText.toLowerCase();
            row.style.display = val.includes(text) ? '' : 'none';
        });
    });

    document.getElementById('subSearch').addEventListener('input', function(e) {
        const text = e.target.value.toLowerCase();
        const rows = document.querySelectorAll('#subTable tbody tr');
        rows.forEach(row => {
            const val = row.cells[0].innerText.toLowerCase();
            row.style.display = val.includes(text) ? '' : 'none';
        });
    });

    if (window.history.replaceState) {
        const cleanUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
        window.history.replaceState({}, document.title, cleanUrl);
    }
</script>

</body>
</html>
