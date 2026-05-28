<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only water manager or superadmin
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] !== 'superadmin' &&
        ($_SESSION['role'] !== 'manager' || $_SESSION['subsidiary'] !== 'water'))
) {
    header("Location: ../auth/login.php");
    exit();
}

$success = '';
$error   = '';

// Confirm payment
if (isset($_POST['confirm_payment'])) {
    $oid = (int)$_POST['order_id'];
    $conn->query("UPDATE water_orders SET payment_status='confirmed', order_status='confirmed' WHERE id=$oid");
    $success = "Payment confirmed! Order is now being processed.";
}

// Mark as delivered
if (isset($_POST['mark_delivered'])) {
    $oid = (int)$_POST['order_id'];
    $conn->query("UPDATE water_orders SET order_status='delivered' WHERE id=$oid");
    $success = "Order marked as delivered!";
}

// Cancel order
if (isset($_POST['cancel_order'])) {
    $oid = (int)$_POST['order_id'];
    $conn->query("UPDATE water_orders SET order_status='cancelled' WHERE id=$oid");
    $success = "Order cancelled.";
}

// Fetch all orders with customer info
$orders = $conn->query("
    SELECT o.*, u.full_name, u.email, u.whatsapp
    FROM water_orders o
    JOIN users u ON u.id = o.customer_id
    ORDER BY o.created_at DESC
");

// Counts
$pending   = $conn->query("SELECT COUNT(*) as c FROM water_orders WHERE order_status='pending'")->fetch_assoc()['c'];
$confirmed = $conn->query("SELECT COUNT(*) as c FROM water_orders WHERE order_status='confirmed'")->fetch_assoc()['c'];
$delivered = $conn->query("SELECT COUNT(*) as c FROM water_orders WHERE order_status='delivered'")->fetch_assoc()['c'];
$cancelled = $conn->query("SELECT COUNT(*) as c FROM water_orders WHERE order_status='cancelled'")->fetch_assoc()['c'];

$page_title = 'Water Manager Dashboard';
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <div class="dashboard-header">
                    <div>
                        <h2><i class="fas fa-tint"></i> Table Water — Manager Dashboard</h2>
                        <p>Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> — Manage all water orders here.</p>
                    </div>
                    <a href="<?= SITE_URL ?>/auth/logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>

                <!-- Stats -->
                <div class="dashboard-stats">
                    <div class="dash-stat">
                        <i class="fas fa-clock" style="color:#856404;"></i>
                        <div>
                            <h3><?= $pending ?></h3>
                            <p>Pending</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-truck"></i>
                        <div>
                            <h3><?= $confirmed ?></h3>
                            <p>On The Way</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-check-circle"></i>
                        <div>
                            <h3><?= $delivered ?></h3>
                            <p>Delivered</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-times-circle" style="color:#dc3545;"></i>
                        <div>
                            <h3><?= $cancelled ?></h3>
                            <p>Cancelled</p>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
                <?php endif; ?>

                <!-- Orders Table -->
                <div class="dash-card">
                    <h3><i class="fas fa-list"></i> All Water Orders</h3>
                    <div class="table-wrap">
                        <table class="dash-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Customer</th>
                                    <th>WhatsApp</th>
                                    <th>Sachet</th>
                                    <th>Bottle</th>
                                    <th>Location</th>
                                    <th>Phone</th>
                                    <th>Amount</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($orders->num_rows > 0): ?>
                                    <?php $i = 1;
                                    while ($o = $orders->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($o['full_name']) ?></strong><br>
                                                <small><?= htmlspecialchars($o['email']) ?></small>
                                            </td>
                                            <td>
                                                <a href="https://wa.me/<?= $o['whatsapp'] ?>" target="_blank" style="color:var(--green);">
                                                    <i class="fab fa-whatsapp"></i> <?= $o['whatsapp'] ?>
                                                </a>
                                            </td>
                                            <td><?= $o['sachet_quantity'] ?> bag(s)</td>
                                            <td><?= $o['bottle_quantity'] ?> pack(s)</td>
                                            <td style="max-width:150px; font-size:12px;"><?= htmlspecialchars($o['delivery_location']) ?></td>
                                            <td><?= htmlspecialchars($o['phone']) ?></td>
                                            <td><strong>₦<?= number_format($o['total_amount'], 0) ?></strong></td>
                                            <td>
                                                <?php if ($o['payment_status'] === 'confirmed'): ?>
                                                    <span class="badge badge-green">Paid</span>
                                                <?php else: ?>
                                                    <span class="badge" style="background:#fff3cd; color:#856404;">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($o['order_status'] === 'delivered'): ?>
                                                    <span class="badge badge-green">Delivered</span>
                                                <?php elseif ($o['order_status'] === 'confirmed'): ?>
                                                    <span class="badge" style="background:#d1ecf1; color:#0c5460;">On the way</span>
                                                <?php elseif ($o['order_status'] === 'cancelled'): ?>
                                                    <span class="badge badge-red">Cancelled</span>
                                                <?php else: ?>
                                                    <span class="badge" style="background:#fff3cd; color:#856404;">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div style="display:flex; gap:5px; flex-wrap:wrap; flex-direction:column;">
                                                    <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                                        <?php if ($o['payment_status'] === 'pending'): ?>
                                                            <form method="POST" style="display:inline;">
                                                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                                <button type="submit" name="confirm_payment" class="btn-sm btn-green-sm"
                                                                    onclick="return confirm('Confirm payment for this order?')">
                                                                    <i class="fas fa-check"></i> Pay
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                        <?php if ($o['order_status'] === 'confirmed'): ?>
                                                            <form method="POST" style="display:inline;">
                                                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                                <button type="submit" name="mark_delivered" class="btn-sm btn-green-sm"
                                                                    onclick="return confirm('Mark this order as delivered?')">
                                                                    <i class="fas fa-truck"></i> Delivered
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                        <?php if ($o['order_status'] === 'pending'): ?>
                                                            <form method="POST" style="display:inline;">
                                                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                                <button type="submit" name="cancel_order" class="btn-sm btn-red"
                                                                    onclick="return confirm('Cancel this order?')">
                                                                    <i class="fas fa-times"></i> Cancel
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                    <!-- Receipt Button — Always Visible -->
                                                    <a href="<?= SITE_URL ?>/includes/receipt.php?type=water&id=<?= $o['id'] ?>"
                                                        target="_blank" class="btn-sm btn-green-sm"
                                                        style="display:inline-block; margin-top:5px;">
                                                        <i class="fas fa-print"></i> Receipt
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="11" style="text-align:center; color:var(--text-grey); padding:30px;">
                                            No orders yet.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </section>

        <?php include '../includes/footer.php'; ?>
    </div><!-- end dashboard-main -->
</div><!-- end dashboard-layout -->