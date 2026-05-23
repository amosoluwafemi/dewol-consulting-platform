<?php
require_once 'includes/db.php';
$page_title = 'Terms & Conditions';
?>
<?php include 'includes/header.php'; ?>

<section class="section-padding">
    <div class="container">
        <div class="legal-doc">
            <div class="legal-header">
                <h1><i class="fas fa-file-contract"></i> Terms & Conditions</h1>
                <p>Last updated: <?= date('d F Y') ?></p>
            </div>

            <div class="legal-content">
                <div class="legal-section">
                    <h3>1. Introduction</h3>
                    <p>Welcome to <strong>D-WOL Consulting Limited</strong> ("Company", "we", "our", "us"). By accessing or using our website at <strong>D-WOLconsulting.com.ng</strong> and any of our services, you agree to be bound by these Terms and Conditions.</p>
                    <p>Please read these Terms carefully before using our platform. If you do not agree with any part of these terms, please do not use our services.</p>
                </div>

                <div class="legal-section">
                    <h3>2. Our Services</h3>
                    <p>D-WOL Consulting Limited provides the following services through its subsidiaries:</p>
                    <ul class="legal-list">
                        <li><strong>D-WOL Homes</strong> — Apartment reservation and short/long stay services</li>
                        <li><strong>D-WOL Table Water</strong> — Clean water production and delivery services</li>
                        <li><strong>Fanzone Sport Lounge and Bar</strong> — Lounge booking and food/drinks ordering services</li>
                        <li><strong>DeWol Properties</strong> — Property listing, rental and sales services</li>
                    </ul>
                </div>

                <div class="legal-section">
                    <h3>3. User Accounts</h3>
                    <p>To access our services, you must create an account. You agree to:</p>
                    <ul class="legal-list">
                        <li>Provide accurate and truthful information during registration</li>
                        <li>Keep your password secure and confidential</li>
                        <li>Notify us immediately of any unauthorized use of your account</li>
                        <li>Be responsible for all activities under your account</li>
                    </ul>
                </div>

                <div class="legal-section">
                    <h3>4. Payments</h3>
                    <p>All payments on our platform are made via direct bank transfer to our company accounts. We do not use third-party payment processors. By making payment, you confirm that:</p>
                    <ul class="legal-list">
                        <li>You have authorized the transaction from your bank account</li>
                        <li>You will send proof of payment to the relevant manager via WhatsApp</li>
                        <li>Payments are non-refundable unless otherwise agreed in writing</li>
                        <li>D-WOL Consulting Limited reserves the right to cancel orders if payment cannot be verified</li>
                    </ul>
                </div>

                <div class="legal-section">
                    <h3>5. Reservations & Bookings</h3>
                    <p>All reservations and bookings are subject to availability and confirmation by our managers. We reserve the right to:</p>
                    <ul class="legal-list">
                        <li>Cancel or modify bookings due to unforeseen circumstances</li>
                        <li>Reject bookings that violate our terms</li>
                        <li>Request additional information before confirming a booking</li>
                    </ul>
                </div>

                <div class="legal-section">
                    <h3>6. Delivery Services</h3>
                    <p>Our water delivery service operates within <strong>Ile-Oluji, Ondo State</strong> only. Delivery times are estimates and may vary based on demand. We are not liable for delays caused by factors beyond our control.</p>
                </div>

                <div class="legal-section">
                    <h3>7. User Conduct</h3>
                    <p>You agree not to:</p>
                    <ul class="legal-list">
                        <li>Use our platform for any unlawful purpose</li>
                        <li>Provide false or misleading information</li>
                        <li>Attempt to gain unauthorized access to our systems</li>
                        <li>Harass, abuse or harm other users or our staff</li>
                    </ul>
                </div>

                <div class="legal-section">
                    <h3>8. Limitation of Liability</h3>
                    <p>D-WOL Consulting Limited shall not be liable for any indirect, incidental or consequential damages arising from your use of our services. Our total liability shall not exceed the amount paid for the specific service in question.</p>
                </div>

                <div class="legal-section">
                    <h3>9. Changes to Terms</h3>
                    <p>We reserve the right to modify these Terms at any time. Continued use of our platform after changes constitutes acceptance of the new Terms.</p>
                </div>

                <div class="legal-section">
                    <h3>10. Contact Us</h3>
                    <p>If you have any questions about these Terms, please contact us:</p>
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