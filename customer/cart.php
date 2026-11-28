<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

$customerId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['medicine_id'], $_POST['quantity'])) {
    $medicineId = intval($_POST['medicine_id']);
    $quantity   = max(1, intval($_POST['quantity']));

    $stmt = $pdo->prepare("SELECT id FROM cart_items WHERE customer_id = ? AND medicine_id = ?");
    $stmt->execute([$customerId, $medicineId]);
    $existingId = $stmt->fetchColumn();

    if ($existingId) {
        $stmt = $pdo->prepare("UPDATE cart_items SET quantity = quantity + ? WHERE id = ?");
        $stmt->execute([$quantity, $existingId]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO cart_items (customer_id, medicine_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$customerId, $medicineId, $quantity]);
    }

    header("Location: cart.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quantity'], $_POST['quantities'])) {
    foreach ($_POST['quantities'] as $cartItemId => $qty) {
        $qty = max(1, intval($qty));
        $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE id = ? AND customer_id = ?");
        $stmt->execute([$qty, $cartItemId, $customerId]);
    }
    header("Location: cart.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT ci.id AS cart_item_id, ci.quantity, ci.medicine_id,
           m.name, m.price, m.requires_prescription, m.image
    FROM cart_items ci
    JOIN medicines m ON ci.medicine_id = m.id
    WHERE ci.customer_id = ?
");
$stmt->execute([$customerId]);
$cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT id, used_at FROM prescriptions
    WHERE customer_id = ? AND status = 'approved'
    ORDER BY uploaded_at DESC LIMIT 1
");
$stmt->execute([$customerId]);
$prescriptionData = $stmt->fetch(PDO::FETCH_ASSOC);

$approvedPrescriptionId = $prescriptionData['id'] ?? null;
$prescriptionUsed       = !empty($prescriptionData['used_at']);

$approvedRequests = [];
if ($approvedPrescriptionId && !$prescriptionUsed) {
    $stmt = $pdo->prepare("SELECT medicine_id, quantity FROM prescription_requests WHERE prescription_id = ?");
    $stmt->execute([$approvedPrescriptionId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $req) {
        $approvedRequests[$req['medicine_id']] = $req['quantity'];
    }
}

$restrictedItems = [];
$total = 0;

foreach ($cartItems as &$item) {
    $requestedQty = $approvedRequests[$item['medicine_id']] ?? 0;
    $rxRequired   = (bool)$item['requires_prescription'];

    $item['rxApproved'] = (!$rxRequired) || ($requestedQty > 0 && $item['quantity'] <= $requestedQty);
    if (!$item['rxApproved']) {
        $restrictedItems[] = $item['name'];
    }

    $total += $item['price'] * $item['quantity'];
}
unset($item);

$canCheckout = !empty($cartItems) && empty($restrictedItems);

cc_portal_open(
    'customer',
    'cart',
    'Your Cart',
    'Your Medicine Cart',
    'Review quantities, confirm prescription approval status, and view transparent fee totals before checkout.',
    'Shopping Bag',
    '../',
    ['../assets/css/customer/cart.css']
);
?>

<?php if (empty($cartItems)): ?>
  <div class="cc-card-soft" style="text-align:center;padding:48px 24px;">
    <div style="font-size:38px;color:var(--sky-500);margin-bottom:12px;"><i class="fas fa-bag-shopping"></i></div>
    <h3 style="margin:0 0 8px;font-family:var(--font-display);">Your cart is currently empty</h3>
    <p style="margin:0 0 22px;color:var(--ink-500);">Browse our verified medicine catalog to add items to your cart.</p>
    <a href="catalog.php" class="btn-pill btn-pill-dark">
      <span>Browse Medicines</span>
      <span class="btn-circle"><?= cc_arrow_svg() ?></span>
    </a>
  </div>
<?php else: ?>

  <?php if (!empty($restrictedItems)): ?>
    <div class="cc-alert cc-alert-error">
      <i class="fas fa-triangle-exclamation"></i>
      <span>
        Prescription approval required for: <strong><?= implode(', ', array_map('htmlspecialchars', $restrictedItems)) ?></strong>.
        <a href="upload_prescription.php" style="font-weight:700;text-decoration:underline;margin-left:6px;">Upload Prescription</a>
      </span>
    </div>
  <?php endif; ?>

  <?php
    $platformFee   = round($total * 0.05, 2);
    $courierCharge = 50.00;
    $grandTotal    = $total + $platformFee + $courierCharge;
  ?>

  <div class="cart-layout">
    <div>
      <form method="POST">
        <div class="cc-table-wrap">
          <table class="cc-table">
            <thead>
              <tr>
                <th>Product</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Subtotal</th>
                <th>Prescription</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($cartItems as $item):
                $imageFile   = $item['image'] ?? '';
                $imagePath   = __DIR__ . '/../uploads/medicines/' . $imageFile;
                $imageWebURL = '../uploads/medicines/' . $imageFile;
              ?>
                <tr>
                  <td>
                    <div class="cart-product-cell">
                      <div class="cart-thumb">
                        <?php if (!empty($imageFile) && is_file($imagePath)): ?>
                          <img src="<?= htmlspecialchars($imageWebURL) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                        <?php else: ?>
                          <i class="fas fa-pills" style="color:var(--sky-400);"></i>
                        <?php endif; ?>
                      </div>
                      <a href="medicine_view.php?id=<?= $item['medicine_id'] ?>" style="font-weight:600;color:var(--ink-900);">
                        <?= htmlspecialchars($item['name']) ?>
                      </a>
                    </div>
                  </td>
                  <td>₹<?= number_format($item['price'], 2) ?></td>
                  <td>
                    <input type="number" class="cc-input cart-qty-input" name="quantities[<?= $item['cart_item_id'] ?>]" value="<?= $item['quantity'] ?>" min="1">
                  </td>
                  <td style="font-weight:600;color:var(--ink-900);">₹<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                  <td>
                    <?php if (!$item['requires_prescription']): ?>
                      <?= cc_status_badge('OTC') ?>
                    <?php else: ?>
                      <?= $item['rxApproved'] ? cc_status_badge('approved') : cc_status_badge('rejected') ?>
                    <?php endif; ?>
                  </td>
                  <td>
                    <a href="remove_from_cart.php?id=<?= $item['cart_item_id'] ?>" class="cc-btn cc-btn-danger cc-btn-sm" onclick="return confirm('Remove this item from cart?')">
                      <i class="fas fa-trash-can"></i>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="cart-table-actions">
          <a href="catalog.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Continue Shopping</a>
          <button type="submit" name="update_quantity" class="cc-btn cc-btn-azure">
            <i class="fas fa-rotate"></i> Update Quantities
          </button>
        </div>
      </form>
    </div>

    <aside class="cc-card cart-summary-card">
      <h3>Order Summary</h3>
      <div class="summary-rows">
        <div class="summary-row"><span>Products Total</span><span>₹<?= number_format($total, 2) ?></span></div>
        <div class="summary-row"><span>Platform Fee (5%)</span><span>₹<?= number_format($platformFee, 2) ?></span></div>
        <div class="summary-row"><span>Courier Charge</span><span>₹<?= number_format($courierCharge, 2) ?></span></div>
        <div class="summary-row total"><span>Grand Total</span><span>₹<?= number_format($grandTotal, 2) ?></span></div>
      </div>

      <?php if ($canCheckout): ?>
        <form method="POST" action="checkout.php" style="margin-top:20px;">
          <button type="submit" class="btn-pill btn-pill-dark" style="width:100%;justify-content:space-between;">
            <span>Purchase Now</span>
            <span class="btn-circle"><?= cc_arrow_svg() ?></span>
          </button>
        </form>
      <?php else: ?>
        <div class="cc-alert cc-alert-info" style="margin-top:16px;margin-bottom:0;">
          <i class="fas fa-lock"></i>
          <span>Checkout unlocks once all Rx items are approved.</span>
        </div>
      <?php endif; ?>

      <div style="margin-top:14px;text-align:center;">
        <a href="upload_prescription.php" class="cc-btn cc-btn-secondary" style="width:100%;">
          <i class="fas fa-file-upload"></i> Upload Prescription
        </a>
      </div>
    </aside>
  </div>
<?php endif; ?>

<?php if ($approvedPrescriptionId && !$prescriptionUsed && !empty($approvedRequests)): ?>
  <div class="approved-rx-section">
    <div class="cc-section-head">
      <h3>Approved Prescription Medicines</h3>
      <span class="cc-badge cc-badge-success">Prescription #<?= htmlspecialchars((string)$approvedPrescriptionId) ?></span>
    </div>
    <div class="cc-table-wrap">
      <table class="cc-table">
        <thead>
          <tr><th>Medicine</th><th>Approved Quantity</th><th>Quick Add</th></tr>
        </thead>
        <tbody>
          <?php
          $stmt = $pdo->prepare("SELECT id, name FROM medicines WHERE id IN (" . implode(',', array_keys($approvedRequests)) . ")");
          $stmt->execute();
          $medNames = [];
          foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
              $medNames[$row['id']] = $row['name'];
          }
          foreach ($approvedRequests as $medId => $qty): ?>
            <tr>
              <td style="font-weight:600;color:var(--ink-900);"><?= htmlspecialchars($medNames[$medId] ?? "Medicine #$medId") ?></td>
              <td><?= $qty ?> unit(s)</td>
              <td>
                <form method="POST" class="quick-add-form">
                  <input type="hidden" name="medicine_id" value="<?= $medId ?>">
                  <input type="number" name="quantity" class="cc-input cart-qty-input" value="1" min="1" max="<?= $qty ?>">
                  <button type="submit" class="cc-btn cc-btn-primary cc-btn-sm">Add to Cart</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php cc_portal_close('../'); ?>
