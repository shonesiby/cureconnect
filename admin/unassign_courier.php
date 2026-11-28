<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $orderId = intval($_POST['order_id']);
    $stmt = $pdo->prepare("UPDATE orders SET courier_id = NULL WHERE id = ?");
    $stmt->execute([$orderId]);
}

header("Location: manage_couriers.php");
exit;