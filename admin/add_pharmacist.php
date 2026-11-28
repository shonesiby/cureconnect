<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $address  = trim($_POST['address']);
    $password = $_POST['password'];

    if (empty($username) || empty($email) || empty($phone) || empty($address) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (!preg_match('/^[0-9]{10,15}$/', $phone)) {
        $error = "Phone number must be 10-15 digits.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } else {
        $check = $pdo->prepare("SELECT COUNT(*) FROM pharmacists WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetchColumn() > 0) {
            $error = "Email is already registered.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO pharmacists (username, email, password, phone, address) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$username, $email, $hashedPassword, $phone, $address]);
            header("Location: manage_pharmacists.php");
            exit;
        }
    }
}

cc_portal_open(
    'admin',
    'pharmacists',
    'Add Pharmacist',
    'Add New Pharmacist',
    'Create login credentials and branch details for a licensed pharmacist.',
    'Staff Onboarding',
    '../'
);
?>

<div class="admin-form-wrap">
  <div class="cc-card">
    <?php if ($error): ?>
      <div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
    <?php endif; ?>

    <form method="POST" action="add_pharmacist.php">
      <div class="cc-form-group">
        <label class="cc-label" for="ph-user">Username</label>
        <input type="text" id="ph-user" name="username" class="cc-input" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>

      <div class="admin-form-pair">
        <div class="cc-form-group">
          <label class="cc-label" for="ph-email">Email</label>
          <input type="email" id="ph-email" name="email" class="cc-input" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="cc-form-group">
          <label class="cc-label" for="ph-phone">Phone</label>
          <input type="text" id="ph-phone" name="phone" class="cc-input" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
        </div>
      </div>

      <div class="cc-form-group">
        <label class="cc-label" for="ph-addr">Branch / Address</label>
        <textarea id="ph-addr" name="address" rows="3" class="cc-textarea" required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
      </div>

      <div class="cc-form-group">
        <label class="cc-label" for="ph-pass">Password</label>
        <input type="password" id="ph-pass" name="password" class="cc-input" required placeholder="Minimum 8 characters">
      </div>

      <div class="admin-form-actions">
        <a href="manage_pharmacists.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
        <button type="submit" class="btn-pill btn-pill-dark">
          <span>Add Pharmacist</span>
          <span class="btn-circle"><?= cc_arrow_svg() ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<?php cc_portal_close('../'); ?>
