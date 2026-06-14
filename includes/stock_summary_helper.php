<?php

function recalculateOutletProductStock($conn, $productId, $outletId) {
    $productId = (int)$productId;
    $outletId  = (int)$outletId;

    if ($productId <= 0 || $outletId <= 0) {
        return false;
    }

    /* Fetch product reorder threshold */
    $thresh_sql = "SELECT reorder_threshold FROM products WHERE id = ?";
    $thresh_stmt = mysqli_prepare($conn, $thresh_sql);

    if (!$thresh_stmt) {
        return false;
    }

    mysqli_stmt_bind_param($thresh_stmt, "i", $productId);
    mysqli_stmt_execute($thresh_stmt);
    $thresh_res = mysqli_stmt_get_result($thresh_stmt);
    $thresh_row = mysqli_fetch_assoc($thresh_res);
    mysqli_stmt_close($thresh_stmt);

    $reorder_threshold = (float)($thresh_row['reorder_threshold'] ?? 0);

  
    $agg_sql = "
        SELECT
            COALESCE(SUM(pb.quantity_received), 0) AS total_stock,

            COALESCE(SUM(
                CASE
                    WHEN pb.quantity_available > 0
                     AND (
                            pb.expiry_date IS NULL
                         OR pb.expiry_date = ''
                         OR pb.expiry_date = '0000-00-00'
                         OR pb.expiry_date >= CURDATE()
                     )
                    THEN pb.quantity_available
                    ELSE 0
                END
            ), 0) AS available_stock,

            COALESCE(SUM(
                CASE
                    WHEN pb.quantity_available > 0
                     AND (
                            pb.expiry_date IS NULL
                         OR pb.expiry_date = ''
                         OR pb.expiry_date = '0000-00-00'
                         OR pb.expiry_date >= CURDATE()
                     )
                    THEN pb.quantity_available * pb.buying_price
                    ELSE 0
                END
            ), 0) AS total_in_stock_price,

            COALESCE(SUM(pb.quantity_received * pb.buying_price), 0) AS total_stock_price
        FROM product_batches pb
        WHERE pb.product_id = ?
          AND pb.outlet_id = ?
    ";

    $agg_stmt = mysqli_prepare($conn, $agg_sql);

    if (!$agg_stmt) {
        return false;
    }

    mysqli_stmt_bind_param($agg_stmt, "ii", $productId, $outletId);
    mysqli_stmt_execute($agg_stmt);
    $agg_res = mysqli_stmt_get_result($agg_stmt);
    $agg = mysqli_fetch_assoc($agg_res);
    mysqli_stmt_close($agg_stmt);

    $total_stock          = (float)($agg['total_stock'] ?? 0);
    $available_stock      = (float)($agg['available_stock'] ?? 0);
    $total_in_stock_price = (float)($agg['total_in_stock_price'] ?? 0);
    $total_stock_price    = (float)($agg['total_stock_price'] ?? 0);

    if ($available_stock > 0) {
        $buying_price_per_unit = $total_in_stock_price / $available_stock;
    } else {
        $buying_price_per_unit = 0;
    }

    if ($available_stock <= 0) {
        $status = 'Out of Stock';
    } elseif ($available_stock <= $reorder_threshold) {
        $status = 'Low Stock';
    } else {
        $status = 'In Stock';
    }

    $upsert_sql = "
        INSERT INTO outlet_products
        (
            product_id,
            outlet_id,
            total_stock,
            available_stock,
            buying_price_per_unit,
            total_in_stock_price,
            total_stock_price,
            reorder_threshold,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            total_stock           = VALUES(total_stock),
            available_stock       = VALUES(available_stock),
            buying_price_per_unit = VALUES(buying_price_per_unit),
            total_in_stock_price  = VALUES(total_in_stock_price),
            total_stock_price     = VALUES(total_stock_price),
            reorder_threshold     = VALUES(reorder_threshold),
            status                = VALUES(status)
    ";

    $upsert_stmt = mysqli_prepare($conn, $upsert_sql);

    if (!$upsert_stmt) {
        return false;
    }

    mysqli_stmt_bind_param(
        $upsert_stmt,
        "iidddddds",
        $productId,
        $outletId,
        $total_stock,
        $available_stock,
        $buying_price_per_unit,
        $total_in_stock_price,
        $total_stock_price,
        $reorder_threshold,
        $status
    );

    $result = mysqli_stmt_execute($upsert_stmt);
    mysqli_stmt_close($upsert_stmt);

    return $result;
}

/**
 * Recalculate products global stock summary from outlet_products.
 * Rolls up all outlet rows for the given product into the products table.
 */
function recalculateProductGlobalStock($conn, $productId) {
    $productId = (int)$productId;

    if ($productId <= 0) {
        return false;
    }

    $sql = "
        UPDATE products p
        SET
            p.total_stock = (
                SELECT COALESCE(SUM(op.total_stock), 0)
                FROM outlet_products op
                WHERE op.product_id = p.id
            ),
            p.available_stock = (
                SELECT COALESCE(SUM(op.available_stock), 0)
                FROM outlet_products op
                WHERE op.product_id = p.id
            ),
            p.total_in_stock_price = (
                SELECT COALESCE(SUM(op.total_in_stock_price), 0)
                FROM outlet_products op
                WHERE op.product_id = p.id
            ),
            p.total_stock_price = (
                SELECT COALESCE(SUM(op.total_stock_price), 0)
                FROM outlet_products op
                WHERE op.product_id = p.id
            )
        WHERE p.id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "i", $productId);
    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $result;
}

/**
 * Master function: call after ANY product_batches insert/update/deduction.
 * Updates both outlet_products and products.
 */
function updateStockSummaries($conn, $productId, $outletId) {
    $outletUpdated  = recalculateOutletProductStock($conn, $productId, $outletId);
    $productUpdated = recalculateProductGlobalStock($conn, $productId);

    return $outletUpdated && $productUpdated;
}
?>
