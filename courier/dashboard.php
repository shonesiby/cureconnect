<?php
require_once 'courier_auth.php';
require_once '../includes/config.php';
require_once '../includes/ui.php';

$courierId = $_SESSION['user_id'] ?? 0;
$activeCount = 0;
$completedCount = 0;

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE courier_id = ? AND LOWER(status) != 'delivered'");
    $stmt->execute([$courierId]);
    $activeCount = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE courier_id = ? AND LOWER(status) = 'delivered'");
    $stmt->execute([$courierId]);
    $completedCount = (int)$stmt->fetchColumn();
} catch (PDOException $e) {
}

cc_portal_open(
    'courier',
    'dashboard',
    'Courier Dashboard',
    'Courier Dispatch Center',
    'View assigned doorstep deliveries, check recipient addresses, and update live delivery statuses.',
    'Courier Partner Portal',
    '../'
);
?>

<div class="cc-stat-grid">
  <div class="cc-stat-card">
    <div class="cc-stat-label">Active Assignments</div>
    <div class="cc-stat-value"><?= $activeCount ?></div>
  </div>
  <div class="cc-stat-card">
    <div class="cc-stat-label">Completed Deliveries</div>
    <div class="cc-stat-value"><?= $completedCount ?></div>
  </div>
</div>

<div class="cc-section-head">
  <h2>Delivery Operations</h2>
  <a href="deliveries.php" class="btn-pill btn-pill-dark">
    <span>View Assigned Deliveries</span>
    <span class="btn-circle"><?= cc_arrow_svg() ?></span>
  </a>
</div>

<div class="cc-grid-auto">
  <a href="deliveries.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-truck-fast"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Assigned Deliveries</h3>
      <p class="cc-action-desc">Review customer phone numbers, full addresses, COD/payment state, and update dispatch status.</p>
    </div>
    <span class="cc-action-link">Open Active Queue (<?= $activeCount ?>) <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="delivery_history.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-box-check"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Delivery History</h3>
      <p class="cc-action-desc">Inspect your archive of completed deliveries and verified handoff timestamps.</p>
    </div>
    <span class="cc-action-link">View Completed (<?= $completedCount ?>) <i class="fas fa-arrow-right"></i></span>
  </a>
</div>

<?php cc_portal_close('../'); ?>
