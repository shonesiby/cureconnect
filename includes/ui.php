<?php
/**
 * Shared UI Rendering Helpers for CureConnect
 * Provides unified brand emblem, navigation bar, status badges, and page shell.
 */

if (!function_exists('cc_brand_svg')) {
    function cc_brand_svg(string $class = ''): string
    {
        $cls = $class ? ' class="' . htmlspecialchars($class) . '"' : '';
        return '<svg' . $cls . ' viewBox="0 0 36 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
            . '<path d="M18 3C15.5 9.2 15.5 16.5 18 23.5C20.5 16.5 20.5 9.2 18 3Z" fill="currentColor"/>'
            . '<path d="M4.5 9.5C7.2 17.5 12.2 22.8 17.4 25.5C15.4 18.6 11.4 13.1 4.5 9.5Z" fill="currentColor" fill-opacity="0.88"/>'
            . '<path d="M31.5 9.5C24.6 13.1 20.6 18.6 18.6 25.5C23.8 22.8 28.8 17.5 31.5 9.5Z" fill="currentColor" fill-opacity="0.88"/>'
            . '<path d="M12.5 27.5C15.8 29 20.2 29 23.5 27.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>'
            . '</svg>';
    }
}

if (!function_exists('cc_arrow_svg')) {
    function cc_arrow_svg(): string
    {
        return '<svg width="15" height="15" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
            . '<path d="M3.5 8H12.5M12.5 8L8.5 4M12.5 8L8.5 12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'
            . '</svg>';
    }
}

if (!function_exists('cc_status_badge')) {
    function cc_status_badge(?string $status): string
    {
        $raw = strtolower(trim((string)$status));
        $label = $raw !== '' ? ucfirst($raw) : 'Unknown';

        $variant = match ($raw) {
            'approved', 'delivered', 'active', 'paid' => 'cc-badge-success',
            'pending', 'processing', 'awaiting' => 'cc-badge-warning',
            'shipped', 'in transit' => 'cc-badge-info',
            'rejected', 'cancelled', 'inactive', 'suspended', 'unpaid' => 'cc-badge-danger',
            default => 'cc-badge-neutral',
        };

        return '<span class="cc-badge ' . $variant . '">' . htmlspecialchars($label) . '</span>';
    }
}

if (!function_exists('cc_portal_nav_items')) {
    function cc_portal_nav_items(string $role): array
    {
        return match ($role) {
            'customer' => [
                'dashboard'     => ['label' => 'Overview', 'href' => 'dashboard.php'],
                'catalog'       => ['label' => 'Medicines', 'href' => 'catalog.php'],
                'cart'          => ['label' => 'Cart', 'href' => 'cart.php'],
                'upload_rx'     => ['label' => 'Upload Rx', 'href' => 'upload_prescription.php'],
                'rx_history'    => ['label' => 'Prescriptions', 'href' => 'prescription_history.php'],
                'orders'        => ['label' => 'Orders', 'href' => 'order_history.php'],
                'profile'       => ['label' => 'Profile', 'href' => 'manage_profile.php'],
            ],
            'admin' => [
                'dashboard'     => ['label' => 'Overview', 'href' => 'dashboard.php'],
                'medicines'     => ['label' => 'Medicines', 'href' => 'manage_medicines.php'],
                'orders'        => ['label' => 'Orders', 'href' => 'manage_orders.php'],
                'pharmacists'   => ['label' => 'Pharmacists', 'href' => 'manage_pharmacists.php'],
                'customers'     => ['label' => 'Customers', 'href' => 'manage_customers.php'],
                'couriers'      => ['label' => 'Couriers', 'href' => 'manage_couriers.php'],
                'deliveries'    => ['label' => 'Deliveries', 'href' => 'view_deliveries.php'],
                'sales'         => ['label' => 'Sales', 'href' => 'sales_report.php'],
            ],
            'pharmacist' => [
                'dashboard'     => ['label' => 'Overview', 'href' => 'dashboard.php'],
                'manage_rx'     => ['label' => 'Pending Rx', 'href' => 'prescription_management.php'],
                'rx_history'    => ['label' => 'Review History', 'href' => 'prescription_history.php'],
            ],
            'courier' => [
                'dashboard'     => ['label' => 'Overview', 'href' => 'dashboard.php'],
                'deliveries'    => ['label' => 'Active Deliveries', 'href' => 'deliveries.php'],
                'history'       => ['label' => 'Delivery History', 'href' => 'delivery_history.php'],
            ],
            default => [],
        };
    }
}

if (!function_exists('cc_portal_open')) {
    function cc_portal_open(
        string $role,
        string $activeKey,
        string $pageTitle,
        string $heroTitle,
        string $heroSubtitle,
        string $tagLabel,
        string $basePath = '../',
        array $extraCss = [],
        bool $includeChartJs = false
    ): void {
        $navItems = cc_portal_nav_items($role);
        $username = $_SESSION['username'] ?? ucfirst($role);
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — CureConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath) ?>assets/css/theme.css">
    <?php foreach ($extraCss as $css): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($css) ?>">
    <?php endforeach; ?>
    <?php if ($includeChartJs): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <?php endif; ?>
</head>
<body>
<div class="cc-stage">
  <div class="cc-shell">
    <header class="cc-portal-hero">
      <div class="cc-topbar">
        <a href="dashboard.php" class="cc-brand">
          <?= cc_brand_svg() ?>
          <span>CureConnect</span>
        </a>

        <button type="button" class="cc-hamburger" data-nav-toggle="portal-nav" aria-label="Toggle navigation" aria-expanded="false">
          <i class="fas fa-bars"></i>
        </button>

        <nav class="cc-nav-pill" id="portal-nav" aria-label="Portal Navigation">
          <?php foreach ($navItems as $key => $item): ?>
            <a href="<?= htmlspecialchars($item['href']) ?>" class="<?= $activeKey === $key ? 'active' : '' ?>">
              <?= htmlspecialchars($item['label']) ?>
            </a>
          <?php endforeach; ?>
        </nav>

        <div class="cc-nav-actions">
          <a href="<?= htmlspecialchars($basePath) ?>includes/logout.php" class="btn-pill btn-pill-glass" title="Signed in as <?= htmlspecialchars($username) ?>">
            <span>Sign Out</span>
            <span class="btn-circle"><?= cc_arrow_svg() ?></span>
          </a>
        </div>
      </div>

      <div class="cc-portal-hero-inner">
        <div>
          <span class="cc-tag-pill"><?= htmlspecialchars($tagLabel) ?></span>
          <h1 class="cc-portal-title"><?= htmlspecialchars($heroTitle) ?></h1>
          <p class="cc-portal-subtitle"><?= htmlspecialchars($heroSubtitle) ?></p>
        </div>
        <div class="cc-tag-pill">
          <span>Signed in as <?= htmlspecialchars($username) ?></span>
        </div>
      </div>
    </header>
    <main class="cc-workspace">
        <?php
    }
}

if (!function_exists('cc_portal_close')) {
    function cc_portal_close(string $basePath = '../', array $extraJs = []): void
    {
        ?>
    </main>
    <footer class="cc-portal-footer">
      <div style="display:flex;align-items:center;gap:8px;">
        <span style="color:var(--sky-700);display:inline-flex;align-items:center;"><?= cc_brand_svg() ?></span>
        <span><strong>CureConnect</strong> — Smart Pharmacy &amp; Care Operations</span>
      </div>
      <div>&copy; <?= date('Y') ?> CureConnect. All rights reserved.</div>
    </footer>
  </div>
</div>
<script src="<?= htmlspecialchars($basePath) ?>assets/js/app.js"></script>
<?php foreach ($extraJs as $js): ?>
  <script src="<?= htmlspecialchars($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
        <?php
    }
}
