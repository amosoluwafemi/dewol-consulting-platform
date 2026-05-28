<?php
require_once '../includes/db.php';
require_once '../includes/log_activity.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: " . SITE_URL . "/auth/login.php");
    exit();
}

$success = '';
$error   = '';

// Handle add note
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_note'])) {
    $manager_id = (int)$_POST['manager_id'];
    $note       = $conn->real_escape_string(trim($_POST['note']));
    $note_type  = $conn->real_escape_string($_POST['note_type']);

    if (!empty($note)) {
        $conn->query("INSERT INTO manager_notes (manager_id, note, note_type) VALUES ($manager_id, '$note', '$note_type')");
        $success = "Note added successfully!";
    }
}

// Handle delete note
if (isset($_GET['delete_note'])) {
    $nid = (int)$_GET['delete_note'];
    $conn->query("DELETE FROM manager_notes WHERE id = $nid");
    header("Location: managers.php");
    exit();
}

// Fetch all managers with stats
$managers = $conn->query("SELECT * FROM users WHERE role='manager' ORDER BY subsidiary ASC");

// Fetch activity logs
$activity_log = $conn->query("
    SELECT l.*, u.full_name, u.subsidiary
    FROM manager_activity_log l
    JOIN users u ON u.id = l.manager_id
    ORDER BY l.created_at DESC
    LIMIT 50
");

$page_title = 'Manager Insights';
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <div class="dashboard-header">
                    <div>
                        <h2><i class="fas fa-user-tie"></i> Manager Insights</h2>
                        <p>Activity logs, performance scores, last seen and private notes for all managers.</p>
                    </div>
                    <a href="<?= SITE_URL ?>/admin/" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Admin
                    </a>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
                <?php endif; ?>

                <!-- Tabs -->
                <div class="dash-tabs">
                    <button class="tab-btn active" onclick="showTab('performance')">
                        <i class="fas fa-trophy"></i> Performance
                    </button>
                    <button class="tab-btn" onclick="showTab('activity')">
                        <i class="fas fa-stream"></i> Activity Feed
                    </button>
                    <button class="tab-btn" onclick="showTab('notes')">
                        <i class="fas fa-sticky-note"></i> Manager Notes
                    </button>
                </div>

                <!-- TAB: Performance & Last Seen -->
                <div class="tab-content active" id="tab-performance">
                    <div class="manager-performance-grid">
                        <?php
                        $managers->data_seek(0);
                        while ($m = $managers->fetch_assoc()):

                            // Get stats per manager
                            $sub = $m['subsidiary'];

                            // Count confirmed actions
                            $confirmed = 0;
                            $rejected  = 0;
                            $total     = 0;

                            if ($sub === 'water') {
                                $confirmed = $conn->query("SELECT COUNT(*) as c FROM water_orders WHERE payment_status='confirmed'")->fetch_assoc()['c'];
                                $rejected  = $conn->query("SELECT COUNT(*) as c FROM water_orders WHERE order_status='cancelled'")->fetch_assoc()['c'];
                                $total     = $conn->query("SELECT COUNT(*) as c FROM water_orders")->fetch_assoc()['c'];
                            } elseif ($sub === 'homes') {
                                $confirmed = $conn->query("SELECT COUNT(*) as c FROM homes_reservations WHERE payment_status='confirmed'")->fetch_assoc()['c'];
                                $rejected  = $conn->query("SELECT COUNT(*) as c FROM homes_reservations WHERE payment_status='rejected'")->fetch_assoc()['c'];
                                $total     = $conn->query("SELECT COUNT(*) as c FROM homes_reservations")->fetch_assoc()['c'];
                            } elseif ($sub === 'fanzone') {
                                $confirmed = $conn->query("SELECT COUNT(*) as c FROM fanzone_bookings WHERE booking_status='approved'")->fetch_assoc()['c'];
                                $rejected  = $conn->query("SELECT COUNT(*) as c FROM fanzone_bookings WHERE booking_status='rejected'")->fetch_assoc()['c'];
                                $total     = $conn->query("SELECT COUNT(*) as c FROM fanzone_bookings")->fetch_assoc()['c'];
                            } elseif ($sub === 'realestate') {
                                $confirmed = $conn->query("SELECT COUNT(*) as c FROM realestate_properties WHERE is_available=1 AND manager_id={$m['id']}")->fetch_assoc()['c'];
                                $total     = $conn->query("SELECT COUNT(*) as c FROM realestate_properties WHERE manager_id={$m['id']}")->fetch_assoc()['c'];
                            }

                            // Calculate performance score (0-100)
                            $score = 0;
                            if ($total > 0) {
                                $score = round(($confirmed / $total) * 100);
                            }

                            // Activity count
                            $activity_count = $conn->query("SELECT COUNT(*) as c FROM manager_activity_log WHERE manager_id={$m['id']}")->fetch_assoc()['c'];

                            // Score color
                            $score_color = $score >= 80 ? 'var(--green)' : ($score >= 50 ? '#ffc107' : '#dc3545');
                            $score_label = $score >= 80 ? 'Excellent' : ($score >= 50 ? 'Good' : 'Needs Improvement');

                            // Last seen
                            $last_seen_str = $m['last_seen'] ? timeAgo($m['last_seen']) : 'Never logged in';
                            $last_seen_color = '#dc3545';
                            if ($m['last_seen']) {
                                $diff = (time() - strtotime($m['last_seen'])) / 3600;
                                $last_seen_color = $diff < 24 ? 'var(--green)' : ($diff < 72 ? '#ffc107' : '#dc3545');
                            }

                            // Notes count
                            $notes_count = $conn->query("SELECT COUNT(*) as c FROM manager_notes WHERE manager_id={$m['id']}")->fetch_assoc()['c'];

                            // Icons per subsidiary
                            $icons = [
                                'homes'      => '🏠',
                                'water'      => '💧',
                                'fanzone'    => '🍽️',
                                'realestate' => '🏢'
                            ];
                        ?>
                            <div class="manager-perf-card">
                                <!-- Header -->
                                <div class="manager-perf-header">
                                    <div class="manager-perf-avatar">
                                        <?= strtoupper(substr($m['full_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <h3><?= htmlspecialchars($m['full_name']) ?></h3>
                                        <p><?= $icons[$sub] ?? '👤' ?> <?= ucfirst($sub) ?> Manager</p>
                                        <p style="font-size:11px; color:var(--text-grey);">
                                            <?= htmlspecialchars($m['email']) ?>
                                        </p>
                                    </div>
                                    <div class="manager-status-dot <?= $m['is_active'] ? 'active' : 'inactive' ?>"></div>
                                </div>

                                <!-- Performance Score -->
                                <div class="perf-score-wrap">
                                    <div class="perf-score-circle" style="border-color:<?= $score_color ?>;">
                                        <span style="color:<?= $score_color ?>; font-size:22px; font-weight:800;"><?= $score ?>%</span>
                                        <small style="color:var(--text-grey); font-size:10px;">Score</small>
                                    </div>
                                    <div class="perf-score-info">
                                        <div class="perf-stat">
                                            <i class="fas fa-check-circle" style="color:var(--green);"></i>
                                            <span><?= $confirmed ?> Confirmed</span>
                                        </div>
                                        <div class="perf-stat">
                                            <i class="fas fa-times-circle" style="color:#dc3545;"></i>
                                            <span><?= $rejected ?> Rejected</span>
                                        </div>
                                        <div class="perf-stat">
                                            <i class="fas fa-list" style="color:#17a2b8;"></i>
                                            <span><?= $total ?> Total</span>
                                        </div>
                                        <div class="perf-stat">
                                            <i class="fas fa-bolt" style="color:#ffc107;"></i>
                                            <span><?= $activity_count ?> Actions</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Score Bar -->
                                <div class="perf-bar-wrap">
                                    <div class="perf-bar" style="width:<?= $score ?>%; background:<?= $score_color ?>;"></div>
                                </div>
                                <div style="display:flex; justify-content:space-between; font-size:12px; margin-top:4px;">
                                    <span style="color:<?= $score_color ?>; font-weight:600;"><?= $score_label ?></span>
                                    <span style="color:var(--text-grey);"><?= $score ?>% response rate</span>
                                </div>

                                <!-- Last Seen -->
                                <div class="manager-last-seen">
                                    <i class="fas fa-clock" style="color:<?= $last_seen_color ?>;"></i>
                                    <span>Last seen: <strong style="color:<?= $last_seen_color ?>;"><?= $last_seen_str ?></strong></span>
                                    <?php if ($m['total_logins'] > 0): ?>
                                        <span style="margin-left:auto; font-size:11px; color:var(--text-grey);">
                                            <?= $m['total_logins'] ?> login(s)
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <!-- Actions -->
                                <div style="display:flex; gap:8px; margin-top:15px; flex-wrap:wrap;">
                                    <a href="https://wa.me/<?= $m['whatsapp'] ?>" target="_blank" class="btn-sm btn-green-sm">
                                        <i class="fab fa-whatsapp"></i> WhatsApp
                                    </a>
                                    <button onclick="openNoteModal(<?= $m['id'] ?>, '<?= htmlspecialchars($m['full_name']) ?>')"
                                        class="btn-sm btn-green-sm">
                                        <i class="fas fa-sticky-note"></i> Add Note
                                        <?php if ($notes_count > 0): ?>
                                            <span style="background:var(--orange-solid); color:white; border-radius:10px; padding:1px 6px; font-size:10px; margin-left:3px;"><?= $notes_count ?></span>
                                        <?php endif; ?>
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>

                <!-- TAB: Activity Feed -->
                <div class="tab-content" id="tab-activity">
                    <div class="dash-card">
                        <h3><i class="fas fa-stream"></i> Live Activity Feed</h3>
                        <p style="color:var(--text-grey); font-size:14px; margin-bottom:20px;">
                            Every action taken by all managers — most recent first.
                        </p>
                        <div class="activity-feed">
                            <?php if ($activity_log->num_rows > 0): ?>
                                <?php while ($log = $activity_log->fetch_assoc()):
                                    $icons = [
                                        'water'      => '💧',
                                        'homes'      => '🏠',
                                        'fanzone'    => '🍽️',
                                        'realestate' => '🏢'
                                    ];
                                    $icon = $icons[$log['subsidiary']] ?? '👤';
                                ?>
                                    <div class="activity-item">
                                        <div class="activity-icon"><?= $icon ?></div>
                                        <div class="activity-body">
                                            <p>
                                                <strong><?= htmlspecialchars($log['full_name']) ?></strong>
                                                — <?= htmlspecialchars($log['action']) ?>
                                                <?php if ($log['details']): ?>
                                                    <span style="color:var(--text-grey); font-size:12px;">
                                                        (<?= htmlspecialchars($log['details']) ?>)
                                                    </span>
                                                <?php endif; ?>
                                            </p>
                                            <small>
                                                <i class="fas fa-clock"></i>
                                                <?= timeAgo($log['created_at']) ?> —
                                                <?= date('d M Y, h:i A', strtotime($log['created_at'])) ?>
                                                <span class="badge badge-blue" style="margin-left:5px;">
                                                    <?= ucfirst($log['subsidiary']) ?>
                                                </span>
                                            </small>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div style="text-align:center; padding:40px; color:var(--text-grey);">
                                    <i class="fas fa-stream" style="font-size:40px; margin-bottom:15px; display:block; opacity:0.3;"></i>
                                    No activity logged yet. Actions will appear here as managers work.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- TAB: Manager Notes -->
                <div class="tab-content" id="tab-notes">
                    <div class="dash-card">
                        <h3><i class="fas fa-sticky-note"></i> Private Manager Notes</h3>
                        <p style="color:var(--text-grey); font-size:14px; margin-bottom:20px;">
                            Only visible to you (superadmin). Use for warnings, commendations or general observations.
                        </p>
                        <?php
                        $all_notes = $conn->query("
                        SELECT n.*, u.full_name, u.subsidiary
                        FROM manager_notes n
                        JOIN users u ON u.id = n.manager_id
                        ORDER BY n.created_at DESC
                    ");
                        ?>
                        <?php if ($all_notes->num_rows > 0): ?>
                            <div class="notes-grid">
                                <?php while ($note = $all_notes->fetch_assoc()):
                                    $type_colors = [
                                        'general'      => ['bg' => '#d1ecf1', 'color' => '#0c5460', 'icon' => 'fa-info-circle'],
                                        'warning'      => ['bg' => '#fff3cd', 'color' => '#856404', 'icon' => 'fa-exclamation-triangle'],
                                        'commendation' => ['bg' => '#d4edda', 'color' => '#155724', 'icon' => 'fa-star']
                                    ];
                                    $style = $type_colors[$note['note_type']];
                                ?>
                                    <div class="note-card" style="border-left-color:<?= $style['color'] ?>; background:<?= $style['bg'] ?>;">
                                        <div class="note-header">
                                            <div>
                                                <strong><?= htmlspecialchars($note['full_name']) ?></strong>
                                                <span class="badge" style="background:<?= $style['bg'] ?>; color:<?= $style['color'] ?>; border:1px solid <?= $style['color'] ?>; margin-left:8px;">
                                                    <i class="fas <?= $style['icon'] ?>"></i>
                                                    <?= ucfirst($note['note_type']) ?>
                                                </span>
                                            </div>
                                            <a href="?delete_note=<?= $note['id'] ?>" class="btn-sm btn-red" id="del-note-<?= $note['id'] ?>">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                        <p class="note-body"><?= htmlspecialchars($note['note']) ?></p>
                                        <small style="color:<?= $style['color'] ?>; opacity:0.8;">
                                            <i class="fas fa-clock"></i>
                                            <?= date('d M Y, h:i A', strtotime($note['created_at'])) ?>
                                            — <?= ucfirst($note['subsidiary']) ?>
                                        </small>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div style="text-align:center; padding:40px; color:var(--text-grey);">
                                <i class="fas fa-sticky-note" style="font-size:40px; margin-bottom:15px; display:block; opacity:0.3;"></i>
                                No notes yet. Click "Add Note" on any manager card in the Performance tab.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </section>

        <!-- Add Note Modal -->
        <div class="confirm-overlay" id="noteOverlay">
            <div class="confirm-modal" style="max-width:480px; text-align:left;">
                <h3 style="margin-bottom:5px;">
                    <i class="fas fa-sticky-note" style="color:var(--green);"></i>
                    Add Note
                </h3>
                <p id="noteManagerName" style="color:var(--text-grey); font-size:14px; margin-bottom:20px;"></p>

                <form method="POST" action="">
                    <input type="hidden" name="manager_id" id="noteManagerId">
                    <div class="form-group">
                        <label>Note Type</label>
                        <select name="note_type" required>
                            <option value="general">ℹ️ General</option>
                            <option value="warning">⚠️ Warning</option>
                            <option value="commendation">⭐ Commendation</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Your Note</label>
                        <textarea name="note" rows="4"
                            placeholder="Write your private note here..."
                            required></textarea>
                    </div>
                    <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:15px;">
                        <button type="button" class="confirm-no" onclick="closeNoteModal()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" name="add_note" class="confirm-yes" style="background:var(--green);">
                            <i class="fas fa-save"></i> Save Note
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php include '../includes/footer.php'; ?>
    </div><!-- end dashboard-main -->
</div><!-- end dashboard-layout -->