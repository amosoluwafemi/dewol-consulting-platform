<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';

/**
 * Send email notification to customer
 */
function sendEmail($to_email, $to_name, $subject, $body) {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; // Change to your SMTP host
        $mail->SMTPAuth   = true;
        $mail->Username   = 'info@askdrwole.com'; // Your email
        $mail->Password   = 'YOUR_EMAIL_APP_PASSWORD'; // Your app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom('info@askdrwole.com', 'Dewol Consulting Limited');
        $mail->addAddress($to_email, $to_name);
        $mail->addReplyTo('info@askdrwole.com', 'Dewol Consulting Limited');

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = emailTemplate($subject, $body, $to_name);
        $mail->AltBody = strip_tags($body);

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("Email error: " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Beautiful email template
 */
function emailTemplate($subject, $body, $name) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . $subject . '</title>
    </head>
    <body style="margin:0; padding:0; background:#f5f5f5; font-family:Arial,sans-serif;">

        <!-- Wrapper -->
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f5; padding:30px 0;">
        <tr><td align="center">
        <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%;">

            <!-- Header -->
            <tr>
                <td style="background:linear-gradient(135deg,#ff6a00,#ee0979); padding:30px; text-align:center; border-radius:12px 12px 0 0;">
                    <h1 style="color:white; margin:0; font-size:28px; font-weight:900; letter-spacing:2px;">DEWOL</h1>
                    <p style="color:rgba(255,255,255,0.85); margin:5px 0 0; font-size:12px; letter-spacing:4px; text-transform:uppercase;">Consulting Limited</p>
                </td>
            </tr>

            <!-- Body -->
            <tr>
                <td style="background:white; padding:40px 35px;">
                    <p style="color:#333; font-size:16px; margin:0 0 20px;">Hello <strong>' . $name . '</strong>,</p>
                    ' . $body . '
                    <br>
                    <p style="color:#666; font-size:14px; margin:20px 0 0;">Best regards,<br><strong style="color:#1a7a1a;">Dewol Consulting Limited</strong></p>
                </td>
            </tr>

            <!-- Footer -->
            <tr>
                <td style="background:#0a0a0a; padding:20px 35px; text-align:center; border-radius:0 0 12px 12px;">
                    <p style="color:#888; font-size:12px; margin:0;">
                        © ' . date('Y') . ' Dewol Consulting Limited · Ile-Oluji, Ondo State, Nigeria 🇳🇬
                    </p>
                    <p style="color:#666; font-size:11px; margin:8px 0 0;">
                        info@askdrwole.com
                    </p>
                </td>
            </tr>

        </table>
        </td></tr>
        </table>

    </body>
    </html>';
}

/**
 * Send order confirmation email
 */
function sendOrderConfirmation($conn, $order_id, $type) {
    require_once __DIR__ . '/db.php';

    if ($type === 'water') {
        $order = $conn->query("
            SELECT o.*, u.full_name, u.email
            FROM water_orders o
            JOIN users u ON u.id = o.customer_id
            WHERE o.id = $order_id
        ")->fetch_assoc();

        if (!$order) return;

        $subject = '✅ Water Order Confirmed — Dewol Table Water';
        $body    = '
            <div style="background:#d4edda; border-left:4px solid #1a7a1a; padding:15px 20px; border-radius:8px; margin-bottom:20px;">
                <h3 style="color:#155724; margin:0 0 5px;">Your water order has been confirmed! 💧</h3>
                <p style="color:#155724; margin:0; font-size:14px;">We are processing your order and will deliver shortly.</p>
            </div>
            <table width="100%" style="border-collapse:collapse; font-size:14px;">
                <tr style="background:#f9f9f9;">
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold; width:40%;">Order ID</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">#' . str_pad($order_id, 5, '0', STR_PAD_LEFT) . '</td>
                </tr>
                <tr>
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Sachet Water</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . $order['sachet_quantity'] . ' bag(s)</td>
                </tr>
                <tr style="background:#f9f9f9;">
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Bottle Water</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . $order['bottle_quantity'] . ' pack(s)</td>
                </tr>
                <tr>
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Delivery Location</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . htmlspecialchars($order['delivery_location']) . '</td>
                </tr>
                <tr style="background:#f9f9f9;">
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Total Amount</td>
                    <td style="padding:10px 15px; border:1px solid #eee; color:#1a7a1a; font-weight:bold;">₦' . number_format($order['total_amount'], 0) . '</td>
                </tr>
            </table>
            <p style="font-size:14px; color:#666; margin-top:20px;">
                Thank you for choosing D-Wol Table Water! 🙏
            </p>';

        sendEmail($order['email'], $order['full_name'], $subject, $body);

    } elseif ($type === 'homes') {
        $reservation = $conn->query("
            SELECT r.*, u.full_name, u.email
            FROM homes_reservations r
            JOIN users u ON u.id = r.customer_id
            WHERE r.id = $order_id
        ")->fetch_assoc();

        if (!$reservation) return;

        $subject = '✅ Flat Reservation Confirmed — D-Wol Homes';
        $body    = '
            <div style="background:#d4edda; border-left:4px solid #1a7a1a; padding:15px 20px; border-radius:8px; margin-bottom:20px;">
                <h3 style="color:#155724; margin:0 0 5px;">Your flat reservation has been confirmed! 🏠</h3>
                <p style="color:#155724; margin:0; font-size:14px;">We look forward to hosting you at D-Wol Homes!</p>
            </div>
            <table width="100%" style="border-collapse:collapse; font-size:14px;">
                <tr style="background:#f9f9f9;">
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold; width:40%;">Reservation ID</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">#' . str_pad($order_id, 5, '0', STR_PAD_LEFT) . '</td>
                </tr>
                <tr>
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Flat Number</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . htmlspecialchars($reservation['flat_number']) . '</td>
                </tr>
                <tr style="background:#f9f9f9;">
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Check-in Date</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . date('d F Y', strtotime($reservation['checkin_date'])) . '</td>
                </tr>
                <tr>
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Check-out Date</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . date('d F Y', strtotime($reservation['checkout_date'])) . '</td>
                </tr>
                <tr style="background:#f9f9f9;">
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Total Days</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . $reservation['total_days'] . ' day(s)</td>
                </tr>
                <tr>
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Total Amount</td>
                    <td style="padding:10px 15px; border:1px solid #eee; color:#1a7a1a; font-weight:bold;">₦' . number_format($reservation['total_amount'], 0) . '</td>
                </tr>
            </table>
            <p style="font-size:14px; color:#666; margin-top:20px;">
                Thank you for choosing D-Wol Homes! We look forward to your stay! 🙏
            </p>';

        sendEmail($reservation['email'], $reservation['full_name'], $subject, $body);

    } elseif ($type === 'fanzone') {
        $booking = $conn->query("
            SELECT b.*, u.full_name, u.email
            FROM fanzone_bookings b
            JOIN users u ON u.id = b.customer_id
            WHERE b.id = $order_id
        ")->fetch_assoc();

        if (!$booking) return;

        $subject = '✅ Lounge Booking Confirmed — Fanzone Spot & Lounge';
        $body    = '
            <div style="background:#d4edda; border-left:4px solid #1a7a1a; padding:15px 20px; border-radius:8px; margin-bottom:20px;">
                <h3 style="color:#155724; margin:0 0 5px;">Your lounge booking has been approved! 🍽️</h3>
                <p style="color:#155724; margin:0; font-size:14px;">We are excited to host you at Fanzone Spot & Lounge!</p>
            </div>
            <table width="100%" style="border-collapse:collapse; font-size:14px;">
                <tr style="background:#f9f9f9;">
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold; width:40%;">Booking ID</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">#' . str_pad($order_id, 5, '0', STR_PAD_LEFT) . '</td>
                </tr>
                <tr>
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Booking Date</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . date('d F Y', strtotime($booking['booking_date'])) . '</td>
                </tr>
                <tr style="background:#f9f9f9;">
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Start Time</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . date('h:i A', strtotime($booking['start_time'])) . '</td>
                </tr>
                <tr>
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">End Time</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . date('h:i A', strtotime($booking['end_time'])) . '</td>
                </tr>
            </table>
            <p style="font-size:14px; color:#666; margin-top:20px;">
                See you soon at Fanzone! 🎉
            </p>';

        sendEmail($booking['email'], $booking['full_name'], $subject, $body);
    }
}

/**
 * Send rejection email
 */
function sendRejectionEmail($conn, $order_id, $type) {
    $templates = [
        'water' => [
            'table'   => 'water_orders',
            'join'    => 'water_orders o JOIN users u ON u.id = o.customer_id',
            'subject' => '❌ Order Update — D-Wol Table Water',
            'msg'     => 'Unfortunately your water order has been cancelled.',
            'icon'    => '💧'
        ],
        'homes' => [
            'table'   => 'homes_reservations',
            'join'    => 'homes_reservations r JOIN users u ON u.id = r.customer_id',
            'subject' => '❌ Reservation Update — D-Wol Homes',
            'msg'     => 'Unfortunately your flat reservation could not be confirmed.',
            'icon'    => '🏠'
        ],
        'fanzone' => [
            'table'   => 'fanzone_bookings',
            'join'    => 'fanzone_bookings b JOIN users u ON u.id = b.customer_id',
            'subject' => '❌ Booking Update — Fanzone Spot & Lounge',
            'msg'     => 'Unfortunately your lounge booking could not be approved.',
            'icon'    => '🍽️'
        ]
    ];

    $t      = $templates[$type] ?? null;
    if (!$t) return;

    $alias  = substr($t['join'], 0, 1);
    $result = $conn->query("SELECT u.full_name, u.email FROM {$t['join']} WHERE {$alias}.id = $order_id");
    $data   = $result ? $result->fetch_assoc() : null;
    if (!$data) return;

    $body = '
        <div style="background:#f8d7da; border-left:4px solid #dc3545; padding:15px 20px; border-radius:8px; margin-bottom:20px;">
            <h3 style="color:#721c24; margin:0 0 5px;">' . $t['icon'] . ' ' . $t['msg'] . '</h3>
            <p style="color:#721c24; margin:0; font-size:14px;">Please contact us on WhatsApp for more information.</p>
        </div>
        <p style="font-size:14px; color:#666;">
            We apologize for any inconvenience. Please feel free to try again or contact our team directly for assistance.
        </p>
        <p style="font-size:14px; color:#666; margin-top:15px;">
            Thank you for your understanding. 🙏
        </p>';

    sendEmail($data['email'], $data['full_name'], $t['subject'], $body);
}

/**
 * Send delivery email
 */
function sendDeliveryEmail($conn, $order_id) {
    $order = $conn->query("
        SELECT o.*, u.full_name, u.email
        FROM water_orders o
        JOIN users u ON u.id = o.customer_id
        WHERE o.id = $order_id
    ")->fetch_assoc();

    if (!$order) return;

    $subject = '🚚 Order Delivered — D-Wol Table Water';
    $body    = '
        <div style="background:#d1ecf1; border-left:4px solid #17a2b8; padding:15px 20px; border-radius:8px; margin-bottom:20px;">
            <h3 style="color:#0c5460; margin:0 0 5px;">Your water order has been delivered! 🚚💧</h3>
            <p style="color:#0c5460; margin:0; font-size:14px;">We hope you enjoy your D-Wol Table Water!</p>
        </div>
        <p style="font-size:14px; color:#666;">
            Your order of <strong>' . $order['sachet_quantity'] . ' bag(s) sachet</strong> and
            <strong>' . $order['bottle_quantity'] . ' pack(s) bottle water</strong> has been successfully delivered to:
        </p>
        <p style="font-size:14px; color:#333; font-weight:bold; margin:10px 0;">
            📍 ' . htmlspecialchars($order['delivery_location']) . '
        </p>
        <p style="font-size:14px; color:#666; margin-top:15px;">
            Thank you for choosing D-Wol Table Water! Stay hydrated! 💧🙏
        </p>';

    sendEmail($order['email'], $order['full_name'], $subject, $body);
}
?>