<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once __DIR__ . '/includes/ui.php';

$isLoggedIn = isset($_SESSION['role']);
$role = $_SESSION['role'] ?? null;
$dashboardUrl = $isLoggedIn ? $role . '/dashboard.php' : 'login.php';
$catalogUrl = ($isLoggedIn && $role === 'customer') ? 'customer/catalog.php' : 'login.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CureConnect — Smart Pharmacy Guided by Expert Care</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="assets/css/theme.css">
  <link rel="stylesheet" href="assets/css/index.css">
</head>

<body>
  <div class="cc-stage">
    <div class="cc-shell">

      <!-- HERO FRAME -->
      <section id="home" class="hero-stage">
        <div class="hero-bg-layer" aria-hidden="true"></div>

        <header class="cc-topbar">
          <a href="#home" class="cc-brand">
            <?= cc_brand_svg() ?>
            <span>CureConnect</span>
          </a>

          <button type="button" class="cc-hamburger" data-nav-toggle="landing-nav" aria-label="Toggle navigation"
            aria-expanded="false">
            <i class="fas fa-bars"></i>
          </button>

          <nav class="cc-nav-pill cc-landing-nav" id="landing-nav" aria-label="Primary Navigation">
            <a href="#home" class="active">Home</a>
            <a href="#about">About</a>
            <a href="#services">Services</a>
            <a href="#review">Reviews</a>
            <a href="#support">Contact</a>
          </nav>

          <div class="cc-nav-actions">
            <?php if ($isLoggedIn): ?>
              <a href="<?= htmlspecialchars($dashboardUrl) ?>" class="btn-pill btn-pill-glass">
                <span>My Dashboard</span>
                <span class="btn-circle"><?= cc_arrow_svg() ?></span>
              </a>
            <?php else: ?>
              <a href="customer/register.php" class="hero-register-link">Register</a>
              <a href="login.php" class="btn-pill btn-pill-glass">
                <span>Login</span>
                <span class="btn-circle"><?= cc_arrow_svg() ?></span>
              </a>
            <?php endif; ?>
          </div>
        </header>

        <div class="hero-content">
          <div class="hero-left">
            <span class="cc-tag-pill">Pharmacy &amp; Wellness Care</span>

            <h1 class="hero-headline">
              Smart Pharmacy<br>
              <span class="hero-inline-mark"><?= cc_brand_svg() ?></span> Guided by<br>
              Expert Care
            </h1>

            <div class="hero-trust-row">
              <div class="hero-avatar-stack">
                <img src="assets/images/review1.jpg" alt="Satisfied patient 1">
                <img src="assets/images/review2.jpg" alt="Satisfied patient 2">
                <img src="assets/images/review3.jpg" alt="Satisfied patient 3">
              </div>
              <div class="hero-trust-copy">
                <strong>50K+</strong>
                <span>Satisfied Patients</span>
              </div>
            </div>
          </div>

          <div class="hero-right">
            <p class="hero-subcopy">
              Support your daily well-being with pharmacist-verified prescriptions and reliable doorstep medicine
              delivery, helping you manage health with clarity and confidence.
            </p>
            <div class="hero-cta-group">
              <a href="<?= htmlspecialchars($catalogUrl) ?>" class="btn-pill btn-pill-white">
                <span>Order Medicines</span>
                <span class="btn-circle"><?= cc_arrow_svg() ?></span>
              </a>
              <?php if (!$isLoggedIn): ?>
                <a href="customer/register.php" class="hero-secondary-link">Create Patient Account &rarr;</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </section>

      <!-- SERVICES / CARE WORKFLOW SECTION -->
      <section id="services" class="landing-section">
        <div class="section-header-row">
          <div>
            <span class="cc-tag-pill light">Complete Care Ecosystem</span>
            <h2 class="section-title">Designed for patients, pharmacists &amp; couriers</h2>
          </div>
          <p class="section-lead">
            From prescription verification to tracked doorstep drop-off, every step in CureConnect keeps safety and
            clarity at the center.
          </p>
        </div>

        <div class="services-bento">
          <article class="service-card">
            <div class="service-icon"><i class="fas fa-prescription-bottle-medical"></i></div>
            <h3>Verified Medicine Catalog</h3>
            <p>Browse OTC essentials and prescription medicines with transparent unit pricing, clear dosage notes, and
              live inventory.</p>
            <a href="<?= htmlspecialchars($catalogUrl) ?>" class="service-link">Explore Catalog <i
                class="fas fa-arrow-right"></i></a>
          </article>

          <article class="service-card">
            <div class="service-icon"><i class="fas fa-user-doctor"></i></div>
            <h3>Licensed Pharmacist Review</h3>
            <p>Upload your doctor's prescription in seconds. Certified pharmacists review dosage and approve quantities
              before checkout.</p>
            <a href="<?= $isLoggedIn && $role === 'customer' ? 'customer/upload_prescription.php' : 'login.php' ?>"
              class="service-link">Upload Prescription <i class="fas fa-arrow-right"></i></a>
          </article>

          <article class="service-card">
            <div class="service-icon"><i class="fas fa-truck-fast"></i></div>
            <h3>Tracked Doorstep Delivery</h3>
            <p>Assigned regional couriers handle careful packaging and real-time status updates across COD, UPI, and
              card orders.</p>
            <a href="<?= htmlspecialchars($dashboardUrl) ?>" class="service-link">Track Deliveries <i
                class="fas fa-arrow-right"></i></a>
          </article>
        </div>
      </section>

      <!-- ABOUT / EDITORIAL SHOWCASE SECTION -->
      <section id="about" class="landing-section landing-section-soft">
        <div class="about-editorial">
          <div class="about-copy-col">
            <span class="cc-tag-pill light">About CureConnect</span>
            <h2 class="section-title">Calm, reliable pharmacy care built around real people</h2>
            <p>
              CureConnect bridges patients, licensed pharmacists, and dedicated local couriers on a single digital
              platform. Whether managing routine wellness refills or urgent prescriptions, every order is verified with
              care.
            </p>

            <div class="about-metrics">
              <div class="about-metric">
                <strong>100%</strong>
                <span>Rx Verified Before Dispatch</span>
              </div>
              <div class="about-metric">
                <strong>4 Portals</strong>
                <span>Patient, Pharmacist, Courier &amp; Admin</span>
              </div>
              <div class="about-metric">
                <strong>24/7</strong>
                <span>Prescription &amp; Order Tracking</span>
              </div>
            </div>
          </div>

          <div class="about-visual-grid">
            <figure class="editorial-photo-card">
              <img src="assets/images/service-care.jpg" alt="Pharmacist reviewing digital prescription">
              <figcaption>Pharmacist-led digital verification</figcaption>
            </figure>
            <figure class="editorial-photo-card">
              <img src="assets/images/service-delivery.jpg" alt="Carefully packaged wellness medicine delivery">
              <figcaption>Safe, sealed doorstep delivery</figcaption>
            </figure>
          </div>
        </div>

        <div class="about-gallery-strip" aria-label="Pharmacy highlights">
          <div class="gallery-slice"><img src="assets/images/aboutus1.jpg" alt="Pharmacy Care 1"></div>
          <div class="gallery-slice"><img src="assets/images/aboutus2.jpg" alt="Pharmacy Care 2"></div>
          <div class="gallery-slice"><img src="assets/images/aboutus3.jpg" alt="Pharmacy Care 3"></div>
          <div class="gallery-slice"><img src="assets/images/aboutus4.jpg" alt="Pharmacy Care 4"></div>
          <div class="gallery-slice"><img src="assets/images/aboutus5.jpg" alt="Pharmacy Care 5"></div>
        </div>
      </section>

      <!-- PATIENT REVIEWS SECTION -->
      <section id="review" class="landing-section">
        <div class="section-header-row">
          <div>
            <span class="cc-tag-pill light">Trusted Experiences</span>
            <h2 class="section-title">Stories from our patients</h2>
          </div>
          <p class="section-lead">Real feedback from customers relying on CureConnect for timely prescriptions and
            dependable wellness support.</p>
        </div>

        <?php
        $reviews = [
          ['img' => 'assets/images/review1.jpg', 'name' => 'Maria S.', 'quote' => 'CureConnect made it effortless to upload my prescription and receive my medicines right on time.'],
          ['img' => 'assets/images/review2.jpg', 'name' => 'John P.', 'quote' => 'Fast pharmacist verification and a calm, clear interface. Highly recommended for busy families.'],
          ['img' => 'assets/images/review3.jpg', 'name' => 'Priya R.', 'quote' => 'Customer support is attentive and transparent. Tracking every delivery step gives real peace of mind.'],
          ['img' => 'assets/images/review4.jpg', 'name' => 'Ahmed K.', 'quote' => 'The cleanest digital pharmacy platform I have used so far — secure, accurate, and trustworthy.'],
          ['img' => 'assets/images/review5.jpg', 'name' => 'David W.', 'quote' => 'Medicines arrived carefully sealed within hours. CureConnect takes the stress out of refills.'],
          ['img' => 'assets/images/review6.jpg', 'name' => 'Jacob T.', 'quote' => 'No more standing in pharmacy queues. Managing prescriptions from home is seamless.'],
          ['img' => 'assets/images/review7.jpg', 'name' => 'Emily C.', 'quote' => 'So straightforward that even my parents navigate their medicine orders without any hassle.'],
          ['img' => 'assets/images/review8.jpg', 'name' => 'Richard N.', 'quote' => 'Knowing a licensed pharmacist checks every prescription before dispatch makes all the difference.'],
          ['img' => 'assets/images/review9.jpg', 'name' => 'Sophia G.', 'quote' => 'Professional packaging, clear pricing breakdown, and punctual doorstep delivery every single time.'],
          ['img' => 'assets/images/review10.jpg', 'name' => 'Cris M.', 'quote' => 'Dependable care when it matters most. Truly sets the standard for modern digital pharmacies.'],
        ];
        ?>

        <div class="review-marquee">
          <div class="review-track">
            <?php for ($loop = 0; $loop < 2; $loop++): ?>
              <?php foreach ($reviews as $rev): ?>
                <article class="review-card" <?= $loop === 1 ? 'aria-hidden="true"' : '' ?>>
                  <div class="review-card-head">
                    <img src="<?= htmlspecialchars($rev['img']) ?>" alt="<?= htmlspecialchars($rev['name']) ?>">
                    <div>
                      <strong><?= htmlspecialchars($rev['name']) ?></strong>
                      <span>Verified Patient</span>
                    </div>
                    <div class="review-stars" aria-label="5 out of 5 stars">
                      <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i
                        class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                  </div>
                  <p>"<?= htmlspecialchars($rev['quote']) ?>"</p>
                </article>
              <?php endforeach; ?>
            <?php endfor; ?>
          </div>
        </div>
      </section>

      <!-- SUPPORT & CONTACT CTA BANNER -->
      <section id="support" class="landing-section">
        <div class="support-sky-banner">
          <div class="support-banner-left">
            <span class="cc-tag-pill">Care &amp; Support</span>
            <h2>Need help with a prescription or order?</h2>
            <p>Our care coordinators are ready to assist with account access, prescription approvals, and delivery
              updates.</p>
            <div class="support-social-pills">
              <a href="https://facebook.com" target="_blank" rel="noopener" aria-label="Facebook"><i
                  class="fab fa-facebook-f"></i></a>
              <a href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram"><i
                  class="fab fa-instagram"></i></a>
              <a href="https://twitter.com" target="_blank" rel="noopener" aria-label="Twitter"><i
                  class="fab fa-x-twitter"></i></a>
            </div>
          </div>

          <div class="support-cards-col">
            <a href="mailto:support@cureconnect.com" class="support-contact-card">
              <span class="support-icon-box"><i class="fas fa-envelope"></i></span>
              <div>
                <small>Email Care Desk</small>
                <strong>support@cureconnect.com</strong>
              </div>
            </a>

            <a href="tel:+048157349814" class="support-contact-card">
              <span class="support-icon-box"><i class="fas fa-phone"></i></span>
              <div>
                <small>Patient Helpline</small>
                <strong>+0481-57349814</strong>
              </div>
            </a>
          </div>
        </div>
      </section>

      <!-- CLEAN FOOTER -->
      <footer class="landing-footer">
        <div class="landing-footer-brand">
          <span style="color:var(--sky-700);display:inline-flex;"><?= cc_brand_svg() ?></span>
          <div>
            <strong>CureConnect</strong>
            <p>Smart wellness &amp; pharmacy management guided by expert care.</p>
          </div>
        </div>
        <div class="landing-footer-links">
          <a href="#home">Home</a>
          <a href="#services">Services</a>
          <a href="#about">About</a>
          <a href="#review">Reviews</a>
          <a href="login.php">Sign In</a>
          <a href="customer/register.php">Register</a>
        </div>
        <div class="landing-footer-copy">&copy; <?= date('Y') ?> CureConnect. All rights reserved.</div>
      </footer>

    </div>
  </div>

  <script src="assets/js/app.js"></script>
</body>

</html>