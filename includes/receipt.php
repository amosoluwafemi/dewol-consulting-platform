<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "/auth/login.php");
    exit();
}

$type = $_GET['type'] ?? '';
$id   = (int)($_GET['id'] ?? 0);
$data = null;

if ($type === 'water' && $id > 0) {
    $result = $conn->query("
        SELECT o.*, u.full_name, u.email, u.phone, u.whatsapp
        FROM water_orders o
        JOIN users u ON u.id = o.customer_id
        WHERE o.id = $id
    ");
    $data = $result->fetch_assoc();
} elseif ($type === 'homes' && $id > 0) {
    $result = $conn->query("
        SELECT r.*, u.full_name, u.email, u.phone, u.whatsapp
        FROM homes_reservations r
        JOIN users u ON u.id = r.customer_id
        WHERE r.id = $id
    ");
    $data = $result->fetch_assoc();
} elseif ($type === 'fanzone' && $id > 0) {
    $result = $conn->query("
        SELECT o.*, u.full_name, u.email, u.phone, u.whatsapp,
               m.item_name, m.category
        FROM fanzone_orders o
        JOIN users u ON u.id = o.customer_id
        JOIN fanzone_menu m ON m.id = o.item_id
        WHERE o.id = $id
    ");
    $data = $result->fetch_assoc();
}

if (!$data) {
    die("<p style='font-family:Arial; padding:30px; color:red;'>Receipt not found.</p>");
}

// Subsidiary config
$subsidiary_config = [
    'homes' => [
        'name'     => 'D-Wol Homes',
        'tagline'  => 'Premium Apartment Service',
        'color'    => '#1a7a1a',
        'logo'     => '../assets/images/homes/homes logo.png',
        'icon'     => '🏠'
    ],
    'water' => [
        'name'     => 'D-Wol Table Water',
        'tagline'  => 'Clean Water Delivered to You',
        'color'    => '#17a2b8',
        'logo'     => '../assets/images/water/water logo.png',
        'icon'     => '💧'
    ],
    'fanzone' => [
        'name'     => 'Fanzone Sport Lounge and Bar',
        'tagline'  => 'Food, Drinks & Great Vibes',
        'color'    => '#ff6a00',
        'logo'     => '../assets/images/fanzone/Fanzone logo.jpg',
        'icon'     => '🍽️'
    ]
];

$config         = $subsidiary_config[$type] ?? $subsidiary_config['homes'];
$receipt_number = strtoupper($type) . '-' . str_pad($id, 5, '0', STR_PAD_LEFT);
$date_issued    = date('d F Y, h:i A');

// Check if logo exists
$logo_exists = file_exists($config['logo']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt <?= $receipt_number ?> | <?= $config['name'] ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            padding: 30px 20px;
        }

        .receipt {
            background: white;
            width: 100%;
            max-width: 620px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        /* ===== WATERMARK ===== */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            opacity: 0.04;
            z-index: 0;
            pointer-events: none;
            width: 400px;
            text-align: center;
        }

        .watermark img {
            width: 100%;
            filter: grayscale(100%);
        }

        .watermark-text {
            font-size: 60px;
            font-weight: 900;
            color: #000;
            letter-spacing: 3px;
            line-height: 1;
        }

        /* ===== HEADER ===== */
        .receipt-header {
            background: <?= $config['color'] ?>;
            color: white;
            padding: 0;
            position: relative;
            z-index: 1;
        }

        .receipt-header-top {
            background: White;
            padding: 20px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .receipt-dewol-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .receipt-dewol-logo {
            width: 55px;
            height: 55px;
            object-fit: contain;
            border-radius: 8px;
            background: white;
            padding: 4px;
        }

        .receipt-dewol-text h2 {
            font-size: 20px;
            font-weight: 900;
            letter-spacing: 1px;
            color: #000;
        }

        .receipt-dewol-text p {
            font-size: 11px;
            opacity: 0.85;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .receipt-official-badge {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.4);
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        /* Subsidiary Header */
        .receipt-sub-header {
            background: <?= $config['color'] ?>;
            padding: 15px 30px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .receipt-sub-logo {
            width: 45px;
            height: 45px;
            object-fit: contain;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.2);
            padding: 5px;
        }

        .receipt-sub-text h3 {
            font-size: 16px;
            font-weight: 700;
            color: white;
        }

        .receipt-sub-text p {
            font-size: 12px;
            opacity: 0.85;
            color: white;
        }

        /* ===== BODY ===== */
        .receipt-body {
            padding: 30px;
            position: relative;
            z-index: 1;
        }

        .receipt-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px dashed #eee;
            flex-wrap: wrap;
            gap: 10px;
        }

        .receipt-meta-item h3 {
            font-size: 11px;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }

        .receipt-meta-item p {
            font-size: 14px;
            font-weight: 700;
            color: #333;
        }

        .receipt-section {
            margin-bottom: 20px;
        }

        .receipt-section h4 {
            font-size: 11px;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid #eee;
        }

        .receipt-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 14px;
            border-bottom: 1px solid #f9f9f9;
        }

        .receipt-row span:first-child {
            color: #666;
        }

        .receipt-row span:last-child {
            font-weight: 600;
            color: #333;
        }

        /* Status Badge */
        .receipt-status {
            text-align: center;
            margin: 20px 0;
        }

        .status-confirmed {
            display: inline-block;
            background: #d4edda;
            color: #155724;
            padding: 8px 25px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 700;
            border: 2px solid #c3e6cb;
        }

        /* Total */
        .receipt-total {
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px -30px -30px;
            background: <?= $config['color'] ?>;
        }

        .receipt-total h3 {
            font-size: 15px;
            opacity: 0.9;
        }

        .receipt-total h2 {
            font-size: 28px;
            font-weight: 900;
        }

        /* Footer */
        .receipt-footer {
            text-align: center;
            padding: 20px 30px;
            background: #f9f9f9;
            font-size: 12px;
            color: #999;
            line-height: 1.8;
            position: relative;
            z-index: 1;
        }

        .receipt-footer .subsidiary-footer {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 8px;
            font-size: 13px;
            color: <?= $config['color'] ?>;
            font-weight: 700;
        }

        /* Print Button */
        .print-btn {
            display: block;
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #ff6a00, #ee0979);
            color: white;
            border: none;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            font-family: Arial;
            letter-spacing: 1px;
            position: relative;
            z-index: 1;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .print-btn {
                display: none;
            }

            .receipt {
                box-shadow: none;
                border-radius: 0;
                max-width: 100%;
            }
        }
    </style>
</head>

<body>

    <div class="receipt">

        <!-- Watermark -->
        <div class="watermark">
            <?php if ($logo_exists): ?>
                <img src="<?= $config['logo'] ?>" alt="watermark">
            <?php else: ?>
                <div class="watermark-text"><?= $config['icon'] ?></div>
            <?php endif; ?>
        </div>

        <!-- Main Dewol Header -->
        <div class="receipt-header-top">
            <div class="receipt-dewol-brand">
                <?php if (file_exists('../assets/images/logo/D-WOL logo.png')): ?>
                    <img src="../assets/images/logo/D-WOL logo.png"
                        alt="D-wolhomes Logo" class="receipt-dewol-logo">
                <?php else: ?>
                    <div style="width:55px; height:55px; background:rgba(255,255,255,0.2); border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:24px;">🏢</div>
                <?php endif; ?>
                <div class="receipt-dewol-text">
                    <h2>D-WOL</h2>
                    <p>Consulting Limited</p>
                </div>
            </div>
            <div class="receipt-official-badge">
                📄 Official Receipt
            </div>
        </div>

        <!-- Subsidiary Header -->
        <div class="receipt-sub-header">
            <?php if ($logo_exists): ?>
                <img src="<?= $config['logo'] ?>" alt="<?= $config['name'] ?>" class="receipt-sub-logo">
            <?php else: ?>
                <div style="width:45px; height:45px; background:rgba(255,255,255,0.2); border-radius:6px; display:flex; align-items:center; justify-content:center; font-size:22px;"><?= $config['icon'] ?></div>
            <?php endif; ?>
            <div class="receipt-sub-text">
                <h3><?= $config['name'] ?></h3>
                <p><?= $config['tagline'] ?></p>
            </div>
        </div>

        <!-- Body -->
        <div class="receipt-body">

            <!-- Receipt Meta -->
            <div class="receipt-meta">
                <div class="receipt-meta-item">
                    <h3>Receipt No.</h3>
                    <p><?= $receipt_number ?></p>
                </div>
                <div class="receipt-meta-item">
                    <h3>Date Issued</h3>
                    <p><?= $date_issued ?></p>
                </div>
                <div class="receipt-meta-item">
                    <h3>Subsidiary</h3>
                    <p style="color:<?= $config['color'] ?>;"><?= $config['icon'] ?> <?= $config['name'] ?></p>
                </div>
            </div>

            <!-- Customer Info -->
            <div class="receipt-section">
                <h4>Customer Information</h4>
                <div class="receipt-row">
                    <span>Full Name</span>
                    <span><?= htmlspecialchars($data['full_name']) ?></span>
                </div>
                <div class="receipt-row">
                    <span>Email</span>
                    <span><?= htmlspecialchars($data['email']) ?></span>
                </div>
                <div class="receipt-row">
                    <span>Phone</span>
                    <span><?= htmlspecialchars($data['phone']) ?></span>
                </div>
                <div class="receipt-row">
                    <span>WhatsApp</span>
                    <span><?= htmlspecialchars($data['whatsapp']) ?></span>
                </div>
            </div>

            <!-- Order Details -->
            <div class="receipt-section">
                <h4>
                    <?php
                    if ($type === 'water')   echo 'Order Details';
                    if ($type === 'homes')   echo 'Reservation Details';
                    if ($type === 'fanzone') echo 'Order Details';
                    ?>
                </h4>

                <?php if ($type === 'water'): ?>
                    <div class="receipt-row">
                        <span>Sachet Water</span>
                        <span><?= $data['sachet_quantity'] ?> bag(s) × ₦600</span>
                    </div>
                    <div class="receipt-row">
                        <span>Bottle Water</span>
                        <span><?= $data['bottle_quantity'] ?> pack(s) × ₦1,200</span>
                    </div>
                    <div class="receipt-row">
                        <span>Delivery Location</span>
                        <span><?= htmlspecialchars($data['delivery_location']) ?></span>
                    </div>
                    <div class="receipt-row">
                        <span>Order Status</span>
                        <span><?= ucfirst($data['order_status']) ?></span>
                    </div>

                <?php elseif ($type === 'homes'): ?>
                    <?php
                    // Fetch updated price from flats table
                    $flat_info = $conn->query("
                        SELECT price_per_day FROM homes_flats
                        WHERE flat_number = '{$data['flat_number']}'
                        LIMIT 1
                    ")->fetch_assoc();
                    $price_per_day = $flat_info['price_per_day'] ?? ($data['total_days'] > 0 ? round($data['total_amount'] / $data['total_days']) : 0);
                    ?>
                    <div class="receipt-row">
                        <span>Flat Number</span>
                        <span><?= htmlspecialchars($data['flat_number']) ?></span>
                    </div>
                    <div class="receipt-row">
                        <span>Check-in Date</span>
                        <span><?= date('d F Y', strtotime($data['checkin_date'])) ?></span>
                    </div>
                    <div class="receipt-row">
                        <span>Check-out Date</span>
                        <span><?= date('d F Y', strtotime($data['checkout_date'])) ?></span>
                    </div>
                    <div class="receipt-row">
                        <span>Total Days</span>
                        <span><?= $data['total_days'] ?> day(s)</span>
                    </div>
                    <div class="receipt-row">
                        <span>Price Per Day</span>
                        <span>₦<?= number_format($price_per_day, 0) ?></span>
                    </div>

                <?php elseif ($type === 'fanzone'): ?>
                    <div class="receipt-row">
                        <span>Item</span>
                        <span><?= htmlspecialchars($data['item_name']) ?></span>
                    </div>
                    <div class="receipt-row">
                        <span>Category</span>
                        <span><?= ucfirst($data['category']) ?></span>
                    </div>
                    <div class="receipt-row">
                        <span>Quantity</span>
                        <span><?= $data['quantity'] ?></span>
                    </div>
                <?php endif; ?>

                <div class="receipt-row">
                    <span>Payment Status</span>
                    <span><?= ucfirst($data['payment_status']) ?></span>
                </div>
            </div>

            <!-- Status -->
            <div class="receipt-status">
                <span class="status-confirmed">✅ Payment Confirmed</span>
            </div>

            <!-- Total -->
            <div class="receipt-total">
                <h3>Total Amount Paid</h3>
                <h2>₦<?= number_format($data['total_amount'], 0) ?></h2>
            </div>

        </div>

        <!-- Footer -->
        <div class="receipt-footer">
            <div class="subsidiary-footer">
                <?= $config['icon'] ?> <?= $config['name'] ?>
            </div>
            <p><strong>D-WOL Consulting Limited</strong></p>
            <p>Ile-Oluji, Ondo State, Nigeria 🇳🇬</p>
            <p>info@askdrwole.com</p>
            <p style="margin-top:8px; color:#bbb;">
                This is an official receipt. Thank you for your patronage!
            </p>
        </div>

        <!-- Print Button -->
        <button class="print-btn" onclick="window.print()">
            🖨️ PRINT / SAVE AS PDF
        </button>

    </div>

</body>

</html>