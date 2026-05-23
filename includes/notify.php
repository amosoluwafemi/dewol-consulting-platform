<?php
/**
 * Send notification to a specific manager
 */
function notifyManager($conn, $manager_id, $title, $message, $icon = 'fa-bell', $color = 'green', $link = '') {
    $manager_id = (int)$manager_id;
    $title      = $conn->real_escape_string($title);
    $message    = $conn->real_escape_string($message);
    $icon       = $conn->real_escape_string($icon);
    $color      = $conn->real_escape_string($color);
    $link       = $conn->real_escape_string($link);

    $conn->query("INSERT INTO manager_notifications 
                    (manager_id, title, message, icon, color, link)
                  VALUES 
                    ($manager_id, '$title', '$message', '$icon', '$color', '$link')");
}

/**
 * Send notification to manager of a specific subsidiary
 */
function notifySubsidiaryManager($conn, $subsidiary, $title, $message, $icon = 'fa-bell', $color = 'green', $link = '') {
    $subsidiary = $conn->real_escape_string($subsidiary);
    $managers   = $conn->query("SELECT id FROM users WHERE role='manager' AND subsidiary='$subsidiary' AND is_active=1");

    while ($m = $managers->fetch_assoc()) {
        notifyManager($conn, $m['id'], $title, $message, $icon, $color, $link);
    }
}

/**
 * Get unread notification count for a manager
 */
function getUnreadCount($conn, $manager_id) {
    $manager_id = (int)$manager_id;
    return $conn->query("SELECT COUNT(*) as c FROM manager_notifications WHERE manager_id=$manager_id AND is_read=0")->fetch_assoc()['c'];
}
?>