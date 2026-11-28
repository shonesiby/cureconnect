<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer' || !isset($_SESSION['checkout_data'])) {
    header('Location: checkout.php');
    exit;
}

$checkout = $_SESSION['checkout_data'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerId = $_SESSION['user_id'];
    $medicineTotal = $checkout['medicineTotal'];
    $platformFee = $checkout['platformFee'];
    $courierCharge = $checkout['courierCharge'];
    $grandTotal = $checkout['grandTotal'];
    $approvedPrescriptionId = $checkout['approvedPrescriptionId'];
    $cartItems = $checkout['cartItems'];
    $digitsOnly = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
    $cardLast4 = strlen($digitsOnly) >= 4 ? substr($digitsOnly, -4) : null;

    $stmt = $pdo->prepare("
        INSERT INTO orders (customer_id, order_date, total, platform_fee, courier_charge, grand_total, payment_method, card_last4)
        VALUES (?, NOW(), ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$customerId, $medicineTotal, $platformFee, $courierCharge, $grandTotal, 'card', $cardLast4]);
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

    header("Location: order_success.php?order_id=$orderId&payment_method=card");
    exit;
}

cc_portal_open(
    'customer',
    'cart',
    'Card Payment',
    'Card Payment',
    'Complete your pharmacy order with secure credit or debit card authorization.',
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

    <form method="post">
      <div class="cc-form-group">
        <label for="card_number" class="cc-label">Card Number</label>
        <input type="text" id="card_number" name="card_number" class="cc-input" required placeholder="0000 1111 2222 3333" maxlength="16">
      </div>

      <div class="payment-pair">
        <div class="cc-form-group">
          <label for="card_expiry" class="cc-label">Expiry Date</label>
          <input type="text" id="card_expiry" name="card_expiry" class="cc-input" required placeholder="MM/YY">
        </div>
        <div class="cc-form-group">
          <label for="card_cvv" class="cc-label">CVV</label>
          <input type="password" id="card_cvv" name="card_cvv" class="cc-input" required placeholder="123" maxlength="4">
        </div>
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
