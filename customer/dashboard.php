<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

$customerId = $_SESSION['user_id'];
$customerName = $_SESSION['username'] ?? 'Customer';

$cartCount = 0;
$ordersCount = 0;
$rxCount = 0;
$approvedRxCount = 0;

try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE customer_id = ?");
    $stmt->execute([$customerId]);
    $cartCount = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ?");
    $stmt->execute([$customerId]);
    $ordersCount = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM prescriptions WHERE customer_id = ?");
    $stmt->execute([$customerId]);
    $rxCount = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM prescriptions WHERE customer_id = ? AND status = 'approved' AND used_at IS NULL");
    $stmt->execute([$customerId]);
    $approvedRxCount = (int)$stmt->fetchColumn();
} catch (PDOException $e) {
    // Graceful fallback if optional query fails
}

cc_portal_open(
    'customer',
    'dashboard',
    'Customer Dashboard',
    'Welcome back, ' . $customerName,
    'Browse verified medicines, manage your prescriptions, and follow active deliveries from one calm workspace.',
    'Patient Care Portal',
    '../'
);
?>

<div class="cc-stat-grid">
  <div class="cc-stat-card">
    <div class="cc-stat-label">Items in Cart</div>
    <div class="cc-stat-value"><?= $cartCount ?></div>
  </div>
  <div class="cc-stat-card">
    <div class="cc-stat-label">Active Approved Rx</div>
    <div class="cc-stat-value"><?= $approvedRxCount ?></div>
  </div>
  <div class="cc-stat-card">
    <div class="cc-stat-label">Uploaded Prescriptions</div>
    <div class="cc-stat-value"><?= $rxCount ?></div>
  </div>
  <div class="cc-stat-card">
    <div class="cc-stat-label">Total Orders</div>
    <div class="cc-stat-value"><?= $ordersCount ?></div>
  </div>
</div>

<div class="cc-section-head">
  <h2>Quick Actions</h2>
  <a href="catalog.php" class="btn-pill btn-pill-dark">
    <span>Browse Medicines</span>
    <span class="btn-circle"><?= cc_arrow_svg() ?></span>
  </a>
</div>

<div class="cc-grid-auto">
  <a href="catalog.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-pills"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Browse Medicines</h3>
      <p class="cc-action-desc">Search OTC wellness items and prescription medicines with live pricing.</p>
    </div>
    <span class="cc-action-link">Open Catalog <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="upload_prescription.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-file-medical"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Upload Prescription</h3>
      <p class="cc-action-desc">Submit your prescription and select medicines for pharmacist approval.</p>
    </div>
    <span class="cc-action-link">Upload Rx <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="cart.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-bag-shopping"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">View Cart</h3>
      <p class="cc-action-desc">Adjust quantities, review Rx clearance, and proceed to checkout.</p>
    </div>
    <span class="cc-action-link">Go to Cart (<?= $cartCount ?>) <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="prescription_history.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-notes-medical"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Prescription History</h3>
      <p class="cc-action-desc">Check approval status, edit pending files, or review assigned quantities.</p>
    </div>
    <span class="cc-action-link">View Prescriptions <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="order_history.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-clock-rotate-left"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Order History</h3>
      <p class="cc-action-desc">Track processing, dispatch status, payment receipts, and order items.</p>
    </div>
    <span class="cc-action-link">View Orders <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="manage_profile.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-user-gear"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Manage Profile</h3>
      <p class="cc-action-desc">Keep your contact phone and doorstep delivery address up to date.</p>
    </div>
    <span class="cc-action-link">Update Profile <i class="fas fa-arrow-right"></i></span>
  </a>
</div>

<?php cc_portal_close('../'); ?>
