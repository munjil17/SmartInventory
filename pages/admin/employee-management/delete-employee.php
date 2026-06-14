<?php
$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: employee-management.php");
    exit;
}

$employee_id = (int)($_POST["employee_id"] ?? 0);

if ($employee_id <= 0) {
    header("Location: employee-management.php?error=not_found");
    exit;
}

mysqli_begin_transaction($conn);

try {
    $fetch_emp_sql = "SELECT user_id FROM employees WHERE employee_id = ?";
    $fetch_emp_stmt = mysqli_prepare($conn, $fetch_emp_sql);
    mysqli_stmt_bind_param($fetch_emp_stmt, "i", $employee_id);
    mysqli_stmt_execute($fetch_emp_stmt);
    $fetch_emp_result = mysqli_stmt_get_result($fetch_emp_stmt);
    $existing_emp = mysqli_fetch_assoc($fetch_emp_result);
    mysqli_stmt_close($fetch_emp_stmt);

    if (!$existing_emp) {
        throw new Exception("Employee not found.");
    }

    $user_id = $existing_emp["user_id"];

    $delete_emp_sql = "DELETE FROM employees WHERE employee_id = ?";
    $delete_emp_stmt = mysqli_prepare($conn, $delete_emp_sql);
    mysqli_stmt_bind_param($delete_emp_stmt, "i", $employee_id);

    if (!mysqli_stmt_execute($delete_emp_stmt)) {
        throw new Exception("Failed to delete employee.");
    }
    mysqli_stmt_close($delete_emp_stmt);

    if (!empty($user_id)) {
        $delete_user_sql = "DELETE FROM users WHERE user_id = ?";
        $delete_user_stmt = mysqli_prepare($conn, $delete_user_sql);
        mysqli_stmt_bind_param($delete_user_stmt, "i", $user_id);

        if (!mysqli_stmt_execute($delete_user_stmt)) {
            throw new Exception("Failed to delete linked user.");
        }
        mysqli_stmt_close($delete_user_stmt);
    }

    mysqli_commit($conn);
    header("Location: employee-management.php?success=deleted");
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);
    header("Location: employee-management.php?error=delete_failed");
    exit;
}