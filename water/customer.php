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

// Prices
$sachet_row   = $conn->query("SELECT price FROM water_prices WHERE type='sachet' LIMIT 1")->fetch_assoc();
$bottle_row   = $conn->query("SELECT price FROM water_prices WHERE type='bottle' LIMIT 1")->fetch_assoc();
$sachet_price = $sachet_row['price'] ?? 600;
$bottle_price = $bottle_row['price'] ?? 1200;

// Handle order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $sachet_qty   = (int)$_POST['sachet_quantity'];
    $bottle_qty   = (int)$_POST['bottle_quantity'];
    $location     = trim($conn->real_escape_string($_POST['delivery_location']));
    $phone        = trim($conn->real_escape_string($_POST['phone']));

    if ($sachet_qty < 1 && $bottle_qty < 1) {
        $error = "Please order at least 1 bag of sachet water or 1 pack of bottle water.";
    } elseif (empty($location)) {
        $error = "Please enter your delivery location.";
    } elseif (empty($phone)) {
        $error = "Please enter your phone number.";
    } else {
        $total_amount = ($sachet_qty * $sachet_price) + ($bottle_qty * $bottle_price);
        $bags_quantity = $sachet_qty + $bottle_qty;

        $sql = "INSERT INTO water_orders 
                    (customer_id, bags_quantity, sachet_quantity, bottle_quantity, delivery_location, phone, total_amount, order_status, payment_status)
                VALUES 
                    ($customer_id, $bags_quantity, $sachet_qty, $bottle_qty, '$location', '$phone', $total_amount, 'pending', 'pending')";

        if ($conn->query($sql)) {
            $success = "Order placed successfully! Please make payment to any of our accounts below and await confirmation.";
            require_once '../includes/log_customer.php';
            logCustomerActivity(
                $conn,
                $customer_id,
                'water',
                'Placed a water order',
                'Sachet: ' . $sachet_qty . ' bag(s) | Bottle: ' . $bottle_qty . ' pack(s) | Location: ' . $_POST['delivery_location'],
                $total_amount
            );
            // Notify water manager
            require_once '../includes/notify.php';
            notifySubsidiaryManager(
                $conn,
                'water',
                '💧 New Water Order!',
                $_SESSION['full_name'] . ' ordered ' . $sachet_qty . ' bag(s) sachet and ' . $bottle_qty . ' pack(s) bottle water.',
                'fa-tint',
                'green',
                '/dewol/water/manager.php'
            );
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}

// Fetch my orders
$my_orders = $conn->query("
    SELECT * FROM water_orders 
    WHERE customer_id = $customer_id 
    ORDER BY created_at DESC
");

// Fetch stock status
require_once 'check_stock.php';
// Fetch payment accounts
$accounts = $conn->query("SELECT * FROM payment_accounts WHERE subsidiary='water' AND is_active=1");

$page_title = 'Order Water';
?>
<?php include '../includes/header.php'; ?>

<section class="dashboard-section">
    <div class="container">

        <div class="dashboard-header">
            <div>
                <h2><i class="fas fa-tint"></i> D-Wol Table Water</h2>
                <p>Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> — Place your water order below.</p>
            </div>
            <a href="index.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>

        <div class="two-col-grid">

            <!-- Order Form -->
            <div class="dash-card">
                <h3><i class="fas fa-shopping-cart"></i> Place an Order</h3>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?= $success ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">

                    <?php if (!$sachet_stock['is_in_stock']): ?>
                        <div class="alert alert-error" style="margin-bottom:10px;">
                            <i class="fas fa-times-circle"></i>
                            <strong>Sachet Water:</strong> <?= htmlspecialchars($sachet_stock['out_of_stock_message']) ?>
                        </div>
                    <?php endif; ?>
                    <!-- Sachet Water -->
                    <div class="form-group">
                        <label><i class="fas fa-shopping-bag"></i> Sachet Water (Bags)</label>
                        <p style="font-size:12px; color:var(--text-grey); margin-bottom:8px;">
                            20 sachets per bag
                        </p>
                        <input type="number" name="sachet_quantity" id="sachet_qty"
                            min="0" value="0" placeholder="Enter number of bags"
                            onchange="calculateWaterTotal()">
                    </div>

                    <?php if (!$bottle_stock['is_in_stock']): ?>
                        <div class="alert alert-error" style="margin-bottom:10px;">
                            <i class="fas fa-times-circle"></i>
                            <strong>Bottle Water:</strong> <?= htmlspecialchars($bottle_stock['out_of_stock_message']) ?>
                        </div>
                    <?php endif; ?>
                    <!-- Bottle Water -->
                    <div class="form-group">
                        <label><i class="fas fa-wine-bottle"></i> Bottle Water (Packs)</label>
                        <p style="font-size:12px; color:var(--text-grey); margin-bottom:8px;">
                            12 bottles per pack
                        </p>
                        <input type="number" name="bottle_quantity" id="bottle_qty"
                            min="0" value="0" placeholder="Enter number of packs"
                            onchange="calculateWaterTotal()">
                    </div>

                    <!-- Price Summary -->
                    <div class="price-summary" id="water_summary" style="display:none;">
                        <div class="price-row">
                            <span>Sachet water:</span>
                            <span id="sachet_total">₦0</span>
                        </div>
                        <div class="price-row">
                            <span>Bottle water:</span>
                            <span id="bottle_total">₦0</span>
                        </div>
                        <div class="price-row total-row">
                            <span>Total Amount:</span>
                            <span id="water_total">₦0</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Delivery Location</label>
                        <textarea name="delivery_location" rows="3"
                            placeholder="Enter your full delivery address within Ile-Oluji e.g. No. 5, Adesanya Street, Ile-Oluji"
                            required><?= isset($_POST['delivery_location']) ? htmlspecialchars($_POST['delivery_location']) : '' ?></textarea>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone Number</label>
                        <input type="tel" name="phone"
                            placeholder="Enter your phone number"
                            value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>"
                            required>
                    </div>

                    <button type="submit" name="place_order" class="btn btn-green" style="width:100%; padding:14px;">
                        <i class="fas fa-paper-plane"></i> Place Order
                    </button>
                    <input type="hidden" id="sachet_price_val" value="<?= $sachet_price ?>">
                    <input type="hidden" id="bottle_price_val" value="<?= $bottle_price ?>">

                </form>
            </div>

            <!-- Payment Accounts -->
            <div class="dash-card">
                <h3><i class="fas fa-university"></i> Payment Accounts</h3>
                <p style="color:var(--text-grey); font-size:14px; margin-bottom:20px;">
                    After placing your order, pay to any account below and await confirmation.
                </p>
                <?php while ($acc = $accounts->fetch_assoc()): ?>
                    <div class="account-card" style="margin-bottom:15px;">
                        <div class="account-icon"><i class="fas fa-university"></i></div>
                        <h4><?= htmlspecialchars($acc['bank_name']) ?></h4>
                        <p class="acc-name"><?= htmlspecialchars($acc['account_name']) ?></p>
                        <p class="acc-number"><?= htmlspecialchars($acc['account_number']) ?></p>
                        <button onclick="copyAccount('<?= $acc['account_number'] ?>')" class="btn btn-green" style="width:100%; margin-top:10px;">
                            <i class="fas fa-copy"></i> Copy Account Number
                        </button>
                    </div>
                <?php endwhile; ?>

                <!-- WhatsApp Payment Proof Box -->
                <?php
                $wa_result = $conn->query("SELECT whatsapp, full_name FROM users WHERE role='manager' AND subsidiary='water' AND is_active=1 LIMIT 1");
                $wa_data   = $wa_result->fetch_assoc();
                $wa_number = $wa_data['whatsapp'] ?? '';
                $wa_name   = $wa_data['full_name'] ?? 'D-Wol Table Water Manager';
                ?>
                <?php if ($wa_number): ?>
                    <div class="payment-proof-box">
                        <div class="payment-proof-icon">📱</div>
                        <div class="payment-proof-content">
                            <h4>Send Your Payment Proof!</h4>
                            <p>After making payment, send your receipt to our D-Wol Table Water manager <strong><?= htmlspecialchars($wa_name) ?></strong> on WhatsApp for quick confirmation and delivery.</p>
                            <div class="payment-proof-rules">
                                <p>📌 <strong>Step 1:</strong> Place your order above</p>
                                <p>📌 <strong>Step 2:</strong> Make payment to any account above</p>
                                <p>📌 <strong>Step 3:</strong> Screenshot your receipt</p>
                                <p>📌 <strong>Step 4:</strong> Send it to our manager on WhatsApp below</p>
                            </div>
                            <a href="https://wa.me/<?= $wa_number ?>?text=Hello <?= urlencode($wa_name) ?>, I just placed a water order and made payment on D-Wol Table Water. Please find my receipt attached. My name is <?= urlencode($_SESSION['full_name']) ?>."
                                target="_blank" class="payment-proof-btn">
                                <i class="fab fa-whatsapp"></i>
                                Send Receipt to Manager
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

            </div>

        </div>

        <!-- My Orders -->
        <div class="dash-card" style="margin-top:30px;">
            <h3><i class="fas fa-list"></i> My Orders</h3>
            <div class="table-wrap">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Sachet (Bags)</th>
                            <th>Bottle (Packs)</th>
                            <th>Delivery Location</th>
                            <th>Phone</th>
                            <th>Amount</th>
                            <th>Order Status</th>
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
                                    <td><?= $o['sachet_quantity'] ?> bag(s)</td>
                                    <td><?= $o['bottle_quantity'] ?> pack(s)</td>
                                    <td><?= htmlspecialchars($o['delivery_location']) ?></td>
                                    <td><?= htmlspecialchars($o['phone']) ?></td>
                                    <td><strong>₦<?= number_format($o['total_amount'], 0) ?></strong></td>
                                    <td>
                                        <?php if ($o['order_status'] === 'delivered'): ?>
                                            <span class="badge badge-green">Delivered ✅</span>
                                        <?php elseif ($o['order_status'] === 'confirmed'): ?>
                                            <span class="badge" style="background:#d1ecf1; color:#0c5460;">On the way 🚚</span>
                                        <?php elseif ($o['order_status'] === 'cancelled'): ?>
                                            <span class="badge badge-red">Cancelled ❌</span>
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
                                        <?php if ($o['order_status'] === 'delivered'): ?>
                                            <a href="<?= SITE_URL ?>/auth/rate.php?subsidiary=water&ref=<?= $o['id'] ?>"
                                                class="btn-sm btn-green-sm">
                                                <i class="fas fa-star"></i> Rate
                                            </a>
                                        <?php else: ?>
                                            <span style="color:var(--text-grey); font-size:12px;">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align:center; color:var(--text-grey); padding:30px;">
                                    You have no orders yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Rate Your Experience Prompt -->
        <?php
        $completed_order = $conn->query("
            SELECT id FROM water_orders
            WHERE customer_id = $customer_id
            AND order_status = 'delivered'
            AND id NOT IN (
                SELECT COALESCE(reference_id, 0) FROM customer_ratings
                WHERE customer_id = $customer_id
                AND subsidiary = 'water'
            )
            LIMIT 1
        ");
        if ($completed_order && $completed_order->num_rows > 0):
            $ord = $completed_order->fetch_assoc();
        ?>
            <div class="rate-prompt-box" style="margin-top:25px;">
                <div class="rate-prompt-icon">⭐</div>
                <div class="rate-prompt-content">
                    <h4>How was your D-Wol Table Water experience?</h4>
                    <p>Your order was delivered! We'd love to hear your feedback — it helps us serve you better!</p>
                    <a href="<?= SITE_URL ?>/auth/rate.php?subsidiary=water&ref=<?= $ord['id'] ?>"
                        class="btn btn-green">
                        <i class="fas fa-star"></i> Rate Your Experience
                    </a>
                </div>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php include '../includes/footer.php'; ?>