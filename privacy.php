<?php
require_once 'includes/db.php';
$page_title = 'Privacy Policy';
?>
<?php include 'includes/header.php'; ?>

<section class="section-padding">
    <div class="container">
        <div class="legal-doc">
            <div class="legal-header">
                <h1><i class="fas fa-shield-alt"></i> Privacy Policy</h1>
                <p>Last updated: <?= date('d F Y') ?></p>
            </div>

            <div class="legal-content">
                <div class="legal-section">
                    <h3>1. Information We Collect</h3>
                    <p>When you register on our platform, we collect:</p>
                    <ul class="legal-list">
                        <li>Full name, email address, phone number and WhatsApp number</li>
                        <li>Birthday month and day (for personalization)</li>
                        <li>Order history, reservations and booking information</li>
                        <li>Delivery addresses and location information</li>
                    </ul>
                </div>

                <div class="legal-section">
                    <h3>2. How We Use Your Information</h3>
                    <p>We use your information to:</p>
                    <ul class="legal-list">
                        <li>Process your orders, reservations and bookings</li>
                        <li>Send you order confirmations and updates via email</li>
                        <li>Contact you via WhatsApp for order-related communications</li>
                        <li>Send birthday wishes and loyalty rewards</li>
                        <li>Improve our services and customer experience</li>
                    </ul>
                </div>

                <div class="legal-section">
                    <h3>3. WhatsApp Communications</h3>
                    <p>By registering with your WhatsApp number, you consent to receiving order-related messages from our managers. We will never use your WhatsApp number for spam or unsolicited marketing.</p>
                </div>

                <div class="legal-section">
                    <h3>4. Data Security</h3>
                    <p>We take the security of your data seriously. Your password is encrypted using industry-standard hashing. We do not store your payment details — all payments are made directly to our bank accounts.</p>
                </div>

                <div class="legal-section">
                    <h3>5. Data Sharing</h3>
                    <p>We do not sell, trade or rent your personal information to third parties. Your information is only shared with our internal managers to process your orders and bookings.</p>
                </div>

                <div class="legal-section">
                    <h3>6. Your Rights</h3>
                    <p>You have the right to:</p>
                    <ul class="legal-list">
                        <li>Access and update your personal information via your profile page</li>
                        <li>Request deletion of your account by contacting us</li>
                        <li>Opt out of non-essential communications</li>
                    </ul>
                </div>

                <div class="legal-section">
                    <h3>7. Cookies</h3>
                    <p>Our website uses session cookies to keep you logged in. These cookies are essential for the website to function and do not track your browsing activity on other websites.</p>
                </div>

                <div class="legal-section">
                    <h3>8. Contact Us</h3>
                    <p>For privacy-related inquiries, contact us at:</p>
                    <ul class="legal-list">
                        <li><i class="fas fa-envelope"></i> info@askdrwole.com</li>
                        <li><i class="fas fa-map-marker-alt"></i> Ile-Oluji, Ondo State, Nigeria</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>