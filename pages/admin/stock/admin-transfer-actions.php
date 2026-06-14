<?php
/**
 * Admin Transfer Actions
 * Handles: approve, reject, cancel
 * Returns JSON.
 */
require_once __DIR__ . '/../../../config.php';
$allowed_roles = ['admin'];
require_once __DIR__ . '/../../../auth/session_check.php';
require_once __DIR__ . '/../../../includes/notification_helper.php';

header('Content-Type: application/json');

$user_id     = (int)$_SESSION['user_id'];
$action      = $_POST['action'] ?? '';
$transfer_id = (int)($_POST['transfer_id'] ?? 0);

if (!$transfer_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid transfer ID.']);
    exit;
}

/* ------------------------------------------------------------------
 * Helper: get manager user_id for a given outlet
 * ------------------------------------------------------------------ */
function getManagerIdByOutlet($conn, $outlet_id)
{
    $sql  = "SELECT u.user_id
             FROM employees e
             JOIN outlets o ON o.outlet_code = e.assigned_branch
             JOIN users u   ON u.user_id = e.user_id
             WHERE o.id = ? AND u.user_role = 'manager' AND e.status = 'active'
             LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return null;
    mysqli_stmt_bind_param($stmt, "i", $outlet_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    return $row ? (int)$row['user_id'] : null;
}

/* ------------------------------------------------------------------
 * Helper: get outlet name
 * ------------------------------------------------------------------ */
function getOutletName($conn, $outlet_id)
{
    $sql  = "SELECT outlet_name FROM outlets WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return 'Unknown Branch';
    mysqli_stmt_bind_param($stmt, "i", $outlet_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    return $row ? $row['outlet_name'] : 'Unknown Branch';
}

/* ------------------------------------------------------------------
 * Fetch transfer record
 * ------------------------------------------------------------------ */
$sql  = "SELECT st.*, p.product_name, p.unit
         FROM stock_transfers st
         JOIN products p ON p.id = st.product_id
         WHERE st.transfer_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $transfer_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$tr  = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$tr) {
    echo json_encode(['success' => false, 'message' => 'Transfer not found.']);
    exit;
}

$p_name = $tr['product_name'];
$unit   = $tr['unit'];

/* ==================================================================
 * ACTION: APPROVE
 * Allowed only when status = Pending
 * ================================================================== */
if ($action === 'approve') {
    if ($tr['status'] !== 'Pending') {
        echo json_encode(['success' => false, 'message' => 'Transfer is not in Pending status.']);
        exit;
    }

    $product_id       = (int)$tr['product_id'];
    $from_outlet_id   = (int)$tr['from_outlet_id'];
    $to_outlet_id     = (int)$tr['to_outlet_id'];
    $requested_qty    = (float)$tr['requested_quantity'];
    $approved_quantity = (float)($_POST['approved_quantity'] ?? 0);
    $admin_note       = trim($_POST['admin_note'] ?? '');

    if ($approved_quantity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Approved quantity must be greater than zero.']);
        exit;
    }

    if ($approved_quantity != $requested_qty && $admin_note === '') {
        echo json_encode(['success' => false, 'message' => 'Adjustment reason is required when approved quantity differs from requested quantity.']);
        exit;
    }

    /* Compute usable (effective) stock */
    $actual_sql  = "SELECT COALESCE(available_stock, 0) AS actual FROM outlet_products WHERE product_id = ? AND outlet_id = ?";
    $actual_stmt = mysqli_prepare($conn, $actual_sql);
    mysqli_stmt_bind_param($actual_stmt, "ii", $product_id, $from_outlet_id);
    mysqli_stmt_execute($actual_stmt);
    $actual_res  = mysqli_stmt_get_result($actual_stmt);
    $actual_row  = mysqli_fetch_assoc($actual_res);
    $actual_stock = $actual_row ? (float)$actual_row['actual'] : 0;
    mysqli_stmt_close($actual_stmt);

    /* Reserved = other approved/dispatch transfers for same product+from_outlet, excluding this one */
    $resv_sql  = "SELECT COALESCE(SUM(approved_quantity), 0) AS reserved
                  FROM stock_transfers
                  WHERE product_id = ? AND from_outlet_id = ?
                    AND status IN ('Admin Approved', 'Dispatch Confirmed')
                    AND transfer_id != ?";
    $resv_stmt = mysqli_prepare($conn, $resv_sql);
    mysqli_stmt_bind_param($resv_stmt, "iii", $product_id, $from_outlet_id, $transfer_id);
    mysqli_stmt_execute($resv_stmt);
    $resv_res    = mysqli_stmt_get_result($resv_stmt);
    $resv_row    = mysqli_fetch_assoc($resv_res);
    $reserved    = (float)$resv_row['reserved'];
    $usable      = $actual_stock - $reserved;
    mysqli_stmt_close($resv_stmt);

    if ($approved_quantity > $usable) {
        echo json_encode([
            'success'  => false,
            'message'  => "Approved quantity ($approved_quantity) exceeds usable stock ($usable). Actual: $actual_stock, Reserved by others: $reserved"
        ]);
        exit;
    }

    /* Update transfer */
    $upd  = "UPDATE stock_transfers
              SET status = 'Admin Approved', approved_quantity = ?, admin_note = ?,
                  approved_by = ?, approved_at = NOW(), updated_at = NOW()
              WHERE transfer_id = ? AND status = 'Pending'";
    $upds = mysqli_prepare($conn, $upd);
    mysqli_stmt_bind_param($upds, "dsii", $approved_quantity, $admin_note, $user_id, $transfer_id);

    if (!mysqli_stmt_execute($upds) || mysqli_stmt_affected_rows($upds) === 0) {
        echo json_encode(['success' => false, 'message' => 'Failed to approve transfer (concurrent update?).']);
        exit;
    }
    mysqli_stmt_close($upds);

    $from_name = getOutletName($conn, $from_outlet_id);
    $to_name   = getOutletName($conn, $to_outlet_id);

    /* Notify sender manager */
    $sender_id = getManagerIdByOutlet($conn, $from_outlet_id);
    if ($sender_id) {
        createOrReplaceTransferNotification(
            $conn, 'manager', $sender_id,
            'Dispatch Required',
            'Transfer Approved – Dispatch Required',
            "Admin approved transfer $tr[transfer_code]: $approved_quantity $unit of $p_name from $from_name to $to_name. Please confirm dispatch.",
            $transfer_id,
            '/SmartInventory/pages/manager/branch-stock-management.php?panel=transferPanel&highlight_transfer_id=' . $transfer_id
        );
    }

    /* Notify receiver manager */
    $receiver_id = getManagerIdByOutlet($conn, $to_outlet_id);
    if ($receiver_id) {
        $note_suffix = ($approved_quantity != $requested_qty && $admin_note !== '')
            ? " Adjustment reason: $admin_note"
            : '';
        createOrReplaceTransferNotification(
            $conn, 'manager', $receiver_id,
            'Transfer Approved',
            'Transfer Request Approved',
            "Admin approved $approved_quantity $unit of $p_name from $from_name. Awaiting dispatch." . $note_suffix,
            $transfer_id,
            '/SmartInventory/pages/manager/branch-stock-management.php?panel=transferPanel&highlight_transfer_id=' . $transfer_id
        );
    }

    echo json_encode(['success' => true]);
    exit;
}

/* ==================================================================
 * ACTION: REJECT
 * Allowed only when status = Pending
 * ================================================================== */
if ($action === 'reject') {
    if ($tr['status'] !== 'Pending') {
        echo json_encode(['success' => false, 'message' => 'Transfer is not in Pending status.']);
        exit;
    }

    $admin_note = trim($_POST['admin_note'] ?? '');

    $upd  = "UPDATE stock_transfers
              SET status = 'Rejected', admin_note = ?, approved_quantity = NULL,
                  approved_by = ?, approved_at = NOW(), updated_at = NOW()
              WHERE transfer_id = ? AND status = 'Pending'";
    $upds = mysqli_prepare($conn, $upd);
    mysqli_stmt_bind_param($upds, "sii", $admin_note, $user_id, $transfer_id);

    if (!mysqli_stmt_execute($upds) || mysqli_stmt_affected_rows($upds) === 0) {
        echo json_encode(['success' => false, 'message' => 'Failed to reject transfer.']);
        exit;
    }
    mysqli_stmt_close($upds);

    /* Notify receiver manager only */
    $receiver_id = getManagerIdByOutlet($conn, (int)$tr['to_outlet_id']);
    if ($receiver_id) {
        $msg = "Admin rejected your transfer request ($tr[transfer_code]) for $p_name.";
        if ($admin_note !== '') $msg .= " Reason: $admin_note";
        createOrReplaceTransferNotification(
            $conn, 'manager', $receiver_id,
            'Transfer Rejected',
            'Transfer Request Rejected',
            $msg,
            $transfer_id,
            '/SmartInventory/pages/manager/branch-stock-management.php?panel=historyPanel&highlight_transfer_id=' . $transfer_id
        );
    }

    echo json_encode(['success' => true]);
    exit;
}

/* ==================================================================
 * ACTION: CANCEL
 * Allowed only when status = Admin Approved OR Dispatch Confirmed
 * ================================================================== */
if ($action === 'cancel') {
    if (!in_array($tr['status'], ['Admin Approved', 'Dispatch Confirmed'])) {
        echo json_encode(['success' => false, 'message' => 'Transfer cannot be cancelled in current status: ' . $tr['status']]);
        exit;
    }

    $admin_note = trim($_POST['admin_note'] ?? '');
    if ($admin_note === '') {
        echo json_encode(['success' => false, 'message' => 'Cancellation reason is required.']);
        exit;
    }

    $upd  = "UPDATE stock_transfers
              SET status = 'Cancelled', admin_note = ?,
                  cancelled_by = ?, cancelled_at = NOW(), updated_at = NOW()
              WHERE transfer_id = ? AND status IN ('Admin Approved', 'Dispatch Confirmed')";
    $upds = mysqli_prepare($conn, $upd);
    mysqli_stmt_bind_param($upds, "sii", $admin_note, $user_id, $transfer_id);

    if (!mysqli_stmt_execute($upds) || mysqli_stmt_affected_rows($upds) === 0) {
        echo json_encode(['success' => false, 'message' => 'Failed to cancel transfer (concurrent update?).']);
        exit;
    }
    mysqli_stmt_close($upds);

    $from_outlet_id = (int)$tr['from_outlet_id'];
    $to_outlet_id   = (int)$tr['to_outlet_id'];
    $from_name      = getOutletName($conn, $from_outlet_id);
    $to_name        = getOutletName($conn, $to_outlet_id);
    $hist_url       = '/SmartInventory/pages/manager/branch-stock-management.php?panel=historyPanel&highlight_transfer_id=' . $transfer_id;

    /* Notify sender manager */
    $sender_id = getManagerIdByOutlet($conn, $from_outlet_id);
    if ($sender_id) {
        createOrReplaceTransferNotification(
            $conn, 'manager', $sender_id,
            'Transfer Cancelled',
            'Transfer Has Been Cancelled',
            "Admin cancelled transfer $tr[transfer_code] for $p_name from $from_name to $to_name. Reason: $admin_note",
            $transfer_id,
            $hist_url
        );
    }

    /* Notify receiver manager */
    $receiver_id = getManagerIdByOutlet($conn, $to_outlet_id);
    if ($receiver_id) {
        createOrReplaceTransferNotification(
            $conn, 'manager', $receiver_id,
            'Transfer Cancelled',
            'Transfer Has Been Cancelled',
            "Admin cancelled transfer $tr[transfer_code] for $p_name from $from_name. Reason: $admin_note",
            $transfer_id,
            $hist_url
        );
    }

    /* Notify admin (broadcast, user_id = NULL) */
    createOrReplaceTransferNotification(
        $conn, 'admin', null,
        'Transfer Cancelled',
        'Transfer Cancelled by Admin',
        "Transfer $tr[transfer_code] for $p_name has been cancelled.",
        $transfer_id,
        '/SmartInventory/pages/admin/stock/transfer-history.php?highlight_transfer_id=' . $transfer_id
    );

    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action.']);
?>
