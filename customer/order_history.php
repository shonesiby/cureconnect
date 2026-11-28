<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

$customerId = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT id, total, platform_fee, courier_charge, grand_total, status, order_date, payment_method, upi_id, card_last4
    FROM orders
    WHERE customer_id = ?
    ORDER BY order_date DESC
");
$stmt->execute([$customerId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

cc_portal_open(
    'customer',
    'orders',
    'Order History',
    'Your Order History',
    'Track fulfillment milestones, itemized medicines, and payment confirmations.',
    'Order Tracking',
    '../',
    ['../assets/css/customer/order_history.css']
);
?>

<div class="cc-section-head">
  <h2>Placed Orders</h2>
  <a href="catalog.php" class="btn-pill btn-pill-dark">
    <span>Order More Medicines</span>
    <span class="btn-circle"><?= cc_arrow_svg() ?></span>
  </a>
</div>

<?php if (empty($orders)): ?>
  <div class="cc-card-soft" style="text-align:center;padding:48px 24px;">
    <p style="margin:0 0 16px;color:var(--ink-500);">You haven't placed any orders yet.</p>
    <a href="catalog.php" class="cc-btn cc-btn-primary">Browse Catalog</a>
  </div>
<?php else: ?>
  <div class="orders-stack">
    <?php foreach ($orders as $order): ?>
      <?php
      $statusRaw = strtolower($order['status']);
      $paymentMethod = strtolower($order['payment_method']);
      $isPaid = false;
      $paymentDetails = '';

      if ($statusRaw === 'cancelled') {
          $isPaid = false;
          $paymentDetails = strtoupper($paymentMethod);
      } elseif ($paymentMethod === 'cod') {
          $isPaid = ($statusRaw === 'delivered');
          $paymentDetails = 'Cash on Delivery';
      } elseif ($paymentMethod === 'upi') {
          $isPaid = true;
          $paymentDetails = 'UPI: ' . htmlspecialchars($order['upi_id'] ?? '');
      } elseif ($paymentMethod === 'card') {
          $isPaid = true;
          $paymentDetails = 'Card: **** ' . htmlspecialchars($order['card_last4'] ?? '');
      } else {
          $paymentDetails = ucfirst($paymentMethod);
      }

      $itemStmt = $pdo->prepare("
          SELECT oi.quantity, oi.price, m.name
          FROM order_items oi
          JOIN medicines m ON oi.medicine_id = m.id
          WHERE oi.order_id = ?
      ");
      $itemStmt->execute([$order['id']]);
      $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
      ?>
      <article class="cc-card order-card">
        <div class="order-card-head">
          <div>
            <h3>Order #<?= (int)$order['id'] ?></h3>
            <span class="order-date"><?= date('F j, Y, g:i A', strtotime($order['order_date'])) ?></span>
          </div>
          <div class="order-badges">
            <?= cc_status_badge($order['status']) ?>
            <?= cc_status_badge($isPaid ? 'Paid' : 'Unpaid') ?>
            <span class="cc-badge cc-badge-neutral"><?= $paymentDetails ?></span>
          </div>
        </div>

        <?php if (empty($items)): ?>
          <p style="color:var(--ink-500);">No items found for this order.</p>
        <?php else: ?>
          <div class="cc-table-wrap">
            <table class="cc-table">
              <thead>
                <tr>
                  <th>Medicine</th>
                  <th>Quantity</th>
                  <th>Unit Price</th>
                  <th>Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $item): ?>
                  <tr>
                    <td style="font-weight:600;color:var(--ink-900);"><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= (int)$item['quantity'] ?></td>
                    <td>₹<?= number_format((float)$item['price'], 2) ?></td>
                    <td style="font-weight:600;">₹<?= number_format((float)$item['price'] * (int)$item['quantity'], 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div class="order-totals-bar">
            <span>Medicines: <strong>₹<?= number_format((float)$order['total'], 2) ?></strong></span>
            <span>Platform Fee: <strong>₹<?= number_format((float)$order['platform_fee'], 2) ?></strong></span>
            <span>Courier: <strong>₹<?= number_format((float)$order['courier_charge'], 2) ?></strong></span>
            <span class="order-grand">Grand Total: <strong>₹<?= number_format((float)$order['grand_total'], 2) ?></strong></span>
          </div>
        <?php endif; ?>

        <?php if (in_array($statusRaw, ['pending', 'processing'])): ?>
          <div class="order-card-foot">
            <form method="POST" action="cancel_order.php" onsubmit="return confirm('Are you sure you want to cancel this order?');">
              <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
              <button type="submit" class="cc-btn cc-btn-danger cc-btn-sm">
                <i class="fas fa-xmark"></i> Cancel Order
              </button>
            </form>
          </div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div style="margin-top:28px;">
  <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Back to Overview</a>
</div>

<?php cc_portal_close('../'); ?>
