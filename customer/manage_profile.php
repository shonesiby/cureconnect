<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

$customerId = $_SESSION['user_id'];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_account'])) {
        $stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->execute([$customerId]);
        session_destroy();
        header('Location: ../index.php');
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    $house_name = trim($_POST['house_name'] ?? '');
    $street = trim($_POST['street'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $district = trim($_POST['district'] ?? '');

    if ($name && $email) {
        $stmt = $pdo->prepare("UPDATE customers SET name = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->execute([$name, $email, $phone, $customerId]);
        $_SESSION['username'] = $name;

        $stmt = $pdo->prepare("SELECT id FROM address WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        $addressId = $stmt->fetchColumn();

        if ($addressId) {
            $stmt = $pdo->prepare("UPDATE address
                SET house_name = ?, street = ?, city = ?, pincode = ?, district = ?
                WHERE customer_id = ?");
            $stmt->execute([$house_name, $street, $city, $pincode, $district, $customerId]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO address (customer_id, house_name, street, city, pincode, district)
                VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$customerId, $house_name, $street, $city, $pincode, $district]);
        }

        $success = "Profile updated successfully.";
    } else {
        $error = "Name and email are required.";
    }
}

$stmt = $pdo->prepare("SELECT name, email, phone FROM customers WHERE id = ?");
$stmt->execute([$customerId]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT house_name, street, city, pincode, district FROM address WHERE customer_id = ?");
$stmt->execute([$customerId]);
$address = $stmt->fetch(PDO::FETCH_ASSOC) ?? [
    'house_name' => '',
    'street' => '',
    'city' => '',
    'pincode' => '',
    'district' => ''
];

cc_portal_open(
    'customer',
    'profile',
    'Manage Profile',
    'Profile & Delivery Address',
    'Update your contact details and default delivery address used by our pharmacy couriers.',
    'Account Settings',
    '../',
    ['../assets/css/customer/manage_profile.css']
);
?>

<?php if ($success): ?>
  <div class="cc-alert cc-alert-success"><i class="fas fa-circle-check"></i><span><?= htmlspecialchars($success) ?></span></div>
<?php elseif ($error): ?>
  <div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
<?php endif; ?>

<form method="POST">
  <div class="profile-grid">
    <div class="cc-card-soft">
      <h3 class="profile-heading"><i class="fas fa-user"></i> Personal Details</h3>
      <div class="cc-form-group">
        <label class="cc-label" for="prof-name">Full Name</label>
        <input type="text" id="prof-name" name="name" class="cc-input" required value="<?= htmlspecialchars($customer['name']) ?>">
      </div>
      <div class="cc-form-group">
        <label class="cc-label" for="prof-email">Email</label>
        <input type="email" id="prof-email" name="email" class="cc-input" required value="<?= htmlspecialchars($customer['email']) ?>">
      </div>
      <div class="cc-form-group">
        <label class="cc-label" for="prof-phone">Phone</label>
        <input type="text" id="prof-phone" name="phone" class="cc-input" value="<?= htmlspecialchars($customer['phone']) ?>">
      </div>
    </div>

    <div class="cc-card-soft">
      <h3 class="profile-heading"><i class="fas fa-location-dot"></i> Address Details</h3>
      <div class="cc-form-group">
        <label class="cc-label" for="prof-house">House Name</label>
        <input type="text" id="prof-house" name="house_name" class="cc-input" value="<?= htmlspecialchars($address['house_name']) ?>">
      </div>
      <div class="cc-form-group">
        <label class="cc-label" for="prof-street">Street</label>
        <input type="text" id="prof-street" name="street" class="cc-input" value="<?= htmlspecialchars($address['street']) ?>">
      </div>
      <div class="profile-pair">
        <div class="cc-form-group">
          <label class="cc-label" for="prof-city">City</label>
          <input type="text" id="prof-city" name="city" class="cc-input" value="<?= htmlspecialchars($address['city']) ?>">
        </div>
        <div class="cc-form-group">
          <label class="cc-label" for="prof-pin">Pincode</label>
          <input type="text" id="prof-pin" name="pincode" class="cc-input" value="<?= htmlspecialchars($address['pincode']) ?>">
        </div>
      </div>
      <div class="cc-form-group">
        <label class="cc-label" for="prof-district">District</label>
        <input type="text" id="prof-district" name="district" class="cc-input" value="<?= htmlspecialchars($address['district']) ?>">
      </div>
    </div>
  </div>

  <div class="profile-actions">
    <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
    <div style="display:flex;gap:12px;flex-wrap:wrap;">
      <button type="submit" name="delete_account" class="cc-btn cc-btn-danger"
              onclick="return confirm('Are you sure you want to delete your account? This action cannot be undone.');">
        <i class="fas fa-trash-can"></i> Delete Account
      </button>
      <button type="submit" class="btn-pill btn-pill-dark">
        <span>Save Changes</span>
        <span class="btn-circle"><?= cc_arrow_svg() ?></span>
      </button>
    </div>
  </div>
</form>

<?php cc_portal_close('../'); ?>
