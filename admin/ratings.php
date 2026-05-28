<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: " . SITE_URL . "/auth/login.php");
    exit();
}

// Fetch all ratings with customer info
$ratings = $conn->query("
    SELECT r.*, u.full_name, u.email, u.whatsapp
    FROM customer_ratings r
    JOIN users u ON u.id = r.customer_id
    ORDER BY r.created_at DESC
");

// Average ratings per subsidiary
$avg_ratings = $conn->query("
    SELECT subsidiary,
           AVG(rating) as avg_rating,
           COUNT(*) as total_reviews
    FROM customer_ratings
    GROUP BY subsidiary
");

// Overall average
$overall = $conn->query("SELECT AVG(rating) as avg FROM customer_ratings")->fetch_assoc()['avg'] ?? 0;

$sub_names = [
    'homes'      => '🏠 D-Wol Homes',
    'water'      => '💧 D-Wol Table Water',
    'fanzone'    => '🍽️ Fanzone Spot & Lounge',
    'realestate' => '🏢 D-Wol Real Estate'
];

$page_title = 'Customer Ratings';
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <div class="dashboard-header">
                    <div>
                        <h2><i class="fas fa-star" style="color:#ffc107;"></i> Customer Ratings & Reviews</h2>
                        <p>See what customers think about Dewol Consulting Limited!</p>
                    </div>
                    <a href="<?= SITE_URL ?>/admin/" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Admin
                    </a>
                </div>

                <!-- Overall Stats -->
                <div class="dashboard-stats">
                    <div class="dash-stat">
                        <i class="fas fa-star" style="color:#ffc107;"></i>
                        <div>
                            <h3><?= number_format($overall, 1) ?>/5</h3>
                            <p>Overall Rating</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-comments"></i>
                        <div>
                            <h3><?= $ratings->num_rows ?></h3>
                            <p>Total Reviews</p>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="dash-tabs">
                    <button class="tab-btn active" onclick="showTab('overview')">
                        <i class="fas fa-chart-bar"></i> Overview
                    </button>
                    <button class="tab-btn" onclick="showTab('reviews')">
                        <i class="fas fa-comments"></i> All Reviews
                    </button>
                </div>

                <!-- TAB: Overview -->
                <div class="tab-content active" id="tab-overview">
                    <div class="ratings-overview-grid">
                        <?php
                        $avg_ratings->data_seek(0);
                        while ($a = $avg_ratings->fetch_assoc()):
                            $avg   = round($a['avg_rating'], 1);
                            $color = $avg >= 4 ? 'var(--green)' : ($avg >= 3 ? '#ffc107' : '#dc3545');
                        ?>
                            <div class="rating-overview-card">
                                <h4><?= $sub_names[$a['subsidiary']] ?? ucfirst($a['subsidiary']) ?></h4>
                                <div class="rating-big" style="color:<?= $color ?>;">
                                    <?= $avg ?>/5
                                </div>
                                <div class="rating-stars-display">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <span class="rating-star <?= $s <= round($avg) ? '' : 'empty' ?>">⭐</span>
                                    <?php endfor; ?>
                                </div>
                                <p style="color:var(--text-grey); font-size:13px; margin-top:8px;">
                                    <?= $a['total_reviews'] ?> review(s)
                                </p>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>

                <!-- TAB: All Reviews -->
                <div class="tab-content" id="tab-reviews">
                    <div class="dash-card">
                        <h3><i class="fas fa-comments"></i> All Customer Reviews</h3>
                        <?php if ($ratings->num_rows > 0): ?>
                            <?php $ratings->data_seek(0);
                            while ($r = $ratings->fetch_assoc()): ?>
                                <div class="review-card">
                                    <div class="review-header">
                                        <div class="review-customer">
                                            <div class="review-avatar">
                                                <?= strtoupper(substr($r['full_name'], 0, 1)) ?>
                                            </div>
                                            <div class="review-name">
                                                <h4><?= htmlspecialchars($r['full_name']) ?></h4>
                                                <p><?= $sub_names[$r['subsidiary']] ?? ucfirst($r['subsidiary']) ?> · <?= date('d M Y', strtotime($r['created_at'])) ?></p>
                                            </div>
                                        </div>
                                        <div>
                                            <div style="display:flex; align-items:center; gap:5px;">
                                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                                    <span style="color:<?= $s <= $r['rating'] ? '#ffc107' : '#ddd' ?>; font-size:18px;">⭐</span>
                                                <?php endfor; ?>
                                                <strong style="color:var(--green); margin-left:5px;"><?= $r['rating'] ?>/5</strong>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if (!empty($r['review'])): ?>
                                        <div class="review-body">
                                            "<?= htmlspecialchars($r['review']) ?>"
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div style="text-align:center; padding:40px; color:var(--text-grey);">
                                <div style="font-size:50px; margin-bottom:15px;">⭐</div>
                                <p>No reviews yet. Reviews will appear here when customers rate their experience.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </section>

        <?php include '../includes/footer.php'; ?>
    </div><!-- end dashboard-main -->
</div><!-- end dashboard-layout -->