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
        CONCAT_WS(', ', a.house_name, a.street, a.city, a.pincode, a.district) AS delivery_address,
        o.payment_method
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN address a ON c.id = a.customer_id
    WHERE o.courier_id = ? AND o.status != 'delivered'
    ORDER BY o.order_date DESC
");
$stmt->execute([$courierId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

cc_portal_open(
    'courier',
    'deliveries',
    'Assigned Deliveries',
    'Assigned Deliveries',
    'Manage pending and in-transit medicine packages assigned to your route.',
    'Active Dispatch',
    '../'
);
?>

<?php if (empty($orders)): ?>
  <div class="cc-card-soft" style="text-align:center;padding:48px 24px;">
    <p style="margin:0 0 16px;color:var(--ink-500);">No active deliveries assigned yet.</p>
    <a href="delivery_history.php" class="cc-btn cc-btn-secondary">View Delivery History</a>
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
          <th>Grand Total</th>
          <th>Payment</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $order):
          $paymentMethod = strtolower($order['payment_method'] ?? '');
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
            <td style="font-weight:600;color:var(--ink-900);">₹<?= number_format((float)$order['grand_total'], 2) ?></td>
            <td><?= cc_status_badge($isPaid ? 'Paid' : 'Unpaid') ?></td>
            <td>
              <?php if ($statusRaw !== 'delivered'): ?>
                <a href="update_status.php?order_id=<?= $order['order_id'] ?>" class="cc-btn cc-btn-primary cc-btn-sm">
                  Update
                </a>
              <?php else: ?>
                <span class="cc-badge cc-badge-success">Finalized</span>
              <?php endif; ?>
            </td>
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
