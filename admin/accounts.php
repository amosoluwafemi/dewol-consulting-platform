<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only superadmin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: " . SITE_URL . "/auth/login.php");
    exit();
}

$success = '';
$error   = '';

// Handle UPDATE account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_account'])) {
    $id         = (int)$_POST['account_id'];
    $bank       = $conn->real_escape_string(trim($_POST['bank_name']));
    $acc_name   = $conn->real_escape_string(trim($_POST['account_name']));
    $acc_number = $conn->real_escape_string(trim($_POST['account_number']));
    $subsidiary = $conn->real_escape_string($_POST['subsidiary']);
    $is_active  = (int)$_POST['is_active'];

    if (empty($bank) || empty($acc_name) || empty($acc_number)) {
        $error = "Please fill in all fields.";
    } else {
        $sql = "UPDATE payment_accounts SET 
                    bank_name      = '$bank',
                    account_name   = '$acc_name',
                    account_number = '$acc_number',
                    subsidiary     = '$subsidiary',
                    is_active      = $is_active
                WHERE id = $id";

        if ($conn->query($sql)) {
            $success = "Account updated successfully!";
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}

// Handle ADD new account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_account'])) {
    $bank       = $conn->real_escape_string(trim($_POST['bank_name']));
    $acc_name   = $conn->real_escape_string(trim($_POST['account_name']));
    $acc_number = $conn->real_escape_string(trim($_POST['account_number']));
    $subsidiary = $conn->real_escape_string($_POST['subsidiary']);

    if (empty($bank) || empty($acc_name) || empty($acc_number)) {
        $error = "Please fill in all fields.";
    } else {
        $sql = "INSERT INTO payment_accounts (subsidiary, bank_name, account_name, account_number, is_active)
                VALUES ('$subsidiary', '$bank', '$acc_name', '$acc_number', 1)";

        if ($conn->query($sql)) {
            $success = "New account added successfully!";
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}

// Handle DELETE account
if (isset($_GET['delete_account'])) {
    $id = (int)$_GET['delete_account'];
    $conn->query("DELETE FROM payment_accounts WHERE id = $id");
    $success = "Account deleted.";
}

// Handle TOGGLE account status
if (isset($_GET['toggle_account'])) {
    $id     = (int)$_GET['toggle_account'];
    $status = (int)$_GET['status'];
    $conn->query("UPDATE payment_accounts SET is_active = $status WHERE id = $id");
    header("Location: accounts.php");
    exit();
}

// Fetch all accounts grouped by subsidiary
$accounts = $conn->query("SELECT * FROM payment_accounts ORDER BY subsidiary ASC, id ASC");

$page_title = 'Manage Payment Accounts';
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <section class="dashboard-section">
                    <div class="container">

                        <div class="dashboard-header">
                            <div>
                                <h2><i class="fas fa-university"></i> Payment Accounts Manager</h2>
                                <p>Edit, add or deactivate payment accounts for all subsidiaries.</p>
                            </div>
                            <a href="<?= SITE_URL ?>/admin/" class="btn btn-outline">
                                <i class="fas fa-arrow-left"></i> Back to Admin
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
                            <button class="tab-btn active" onclick="showTab('all-accounts')">
                                <i class="fas fa-list"></i> All Accounts
                            </button>
                            <button class="tab-btn" onclick="showTab('add-account')">
                                <i class="fas fa-plus"></i> Add New Account
                            </button>
                        </div>

                        <!-- TAB: All Accounts -->
                        <div class="tab-content active" id="tab-all-accounts">
                            <div class="dash-card">
                                <h3><i class="fas fa-university"></i> All Payment Accounts</h3>
                                <div class="table-wrap">
                                    <table class="dash-table">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Subsidiary</th>
                                                <th>Bank Name</th>
                                                <th>Account Name</th>
                                                <th>Account Number</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($accounts->num_rows > 0): ?>
                                                <?php $i = 1;
                                                while ($a = $accounts->fetch_assoc()): ?>
                                                    <tr id="row-<?= $a['id'] ?>">
                                                        <td><?= $i++ ?></td>
                                                        <td><span class="badge badge-blue"><?= ucfirst($a['subsidiary']) ?></span></td>
                                                        <td>
                                                            <!-- Inline editable -->
                                                            <span class="view-mode-<?= $a['id'] ?>"><?= htmlspecialchars($a['bank_name']) ?></span>
                                                            <input type="text" class="edit-mode-<?= $a['id'] ?> inline-edit"
                                                                value="<?= htmlspecialchars($a['bank_name']) ?>"
                                                                name="bank_name_<?= $a['id'] ?>"
                                                                style="display:none;">
                                                        </td>
                                                        <td>
                                                            <span class="view-mode-<?= $a['id'] ?>"><?= htmlspecialchars($a['account_name']) ?></span>
                                                            <input type="text" class="edit-mode-<?= $a['id'] ?> inline-edit"
                                                                value="<?= htmlspecialchars($a['account_name']) ?>"
                                                                name="acc_name_<?= $a['id'] ?>"
                                                                style="display:none;">
                                                        </td>
                                                        <td>
                                                            <strong>
                                                                <span class="view-mode-<?= $a['id'] ?>"><?= htmlspecialchars($a['account_number']) ?></span>
                                                            </strong>
                                                            <input type="text" class="edit-mode-<?= $a['id'] ?> inline-edit"
                                                                value="<?= htmlspecialchars($a['account_number']) ?>"
                                                                name="acc_number_<?= $a['id'] ?>"
                                                                style="display:none;">
                                                        </td>
                                                        <td>
                                                            <?php if ($a['is_active']): ?>
                                                                <span class="badge badge-green">Active</span>
                                                            <?php else: ?>
                                                                <span class="badge badge-red">Inactive</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <div style="display:flex; gap:5px; flex-wrap:wrap; align-items:center;">

                                                                <!-- Edit Button -->
                                                                <button class="btn-sm btn-green-sm view-mode-<?= $a['id'] ?>"
                                                                    onclick="enableEdit(<?= $a['id'] ?>)">
                                                                    <i class="fas fa-edit"></i> Edit
                                                                </button>

                                                                <!-- Save Button (hidden until edit mode) -->
                                                                <form method="POST" style="display:inline;" id="save-form-<?= $a['id'] ?>">
                                                                    <input type="hidden" name="account_id" value="<?= $a['id'] ?>">
                                                                    <input type="hidden" name="subsidiary" value="<?= $a['subsidiary'] ?>">
                                                                    <input type="hidden" name="is_active" value="<?= $a['is_active'] ?>">
                                                                    <input type="hidden" name="bank_name" id="save-bank-<?= $a['id'] ?>">
                                                                    <input type="hidden" name="account_name" id="save-accname-<?= $a['id'] ?>">
                                                                    <input type="hidden" name="account_number" id="save-accnum-<?= $a['id'] ?>">
                                                                    <button type="submit" name="update_account"
                                                                        class="btn-sm btn-green-sm edit-mode-<?= $a['id'] ?>"
                                                                        style="display:none; background:var(--green); color:white;"
                                                                        onclick="prepareSubmit(<?= $a['id'] ?>)">
                                                                        <i class="fas fa-save"></i> Save
                                                                    </button>
                                                                </form>

                                                                <!-- Cancel Button -->
                                                                <button class="btn-sm edit-mode-<?= $a['id'] ?>"
                                                                    style="display:none; background:var(--grey-light); color:var(--text-dark); border:1px solid var(--grey);"
                                                                    onclick="cancelEdit(<?= $a['id'] ?>)">
                                                                    <i class="fas fa-times"></i> Cancel
                                                                </button>

                                                                <!-- Toggle Active -->
                                                                <?php if ($a['is_active']): ?>
                                                                    <a href="?toggle_account=<?= $a['id'] ?>&status=0"
                                                                        class="btn-sm btn-red view-mode-<?= $a['id'] ?>">
                                                                        <i class="fas fa-eye-slash"></i> Deactivate
                                                                    </a>
                                                                <?php else: ?>
                                                                    <a href="?toggle_account=<?= $a['id'] ?>&status=1"
                                                                        class="btn-sm btn-green-sm view-mode-<?= $a['id'] ?>">
                                                                        <i class="fas fa-eye"></i> Activate
                                                                    </a>
                                                                <?php endif; ?>

                                                                <!-- Delete -->
                                                                <a href="?delete_account=<?= $a['id'] ?>"
                                                                    class="btn-sm btn-red view-mode-<?= $a['id'] ?>"
                                                                    id="del-<?= $a['id'] ?>">
                                                                    <i class="fas fa-trash"></i>
                                                                </a>

                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="7" style="text-align:center; color:var(--text-grey); padding:30px;">
                                                        No payment accounts found.
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- TAB: Add Account -->
                        <div class="tab-content" id="tab-add-account">
                            <div class="dash-card" style="max-width:550px;">
                                <h3><i class="fas fa-plus"></i> Add New Payment Account</h3>
                                <form method="POST" action="">
                                    <div class="form-group">
                                        <label><i class="fas fa-building"></i> Subsidiary</label>
                                        <select name="subsidiary" required>
                                            <option value="homes">D-Wol Homes</option>
                                            <option value="water">D-Wol Table Water</option>
                                            <option value="fanzone">Fanzone Spot & Lounge</option>
                                            <option value="realestate">D-Wol Real Estate</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label><i class="fas fa-university"></i> Bank Name</label>
                                        <input type="text" name="bank_name" placeholder="e.g. First Bank" required>
                                    </div>
                                    <div class="form-group">
                                        <label><i class="fas fa-user"></i> Account Name</label>
                                        <input type="text" name="account_name" placeholder="e.g. D-Wol Homes" required>
                                    </div>
                                    <div class="form-group">
                                        <label><i class="fas fa-hashtag"></i> Account Number</label>
                                        <input type="text" name="account_number"
                                            placeholder="e.g. 1234567890"
                                            maxlength="10" required>
                                    </div>
                                    <button type="submit" name="add_account" class="btn btn-green" style="width:100%; padding:14px;">
                                        <i class="fas fa-plus"></i> Add Account
                                    </button>
                                </form>
                            </div>
                        </div>

                    </div>
                </section>
                <?php include '../includes/footer.php'; ?>
            </div><!-- end dashboard-main -->
    </div><!-- end dashboard-layout -->