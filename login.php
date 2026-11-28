<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/ui.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $identity = trim($_POST['identity']);
  $password = trim($_POST['password']);

  if (empty($identity)) {
    $error = "Email or Username is required.";
  } elseif (!preg_match('/^[\w\.\-@]+$/', $identity)) {
    $error = "Email or Username contains invalid characters.";
  } elseif (empty($password)) {
    $error = "Password is required.";
  } elseif (strlen($password) < 8) {
    $error = "Password must be at least 8 characters.";
  }

  if (empty($error)) {
    $roles = [
      'admin' => ['table' => 'admins', 'userCol' => 'username', 'emailCol' => 'email', 'nameCol' => 'username', 'checkActive' => false],
      'pharmacist' => ['table' => 'pharmacists', 'userCol' => 'username', 'emailCol' => 'email', 'nameCol' => 'username', 'checkActive' => false],
      'customer' => ['table' => 'customers', 'userCol' => 'name', 'emailCol' => 'email', 'nameCol' => 'name', 'checkActive' => true],
      'courier' => ['table' => 'couriers', 'userCol' => 'name', 'emailCol' => 'email', 'nameCol' => 'name', 'checkActive' => false],
    ];

    foreach ($roles as $role => $config) {
      $sql = "SELECT id, {$config['nameCol']} AS username, password" . ($config['checkActive'] ? ", is_active" : "") . "
                    FROM {$config['table']}
                    WHERE ({$config['userCol']} = :ident OR {$config['emailCol']} = :ident)
                    LIMIT 1";
      $stmt = $pdo->prepare($sql);
      $stmt->execute(['ident' => $identity]);
      $user = $stmt->fetch();

      if ($user && password_verify($password, $user['password'])) {
        if ($config['checkActive'] && !$user['is_active']) {
          $_SESSION['suspended'] = true;
          header('Location: suspended.php');
          exit;
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $role;
        $_SESSION['username'] = $user['username'];

        header("Location: {$role}/dashboard.php");
        exit;
      }
    }

    $error = "Invalid credentials. Please try again.";
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — CureConnect</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="assets/css/theme.css">
  <link rel="stylesheet" href="assets/css/login.css">
</head>

<body>
  <div class="auth-stage">
    <div class="auth-shell">
      <aside class="auth-visual-pane">
        <div class="auth-visual-top">
          <a href="index.php" class="cc-brand">
            <?= cc_brand_svg() ?>
            <span>CureConnect</span>
          </a>
          <span class="cc-tag-pill">Unified Care Access</span>
        </div>

        <div class="auth-visual-copy">
          <h1>
            Calm Pharmacy<br>
            <span class="hero-inline-mark"><?= cc_brand_svg() ?></span> Access for<br>
            Every Role
          </h1>
          <p>Sign in to manage prescriptions, browse verified medicines, process orders, or track active courier
            deliveries.</p>
        </div>

        <div class="auth-visual-foot">
          <div class="auth-avatars">
            <img src="assets/images/review1.jpg" alt="Member 1">
            <img src="assets/images/review4.jpg" alt="Member 2">
            <img src="assets/images/review7.jpg" alt="Member 3">
          </div>
          <span>Trusted by 50K+ patients &amp; specialists</span>
        </div>
      </aside>

      <section class="auth-form-pane">
        <div class="auth-form-top">
          <a href="index.php" class="cc-btn cc-btn-secondary cc-btn-sm">
            <i class="fas fa-arrow-left"></i> Back to Home
          </a>
        </div>

        <div class="auth-form-box">
          <span class="cc-tag-pill light">Member Sign In</span>
          <h2>Welcome back</h2>
          <p class="auth-lead">Enter your email or username and password to continue to your dashboard.</p>

          <?php if (!empty($error)): ?>
            <div class="cc-alert cc-alert-error">
              <i class="fas fa-circle-exclamation"></i>
              <span><?= htmlspecialchars($error) ?></span>
            </div>
          <?php endif; ?>

          <form method="POST" autocomplete="on">
            <div class="cc-form-group">
              <label for="identity" class="cc-label">Email or Username</label>
              <input type="text" id="identity" name="identity" class="cc-input"
                placeholder="e.g. customer@cureconnect.com" required
                value="<?= htmlspecialchars($_POST['identity'] ?? '') ?>">
            </div>

            <div class="cc-form-group">
              <label for="password" class="cc-label">Password</label>
              <div class="auth-pwd-wrap">
                <input type="password" id="password" name="password" class="cc-input" placeholder="Minimum 8 characters"
                  required>
                <button type="button" class="auth-pwd-toggle" data-toggle-password="password"
                  aria-label="Show password">
                  <i class="fas fa-eye"></i>
                </button>
              </div>
            </div>

            <button type="submit" class="btn-pill btn-pill-dark auth-submit-btn">
              <span>Login to Portal</span>
              <span class="btn-circle"><?= cc_arrow_svg() ?></span>
            </button>
          </form>

          <div class="auth-footer-links">
            <span>New patient to CureConnect?</span>
            <a href="customer/register.php">Create Customer Account &rarr;</a>
          </div>
        </div>
      </section>
    </div>
  </div>
  <script src="assets/js/app.js"></script>
</body>

</html>