<?php
require_once 'includes/db.php';
$page_title = 'Home';
?>
<?php include 'includes/header.php'; ?>

<!-- ===== HERO SECTION ===== -->
<section class="hero">
    <div class="container">
        <div class="hero-content">
            <h1>Welcome to <span>D-WOL Consulting</span> Limited</h1>
            <p>
                Your trusted partner for modern living, clean water,
                real estate and premium hospitality —
                right here in Ile-Oluji, Ondo State.
            </p>

            <!-- Subsidiary Cards inside Hero -->
            <div class="hero-subsidiaries" style="display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-top:28px; max-width:820px; margin-left:auto; margin-right:auto;">

                <a href="homes/" class="hero-sub-card">
                    <?php if (file_exists('assets/images/homes/homes logo.png')): ?>
                        <img src="assets/images/homes/homes logo.png" alt="D-Wol Homes" class="hero-sub-logo">
                    <?php else: ?>
                        <div class="hero-sub-icon">🏠</div>
                    <?php endif; ?>
                    <div class="hero-sub-info">
                        <h4>D-Wol Homes</h4>
                        <p>Book a flat</p>
                    </div>
                </a>

                <a href="water/" class="hero-sub-card">
                    <?php if (file_exists('assets/images/water/water logo.png')): ?>
                        <img src="assets/images/water/water logo.png" alt="Table Water" class="hero-sub-logo">
                    <?php else: ?>
                        <div class="hero-sub-icon">💧</div>
                    <?php endif; ?>
                    <div class="hero-sub-info">
                        <h4>Table Water</h4>
                        <p>Order water</p>
                    </div>
                </a>

                <a href="fanzone/" class="hero-sub-card">
                    <?php if (file_exists('assets/images/fanzone/Fanzone logo.jpg')): ?>
                        <img src="assets/images/fanzone/Fanzone logo.jpg" alt="Fanzone Lounge" class="hero-sub-logo">
                    <?php else: ?>
                        <div class="hero-sub-icon">🍽️</div>
                    <?php endif; ?>
                    <div class="hero-sub-info">
                        <h4>Fanzone Sport Lounge & Bar</h4>
                        <p>Book & order</p>
                    </div>
                </a>

                <a href="realestate/" class="hero-sub-card">
                    <?php if (file_exists('assets/images/realestate/Dewol properties logo.jpg')): ?>
                        <img src="assets/images/realestate/Dewol properties logo.jpg" alt="Real Estate" class="hero-sub-logo">
                    <?php else: ?>
                        <div class="hero-sub-icon">🏢</div>
                    <?php endif; ?>
                    <div class="hero-sub-info">
                        <h4>DeWol Properties</h4>
                        <p>Find property</p>
                    </div>
                </a>

            </div>

            <!-- Get Started Button -->
            <div style="margin-top:25px;">
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="auth/register.php" class="btn btn-green">
                        <i class="fas fa-user-plus"></i> Get Started — It's Free!
                    </a>
                <?php endif; ?>
            </div>

        </div>
    </div>
</section>

<!-- ===== ABOUT DEWOL ===== -->
<section class="section-padding">
    <div class="container">
        <div class="section-title">
            <h2>About <span>D-wol Consulting</span></h2>
            <div class="section-divider"></div>
            <p>
            <h5>About us</h5>
            D-WOL Consulting is designed to operate as a single Organization united by a strong purpose of making positive impact through diverse business operations, our current business includes;<br>
            • Dewol Properties Limited; A Real Estate Company,<br>
            • D-WOL Homes; A Luxury Services Apartment <br>
            • D-WOL Construction Limited; Construction Company <br>
            • Fanzone Sport lounge & Bar; A lounge and Executives Club <br>
            • Buffalo United Football Club; Full Fledge Football Academy and Club <br>
            We help organizations across the private, public, and social sectors create their desired results.
            We also partner with our clients to start, grow and scale their businesses through our investment platforms, as we provide Consulting, Branding, Partnership and Investment services.
            With exceptional staff, we combine global expertise and local insight to help you turn your ideas into reality.
            Our consultants include, but not limited to; engineers, designers, data scientists, business managers, civil servants, entrepreneurs, and research scientists.
            They join D-WOL Consulting for the opportunity to apply their talents to complex and important challenges.

            <h5>VISION</h5>

            To build sustainable and growth oriented business platforms in various sectors and create value for all stakeholders.

            Our Services
            Partnership
            Consultancy
            Branding
            Investment


            <h5>PARTNERSHIP</h5>
            We partner with clients to put recommendations into practice and work directly with them over the long-term, to help develop businesses, drive operational improvement, and apply new working methods.
            <h5>INVESTMENT</h5>
            Our work is founded on a rigorous understanding of every client’s institutional context, sector dynamics, and macroeconomic environment. For this reason, individuals can subscribe to any of our investment plans and get their appropriate returns.

            On the other hand, we also pull resources together to invest in profitable ideas and businesses. We study markets, trends, and emerging best practices, in every industry and region, locally and globally.

            <h5>CONSULTANCY</h5>
            We are all out for best results for our clients. Therefore, no matter the challenge, we focus on delivering practical and enduring results, and equipping our clients to grow and lead in any sector.
            Individuals and Organizations can find the right help at every stages of their businesses (start, grow, scale & sustain) with our consultancy service.
            <h5>BRANDING</h5>
            We help our clients to create a strong, positive perception of a company, its product and services in the customer’s mind by combining such elements as logo, design, mission statement, and a consistent theme throughout all marketing communications in order to enable it differentiate itself from competitors and build a loyal customer base.



            </p>
        </div>

        <!-- ===== STATS ROW ===== -->
        <div class="stats-row">
            <div class="stat-item float-in">
                <h3>
                    <span data-count="500" data-suffix="+">0+</span>
                </h3>
                <p>Happy Customers</p>
            </div>
            <div class="stat-item float-in">
                <h3>
                    <span data-count="4" data-suffix="+">0+</span>
                </h3>
                <p>Subsidiaries</p>
            </div>
            <div class="stat-item float-in">
                <h3>
                    <span data-count="100" data-suffix="%">0%</span>
                </h3>
                <p>Satisfaction Rate</p>
            </div>
            <div class="stat-item float-in">
                <h3>24/7</h3>
                <p>Customer Support</p>
            </div>
        </div>
    

    </div>
</section>



<!-- ===== WHY CHOOSE US ===== -->
<section class="section-padding why-us">
    <div class="container">
        <div class="section-title">
            <h2>Why Choose <span>Us?</span></h2>
            <div class="section-divider"></div>
        </div>
        <div class="why-grid">
            <div class="why-item">
                <i class="fas fa-shield-alt"></i>
                <h4>Trusted & Reliable</h4>
                <p>We are a registered Nigerian company you can count on for honest and transparent service.</p>
            </div>
            <div class="why-item">
                <i class="fas fa-map-marker-alt"></i>
                <h4>Locally Based</h4>
                <p>We are rooted in Ile-Oluji, Ondo State — serving our community with pride.</p>
            </div>
            <div class="why-item">
                <i class="fas fa-headset"></i>
                <h4>Customer First</h4>
                <p>Every decision we make is centered around making your experience smooth and enjoyable.</p>
            </div>
            <div class="why-item">
                <i class="fas fa-wallet"></i>
                <h4>Affordable Pricing</h4>
                <p>Quality services at prices that make sense for everyday Nigerians.</p>
            </div>
        </div>
    </div>
</section>

<!-- ===== CEO SECTION ===== -->
<section class="ceo-section section-padding" id="ceo">
    <div class="container">
        <div class="section-title">
            <h2>Meet Our <span>CEO</span></h2>
            <div class="section-divider"></div>
        </div>
        <div class="ceo-wrapper">
            <div class="ceo-image">
                <img src="assets/images/ceo/ceo.jpg" alt="CEO of Dewol Consulting Limited">
                <div class="ceo-social">
                    <a href="https://www.linkedin.com/in/drwoleomogunsoye"><i class="fab fa-linkedin"></i></a>
                    <a href="https://www.instagram.com/askdrwole"><i class="fab fa-instagram"></i></a>
                    <a href="https://www.facebook.com/WoleOmogunsoye"><i class="fab fa-facebook"></i></a>
                </div>
            </div>
            <div class="ceo-info">
                <h2>Otunba Wole Omogunsoye Ph.D</h2>
                <p class="ceo-title">
                    <i class="fas fa-briefcase"></i>
                    Founder & CEO, Dewol Consulting Limited
                </p>
                <p>
                    Wole Omogunsoye is a serial Entrepreneur and
                    an author who combines his love for the industry with his passion for entrepreneurship and education.
                    Before first getting into the real estate business in 2011,
                    Wole graduated with honors from the university of Houston Bauer school of Business,
                    majoring in Management and Marketing and an M.B.A from the university of Saint Francis,
                    concentration in business Administration with an emphasis in entrepreneurship.
                </p>
                <p>
                    He got his Ph.D degree in entrepreneurship from Walden University.
                    As an experienced and licensed real estate broker, home loan originator in Texas, USA,
                    and seasoned entrepreneur in Ondo State, Nigeria,
                    Dr. Wole provides strategic marketing and transaction management services to clients across many markets.
                    His business is built on dedication, communication,
                    determination and trust while embodying the ability to cater to and adapt to all his clients business needs.
                </p>
                <p>
                    The Ile -Oluji born is well connected and actively involved in the community.
                    His biggest accomplishment, however, is his commitment to giving back to the communities in which he was born-
                    he gives portion of every closing commission back to a foundation
                    he started to encourage entrepreneur education among youths.
                </p>
                <div class="ceo-tags">
                    <span><i class="fas fa-check-circle"></i> Entrepreneur</span>
                    <span><i class="fas fa-check-circle"></i> Community Builder</span>
                    <span><i class="fas fa-check-circle"></i> Visionary Leader</span>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- ===== CALL TO ACTION ===== -->
<section class="cta-section">
    <div class="container">
        <div class="cta-content">
            <h2>Ready to Get Started?</h2>
            <p>Join hundreds of satisfied customers enjoying D-wol's services today.</p>
            <div class="hero-buttons">
                <a href="auth/register.php" class="btn btn-green">
                    <i class="fas fa-user-plus"></i> Create Free Account
                </a>

            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>