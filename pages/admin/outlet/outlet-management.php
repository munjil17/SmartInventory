<?php
$activePage = 'outlets';
$pageTitle = 'Outlet Management';
$pageParent = 'Management';
$pageChild = 'Outlets';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

$success_message = "";
$error_message = "";

/* =========================
   AJAX HANDLER: GET OUTLET DETAILS
========================= */
if (isset($_GET['action']) && $_GET['action'] === 'get_outlet_details') {
    header('Content-Type: application/json; charset=utf-8');
    @ini_set('display_errors', 0);
    error_reporting(0);
    
    $id = isset($_GET['outlet_id']) ? (int)$_GET['outlet_id'] : 0;
    if ($id <= 0) {
        echo json_encode(["success" => false, "message" => "Invalid outlet ID."]);
        exit;
    }
    
    // 1. Core Data
    $outlet_sql = "
        SELECT o.id, o.outlet_name, o.outlet_code, o.location_address, o.city, o.phone_number, o.email, o.manager_name, o.status, o.opening_date, o.created_at, COALESCE(NULLIF(TRIM(o.manager_name), ''), e.full_name, 'Not Assigned') AS display_manager
        FROM outlets o
        LEFT JOIN employees e ON o.emp_code = e.emp_code
        WHERE o.id = ? LIMIT 1
    ";
    $stmt = mysqli_prepare($conn, $outlet_sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $outlet = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    
    if (!$outlet) {
        echo json_encode(["success" => false, "message" => "Outlet not found."]);
        exit;
    }
    
    // 2. Products Count & Low Stock (using outlet_products)
    $total_products = 0;
    $low_stock = 0;
    $prod_stmt = mysqli_prepare($conn, "
        SELECT COUNT(op.product_id) AS total_products, SUM(CASE WHEN op.available_stock > 0 AND op.available_stock <= op.reorder_threshold THEN 1 ELSE 0 END) AS low_count
        FROM outlet_products op
        WHERE op.outlet_id = ?
    ");
    if ($prod_stmt) {
        mysqli_stmt_bind_param($prod_stmt, "i", $id);
        mysqli_stmt_execute($prod_stmt);
        $prod_row = mysqli_fetch_assoc(mysqli_stmt_get_result($prod_stmt));
        mysqli_stmt_close($prod_stmt);
        $total_products = (int)($prod_row['total_products'] ?? 0);
        $low_stock = (int)($prod_row['low_count'] ?? 0);
    }
    
    // 3. Revenue / Sales (using sales_invoices)
    $total_revenue = 0.0;
    $weekly_sales = 0.0;
    $total_trans = 0;
    $avg_order = 0.0;
    $this_week_invoices = 0;
    
    $sales_stmt = mysqli_prepare($conn, "
        SELECT 
            COALESCE(SUM(total_amount), 0) AS total_rev,
            COUNT(invoice_id) AS total_trans,
            COALESCE(SUM(CASE WHEN invoice_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN total_amount ELSE 0 END), 0) AS weekly_rev,
            SUM(CASE WHEN YEARWEEK(invoice_date, 1) = YEARWEEK(CURDATE(), 1) THEN 1 ELSE 0 END) AS week_invoices
        FROM sales_invoices 
        WHERE outlet_id = ? AND invoice_status <> 'Cancelled'
    ");
    if ($sales_stmt) {
        mysqli_stmt_bind_param($sales_stmt, "i", $id);
        mysqli_stmt_execute($sales_stmt);
        $sales_row = mysqli_fetch_assoc(mysqli_stmt_get_result($sales_stmt));
        mysqli_stmt_close($sales_stmt);
        $total_revenue = (float)($sales_row['total_rev'] ?? 0);
        $total_trans = (int)($sales_row['total_trans'] ?? 0);
        $weekly_sales = (float)($sales_row['weekly_rev'] ?? 0);
        $this_week_invoices = (int)($sales_row['week_invoices'] ?? 0);
        $avg_order = $total_trans > 0 ? round($total_revenue / $total_trans, 2) : 0;
    }
    
    // 4. Discounted Items (using discounts mapping)
    $discounted_count = 0;
    $disc_stmt = mysqli_prepare($conn, "
        SELECT COUNT(DISTINCT dp.product_id) AS cnt
        FROM discounts d
        JOIN discount_products dp ON dp.discount_id = d.discount_id
        JOIN outlet_products op ON op.product_id = dp.product_id
        WHERE d.status = 'Active' 
        AND CURDATE() BETWEEN d.start_date AND d.end_date
        AND op.outlet_id = ?
    ");
    if ($disc_stmt) {
        mysqli_stmt_bind_param($disc_stmt, "i", $id);
        mysqli_stmt_execute($disc_stmt);
        $disc_row = mysqli_fetch_assoc(mysqli_stmt_get_result($disc_stmt));
        mysqli_stmt_close($disc_stmt);
        $discounted_count = (int)($disc_row['cnt'] ?? 0);
    }
    
    // 5. Inventory Tab (using outlet_products)
    $inventory = [];
    $inv_sql = "
        SELECT p.id, p.product_name, p.sku_code, pc.category_name, ps.subcategory_name, p.brand,
               op.available_stock AS quantity, op.reorder_threshold, op.buying_price_per_unit AS selling_price,
               op.total_stock_price, op.status
        FROM outlet_products op
        JOIN products p ON p.id = op.product_id
        LEFT JOIN product_categories pc ON pc.id = p.category_id
        LEFT JOIN product_subcategories ps ON ps.id = p.subcategory_id
        WHERE op.outlet_id = ?
        ORDER BY p.product_name ASC
    ";
    $inv_stmt = mysqli_prepare($conn, $inv_sql);
    if ($inv_stmt) {
        mysqli_stmt_bind_param($inv_stmt, "i", $id);
        mysqli_stmt_execute($inv_stmt);
        $inv_result = mysqli_stmt_get_result($inv_stmt);
        while ($row = mysqli_fetch_assoc($inv_result)) {
            $inventory[] = [
                "id"                => (int)$row['id'],
                "product_name"      => $row['product_name'],
                "sku_code"          => $row['sku_code'],
                "category_name"     => $row['category_name'] ?? 'Uncategorized',
                "selling_price"     => (float)$row['selling_price'],
                "quantity"          => (int)$row['quantity'],
                "reorder_threshold" => (int)$row['reorder_threshold'],
                "low_stock"         => ((int)$row['quantity'] <= (int)$row['reorder_threshold'] && (int)$row['quantity'] > 0),
                "out_of_stock"      => ((int)$row['quantity'] <= 0)
            ];
        }
        mysqli_stmt_close($inv_stmt);
    }
    
    echo json_encode([
        "success" => true,
        "outlet" => $outlet,
        "overview" => [
            "total_products" => $total_products,
            "total_revenue" => $total_revenue,
            "low_stock" => $low_stock,
            "discounted_items" => $discounted_count
        ],
        "inventory" => $inventory,
        "performance" => [
            "weekly_sales" => $weekly_sales,
            "total_revenue" => $total_revenue,
            "total_transactions" => $total_trans,
            "avg_order_value" => $avg_order,
            "this_week_invoices" => $this_week_invoices
        ]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/* =========================
   FLASH MESSAGE
========================= */
if (isset($_GET["success"])) {
    if ($_GET["success"] === "added") {
        $success_message = "Outlet added successfully.";
    } elseif ($_GET["success"] === "updated") {
        $success_message = "Outlet updated successfully.";
    } elseif ($_GET["success"] === "deleted") {
        $success_message = "Outlet deleted successfully.";
    } elseif ($_GET["success"] === "deactivated") {
        $success_message = "Outlet has connected records, so it was set to Inactive instead of deleted.";
    }
}

if (isset($_GET["error"])) {
    if ($_GET["error"] === "not_found") {
        $error_message = "Outlet not found.";
    } elseif ($_GET["error"] === "delete_failed") {
        $error_message = "Failed to delete outlet.";
    } elseif ($_GET["error"] === "connected_records") {
        $error_message = "This outlet cannot be deleted because it is connected with other records.";
    } else {
        $error_message = "Something went wrong.";
    }
}

/* =========================
   KPI QUERY
========================= */
$kpi_sql = "SELECT COUNT(*) AS total_outlets FROM outlets";
$kpi_result = mysqli_query($conn, $kpi_sql);
$kpi_data = mysqli_fetch_assoc($kpi_result);
$total_outlets = (int)($kpi_data["total_outlets"] ?? 0);

$prod_sql = "SELECT COUNT(*) AS total_products FROM products";
$prod_result = mysqli_query($conn, $prod_sql);
$prod_data = mysqli_fetch_assoc($prod_result);
$total_products = (int)($prod_data["total_products"] ?? 0);

$alert_sql = "SELECT COUNT(*) as alerts FROM products WHERE available_stock > 0 AND available_stock <= reorder_threshold";
$alert_result = mysqli_query($conn, $alert_sql);
$stock_alerts = (int)(mysqli_fetch_assoc($alert_result)["alerts"] ?? 0);

$rev_sql = "SELECT SUM(total_amount) as rev FROM sales_invoices WHERE invoice_status <> 'Cancelled'";
$rev_result = mysqli_query($conn, $rev_sql);
$total_revenue = "৳" . number_format((float)(mysqli_fetch_assoc($rev_result)["rev"] ?? 0), 2);

$disc_sql = "SELECT COUNT(DISTINCT product_id) as disc FROM discount_products dp JOIN discounts d ON d.discount_id = dp.discount_id WHERE d.status = 'Active' AND CURDATE() BETWEEN d.start_date AND d.end_date";
$disc_result = mysqli_query($conn, $disc_sql);
$discounted_items = (int)(mysqli_fetch_assoc($disc_result)["disc"] ?? 0);

/* =========================
   FILTER LOGIC
========================= */
$statusFilter = $_GET['status'] ?? '';
$cityFilter = $_GET['city'] ?? 'all';
$searchFilter = trim($_GET['search'] ?? '');

$allowedStatusFilters = ['', 'Active', 'Inactive', 'Closed'];
if (!in_array($statusFilter, $allowedStatusFilters)) {
    $statusFilter = '';
}

$where_clauses = ["1=1"];
$params = [];
$types = "";

if ($statusFilter !== '') {
    $where_clauses[] = "o.status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

if ($cityFilter !== '' && $cityFilter !== 'all') {
    $where_clauses[] = "o.city = ?";
    $params[] = $cityFilter;
    $types .= "s";
}

if ($searchFilter !== '') {
    $where_clauses[] = "(o.outlet_name LIKE ? OR o.location_address LIKE ? OR o.city LIKE ? OR e.full_name LIKE ?)";
    $search_term = "%" . $searchFilter . "%";
    array_push($params, $search_term, $search_term, $search_term, $search_term);
    $types .= "ssss";
}

$where_sql = implode(" AND ", $where_clauses);

/* =========================
   OUTLET LIST QUERY
========================= */
$outlet_sql = "SELECT 
                    o.id,
                    o.outlet_name,
                    o.outlet_code,
                    o.location_address,
                    o.city,
                    e.full_name AS manager_name,
                    o.status,
                    COALESCE(op_data.product_count, 0) AS product_count,
                    COALESCE(op_data.low_stock_count, 0) AS low_stock_count,
                    COALESCE(si_data.revenue, 0) AS revenue
               FROM outlets o
               LEFT JOIN employees e ON o.emp_code = e.emp_code
               LEFT JOIN (
                   SELECT outlet_id, COUNT(product_id) AS product_count, 
                          SUM(CASE WHEN available_stock > 0 AND available_stock <= reorder_threshold THEN 1 ELSE 0 END) AS low_stock_count
                   FROM outlet_products GROUP BY outlet_id
               ) op_data ON op_data.outlet_id = o.id
               LEFT JOIN (
                   SELECT outlet_id, SUM(total_amount) AS revenue 
                   FROM sales_invoices WHERE invoice_status <> 'Cancelled' GROUP BY outlet_id
               ) si_data ON si_data.outlet_id = o.id
               WHERE $where_sql
               ORDER BY o.id DESC";

$outlet_stmt = mysqli_prepare($conn, $outlet_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($outlet_stmt, $types, ...$params);
}
mysqli_stmt_execute($outlet_stmt);
$outlet_result = mysqli_stmt_get_result($outlet_stmt);

/* =========================
   CITY DROPDOWN QUERY
========================= */
$city_sql = "SELECT DISTINCT city FROM outlets WHERE city IS NOT NULL AND city != '' ORDER BY city ASC";
$city_result = mysqli_query($conn, $city_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Outlet Management</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/outlet-management.css?v=9">
</head>

<body>

<div class="dashboard-layout">

    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">

        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content outlet-page">

            <?php if (!empty($success_message)) { ?>
                <div class="alert alert-success mb-4"><?php echo $success_message; ?></div>
                <script>
                    if (window.history.replaceState) {
                        const cleanUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
                        window.history.replaceState({}, document.title, cleanUrl);
                    }
                </script>
            <?php } ?>

            <?php if (!empty($error_message)) { ?>
                <div class="alert alert-danger mb-4"><?php echo $error_message; ?></div>
                <script>
                    if (window.history.replaceState) {
                        const cleanUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
                        window.history.replaceState({}, document.title, cleanUrl);
                    }
                </script>
            <?php } ?>

            <!-- TOP KPI CARDS -->
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-4 outlet-kpi-row">

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-shop"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Total Outlets</h5>
                            <h2><?php echo $total_outlets; ?></h2>
                            <p>All branches</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-currency-dollar"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Total Revenue</h5>
                            <h2><?php echo $total_revenue; ?></h2>
                            <p>Not connected yet</p>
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
                            <h5>Total Products</h5>
                            <h2><?php echo $total_products; ?></h2>
                            <p>Not connected yet</p>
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
                            <h5>Stock Alerts</h5>
                            <h2><?php echo $stock_alerts; ?></h2>
                            <p>Not connected yet</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-percent"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Discounted Items</h5>
                            <h2><?php echo $discounted_items; ?></h2>
                            <p>Not connected yet</p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- TABLE PANEL -->
            <div class="management-panel mt-4">

                <form id="filterForm" method="GET" action="outlet-management.php" class="table-toolbar">

                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" name="search" id="outletSearch" value="<?php echo htmlspecialchars($searchFilter); ?>" placeholder="Search by outlet name, location, city, or manager...">
                    </div>

                    <select name="status" id="statusFilter" class="form-select toolbar-select" style="width: 150px; flex-shrink: 0;" onchange="this.form.submit()">
                        <option value="" <?php echo $statusFilter === '' ? 'selected' : ''; ?>>All Status</option>
                        <option value="Active" <?php echo $statusFilter === 'Active' ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo $statusFilter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="Closed" <?php echo $statusFilter === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                    </select>

                    <select name="city" id="cityFilter" class="form-select toolbar-select" style="width: 150px; flex-shrink: 0;" onchange="this.form.submit()">
                        <option value="all" <?php echo $cityFilter === 'all' ? 'selected' : ''; ?>>All Cities</option>
                        <?php if ($city_result && mysqli_num_rows($city_result) > 0) { ?>
                            <?php while ($city_row = mysqli_fetch_assoc($city_result)) { ?>
                                <option value="<?php echo htmlspecialchars($city_row['city']); ?>" <?php echo $cityFilter === $city_row['city'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($city_row['city']); ?>
                                </option>
                            <?php } ?>
                        <?php } ?>
                    </select>

                    <a href="add-outlet.php" class="add-outlet-btn text-decoration-none">
                        <i class="bi bi-plus-lg"></i>
                        Add Outlet
                    </a>

                </form>

                <div class="table-responsive outlet-table-wrap">
                    <table class="table outlet-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>OUTLET NAME</th>
                                <th>LOCATION</th>
                                <th>MANAGER</th>
                                <th>PRODUCTS</th>
                                <th>REVENUE</th>
                                <th>LOW STOCK</th>
                                <th>STATUS</th>
                                <th>VIEW DETAILS</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>

                        <tbody id="outletTableBody">
                            <?php if ($outlet_result && mysqli_num_rows($outlet_result) > 0) { ?>
                                <?php while ($row = mysqli_fetch_assoc($outlet_result)) { 
                                    if ($row["status"] === "Active") {
                                        $status_class = "active-badge";
                                    } elseif ($row["status"] === "Inactive") {
                                        $status_class = "inactive-badge";
                                    } else {
                                        $status_class = "closed-badge";
                                    }
                                    $data_status = strtolower($row["status"]);
                                ?>
                                    <tr data-status="<?php echo $data_status; ?>" data-city="<?php echo htmlspecialchars(strtolower($row["city"])); ?>">
                                        <td>
                                            <div class="outlet-name-cell">
                                                <div class="outlet-icon">
                                                    <i class="bi bi-shop"></i>
                                                </div>
                                                <div>
                                                    <h6><?php echo htmlspecialchars($row["outlet_name"]); ?></h6>
                                                    <p><?php echo htmlspecialchars($row["outlet_code"]); ?></p>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <div class="location-cell">
                                                <i class="bi bi-geo-alt"></i>
                                                <div>
                                                    <h6><?php echo htmlspecialchars($row["location_address"]); ?></h6>
                                                    <p><?php echo htmlspecialchars($row["city"]); ?></p>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <div class="manager-cell">
                                                <i class="bi bi-person"></i>
                                                <span><?php echo !empty($row["manager_name"]) ? htmlspecialchars($row["manager_name"]) : "Not Assigned"; ?></span>
                                            </div>
                                        </td>

                                        <td class="fw-medium"><?php echo (int)$row["product_count"]; ?></td>

                                        <td>
                                            <span class="revenue-text">
                                                <i class="bi bi-arrow-up-right"></i>
                                                ৳<?php echo number_format((float)$row["revenue"], 2); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="low-stock-badge <?php echo ((int)$row["low_stock_count"] > 0) ? 'warning-badge-soft' : 'success-badge-soft'; ?>">
                                                <?php echo (int)$row["low_stock_count"]; ?> items
                                            </span>
                                        </td>

                                        <td>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo htmlspecialchars($row["status"]); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <button class="view-btn" onclick="openOutletDrawer(<?php echo (int)$row['id']; ?>)">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                        </td>

                                      <td>
    <div class="action-btn-group">
        <a class="icon-action-btn edit-btn text-decoration-none" href="update-outlet.php?id=<?php echo (int)$row['id']; ?>">
            <i class="bi bi-pencil-square"></i>
        </a>

        <form action="delete-outlet.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this outlet?');" class="d-inline m-0 p-0">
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
                                <tr id="noDataRow">
                                    <td colspan="9" class="text-center py-4 text-light">No outlets found.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

            </div>

        </div>

    </div>

</div>

<!-- ========================================
     OUTLET DETAILS DRAWER
======================================== -->
<div id="outletDrawerOverlay" class="od-overlay" onclick="closeOutletDrawer()"></div>

<div id="outletDrawer" class="od-drawer">

    <div class="od-header">
        <div class="od-header-left">
            <div class="od-icon">
                <i class="bi bi-shop"></i>
            </div>
            <div>
                <h3 class="od-name" id="drawerOutletName">Loading...</h3>
                <span class="od-code" id="drawerOutletCode"></span>
            </div>
        </div>
        <button class="od-close" onclick="closeOutletDrawer()"><i class="bi bi-x-lg"></i></button>
    </div>

    <div class="od-tabs">
        <button class="od-tab active" data-tab="overview" onclick="switchTab('overview', this)">Overview</button>
        <button class="od-tab" data-tab="inventory" onclick="switchTab('inventory', this)">Inventory</button>
        <button class="od-tab" data-tab="performance" onclick="switchTab('performance', this)">Performance</button>
    </div>

    <div class="od-body">

        <!-- LOADING SPINNER -->
        <div id="odSpinner" class="od-spinner">
            <div class="od-spinner-ring"></div>
            <p>Loading details...</p>
        </div>

        <!-- OVERVIEW TAB -->
        <div id="tabOverview" class="od-tab-content" style="display:none;">

            <div class="od-section-title">Outlet Info</div>

            <div class="od-info-card">
                <div class="od-info-row">
                    <span class="od-info-label"><i class="bi bi-geo-alt"></i> Location</span>
                    <span class="od-info-value" id="ov_location">—</span>
                </div>
                <div class="od-info-row">
                    <span class="od-info-label"><i class="bi bi-building"></i> City</span>
                    <span class="od-info-value" id="ov_city">—</span>
                </div>
                <div class="od-info-row">
                    <span class="od-info-label"><i class="bi bi-telephone"></i> Phone</span>
                    <span class="od-info-value" id="ov_phone">—</span>
                </div>
                <div class="od-info-row">
                    <span class="od-info-label"><i class="bi bi-envelope"></i> Email</span>
                    <span class="od-info-value" id="ov_email">—</span>
                </div>
                <div class="od-info-row">
                    <span class="od-info-label"><i class="bi bi-person-badge"></i> Manager</span>
                    <span class="od-info-value" id="ov_manager">—</span>
                </div>
                <div class="od-info-row">
                    <span class="od-info-label"><i class="bi bi-circle-fill"></i> Status</span>
                    <span id="ov_status_badge"></span>
                </div>
            </div>

            <div class="od-section-title" style="margin-top:22px;">Key Metrics</div>

            <div class="od-metrics-grid">
                <div class="od-metric-card">
                    <div class="od-metric-icon" style="background:rgba(32,199,232,.15); color:#20C7E8;">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <div class="od-metric-value" id="ov_total_products">0</div>
                    <div class="od-metric-label">Total Products</div>
                </div>
                <div class="od-metric-card">
                    <div class="od-metric-icon" style="background:rgba(48,227,136,.15); color:#30e388;">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <div class="od-metric-value" id="ov_revenue">৳0</div>
                    <div class="od-metric-label">Revenue</div>
                </div>
                <div class="od-metric-card">
                    <div class="od-metric-icon" style="background:rgba(245,158,11,.15); color:#facc15;">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                    <div class="od-metric-value" id="ov_low_stock">0</div>
                    <div class="od-metric-label">Low Stock</div>
                </div>
                <div class="od-metric-card">
                    <div class="od-metric-icon" style="background:rgba(167,139,250,.15); color:#a78bfa;">
                        <i class="bi bi-percent"></i>
                    </div>
                    <div class="od-metric-value" id="ov_discounted">0</div>
                    <div class="od-metric-label">Discounted</div>
                </div>
            </div>

        </div>

        <!-- INVENTORY TAB -->
        <div id="tabInventory" class="od-tab-content" style="display:none;">
            <div class="od-inv-header">
                <span class="od-section-title" style="margin:0;">Inventory Items</span>
                <span class="od-inv-count" id="invCount">0 items</span>
            </div>
            <div id="inventoryList"></div>
        </div>

        <!-- PERFORMANCE TAB -->
        <div id="tabPerformance" class="od-tab-content" style="display:none;">

            <div class="od-section-title">Sales Performance</div>
            <div class="od-perf-card">
                <div class="od-perf-row">
                    <span class="od-perf-label">Weekly Sales</span>
                    <span class="od-perf-value" id="perf_weekly">৳0</span>
                </div>
                <div class="od-progress-wrap">
                    <div class="od-progress-bar">
                        <div class="od-progress-fill" id="perf_weekly_bar" style="width:0%;"></div>
                    </div>
                </div>
                <div class="od-perf-row" style="margin-top:14px;">
                    <span class="od-perf-label">Total Revenue</span>
                    <span class="od-perf-value" id="perf_total_rev">৳0</span>
                </div>
            </div>

            <div class="od-section-title" style="margin-top:22px;">Transaction Metrics</div>
            <div class="od-metrics-grid">
                <div class="od-metric-card">
                    <div class="od-metric-icon" style="background:rgba(32,199,232,.15); color:#20C7E8;">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <div class="od-metric-value" id="perf_transactions">0</div>
                    <div class="od-metric-label">Transactions</div>
                </div>
                <div class="od-metric-card">
                    <div class="od-metric-icon" style="background:rgba(48,227,136,.15); color:#30e388;">
                        <i class="bi bi-graph-up"></i>
                    </div>
                    <div class="od-metric-value" id="perf_avg">৳0</div>
                    <div class="od-metric-label">Avg. Order</div>
                </div>
                <div class="od-metric-card">
                    <div class="od-metric-icon" style="background:rgba(245,158,11,.15); color:#facc15;">
                        <i class="bi bi-arrow-repeat"></i>
                    </div>
                    <div class="od-metric-value" id="perf_conversion">0%</div>
                    <div class="od-metric-label">Conversion</div>
                </div>
                <div class="od-metric-card">
                    <div class="od-metric-icon" style="background:rgba(167,139,250,.15); color:#a78bfa;">
                        <i class="bi bi-calendar-week"></i>
                    </div>
                    <div class="od-metric-value" id="perf_weekly_count">0</div>
                    <div class="od-metric-label">This Week</div>
                </div>
            </div>

        </div>

    </div>
</div>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/outlet-management.js?v=8"></script>
</body>
</html>