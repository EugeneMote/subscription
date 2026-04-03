<?php
/* ============================================================
   pages/subscribe.php
   PURPOSE: Subscribe to a plan — confirmation step before payment
   ============================================================ */

require_once '../includes/config.php';
requireLogin();

// ---------- Get the plan ID from the URL query string ----------
$planId = (int)($_GET['plan_id'] ?? 0);

if (!$planId) {
    // No plan selected — go back to plans page
    redirect('plans.php');
}

// ---------- Fetch the selected plan from the database ----------
$stmt = $pdo->prepare("SELECT * FROM plans WHERE id = ?");
$stmt->execute([$planId]);
$plan = $stmt->fetch();

// If plan doesn't exist, redirect
if (!$plan) {
    redirect('plans.php');
}

// Decode features JSON string into array
$features = json_decode($plan['features'], true) ?? [];

// ---------- Handle form submission ----------
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // User confirmed subscription — redirect to payment page
    // We store the chosen plan ID in session for the payment page to use
    $_SESSION['pending_plan_id'] = $planId;
    redirect('payment.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscribe to <?= e($plan['name']) ?> — SubscribeX</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="page-wrapper" style="max-width:700px;">

    <!-- Page Header -->
    <div class="page-header">
        <h1>Confirm Subscription</h1>
        <div class="gold-line"></div>
        <p>You're about to subscribe to the plan below.</p>
    </div>

    <!-- ========== PLAN SUMMARY CARD ========== -->
    <div class="card mb-2">

        <!-- Plan header row -->
        <div class="flex justify-between items-center">
            <div>
                <div class="plan-name"><?= e($plan['name']) ?> Plan</div>
                <p class="text-muted" style="font-size:0.88rem; margin-top:4px;">
                    Duration: <?= $plan['duration_days'] >= 365 ? '1 Year' : '1 Month' ?>
                </p>
            </div>
            <!-- Price -->
            <div class="plan-price">
                <sup>$</sup><?= number_format($plan['price'], 2) ?>
            </div>
        </div>

        <hr class="section-divider">

        <!-- Features included in this plan -->
        <p style="font-size:0.85rem; color:var(--text-muted); margin-bottom:0.8rem; text-transform:uppercase; letter-spacing:1px;">
            What's Included
        </p>
        <ul class="plan-features">
            <?php foreach ($features as $feature): ?>
                <li><?= e($feature) ?></li>
            <?php endforeach; ?>
        </ul>

        <hr class="section-divider">

        <!-- Total row -->
        <div class="flex justify-between items-center">
            <span class="text-muted">Total Due Today</span>
            <span style="font-size:1.4rem; font-weight:700; color:var(--gold);">
                $<?= number_format($plan['price'], 2) ?>
            </span>
        </div>

    </div>
    <!-- ========== END PLAN SUMMARY CARD ========== -->

    <!-- Confirmation form -->
    <form method="POST" action="">
        <!-- Confirm and go to payment -->
        <button type="submit" class="btn btn-primary btn-block">
            Proceed to Payment →
        </button>
    </form>

    <!-- Cancel link -->
    <p class="text-center text-muted mt-2" style="font-size:0.85rem;">
        <a href="plans.php" class="text-gold">← Back to Plans</a>
    </p>

</div>

<footer class="footer">
    &copy; <?= date('Y') ?> <span>SubscribeX</span> — Eugene Mote Ndasah
</footer>

</body>
</html>
