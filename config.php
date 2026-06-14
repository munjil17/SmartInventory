<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Dhaka');

$db_host = 'localhost';
$db_username = 'root';
$db_password = '';
$db_name = 'smart_inventory';

$conn = mysqli_connect($db_host, $db_username, $db_password, $db_name);

if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

if (!mysqli_set_charset($conn, 'utf8mb4')) {
    die('Database charset setup failed: ' . mysqli_error($conn));
}

define('BASE_URL', 'http://localhost/SmartInventory/');
define('REMEMBER_ME_COOKIE', 'smart_inventory_remember');

function redirect_to($path)
{
    header('Location: ' . BASE_URL . ltrim($path, '/'));
    exit();
}

function get_role_dashboard($role)
{
    $dashboards = [
        'admin' => 'pages/admin/dashboard.php',
        'manager' => 'pages/manager/dashboard.php',
        'cashier' => 'pages/cashier/dashboard.php',
    ];

    return $dashboards[$role] ?? 'index.php';
}

function remember_tokens_table_exists()
{
    global $conn;

    $sql = "SELECT TABLE_NAME
            FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'remember_tokens'
            LIMIT 1";
    $result = $conn->query($sql);

    return $result && $result->num_rows === 1;
}

function restore_remembered_user()
{
    global $conn;

    if (!empty($_SESSION['logged_in']) || empty($_COOKIE[REMEMBER_ME_COOKIE]) || !remember_tokens_table_exists()) {
        return;
    }

    $parts = explode(':', $_COOKIE[REMEMBER_ME_COOKIE], 2);

    if (count($parts) !== 2) {
        return;
    }

    [$selector, $validator] = $parts;

    if ($selector === '' || $validator === '') {
        return;
    }

    $sql = "SELECT rt.user_id, rt.hashed_validator, rt.expires_at,
                   u.full_name, u.user_email, u.user_role
            FROM remember_tokens rt
            INNER JOIN users u ON u.user_id = rt.user_id
            WHERE rt.selector = ?
            LIMIT 1";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return;
    }

    $stmt->bind_param('s', $selector);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows !== 1) {
        $stmt->close();
        return;
    }

    $token = $result->fetch_assoc();
    $stmt->close();

    if (strtotime($token['expires_at']) < time() || !hash_equals($token['hashed_validator'], hash('sha256', $validator))) {
        return;
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = $token['user_id'];
    $_SESSION['user_name'] = $token['full_name'];
    $_SESSION['user_email'] = $token['user_email'];
    $_SESSION['user_role'] = $token['user_role'];
    $_SESSION['selected_role'] = $token['user_role'];
    $_SESSION['logged_in'] = true;
}

restore_remembered_user();

?>
