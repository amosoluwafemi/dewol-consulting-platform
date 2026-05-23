<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Fetch properties
$for_rent = $conn->query("SELECT p.*, u.full_name, u.whatsapp FROM realestate_properties p JOIN users u ON u.id = p.manager_id WHERE p.property_type='rent' AND p.is_available=1 ORDER BY p.created_at DESC");
$for_sale = $conn->query("SELECT p.*, u.full_name, u.whatsapp FROM realestate_properties p JOIN users u ON u.id = p.manager_id WHERE p.property_type='sale' AND p.is_available=1 ORDER BY p.created_at DESC");

$page_title = 'DeWol Properties';
?>
<?php include '../includes/header.php'; ?>

<!-- Hero -->
<section class="sub-hero" style="background: linear-gradient(rgba(0,0,0,0.65), rgba(0,0,0,0.65)), url('../assets/images/Hero2.jpg') center/cover no-repeat;">
    <div class="container">
        <div class="sub-hero-content">
            <div class="sub-hero-icon">
                <?php if (file_exists('../assets/images/realestate/Dewol properties logo.jpg')): ?>
                    <img src="<?= SITE_URL ?>/assets/images/realestate/Dewol properties logo.jpg"
                        alt="D-Wol Real Estate"
                        style="width:80px; height:80px; object-fit:contain;
                    border-radius:50%; background:rgba(255,255,255,0.15);
                    padding:10px; border:2px solid rgba(255,255,255,0.3);
                    backdrop-filter:blur(8px);">
                <?php else: ?>
                    🏢
                <?php endif; ?>
            </div>
            <h1>DeWol<span>Properties</span></h1>
            <p>Find verified properties for rent and sale in Ile-Oluji, Ondo State. We connect you directly with trusted agents for a smooth experience.</p>
            <div style="display:flex; gap:15px; justify-content:center; flex-wrap:wrap;">
                <a href="#rent" class="btn btn-green">
                    <i class="fas fa-home"></i> Properties for Rent
                </a>
                <a href="#sale" class="btn btn-outline" style="border-color:white; color:white;">
                    <i class="fas fa-building"></i> Properties for Sale
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Why Choose Us -->
<section class="section-padding">
    <div class="container">
        <div class="section-title">
            <h2>Why Choose <span>DeWol Properties?</span></h2>
            <div class="section-divider"></div>
        </div>
        <div class="features-grid">
            <div class="feature-item">
                <i class="fas fa-shield-alt"></i>
                <h4>Verified Listings</h4>
                <p>Every property listed is personally verified by our agents before going live.</p>
            </div>
            <div class="feature-item">
                <i class="fab fa-whatsapp"></i>
                <h4>Direct Agent Chat</h4>
                <p>Chat directly with our agents on WhatsApp for fast and personal responses.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-map-marker-alt"></i>
                <h4>Local Expertise</h4>
                <p>We know Ile-Oluji inside out. Get the best local property deals with us.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-handshake"></i>
                <h4>Construction Supervision</h4>
                <p>Planning to build? Our agents can supervise your entire construction project.</p>
            </div>
        </div>
    </div>
</section>

<!-- Properties for Rent -->
<section class="section-padding" style="background:var(--grey-light);" id="rent">
    <div class="container">
        <div class="section-title">
            <h2>Properties <span>For Rent</span></h2>
            <div class="section-divider"></div>
        </div>
        <div class="properties-grid">
            <?php if ($for_rent->num_rows > 0): ?>
                <?php while ($p = $for_rent->fetch_assoc()): ?>
                    <div class="property-card">
                        <div class="property-image">
                            <?php if (!empty($p['images'])): ?>
                                <img src="../assets/images/realestate/<?= htmlspecialchars($p['images']) ?>" alt="<?= htmlspecialchars($p['title']) ?>">
                            <?php else: ?>
                                <div class="property-no-image">
                                    <i class="fas fa-home"></i>
                                    <p>No image yet</p>
                                </div>
                            <?php endif; ?>
                            <span class="property-badge rent">For Rent</span>
                        </div>
                        <div class="property-info">
                            <h3><?= htmlspecialchars($p['title']) ?></h3>
                            <p class="property-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <?= htmlspecialchars($p['location']) ?>
                            </p>
                            <p class="property-desc"><?= htmlspecialchars(substr($p['description'], 0, 100)) ?>...</p>
                            <div class="property-price">
                                ₦<?= number_format($p['price'], 0) ?>
                                <span>/year</span>
                            </div>
                            <div class="property-agent">
                                <i class="fas fa-user-tie"></i>
                                Agent: <?= htmlspecialchars($p['full_name']) ?>
                            </div>
                            <div class="property-actions">
                                <a href="https://wa.me/<?= $p['whatsapp'] ?>?text=Hi, I am interested in your property: <?= urlencode($p['title']) ?>"
                                    target="_blank" class="btn btn-green" style="width:100%; text-align:center;">
                                    <i class="fab fa-whatsapp"></i> Chat Agent on WhatsApp
                                </a>
                                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                                    <a href="customer.php?property_id=<?= $p['id'] ?>"
                                        class="btn btn-outline" style="width:100%; text-align:center; margin-top:8px;">
                                        <i class="fas fa-hard-hat"></i> Discuss Construction
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-properties">
                    <i class="fas fa-home"></i>
                    <p>No rental properties available at the moment. Check back soon!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Properties for Sale -->
<section class="section-padding" id="sale">
    <div class="container">
        <div class="section-title">
            <h2>Properties <span>For Sale</span></h2>
            <div class="section-divider"></div>
        </div>
        <div class="properties-grid">
            <?php if ($for_sale->num_rows > 0): ?>
                <?php while ($p = $for_sale->fetch_assoc()): ?>
                    <div class="property-card">
                        <div class="property-image">
                            <?php if (!empty($p['images'])): ?>
                                <img src="../assets/images/realestate/<?= htmlspecialchars($p['images']) ?>" alt="<?= htmlspecialchars($p['title']) ?>">
                            <?php else: ?>
                                <div class="property-no-image">
                                    <i class="fas fa-building"></i>
                                    <p>No image yet</p>
                                </div>
                            <?php endif; ?>
                            <span class="property-badge sale">For Sale</span>
                        </div>
                        <div class="property-info">
                            <h3><?= htmlspecialchars($p['title']) ?></h3>
                            <p class="property-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <?= htmlspecialchars($p['location']) ?>
                            </p>
                            <p class="property-desc"><?= htmlspecialchars(substr($p['description'], 0, 100)) ?>...</p>
                            <div class="property-price">
                                ₦<?= number_format($p['price'], 0) ?>
                            </div>
                            <div class="property-agent">
                                <i class="fas fa-user-tie"></i>
                                Agent: <?= htmlspecialchars($p['full_name']) ?>
                            </div>
                            <div class="property-actions">
                                <a href="https://wa.me/<?= $p['whatsapp'] ?>?text=Hi, I am interested in your property: <?= urlencode($p['title']) ?>"
                                    target="_blank" class="btn btn-green" style="width:100%; text-align:center;">
                                    <i class="fab fa-whatsapp"></i> Chat Agent on WhatsApp
                                </a>
                                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                                    <a href="customer.php?property_id=<?= $p['id'] ?>"
                                        class="btn btn-outline" style="width:100%; text-align:center; margin-top:8px;">
                                        <i class="fas fa-hard-hat"></i> Discuss Construction
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-properties">
                    <i class="fas fa-building"></i>
                    <p>No properties for sale at the moment. Check back soon!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>