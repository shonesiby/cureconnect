<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

function getCount($pdo, $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM `$table`");
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

try {
    $qtyStmt = $pdo->query("
        SELECT COALESCE(SUM(oi.quantity), 0) AS total_qty
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        WHERE o.status = 'Delivered'
    ");
    $totalQtySold = (int)$qtyStmt->fetchColumn();
} catch (PDOException $e) {
    $totalQtySold = 0;
}

$stats = [
    'Pharmacists' => getCount($pdo, 'pharmacists'),
    'Customers'   => getCount($pdo, 'customers'),
    'Couriers'    => getCount($pdo, 'couriers'),
    'Medicines'   => getCount($pdo, 'medicines'),
    'Orders'      => getCount($pdo, 'orders'),
    'Units Sold'  => $totalQtySold
];

cc_portal_open(
    'admin',
    'dashboard',
    'Admin Dashboard',
    'Pharmacy Operations Hub',
    'Full administrative oversight across inventory, clinical staff, courier fleets, customer accounts, and sales analytics.',
    'Admin Control Center',
    '../'
);
?>

<div class="cc-stat-grid">
  <?php foreach ($stats as $label => $value): ?>
    <div class="cc-stat-card">
      <div class="cc-stat-label"><?= htmlspecialchars($label) ?></div>
      <div class="cc-stat-value"><?= htmlspecialchars((string)$value) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="cc-section-head">
  <h2>Management Modules</h2>
  <a href="sales_report.php" class="btn-pill btn-pill-dark">
    <span>View Sales Report</span>
    <span class="btn-circle"><?= cc_arrow_svg() ?></span>
  </a>
</div>

<div class="cc-grid-auto">
  <a href="manage_medicines.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-capsules"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Manage Products</h3>
      <p class="cc-action-desc">Add medicines, edit descriptions, adjust stock levels, and set Rx flags.</p>
    </div>
    <span class="cc-action-link">Open Inventory <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="manage_orders.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-receipt"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Manage Orders</h3>
      <p class="cc-action-desc">Review customer orders, payment status, and update fulfillment milestones.</p>
    </div>
    <span class="cc-action-link">View Orders <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="manage_pharmacists.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-user-doctor"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Manage Pharmacists</h3>
      <p class="cc-action-desc">Onboard licensed pharmacists, update branch details, or remove records.</p>
    </div>
    <span class="cc-action-link">Manage Staff <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="manage_customers.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-users"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Manage Customers</h3>
      <p class="cc-action-desc">Monitor patient registrations and activate or suspend account access.</p>
    </div>
    <span class="cc-action-link">View Customers <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="manage_couriers.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-truck"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Manage Couriers</h3>
      <p class="cc-action-desc">Assign orders to active regional couriers and track pending dispatches.</p>
    </div>
    <span class="cc-action-link">Courier Console <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="view_deliveries.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-route"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Delivery Tracker</h3>
      <p class="cc-action-desc">Inspect live courier assignment and address status across every order.</p>
    </div>
    <span class="cc-action-link">Track Deliveries <i class="fas fa-arrow-right"></i></span>
  </a>

  <a href="sales_report.php" class="cc-action-card">
    <div>
      <div class="cc-action-icon"><i class="fas fa-chart-column"></i></div>
      <h3 class="cc-action-title" style="margin-top:14px;">Sales Analytics</h3>
      <p class="cc-action-desc">Filter delivered revenue by date, view charts, and export PDF reports.</p>
    </div>
    <span class="cc-action-link">Open Reports <i class="fas fa-arrow-right"></i></span>
  </a>
</div>

<?php cc_portal_close('../'); ?>
