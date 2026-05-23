<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../includes/db.php';

// Auth check
if (!isset($_SESSION['user_id']) ||
    ($_SESSION['role'] !== 'superadmin' &&
    ($_SESSION['role'] !== 'manager' || $_SESSION['subsidiary'] !== 'fanzone'))) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$id    = (int)($_POST['id']    ?? 0);
$type  = $_POST['type']  ?? '';
$field = $_POST['field'] ?? '';
$value = $_POST['value'] ?? '';

// Whitelist
$allowed_types  = ['booking', 'order'];
$allowed_fields = ['booking_status', 'payment_status', 'order_status'];
$allowed_booking_status = ['pending', 'approved', 'rejected'];
$allowed_payment_status = ['pending', 'confirmed'];
$allowed_order_status   = ['pending', 'confirmed', 'unavailable'];

if (!in_array($type,  $allowed_types))  { echo json_encode(['success' => false, 'message' => 'Invalid type']);  exit(); }
if (!in_array($field, $allowed_fields)) { echo json_encode(['success' => false, 'message' => 'Invalid field']); exit(); }

if ($field === 'booking_status' && !in_array($value, $allowed_booking_status)) { echo json_encode(['success' => false, 'message' => 'Invalid value']); exit(); }
if ($field === 'payment_status' && !in_array($value, $allowed_payment_status)) { echo json_encode(['success' => false, 'message' => 'Invalid value']); exit(); }
if ($field === 'order_status'   && !in_array($value, $allowed_order_status))   { echo json_encode(['success' => false, 'message' => 'Invalid value']); exit(); }

if ($id < 1) { echo json_encode(['success' => false, 'message' => 'Invalid ID']); exit(); }

$value = $conn->real_escape_string($value);
$table = $type === 'booking' ? 'fanzone_bookings' : 'fanzone_orders';
$sql   = "UPDATE $table SET `$field` = '$value' WHERE id = $id";

require_once '../includes/log_activity.php';
logActivity(
    $conn,
    $_SESSION['user_id'],
    'Updated ' . $field . ' to ' . $value . ' for ' . $type . ' #' . $id,
    ucfirst($type) . ' #' . $id,
    'fanzone'
);

// Send email notification
require_once '../includes/mailer.php';
if ($field === 'booking_status') {
    if ($value === 'approved') sendOrderConfirmation($conn, $id, 'fanzone');
    if ($value === 'rejected') sendRejectionEmail($conn, $id, 'fanzone');
}

if ($conn->query($sql)) {
    echo json_encode([
        'success' => true,
        'message' => 'Updated successfully',
        'field'   => $field,
        'value'   => $value,
        'id'      => $id,
        'rows'    => $conn->affected_rows
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'DB Error: ' . $conn->error]);
}
?>