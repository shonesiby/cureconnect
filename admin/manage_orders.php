<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$statusMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId   = intval($_POST['order_id']);
    $newStatus = $_POST['new_status'];

    if (strtolower($newStatus) === 'cancelled') {
        $stmt = $pdo->prepare("UPDATE orders SET status = ?, cancelled_at = NOW() WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    }
    $stmt->execute([$newStatus, $orderId]);
    $statusMessage = "Order #{$orderId} status updated to '{$newStatus}'.";
}

$orders = $pdo->query("
    SELECT
        o.id, o.total, o.platform_fee, o.courier_charge, o.grand_total,
        o.status, o.cancelled_at, o.order_date, o.delivery_date, o.courier_id,
        o.payment_method, o.upi_id, o.card_last4,
        c.id AS customer_id, c.name AS customer_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    ORDER BY c.name ASC, o.order_date DESC
")->fetchAll(PDO::FETCH_ASSOC);

$itemsStmt = $pdo->prepare("
    SELECT oi.quantity, oi.price, m.name
    FROM order_items oi
    JOIN medicines m ON oi.medicine_id = m.id
    WHERE oi.order_id = ?
");

$groupedOrders = [];
foreach ($orders as $order) {
    $cid = $order['customer_id'];
    if (!isset($groupedOrders[$cid])) {
        $groupedOrders[$cid] = [
            'name' => $order['customer_name'],
            'orders' => []
        ];
    }
    $groupedOrders[$cid]['orders'][] = $order;
}

cc_portal_open(
    'admin',
    'orders',
    'Manage Orders',
    'Orders by Customer',
    'Inspect patient orders, payment receipts, itemized totals, and advance order statuses.',
    'Order Administration',
    '../',
    ['../assets/css/admin/manage_orders.css']
);
?>

<div class="cc-section-head">
  <h2>Customer Order Directory</h2>
  <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
</div>

<?php if ($statusMessage): ?>
  <div class="cc-alert cc-alert-success"><i class="fas fa-circle-check"></i><span><?= htmlspecialchars($statusMessage) ?></span></div>
<?php endif; ?>

<?php if (empty($groupedOrders)): ?>
  <div class="cc-card-soft" style="text-align:center;padding:42px;">
    <p style="margin:0;color:var(--ink-500);">No orders found.</p>
  </div>
<?php else: ?>
  <div class="cust-groups">
    <?php foreach ($groupedOrders as $custId => $data): ?>
      <section class="cc-card-soft cust-group-block">
        <div class="cust-group-header">
          <h3><?= htmlspecialchars($data['name']) ?></h3>
          <span class="cc-badge cc-badge-neutral">Customer ID #<?= $custId ?></span>
        </div>

        <div class="cust-orders-list">
          <?php foreach ($data['orders'] as $order): ?>
            <?php
            $itemsStmt->execute([$order['id']]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

            $paymentMethod = strtolower($order['payment_method'] ?? '');
            $statusRaw = strtolower($order['status']);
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
            ?>
            <article class="cc-card admin-order-card">
              <div class="admin-order-top">
                <div>
                  <h4>Order #<?= $order['id'] ?></h4>
                  <span class="order-time"><?= date('d M Y, H:i', strtotime($order['order_date'])) ?></span>
                  <?php if ($order['cancelled_at']): ?>
                    <span class="order-note-danger">Cancelled at <?= date('d M Y H:i', strtotime($order['cancelled_at'])) ?></span>
                  <?php elseif ($order['delivery_date']): ?>
                    <span class="order-note-success">Delivered at <?= date('d M Y H:i', strtotime($order['delivery_date'])) ?> &middot; Courier #<?= htmlspecialchars((string)$order['courier_id']) ?></span>
                  <?php endif; ?>
                </div>

                <div class="order-top-badges">
                  <?= cc_status_badge($order['status']) ?>
                  <?= cc_status_badge($isPaid ? 'Paid' : 'Unpaid') ?>
                  <span class="cc-badge cc-badge-neutral"><?= $paymentDetails ?></span>
                </div>
              </div>

              <?php if (!in_array(strtolower($order['status']), ['delivered', 'cancelled'])): ?>
                <form method="POST" class="order-status-form">
                  <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                  <label for="status<?= $order['id'] ?>" class="cc-label" style="margin-bottom:0;">Change Status:</label>
                  <select name="new_status" id="status<?= $order['id'] ?>" class="cc-select" style="width:auto;min-width:160px;">
                    <?php
                    $statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
                    foreach ($statuses as $status):
                    ?>
                      <option value="<?= $status ?>" <?= strtolower($order['status']) === strtolower($status) ? 'selected' : '' ?>>
                        <?= $status ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" name="update_status" class="cc-btn cc-btn-primary cc-btn-sm">Update</button>
                </form>
              <?php endif; ?>

              <?php if (!empty($items)): ?>
                <div class="cc-table-wrap" style="margin-top:14px;">
                  <table class="cc-table">
                    <thead>
                      <tr>
                        <th>Medicine</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Subtotal</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($items as $item): ?>
                        <?php $lineTotal = $item['quantity'] * $item['price']; ?>
                        <tr>
                          <td style="font-weight:600;color:var(--ink-900);"><?= htmlspecialchars($item['name']) ?></td>
                          <td><?= $item['quantity'] ?></td>
                          <td>₹<?= number_format($item['price'], 2) ?></td>
                          <td>₹<?= number_format($lineTotal, 2) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>

                <div class="order-balance-strip">
                  <span>Products: <strong>₹<?= number_format($order['total'], 2) ?></strong></span>
                  <span>Platform Fee: <strong>₹<?= number_format($order['platform_fee'], 2) ?></strong></span>
                  <span>Courier Charge: <strong>₹<?= number_format($order['courier_charge'], 2) ?></strong></span>
                  <span class="grand">Grand Total: <strong>₹<?= number_format($order['grand_total'], 2) ?></strong></span>
                </div>
              <?php else: ?>
                <p style="margin:12px 0 0;color:var(--ink-500);">No medicines found in this order.</p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php cc_portal_close('../'); ?>
