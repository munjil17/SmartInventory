<?php
if (!isset($conn)) {
    require_once(__DIR__ . "/../../config.php");
}
require_once(__DIR__ . "/../admin/product_status_helper.php");
require_once(__DIR__ . "/manager_branch_resolver.php");

$manager_user_id = $_SESSION['user_id'] ?? 0;

$managerOutletRow = resolve_manager_outlet($conn, $manager_user_id);

if ($managerOutletRow) {
    $manager_branch = [
        'outlet_id' => $managerOutletRow['id'],
        'outlet_name' => $managerOutletRow['outlet_name']
    ];
} else {
    $manager_branch = null;
}

if (!$manager_branch) {
    die("<div style='padding:20px; color:#fff; font-family:sans-serif;'>No active branch assigned to your manager account. Please contact admin.</div>");
}

$manager_outlet_id = (int)$manager_branch['outlet_id'];

/* KPI VARIABLES */
$top_selling = 0;
$low_selling = 0;
$aged_products = 0;
$soon_expiry = 0;
$expired_products = 0;

/* FETCH ALL BATCHES TO COMPUTE STATUS IN PHP */
$batches_by_product = [];
$all_active_batches = []; 
$batch_sql = "SELECT 
                pb.batch_id, pb.product_id, pb.outlet_id, pb.supplier_id, 
                pb.batch_code, pb.quantity_received, pb.quantity_available, 
                pb.buying_price, pb.total_in_stock_price, pb.total_stock_price, 
                pb.expiry_date, pb.received_date, pb.status,
                o.outlet_name, COALESCE(s.supplier_name, 'N/A') AS supplier_name
              FROM product_batches pb
              LEFT JOIN outlets o ON pb.outlet_id = o.id
              LEFT JOIN suppliers s ON pb.supplier_id = s.id
              WHERE COALESCE(pb.quantity_available, 0) > 0 AND pb.outlet_id = ?";
$batch_stmt = mysqli_prepare($conn, $batch_sql);
if ($batch_stmt) {
    mysqli_stmt_bind_param($batch_stmt, "i", $manager_outlet_id);
    mysqli_stmt_execute($batch_stmt);
    $batch_result = mysqli_stmt_get_result($batch_stmt);
    while ($b = mysqli_fetch_assoc($batch_result)) {
        $pid = (int)$b['product_id'];
        if (!isset($batches_by_product[$pid])) {
            $batches_by_product[$pid] = [];
        }
        $batches_by_product[$pid][] = $b;
    }
    mysqli_stmt_close($batch_stmt);
}

/* FETCH SALES DATA FOR MANAGER OUTLET (Uses sales_items -> sales_invoices) */
$sales_by_product = [];
$sales_sql = "SELECT si.product_id, SUM(si.quantity) as sales_count 
              FROM sales_items si
              INNER JOIN sales_invoices i ON i.invoice_id = si.invoice_id
              WHERE i.outlet_id = ? AND i.invoice_status <> 'Cancelled'
              GROUP BY si.product_id";
$sales_stmt = mysqli_prepare($conn, $sales_sql);
if ($sales_stmt) {
    mysqli_stmt_bind_param($sales_stmt, "i", $manager_outlet_id);
    mysqli_stmt_execute($sales_stmt);
    $sales_result = mysqli_stmt_get_result($sales_stmt);
    while ($s = mysqli_fetch_assoc($sales_result)) {
        $sales_by_product[(int)$s['product_id']] = (int)$s['sales_count'];
    }
    mysqli_stmt_close($sales_stmt);
}

/* FETCH ALL PRODUCTS FOR MANAGER OUTLET */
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
                    op.reorder_threshold,
                    op.total_in_stock_price,
                    op.total_stock_price,
                    op.available_stock AS total_available_stock,
                    op.total_stock
                FROM products p
                LEFT JOIN product_categories c ON c.id = p.category_id
                LEFT JOIN product_subcategories sc ON sc.id = p.subcategory_id
                INNER JOIN outlet_products op ON op.product_id = p.id AND op.outlet_id = ?
                WHERE p.status = 'Active'
                ORDER BY p.id DESC";

$prod_stmt = mysqli_prepare($conn, $product_sql);
$all_products = [];
if ($prod_stmt) {
    mysqli_stmt_bind_param($prod_stmt, "i", $manager_outlet_id);
    mysqli_stmt_execute($prod_stmt);
    $product_result = mysqli_stmt_get_result($prod_stmt);
    
    while ($row = mysqli_fetch_assoc($product_result)) {
        $pid = (int)$row['id'];
        $row['sales_count'] = $sales_by_product[$pid] ?? 0;
        
        $p_batches = $batches_by_product[$pid] ?? [];
        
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
        
        foreach ($p_batches as $batch) {
            $b_stat = computeBatchStatus($batch, $row['category_name'] ?? '');

            if ($b_stat === 'Expired') {
                $expired_products++;
            } elseif ($b_stat === 'Expire Soon') {
                $soon_expiry++;
            } elseif ($b_stat === 'Aged Product') {
                $aged_products++;
            }
            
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
    mysqli_stmt_close($prod_stmt);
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
?>
