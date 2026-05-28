<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: " . SITE_URL . "/auth/login.php");
    exit();
}

// Suppress mysqli strict warnings
mysqli_report(MYSQLI_REPORT_OFF);

$today_month = (int)date('n');
$today_day   = (int)date('j');

// Today's birthdays
$today_bdays = $conn->query("
    SELECT * FROM users
    WHERE role = 'customer'
    AND birth_month = $today_month
    AND birth_day   = $today_day
    AND is_active   = 1
");
if (!($today_bdays instanceof mysqli_result)) $today_bdays = null;

// This month's birthdays
$month_bdays = $conn->query("
    SELECT * FROM users
    WHERE role = 'customer'
    AND birth_month = $today_month
    AND is_active = 1
    ORDER BY birth_day ASC
");
if (!($month_bdays instanceof mysqli_result)) $month_bdays = null;

// Upcoming birthdays (rest of month)
$upcoming = $conn->query("
    SELECT *,
        (birth_day - $today_day) as days_away
    FROM users
    WHERE role = 'customer'
    AND birth_month = $today_month
    AND is_active   = 1
    AND birth_day   >= $today_day
    ORDER BY birth_day ASC
    LIMIT 10
");
if (!($upcoming instanceof mysqli_result)) $upcoming = null;

$months    = ['','January','February','March','April','May','June','July','August','September','October','November','December'];
$page_title = 'Customer Birthdays';

// Helper: format WhatsApp number to international
function formatWA($number) {
    $number = preg_replace('/\s+/', '', $number);
    $number = preg_replace('/^\+/', '', $number);
    if (substr($number, 0, 1) === '0') {
        $number = '234' . substr($number, 1);
    }
    return $number;
}
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <div class="dashboard-header">
                    <div>
                        <h2><i class="fas fa-birthday-cake"></i> Customer Birthdays</h2>
                        <p>Make your customers feel special on their special day! 🎂🎉</p>
                    </div>
                    <a href="<?= SITE_URL ?>/admin/" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Admin
                    </a>
                </div>

                <!-- Tabs -->
                <div class="dash-tabs">
                    <button class="tab-btn active" onclick="showTab('today')">
                        <i class="fas fa-birthday-cake"></i> Today's Birthdays
                        <?php if($today_bdays && $today_bdays->num_rows > 0): ?>
                            <span style="background:#dc3545; color:white; border-radius:10px; padding:1px 8px; font-size:11px; margin-left:5px;">
                                <?= $today_bdays->num_rows ?>
                            </span>
                        <?php endif; ?>
                    </button>
                    <button class="tab-btn" onclick="showTab('month')">
                        <i class="fas fa-calendar-alt"></i> This Month
                    </button>
                    <button class="tab-btn" onclick="showTab('upcoming')">
                        <i class="fas fa-clock"></i> Upcoming
                    </button>
                </div>

                <!-- TAB: Today -->
                <div class="tab-content active" id="tab-today">
                    <div class="dash-card">
                        <h3>
                            <i class="fas fa-birthday-cake" style="color:var(--primary);"></i>
                            Today's Birthdays — <?= date('d F Y') ?> 🎂
                        </h3>
                        <?php if($today_bdays && $today_bdays->num_rows > 0): ?>
                            <div class="birthday-grid">
                                <?php while($b = $today_bdays->fetch_assoc()): ?>
                                    <div class="birthday-card today">
                                        <div class="birthday-emoji">🎂</div>
                                        <div class="birthday-avatar">
                                            <?= strtoupper(substr($b['full_name'], 0, 1)) ?>
                                        </div>
                                        <div class="birthday-info">
                                            <h4><?= htmlspecialchars($b['full_name']) ?></h4>
                                            <p><?= htmlspecialchars($b['email']) ?></p>
                                            <p style="color:var(--primary); font-weight:600;">
                                                🎉 <?= $months[$b['birth_month']] ?> <?= $b['birth_day'] ?>
                                            </p>
                                        </div>
                                        <a href="https://wa.me/<?= formatWA($b['whatsapp']) ?>?text=<?= urlencode('Hello ' . $b['full_name'] . '! 🎂 Happy Birthday from all of us at D-WOL Consulting Limited! We wish you a wonderful day filled with joy and happiness! 🎉🥳') ?>"
                                           target="_blank"
                                           class="btn btn-green"
                                           style="width:100%; text-align:center; margin-top:15px;">
                                            <i class="fab fa-whatsapp"></i> Send Birthday Wishes!
                                        </a>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div style="text-align:center; padding:50px; color:var(--text-grey);">
                                <div style="font-size:60px; margin-bottom:15px;">🎂</div>
                                <h3 style="margin-bottom:10px;">No birthdays today!</h3>
                                <p>Check back tomorrow or view this month's birthdays.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB: This Month -->
                <div class="tab-content" id="tab-month">
                    <div class="dash-card">
                        <h3>
                            <i class="fas fa-calendar-alt" style="color:var(--primary);"></i>
                            <?= $months[$today_month] ?> Birthdays 🎉
                        </h3>
                        <?php if($month_bdays && $month_bdays->num_rows > 0): ?>
                            <div class="table-wrap">
                                <table class="dash-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Customer</th>
                                            <th>Birthday</th>
                                            <th>Phone</th>
                                            <th>WhatsApp</th>
                                            <th>Status</th>
                                            <th>Wish</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php $i = 1; while($b = $month_bdays->fetch_assoc()): ?>
                                        <tr <?= $b['birth_day'] == $today_day ? 'style="background:rgba(235,181,29,0.08);"' : '' ?>>
                                            <td><?= $i++ ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($b['full_name']) ?></strong><br>
                                                <small><?= htmlspecialchars($b['email']) ?></small>
                                            </td>
                                            <td>
                                                <strong style="color:var(--primary);">
                                                    <?= $months[$b['birth_month']] ?> <?= $b['birth_day'] ?>
                                                </strong>
                                                <?php if($b['birth_day'] == $today_day): ?>
                                                    <span class="badge" style="background:var(--primary); color:var(--navy); margin-left:5px;">TODAY! 🎂</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($b['phone']) ?></td>
                                            <td>
                                                <a href="https://wa.me/<?= formatWA($b['whatsapp']) ?>"
                                                   target="_blank"
                                                   style="color:var(--primary);">
                                                    <i class="fab fa-whatsapp"></i> <?= htmlspecialchars($b['whatsapp']) ?>
                                                </a>
                                            </td>
                                            <td>
                                                <?php if($b['birth_day'] == $today_day): ?>
                                                    <span class="badge badge-green">Birthday Today! 🎉</span>
                                                <?php elseif($b['birth_day'] > $today_day): ?>
                                                    <span class="badge" style="background:#d1ecf1; color:#0c5460;">
                                                        In <?= $b['birth_day'] - $today_day ?> day(s)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge" style="background:#f8d7da; color:#721c24;">Passed</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="https://wa.me/<?= formatWA($b['whatsapp']) ?>?text=<?= urlencode('Hello ' . $b['full_name'] . '! 🎂 Happy Birthday from all of us at D-WOL Consulting Limited! We wish you a wonderful day! 🎉🥳') ?>"
                                                   target="_blank"
                                                   class="btn-sm btn-green-sm">
                                                    <i class="fab fa-whatsapp"></i> Wish
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div style="text-align:center; padding:40px; color:var(--text-grey);">
                                <div style="font-size:50px; margin-bottom:15px;">📅</div>
                                <p>No customer birthdays this month.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB: Upcoming -->
                <div class="tab-content" id="tab-upcoming">
                    <div class="dash-card">
                        <h3>
                            <i class="fas fa-clock" style="color:var(--primary);"></i>
                            Upcoming Birthdays This Month 🎁
                        </h3>
                        <?php if($upcoming && $upcoming->num_rows > 0): ?>
                            <div class="birthday-grid">
                                <?php while($b = $upcoming->fetch_assoc()): ?>
                                    <div class="birthday-card <?= $b['days_away'] == 0 ? 'today' : '' ?>">
                                        <div class="birthday-emoji">
                                            <?= $b['days_away'] == 0 ? '🎂' : '🎁' ?>
                                        </div>
                                        <div class="birthday-avatar">
                                            <?= strtoupper(substr($b['full_name'], 0, 1)) ?>
                                        </div>
                                        <div class="birthday-info">
                                            <h4><?= htmlspecialchars($b['full_name']) ?></h4>
                                            <p><?= htmlspecialchars($b['email']) ?></p>
                                            <p style="color:var(--primary); font-weight:600;">
                                                <?= $months[$b['birth_month']] ?> <?= $b['birth_day'] ?>
                                            </p>
                                            <?php if($b['days_away'] == 0): ?>
                                                <span class="badge" style="background:var(--primary); color:var(--navy);">TODAY! 🎂</span>
                                            <?php else: ?>
                                                <span class="badge badge-blue">In <?= $b['days_away'] ?> day(s)</span>
                                            <?php endif; ?>
                                        </div>
                                        <a href="https://wa.me/<?= formatWA($b['whatsapp']) ?>?text=<?= urlencode('Hello ' . $b['full_name'] . '! 🎂 Happy Birthday from all of us at D-WOL Consulting Limited! 🎉') ?>"
                                           target="_blank"
                                           class="btn-sm btn-green-sm"
                                           style="margin-top:10px; display:block; text-align:center;">
                                            <i class="fab fa-whatsapp"></i> Send Wishes
                                        </a>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div style="text-align:center; padding:40px; color:var(--text-grey);">
                                <div style="font-size:50px; margin-bottom:15px;">🎁</div>
                                <p>No upcoming birthdays this month.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </section>
        <?php include '../includes/footer.php'; ?>
    </div>
</div>