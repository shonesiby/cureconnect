<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

$customerId = $_SESSION['user_id'];
$error = '';
$success = '';

$medStmt = $pdo->query("SELECT id, name FROM medicines WHERE requires_prescription = 1 ORDER BY name ASC");
$medicines = $medStmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['prescription'])) {
    $file = $_FILES['prescription'];
    $mode = $_POST['request_mode'] ?? 'with_request';
    $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        $error = "Invalid file type. Allowed formats: PDF, JPG, JPEG, PNG.";
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $error = "Upload error. Please try again.";
    } elseif ($mode === 'with_request' && empty($_POST['requests'])) {
        $error = "Please specify requested medicines.";
    } else {
        $original = basename($file['name']);
        $cleanName = preg_replace('/[^\w\-\.]/', '_', $original);
        $safeName = time() . '_' . $cleanName;
        $destPath = __DIR__ . '/../uploads/prescriptions/' . $safeName;

        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            $pdo->prepare("
                INSERT INTO prescriptions (customer_id, filename, uploaded_at, status, requested_at)
                VALUES (?, ?, NOW(), 'pending', NOW())
            ")->execute([$customerId, $safeName]);

            $prescriptionId = $pdo->lastInsertId();

            if ($mode === 'with_request' && !empty($_POST['requests'])) {
                $insertReq = $pdo->prepare("
                    INSERT INTO prescription_requests (prescription_id, medicine_id, quantity)
                    VALUES (?, ?, ?)
                ");
                foreach ($_POST['requests'] as $mid => $qty) {
                    $qty = intval($qty);
                    $mid = intval($mid);
                    if ($qty > 0) {
                        $insertReq->execute([$prescriptionId, $mid, $qty]);
                    }
                }
            }

            $success = "Prescription uploaded" . ($mode === 'with_request' ? " with medicine request!" : " without request.");
        } else {
            $error = "File saving failed.";
        }
    }
}

cc_portal_open(
    'customer',
    'upload_rx',
    'Upload Prescription',
    'Upload a Prescription',
    'Share a clear scan or photo of your doctor’s prescription for pharmacist verification.',
    'Pharmacist Rx Review',
    '../',
    ['../assets/css/customer/upload_prescription.css']
);
?>

<?php if ($error): ?>
  <div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
<?php elseif ($success): ?>
  <div class="cc-alert cc-alert-success">
    <i class="fas fa-circle-check"></i>
    <span><?= htmlspecialchars($success) ?> <a href="prescription_history.php" style="font-weight:700;text-decoration:underline;margin-left:6px;">View Prescription History</a></span>
  </div>
<?php endif; ?>

<div class="cc-card upload-rx-card">
  <form method="POST" enctype="multipart/form-data">
    <div class="cc-form-group">
      <label class="cc-label" for="rx-file">Prescription Document (PDF, JPG, PNG)</label>
      <div class="upload-dropzone">
        <i class="fas fa-cloud-arrow-up"></i>
        <input type="file" id="rx-file" name="prescription" required accept=".pdf,.jpg,.jpeg,.png">
      </div>
    </div>

    <div class="cc-form-group">
      <label class="cc-label">Do you want to request medicines now?</label>
      <div class="rx-radio-group">
        <label class="rx-radio-pill">
          <input type="radio" name="request_mode" value="with_request" checked onclick="toggleRequestTable(true)">
          <span>Yes, select medicines</span>
        </label>
        <label class="rx-radio-pill">
          <input type="radio" name="request_mode" value="without_request" onclick="toggleRequestTable(false)">
          <span>No, let pharmacist assign</span>
        </label>
      </div>
    </div>

    <div id="requestTable" style="display: block;">
      <h3 style="margin:22px 0 12px;font-family:var(--font-display);font-size:17px;">Prescription-Required Medicines</h3>
      <?php if (empty($medicines)): ?>
        <p style="color:var(--ink-500);">No medicines currently require a prescription.</p>
      <?php else: ?>
        <div class="cc-table-wrap">
          <table class="cc-table">
            <thead>
              <tr>
                <th>Medicine</th>
                <th style="width:140px;">Quantity</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($medicines as $med): ?>
                <tr>
                  <td style="font-weight:600;color:var(--ink-900);"><?= htmlspecialchars($med['name']) ?></td>
                  <td>
                    <input type="number" class="cc-input" name="requests[<?= $med['id'] ?>]" value="0" min="0" style="text-align:center;">
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="upload-actions">
      <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
      <button type="submit" class="btn-pill btn-pill-dark">
        <span>Submit Prescription</span>
        <span class="btn-circle"><?= cc_arrow_svg() ?></span>
      </button>
    </div>
  </form>
</div>

<script>
function toggleRequestTable(show) {
  document.getElementById('requestTable').style.display = show ? 'block' : 'none';
}
</script>

<?php cc_portal_close('../'); ?>
