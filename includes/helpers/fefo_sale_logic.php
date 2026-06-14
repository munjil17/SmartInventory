<?php
/**
 * Processes a sale using First Expiry, First Out (FEFO) logic.
 *
 * @param mysqli $conn The database connection.
 * @param int $product_id The product being sold.
 * @param int $outlet_id The outlet from which it's being sold.
 * @param float $qty_to_sell The quantity to deduct.
 * @return array An associative array containing 'success' (bool) and 'message' (string).
 */
function process_sale_fefo($conn, $product_id, $outlet_id, $qty_to_sell) {
    if ($qty_to_sell <= 0) {
        return ['success' => false, 'message' => 'Quantity must be greater than zero.'];
    }

    // Begin transaction
    mysqli_begin_transaction($conn);

    try {
        // Fetch available batches for this product and outlet, ordered by expiry_date ASC
        // NULL expiry dates are sorted last
        $sql = "SELECT batch_id, quantity_available 
                FROM product_batches 
                WHERE product_id = ? 
                  AND outlet_id = ? 
                  AND status = 'Available' 
                  AND quantity_available > 0
                ORDER BY 
                    CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END, 
                    expiry_date ASC, 
                    received_date ASC
                FOR UPDATE";
        
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            throw new Exception("Query preparation failed.");
        }

        mysqli_stmt_bind_param($stmt, "ii", $product_id, $outlet_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        $batches = [];
        $total_available = 0;
        
        while ($row = mysqli_fetch_assoc($result)) {
            $batches[] = $row;
            $total_available += $row['quantity_available'];
        }
        mysqli_stmt_close($stmt);

        // Check if sufficient stock is available
        if ($total_available < $qty_to_sell) {
            mysqli_rollback($conn);
            return [
                'success' => false, 
                'message' => "Insufficient stock. Available: $total_available, Requested: $qty_to_sell."
            ];
        }

        $remaining_qty_to_sell = $qty_to_sell;

        // Deduct from batches using FEFO
        foreach ($batches as $batch) {
            if ($remaining_qty_to_sell <= 0) break;

            $batch_id = $batch['batch_id'];
            $available = $batch['quantity_available'];

            if ($available >= $remaining_qty_to_sell) {
                // This batch can fulfill the remaining requirement
                $new_qty = $available - $remaining_qty_to_sell;
                $status = ($new_qty == 0) ? 'Sold Out' : 'Available';
                
                $update_sql = "UPDATE product_batches SET quantity_available = ?, status = ? WHERE batch_id = ?";
                $update_stmt = mysqli_prepare($conn, $update_sql);
                mysqli_stmt_bind_param($update_stmt, "dsi", $new_qty, $status, $batch_id);
                mysqli_stmt_execute($update_stmt);
                mysqli_stmt_close($update_stmt);

                $remaining_qty_to_sell = 0;
            } else {
                // This batch is fully depleted
                $new_qty = 0;
                $status = 'Sold Out';
                
                $update_sql = "UPDATE product_batches SET quantity_available = ?, status = ? WHERE batch_id = ?";
                $update_stmt = mysqli_prepare($conn, $update_sql);
                mysqli_stmt_bind_param($update_stmt, "dsi", $new_qty, $status, $batch_id);
                mysqli_stmt_execute($update_stmt);
                mysqli_stmt_close($update_stmt);

                $remaining_qty_to_sell -= $available;
            }
        }

        // Commit transaction
        mysqli_commit($conn);
        return ['success' => true, 'message' => 'Sale processed successfully using FEFO.'];

    } catch (Exception $e) {
        mysqli_rollback($conn);
        return ['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()];
    }
}
?>
