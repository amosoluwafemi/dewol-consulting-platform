<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Fetch menu items
$foods  = $conn->query("SELECT * FROM fanzone_menu WHERE category='food' AND is_available=1 ORDER BY item_name ASC");
$drinks = $conn->query("SELECT * FROM fanzone_menu WHERE category='drink' AND is_available=1 ORDER BY item_name ASC");

// Fetch payment accounts
$accounts = $conn->query("SELECT * FROM payment_accounts WHERE subsidiary='fanzone' AND is_active=1");

$page_title = 'Fanzone Sport Lounge & Bar ';
?>
<?php include '../includes/header.php'; ?>

<!-- Hero -->
<section class="sub-hero" style="background: linear-gradient(rgba(0,0,0,0.65), rgba(0,0,0,0.65)), url('../assets/images/subhero-fanzone.png') center/cover no-repeat;">
    <div class="container">
        <div class="sub-hero-content">
            <div class="sub-hero-icon">
                <?php if (file_exists('../assets/images/fanzone/Fanzone logo.jpg')): ?>
                    <img src="<?= SITE_URL ?>/assets/images/fanzone/Fanzone logo.jpg"
                        alt="Fanzone Spot & Lounge"
                        style="width:80px; height:80px; object-fit:contain;
                    border-radius:50%; background:rgba(255,255,255,0.15);
                    padding:10px; border:2px solid rgba(255,255,255,0.3);
                    backdrop-filter:blur(8px);">
                <?php else: ?>
                    🍽️
                <?php endif; ?>
            </div>
            <h1>Fanzone Sport Lounge <span>& Bar</span></h1>
            <p>The perfect spot to relax, enjoy great Nigerian food, cold drinks and have an amazing time with friends and family in Ile-Oluji.</p>
            <div style="display:flex; gap:15px; justify-content:center; flex-wrap:wrap;">
                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                    <a href="customer.php" class="btn btn-green">
                        <i class="fas fa-calendar-plus"></i> Book The Lounge
                    </a>
                    <a href="customer.php#order" class="btn btn-outline" style="border-color:white; color:white;">
                        <i class="fas fa-utensils"></i> Order Food
                    </a>
                <?php else: ?>
                    <a href="../auth/login.php" class="btn btn-green">
                        <i class="fas fa-sign-in-alt"></i> Login to Book
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- What We Offer -->
<section class="section-padding">
    <div class="container">
        <div class="section-title">
            <h2>What We <span>Offer</span></h2>
            <div class="section-divider"></div>
        </div>
        <div class="features-grid">
            <div class="feature-item">
                <i class="fas fa-couch"></i>
                <h4>Lounge Booking</h4>
                <p>Reserve the lounge for your date, time and duration. Perfect for events and hangouts.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-utensils"></i>
                <h4>Nigerian Kitchen</h4>
                <p>Fresh Nigerian dishes prepared with love. From jollof rice to amala and egusi.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-beer"></i>
                <h4>Drinks & Bar</h4>
                <p>Wide selection of drinks — from Chapman and zobo to cold beers and fresh juices.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-tv"></i>
                <h4>Sports Viewing</h4>
                <p>Watch your favourite matches and shows on our big screen in a relaxed atmosphere.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-music"></i>
                <h4>Great Vibes</h4>
                <p>Good music, great ambience and a welcoming atmosphere for everyone.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-shield-alt"></i>
                <h4>Safe & Clean</h4>
                <p>We maintain the highest standards of hygiene and safety at all times.</p>
            </div>
        </div>
    </div>
</section>

<!-- Menu -->
<section class="section-padding" style="background:var(--grey-light);" id="menu">
    <div class="container">
        <div class="section-title">
            <h2>Our <span>Menu</span></h2>
            <div class="section-divider"></div>
            <p>Fresh Nigerian dishes and chilled drinks — available today.</p>
        </div>

        <!-- Menu Tabs -->
        <div class="menu-tabs">
            <button class="menu-tab-btn active" onclick="showMenuTab('food')">
                <i class="fas fa-utensils"></i> Food
            </button>
            <button class="menu-tab-btn" onclick="showMenuTab('drinks')">
                <i class="fas fa-beer"></i> Drinks
            </button>
        </div>

        <!-- Food Menu -->
        <div class="menu-tab-content active" id="menu-food">
            <div class="menu-grid">
                <?php if ($foods->num_rows > 0): ?>
                    <?php while ($item = $foods->fetch_assoc()): ?>
                        <div class="menu-item-card">
                            <div class="menu-item-emoji">🍛</div>
                            <div class="menu-item-info">
                                <h4><?= htmlspecialchars($item['item_name']) ?></h4>
                                <p><?= htmlspecialchars($item['description']) ?></p>
                            </div>
                            <div class="menu-item-price">₦<?= number_format($item['price'], 0) ?></div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color:var(--text-grey); text-align:center; padding:30px;">
                        No food items available at the moment. Check back soon!
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Drinks Menu -->
        <div class="menu-tab-content" id="menu-drinks">
            <div class="menu-grid">
                <?php if ($drinks->num_rows > 0): ?>
                    <?php while ($item = $drinks->fetch_assoc()): ?>
                        <div class="menu-item-card">
                            <div class="menu-item-emoji">🥤</div>
                            <div class="menu-item-info">
                                <h4><?= htmlspecialchars($item['item_name']) ?></h4>
                                <p><?= htmlspecialchars($item['description']) ?></p>
                            </div>
                            <div class="menu-item-price">₦<?= number_format($item['price'], 0) ?></div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color:var(--text-grey); text-align:center; padding:30px;">
                        No drinks available at the moment. Check back soon!
                    </p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</section>

<!-- Payment Accounts -->
<section class="section-padding">
    <div class="container">
        <div class="section-title">
            <h2>Payment <span>Accounts</span></h2>
            <div class="section-divider"></div>
            <p>Direct bank transfer only. No third-party wallets.</p>
        </div>
        <div class="accounts-grid">
            <?php while ($acc = $accounts->fetch_assoc()): ?>
                <div class="account-card">
                    <div class="account-icon"><i class="fas fa-university"></i></div>
                    <h4><?= htmlspecialchars($acc['bank_name']) ?></h4>
                    <p class="acc-name"><?= htmlspecialchars($acc['account_name']) ?></p>
                    <p class="acc-number"><?= htmlspecialchars($acc['account_number']) ?></p>
                    <button onclick="copyAccount('<?= $acc['account_number'] ?>')" class="btn btn-green" style="width:100%; margin-top:10px;">
                        <i class="fas fa-copy"></i> Copy Account Number
                    </button>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>