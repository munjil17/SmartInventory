<?php
$activePage = 'reorder';
$pageTitle = 'Reorder Management';
$pageParent = 'Reorder Management';
$pageChild = 'All Requests';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../includes/notification_helper.php");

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

function reorder_table_exists($conn)
{
    $sql = "SELECT TABLE_NAME
            FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'reorder_requests'
            LIMIT 1";
    $result = mysqli_query($conn, $sql);
    return $result && mysqli_num_rows($result) === 1;
}

function get_status_class($status)
{
    $status = strtolower((string)$status);
    if ($status === 'approved') return 'status-approved';
    if ($status === 'rejected') return 'status-rejected';
    return 'status-pending';
}

function handle_reorder_action($conn)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $requestId = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
    $action = $_POST['action'] ?? '';

    if ($requestId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
        $_SESSION['reorder_flash_error'] = 'Invalid reorder action.';
        header('Location: reorder-management.php');
        exit();
    }

    $newStatus = $action === 'approve' ? 'Approved' : 'Rejected';
    $reviewedBy = $_SESSION['user_id'] ?? null;
    $reviewedBy = $reviewedBy !== null ? (int)$reviewedBy : null;

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE reorder_requests
             SET status = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE request_id = ? AND status = 'Pending' LIMIT 1"
        );
        if (!$stmt) throw new Exception('Unable to prepare reorder action.');
        mysqli_stmt_bind_param($stmt, 'sii', $newStatus, $reviewedBy, $requestId);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) <= 0) {
            throw new Exception('This request is already processed or not found.');
        }
        mysqli_stmt_close($stmt);

        // Fetch details to send manager notification
        $notifSql = "SELECT rr.requested_by, p.product_name FROM reorder_requests rr INNER JOIN products p ON p.id = rr.product_id WHERE rr.request_id = ?";
        $nStmt = mysqli_prepare($conn, $notifSql);
        if ($nStmt) {
            mysqli_stmt_bind_param($nStmt, "i", $requestId);
            mysqli_stmt_execute($nStmt);
            $nRes = mysqli_stmt_get_result($nStmt);
            if ($nRow = mysqli_fetch_assoc($nRes)) {
                $managerId = $nRow['requested_by'];
                $productName = $nRow['product_name'];
                if ($managerId) {
                    $message = "Your reorder request for {$productName} has been " . strtolower($newStatus) . ".";
                    $redirectUrl = "/SmartInventory/pages/manager/reorder-requests.php?highlight_id=" . $requestId;
                    createManagerNotification($conn, $managerId, 'Reorder ' . $newStatus, 'Reorder Request ' . $newStatus, $message, 'reorder_request', $requestId, $redirectUrl);
                }
            }
            mysqli_stmt_close($nStmt);
        }

        mysqli_commit($conn);
        $_SESSION['reorder_flash_success'] = "Reorder request {$newStatus} successfully.";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['reorder_flash_error'] = $e->getMessage();
    }

    header('Location: reorder-management.php');
    exit();
}

$tableReady = reorder_table_exists($conn);
$setupError = '';

if ($tableReady) {
    handle_reorder_action($conn);
} else {
    $setupError = "reorder_requests table is missing. Run the SQL table first.";
}

$stats = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'total' => 0, 'low_stock' => 0];
$branchOptions = [];
$reorderRows = [];

$highlightId = isset($_GET['highlight_id']) ? (int)$_GET['highlight_id'] : 0;

if ($tableReady) {
    $statsSql = "
        SELECT
            COUNT(*) AS total_requests,
            COALESCE(SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END), 0) AS pending_requests,
            COALESCE(SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END), 0) AS approved_requests,
            COALESCE(SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END), 0) AS rejected_requests
        FROM reorder_requests
    ";
    $statsResult = mysqli_query($conn, $statsSql);
    if ($statsResult && $row = mysqli_fetch_assoc($statsResult)) {
        $stats['total'] = (int)$row['total_requests'];
        $stats['pending'] = (int)$row['pending_requests'];
        $stats['approved'] = (int)$row['approved_requests'];
        $stats['rejected'] = (int)$row['rejected_requests'];
    }

    $lowStockResult = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS low_stock_count
         FROM outlet_products op
         INNER JOIN products p ON p.id = op.product_id AND p.status = 'Active'
         INNER JOIN outlets o ON o.id = op.outlet_id AND o.status = 'Active'
         WHERE op.reorder_threshold > 0 AND op.available_stock <= op.reorder_threshold"
    );
    if ($lowStockResult && $row = mysqli_fetch_assoc($lowStockResult)) {
        $stats['low_stock'] = (int)$row['low_stock_count'];
    }

    $branchResult = mysqli_query($conn, "SELECT DISTINCT o.outlet_name FROM reorder_requests rr INNER JOIN outlets o ON o.id = rr.outlet_id ORDER BY o.outlet_name ASC");
    if ($branchResult) {
        while ($branch = mysqli_fetch_assoc($branchResult)) {
            $branchOptions[] = $branch['outlet_name'];
        }
    }

    // Check optional columns robustly
    $hasAdminNote = false;
    $colCheck = mysqli_query($conn, "SHOW COLUMNS FROM reorder_requests LIKE 'admin_note'");
    if ($colCheck && mysqli_num_rows($colCheck) > 0) $hasAdminNote = true;
    $adminNoteSelect = $hasAdminNote ? "rr.admin_note" : "'' AS admin_note";

    $hasRequestedBy = false;
    $colCheck2 = mysqli_query($conn, "SHOW COLUMNS FROM reorder_requests LIKE 'requested_by'");
    if ($colCheck2 && mysqli_num_rows($colCheck2) > 0) $hasRequestedBy = true;

    $joinManager = "";
    $managerNameSelect = "'' AS manager_name";
    if ($hasRequestedBy) {
        $managerNameSelect = "COALESCE(e.full_name, 'Unknown Manager') AS manager_name";
        $joinManager = "LEFT JOIN users u ON u.user_id = rr.requested_by LEFT JOIN employees e ON e.user_id = u.user_id";
    }

    $rowsSql = "
        SELECT
            rr.request_id, rr.request_code, rr.status, rr.requested_at, rr.reviewed_at, rr.manager_note,
            rr.current_stock AS requested_stock, rr.reorder_threshold AS requested_threshold, rr.requested_quantity,
            p.product_name, p.sku_code, p.unit, o.outlet_name,
            COALESCE(op.available_stock, rr.current_stock) AS current_stock,
            COALESCE(op.reorder_threshold, rr.reorder_threshold) AS current_threshold,
            $adminNoteSelect,
            $managerNameSelect
        FROM reorder_requests rr
        INNER JOIN products p ON p.id = rr.product_id
        INNER JOIN outlets o ON o.id = rr.outlet_id
        LEFT JOIN outlet_products op ON op.product_id = rr.product_id AND op.outlet_id = rr.outlet_id
        $joinManager
        ORDER BY
            CASE rr.status WHEN 'Pending' THEN 1 WHEN 'Approved' THEN 2 WHEN 'Rejected' THEN 3 ELSE 4 END,
            rr.requested_at DESC, rr.request_id DESC
    ";
    $rowsResult = mysqli_query($conn, $rowsSql);
    if ($rowsResult) {
        while ($row = mysqli_fetch_assoc($rowsResult)) {
            $reorderRows[] = $row;
        }
    }
}

$flashSuccess = $_SESSION['reorder_flash_success'] ?? '';
$flashError = $_SESSION['reorder_flash_error'] ?? '';
unset($_SESSION['reorder_flash_success'], $_SESSION['reorder_flash_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reorder Management</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/reorder-management.css?v=4">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>
    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>
        <div class="dashboard-content reorder-page">

            <div class="reorder-head">
                <h1>Reorder Management</h1>
                <p>Reorder Management <span>&gt;</span> All Requests</p>
            </div>

            <?php if ($flashSuccess !== '') { ?>
                <div class="reorder-flash success-flash"><i class="bi bi-check-circle"></i><span><?php echo h($flashSuccess); ?></span></div>
            <?php } ?>
            <?php if ($flashError !== '') { ?>
                <div class="reorder-flash error-flash"><i class="bi bi-x-circle"></i><span><?php echo h($flashError); ?></span></div>
            <?php } ?>
            <?php if ($setupError !== '') { ?>
                <div class="reorder-flash error-flash"><i class="bi bi-database-exclamation"></i><span><?php echo h($setupError); ?></span></div>
            <?php } ?>

            <div class="alert-strip">
                <i class="bi bi-exclamation-triangle"></i>
                <div>
                    <h6><?php echo h($stats['pending']); ?> Pending Reorder Requests</h6>
                    <p><?php echo h($stats['low_stock']); ?> products are below reorder threshold. Reorder requests will appear only after manager submits request.</p>
                </div>
            </div>

            <div class="kpi-grid">
                <div class="reorder-kpi-card">
                    <div class="kpi-icon pending-icon"><i class="bi bi-clock-history"></i></div>
                    <h5>Pending Requests</h5><h2><?php echo h($stats['pending']); ?></h2><p>Needs approval</p>
                </div>
                <div class="reorder-kpi-card">
                    <div class="kpi-icon approved-icon"><i class="bi bi-check-circle"></i></div>
                    <h5>Approved</h5><h2><?php echo h($stats['approved']); ?></h2><p>Supplier notified</p>
                </div>
                <div class="reorder-kpi-card">
                    <div class="kpi-icon lowstock-icon"><i class="bi bi-exclamation-triangle"></i></div>
                    <h5>Low Stock Items</h5><h2><?php echo h($stats['low_stock']); ?></h2><p>Below threshold</p>
                </div>
                <div class="reorder-kpi-card">
                    <div class="kpi-icon total-icon"><i class="bi bi-box-seam"></i></div>
                    <h5>Total Requests</h5><h2><?php echo h($stats['total']); ?></h2><p>All time</p>
                </div>
            </div>

            <div class="module-main-nav mt-4">
                <div class="main-nav-tabs">
                    <a href="reorder-management.php" class="main-nav-btn active">
                        <i class="bi bi-list-check"></i>
                        Reorder Requests
                    </a>
                    <a href="reorder-eligible-items.php" class="main-nav-btn">
                        <i class="bi bi-exclamation-triangle"></i>
                        Reorder Eligible Items
                    </a>
                </div>
            </div>

            <div class="reorder-panel mt-3">
                <div class="reorder-toolbar">
                    <div class="reorder-filters">
                        <button type="button" class="filter-btn tab-all active" data-status="all">
                            All (<span data-count="all"><?php echo h($stats['total']); ?></span>)
                        </button>
                        <button type="button" class="filter-btn tab-pending" data-status="pending">
                            Pending (<span data-count="pending"><?php echo h($stats['pending']); ?></span>)
                        </button>
                        <button type="button" class="filter-btn tab-approved" data-status="approved">
                            Approved (<span data-count="approved"><?php echo h($stats['approved']); ?></span>)
                        </button>
                        <button type="button" class="filter-btn tab-rejected" data-status="rejected">
                            Rejected (<span data-count="rejected"><?php echo h($stats['rejected']); ?></span>)
                        </button>
                    </div>
                    
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="reorderSearch" placeholder="Search by request ID, product name, SKU, branch...">
                    </div>
                    <div class="filter-wrap">
                        <i class="bi bi-funnel"></i>
                        <select id="branchFilter" class="toolbar-select has-icon">
                            <option value="all">All Branches</option>
                            <?php foreach ($branchOptions as $branchName) { ?>
                                <option value="<?php echo h($branchName); ?>"><?php echo h($branchName); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table reorder-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>REQUEST ID</th>
                                <th>PRODUCT</th>
                                <th>BRANCH</th>
                                <th>CURRENT STOCK</th>
                                <th>THRESHOLD</th>
                                <th>REQUESTED QTY</th>
                                <th>STATUS</th>
                                <th class="text-center">VIEW DETAILS</th>
                                <th class="text-center">ACTION</th>
                            </tr>
                        </thead>
                        <tbody id="reorderTableBody">
                            <?php if (empty($reorderRows)) { ?>
                                <tr class="empty-row" data-status="empty" data-branch="empty">
                                    <td colspan="9">
                                        <div class="empty-state">
                                            <i class="bi bi-inboxes"></i>
                                            <strong>No reorder requests found</strong>
                                            <span>Manager-submitted reorder requests will appear here.</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>

                            <?php foreach ($reorderRows as $row) {
                                $status = $row['status'];
                                $stockClass = ((float)$row['current_stock'] <= (float)$row['current_threshold']) ? 'stock-danger' : '';
                                $isHighlighted = ($highlightId === (int)$row['request_id']) ? 'highlight-row' : '';
                            ?>
                                <tr
                                    id="req-row-<?php echo h($row['request_id']); ?>"
                                    class="<?php echo h($isHighlighted); ?>"
                                    data-status="<?php echo h(strtolower($status)); ?>"
                                    data-branch="<?php echo h($row['outlet_name']); ?>"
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
                                    <td>
                                        <div class="branch-cell">
                                            <i class="bi bi-buildings"></i>
                                            <span><?php echo h($row["outlet_name"]); ?></span>
                                        </div>
                                    </td>
                                    <td class="<?php echo h($stockClass); ?>"><?php echo h(format_qty($row["current_stock"])); ?> <?php echo h($row['unit']); ?></td>
                                    <td><?php echo h(format_qty($row["current_threshold"])); ?> <?php echo h($row['unit']); ?></td>
                                    <td class="qty-blue"><?php echo h(format_qty($row["requested_quantity"])); ?> <?php echo h($row['unit']); ?></td>
                                    <td><span class="status-badge <?php echo h(get_status_class($status)); ?>"><?php echo h($status); ?></span></td>
                                    <td class="text-center">
                                        <button type="button" class="icon-btn view-btn js-view-details"
                                            data-id="<?php echo h($row['request_code']); ?>"
                                            data-product="<?php echo h($row['product_name']); ?>"
                                            data-sku="<?php echo h($row['sku_code']); ?>"
                                            data-branch="<?php echo h($row['outlet_name']); ?>"
                                            data-stock="<?php echo h(format_qty($row['current_stock'])); ?> <?php echo h($row['unit']); ?>"
                                            data-threshold="<?php echo h(format_qty($row['current_threshold'])); ?> <?php echo h($row['unit']); ?>"
                                            data-qty="<?php echo h(format_qty($row['requested_quantity'])); ?> <?php echo h($row['unit']); ?>"
                                            data-manager="<?php echo h($row['manager_name']); ?>"
                                            data-manager-note="<?php echo h($row['manager_note']); ?>"
                                            data-status="<?php echo h($status); ?>"
                                            data-created="<?php echo h($row['requested_at']); ?>"
                                            data-reviewed="<?php echo h($row['reviewed_at']); ?>"
                                            data-admin-note="<?php echo h($row['admin_note']); ?>"
                                            title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($status === "Pending") { ?>
                                            <div class="action-group" style="justify-content:center;">
                                                <form method="POST" class="reorder-action-form">
                                                    <input type="hidden" name="request_id" value="<?php echo h($row['request_id']); ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit" class="icon-btn approve-btn" title="Approve"><i class="bi bi-check-circle"></i></button>
                                                </form>
                                                <form method="POST" class="reorder-action-form">
                                                    <input type="hidden" name="request_id" value="<?php echo h($row['request_id']); ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button type="submit" class="icon-btn reject-btn" title="Reject"><i class="bi bi-x-circle"></i></button>
                                                </form>
                                            </div>
                                        <?php } else { ?>
                                            <span style="color:#64748b; font-weight:700;">-</span>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <div class="no-filter-result" id="noFilterResult" style="display:none;">
                    <i class="bi bi-search"></i>
                    <strong>No matching reorder request found</strong>
                    <span>Try changing the tab, search text, or branch filter.</span>
                </div>
            </div>

        </div>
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

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/reorder-management.js?v=4"></script>
</body>
</html>