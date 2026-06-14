<?php
$pageTitle = $pageTitle ?? 'Admin Dashboard';
$pageParent = $pageParent ?? 'Dashboard';
$pageChild = $pageChild ?? 'Overview';
?>

<div class="topbar">

    <div class="topbar-left">

        <button class="mobile-toggle" id="mobileToggle" type="button">
            <i class="bi bi-list"></i>
        </button>

        <div class="page-heading">
            <h1><?php echo htmlspecialchars($pageTitle); ?></h1>
            <p>
                <?php echo htmlspecialchars($pageParent); ?>
                <span>&gt;</span>
                <?php echo htmlspecialchars($pageChild); ?>
            </p>
        </div>

    </div>

    <div class="topbar-right">

        <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="text" placeholder="Search...">
        </div>

                <?php
        require_once __DIR__ . '/../notification_helper.php';
        $noti_user_id = $_SESSION['user_id'] ?? null;
        $unread_count = getUnreadNotificationCount($conn, 'admin', $noti_user_id);
        $latest_notifications = getLatestNotifications($conn, 'admin', $noti_user_id, 10);
        ?>
        <div class="notification-btn-wrapper" style="position: relative;">
            <button class="notification-btn" type="button" id="topbarNotificationBtn">
                <i class="bi bi-bell"></i>
                <?php if ($unread_count > 0): ?>
                    <span class="badge-dot"></span>
                <?php endif; ?>
            </button>
            
            <div class="notification-dropdown" id="topbarNotificationDropdown">
                <div class="noti-header">
                    <h4>Notifications</h4>
                    <?php if ($unread_count > 0): ?>
                        <span class="unread-count"><?php echo $unread_count; ?> New</span>
                    <?php endif; ?>
                </div>
                <div class="noti-body">
                    <?php if (empty($latest_notifications)): ?>
                        <div class="noti-empty">No notifications found.</div>
                    <?php else: ?>
                        <?php foreach ($latest_notifications as $noti): ?>
                            <a href="<?php echo $noti['redirect_url'] ? htmlspecialchars($noti['redirect_url']) : '#'; ?>" 
                               class="noti-item <?php echo $noti['is_read'] ? '' : 'unread'; ?>"
                               data-id="<?php echo $noti['notification_id']; ?>">
                                <div class="noti-icon">
                                    <i class="bi bi-bell"></i>
                                </div>
                                <div class="noti-content">
                                    <h5><?php echo htmlspecialchars($noti['title']); ?></h5>
                                    <p><?php echo htmlspecialchars($noti['message']); ?></p>
                                    <span class="noti-time"><?php echo timeAgo($noti['created_at']); ?></span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="noti-footer">
                    <a href="/SmartInventory/pages/admin/notifications.php">View All Notifications &rarr;</a>
                </div>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const notiBtn = document.getElementById('topbarNotificationBtn');
            const notiDropdown = document.getElementById('topbarNotificationDropdown');
            
            if(notiBtn && notiDropdown) {
                // Single click toggle
                notiBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    notiDropdown.classList.toggle('show');
                });
                
                // Double click close
                notiBtn.addEventListener('dblclick', function(e) {
                    e.stopPropagation();
                    notiDropdown.classList.remove('show');
                });
                
                // Click outside close
                document.addEventListener('click', function(e) {
                    if (!notiBtn.contains(e.target) && !notiDropdown.contains(e.target)) {
                        notiDropdown.classList.remove('show');
                    }
                });
                
                // Inside click shouldn't close (handled by not bubbling to document)
                notiDropdown.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
                
                // Mark single notification read on click
                const notiItems = notiDropdown.querySelectorAll('.noti-item.unread');
                notiItems.forEach(item => {
                    item.addEventListener('click', function(e) {
                        const notiId = this.getAttribute('data-id');
                        if(notiId) {
                            fetch('/SmartInventory/pages/admin/notification-actions.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: 'action=mark_read&id=' + notiId
                            }).then(() => {
                                // Background update
                            });
                        }
                    });
                });
            }
        });
        </script>

    </div>

</div>