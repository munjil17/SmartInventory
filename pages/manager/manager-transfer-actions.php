<?php
/**
 * Manager Transfer Actions
 * Handles:
 *   create_transfer       – receiver manager submits request
 *   get_source_products   – AJAX: products with usable stock for a source outlet
 *   get_usable_stock      – AJAX: usable stock for a specific product+outlet
 *   confirm_dispatch      – sender manager confirms dispatch
 *   confirm_received      – receiver manager completes transfer (actual stock movement)
 */

require_once __DIR__ . '/../../config.php';
$allowed_roles = ['manager'];
require_once __DIR__ . '/../../auth/session_check.php';
require_once __DIR__ . '/../../includes/notification_helper.php';
require_once __DIR__ . '/../../includes/stock_summary_helper.php';

header('Content-Type: application/json');

$user_id = (int)$_SESSION['user_id'];
$action  = $_POST['action'] ?? '';

/* ------------------------------------------------------------------
 * Resolve manager's assigned outlet
 * ------------------------------------------------------------------ */
$manager_outlet_id = null;
$emp_sql  = "SELECT o.id FROM employees e JOIN outlets o ON e.assigned_branch = o.outlet_code WHERE e.user_id = ?";
$emp_stmt = mysqli_prepare($conn, $emp_sql);
mysqli_stmt_bind_param($emp_stmt, "i", $user_id);
mysqli_stmt_execute($emp_stmt);
$emp_res = mysqli_stmt_get_result($emp_stmt);
if ($row = mysqli_fetch_assoc($emp_res)) {
    $manager_outlet_id = (int)$row['id'];
}
mysqli_stmt_close($emp_stmt);

if (!$manager_outlet_id) {
    echo json_encode(['success' => false, 'message' => 'No branch assigned to this manager.']);
    exit;
}

/* ------------------------------------------------------------------
 * Helper: usable stock = actual - reserved
 * reserved = SUM(approved_quantity) where status IN ('Admin Approved','Dispatch Confirmed')
 * ------------------------------------------------------------------ */
function getUsableStock($conn, $product_id, $outlet_id, $exclude_transfer_id = 0)
{
    $product_id  = (int)$product_id;
    $outlet_id   = (int)$outlet_id;

    // Actual available from outlet_products
    $a_sql  = "SELECT COALESCE(available_stock, 0) AS actual FROM outlet_products WHERE product_id = ? AND outlet_id = ?";
    $a_stmt = mysqli_prepare($conn, $a_sql);
    mysqli_stmt_bind_param($a_stmt, "ii", $product_id, $outlet_id);
    mysqli_stmt_execute($a_stmt);
    $a_res  = mysqli_stmt_get_result($a_stmt);
    $a_row  = mysqli_fetch_assoc($a_res);
    $actual = $a_row ? (float)$a_row['actual'] : 0;
    mysqli_stmt_close($a_stmt);

    // Reserved by active transfers (exclude current transfer if re-checking)
    $r_sql  = "SELECT COALESCE(SUM(approved_quantity), 0) AS reserved
               FROM stock_transfers
               WHERE product_id = ? AND from_outlet_id = ?
                 AND status IN ('Admin Approved', 'Dispatch Confirmed')
                 AND transfer_id != ?";
    $r_stmt = mysqli_prepare($conn, $r_sql);
    $excl   = (int)$exclude_transfer_id;
    mysqli_stmt_bind_param($r_stmt, "iii", $product_id, $outlet_id, $excl);
    mysqli_stmt_execute($r_stmt);
    $r_res    = mysqli_stmt_get_result($r_stmt);
    $r_row    = mysqli_fetch_assoc($r_res);
    $reserved = (float)$r_row['reserved'];
    mysqli_stmt_close($r_stmt);

    return [
        'actual'   => $actual,
        'reserved' => $reserved,
        'usable'   => max(0, $actual - $reserved),
    ];
}

/* ------------------------------------------------------------------
 * Helper: get outlet name
 * ------------------------------------------------------------------ */
function getOutletNameM($conn, $outlet_id)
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
 * Helper: get manager user_id for a given outlet
 * ------------------------------------------------------------------ */
function getManagerByOutlet($conn, $outlet_id)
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

/* ==================================================================
 * ACTION: CREATE TRANSFER REQUEST
 * Receiver manager submits a request to get stock from another branch.
 * ================================================================== */
if ($action === 'create_transfer') {
    $from_outlet_id = (int)($_POST['from_outlet_id'] ?? 0);
    $to_outlet_id   = (int)($_POST['to_outlet_id']   ?? 0);
    $product_id     = (int)($_POST['product_id']      ?? 0);
    $quantity       = (float)($_POST['requested_quantity'] ?? 0);
    $reason         = trim($_POST['reason'] ?? '');

    /* Validate: to_outlet must be manager's branch */
    if ($to_outlet_id !== $manager_outlet_id) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized: receiver branch mismatch.']);
        exit;
    }

    if ($from_outlet_id <= 0 || $from_outlet_id === $to_outlet_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid source branch. Cannot transfer to the same branch.']);
        exit;
    }

    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product.']);
        exit;
    }

    if ($quantity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Transfer quantity must be greater than zero.']);
        exit;
    }

    /* Check usable stock in source branch */
    $stock = getUsableStock($conn, $product_id, $from_outlet_id);
    if ($quantity > $stock['usable']) {
        echo json_encode([
            'success' => false,
            'message' => "Requested quantity ($quantity) exceeds usable stock in source branch ({$stock['usable']}). " .
                         "Actual: {$stock['actual']}, Reserved by other transfers: {$stock['reserved']}"
        ]);
        exit;
    }

    /* Generate unique transfer code */
    $transfer_code = 'TR-' . strtoupper(substr(md5(uniqid((string)rand(), true)), 0, 8));

    $ins  = "INSERT INTO stock_transfers
                 (transfer_code, product_id, from_outlet_id, to_outlet_id,
                  requested_quantity, status, reason, requested_by, requested_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, 'Pending', ?, ?, NOW(), NOW(), NOW())";
    $istmt = mysqli_prepare($conn, $ins);
    mysqli_stmt_bind_param($istmt, "siiidsi", $transfer_code, $product_id, $from_outlet_id, $to_outlet_id,
                           $quantity, $reason, $user_id);

    if (!mysqli_stmt_execute($istmt)) {
        echo json_encode(['success' => false, 'message' => 'Failed to create transfer request.']);
        exit;
    }
    $transfer_id = (int)mysqli_insert_id($conn);
    mysqli_stmt_close($istmt);

    /* Get product name for notifications */
    $pn_sql  = "SELECT product_name FROM products WHERE id = ?";
    $pn_stmt = mysqli_prepare($conn, $pn_sql);
    mysqli_stmt_bind_param($pn_stmt, "i", $product_id);
    mysqli_stmt_execute($pn_stmt);
    $pn_res  = mysqli_stmt_get_result($pn_stmt);
    $pn_row  = mysqli_fetch_assoc($pn_res);
    $p_name  = $pn_row ? $pn_row['product_name'] : 'a product';
    mysqli_stmt_close($pn_stmt);

    $from_name = getOutletNameM($conn, $from_outlet_id);
    $to_name   = getOutletNameM($conn, $to_outlet_id);

    /* Notify admin (broadcast) */
    createOrReplaceTransferNotification(
        $conn, 'admin', null,
        'Transfer Request',
        'New Transfer Request',
        "Receiver branch ($to_name) requested $quantity unit(s) of $p_name from $from_name.",
        $transfer_id,
        '/SmartInventory/pages/admin/stock/transfers.php?highlight_transfer_id=' . $transfer_id
    );

    echo json_encode(['success' => true, 'message' => 'Transfer request submitted successfully.', 'transfer_id' => $transfer_id]);
    exit;
}

/* ==================================================================
 * ACTION: GET SOURCE PRODUCTS (AJAX)
 * Returns products available (with usable stock > 0) in source outlet.
 * ================================================================== */
if ($action === 'get_source_products') {
    $from_outlet_id = (int)($_POST['from_outlet_id'] ?? 0);
    if ($from_outlet_id <= 0) {
        echo json_encode(['success' => false, 'products' => []]);
        exit;
    }

    /* Fetch products with actual available_stock > 0 */
    $sql  = "SELECT op.product_id, p.product_name, p.sku_code, p.unit, op.available_stock AS actual_stock
             FROM outlet_products op
             JOIN products p ON p.id = op.product_id
             WHERE op.outlet_id = ? AND p.status = 'Active' AND op.available_stock > 0
             ORDER BY p.product_name ASC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $from_outlet_id);
    mysqli_stmt_execute($stmt);
    $res  = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);

    /* Compute usable stock for each product */
    $products = [];
    foreach ($rows as $row) {
        $stock = getUsableStock($conn, $row['product_id'], $from_outlet_id);
        if ($stock['usable'] > 0) {
            $products[] = [
                'product_id'   => $row['product_id'],
                'product_name' => $row['product_name'],
                'sku_code'     => $row['sku_code'],
                'unit'         => $row['unit'],
                'usable_stock' => $stock['usable'],
                'actual_stock' => $stock['actual'],
                'reserved'     => $stock['reserved'],
            ];
        }
    }

    echo json_encode(['success' => true, 'products' => $products]);
    exit;
}

/* ==================================================================
 * ACTION: GET USABLE STOCK (AJAX)
 * Returns usable stock for a specific product+outlet combination.
 * ================================================================== */
if ($action === 'get_usable_stock') {
    $from_outlet_id = (int)($_POST['from_outlet_id'] ?? 0);
    $product_id     = (int)($_POST['product_id'] ?? 0);

    if ($from_outlet_id <= 0 || $product_id <= 0) {
        echo json_encode(['success' => true, 'usable_stock' => 0, 'actual_stock' => 0, 'reserved' => 0, 'unit' => '']);
        exit;
    }

    $stock = getUsableStock($conn, $product_id, $from_outlet_id);

    /* Get unit */
    $u_sql  = "SELECT unit FROM products WHERE id = ?";
    $u_stmt = mysqli_prepare($conn, $u_sql);
    mysqli_stmt_bind_param($u_stmt, "i", $product_id);
    mysqli_stmt_execute($u_stmt);
    $u_res = mysqli_stmt_get_result($u_stmt);
    $u_row = mysqli_fetch_assoc($u_res);
    $unit  = $u_row ? $u_row['unit'] : '';
    mysqli_stmt_close($u_stmt);

    echo json_encode([
        'success'      => true,
        'usable_stock' => $stock['usable'],
        'actual_stock' => $stock['actual'],
        'reserved'     => $stock['reserved'],
        'unit'         => $unit,
    ]);
    exit;
}

/* ==================================================================
 * ACTION: CONFIRM DISPATCH
 * Sender manager confirms goods are dispatched.
 * Status: Admin Approved → Dispatch Confirmed
 * No physical stock change yet.
 * ================================================================== */
if ($action === 'confirm_dispatch') {
    $transfer_id = (int)($_POST['transfer_id'] ?? 0);
    if (!$transfer_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid transfer ID.']);
        exit;
    }

    /* Fetch transfer */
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
    if ($tr['status'] !== 'Admin Approved') {
        echo json_encode(['success' => false, 'message' => 'Transfer is not in Admin Approved status.']);
        exit;
    }
    if ((int)$tr['from_outlet_id'] !== $manager_outlet_id) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized: you are not the sender branch manager.']);
        exit;
    }

    $upd  = "UPDATE stock_transfers
              SET status = 'Dispatch Confirmed', dispatched_by = ?, dispatched_at = NOW(), updated_at = NOW()
              WHERE transfer_id = ? AND status = 'Admin Approved'";
    $upds = mysqli_prepare($conn, $upd);
    mysqli_stmt_bind_param($upds, "ii", $user_id, $transfer_id);

    if (!mysqli_stmt_execute($upds) || mysqli_stmt_affected_rows($upds) === 0) {
        echo json_encode(['success' => false, 'message' => 'Failed to confirm dispatch (concurrent update?).']);
        exit;
    }
    mysqli_stmt_close($upds);

    $from_name = getOutletNameM($conn, (int)$tr['from_outlet_id']);
    $to_name   = getOutletNameM($conn, (int)$tr['to_outlet_id']);
    $p_name    = $tr['product_name'];
    $unit      = $tr['unit'];
    $app_qty   = (float)$tr['approved_quantity'];

    /* Notify admin */
    createOrReplaceTransferNotification(
        $conn, 'admin', null,
        'Dispatch Confirmed',
        'Transfer Dispatch Confirmed',
        "Sender branch ($from_name) confirmed dispatch of $app_qty $unit $p_name to $to_name. Transfer: $tr[transfer_code].",
        $transfer_id,
        '/SmartInventory/pages/admin/stock/transfers.php?highlight_transfer_id=' . $transfer_id
    );

    /* Notify receiver manager */
    $receiver_id = getManagerByOutlet($conn, (int)$tr['to_outlet_id']);
    if ($receiver_id) {
        createOrReplaceTransferNotification(
            $conn, 'manager', $receiver_id,
            'Product On The Way',
            'Product Dispatched – Awaiting Receipt',
            "$from_name has dispatched $app_qty $unit of $p_name. Please confirm receipt when goods arrive.",
            $transfer_id,
            '/SmartInventory/pages/manager/branch-stock-management.php?panel=transferPanel&highlight_transfer_id=' . $transfer_id
        );
    }

    echo json_encode(['success' => true]);
    exit;
}

/* ==================================================================
 * ACTION: CONFIRM RECEIVED (COMPLETE TRANSFER)
 * Receiver manager marks transfer as completed.
 * FEFO-based stock deduction from source batches.
 * New batches inserted into destination outlet.
 * Full recalculation of outlet_products and products global summary.
 * Uses database transaction with FOR UPDATE locks.
 * ================================================================== */
if ($action === 'confirm_received') {
    $transfer_id = (int)($_POST['transfer_id'] ?? 0);
    if (!$transfer_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid transfer ID.']);
        exit;
    }

    /* Begin transaction */
    mysqli_begin_transaction($conn);

    try {
        /* Lock the transfer row */
        $lock_sql  = "SELECT * FROM stock_transfers WHERE transfer_id = ? FOR UPDATE";
        $lock_stmt = mysqli_prepare($conn, $lock_sql);
        mysqli_stmt_bind_param($lock_stmt, "i", $transfer_id);
        mysqli_stmt_execute($lock_stmt);
        $lock_res = mysqli_stmt_get_result($lock_stmt);
        $tr       = mysqli_fetch_assoc($lock_res);
        mysqli_stmt_close($lock_stmt);

        if (!$tr) {
            throw new Exception('Transfer not found.');
        }
        if ($tr['status'] !== 'Dispatch Confirmed') {
            throw new Exception('Transfer is not in Dispatch Confirmed status.');
        }

        $from_outlet_id = (int)$tr['from_outlet_id'];
        $to_outlet_id   = (int)$tr['to_outlet_id'];
        $product_id     = (int)$tr['product_id'];
        $qty_needed     = (float)$tr['approved_quantity'];

        /* Permission: must be receiver manager */
        if ($to_outlet_id !== $manager_outlet_id) {
            throw new Exception('Unauthorized: you are not the receiver branch manager.');
        }

        if ($qty_needed <= 0) {
            throw new Exception('Approved quantity is invalid (<= 0).');
        }

        /* ---- FEFO batch selection from source outlet ----
           Priority: batches with expiry_date (valid, non-null, non-zero) first (earliest first),
           then batches with no expiry date (NULL / 0000-00-00), all with quantity_available > 0.
        */
        $batch_sql  = "SELECT *
                       FROM product_batches
                       WHERE product_id = ? AND outlet_id = ? AND quantity_available > 0
                       ORDER BY
                           CASE
                               WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '' THEN 1
                               ELSE 0
                           END ASC,
                           expiry_date ASC,
                           batch_id ASC
                       FOR UPDATE";
        $batch_stmt = mysqli_prepare($conn, $batch_sql);
        mysqli_stmt_bind_param($batch_stmt, "ii", $product_id, $from_outlet_id);
        mysqli_stmt_execute($batch_stmt);
        $batch_res = mysqli_stmt_get_result($batch_stmt);

        $batches          = [];
        $total_avail_src  = 0;
        while ($b = mysqli_fetch_assoc($batch_res)) {
            $batches[]       = $b;
            $total_avail_src += (float)$b['quantity_available'];
        }
        mysqli_stmt_close($batch_stmt);

        if ($total_avail_src < $qty_needed) {
            throw new Exception(
                "Insufficient physical stock in source branch. Available: $total_avail_src, Required: $qty_needed"
            );
        }

        /* ---- Deduct from source, insert into destination ---- */
        $remaining = $qty_needed;

        foreach ($batches as $b) {
            if ($remaining <= 0) break;

            $avail       = (float)$b['quantity_available'];
            $take        = min($avail, $remaining);
            $remaining  -= $take;
            $new_avail   = $avail - $take;

            /* Source batch: update quantity_available, total_in_stock_price, status */
            $new_in_stock_price = $new_avail * (float)$b['buying_price'];
            $new_status         = ($new_avail <= 0) ? 'Sold Out' : 'Available';

            $upd_src  = "UPDATE product_batches
                         SET quantity_available = ?, total_in_stock_price = ?, status = ?, updated_at = NOW()
                         WHERE batch_id = ?";
            $upd_stmt = mysqli_prepare($conn, $upd_src);
            mysqli_stmt_bind_param($upd_stmt, "ddsi", $new_avail, $new_in_stock_price, $new_status, $b['batch_id']);
            if (!mysqli_stmt_execute($upd_stmt)) {
                throw new Exception('Failed to deduct from source batch ' . $b['batch_id']);
            }
            mysqli_stmt_close($upd_stmt);

            /* Destination batch: insert new */
            $new_batch_code     = 'TR-' . $tr['transfer_code'] . '-B' . $b['batch_id'];
            $dest_stock_price   = $take * (float)$b['buying_price'];
            $dest_expiry        = $b['expiry_date']; // preserve original expiry

            $ins_dst  = "INSERT INTO product_batches
                             (product_id, outlet_id, supplier_id, batch_code,
                              quantity_received, quantity_available, buying_price,
                              total_stock_price, total_in_stock_price,
                              expiry_date, received_date, status, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), 'Available', NOW(), NOW())";
            $ins_stmt = mysqli_prepare($conn, $ins_dst);
            mysqli_stmt_bind_param(
                $ins_stmt, "iiisddddds",
                $product_id, $to_outlet_id, $b['supplier_id'], $new_batch_code,
                $take, $take, $b['buying_price'],
                $dest_stock_price, $dest_stock_price,
                $dest_expiry
            );
            if (!mysqli_stmt_execute($ins_stmt)) {
                throw new Exception('Failed to insert destination batch for source batch ' . $b['batch_id']);
            }
            mysqli_stmt_close($ins_stmt);
        }

        /* ---- Mark transfer Completed ---- */
        $done_sql  = "UPDATE stock_transfers
                      SET status = 'Completed', received_by = ?, received_at = NOW(), updated_at = NOW()
                      WHERE transfer_id = ? AND status = 'Dispatch Confirmed'";
        $done_stmt = mysqli_prepare($conn, $done_sql);
        mysqli_stmt_bind_param($done_stmt, "ii", $user_id, $transfer_id);
        if (!mysqli_stmt_execute($done_stmt) || mysqli_stmt_affected_rows($done_stmt) === 0) {
            throw new Exception('Failed to mark transfer as completed.');
        }
        mysqli_stmt_close($done_stmt);

        /* ---- Recalculate stock summaries ---- */
        recalculateOutletProductStock($conn, $product_id, $from_outlet_id);
        recalculateOutletProductStock($conn, $product_id, $to_outlet_id);
        recalculateProductGlobalStock($conn, $product_id);

        /* ---- COMMIT ---- */
        mysqli_commit($conn);

        /* ---- Notifications (after commit) ---- */
        $p_name   = '';
        $unit     = '';
        $pn_stmt2 = mysqli_prepare($conn, "SELECT product_name, unit FROM products WHERE id = ?");
        mysqli_stmt_bind_param($pn_stmt2, "i", $product_id);
        mysqli_stmt_execute($pn_stmt2);
        $pn_res2 = mysqli_stmt_get_result($pn_stmt2);
        if ($pn_row = mysqli_fetch_assoc($pn_res2)) {
            $p_name = $pn_row['product_name'];
            $unit   = $pn_row['unit'];
        }
        mysqli_stmt_close($pn_stmt2);

        $from_name = getOutletNameM($conn, $from_outlet_id);
        $to_name   = getOutletNameM($conn, $to_outlet_id);
        $hist_url_mgr = '/SmartInventory/pages/manager/branch-stock-management.php?panel=historyPanel&highlight_transfer_id=' . $transfer_id;

        /* Admin broadcast */
        createOrReplaceTransferNotification(
            $conn, 'admin', null,
            'Transfer Completed',
            'Stock Transfer Completed',
            "Transfer $tr[transfer_code] completed. $qty_needed $unit of $p_name moved from $from_name to $to_name.",
            $transfer_id,
            '/SmartInventory/pages/admin/stock/transfer-history.php?highlight_transfer_id=' . $transfer_id
        );

        /* Sender manager */
        $sender_id = getManagerByOutlet($conn, $from_outlet_id);
        if ($sender_id) {
            createOrReplaceTransferNotification(
                $conn, 'manager', $sender_id,
                'Transfer Completed',
                'Transfer Completed Successfully',
                "$to_name confirmed receipt of $qty_needed $unit of $p_name. Transfer $tr[transfer_code] is now completed.",
                $transfer_id,
                $hist_url_mgr
            );
        }

        /* Receiver manager (current user) */
        createOrReplaceTransferNotification(
            $conn, 'manager', $user_id,
            'Stock Received',
            'Stock Received Successfully',
            "$qty_needed $unit of $p_name from $from_name has been added to your branch stock.",
            $transfer_id,
            $hist_url_mgr
        );

        echo json_encode(['success' => true, 'message' => 'Transfer completed successfully.']);

    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action.']);
?>
