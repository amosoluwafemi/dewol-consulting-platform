<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only homes manager or superadmin
if (!isset($_SESSION['user_id']) || 
    ($_SESSION['role'] !== 'superadmin' && 
    ($_SESSION['role'] !== 'manager' || $_SESSION['subsidiary'] !== 'homes'))) {
    header("Location: ../auth/login.php");
    exit();
}

$success = '';
$error   = '';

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

        <?php if($success): ?>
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
                        <?php if($reservations->num_rows > 0): ?>
                            <?php $i = 1; while($r = $reservations->fetch_assoc()): ?>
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
                                    <?php if($r['payment_status'] === 'confirmed'): ?>
                                        <span class="badge badge-green">Confirmed</span>
                                    <?php elseif($r['payment_status'] === 'rejected'): ?>
                                        <span class="badge badge-red">Rejected</span>
                                    <?php else: ?>
                                        <span class="badge" style="background:#fff3cd; color:#856404;">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
    <div style="display:flex; gap:5px; flex-wrap:wrap; flex-direction:column;">
        <?php if($r['payment_status'] === 'pending'): ?>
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

        <!-- TAB: Manage Flats -->
        <div class="tab-content" id="tab-flats">
            <div class="dash-card">
                <h3><i class="fas fa-bed"></i> Manage Flats</h3>
                <div class="flats-manage-grid">
                <?php $flats->data_seek(0); while($f = $flats->fetch_assoc()): ?>
                    <div class="flat-manage-card">
                        <div class="flat-manage-header">
                            <h4><?= htmlspecialchars($f['flat_number']) ?></h4>
                            <?php if($f['is_available']): ?>
                                <span class="badge badge-green">Available</span>
                            <?php else: ?>
                                <span class="badge badge-red">Occupied</span>
                            <?php endif; ?>
                        </div>
                        <p style="font-size:13px; color:var(--text-grey); margin:10px 0;">
                            ₦<?= number_format($f['price_per_day'], 0) ?>/day
                        </p>
                        <?php if($f['is_available']): ?>
                            <a href="?toggle_flat=<?= $f['id'] ?>&status=0" class="btn-sm btn-red" style="display:block; text-align:center;"
                               onclick="return confirm('Mark this flat as occupied?')">
                                <i class="fas fa-ban"></i> Mark as Occupied
                            </a>
                        <?php else: ?>
                            <a href="?toggle_flat=<?= $f['id'] ?>&status=1" class="btn-sm btn-green-sm" style="display:block; text-align:center;">
                                <i class="fas fa-check"></i> Mark as Available
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
                </div>
            </div>
        </div>

    </div>
</section>

<?php include '../includes/footer.php'; ?>