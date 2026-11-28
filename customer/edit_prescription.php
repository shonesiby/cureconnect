<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

$customerId = $_SESSION['user_id'];
$prescriptionId = intval($_GET['id'] ?? 0);
$error = '';
$success = '';

$stmt = $pdo->prepare("SELECT * FROM prescriptions WHERE id = ? AND customer_id = ?");
$stmt->execute([$prescriptionId, $customerId]);
$prescription = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$prescription || strtolower($prescription['status']) !== 'pending' || $prescription['used_at']) {
    cc_portal_open('customer', 'rx_history', 'Edit Prescription', 'Edit Prescription', 'Update your pending prescription file or requested medicines.', 'Prescription Editor', '../', ['../assets/css/customer/edit_prescription.css']);
    echo '<div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span>Invalid or non-editable prescription.</span></div>';
    echo '<a href="prescription_history.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Back to History</a>';
    cc_portal_close('../');
    exit;
}

$medStmt = $pdo->query("SELECT id, name FROM medicines WHERE requires_prescription = 1 ORDER BY name ASC");
$medicines = $medStmt->fetchAll(PDO::FETCH_ASSOC);

$reqStmt = $pdo->prepare("
    SELECT medicine_id, quantity
    FROM prescription_requests
    WHERE prescription_id = ?
");
$reqStmt->execute([$prescriptionId]);
$existingRequests = [];
foreach ($reqStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $existingRequests[$row['medicine_id']] = $row['quantity'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $file = $_FILES['prescription'] ?? null;
    $updatedRequests = $_POST['requests'] ?? [];

    if ($file && $file['error'] === UPLOAD_ERR_OK) {
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $error = "Invalid file type.";
        } else {
            $original = basename($file['name']);
            $cleanName = preg_replace('/[^\w\-\.]/', '_', $original);
            $safeName = time() . '_' . $cleanName;
            $destPath = __DIR__ . '/../uploads/prescriptions/' . $safeName;
            if (move_uploaded_file($file['tmp_name'], $destPath)) {
                $pdo->prepare("UPDATE prescriptions SET filename = ? WHERE id = ?")->execute([$safeName, $prescriptionId]);
                $prescription['filename'] = $safeName;
                $success .= "File updated. ";
            } else {
                $error = "File upload failed.";
            }
        }
    }

    if (!$error) {
        $pdo->prepare("DELETE FROM prescription_requests WHERE prescription_id = ?")->execute([$prescriptionId]);

        $insertReq = $pdo->prepare("
            INSERT INTO prescription_requests (prescription_id, medicine_id, quantity)
            VALUES (?, ?, ?)
        ");

        $existingRequests = [];
        foreach ($updatedRequests as $mid => $qty) {
            $mid = intval($mid);
            $qty = max(0, intval($qty));
            if ($qty > 0) {
                $insertReq->execute([$prescriptionId, $mid, $qty]);
                $existingRequests[$mid] = $qty;
            }
        }

        $success .= "Requested medicines updated.";
    }
}

cc_portal_open(
    'customer',
    'rx_history',
    'Edit Prescription',
    'Edit Prescription #' . $prescriptionId,
    'Replace your document or adjust requested prescription quantities while review is pending.',
    'Prescription Editor',
    '../',
    ['../assets/css/customer/edit_prescription.css']
);
?>

<?php if ($error): ?>
  <div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
<?php elseif ($success): ?>
  <div class="cc-alert cc-alert-success"><i class="fas fa-circle-check"></i><span><?= htmlspecialchars($success) ?></span></div>
<?php endif; ?>

<div class="cc-card edit-rx-card">
  <form method="POST" enctype="multipart/form-data">
    <div class="current-file-bar">
      <div>
        <small style="color:var(--ink-500);display:block;">Current Document</small>
        <a href="../uploads/prescriptions/<?= urlencode($prescription['filename']) ?>" target="_blank" style="font-weight:600;">
          <i class="fas fa-file-lines"></i> <?= htmlspecialchars($prescription['filename']) ?>
        </a>
      </div>
      <span class="cc-badge cc-badge-warning">Pending Review</span>
    </div>

    <div class="cc-form-group" style="margin-top:18px;">
      <label class="cc-label" for="rx-replace">Replace File (optional)</label>
      <input type="file" id="rx-replace" name="prescription" class="cc-input" accept=".pdf,.jpg,.jpeg,.png">
    </div>

    <h3 style="margin:22px 0 12px;font-family:var(--font-display);font-size:17px;">Edit Requested Medicines</h3>
    <div class="cc-table-wrap">
      <table class="cc-table">
        <thead>
          <tr>
            <th>Medicine</th>
            <th style="width:140px;">Quantity</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($medicines as $med):
            $mid = $med['id'];
            $name = htmlspecialchars($med['name']);
            $qty = $existingRequests[$mid] ?? 0;
          ?>
            <tr>
              <td style="font-weight:600;color:var(--ink-900);"><?= $name ?></td>
              <td><input type="number" class="cc-input" name="requests[<?= $mid ?>]" value="<?= $qty ?>" min="0" style="text-align:center;"></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="edit-rx-actions">
      <a href="prescription_history.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Back to History</a>
      <button type="submit" class="btn-pill btn-pill-dark">
        <span>Save Changes</span>
        <span class="btn-circle"><?= cc_arrow_svg() ?></span>
      </button>
    </div>
  </form>
</div>

<?php cc_portal_close('../'); ?>
