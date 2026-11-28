<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header('Location: ../index.php');
    exit;
}

$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;

try {
    $pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM prescriptions WHERE status = 'pending'")->fetchColumn();
    $approvedCount = (int)$pdo->query("SELECT COUNT(*) FROM prescriptions WHERE status = 'approved'")->fetchColumn();
    $rejectedCount = (int)$pdo->query("SELECT COUNT(*) FROM prescriptions WHERE status = 'rejected'")->fetchColumn();
} catch (PDOException $e) {
}

cc_portal_open(
    'pharmacist',
    'dashboard',
    'Pharmacist Dashboard',
    'Pharmacist Verification Desk',
    'Review incoming customer prescriptions, verify dosage requests, and authorize restricted medicines safely.',
    'Licensed Pharmacist Portal',
    '../'
);
?>

<div class="cc-stat-grid">
  <div class="cc-stat-card">
    <div class="cc-stat-label">Pending Review</div>
    <div class="cc-stat-value"><?= $pendingCount ?></div>
  </div>
  <div class="cc-stat-card">
    <div class="cc-stat-label">Approved Prescriptions</div>
    <div class="cc-stat-value"><?= $approvedCount ?></div>
  </div>
  <div class="cc-stat-card">
    <div class="cc-stat-label">Rejected Prescriptions</div>
    <div class="cc-stat-value"><?= $rejectedCount ?></div>
  </div>
</div>

<div class="cc-section-head">
  <h2>Clinical Workflows</h2>
  <a href="prescription_management.php" class="btn-pill btn-pill-dark">
    <span>Review Queue</span>
    <span class="btn-circle"><?= cc_arrow_svg() ?></span>
  </a>
</div>

<div class="cc-grid-auto">
  <a href="prescription_management.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-file-signature"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Manage New Prescriptions</h3>
      <p class="cc-action-desc">Inspect uploaded patient prescriptions, assign allowed quantities, and approve or reject requests.</p>
    </div>
    <span class="cc-action-link">Open Pending Queue (<?= $pendingCount ?>) <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="prescription_history.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-clipboard-check"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Prescription History</h3>
      <p class="cc-action-desc">Audit previously approved and rejected prescriptions filtered by patient.</p>
    </div>
    <span class="cc-action-link">View Review History <i class="fas fa-arrow-right"></i></span>
  </a>
</div>

<?php cc_portal_close('../'); ?>
