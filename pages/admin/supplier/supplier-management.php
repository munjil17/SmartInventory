<?php
$activePage = 'suppliers';
$pageTitle = 'Supplier Management';
$pageParent = 'Management';
$pageChild = 'Suppliers';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

$success_message = "";
$error_message = "";

if (isset($_GET["success"])) {
    if ($_GET["success"] === "added") {
        $success_message = "Supplier added successfully.";
    } elseif ($_GET["success"] === "updated") {
        $success_message = "Supplier updated successfully.";
    } elseif ($_GET["success"] === "deleted") {
        $success_message = "Supplier deleted successfully.";
    }
}

if (isset($_GET["error"])) {
    if ($_GET["error"] === "not_found") {
        $error_message = "Supplier not found.";
    } elseif ($_GET["error"] === "delete_failed") {
        $error_message = "Failed to delete supplier.";
    } else {
        $error_message = "Something went wrong.";
    }
}

/*
  Current suppliers table does NOT have products_supplied column.
  So KPI + row products are shown as 0 items for now.
*/
$kpi_sql = "SELECT
                COUNT(*) AS total_suppliers,
                SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active_suppliers,
                COUNT(DISTINCT city) AS cities_covered
            FROM suppliers";
$kpi_result = mysqli_query($conn, $kpi_sql);
$kpi_data = mysqli_fetch_assoc($kpi_result);

$total_suppliers   = (int)($kpi_data["total_suppliers"] ?? 0);
$active_suppliers  = (int)($kpi_data["active_suppliers"] ?? 0);
$cities_covered    = (int)($kpi_data["cities_covered"] ?? 0);
$products_supplied = 0;

/* CITY FILTER */
$city_options = [];
$city_sql = "SELECT DISTINCT city FROM suppliers ORDER BY city ASC";
$city_result = mysqli_query($conn, $city_sql);

if ($city_result) {
    while ($city_row = mysqli_fetch_assoc($city_result)) {
        $city_options[] = $city_row["city"];
    }
}

/* SUPPLIER LIST */
$supplier_sql = "SELECT id, supplier_name, supplier_code, phone_number, email, address, city, status
                 FROM suppliers
                 ORDER BY id DESC";
$supplier_result = mysqli_query($conn, $supplier_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Management</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/supplier-management.css?v=5">
</head>
<body>

<div class="dashboard-layout">

    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">

        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content supplier-page">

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

            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-4 supplier-kpi-row">

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-truck"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Total Suppliers</h5>
                            <h2><?php echo $total_suppliers; ?></h2>
                            <p>Registered vendors</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon success-icon">
                                <i class="bi bi-truck"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Active Suppliers</h5>
                            <h2><?php echo $active_suppliers; ?></h2>
                            <p>Currently supplying</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-box-seam"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Products Supplied</h5>
                            <h2><?php echo $products_supplied; ?></h2>
                            <p>Total product types</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-geo-alt"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Cities Covered</h5>
                            <h2><?php echo $cities_covered; ?></h2>
                            <p>Geographic coverage</p>
                        </div>
                    </div>
                </div>

            </div>

            <div class="management-panel mt-4">

                <div class="table-toolbar">

                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="supplierSearch" placeholder="Search by supplier name, email, or phone...">
                    </div>

                    <div class="custom-select" style="width: 170px;">
                        <div class="custom-select-trigger">
                            <span>All Cities</span>
                            <i class="bi bi-chevron-down"></i>
                        </div>
                        <div class="custom-select-menu">
                            <div class="custom-select-option selected" data-value="all">All Cities</div>
                            <?php foreach ($city_options as $city) { ?>
                                <div class="custom-select-option" data-value="<?php echo strtolower(htmlspecialchars($city)); ?>">
                                    <?php echo htmlspecialchars($city); ?>
                                </div>
                            <?php } ?>
                        </div>
                        <input type="hidden" id="cityFilter" value="all">
                    </div>

                    <div class="custom-select" style="width: 150px;">
                        <div class="custom-select-trigger">
                            <span>All Status</span>
                            <i class="bi bi-chevron-down"></i>
                        </div>
                        <div class="custom-select-menu">
                            <div class="custom-select-option selected" data-value="all">All Status</div>
                            <div class="custom-select-option" data-value="active">Active</div>
                            <div class="custom-select-option" data-value="inactive">Inactive</div>
                        </div>
                        <input type="hidden" id="statusFilter" value="all">
                    </div>

                    <a href="add-supplier.php" class="add-supplier-btn text-decoration-none">
                        <i class="bi bi-plus-lg"></i>
                        Add Supplier
                    </a>

                </div>

                <div class="table-responsive supplier-table-wrap">
                    <table class="table supplier-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>SUPPLIER NAME</th>
                                <th>CONTACT</th>
                                <th>LOCATION</th>
                                <th>PRODUCTS</th>
                                <th>STATUS</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>

                        <tbody id="supplierTableBody">
                            <?php if ($supplier_result && mysqli_num_rows($supplier_result) > 0) { ?>
                                <?php while ($row = mysqli_fetch_assoc($supplier_result)) {
                                    $status_class = ($row["status"] === "Active") ? "active-badge" : "inactive-badge";
                                    $data_city = strtolower($row["city"]);
                                    $data_status = strtolower($row["status"]);
                                ?>
                                    <tr data-city="<?php echo htmlspecialchars($data_city); ?>" data-status="<?php echo htmlspecialchars($data_status); ?>">
                                        <td>
                                            <div class="supplier-name-cell">
                                                <div class="supplier-icon">
                                                    <i class="bi bi-truck"></i>
                                                </div>
                                                <div>
                                                    <h6><?php echo htmlspecialchars($row["supplier_name"]); ?></h6>
                                                    <p><?php echo htmlspecialchars($row["supplier_code"]); ?></p>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <div class="contact-cell">
                                                <p><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($row["email"]); ?></p>
                                                <p><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($row["phone_number"]); ?></p>
                                            </div>
                                        </td>

                                        <td>
                                            <div class="location-cell">
                                                <i class="bi bi-geo-alt"></i>
                                                <div>
                                                    <h6><?php echo htmlspecialchars($row["address"]); ?></h6>
                                                    <p><?php echo htmlspecialchars($row["city"]); ?></p>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <span class="products-text">
                                                <i class="bi bi-box-seam"></i>
                                                0 items
                                            </span>
                                        </td>

                                        <td>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo htmlspecialchars($row["status"]); ?>
                                            </span>
                                        </td>

                                        <td class="actions-column">
                                            <div class="action-btn-group">
                                                <a class="icon-action-btn edit-btn text-decoration-none" href="update-supplier.php?id=<?php echo (int)$row['id']; ?>">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>

                                                <form action="delete-supplier.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this supplier?');" class="d-inline m-0 p-0">
                                                    <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                                    <button type="submit" class="icon-action-btn delete-btn">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-light">No suppliers found.</td>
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
<script src="../../../js/admin/supplier-management.js"></script>

</body>
</html>