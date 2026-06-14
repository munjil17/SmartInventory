<?php
require_once(__DIR__ . "/../config.php");

header('Content-Type: application/json');

$email = trim($_POST['email'] ?? ($_POST['email_or_phone'] ?? ''));
$selected_role = trim($_POST['selected_role'] ?? ($_POST['role'] ?? ''));
$allowed_roles = ['admin', 'manager', 'cashier'];

if ($email === '' || $selected_role === '') {
    echo json_encode(['status' => 'error', 'message' => 'Email and role are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'invalid_email', 'message' => 'Please enter a valid email address.']);
    exit;
}

if (!in_array($selected_role, $allowed_roles, true)) {
    echo json_encode(['status' => 'invalid_role', 'message' => 'Invalid role selected.']);
    exit;
}

$sql = "SELECT user_id, full_name, user_email, user_role
        FROM users
        WHERE user_email = ? AND user_role = ?
        LIMIT 1";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(['status' => 'error', 'message' => 'Unable to check email right now.']);
    exit;
}

$stmt->bind_param("ss", $email, $selected_role);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    echo json_encode([
        'status' => 'exists',
        'user' => [
            'full_name' => $user['full_name'],
            'user_email' => $user['user_email'],
            'user_role' => $user['user_role'],
        ],
    ]);
} else {
    echo json_encode(['status' => 'not_found', 'message' => 'No user found for this email and role.']);
}

$stmt->close();
exit;
?>
