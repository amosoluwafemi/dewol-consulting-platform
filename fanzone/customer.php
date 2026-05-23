<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only customers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];
$success = '';
$error   = '';

// Handle lounge booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_lounge'])) {
    $booking_date = $conn->real_escape_string($_POST['booking_date']);
    $start_time   = $conn->real_escape_string($_POST['start_time']);
    $end_time     = $conn->real_escape_string($_POST['end_time']);

    if (empty($booking_date) || empty($start_time) || empty($end_time)) {
        $error = "Please fill in all booking fields.";
    } elseif ($start_time >= $end_time) {
        $error = "End time must be after start time.";
    } else {
        // Check for overlapping bookings
        $overlap = $conn->query("
            SELECT id FROM fanzone_bookings
            WHERE booking_date = '$booking_date'
            AND booking_status != 'rejected'
            AND (
                (start_time < '$end_time' AND end_time > '$start_time')
            )
        ");

        if ($overlap->num_rows > 0) {
            $error = "Sorry, the lounge is already booked for that time slot. Please choose a different time.";
        } else {
            $sql = "INSERT INTO fanzone_bookings 
                        (customer_id, booking_date, start_time, end_time, booking_status, payment_status)
                    VALUES 
                        ($customer_id, '$booking_date', '$start_time', '$end_time', 'pending', 'pending')";

            if ($conn->query($sql)) {
                $success = "Lounge booked successfully! Awaiting approval from our team.";
                require_once '../includes/log_customer.php';
                logCustomerActivity(
                    $conn,
                    $customer_id,
                    'fanzone',
                    'Booked the lounge',
                    'Date: ' . $booking_date . ' | Time: ' . $start_time . ' - ' . $end_time,
                    0
                );
                // Notify fanzone manager
                require_once '../includes/notify.php';
                notifySubsidiaryManager(
                    $conn,
                    'fanzone',
                    '🍽️ New Lounge Booking!',
                    $_SESSION['full_name'] . ' booked the lounge for ' . date('d M Y', strtotime($booking_date)) . ' from ' . $start_time . ' to ' . $end_time . '.',
                    'fa-calendar-check',
                    'green',
                    '/dewol/fanzone/manager.php'
                );
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

// Handle food/drink order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $item_id    = (int)$_POST['item_id'];
    $quantity   = (int)$_POST['quantity'];
    $booking_id = !empty($_POST['booking_id']) ? (int)$_POST['booking_id'] : 'NULL';

    if ($item_id < 1 || $quantity < 1) {
        $error = "Please select an item and valid quantity.";
    } else {
        $item = $conn->query("SELECT * FROM fanzone_menu WHERE id=$item_id AND is_available=1")->fetch_assoc();

        if (!$item) {
            $error = "Selected item is not available.";
        } else {
            $total  = $item['price'] * $quantity;
            $bid    = $booking_id === 'NULL' ? 'NULL' : $booking_id;

            $sql = "INSERT INTO fanzone_orders 
                        (customer_id, booking_id, item_id, quantity, total_amount, order_status, payment_status)
                    VALUES 
                        ($customer_id, $bid, $item_id, $quantity, $total, 'pending', 'pending')";

            if ($conn->query($sql)) {
                $success = "Order placed! Please make payment and await confirmation.";
                require_once '../includes/log_customer.php';
                logCustomerActivity(
                    $conn,
                    $customer_id,
                    'fanzone',
                    'Placed a kitchen order',
                    'Item: ' . $item['item_name'] . ' | Qty: ' . $quantity,
                    $total
                );
                // Notify fanzone manager
                require_once '../includes/notify.php';
                notifySubsidiaryManager(
                    $conn,
                    'fanzone',
                    '🍽️ New Kitchen Order!',
                    $_SESSION['full_name'] . ' ordered ' . $quantity . 'x ' . $item['item_name'] . '.',
                    'fa-utensils',
                    'green',
                    '/dewol/fanzone/manager.php'
                );
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

// Fetch menu
$foods  = $conn->query("SELECT * FROM fanzone_menu WHERE category='food' AND is_available=1 ORDER BY item_name ASC");
$drinks = $conn->query("SELECT * FROM fanzone_menu WHERE category='drink' AND is_available=1 ORDER BY item_name ASC");

// Fetch my bookings
$my_bookings = $conn->query("
    SELECT * FROM fanzone_bookings 
    WHERE customer_id=$customer_id 
    ORDER BY created_at DESC
");

// Fetch my orders with item name
$my_orders = $conn->query("
    SELECT o.*, m.item_name, m.category 
    FROM fanzone_orders o
    JOIN fanzone_menu m ON m.id = o.item_id
    WHERE o.customer_id = $customer_id
    ORDER BY o.created_at DESC
");

// Fetch payment accounts
$accounts = $conn->query("SELECT * FROM payment_accounts WHERE subsidiary='fanzone' AND is_active=1");

$page_title = 'Fanzone — Book & Order';
?>
<?php include '../includes/header.php'; ?>

<section class="dashboard-section">
    <div class="container">

        <div class="dashboard-header">
            <div>
                <h2><i class="fas fa-utensils"></i>Fanzone Sport Lounge & Bar</h2>
                <p>Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> — Book the lounge or order from our kitchen.</p>
            </div>
            <a href="index.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="dash-tabs">
            <button class="tab-btn active" onclick="showTab('book-lounge')">
                <i class="fas fa-calendar-plus"></i> Book Lounge
            </button>
            <button class="tab-btn" onclick="showTab('order-food')">
                <i class="fas fa-utensils"></i> Order Food & Drinks
            </button>
            <button class="tab-btn" onclick="showTab('my-bookings')">
                <i class="fas fa-list"></i> My Bookings
            </button>
            <button class="tab-btn" onclick="showTab('my-orders')">
                <i class="fas fa-receipt"></i> My Orders
            </button>
        </div>

        <!-- TAB: Book Lounge -->
        <div class="tab-content active" id="tab-book-lounge">
            <div class="two-col-grid">
                <div class="dash-card">
                    <h3><i class="fas fa-calendar-plus"></i> Book The Lounge</h3>
                    <p style="color:var(--text-grey); font-size:14px; margin-bottom:20px;">
                        Select your preferred date and time. Our team will approve your booking shortly.
                    </p>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label><i class="fas fa-calendar"></i> Booking Date</label>
                            <input type="date" name="booking_date"
                                min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-clock"></i> Start Time</label>
                                <input type="time" name="start_time" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-clock"></i> End Time</label>
                                <input type="time" name="end_time" required>
                            </div>
                        </div>
                        <button type="submit" name="book_lounge" class="btn btn-green" style="width:100%; padding:14px;">
                            <i class="fas fa-paper-plane"></i> Submit Booking
                        </button>
                    </form>
                </div>

                <!-- Payment -->
                <div class="dash-card">
                    <h3><i class="fas fa-university"></i> Payment Accounts</h3>
                    <p style="color:var(--text-grey); font-size:14px; margin-bottom:20px;">
                        Make payment after booking is approved.
                    </p>
                    <?php
                    $accounts->data_seek(0);
                    while ($acc = $accounts->fetch_assoc()):
                    ?>
                        <div class="account-card" style="margin-bottom:15px;">
                            <div class="account-icon"><i class="fas fa-university"></i></div>
                            <h4><?= htmlspecialchars($acc['bank_name']) ?></h4>
                            <p class="acc-name"><?= htmlspecialchars($acc['account_name']) ?></p>
                            <p class="acc-number"><?= htmlspecialchars($acc['account_number']) ?></p>
                            <button onclick="copyAccount('<?= $acc['account_number'] ?>')" class="btn btn-green" style="width:100%; margin-top:10px;">
                                <i class="fas fa-copy"></i> Copy
                            </button>
                        </div>
                    <?php endwhile; ?>

                    <!-- WhatsApp Payment Proof Box -->
                    <?php
                    $wa_result = $conn->query("SELECT whatsapp, full_name FROM users WHERE role='manager' AND subsidiary='fanzone' AND is_active=1 LIMIT 1");
                    $wa_data   = $wa_result->fetch_assoc();
                    $wa_number = $wa_data['whatsapp'] ?? '';
                    $wa_name   = $wa_data['full_name'] ?? 'Fanzone Manager';
                    ?>
                    <?php if ($wa_number): ?>
                        <div class="payment-proof-box">
                            <div class="payment-proof-icon">📱</div>
                            <div class="payment-proof-content">
                                <h4>Send Your Payment Proof!</h4>
                                <p>After making payment, send your receipt to our Fanzone manager <strong><?= htmlspecialchars($wa_name) ?></strong> on WhatsApp for quick booking confirmation.</p>
                                <div class="payment-proof-rules">
                                    <p>📌 <strong>Step 1:</strong> Book the lounge or place your order</p>
                                    <p>📌 <strong>Step 2:</strong> Make payment to any account above</p>
                                    <p>📌 <strong>Step 3:</strong> Screenshot your receipt</p>
                                    <p>📌 <strong>Step 4:</strong> Send it to our manager on WhatsApp below</p>
                                </div>
                                <a href="https://wa.me/<?= $wa_number ?>?text=Hello <?= urlencode($wa_name) ?>, I just made a booking/order payment on Fanzone Spot and Lounge. Please find my receipt attached. My name is <?= urlencode($_SESSION['full_name']) ?>."
                                    target="_blank" class="payment-proof-btn">
                                    <i class="fab fa-whatsapp"></i>
                                    Send Receipt to Manager
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>

        <!-- TAB: Order Food -->
        <div class="tab-content" id="tab-order-food" <?= isset($_GET['order']) ? 'style="display:block;"' : '' ?>>
            <div class="two-col-grid">
                <div class="dash-card">
                    <h3><i class="fas fa-utensils"></i> Order From Our Kitchen</h3>
                    <form method="POST" action="" id="orderForm">

                        <div class="form-group">
                            <label><i class="fas fa-list"></i> Select Category</label>
                            <select id="order_category" onchange="filterMenuItems()">
                                <option value="food">🍛 Food</option>
                                <option value="drink">🥤 Drinks</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-utensils"></i> Select Item</label>
                            <select name="item_id" id="item_select" required onchange="updateOrderPrice()">
                                <option value="">-- Select Item --</option>
                                <?php
                                $all_items = $conn->query("SELECT * FROM fanzone_menu WHERE is_available=1 ORDER BY category, item_name ASC");
                                while ($item = $all_items->fetch_assoc()):
                                ?>
                                    <option value="<?= $item['id'] ?>"
                                        data-price="<?= $item['price'] ?>"
                                        data-category="<?= $item['category'] ?>">
                                        <?= htmlspecialchars($item['item_name']) ?> — ₦<?= number_format($item['price'], 0) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-sort-numeric-up"></i> Quantity</label>
                            <input type="number" name="quantity" id="order_quantity"
                                min="1" value="1" required onchange="updateOrderPrice()">
                        </div>

                        <!-- Order Price Summary -->
                        <div class="price-summary" id="order_summary" style="display:none;">
                            <div class="price-row">
                                <span>Item price:</span>
                                <span id="order_unit_price">₦0</span>
                            </div>
                            <div class="price-row">
                                <span>Quantity:</span>
                                <span id="order_qty_display">1</span>
                            </div>
                            <div class="price-row total-row">
                                <span>Total:</span>
                                <span id="order_total">₦0</span>
                            </div>
                        </div>

                        <!-- Link to booking (optional) -->
                        <div class="form-group">
                            <label><i class="fas fa-link"></i> Link to Booking (Optional)</label>
                            <select name="booking_id">
                                <option value="">-- No Booking / Walk-in --</option>
                                <?php
                                $bookings_opt = $conn->query("SELECT * FROM fanzone_bookings WHERE customer_id=$customer_id AND booking_status='approved' ORDER BY booking_date DESC");
                                while ($b = $bookings_opt->fetch_assoc()):
                                ?>
                                    <option value="<?= $b['id'] ?>">
                                        <?= date('d M Y', strtotime($b['booking_date'])) ?> | <?= $b['start_time'] ?> - <?= $b['end_time'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <button type="submit" name="place_order" class="btn btn-green" style="width:100%; padding:14px;">
                            <i class="fas fa-paper-plane"></i> Place Order
                        </button>
                    </form>
                </div>

                <!-- Menu Reference -->
                <div class="dash-card">
                    <h3><i class="fas fa-book-open"></i> Today's Menu</h3>
                    <div class="menu-tabs" style="margin-bottom:15px;">
                        <button class="menu-tab-btn active" onclick="showMenuTab('food2')">
                            <i class="fas fa-utensils"></i> Food
                        </button>
                        <button class="menu-tab-btn" onclick="showMenuTab('drinks2')">
                            <i class="fas fa-beer"></i> Drinks
                        </button>
                    </div>
                    <div class="menu-tab-content active" id="menu-food2" style="max-height:400px; overflow-y:auto;">
                        <?php
                        $foods->data_seek(0);
                        while ($f = $foods->fetch_assoc()):
                        ?>
                            <div class="mini-menu-item">
                                <span>🍛 <?= htmlspecialchars($f['item_name']) ?></span>
                                <span class="mini-price">₦<?= number_format($f['price'], 0) ?></span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    <div class="menu-tab-content" id="menu-drinks2" style="max-height:400px; overflow-y:auto;">
                        <?php
                        $drinks->data_seek(0);
                        while ($d = $drinks->fetch_assoc()):
                        ?>
                            <div class="mini-menu-item">
                                <span>🥤 <?= htmlspecialchars($d['item_name']) ?></span>
                                <span class="mini-price">₦<?= number_format($d['price'], 0) ?></span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB: My Bookings -->
        <div class="tab-content" id="tab-my-bookings">
            <div class="dash-card">
                <h3><i class="fas fa-calendar-alt"></i> My Lounge Bookings</h3>
                <div class="table-wrap">
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th>Booking Status</th>
                                <th>Payment</th>
                                <th>Booked On</th>
                                <th>Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($my_bookings->num_rows > 0): ?>
                                <?php $i = 1;
                                while ($b = $my_bookings->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= date('d M Y', strtotime($b['booking_date'])) ?></td>
                                        <td><?= date('h:i A', strtotime($b['start_time'])) ?></td>
                                        <td><?= date('h:i A', strtotime($b['end_time'])) ?></td>
                                        <td>
                                            <?php if ($b['booking_status'] === 'approved'): ?>
                                                <span class="badge badge-green">Approved ✅</span>
                                            <?php elseif ($b['booking_status'] === 'rejected'): ?>
                                                <span class="badge badge-red">Rejected ❌</span>
                                            <?php else: ?>
                                                <span class="badge" style="background:#fff3cd; color:#856404;">Pending ⏳</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($b['payment_status'] === 'confirmed'): ?>
                                                <span class="badge badge-green">Paid ✅</span>
                                            <?php else: ?>
                                                <span class="badge" style="background:#fff3cd; color:#856404;">Awaiting ⏳</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('d M Y', strtotime($b['created_at'])) ?></td>
                                        <td>
                                            <?php if ($b['booking_status'] === 'approved'): ?>
                                                <?php
                                                $already_rated = $conn->query("
                                                    SELECT id FROM customer_ratings
                                                    WHERE customer_id = $customer_id
                                                    AND subsidiary = 'fanzone'
                                                    AND reference_id = {$b['id']}
                                                ")->num_rows;
                                                ?>
                                                <?php if ($already_rated > 0): ?>
                                                    <span class="badge badge-green" style="font-size:11px;">Rated ⭐</span>
                                                <?php else: ?>
                                                    <a href="<?= SITE_URL ?>/auth/rate.php?subsidiary=fanzone&ref=<?= $b['id'] ?>"
                                                        class="btn-sm btn-green-sm">
                                                        <i class="fas fa-star"></i> Rate
                                                    </a>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span style="color:var(--text-grey); font-size:12px;">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align:center; color:var(--text-grey); padding:30px;">
                                        No bookings yet.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB: My Orders -->
        <div class="tab-content" id="tab-my-orders">
            <div class="dash-card">
                <h3><i class="fas fa-receipt"></i> My Food & Drink Orders</h3>
                <div class="table-wrap">
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Item</th>
                                <th>Category</th>
                                <th>Qty</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Date</th>
                                <th>Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($my_orders->num_rows > 0): ?>
                                <?php $i = 1;
                                while ($o = $my_orders->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= htmlspecialchars($o['item_name']) ?></td>
                                        <td><span class="badge badge-blue"><?= ucfirst($o['category']) ?></span></td>
                                        <td><?= $o['quantity'] ?></td>
                                        <td><strong>₦<?= number_format($o['total_amount'], 0) ?></strong></td>
                                        <td>
                                            <?php if ($o['order_status'] === 'confirmed'): ?>
                                                <span class="badge badge-green">Confirmed ✅</span>
                                            <?php elseif ($o['order_status'] === 'unavailable'): ?>
                                                <span class="badge badge-red">Unavailable ❌</span>
                                            <?php else: ?>
                                                <span class="badge" style="background:#fff3cd; color:#856404;">Pending ⏳</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($o['payment_status'] === 'confirmed'): ?>
                                                <span class="badge badge-green">Paid ✅</span>
                                            <?php else: ?>
                                                <span class="badge" style="background:#fff3cd; color:#856404;">Awaiting ⏳</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                                        <td>
                                            <?php if ($o['order_status'] === 'confirmed'): ?>
                                                <?php
                                                $already_rated_order = $conn->query("
                                                    SELECT id FROM customer_ratings
                                                    WHERE customer_id = $customer_id
                                                    AND subsidiary = 'fanzone'
                                                    AND reference_id = {$o['id']}
                                                ")->num_rows;
                                                ?>
                                                <?php if ($already_rated_order > 0): ?>
                                                    <span class="badge badge-green" style="font-size:11px;">Rated ⭐</span>
                                                <?php else: ?>
                                                    <a href="<?= SITE_URL ?>/auth/rate.php?subsidiary=fanzone&ref=<?= $o['id'] ?>"
                                                        class="btn-sm btn-green-sm">
                                                        <i class="fas fa-star"></i> Rate
                                                    </a>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span style="color:var(--text-grey); font-size:12px;">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align:center; color:var(--text-grey); padding:30px;">
                                        No orders yet.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

   <!-- Rate Your Experience Prompt -->
        <?php
        $completed_booking = $conn->query("
            SELECT id FROM fanzone_bookings
            WHERE customer_id = $customer_id
            AND booking_status = 'approved'
            AND id NOT IN (
                SELECT COALESCE(reference_id, 0) FROM customer_ratings
                WHERE customer_id = $customer_id
                AND subsidiary = 'fanzone'
            )
            LIMIT 1
        ");
        if($completed_booking && $completed_booking->num_rows > 0):
            $bk = $completed_booking->fetch_assoc();
        ?>
        <div class="rate-prompt-box" style="margin-top:25px;">
            <div class="rate-prompt-icon">⭐</div>
            <div class="rate-prompt-content">
                <h4>How was yourFanzone Sport Lounge & Bar experience?</h4>
                <p>Your booking was approved! We'd love to hear your feedback — it helps us serve you better!</p>
                <a href="<?= SITE_URL ?>/auth/rate.php?subsidiary=fanzone&ref=<?= $bk['id'] ?>"
                   class="btn btn-green">
                    <i class="fas fa-star"></i> Rate Your Experience
                </a>
            </div>
        </div>
        <?php endif; ?>

    </div>
</section>

<?php include '../includes/footer.php'; ?>