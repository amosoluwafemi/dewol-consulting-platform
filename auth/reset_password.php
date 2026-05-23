<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$success = '';
$error   = '';
$valid   = false;
$token   = $conn->real_escape_string($_GET['token'] ?? '');

// Validate token
if (!empty($token)) {
    $user = $conn->query("
        SELECT * FROM users
        WHERE reset_token   = '$token'
        AND reset_expires   > NOW()
        AND is_active       = 1
        LIMIT 1
    ")->fetch_assoc();

    if ($user) {
        $valid = true;
    } else {
        $error = "This reset link is invalid or has expired. Please request a new one.";
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password']) && $valid) {
    $new_pass = $_POST['new_password'];
    $confirm  = $_POST['confirm_password'];

    if (empty($new_pass) || strlen($new_pass) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($new_pass !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $uid    = (int)$user['id'];

        $conn->query("UPDATE users SET
            password      = '$hashed',
            reset_token   = NULL,
            reset_expires = NULL
            WHERE id      = $uid");

        $success = "Password reset successfully! You can now login with your new password.";
        $valid   = false;
    }
}

$page_title = 'Reset Password';
?>
<?php include '../includes/header.php'; ?>

<section class="auth-section">
    <div class="container">
        <div class="auth-wrapper">
            <div class="auth-card">
                <div class="auth-header">
                    <div class="auth-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h2>Reset Password</h2>
                    <p>Enter your new password below</p>
                </div>

                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?= $success ?>
                        <br><br>
                        <a href="login.php" class="btn btn-green" style="width:100%; text-align:center;">
                            <i class="fas fa-sign-in-alt"></i> Login Now
                        </a>
                    </div>
                <?php elseif($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                        <br><br>
                        <a href="forgot_password.php" class="btn btn-green" style="width:100%; text-align:center;">
                            <i class="fas fa-redo"></i> Request New Link
                        </a>
                    </div>
                <?php elseif($valid): ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> New Password</label>
                        <div class="password-wrap">
                            <input type="password" name="new_password"
                                id="new_password"
                                placeholder="Minimum 6 characters"
                                required>
                            <span onclick="togglePassword('new_password')" class="eye-icon">
                                <i class="fas fa-eye" id="new_password-eye"></i>
                            </span>
                        </div>
                    </div>

                    <!-- Password Strength -->
                    <div class="form-group">
                        <div class="password-strength-wrap">
                            <div class="strength-bar" id="strengthBar"></div>
                        </div>
                        <small class="strength-text" id="strengthText"></small>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Confirm New Password</label>
                        <div class="password-wrap">
                            <input type="password" name="confirm_password"
                                id="confirm_password"
                                placeholder="Repeat your new password"
                                required>
                            <span onclick="togglePassword('confirm_password')" class="eye-icon">
                                <i class="fas fa-eye" id="confirm_password-eye"></i>
                            </span>
                        </div>
                    </div>

                    <button type="submit" name="reset_password" class="btn btn-green" style="width:100%; padding:14px;">
                        <i class="fas fa-save"></i> Reset My Password
                    </button>
                </form>
                <?php endif; ?>
            </div>

            <div class="auth-info">
                <h3>Tips for a Strong Password</h3>
                <ul>
                    <li><i class="fas fa-check-circle"></i> At least 6 characters long</li>
                    <li><i class="fas fa-check-circle"></i> Mix uppercase and lowercase</li>
                    <li><i class="fas fa-check-circle"></i> Include numbers</li>
                    <li><i class="fas fa-check-circle"></i> Add special characters (@#!)</li>
                    <li><i class="fas fa-check-circle"></i> Don't use your name or birthday</li>
                </ul>
                <div class="auth-info-footer">
                    <i class="fas fa-shield-alt"></i>
                    Your account security is our priority
                </div>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>