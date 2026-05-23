<?php
/**
 * Log manager activity
 * Usage: logActivity($conn, $manager_id, 'Confirmed payment', 'Order #5 for John Doe', 'water');
 */
function logActivity($conn, $manager_id, $action, $details = '', $subsidiary = '') {
    $manager_id = (int)$manager_id;
    $action     = $conn->real_escape_string($action);
    $details    = $conn->real_escape_string($details);
    $subsidiary = $conn->real_escape_string($subsidiary);

    $conn->query("INSERT INTO manager_activity_log 
                    (manager_id, action, details, subsidiary)
                  VALUES 
                    ($manager_id, '$action', '$details', '$subsidiary')");
}

/**
 * Update manager last seen
 */
function updateLastSeen($conn, $user_id) {
    $user_id = (int)$user_id;
    $conn->query("UPDATE users SET 
                    last_seen    = NOW(),
                    total_logins = total_logins + 1
                  WHERE id = $user_id AND role = 'manager'");
}

/**
 * Get time ago string
 */
function timeAgo($datetime) {
    $now  = new DateTime();
    $ago  = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->d > 0)  return $diff->d . ' day(s) ago';
    if ($diff->h > 0)  return $diff->h . ' hour(s) ago';
    if ($diff->i > 0)  return $diff->i . ' minute(s) ago';
    return 'Just now';
}
?>