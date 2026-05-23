<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

header('Content-Type: application/json');

$type = $_GET['type'] ?? 'booking';

if ($type === 'booking') {
    $result = $conn->query("
        SELECT b.id, u.full_name, b.booking_date, b.booking_status, b.payment_status
        FROM fanzone_bookings b
        JOIN users u ON u.id = b.customer_id
        ORDER BY b.created_at DESC
    ");
} else {
    $result = $conn->query("
        SELECT o.id, u.full_name, m.item_name, o.order_status, o.payment_status
        FROM fanzone_orders o
        JOIN users u ON u.id = o.customer_id
        JOIN fanzone_menu m ON m.id = o.item_id
        ORDER BY o.created_at DESC
    ");
}

$rows = [];
while ($r = $result->fetch_assoc()) {
    $rows[] = $r;
}

echo json_encode($rows);
?>