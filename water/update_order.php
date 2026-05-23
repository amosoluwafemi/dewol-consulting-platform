<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only water manager or superadmin
if (!isset($_SESSION['user_id']) ||
    ($_SESSION['role'] !== 'superadmin' &&
    ($_SESSION['role'] !== 'manager' || $_SESSION['subsidiary'] !== 'water'))) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

$order_id      = (int)$_POST['order_id'];
$field         = $_POST['field']; // 'order_status' or 'payment_status'
$value         = $conn->real_escape_string($_POST['value']);

// Whitelist allowed fields and values
$allowed_fields = ['order_status', 'payment_status'];
$allowed_order_status   = ['pending', 'confirmed', 'delivered', 'cancelled'];
$allowed_payment_status = ['pending', 'confirmed'];

if (!in_array($field, $allowed_fields)) {
    echo json_encode(['success' => false, 'message' => 'Invalid field']);
    exit();
}

if ($field === 'order_status' && !in_array($value, $allowed_order_status)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status value']);
    exit();
}

if ($field === 'payment_status' && !in_array($value, $allowed_payment_status)) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment value']);
    exit();
}

// Update the order
$sql = "UPDATE water_orders SET $field = '$value' WHERE id = $order_id";

require_once '../includes/log_activity.php';
logActivity(
    $conn,
    $_SESSION['user_id'],
    'Updated ' . $field . ' to ' . $value,
    'Order #' . $order_id,
    'water'
);

// Send email notification
require_once '../includes/mailer.php';
if ($field === 'order_status') {
    if ($value === 'confirmed')  sendOrderConfirmation($conn, $order_id, 'water');
    if ($value === 'cancelled')  sendRejectionEmail($conn, $order_id, 'water');
    if ($value === 'delivered')  sendDeliveryEmail($conn, $order_id);
}

if ($conn->query($sql)) {
    echo json_encode([
        'success' => true,
        'message' => 'Updated successfully',
        'field'   => $field,
        'value'   => $value,
        'order_id'=> $order_id
    ]);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}
?>