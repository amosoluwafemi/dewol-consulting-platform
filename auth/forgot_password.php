<?php
require_once '../includes/db.php';
require_once '../includes/mailer.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reset'])) {
    $email = trim($conn->real_escape_string($_POST['email']));

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if email exists
        $user = $conn->query("SELECT * FROM users WHERE email = '$email' LIMIT 1")->fetch_assoc();

        if (!$user) {
            $error = "No account found with this email address.";
        } else {
            // Generate reset token
            $token      = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Save token to database
            $conn->query("UPDATE users SET 
                reset_token    = '$token',
                reset_expires  = '$expires_at'
                WHERE email    = '$email'");

            // Send reset email
            $reset_link = SITE_URL . '/auth/reset_password.php?token=' . $token;
            $subject    = '🔐 Password Reset — Dewol Consulting Limited';
            $body       = '
                <div style="background:#fff3cd; border-left:4px solid #ffc107; padding:15px 20px; border-radius:8px; margin-bottom:20px;">
                    <h3 style="color:#856404; margin:0 0 5px;">Password Reset Request 🔐</h3>
                    <p style="color:#856404; margin:0; font-size:14px;">We received a request to reset your password.</p>
                </div>
                <p style="font-size:14px; color:#666;">
                    Click the button below to reset your password. This link expires in <strong>1 hour.</strong>
                </p>
                <div style="text-align:center; margin:30px 0;">
                    <a href="' . $reset_link . '"
                       style="background:linear-gradient(135deg,#ff6a00,#ee0979); color:white; padding:15px 35px; border-radius:25px; text-decoration:none; font-size:16px; font-weight:bold; display:inline-block;">
                        🔐 Reset My Password
                    </a>
                </div>
                <p style="font-size:13px; color:#999; margin-top:20px;">
                    If you did not request a password reset, please ignore this email. Your password will remain unchanged.
                </p>
                <p style="font-size:12px; color:#bbb; margin-top:10px; word-break:break-all;">
                    Or copy this link: ' . $reset_link . '
                </p>';

            $send_result = sendEmail($email, $user['full_name'], $subject, $body);
            if ($send_result === true) {
                $success = "Password reset link sent! Check your email inbox.";
            } else {
                $error = "Mail error: " . $send_result; // Show exact error
            }
        }
    }
}

$page_title = 'Forgot Password';
?>
<?php include '../includes/header.php'; ?>

<section class="auth-section">
    <div class="container">
        <div class="auth-wrapper">
            <div class="auth-card">
                <div class="auth-header">
                    <div class="auth-icon">
                        <i class="fas fa-key"></i>
                    </div>
                    <h2>Forgot Password?</h2>
                    <p>Enter your email and we'll send you a reset link</p>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?= $success ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>

                <?php if (!$success): ?>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email Address</label>
                            <input type="email" name="email"
                                placeholder="Enter your registered email address"
                                value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                                required>
                        </div>
                        <button type="submit" name="send_reset" class="btn btn-green" style="width:100%; padding:14px;">
                            <i class="fas fa-paper-plane"></i> Send Reset Link
                        </button>
                        <p class="auth-switch">
                            Remember your password? <a href="login.php">Login here</a>
                        </p>
                    </form>
                <?php endif; ?>
            </div>

            <div class="auth-info">
                <h3>Password Recovery</h3>
                <ul>
                    <li><i class="fas fa-envelope"></i> Enter your registered email</li>
                    <li><i class="fas fa-paper-plane"></i> We'll send a reset link</li>
                    <li><i class="fas fa-clock"></i> Link expires in 1 hour</li>
                    <li><i class="fas fa-lock"></i> Choose a new strong password</li>
                    <li><i class="fas fa-shield-alt"></i> Your account stays secure</li>
                </ul>
                <div class="auth-info-footer">
                    <i class="fas fa-headset"></i>
                    Need help? Contact us on WhatsApp
                </div>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>