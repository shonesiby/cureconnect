<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header('Location: ../index.php');
    exit;
}

$selectedCustomerId = $_GET['customer_id'] ?? ($_GET['customer'] ?? null);

$customerList = $pdo->query("
    SELECT DISTINCT c.id, c.name
    FROM prescriptions p
    JOIN customers c ON p.customer_id = c.id
    WHERE p.status IN ('approved', 'rejected')
    ORDER BY c.name
")->fetchAll(PDO::FETCH_ASSOC);

if ($selectedCustomerId) {
    $stmt = $pdo->prepare("
        SELECT p.id, p.filename, p.uploaded_at, p.status, c.id AS customer_id, c.name AS customer_name
        FROM prescriptions p
        JOIN customers c ON p.customer_id = c.id
        WHERE p.status IN ('approved', 'rejected') AND c.id = ?
        ORDER BY p.uploaded_at DESC
    ");
    $stmt->execute([$selectedCustomerId]);
} else {
    $stmt = $pdo->query("
        SELECT p.id, p.filename, p.uploaded_at, p.status, c.id AS customer_id, c.name AS customer_name
        FROM prescriptions p
        JOIN customers c ON p.customer_id = c.id
        WHERE p.status IN ('approved', 'rejected')
        ORDER BY p.uploaded_at DESC
    ");
}
$prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

cc_portal_open(
    'pharmacist',
    'rx_history',
    'Prescription History',
    'Reviewed Prescription Archive',
    'Audit approved and rejected prescriptions across all registered patients.',
    'Review Archive',
    '../',
    ['../assets/css/pharmacist/prescription_history.css']
);
?>

<form class="cc-filter-bar" method="GET">
  <label for="customer" class="cc-label" style="margin-bottom:0;">Filter by Patient</label>
  <select name="customer_id" id="customer" class="cc-select">
    <option value="">All Patients</option>
    <?php foreach ($customerList as $c): ?>
      <option value="<?= $c['id'] ?>" <?= ($selectedCustomerId == $c['id']) ? 'selected' : '' ?>>
        <?= htmlspecialchars($c['name']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="cc-btn cc-btn-primary"><i class="fas fa-filter"></i> Filter</button>
  <?php if ($selectedCustomerId): ?>
    <a href="prescription_history.php" class="cc-btn cc-btn-secondary">Reset</a>
  <?php endif; ?>
</form>

<?php if (empty($prescriptions)): ?>
  <div class="cc-card-soft" style="text-align:center;padding:42px;">
    <p style="margin:0;color:var(--ink-500);">No reviewed prescriptions found.</p>
  </div>
<?php else: ?>
  <div class="rx-history-stack">
    <?php foreach ($prescriptions as $p):
      $reqStmt = $pdo->prepare("
          SELECT pr.quantity, m.name
          FROM prescription_requests pr
          JOIN medicines m ON pr.medicine_id = m.id
          WHERE pr.prescription_id = ?
      ");
      $reqStmt->execute([$p['id']]);
      $requests = $reqStmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
      <article class="cc-card">
        <div class="rx-hist-head">
          <div>
            <h3>Prescription #<?= (int)$p['id'] ?> — <?= htmlspecialchars($p['customer_name']) ?></h3>
            <span class="rx-hist-date">Uploaded <?= date('d M Y, H:i', strtotime($p['uploaded_at'])) ?></span>
          </div>
          <?= cc_status_badge($p['status']) ?>
        </div>

        <div class="rx-hist-meta">
          <a href="../uploads/prescriptions/<?= urlencode($p['filename']) ?>" target="_blank" class="cc-btn cc-btn-secondary cc-btn-sm">
            <i class="fas fa-file-lines"></i> <?= htmlspecialchars($p['filename']) ?>
          </a>
        </div>

        <?php if ($requests): ?>
          <div class="rx-assigned-list">
            <strong>Assigned Medicines</strong>
            <ul>
              <?php foreach ($requests as $r): ?>
                <li><span><?= htmlspecialchars($r['name']) ?></span><span><?= (int)$r['quantity'] ?> units</span></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php else: ?>
          <p style="margin:12px 0 0;font-size:13.5px;color:var(--ink-500);">No medicines were assigned.</p>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div style="margin-top:28px;">
  <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Back to Overview</a>
</div>

<?php cc_portal_close('../'); ?>
