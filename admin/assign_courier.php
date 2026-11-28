<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = $_POST['order_id'] ?? '';
    $courierId = $_POST['courier_id'] ?? '';

    if ($orderId && $courierId) {
        $checkStmt = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
        $checkStmt->execute([$orderId]);
        $status = strtolower($checkStmt->fetchColumn());

        if ($status === 'cancelled') {
            $message = "Cannot assign courier to a cancelled order.";
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare("UPDATE orders SET courier_id = ? WHERE id = ?");
            $stmt->execute([$courierId, $orderId]);
            $message = "Courier #$courierId assigned to Order #$orderId.";
            $messageType = 'success';
        }
    } else {
        $message = "Please select both an order and a courier.";
        $messageType = 'error';
    }
}

$orders = $pdo->query("
    SELECT o.id, o.order_date, c.name AS customer_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    WHERE o.courier_id IS NULL AND LOWER(o.status) != 'cancelled'
    ORDER BY o.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$couriers = $pdo->query("
    SELECT id, name, district
    FROM couriers
    WHERE status = 'active'
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

cc_portal_open(
    'admin',
    'couriers',
    'Assign Courier',
    'Assign Courier to Order',
    'Inspect patient delivery details and dispatch an active regional courier.',
    'Dispatch Assignment',
    '../',
    ['../assets/css/admin/assign_courier.css']
);
?>

<div class="assign-wrap">
  <div class="cc-card">
    <?php if (!empty($message)): ?>
      <div class="cc-alert <?= $messageType === 'error' ? 'cc-alert-error' : 'cc-alert-success' ?>">
        <i class="fas <?= $messageType === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>"></i>
        <span><?= htmlspecialchars($message) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="cc-form-group">
        <label for="order_id" class="cc-label">Select Unassigned Order</label>
        <select name="order_id" id="order_id" class="cc-select" required>
          <option value="">-- Select Order --</option>
          <?php foreach ($orders as $o): ?>
            <option value="<?= $o['id'] ?>">
              Order #<?= $o['id'] ?> — <?= htmlspecialchars($o['customer_name']) ?> (<?= date('d M Y', strtotime($o['order_date'])) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div id="customer-info" class="customer-preview-box">
        <em>Select an order above to preview patient delivery details.</em>
      </div>

      <div class="cc-form-group" style="margin-top:18px;">
        <label for="courier_id" class="cc-label">Select Active Courier</label>
        <select name="courier_id" id="courier_id" class="cc-select" required>
          <option value="">-- Select Courier --</option>
          <?php foreach ($couriers as $c): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['district']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="assign-actions">
        <a href="manage_couriers.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
        <button type="submit" class="btn-pill btn-pill-dark">
          <span>Assign Courier</span>
          <span class="btn-circle"><?= cc_arrow_svg() ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<?php cc_portal_close('../', ['../assets/js/assign_courier.js']); ?>
