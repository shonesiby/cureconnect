<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id) {
    die('Invalid courier ID.');
}

$stmt = $pdo->prepare("SELECT * FROM couriers WHERE id = ?");
$stmt->execute([$id]);
$courier = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$courier) {
    die('Courier not found.');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $status   = $_POST['status'] ?? 'active';

    if (empty($name) || !preg_match('/^[a-zA-Z\s]{2,20}$/', $name)) {
        $error = "Please enter a valid Name (letters and spaces only).";
    } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid Email address.";
    } elseif (!empty($phone) && !preg_match('/^[6-9]\d{9}$/', $phone)) {
        $error = "Please enter a valid Phone number (10 digits, starts with 6-9).";
    } elseif (!empty($district) && strlen($district) < 2) {
        $error = "Please enter a valid District.";
    } else {
        $stmt = $pdo->prepare("UPDATE couriers SET name = ?, email = ?, phone = ?, district = ?, status = ? WHERE id = ?");
        $stmt->execute([$name, $email, $phone, $district, $status, $id]);
        $success = "Courier updated successfully.";

        $stmt = $pdo->prepare("SELECT * FROM couriers WHERE id = ?");
        $stmt->execute([$id]);
        $courier = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

cc_portal_open(
    'admin',
    'couriers',
    'Edit Courier',
    'Edit Courier Profile',
    'Modify contact info, operating district, or availability status for ' . $courier['name'] . '.',
    'Fleet Editor',
    '../'
);
?>

<div class="admin-form-wrap">
  <div class="cc-card">
    <?php if ($error): ?>
      <div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
    <?php elseif ($success): ?>
      <div class="cc-alert cc-alert-success"><i class="fas fa-circle-check"></i><span><?= htmlspecialchars($success) ?></span></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="admin-form-pair">
        <div class="cc-form-group">
          <label class="cc-label" for="name">Name</label>
          <input type="text" name="name" id="name" class="cc-input" value="<?= htmlspecialchars($courier['name']) ?>" required>
        </div>
        <div class="cc-form-group">
          <label class="cc-label" for="email">Email</label>
          <input type="email" name="email" id="email" class="cc-input" value="<?= htmlspecialchars($courier['email']) ?>" required>
        </div>
      </div>

      <div class="admin-form-pair">
        <div class="cc-form-group">
          <label class="cc-label" for="phone">Phone</label>
          <input type="text" name="phone" id="phone" class="cc-input" value="<?= htmlspecialchars($courier['phone']) ?>" required>
        </div>
        <div class="cc-form-group">
          <label class="cc-label" for="district">District</label>
          <input type="text" name="district" id="district" class="cc-input" value="<?= htmlspecialchars($courier['district']) ?>" required>
        </div>
      </div>

      <div class="cc-form-group">
        <label class="cc-label" for="status">Status</label>
        <select name="status" id="status" class="cc-select">
          <option value="active" <?= $courier['status'] === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= $courier['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
      </div>

      <div class="admin-form-actions">
        <a href="manage_couriers.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
        <button type="submit" class="btn-pill btn-pill-dark">
          <span>Update Courier</span>
          <span class="btn-circle"><?= cc_arrow_svg() ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<?php cc_portal_close('../'); ?>
