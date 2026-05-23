<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="D-WOL Consulting Limited - Your trusted partner in real estate, hospitality, water and more in Ile-Oluji, Ondo State.">
    <title><?= isset($page_title) ? $page_title . ' | D-WOL Consulting Limited' : 'D-WOL Consulting Limited' ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<!-- ===== HEADER ===== -->
<header>
    <nav class="navbar">

        <!-- LOGO -->
        <div class="navbar-logo">
            <?php if(file_exists($_SERVER['DOCUMENT_ROOT'] . '/dewol/assets/images/logo/D-WOL logo.png')): ?>
                <img src="<?= SITE_URL ?>/assets/images/logo/D-WOL logo.png"
                     alt="Dewol Logo"
                     class="navbar-main-logo"
                     id="navbarMainLogo">
            <?php endif; ?>
            <div style="width:1px; height:36px; background:rgba(255,255,255,0.2); flex-shrink:0;"></div>
            <div class="logo-text">
                <span class="logo-main-type" id="logoMain"></span>
                <span class="logo-sub-type" id="logoSub"></span>
            </div>
        </div>

        <!-- NAVIGATION MENU -->
        <ul class="navbar-menu" id="navbarMenu">
            <li><a href="<?= SITE_URL ?>">Home</a></li>
            <li><a href="<?= SITE_URL ?>/homes">D-Wol Homes</a></li>
            <li><a href="<?= SITE_URL ?>/water">D-wol Table Water</a></li>
            <li><a href="<?= SITE_URL ?>/fanzone">Fanzone</a></li>
            <li><a href="<?= SITE_URL ?>/realestate">DeWOL Properties</a></li>
            <li><a href="<?= SITE_URL ?>/#ceo">About CEO</a></li>
        </ul>

        <!-- ACTION BUTTONS + ICONS -->
        <div class="navbar-actions">

            <?php if(isset($_SESSION['user_id'])): ?>

                <!-- Notification Bell (managers/superadmin only) -->
                <?php if(in_array($_SESSION['role'], ['manager','superadmin'])): ?>
                <div class="notif-bell-wrap">
                    <button class="notif-bell-btn" id="notifBellBtn" onclick="toggleNotifDropdown()">
                        <i class="fas fa-bell"></i>
                        <span class="notif-badge" id="notifBadge" style="display:none;">0</span>
                    </button>
                    <div class="notif-dropdown" id="notifDropdown">
                        <div class="notif-dropdown-header">
                            <h4><i class="fas fa-bell"></i> Notifications</h4>
                            <button class="notif-mark-all" onclick="markAllRead()">Mark all read</button>
                        </div>
                        <div class="notif-list" id="notifList">
                            <div class="notif-empty">
                                <i class="fas fa-bell-slash"></i>
                                <p>No notifications yet</p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                

                <!-- Profile -->
                <a href="<?= SITE_URL ?>/auth/profile.php" title="My Profile"
                   style="width:34px; height:34px; border-radius:50%; background:var(--primary);
                          display:flex; align-items:center; justify-content:center;
                          color:var(--navy); font-size:16px; border:2px solid rgba(255,255,255,0.3);">
                    <?php
                        $pic_path = $_SERVER['DOCUMENT_ROOT'] . '/dewol/assets/images/profiles/' . ($_SESSION['profile_pic'] ?? '');
                        $has_pic  = !empty($_SESSION['profile_pic']) && file_exists($pic_path);
                    ?>
                    <?php if($has_pic): ?>
                        <img src="<?= SITE_URL ?>/assets/images/profiles/<?= htmlspecialchars($_SESSION['profile_pic']) ?>"
                             style="width:100%; height:100%; object-fit:cover; border-radius:50%;"
                             alt="Profile">
                    <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </a>

                <!-- Logout -->
                <a href="<?= SITE_URL ?>/auth/logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>

            <?php else: ?>

                <!-- Dark Mode Toggle -->
                <button class="dark-toggle" id="darkToggle" onclick="toggleDark()" title="Toggle dark mode">
                    <i class="fas fa-moon"></i>
                </button>

                <a href="<?= SITE_URL ?>/auth/login.php">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
                <a href="<?= SITE_URL ?>/auth/register.php"
                   style="background:white; color:var(--navy); border-color:white;">
                    <i class="fas fa-user-plus"></i> Register
                </a>

            <?php endif; ?>

            <!-- Hamburger (Mobile) -->
            <div class="hamburger" id="hamburger" onclick="toggleMenu()">
                <span></span>
                <span></span>
                <span></span>
            </div>

        </div>

    </nav>
    <!-- Confetti Library -->
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.2/dist/confetti.browser.min.js"></script>
</header>
<!-- ===== END HEADER ===== -->