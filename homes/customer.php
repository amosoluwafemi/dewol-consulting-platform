<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only logged in customers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];
$success = '';
$error   = '';

// Fetch flat if coming from index
$flat_id = isset($_GET['flat_id']) ? (int)$_GET['flat_id'] : 0;
$flat    = null;

if ($flat_id > 0) {
    $result = $conn->query("SELECT * FROM homes_flats WHERE id = $flat_id AND is_available = 1");
    if ($result->num_rows > 0) {
        $flat = $result->fetch_assoc();
    }
}

// Fetch all available flats for dropdown
$all_flats = $conn->query("SELECT * FROM homes_flats WHERE is_available = 1");

// Handle reservation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['make_reservation'])) {
    $flat_id_post  = (int)$_POST['flat_id'];
    $checkin       = $conn->real_escape_string($_POST['checkin_date']);
    $total_days    = (int)$_POST['total_days'];
    $checkout      = $conn->real_escape_string($_POST['checkout_date']);

    // Fetch flat price
    $flat_data = $conn->query("SELECT * FROM homes_flats WHERE id = $flat_id_post")->fetch_assoc();

    if (!$flat_data) {
        $error = "Selected flat not found.";
    } elseif ($total_days < 1) {
        $error = "Total days must be at least 1.";
    } else {
        $total_amount = $flat_data['price_per_day'] * $total_days;
        $flat_number  = $conn->real_escape_string($flat_data['flat_number']);

        // Check if flat is already reserved for those dates
        $overlap = $conn->query("
            SELECT id FROM homes_reservations 
            WHERE flat_number = '$flat_number' 
            AND payment_status != 'rejected'
            AND (
                (checkin_date <= '$checkout' AND checkout_date >= '$checkin')
            )
        ");

        if ($overlap->num_rows > 0) {
            $error = "Sorry, this flat is already reserved for your selected dates. Please choose different dates.";
        } else {
            $sql = "INSERT INTO homes_reservations 
                        (customer_id, flat_number, checkin_date, checkout_date, total_days, total_amount, payment_status)
                    VALUES 
                        ($customer_id, '$flat_number', '$checkin', '$checkout', $total_days, $total_amount, 'pending')";

            if ($conn->query($sql)) {
                $success = "Reservation submitted successfully! Please make payment to any of our accounts below and await confirmation.";
                require_once '../includes/log_customer.php';
                logCustomerActivity(
                    $conn,
                    $customer_id,
                    'homes',
                    'Made a flat reservation',
                    'Flat: ' . $flat_number . ' | Check-in: ' . $checkin . ' | Days: ' . $total_days,
                    $total_amount
                );
                // Notify homes manager
                require_once '../includes/notify.php';
                notifySubsidiaryManager(
                    $conn,
                    'homes',
                    '🏠 New Flat Reservation!',
                    $_SESSION['full_name'] . ' just reserved ' . $flat_data['flat_number'] . ' for ' . $total_days . ' day(s).',
                    'fa-home',
                    'green',
                    '/dewol/homes/manager.php'
                );
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

// Fetch customer's reservations
$my_reservations = $conn->query("
    SELECT r.*, f.price_per_day 
    FROM homes_reservations r
    JOIN homes_flats f ON f.flat_number = r.flat_number
    WHERE r.customer_id = $customer_id 
    ORDER BY r.created_at DESC
");

// Fetch payment accounts
$accounts = $conn->query("SELECT * FROM payment_accounts WHERE subsidiary='homes' AND is_active=1");

$page_title = 'Reserve a Flat';
?>
<?php include '../includes/header.php'; ?>

<section class="dashboard-section">
    <div class="container">

        <div class="dashboard-header">
            <div>
                <h2><i class="fas fa-home"></i> D-Wol Homes</h2>
                <p>Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> — Make a reservation below.</p>
            </div>
            <a href="index.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Homes
            </a>
        </div>

        <div class="two-col-grid">

            <!-- Reservation Form -->
            <div class="dash-card">
                <h3><i class="fas fa-calendar-plus"></i> Make a Reservation</h3>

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

                <form method="POST" action="" id="reservationForm">

                    <div class="form-group">
                        <label><i class="fas fa-bed"></i> Select Flat</label>
                        <select name="flat_id" id="flat_select" required onchange="updatePrice()">
                            <option value="">-- Select a Flat --</option>
                            <?php
                            $all_flats_opt = $conn->query("SELECT * FROM homes_flats WHERE is_available=1");
                            while ($f = $all_flats_opt->fetch_assoc()):
                            ?>
                                <option value="<?= $f['id'] ?>"
                                    data-price="<?= $f['price_per_day'] ?>"
                                    <?= ($flat && $flat['id'] == $f['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($f['flat_number']) ?> — ₦<?= number_format($f['price_per_day'], 0) ?>/day
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-calendar-check"></i> Check-in Date</label>
                            <input type="date" name="checkin_date" id="checkin_date"
                                min="<?= date('Y-m-d') ?>"
                                required onchange="calculateDays()">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-times"></i> Check-out Date</label>
                            <input type="date" name="checkout_date" id="checkout_date"
                                min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                                required onchange="calculateDays()">
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-moon"></i> Total Days</label>
                        <input type="number" name="total_days" id="total_days"
                            min="1" placeholder="Auto-calculated" readonly
                            style="background:var(--grey-light);">
                    </div>

                    <!-- Price Summary -->
                    <div class="price-summary" id="price_summary" style="display:none;">
                        <div class="price-row">
                            <span>Price per day:</span>
                            <span id="price_per_day">₦0</span>
                        </div>
                        <div class="price-row">
                            <span>Total days:</span>
                            <span id="summary_days">0</span>
                        </div>
                        <div class="price-row total-row">
                            <span>Total Amount:</span>
                            <span id="total_amount">₦0</span>
                        </div>
                    </div>

                    <button type="submit" name="make_reservation" class="btn btn-green" style="width:100%; padding:14px; margin-top:10px;">
                        <i class="fas fa-paper-plane"></i> Submit Reservation
                    </button>
                </form>
            </div>

            <!-- Payment Accounts -->
            <div class="dash-card">
                <h3><i class="fas fa-university"></i> Payment Accounts</h3>
                <p style="color:var(--text-grey); font-size:14px; margin-bottom:20px;">
                    After submitting your reservation, make payment to any account below and await confirmation.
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
                $wa_result = $conn->query("SELECT whatsapp, full_name FROM users WHERE role='manager' AND subsidiary='homes' AND is_active=1 LIMIT 1");
                $wa_data   = $wa_result->fetch_assoc();
                $wa_number = $wa_data['whatsapp'] ?? '';
                $wa_name   = $wa_data['full_name'] ?? 'D-Wol Homes Manager';
                ?>
                <?php if ($wa_number): ?>
                    <div class="payment-proof-box">
                        <div class="payment-proof-icon">📱</div>
                        <div class="payment-proof-content">
                            <h4>Send Your Payment Proof!</h4>
                            <p>After making payment, send your receipt to our D-Wol Homes manager <strong><?= htmlspecialchars($wa_name) ?></strong> on WhatsApp for quick confirmation.</p>
                            <div class="payment-proof-rules">
                                <p>📌 <strong>Step 1:</strong> Submit your reservation above</p>
                                <p>📌 <strong>Step 2:</strong> Make payment to any account above</p>
                                <p>📌 <strong>Step 3:</strong> Screenshot your receipt</p>
                                <p>📌 <strong>Step 4:</strong> Send it to our manager on WhatsApp below</p>
                            </div>
                            <a href="https://wa.me/<?= $wa_number ?>?text=Hello <?= urlencode($wa_name) ?>, I just made payment for my flat reservation on D-Wol Homes. Please find my receipt attached. My name is <?= urlencode($_SESSION['full_name']) ?>."
                                target="_blank" class="payment-proof-btn">
                                <i class="fab fa-whatsapp"></i>
                                Send Receipt to Manager
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

            </div>

        </div>

        <!-- My Reservations -->
        <div class="dash-card" style="margin-top:30px;">
            <h3><i class="fas fa-list"></i> My Reservations</h3>
            <div class="table-wrap">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Flat</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Total Days</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date Booked</th>
                            <th>Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($my_reservations->num_rows > 0): ?>
                            <?php $i = 1;
                            while ($r = $my_reservations->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><?= htmlspecialchars($r['flat_number']) ?></td>
                                    <td><?= date('d M Y', strtotime($r['checkin_date'])) ?></td>
                                    <td><?= date('d M Y', strtotime($r['checkout_date'])) ?></td>
                                    <td><?= $r['total_days'] ?> day(s)</td>
                                    <td>₦<?= number_format($r['total_amount'], 0) ?></td>
                                    <td>
                                        <?php if ($r['payment_status'] === 'confirmed'): ?>
                                            <span class="badge badge-green">Confirmed ✅</span>
                                        <?php elseif ($r['payment_status'] === 'rejected'): ?>
                                            <span class="badge badge-red">Rejected ❌</span>
                                        <?php else: ?>
                                            <span class="badge" style="background:#fff3cd; color:#856404;">Pending ⏳</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                    <td>
                                        <?php if ($r['payment_status'] === 'confirmed'): ?>
                                            <?php
                                            $already_rated = $conn->query("
                                                SELECT id FROM customer_ratings
                                                WHERE customer_id = $customer_id
                                                AND subsidiary = 'homes'
                                                AND reference_id = {$r['id']}
                                            ")->num_rows;
                                            ?>
                                            <?php if ($already_rated > 0): ?>
                                                <span class="badge badge-green" style="font-size:11px;">Rated ⭐</span>
                                            <?php else: ?>
                                                <a href="<?= SITE_URL ?>/auth/rate.php?subsidiary=homes&ref=<?= $r['id'] ?>"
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
                                    You have no reservations yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <!-- Rate Your Experience Prompt -->
        <?php
        $completed_res = $conn->query("
            SELECT id FROM homes_reservations
            WHERE customer_id = $customer_id
            AND payment_status = 'confirmed'
            AND id NOT IN (
                SELECT COALESCE(reference_id, 0) FROM customer_ratings
                WHERE customer_id = $customer_id
                AND subsidiary = 'homes'
            )
            LIMIT 1
        ");
        if($completed_res && $completed_res->num_rows > 0):
            $res = $completed_res->fetch_assoc();
        ?>
        <div class="rate-prompt-box" style="margin-top:25px;">
            <div class="rate-prompt-icon">⭐</div>
            <div class="rate-prompt-content">
                <h4>How was your stay at D-Wol Homes?</h4>
                <p>Your reservation was confirmed! We'd love to hear about your experience — it helps us serve you better!</p>
                <a href="<?= SITE_URL ?>/auth/rate.php?subsidiary=homes&ref=<?= $res['id'] ?>"
                   class="btn btn-green">
                    <i class="fas fa-star"></i> Rate Your Experience
                </a>
            </div>
        </div>
        <?php endif; ?>

    </div>
</section>

<?php include '../includes/footer.php'; ?>