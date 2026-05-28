<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';

function sendEmail($to_email, $to_name, $subject, $body)
{
    // Load config if not already loaded
    if(!defined('SMTP_HOST')) {
        require_once __DIR__ . '/config.php';
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_FROM, SMTP_NAME);
        $mail->addAddress($to_email, $to_name);
        $mail->addReplyTo(SMTP_REPLY, SMTP_NAME);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = emailTemplate($subject, $body, $to_name);
        $mail->AltBody = strip_tags($body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        return $mail->ErrorInfo;
    }
}

function emailTemplate($subject, $body, $name)
{
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . htmlspecialchars($subject) . '</title>
    </head>
    <body style="margin:0; padding:0; background:#f5f5f5; font-family:Arial,sans-serif;">
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f5; padding:30px 0;">
        <tr><td align="center">
        <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%;">
            <tr>
                <td style="background:linear-gradient(135deg,#EBB51D,#c99a10); padding:30px; text-align:center; border-radius:12px 12px 0 0;">
                    <h1 style="color:#2C2D3B; margin:0; font-size:28px; font-weight:900; letter-spacing:2px;">D-WOL</h1>
                    <p style="color:rgba(44,45,59,0.75); margin:5px 0 0; font-size:12px; letter-spacing:4px; text-transform:uppercase;">Consulting Limited</p>
                </td>
            </tr>
            <tr>
                <td style="background:white; padding:40px 35px;">
                    <p style="color:#333; font-size:16px; margin:0 0 20px;">Hello <strong>' . htmlspecialchars($name) . '</strong>,</p>
                    ' . $body . '
                    <br>
                    <p style="color:#666; font-size:14px; margin:20px 0 0;">Best regards,<br>
                    <strong style="color:#EBB51D;">D-WOL Consulting Limited</strong></p>
                </td>
            </tr>
            <tr>
                <td style="background:#2C2D3B; padding:20px 35px; text-align:center; border-radius:0 0 12px 12px;">
                    <p style="color:#888; font-size:12px; margin:0;">
                        &copy; ' . date('Y') . ' D-WOL Consulting Limited &middot; Ile-Oluji, Ondo State, Nigeria &#127475;&#127468;
                    </p>
                    <p style="color:#666; font-size:11px; margin:8px 0 0;">info@d-wolconsulting.com.ng</p>
                </td>
            </tr>
        </table>
        </td></tr>
        </table>
    </body>
    </html>';
}

function sendOrderConfirmation($conn, $order_id, $type)
{
    if ($type === 'water') {
        $order = $conn->query("
            SELECT o.*, u.full_name, u.email
            FROM water_orders o
            JOIN users u ON u.id = o.customer_id
            WHERE o.id = $order_id
        ")->fetch_assoc();
        if (!$order) return;

        $subject = '✅ Water Order Confirmed — D-WOL Table Water';
        $body    = '
            <div style="background:#fff8e1; border-left:4px solid #EBB51D; padding:15px 20px; border-radius:8px; margin-bottom:20px;">
                <h3 style="color:#7a5c00; margin:0 0 5px;">Your water order has been confirmed! 💧</h3>
                <p style="color:#7a5c00; margin:0; font-size:14px;">We are processing your order and will deliver shortly.</p>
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
                    <td style="padding:10px 15px; border:1px solid #eee; color:#EBB51D; font-weight:bold;">&#8358;' . number_format($order['total_amount'], 0) . '</td>
                </tr>
            </table>
            <p style="font-size:14px; color:#666; margin-top:20px;">Thank you for choosing D-WOL Table Water! 🙏</p>';

        sendEmail($order['email'], $order['full_name'], $subject, $body);

    } elseif ($type === 'homes') {
        $reservation = $conn->query("
            SELECT r.*, u.full_name, u.email
            FROM homes_reservations r
            JOIN users u ON u.id = r.customer_id
            WHERE r.id = $order_id
        ")->fetch_assoc();
        if (!$reservation) return;

        $subject = '✅ Flat Reservation Confirmed — D-WOL Homes';
        $body    = '
            <div style="background:#fff8e1; border-left:4px solid #EBB51D; padding:15px 20px; border-radius:8px; margin-bottom:20px;">
                <h3 style="color:#7a5c00; margin:0 0 5px;">Your flat reservation has been confirmed! 🏠</h3>
                <p style="color:#7a5c00; margin:0; font-size:14px;">We look forward to hosting you at D-WOL Homes!</p>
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
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Check-in</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . date('d F Y', strtotime($reservation['checkin_date'])) . '</td>
                </tr>
                <tr>
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Check-out</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . date('d F Y', strtotime($reservation['checkout_date'])) . '</td>
                </tr>
                <tr style="background:#f9f9f9;">
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Total Days</td>
                    <td style="padding:10px 15px; border:1px solid #eee;">' . $reservation['total_days'] . ' day(s)</td>
                </tr>
                <tr>
                    <td style="padding:10px 15px; border:1px solid #eee; font-weight:bold;">Total Amount</td>
                    <td style="padding:10px 15px; border:1px solid #eee; color:#EBB51D; font-weight:bold;">&#8358;' . number_format($reservation['total_amount'], 0) . '</td>
                </tr>
            </table>
            <p style="font-size:14px; color:#666; margin-top:20px;">Thank you for choosing D-WOL Homes! 🙏</p>';

        sendEmail($reservation['email'], $reservation['full_name'], $subject, $body);

    } elseif ($type === 'fanzone') {
        $booking = $conn->query("
            SELECT b.*, u.full_name, u.email
            FROM fanzone_bookings b
            JOIN users u ON u.id = b.customer_id
            WHERE b.id = $order_id
        ")->fetch_assoc();
        if (!$booking) return;

        $subject = '✅ Lounge Booking Confirmed — Fanzone Sport Lounge & Bar';
        $body    = '
            <div style="background:#fff8e1; border-left:4px solid #EBB51D; padding:15px 20px; border-radius:8px; margin-bottom:20px;">
                <h3 style="color:#7a5c00; margin:0 0 5px;">Your lounge booking has been approved! 🍽️</h3>
                <p style="color:#7a5c00; margin:0; font-size:14px;">We are excited to host you at Fanzone Spot & Lounge!</p>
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
            <p style="font-size:14px; color:#666; margin-top:20px;">See you soon at Fanzone! 🎉</p>';

        sendEmail($booking['email'], $booking['full_name'], $subject, $body);
    }
}

function sendRejectionEmail($conn, $order_id, $type)
{
    $templates = [
        'water'    => ['join' => 'water_orders o JOIN users u ON u.id = o.customer_id',    'alias' => 'o', 'subject' => '❌ Order Update — D-WOL Table Water',        'msg' => 'Unfortunately your water order has been cancelled.',          'icon' => '💧'],
        'homes'    => ['join' => 'homes_reservations r JOIN users u ON u.id = r.customer_id', 'alias' => 'r', 'subject' => '❌ Reservation Update — D-WOL Homes',         'msg' => 'Unfortunately your flat reservation could not be confirmed.', 'icon' => '🏠'],
        'fanzone'  => ['join' => 'fanzone_bookings b JOIN users u ON u.id = b.customer_id',  'alias' => 'b', 'subject' => '❌ Booking Update — Fanzone Spot & Lounge',    'msg' => 'Unfortunately your lounge booking could not be approved.',    'icon' => '🍽️'],
    ];

    $t = $templates[$type] ?? null;
    if (!$t) return;

    $result = $conn->query("SELECT u.full_name, u.email FROM {$t['join']} WHERE {$t['alias']}.id = $order_id");
    $data   = $result ? $result->fetch_assoc() : null;
    if (!$data) return;

    $body = '
        <div style="background:#fde8ea; border-left:4px solid #dc3545; padding:15px 20px; border-radius:8px; margin-bottom:20px;">
            <h3 style="color:#721c24; margin:0 0 5px;">' . $t['icon'] . ' ' . $t['msg'] . '</h3>
            <p style="color:#721c24; margin:0; font-size:14px;">Please contact us on WhatsApp for more information.</p>
        </div>
        <p style="font-size:14px; color:#666;">We apologize for any inconvenience. Please feel free to try again or contact our team directly.</p>
        <p style="font-size:14px; color:#666; margin-top:15px;">Thank you for your understanding. 🙏</p>';

    sendEmail($data['email'], $data['full_name'], $t['subject'], $body);
}

function sendDeliveryEmail($conn, $order_id)
{
    $order = $conn->query("
        SELECT o.*, u.full_name, u.email
        FROM water_orders o
        JOIN users u ON u.id = o.customer_id
        WHERE o.id = $order_id
    ")->fetch_assoc();
    if (!$order) return;

    $subject = '🚚 Order Delivered — D-WOL Table Water';
    $body    = '
        <div style="background:#d1ecf1; border-left:4px solid #17a2b8; padding:15px 20px; border-radius:8px; margin-bottom:20px;">
            <h3 style="color:#0c5460; margin:0 0 5px;">Your water order has been delivered! 🚚💧</h3>
            <p style="color:#0c5460; margin:0; font-size:14px;">We hope you enjoy your D-WOL Table Water!</p>
        </div>
        <p style="font-size:14px; color:#666;">
            Your order of <strong>' . $order['sachet_quantity'] . ' bag(s) sachet</strong> and
            <strong>' . $order['bottle_quantity'] . ' pack(s) bottle water</strong> has been delivered to:
        </p>
        <p style="font-size:14px; color:#333; font-weight:bold; margin:10px 0;">
            &#128205; ' . htmlspecialchars($order['delivery_location']) . '
        </p>
        <p style="font-size:14px; color:#666; margin-top:15px;">Thank you for choosing D-WOL Table Water! Stay hydrated! 💧🙏</p>';

    sendEmail($order['email'], $order['full_name'], $subject, $body);
}