<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$stmt = $pdo->query("SELECT * FROM pharmacists ORDER BY created_at DESC");
$pharmacists = $stmt->fetchAll();

cc_portal_open(
    'admin',
    'pharmacists',
    'Manage Pharmacists',
    'Pharmacist Directory',
    'Onboard, update, and manage licensed pharmacy staff accounts.',
    'Staff Administration',
    '../'
);
?>

<div class="cc-section-head">
  <h2>Registered Pharmacists (<?= count($pharmacists) ?>)</h2>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="dashboard.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
    <a href="add_pharmacist.php" class="btn-pill btn-pill-dark">
      <span>Add New Pharmacist</span>
      <span class="btn-circle"><?= cc_arrow_svg() ?></span>
    </a>
  </div>
</div>

<?php if (empty($pharmacists)): ?>
  <div class="cc-card-soft" style="text-align:center;padding:42px;">
    <p style="margin:0;color:var(--ink-500);">No pharmacists found.</p>
  </div>
<?php else: ?>
  <div class="cc-table-wrap">
    <table class="cc-table">
      <thead>
        <tr>
          <th>Username</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Branch / Address</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pharmacists as $pharma): ?>
          <tr>
            <td style="font-weight:600;color:var(--ink-900);"><?= htmlspecialchars($pharma['username']) ?></td>
            <td><?= htmlspecialchars($pharma['email']) ?></td>
            <td><?= htmlspecialchars($pharma['phone']) ?></td>
            <td><?= htmlspecialchars($pharma['address']) ?></td>
            <td>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="edit_pharmacist.php?id=<?= $pharma['id'] ?>" class="cc-btn cc-btn-secondary cc-btn-sm">Edit</a>
                <a href="delete_pharmacist.php?id=<?= $pharma['id'] ?>" class="cc-btn cc-btn-danger cc-btn-sm" onclick="return confirm('Delete this pharmacist?')">Delete</a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php cc_portal_close('../'); ?>
