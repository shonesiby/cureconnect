<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$editData = null;
$feedback = '';

if (isset($_GET['edit_id'])) {
    $editId = intval($_GET['edit_id']);
    $stmt = $pdo->prepare("SELECT * FROM medicines WHERE id = ?");
    $stmt->execute([$editId]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_medicine'])) {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $requiresPrescription = isset($_POST['requires_prescription']) ? 1 : 0;
    $description = $_POST['description'];
    $imageName = null;

    if (!empty($_FILES['med_image']['name'])) {
        $targetDir = __DIR__ . '/../uploads/medicines/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        $filename = uniqid() . "_" . basename($_FILES['med_image']['name']);
        $targetPath = $targetDir . $filename;

        if (move_uploaded_file($_FILES['med_image']['tmp_name'], $targetPath)) {
            $imageName = $filename;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO medicines (name, category, price, stock, requires_prescription, image, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $category, $price, $stock, $requiresPrescription, $imageName, $description]);
    $feedback = "Medicine '$name' added successfully.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_medicine'])) {
    $id = intval($_POST['medicine_id']);
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $requiresPrescription = isset($_POST['requires_prescription']) ? 1 : 0;
    $description = $_POST['description'];
    $imageName = $_POST['existing_image'];

    if (!empty($_FILES['med_image']['name'])) {
        $targetDir = __DIR__ . '/../uploads/medicines/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        $filename = uniqid() . "_" . basename($_FILES['med_image']['name']);
        $targetPath = $targetDir . $filename;

        if (move_uploaded_file($_FILES['med_image']['tmp_name'], $targetPath)) {
            $imageName = $filename;
        }
    }

    $stmt = $pdo->prepare("UPDATE medicines SET name = ?, category = ?, price = ?, stock = ?, requires_prescription = ?, image = ?, description = ? WHERE id = ?");
    $stmt->execute([$name, $category, $price, $stock, $requiresPrescription, $imageName, $description, $id]);
    $feedback = "Medicine '$name' updated successfully.";
    $editData = null;
}

if (isset($_POST['update_stock'])) {
    $id = intval($_POST['medicine_id']);
    $newStock = intval($_POST['new_stock']);
    $pdo->prepare("UPDATE medicines SET stock = ? WHERE id = ?")->execute([$newStock, $id]);
    $feedback = "Stock updated for medicine ID $id.";
}

if (isset($_GET['delete_id'])) {
    $delId = intval($_GET['delete_id']);
    $stmt = $pdo->prepare("SELECT image FROM medicines WHERE id = ?");
    $stmt->execute([$delId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && !empty($row['image'])) {
        $imagePath = __DIR__ . '/../uploads/medicines/' . $row['image'];
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
    }

    $pdo->prepare("DELETE FROM medicines WHERE id = ?")->execute([$delId]);
    $feedback = "Medicine ID $delId deleted.";
}

$medicines = $pdo->query("SELECT * FROM medicines ORDER BY id ASC")->fetchAll();

cc_portal_open(
    'admin',
    'medicines',
    'Manage Medicines',
    'Medicine Inventory',
    'Add new pharmacy products, manage pricing, update stock counts, and configure prescription rules.',
    'Product Catalog',
    '../',
    ['../assets/css/admin/manage_medicines.css']
);
?>

<div class="cc-section-head">
  <h2><?= $editData ? 'Edit Medicine #' . (int)$editData['id'] : 'Add New Medicine' ?></h2>
  <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
</div>

<?php if ($feedback): ?>
  <div class="cc-alert cc-alert-success"><i class="fas fa-circle-check"></i><span><?= htmlspecialchars($feedback) ?></span></div>
<?php endif; ?>

<div class="cc-card" style="margin-bottom:32px;">
  <form method="POST" enctype="multipart/form-data">
    <?php if ($editData): ?>
      <input type="hidden" name="update_medicine" value="1">
      <input type="hidden" name="medicine_id" value="<?= $editData['id'] ?>">
      <input type="hidden" name="existing_image" value="<?= htmlspecialchars($editData['image'] ?? '') ?>">
    <?php else: ?>
      <input type="hidden" name="add_medicine" value="1">
    <?php endif; ?>

    <div class="med-form-grid">
      <div class="cc-form-group">
        <label class="cc-label" for="name">Medicine Name</label>
        <input type="text" name="name" id="name" class="cc-input" required value="<?= htmlspecialchars($editData['name'] ?? '') ?>">
      </div>

      <div class="cc-form-group">
        <label class="cc-label" for="category">Category</label>
        <input type="text" name="category" id="category" class="cc-input" required value="<?= htmlspecialchars($editData['category'] ?? '') ?>">
      </div>

      <div class="cc-form-group">
        <label class="cc-label" for="price">Price (₹)</label>
        <input type="number" step="0.01" name="price" id="price" class="cc-input" required value="<?= htmlspecialchars((string)($editData['price'] ?? '')) ?>">
      </div>

      <div class="cc-form-group">
        <label class="cc-label" for="stock">Stock</label>
        <input type="number" name="stock" id="stock" class="cc-input" required value="<?= htmlspecialchars((string)($editData['stock'] ?? '')) ?>">
      </div>
    </div>

    <div class="med-form-grid-2">
      <div class="cc-form-group">
        <label class="cc-label" for="description">Description</label>
        <textarea name="description" id="description" rows="3" class="cc-textarea"><?= htmlspecialchars($editData['description'] ?? '') ?></textarea>
      </div>

      <div>
        <div class="cc-form-group">
          <label class="cc-label" for="med_image">Medicine Image</label>
          <input type="file" name="med_image" id="med_image" class="cc-input" accept="image/*">
          <?php if (!empty($editData['image'])): ?>
            <small style="color:var(--ink-500);display:block;margin-top:6px;">Current: <?= htmlspecialchars($editData['image']) ?></small>
          <?php endif; ?>
        </div>

        <label class="rx-check-pill">
          <input type="checkbox" name="requires_prescription" <?= isset($editData['requires_prescription']) && $editData['requires_prescription'] ? 'checked' : '' ?>>
          <span>Requires Pharmacist Prescription</span>
        </label>
      </div>
    </div>

    <div style="margin-top:18px;display:flex;gap:12px;justify-content:flex-end;flex-wrap:wrap;">
      <?php if ($editData): ?>
        <a href="manage_medicines.php" class="cc-btn cc-btn-secondary">Cancel Edit</a>
      <?php endif; ?>
      <button type="submit" class="btn-pill btn-pill-dark">
        <span><?= $editData ? 'Update Medicine' : 'Add Medicine' ?></span>
        <span class="btn-circle"><?= cc_arrow_svg() ?></span>
      </button>
    </div>
  </form>
</div>

<div class="cc-section-head">
  <h3>Current Inventory (<?= count($medicines) ?>)</h3>
</div>

<div class="cc-table-wrap">
  <table class="cc-table">
    <thead>
      <tr>
        <th>Image</th>
        <th>Name</th>
        <th>Category</th>
        <th>Price</th>
        <th>Stock</th>
        <th>Rx</th>
        <th>Description</th>
        <th>Adjust Stock</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($medicines as $med): ?>
        <tr>
          <td>
            <?php if ($med['image']): ?>
              <img src="../uploads/medicines/<?= htmlspecialchars($med['image']) ?>" alt="<?= htmlspecialchars($med['name']) ?>" class="inv-thumb">
            <?php else: ?>
              <span class="inv-no-img"><i class="fas fa-pills"></i></span>
            <?php endif; ?>
          </td>
          <td style="font-weight:600;color:var(--ink-900);"><?= htmlspecialchars($med['name']) ?></td>
          <td><span class="cc-badge cc-badge-neutral"><?= htmlspecialchars($med['category']) ?></span></td>
          <td style="font-weight:600;">₹<?= number_format($med['price'], 2) ?></td>
          <td><?= (int)$med['stock'] ?></td>
          <td><?= $med['requires_prescription'] ? cc_status_badge('Required') : cc_status_badge('OTC') ?></td>
          <td style="max-width:220px;font-size:13px;"><?= nl2br(htmlspecialchars($med['description'])) ?></td>
          <td>
            <form method="POST" class="stock-inline-form">
              <input type="hidden" name="medicine_id" value="<?= $med['id'] ?>">
              <input type="number" name="new_stock" class="cc-input stock-input" value="<?= $med['stock'] ?>" required>
              <button type="submit" name="update_stock" class="cc-btn cc-btn-azure cc-btn-sm">Save</button>
            </form>
          </td>
          <td>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <a href="manage_medicines.php?edit_id=<?= $med['id'] ?>" class="cc-btn cc-btn-secondary cc-btn-sm">Edit</a>
              <a href="manage_medicines.php?delete_id=<?= $med['id'] ?>" class="cc-btn cc-btn-danger cc-btn-sm" onclick="return confirm('Delete this medicine?')">Delete</a>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php cc_portal_close('../'); ?>
