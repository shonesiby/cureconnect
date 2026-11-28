<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/send_email.php';
require_once __DIR__ . '/../includes/ui.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $house_name = trim($_POST['house_name'] ?? '');
    $street = trim($_POST['street'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $district = trim($_POST['district'] ?? '');

    if (empty($name) || !preg_match('/^[a-zA-Z\s]{2,20}$/', $name)) {
        $error = "Please enter a valid Name (2-20 letters).";
    } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid Email address.";
    } elseif (empty($phone) || !preg_match('/^[6-9]\d{9}$/', $phone)) {
        $error = "Please enter a valid 10-digit Phone number.";
    } elseif (empty($password) || strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";
    } elseif (empty($house_name) || strlen($house_name) < 2) {
        $error = "Please enter a valid House Name.";
    } elseif (empty($street) || strlen($street) < 2) {
        $error = "Please enter a valid Street.";
    } elseif (empty($city) || strlen($city) < 2) {
        $error = "Please enter a valid City.";
    } elseif (empty($pincode) || !preg_match('/^\d{6}$/', $pincode)) {
        $error = "Please enter a valid 6-digit Pincode.";
    } elseif (empty($district) || strlen($district) < 2) {
        $error = "Please enter a valid District.";
    } else {
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE email = ?");
        $checkStmt->execute([$email]);

        if ($checkStmt->fetchColumn() > 0) {
            $error = "Email already registered. Please use another.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone, password) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$name, $email, $phone, $hashedPassword])) {
                $customerId = $pdo->lastInsertId();

                $addrStmt = $pdo->prepare("INSERT INTO address (customer_id, house_name, street, city, pincode, district) VALUES (?, ?, ?, ?, ?, ?)");
                $addrStmt->execute([$customerId, $house_name, $street, $city, $pincode, $district]);

                $subject = "Welcome to CureConnect!";
                $body = "
                <div style='font-family: Arial, sans-serif; background:#f4f8fc; padding:24px;'>
                    <div style='max-width:600px; margin:auto; background:#fff; border-radius:16px; padding:28px; border:1px solid #e2e8f0;'>
                        <h2 style='color:#335f8a;'>Welcome, $name!</h2>
                        <p>Thank you for registering with <strong>CureConnect</strong>.</p>
                        <p>Your registration was successful. You can now log in and explore our pharmacy services.</p>
                        <a href='http://localhost/pharmacy_pos/index.php'
                           style='display:inline-block; padding:12px 24px; background:#111827; color:#fff; text-decoration:none; border-radius:999px; font-weight:600;'>
                           Login Now
                        </a>
                        <br><br>
                        <p style='color:#64748b;'>– The CureConnect Team</p>
                    </div>
                </div>
                ";

                $emailStatus = sendEmail($email, $name, $subject, $body);

                if ($emailStatus === true) {
                    $success = "Registration successful! A confirmation email has been sent.";
                } else {
                    $success = "Registration successful, but email could not be sent. Error: $emailStatus";
                }
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Customer Register — CureConnect</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/theme.css">
  <link rel="stylesheet" href="../assets/css/customer/register.css">
</head>
<body>
<div class="reg-stage">
  <div class="reg-shell">
    <header class="cc-portal-hero reg-hero">
      <div class="cc-topbar">
        <a href="../index.php" class="cc-brand">
          <?= cc_brand_svg() ?>
          <span>CureConnect</span>
        </a>
        <div class="cc-nav-actions">
          <a href="../index.php" class="btn-pill btn-pill-glass">
            <span>Home</span>
            <span class="btn-circle"><?= cc_arrow_svg() ?></span>
          </a>
        </div>
      </div>

      <div class="cc-portal-hero-inner">
        <div>
          <span class="cc-tag-pill">New Patient Onboarding</span>
          <h1 class="cc-portal-title">Create your CureConnect account</h1>
          <p class="cc-portal-subtitle">Register once to upload prescriptions, browse verified medicines, and receive doorstep delivery.</p>
        </div>
        <a href="../login.php" class="cc-tag-pill">Already registered? Sign In &rarr;</a>
      </div>
    </header>

    <main class="reg-body">
      <?php if ($error): ?>
        <div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="cc-alert cc-alert-success">
          <i class="fas fa-circle-check"></i>
          <span><?= htmlspecialchars($success) ?> <a href="../login.php" style="font-weight:700;text-decoration:underline;margin-left:6px;">Sign in now</a></span>
        </div>
      <?php endif; ?>

      <form method="POST">
        <div class="reg-columns">
          <div class="cc-card-soft">
            <h3 class="reg-section-title"><i class="fas fa-user"></i> Customer Details</h3>

            <div class="cc-form-group">
              <label class="cc-label" for="reg-name">Full Name</label>
              <input type="text" id="reg-name" name="name" class="cc-input" placeholder="2–20 letters" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
            </div>

            <div class="cc-form-group">
              <label class="cc-label" for="reg-email">Email Address</label>
              <input type="email" id="reg-email" name="email" class="cc-input" placeholder="you@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="cc-form-group">
              <label class="cc-label" for="reg-phone">Phone Number</label>
              <input type="text" id="reg-phone" name="phone" class="cc-input" placeholder="10-digit mobile number" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>

            <div class="reg-pair">
              <div class="cc-form-group">
                <label class="cc-label" for="reg-pass">Password</label>
                <input type="password" id="reg-pass" name="password" class="cc-input" placeholder="Min. 8 characters" required>
              </div>
              <div class="cc-form-group">
                <label class="cc-label" for="reg-cpass">Confirm Password</label>
                <input type="password" id="reg-cpass" name="confirm_password" class="cc-input" placeholder="Repeat password" required>
              </div>
            </div>
          </div>

          <div class="cc-card-soft">
            <h3 class="reg-section-title"><i class="fas fa-location-dot"></i> Delivery Address</h3>

            <div class="cc-form-group">
              <label class="cc-label" for="reg-house">House / Building Name</label>
              <input type="text" id="reg-house" name="house_name" class="cc-input" placeholder="e.g. Rose Villa" required value="<?= htmlspecialchars($_POST['house_name'] ?? '') ?>">
            </div>

            <div class="cc-form-group">
              <label class="cc-label" for="reg-street">Street / Locality</label>
              <input type="text" id="reg-street" name="street" class="cc-input" placeholder="Street name" required value="<?= htmlspecialchars($_POST['street'] ?? '') ?>">
            </div>

            <div class="reg-pair">
              <div class="cc-form-group">
                <label class="cc-label" for="reg-city">City</label>
                <input type="text" id="reg-city" name="city" class="cc-input" placeholder="City" required value="<?= htmlspecialchars($_POST['city'] ?? '') ?>">
              </div>
              <div class="cc-form-group">
                <label class="cc-label" for="reg-pincode">Pincode</label>
                <input type="text" id="reg-pincode" name="pincode" class="cc-input" placeholder="6-digit code" required value="<?= htmlspecialchars($_POST['pincode'] ?? '') ?>">
              </div>
            </div>

            <div class="cc-form-group">
              <label class="cc-label" for="reg-district">District</label>
              <input type="text" id="reg-district" name="district" class="cc-input" placeholder="District" required value="<?= htmlspecialchars($_POST['district'] ?? '') ?>">
            </div>
          </div>
        </div>

        <div class="reg-actions">
          <a href="../index.php" class="cc-btn cc-btn-secondary">Cancel &amp; Go Back</a>
          <button type="submit" class="btn-pill btn-pill-dark">
            <span>Complete Registration</span>
            <span class="btn-circle"><?= cc_arrow_svg() ?></span>
          </button>
        </div>
      </form>
    </main>
  </div>
</div>
</body>
</html>
