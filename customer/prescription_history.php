<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

$customerId = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT id, filename, uploaded_at, status, used_at
    FROM prescriptions
    WHERE customer_id = ?
    ORDER BY uploaded_at DESC
");
$stmt->execute([$customerId]);
$prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

cc_portal_open(
    'customer',
    'rx_history',
    'Prescription History',
    'Prescription History',
    'Monitor pharmacist verification updates, inspect uploaded files, and manage pending requests.',
    'Rx Records',
    '../',
    ['../assets/css/customer/prescription_history.css']
);
?>

<div class="cc-section-head">
  <h2>Your Uploaded Prescriptions</h2>
  <a href="upload_prescription.php" class="btn-pill btn-pill-dark">
    <span>Upload New Rx</span>
    <span class="btn-circle"><?= cc_arrow_svg() ?></span>
  </a>
</div>

<?php if (isset($_GET['deleted']) && $_GET['deleted'] == 1): ?>
  <div class="cc-alert cc-alert-success"><i class="fas fa-circle-check"></i><span>Prescription deleted successfully.</span></div>
<?php endif; ?>

<?php if (empty($prescriptions)): ?>
  <div class="cc-card-soft" style="text-align:center;padding:48px 24px;">
    <p style="margin:0 0 16px;color:var(--ink-500);">You haven't uploaded any prescriptions yet.</p>
    <a href="upload_prescription.php" class="cc-btn cc-btn-primary">Upload Prescription</a>
  </div>
<?php else: ?>
  <div class="rx-stack">
    <?php foreach ($prescriptions as $p): ?>
      <?php
      $reqStmt = $pdo->prepare("
          SELECT pr.quantity, m.name
          FROM prescription_requests pr
          JOIN medicines m ON pr.medicine_id = m.id
          WHERE pr.prescription_id = ?
      ");
      $reqStmt->execute([$p['id']]);
      $requests = $reqStmt->fetchAll(PDO::FETCH_ASSOC);
      ?>
      <article class="cc-card rx-card">
        <div class="rx-card-head">
          <div>
            <h3>Prescription #<?= htmlspecialchars((string)$p['id']) ?></h3>
            <span class="rx-date">Uploaded <?= date('F j, Y, g:i A', strtotime($p['uploaded_at'])) ?></span>
          </div>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <?= cc_status_badge($p['status']) ?>
            <?php if ($p['used_at']): ?>
              <span class="cc-badge cc-badge-info">Used <?= date('d M Y', strtotime($p['used_at'])) ?></span>
            <?php else: ?>
              <span class="cc-badge cc-badge-neutral">Unused</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="rx-meta-box">
          <div>
            <small>Document</small>
            <a href="../uploads/prescriptions/<?= urlencode($p['filename']) ?>" target="_blank">
              <i class="fas fa-file-medical"></i> <?= htmlspecialchars($p['filename']) ?>
            </a>
          </div>
          <div>
            <small>Used At</small>
            <span><?= $p['used_at'] ? date('F j, Y, g:i A', strtotime($p['used_at'])) : 'Not yet used' ?></span>
          </div>
        </div>

        <?php if (!empty($requests)): ?>
          <div class="rx-meds-list">
            <strong>Requested Medicines</strong>
            <ul>
              <?php foreach ($requests as $req): ?>
                <li><span><?= htmlspecialchars($req['name']) ?></span><span><?= intval($req['quantity']) ?> unit(s)</span></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <?php if (strtolower($p['status']) === 'pending' && !$p['used_at']): ?>
          <div class="rx-card-actions">
            <a href="edit_prescription.php?id=<?= htmlspecialchars((string)$p['id']) ?>" class="cc-btn cc-btn-secondary cc-btn-sm">
              <i class="fas fa-pen"></i> Edit
            </a>
            <form method="POST" action="delete_prescription.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this prescription?');">
              <input type="hidden" name="prescription_id" value="<?= htmlspecialchars((string)$p['id']) ?>">
              <button type="submit" class="cc-btn cc-btn-danger cc-btn-sm"><i class="fas fa-trash-can"></i> Delete</button>
            </form>
          </div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div style="margin-top:28px;">
  <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Back to Overview</a>
</div>

<?php cc_portal_close('../'); ?>
