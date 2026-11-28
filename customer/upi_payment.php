<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer' || !isset($_SESSION['checkout_data'])) {
    header('Location: checkout.php');
    exit;
}

$checkout = $_SESSION['checkout_data'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $upiId = trim($_POST['upi_id'] ?? '');

    if (!preg_match('/^[\w\.\-]+@[\w\-]+$/', $upiId)) {
        $error = "Invalid UPI ID format. Please enter a valid UPI ID (e.g., yourname@bank).";
    } else {
        $customerId = $_SESSION['user_id'];
        $medicineTotal = $checkout['medicineTotal'];
        $platformFee = $checkout['platformFee'];
        $courierCharge = $checkout['courierCharge'];
        $grandTotal = $checkout['grandTotal'];
        $approvedPrescriptionId = $checkout['approvedPrescriptionId'];
        $cartItems = $checkout['cartItems'];

        $stmt = $pdo->prepare("
            INSERT INTO orders (customer_id, order_date, total, platform_fee, courier_charge, grand_total, payment_method, upi_id)
            VALUES (?, NOW(), ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$customerId, $medicineTotal, $platformFee, $courierCharge, $grandTotal, 'upi', $upiId]);
        $orderId = $pdo->lastInsertId();

        $itemStmt = $pdo->prepare("
            INSERT INTO order_items (order_id, medicine_id, quantity, price)
            VALUES (?, ?, ?, ?)
        ");
        foreach ($cartItems as $item) {
            $itemStmt->execute([$orderId, $item['medicine_id'], $item['quantity'], $item['price']]);
        }

        if ($approvedPrescriptionId) {
            $stmt = $pdo->prepare("UPDATE prescriptions SET used_at = NOW() WHERE id = ?");
            $stmt->execute([$approvedPrescriptionId]);
        }

        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE customer_id = ?");
        $stmt->execute([$customerId]);

        unset($_SESSION['checkout_data']);

        header("Location: order_success.php?order_id=$orderId&payment_method=upi");
        exit;
    }
}

cc_portal_open(
    'customer',
    'cart',
    'UPI Payment',
    'UPI Instant Payment',
    'Enter your verified UPI handle to authorize payment and dispatch your order.',
    'Payment Step',
    '../',
    ['../assets/css/customer/checkout.css']
);
?>

<div class="payment-wrap">
  <div class="cc-card">
    <div class="payment-amount-pill">
      <span>Amount Payable</span>
      <strong>₹<?= number_format((float)$checkout['grandTotal'], 2) ?></strong>
    </div>

    <?php if ($error): ?>
      <div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
    <?php endif; ?>

    <form method="post">
      <div class="cc-form-group">
        <label for="upi_id" class="cc-label">UPI ID</label>
        <input type="text" id="upi_id" name="upi_id" class="cc-input" required placeholder="yourname@bank" value="<?= htmlspecialchars($_POST['upi_id'] ?? '') ?>">
      </div>

      <div class="payment-actions">
        <a href="checkout.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
        <button type="submit" class="btn-pill btn-pill-dark">
          <span>Pay &amp; Place Order</span>
          <span class="btn-circle"><?= cc_arrow_svg() ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<?php cc_portal_close('../'); ?>
