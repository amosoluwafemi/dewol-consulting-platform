<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only realestate manager or superadmin
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] !== 'superadmin' &&
        ($_SESSION['role'] !== 'manager' || $_SESSION['subsidiary'] !== 'realestate'))
) {
    header("Location: ../auth/login.php");
    exit();
}

$success = '';
$error   = '';

$manager_id = $_SESSION['user_id'];

// Add property
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_property'])) {
    $title    = $conn->real_escape_string(trim($_POST['title']));
    $desc     = $conn->real_escape_string(trim($_POST['description']));
    $type     = $conn->real_escape_string($_POST['property_type']);
    $price    = (float)$_POST['price'];
    $location = $conn->real_escape_string(trim($_POST['location']));

    // Handle image upload
    $image_name = '';
    if (!empty($_FILES['image']['name'])) {
        $ext        = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $image_name = 'property_' . time() . '.' . $ext;
        $upload_dir = '../assets/images/realestate/';
        move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
    }

    if (empty($title) || empty($desc) || empty($location) || $price < 1) {
        $error = "Please fill in all required fields.";
    } else {
        $sql = "INSERT INTO realestate_properties 
                    (manager_id, title, description, property_type, price, location, images, is_available)
                VALUES 
                    ($manager_id, '$title', '$desc', '$type', $price, '$location', '$image_name', 1)";

        if ($conn->query($sql)) {
            $success = "Property listed successfully!";
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}

// Toggle property availability
if (isset($_GET['toggle_property'])) {
    $pid    = (int)$_GET['toggle_property'];
    $status = (int)$_GET['status'];
    $conn->query("UPDATE realestate_properties SET is_available=$status WHERE id=$pid AND manager_id=$manager_id");
    header("Location: manager.php");
    exit();
}

// Delete property
if (isset($_GET['delete_property'])) {
    $pid = (int)$_GET['delete_property'];
    $conn->query("DELETE FROM realestate_properties WHERE id=$pid AND manager_id=$manager_id");
    header("Location: manager.php");
    exit();
}

// Fetch this manager's properties
$properties = $conn->query("SELECT * FROM realestate_properties WHERE manager_id=$manager_id ORDER BY created_at DESC");

// Fetch enquiries for this manager's properties
$enquiries = $conn->query("
    SELECT e.*, p.title, p.property_type, u.full_name, u.whatsapp
    FROM realestate_enquiries e
    JOIN realestate_properties p ON p.id = e.property_id
    JOIN users u ON u.id = e.customer_id
    WHERE p.manager_id = $manager_id
    ORDER BY e.created_at DESC
");

// Counts
$total_props    = $conn->query("SELECT COUNT(*) as c FROM realestate_properties WHERE manager_id=$manager_id")->fetch_assoc()['c'];
$total_enquiries = $conn->query("SELECT COUNT(*) as c FROM realestate_enquiries e JOIN realestate_properties p ON p.id = e.property_id WHERE p.manager_id=$manager_id")->fetch_assoc()['c'];

$page_title = 'Real Estate Manager Dashboard';
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <div class="dashboard-header">
                    <div>
                        <h2><i class="fas fa-building"></i> Properties — Manager Dashboard</h2>
                        <p>Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> — Manage your property listings and enquiries.</p>
                    </div>
                    <a href="<?= SITE_URL ?>/auth/logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>

                <!-- Stats -->
                <div class="dashboard-stats">
                    <div class="dash-stat">
                        <i class="fas fa-building"></i>
                        <div>
                            <h3><?= $total_props ?></h3>
                            <p>My Listings</p>
                        </div>
                    </div>
                    <div class="dash-stat">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <h3><?= $total_enquiries ?></h3>
                            <p>Enquiries</p>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="dash-tabs">
                    <button class="tab-btn active" onclick="showTab('properties')">
                        <i class="fas fa-list"></i> My Listings
                    </button>
                    <button class="tab-btn" onclick="showTab('add-property')">
                        <i class="fas fa-plus"></i> Add Property
                    </button>
                    <button class="tab-btn" onclick="showTab('enquiries')">
                        <i class="fas fa-envelope"></i> Enquiries
                    </button>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
                <?php endif; ?>

                <!-- TAB: Properties -->
                <div class="tab-content active" id="tab-properties">
                    <div class="dash-card">
                        <h3><i class="fas fa-building"></i> My Property Listings</h3>
                        <div class="table-wrap">
                            <table class="dash-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Title</th>
                                        <th>Type</th>
                                        <th>Price</th>
                                        <th>Location</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($properties->num_rows > 0): ?>
                                        <?php $i = 1;
                                        while ($p = $properties->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $i++ ?></td>
                                                <td><strong><?= htmlspecialchars($p['title']) ?></strong></td>
                                                <td>
                                                    <?php if ($p['property_type'] === 'rent'): ?>
                                                        <span class="badge" style="background:#d1ecf1; color:#0c5460;">For Rent</span>
                                                    <?php else: ?>
                                                        <span class="badge" style="background:#d4edda; color:#155724;">For Sale</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><strong>₦<?= number_format($p['price'], 0) ?></strong></td>
                                                <td><?= htmlspecialchars($p['location']) ?></td>
                                                <td>
                                                    <?php if ($p['is_available']): ?>
                                                        <span class="badge badge-green">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-red">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                                        <?php if ($p['is_available']): ?>
                                                            <a href="?toggle_property=<?= $p['id'] ?>&status=0" class="btn-sm btn-red">
                                                                <i class="fas fa-eye-slash"></i> Hide
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="?toggle_property=<?= $p['id'] ?>&status=1" class="btn-sm btn-green-sm">
                                                                <i class="fas fa-eye"></i> Show
                                                            </a>
                                                        <?php endif; ?>
                                                        <a href="?delete_property=<?= $p['id'] ?>" class="btn-sm btn-red"
                                                            onclick="return confirm('Delete this property permanently?')">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" style="text-align:center; color:var(--text-grey); padding:30px;">
                                                No listings yet. Use "Add Property" tab to add one.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB: Add Property -->
                <div class="tab-content" id="tab-add-property">
                    <div class="dash-card" style="max-width:650px;">
                        <h3><i class="fas fa-plus"></i> Add New Property</h3>
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="form-group">
                                <label><i class="fas fa-heading"></i> Property Title</label>
                                <input type="text" name="title" placeholder="e.g. 3 Bedroom Flat at Ile-Oluji" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label><i class="fas fa-list"></i> Property Type</label>
                                    <select name="property_type" required>
                                        <option value="rent">For Rent</option>
                                        <option value="sale">For Sale</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-tag"></i> Price (₦)</label>
                                    <input type="number" name="price" min="1" placeholder="e.g. 250000" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-map-marker-alt"></i> Location</label>
                                <input type="text" name="location" placeholder="e.g. Adesanya Street, Ile-Oluji" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-align-left"></i> Description</label>
                                <textarea name="description" rows="5"
                                    placeholder="Describe the property — number of rooms, features, condition etc."
                                    required></textarea>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-image"></i> Property Image (Optional)</label>
                                <input type="file" name="image" accept="image/*">
                                <small style="color:var(--text-grey); font-size:12px;">
                                    Accepted: JPG, PNG, JPEG. Max 2MB recommended.
                                </small>
                            </div>
                            <button type="submit" name="add_property" class="btn btn-green" style="width:100%; padding:14px;">
                                <i class="fas fa-plus"></i> List This Property
                            </button>
                        </form>
                    </div>
                </div>

                <!-- TAB: Enquiries -->
                <div class="tab-content" id="tab-enquiries">
                    <div class="dash-card">
                        <h3><i class="fas fa-envelope"></i> Customer Enquiries</h3>
                        <p style="color:var(--text-grey); font-size:14px; margin-bottom:20px;">
                            Customers who enquire about your listings or want to discuss construction projects. Reach them directly on WhatsApp.
                        </p>
                        <div class="table-wrap">
                            <table class="dash-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Customer</th>
                                        <th>WhatsApp</th>
                                        <th>Property</th>
                                        <th>Type</th>
                                        <th>Message</th>
                                        <th>Date</th>
                                        <th>Reply</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($enquiries->num_rows > 0): ?>
                                        <?php $i = 1;
                                        while ($e = $enquiries->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $i++ ?></td>
                                                <td><strong><?= htmlspecialchars($e['full_name']) ?></strong></td>
                                                <td>
                                                    <a href="https://wa.me/<?= formatWA($e['whatsapp']) ?>" target="_blank" style="color:var(--green);">
                                                        <i class="fab fa-whatsapp"></i> <?= $e['whatsapp'] ?>
                                                    </a>
                                                </td>
                                                <td><?= htmlspecialchars($e['title']) ?></td>
                                                <td><span class="badge badge-blue"><?= ucfirst($e['property_type']) ?></span></td>
                                                <td style="max-width:200px; font-size:13px;">
                                                    <?= htmlspecialchars(substr($e['message'], 0, 100)) ?>...
                                                </td>
                                                <td><?= date('d M Y', strtotime($e['created_at'])) ?></td>
                                                <td>
                                                    <a href="https://wa.me/<?= formatWA($e['whatsapp']) ?>?text=Hello <?= urlencode($e['full_name']) ?>, regarding your enquiry on <?= urlencode($e['title']) ?>..."
                                                        target="_blank" class="btn-sm btn-green-sm">
                                                        <i class="fab fa-whatsapp"></i> Reply
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" style="text-align:center; color:var(--text-grey); padding:30px;">
                                                No enquiries yet.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <?php include '../includes/footer.php'; ?>
    </div><!-- end dashboard-main -->
</div><!-- end dashboard-layout -->