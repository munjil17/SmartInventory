<?php
if (!function_exists('resolve_manager_outlet')) {
    /**
     * Resolves the manager's assigned outlet securely based on their user_id.
     * Uses correct schema columns:
     * - employees: user_id, full_name, email, designation, emp_code, assigned_branch, status
     * - outlets: id, outlet_name, outlet_code, emp_code, manager_name, status
     * 
     * @param mysqli $conn
     * @param int $userId
     * @return array|null Returns associative array of outlet details or null if none found.
     */
    function resolve_manager_outlet(mysqli $conn, int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $sql = "
            SELECT 
                o.id AS outlet_id, 
                o.id,
                o.outlet_name, 
                o.outlet_code, 
                o.city, 
                o.location_address
            FROM employees e
            INNER JOIN outlets o 
                ON o.emp_code = e.emp_code 
                OR o.outlet_code = e.assigned_branch 
                OR o.manager_name = e.full_name
            WHERE e.user_id = ? 
              AND o.status = 'Active' 
            LIMIT 1
        ";

        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            return null;
        }

        mysqli_stmt_bind_param($stmt, "i", $userId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        return $row ? $row : null;
    }
}
