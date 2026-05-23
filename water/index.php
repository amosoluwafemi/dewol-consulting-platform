<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Fetch payment accounts
$accounts = $conn->query("SELECT * FROM payment_accounts WHERE subsidiary='water' AND is_active=1");

$page_title = 'D-Wol Table Water';
?>
<?php include '../includes/header.php'; ?>

<!-- Hero -->
<section class="sub-hero" style="background: linear-gradient(rgba(0,0,0,0.65), rgba(0,0,0,0.65)), url('../assets/images/subhero-water.png') center/cover no-repeat;">
    <div class="container">
        <div class="sub-hero-content">
             <div class="sub-hero-icon">
                <?php if (file_exists('../assets/images/water/water logo.png')): ?>
                    <img src="<?= SITE_URL ?>/assets/images/water/water logo.png"
                        alt="D-Wol Table Water"
                        style="width:80px; height:80px; object-fit:contain;
                    border-radius:50%; background:rgba(255,255,255,0.15);
                    padding:10px; border:2px solid rgba(255,255,255,0.3);
                    backdrop-filter:blur(8px);">
                <?php else: ?>
                    💧
                <?php endif; ?>
            </div>
            <h1>D-Wol <span>Table Water</span></h1>
            <p>Fresh, clean and affordable sachet and bottle water delivered straight to your doorstep within Ile-Oluji, Ondo State.</p>
            <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                <a href="customer.php" class="btn btn-green">
                    <i class="fas fa-shopping-cart"></i> Order Now
                </a>
            <?php else: ?>
                <a href="../auth/login.php" class="btn btn-green">
                    <i class="fas fa-sign-in-alt"></i> Login to Order
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Products -->
<section class="section-padding">
    <div class="container">
        <div class="section-title">
            <h2>Our <span>Products</span></h2>
            <div class="section-divider"></div>
            <p>We produce and deliver quality water products right to your location.</p>
        </div>
        <div class="products-grid">

            <div class="product-card">
                <div class="product-icon">🛍️</div>
                <h3>Sachet Water</h3>
                <p class="product-price">₦600 <span>/ bag (20 sachets)</span></p>
                <p>Pure, clean and hygienic sachet water. Perfect for homes, offices and events. Minimum order is 1 bag.</p>
                <div class="product-tags">
                    <span><i class="fas fa-check"></i> NAFDAC Approved</span>
                    <span><i class="fas fa-check"></i> Pure & Clean</span>
                </div>
            </div>

            <div class="product-card">
                <div class="product-icon">🍶</div>
                <h3>Bottle Water</h3>
                <p class="product-price">₦1200 <span>/ pack (12 bottles)</span></p>
                <p>Premium bottled water in elegant packaging. Great for offices, lounges, events and personal use.</p>
                <div class="product-tags">
                    <span><i class="fas fa-check"></i> NAFDAC Approved</span>
                    <span><i class="fas fa-check"></i> Premium Quality</span>
                </div>
            </div>

            <div class="product-card">
                <div class="product-icon">🚚</div>
                <h3>Free Delivery</h3>
                <p class="product-price">Within <span>Ile-Oluji</span></p>
                <p>We deliver directly to your home, office or event venue within Ile-Oluji. Fast and reliable delivery.</p>
                <div class="product-tags">
                    <span><i class="fas fa-check"></i> Same Day Delivery</span>
                    <span><i class="fas fa-check"></i> Ile-Oluji Only</span>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- How to Order -->
<section class="section-padding" style="background:var(--grey-light);">
    <div class="container">
        <div class="section-title">
            <h2>How To <span>Order</span></h2>
            <div class="section-divider"></div>
        </div>
        <div class="steps-grid">
            <div class="step-item">
                <div class="step-number">1</div>
                <h4>Create Account</h4>
                <p>Register or login to your Dewol account to get started.</p>
            </div>
            <div class="step-item">
                <div class="step-number">2</div>
                <h4>Place Your Order</h4>
                <p>Select your product, enter quantity and drop your delivery location.</p>
            </div>
            <div class="step-item">
                <div class="step-number">3</div>
                <h4>Make Payment</h4>
                <p>Transfer to any of our bank accounts displayed on the order page.</p>
            </div>
            <div class="step-item">
                <div class="step-number">4</div>
                <h4>Get Delivery</h4>
                <p>We confirm your payment and deliver straight to your door!</p>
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
            <p>Transfer directly to any of our accounts. No third-party wallets.</p>
        </div>
        <div class="accounts-grid">
        <?php while($acc = $accounts->fetch_assoc()): ?>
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