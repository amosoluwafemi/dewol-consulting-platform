<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: " . SITE_URL . "/auth/login.php");
    exit();
}

// Date filter
$filter_month = isset($_GET['month']) ? $conn->real_escape_string($_GET['month']) : date('Y-m');
$filter_sub   = isset($_GET['subsidiary']) ? $conn->real_escape_string($_GET['subsidiary']) : 'all';

// Build query
$where = "WHERE 1=1";
if ($filter_month) $where .= " AND DATE_FORMAT(l.created_at, '%Y-%m') = '$filter_month'";
if ($filter_sub !== 'all') $where .= " AND l.subsidiary = '$filter_sub'";

// Fetch all customer activities
$activities = $conn->query("
    SELECT l.*, u.full_name, u.email, u.whatsapp, u.phone
    FROM customer_activity_log l
    JOIN users u ON u.id = l.customer_id
    $where
    ORDER BY l.created_at DESC
");

// Fetch top customers this month
$top_monthly = $conn->query("
    SELECT u.full_name, u.email, u.whatsapp, u.phone,
           COUNT(l.id) as total_actions,
           SUM(l.amount) as total_spent,
           GROUP_CONCAT(DISTINCT l.subsidiary) as subsidiaries
    FROM customer_activity_log l
    JOIN users u ON u.id = l.customer_id
    WHERE DATE_FORMAT(l.created_at, '%Y-%m') = '" . date('Y-m') . "'
    GROUP BY l.customer_id
    ORDER BY total_actions DESC
    LIMIT 10
");

// Fetch top customers all time
$top_alltime = $conn->query("
    SELECT u.full_name, u.email, u.whatsapp, u.phone,
           COUNT(l.id) as total_actions,
           SUM(l.amount) as total_spent,
           GROUP_CONCAT(DISTINCT l.subsidiary) as subsidiaries
    FROM customer_activity_log l
    JOIN users u ON u.id = l.customer_id
    GROUP BY l.customer_id
    ORDER BY total_actions DESC
    LIMIT 10
");

// Stats
$total_activities = $conn->query("SELECT COUNT(*) as c FROM customer_activity_log")->fetch_assoc()['c'];
$total_customers  = $conn->query("SELECT COUNT(DISTINCT customer_id) as c FROM customer_activity_log")->fetch_assoc()['c'];
$total_revenue    = $conn->query("SELECT SUM(amount) as c FROM customer_activity_log")->fetch_assoc()['c'];
$this_month       = $conn->query("SELECT COUNT(*) as c FROM customer_activity_log WHERE DATE_FORMAT(created_at, '%Y-%m') = '" . date('Y-m') . "'")->fetch_assoc()['c'];

$page_title = 'Customer Activities';
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <div class="dashboard-header">
                    <div>
                        <h2><i class="fas fa-users"></i> Customer Activities</h2>
                        <p>Track all customer actions across all subsidiaries — reward your best customers! 🏆</p>
                    </div>
                    <a href="<?= SITE_URL ?>/admin/" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Admin
                    </a>
                </div>

                <!-- Stats -->
                <div class="dashboard-stats">
                    <div class="dash-stat">
                        <i class="fas fa-bolt" style="color:#ffc107;"></i>
                        <div>
                            <h3><?= $total_activities ?></h3>
                            <p>Total Activities</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-users"></i>
                        <div>
                            <h3><?= $total_customers ?></h3>
                            <p>Active Customers</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-calendar-day"></i>
                        <div>
                            <h3><?= $this_month ?></h3>
                            <p>This Month</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-coins"></i>
                        <div>
                            <h3>₦<?= number_format($total_revenue, 0) ?></h3>
                            <p>Total Revenue</p>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="dash-tabs">
                    <button class="tab-btn active" onclick="showTab('leaderboard')">
                        <i class="fas fa-trophy"></i> Monthly Leaderboard
                    </button>
                    <button class="tab-btn" onclick="showTab('alltime')">
                        <i class="fas fa-crown"></i> All Time Top Customers
                    </button>
                    <button class="tab-btn" onclick="showTab('feed')">
                        <i class="fas fa-stream"></i> Activity Feed
                    </button>
                </div>

                <!-- TAB: Monthly Leaderboard -->
                <div class="tab-content active" id="tab-leaderboard">
                    <div class="dash-card">
                        <h3><i class="fas fa-trophy" style="color:#ffc107;"></i> Top Customers This Month — <?= date('F Y') ?></h3>
                        <p style="color:var(--text-grey); font-size:14px; margin-bottom:25px;">
                            Rank based on number of orders, bookings and reservations this month.
                        </p>
                        <?php if ($top_monthly->num_rows > 0): ?>
                            <div class="leaderboard-list">
                                <?php $rank = 1;
                                while ($c = $top_monthly->fetch_assoc()): ?>
                                    <div class="leaderboard-item <?= $rank <= 3 ? 'top-' . $rank : '' ?>">
                                        <div class="leaderboard-rank">
                                            <?php if ($rank == 1): ?>🥇
                                            <?php elseif ($rank == 2): ?>🥈
                                            <?php elseif ($rank == 3): ?>🥉
                                        <?php else: ?><span>#<?= $rank ?></span>
                                        <?php endif; ?>
                                        </div>
                                        <div class="leaderboard-avatar">
                                            <?= strtoupper(substr($c['full_name'], 0, 1)) ?>
                                        </div>
                                        <div class="leaderboard-info">
                                            <h4><?= htmlspecialchars($c['full_name']) ?></h4>
                                            <p><?= htmlspecialchars($c['email']) ?></p>
                                            <div class="leaderboard-subs">
                                                <?php foreach (explode(',', $c['subsidiaries']) as $sub): ?>
                                                    <span><?= ucfirst(trim($sub)) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <div class="leaderboard-stats">
                                            <div class="lb-stat">
                                                <h4><?= $c['total_actions'] ?></h4>
                                                <p>Activities</p>
                                            </div>
                                            <div class="lb-stat">
                                                <h4>₦<?= number_format($c['total_spent'], 0) ?></h4>
                                                <p>Spent</p>
                                            </div>
                                        </div>
                                        <div class="leaderboard-actions">
                                            <a href="https://wa.me/<?= formatWA($c['whatsapp']) ?>?text=Hello <?= urlencode($c['full_name']) ?>, Congratulations! You are one of our top customers this month at D-WOL Consulting Limited! 🎉 We really appreciate your loyalty!"
                                                target="_blank" class="btn-sm btn-green-sm">
                                                <i class="fab fa-whatsapp"></i> Reward
                                            </a>
                                        </div>
                                    </div>
                                <?php $rank++;
                                endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div style="text-align:center; padding:40px; color:var(--text-grey);">
                                <i class="fas fa-trophy" style="font-size:40px; margin-bottom:15px; display:block; opacity:0.3;"></i>
                                No customer activities recorded this month yet.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB: All Time -->
                <div class="tab-content" id="tab-alltime">
                    <div class="dash-card">
                        <h3><i class="fas fa-crown" style="color:#ffc107;"></i> All Time Top Customers</h3>
                        <p style="color:var(--text-grey); font-size:14px; margin-bottom:25px;">
                            Our most loyal customers since Dewol Consulting Limited launched!
                        </p>
                        <?php if ($top_alltime->num_rows > 0): ?>
                            <div class="leaderboard-list">
                                <?php $rank = 1;
                                while ($c = $top_alltime->fetch_assoc()): ?>
                                    <div class="leaderboard-item <?= $rank <= 3 ? 'top-' . $rank : '' ?>">
                                        <div class="leaderboard-rank">
                                            <?php if ($rank == 1): ?>🥇
                                            <?php elseif ($rank == 2): ?>🥈
                                            <?php elseif ($rank == 3): ?>🥉
                                        <?php else: ?><span>#<?= $rank ?></span>
                                        <?php endif; ?>
                                        </div>
                                        <div class="leaderboard-avatar">
                                            <?= strtoupper(substr($c['full_name'], 0, 1)) ?>
                                        </div>
                                        <div class="leaderboard-info">
                                            <h4><?= htmlspecialchars($c['full_name']) ?></h4>
                                            <p><?= htmlspecialchars($c['email']) ?></p>
                                            <div class="leaderboard-subs">
                                                <?php foreach (explode(',', $c['subsidiaries']) as $sub): ?>
                                                    <span><?= ucfirst(trim($sub)) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <div class="leaderboard-stats">
                                            <div class="lb-stat">
                                                <h4><?= $c['total_actions'] ?></h4>
                                                <p>Activities</p>
                                            </div>
                                            <div class="lb-stat">
                                                <h4>₦<?= number_format($c['total_spent'], 0) ?></h4>
                                                <p>Spent</p>
                                            </div>
                                        </div>
                                        <div class="leaderboard-actions">
                                            <a href="https://wa.me/<?= formatWA($c['whatsapp']) ?>?text=Hello <?= urlencode($c['full_name']) ?>, You are one of our most loyal customers at Dewol Consulting Limited! 🏆 Thank you for your continued patronage!"
                                                target="_blank" class="btn-sm btn-green-sm">
                                                <i class="fab fa-whatsapp"></i> Appreciate
                                            </a>
                                        </div>
                                    </div>
                                <?php $rank++;
                                endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div style="text-align:center; padding:40px; color:var(--text-grey);">
                                <i class="fas fa-crown" style="font-size:40px; margin-bottom:15px; display:block; opacity:0.3;"></i>
                                No customer activities recorded yet.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB: Activity Feed -->
                <div class="tab-content" id="tab-feed">
                    <div class="dash-card">
                        <h3><i class="fas fa-stream"></i> Full Activity Feed</h3>

                        <!-- Filter -->
                        <form method="GET" action="" style="display:flex; gap:15px; margin-bottom:25px; flex-wrap:wrap;">
                            <div class="form-group" style="margin:0;">
                                <input type="month" name="month" value="<?= $filter_month ?>"
                                    style="padding:10px 15px; border:2px solid var(--grey); border-radius:8px; font-family:'Poppins',sans-serif;">
                            </div>
                            <div class="form-group" style="margin:0;">
                                <select name="subsidiary"
                                    style="padding:10px 15px; border:2px solid var(--grey); border-radius:8px; font-family:'Poppins',sans-serif;">
                                    <option value="all" <?= $filter_sub === 'all' ? 'selected' : '' ?>>All Subsidiaries</option>
                                    <option value="homes" <?= $filter_sub === 'homes'      ? 'selected' : '' ?>>D-Wol Homes</option>
                                    <option value="water" <?= $filter_sub === 'water'      ? 'selected' : '' ?>>Table Water</option>
                                    <option value="fanzone" <?= $filter_sub === 'fanzone'    ? 'selected' : '' ?>>Fanzone</option>
                                    <option value="realestate" <?= $filter_sub === 'realestate' ? 'selected' : '' ?>>Real Estate</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-green" style="padding:10px 20px;">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </form>

                        <div class="table-wrap">
                            <table class="dash-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Customer</th>
                                        <th>WhatsApp</th>
                                        <th>Subsidiary</th>
                                        <th>Action</th>
                                        <th>Details</th>
                                        <th>Amount</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($activities->num_rows > 0): ?>
                                        <?php $i = 1;
                                        while ($a = $activities->fetch_assoc()):
                                            $icons = [
                                                'homes'      => '🏠',
                                                'water'      => '💧',
                                                'fanzone'    => '🍽️',
                                                'realestate' => '🏢'
                                            ];
                                        ?>
                                            <tr>
                                                <td><?= $i++ ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($a['full_name']) ?></strong><br>
                                                    <small><?= htmlspecialchars($a['email']) ?></small>
                                                </td>
                                                <td>
                                                    <a href="https://wa.me/<?= $a['whatsapp'] ?>" target="_blank" style="color:var(--green);">
                                                        <i class="fab fa-whatsapp"></i> <?= $a['whatsapp'] ?>
                                                    </a>
                                                </td>
                                                <td>
                                                    <span class="badge badge-blue">
                                                        <?= $icons[$a['subsidiary']] ?? '' ?> <?= ucfirst($a['subsidiary']) ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($a['action']) ?></td>
                                                <td style="font-size:12px; color:var(--text-grey); max-width:200px;">
                                                    <?= htmlspecialchars($a['details']) ?>
                                                </td>
                                                <td>
                                                    <?php if ($a['amount'] > 0): ?>
                                                        <strong style="color:var(--green);">₦<?= number_format($a['amount'], 0) ?></strong>
                                                    <?php else: ?>
                                                        <span style="color:var(--text-grey);">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= date('d M Y, h:i A', strtotime($a['created_at'])) ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" style="text-align:center; color:var(--text-grey); padding:30px;">
                                                No activities found for the selected filter.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <?php include '../includes/footer.php'; ?>
    </div><!-- end dashboard-main -->
</div><!-- end dashboard-layout -->