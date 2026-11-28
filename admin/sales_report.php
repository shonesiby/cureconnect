<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$startDate = $_GET['start_date'] ?? '';
$endDate   = $_GET['end_date'] ?? '';

$whereClause = '';
$params = [];

if ($startDate && $endDate) {
    $whereClause = "AND DATE(order_date) BETWEEN :start AND :end";
    $params[':start'] = $startDate;
    $params[':end']   = $endDate;
}

$stmt = $pdo->prepare("
    SELECT
        DATE(o.order_date) AS sale_date,
        m.name AS medicine_name,
        SUM(oi.quantity) AS total_qty,
        oi.price AS unit_price,
        SUM(oi.quantity * oi.price) AS total_amount
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN medicines m ON oi.medicine_id = m.id
    WHERE o.status = 'Delivered'
    $whereClause
    GROUP BY sale_date, medicine_name, oi.price
    ORDER BY sale_date DESC, medicine_name ASC
");
$stmt->execute($params);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

$summaryStmt = $pdo->prepare("
    SELECT
        DATE(order_date) AS sale_date,
        SUM(total) AS total_medicine_amount,
        SUM(platform_fee) AS total_platform_fee,
        SUM(courier_charge) AS total_courier_charge,
        SUM(grand_total) AS total_grand_total
    FROM orders
    WHERE status = 'Delivered'
    $whereClause
    GROUP BY sale_date
    ORDER BY sale_date DESC
");
$summaryStmt->execute($params);
$dailyFinancials = $summaryStmt->fetchAll(PDO::FETCH_ASSOC);

cc_portal_open(
    'admin',
    'sales',
    'Sales Report',
    'Pharmacy Sales Report',
    'Analyze delivered medicine volumes, fee revenues by date, and export clean PDF summaries.',
    'Financial Analytics',
    '../',
    [],
    true
);
?>

<form method="GET" class="cc-filter-bar">
  <label class="cc-label" style="margin-bottom:0;">Start Date</label>
  <input type="date" name="start_date" class="cc-input" value="<?= htmlspecialchars($startDate) ?>">
  <label class="cc-label" style="margin-bottom:0;">End Date</label>
  <input type="date" name="end_date" class="cc-input" value="<?= htmlspecialchars($endDate) ?>">
  <button type="submit" class="cc-btn cc-btn-primary"><i class="fas fa-filter"></i> Filter</button>
  <?php if ($startDate || $endDate): ?>
    <a href="sales_report.php" class="cc-btn cc-btn-secondary">Reset</a>
  <?php endif; ?>
  <a href="dashboard.php" class="cc-btn cc-btn-secondary" style="margin-left:auto;"><i class="fas fa-arrow-left"></i> Go Back</a>
</form>

<?php if ($sales): ?>
  <?php
  $totalQtySold = array_reduce($sales, fn($sum, $row) => $sum + (int)$row['total_qty'], 0);
  $summaryTotals = ['medicine' => 0, 'platform' => 0, 'courier' => 0, 'grand' => 0];
  foreach ($dailyFinancials as $f) {
      $summaryTotals['medicine'] += (float)($f['total_medicine_amount'] ?? 0);
      $summaryTotals['platform'] += (float)($f['total_platform_fee'] ?? 0);
      $summaryTotals['courier']  += (float)($f['total_courier_charge'] ?? 0);
      $summaryTotals['grand']    += (float)($f['total_grand_total'] ?? 0);
  }
  ?>

  <div class="cc-stat-grid">
    <div class="cc-stat-card">
      <div class="cc-stat-label">Total Units Sold</div>
      <div class="cc-stat-value"><?= $totalQtySold ?></div>
    </div>
    <div class="cc-stat-card">
      <div class="cc-stat-label">Product Revenue</div>
      <div class="cc-stat-value">₹<?= number_format($summaryTotals['medicine'], 2) ?></div>
    </div>
    <div class="cc-stat-card">
      <div class="cc-stat-label">Platform Fees</div>
      <div class="cc-stat-value">₹<?= number_format($summaryTotals['platform'], 2) ?></div>
    </div>
    <div class="cc-stat-card">
      <div class="cc-stat-label">Grand Total</div>
      <div class="cc-stat-value">₹<?= number_format($summaryTotals['grand'], 2) ?></div>
    </div>
  </div>

  <?php if ($startDate && $endDate): ?>
    <form method="POST" action="export_sales_pdf.php" style="margin-bottom:24px;display:flex;justify-content:flex-end;">
      <input type="hidden" name="start_date" value="<?= htmlspecialchars($startDate) ?>">
      <input type="hidden" name="end_date" value="<?= htmlspecialchars($endDate) ?>">
      <button type="submit" class="btn-pill btn-pill-dark">
        <span>Export PDF Report</span>
        <span class="btn-circle"><?= cc_arrow_svg() ?></span>
      </button>
    </form>
  <?php else: ?>
    <div class="cc-alert cc-alert-info">
      <i class="fas fa-circle-info"></i>
      <span>Select both Start Date and End Date to enable PDF report export.</span>
    </div>
  <?php endif; ?>

  <div class="cc-section-head">
    <h3>Medicine-Level Sales</h3>
  </div>
  <div class="cc-table-wrap" style="margin-bottom:32px;">
    <table class="cc-table">
      <thead>
        <tr>
          <th>Sale Date</th>
          <th>Product</th>
          <th>Quantity Sold</th>
          <th>Unit Price</th>
          <th>Total Amount</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($sales as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['sale_date']) ?></td>
            <td style="font-weight:600;color:var(--ink-900);"><?= htmlspecialchars($row['medicine_name']) ?></td>
            <td><?= (int)$row['total_qty'] ?></td>
            <td>₹<?= number_format((float)$row['unit_price'], 2) ?></td>
            <td style="font-weight:600;">₹<?= number_format((float)$row['total_amount'], 2) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="cc-section-head">
    <h3>Date-Wise Financial Summary</h3>
  </div>
  <div class="cc-table-wrap" style="margin-bottom:32px;">
    <table class="cc-table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Product Total</th>
          <th>Platform Fee</th>
          <th>Courier Charge</th>
          <th>Grand Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($dailyFinancials as $f): ?>
          <tr>
            <td><?= htmlspecialchars($f['sale_date']) ?></td>
            <td>₹<?= number_format((float)($f['total_medicine_amount'] ?? 0), 2) ?></td>
            <td>₹<?= number_format((float)($f['total_platform_fee'] ?? 0), 2) ?></td>
            <td>₹<?= number_format((float)($f['total_courier_charge'] ?? 0), 2) ?></td>
            <td style="font-weight:600;color:var(--ink-900);">₹<?= number_format((float)($f['total_grand_total'] ?? 0), 2) ?></td>
          </tr>
        <?php endforeach; ?>
        <tr style="background:var(--surface-soft);font-weight:700;">
          <td>Total</td>
          <td>₹<?= number_format($summaryTotals['medicine'], 2) ?></td>
          <td>₹<?= number_format($summaryTotals['platform'], 2) ?></td>
          <td>₹<?= number_format($summaryTotals['courier'], 2) ?></td>
          <td>₹<?= number_format($summaryTotals['grand'], 2) ?></td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="cc-card">
    <h3 style="margin:0 0 16px;font-family:var(--font-display);">Quantity Sold by Medicine</h3>
    <canvas id="salesChart" height="120"></canvas>
  </div>

  <script>
    const salesData = <?= json_encode($sales) ?>;
  </script>
<?php else: ?>
  <div class="cc-card-soft" style="text-align:center;padding:42px;">
    <p style="margin:0;color:var(--ink-500);">No delivered sales found for this date range.</p>
  </div>
<?php endif; ?>

<?php cc_portal_close('../', $sales ? ['../assets/js/sales_report.js'] : []); ?>
