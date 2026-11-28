<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$stmt = $pdo->query("
    SELECT
        o.id AS order_id,
        o.status,
        o.order_date,
        c.name AS customer_name,
        CONCAT_WS(', ', a.house_name, a.street, a.city, a.pincode, a.district) AS customer_address,
        cr.name AS courier_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    LEFT JOIN address a ON c.id = a.customer_id
    LEFT JOIN couriers cr ON o.courier_id = cr.id
    ORDER BY o.order_date DESC
");

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

cc_portal_open(
    'admin',
    'deliveries',
    'Delivery Status Overview',
    'Delivery Status Tracker',
    'Monitor live fulfillment statuses, delivery destinations, and assigned courier coverage.',
    'Dispatch Overview',
    '../'
);
?>

<div class="cc-section-head">
  <h2>All Order Deliveries (<?= count($orders) ?>)</h2>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
    <a href="assign_courier.php" class="btn-pill btn-pill-dark">
      <span>Assign Courier</span>
      <span class="btn-circle"><?= cc_arrow_svg() ?></span>
    </a>
  </div>
</div>

<?php if (empty($orders)): ?>
  <div class="cc-card-soft" style="text-align:center;padding:42px;">
    <p style="margin:0;color:var(--ink-500);">No orders available.</p>
  </div>
<?php else: ?>
  <div class="cc-table-wrap">
    <table class="cc-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Order ID</th>
          <th>Status</th>
          <th>Customer</th>
          <th>Address</th>
          <th>Courier</th>
          <th>Order Date</th>
        </tr>
      </thead>
      <tbody>
        <?php $index = 1; foreach ($orders as $o): ?>
          <tr>
            <td><?= $index++ ?></td>
            <td style="font-weight:600;color:var(--ink-900);">#<?= (int)$o['order_id'] ?></td>
            <td><?= cc_status_badge($o['status']) ?></td>
            <td><?= htmlspecialchars($o['customer_name']) ?></td>
            <td style="max-width:260px;"><?= htmlspecialchars($o['customer_address'] ?: 'No address on file') ?></td>
            <td>
              <?= $o['courier_name']
                  ? '<span class="cc-badge cc-badge-info">' . htmlspecialchars($o['courier_name']) . '</span>'
                  : '<span class="cc-badge cc-badge-danger">Not Assigned</span>' ?>
            </td>
            <td><?= htmlspecialchars($o['order_date']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php cc_portal_close('../'); ?>
