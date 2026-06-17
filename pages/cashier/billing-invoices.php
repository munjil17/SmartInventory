<?php
$allowed_role = "cashier";
require_once("../../config.php");
include("../../auth/session_check.php");

$activePage = 'billing';
$pageTitle = 'Billing & Invoices';
$pageParent = 'Billing';
$pageChild = 'Billing & Invoices';

function h($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function table_exists(mysqli $conn, string $table): bool
{
    $stmt = mysqli_prepare($conn, "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1");
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, "s", $table);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $exists = mysqli_stmt_num_rows($stmt) > 0;
    mysqli_stmt_close($stmt);
    return $exists;
}

function get_cashier_outlet(mysqli $conn, int $userId): ?array
{
    $sql = "SELECT o.id, o.outlet_name, o.outlet_code, o.city
            FROM employees e
            INNER JOIN outlets o ON o.outlet_code = e.assigned_branch OR o.emp_code = e.emp_code
            WHERE e.user_id = ? AND e.status = 'active' AND o.status = 'Active'
            LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return null;
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

function valid_date_sql(string $field): string
{
    return "($field IS NOT NULL AND $field <> '0000-00-00' AND $field <> '0000-00-00 00:00:00')";
}

function fetch_products(mysqli $conn, int $outletId): array
{
    $sql = "SELECT p.id, p.product_name, p.sku_code, p.category_id, p.subcategory_id, p.unit,
                   pc.category_name, ps.subcategory_name,
                   (
                       SELECT SUM(pb.quantity_available)
                       FROM product_batches pb
                       WHERE pb.product_id = p.id
                         AND pb.outlet_id = ?
                         AND pb.quantity_available > 0
                         AND pb.status = 'Available'
                         AND pb.selling_price > 0
                         AND (pb.expiry_date IS NULL OR pb.expiry_date = '0000-00-00' OR pb.expiry_date >= CURRENT_DATE)
                   ) AS valid_stock,
                   (
                       SELECT pb.batch_id
                       FROM product_batches pb
                       WHERE pb.product_id = p.id
                         AND pb.outlet_id = ?
                         AND pb.quantity_available > 0
                         AND pb.status = 'Available'
                         AND pb.selling_price > 0
                         AND (pb.expiry_date IS NULL OR pb.expiry_date = '0000-00-00' OR pb.expiry_date >= CURRENT_DATE)
                       ORDER BY CASE WHEN pb.expiry_date IS NULL OR pb.expiry_date = '0000-00-00' THEN 1 ELSE 0 END,
                                pb.expiry_date ASC, pb.received_date ASC, pb.batch_id ASC
                       LIMIT 1
                   ) AS batch_id,
                   (
                       SELECT pb.batch_code
                       FROM product_batches pb
                       WHERE pb.product_id = p.id
                         AND pb.outlet_id = ?
                         AND pb.quantity_available > 0
                         AND pb.status = 'Available'
                         AND pb.selling_price > 0
                         AND (pb.expiry_date IS NULL OR pb.expiry_date = '0000-00-00' OR pb.expiry_date >= CURRENT_DATE)
                       ORDER BY CASE WHEN pb.expiry_date IS NULL OR pb.expiry_date = '0000-00-00' THEN 1 ELSE 0 END,
                                pb.expiry_date ASC, pb.received_date ASC, pb.batch_id ASC
                       LIMIT 1
                   ) AS batch_code,
                   (
                       SELECT pb.selling_price
                       FROM product_batches pb
                       WHERE pb.product_id = p.id
                         AND pb.outlet_id = ?
                         AND pb.quantity_available > 0
                         AND pb.status = 'Available'
                         AND pb.selling_price > 0
                         AND (pb.expiry_date IS NULL OR pb.expiry_date = '0000-00-00' OR pb.expiry_date >= CURRENT_DATE)
                       ORDER BY CASE WHEN pb.expiry_date IS NULL OR pb.expiry_date = '0000-00-00' THEN 1 ELSE 0 END,
                                pb.expiry_date ASC, pb.received_date ASC, pb.batch_id ASC
                       LIMIT 1
                   ) AS selling_price
            FROM outlet_products op
            INNER JOIN products p ON p.id = op.product_id
            LEFT JOIN product_categories pc ON pc.id = p.category_id
            LEFT JOIN product_subcategories ps ON ps.id = p.subcategory_id
            WHERE op.outlet_id = ?
              AND op.status IN ('In Stock', 'Low Stock')
              AND p.status = 'Active'
            ORDER BY p.product_name ASC";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return [];
    mysqli_stmt_bind_param($stmt, "iiiii", $outletId, $outletId, $outletId, $outletId, $outletId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($result && $row = mysqli_fetch_assoc($result)) {
        if ($row['batch_id'] === null || (float)$row['selling_price'] <= 0 || (float)$row['valid_stock'] <= 0) continue;
        $rows[] = [
            'id' => (int)$row['id'],
            'name' => $row['product_name'],
            'sku' => $row['sku_code'],
            'category_id' => (int)$row['category_id'],
            'subcategory_id' => (int)$row['subcategory_id'],
            'category_name' => $row['category_name'],
            'subcategory_name' => $row['subcategory_name'],
            'unit' => $row['unit'],
            'stock' => (float)$row['valid_stock'],
            'price' => (float)$row['selling_price'],
            'batch_id' => (int)$row['batch_id'],
            'batch_code' => $row['batch_code'],
        ];
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function fetch_batches_for_sale(mysqli $conn, int $productId, int $outletId): array
{
    $sql = "SELECT batch_id, product_id, outlet_id, batch_code, quantity_available, buying_price, selling_price
            FROM product_batches
            WHERE product_id = ?
              AND outlet_id = ?
              AND quantity_available > 0
              AND status = 'Available'
              AND selling_price > 0
              AND (expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date >= CURRENT_DATE)
            ORDER BY CASE WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' THEN 1 ELSE 0 END,
                     expiry_date ASC, received_date ASC, batch_id ASC";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return [];
    mysqli_stmt_bind_param($stmt, "ii", $productId, $outletId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($result && $row = mysqli_fetch_assoc($result)) $rows[] = $row;
    mysqli_stmt_close($stmt);
    return $rows;
}

function fetch_categories(mysqli $conn): array
{
    $rows = [];
    $result = mysqli_query($conn, "SELECT id, category_name FROM product_categories WHERE status = 'Active' ORDER BY category_name ASC");
    while ($result && $row = mysqli_fetch_assoc($result)) $rows[] = ['id' => (int)$row['id'], 'name' => $row['category_name']];
    return $rows;
}

function fetch_subcategories(mysqli $conn): array
{
    $rows = [];
    $result = mysqli_query($conn, "SELECT id, category_id, subcategory_name FROM product_subcategories WHERE status = 'Active' ORDER BY subcategory_name ASC");
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $rows[] = ['id' => (int)$row['id'], 'category_id' => (int)$row['category_id'], 'name' => $row['subcategory_name']];
    }
    return $rows;
}

function fetch_discount_rules(mysqli $conn, int $outletId): array
{
    $today = date('Y-m-d');
    $sql = "SELECT * FROM discounts
            WHERE status NOT IN ('Inactive', 'Draft')
              AND start_date <= ?
              AND end_date >= ?
            ORDER BY discount_id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return [];
    mysqli_stmt_bind_param($stmt, "ss", $today, $today);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rules = [];
    while ($result && $rule = mysqli_fetch_assoc($result)) {
        $id = (int)$rule['discount_id'];
        $rule['discount_id'] = $id;
        $rule['discount_value'] = (float)$rule['discount_value'];
        $rule['min_quantity'] = $rule['min_quantity'] === null ? null : (float)$rule['min_quantity'];
        $rule['products'] = [];
        $rule['categories'] = [];
        $rule['outlets'] = [];
        $rule['batches'] = [];
        $rule['combo_items'] = [];
        $rules[$id] = $rule;
    }
    mysqli_stmt_close($stmt);

    foreach ($rules as $id => &$rule) {
        $mapQueries = [
            'products' => "SELECT product_id AS id FROM discount_products WHERE discount_id = $id",
            'categories' => "SELECT category_id AS id FROM discount_categories WHERE discount_id = $id",
            'outlets' => "SELECT outlet_id AS id FROM discount_outlets WHERE discount_id = $id",
            'batches' => "SELECT batch_id AS id FROM discount_batches WHERE discount_id = $id",
        ];
        foreach ($mapQueries as $key => $query) {
            $mapResult = mysqli_query($conn, $query);
            while ($mapResult && $row = mysqli_fetch_assoc($mapResult)) $rule[$key][] = (int)$row['id'];
        }
        $comboSql = "SELECT cg.combo_mode, cg.combo_rule_type, ci.product_id, ci.required_quantity, ci.reward_type
                     FROM discount_combo_groups cg
                     INNER JOIN discount_combo_items ci ON ci.combo_group_id = cg.combo_group_id
                     WHERE cg.discount_id = $id";
        $comboResult = mysqli_query($conn, $comboSql);
        while ($comboResult && $row = mysqli_fetch_assoc($comboResult)) {
            $rule['combo_mode'] = $row['combo_mode'];
            $rule['combo_rule_type'] = $row['combo_rule_type'];
            $rule['combo_items'][] = [
                'product_id' => (int)$row['product_id'],
                'quantity' => (float)$row['required_quantity'],
                'reward_type' => $row['reward_type'],
            ];
        }
    }
    unset($rule);

    return array_values(array_filter($rules, function ($rule) use ($outletId) {
        return empty($rule['outlets']) || in_array($outletId, $rule['outlets'], true);
    }));
}

function discount_amount(float $base, array $rule, float $qty = 1): float
{
    $minQty = (float)($rule['min_quantity'] ?? 0);
    if ($minQty > 0 && $qty < $minQty && $rule['discount_value_type'] !== 'BOGO' && $rule['discount_value_type'] !== 'Bundle') {
        return 0;
    }

    if ($rule['discount_value_type'] === 'Percent') return round($base * ($rule['discount_value'] / 100), 2);
    if ($rule['discount_value_type'] === 'Fixed') return min($base, round((float)$rule['discount_value'], 2));
    if ($rule['discount_value_type'] === 'BOGO') {
        $min = max(1, (float)($rule['min_quantity'] ?? 1));
        $free = max(1, (float)$rule['discount_value']);
        $sets = floor($qty / ($min + $free));
        return min($base, round($sets * $free * ($base / max($qty, 1)), 2));
    }
    if ($rule['discount_value_type'] === 'Bundle' && !empty($rule['min_quantity']) && $qty >= (float)$rule['min_quantity']) {
        $sets = floor($qty / (float)$rule['min_quantity']);
        $normal = ($base / max($qty, 1)) * (float)$rule['min_quantity'];
        return max(0, round($sets * ($normal - $rule['discount_value']), 2));
    }
    return 0;
}

function calculate_cart_discounts(array $lines, array $rules): array
{
    $discounts = [];
    $notes = [];
    foreach ($lines as $idx => $line) {
        $best = 0;
        $bestName = '';
        foreach ($rules as $rule) {
            // Combos with required items are handled separately below
            if ($rule['discount_type'] === 'Combo' && !empty($rule['combo_items'])) continue;

            $matches = false;
            $minQty = (float)($rule['min_quantity'] ?? 0);
            
            // Check mapping logic
            if (!empty($rule['batches'])) {
                if (in_array($line['batch_id'], $rule['batches'], true)) $matches = true;
            } elseif (!empty($rule['products'])) {
                if (in_array($line['product_id'], $rule['products'], true)) $matches = true;
            } elseif (!empty($rule['categories'])) {
                if (in_array($line['category_id'], $rule['categories'], true)) $matches = true;
            } else {
                // Store-wide generic discount (no specific batch/product/category)
                $matches = true;
            }

            // Min qty is also handled within discount_amount, but we can verify it here for safety
            if ($minQty > 0 && $line['quantity'] < $minQty && $rule['discount_value_type'] !== 'BOGO' && $rule['discount_value_type'] !== 'Bundle') {
                $matches = false;
            }

            if (!$matches) continue;
            
            $amount = discount_amount($line['line_total'], $rule, $line['quantity']);
            if ($amount > $best) {
                $best = $amount;
                // Use discount_name for better UI note if available, else discount_type
                $bestName = !empty($rule['discount_name']) ? $rule['discount_name'] : $rule['discount_type'];
            }
        }
        $discounts[$idx] = $best;
        if ($best > 0 && $bestName !== '') {
            $notes[$bestName] = ($notes[$bestName] ?? 0) + $best;
        }
    }

    foreach ($rules as $rule) {
        if ($rule['discount_type'] !== 'Combo' || empty($rule['combo_items'])) continue;
        $required = array_filter($rule['combo_items'], function ($item) { return $item['reward_type'] === 'Required'; });
        $free = array_filter($rule['combo_items'], function ($item) { return $item['reward_type'] === 'Free Item'; });
        $eligible = true;
        $comboSubtotal = 0;
        $matchedIndexes = [];
        foreach ($required as $req) {
            $foundQty = 0;
            $remainingRequiredQty = (float)$req['quantity'];
            foreach ($lines as $idx => $line) {
                if ($line['product_id'] === $req['product_id']) {
                    $foundQty += $line['quantity'];
                    if ($remainingRequiredQty > 0) {
                        $countedQty = min($line['quantity'], $remainingRequiredQty);
                        $comboSubtotal += $line['unit_price'] * $countedQty;
                        $remainingRequiredQty -= $countedQty;
                        $matchedIndexes[$idx] = true;
                    }
                }
            }
            if ($foundQty < $req['quantity']) $eligible = false;
        }
        if (!$eligible || empty($matchedIndexes)) continue;

        $comboDiscount = 0;
        if ($rule['discount_value_type'] === 'Percent') $comboDiscount = round($comboSubtotal * ($rule['discount_value'] / 100), 2);
        if ($rule['discount_value_type'] === 'Fixed') $comboDiscount = min($comboSubtotal, $rule['discount_value']);
        if ($rule['discount_value_type'] === 'Bundle') $comboDiscount = max(0, $comboSubtotal - $rule['discount_value']);
        if ($rule['discount_value_type'] === 'BOGO') {
            foreach ($free as $freeItem) {
                foreach ($lines as $idx => $line) {
                    if ($line['product_id'] === $freeItem['product_id']) {
                        $comboDiscount += min($line['line_total'], $line['unit_price'] * $freeItem['quantity']);
                        $matchedIndexes[$idx] = true;
                    }
                }
            }
        }
        if ($comboDiscount <= 0) continue;
        $shareBase = 0;
        foreach (array_keys($matchedIndexes) as $idx) $shareBase += $lines[$idx]['line_total'];
        $appliedCombo = 0;
        foreach (array_keys($matchedIndexes) as $idx) {
            $share = $shareBase > 0 ? round($comboDiscount * ($lines[$idx]['line_total'] / $shareBase), 2) : 0;
            if ($share > ($discounts[$idx] ?? 0)) {
                $appliedShare = min($lines[$idx]['line_total'], $share);
                $discounts[$idx] = $appliedShare;
                $appliedCombo += $appliedShare;
            }
        }
        if ($appliedCombo > 0) $notes['Combo'] = ($notes['Combo'] ?? 0) + $appliedCombo;
    }

    return ['lines' => $discounts, 'notes' => $notes, 'total' => array_sum($discounts)];
}



function update_stock_status(mysqli $conn, int $productId, int $outletId): void
{
    $stmt = mysqli_prepare($conn, "SELECT available_stock, reorder_threshold FROM outlet_products WHERE product_id = ? AND outlet_id = ? LIMIT 1");
    if (!$stmt) return;
    mysqli_stmt_bind_param($stmt, "ii", $productId, $outletId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    if (!$row) return;
    $stock = (float)$row['available_stock'];
    $threshold = (float)$row['reorder_threshold'];
    $status = $stock <= 0 ? 'Out of Stock' : ($stock <= $threshold ? 'Low Stock' : 'In Stock');
    $stmt = mysqli_prepare($conn, "UPDATE outlet_products SET status = ? WHERE product_id = ? AND outlet_id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "sii", $status, $productId, $outletId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

$cashierUserId = (int)($_SESSION['user_id'] ?? 0);
$outlet = get_cashier_outlet($conn, $cashierUserId);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'generate_invoice') {
    header('Content-Type: application/json');
    try {
        if (!$outlet) throw new Exception("No active branch is assigned to this cashier.");
        $outletId = (int)$outlet['id'];
        $cart = json_decode($_POST['cart_json'] ?? '[]', true);
        if (!is_array($cart) || empty($cart)) throw new Exception("Cart is empty.");
        $vatPercent = (float)($_POST['vat_percent'] ?? 0);
        if ($vatPercent < 0 || $vatPercent > 100) throw new Exception("VAT must be between 0 and 100.");
        $paymentMethod = $_POST['payment_method'] ?? 'Cash';
        if (!in_array($paymentMethod, ['Cash', 'Bkash', 'Nagad', 'Rocket', 'Card'], true)) throw new Exception("Invalid payment method.");

        $customerId = null;
        $phone = trim($_POST['customer_phone'] ?? '');
        if ($phone !== '') {
            $stmt = mysqli_prepare($conn, "SELECT customer_id FROM customers WHERE phone_number = ? AND status = 'Active' LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $phone);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                if ($res && $row = mysqli_fetch_assoc($res)) $customerId = (int)$row['customer_id'];
                mysqli_stmt_close($stmt);
            }
        }

        $lines = [];
        foreach ($cart as $item) {
            $productId = (int)($item['product_id'] ?? 0);
            $qtyNeeded = (float)($item['quantity'] ?? 0);
            if ($productId <= 0 || $qtyNeeded <= 0) throw new Exception("Invalid cart item.");

            $batches = fetch_batches_for_sale($conn, $productId, $outletId);
            $remaining = $qtyNeeded;
            foreach ($batches as $batch) {
                if ($remaining <= 0) break;
                $take = min($remaining, (float)$batch['quantity_available']);
                $lines[] = [
                    'product_id' => $productId,
                    'category_id' => (int)($item['category_id'] ?? 0),
                    'batch_id' => (int)$batch['batch_id'],
                    'quantity' => $take,
                    'unit_price' => (float)$batch['selling_price'],
                    'unit_cost_price' => (float)$batch['buying_price'],
                    'line_total' => round($take * (float)$batch['selling_price'], 2),
                ];
                $remaining -= $take;
            }
            if ($remaining > 0.0001) throw new Exception("Insufficient stock for selected product.");
        }

        $rules = fetch_discount_rules($conn, $outletId);
        $discountData = calculate_cart_discounts($lines, $rules);
        $subtotal = array_sum(array_column($lines, 'line_total'));
        $discountTotal = round((float)$discountData['total'], 2);
        $taxable = max(0, $subtotal - $discountTotal);
        $vatAmount = round($taxable * ($vatPercent / 100), 2);
        $total = round($taxable + $vatAmount, 2);
        $paymentStatus = 'Paid';
        $paidAmount = $total;
        $dueAmount = 0;
        $invoiceNumber = 'INV-' . date('Ymd-His') . '-' . random_int(100, 999);

        mysqli_begin_transaction($conn);

        $stmt = mysqli_prepare($conn, "INSERT INTO sales_invoices (invoice_number, outlet_id, customer_id, cashier_user_id, subtotal_amount, discount_amount, vat_amount, total_amount, paid_amount, due_amount, payment_method, payment_status, invoice_status, invoice_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Completed', NOW())");
        if (!$stmt) throw new Exception("Failed to prepare invoice.");
        mysqli_stmt_bind_param($stmt, "siiiddddddss", $invoiceNumber, $outletId, $customerId, $cashierUserId, $subtotal, $discountTotal, $vatAmount, $total, $paidAmount, $dueAmount, $paymentMethod, $paymentStatus);
        if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to create invoice.");
        $invoiceId = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        foreach ($lines as $idx => $line) {
            $lineDiscount = round((float)($discountData['lines'][$idx] ?? 0), 2);
            $lineTotal = round($line['line_total'] - $lineDiscount, 2);
            $zeroVat = 0.0;
            $stmt = mysqli_prepare($conn, "INSERT INTO sales_items (invoice_id, product_id, outlet_id, batch_id, quantity, unit_price, unit_cost_price, discount_amount, vat_amount, line_total, return_quantity) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
            if (!$stmt) throw new Exception("Failed to prepare sales item.");
            mysqli_stmt_bind_param($stmt, "iiiidddddd", $invoiceId, $line['product_id'], $outletId, $line['batch_id'], $line['quantity'], $line['unit_price'], $line['unit_cost_price'], $lineDiscount, $zeroVat, $lineTotal);
            if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to save sales item.");
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($conn, "UPDATE product_batches SET quantity_available = quantity_available - ?, status = CASE WHEN (quantity_available - ?) <= 0 THEN 'Sold Out' ELSE status END WHERE batch_id = ? AND quantity_available >= ?");
            if (!$stmt) throw new Exception("Failed to prepare batch update.");
            mysqli_stmt_bind_param($stmt, "ddid", $line['quantity'], $line['quantity'], $line['batch_id'], $line['quantity']);
            if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) !== 1) throw new Exception("Failed to update batch stock.");
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($conn, "
                UPDATE outlet_products op
                SET op.available_stock = COALESCE((
                    SELECT SUM(pb.quantity_available)
                    FROM product_batches pb
                    WHERE pb.product_id = op.product_id
                      AND pb.outlet_id = op.outlet_id
                      AND pb.quantity_available > 0
                ), 0),
                op.updated_at = NOW()
                WHERE op.product_id = ? AND op.outlet_id = ?
            ");
            if (!$stmt) throw new Exception("Failed to prepare outlet stock update.");
            mysqli_stmt_bind_param($stmt, "ii", $line['product_id'], $outletId);
            if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to update outlet stock.");
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($conn, "
                UPDATE products p
                SET p.available_stock = COALESCE((
                    SELECT SUM(op.available_stock)
                    FROM outlet_products op
                    WHERE op.product_id = p.id
                ), 0),
                p.updated_at = NOW()
                WHERE p.id = ?
            ");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $line['product_id']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            update_stock_status($conn, $line['product_id'], $outletId);
        }

        $stmt = mysqli_prepare($conn, "INSERT INTO payments (invoice_id, outlet_id, customer_id, received_by, payment_method, payment_amount, payment_status, paid_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        if (!$stmt) throw new Exception("Failed to prepare payment.");
        $paymentAmount = $paidAmount;
        $paymentRowStatus = 'Paid';
        mysqli_stmt_bind_param($stmt, "iiiisds", $invoiceId, $outletId, $customerId, $cashierUserId, $paymentMethod, $paymentAmount, $paymentRowStatus);
        if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to save payment.");
        mysqli_stmt_close($stmt);

        if (table_exists($conn, 'activity_logs')) {
            $actionType = 'Invoice Created';
            $refType = 'invoice';
            $desc = "Cashier generated invoice $invoiceNumber";
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $stmt = mysqli_prepare($conn, "INSERT INTO activity_logs (user_id, outlet_id, action_type, reference_type, reference_id, description, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "iisssss", $cashierUserId, $outletId, $actionType, $refType, $invoiceId, $desc, $ip);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }

        mysqli_commit($conn);
        echo json_encode(['success' => true, 'invoice_number' => $invoiceNumber, 'message' => "Invoice $invoiceNumber generated successfully."]);
    } catch (Exception $e) {
        @mysqli_rollback($conn);
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

$outletId = $outlet ? (int)$outlet['id'] : 0;
$products = $outletId > 0 ? fetch_products($conn, $outletId) : [];
$categories = fetch_categories($conn);
$subcategories = fetch_subcategories($conn);
$discountRules = $outletId > 0 ? fetch_discount_rules($conn, $outletId) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing & Invoices</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/cashier/sidebar.css">
    <link rel="stylesheet" href="../../css/cashier/topbar.css">
    <link rel="stylesheet" href="../../css/cashier/dashboard.css">
    <link rel="stylesheet" href="../../css/cashier/billing-invoices.css?v=4">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../includes/cashier/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/cashier/topbar.php"); ?>

        <div class="dashboard-content billing-page">
            <div class="billing-title-row">
                <div>
                    <h1>Billing & Invoices</h1>
                    <p><?php echo $outlet ? h($outlet['outlet_name'] . ' · ' . $outlet['city']) : 'No assigned branch found'; ?></p>
                </div>
                <span class="billing-date"><?php echo h(date('d M Y')); ?></span>
            </div>

            <?php if (!$outlet) { ?>
                <div class="alert alert-danger">No active branch is assigned to this cashier. Billing is unavailable.</div>
            <?php } ?>

            <div class="billing-grid">
                <section class="billing-panel product-column">
                    <div class="panel-header">
                        <h3>Product List</h3>
                    </div>
                    <div class="panel-body filter-body">
                        <label>Search Product</label>
                        <div class="search-input-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="productSearchInput" placeholder="Search name / SKU">
                        </div>

                        <div class="filter-grid">
                            <div>
                                <label>Category Filter</label>
                                <select id="categoryFilter" class="simple-input">
                                    <option value="all">All Categories</option>
                                    <?php foreach ($categories as $category) { ?>
                                        <option value="<?php echo (int)$category['id']; ?>"><?php echo h($category['name']); ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div>
                                <label>Subcategory Filter</label>
                                <select id="subcategoryFilter" class="simple-input" disabled>
                                    <option value="all">All Subcategories</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="product-results" id="productResults"></div>
                </section>

                <section class="billing-panel cart-column">
                    <div class="panel-header">
                        <h3><i class="bi bi-cart3"></i> Cart (<span id="cartCount">0</span>)</h3>
                    </div>
                    <div class="cart-list" id="cartList">
                        <div class="empty-cart" id="emptyCart">
                            <i class="bi bi-cart-x"></i>
                            <span>No product added yet.</span>
                        </div>
                    </div>
                </section>

                <section class="billing-panel checkout-column">
                    <div class="panel-header">
                        <h3>Billing / Checkout</h3>
                    </div>
                    <div class="panel-body checkout-body">
                        <div class="discount-form-group">
                            <label>Customer Phone Number</label>
                            <input type="text" id="customerPhone" class="simple-input" placeholder="Enter phone number">
                        </div>

                        <div class="applied-discount-box">
                            <div class="checkout-section-title">Applied Discount</div>
                            <div class="discount-total-line">Auto Discount: <strong id="autoDiscountTotal">৳0.00</strong></div>
                            <div class="discount-note-list" id="discountNotes">No active discount applied</div>
                        </div>

                        <div class="discount-form-group">
                            <label>VAT (%)</label>
                            <input type="number" id="vatPercentInput" class="simple-input" min="0" max="100" step="0.01" value="5">
                        </div>

                        <div class="discount-form-group">
                            <label>Payment Method</label>
                            <select id="paymentMethod" class="simple-input">
                                <option value="Cash">Cash</option>
                                <option value="Bkash">Bkash</option>
                                <option value="Nagad">Nagad</option>
                                <option value="Rocket">Rocket</option>
                                <option value="Card">Card</option>
                            </select>
                        </div>

                        <div class="summary-box">
                            <div class="checkout-section-title">Billing Summary</div>
                            <div class="summary-row"><span>Subtotal</span><strong id="subtotalAmount">৳0.00</strong></div>
                            <div class="summary-row"><span>Discount</span><strong class="minus-value" id="discountAmount">-৳0.00</strong></div>
                            <div class="summary-row"><span>VAT</span><strong id="vatAmount">৳0.00</strong></div>
                            <div class="summary-divider"></div>
                            <div class="summary-row total-row"><span>Total</span><strong class="total-value" id="totalAmount">৳0.00</strong></div>
                            <button type="button" class="invoice-btn" id="generateInvoiceBtn" disabled>
                                <i class="bi bi-receipt"></i>
                                Generate Invoice
                            </button>
                            <div class="invoice-message" id="invoiceMessage"></div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<script>
window.billingProducts = <?php echo json_encode($products, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
window.billingSubcategories = <?php echo json_encode($subcategories, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
window.billingDiscountRules = <?php echo json_encode($discountRules, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
window.billingEndpoint = "billing-invoices.php";
</script>
<script src="../../js/cashier/sidebar.js"></script>
<script src="../../js/cashier/billing-invoices.js?v=5"></script>
</body>
</html>
