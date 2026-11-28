<?php
require_once 'courier_auth.php';
require_once '../includes/config.php';
require_once '../includes/ui.php';

$courierId = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        o.id AS order_id,
        o.status,
        o.order_date,
        o.delivery_date,
        o.grand_total,
        c.name AS customer_name,
        c.phone AS customer_phone,
        CONCAT_WS(', ', a.house_name, a.street, a.city, a.pincode, a.district) AS delivery_address
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN address a ON c.id = a.customer_id
    WHERE o.courier_id = ? AND o.status = 'delivered'
    ORDER BY o.delivery_date DESC
");
$stmt->execute([$courierId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

cc_portal_open(
    'courier',
    'history',
    'Delivery History',
    'Completed Deliveries',
    'Archive of all medicine orders successfully delivered to patients.',
    'Dispatch Log',
    '../'
);
?>

<?php if (empty($orders)): ?>
  <div class="cc-card-soft" style="text-align:center;padding:48px 24px;">
    <p style="margin:0;color:var(--ink-500);">No completed deliveries recorded yet.</p>
  </div>
<?php else: ?>
  <div class="cc-table-wrap">
    <table class="cc-table">
      <thead>
        <tr>
          <th>Customer</th>
          <th>Phone</th>
          <th>Delivery Address</th>
          <th>Status</th>
          <th>Order Date</th>
          <th>Delivered At</th>
          <th>Grand Total</th>
          <th>Payment</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $order):
          $orderDetailsStmt = $pdo->prepare("SELECT payment_method FROM orders WHERE id = ?");
          $orderDetailsStmt->execute([$order['order_id']]);
          $orderDetails = $orderDetailsStmt->fetch(PDO::FETCH_ASSOC);

          $paymentMethod = strtolower($orderDetails['payment_method'] ?? '');
          $statusRaw = strtolower($order['status']);
          $isPaid = false;

          if ($statusRaw === 'cancelled') {
              $isPaid = false;
          } elseif ($paymentMethod === 'cod') {
              $isPaid = ($statusRaw === 'delivered');
          } elseif ($paymentMethod === 'upi' || $paymentMethod === 'card') {
              $isPaid = true;
          }
        ?>
          <tr>
            <td style="font-weight:600;color:var(--ink-900);"><?= htmlspecialchars($order['customer_name']) ?></td>
            <td><?= htmlspecialchars($order['customer_phone']) ?></td>
            <td style="max-width:260px;"><?= htmlspecialchars($order['delivery_address']) ?></td>
            <td><?= cc_status_badge($order['status']) ?></td>
            <td><?= date('d M Y H:i', strtotime($order['order_date'])) ?></td>
            <td><?= $order['delivery_date'] ? date('d M Y H:i', strtotime($order['delivery_date'])) : '—' ?></td>
            <td style="font-weight:600;color:var(--ink-900);">₹<?= number_format((float)$order['grand_total'], 2) ?></td>
            <td><?= cc_status_badge($isPaid ? 'Paid' : 'Unpaid') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<div style="margin-top:24px;">
  <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Back to Overview</a>
</div>

<?php cc_portal_close('../'); ?>
