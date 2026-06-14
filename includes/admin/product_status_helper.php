<?php

function isValidInventoryDate($dateValue) {
    if ($dateValue === null) {
        return false;
    }

    $dateValue = trim((string)$dateValue);

    if ($dateValue === '' || $dateValue === '0000-00-00' || $dateValue === '0000-00-00 00:00:00') {
        return false;
    }

    $timestamp = strtotime($dateValue);

    if ($timestamp === false || $timestamp <= 0) {
        return false;
    }

    $normalized = date('Y-m-d', $timestamp);

    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $normalized) === 1;
}

/**
 * Normalize valid inventory date to Y-m-d.
 * Returns null for invalid dates.
 */
function normalizeInventoryDate($dateValue) {
    if (!isValidInventoryDate($dateValue)) {
        return null;
    }

    return date('Y-m-d', strtotime($dateValue));
}

/**
 * Format inventory date for table display.
 * Invalid/empty dates return N/A.
 */
function formatInventoryDate($dateValue, $format = 'd M, Y') {
    if (!isValidInventoryDate($dateValue)) {
        return 'N/A';
    }

    return date($format, strtotime($dateValue));
}

/**
 * Get category thresholds for Aged and Expire Soon.
 * Later improvement: replace this with product_categories.expiry_required and
 * DB-controlled category settings.
 *
 * @param string $category_name
 * @return array ['soon' => days|null, 'aged' => days]
 */
function getCategoryThresholds($category_name) {
    $category_name = strtolower(trim((string)$category_name));

    switch ($category_name) {
        case 'grocery':
            return ['soon' => 90, 'aged' => 365];

        case 'beverages':
            return ['soon' => 45, 'aged' => 180];

        case 'dairy & eggs':
            return ['soon' => 15, 'aged' => 30];

        case 'bakery':
            return ['soon' => 7, 'aged' => 15];

        case 'snacks':
            return ['soon' => 60, 'aged' => 180];

        case 'frozen foods':
            return ['soon' => 30, 'aged' => 180];

        case 'meat & fish':
            return ['soon' => 7, 'aged' => 15];

        case 'fruits & vegetables':
            return ['soon' => 3, 'aged' => 7];

        case 'personal care':
            return ['soon' => 90, 'aged' => 365];

        case 'household cleaning':
            return ['soon' => 180, 'aged' => 365];

        case 'baby care':
            return ['soon' => 120, 'aged' => 180];

        case 'health & wellness':
            return ['soon' => 120, 'aged' => 180];

        case 'stationery':
            return ['soon' => null, 'aged' => 365];

        case 'electronics & accessories':
            return ['soon' => null, 'aged' => 365];

        case 'pet care':
            return ['soon' => 90, 'aged' => 180];

        case 'home & kitchen':
            return ['soon' => null, 'aged' => 365];

        case 'imported products':
            return ['soon' => 90, 'aged' => 180];

        default:
            return ['soon' => 30, 'aged' => 180];
    }
}

/**
 * Compute the status of a specific batch.
 *
 * Priority:
 * 1. quantity_available <= 0 => Sold Out
 * 2. valid expiry_date < today => Expired
 * 3. valid expiry_date within soon threshold => Expire Soon
 * 4. valid received_date older than aged threshold => Aged Product
 * 5. Otherwise => Available
 *
 * Invalid/empty expiry_date never becomes Expired/Expire Soon.
 *
 * @param array  $batch
 * @param string $category_name
 * @return string
 */
function computeBatchStatus($batch, $category_name) {
    if (!isset($batch['quantity_available']) || (float)$batch['quantity_available'] <= 0) {
        return 'Sold Out';
    }

    $thresholds = getCategoryThresholds($category_name);
    $today = date('Y-m-d');

    $expiryDate = normalizeInventoryDate($batch['expiry_date'] ?? null);

    if ($expiryDate !== null && $expiryDate < $today) {
        return 'Expired';
    }

    if ($expiryDate !== null && $thresholds['soon'] !== null) {
        $soonDate = date('Y-m-d', strtotime('+' . (int)$thresholds['soon'] . ' days'));

        if ($expiryDate >= $today && $expiryDate <= $soonDate) {
            return 'Expire Soon';
        }
    }

    $receivedDate = normalizeInventoryDate($batch['received_date'] ?? null);

    if ($receivedDate !== null) {
        $agedDate = date('Y-m-d', strtotime('-' . (int)$thresholds['aged'] . ' days'));

        if ($receivedDate <= $agedDate) {
            return 'Aged Product';
        }
    }

    return 'Available';
}

/**
 * Compute overall product/outlet status from available stock and threshold.
 *
 * @param float $total_available_stock
 * @param float $reorder_threshold
 * @return string
 */
function computeProductStatus($total_available_stock, $reorder_threshold) {
    $total_available_stock = (float)$total_available_stock;
    $reorder_threshold = (float)$reorder_threshold;

    if ($total_available_stock <= 0) {
        return 'Out of Stock';
    }

    if ($total_available_stock <= $reorder_threshold) {
        return 'Low Stock';
    }

    return 'Available';
}

?>
