<?php
$activePage = 'discount';
$pageTitle = 'Discount Management';
$pageParent = 'Discount Management';
$pageChild = 'All Discounts';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

$discountTypes = ['Low Selling', 'Aged', 'Soon Expiry', 'Seasonal', 'Combo', 'Manual'];
$valueTypes = ['Percent', 'Fixed', 'BOGO', 'Bundle'];
$statusTypes = ['Draft', 'Scheduled', 'Active', 'Inactive', 'Expired'];
$scopeTypes = ['products', 'categories', 'outlets', 'product_outlets', 'category_outlets', 'all'];
$comboModes = ['Same Product', 'Different Products'];
$comboRuleTypes = ['All Required', 'Any Selected'];
$rewardTypes = ['Required', 'Free Item', 'Discounted Item'];

function h($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function db_table_exists(mysqli $conn, string $table): bool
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

function calculated_discount_status(array $row): string
{
    $stored = $row['status'] ?? 'Draft';
    $today = date('Y-m-d');

    if ($stored === 'Inactive') return 'Inactive';
    if ($stored === 'Draft') return 'Draft';
    if (!empty($row['start_date']) && $today < $row['start_date']) return 'Scheduled';
    if (!empty($row['end_date']) && $today > $row['end_date']) return 'Expired';
    return 'Active';
}

function status_class(string $status): string
{
    return 'status-' . strtolower(str_replace(' ', '-', $status));
}

function type_class(string $type): string
{
    return 'type-' . strtolower(str_replace(' ', '-', $type));
}

function type_icon(string $type): string
{
    $icons = [
        'Low Selling' => 'bi bi-graph-down-arrow',
        'Aged' => 'bi bi-box-seam',
        'Soon Expiry' => 'bi bi-clock-history',
        'Seasonal' => 'bi bi-calendar-event',
        'Combo' => 'bi bi-gift',
        'Manual' => 'bi bi-sliders',
    ];
    return $icons[$type] ?? 'bi bi-percent';
}

function format_discount_value(array $row): string
{
    $valueType = $row['discount_value_type'] ?? 'Percent';
    $value = (float)($row['discount_value'] ?? 0);
    $minQty = (float)($row['min_quantity'] ?? 0);

    if ($valueType === 'Percent') return rtrim(rtrim(number_format($value, 2), '0'), '.') . '%';
    if ($valueType === 'Fixed') return '৳' . number_format($value, 2);
    if ($valueType === 'BOGO') return 'BOGO' . ($minQty > 0 ? ' x' . rtrim(rtrim(number_format($minQty, 2), '0'), '.') : '');
    if ($valueType === 'Bundle') return 'Bundle' . ($minQty > 0 ? ' x' . rtrim(rtrim(number_format($minQty, 2), '0'), '.') : '');

    return number_format($value, 2);
}

function get_int_array(string $key): array
{
    $values = $_POST[$key] ?? [];
    if (!is_array($values)) $values = [$values];

    $clean = [];
    foreach ($values as $value) {
        if (is_numeric($value) && (int)$value > 0) {
            $clean[(int)$value] = (int)$value;
        }
    }
    return array_values($clean);
}

function insert_activity_log(mysqli $conn, int $userId, string $action, int $discountId, string $description): void
{
    if (!db_table_exists($conn, 'activity_logs')) return;

    $stmt = mysqli_prepare($conn, "INSERT INTO activity_logs (user_id, action_type, reference_type, reference_id, description) VALUES (?, ?, 'discount', ?, ?)");
    if (!$stmt) return;
    mysqli_stmt_bind_param($stmt, "isis", $userId, $action, $discountId, $description);
    @mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function delete_by_discount(mysqli $conn, string $table, int $discountId): void
{
    $stmt = mysqli_prepare($conn, "DELETE FROM $table WHERE discount_id = ?");
    if (!$stmt) throw new Exception("Failed to clear discount data.");
    mysqli_stmt_bind_param($stmt, "i", $discountId);
    if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to clear discount data.");
    mysqli_stmt_close($stmt);
}

function clear_discount_links(mysqli $conn, int $discountId): void
{
    delete_by_discount($conn, 'discount_products', $discountId);
    delete_by_discount($conn, 'discount_categories', $discountId);
    delete_by_discount($conn, 'discount_outlets', $discountId);
    delete_by_discount($conn, 'discount_batches', $discountId);
    $stmt = mysqli_prepare($conn, "DELETE ci FROM discount_combo_items ci INNER JOIN discount_combo_groups cg ON cg.combo_group_id = ci.combo_group_id WHERE cg.discount_id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $discountId);
        if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to clear combo items.");
        mysqli_stmt_close($stmt);
    }
    delete_by_discount($conn, 'discount_combo_groups', $discountId);
}

function insert_product_links(mysqli $conn, int $discountId, array $productIds): void
{
    foreach ($productIds as $productId) {
        $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO discount_products (discount_id, product_id) VALUES (?, ?)");
        if (!$stmt) throw new Exception("Failed to prepare product mapping.");
        mysqli_stmt_bind_param($stmt, "ii", $discountId, $productId);
        if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to save product mapping.");
        mysqli_stmt_close($stmt);
    }
}

function insert_category_links(mysqli $conn, int $discountId, array $categoryIds): void
{
    foreach ($categoryIds as $categoryId) {
        $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO discount_categories (discount_id, category_id) VALUES (?, ?)");
        if (!$stmt) throw new Exception("Failed to prepare category mapping.");
        mysqli_stmt_bind_param($stmt, "ii", $discountId, $categoryId);
        if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to save category mapping.");
        mysqli_stmt_close($stmt);
    }
}

function insert_outlet_links(mysqli $conn, int $discountId, array $outletIds): void
{
    foreach ($outletIds as $outletId) {
        $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO discount_outlets (discount_id, outlet_id) VALUES (?, ?)");
        if (!$stmt) throw new Exception("Failed to prepare outlet mapping.");
        mysqli_stmt_bind_param($stmt, "ii", $discountId, $outletId);
        if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to save outlet mapping.");
        mysqli_stmt_close($stmt);
    }
}

function insert_batch_links(mysqli $conn, int $discountId, array $batchIds): void
{
    foreach ($batchIds as $batchId) {
        $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO discount_batches (discount_id, batch_id) VALUES (?, ?)");
        if (!$stmt) throw new Exception("Failed to prepare batch mapping.");
        mysqli_stmt_bind_param($stmt, "ii", $discountId, $batchId);
        if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to save batch mapping.");
        mysqli_stmt_close($stmt);
    }
}

function read_combo_items(array $rewardTypes): array
{
    $productIds = $_POST['combo_product_ids'] ?? [];
    $quantities = $_POST['combo_required_quantities'] ?? ($_POST['combo_quantities'] ?? []);
    $rewards = $_POST['combo_reward_types'] ?? [];
    $items = [];

    if (!is_array($productIds)) $productIds = [];
    foreach ($productIds as $idx => $productId) {
        if (!is_numeric($productId) || (int)$productId <= 0) continue;
        $qty = $quantities[$idx] ?? 1;
        $reward = $rewards[$idx] ?? 'Required';
        if (!is_numeric($qty) || (float)$qty < 1) {
            throw new Exception("Each combo item quantity must be at least 1.");
        }
        if (!in_array($reward, $rewardTypes, true)) {
            throw new Exception("Invalid combo reward type.");
        }
        $items[] = [
            'product_id' => (int)$productId,
            'required_quantity' => (float)$qty,
            'reward_type' => $reward,
        ];
    }
    return $items;
}

function normalize_combo_signature(array $items): string
{
    $parts = [];
    foreach ($items as $item) {
        $parts[] = (int)$item['product_id'] . ':' . rtrim(rtrim(number_format((float)$item['required_quantity'], 2, '.', ''), '0'), '.') . ':' . $item['reward_type'];
    }
    sort($parts, SORT_STRING);
    return implode('|', $parts);
}

function combo_conflict(mysqli $conn, int $discountId, string $startDate, string $endDate, array $items): bool
{
    if (empty($items)) return false;
    $targetSignature = normalize_combo_signature($items);
    $sql = "SELECT d.discount_id, ci.product_id, ci.required_quantity, ci.reward_type
            FROM discounts d
            INNER JOIN discount_combo_groups cg ON cg.discount_id = d.discount_id
            INNER JOIN discount_combo_items ci ON ci.combo_group_id = cg.combo_group_id
            WHERE d.discount_type = 'Combo'
              AND d.discount_id <> ?
              AND d.status NOT IN ('Inactive', 'Expired')
              AND NOT (d.end_date < ? OR d.start_date > ?)
            ORDER BY d.discount_id, ci.product_id";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, "iss", $discountId, $startDate, $endDate);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $groups = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $id = (int)$row['discount_id'];
        $groups[$id][] = [
            'product_id' => (int)$row['product_id'],
            'required_quantity' => (float)$row['required_quantity'],
            'reward_type' => $row['reward_type'],
        ];
    }
    mysqli_stmt_close($stmt);

    foreach ($groups as $groupItems) {
        if (normalize_combo_signature($groupItems) === $targetSignature) return true;
    }
    return false;
}

function target_conflict(mysqli $conn, int $discountId, string $discountType, string $startDate, string $endDate, array $productIds, array $batchIds, string $scope, array $comboItems): string
{
    $base = "d.discount_id <> ?
             AND d.status NOT IN ('Inactive', 'Expired')
             AND NOT (d.end_date < ? OR d.start_date > ?)";

    if ($discountType === 'Low Selling' || ($discountType === 'Combo' && !empty($productIds))) {
        foreach ($productIds as $productId) {
            $sql = "SELECT d.discount_id
                    FROM discounts d
                    INNER JOIN discount_products dp ON dp.discount_id = d.discount_id AND dp.product_id = ?
                    WHERE d.discount_type = ? AND $base
                    LIMIT 1";
            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) continue;
            mysqli_stmt_bind_param($stmt, "isiss", $productId, $discountType, $discountId, $startDate, $endDate);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            $conflict = mysqli_stmt_num_rows($stmt) > 0;
            mysqli_stmt_close($stmt);
            if ($conflict) return "An active discount already exists for this target in the selected date range.";
        }
    }

    if ($discountType === 'Aged' || $discountType === 'Soon Expiry') {
        foreach ($batchIds as $batchId) {
            $sql = "SELECT d.discount_id
                    FROM discounts d
                    INNER JOIN discount_batches db ON db.discount_id = d.discount_id AND db.batch_id = ?
                    WHERE d.discount_type = ? AND $base
                    LIMIT 1";
            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) continue;
            mysqli_stmt_bind_param($stmt, "isiss", $batchId, $discountType, $discountId, $startDate, $endDate);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            $conflict = mysqli_stmt_num_rows($stmt) > 0;
            mysqli_stmt_close($stmt);
            if ($conflict) return "An active discount already exists for this target in the selected date range.";
        }
    }

    if ($discountType === 'Seasonal' && $scope === 'all') {
        $sql = "SELECT d.discount_id
                FROM discounts d
                WHERE d.discount_type = 'Seasonal'
                  AND $base
                  AND NOT EXISTS (SELECT 1 FROM discount_products dp WHERE dp.discount_id = d.discount_id)
                  AND NOT EXISTS (SELECT 1 FROM discount_categories dc WHERE dc.discount_id = d.discount_id)
                  AND NOT EXISTS (SELECT 1 FROM discount_outlets do2 WHERE do2.discount_id = d.discount_id)
                LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "iss", $discountId, $startDate, $endDate);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            $conflict = mysqli_stmt_num_rows($stmt) > 0;
            mysqli_stmt_close($stmt);
            if ($conflict) return "An active discount already exists for this target in the selected date range.";
        }
    }

    if ($discountType === 'Combo' && !empty($comboItems) && combo_conflict($conn, $discountId, $startDate, $endDate, $comboItems)) {
        return "An active discount already exists for this target in the selected date range.";
    }

    return '';
}

function validate_discount_payload(array $discountTypes, array $valueTypes, array $statusTypes, array $scopeTypes, array $comboModes, array $comboRuleTypes, array $productIds, array $categoryIds, array $outletIds, array $batchIds, array $comboItems): array
{
    $data = [
        'discount_name' => trim($_POST['discount_name'] ?? ''),
        'discount_type' => trim($_POST['discount_type'] ?? ''),
        'discount_value_type' => trim($_POST['discount_value_type'] ?? ''),
        'discount_value' => trim($_POST['discount_value'] ?? '0'),
        'min_quantity' => trim($_POST['min_quantity'] ?? ''),
        'start_date' => trim($_POST['start_date'] ?? ''),
        'end_date' => trim($_POST['end_date'] ?? ''),
        'status' => trim($_POST['status'] ?? ''),
        'apply_scope' => trim($_POST['apply_scope'] ?? 'products'),
        'combo_mode' => trim($_POST['combo_mode'] ?? 'Same Product'),
        'combo_name' => trim($_POST['combo_name'] ?? ''),
        'combo_rule_type' => trim($_POST['combo_rule_type'] ?? 'All Required'),
    ];

    if ($data['discount_name'] === '') throw new Exception("Discount name is required.");
    if (!in_array($data['discount_type'], $discountTypes, true)) throw new Exception("Invalid discount type.");
    if (!in_array($data['discount_value_type'], $valueTypes, true)) throw new Exception("Invalid discount value type.");
    if ($data['start_date'] === '' || $data['end_date'] === '') throw new Exception("Start date and end date are required.");
    if ($data['end_date'] < $data['start_date']) throw new Exception("End date must be greater than or equal to start date.");
    if (!in_array($data['status'], $statusTypes, true)) throw new Exception("Invalid discount status.");
    if (!in_array($data['apply_scope'], $scopeTypes, true)) throw new Exception("Invalid apply scope.");
    if (!in_array($data['combo_mode'], $comboModes, true)) throw new Exception("Invalid combo mode.");
    if (!in_array($data['combo_rule_type'], $comboRuleTypes, true)) throw new Exception("Invalid combo rule type.");

    $value = is_numeric($data['discount_value']) ? (float)$data['discount_value'] : 0;
    $minQty = ($data['min_quantity'] === '') ? null : (float)$data['min_quantity'];

    $isComboDifferent = $data['discount_type'] === 'Combo' && $data['combo_mode'] === 'Different Products';

    if ($data['discount_value_type'] === 'Percent' && ($value < 1 || $value > 100)) {
        throw new Exception("Percent discount value must be between 1 and 100.");
    }
    if ($data['discount_value_type'] === 'Fixed' && $value <= 0) {
        throw new Exception("Fixed discount value must be greater than 0.");
    }
    if ($data['discount_value_type'] === 'Bundle' && $value <= 0) {
        throw new Exception("Bundle price must be greater than 0.");
    }
    if ($data['discount_value_type'] === 'BOGO' && !$isComboDifferent && $value < 1) {
        throw new Exception("Free quantity must be at least 1.");
    }
    if (($data['discount_value_type'] === 'BOGO' || $data['discount_value_type'] === 'Bundle') && !$isComboDifferent && ($minQty === null || $minQty < 1)) {
        throw new Exception("Minimum quantity must be at least 1 for BOGO or Bundle discounts.");
    }

    if ($data['discount_type'] === 'Low Selling' && empty($productIds)) {
        throw new Exception("Select at least one product for Low Selling discounts.");
    }
    if (($data['discount_type'] === 'Aged' || $data['discount_type'] === 'Soon Expiry') && empty($batchIds)) {
        throw new Exception("Select at least one batch for this discount type.");
    }
    if ($data['discount_type'] === 'Seasonal') {
        if ($data['apply_scope'] === 'all') {
            $productIds = [];
            $categoryIds = [];
            $outletIds = [];
        } elseif (($data['apply_scope'] === 'products' || $data['apply_scope'] === 'product_outlets') && empty($productIds)) {
            throw new Exception("Select at least one product for this scope.");
        } elseif (($data['apply_scope'] === 'categories' || $data['apply_scope'] === 'category_outlets') && empty($categoryIds)) {
            throw new Exception("Select at least one category for this scope.");
        }
        if (($data['apply_scope'] === 'outlets' || $data['apply_scope'] === 'product_outlets' || $data['apply_scope'] === 'category_outlets') && empty($outletIds)) {
            throw new Exception("Select at least one branch for this scope.");
        }
    }
    if ($data['discount_type'] === 'Combo' && $data['combo_mode'] === 'Same Product') {
        if (empty($productIds)) throw new Exception("Select at least one product for Same Product Combo.");
        if ($minQty === null || $minQty < 1) throw new Exception("Required quantity must be at least 1 for Same Product Combo.");
    }
    if ($data['discount_type'] === 'Combo' && $data['combo_mode'] === 'Different Products') {
        $requiredItems = array_values(array_filter($comboItems, function ($item) { return $item['reward_type'] === 'Required'; }));
        $freeItems = array_values(array_filter($comboItems, function ($item) { return $item['reward_type'] === 'Free Item'; }));
        if ($data['discount_value_type'] === 'BOGO') {
            if (count($requiredItems) < 1) throw new Exception("Buy Set Get Free Item requires at least one required product.");
            if (count($freeItems) < 1) throw new Exception("Please select at least one free item.");
        } elseif (count($requiredItems) < 2) {
            throw new Exception("Different Product Combo requires at least 2 products.");
        }
        $seenRequired = [];
        $seenFree = [];
        foreach ($comboItems as $item) {
            if ($item['reward_type'] === 'Required') {
                if (isset($seenRequired[$item['product_id']])) throw new Exception("Duplicate required products are not allowed.");
                $seenRequired[$item['product_id']] = true;
            }
            if ($item['reward_type'] === 'Free Item') {
                if (isset($seenFree[$item['product_id']])) throw new Exception("Duplicate free products are not allowed.");
                $seenFree[$item['product_id']] = true;
            }
        }
        foreach (array_keys($seenFree) as $freeProductId) {
            if (isset($seenRequired[$freeProductId])) throw new Exception("Free item should be different from required items.");
        }
        if ($data['combo_name'] === '') $data['combo_name'] = $data['discount_name'];
    }
    if ($data['discount_type'] === 'Manual' && empty($productIds) && empty($categoryIds) && empty($outletIds) && $data['apply_scope'] !== 'all') {
        throw new Exception("Select at least one target or choose All Products.");
    }

    $data['discount_value'] = $value;
    $data['min_quantity'] = $minQty;
    return $data;
}

function save_combo_group(mysqli $conn, int $discountId, array $data, array $comboItems): void
{
    $comboName = $data['combo_name'] ?: $data['discount_name'];
    $minQty = $data['min_quantity'];
    $stmt = mysqli_prepare($conn, "INSERT INTO discount_combo_groups (discount_id, combo_name, combo_mode, combo_rule_type, min_total_quantity) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt) throw new Exception("Failed to prepare combo group.");
    mysqli_stmt_bind_param($stmt, "isssd", $discountId, $comboName, $data['combo_mode'], $data['combo_rule_type'], $minQty);
    if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to save combo group.");
    $comboGroupId = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    foreach ($comboItems as $item) {
        $stmt = mysqli_prepare($conn, "INSERT INTO discount_combo_items (combo_group_id, product_id, required_quantity, reward_type) VALUES (?, ?, ?, ?)");
        if (!$stmt) throw new Exception("Failed to prepare combo item.");
        mysqli_stmt_bind_param($stmt, "iids", $comboGroupId, $item['product_id'], $item['required_quantity'], $item['reward_type']);
        if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to save combo item.");
        mysqli_stmt_close($stmt);
    }
}

$success_message = "";
$error_message = "";
$adminUserId = (int)($_SESSION['user_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['form_action'] ?? '';

    try {
        if ($action === 'create_discount' || $action === 'update_discount') {
            $discountId = (int)($_POST['discount_id'] ?? 0);
            $productIds = get_int_array('product_ids');
            $categoryIds = get_int_array('category_ids');
            $outletIds = get_int_array('outlet_ids');
            $batchIds = get_int_array('batch_ids');
            $comboItems = read_combo_items($rewardTypes);
            $data = validate_discount_payload($discountTypes, $valueTypes, $statusTypes, $scopeTypes, $comboModes, $comboRuleTypes, $productIds, $categoryIds, $outletIds, $batchIds, $comboItems);

            if ($data['discount_type'] !== 'Seasonal' && $data['discount_type'] !== 'Manual') {
                $categoryIds = [];
                $outletIds = [];
            }
            if ($data['discount_type'] !== 'Aged' && $data['discount_type'] !== 'Soon Expiry') {
                $batchIds = [];
            }
            if (($data['discount_type'] === 'Seasonal' || $data['discount_type'] === 'Manual') && $data['apply_scope'] === 'all') {
                $productIds = [];
                $categoryIds = [];
                $outletIds = [];
            }
            if ($data['discount_type'] === 'Combo' && $data['combo_mode'] === 'Different Products') {
                $productIds = [];
            } else {
                $comboItems = [];
            }

            $existingId = $action === 'update_discount' ? $discountId : 0;
            $conflict = target_conflict($conn, $existingId, $data['discount_type'], $data['start_date'], $data['end_date'], $productIds, $batchIds, $data['apply_scope'], $comboItems);
            if ($conflict !== '') throw new Exception($conflict);

            mysqli_begin_transaction($conn);

            if ($action === 'create_discount') {
                $stmt = mysqli_prepare($conn, "INSERT INTO discounts (discount_name, discount_type, discount_value_type, discount_value, min_quantity, start_date, end_date, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                if (!$stmt) throw new Exception("Failed to prepare discount insert.");
                mysqli_stmt_bind_param($stmt, "sssddsssi", $data['discount_name'], $data['discount_type'], $data['discount_value_type'], $data['discount_value'], $data['min_quantity'], $data['start_date'], $data['end_date'], $data['status'], $adminUserId);
                if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to create discount.");
                $discountId = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);
            } else {
                if ($discountId <= 0) throw new Exception("Invalid discount selected.");
                $stmt = mysqli_prepare($conn, "UPDATE discounts SET discount_name = ?, discount_type = ?, discount_value_type = ?, discount_value = ?, min_quantity = ?, start_date = ?, end_date = ?, status = ? WHERE discount_id = ?");
                if (!$stmt) throw new Exception("Failed to prepare discount update.");
                mysqli_stmt_bind_param($stmt, "sssddsssi", $data['discount_name'], $data['discount_type'], $data['discount_value_type'], $data['discount_value'], $data['min_quantity'], $data['start_date'], $data['end_date'], $data['status'], $discountId);
                if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to update discount.");
                mysqli_stmt_close($stmt);
                clear_discount_links($conn, $discountId);
            }

            insert_product_links($conn, $discountId, $productIds);
            insert_category_links($conn, $discountId, $categoryIds);
            insert_outlet_links($conn, $discountId, $outletIds);
            insert_batch_links($conn, $discountId, $batchIds);
            if ($data['discount_type'] === 'Combo' && $data['combo_mode'] === 'Different Products') {
                save_combo_group($conn, $discountId, $data, $comboItems);
            }

            mysqli_commit($conn);
            $logAction = $action === 'create_discount' ? 'Discount Created' : 'Discount Updated';
            insert_activity_log($conn, $adminUserId, $logAction, $discountId, $logAction . ": " . $data['discount_name']);
            header("Location: discount-management.php?success=" . ($action === 'create_discount' ? 'created' : 'updated'));
            exit;
        }

        if ($action === 'delete_discount') {
            $discountId = (int)($_POST['discount_id'] ?? 0);
            if ($discountId <= 0) throw new Exception("Invalid discount selected.");

            mysqli_begin_transaction($conn);
            clear_discount_links($conn, $discountId);
            $stmt = mysqli_prepare($conn, "DELETE FROM discounts WHERE discount_id = ?");
            if (!$stmt) throw new Exception("Failed to prepare discount delete.");
            mysqli_stmt_bind_param($stmt, "i", $discountId);
            if (!mysqli_stmt_execute($stmt)) throw new Exception("Failed to delete discount.");
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);

            insert_activity_log($conn, $adminUserId, 'Discount Deleted', $discountId, "Deleted discount #" . $discountId);
            header("Location: discount-management.php?success=deleted");
            exit;
        }
    } catch (Exception $e) {
        @mysqli_rollback($conn);
        $error_message = $e->getMessage();
    }
}

if (isset($_GET['success'])) {
    $messages = [
        'created' => 'Discount created successfully.',
        'updated' => 'Discount updated successfully.',
        'deleted' => 'Discount deleted successfully.',
    ];
    $success_message = $messages[$_GET['success']] ?? '';
}

$products = [];
$productResult = mysqli_query($conn, "SELECT id, product_name, sku_code, brand, unit FROM products WHERE status = 'Active' ORDER BY product_name ASC");
if ($productResult) {
    while ($row = mysqli_fetch_assoc($productResult)) $products[] = $row;
}

$categories = [];
$categoryResult = mysqli_query($conn, "SELECT id, category_name FROM product_categories WHERE status = 'Active' ORDER BY category_name ASC");
if ($categoryResult) {
    while ($row = mysqli_fetch_assoc($categoryResult)) $categories[] = $row;
}

$outlets = [];
$outletResult = mysqli_query($conn, "SELECT id, outlet_name, outlet_code, city FROM outlets WHERE status = 'Active' ORDER BY outlet_name ASC");
if ($outletResult) {
    while ($row = mysqli_fetch_assoc($outletResult)) $outlets[] = $row;
}

$suggested = ['Low Selling' => [], 'Aged' => [], 'Soon Expiry' => []];

if (db_table_exists($conn, 'sell')) {
    $salesJoin = "LEFT JOIN (SELECT product_id, SUM(quantity) AS sold_qty FROM sell GROUP BY product_id) s ON s.product_id = p.id";
} elseif (db_table_exists($conn, 'sales_items')) {
    $salesJoin = "LEFT JOIN (SELECT product_id, SUM(quantity) AS sold_qty FROM sales_items GROUP BY product_id) s ON s.product_id = p.id";
} else {
    $salesJoin = "LEFT JOIN (SELECT NULL AS product_id, 0 AS sold_qty) s ON 1 = 0";
}
$lowSql = "SELECT p.id, p.product_name, p.sku_code, p.brand, p.unit, COALESCE(s.sold_qty, 0) AS sold_qty
           FROM products p
           $salesJoin
           WHERE p.status = 'Active' AND COALESCE(p.available_stock, 0) > 0
           ORDER BY COALESCE(s.sold_qty, 0) ASC, p.product_name ASC";
$lowResult = mysqli_query($conn, $lowSql);
if ($lowResult) {
    while ($row = mysqli_fetch_assoc($lowResult)) $suggested['Low Selling'][] = $row;
}

$agedSql = "SELECT pb.batch_id AS id, pb.batch_id, p.id AS product_id, p.product_name, p.sku_code, p.unit,
                   pb.batch_code, COALESCE(o.outlet_name, 'N/A') AS outlet_name, pb.received_date,
                   pb.expiry_date, pb.quantity_available, pb.selling_price,
                   COALESCE(pc.aged_days, 180) AS aged_days
            FROM product_batches pb
            INNER JOIN products p ON p.id = pb.product_id
            LEFT JOIN product_categories pc ON pc.id = p.category_id
            LEFT JOIN outlets o ON o.id = pb.outlet_id
            WHERE p.status = 'Active'
              AND COALESCE(pb.quantity_available, 0) > 0
              AND pb.received_date IS NOT NULL
              AND pb.received_date <> '0000-00-00'
              AND pb.received_date <= DATE_SUB(CURRENT_DATE, INTERVAL COALESCE(pc.aged_days, 180) DAY)
              AND (pb.expiry_date IS NULL OR pb.expiry_date = '0000-00-00' OR pb.expiry_date >= CURRENT_DATE)
            ORDER BY pb.received_date ASC, p.product_name ASC";
$agedResult = mysqli_query($conn, $agedSql);
if ($agedResult) {
    while ($row = mysqli_fetch_assoc($agedResult)) $suggested['Aged'][] = $row;
}

$expirySql = "SELECT pb.batch_id AS id, pb.batch_id, p.id AS product_id, p.product_name, p.sku_code, p.unit,
                     pb.batch_code, COALESCE(o.outlet_name, 'N/A') AS outlet_name, pb.expiry_date,
                     pb.quantity_available, pb.selling_price, pc.soon_expiry_days
              FROM product_batches pb
              INNER JOIN products p ON p.id = pb.product_id
              INNER JOIN product_categories pc ON pc.id = p.category_id
              LEFT JOIN outlets o ON o.id = pb.outlet_id
              WHERE p.status = 'Active'
                AND COALESCE(pb.quantity_available, 0) > 0
                AND pc.soon_expiry_days IS NOT NULL
                AND pb.expiry_date IS NOT NULL
                AND pb.expiry_date <> '0000-00-00'
                AND pb.expiry_date >= CURRENT_DATE
                AND pb.expiry_date <= DATE_ADD(CURRENT_DATE, INTERVAL pc.soon_expiry_days DAY)
              ORDER BY pb.expiry_date ASC, p.product_name ASC";
$expiryResult = mysqli_query($conn, $expirySql);
if ($expiryResult) {
    while ($row = mysqli_fetch_assoc($expiryResult)) $suggested['Soon Expiry'][] = $row;
}

$discountRows = [];
$sql = "SELECT d.*,
               GROUP_CONCAT(DISTINCT CONCAT(p.product_name, ' (', p.sku_code, ')') ORDER BY p.product_name SEPARATOR ', ') AS product_names,
               GROUP_CONCAT(DISTINCT p.product_name ORDER BY p.product_name SEPARATOR ' ') AS product_search,
               GROUP_CONCAT(DISTINCT p.sku_code ORDER BY p.sku_code SEPARATOR ' ') AS sku_search,
               GROUP_CONCAT(DISTINCT pc.category_name ORDER BY pc.category_name SEPARATOR ', ') AS category_names,
               GROUP_CONCAT(DISTINCT o.outlet_name ORDER BY o.outlet_name SEPARATOR ', ') AS outlet_names,
               GROUP_CONCAT(DISTINCT CONCAT(bp.product_name, ' (', bp.sku_code, ') / ', pb.batch_code, ' / ', COALESCE(bo.outlet_name, 'N/A')) ORDER BY bp.product_name SEPARATOR ', ') AS batch_names,
               GROUP_CONCAT(DISTINCT pb.batch_code ORDER BY pb.batch_code SEPARATOR ' ') AS batch_search,
               GROUP_CONCAT(DISTINCT dp.product_id ORDER BY dp.product_id SEPARATOR ',') AS product_ids,
               GROUP_CONCAT(DISTINCT dc.category_id ORDER BY dc.category_id SEPARATOR ',') AS category_ids,
               GROUP_CONCAT(DISTINCT do2.outlet_id ORDER BY do2.outlet_id SEPARATOR ',') AS outlet_ids,
               GROUP_CONCAT(DISTINCT db.batch_id ORDER BY db.batch_id SEPARATOR ',') AS batch_ids,
               MAX(cg.combo_group_id) AS combo_group_id,
               MAX(cg.combo_name) AS combo_name,
               MAX(cg.combo_mode) AS combo_mode,
               MAX(cg.combo_rule_type) AS combo_rule_type
        FROM discounts d
        LEFT JOIN discount_products dp ON dp.discount_id = d.discount_id
        LEFT JOIN products p ON p.id = dp.product_id
        LEFT JOIN discount_categories dc ON dc.discount_id = d.discount_id
        LEFT JOIN product_categories pc ON pc.id = dc.category_id
        LEFT JOIN discount_outlets do2 ON do2.discount_id = d.discount_id
        LEFT JOIN outlets o ON o.id = do2.outlet_id
        LEFT JOIN discount_batches db ON db.discount_id = d.discount_id
        LEFT JOIN product_batches pb ON pb.batch_id = db.batch_id
        LEFT JOIN products bp ON bp.id = pb.product_id
        LEFT JOIN outlets bo ON bo.id = pb.outlet_id
        LEFT JOIN discount_combo_groups cg ON cg.discount_id = d.discount_id
        GROUP BY d.discount_id
        ORDER BY d.created_at DESC, d.discount_id DESC";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $row['calculated_status'] = calculated_discount_status($row);
        $row['combo_items'] = [];
        $row['combo_text'] = '';
        if (!empty($row['combo_group_id'])) {
            $stmt = mysqli_prepare($conn, "SELECT ci.product_id, ci.required_quantity, ci.reward_type, p.product_name, p.sku_code FROM discount_combo_items ci INNER JOIN products p ON p.id = ci.product_id WHERE ci.combo_group_id = ? ORDER BY ci.combo_item_id ASC");
            if ($stmt) {
                $gid = (int)$row['combo_group_id'];
                mysqli_stmt_bind_param($stmt, "i", $gid);
                mysqli_stmt_execute($stmt);
                $itemResult = mysqli_stmt_get_result($stmt);
                $parts = [];
                while ($item = mysqli_fetch_assoc($itemResult)) {
                    $qty = rtrim(rtrim(number_format((float)$item['required_quantity'], 2), '0'), '.');
                    $parts[] = $item['product_name'] . ' x' . $qty;
                    $row['combo_items'][] = [
                        'product_id' => (int)$item['product_id'],
                        'required_quantity' => (float)$item['required_quantity'],
                        'reward_type' => $item['reward_type'],
                    ];
                }
                $row['combo_text'] = implode(' + ', $parts);
                mysqli_stmt_close($stmt);
            }
        }

        if ($row['discount_type'] === 'Aged' || $row['discount_type'] === 'Soon Expiry') {
            $row['applicable_text'] = $row['batch_names'] ?: 'No batch selected';
        } elseif ($row['discount_type'] === 'Combo' && !empty($row['combo_text'])) {
            $row['applicable_text'] = $row['combo_text'];
        } else {
            $parts = [];
            if (!empty($row['product_names'])) $parts[] = $row['product_names'];
            if (!empty($row['category_names'])) $parts[] = 'Categories: ' . $row['category_names'];
            if (!empty($row['outlet_names'])) $parts[] = 'Branches: ' . $row['outlet_names'];
            $row['applicable_text'] = empty($parts) ? 'All Products' : implode(' | ', $parts);
        }
        $row['search_text'] = strtolower(trim(($row['discount_name'] ?? '') . ' ' . ($row['product_names'] ?? '') . ' ' . ($row['product_search'] ?? '') . ' ' . ($row['sku_search'] ?? '') . ' ' . ($row['category_names'] ?? '') . ' ' . ($row['outlet_names'] ?? '') . ' ' . ($row['batch_names'] ?? '') . ' ' . ($row['batch_search'] ?? '') . ' ' . ($row['combo_name'] ?? '') . ' ' . ($row['combo_text'] ?? '')));
        $discountRows[] = $row;
    }
}

$selectedType = trim($_GET['type'] ?? 'all');
$selectedStatus = trim($_GET['status'] ?? 'all');
$searchQuery = strtolower(trim($_GET['q'] ?? ''));

$filteredRows = array_values(array_filter($discountRows, function ($row) use ($selectedType, $selectedStatus, $searchQuery) {
    $matchesType = ($selectedType === 'all' || $selectedType === '' || $row['discount_type'] === $selectedType);
    $matchesStatus = ($selectedStatus === 'all' || $selectedStatus === '' || $row['calculated_status'] === $selectedStatus);
    $matchesSearch = ($searchQuery === '' || strpos($row['search_text'], $searchQuery) !== false);
    return $matchesType && $matchesStatus && $matchesSearch;
}));

$kpis = ['active' => 0, 'Low Selling' => 0, 'Aged' => 0, 'Soon Expiry' => 0, 'Seasonal' => 0, 'Combo' => 0];
$tabCounts = ['all' => count($discountRows), 'Low Selling' => 0, 'Aged' => 0, 'Soon Expiry' => 0, 'Seasonal' => 0, 'Combo' => 0];
foreach ($discountRows as $row) {
    if ($row['calculated_status'] === 'Active') $kpis['active']++;
    if (isset($kpis[$row['discount_type']])) $kpis[$row['discount_type']]++;
    if (isset($tabCounts[$row['discount_type']])) $tabCounts[$row['discount_type']]++;
}

$discountJson = [];
foreach ($discountRows as $row) {
    $hasProducts = !empty($row['product_ids']);
    $hasCategories = !empty($row['category_ids']);
    $hasOutlets = !empty($row['outlet_ids']);
    $scope = 'all';
    if ($hasProducts && $hasOutlets) $scope = 'product_outlets';
    elseif ($hasCategories && $hasOutlets) $scope = 'category_outlets';
    elseif ($hasProducts) $scope = 'products';
    elseif ($hasCategories) $scope = 'categories';
    elseif ($hasOutlets) $scope = 'outlets';

    $discountJson[(int)$row['discount_id']] = [
        'discount_id' => (int)$row['discount_id'],
        'discount_name' => $row['discount_name'],
        'discount_type' => $row['discount_type'],
        'discount_value_type' => $row['discount_value_type'],
        'discount_value' => (float)$row['discount_value'],
        'min_quantity' => $row['min_quantity'],
        'start_date' => $row['start_date'],
        'end_date' => $row['end_date'],
        'status' => $row['status'],
        'apply_scope' => $scope,
        'combo_mode' => $row['combo_mode'] ?: 'Same Product',
        'combo_name' => $row['combo_name'] ?: $row['discount_name'],
        'combo_rule_type' => $row['combo_rule_type'] ?: 'All Required',
        'product_ids' => array_filter(array_map('intval', explode(',', (string)$row['product_ids']))),
        'category_ids' => array_filter(array_map('intval', explode(',', (string)$row['category_ids']))),
        'outlet_ids' => array_filter(array_map('intval', explode(',', (string)$row['outlet_ids']))),
        'batch_ids' => array_filter(array_map('intval', explode(',', (string)$row['batch_ids']))),
        'combo_items' => $row['combo_items'],
    ];
}

$suggestedJson = [];
foreach ($suggested as $type => $rows) {
    $suggestedJson[$type] = array_map(function ($row) use ($type) {
        if ($type === 'Aged') {
            return [
                'id' => (int)$row['id'],
                'kind' => 'batch',
                'label' => $row['product_name'] . ' · ' . $row['batch_code'] . ' · ' . $row['outlet_name'],
                'meta' => 'Received: ' . $row['received_date'] . ' · Stock: ' . rtrim(rtrim(number_format((float)$row['quantity_available'], 2), '0'), '.') . ' ' . ($row['unit'] ?? '') . ' · Price: ৳' . number_format((float)$row['selling_price'], 2),
            ];
        }
        if ($type === 'Soon Expiry') {
            return [
                'id' => (int)$row['id'],
                'kind' => 'batch',
                'label' => $row['product_name'] . ' · ' . $row['batch_code'] . ' · ' . $row['outlet_name'],
                'meta' => 'Expiry: ' . $row['expiry_date'] . ' · Stock: ' . rtrim(rtrim(number_format((float)$row['quantity_available'], 2), '0'), '.') . ' ' . ($row['unit'] ?? '') . ' · Price: ৳' . number_format((float)$row['selling_price'], 2),
            ];
        }
        return [
            'id' => (int)$row['id'],
            'kind' => 'product',
            'label' => $row['product_name'] . ' · ' . $row['sku_code'],
            'meta' => 'Sold: ' . rtrim(rtrim(number_format((float)($row['sold_qty'] ?? 0), 2), '0'), '.'),
        ];
    }, $rows);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discount Management</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/discount-management.css?v=5">
</head>
<body>
<div class="dashboard-layout">
    <?php include(__DIR__ . "/../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include(__DIR__ . "/../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content discount-page">
            <div class="discount-head">
                <h1>Discount Management</h1>
                <p>Discount Management <span>&gt;</span> All Discounts</p>
            </div>

            <?php if ($success_message !== '') { ?>
                <div class="alert alert-success mb-4"><?php echo h($success_message); ?></div>
            <?php } ?>
            <?php if ($error_message !== '') { ?>
                <div class="alert alert-danger mb-4"><?php echo h($error_message); ?></div>
            <?php } ?>

            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-4 discount-kpis">
                <div class="col"><div class="discount-kpi-card"><div class="kpi-icon active-icon"><i class="bi bi-percent"></i></div><h5>Active Discounts</h5><h2><?php echo (int)$kpis['active']; ?></h2><p>Currently running</p></div></div>
                <div class="col"><div class="discount-kpi-card"><div class="kpi-icon low-icon"><i class="bi bi-graph-down-arrow"></i></div><h5>Low Selling</h5><h2><?php echo (int)$kpis['Low Selling']; ?></h2><p>Product-level rules</p></div></div>
                <div class="col"><div class="discount-kpi-card"><div class="kpi-icon soon-icon"><i class="bi bi-clock-history"></i></div><h5>Soon Expiry</h5><h2><?php echo (int)$kpis['Soon Expiry']; ?></h2><p>Batch-level rules</p></div></div>
                <div class="col"><div class="discount-kpi-card"><div class="kpi-icon seasonal-icon"><i class="bi bi-calendar-event"></i></div><h5>Seasonal</h5><h2><?php echo (int)$kpis['Seasonal']; ?></h2><p>Campaign offers</p></div></div>
                <div class="col"><div class="discount-kpi-card"><div class="kpi-icon combo-icon"><i class="bi bi-gift"></i></div><h5>Combo Offers</h5><h2><?php echo (int)$kpis['Combo']; ?></h2><p>Bundle rules</p></div></div>
            </div>

            <div class="discount-panel">
                <div class="discount-tabs">
                    <?php
                    $tabs = [
                        'all' => 'All Discounts',
                        'Low Selling' => 'Low Selling',
                        'Aged' => 'Aged Products',
                        'Soon Expiry' => 'Soon Expiry',
                        'Seasonal' => 'Seasonal',
                        'Combo' => 'Combo Offers',
                    ];
                    foreach ($tabs as $type => $label) {
                        $active = ($selectedType === $type || ($selectedType === '' && $type === 'all')) ? 'active' : '';
                        $url = 'discount-management.php?' . http_build_query(['type' => $type, 'status' => $selectedStatus, 'q' => $_GET['q'] ?? '']);
                    ?>
                        <a class="discount-tab <?php echo $active; ?>" href="<?php echo h($url); ?>"><?php echo h($label); ?> (<?php echo (int)$tabCounts[$type]; ?>)</a>
                    <?php } ?>
                </div>

                <form method="GET" action="discount-management.php" class="discount-toolbar">
                    <input type="hidden" name="type" value="<?php echo h($selectedType ?: 'all'); ?>">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" name="q" id="discountSearch" value="<?php echo h($_GET['q'] ?? ''); ?>" placeholder="Search discounts, SKU, batch, category, branch, combo...">
                    </div>

                    <div class="filter-wrap">
                        <select name="status" id="discountStatusFilter" class="toolbar-select" onchange="this.form.submit()">
                            <option value="all">All Status</option>
                            <?php foreach ($statusTypes as $status) { ?>
                                <option value="<?php echo h($status); ?>" <?php echo $selectedStatus === $status ? 'selected' : ''; ?>><?php echo h($status); ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <button type="submit" class="filter-submit-btn"><i class="bi bi-funnel"></i> Filter</button>
                    <button type="button" class="add-btn" data-bs-toggle="modal" data-bs-target="#discountModal" data-mode="create">
                        <i class="bi bi-plus-lg"></i>
                        Add Discount
                    </button>
                </form>

                <div class="table-responsive">
                    <table class="table discount-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>TYPE</th>
                                <th>DISCOUNT NAME</th>
                                <th>VALUE</th>
                                <th>APPLICABLE TARGETS</th>
                                <th>DURATION</th>
                                <th>STATUS</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>

                        <tbody id="discountTableBody">
                            <?php if (empty($filteredRows)) { ?>
                                <tr><td colspan="7" class="empty-state">No discounts found.</td></tr>
                            <?php } ?>
                            <?php foreach ($filteredRows as $row) { ?>
                                <tr>
                                    <td>
                                        <span class="type-badge <?php echo h(type_class($row['discount_type'])); ?>">
                                            <i class="<?php echo h(type_icon($row['discount_type'])); ?>"></i>
                                            <?php echo h($row['discount_type']); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="discount-name-cell">
                                            <strong><?php echo h($row['discount_name']); ?></strong>
                                        </div>
                                    </td>

                                    <td class="value-cell"><span><?php echo h(format_discount_value($row)); ?></span></td>
                                    <td class="applicable-cell"><?php echo h($row['applicable_text']); ?></td>
                                    <td class="duration-cell"><?php echo h($row['start_date']); ?> to <?php echo h($row['end_date']); ?></td>

                                    <td>
                                        <span class="status-badge <?php echo h(status_class($row['calculated_status'])); ?>">
                                            <?php echo h($row['calculated_status']); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="action-btn-group">
                                            <button type="button" class="edit-btn" data-bs-toggle="modal" data-bs-target="#discountModal" data-mode="edit" data-discount-id="<?php echo (int)$row['discount_id']; ?>" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <button type="button" class="delete-btn" data-bs-toggle="modal" data-bs-target="#deleteDiscountModal" data-discount-id="<?php echo (int)$row['discount_id']; ?>" data-discount-name="<?php echo h($row['discount_name']); ?>" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<div class="modal fade discount-modal" id="discountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" class="modal-content discount-modal-card" id="discountForm">
            <input type="hidden" name="form_action" id="discountFormAction" value="create_discount">
            <input type="hidden" name="discount_id" id="discountId" value="">

            <div class="discount-modal-header">
                <h5 id="discountModalTitle">Add Discount</h5>
                <button type="button" class="modal-close-btn" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>

            <div class="discount-modal-body">
                <div class="discount-form-grid">
                    <div class="discount-form-group">
                        <label>Discount Name <span>*</span></label>
                        <input type="text" name="discount_name" id="discountName" class="discount-input" required>
                    </div>

                    <div class="discount-form-group">
                        <label>Discount Type <span>*</span></label>
                        <select name="discount_type" id="discountType" class="discount-input" required>
                            <?php foreach ($discountTypes as $type) { ?><option value="<?php echo h($type); ?>"><?php echo h($type); ?></option><?php } ?>
                        </select>
                    </div>

                    <div class="discount-form-group">
                        <label>Discount Method <span>*</span></label>
                        <select name="discount_value_type" id="discountValueType" class="discount-input" required>
                            <?php foreach ($valueTypes as $type) { ?><option value="<?php echo h($type); ?>"><?php echo h($type); ?></option><?php } ?>
                        </select>
                    </div>

                    <div class="discount-form-group">
                        <label>Discount Value <span>*</span></label>
                        <input type="number" name="discount_value" id="discountValue" class="discount-input" min="0" step="0.01" value="0" required>
                    </div>

                    <div class="discount-form-group" id="minQuantityGroup">
                        <label>Minimum / Required Quantity</label>
                        <input type="number" name="min_quantity" id="minQuantity" class="discount-input" min="0" step="0.01">
                    </div>

                    <div class="discount-form-group">
                        <label>Status <span>*</span></label>
                        <select name="status" id="discountStatus" class="discount-input" required>
                            <?php foreach ($statusTypes as $status) { ?><option value="<?php echo h($status); ?>"><?php echo h($status); ?></option><?php } ?>
                        </select>
                    </div>

                    <div class="discount-form-group">
                        <label>Start Date <span>*</span></label>
                        <input type="date" name="start_date" id="startDate" class="discount-input" required>
                    </div>

                    <div class="discount-form-group">
                        <label>End Date <span>*</span></label>
                        <input type="date" name="end_date" id="endDate" class="discount-input" required>
                    </div>

                    <div class="discount-form-group span-2 type-section" id="scopeSection">
                        <label>Apply Scope <span>*</span></label>
                        <select name="apply_scope" id="applyScope" class="discount-input" required>
                            <option value="all">All Products</option>
                            <option value="products">Specific Products</option>
                            <option value="categories">Specific Categories</option>
                            <option value="outlets">Specific Branches/Outlets</option>
                            <option value="product_outlets">Product + Branch Combination</option>
                            <option value="category_outlets">Category + Branch Combination</option>
                        </select>
                    </div>

                    <div class="discount-form-group span-2 global-warning d-none" id="globalWarning">
                        This discount may affect all products.
                    </div>

                    <div class="discount-form-group span-2 type-section" id="productSection">
                        <label>Product Selection</label>
                        <select name="product_ids[]" id="productIds" class="discount-input multi-select" multiple size="8">
                            <?php foreach ($products as $product) { ?>
                                <option value="<?php echo (int)$product['id']; ?>">
                                    <?php echo h($product['product_name']); ?> · <?php echo h($product['sku_code']); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="discount-form-group type-section" id="categorySection">
                        <label>Category Selection</label>
                        <select name="category_ids[]" id="categoryIds" class="discount-input multi-select" multiple size="6">
                            <?php foreach ($categories as $category) { ?>
                                <option value="<?php echo (int)$category['id']; ?>"><?php echo h($category['category_name']); ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="discount-form-group type-section" id="outletSection">
                        <label>Branch / Outlet Selection</label>
                        <select name="outlet_ids[]" id="outletIds" class="discount-input multi-select" multiple size="6">
                            <?php foreach ($outlets as $outlet) { ?>
                                <option value="<?php echo (int)$outlet['id']; ?>">
                                    <?php echo h($outlet['outlet_name']); ?><?php echo !empty($outlet['city']) ? ' · ' . h($outlet['city']) : ''; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="discount-form-group span-2 type-section" id="batchSection">
                        <label>Batch Selection</label>
                        <select name="batch_ids[]" id="batchIds" class="discount-input multi-select" multiple size="8">
                            <?php foreach (array_merge($suggested['Aged'], $suggested['Soon Expiry']) as $batch) { ?>
                                <option value="<?php echo (int)$batch['batch_id']; ?>">
                                    <?php echo h($batch['product_name']); ?> · <?php echo h($batch['batch_code']); ?> · <?php echo h($batch['outlet_name']); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="discount-form-group span-2 type-section" id="comboModeSection">
                        <label>Combo Mode</label>
                        <select name="combo_mode" id="comboMode" class="discount-input">
                            <?php foreach ($comboModes as $mode) { ?><option value="<?php echo h($mode); ?>"><?php echo h($mode === 'Same Product' ? 'Same Product Combo' : 'Different Product Combo'); ?></option><?php } ?>
                        </select>
                    </div>

                    <div class="discount-form-group span-2 type-section" id="comboDifferentSection">
                        <div class="combo-header-row">
                            <div>
                                <label>Different Product Combo</label>
                            </div>
                            <button type="button" class="suggestion-apply-btn" id="addComboRowBtn"><i class="bi bi-plus-lg"></i> Add Product Row</button>
                        </div>
                        <div class="discount-form-grid combo-meta-grid">
                            <div class="discount-form-group">
                                <label>Combo Name <span>*</span></label>
                                <input type="text" name="combo_name" id="comboName" class="discount-input">
                            </div>
                            <div class="discount-form-group">
                                <label>Combo Rule Type</label>
                                <select name="combo_rule_type" id="comboRuleType" class="discount-input">
                                    <?php foreach ($comboRuleTypes as $rule) { ?><option value="<?php echo h($rule); ?>"><?php echo h($rule); ?></option><?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="combo-rows" id="comboRows"></div>
                    </div>

                    <div class="discount-form-group span-2 suggestion-box" id="suggestionBox">
                        <div class="suggestion-title" id="suggestionTitle">Suggestions</div>
                        <div id="suggestionList" class="suggestion-list"></div>
                        <button type="button" class="suggestion-apply-btn" id="applySuggestionsBtn">Apply Suggestions</button>
                    </div>
                </div>
            </div>

            <div class="discount-modal-footer">
                <button type="button" class="modal-cancel-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="modal-save-btn">Save Discount</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade discount-modal" id="deleteDiscountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content discount-modal-card">
            <input type="hidden" name="form_action" value="delete_discount">
            <input type="hidden" name="discount_id" id="deleteDiscountId">
            <div class="discount-modal-header">
                <h5>Delete Discount</h5>
                <button type="button" class="modal-close-btn" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="discount-modal-body">
                <p class="delete-message">Are you sure you want to delete this discount?</p>
                <strong id="deleteDiscountName"></strong>
            </div>
            <div class="discount-modal-footer">
                <button type="button" class="modal-cancel-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="modal-delete-btn">Delete Discount</button>
            </div>
        </form>
    </div>
</div>

<script>
window.discountData = <?php echo json_encode($discountJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
window.discountSuggestions = <?php echo json_encode($suggestedJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
window.discountProducts = <?php echo json_encode(array_map(function ($product) {
    return [
        'id' => (int)$product['id'],
        'name' => $product['product_name'],
        'sku' => $product['sku_code'],
        'label' => $product['product_name'] . ' · ' . $product['sku_code'],
    ];
}, $products), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
window.discountCategories = <?php echo json_encode(array_map(function ($category) {
    return [
        'id' => (int)$category['id'],
        'name' => $category['category_name'],
        'label' => $category['category_name'],
    ];
}, $categories), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
window.discountOutlets = <?php echo json_encode(array_map(function ($outlet) {
    return [
        'id' => (int)$outlet['id'],
        'name' => $outlet['outlet_name'],
        'city' => $outlet['city'] ?? '',
        'label' => trim($outlet['outlet_name'] . (!empty($outlet['city']) ? ' · ' . $outlet['city'] : '')),
    ];
}, $outlets), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
window.discountBatches = <?php echo json_encode(array_values(array_reduce(array_merge($suggested['Aged'], $suggested['Soon Expiry']), function ($carry, $batch) {
    $id = (int)$batch['batch_id'];
    if (isset($carry[$id])) return $carry;
    $qty = rtrim(rtrim(number_format((float)$batch['quantity_available'], 2), '0'), '.');
    $carry[$id] = [
        'id' => $id,
        'product_name' => $batch['product_name'],
        'sku' => $batch['sku_code'],
        'batch_code' => $batch['batch_code'],
        'outlet_name' => $batch['outlet_name'],
        'received_date' => $batch['received_date'] ?? '',
        'expiry_date' => $batch['expiry_date'] ?? '',
        'quantity_available' => $qty,
        'unit' => $batch['unit'] ?? '',
        'selling_price' => number_format((float)$batch['selling_price'], 2),
        'label' => $batch['product_name'] . ' · ' . $batch['batch_code'] . ' · ' . $batch['outlet_name'],
    ];
    return $carry;
}, [])), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/discount-management.js?v=5"></script>
</body>
</html>
