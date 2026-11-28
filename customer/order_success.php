<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

$orderId = $_GET['order_id'] ?? '';
$paymentMethod = $_GET['payment_method'] ?? '';

if (!$orderId) {
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

cc_portal_open(
    'customer',
    'orders',
    'Order Success',
    'Order Confirmed',
    'Your pharmacy order has been confirmed and queued for fulfillment.',
    'Order Summary',
    '../',
    ['../assets/css/customer/order_success.css']
);
?>

<div class="cc-card success-card">
  <div class="success-icon"><i class="fas fa-check"></i></div>
  <h2>Thank you for your purchase, <?= htmlspecialchars($_SESSION['username'] ?? 'Customer') ?>!</h2>
  <p class="success-subtitle">
    Order <strong>#<?= htmlspecialchars((string)$orderId) ?></strong> &middot;
    Payment Method: <strong><?= htmlspecialchars(strtoupper($paymentMethod)) ?></strong>
  </p>

  <?php if ($order): ?>
  <div class="success-summary">
    <div class="summary-row"><span>Medicine Total</span><span>₹<?= number_format((float)$order['total'], 2) ?></span></div>
    <div class="summary-row"><span>Platform Fee</span><span>₹<?= number_format((float)$order['platform_fee'], 2) ?></span></div>
    <div class="summary-row"><span>Courier Charge</span><span>₹<?= number_format((float)$order['courier_charge'], 2) ?></span></div>
    <div class="summary-row total"><span>Grand Total</span><span>₹<?= number_format((float)$order['grand_total'], 2) ?></span></div>
  </div>
  <?php endif; ?>

  <div class="success-actions">
    <a href="dashboard.php" class="cc-btn cc-btn-secondary">Back to Overview</a>
    <a href="order_history.php" class="cc-btn cc-btn-azure">View Order History</a>
    <a href="catalog.php" class="btn-pill btn-pill-dark">
      <span>Continue Shopping</span>
      <span class="btn-circle"><?= cc_arrow_svg() ?></span>
    </a>
  </div>
</div>

<?php cc_portal_close('../'); ?>
