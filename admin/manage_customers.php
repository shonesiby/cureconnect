<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

if (isset($_GET['toggle_id'])) {
    $custId = intval($_GET['toggle_id']);

    $stmt = $pdo->prepare("SELECT is_active FROM customers WHERE id = ?");
    $stmt->execute([$custId]);
    $customer = $stmt->fetch();

    if ($customer) {
        $newState = $customer['is_active'] ? 0 : 1;
        $stmt = $pdo->prepare("UPDATE customers SET is_active = ? WHERE id = ?");
        $stmt->execute([$newState, $custId]);

        $statusMsg = "Customer ID $custId has been " . ($newState ? "activated" : "suspended") . ".";
    }
}

$customers = $pdo->query("SELECT id, name, email, is_active FROM customers ORDER BY id ASC")->fetchAll();

cc_portal_open(
    'admin',
    'customers',
    'Manage Customers',
    'Customer Accounts',
    'Review registered patients and toggle account suspension or activation status.',
    'Patient Directory',
    '../'
);
?>

<div class="cc-section-head">
  <h2>Registered Customers (<?= count($customers) ?>)</h2>
  <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
</div>

<?php if (isset($statusMsg)): ?>
  <div class="cc-alert cc-alert-success"><i class="fas fa-circle-check"></i><span><?= htmlspecialchars($statusMsg) ?></span></div>
<?php endif; ?>

<div class="cc-table-wrap">
  <table class="cc-table">
    <thead>
      <tr>
        <th>Name</th>
        <th>Email</th>
        <th>Status</th>
        <th>Account Access</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td style="font-weight:600;color:var(--ink-900);"><?= htmlspecialchars($c['name']) ?></td>
          <td><?= htmlspecialchars($c['email']) ?></td>
          <td><?= cc_status_badge($c['is_active'] ? 'Active' : 'Suspended') ?></td>
          <td>
            <a href="?toggle_id=<?= $c['id'] ?>"
               class="cc-btn cc-btn-sm <?= $c['is_active'] ? 'cc-btn-danger' : 'cc-btn-azure' ?>"
               onclick="return confirm('Change account status for customer ID <?= $c['id'] ?>?')">
              <?= $c['is_active'] ? 'Suspend' : 'Activate' ?>
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php cc_portal_close('../'); ?>
