<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../includes/db.php';

// Auth check
if (!isset($_SESSION['user_id']) ||
    ($_SESSION['role'] !== 'superadmin' &&
    ($_SESSION['role'] !== 'manager' || $_SESSION['subsidiary'] !== 'homes'))) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$reservation_id = (int)($_POST['reservation_id'] ?? 0);
$value          = $_POST['value'] ?? '';

$allowed = ['pending', 'confirmed', 'rejected'];

if (!in_array($value, $allowed)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status: ' . $value]);
    exit();
}

if ($reservation_id < 1) {
    echo json_encode(['success' => false, 'message' => 'Invalid reservation ID']);
    exit();
}

$value = $conn->real_escape_string($value);
$sql   = "UPDATE homes_reservations SET payment_status = '$value' WHERE id = $reservation_id";

require_once '../includes/log_activity.php';
logActivity(
    $conn,
    $_SESSION['user_id'],
    'Updated reservation status to ' . $value,
    'Reservation #' . $reservation_id,
    'homes'
);

// Send email notification
require_once '../includes/mailer.php';
if ($value === 'confirmed') sendOrderConfirmation($conn, $reservation_id, 'homes');
if ($value === 'rejected')  sendRejectionEmail($conn, $reservation_id, 'homes');

if ($conn->query($sql)) {
    echo json_encode([
        'success'        => true,
        'message'        => 'Updated successfully',
        'value'          => $value,
        'reservation_id' => $reservation_id,
        'rows'           => $conn->affected_rows
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'DB Error: ' . $conn->error
    ]);
}
?>