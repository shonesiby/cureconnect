<?php
session_start();
if (!isset($_SESSION['suspended'])) {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/includes/ui.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Suspended — CureConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/theme.css">
    <link rel="stylesheet" href="assets/css/suspended.css">
</head>
<body>
<div class="suspended-stage">
    <div class="suspended-card">
        <div class="suspended-icon">
            <i class="fas fa-shield-halved"></i>
        </div>
        <span class="cc-tag-pill light">Account Status Notice</span>
        <h2>Your account has been suspended</h2>
        <p>Access to your CureConnect patient portal is currently paused. Please contact our care support desk if you believe this was done in error.</p>
        <div class="suspended-actions">
            <a href="mailto:support@cureconnect.com" class="cc-btn cc-btn-secondary">
                <i class="fas fa-envelope"></i> Contact Support
            </a>
            <a href="index.php" class="btn-pill btn-pill-dark">
                <span>Return to Home</span>
                <span class="btn-circle"><?= cc_arrow_svg() ?></span>
            </a>
        </div>
    </div>
</div>
</body>
</html>
