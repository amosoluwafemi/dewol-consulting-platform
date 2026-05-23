<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Fetch flats
$flats = $conn->query("SELECT * FROM homes_flats ORDER BY id ASC");

$page_title = 'D-Wol Homes';
?>
<?php include '../includes/header.php'; ?>

<!-- Hero -->
<section class="sub-hero" style="background: linear-gradient(rgba(0,0,0,0.65), rgba(0,0,0,0.65)), url('../assets/images/subhero-homes.png') center/cover no-repeat;">
    <div class="container">
        <div class="sub-hero-content">
            <div class="sub-hero-icon">
                <?php if (file_exists('../assets/images/homes/homes logo.png')): ?>
                    <img src="<?= SITE_URL ?>/assets/images/homes/homes logo.png"
                        alt="D-Wol Homes"
                        style="width:80px; height:80px; object-fit:contain;
                    border-radius:50%; background:rgba(255,255,255,0.15);
                    padding:10px; border:2px solid rgba(255,255,255,0.3);
                    backdrop-filter:blur(8px);">
                <?php else: ?>
                    🏠
                <?php endif; ?>
            </div>
            <h1>D-Wol <span>Homes</span></h1>
            <p>Premium furnished apartments for short and long stays in Ile-Oluji, Ondo State. Comfort, security and affordability — all in one place.</p>
            <a href="#flats" class="btn btn-green">
                <i class="fas fa-bed"></i> View Available Flats
            </a>
        </div>
    </div>
</section>

<!-- Features -->
<section class="section-padding">
    <div class="container">
        <div class="section-title">
            <h2>Why Stay at <span>D-Wol Homes?</span></h2>
            <div class="section-divider"></div>
        </div>
        <div class="features-grid">
            <div class="feature-item">
                <i class="fas fa-bolt"></i>
                <h4>24/7 Electricity</h4>
                <p>Constant power supply guaranteed throughout your stay.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-wifi"></i>
                <h4>Free WiFi</h4>
                <p>Stay connected with our high-speed internet access.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-tint"></i>
                <h4>Running Water</h4>
                <p>Clean and constant water supply at all times.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-shield-alt"></i>
                <h4>24/7 Security</h4>
                <p>Your safety is our top priority at D-Wol Homes.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-couch"></i>
                <h4>Fully Furnished</h4>
                <p>Move in with nothing — everything you need is provided.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-concierge-bell"></i>
                <h4>Quick Reservations</h4>
                <p>Book your flat online in minutes from anywhere.</p>
            </div>
        </div>
    </div>
</section>

<!-- Available Flats -->
<section class="section-padding" style="background:var(--grey-light);" id="flats">
    <div class="container">
        <div class="section-title">
            <h2>Our <span>Available Flats</span></h2>
            <div class="section-divider"></div>
            <p>Choose your preferred flat and make a reservation today.</p>
        </div>

        <div class="flats-grid">
            <?php if ($flats->num_rows > 0): ?>
                <?php while ($flat = $flats->fetch_assoc()): ?>
                    <div class="flat-card">

                        <!-- Video (Optional) -->
                        <div class="flat-video">
                            <?php if (!empty($flat['video_url']) && $flat['video_url'] !== 'https://www.youtube.com/embed/placeholder'): ?>
                                <iframe src="<?= htmlspecialchars($flat['video_url']) ?>"
                                    frameborder="0" allowfullscreen
                                    style="width:100%; height:220px; border-radius:8px 8px 0 0;">
                                </iframe>
                            <?php else: ?>
                                <div class="flat-video-placeholder">
                                    <i class="fas fa-video"></i>
                                    <p>Video tour coming soon</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="flat-info">
                            <div class="flat-header">
                                <h3><?= htmlspecialchars($flat['flat_number']) ?></h3>
                                <?php if ($flat['is_available']): ?>
                                    <span class="badge badge-green">Available</span>
                                <?php else: ?>
                                    <span class="badge badge-red">Occupied</span>
                                <?php endif; ?>
                            </div>

                            <p class="flat-desc"><?= htmlspecialchars($flat['description']) ?></p>

                            <div class="flat-price">
                                <span class="price-amount">₦<?= number_format($flat['price_per_day'], 0) ?></span>
                                <span class="price-per">/ day</span>
                            </div>

                            <div class="flat-amenities">
                                <span><i class="fas fa-bolt"></i> 24/7 Light</span>
                                <span><i class="fas fa-wifi"></i> WiFi</span>
                                <span><i class="fas fa-tint"></i> Water</span>
                                <span><i class="fas fa-shield-alt"></i> Security</span>
                            </div>

                            <?php if ($flat['is_available']): ?>
                                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                                    <a href="customer.php?flat_id=<?= $flat['id'] ?>" class="btn btn-green" style="width:100%; text-align:center;">
                                        <i class="fas fa-calendar-plus"></i> Reserve This Flat
                                    </a>
                                <?php elseif (!isset($_SESSION['user_id'])): ?>
                                    <a href="../auth/login.php" class="btn btn-green" style="width:100%; text-align:center;">
                                        <i class="fas fa-sign-in-alt"></i> Login to Reserve
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-outline" style="width:100%;" disabled>
                                        <i class="fas fa-lock"></i> Customer Access Only
                                    </button>
                                <?php endif; ?>
                            <?php else: ?>
                                <button class="btn" style="width:100%; background:var(--grey); color:var(--text-grey); cursor:not-allowed;" disabled>
                                    <i class="fas fa-times-circle"></i> Currently Occupied
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- Payment Info -->
<section class="section-padding">
    <div class="container">
        <div class="section-title">
            <h2>How To <span>Pay</span></h2>
            <div class="section-divider"></div>
            <p>We accept direct bank transfers to our company accounts. No third-party wallets.</p>
        </div>
        <?php
        $accounts = $conn->query("SELECT * FROM payment_accounts WHERE subsidiary='homes' AND is_active=1");
        ?>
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