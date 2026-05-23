<?php
// Fetch stock status — included in customer.php
$sachet_stock = $conn->query("SELECT * FROM water_stock WHERE product_type='sachet'")->fetch_assoc();
$bottle_stock = $conn->query("SELECT * FROM water_stock WHERE product_type='bottle'")->fetch_assoc();
?>