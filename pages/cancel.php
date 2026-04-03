<?php
/* ============================================================
   pages/cancel.php
   PURPOSE: Cancel a user's active subscription
   ============================================================ */

require_once '../includes/config.php';
requireLogin();

// Get subscription ID from URL
$subId = (int)($_GET['id'] ?? 0);

if ($subId) {
    // Only cancel subscriptions that belong to the current user
    // and are still active (security check!)
    $stmt = $pdo->prepare("
        UPDATE subscriptions
        SET status = 'expired'
        WHERE id = ? AND user_id = ? AND status = 'active'
    ");
    $stmt->execute([$subId, $_SESSION['user_id']]);

    $_SESSION['flash_success'] = 'Subscription cancelled successfully.';
}

redirect('history.php');
