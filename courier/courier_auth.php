<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'courier') {
    echo "<p>Access denied. Courier only. <a href='../index.php'>Login</a></p>";
    exit;
}
?>