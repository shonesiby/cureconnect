<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = $_POST['name'] ?? '';
    $email    = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $phone    = $_POST['phone'] ?? '';
    $district = $_POST['district'] ?? '';
    $status   = $_POST['status'] ?? 'active';

    if (!empty($name) && !empty($email) && !empty($password)) {
        $check = $pdo->prepare("SELECT COUNT(*) FROM couriers WHERE email = ?");
        $check->execute([$email]);
        $exists = $check->fetchColumn();
        if ($exists > 0) {
            $error = "A courier with that email already exists.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO couriers (name, email, password, phone, district, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$name, $email, $hashedPassword, $phone, $district, $status]);

            header("Location: manage_couriers.php");
            exit;
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}

cc_portal_open(
    'admin',
    'couriers',
    'Add Courier',
    'Add New Courier',
    'Create a delivery partner account and assign their service district.',
    'Fleet Onboarding',
    '../'
);
?>

<div class="admin-form-wrap">
  <div class="cc-card">
    <?php if (isset($error)): ?>
      <div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
    <?php endif; ?>

    <form method="POST">
      <div class="admin-form-pair">
        <div class="cc-form-group">
          <label class="cc-label" for="name">Name</label>
          <input type="text" name="name" id="name" class="cc-input" required>
        </div>
        <div class="cc-form-group">
          <label class="cc-label" for="email">Email</label>
          <input type="email" name="email" id="email" class="cc-input" required>
        </div>
      </div>

      <div class="admin-form-pair">
        <div class="cc-form-group">
          <label class="cc-label" for="password">Password</label>
          <input type="password" name="password" id="password" class="cc-input" required>
        </div>
        <div class="cc-form-group">
          <label class="cc-label" for="phone">Phone</label>
          <input type="text" name="phone" id="phone" class="cc-input">
        </div>
      </div>

      <div class="admin-form-pair">
        <div class="cc-form-group">
          <label class="cc-label" for="district">District</label>
          <input type="text" name="district" id="district" class="cc-input">
        </div>
        <div class="cc-form-group">
          <label class="cc-label" for="status">Status</label>
          <select name="status" id="status" class="cc-select">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
      </div>

      <div class="admin-form-actions">
        <a href="manage_couriers.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
        <button type="submit" class="btn-pill btn-pill-dark">
          <span>Create Courier</span>
          <span class="btn-circle"><?= cc_arrow_svg() ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<?php cc_portal_close('../'); ?>
