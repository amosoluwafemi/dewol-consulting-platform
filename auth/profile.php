<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "/auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error   = '';

// Fetch current user data
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = $conn->real_escape_string(trim($_POST['full_name']));
    $phone     = $conn->real_escape_string(trim($_POST['phone']));
    $whatsapp  = $conn->real_escape_string(trim($_POST['whatsapp']));

    if (empty($full_name) || empty($phone) || empty($whatsapp)) {
        $error = "Please fill in all fields.";
    } else {
        $birth_month = (int)($_POST['birth_month'] ?? 0);
        $birth_day   = (int)($_POST['birth_day']   ?? 0);
        // Handle profile picture upload
        $pic_filename = $user['profile_pic'] ?? '';

        if (!empty($_FILES['profile_pic']['name'])) {
            $allowed  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $ext      = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
            $max_size = 3 * 1024 * 1024;

            if (!in_array($ext, $allowed)) {
                $error = "Only JPG, PNG, WEBP images allowed.";
            } elseif ($_FILES['profile_pic']['size'] > $max_size) {
                $error = "Image must be less than 3MB.";
            } else {
                // Delete old picture
                if (!empty($user['profile_pic'])) {
                    @unlink('../assets/images/profiles/' . $user['profile_pic']);
                }

                $pic_filename = 'profile_' . $user_id . '_' . time() . '.' . $ext;
                $upload_dir   = '../assets/images/profiles/';

                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_dir . $pic_filename);
            }
        }

        $sql = "UPDATE users SET
            full_name   = '$full_name',
            phone       = '$phone',
            whatsapp    = '$whatsapp',
            birth_month = $birth_month,
            birth_day   = $birth_day,
            profile_pic = '$pic_filename'
            WHERE id = $user_id";
        if ($conn->query($sql)) {
            // Update session
            $_SESSION['full_name'] = $full_name;
            $_SESSION['profile_pic'] = $pic_filename;
            $success = "Profile updated successfully!";
            // Refresh user data
            $user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current  = $_POST['current_password'];
    $new      = $_POST['new_password'];
    $confirm  = $_POST['confirm_password'];

    if (empty($current) || empty($new) || empty($confirm)) {
        $error = "Please fill in all password fields.";
    } elseif (!password_verify($current, $user['password'])) {
        $error = "Current password is incorrect.";
    } elseif (strlen($new) < 6) {
        $error = "New password must be at least 6 characters.";
    } elseif ($new !== $confirm) {
        $error = "New passwords do not match.";
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET password = '$hashed' WHERE id = $user_id");
        $success = "Password changed successfully!";
    }
}

$page_title = 'My Profile';
?>
<?php include '../includes/header.php'; ?>

<section class="dashboard-section">
    <div class="container">
        <?php
        // Role-based back button
        $back_links = [
            'superadmin' => ['url' => SITE_URL . '/admin/',              'label' => 'Back to Admin Dashboard'],
            'manager'    => ['url' => SITE_URL . '/' . ($_SESSION['subsidiary'] ?? '') . '/manager.php', 'label' => 'Back to My Dashboard'],
            'customer'   => ['url' => SITE_URL,                          'label' => 'Back to Home'],
        ];
        $back = $back_links[$_SESSION['role']] ?? ['url' => SITE_URL, 'label' => 'Back to Home'];
        ?>

        <div class="dashboard-header">
            <div>
                <h2><i class="fas fa-user-circle"></i> My Profile</h2>
                <p>Manage your personal information and password.</p>
            </div>
            <a href="<?= $back['url'] ?>" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> <?= $back['label'] ?>
            </a>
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

        <div class="two-col-grid">

            <!-- Profile Info -->
            <div class="dash-card">
                <h3><i class="fas fa-user"></i> Personal Information</h3>

                <!-- Profile Avatar -->
                <div class="profile-avatar-wrap">
                    <div class="profile-avatar">
                        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                    </div>
                    <div class="profile-avatar-info">
                        <h4><?= htmlspecialchars($user['full_name']) ?></h4>
                        <p><?= htmlspecialchars($user['email']) ?></p>
                        <span class="badge <?= $user['role'] === 'manager' ? 'badge-blue' : 'badge-green' ?>">
                            <?= ucfirst($user['role']) ?>
                        </span>
                    </div>
                </div>

                <form method="POST" action="" enctype="multipart/form-data">
                    <!-- Profile Picture -->
                    <div class="form-group">
                        <label><i class="fas fa-camera"></i> Profile Picture</label>
                        <div class="profile-pic-upload-wrap">
                            <div class="profile-pic-preview" id="picPreviewWrap">
                                <?php if (!empty($user['profile_pic']) && file_exists('../assets/images/profiles/' . $user['profile_pic'])): ?>
                                    <img src="<?= SITE_URL ?>/assets/images/profiles/<?= htmlspecialchars($user['profile_pic']) ?>"
                                        alt="Profile" id="picPreview">
                                <?php else: ?>
                                    <div class="profile-pic-placeholder" id="picPlaceholder">
                                        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                                    </div>
                                    <img src="" alt="Preview" id="picPreview" style="display:none;">
                                <?php endif; ?>
                            </div>
                            <div class="profile-pic-upload-info">
                                <input type="file" name="profile_pic" id="profilePicInput"
                                    accept="image/*" style="display:none;"
                                    onchange="previewProfilePic(this)">
                                <button type="button" onclick="document.getElementById('profilePicInput').click()"
                                    class="btn btn-outline" style="padding:8px 18px; font-size:13px;">
                                    <i class="fas fa-upload"></i> Upload Photo
                                </button>
                                <small style="display:block; margin-top:8px; color:var(--text-grey); font-size:12px;">
                                    JPG, PNG or WEBP. Max 3MB. Square image recommended.
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" name="full_name"
                            value="<?= htmlspecialchars($user['full_name']) ?>"
                            required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email"
                            value="<?= htmlspecialchars($user['email']) ?>"
                            disabled
                            style="background:var(--grey-light); cursor:not-allowed;">
                        <small style="color:var(--text-grey); font-size:12px;">
                            <i class="fas fa-lock"></i> Email cannot be changed.
                        </small>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="tel" name="phone"
                                value="<?= htmlspecialchars($user['phone']) ?>"
                                required>
                        </div>
                        <div class="form-group">
                            <label><i class="fab fa-whatsapp"></i> WhatsApp Number</label>
                            <input type="tel" name="whatsapp"
                                value="<?= htmlspecialchars($user['whatsapp']) ?>"
                                required>
                        </div>
                    </div>
                    <!-- Birthday -->
                    <div class="form-group">
                        <label><i class="fas fa-birthday-cake"></i> Birthday</label>
                        <div class="form-row">
                            <div class="form-group" style="margin-bottom:0;">
                                <select name="birth_month">
                                    <option value="">-- Month --</option>
                                    <?php
                                    $months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
                                    foreach ($months as $mi => $mn):
                                    ?>
                                        <option value="<?= $mi + 1 ?>" <?= $user['birth_month'] == ($mi + 1) ? 'selected' : '' ?>>
                                            <?= $mn ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <select name="birth_day">
                                    <option value="">-- Day --</option>
                                    <?php for ($d = 1; $d <= 31; $d++): ?>
                                        <option value="<?= $d ?>" <?= $user['birth_day'] == $d ? 'selected' : '' ?>>
                                            <?= $d ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Member Since</label>
                        <input type="text"
                            value="<?= date('d F Y', strtotime($user['created_at'])) ?>"
                            disabled
                            style="background:var(--grey-light); cursor:not-allowed;">
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-green" style="width:100%; padding:14px;">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </form>
            </div>

            <!-- Change Password -->
            <div class="dash-card">
                <h3><i class="fas fa-lock"></i> Change Password</h3>
                <p style="color:var(--text-grey); font-size:14px; margin-bottom:25px;">
                    For your security, choose a strong password that you don't use elsewhere.
                </p>

                <form method="POST" action="">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Current Password</label>
                        <div class="password-wrap">
                            <input type="password" name="current_password"
                                id="current_pass"
                                placeholder="Enter your current password"
                                required>
                            <span onclick="togglePassword('current_pass')" class="eye-icon">
                                <i class="fas fa-eye" id="current_pass-eye"></i>
                            </span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-key"></i> New Password</label>
                        <div class="password-wrap">
                            <input type="password" name="new_password"
                                id="new_pass"
                                placeholder="Minimum 6 characters"
                                required>
                            <span onclick="togglePassword('new_pass')" class="eye-icon">
                                <i class="fas fa-eye" id="new_pass-eye"></i>
                            </span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-key"></i> Confirm New Password</label>
                        <div class="password-wrap">
                            <input type="password" name="confirm_password"
                                id="confirm_pass"
                                placeholder="Repeat your new password"
                                required>
                            <span onclick="togglePassword('confirm_pass')" class="eye-icon">
                                <i class="fas fa-eye" id="confirm_pass-eye"></i>
                            </span>
                        </div>
                    </div>

                    <!-- Password Strength Indicator -->
                    <div class="form-group">
                        <div class="password-strength-wrap">
                            <div class="strength-bar" id="strengthBar"></div>
                        </div>
                        <small class="strength-text" id="strengthText"></small>
                    </div>

                    <button type="submit" name="change_password" class="btn btn-green" style="width:100%; padding:14px;">
                        <i class="fas fa-key"></i> Change Password
                    </button>
                </form>

                <!-- Quick Links -->
                <div style="margin-top:30px; padding-top:20px; border-top:2px solid var(--grey-light);">
                    <h4 style="margin-bottom:15px; font-size:15px;">
                        <i class="fas fa-th-large" style="color:var(--green);"></i>
                        Quick Access
                    </h4>
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <a href="<?= SITE_URL ?>/homes/customer.php" class="quick-action-btn">
                            <i class="fas fa-home"></i> My Flat Reservations
                        </a>
                        <a href="<?= SITE_URL ?>/water/customer.php" class="quick-action-btn">
                            <i class="fas fa-tint"></i> My Water Orders
                        </a>
                        <a href="<?= SITE_URL ?>/fanzone/customer.php" class="quick-action-btn">
                            <i class="fas fa-utensils"></i> My Fanzone Bookings
                        </a>
                        <a href="<?= SITE_URL ?>/realestate/customer.php" class="quick-action-btn">
                            <i class="fas fa-building"></i> My Enquiries
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>