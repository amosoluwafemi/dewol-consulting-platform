<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL);
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($conn->real_escape_string($_POST['email']));
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please enter your email and password.";
    } else {

        $sql    = "SELECT * FROM users WHERE email = '$email' LIMIT 1";
        $result = $conn->query($sql);

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Check if account is active
            if ($user['is_active'] == 0) {
                $error = "Your account has been deactivated. Please contact Dewol admin.";

            // Verify password
            } elseif (!password_verify($password, $user['password'])) {
                $error = "Incorrect password. Please try again.";

            } else {
                // Set session variables
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['full_name']  = $user['full_name'];
                $_SESSION['email']      = $user['email'];
                $_SESSION['role']       = $user['role'];
                $_SESSION['subsidiary'] = $user['subsidiary'];
                $_SESSION['whatsapp']   = $user['whatsapp'];
                $_SESSION['profile_pic'] = $user['profile_pic'] ?? '';

                // Redirect based on role
                if ($user['role'] === 'superadmin') {
                    require_once '../includes/log_activity.php';
                    updateLastSeen($conn, $user['id']);
                    header("Location: " . SITE_URL . "/admin/");
                } elseif ($user['role'] === 'manager') {
                    // Send manager to their subsidiary dashboard
                    $sub = $user['subsidiary'];
                    require_once '../includes/log_activity.php';
                    updateLastSeen($conn, $user['id']);
                    header("Location: " . SITE_URL . "/$sub/manager.php");
                } else {
                    header("Location: " . SITE_URL);
                }
                exit();
            }

        } else {
            $error = "No account found with this email. Please register.";
        }
    }
}

$page_title = 'Login';
?>
<?php include '../includes/header.php'; ?>

<section class="auth-section">
    <div class="container">
        <div class="auth-wrapper">

            <div class="auth-card">
                <div class="auth-header">
                    <div class="auth-icon">
                        <i class="fas fa-sign-in-alt"></i>
                    </div>
                    <h2>Welcome Back</h2>
                    <p>Login to your Dewol account</p>
                </div>

                <?php if($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">

                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" name="email" 
                            placeholder="Enter your email address"
                            value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password</label>
                        <div class="password-wrap">
                            <input type="password" name="password" 
                                placeholder="Enter your password"
                                id="login-password" required>
                            <span onclick="togglePassword('login-password')" class="eye-icon">
                                <i class="fas fa-eye" id="login-password-eye"></i>
                            </span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-green" style="width:100%; padding:14px; font-size:16px; margin-top:10px;">
                        <i class="fas fa-sign-in-alt"></i> Login to My Account
                    </button>

                   <p class="auth-switch">
                        <a href="forgot_password.php">
                            <i class="fas fa-key"></i> Forgot your password?
                        </a>
                    </p>
                    <p class="auth-switch">
                        Don't have an account?
                        <a href="register.php">Register here</a>
                    </p>

                </form>
            </div>

            <!-- Side Info Panel -->
            <div class="auth-info">
                <h3>Your Account, Your Access</h3>
                <ul>
                    <li><i class="fas fa-user-circle"></i> Customers register freely</li>
                    <li><i class="fas fa-user-tie"></i> Managers are assigned by admin</li>
                    <li><i class="fas fa-shield-alt"></i> Deactivated accounts cannot login</li>
                    <li><i class="fas fa-lock"></i> Your data is safe with us</li>
                    <li><i class="fas fa-bell"></i> Get notified on all your orders</li>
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