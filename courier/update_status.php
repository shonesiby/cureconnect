<?php
require_once 'courier_auth.php';
require_once '../includes/config.php';
require_once '../includes/ui.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['order_id'])) {
    header('Location: deliveries.php');
    exit;
}

$orderId = intval($_GET['order_id'] ?? 0);
$courierId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT id, status FROM orders WHERE id = ? AND courier_id = ?");
$stmt->execute([$orderId, $courierId]);
$order = $stmt->fetch();

if (!$order) {
    cc_portal_open('courier', 'deliveries', 'Update Status', 'Order Not Found', 'The requested order is unavailable or not assigned to your account.', 'Dispatch Status', '../');
    echo '<div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span>Order not found or access denied.</span></div>';
    echo '<a href="deliveries.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Back to Deliveries</a>';
    cc_portal_close('../');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $newStatus = $_POST['status'];
    $allowedStatuses = ['pending', 'processing', 'shipped', 'delivered'];

    if (!in_array($newStatus, $allowedStatuses)) {
        $error = "Invalid status selected.";
    } else {
        if ($newStatus === 'delivered') {
            $stmt = $pdo->prepare("
                UPDATE orders
                SET status = ?, delivery_date = NOW()
                WHERE id = ? AND courier_id = ?
            ");
            $stmt->execute([$newStatus, $orderId, $courierId]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE orders
                SET status = ?
                WHERE id = ? AND courier_id = ?
            ");
            $stmt->execute([$newStatus, $orderId, $courierId]);
        }

        header('Location: deliveries.php');
        exit;
    }
}

cc_portal_open(
    'courier',
    'deliveries',
    'Update Delivery Status',
    'Update Order #' . $orderId,
    'Advance the live fulfillment milestone as the package moves toward the patient.',
    'Delivery Milestone',
    '../',
    ['../assets/css/courier/update_status.css']
);
?>

<div class="status-card-wrap">
  <div class="cc-card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
      <span style="font-size:14px;color:var(--ink-500);">Current Status</span>
      <?= cc_status_badge($order['status']) ?>
    </div>

    <?php if ($error): ?>
      <div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
    <?php endif; ?>

    <form method="POST">
      <div class="cc-form-group">
        <label for="status" class="cc-label">Choose New Status</label>
        <select name="status" id="status" class="cc-select" required>
          <?php
          $options = ['pending', 'processing', 'shipped', 'delivered'];
          foreach ($options as $s):
          ?>
            <option value="<?= $s ?>" <?= strtolower($order['status']) === $s ? 'selected' : '' ?>>
              <?= ucfirst($s) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="status-actions">
        <a href="deliveries.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
        <button type="submit" class="btn-pill btn-pill-dark">
          <span>Update Status</span>
          <span class="btn-circle"><?= cc_arrow_svg() ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<?php cc_portal_close('../'); ?>
