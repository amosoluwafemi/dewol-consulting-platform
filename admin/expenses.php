<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: " . SITE_URL . "/auth/login.php");
    exit();
}

// Filters
$filter_month = isset($_GET['month'])      ? $conn->real_escape_string($_GET['month'])      : date('Y-m');
$filter_sub   = isset($_GET['subsidiary']) ? $conn->real_escape_string($_GET['subsidiary']) : 'all';

$where = "WHERE 1=1";
if ($filter_month) $where .= " AND DATE_FORMAT(e.expense_date, '%Y-%m') = '$filter_month'";
if ($filter_sub !== 'all') $where .= " AND e.subsidiary = '$filter_sub'";

// Fetch all expenses
$expenses = $conn->query("
    SELECT e.*, u.full_name, u.whatsapp
    FROM daily_expenses e
    JOIN users u ON u.id = e.manager_id
    $where
    ORDER BY e.expense_date DESC, e.created_at DESC
");

// Total per subsidiary this month
$sub_totals = $conn->query("
    SELECT subsidiary, SUM(amount) as total
    FROM daily_expenses
    WHERE DATE_FORMAT(expense_date, '%Y-%m') = '$filter_month'
    GROUP BY subsidiary
");

// Grand total
$grand_total = $conn->query("
    SELECT SUM(amount) as total FROM daily_expenses
    WHERE DATE_FORMAT(expense_date, '%Y-%m') = '$filter_month'
")->fetch_assoc()['total'] ?? 0;

$page_title = 'All Expenses — Superadmin';
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <div class="dashboard-header">
                    <div>
                        <h2><i class="fas fa-receipt"></i> All Manager Expenses</h2>
                        <p>View and monitor daily expenses recorded by all managers.</p>
                    </div>
                    <a href="<?= SITE_URL ?>/admin/" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Admin
                    </a>
                </div>

                <!-- Subsidiary Totals -->
                <div class="dashboard-stats" style="margin-bottom:25px;">
                    <?php
                    $sub_totals->data_seek(0);
                    $sub_icons = [
                        'homes'      => '🏠',
                        'water'      => '💧',
                        'fanzone'    => '🍽️',
                        'realestate' => '🏢'
                    ];
                    while ($st = $sub_totals->fetch_assoc()):
                    ?>
                        <div class="dash-stat">
                            <span style="font-size:30px;"><?= $sub_icons[$st['subsidiary']] ?? '📦' ?></span>
                            <div>
                                <h3>₦<?= number_format($st['total'], 0) ?></h3>
                                <p><?= ucfirst($st['subsidiary']) ?></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                    <div class="dash-stat" style="border-bottom-color:#dc3545;">
                        <i class="fas fa-coins" style="color:#dc3545;"></i>
                        <div>
                            <h3 style="background:linear-gradient(135deg,#dc3545,#ff6a00); -webkit-background-clip:text; -webkit-text-fill-color:transparent;">
                                ₦<?= number_format($grand_total, 0) ?>
                            </h3>
                            <p>Total Expenses</p>
                        </div>
                    </div>
                </div>

                <!-- Filter -->
                <div class="dash-card" style="margin-bottom:25px;">
                    <form method="GET" action="" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
                        <div class="form-group" style="margin:0;">
                            <input type="month" name="month" value="<?= $filter_month ?>"
                                style="padding:10px 15px; border:2px solid var(--grey); border-radius:8px; font-family:'Poppins',sans-serif;">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <select name="subsidiary"
                                style="padding:10px 15px; border:2px solid var(--grey); border-radius:8px; font-family:'Poppins',sans-serif;">
                                <option value="all" <?= $filter_sub === 'all'        ? 'selected' : '' ?>>All Subsidiaries</option>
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
                </div>

                <!-- Expenses Grid -->
                <div class="dash-card">
                    <h3><i class="fas fa-list"></i> Expense Records</h3>
                    <?php if ($expenses->num_rows > 0): ?>
                        <div class="expenses-grid">
                            <?php while ($e = $expenses->fetch_assoc()):
                                $category_icons = [
                                    'supplies'    => '🛒',
                                    'utilities'   => '💡',
                                    'maintenance' => '🔧',
                                    'salary'      => '👤',
                                    'transport'   => '🚗',
                                    'food'        => '🍽️',
                                    'other'       => '📦'
                                ];
                                $icon = $category_icons[$e['category']] ?? '📦';
                                $sub_icons2 = [
                                    'homes'      => '🏠',
                                    'water'      => '💧',
                                    'fanzone'    => '🍽️',
                                    'realestate' => '🏢'
                                ];
                            ?>
                                <div class="expense-card">
                                    <div class="expense-header">
                                        <div class="expense-icon"><?= $icon ?></div>
                                        <div class="expense-title">
                                            <h4><?= htmlspecialchars($e['title']) ?></h4>
                                            <p>
                                                <?= date('d M Y', strtotime($e['expense_date'])) ?> ·
                                                <?= ucfirst($e['category']) ?> ·
                                                <span style="color:var(--green);">
                                                    <?= $sub_icons2[$e['subsidiary']] ?? '' ?> <?= ucfirst($e['subsidiary']) ?>
                                                </span>
                                            </p>
                                            <p style="font-size:12px; color:var(--text-grey);">
                                                By: <strong><?= htmlspecialchars($e['full_name']) ?></strong>
                                            </p>
                                        </div>
                                        <div class="expense-amount">
                                            ₦<?= number_format($e['amount'], 0) ?>
                                        </div>
                                    </div>

                                    <?php if (!empty($e['description'])): ?>
                                        <p class="expense-desc"><?= htmlspecialchars($e['description']) ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($e['receipt_image'])): ?>
                                        <div class="expense-receipt">
                                            <img src="<?= SITE_URL ?>/assets/images/expenses/<?= htmlspecialchars($e['receipt_image']) ?>"
                                                alt="Receipt"
                                                onclick="openReceiptModal('<?= SITE_URL ?>/assets/images/expenses/<?= htmlspecialchars($e['receipt_image']) ?>')"
                                                style="cursor:pointer;">
                                            <small><i class="fas fa-search-plus"></i> Click to enlarge</small>
                                        </div>
                                    <?php endif; ?>

                                    <div class="expense-footer">
                                        <small style="color:var(--text-grey);">
                                            <i class="fas fa-clock"></i>
                                            <?= date('d M Y, h:i A', strtotime($e['created_at'])) ?>
                                        </small>
                                        <a href="https://wa.me/<?= $e['whatsapp'] ?>" target="_blank" class="btn-sm btn-green-sm">
                                            <i class="fab fa-whatsapp"></i> Contact Manager
                                        </a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align:center; padding:40px; color:var(--text-grey);">
                            <i class="fas fa-receipt" style="font-size:40px; margin-bottom:15px; display:block; opacity:0.3;"></i>
                            No expenses recorded for this period.
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </section>

        <!-- Receipt Image Modal -->
        <div class="confirm-overlay" id="receiptModal" onclick="closeReceiptModal()">
            <div style="max-width:90vw; max-height:90vh; position:relative;">
                <img id="receiptModalImg" src="" alt="Receipt"
                    style="max-width:90vw; max-height:85vh; border-radius:12px; box-shadow:0 20px 60px rgba(0,0,0,0.5);">
                <button onclick="closeReceiptModal()"
                    style="position:absolute; top:-15px; right:-15px; width:35px; height:35px; border-radius:50%; background:#dc3545; color:white; border:none; font-size:18px; cursor:pointer;">
                    ×
                </button>
            </div>
        </div>

        <?php include '../includes/footer.php'; ?>
    </div><!-- end dashboard-main -->
</div><!-- end dashboard-layout -->