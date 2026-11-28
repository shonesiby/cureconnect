<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

$customerId = $_SESSION['user_id'];
$searchQuery = $_GET['search'] ?? '';
$selectedCategory = $_GET['category'] ?? '';

$stmt = $pdo->prepare("
    SELECT id, used_at FROM prescriptions
    WHERE customer_id = ? AND status = 'approved'
    ORDER BY uploaded_at DESC LIMIT 1
");
$stmt->execute([$customerId]);
$prescriptionData = $stmt->fetch(PDO::FETCH_ASSOC);

$approvedPrescriptionId = $prescriptionData['id'] ?? null;
$prescriptionUsed = !empty($prescriptionData['used_at']);

$approvedRequests = [];
if ($approvedPrescriptionId && !$prescriptionUsed) {
    $stmt = $pdo->prepare("SELECT medicine_id, quantity FROM prescription_requests WHERE prescription_id = ?");
    $stmt->execute([$approvedPrescriptionId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $req) {
        $approvedRequests[$req['medicine_id']] = $req['quantity'];
    }
}

$allCategories = $pdo->query("SELECT DISTINCT category FROM medicines ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);

$whereClauses = [];
$params = [];

if (!empty($searchQuery)) {
    $whereClauses[] = "name LIKE ?";
    $params[] = '%' . $searchQuery . '%';
}
if (!empty($selectedCategory)) {
    $whereClauses[] = "category = ?";
    $params[] = $selectedCategory;
}

$whereSQL = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

$stmt = $pdo->prepare("
    SELECT id, name, price, requires_prescription, category, image
    FROM medicines
    $whereSQL
    ORDER BY name ASC
");
$stmt->execute($params);
$medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);

cc_portal_open(
    'customer',
    'catalog',
    'Medicine Catalog',
    'Medicine & Wellness Catalog',
    'Search verified pharmacy products. Prescription-only medicines unlock automatically once your pharmacist approves an upload.',
    'Pharmacy Storefront',
    '../',
    ['../assets/css/customer/catalog.css']
);
?>

<form method="GET" class="cc-filter-bar">
  <input type="text" name="search" class="cc-input cc-input-pill" placeholder="Search medicine name..." value="<?= htmlspecialchars($searchQuery) ?>">
  <select name="category" class="cc-select">
    <option value="">All Categories</option>
    <?php foreach ($allCategories as $cat): ?>
      <option value="<?= htmlspecialchars($cat) ?>" <?= $cat === $selectedCategory ? 'selected' : '' ?>>
        <?= htmlspecialchars($cat) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="cc-btn cc-btn-primary">
    <i class="fas fa-magnifying-glass"></i> Filter
  </button>
  <?php if ($searchQuery || $selectedCategory): ?>
    <a href="catalog.php" class="cc-btn cc-btn-secondary">Clear</a>
  <?php endif; ?>
  <a href="cart.php" class="cc-btn cc-btn-azure" style="margin-left:auto;">
    <i class="fas fa-bag-shopping"></i> View Cart
  </a>
</form>

<?php if ($approvedPrescriptionId && !$prescriptionUsed): ?>
  <div class="cc-alert cc-alert-info">
    <i class="fas fa-circle-check"></i>
    <span>Approved Prescription #<?= htmlspecialchars((string)$approvedPrescriptionId) ?> is active. Eligible Rx medicines can be added directly to your cart.</span>
  </div>
<?php endif; ?>

<?php if (empty($medicines)): ?>
  <div class="cc-card-soft" style="text-align:center;padding:48px 24px;">
    <p style="margin:0 0 14px;color:var(--ink-500);">No medicines matched your search criteria.</p>
    <a href="catalog.php" class="cc-btn cc-btn-secondary">Show All Medicines</a>
  </div>
<?php else: ?>
  <div class="catalog-grid">
    <?php foreach ($medicines as $med):
      $rxRequired = (bool)$med['requires_prescription'];
      $approvedQty = $approvedRequests[$med['id']] ?? 0;
      $canAdd = !$rxRequired || ($approvedPrescriptionId && !$prescriptionUsed && $approvedQty > 0);

      $imageFile = $med['image'] ?? '';
      $imageRelative = 'uploads/medicines/' . $imageFile;
      $imageWebPath = '../' . $imageRelative;
      $imageDiskPath = __DIR__ . '/../' . $imageRelative;
    ?>
      <article class="catalog-card" onclick="window.location.href='medicine_view.php?id=<?= $med['id'] ?>'">
        <div class="catalog-image">
          <?php if (!empty($imageFile) && is_file($imageDiskPath)): ?>
            <img src="<?= htmlspecialchars($imageWebPath) ?>" alt="<?= htmlspecialchars($med['name']) ?>">
          <?php else: ?>
            <span class="no-image"><i class="fas fa-pills"></i></span>
          <?php endif; ?>
        </div>

        <div class="catalog-meta">
          <span class="catalog-category"><?= htmlspecialchars($med['category'] ?: 'General') ?></span>
          <?php if ($rxRequired): ?>
            <span class="cc-badge cc-badge-warning">Rx Required</span>
          <?php else: ?>
            <span class="cc-badge cc-badge-success">OTC</span>
          <?php endif; ?>
        </div>

        <h3><?= htmlspecialchars($med['name']) ?></h3>
        <p class="price">₹<?= number_format($med['price'], 2) ?></p>

        <div class="actions" onclick="event.stopPropagation();">
          <?php if ($canAdd): ?>
            <form method="POST" action="cart.php" class="catalog-add-form">
              <input type="number" name="quantity" class="cc-input catalog-qty-input" value="1" min="1" max="<?= $rxRequired ? $approvedQty : 100 ?>" required>
              <input type="hidden" name="medicine_id" value="<?= $med['id'] ?>">
              <button type="submit" class="cc-btn cc-btn-primary cc-btn-sm" style="flex:1;">
                <i class="fas fa-plus"></i> Add to Cart
              </button>
            </form>
          <?php else: ?>
            <a href="upload_prescription.php" class="cc-btn cc-btn-secondary cc-btn-sm" style="width:100%;">
              <i class="fas fa-file-upload"></i> Upload Prescription
            </a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div style="margin-top:28px;">
  <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Back to Overview</a>
</div>

<?php cc_portal_close('../'); ?>
