<?php
$allowed_role = "manager";

require_once(__DIR__ . "/../../config.php");
include(__DIR__ . "/../../auth/session_check.php");
require_once(__DIR__ . "/../../includes/manager/manager_branch_resolver.php");

$conn = $GLOBALS['conn'] ?? null;

if (!$conn instanceof mysqli) {
    die("Database connection not found. Please check config.php path or connection variable.");
}

$activePage = 'reorder';
$pageTitle = 'Reorder Requests';
$pageParent = 'Reorder Requests';
$pageChild = 'Branch Reorder';

function h($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_qty($value)
{
    $number = (float)($value ?? 0);

    if (floor($number) == $number) {
        return (string)(int)$number;
    }

    return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
}

function generate_reorder_code()
{
    try {
        return 'RO-' . strtoupper(bin2hex(random_bytes(4)));
    } catch (Exception $e) {
        return 'RO-' . strtoupper(substr(md5(uniqid('', true)), 0, 8));
    }
}

function get_status_class($status)
{
    $status = strtolower((string)$status);

    if ($status === 'approved') {
        return 'status-approved';
    }

    if ($status === 'rejected') {
        return 'status-rejected';
    }

    return 'status-pending';
}

function reorder_table_exists(mysqli $conn): bool
{
    $sql = "SELECT TABLE_NAME
            FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'reorder_requests'
            LIMIT 1";

    $result = mysqli_query($conn, $sql);

    return $result && mysqli_num_rows($result) === 1;
}

function get_manager_outlet(mysqli $conn): ?array
{
    $userId = $_SESSION['user_id'] ?? 0;
    return resolve_manager_outlet($conn, (int)$userId);
}

function handle_create_request(mysqli $conn, ?array $managerOutlet): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    if (($_POST['form_action'] ?? '') !== 'create_reorder_request') return;

    if (!$managerOutlet) {
        $_SESSION['manager_reorder_error'] = 'No assigned outlet found for this manager.';
        header("Location: " . basename($_SERVER['PHP_SELF']));
        exit();
    }

    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $requestedQty = isset($_POST['requested_quantity']) ? (float)$_POST['requested_quantity'] : 0;
    $managerNote = trim($_POST['manager_note'] ?? '');
    $outletId = (int)$managerOutlet['outlet_id'];
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    if ($productId <= 0) {
        $_SESSION['manager_reorder_error'] = 'Please select a valid product.';
        header("Location: " . basename($_SERVER['PHP_SELF']));
        exit();
    }

    if ($requestedQty <= 0) {
        $_SESSION['manager_reorder_error'] = 'Requested quantity must be greater than 0.';
        header("Location: " . basename($_SERVER['PHP_SELF']));
        exit();
    }

    mysqli_begin_transaction($conn);
    try {
        $productSql = "
            SELECT op.product_id, op.outlet_id, op.available_stock, op.reorder_threshold, p.product_name, p.unit
            FROM outlet_products op
            INNER JOIN products p ON p.id = op.product_id
            WHERE op.product_id = ? AND op.outlet_id = ? AND p.status = 'Active'
            LIMIT 1 FOR UPDATE
        ";
        $productStmt = mysqli_prepare($conn, $productSql);
        if (!$productStmt) throw new Exception('Unable to validate product.');
        mysqli_stmt_bind_param($productStmt, "ii", $productId, $outletId);
        mysqli_stmt_execute($productStmt);
        $productResult = mysqli_stmt_get_result($productStmt);
        $productItem = $productResult ? mysqli_fetch_assoc($productResult) : null;
        mysqli_stmt_close($productStmt);

        if (!$productItem) throw new Exception('This product is not available in your assigned branch.');

        $duplicateSql = "SELECT request_id FROM reorder_requests WHERE product_id = ? AND outlet_id = ? AND status = 'Pending' LIMIT 1";
        $duplicateStmt = mysqli_prepare($conn, $duplicateSql);
        if (!$duplicateStmt) throw new Exception('Unable to check duplicate request.');
        mysqli_stmt_bind_param($duplicateStmt, "ii", $productId, $outletId);
        mysqli_stmt_execute($duplicateStmt);
        $duplicateResult = mysqli_stmt_get_result($duplicateStmt);
        if ($duplicateResult && mysqli_num_rows($duplicateResult) > 0) {
            mysqli_stmt_close($duplicateStmt);
            throw new Exception('A pending reorder request already exists for this product.');
        }
        mysqli_stmt_close($duplicateStmt);

        $requestCode = generate_reorder_code();
        $currentStock = (float)$productItem['available_stock'];
        $threshold = (float)$productItem['reorder_threshold'];
        $triggeredType = 'Manual';
        $status = 'Pending';

        $insertSql = "INSERT INTO reorder_requests (request_code, product_id, outlet_id, current_stock, reorder_threshold, suggested_quantity, requested_quantity, triggered_type, status, manager_note, requested_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $insertStmt = mysqli_prepare($conn, $insertSql);
        if (!$insertStmt) throw new Exception('Unable to create reorder request. Run the required SQL update first.');
        mysqli_stmt_bind_param($insertStmt, "siiddddsssi", $requestCode, $productId, $outletId, $currentStock, $threshold, $requestedQty, $requestedQty, $triggeredType, $status, $managerNote, $userId);
        mysqli_stmt_execute($insertStmt);
        if (mysqli_stmt_affected_rows($insertStmt) <= 0) {
            mysqli_stmt_close($insertStmt);
            throw new Exception('Reorder request was not created.');
        }
        $newRequestId = mysqli_insert_id($conn);
        mysqli_stmt_close($insertStmt);

        $notifySql = "INSERT INTO admin_notifications (user_id, notification_type, title, message, reference_type, reference_id, redirect_url, is_read) VALUES (NULL, 'Reorder Request', 'New Reorder Request', ?, 'reorder_request', ?, '/SmartInventory/pages/admin/reorder/reorder-management.php?highlight_id=' . ?, 0)";
        $notifyStmt = mysqli_prepare($conn, $notifySql);
        if ($notifyStmt) {
            $message = 'New reorder request submitted by ' . $managerOutlet['full_name'] . ' for ' . $productItem['product_name'] . '.';
            mysqli_stmt_bind_param($notifyStmt, "sii", $message, $newRequestId, $newRequestId);
            mysqli_stmt_execute($notifyStmt);
            mysqli_stmt_close($notifyStmt);
        }
        mysqli_commit($conn);
        $_SESSION['manager_reorder_success'] = 'Reorder request created successfully.';
        header("Location: reorder-requests.php");
        exit();
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['manager_reorder_error'] = $e->getMessage();
    }
    header("Location: " . basename($_SERVER['PHP_SELF']));
    exit();
}

$tableReady = reorder_table_exists($conn);
$managerOutlet = get_manager_outlet($conn);

if ($tableReady) {
    handle_create_request($conn, $managerOutlet);
}

$outletId = $managerOutlet ? (int)$managerOutlet['outlet_id'] : 0;
$outletName = $managerOutlet['outlet_name'] ?? 'Assigned Branch';
$managerName = $managerOutlet['full_name'] ?? 'Unknown Manager';

$highlightId = isset($_GET['highlight_id']) ? (int)$_GET['highlight_id'] : 0;

$stats = [
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
    'total' => 0,
    'eligible' => 0,
];

$reorderRows = [];
$allBranchProducts = [];

if ($tableReady && $outletId > 0) {
    // KPI Stats
    $statsSql = "
        SELECT
            COUNT(*) AS total_requests,
            COALESCE(SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END), 0) AS pending_requests,
            COALESCE(SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END), 0) AS approved_requests,
            COALESCE(SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END), 0) AS rejected_requests
        FROM reorder_requests
        WHERE outlet_id = ?
    ";

    $statsStmt = mysqli_prepare($conn, $statsSql);

    if ($statsStmt) {
        mysqli_stmt_bind_param($statsStmt, "i", $outletId);
        mysqli_stmt_execute($statsStmt);
        $statsResult = mysqli_stmt_get_result($statsStmt);
        if ($statsResult && $row = mysqli_fetch_assoc($statsResult)) {
            $stats['total'] = (int)$row['total_requests'];
            $stats['pending'] = (int)$row['pending_requests'];
            $stats['approved'] = (int)$row['approved_requests'];
            $stats['rejected'] = (int)$row['rejected_requests'];
        }
        mysqli_stmt_close($statsStmt);
    }

    $eligibleCountSql = "
        SELECT COUNT(*) AS eligible_count
        FROM outlet_products op
        INNER JOIN products p ON p.id = op.product_id
        WHERE op.outlet_id = ?
          AND p.status = 'Active'
          AND op.reorder_threshold > 0
          AND op.available_stock <= op.reorder_threshold
    ";

    $eligibleCountStmt = mysqli_prepare($conn, $eligibleCountSql);

    if ($eligibleCountStmt) {
        mysqli_stmt_bind_param($eligibleCountStmt, "i", $outletId);
        mysqli_stmt_execute($eligibleCountStmt);
        $eligibleCountResult = mysqli_stmt_get_result($eligibleCountStmt);
        if ($eligibleCountResult && $row = mysqli_fetch_assoc($eligibleCountResult)) {
            $stats['eligible'] = (int)$row['eligible_count'];
        }
        mysqli_stmt_close($eligibleCountStmt);
    }

    // Check optional columns robustly
    $hasAdminNote = false;
    $colCheck = mysqli_query($conn, "SHOW COLUMNS FROM reorder_requests LIKE 'admin_note'");
    if ($colCheck && mysqli_num_rows($colCheck) > 0) $hasAdminNote = true;
    $adminNoteSelect = $hasAdminNote ? "rr.admin_note" : "'' AS admin_note";

    // Requests List
    $rowsSql = "
        SELECT
            rr.request_id,
            rr.request_code,
            rr.current_stock,
            rr.reorder_threshold,
            rr.suggested_quantity,
            rr.requested_quantity,
            rr.status,
            rr.manager_note,
            rr.requested_at,
            rr.reviewed_at,
            p.product_name,
            p.sku_code,
            p.unit,
            $adminNoteSelect
        FROM reorder_requests rr
        INNER JOIN products p ON p.id = rr.product_id
        WHERE rr.outlet_id = ?
        ORDER BY
            CASE rr.status
                WHEN 'Pending' THEN 1
                WHEN 'Approved' THEN 2
                WHEN 'Rejected' THEN 3
                ELSE 4
            END,
            rr.requested_at DESC,
            rr.request_id DESC
    ";

    $rowsStmt = mysqli_prepare($conn, $rowsSql);

    if ($rowsStmt) {
        mysqli_stmt_bind_param($rowsStmt, "i", $outletId);
        mysqli_stmt_execute($rowsStmt);
        $rowsResult = mysqli_stmt_get_result($rowsStmt);
        if ($rowsResult) {
            while ($row = mysqli_fetch_assoc($rowsResult)) {
                $reorderRows[] = $row;
            }
        }
        mysqli_stmt_close($rowsStmt);
    }

    // All Branch Products for Create Request Dropdown
    $allProductsSql = "
        SELECT op.product_id, op.available_stock, op.reorder_threshold, p.product_name, p.sku_code, p.unit, pr.request_id AS pending_request_id
        FROM outlet_products op
        INNER JOIN products p ON p.id = op.product_id
        LEFT JOIN reorder_requests pr ON pr.product_id = op.product_id AND pr.outlet_id = op.outlet_id AND pr.status = 'Pending'
        WHERE op.outlet_id = ? AND p.status = 'Active'
        ORDER BY p.product_name ASC
    ";
    $allProductsStmt = mysqli_prepare($conn, $allProductsSql);
    if ($allProductsStmt) {
        mysqli_stmt_bind_param($allProductsStmt, "i", $outletId);
        mysqli_stmt_execute($allProductsStmt);
        $allProductsResult = mysqli_stmt_get_result($allProductsStmt);
        if ($allProductsResult) {
            while ($row = mysqli_fetch_assoc($allProductsResult)) {
                $allBranchProducts[] = $row;
            }
        }
        mysqli_stmt_close($allProductsStmt);
    }
}

$flashSuccess = $_SESSION['manager_reorder_success'] ?? '';
$flashError = $_SESSION['manager_reorder_error'] ?? '';

unset($_SESSION['manager_reorder_success'], $_SESSION['manager_reorder_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reorder Requests</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/manager/sidebar.css">
    <link rel="stylesheet" href="../../css/manager/topbar.css">
    <link rel="stylesheet" href="../../css/manager/dashboard.css">
    <link rel="stylesheet" href="../../css/manager/reorder-requests.css?v=6">
</head>
<body>

<div class="dashboard-layout">
    <?php include(__DIR__ . "/../../includes/manager/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include(__DIR__ . "/../../includes/manager/topbar.php"); ?>

        <div class="dashboard-content reorder-page">

            <div class="reorder-head">
                <h1>Reorder Requests</h1>
                <p>Branch Manager <span>&gt;</span> <?php echo h($outletName); ?></p>
            </div>

            <?php if (!$tableReady) { ?>
                <div class="reorder-flash error-flash">
                    <i class="bi bi-database-exclamation"></i>
                    <span>reorder_requests table is missing. Create the table first.</span>
                </div>
            <?php } ?>

            <?php if (!$managerOutlet) { ?>
                <div class="reorder-flash error-flash">
                    <i class="bi bi-person-x"></i>
                    <span>No active outlet is assigned to this manager.</span>
                </div>
            <?php } ?>

            <?php if ($flashSuccess !== '') { ?>
                <div class="reorder-flash success-flash">
                    <i class="bi bi-check-circle"></i>
                    <span><?php echo h($flashSuccess); ?></span>
                </div>
            <?php } ?>

            <?php if ($flashError !== '') { ?>
                <div class="reorder-flash error-flash">
                    <i class="bi bi-x-circle"></i>
                    <span><?php echo h($flashError); ?></span>
                </div>
            <?php } ?>

            <div class="alert-strip">
                <i class="bi bi-exclamation-triangle"></i>
                <div>
                    <h6><?php echo h($stats['eligible']); ?> Products Below Threshold</h6>
                    <p>Create reorder requests for low stock products in <?php echo h($outletName); ?>. Requests will go to admin for approval.</p>
                </div>
            </div>

            <div class="kpi-grid">
                <div class="reorder-kpi-card">
                    <div class="kpi-icon pending-icon"><i class="bi bi-clock-history"></i></div>
                    <h5>Pending Requests</h5>
                    <h2><?php echo h($stats['pending']); ?></h2>
                    <p>Awaiting admin approval</p>
                </div>

                <div class="reorder-kpi-card">
                    <div class="kpi-icon approved-icon"><i class="bi bi-check-circle"></i></div>
                    <h5>Approved</h5>
                    <h2><?php echo h($stats['approved']); ?></h2>
                    <p>Approved by admin</p>
                </div>

                <div class="reorder-kpi-card">
                    <div class="kpi-icon lowstock-icon"><i class="bi bi-exclamation-triangle"></i></div>
                    <h5>Eligible Items</h5>
                    <h2><?php echo h($stats['eligible']); ?></h2>
                    <p>Stock ≤ threshold</p>
                </div>

                <div class="reorder-kpi-card">
                    <div class="kpi-icon total-icon"><i class="bi bi-box-seam"></i></div>
                    <h5>Total Requests</h5>
                    <h2><?php echo h($stats['total']); ?></h2>
                    <p><?php echo h($outletName); ?></p>
                </div>
            </div>

            <div class="module-main-nav mt-4">
                <div class="main-nav-tabs">
                    <a href="reorder-requests.php" class="main-nav-btn active">
                        <i class="bi bi-list-check"></i>
                        Reorder Requests
                    </a>
                    <a href="reorder-eligible-items.php" class="main-nav-btn">
                        <i class="bi bi-exclamation-triangle"></i>
                        Reorder Eligible Items
                    </a>
                </div>
                <button type="button" class="create-btn" id="openReorderModal" <?php echo empty($allBranchProducts) ? 'disabled' : ''; ?>>
                    <i class="bi bi-plus-lg"></i>
                    Create Request
                </button>
            </div>

            <div class="reorder-panel mt-3">
                <div class="panel-title-row">
                    <div>
                        <h3>Reorder Request List</h3>
                        <p>Only requests from <?php echo h($outletName); ?> are shown.</p>
                    </div>
                </div>

                <div class="reorder-toolbar">
                    <div class="reorder-filters">
                        <button type="button" class="filter-btn tab-all active" data-status="all">
                            All (<?php echo h($stats['total']); ?>)
                        </button>
                        <button type="button" class="filter-btn tab-pending" data-status="pending">
                            Pending (<?php echo h($stats['pending']); ?>)
                        </button>
                        <button type="button" class="filter-btn tab-approved" data-status="approved">
                            Approved (<?php echo h($stats['approved']); ?>)
                        </button>
                        <button type="button" class="filter-btn tab-rejected" data-status="rejected">
                            Rejected (<?php echo h($stats['rejected']); ?>)
                        </button>
                    </div>
                    
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="reorderSearch" placeholder="Search by request ID, product name, SKU, status...">
                    </div>
                </div>



                <div class="table-responsive">
                    <table class="table reorder-table request-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>REQUEST ID</th>
                                <th>PRODUCT</th>
                                <th>CURRENT STOCK</th>
                                <th>THRESHOLD</th>
                                <th>REQUESTED QTY</th>
                                <th>STATUS</th>
                                <th class="text-center">VIEW DETAILS</th>
                            </tr>
                        </thead>

                        <tbody id="reorderTableBody">
                            <?php if (empty($reorderRows)) { ?>
                                <tr class="empty-row">
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <i class="bi bi-inboxes text-secondary"></i>
                                            <strong>No reorder request found</strong>
                                            <span>Create a new request above.</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>

                            <?php foreach ($reorderRows as $row) {
                                $requestedQty = (float)$row['requested_quantity'] > 0 ? $row['requested_quantity'] : $row['suggested_quantity'];
                                $isHighlighted = ($highlightId === (int)$row['request_id']) ? 'highlight-row' : '';
                            ?>
                                <tr 
                                    id="req-row-<?php echo h($row['request_id']); ?>"
                                    class="<?php echo h($isHighlighted); ?>"
                                    data-status="<?php echo h(strtolower($row['status'])); ?>"
                                >
                                    <td>
                                        <div class="request-id-cell">
                                            <strong><?php echo h($row["request_code"]); ?></strong>
                                            <small><?php echo h(date('Y-m-d', strtotime($row["requested_at"]))); ?></small>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="product-cell">
                                            <strong><?php echo h($row["product_name"]); ?></strong>
                                            <small><?php echo h($row["sku_code"]); ?></small>
                                        </div>
                                    </td>

                                    <td class="stock-danger">
                                        <?php echo h(format_qty($row["current_stock"])); ?>
                                        <?php echo h($row["unit"]); ?>
                                    </td>

                                    <td>
                                        <?php echo h(format_qty($row["reorder_threshold"])); ?>
                                        <?php echo h($row["unit"]); ?>
                                    </td>

                                    <td class="qty-blue">
                                        <?php echo h(format_qty($requestedQty)); ?>
                                        <?php echo h($row["unit"]); ?>
                                    </td>

                                    <td>
                                        <span class="status-badge <?php echo h(get_status_class($row["status"])); ?>">
                                            <?php echo h($row["status"]); ?>
                                        </span>
                                    </td>
                                    
                                    <td class="text-center">
                                        <button type="button" class="icon-btn view-btn js-view-details"
                                            data-id="<?php echo h($row['request_code']); ?>"
                                            data-product="<?php echo h($row['product_name']); ?>"
                                            data-sku="<?php echo h($row['sku_code']); ?>"
                                            data-branch="<?php echo h($outletName); ?>"
                                            data-stock="<?php echo h(format_qty($row['current_stock'])); ?> <?php echo h($row['unit']); ?>"
                                            data-threshold="<?php echo h(format_qty($row['reorder_threshold'])); ?> <?php echo h($row['unit']); ?>"
                                            data-qty="<?php echo h(format_qty($requestedQty)); ?> <?php echo h($row['unit']); ?>"
                                            data-manager="<?php echo h($managerName); ?>"
                                            data-manager-note="<?php echo h($row['manager_note']); ?>"
                                            data-status="<?php echo h($row['status']); ?>"
                                            data-created="<?php echo h($row['requested_at']); ?>"
                                            data-reviewed="<?php echo h($row['reviewed_at']); ?>"
                                            data-admin-note="<?php echo h($row['admin_note']); ?>"
                                            title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="no-filter-result" id="requestNoResult" style="display:none;">
                    <i class="bi bi-search"></i>
                    <strong>No matching request found</strong>
                    <span>Try changing the tab or search text.</span>
                </div>
            </div>

        </div>
    </div>
</div>

<div class="custom-modal" id="reorderModal">
    <div class="modal-card">
        <form method="POST" id="reorderRequestForm">
            <input type="hidden" name="form_action" value="create_reorder_request">

            <div class="modal-header-row">
                <h3>Create Reorder Request</h3>
                <button type="button" class="modal-close" data-close="reorderModal">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="modal-body-custom">
                <div class="form-group">
                    <label>Product</label>
                    <select class="custom-input" name="product_id" id="productSelect" required>
                        <option value="">Select Product from Assigned Branch</option>
                        <?php foreach ($allBranchProducts as $row) {
                            if (!empty($row['pending_request_id'])) {
                                continue;
                            }
                        ?>
                            <option
                                value="<?php echo h($row['product_id']); ?>"
                                data-stock="<?php echo h($row['available_stock']); ?>"
                                data-threshold="<?php echo h($row['reorder_threshold']); ?>"
                                data-unit="<?php echo h($row['unit']); ?>"
                            >
                                <?php echo h($row['product_name']); ?> — <?php echo h($row['sku_code']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="modal-info-grid">
                    <div>
                        <span>Available Stock</span>
                        <strong id="modalStock">-</strong>
                    </div>

                    <div>
                        <span>Threshold</span>
                        <strong id="modalThreshold">-</strong>
                    </div>
                </div>

                <div class="form-group">
                    <label>Requested Quantity</label>
                    <input type="number" step="0.01" min="0.01" name="requested_quantity" class="custom-input" placeholder="Enter quantity" required>
                </div>

                <div class="form-group">
                    <label>Reason / Note</label>
                    <textarea name="manager_note" class="custom-input textarea-input" placeholder="Enter reason for reorder request"></textarea>
                </div>
            </div>

            <div class="modal-footer-row">
                <button type="button" class="outline-btn" data-close="reorderModal">Cancel</button>
                <button type="submit" class="solid-btn modal-submit">Submit Request</button>
            </div>
        </form>
    </div>
</div>

<!-- View Details Modal -->
<div class="custom-modal" id="detailsModal">
    <div class="modal-card">
        <div class="modal-header-row">
            <h3>Request Details</h3>
            <button type="button" class="modal-close" data-close="detailsModal"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="modal-body-custom">
            <div class="modal-info-grid">
                <div><span>Request ID</span><strong id="detId">-</strong></div>
                <div><span>Status</span><strong id="detStatus">-</strong></div>
                <div style="grid-column: span 2;"><span>Product</span><strong id="detProduct">-</strong></div>
                <div><span>SKU</span><strong id="detSku">-</strong></div>
                <div><span>Branch</span><strong id="detBranch">-</strong></div>
                <div><span>Current Stock</span><strong id="detStock">-</strong></div>
                <div><span>Threshold</span><strong id="detThreshold">-</strong></div>
                <div><span>Requested Qty</span><strong id="detQty" class="qty-blue">-</strong></div>
                <div><span>Manager</span><strong id="detManager">-</strong></div>
            </div>
            
            <div class="detail-section mt-3">
                <label>Manager Note:</label>
                <div class="note-box" id="detManagerNote">N/A</div>
            </div>

            <div class="detail-section mt-3">
                <label>Created At:</label>
                <div class="note-box" id="detCreated">N/A</div>
            </div>

            <div id="adminDecisionWrap" style="display:none;" class="mt-3">
                <div class="detail-section">
                    <label>Admin Decision At:</label>
                    <div class="note-box" id="detReviewed">N/A</div>
                </div>
                <div class="detail-section mt-3" id="adminNoteWrap">
                    <label>Admin Note:</label>
                    <div class="note-box" id="detAdminNote">N/A</div>
                </div>
            </div>
        </div>
        <div class="modal-footer-row" style="grid-template-columns:1fr;">
            <button type="button" class="outline-btn" data-close="detailsModal">Close</button>
        </div>
    </div>
</div>

<script src="../../js/manager/sidebar.js"></script>
<script src="../../js/manager/reorder-requests.js?v=6"></script>
</body>
</html>