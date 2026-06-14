<?php
require_once __DIR__ . '/../../config.php';
$allowed_roles = ['cashier'];
require_once __DIR__ . '/../../auth/session_check.php';
require_once __DIR__ . '/../../includes/notification_helper.php';

if ($_SESSION['user_role'] !== 'cashier') {
    http_response_code(403);
    exit('Unauthorized');
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'mark_read') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id > 0) {
        if (markNotificationRead($conn, 'cashier', $id, $user_id)) {
            echo json_encode(['success' => true]);
            exit;
        }
    }
} elseif ($action === 'mark_all_read') {
    if (markAllNotificationsRead($conn, 'cashier', $user_id)) {
        echo json_encode(['success' => true]);
        exit;
    }
}

echo json_encode(['success' => false]);