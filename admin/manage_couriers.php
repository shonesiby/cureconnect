<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$message = '';

if (isset($_GET['delete'])) {
    $courierId = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM couriers WHERE id = ?");
    $stmt->execute([$courierId]);
    $message = "Courier deleted.";
}

$couriers = $pdo->query("SELECT * FROM couriers ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

$pendingOrders = $pdo->query("
    SELECT
        o.id AS order_id,
        o.status AS order_status,
        o.order_date,
        o.delivery_date,
        cr.id AS courier_id,
        cr.name AS courier_name,
        cr.email,
        cr.phone,
        cr.district,
        cr.status AS courier_status
    FROM orders o
    INNER JOIN couriers cr ON o.courier_id = cr.id
    WHERE o.delivery_date IS NULL
    ORDER BY o.id ASC
")->fetchAll(PDO::FETCH_ASSOC);

$deliveredOrders = $pdo->query("
    SELECT
        o.id AS order_id,
        o.status AS order_status,
        o.order_date,
        o.delivery_date,
        cr.id AS courier_id,
        cr.name AS courier_name,
        cr.email,
        cr.phone,
        cr.district,
        cr.status AS courier_status
    FROM orders o
    INNER JOIN couriers cr ON o.courier_id = cr.id
    WHERE o.delivery_date IS NOT NULL
    ORDER BY o.delivery_date DESC
")->fetchAll(PDO::FETCH_ASSOC);

cc_portal_open(
    'admin',
    'couriers',
    'Courier Management',
    'Courier & Dispatch Console',
    'Manage regional courier partners, assign orders, and audit pending or completed deliveries.',
    'Logistics Fleet',
    '../'
);
?>

<div class="cc-section-head">
  <h2>Courier Fleet (<?= count($couriers) ?>)</h2>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
    <a href="assign_courier.php" class="cc-btn cc-btn-azure"><i class="fas fa-user-check"></i> Assign Courier</a>
    <a href="add_courier.php" class="btn-pill btn-pill-dark">
      <span>Add New Courier</span>
      <span class="btn-circle"><?= cc_arrow_svg() ?></span>
    </a>
  </div>
</div>

<?php if (!empty($message)): ?>
  <div class="cc-alert cc-alert-success"><i class="fas fa-circle-check"></i><span><?= htmlspecialchars($message) ?></span></div>
<?php endif; ?>

<?php if (!empty($couriers)): ?>
  <div class="cc-table-wrap" style="margin-bottom:32px;">
    <table class="cc-table">
      <thead>
        <tr>
          <th>Name</th><th>Email</th><th>Phone</th><th>District</th><th>Status</th><th>Created</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($couriers as $c): ?>
          <tr>
            <td style="font-weight:600;color:var(--ink-900);"><?= htmlspecialchars($c['name']) ?></td>
            <td><?= htmlspecialchars($c['email']) ?></td>
            <td><?= htmlspecialchars($c['phone']) ?></td>
            <td><?= htmlspecialchars($c['district']) ?></td>
            <td><?= cc_status_badge($c['status']) ?></td>
            <td><?= htmlspecialchars($c['created_at']) ?></td>
            <td>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="edit_courier.php?id=<?= $c['id'] ?>" class="cc-btn cc-btn-secondary cc-btn-sm">Edit</a>
                <a href="?delete=<?= $c['id'] ?>" class="cc-btn cc-btn-danger cc-btn-sm" onclick="return confirm('Delete this courier?')">Delete</a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
  <div class="cc-card-soft" style="margin-bottom:28px;"><p style="margin:0;color:var(--ink-500);">No couriers found.</p></div>
<?php endif; ?>

<div class="cc-section-head">
  <h3>Pending Deliveries (<?= count($pendingOrders) ?>)</h3>
</div>
<?php if (!empty($pendingOrders)): ?>
  <div class="cc-table-wrap" style="margin-bottom:32px;">
    <table class="cc-table">
      <thead>
        <tr>
          <th>Courier</th><th>Email</th><th>Phone</th><th>District</th><th>Courier Status</th><th>Order Date</th><th>Order Status</th><th>Unassign</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pendingOrders as $o): ?>
          <tr>
            <td style="font-weight:600;color:var(--ink-900);"><?= htmlspecialchars($o['courier_name']) ?></td>
            <td><?= htmlspecialchars($o['email']) ?></td>
            <td><?= htmlspecialchars($o['phone']) ?></td>
            <td><?= htmlspecialchars($o['district']) ?></td>
            <td><?= cc_status_badge($o['courier_status']) ?></td>
            <td><?= htmlspecialchars($o['order_date']) ?></td>
            <td><?= cc_status_badge($o['order_status']) ?></td>
            <td>
              <form method="POST" action="unassign_courier.php" onsubmit="return confirm('Unassign this order?')">
                <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                <button type="submit" class="cc-btn cc-btn-danger cc-btn-sm">Unassign</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
  <div class="cc-card-soft" style="margin-bottom:28px;"><p style="margin:0;color:var(--ink-500);">No pending deliveries.</p></div>
<?php endif; ?>

<div class="cc-section-head">
  <h3>Delivered Orders (<?= count($deliveredOrders) ?>)</h3>
</div>
<?php if (!empty($deliveredOrders)): ?>
  <div class="cc-table-wrap">
    <table class="cc-table">
      <thead>
        <tr>
          <th>Courier</th><th>Email</th><th>Phone</th><th>District</th><th>Courier Status</th><th>Order Date</th><th>Delivery Date</th><th>Order Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($deliveredOrders as $o): ?>
          <tr>
            <td style="font-weight:600;color:var(--ink-900);"><?= htmlspecialchars($o['courier_name']) ?></td>
            <td><?= htmlspecialchars($o['email']) ?></td>
            <td><?= htmlspecialchars($o['phone']) ?></td>
            <td><?= htmlspecialchars($o['district']) ?></td>
            <td><?= cc_status_badge($o['courier_status']) ?></td>
            <td><?= htmlspecialchars($o['order_date']) ?></td>
            <td><?= htmlspecialchars($o['delivery_date']) ?></td>
            <td><?= cc_status_badge($o['order_status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
  <div class="cc-card-soft"><p style="margin:0;color:var(--ink-500);">No delivered orders yet.</p></div>
<?php endif; ?>

<?php cc_portal_close('../'); ?>
