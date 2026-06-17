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
$pageTitle = 'Reorder Eligible Items';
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

function get_priority_class($availableStock, $threshold)
{
    $availableStock = (float)$availableStock;
    $threshold = (float)$threshold;
    if ($threshold > 0 && $availableStock <= ($threshold * 0.5)) {
        return 'critical-eligible';
    }
    return 'warning-eligible';
}

function get_priority_text($availableStock, $threshold)
{
    return get_priority_class($availableStock, $threshold) === 'critical-eligible' ? 'Critical' : 'Eligible';
}

function reorder_table_exists(mysqli $conn): bool
{
    $sql = "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reorder_requests' LIMIT 1";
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

        $notifySql = "INSERT INTO admin_notifications (user_id, notification_type, title, message, reference_type, reference_id, redirect_url, is_read) VALUES (NULL, 'Reorder Request', 'New Reorder Request', ?, 'reorder_request', ?, '/SmartInventory/pages/admin/reorder/reorder-management.php', 0)";
        $notifyStmt = mysqli_prepare($conn, $notifySql);
        if ($notifyStmt) {
            $message = 'Manager submitted a reorder request from ' . $managerOutlet['outlet_name'] . '.';
            mysqli_stmt_bind_param($notifyStmt, "si", $message, $newRequestId);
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

$eligibleRows = [];
$allBranchProducts = [];

if ($tableReady && $outletId > 0) {
    $eligibleSql = "
        SELECT op.product_id, op.available_stock, op.reorder_threshold, op.updated_at, p.product_name, p.sku_code, p.brand, p.unit, pr.request_id AS pending_request_id
        FROM outlet_products op
        INNER JOIN products p ON p.id = op.product_id
        LEFT JOIN reorder_requests pr ON pr.product_id = op.product_id AND pr.outlet_id = op.outlet_id AND pr.status = 'Pending'
        WHERE op.outlet_id = ? AND p.status = 'Active' AND op.reorder_threshold > 0 AND op.available_stock <= op.reorder_threshold
        ORDER BY op.available_stock ASC, op.reorder_threshold DESC, p.product_name ASC
    ";
    $eligibleStmt = mysqli_prepare($conn, $eligibleSql);
    if ($eligibleStmt) {
        mysqli_stmt_bind_param($eligibleStmt, "i", $outletId);
        mysqli_stmt_execute($eligibleStmt);
        $eligibleResult = mysqli_stmt_get_result($eligibleStmt);
        if ($eligibleResult) {
            while ($row = mysqli_fetch_assoc($eligibleResult)) {
                $eligibleRows[] = $row;
            }
        }
        mysqli_stmt_close($eligibleStmt);
    }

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
    <title>Reorder Eligible Items</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/manager/sidebar.css">
    <link rel="stylesheet" href="../../css/manager/topbar.css">
    <link rel="stylesheet" href="../../css/manager/dashboard.css">
    <link rel="stylesheet" href="../../css/manager/reorder-requests.css?v=5">
</head>
<body>

<div class="dashboard-layout">
    <?php include(__DIR__ . "/../../includes/manager/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include(__DIR__ . "/../../includes/manager/topbar.php"); ?>

        <div class="dashboard-content reorder-page">

            <div class="reorder-head">
                <h1>Reorder Eligible Items</h1>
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

            <div class="module-main-nav mt-4">
                <div class="main-nav-tabs">
                    <a href="reorder-requests.php" class="main-nav-btn">
                        <i class="bi bi-list-check"></i>
                        Reorder Requests
                    </a>
                    <a href="reorder-eligible-items.php" class="main-nav-btn active">
                        <i class="bi bi-exclamation-triangle"></i>
                        Reorder Eligible Items
                    </a>
                </div>
                <button type="button" class="create-btn" id="openReorderModal" <?php echo empty($allBranchProducts) ? 'disabled' : ''; ?>>
                    <i class="bi bi-plus-lg"></i>
                    Create Request
                </button>
            </div>

            <div class="reorder-panel eligible-panel mt-4">
                <div class="panel-title-row">
                    <div>
                        <h3>Reorder Eligible Items</h3>
                        <p>Only low-stock products from <?php echo h($outletName); ?> are listed.</p>
                    </div>
                </div>

                <div class="reorder-toolbar">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="eligibleSearch" placeholder="Search eligible product by name, SKU, or brand...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table reorder-table eligible-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>PRODUCT</th>
                                <th>AVAILABLE STOCK</th>
                                <th>THRESHOLD</th>
                                <th>PRIORITY</th>
                                <th>LAST UPDATED</th>
                                <th class="text-end">ACTION</th>
                            </tr>
                        </thead>

                        <tbody id="eligibleTableBody">
                            <?php if (empty($eligibleRows)) { ?>
                                <tr class="empty-row">
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <i class="bi bi-check-circle text-success"></i>
                                            <strong>No reorder eligible item found</strong>
                                            <span>All products have sufficient stock.</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>

                            <?php foreach ($eligibleRows as $row) {
                                $priorityClass = get_priority_class($row['available_stock'], $row['reorder_threshold']);
                                $priorityText = get_priority_text($row['available_stock'], $row['reorder_threshold']);
                                $hasPending = !empty($row['pending_request_id']);
                            ?>
                                <tr>
                                    <td>
                                        <div class="product-cell">
                                            <strong><?php echo h($row["product_name"]); ?></strong>
                                            <small><?php echo h($row["sku_code"]); ?></small>

                                            <?php if (!empty($row["brand"])) { ?>
                                                <small>Brand: <?php echo h($row["brand"]); ?></small>
                                            <?php } ?>
                                        </div>
                                    </td>

                                    <td class="stock-danger">
                                        <?php echo h(format_qty($row["available_stock"])); ?>
                                        <?php echo h($row["unit"]); ?>
                                    </td>

                                    <td>
                                        <?php echo h(format_qty($row["reorder_threshold"])); ?>
                                        <?php echo h($row["unit"]); ?>
                                    </td>

                                    <td>
                                        <span class="eligibility-badge <?php echo h($priorityClass); ?>">
                                            <?php echo h($priorityText); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php echo h(date('Y-m-d', strtotime($row["updated_at"]))); ?>
                                    </td>

                                    <td class="text-end">
                                        <?php if ($hasPending) { ?>
                                            <button type="button" class="row-create-btn pending-disabled" disabled>
                                                Request Pending
                                            </button>
                                        <?php } else { ?>
                                            <button
                                                type="button"
                                                class="row-create-btn js-row-create"
                                                data-product-id="<?php echo h($row['product_id']); ?>"
                                                data-product-name="<?php echo h($row['product_name']); ?>"
                                                data-stock="<?php echo h($row['available_stock']); ?>"
                                                data-threshold="<?php echo h($row['reorder_threshold']); ?>"
                                                data-unit="<?php echo h($row['unit']); ?>"
                                            >
                                                Create Request
                                            </button>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="no-filter-result" id="eligibleNoResult" style="display:none;">
                    <i class="bi bi-search"></i>
                    <strong>No matching eligible item found</strong>
                    <span>Try changing the search text.</span>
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

<script src="../../js/manager/sidebar.js"></script>
<script src="../../js/manager/reorder-requests.js?v=5"></script>
</body>
</html>
