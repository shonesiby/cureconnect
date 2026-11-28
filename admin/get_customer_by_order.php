<?php
require_once __DIR__ . '/../includes/config.php';

$orderId = $_GET['order_id'] ?? '';
if (!$orderId) {
    echo json_encode(['error' => 'Missing order ID']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT c.name, c.email, c.phone, a.house_name, a.street, a.city, a.pincode, a.district
    FROM orders o
    INNER JOIN customers c ON o.customer_id = c.id
    LEFT JOIN address a ON c.id = a.customer_id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode($customer ?: ['error' => 'Customer not found']);