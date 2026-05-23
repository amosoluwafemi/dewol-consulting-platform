<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL);
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name   = trim($conn->real_escape_string($_POST['full_name']));
    $email       = trim($conn->real_escape_string($_POST['email']));
    $phone       = trim($conn->real_escape_string($_POST['phone']));
    $whatsapp    = trim($conn->real_escape_string($_POST['whatsapp']));
    $password    = $_POST['password'];
    $confirm     = $_POST['confirm_password'];
    $birth_month = (int)($_POST['birth_month'] ?? 0);
    $birth_day   = (int)($_POST['birth_day']   ?? 0);

    // Validations
    if (empty($full_name) || empty($email) || empty($phone) || empty($whatsapp) || empty($password)) {
        $error = "Please fill in all fields.";
    } elseif ($birth_month < 1 || $birth_month > 12 || $birth_day < 1 || $birth_day > 31) {
    $error = "Please select your birthday month and day.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";

    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";

    } else {
        // Check if email already exists
        $check = $conn->query("SELECT id FROM users WHERE email = '$email'");

        if ($check->num_rows > 0) {
            $error = "This email address is already registered. Please login.";
        } else {
            // Hash password
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            // Insert new customer
           $sql = "INSERT INTO users 
            (full_name, email, phone, whatsapp, password, role, is_active, birth_month, birth_day) 
        VALUES 
            ('$full_name', '$email', '$phone', '$whatsapp', '$hashed', 'customer', 1, $birth_month, $birth_day)";
            if ($conn->query($sql)) {
                $success = "Registration successful! You can now login.";
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

$page_title = 'Register';
?>
<?php include '../includes/header.php'; ?>

<section class="auth-section">
    <div class="container">
        <div class="auth-wrapper">

            <div class="auth-card">
                <div class="auth-header">
                    <div class="auth-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h2>Create Account</h2>
                    <p>Join Dewol Consulting Limited today</p>
                </div>

                <?php if($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>

                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?= $success ?>
                        <br><br>
                        <a href="login.php" class="btn btn-green" style="width:100%; text-align:center;">
                            <i class="fas fa-sign-in-alt"></i> Login Now
                        </a>
                    </div>
                <?php endif; ?>

                <?php if(!$success): ?>
                <form method="POST" action="">

                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" name="full_name" 
                            placeholder="Enter your full name"
                            value="<?= isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : '' ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" name="email" 
                            placeholder="Enter your email address"
                            value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                            required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="tel" name="phone" 
                                placeholder="e.g. 08012345678"
                                value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>"
                                required>
                        </div>
                        <div class="form-group">
                            <label><i class="fab fa-whatsapp"></i> WhatsApp Number</label>
                            <input type="tel" name="whatsapp" 
                                placeholder="e.g. 08012345678"
                                value="<?= isset($_POST['whatsapp']) ? htmlspecialchars($_POST['whatsapp']) : '' ?>"
                                required>
                        </div>
                    </div>
                    <!-- Birthday Field -->
<div class="form-group">
    <label><i class="fas fa-birthday-cake"></i> Birthday (Month & Day)</label>
    <div class="form-row">
        <div class="form-group" style="margin-bottom:0;">
            <select name="birth_month" required>
                <option value="">-- Month --</option>
                <option value="1"  <?= (isset($_POST['birth_month']) && $_POST['birth_month'] == 1)  ? 'selected' : '' ?>>January</option>
                <option value="2"  <?= (isset($_POST['birth_month']) && $_POST['birth_month'] == 2)  ? 'selected' : '' ?>>February</option>
                <option value="3"  <?= (isset($_POST['birth_month']) && $_POST['birth_month'] == 3)  ? 'selected' : '' ?>>March</option>
                <option value="4"  <?= (isset($_POST['birth_month']) && $_POST['birth_month'] == 4)  ? 'selected' : '' ?>>April</option>
                <option value="5"  <?= (isset($_POST['birth_month']) && $_POST['birth_month'] == 5)  ? 'selected' : '' ?>>May</option>
                <option value="6"  <?= (isset($_POST['birth_month']) && $_POST['birth_month'] == 6)  ? 'selected' : '' ?>>June</option>
                <option value="7"  <?= (isset($_POST['birth_month']) && $_POST['birth_month'] == 7)  ? 'selected' : '' ?>>July</option>
                <option value="8"  <?= (isset($_POST['birth_month']) && $_POST['birth_month'] == 8)  ? 'selected' : '' ?>>August</option>
                <option value="9"  <?= (isset($_POST['birth_month']) && $_POST['birth_month'] == 9)  ? 'selected' : '' ?>>September</option>
                <option value="10" <?= (isset($_POST['birth_month']) && $_POST['birth_month'] == 10) ? 'selected' : '' ?>>October</option>
                <option value="11" <?= (isset($_POST['birth_month']) && $_POST['birth_month'] == 11) ? 'selected' : '' ?>>November</option>
                <option value="12" <?= (isset($_POST['birth_month']) && $_POST['birth_month'] == 12) ? 'selected' : '' ?>>December</option>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <select name="birth_day" required>
                <option value="">-- Day --</option>
                <?php for($d = 1; $d <= 31; $d++): ?>
                <option value="<?= $d ?>" <?= (isset($_POST['birth_day']) && $_POST['birth_day'] == $d) ? 'selected' : '' ?>>
                    <?= $d ?>
                </option>
                <?php endfor; ?>
            </select>
        </div>
    </div>
    <small style="color:var(--text-grey); font-size:12px; margin-top:5px; display:block;">
        <i class="fas fa-gift" style="color:var(--green);"></i>
        We use this to wish you a happy birthday! 🎂
    </small>
</div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Password</label>
                            <div class="password-wrap">
                                <input type="password" name="password" 
                                    placeholder="Minimum 6 characters"
                                    id="password" required>
                                <span onclick="togglePassword('password')" class="eye-icon">
                                    <i class="fas fa-eye" id="password-eye"></i>
                                </span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Confirm Password</label>
                            <div class="password-wrap">
                                <input type="password" name="confirm_password" 
                                    placeholder="Repeat your password"
                                    id="confirm_password" required>
                                <span onclick="togglePassword('confirm_password')" class="eye-icon">
                                    <i class="fas fa-eye" id="confirm_password-eye"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
    <label style="display:flex; align-items:flex-start; gap:10px; cursor:pointer; font-weight:400;">
        <input type="checkbox" name="agree_terms" required
            style="width:18px; height:18px; margin-top:2px; flex-shrink:0; accent-color:var(--green);">
        <span style="font-size:13px; color:var(--text-grey);">
            I agree to the
            <a href="<?= SITE_URL ?>/terms.php" target="_blank" style="color:var(--green); font-weight:600;">Terms & Conditions</a>
            and
            <a href="<?= SITE_URL ?>/privacy.php" target="_blank" style="color:var(--green); font-weight:600;">Privacy Policy</a>
            of D-WOL Consulting Limited.
        </span>
    </label>
</div>
                    <button type="submit" class="btn btn-green" style="width:100%; padding:14px; font-size:16px; margin-top:10px;">
                        <i class="fas fa-user-plus"></i> Create My Account
                    </button>

                    <p class="auth-switch">
                        Already have an account? 
                        <a href="login.php">Login here</a>
                    </p>

                </form>
                <?php endif; ?>

            </div>

            <!-- Side Info Panel -->
            <div class="auth-info">
                <h3>Why Join Dewol?</h3>
                <ul>
                    <li><i class="fas fa-check-circle"></i> Book flats easily online</li>
                    <li><i class="fas fa-check-circle"></i> Order clean water to your door</li>
                    <li><i class="fas fa-check-circle"></i> Reserve the Fanzone lounge</li>
                    <li><i class="fas fa-check-circle"></i> Browse real estate listings</li>
                    <li><i class="fas fa-check-circle"></i> Get receipts sent to your email</li>
                    <li><i class="fas fa-check-circle"></i> 100% safe and secure</li>
                </ul>
                <div class="auth-info-footer">
                    <i class="fas fa-map-marker-alt"></i>
                    Proudly serving Ile-Oluji, Ondo State 🇳🇬
                </div>
            </div>

        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>