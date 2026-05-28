<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only fanzone manager or superadmin
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] !== 'superadmin' &&
        ($_SESSION['role'] !== 'manager' || $_SESSION['subsidiary'] !== 'fanzone'))
) {
    header("Location: ../auth/login.php");
    exit();
}

$success = '';
$error   = '';

// Approve booking
if (isset($_POST['approve_booking'])) {
    $bid = (int)$_POST['booking_id'];
    $conn->query("UPDATE fanzone_bookings SET booking_status='approved' WHERE id=$bid");
    $success = "Booking approved!";
}

// Reject booking
if (isset($_POST['reject_booking'])) {
    $bid = (int)$_POST['booking_id'];
    $conn->query("UPDATE fanzone_bookings SET booking_status='rejected' WHERE id=$bid");
    $success = "Booking rejected.";
}

// Confirm order payment
if (isset($_POST['confirm_order'])) {
    $oid = (int)$_POST['order_id'];
    $conn->query("UPDATE fanzone_orders SET order_status='confirmed', payment_status='confirmed' WHERE id=$oid");
    $success = "Order confirmed!";
}

// Mark order unavailable
if (isset($_POST['unavailable_order'])) {
    $oid = (int)$_POST['order_id'];
    $conn->query("UPDATE fanzone_orders SET order_status='unavailable' WHERE id=$oid");
    $success = "Item marked as unavailable. Customer will be notified via WhatsApp.";
}

// Add menu item
if (isset($_POST['add_menu'])) {
    $name     = $conn->real_escape_string(trim($_POST['item_name']));
    $category = $conn->real_escape_string($_POST['category']);
    $price    = (float)$_POST['price'];
    $desc     = $conn->real_escape_string(trim($_POST['description']));

    if (empty($name) || $price < 1) {
        $error = "Please fill in item name and price.";
    } else {
        $conn->query("INSERT INTO fanzone_menu (item_name, category, price, description, is_available) VALUES ('$name', '$category', $price, '$desc', 1)");
        $success = "Menu item added!";
    }
}

// Toggle menu item availability
if (isset($_GET['toggle_menu'])) {
    $mid    = (int)$_GET['toggle_menu'];
    $status = (int)$_GET['status'];
    $conn->query("UPDATE fanzone_menu SET is_available=$status WHERE id=$mid");
    header("Location: manager.php");
    exit();
}

// Delete menu item
if (isset($_GET['delete_menu'])) {
    $mid = (int)$_GET['delete_menu'];
    $conn->query("DELETE FROM fanzone_menu WHERE id=$mid");
    header("Location: manager.php");
    exit();
}

// Fetch data
$bookings = $conn->query("
    SELECT b.*, u.full_name, u.email, u.whatsapp
    FROM fanzone_bookings b
    JOIN users u ON u.id = b.customer_id
    ORDER BY b.created_at DESC
");

$orders = $conn->query("
    SELECT o.*, u.full_name, u.whatsapp, m.item_name, m.category
    FROM fanzone_orders o
    JOIN users u ON u.id = o.customer_id
    JOIN fanzone_menu m ON m.id = o.item_id
    ORDER BY o.created_at DESC
");

$menu_items = $conn->query("SELECT * FROM fanzone_menu ORDER BY category, item_name ASC");

// Counts
$pending_bookings = $conn->query("SELECT COUNT(*) as c FROM fanzone_bookings WHERE booking_status='pending'")->fetch_assoc()['c'];
$pending_orders   = $conn->query("SELECT COUNT(*) as c FROM fanzone_orders WHERE order_status='pending'")->fetch_assoc()['c'];
$total_menu       = $conn->query("SELECT COUNT(*) as c FROM fanzone_menu")->fetch_assoc()['c'];

$page_title = 'Fanzone Manager Dashboard';
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <div class="dashboard-header">
                    <div>
                        <h2><i class="fas fa-utensils"></i> Fanzone — Manager Dashboard</h2>
                        <p>Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> — Manage bookings, orders and menu.</p>
                    </div>
                    <a href="<?= SITE_URL ?>/auth/logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>

                <!-- Stats -->
                <div class="dashboard-stats">
                    <div class="dash-stat">
                        <i class="fas fa-calendar-check"></i>
                        <div>
                            <h3><?= $pending_bookings ?></h3>
                            <p>Pending Bookings</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-clock" style="color:#856404;"></i>
                        <div>
                            <h3><?= $pending_orders ?></h3>
                            <p>Pending Orders</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-book-open"></i>
                        <div>
                            <h3><?= $total_menu ?></h3>
                            <p>Menu Items</p>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="dash-tabs">
                    <button class="tab-btn active" onclick="showTab('bookings')">
                        <i class="fas fa-calendar-alt"></i> Bookings
                    </button>
                    <button class="tab-btn" onclick="showTab('orders')">
                        <i class="fas fa-receipt"></i> Kitchen Orders
                    </button>
                    <button class="tab-btn" onclick="showTab('menu')">
                        <i class="fas fa-book-open"></i> Manage Menu
                    </button>
                    <button class="tab-btn" onclick="showTab('add-menu')">
                        <i class="fas fa-plus"></i> Add Menu Item
                    </button>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
                <?php endif; ?>

                <!-- TAB: Bookings -->
                <div class="tab-content active" id="tab-bookings">
                    <div class="dash-card">
                        <h3><i class="fas fa-calendar-alt"></i> All Lounge Bookings</h3>
                        <div class="table-wrap">
                            <table class="dash-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Customer</th>
                                        <th>WhatsApp</th>
                                        <th>Date</th>
                                        <th>Start</th>
                                        <th>End</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($bookings->num_rows > 0): ?>
                                        <?php $i = 1;
                                        while ($b = $bookings->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $i++ ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($b['full_name']) ?></strong><br>
                                                    <small><?= htmlspecialchars($b['email']) ?></small>
                                                </td>
                                                <td>
                                                    <a href="https://wa.me/<?= $b['whatsapp'] ?>" target="_blank" style="color:var(--green);">
                                                        <i class="fab fa-whatsapp"></i> <?= $b['whatsapp'] ?>
                                                    </a>
                                                </td>
                                                <td><?= date('d M Y', strtotime($b['booking_date'])) ?></td>
                                                <td><?= date('h:i A', strtotime($b['start_time'])) ?></td>
                                                <td><?= date('h:i A', strtotime($b['end_time'])) ?></td>
                                                <td>
                                                    <?php if ($b['booking_status'] === 'approved'): ?>
                                                        <span class="badge badge-green">Approved</span>
                                                    <?php elseif ($b['booking_status'] === 'rejected'): ?>
                                                        <span class="badge badge-red">Rejected</span>
                                                    <?php else: ?>
                                                        <span class="badge" style="background:#fff3cd; color:#856404;">Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($b['payment_status'] === 'confirmed'): ?>
                                                        <span class="badge badge-green">Paid</span>
                                                    <?php else: ?>
                                                        <span class="badge" style="background:#fff3cd; color:#856404;">Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($b['booking_status'] === 'pending'): ?>
                                                        <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                                            <form method="POST" style="display:inline;">
                                                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                                                <button type="submit" name="approve_booking" class="btn-sm btn-green-sm">
                                                                    <i class="fas fa-check"></i> Approve
                                                                </button>
                                                            </form>
                                                            <form method="POST" style="display:inline;">
                                                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                                                <button type="submit" name="reject_booking" class="btn-sm btn-red"
                                                                    onclick="return confirm('Reject this booking?')">
                                                                    <i class="fas fa-times"></i> Reject
                                                                </button>
                                                            </form>
                                                        </div>
                                                    <?php else: ?>
                                                        <span style="color:var(--text-grey); font-size:12px;">Done</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" style="text-align:center; color:var(--text-grey); padding:30px;">No bookings yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB: Kitchen Orders -->
                <div class="tab-content" id="tab-orders">
                    <div class="dash-card">
                        <h3><i class="fas fa-receipt"></i> Kitchen Orders</h3>
                        <div class="table-wrap">
                            <table class="dash-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Customer</th>
                                        <th>WhatsApp</th>
                                        <th>Item</th>
                                        <th>Category</th>
                                        <th>Qty</th>
                                        <th>Amount</th>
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
                                                    <strong><?= htmlspecialchars($o['full_name']) ?></strong>
                                                </td>
                                                <td>
                                                    <a href="https://wa.me/<?= $o['whatsapp'] ?>" target="_blank" style="color:var(--green);">
                                                        <i class="fab fa-whatsapp"></i> <?= $o['whatsapp'] ?>
                                                    </a>
                                                </td>
                                                <td><?= htmlspecialchars($o['item_name']) ?></td>
                                                <td><span class="badge badge-blue"><?= ucfirst($o['category']) ?></span></td>
                                                <td><?= $o['quantity'] ?></td>
                                                <td><strong>₦<?= number_format($o['total_amount'], 0) ?></strong></td>
                                                <td>
                                                    <?php if ($o['order_status'] === 'confirmed'): ?>
                                                        <span class="badge badge-green">Confirmed</span>
                                                    <?php elseif ($o['order_status'] === 'unavailable'): ?>
                                                        <span class="badge badge-red">Unavailable</span>
                                                    <?php else: ?>
                                                        <span class="badge" style="background:#fff3cd; color:#856404;">Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div style="display:flex; gap:5px; flex-wrap:wrap; flex-direction:column;">
                                                        <?php if ($o['order_status'] === 'pending'): ?>
                                                            <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                                                <form method="POST" style="display:inline;">
                                                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                                    <button type="submit" name="confirm_order" class="btn-sm btn-green-sm">
                                                                        <i class="fas fa-check"></i> Confirm
                                                                    </button>
                                                                </form>
                                                                <form method="POST" style="display:inline;">
                                                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                                    <button type="submit" name="unavailable_order" class="btn-sm btn-red"
                                                                        onclick="return confirm('Mark as unavailable? Customer will be contacted on WhatsApp.')">
                                                                        <i class="fas fa-times"></i> Unavailable
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        <?php endif; ?>
                                                        <!-- Receipt Button — Always Visible -->
                                                        <a href="<?= SITE_URL ?>/includes/receipt.php?type=fanzone&id=<?= $o['id'] ?>"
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
                                            <td colspan="9" style="text-align:center; color:var(--text-grey); padding:30px;">No orders yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB: Manage Menu -->
                <div class="tab-content" id="tab-menu">
                    <div class="dash-card">
                        <h3><i class="fas fa-book-open"></i> Current Menu</h3>
                        <div class="table-wrap">
                            <table class="dash-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Item Name</th>
                                        <th>Category</th>
                                        <th>Price</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($menu_items->num_rows > 0): ?>
                                        <?php $i = 1;
                                        while ($m = $menu_items->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $i++ ?></td>
                                                <td><?= htmlspecialchars($m['item_name']) ?></td>
                                                <td><span class="badge badge-blue"><?= ucfirst($m['category']) ?></span></td>
                                                <td><strong>₦<?= number_format($m['price'], 0) ?></strong></td>
                                                <td>
                                                    <?php if ($m['is_available']): ?>
                                                        <span class="badge badge-green">Available</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-red">Unavailable</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                                        <?php if ($m['is_available']): ?>
                                                            <a href="?toggle_menu=<?= $m['id'] ?>&status=0" class="btn-sm btn-red">
                                                                <i class="fas fa-eye-slash"></i> Hide
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="?toggle_menu=<?= $m['id'] ?>&status=1" class="btn-sm btn-green-sm">
                                                                <i class="fas fa-eye"></i> Show
                                                            </a>
                                                        <?php endif; ?>
                                                        <a href="?delete_menu=<?= $m['id'] ?>" class="btn-sm btn-red"
                                                            onclick="return confirm('Delete this menu item permanently?')">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" style="text-align:center; color:var(--text-grey); padding:30px;">No menu items yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB: Add Menu Item -->
                <div class="tab-content" id="tab-add-menu">
                    <div class="dash-card" style="max-width:550px;">
                        <h3><i class="fas fa-plus"></i> Add New Menu Item</h3>
                        <form method="POST" action="">
                            <div class="form-group">
                                <label><i class="fas fa-utensils"></i> Item Name</label>
                                <input type="text" name="item_name" placeholder="e.g. Jollof Rice & Chicken" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label><i class="fas fa-list"></i> Category</label>
                                    <select name="category" required>
                                        <option value="food">🍛 Food</option>
                                        <option value="drink">🥤 Drink</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-tag"></i> Price (₦)</label>
                                    <input type="number" name="price" min="1" placeholder="e.g. 2500" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-align-left"></i> Description</label>
                                <textarea name="description" rows="3" placeholder="Brief description of the item"></textarea>
                            </div>
                            <button type="submit" name="add_menu" class="btn btn-green" style="width:100%; padding:14px;">
                                <i class="fas fa-plus"></i> Add to Menu
                            </button>
                        </form>
                    </div>
                </div>

            </div>
        </section>

        <?php include '../includes/footer.php'; ?>
    </div><!-- end dashboard-main -->
</div><!-- end dashboard-layout -->