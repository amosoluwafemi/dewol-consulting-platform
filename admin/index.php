<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only superadmin can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: " . SITE_URL . "/auth/login.php");
    exit();
}

// ===== HANDLE ADD MANAGER =====
$success = '';
$error   = '';

if (isset($_POST['add_manager'])) {
    $full_name  = trim($conn->real_escape_string($_POST['full_name']));
    $email      = trim($conn->real_escape_string($_POST['email']));
    $phone      = trim($conn->real_escape_string($_POST['phone']));
    $whatsapp   = trim($conn->real_escape_string($_POST['whatsapp']));
    $subsidiary = trim($conn->real_escape_string($_POST['subsidiary']));
    $password   = $_POST['password'];

    if (empty($full_name) || empty($email) || empty($phone) || empty($subsidiary) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
        if ($check->num_rows > 0) {
            $error = "A user with this email already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users 
                        (full_name, email, phone, whatsapp, password, role, subsidiary, is_active)
                    VALUES 
                        ('$full_name', '$email', '$phone', '$whatsapp', '$hashed', 'manager', '$subsidiary', 1)";
            if ($conn->query($sql)) {
                $success = "Manager added successfully!";
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

// ===== HANDLE TOGGLE MANAGER STATUS =====
if (isset($_GET['toggle_user'])) {
    $uid        = (int)$_GET['toggle_user'];
    $new_status = (int)$_GET['status'];
    $conn->query("UPDATE users SET is_active = $new_status WHERE id = $uid AND role = 'manager'");
    header("Location: " . SITE_URL . "/admin/");
    exit();
}

// ===== FETCH DATA =====
$managers  = $conn->query("SELECT * FROM users WHERE role = 'manager' ORDER BY created_at DESC");
$customers = $conn->query("SELECT * FROM users WHERE role = 'customer' ORDER BY created_at DESC");
$accounts  = $conn->query("SELECT * FROM payment_accounts ORDER BY subsidiary ASC");

// Counts
$total_managers  = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='manager'")->fetch_assoc()['c'];
$total_customers = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='customer'")->fetch_assoc()['c'];
$total_orders    = $conn->query("SELECT COUNT(*) as c FROM water_orders")->fetch_assoc()['c'];
$total_bookings  = $conn->query("SELECT COUNT(*) as c FROM fanzone_bookings")->fetch_assoc()['c'];

$page_title = 'Superadmin Panel';
?>
<?php include '../includes/header.php'; ?>

<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <!-- Dashboard Header -->
                <div class="dashboard-header">
                    <div>
                        <h2><i class="fas fa-shield-alt"></i> Superadmin Panel</h2>
                        <p>Welcome back, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> — You have full control.</p>
                    </div>
                    <a href="<?= SITE_URL ?>/auth/logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>

                <!-- Stats Cards -->
                <div class="dashboard-stats">
                    <div class="dash-stat">
                        <i class="fas fa-user-tie"></i>
                        <div>
                            <h3><?= $total_managers ?></h3>
                            <p>Managers</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-users"></i>
                        <div>
                            <h3><?= $total_customers ?></h3>
                            <p>Customers</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-tint"></i>
                        <div>
                            <h3><?= $total_orders ?></h3>
                            <p>Water Orders</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-calendar-check"></i>
                        <div>
                            <h3><?= $total_bookings ?></h3>
                            <p>Fanzone Bookings</p>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="dash-tabs">
                    <button class="tab-btn active" onclick="showTab('managers')">
                        <i class="fas fa-user-tie"></i> Managers
                    </button>
                    <button class="tab-btn" onclick="showTab('add-manager')">
                        <i class="fas fa-user-plus"></i> Add Manager
                    </button>
                    <button class="tab-btn" onclick="showTab('customers')">
                        <i class="fas fa-users"></i> Customers
                    </button>
                    <button class="tab-btn" onclick="showTab('accounts')">
                        <i class="fas fa-university"></i> Payment Accounts
                    </button>
                </div>

                <!-- TAB: Managers -->
                <div class="tab-content active" id="tab-managers">
                    <div class="dash-card">
                        <h3><i class="fas fa-user-tie"></i> All Managers</h3>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
                        <?php endif; ?>
                        <div class="table-wrap">
                            <table class="dash-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Full Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>WhatsApp</th>
                                        <th>Subsidiary</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($managers->num_rows > 0): ?>
                                        <?php $i = 1;
                                        while ($m = $managers->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $i++ ?></td>
                                                <td><?= htmlspecialchars($m['full_name']) ?></td>
                                                <td><?= htmlspecialchars($m['email']) ?></td>
                                                <td><?= htmlspecialchars($m['phone']) ?></td>
                                                <td>
                                                    <a href="https://wa.me/<?= $m['whatsapp'] ?>" target="_blank" style="color:var(--green);">
                                                        <i class="fab fa-whatsapp"></i> <?= $m['whatsapp'] ?>
                                                    </a>
                                                </td>
                                                <td><span class="badge badge-blue"><?= ucfirst($m['subsidiary']) ?></span></td>
                                                <td>
                                                    <?php if ($m['is_active'] == 1): ?>
                                                        <span class="badge badge-green">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-red">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($m['is_active'] == 1): ?>
                                                        <a href="?toggle_user=<?= $m['id'] ?>&status=0"
                                                            class="btn-sm btn-red"
                                                            onclick="return confirm('Deactivate this manager? They will not be able to login.')">
                                                            <i class="fas fa-ban"></i> Deactivate
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="?toggle_user=<?= $m['id'] ?>&status=1"
                                                            class="btn-sm btn-green-sm">
                                                            <i class="fas fa-check"></i> Activate
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" style="text-align:center; color:var(--text-grey); padding:30px;">
                                                No managers added yet. Use the "Add Manager" tab to add one.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB: Add Manager -->
                <div class="tab-content" id="tab-add-manager">
                    <div class="dash-card" style="max-width:600px;">
                        <h3><i class="fas fa-user-plus"></i> Add New Manager</h3>
                        <p style="color:var(--text-grey); margin-bottom:25px; font-size:14px;">
                            Managers are assigned to a specific subsidiary.
                            They cannot self-register — only you can add them here.
                        </p>

                        <form method="POST" action="">
                            <div class="form-group">
                                <label><i class="fas fa-user"></i> Full Name</label>
                                <input type="text" name="full_name" placeholder="Manager's full name" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-envelope"></i> Email Address</label>
                                <input type="email" name="email" placeholder="Manager's email" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label><i class="fas fa-phone"></i> Phone Number</label>
                                    <input type="tel" name="phone" placeholder="e.g. 08012345678" required>
                                </div>
                                <div class="form-group">
                                    <label><i class="fab fa-whatsapp"></i> WhatsApp Number</label>
                                    <input type="tel" name="whatsapp" placeholder="e.g. 08012345678" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-building"></i> Assign to Subsidiary</label>
                                <select name="subsidiary" required>
                                    <option value="">-- Select Subsidiary --</option>
                                    <option value="homes">D-Wol Homes</option>
                                    <option value="water">D-Wol Table Water</option>
                                    <option value="fanzone">Fanzone Spot & Lounge</option>
                                    <option value="realestate">D-Wol Real Estate</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-lock"></i> Temporary Password</label>
                                <div class="password-wrap">
                                    <input type="password" name="password"
                                        placeholder="Set a temporary password"
                                        id="mgr-password" required>
                                    <span onclick="togglePassword('mgr-password')" class="eye-icon">
                                        <i class="fas fa-eye" id="mgr-password-eye"></i>
                                    </span>
                                </div>
                            </div>
                            <button type="submit" name="add_manager" class="btn btn-green" style="width:100%; padding:14px;">
                                <i class="fas fa-user-plus"></i> Add Manager
                            </button>
                        </form>
                    </div>
                </div>

                <!-- TAB: Customers -->
                <div class="tab-content" id="tab-customers">
                    <div class="dash-card">
                        <h3><i class="fas fa-users"></i> All Registered Customers</h3>
                        <div class="table-wrap">
                            <table class="dash-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Full Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>WhatsApp</th>
                                        <th>Joined</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($customers->num_rows > 0): ?>
                                        <?php $i = 1;
                                        while ($c = $customers->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $i++ ?></td>
                                                <td><?= htmlspecialchars($c['full_name']) ?></td>
                                                <td><?= htmlspecialchars($c['email']) ?></td>
                                                <td><?= htmlspecialchars($c['phone']) ?></td>
                                                <td>
                                                    <a href="https://wa.me/<?= $c['whatsapp'] ?>" target="_blank" style="color:var(--green);">
                                                        <i class="fab fa-whatsapp"></i> <?= $c['whatsapp'] ?>
                                                    </a>
                                                </td>
                                                <td><?= date('d M Y', strtotime($c['created_at'])) ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" style="text-align:center; color:var(--text-grey); padding:30px;">
                                                No customers registered yet.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB: Payment Accounts -->
                <div class="tab-content" id="tab-accounts">
                    <div class="dash-card">
                        <h3><i class="fas fa-university"></i> Payment Accounts</h3>
                        <p style="color:var(--text-grey); margin-bottom:20px; font-size:14px;">
                            These are the bank accounts displayed to customers for payment.
                        </p>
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
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($accounts->num_rows > 0): ?>
                                        <?php $i = 1;
                                        while ($a = $accounts->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $i++ ?></td>
                                                <td><span class="badge badge-blue"><?= ucfirst($a['subsidiary']) ?></span></td>
                                                <td><?= htmlspecialchars($a['bank_name']) ?></td>
                                                <td><?= htmlspecialchars($a['account_name']) ?></td>
                                                <td><strong><?= htmlspecialchars($a['account_number']) ?></strong></td>
                                                <td>
                                                    <?php if ($a['is_active'] == 1): ?>
                                                        <span class="badge badge-green">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-red">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        </section>
    </div><!-- end dashboard-main -->
</div><!-- end dashboard-layout -->

<?php include '../includes/footer.php'; ?>