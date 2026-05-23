<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only customers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];
$success = '';
$error   = '';

// Get property if passed
$property_id = isset($_GET['property_id']) ? (int)$_GET['property_id'] : 0;
$property    = null;

if ($property_id > 0) {
    $result = $conn->query("SELECT p.*, u.full_name, u.whatsapp FROM realestate_properties p JOIN users u ON u.id = p.manager_id WHERE p.id = $property_id");
    if ($result->num_rows > 0) {
        $property = $result->fetch_assoc();
    }
}

// Handle construction enquiry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_enquiry'])) {
    $pid     = (int)$_POST['property_id'];
    $message = $conn->real_escape_string(trim($_POST['message']));
    $wa      = $conn->real_escape_string($_SESSION['whatsapp']);

    if (empty($message)) {
        $error = "Please enter your message.";
    } else {
        $sql = "INSERT INTO realestate_enquiries 
                    (property_id, customer_id, message, whatsapp_number)
                VALUES 
                    ($pid, $customer_id, '$message', '$wa')";

        if ($conn->query($sql)) {
            // Get agent whatsapp
            $agent = $conn->query("SELECT u.whatsapp, p.title FROM realestate_properties p JOIN users u ON u.id = p.manager_id WHERE p.id = $pid")->fetch_assoc();
            $success = "Enquiry sent! You can also reach the agent directly on WhatsApp.";
            require_once '../includes/log_customer.php';
            logCustomerActivity(
                $conn,
                $customer_id,
                'realestate',
                'Sent a property enquiry',
                'Message: ' . substr($_POST['message'], 0, 100),
                0
            );
            // Notify real estate manager
            require_once '../includes/notify.php';
            notifySubsidiaryManager(
                $conn,
                'realestate',
                '🏢 New Property Enquiry!',
                $_SESSION['full_name'] . ' sent an enquiry about a property.',
                'fa-building',
                'green',
                '/dewol/realestate/manager.php'
            );
            $agent_wa = $agent['whatsapp'] ?? '';
            $agent_title = urlencode($agent['title'] ?? 'your property');
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}

// Fetch all properties
$properties = $conn->query("SELECT p.*, u.full_name FROM realestate_properties p JOIN users u ON u.id = p.manager_id WHERE p.is_available=1 ORDER BY p.created_at DESC");

// Fetch my enquiries
$my_enquiries = $conn->query("
    SELECT e.*, p.title, p.property_type, u.full_name as agent_name, u.whatsapp as agent_wa
    FROM realestate_enquiries e
    JOIN realestate_properties p ON p.id = e.property_id
    JOIN users u ON u.id = p.manager_id
    WHERE e.customer_id = $customer_id
    ORDER BY e.created_at DESC
");

$page_title = 'Real Estate — Enquiry';
?>
<?php include '../includes/header.php'; ?>

<section class="dashboard-section">
    <div class="container">

        <div class="dashboard-header">
            <div>
                <h2><i class="fas fa-building"></i> D-Wol Real Estate</h2>
                <p>Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> — Submit an enquiry or discuss a construction project.</p>
            </div>
            <a href="index.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= $success ?>
                <?php if(!empty($agent_wa)): ?>
                <br><br>
                <a href="https://wa.me/<?= $agent_wa ?>?text=Hello, I sent an enquiry about <?= $agent_title ?> on the Dewol website." 
                   target="_blank" class="btn btn-green">
                    <i class="fab fa-whatsapp"></i> Open WhatsApp Chat with Agent
                </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <div class="two-col-grid">

            <!-- Enquiry Form -->
            <div class="dash-card">
                <h3><i class="fas fa-hard-hat"></i> Send an Enquiry / Construction Discussion</h3>
                <p style="color:var(--text-grey); font-size:14px; margin-bottom:20px;">
                    Whether you want to know more about a property or discuss a construction project — send us a message and our agent will reach out via WhatsApp.
                </p>

                <form method="POST" action="">
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Select Property (Optional)</label>
                        <select name="property_id">
                            <option value="0">-- General Enquiry / Construction Project --</option>
                            <?php
                                $properties->data_seek(0);
                                while($p = $properties->fetch_assoc()):
                            ?>
                            <option value="<?= $p['id'] ?>"
                                <?= ($property && $property['id'] == $p['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['title']) ?> (<?= ucfirst($p['property_type']) ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-comment-alt"></i> Your Message</label>
                        <textarea name="message" rows="6"
                            placeholder="Describe what you need — property interest, construction project details, location, budget etc."
                            required></textarea>
                    </div>

                    <div class="form-group" style="background:var(--grey-light); padding:15px; border-radius:8px; border-left:4px solid var(--green);">
                        <p style="font-size:13px; color:var(--text-grey);">
                            <i class="fab fa-whatsapp" style="color:var(--green);"></i>
                            Our agent will contact you on your registered WhatsApp number:
                            <strong><?= htmlspecialchars($_SESSION['whatsapp']) ?></strong>
                        </p>
                    </div>

                    <button type="submit" name="send_enquiry" class="btn btn-green" style="width:100%; padding:14px;">
                        <i class="fas fa-paper-plane"></i> Send Enquiry
                    </button>
                </form>
            </div>

            <!-- Property Info -->
            <?php if($property): ?>
            <div class="dash-card">
                <h3><i class="fas fa-info-circle"></i> Property Details</h3>
                <div class="property-detail-card">
                    <?php if(!empty($property['images'])): ?>
                        <img src="../assets/images/realestate/<?= htmlspecialchars($property['images']) ?>"
                             alt="<?= htmlspecialchars($property['title']) ?>"
                             style="width:100%; border-radius:8px; margin-bottom:15px;">
                    <?php else: ?>
                        <div class="property-no-image" style="margin-bottom:15px; height:150px;">
                            <i class="fas fa-building"></i>
                        </div>
                    <?php endif; ?>
                    <h4><?= htmlspecialchars($property['title']) ?></h4>
                    <p style="color:var(--orange-solid); font-weight:600; margin:5px 0;">
                        <?= ucfirst($property['property_type']) ?> — ₦<?= number_format($property['price'], 0) ?>
                    </p>
                    <p style="color:var(--text-grey); font-size:13px; margin-bottom:10px;">
                        <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($property['location']) ?>
                    </p>
                    <p style="font-size:14px; line-height:1.7; color:var(--text-grey);">
                        <?= htmlspecialchars($property['description']) ?>
                    </p>
                    <a href="https://wa.me/<?= $property['whatsapp'] ?>?text=Hi, I am interested in: <?= urlencode($property['title']) ?>"
                       target="_blank" class="btn btn-green" style="width:100%; text-align:center; margin-top:15px;">
                        <i class="fab fa-whatsapp"></i> Chat Agent Directly
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="dash-card">
                <h3><i class="fas fa-lightbulb"></i> What We Can Help With</h3>
                <div class="help-list">
                    <div class="help-item">
                        <i class="fas fa-home"></i>
                        <div>
                            <h4>Property Rentals</h4>
                            <p>Find affordable and quality rental properties in Ile-Oluji.</p>
                        </div>
                    </div>
                    <div class="help-item">
                        <i class="fas fa-building"></i>
                        <div>
                            <h4>Property Sales</h4>
                            <p>Buy verified landed properties and houses at the best prices.</p>
                        </div>
                    </div>
                    <div class="help-item">
                        <i class="fas fa-hard-hat"></i>
                        <div>
                            <h4>Construction Supervision</h4>
                            <p>Let our experienced agents supervise your building project from start to finish.</p>
                        </div>
                    </div>
                    <div class="help-item">
                        <i class="fab fa-whatsapp"></i>
                        <div>
                            <h4>Direct Agent Chat</h4>
                            <p>All agents are reachable via WhatsApp for quick and personal responses.</p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>

        <!-- My Enquiries -->
        <div class="dash-card" style="margin-top:30px;">
            <h3><i class="fas fa-list"></i> My Enquiries</h3>
            <div class="table-wrap">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Property / Project</th>
                            <th>Type</th>
                            <th>Message</th>
                            <th>Agent</th>
                            <th>Agent WhatsApp</th>
                            <th>Date Sent</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if($my_enquiries->num_rows > 0): ?>
                        <?php $i = 1; while($e = $my_enquiries->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= htmlspecialchars($e['title']) ?></td>
                            <td><span class="badge badge-blue"><?= ucfirst($e['property_type']) ?></span></td>
                            <td style="max-width:200px; font-size:13px;"><?= htmlspecialchars(substr($e['message'], 0, 80)) ?>...</td>
                            <td><?= htmlspecialchars($e['agent_name']) ?></td>
                            <td>
                                <a href="https://wa.me/<?= $e['agent_wa'] ?>" target="_blank" style="color:var(--green);">
                                    <i class="fab fa-whatsapp"></i> <?= $e['agent_wa'] ?>
                                </a>
                            </td>
                            <td><?= date('d M Y', strtotime($e['created_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center; color:var(--text-grey); padding:30px;">
                                No enquiries sent yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>

<?php include '../includes/footer.php'; ?>