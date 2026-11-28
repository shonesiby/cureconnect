<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ui.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

$customerId = $_SESSION['user_id'];
$prescriptionId = intval($_POST['prescription_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT filename, status, used_at
    FROM prescriptions
    WHERE id = ? AND customer_id = ?
");
$stmt->execute([$prescriptionId, $customerId]);
$prescription = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$prescription || strtolower($prescription['status']) !== 'pending' || $prescription['used_at']) {
    cc_portal_open('customer', 'rx_history', 'Delete Prescription', 'Cannot Delete Prescription', 'This prescription has already been processed or no longer exists.', 'Notice', '../');
    echo '<div class="cc-alert cc-alert-error"><i class="fas fa-circle-exclamation"></i><span>Prescription cannot be deleted. It may have already been processed or does not exist.</span></div>';
    echo '<a href="prescription_history.php" class="cc-btn cc-btn-secondary"><i class="fas fa-arrow-left"></i> Back to Prescription History</a>';
    cc_portal_close('../');
    exit;
}

$pdo->prepare("DELETE FROM prescription_requests WHERE prescription_id = ?")->execute([$prescriptionId]);
$pdo->prepare("DELETE FROM prescriptions WHERE id = ?")->execute([$prescriptionId]);

$filePath = __DIR__ . '/../uploads/prescriptions/' . $prescription['filename'];
if (file_exists($filePath)) {
    unlink($filePath);
}

header('Location: prescription_history.php?deleted=1');
exit;
