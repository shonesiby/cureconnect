<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

$customerId = $_SESSION['user_id'];

if (!isset($_GET['id'])) {
    echo "Item ID missing.";
    exit;
}

$cartItemId = intval($_GET['id']);

$stmt = $pdo->prepare("
    DELETE FROM cart_items 
    WHERE id = ? AND customer_id = ?
");
$stmt->execute([$cartItemId, $customerId]);

header("Location: cart.php");
exit;
?>