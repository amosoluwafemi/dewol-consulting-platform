<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only homes manager or superadmin
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] !== 'superadmin' &&
        ($_SESSION['role'] !== 'manager' || $_SESSION['subsidiary'] !== 'homes'))
) {
    header("Location: ../auth/login.php");
    exit();
}

$success = '';
$error   = '';

// Handle flat availability toggle
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_availability'])) {
    $flat_id      = (int)$_POST['flat_id'];
    $availability = (int)$_POST['availability'];
    $conn->query("UPDATE homes_flats SET is_available = $availability WHERE id = $flat_id");
    $flat_success = $availability ? "Flat marked as Available ✅" : "Flat marked as Unavailable ❌";
}

// Handle flat price update
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_flat_price'])) {
    $flat_id   = (int)$_POST['flat_id'];
    $new_price = (int)$_POST['new_price'];
    if($new_price > 0) {
        $conn->query("UPDATE homes_flats SET price_per_day = $new_price WHERE id = $flat_id");
        $flat_success = "Flat price updated to ₦" . number_format($new_price) . "/day! ✅";
    }
}

// Handle payment confirmation
if (isset($_POST['confirm_payment'])) {
    $res_id = (int)$_POST['reservation_id'];
    $conn->query("UPDATE homes_reservations SET payment_status='confirmed' WHERE id=$res_id");
    $success = "Payment confirmed successfully!";
}

// Handle rejection
if (isset($_POST['reject_payment'])) {
    $res_id = (int)$_POST['reservation_id'];
    $conn->query("UPDATE homes_reservations SET payment_status='rejected' WHERE id=$res_id");
    $success = "Reservation rejected.";
}

// Handle flat availability toggle
if (isset($_GET['toggle_flat'])) {
    $fid        = (int)$_GET['toggle_flat'];
    $new_status = (int)$_GET['status'];
    $conn->query("UPDATE homes_flats SET is_available=$new_status WHERE id=$fid");
    header("Location: manager.php");
    exit();
}

// Fetch all reservations with customer info
$reservations = $conn->query("
    SELECT r.*, u.full_name, u.email, u.phone, u.whatsapp 
    FROM homes_reservations r
    JOIN users u ON u.id = r.customer_id
    ORDER BY r.created_at DESC
");

// Fetch flats
$flats = $conn->query("SELECT * FROM homes_flats ORDER BY id ASC");

// Counts
$pending   = $conn->query("SELECT COUNT(*) as c FROM homes_reservations WHERE payment_status='pending'")->fetch_assoc()['c'];
$confirmed = $conn->query("SELECT COUNT(*) as c FROM homes_reservations WHERE payment_status='confirmed'")->fetch_assoc()['c'];
$rejected  = $conn->query("SELECT COUNT(*) as c FROM homes_reservations WHERE payment_status='rejected'")->fetch_assoc()['c'];

$page_title = 'Homes Manager Dashboard';
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <div class="dashboard-header">
                    <div>
                        <h2><i class="fas fa-home"></i> D-Wol Homes — Manager Dashboard</h2>
                        <p>Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> — Manage reservations and payments.</p>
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
                        <i class="fas fa-check-circle"></i>
                        <div>
                            <h3><?= $confirmed ?></h3>
                            <p>Confirmed</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-times-circle" style="color:#dc3545;"></i>
                        <div>
                            <h3><?= $rejected ?></h3>
                            <p>Rejected</p>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="dash-tabs">
                    <button class="tab-btn active" onclick="showTab('reservations')">
                        <i class="fas fa-list"></i> All Reservations
                    </button>
                    <button class="tab-btn" onclick="showTab('flats')">
                        <i class="fas fa-bed"></i> Manage Flats
                    </button>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
                <?php endif; ?>

                <!-- TAB: Reservations -->
                <div class="tab-content active" id="tab-reservations">
                    <div class="dash-card">
                        <h3><i class="fas fa-calendar-alt"></i> All Reservations</h3>
                        <div class="table-wrap">
                            <table class="dash-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Customer</th>
                                        <th>WhatsApp</th>
                                        <th>Flat</th>
                                        <th>Check-in</th>
                                        <th>Check-out</th>
                                        <th>Days</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($reservations->num_rows > 0): ?>
                                        <?php $i = 1;
                                        while ($r = $reservations->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $i++ ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($r['full_name']) ?></strong><br>
                                                    <small><?= htmlspecialchars($r['email']) ?></small>
                                                </td>
                                                <td>
                                                    <a href="https://wa.me/<?= $r['whatsapp'] ?>" target="_blank" style="color:var(--green);">
                                                        <i class="fab fa-whatsapp"></i> <?= $r['whatsapp'] ?>
                                                    </a>
                                                </td>
                                                <td><?= htmlspecialchars($r['flat_number']) ?></td>
                                                <td><?= date('d M Y', strtotime($r['checkin_date'])) ?></td>
                                                <td><?= date('d M Y', strtotime($r['checkout_date'])) ?></td>
                                                <td><?= $r['total_days'] ?></td>
                                                <td><strong>₦<?= number_format($r['total_amount'], 0) ?></strong></td>
                                                <td>
                                                    <?php if ($r['payment_status'] === 'confirmed'): ?>
                                                        <span class="badge badge-green">Confirmed</span>
                                                    <?php elseif ($r['payment_status'] === 'rejected'): ?>
                                                        <span class="badge badge-red">Rejected</span>
                                                    <?php else: ?>
                                                        <span class="badge" style="background:#fff3cd; color:#856404;">Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div style="display:flex; gap:5px; flex-wrap:wrap; flex-direction:column;">
                                                        <?php if ($r['payment_status'] === 'pending'): ?>
                                                            <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                                                <form method="POST" style="display:inline;">
                                                                    <input type="hidden" name="reservation_id" value="<?= $r['id'] ?>">
                                                                    <button type="submit" name="confirm_payment" class="btn-sm btn-green-sm"
                                                                        onclick="return confirm('Confirm payment for <?= htmlspecialchars($r['full_name']) ?>?')">
                                                                        <i class="fas fa-check"></i> Confirm
                                                                    </button>
                                                                </form>
                                                                <form method="POST" style="display:inline;">
                                                                    <input type="hidden" name="reservation_id" value="<?= $r['id'] ?>">
                                                                    <button type="submit" name="reject_payment" class="btn-sm btn-red"
                                                                        onclick="return confirm('Reject this reservation?')">
                                                                        <i class="fas fa-times"></i> Reject
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        <?php endif; ?>
                                                        <!-- Receipt Button — Always Visible -->
                                                        <a href="<?= SITE_URL ?>/includes/receipt.php?type=homes&id=<?= $r['id'] ?>"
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
                                            <td colspan="10" style="text-align:center; color:var(--text-grey); padding:30px;">
                                                No reservations yet.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Manage Flats Tab -->
                <div class="tab-content" id="tab-flats">
                    <div class="dash-card">
                        <h3><i class="fas fa-bed"></i> Manage Flats</h3>

                        <?php if (isset($flat_success)): ?>
                            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $flat_success ?></div>
                        <?php endif; ?>

                        <div class="flats-manage-grid">
                            <?php
                            $flats_list = $conn->query("SELECT * FROM homes_flats ORDER BY id ASC");
                            while ($f = $flats_list->fetch_assoc()):
                            ?>
                                <div class="flat-manage-card">
                                    <div class="flat-manage-header">
                                        <h4><?= htmlspecialchars($f['flat_number']) ?></h4>
                                        <span class="badge <?= $f['is_available'] ? 'badge-green' : 'badge-red' ?>">
                                            <?= $f['is_available'] ? '✅ Available' : '❌ Unavailable' ?>
                                        </span>
                                    </div>

                                    <!-- Current Price Display -->
                                    <p style="font-size:22px; font-weight:800; color:var(--primary); margin:10px 0;">
                                        ₦<?= number_format($f['price_per_day'], 0) ?>/day
                                    </p>

                                    <!-- Edit Price Form -->
                                    <form method="POST" action="" style="margin-top:10px;">
                                        <input type="hidden" name="flat_id" value="<?= $f['id'] ?>">
                                        <div class="form-group" style="margin-bottom:10px;">
                                            <label style="font-size:12px;"><i class="fas fa-tag"></i> Update Price (₦/day)</label>
                                            <input type="number" name="new_price"
                                                value="<?= $f['price_per_day'] ?>"
                                                min="1" required
                                                style="padding:8px 12px; font-size:14px;">
                                        </div>
                                        <button type="submit" name="update_flat_price"
                                            class="btn btn-green"
                                            style="width:100%; padding:9px; font-size:13px; margin-bottom:8px;">
                                            <i class="fas fa-save"></i> Update Price
                                        </button>
                                    </form>

                                    <!-- Toggle Availability -->
                                    <form method="POST" action="">
                                        <input type="hidden" name="flat_id" value="<?= $f['id'] ?>">
                                        <input type="hidden" name="availability" value="<?= $f['is_available'] ? 0 : 1 ?>">
                                        <button type="submit" name="toggle_availability"
                                            class="btn <?= $f['is_available'] ? 'btn-outline' : 'btn-green' ?>"
                                            style="width:100%; padding:9px; font-size:13px;">
                                            <i class="fas fa-toggle-<?= $f['is_available'] ? 'off' : 'on' ?>"></i>
                                            <?= $f['is_available'] ? 'Mark Unavailable' : 'Mark Available' ?>
                                        </button>
                                    </form>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <?php include '../includes/footer.php'; ?>
    </div><!-- end dashboard-main -->
</div><!-- end dashboard-layout -->