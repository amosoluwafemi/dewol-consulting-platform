<?php
require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['count' => 0, 'notifications' => []]);
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$role    = $_SESSION['role'];

// Only for managers and superadmin
if ($role !== 'manager' && $role !== 'superadmin') {
    echo json_encode(['count' => 0, 'notifications' => [], 'role' => 'customer']);
    exit();
}

// Add role to response

// Mark as read if requested
if (isset($_GET['mark_read'])) {
    $nid = (int)$_GET['mark_read'];
    $conn->query("UPDATE manager_notifications SET is_read=1 WHERE id=$nid AND manager_id=$user_id");
    echo json_encode(['success' => true]);
    exit();
}

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    $conn->query("UPDATE manager_notifications SET is_read=1 WHERE manager_id=$user_id");
    echo json_encode(['success' => true]);
    exit();
}

// Fetch notifications
$notifications = $conn->query("
    SELECT * FROM manager_notifications
    WHERE manager_id = $user_id
    ORDER BY created_at DESC
    LIMIT 20
");

$unread = $conn->query("
    SELECT COUNT(*) as c FROM manager_notifications
    WHERE manager_id = $user_id AND is_read = 0
")->fetch_assoc()['c'];

$items = [];
while ($n = $notifications->fetch_assoc()) {
    // Time ago
    $now  = new DateTime();
    $ago  = new DateTime($n['created_at']);
    $diff = $now->diff($ago);

    if ($diff->d > 0)      $time_ago = $diff->d . 'd ago';
    elseif ($diff->h > 0)  $time_ago = $diff->h . 'h ago';
    elseif ($diff->i > 0)  $time_ago = $diff->i . 'm ago';
    else                   $time_ago = 'Just now';

    $items[] = [
        'id'       => $n['id'],
        'title'    => $n['title'],
        'message'  => $n['message'],
        'icon'     => $n['icon'],
        'color'    => $n['color'],
        'is_read'  => $n['is_read'],
        'link'     => $n['link'],
        'time_ago' => $time_ago
    ];
}

echo json_encode([
    'count'         => (int)$unread,
    'notifications' => $items,
    'role'          => $role
]);
?>