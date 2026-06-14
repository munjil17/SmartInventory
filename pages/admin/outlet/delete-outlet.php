<?php
$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: outlet-management.php");
    exit;
}

$id = (int)($_POST["id"] ?? 0);

if ($id <= 0) {
    header("Location: outlet-management.php?error=not_found");
    exit;
}

$check_prod_sql = "SELECT COUNT(*) AS prod_count FROM product_batches WHERE outlet_id = ?";
$check_prod_stmt = mysqli_prepare($conn, $check_prod_sql);
mysqli_stmt_bind_param($check_prod_stmt, "i", $id);
mysqli_stmt_execute($check_prod_stmt);
$check_prod_res = mysqli_stmt_get_result($check_prod_stmt);
$prod_data = mysqli_fetch_assoc($check_prod_res);
mysqli_stmt_close($check_prod_stmt);

if ($prod_data['prod_count'] > 0) {
    header("Location: outlet-management.php?error=connected_records");
    exit;
}

$delete_sql = "DELETE FROM outlets WHERE id = ?";
$delete_stmt = mysqli_prepare($conn, $delete_sql);
if (!$delete_stmt) {
    header("Location: outlet-management.php?error=delete_failed");
    exit;
}
mysqli_stmt_bind_param($delete_stmt, "i", $id);

try {
    if (mysqli_stmt_execute($delete_stmt)) {
        mysqli_stmt_close($delete_stmt);
        header("Location: outlet-management.php?success=deleted");
        exit;
    } else {
        throw new Exception(mysqli_stmt_error($delete_stmt));
    }
} catch (mysqli_sql_exception $e) {
    mysqli_stmt_close($delete_stmt);
    // Foreign key constraint violation code is usually 1451
    if ($e->getCode() == 1451) {
        header("Location: outlet-management.php?error=connected_records");
    } else {
        header("Location: outlet-management.php?error=delete_failed");
    }
    exit;
} catch (Exception $e) {
    mysqli_stmt_close($delete_stmt);
    header("Location: outlet-management.php?error=delete_failed");
    exit;
}