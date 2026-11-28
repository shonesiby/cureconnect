<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header('Location: ../index.php');
    exit;
}

$pharmacistId = $_SESSION['user_id'];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prescription_id'], $_POST['status'])) {
    $prescriptionId = intval($_POST['prescription_id']);
    $status = in_array($_POST['status'], ['approved', 'rejected', 'pending']) ? $_POST['status'] : 'pending';
    $message = $_POST['message'] ?? '';
    $customMessage = $_POST['custom_message'] ?? '';

    if ($message === 'Other') {
        $message = trim($customMessage);
    }

    $pdo->prepare("UPDATE prescriptions SET status = ? WHERE id = ?")->execute([$status, $prescriptionId]);
    $pdo->prepare("DELETE FROM prescription_requests WHERE prescription_id = ?")->execute([$prescriptionId]);

    if (isset($_POST['requests']) && is_array($_POST['requests'])) {
        $reqInsert = $pdo->prepare("
            INSERT INTO prescription_requests (prescription_id, medicine_id, quantity)
            VALUES (?, ?, ?)
        ");
        foreach ($_POST['requests'] as $mid => $qty) {
            $qty = max(0, intval($qty));
            if ($qty > 0) {
                $reqInsert->execute([$prescriptionId, intval($mid), $qty]);
            }
        }
    }

    $pdo->prepare("
        INSERT INTO prescription_logs (prescription_id, pharmacist_id, status, message, logged_at)
        VALUES (?, ?, ?, ?, NOW())
    ")->execute([$prescriptionId, $pharmacistId, $status, $message]);

    $note = "Prescription #$prescriptionId marked as $status. Message: $message";
    $pdo->prepare("INSERT INTO notifications (type, message, created_at) VALUES (?, ?, NOW())")
        ->execute(['prescription_review', $note]);

    $success = "Prescription #$prescriptionId marked as '$status'.";
}

$stmt = $pdo->query("
    SELECT p.id, p.filename, p.uploaded_at, p.status, c.id AS customer_id, c.name AS customer_name
    FROM prescriptions p
    JOIN customers c ON p.customer_id = c.id
    WHERE p.status = 'pending'
    ORDER BY p.uploaded_at DESC
");
$prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($prescriptions as &$p) {
    $reqStmt = $pdo->prepare("
        SELECT pr.medicine_id, pr.quantity, m.name
        FROM prescription_requests pr
        JOIN medicines m ON pr.medicine_id = m.id
        WHERE pr.prescription_id = ?
    ");
    $reqStmt->execute([$p['id']]);
    $p['requests'] = $reqStmt->fetchAll(PDO::FETCH_ASSOC);
}
unset($p);

$allMeds = $pdo->query("SELECT id, name FROM medicines ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

cc_portal_open(
    'pharmacist',
    'manage_rx',
    'Manage Prescriptions',
    'Pending Prescriptions',
    'Verify patient documents, adjust approved medicine quantities, and log clinical decisions.',
    'Rx Review Queue',
    '../',
    ['../assets/css/pharmacist/prescription_management.css']
);
?>

<?php if ($success): ?>
  <div class="cc-alert cc-alert-success"><i class="fas fa-circle-check"></i><span><?= htmlspecialchars($success) ?></span></div>
<?php endif; ?>

<?php if (empty($prescriptions)): ?>
  <div class="cc-card-soft" style="text-align:center;padding:48px 24px;">
    <div style="font-size:36px;color:var(--sky-500);margin-bottom:12px;"><i class="fas fa-check-double"></i></div>
    <h3 style="margin:0 0 8px;font-family:var(--font-display);">All caught up</h3>
    <p style="margin:0 0 18px;color:var(--ink-500);">There are no pending prescriptions awaiting verification.</p>
    <a href="prescription_history.php" class="cc-btn cc-btn-secondary">View Review History</a>
  </div>
<?php else: ?>
  <div class="rx-review-stack">
    <?php foreach ($prescriptions as $p):
      $ext = strtolower(pathinfo($p['filename'] ?? '', PATHINFO_EXTENSION));
      $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
      $fileUrl = '../uploads/prescriptions/' . urlencode($p['filename']);
    ?>
      <article class="cc-card rx-review-card">
        <div class="rx-review-head">
          <div>
            <h3>Prescription #<?= (int)$p['id'] ?> — <?= htmlspecialchars($p['customer_name']) ?></h3>
            <span class="rx-review-date">Uploaded <?= date('d M Y, H:i', strtotime($p['uploaded_at'])) ?></span>
          </div>
          <?= cc_status_badge($p['status']) ?>
        </div>

        <div class="rx-review-grid">
          <div class="rx-doc-preview">
            <?php if ($isImage): ?>
              <a href="<?= $fileUrl ?>" target="_blank" class="rx-thumb-link">
                <img src="<?= $fileUrl ?>" alt="Prescription #<?= (int)$p['id'] ?>">
              </a>
            <?php else: ?>
              <div class="rx-pdf-placeholder"><i class="fas fa-file-pdf"></i></div>
            <?php endif; ?>
            <a href="<?= $fileUrl ?>" target="_blank" class="cc-btn cc-btn-secondary cc-btn-sm" style="margin-top:12px;width:100%;">
              <i class="fas fa-up-right-from-square"></i> Open Full Document
            </a>
          </div>

          <form method="POST" class="rx-review-form">
            <input type="hidden" name="prescription_id" value="<?= $p['id'] ?>">

            <div class="rx-form-pair">
              <div class="cc-form-group">
                <label class="cc-label">Review Decision</label>
                <select name="status" class="cc-select" required>
                  <option value="approved">Approve</option>
                  <option value="rejected">Reject</option>
                  <option value="pending" selected>Keep Pending</option>
                </select>
              </div>

              <div class="cc-form-group">
                <label class="cc-label">Reason / Note</label>
                <select name="message" class="cc-select">
                  <option value="">None</option>
                  <option value="Missing doctor's signature">Missing doctor's signature</option>
                  <option value="Illegible document">Illegible document</option>
                  <option value="Expired prescription">Expired prescription</option>
                  <option value="Other">Other</option>
                </select>
              </div>
            </div>

            <div class="cc-form-group">
              <label class="cc-label">Custom Note (optional)</label>
              <textarea name="custom_message" rows="2" class="cc-textarea" placeholder="Optional message if 'Other' selected"></textarea>
            </div>

            <h4 style="margin:14px 0 10px;font-family:var(--font-display);font-size:15px;">Assign Approved Medicines</h4>
            <div class="cc-table-wrap rx-meds-scroll">
              <table class="cc-table">
                <thead>
                  <tr><th>Medicine</th><th style="width:120px;">Quantity</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($allMeds as $med):
                    $requestedQty = 0;
                    foreach ($p['requests'] as $req) {
                        if ($req['medicine_id'] == $med['id']) {
                            $requestedQty = $req['quantity'];
                            break;
                        }
                    }
                  ?>
                    <tr>
                      <td style="font-weight:500;color:var(--ink-900);"><?= htmlspecialchars($med['name']) ?></td>
                      <td>
                        <input type="number" class="cc-input" name="requests[<?= $med['id'] ?>]" value="<?= $requestedQty ?>" min="0" style="text-align:center;padding:7px 10px;">
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <div style="margin-top:18px;display:flex;justify-content:flex-end;">
              <button type="submit" class="btn-pill btn-pill-dark">
                <span>Submit Review</span>
                <span class="btn-circle"><?= cc_arrow_svg() ?></span>
              </button>
            </div>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div style="margin-top:28px;">
  <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Back to Overview</a>
</div>

<?php cc_portal_close('../'); ?>
