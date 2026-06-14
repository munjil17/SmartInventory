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

$alert_sql = "SELECT p.id, COALESCE(SUM(b.quantity_available), 0) as qty, COALESCE(MAX(p.reorder_threshold), 0) as thresh 
              FROM products p 
              LEFT JOIN product_batches b ON p.id = b.product_id 
              GROUP BY p.id 
              HAVING qty <= thresh";
$alert_result = mysqli_query($conn, $alert_sql);
$stock_alerts = $alert_result ? mysqli_num_rows($alert_result) : 0;

$total_revenue = "৳0";
$discounted_items = "0";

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
                    COUNT(DISTINCT pb.product_id) AS product_count,
                    SUM(CASE WHEN pb.quantity_available <= p.reorder_threshold THEN 1 ELSE 0 END) AS low_stock_count
               FROM outlets o
               LEFT JOIN employees e ON o.emp_code = e.emp_code
               LEFT JOIN product_batches pb ON pb.outlet_id = o.id
               LEFT JOIN products p ON p.id = pb.product_id
               WHERE $where_sql
               GROUP BY o.id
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
    <link rel="stylesheet" href="../../../css/admin/outlet-management.css?v=7">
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

                    <div class="custom-select toolbar-custom-select" style="width: 150px; flex-shrink: 0;">
                        <div class="custom-select-trigger" style="height: 46px; background: #10162f; border: 1px solid var(--input-border); color: var(--text-secondary); font-size: 13px; border-radius: 12px; padding: 0 12px;">
                            <span><?php echo $statusFilter === '' ? 'All Status' : htmlspecialchars($statusFilter); ?></span>
                            <i class="bi bi-chevron-down"></i>
                        </div>
                        <div class="custom-select-menu">
                            <div class="custom-select-option <?php echo $statusFilter === '' ? 'selected' : ''; ?>" data-value="">All Status</div>
                            <div class="custom-select-option <?php echo $statusFilter === 'Active' ? 'selected' : ''; ?>" data-value="Active">Active</div>
                            <div class="custom-select-option <?php echo $statusFilter === 'Inactive' ? 'selected' : ''; ?>" data-value="Inactive">Inactive</div>
                            <div class="custom-select-option <?php echo $statusFilter === 'Closed' ? 'selected' : ''; ?>" data-value="Closed">Closed</div>
                        </div>
                        <input type="hidden" name="status" id="statusFilter" value="<?php echo htmlspecialchars($statusFilter); ?>">
                    </div>

                    <div class="custom-select toolbar-custom-select" style="width: 150px; flex-shrink: 0;">
                        <div class="custom-select-trigger" style="height: 46px; background: #10162f; border: 1px solid var(--input-border); color: var(--text-secondary); font-size: 13px; border-radius: 12px; padding: 0 12px;">
                            <span><?php echo $cityFilter === 'all' ? 'All Cities' : htmlspecialchars($cityFilter); ?></span>
                            <i class="bi bi-chevron-down"></i>
                        </div>
                        <div class="custom-select-menu">
                            <div class="custom-select-option <?php echo $cityFilter === 'all' ? 'selected' : ''; ?>" data-value="all">All Cities</div>
                            <?php if ($city_result && mysqli_num_rows($city_result) > 0) { ?>
                                <?php while ($city_row = mysqli_fetch_assoc($city_result)) { ?>
                                    <div class="custom-select-option <?php echo $cityFilter === $city_row['city'] ? 'selected' : ''; ?>" data-value="<?php echo htmlspecialchars($city_row['city']); ?>"><?php echo htmlspecialchars($city_row['city']); ?></div>
                                <?php } ?>
                            <?php } ?>
                        </div>
                        <input type="hidden" name="city" id="cityFilter" value="<?php echo htmlspecialchars($cityFilter); ?>">
                    </div>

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
                                                ৳0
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
<script src="../../../js/admin/outlet-management.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    // Custom Select Logic
    document.addEventListener('click', function(e) {
        const customSelects = document.querySelectorAll('.custom-select');
        customSelects.forEach(select => {
            if (!select.contains(e.target)) {
                select.classList.remove('open');
            }
        });
    });

    document.querySelectorAll('.custom-select-trigger').forEach(trigger => {
        trigger.addEventListener('click', function() {
            this.parentElement.classList.toggle('open');
        });
    });

    document.querySelectorAll('.custom-select-option').forEach(option => {
        option.addEventListener('click', function() {
            const select = this.closest('.custom-select');
            const triggerSpan = select.querySelector('.custom-select-trigger span');
            const hiddenInput = select.querySelector('input[type="hidden"]');
            
            select.querySelectorAll('.custom-select-option').forEach(opt => opt.classList.remove('selected'));
            this.classList.add('selected');
            
            const val = this.getAttribute('data-value');
            triggerSpan.textContent = this.textContent;
            hiddenInput.value = val;
            
            select.classList.remove('open');

            // Dispatch change event manually so filtering logic runs
            if (hiddenInput) {
                document.getElementById('filterForm').submit();
            }
        });
    });

    const outletSearch = document.getElementById("outletSearch");
    if (outletSearch) {
        outletSearch.addEventListener("keypress", function(e) {
            if (e.key === "Enter") {
                e.preventDefault();
                document.getElementById('filterForm').submit();
            }
        });
    }
});

setTimeout(() => {
    const alertBoxes = document.querySelectorAll('.alert');
    alertBoxes.forEach(alertBox => {
        alertBox.style.transition = 'opacity 0.3s ease';
        alertBox.style.opacity = '0';
        setTimeout(() => alertBox.remove(), 300);
    });
}, 5000);
</script>

<script>
/* ========================================
   OUTLET DETAILS DRAWER JS
======================================== */

let currentDrawerData = null;

function openOutletDrawer(outletId) {
    const drawer  = document.getElementById('outletDrawer');
    const overlay = document.getElementById('outletDrawerOverlay');
    const spinner = document.getElementById('odSpinner');

    // Reset UI
    drawer.classList.add('open');
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';

    document.getElementById('drawerOutletName').textContent = 'Loading...';
    document.getElementById('drawerOutletCode').textContent = '';
    spinner.style.display = 'flex';
    document.querySelectorAll('.od-tab-content').forEach(t => t.style.display = 'none');

    // Reset tabs
    document.querySelectorAll('.od-tab').forEach(t => t.classList.remove('active'));
    document.querySelector('.od-tab[data-tab="overview"]').classList.add('active');

    // Fetch data – read text first so PHP errors don't silently break JSON.parse
    fetch('get_outlet_details.php?id=' + outletId)
        .then(function(response) {
            return response.text();
        })
        .then(function(raw) {
            spinner.style.display = 'none';

            let data;
            try {
                data = JSON.parse(raw);
            } catch (e) {
                // Show raw PHP error in console, friendly message in drawer
                console.error('Outlet details – non-JSON response:\n', raw);
                document.getElementById('drawerOutletName').textContent = 'Error loading outlet data.';
                return;
            }

            if (!data.success) {
                document.getElementById('drawerOutletName').textContent = data.message || 'Outlet not found.';
                return;
            }

            currentDrawerData = data;
            populateDrawer(data);
            document.getElementById('tabOverview').style.display = 'block';
        })
        .catch(function(err) {
            spinner.style.display = 'none';
            console.error('Outlet details fetch error:', err);
            document.getElementById('drawerOutletName').textContent = 'Network error – please retry.';
        });
}

function closeOutletDrawer() {
    document.getElementById('outletDrawer').classList.remove('open');
    document.getElementById('outletDrawerOverlay').classList.remove('open');
    document.body.style.overflow = '';
    currentDrawerData = null;
}

function switchTab(tabName, btn) {
    document.querySelectorAll('.od-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.od-tab-content').forEach(t => t.style.display = 'none');

    if (tabName === 'overview') {
        document.getElementById('tabOverview').style.display = 'block';
    } else if (tabName === 'inventory') {
        document.getElementById('tabInventory').style.display = 'block';
        if (currentDrawerData) renderInventory(currentDrawerData.inventory);
    } else if (tabName === 'performance') {
        document.getElementById('tabPerformance').style.display = 'block';
        if (currentDrawerData) renderPerformance(currentDrawerData.performance);
    }
}

function populateDrawer(data) {
    const o = data.outlet;
    const ov = data.overview;

    // Header
    document.getElementById('drawerOutletName').textContent = o.outlet_name;
    document.getElementById('drawerOutletCode').textContent = '#' + o.outlet_code;

    // Overview info
    document.getElementById('ov_location').textContent = o.location_address || '—';
    document.getElementById('ov_city').textContent     = o.city || '—';
    document.getElementById('ov_phone').textContent    = o.phone_number || '—';
    document.getElementById('ov_email').textContent    = o.email || '—';
    document.getElementById('ov_manager').textContent  = o.manager || 'Not Assigned';

    // Status badge
    const statusMap = {
        'Active':   { cls: 'active-badge',   label: 'Active'   },
        'Inactive': { cls: 'inactive-badge', label: 'Inactive' },
        'Closed':   { cls: 'closed-badge',   label: 'Closed'   }
    };
    const st = statusMap[o.status] || { cls: 'inactive-badge', label: o.status };
    document.getElementById('ov_status_badge').innerHTML =
        `<span class="status-badge ${st.cls}">${st.label}</span>`;

    // Metrics
    document.getElementById('ov_total_products').textContent = ov.total_products;
    document.getElementById('ov_revenue').textContent        = '৳' + formatNum(ov.total_revenue);
    document.getElementById('ov_low_stock').textContent      = ov.low_stock;
    document.getElementById('ov_discounted').textContent     = ov.discounted_items;
}

function renderInventory(inventory) {
    const list = document.getElementById('inventoryList');
    const count = document.getElementById('invCount');
    count.textContent = inventory.length + ' item' + (inventory.length !== 1 ? 's' : '');

    if (!inventory.length) {
        list.innerHTML = `<div class="od-empty">
            <i class="bi bi-inbox"></i>
            <p>No inventory items found for this outlet.</p>
        </div>`;
        return;
    }

    list.innerHTML = inventory.map(item => {
        const badgeCls  = item.low_stock ? 'od-stock-badge low' : 'od-stock-badge ok';
        const badgeTxt  = item.low_stock ? 'Low Stock' : 'In Stock';
        return `<div class="od-inv-item">
            <div class="od-inv-left">
                <div class="od-inv-name">${escHtml(item.product_name)}</div>
                <div class="od-inv-meta">
                    <span>${escHtml(item.sku_code)}</span>
                    <span class="od-dot">·</span>
                    <span>${escHtml(item.category_name)}</span>
                </div>
            </div>
            <div class="od-inv-right">
                <span class="${badgeCls}">${item.quantity} · ${badgeTxt}</span>
                <div class="od-inv-price">৳${formatNum(item.selling_price)}</div>
            </div>
        </div>`;
    }).join('');
}

function renderPerformance(perf) {
    const weekly   = perf.weekly_sales;
    const total    = perf.total_revenue;
    const maxRev   = total > 0 ? total : 1;
    const pct      = Math.min(Math.round((weekly / maxRev) * 100), 100);

    document.getElementById('perf_weekly').textContent      = '৳' + formatNum(weekly);
    document.getElementById('perf_total_rev').textContent   = '৳' + formatNum(total);
    document.getElementById('perf_transactions').textContent = perf.total_transactions;
    document.getElementById('perf_avg').textContent         = '৳' + formatNum(perf.avg_order_value);
    document.getElementById('perf_conversion').textContent  = perf.conversion_rate + '%';
    document.getElementById('perf_weekly_count').textContent = perf.total_transactions;

    // Animate progress bar
    setTimeout(() => {
        document.getElementById('perf_weekly_bar').style.width = pct + '%';
    }, 80);
}

function formatNum(val) {
    const n = parseFloat(val) || 0;
    if (n >= 1000) return (n / 1000).toFixed(1) + 'K';
    return n.toFixed(n % 1 === 0 ? 0 : 2);
}

function escHtml(str) {
    const d = document.createElement('div');
    d.textContent = str || '';
    return d.innerHTML;
}

// Close drawer on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeOutletDrawer();
});
</script>

</body>
</html>