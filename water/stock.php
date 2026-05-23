<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only water manager or superadmin
if (!isset($_SESSION['user_id']) ||
    ($_SESSION['role'] !== 'superadmin' &&
    ($_SESSION['role'] !== 'manager' || $_SESSION['subsidiary'] !== 'water'))) {
    header("Location: ../auth/login.php");
    exit();
}

$success = '';
$error   = '';

// Handle stock update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $sachet_stock   = (int)$_POST['sachet_stock'];
    $bottle_stock   = (int)$_POST['bottle_stock'];
    $sachet_message = $conn->real_escape_string(trim($_POST['sachet_message']));
    $bottle_message = $conn->real_escape_string(trim($_POST['bottle_message']));

    $conn->query("UPDATE water_stock SET is_in_stock=$sachet_stock, out_of_stock_message='$sachet_message' WHERE product_type='sachet'");
    $conn->query("UPDATE water_stock SET is_in_stock=$bottle_stock, out_of_stock_message='$bottle_message' WHERE product_type='bottle'");

    $success = "Stock status updated successfully!";
}

// Fetch current stock status
$sachet = $conn->query("SELECT * FROM water_stock WHERE product_type='sachet'")->fetch_assoc();
$bottle = $conn->query("SELECT * FROM water_stock WHERE product_type='bottle'")->fetch_assoc();

$page_title = 'Manage Water Stock';
?>
<?php include '../includes/header.php'; ?>

<section class="dashboard-section">
    <div class="container">

        <div class="dashboard-header">
            <div>
                <h2><i class="fas fa-boxes"></i> Water Stock Manager</h2>
                <p>Control what products are currently available for customers to order.</p>
            </div>
            <a href="manager.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= $success ?>
            </div>
        <?php endif; ?>

        <div class="two-col-grid">

            <!-- Sachet Water Stock -->
            <div class="dash-card">
                <h3><i class="fas fa-shopping-bag"></i> Sachet Water Stock</h3>
                <div class="stock-status-display" style="margin-bottom:25px;">
                    <?php if($sachet['is_in_stock']): ?>
                        <div class="stock-badge in-stock">
                            <i class="fas fa-check-circle"></i>
                            Currently IN STOCK — Customers can order
                        </div>
                    <?php else: ?>
                        <div class="stock-badge out-stock">
                            <i class="fas fa-times-circle"></i>
                            Currently OUT OF STOCK
                        </div>
                        <p class="stock-msg-display">
                            Message shown to customers:<br>
                            <em>"<?= htmlspecialchars($sachet['out_of_stock_message']) ?>"</em>
                        </p>
                    <?php endif; ?>
                </div>

                <form method="POST" action="">
                    <div class="form-group">
                        <label><i class="fas fa-toggle-on"></i> Sachet Water Status</label>
                        <select name="sachet_stock" required>
                            <option value="1" <?= $sachet['is_in_stock'] ? 'selected' : '' ?>>
                                ✅ In Stock — Available to order
                            </option>
                            <option value="0" <?= !$sachet['is_in_stock'] ? 'selected' : '' ?>>
                                ❌ Out of Stock — Block orders
                            </option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-comment-alt"></i> Out of Stock Message</label>
                        <textarea name="sachet_message" rows="3"
                            placeholder="Message customers will see when out of stock"><?= htmlspecialchars($sachet['out_of_stock_message']) ?></textarea>
                    </div>

                    <!-- Bottle stock hidden fields to preserve -->
                    <input type="hidden" name="bottle_stock"   value="<?= $bottle['is_in_stock'] ?>">
                    <input type="hidden" name="bottle_message" value="<?= htmlspecialchars($bottle['out_of_stock_message']) ?>">

                    <button type="submit" name="update_stock" class="btn btn-green" style="width:100%; padding:12px;">
                        <i class="fas fa-save"></i> Update Sachet Status
                    </button>
                </form>
            </div>

            <!-- Bottle Water Stock -->
            <div class="dash-card">
                <h3><i class="fas fa-wine-bottle"></i> Bottle Water Stock</h3>
                <div class="stock-status-display" style="margin-bottom:25px;">
                    <?php if($bottle['is_in_stock']): ?>
                        <div class="stock-badge in-stock">
                            <i class="fas fa-check-circle"></i>
                            Currently IN STOCK — Customers can order
                        </div>
                    <?php else: ?>
                        <div class="stock-badge out-stock">
                            <i class="fas fa-times-circle"></i>
                            Currently OUT OF STOCK
                        </div>
                        <p class="stock-msg-display">
                            Message shown to customers:<br>
                            <em>"<?= htmlspecialchars($bottle['out_of_stock_message']) ?>"</em>
                        </p>
                    <?php endif; ?>
                </div>

                <form method="POST" action="">
                    <div class="form-group">
                        <label><i class="fas fa-toggle-on"></i> Bottle Water Status</label>
                        <select name="bottle_stock" required>
                            <option value="1" <?= $bottle['is_in_stock'] ? 'selected' : '' ?>>
                                ✅ In Stock — Available to order
                            </option>
                            <option value="0" <?= !$bottle['is_in_stock'] ? 'selected' : '' ?>>
                                ❌ Out of Stock — Block orders
                            </option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-comment-alt"></i> Out of Stock Message</label>
                        <textarea name="bottle_message" rows="3"
                            placeholder="Message customers will see when out of stock"><?= htmlspecialchars($bottle['out_of_stock_message']) ?></textarea>
                    </div>

                    <!-- Sachet stock hidden fields to preserve -->
                    <input type="hidden" name="sachet_stock"   value="<?= $sachet['is_in_stock'] ?>">
                    <input type="hidden" name="sachet_message" value="<?= htmlspecialchars($sachet['out_of_stock_message']) ?>">

                    <button type="submit" name="update_stock" class="btn btn-green" style="width:100%; padding:12px;">
                        <i class="fas fa-save"></i> Update Bottle Status
                    </button>
                </form>
            </div>

        </div>

    </div>
</section>

<?php include '../includes/footer.php'; ?>