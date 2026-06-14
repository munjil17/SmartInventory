<?php
/**
 * Notification System Helper
 *
 * All DB queries use prepared statements.
 * Implements "latest notification only" for transfers:
 *   same user + reference_type = 'branch_transfer' + reference_id = transfer_id
 *   Old notification is deleted before inserting the new one.
 */

/* -------------------------------------------------------------------
 * Internal: raw INSERT into any notification table
 * $userId can be NULL for admin broadcast rows
 * ------------------------------------------------------------------- */
function _createNotification($conn, $table, $userId, $type, $title, $message,
                              $referenceType = null, $referenceId = null, $redirectUrl = null)
{
    $allowed = ['admin_notifications', 'manager_notifications', 'cashier_notifications'];
    if (!in_array($table, $allowed)) return false;

    // 7 placeholders, 7 values
    $sql = "INSERT INTO `$table`
                (user_id, notification_type, title, message, reference_type, reference_id, redirect_url,
                 is_read, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return false;

    $uid    = ($userId !== null)      ? (int)$userId      : null;
    $rid    = ($referenceId !== null) ? (int)$referenceId : null;
    $rtype  = $referenceType ?? null;
    $redir  = $redirectUrl   ?? '';

    // Types: user_id=i, type=s, title=s, message=s, ref_type=s, ref_id=i, redirect=s  => "issssis"
    mysqli_stmt_bind_param($stmt, "issssis", $uid, $type, $title, $message, $rtype, $rid, $redir);
    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $result;
}

function createAdminNotification($conn, $userId, $type, $title, $message,
                                  $referenceType = null, $referenceId = null, $redirectUrl = null)
{
    return _createNotification($conn, 'admin_notifications', $userId, $type, $title, $message,
                               $referenceType, $referenceId, $redirectUrl);
}

function createManagerNotification($conn, $userId, $type, $title, $message,
                                    $referenceType = null, $referenceId = null, $redirectUrl = null)
{
    return _createNotification($conn, 'manager_notifications', $userId, $type, $title, $message,
                               $referenceType, $referenceId, $redirectUrl);
}

function createCashierNotification($conn, $userId, $type, $title, $message,
                                    $referenceType = null, $referenceId = null, $redirectUrl = null)
{
    return _createNotification($conn, 'cashier_notifications', $userId, $type, $title, $message,
                               $referenceType, $referenceId, $redirectUrl);
}

/* -------------------------------------------------------------------
 * Mark a single notification read
 * ------------------------------------------------------------------- */
function markNotificationRead($conn, $panel, $notificationId, $userId)
{
    $table = $panel . "_notifications";
    if ($userId) {
        $sql  = "UPDATE `$table` SET is_read = 1 WHERE notification_id = ? AND (user_id = ? OR user_id IS NULL)";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, "ii", $notificationId, $userId);
    } else {
        $sql  = "UPDATE `$table` SET is_read = 1 WHERE notification_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, "i", $notificationId);
    }
    $r = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $r;
}

/* -------------------------------------------------------------------
 * Mark all notifications read for a user
 * ------------------------------------------------------------------- */
function markAllNotificationsRead($conn, $panel, $userId)
{
    $table = $panel . "_notifications";
    if ($userId) {
        $sql  = "UPDATE `$table` SET is_read = 1 WHERE is_read = 0 AND (user_id = ? OR user_id IS NULL)";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, "i", $userId);
    } else {
        $sql  = "UPDATE `$table` SET is_read = 1 WHERE is_read = 0";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return false;
    }
    $r = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $r;
}

/* -------------------------------------------------------------------
 * Count unread notifications
 * ------------------------------------------------------------------- */
function getUnreadNotificationCount($conn, $panel, $userId)
{
    $table = $panel . "_notifications";
    if ($userId) {
        $sql  = "SELECT COUNT(*) AS cnt FROM `$table` WHERE is_read = 0 AND (user_id = ? OR user_id IS NULL)";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return 0;
        mysqli_stmt_bind_param($stmt, "i", $userId);
    } else {
        $sql  = "SELECT COUNT(*) AS cnt FROM `$table` WHERE is_read = 0";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return 0;
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    return $row ? (int)$row['cnt'] : 0;
}

/* -------------------------------------------------------------------
 * Get latest N notifications
 * ------------------------------------------------------------------- */
function getLatestNotifications($conn, $panel, $userId, $limit = 10)
{
    $table = $panel . "_notifications";
    if ($userId) {
        $sql  = "SELECT * FROM `$table` WHERE (user_id = ? OR user_id IS NULL) ORDER BY created_at DESC LIMIT ?";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return [];
        mysqli_stmt_bind_param($stmt, "ii", $userId, $limit);
    } else {
        $sql  = "SELECT * FROM `$table` ORDER BY created_at DESC LIMIT ?";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return [];
        mysqli_stmt_bind_param($stmt, "i", $limit);
    }
    mysqli_stmt_execute($stmt);
    $res   = mysqli_stmt_get_result($stmt);
    $notis = [];
    while ($row = mysqli_fetch_assoc($res)) $notis[] = $row;
    mysqli_stmt_close($stmt);
    return $notis;
}

/* -------------------------------------------------------------------
 * Get distinct notification types
 * ------------------------------------------------------------------- */
function getNotificationTypes($conn, $panel, $userId)
{
    $table = $panel . "_notifications";
    if ($userId) {
        $sql  = "SELECT DISTINCT notification_type FROM `$table` WHERE (user_id = ? OR user_id IS NULL) ORDER BY notification_type ASC";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return [];
        mysqli_stmt_bind_param($stmt, "i", $userId);
    } else {
        $sql  = "SELECT DISTINCT notification_type FROM `$table` ORDER BY notification_type ASC";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return [];
    }
    mysqli_stmt_execute($stmt);
    $res   = mysqli_stmt_get_result($stmt);
    $types = [];
    while ($row = mysqli_fetch_assoc($res)) $types[] = $row['notification_type'];
    mysqli_stmt_close($stmt);
    return $types;
}

/* -------------------------------------------------------------------
 * Human-readable time-ago string
 * ------------------------------------------------------------------- */
function timeAgo($datetime, $full = false)
{
    $now  = new DateTime();
    $ago  = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w  = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $map = ['y' => 'year', 'm' => 'month', 'w' => 'week',
            'd' => 'day', 'h' => 'hour', 'i' => 'minute', 's' => 'second'];
    $parts = [];
    foreach ($map as $k => $label) {
        if ($diff->$k) {
            $parts[$k] = $diff->$k . ' ' . $label . ($diff->$k > 1 ? 's' : '');
        }
    }
    if (!$full) $parts = array_slice($parts, 0, 1);
    return $parts ? implode(', ', $parts) . ' ago' : 'Just now';
}

/* -------------------------------------------------------------------
 * "Latest notification only" rule for stock transfers.
 *
 * Deletes the old notification for the same (user, transfer),
 * then inserts a fresh one with the latest status/message/redirect.
 *
 * @param string   $panel       'admin' | 'manager'
 * @param int|null $userId      Specific user_id, or NULL for admin broadcast
 * @param int      $transferId  stock_transfers.transfer_id
 * ------------------------------------------------------------------- */
function createOrReplaceTransferNotification(
    $conn, $panel, $userId, $type, $title, $message, $transferId, $redirectUrl
) {
    $table   = $panel . "_notifications";
    $allowed = ['admin_notifications', 'manager_notifications', 'cashier_notifications'];
    if (!in_array($table, $allowed)) return false;

    $tid = (int)$transferId;

    /* Delete old notification for this transfer */
    if ($userId === null) {
        // Admin broadcast rows have user_id IS NULL
        $del = "DELETE FROM `$table` WHERE reference_type = 'branch_transfer' AND reference_id = ? AND user_id IS NULL";
        $ds  = mysqli_prepare($conn, $del);
        if ($ds) {
            mysqli_stmt_bind_param($ds, "i", $tid);
            mysqli_stmt_execute($ds);
            mysqli_stmt_close($ds);
        }
    } else {
        $uid = (int)$userId;
        $del = "DELETE FROM `$table` WHERE reference_type = 'branch_transfer' AND reference_id = ? AND user_id = ?";
        $ds  = mysqli_prepare($conn, $del);
        if ($ds) {
            mysqli_stmt_bind_param($ds, "ii", $tid, $uid);
            mysqli_stmt_execute($ds);
            mysqli_stmt_close($ds);
        }
    }

    /* Insert fresh notification
       Columns: user_id(i/null), type(s), title(s), message(s), ref_id(i), redirect(s)
       Format string: "issssis" for 7 placeholders in the INSERT
       But we only have 6 dynamic values + ref_type is hard-coded 'branch_transfer'
       So placeholders: user_id, type, title, message, reference_id, redirect_url = 6 values
       Types: i s s s i s  => "isssis"
    */
    $ins = "INSERT INTO `$table`
                (user_id, notification_type, title, message, reference_type, reference_id, redirect_url,
                 is_read, created_at, updated_at)
            VALUES (?, ?, ?, ?, 'branch_transfer', ?, ?, 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";

    $is = mysqli_prepare($conn, $ins);
    if (!$is) return false;

    $uid_val   = ($userId !== null) ? (int)$userId : null;
    $redir_val = (string)($redirectUrl ?? '');

    // 6 params: user_id(i), type(s), title(s), message(s), ref_id(i), redirect(s) => "isssis"
    mysqli_stmt_bind_param($is, "isssis", $uid_val, $type, $title, $message, $tid, $redir_val);
    $result = mysqli_stmt_execute($is);
    mysqli_stmt_close($is);
    return $result;
}
?>
