<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

$customerId = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT ci.id AS cart_item_id, ci.quantity, ci.medicine_id, m.price, m.requires_prescription
    FROM cart_items ci
    JOIN medicines m ON ci.medicine_id = m.id
    WHERE ci.customer_id = ?
");
$stmt->execute([$customerId]);
$cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($cartItems)) {
    cc_portal_open('customer', 'cart', 'Checkout', 'Checkout', 'Review your order and choose a payment option.', 'Checkout', '../', ['../assets/css/customer/checkout.css']);
    echo '<div class="cc-card-soft" style="text-align:center;padding:42px;"><p style="margin:0 0 16px;">Your cart is empty.</p><a href="catalog.php" class="cc-btn cc-btn-primary">Browse Catalog</a></div>';
    cc_portal_close('../');
    exit;
}

$stmt = $pdo->prepare("
    SELECT id FROM prescriptions
    WHERE customer_id = ? AND status = 'approved' AND used_at IS NULL
    ORDER BY uploaded_at DESC LIMIT 1
");
$stmt->execute([$customerId]);
$approvedPrescriptionId = $stmt->fetchColumn();

$approvedRequests = [];
if ($approvedPrescriptionId) {
    $stmt = $pdo->prepare("SELECT medicine_id, quantity FROM prescription_requests WHERE prescription_id = ?");
    $stmt->execute([$approvedPrescriptionId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $approvedRequests[$row['medicine_id']] = $row['quantity'];
    }
}

$restrictedItems = [];
foreach ($cartItems as $item) {
    if ($item['requires_prescription']) {
        $approvedQty = $approvedRequests[$item['medicine_id']] ?? 0;
        if ($item['quantity'] > $approvedQty) {
            $restrictedItems[] = $item['medicine_id'];
        }
    }
}

if (!empty($restrictedItems)) {
    cc_portal_open('customer', 'cart', 'Checkout Restricted', 'Checkout Restricted', 'Prescription verification is needed before checkout.', 'Prescription Check', '../', ['../assets/css/customer/checkout.css']);
    echo '<div class="cc-alert cc-alert-error"><i class="fas fa-triangle-exclamation"></i><span>You cannot checkout with unapproved prescription items.</span></div>';
    echo '<a href="cart.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back to Cart</a>';
    cc_portal_close('../');
    exit;
}

$medicineTotal = 0;
foreach ($cartItems as $item) {
    $medicineTotal += $item['price'] * $item['quantity'];
}

$platformFee = round($medicineTotal * 0.05, 2);
$courierCharge = 50.00;
$grandTotal = $medicineTotal + $platformFee + $courierCharge;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_method'])) {
    $paymentMethod = $_POST['payment_method'];

    if ($paymentMethod === 'card' || $paymentMethod === 'upi') {
        $_SESSION['checkout_data'] = [
            'medicineTotal' => $medicineTotal,
            'platformFee' => $platformFee,
            'courierCharge' => $courierCharge,
            'grandTotal' => $grandTotal,
            'approvedPrescriptionId' => $approvedPrescriptionId,
            'cartItems' => $cartItems
        ];

        header('Location: ' . $paymentMethod . '_payment.php');
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO orders (customer_id, order_date, total, platform_fee, courier_charge, grand_total, payment_method)
        VALUES (?, NOW(), ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$customerId, $medicineTotal, $platformFee, $courierCharge, $grandTotal, $paymentMethod]);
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

    cc_portal_open(
        'customer',
        'orders',
        'Order Success',
        'Order Placed Successfully',
        'Your order has been received and queued for pharmacy preparation.',
        'Order Confirmed',
        '../',
        ['../assets/css/customer/order_success.css']
    );
    ?>
    <div class="cc-card success-card">
      <div class="success-icon"><i class="fas fa-check"></i></div>
      <h2>Thank you, <?= htmlspecialchars($_SESSION['username'] ?? 'Customer') ?>!</h2>
      <p class="success-subtitle">Your order <strong>#<?= htmlspecialchars((string)$orderId) ?></strong> has been placed via <strong><?= htmlspecialchars(strtoupper($paymentMethod)) ?></strong>.</p>

      <div class="success-summary">
        <div class="summary-row"><span>Medicine Total</span><span>₹<?= number_format($medicineTotal, 2) ?></span></div>
        <div class="summary-row"><span>Platform Fee (5%)</span><span>₹<?= number_format($platformFee, 2) ?></span></div>
        <div class="summary-row"><span>Courier Charge</span><span>₹<?= number_format($courierCharge, 2) ?></span></div>
        <div class="summary-row total"><span>Grand Total</span><span>₹<?= number_format($grandTotal, 2) ?></span></div>
      </div>

      <div class="success-actions">
        <a href="dashboard.php" class="cc-btn cc-btn-secondary">Back to Dashboard</a>
        <a href="catalog.php" class="btn-pill btn-pill-dark">
          <span>Continue Shopping</span>
          <span class="btn-circle"><?= cc_arrow_svg() ?></span>
        </a>
      </div>
    </div>
    <?php
    cc_portal_close('../');
    exit;
}

cc_portal_open(
    'customer',
    'cart',
    'Checkout',
    'Complete Your Order',
    'Confirm your transparent billing breakdown and select your preferred payment method.',
    'Secure Checkout',
    '../',
    ['../assets/css/customer/checkout.css']
);
?>

<div class="checkout-grid">
  <div class="cc-card">
    <h3 style="margin:0 0 18px;font-family:var(--font-display);">Select Payment Method</h3>
    <form method="post">
      <div class="cc-form-group">
        <label for="payment_method" class="cc-label">Payment Option</label>
        <select id="payment_method" name="payment_method" class="cc-select" required>
          <option value="">-- Choose Payment Method --</option>
          <option value="cod">Cash on Delivery</option>
          <option value="card">Credit / Debit Card</option>
          <option value="upi">UPI Instant Payment</option>
        </select>
      </div>

      <div class="checkout-actions">
        <a href="cart.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
        <button type="submit" class="btn-pill btn-pill-dark">
          <span>Place Order</span>
          <span class="btn-circle"><?= cc_arrow_svg() ?></span>
        </button>
      </div>
    </form>
  </div>

  <aside class="cc-card-soft">
    <h3 style="margin:0 0 18px;font-family:var(--font-display);">Order Breakdown</h3>
    <div class="summary-rows">
      <div class="summary-row"><span>Medicine Total</span><span>₹<?= number_format($medicineTotal, 2) ?></span></div>
      <div class="summary-row"><span>Platform Fee (5%)</span><span>₹<?= number_format($platformFee, 2) ?></span></div>
      <div class="summary-row"><span>Courier Charge</span><span>₹<?= number_format($courierCharge, 2) ?></span></div>
      <div class="summary-row total"><span>Grand Total</span><span>₹<?= number_format($grandTotal, 2) ?></span></div>
    </div>
  </aside>
</div>

<?php cc_portal_close('../'); ?>
