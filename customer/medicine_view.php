<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

$customerId = $_SESSION['user_id'];
$medicineId = $_GET['id'] ?? null;

if (!$medicineId || !is_numeric($medicineId)) {
    header('Location: catalog.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, used_at FROM prescriptions
    WHERE customer_id = ? AND status = 'approved'
    ORDER BY uploaded_at DESC LIMIT 1
");
$stmt->execute([$customerId]);
$prescriptionData = $stmt->fetch(PDO::FETCH_ASSOC);

$approvedPrescriptionId = $prescriptionData['id'] ?? null;
$prescriptionUsed = !empty($prescriptionData['used_at']);

$approvedQty = 0;
if ($approvedPrescriptionId && !$prescriptionUsed) {
    $stmt = $pdo->prepare("SELECT quantity FROM prescription_requests WHERE prescription_id = ? AND medicine_id = ?");
    $stmt->execute([$approvedPrescriptionId, $medicineId]);
    $approvedQty = $stmt->fetchColumn() ?: 0;
}

$stmt = $pdo->prepare("SELECT id, name, price, requires_prescription, category, description, image FROM medicines WHERE id = ?");
$stmt->execute([$medicineId]);
$medicine = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$medicine) {
    header('Location: catalog.php');
    exit;
}

$rxRequired = (bool)$medicine['requires_prescription'];
$canAdd = !$rxRequired || ($approvedPrescriptionId && !$prescriptionUsed && $approvedQty > 0);

$imageFile = $medicine['image'] ?? '';
$imageRelative = 'uploads/medicines/' . $imageFile;
$imageWebPath = '../' . $imageRelative;
$imageDiskPath = __DIR__ . '/../' . $imageRelative;

cc_portal_open(
    'customer',
    'catalog',
    $medicine['name'],
    $medicine['name'],
    'Verified pharmacy product details, prescription eligibility, and instant cart ordering.',
    $medicine['category'] ?: 'Medicine Details',
    '../',
    ['../assets/css/customer/medicine_view.css']
);
?>

<?php if (!empty($_SESSION['cart_success'])): ?>
  <div class="cc-alert cc-alert-success">
    <i class="fas fa-circle-check"></i>
    <span><?= htmlspecialchars($_SESSION['cart_success']) ?></span>
  </div>
  <?php unset($_SESSION['cart_success']); ?>
<?php endif; ?>

<div class="product-detail-card">
  <div class="product-image-box">
    <?php if (!empty($imageFile) && is_file($imageDiskPath)): ?>
      <img src="<?= htmlspecialchars($imageWebPath) ?>" alt="<?= htmlspecialchars($medicine['name']) ?>">
    <?php else: ?>
      <div class="no-image"><i class="fas fa-pills"></i><span>No image available</span></div>
    <?php endif; ?>
  </div>

  <div class="product-info-box">
    <div class="product-badges">
      <span class="cc-tag-pill light"><?= htmlspecialchars($medicine['category'] ?: 'General') ?></span>
      <?php if ($rxRequired): ?>
        <span class="cc-badge cc-badge-warning">Prescription Required</span>
      <?php else: ?>
        <span class="cc-badge cc-badge-success">No Prescription Needed</span>
      <?php endif; ?>
    </div>

    <h2><?= htmlspecialchars($medicine['name']) ?></h2>
    <div class="product-price">₹<?= number_format($medicine['price'], 2) ?></div>

    <div class="product-desc">
      <h4>Description &amp; Guidance</h4>
      <p><?= nl2br(htmlspecialchars($medicine['description'] ?? 'No description available.')) ?></p>
    </div>

    <?php if ($canAdd): ?>
      <form method="POST" action="cart.php" class="add-cart-form">
        <div class="qty-wrap">
          <label for="qty" class="cc-label" style="margin-bottom:0;">Quantity</label>
          <input type="number" id="qty" name="quantity" class="cc-input" value="1" min="1" max="<?= $rxRequired ? $approvedQty : 100 ?>" required>
        </div>
        <input type="hidden" name="medicine_id" value="<?= $medicine['id'] ?>">
        <button type="submit" class="btn-pill btn-pill-dark">
          <span>Add to Cart</span>
          <span class="btn-circle"><?= cc_arrow_svg() ?></span>
        </button>
      </form>
    <?php else: ?>
      <div class="cc-alert cc-alert-error">
        <i class="fas fa-triangle-exclamation"></i>
        <span>
          <?= !$approvedPrescriptionId
              ? 'No approved prescription found on file.'
              : ($prescriptionUsed
                  ? 'Your latest prescription has already been used.'
                  : 'This medicine is not approved in your active prescription.') ?>
        </span>
      </div>
      <a href="upload_prescription.php" class="btn-pill btn-pill-azure">
        <span>Upload Prescription</span>
        <span class="btn-circle"><?= cc_arrow_svg() ?></span>
      </a>
    <?php endif; ?>
  </div>
</div>

<div style="margin-top:26px;display:flex;gap:12px;flex-wrap:wrap;">
  <a href="catalog.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Back to Catalog</a>
  <a href="cart.php" class="cc-btn cc-btn-azure"><i class="fas fa-bag-shopping"></i> View Cart</a>
</div>

<?php cc_portal_close('../'); ?>
