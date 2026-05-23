<?php
/**
 * Log customer activity
 */
function logCustomerActivity($conn, $customer_id, $subsidiary, $action, $details = '', $amount = 0) {
    $customer_id = (int)$customer_id;
    $subsidiary  = $conn->real_escape_string($subsidiary);
    $action      = $conn->real_escape_string($action);
    $details     = $conn->real_escape_string($details);
    $amount      = (float)$amount;

    $conn->query("INSERT INTO customer_activity_log 
                    (customer_id, subsidiary, action, details, amount)
                  VALUES 
                    ($customer_id, '$subsidiary', '$action', '$details', $amount)");
}
?>