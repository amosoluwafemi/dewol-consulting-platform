<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only customers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];
$success     = '';
$error       = '';

$subsidiary    = isset($_GET['subsidiary']) ? $conn->real_escape_string($_GET['subsidiary']) : '';
$reference_id  = (int)($_GET['ref'] ?? 0);

// Handle rating submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating'])) {
    $rating     = (int)$_POST['rating'];
    $review     = $conn->real_escape_string(trim($_POST['review']));
    $sub        = $conn->real_escape_string($_POST['subsidiary']);
    $ref_id     = (int)$_POST['reference_id'];

    if ($rating < 1 || $rating > 5) {
        $error = "Please select a rating between 1 and 5 stars.";
    } else {
        // Check if already rated
        $existing = $conn->query("
            SELECT id FROM customer_ratings
            WHERE customer_id=$customer_id
            AND subsidiary='$sub'
            AND reference_id=$ref_id
        ")->num_rows;

        if ($existing > 0) {
            $error = "You have already rated this service.";
        } else {
            $sql = "INSERT INTO customer_ratings
                        (customer_id, subsidiary, reference_id, rating, review)
                    VALUES
                        ($customer_id, '$sub', $ref_id, $rating, '$review')";

            if ($conn->query($sql)) {
                $success = "Thank you for your feedback! ⭐ Your review helps us serve you better.";
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

// Subsidiary names
$sub_names = [
    'homes'      => 'D-Wol Homes',
    'water'      => 'D-Wol Table Water',
    'fanzone'    => 'Fanzone Spot & Lounge',
    'realestate' => 'D-Wol Real Estate'
];

$page_title = 'Rate Your Experience';
?>
<?php include '../includes/header.php'; ?>

<section class="dashboard-section">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h2><i class="fas fa-star" style="color:#ffc107;"></i> Rate Your Experience</h2>
                <p>Your feedback helps us serve you better!</p>
            </div>
            <a href="<?= SITE_URL ?>" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>

        <div style="max-width:550px; margin:0 auto;">
            <div class="dash-card">
                <h3>
                    <i class="fas fa-star" style="color:#ffc107;"></i>
                    How was your experience with <?= htmlspecialchars($sub_names[$subsidiary] ?? 'Dewol') ?>?
                </h3>

                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?= $success ?>
                    </div>
                    <div style="text-align:center; padding:20px;">
                        <div style="font-size:60px; margin-bottom:15px;">⭐</div>
                        <a href="<?= SITE_URL ?>" class="btn btn-green">
                            <i class="fas fa-home"></i> Back to Home
                        </a>
                    </div>
                <?php elseif($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>

                <?php if(!$success): ?>
                <form method="POST" action="">
                    <input type="hidden" name="subsidiary"   value="<?= htmlspecialchars($subsidiary) ?>">
                    <input type="hidden" name="reference_id" value="<?= $reference_id ?>">

                    <div class="form-group" style="text-align:center;">
                        <label style="display:block; margin-bottom:15px; font-size:15px;">
                            <i class="fas fa-star" style="color:#ffc107;"></i> Select Your Rating
                        </label>
                        <div class="star-rating" style="justify-content:center;">
                            <input type="radio" id="star5" name="rating" value="5">
                            <label for="star5" title="Excellent">⭐</label>
                            <input type="radio" id="star4" name="rating" value="4">
                            <label for="star4" title="Very Good">⭐</label>
                            <input type="radio" id="star3" name="rating" value="3">
                            <label for="star3" title="Good">⭐</label>
                            <input type="radio" id="star2" name="rating" value="2">
                            <label for="star2" title="Fair">⭐</label>
                            <input type="radio" id="star1" name="rating" value="1">
                            <label for="star1" title="Poor">⭐</label>
                        </div>
                        <div id="ratingLabel" style="margin-top:10px; font-size:14px; color:var(--text-grey); font-weight:600;"></div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-comment-alt"></i> Your Review (Optional)</label>
                        <textarea name="review" rows="4"
                            placeholder="Tell us about your experience..."></textarea>
                    </div>

                    <button type="submit" name="submit_rating" class="btn btn-green" style="width:100%; padding:14px;">
                        <i class="fas fa-paper-plane"></i> Submit Rating
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>