<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only managers or superadmin
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] !== 'superadmin' && $_SESSION['role'] !== 'manager')
) {
    header("Location: " . SITE_URL . "/auth/login.php");
    exit();
}

$manager_id = $_SESSION['user_id'];
$subsidiary = $_SESSION['subsidiary'] ?? 'all';
$success    = '';
$error      = '';

// Handle add expense
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_expense'])) {
    $title       = $conn->real_escape_string(trim($_POST['title']));
    $description = $conn->real_escape_string(trim($_POST['description']));
    $amount      = (float)$_POST['amount'];
    $category    = $conn->real_escape_string($_POST['category']);
    $date        = $conn->real_escape_string($_POST['expense_date']);
    $receipt     = '';

    // Handle image upload
    if (!empty($_FILES['receipt_image']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext     = strtolower(pathinfo($_FILES['receipt_image']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $error = "Only JPG, PNG, GIF and WEBP images are allowed.";
        } elseif ($_FILES['receipt_image']['size'] > 5000000) {
            $error = "Image must be less than 5MB.";
        } else {
            $receipt    = 'expense_' . time() . '.' . $ext;
            $upload_dir = '../assets/images/expenses/';

            // Create directory if not exists
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

            move_uploaded_file($_FILES['receipt_image']['tmp_name'], $upload_dir . $receipt);
        }
    }

    if (!$error) {
        if (empty($title) || $amount < 1 || empty($date)) {
            $error = "Please fill in all required fields.";
        } else {
            $sub = $conn->real_escape_string($subsidiary);
            $sql = "INSERT INTO daily_expenses
                        (manager_id, subsidiary, expense_date, title, description, amount, category, receipt_image)
                    VALUES
                        ($manager_id, '$sub', '$date', '$title', '$description', $amount, '$category', '$receipt')";

            if ($conn->query($sql)) {
                $success = "Expense recorded successfully!";
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

// Handle delete expense
if (isset($_GET['delete_expense'])) {
    $eid     = (int)$_GET['delete_expense'];
    $expense = $conn->query("SELECT receipt_image FROM daily_expenses WHERE id=$eid AND manager_id=$manager_id")->fetch_assoc();

    if ($expense && !empty($expense['receipt_image'])) {
        @unlink('../assets/images/expenses/' . $expense['receipt_image']);
    }

    $conn->query("DELETE FROM daily_expenses WHERE id=$eid AND manager_id=$manager_id");
    header("Location: expenses.php");
    exit();
}

// Fetch expenses
$filter_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m');
$where       = "WHERE manager_id = $manager_id";
if ($filter_date) $where .= " AND DATE_FORMAT(expense_date, '%Y-%m') = '$filter_date'";

$expenses = $conn->query("SELECT * FROM daily_expenses $where ORDER BY expense_date DESC, created_at DESC");

// Total this month
$total_month = $conn->query("
    SELECT SUM(amount) as total FROM daily_expenses
    WHERE manager_id=$manager_id
    AND DATE_FORMAT(expense_date, '%Y-%m') = '" . date('Y-m') . "'
")->fetch_assoc()['total'] ?? 0;

// Total all time
$total_all = $conn->query("
    SELECT SUM(amount) as total FROM daily_expenses
    WHERE manager_id=$manager_id
")->fetch_assoc()['total'] ?? 0;

$page_title = 'Daily Expenses';
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <div class="dashboard-header">
                    <div>
                        <h2><i class="fas fa-receipt"></i> Daily Expenses</h2>
                        <p>Document and track all daily expenses for <?= ucfirst($subsidiary) ?>.</p>
                    </div>
                    <a href="javascript:history.back()" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>

                <!-- Stats -->
                <div class="dashboard-stats">
                    <div class="dash-stat">
                        <i class="fas fa-calendar-day" style="color:#ffc107;"></i>
                        <div>
                            <h3>₦<?= number_format($total_month, 0) ?></h3>
                            <p>This Month</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-coins"></i>
                        <div>
                            <h3>₦<?= number_format($total_all, 0) ?></h3>
                            <p>All Time</p>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
                <?php endif; ?>

                <!-- Tabs -->
                <div class="dash-tabs">
                    <button class="tab-btn active" onclick="showTab('add-expense')">
                        <i class="fas fa-plus"></i> Add Expense
                    </button>
                    <button class="tab-btn" onclick="showTab('view-expenses')">
                        <i class="fas fa-list"></i> View Expenses
                    </button>
                </div>

                <!-- TAB: Add Expense -->
                <div class="tab-content active" id="tab-add-expense">
                    <div class="dash-card" style="max-width:600px;">
                        <h3><i class="fas fa-plus"></i> Record New Expense</h3>
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="form-group">
                                <label><i class="fas fa-heading"></i> Expense Title</label>
                                <input type="text" name="title"
                                    placeholder="e.g. Generator fuel, Cleaning supplies"
                                    required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label><i class="fas fa-list"></i> Category</label>
                                    <select name="category" required>
                                        <option value="supplies">🛒 Supplies</option>
                                        <option value="utilities">💡 Utilities</option>
                                        <option value="maintenance">🔧 Maintenance</option>
                                        <option value="salary">👤 Salary</option>
                                        <option value="transport">🚗 Transport</option>
                                        <option value="food">🍽️ Food</option>
                                        <option value="other">📦 Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-calendar"></i> Date</label>
                                    <input type="date" name="expense_date"
                                        value="<?= date('Y-m-d') ?>"
                                        max="<?= date('Y-m-d') ?>"
                                        required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-tag"></i> Amount (₦)</label>
                                <input type="number" name="amount" min="1"
                                    placeholder="Enter amount in Naira"
                                    required>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-align-left"></i> Description (Optional)</label>
                                <textarea name="description" rows="3"
                                    placeholder="Additional details about this expense..."></textarea>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-camera"></i> Receipt Image (Optional)</label>
                                <input type="file" name="receipt_image"
                                    accept="image/*"
                                    onchange="previewExpenseImage(this)">
                                <small style="color:var(--text-grey); font-size:12px;">
                                    Accepted: JPG, PNG, GIF, WEBP. Max 5MB.
                                </small>
                                <!-- Image Preview -->
                                <div id="imagePreview" style="display:none; margin-top:10px;">
                                    <img id="previewImg" src="" alt="Receipt Preview"
                                        style="max-width:100%; max-height:200px; border-radius:8px; border:2px solid var(--green);">
                                </div>
                            </div>
                            <button type="submit" name="add_expense" class="btn btn-green" style="width:100%; padding:14px;">
                                <i class="fas fa-save"></i> Save Expense
                            </button>
                        </form>
                    </div>
                </div>

                <!-- TAB: View Expenses -->
                <div class="tab-content" id="tab-view-expenses">
                    <div class="dash-card">
                        <h3><i class="fas fa-list"></i> Expense Records</h3>

                        <!-- Filter -->
                        <form method="GET" action="" style="display:flex; gap:15px; margin-bottom:25px; flex-wrap:wrap; align-items:center;">
                            <input type="month" name="date" value="<?= $filter_date ?>"
                                style="padding:10px 15px; border:2px solid var(--grey); border-radius:8px; font-family:'Poppins',sans-serif;">
                            <button type="submit" class="btn btn-green" style="padding:10px 20px;">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </form>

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
                                ?>
                                    <div class="expense-card">
                                        <div class="expense-header">
                                            <div class="expense-icon"><?= $icon ?></div>
                                            <div class="expense-title">
                                                <h4><?= htmlspecialchars($e['title']) ?></h4>
                                                <p><?= date('d M Y', strtotime($e['expense_date'])) ?> · <?= ucfirst($e['category']) ?></p>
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
                                                Added <?= date('d M Y, h:i A', strtotime($e['created_at'])) ?>
                                            </small>
                                            <a href="?delete_expense=<?= $e['id'] ?>"
                                                class="btn-sm btn-red"
                                                id="del-exp-<?= $e['id'] ?>">
                                                <i class="fas fa-trash"></i> Delete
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

            </div>
        </section>

        <!-- Receipt Image Modal -->
        <div class="confirm-overlay" id="receiptModal" onclick="closeReceiptModal()">
            <div style="max-width:90vw; max-height:90vh; position:relative;">
                <img id="receiptModalImg" src="" alt="Receipt"
                    style="max-width:90vw; max-height:85vh; border-radius:12px; box-shadow:0 20px 60px rgba(0,0,0,0.5);">
                <button onclick="closeReceiptModal()"
                    style="position:absolute; top:-15px; right:-15px; width:35px; height:35px; border-radius:50%; background:#dc3545; color:white; border:none; font-size:18px; cursor:pointer; display:flex; align-items:center; justify-content:center;">
                    ×
                </button>
            </div>
        </div>

        <?php include '../includes/footer.php'; ?>
    </div><!-- end dashboard-main -->
</div><!-- end dashboard-layout -->