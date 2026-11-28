<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id) {
    die('Pharmacist ID is missing.');
}


$stmt = $pdo->prepare("SELECT * FROM pharmacists WHERE id = ?");
$stmt->execute([$id]);
$pharma = $stmt->fetch();

if (!$pharma) {
    die('Pharmacist not found.');
}


$deleteStmt = $pdo->prepare("DELETE FROM pharmacists WHERE id = ?");
$deleteStmt->execute([$id]);

header("Location: manage_pharmacists.php");
exit;