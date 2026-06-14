<?php
$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: product-management.php");
    exit;
}

$id = (int)($_POST["id"] ?? 0);

if ($id <= 0) {
    header("Location: product-management.php?error=not_found");
    exit;
}

$delete_sql = "DELETE FROM products WHERE id = ?";
$delete_stmt = mysqli_prepare($conn, $delete_sql);

if (!$delete_stmt) {
    header("Location: product-management.php?error=delete_failed");
    exit;
}

mysqli_stmt_bind_param($delete_stmt, "i", $id);

if (mysqli_stmt_execute($delete_stmt)) {
    mysqli_stmt_close($delete_stmt);
    header("Location: product-management.php?success=deleted");
    exit;
} else {
    mysqli_stmt_close($delete_stmt);
    header("Location: product-management.php?error=delete_failed");
    exit;
}
?>