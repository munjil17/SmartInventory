<?php
if (!isset($conn)) {
    require_once(__DIR__ . "/../../config.php");
}
require_once(__DIR__ . "/product_status_helper.php");

/* KPI VARIABLES */
$top_selling = 0;
$low_selling = 0;
$aged_products = 0;
$soon_expiry = 0;
$expired_products = 0;

/* FETCH ALL BATCHES TO COMPUTE STATUS IN PHP */
$batches_by_product = [];
$all_active_batches = []; // Will hold enriched batch info for batch-level tabs
$batch_sql = "SELECT 
                pb.batch_id, pb.product_id, pb.outlet_id, pb.supplier_id, 
                pb.batch_code, pb.quantity_received, pb.quantity_available, 
                pb.buying_price, pb.total_in_stock_price, pb.total_stock_price, 
                pb.expiry_date, pb.received_date, pb.status,
                o.outlet_name, COALESCE(s.supplier_name, 'N/A') AS supplier_name
              FROM product_batches pb
              LEFT JOIN outlets o ON pb.outlet_id = o.id
              LEFT JOIN suppliers s ON pb.supplier_id = s.id
              WHERE COALESCE(pb.quantity_available, 0) > 0";
$batch_result = mysqli_query($conn, $batch_sql);
if ($batch_result) {
    while ($b = mysqli_fetch_assoc($batch_result)) {
        $pid = (int)$b['product_id'];
        if (!isset($batches_by_product[$pid])) {
            $batches_by_product[$pid] = [];
        }
        $batches_by_product[$pid][] = $b;
    }
}

/* FETCH SALES DATA (Fallback to empty if table doesn't exist) */
$sell_table_exists = false;
$check_sell_table_sql = "SHOW TABLES LIKE 'sell'";
$check_sell_table_result = mysqli_query($conn, $check_sell_table_sql);
if ($check_sell_table_result && mysqli_num_rows($check_sell_table_result) > 0) {
    $sell_table_exists = true;
}

$sales_by_product = [];
if ($sell_table_exists) {
    $sales_sql = "SELECT product_id, SUM(quantity) as sales_count FROM sell GROUP BY product_id";
    $sales_result = mysqli_query($conn, $sales_sql);
    if ($sales_result) {
        while ($s = mysqli_fetch_assoc($sales_result)) {
            $sales_by_product[(int)$s['product_id']] = (int)$s['sales_count'];
        }
    }
}

/* FETCH ALL PRODUCTS */
$product_sql = "SELECT 
                    p.id,
                    p.product_name,
                    p.sku_code,
                    p.category_id,
                    c.category_name,
                    sc.subcategory_name,
                    p.brand,
                    p.unit,
                    p.description,
                    p.created_at AS added_date,
                    p.status,
                    p.reorder_threshold,
                    p.total_in_stock_price,
                    p.total_stock_price,
                    p.available_stock AS total_available_stock,
                    p.total_stock
                FROM products p
                LEFT JOIN product_categories c ON c.id = p.category_id
                LEFT JOIN product_subcategories sc ON sc.id = p.subcategory_id
                WHERE p.status = 'Active'
                ORDER BY p.id DESC";

$product_result = mysqli_query($conn, $product_sql);

$all_products = [];
if ($product_result) {
    while ($row = mysqli_fetch_assoc($product_result)) {
        $pid = (int)$row['id'];
        $row['sales_count'] = $sales_by_product[$pid] ?? 0;
        
        $p_batches = $batches_by_product[$pid] ?? [];
        
        // Ensure values are properly defaulted for PHP logic
        $total_available_stock = (float)($row['total_available_stock'] ?? 0);
        
        $threshold = (float)($row['reorder_threshold'] ?? 0);
        $computed_status = computeProductStatus($total_available_stock, $threshold);
        $row['computed_status'] = $computed_status;
        
        // Count KPIs
        if ($row['sales_count'] > 0) {
            $top_selling++;
        } else {
            if ($total_available_stock > 0 && $row['sales_count'] == 0) {
                $low_selling++;
            }
        }
        
        // Batch-level issue counts for KPIs and filter pages.
        // Expiry/aging are batch-based, not product-based.
        foreach ($p_batches as $batch) {
            $b_stat = computeBatchStatus($batch, $row['category_name'] ?? '');

            if ($b_stat === 'Expired') {
                $expired_products++;
            } elseif ($b_stat === 'Expire Soon') {
                $soon_expiry++;
            } elseif ($b_stat === 'Aged Product') {
                $aged_products++;
            }
            
            // Enrich batch with product details and computed status
            $enriched_batch = $batch;
            $enriched_batch['product_name'] = $row['product_name'];
            $enriched_batch['sku_code'] = $row['sku_code'];
            $enriched_batch['brand'] = $row['brand'] ?? '';
            $enriched_batch['unit'] = $row['unit'];
            $enriched_batch['category_name'] = $row['category_name'] ?? '';
            $enriched_batch['subcategory_name'] = $row['subcategory_name'] ?? '';
            $enriched_batch['computed_status'] = $b_stat;
            $all_active_batches[] = $enriched_batch;
        }

        $all_products[] = $row;
    }
}

/* SORT DEFAULT (Sales Descending, then ID) */
usort($all_products, function($a, $b) {
    if ($a['sales_count'] == $b['sales_count']) {
        return $b['id'] <=> $a['id'];
    }
    return $b['sales_count'] <=> $a['sales_count'];
});

/* CATEGORY FILTER OPTIONS */
$cat_options = [];
$cat_sql = "SELECT id, category_name FROM product_categories WHERE status = 'Active' ORDER BY category_name ASC";
$cat_result = mysqli_query($conn, $cat_sql);
if ($cat_result) {
    while ($cat_row = mysqli_fetch_assoc($cat_result)) {
        $cat_options[] = $cat_row;
    }
}

$subcat_options = [];
$subcat_sql = "SELECT id, subcategory_name FROM product_subcategories WHERE status = 'Active' ORDER BY subcategory_name ASC";
$subcat_result = mysqli_query($conn, $subcat_sql);
if ($subcat_result) {
    while ($subcat_row = mysqli_fetch_assoc($subcat_result)) {
        $subcat_options[] = $subcat_row;
    }
}

/* BRANCH FILTER OPTIONS */
$branch_options = [];
$branch_sql = "SELECT id, outlet_name FROM outlets WHERE status = 'Active' ORDER BY outlet_name ASC";
$branch_result = mysqli_query($conn, $branch_sql);
if ($branch_result) {
    while ($branch_row = mysqli_fetch_assoc($branch_result)) {
        $branch_options[] = $branch_row;
    }
}
?>
