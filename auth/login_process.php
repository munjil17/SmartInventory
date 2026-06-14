<?php

require_once "../config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect_to("index.php");
}

$selected_role = trim($_POST['selected_role'] ?? ($_POST['role'] ?? ''));
$email = trim($_POST['email'] ?? ($_POST['email_or_phone'] ?? ''));
$password = $_POST['password'] ?? '';
$remember_me = isset($_POST['remember_me']);
$allowed_roles = ['admin', 'manager', 'cashier'];

$_SESSION['selected_role'] = $selected_role;

unset($_SESSION['email_error'], $_SESSION['password_error']);

if ($selected_role === '' || $email === '' || $password === '') {
    $_SESSION['email_error'] = "Please fill in all fields.";
    redirect_to("index.php");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['email_error'] = "Please enter a valid email address.";
    redirect_to("index.php");
}

if (!in_array($selected_role, $allowed_roles, true)) {
    $_SESSION['email_error'] = "Invalid role selected.";
    redirect_to("index.php");
}

$sql = "SELECT user_id, full_name, user_email, user_password, user_role
        FROM users
        WHERE user_email = ? AND user_role = ?
        LIMIT 1";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    $_SESSION['email_error'] = "Invalid email or role.";
    redirect_to("index.php");
}

$stmt->bind_param("ss", $email, $selected_role);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $_SESSION['email_error'] = "Invalid email or role.";
    redirect_to("index.php");
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['user_password'])) {
    $_SESSION['password_error'] = "Invalid password.";
    redirect_to("index.php");
}

unset($_SESSION['email_error'], $_SESSION['password_error']);

session_regenerate_id(true);

$_SESSION['user_id'] = $user['user_id'];
$_SESSION['user_name'] = $user['full_name'];
$_SESSION['user_email'] = $user['user_email'];
$_SESSION['user_role'] = $user['user_role'];
$_SESSION['selected_role'] = $user['user_role'];
$_SESSION['logged_in'] = true;

if ($remember_me && remember_tokens_table_exists()) {
    $selector = bin2hex(random_bytes(9));
    $validator = bin2hex(random_bytes(32));
    $hashed_validator = hash('sha256', $validator);
    $expires_at = date('Y-m-d H:i:s', time() + (86400 * 30));

    $delete_stmt = $conn->prepare("DELETE FROM remember_tokens WHERE user_id = ?");
    if ($delete_stmt) {
        $delete_stmt->bind_param("i", $user['user_id']);
        $delete_stmt->execute();
        $delete_stmt->close();
    }

    $insert_stmt = $conn->prepare("INSERT INTO remember_tokens (selector, hashed_validator, user_id, expires_at) VALUES (?, ?, ?, ?)");
    if ($insert_stmt) {
        $insert_stmt->bind_param("ssis", $selector, $hashed_validator, $user['user_id'], $expires_at);
        $insert_stmt->execute();
        $insert_stmt->close();

        setcookie(REMEMBER_ME_COOKIE, $selector . ':' . $validator, [
            'expires' => time() + (86400 * 30),
            'path' => '/SmartInventory/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

redirect_to(get_role_dashboard($user['user_role']));

?>
