<?php
// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir  = basename(dirname($_SERVER['PHP_SELF']));
$role         = $_SESSION['role'] ?? '';
$subsidiary   = $_SESSION['subsidiary'] ?? '';
$user_name    = $_SESSION['full_name'] ?? 'User';

// Sidebar icons per subsidiary
$sub_icons = [
    'homes'      => 'fa-home',
    'water'      => 'fa-tint',
    'fanzone'    => 'fa-utensils',
    'realestate' => 'fa-building',
    'all'        => 'fa-shield-alt'
];

$sub_labels = [
    'homes'      => 'D-Wol Homes',
    'water'      => 'Table Water',
    'fanzone'    => 'Fanzone',
    'realestate' => 'Real Estate',
    'all'        => 'All Subsidiaries'
];

$role_label = $role === 'superadmin' ? 'Super Admin' : 'Manager — ' . ucfirst($subsidiary);
$user_icon  = $sub_icons[$subsidiary] ?? 'fa-user-tie';
?>

<!-- Sidebar Overlay (Mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- Mobile Toggle Button -->
<button class="sidebar-mobile-toggle" id="mobileSidebarToggle" onclick="toggleMobileSidebar()">
    <i class="fas fa-bars"></i>
</button>

<!-- ===== SIDEBAR ===== -->
<aside class="dashboard-sidebar" id="dashboardSidebar">

    <!-- Header -->
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">🏢</div>
            <div class="sidebar-brand-text">
                <h4>DEWOL</h4>
                <p>Consulting Ltd</p>
            </div>
        </div>
        <button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()" title="Collapse sidebar">
            <i class="fas fa-chevron-left" id="sidebarToggleIcon"></i>
        </button>
    </div>

    <!-- User Info -->
<div class="sidebar-user">
    <div class="sidebar-user-avatar" style="padding:0; overflow:hidden;">
        <?php
            $pic_path = '../assets/images/profiles/' . ($_SESSION['profile_pic'] ?? '');
            $pic_url  = SITE_URL . '/assets/images/profiles/' . ($_SESSION['profile_pic'] ?? '');
            $has_pic  = !empty($_SESSION['profile_pic']) && file_exists($pic_path);
        ?>
        <?php if($has_pic): ?>
            <img src="<?= $pic_url ?>" alt="Profile"
                 style="width:100%; height:100%; object-fit:cover; border-radius:8px;">
        <?php else: ?>
            <?= strtoupper(substr($user_name, 0, 1)) ?>
        <?php endif; ?>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">

        <?php if($role === 'superadmin'): ?>

        <!-- SUPERADMIN MENU -->
        <div class="sidebar-section-title">Main</div>

        <a href="<?= SITE_URL ?>/admin/"
           class="sidebar-link <?= ($current_dir === 'admin' && $current_page === 'index.php') ? 'active' : '' ?>"
           data-tooltip="Dashboard">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>

        <div class="sidebar-section-title">Managers</div>

        <a href="<?= SITE_URL ?>/admin/managers.php"
           class="sidebar-link <?= $current_page === 'managers.php' ? 'active' : '' ?>"
           data-tooltip="Manager Insights">
            <i class="fas fa-user-tie"></i>
            <span>Manager Insights</span>
        </a>

        <div class="sidebar-section-title">Customers</div>

        <a href="<?= SITE_URL ?>/admin/customers_activity.php"
           class="sidebar-link <?= $current_page === 'customers_activity.php' ? 'active' : '' ?>"
           data-tooltip="Customer Activities">
            <i class="fas fa-trophy"></i>
            <span>Customer Activities</span>
        </a>

        <a href="<?= SITE_URL ?>/admin/birthdays.php"
           class="sidebar-link <?= $current_page === 'birthdays.php' ? 'active' : '' ?>"
           data-tooltip="Birthdays">
            <i class="fas fa-birthday-cake"></i>
            <span>Birthdays</span>
            <?php
                $today_bdays = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='customer' AND birth_month=".date('n')." AND birth_day=".date('j'))->fetch_assoc()['c'];
                if($today_bdays > 0):
            ?>
            <span class="sidebar-badge"><?= $today_bdays ?></span>
            <?php endif; ?>
        </a>

        <a href="<?= SITE_URL ?>/admin/ratings.php"
           class="sidebar-link <?= $current_page === 'ratings.php' ? 'active' : '' ?>"
           data-tooltip="Ratings">
            <i class="fas fa-star"></i>
            <span>Ratings & Reviews</span>
        </a>

        <div class="sidebar-section-title">Finance</div>

        <a href="<?= SITE_URL ?>/admin/accounts.php"
           class="sidebar-link <?= $current_page === 'accounts.php' ? 'active' : '' ?>"
           data-tooltip="Payment Accounts">
            <i class="fas fa-university"></i>
            <span>Payment Accounts</span>
        </a>

        <a href="<?= SITE_URL ?>/admin/expenses.php"
           class="sidebar-link <?= $current_page === 'expenses.php' ? 'active' : '' ?>"
           data-tooltip="All Expenses">
            <i class="fas fa-receipt"></i>
            <span>All Expenses</span>
        </a>

        <a href="<?= SITE_URL ?>/admin/charts.php"
           class="sidebar-link <?= $current_page === 'charts.php' ? 'active' : '' ?>"
           data-tooltip="Charts">
            <i class="fas fa-chart-bar"></i>
            <span>Charts & Analytics</span>
        </a>

        <div class="sidebar-section-title">Subsidiaries</div>

        <a href="<?= SITE_URL ?>/homes/manager.php"
           class="sidebar-link <?= ($current_dir === 'homes' && $current_page === 'manager.php') ? 'active' : '' ?>"
           data-tooltip="Homes Manager">
            <i class="fas fa-home"></i>
            <span>D-Wol Homes</span>
        </a>

        <a href="<?= SITE_URL ?>/water/manager.php"
           class="sidebar-link <?= ($current_dir === 'water' && $current_page === 'manager.php') ? 'active' : '' ?>"
           data-tooltip="Water Manager">
            <i class="fas fa-tint"></i>
            <span>Table Water</span>
        </a>

        <a href="<?= SITE_URL ?>/fanzone/manager.php"
           class="sidebar-link <?= ($current_dir === 'fanzone' && $current_page === 'manager.php') ? 'active' : '' ?>"
           data-tooltip="Fanzone Manager">
            <i class="fas fa-utensils"></i>
            <span>Fanzone</span>
        </a>

        <a href="<?= SITE_URL ?>/realestate/manager.php"
           class="sidebar-link <?= ($current_dir === 'realestate' && $current_page === 'manager.php') ? 'active' : '' ?>"
           data-tooltip="Real Estate Manager">
            <i class="fas fa-building"></i>
            <span>Real Estate</span>
        </a>

        <?php elseif($role === 'manager'): ?>

        <!-- MANAGER MENU -->
        <div class="sidebar-section-title">Dashboard</div>

        <a href="<?= SITE_URL ?>/<?= $subsidiary ?>/manager.php"
           class="sidebar-link <?= $current_page === 'manager.php' ? 'active' : '' ?>"
           data-tooltip="Dashboard">
            <i class="fas fa-tachometer-alt"></i>
            <span>My Dashboard</span>
        </a>

        <?php if($subsidiary === 'homes'): ?>
        <div class="sidebar-section-title">Management</div>
        <a href="<?= SITE_URL ?>/homes/manager.php"
           class="sidebar-link <?= ($current_page === 'manager.php') ? 'active' : '' ?>"
           data-tooltip="Reservations">
            <i class="fas fa-calendar-alt"></i>
            <span>Reservations</span>
        </a>
        <a href="<?= SITE_URL ?>/includes/expenses.php"
           class="sidebar-link <?= $current_page === 'expenses.php' ? 'active' : '' ?>"
           data-tooltip="Daily Expenses">
            <i class="fas fa-receipt"></i>
            <span>Daily Expenses</span>
        </a>

        <?php elseif($subsidiary === 'water'): ?>
        <div class="sidebar-section-title">Management</div>
        <a href="<?= SITE_URL ?>/water/manager.php"
           class="sidebar-link <?= $current_page === 'manager.php' ? 'active' : '' ?>"
           data-tooltip="Water Orders">
            <i class="fas fa-list"></i>
            <span>All Orders</span>
        </a>
        <a href="<?= SITE_URL ?>/water/stock.php"
           class="sidebar-link <?= $current_page === 'stock.php' ? 'active' : '' ?>"
           data-tooltip="Stock Manager">
            <i class="fas fa-boxes"></i>
            <span>Stock Manager</span>
        </a>
        <a href="<?= SITE_URL ?>/includes/expenses.php"
           class="sidebar-link <?= $current_page === 'expenses.php' ? 'active' : '' ?>"
           data-tooltip="Daily Expenses">
            <i class="fas fa-receipt"></i>
            <span>Daily Expenses</span>
        </a>

        <?php elseif($subsidiary === 'fanzone'): ?>
        <div class="sidebar-section-title">Management</div>
        <a href="<?= SITE_URL ?>/fanzone/manager.php"
           class="sidebar-link <?= $current_page === 'manager.php' ? 'active' : '' ?>"
           data-tooltip="Bookings & Orders">
            <i class="fas fa-list"></i>
            <span>Bookings & Orders</span>
        </a>
        <a href="<?= SITE_URL ?>/fanzone/stock.php"
           class="sidebar-link <?= $current_page === 'stock.php' ? 'active' : '' ?>"
           data-tooltip="Stock Manager">
            <i class="fas fa-boxes"></i>
            <span>Stock Manager</span>
        </a>
        <a href="<?= SITE_URL ?>/includes/expenses.php"
           class="sidebar-link <?= $current_page === 'expenses.php' ? 'active' : '' ?>"
           data-tooltip="Daily Expenses">
            <i class="fas fa-receipt"></i>
            <span>Daily Expenses</span>
        </a>

        <?php elseif($subsidiary === 'realestate'): ?>
        <div class="sidebar-section-title">Management</div>
        <a href="<?= SITE_URL ?>/realestate/manager.php"
           class="sidebar-link <?= $current_page === 'manager.php' ? 'active' : '' ?>"
           data-tooltip="Properties">
            <i class="fas fa-building"></i>
            <span>Properties</span>
        </a>
        <a href="<?= SITE_URL ?>/includes/expenses.php"
           class="sidebar-link <?= $current_page === 'expenses.php' ? 'active' : '' ?>"
           data-tooltip="Daily Expenses">
            <i class="fas fa-receipt"></i>
            <span>Daily Expenses</span>
        </a>
        <?php endif; ?>

        <?php endif; ?>

        <!-- SHARED LINKS -->
        <div class="sidebar-divider"></div>
        <div class="sidebar-section-title">Account</div>

        <a href="<?= SITE_URL ?>/auth/profile.php"
           class="sidebar-link <?= $current_page === 'profile.php' ? 'active' : '' ?>"
           data-tooltip="My Profile">
            <i class="fas fa-user-circle"></i>
            <span>My Profile</span>
        </a>

        <a href="<?= SITE_URL ?>"
           class="sidebar-link"
           data-tooltip="Main Website">
            <i class="fas fa-globe"></i>
            <span>Main Website</span>
        </a>

    </nav>

    <!-- Footer -->
    <div class="sidebar-footer">
        <a href="<?= SITE_URL ?>/auth/logout.php" class="sidebar-link" data-tooltip="Logout">
            <i class="fas fa-sign-out-alt" style="color:#dc3545;"></i>
            <span style="color:#dc3545;">Logout</span>
        </a>
    </div>

</aside>