<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id) {
    die('Pharmacist ID is missing.');
}

$stmt = $pdo->prepare("SELECT * FROM pharmacists WHERE id = ?");
$stmt->execute([$id]);
$pharma = $stmt->fetch();

if (!$pharma) {
    die('Pharmacist not found.');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $address  = trim($_POST['address']);

    if (empty($username) || empty($email) || empty($phone) || empty($address)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Phone number must be 10 digits.";
    } else {
        $check = $pdo->prepare("SELECT COUNT(*) FROM pharmacists WHERE email = ? AND id != ?");
        $check->execute([$email, $id]);
        if ($check->fetchColumn() > 0) {
            $error = "Email is already used by another pharmacist.";
        } else {
            $updateStmt = $pdo->prepare("UPDATE pharmacists SET username = ?, email = ?, phone = ?, address = ? WHERE id = ?");
            $updateStmt->execute([$username, $email, $phone, $address, $id]);

            $success = "Pharmacist updated successfully.";

            $stmt = $pdo->prepare("SELECT * FROM pharmacists WHERE id = ?");
            $stmt->execute([$id]);
            $pharma = $stmt->fetch();
        }
    }
}

cc_portal_open(
    'admin',
    'pharmacists',
    'Edit Pharmacist',
    'Edit Pharmacist Profile',
    'Update username, contact details, and branch address for ' . $pharma['username'] . '.',
    'Staff Editor',
    '../'
);
?>

<div class="admin-form-wrap">
  <div class="cc-card">
    <?php if ($error): ?>
      <div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="cc-alert cc-alert-success"><i class="fas fa-circle-check"></i><span><?= htmlspecialchars($success) ?></span></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="cc-form-group">
        <label class="cc-label" for="eph-user">Username</label>
        <input type="text" id="eph-user" name="username" class="cc-input" value="<?= htmlspecialchars($pharma['username']) ?>" required>
      </div>

      <div class="admin-form-pair">
        <div class="cc-form-group">
          <label class="cc-label" for="eph-email">Email</label>
          <input type="email" id="eph-email" name="email" class="cc-input" value="<?= htmlspecialchars($pharma['email']) ?>" required>
        </div>
        <div class="cc-form-group">
          <label class="cc-label" for="eph-phone">Phone</label>
          <input type="text" id="eph-phone" name="phone" class="cc-input" value="<?= htmlspecialchars($pharma['phone']) ?>" required>
        </div>
      </div>

      <div class="cc-form-group">
        <label class="cc-label" for="eph-addr">Branch / Address</label>
        <textarea id="eph-addr" name="address" rows="3" class="cc-textarea" required><?= htmlspecialchars($pharma['address']) ?></textarea>
      </div>

      <div class="admin-form-actions">
        <a href="manage_pharmacists.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
        <button type="submit" class="btn-pill btn-pill-dark">
          <span>Update Pharmacist</span>
          <span class="btn-circle"><?= cc_arrow_svg() ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<?php cc_portal_close('../'); ?>
