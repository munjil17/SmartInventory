<?php
require_once __DIR__ . '/../../config.php';
$allowed_roles = ['cashier'];
require_once __DIR__ . '/../../auth/session_check.php';
require_once __DIR__ . '/../../includes/notification_helper.php';

$allowed_role = "cashier";

$pageTitle = 'Notifications';
$pageParent = 'Cashier';
$pageChild = 'Notifications';

$user_id = $_SESSION['user_id'];
$table = $allowed_role . "_notifications";

// Fetch types for filter
$all_types = getNotificationTypes($conn, $allowed_role, $user_id);

// Handle filter params
$filter_type = $_GET['type'] ?? 'all';
$filter_status = $_GET['status'] ?? 'all';

// Build query
$sql = "SELECT * FROM `$table` WHERE (user_id = ? OR user_id IS NULL)";
$params = [$user_id];
$types = "i";

if ($filter_type !== 'all' && in_array($filter_type, $all_types)) {
    $sql .= " AND notification_type = ?";
    $params[] = $filter_type;
    $types .= "s";
}

if ($filter_status === 'unread') {
    $sql .= " AND is_read = 0";
} elseif ($filter_status === 'read') {
    $sql .= " AND is_read = 1";
}

$sql .= " ORDER BY created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($types !== "") {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$notifications = [];
while ($row = mysqli_fetch_assoc($result)) {
    $notifications[] = $row;
}
mysqli_stmt_close($stmt);

$unread_total = getUnreadNotificationCount($conn, $allowed_role, $user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - <?php echo ucfirst($allowed_role); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/SmartInventory/css/global/variables.css">
    <link rel="stylesheet" href="/SmartInventory/css/cashier/sidebar.css">
    <link rel="stylesheet" href="/SmartInventory/css/cashier/topbar.css">
    <link rel="stylesheet" href="/SmartInventory/css/cashier/dashboard.css">
    <link rel="stylesheet" href="/SmartInventory/css/cashier/notifications.css?v=2">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../includes/cashier/sidebar.php"); ?>
    
    <div class="dashboard-main">
        <?php include("../../includes/cashier/topbar.php"); ?>
        
        <div class="dashboard-content notifications-page">
            <div class="notifications-container">
                
                <div class="notification-page-header">
                    <a href="dashboard.php" class="btn-back">
                        <i class="bi bi-arrow-left"></i> Back
                    </a>
                    <div class="notification-title-block">
                        <h1>Notifications</h1>
                        <p class="notification-breadcrumb">Cashier / Notifications</p>
                    </div>
                </div>

                <div class="unread-alert-card">
                    <h6>Unread Alerts</h6>
                    <h3 id="pageUnreadCount"><?php echo $unread_total; ?></h3>
                </div>

                <form method="GET" class="notification-filter-card" id="notiFilterForm">
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status" onchange="document.getElementById('notiFilterForm').submit();">
                            <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="unread" <?php echo $filter_status === 'unread' ? 'selected' : ''; ?>>Unread</option>
                            <option value="read" <?php echo $filter_status === 'read' ? 'selected' : ''; ?>>Read</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Type</label>
                        <select name="type" onchange="document.getElementById('notiFilterForm').submit();">
                            <option value="all" <?php echo $filter_type === 'all' ? 'selected' : ''; ?>>All Types</option>
                            <?php foreach ($all_types as $t): ?>
                                <option value="<?php echo htmlspecialchars($t); ?>" <?php echo $filter_type === $t ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($t); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-actions">
                        <a href="notifications.php" class="btn-reset">Reset</a>
                        <?php if ($unread_total > 0): ?>
                        <button type="button" class="btn-mark-all" id="btnMarkAllRead">
                            <i class="bi bi-check2-all"></i> Mark All Read
                        </button>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="notification-list-card">
                    <?php if (empty($notifications)): ?>
                        <div class="empty-notification-state">
                            <i class="bi bi-bell-slash"></i>
                            <h3>No notifications found.</h3>
                            <p>You're all caught up!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $noti): ?>
                            <a href="<?php echo $noti['redirect_url'] ? htmlspecialchars($noti['redirect_url']) : '#'; ?>" 
                               class="notification-item <?php echo $noti['is_read'] ? '' : 'unread'; ?>"
                               data-id="<?php echo $noti['notification_id']; ?>">
                                
                                <div class="noti-icon-box">
                                    <i class="bi bi-bell"></i>
                                </div>
                                
                                <div class="noti-details-block">
                                    <h4><?php echo htmlspecialchars($noti['title']); ?></h4>
                                    <p><?php echo htmlspecialchars($noti['message']); ?></p>
                                    <span class="noti-badge"><?php echo htmlspecialchars($noti['notification_type']); ?></span>
                                </div>
                                
                                <div class="noti-time-block">
                                    <i class="bi bi-clock"></i> <?php echo timeAgo($noti['created_at']); ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const markAllBtn = document.getElementById('btnMarkAllRead');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', function() {
            fetch('/SmartInventory/pages/cashier/notification-actions.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=mark_all_read'
            }).then(r => r.json()).then(res => {
                if(res.success) {
                    window.location.reload();
                }
            });
        });
    }

    const notiRows = document.querySelectorAll('.notification-item.unread');
    notiRows.forEach(row => {
        row.addEventListener('click', function(e) {
            const notiId = this.getAttribute('data-id');
            if(notiId) {
                fetch('/SmartInventory/pages/cashier/notification-actions.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'action=mark_read&id=' + notiId
                });
                // Will navigate via href immediately after triggering fetch asynchronously
            }
        });
    });
});
</script>
</body>
</html>