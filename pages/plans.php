<?php
/* ============================================================
   pages/plans.php
   PURPOSE: Display all available subscription plans
   ============================================================ */

require_once '../includes/config.php';
requireLogin(); // Must be logged in to see plans

// ---------- Fetch all plans from the database ----------
// Plans are stored with: id, name, price, duration_days, features (JSON), is_popular
$stmt = $pdo->query("SELECT * FROM plans ORDER BY price ASC");
$plans = $stmt->fetchAll();

// ---------- Get current user's active subscription ----------
$activeSub = getActiveSubscription($pdo, $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plans — SubscribeX</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<!-- Include the shared navigation bar -->
<?php require_once '../includes/navbar.php'; ?>

<!-- ========== MAIN CONTENT ========== -->
<div class="page-wrapper">

    <!-- Page Header -->
    <div class="page-header">
        <h1>Subscription Plans</h1>
        <div class="gold-line"></div>
        <p>Choose the plan that best fits your needs. Upgrade or cancel anytime.</p>
    </div>

    <!-- Show active subscription notice if user already subscribed -->
    <?php if ($activeSub): ?>
        <div class="alert alert-info">
            ✦ You are currently on the <strong><?= e($activeSub['plan_name']) ?></strong> plan,
            active until <strong><?= date('M d, Y', strtotime($activeSub['end_date'])) ?></strong>.
        </div>
    <?php endif; ?>

    <!-- ========== PLANS GRID ========== -->
    <div class="plans-grid">

        <?php foreach ($plans as $plan):
            // Decode the JSON features string into an array
            $features = json_decode($plan['features'], true) ?? [];
            $isPopular = (bool)$plan['is_popular'];
        ?>

        <!-- Individual Plan Card -->
        <div class="plan-card <?= $isPopular ? 'featured' : '' ?>">

            <!-- "Most Popular" ribbon badge -->
            <?php if ($isPopular): ?>
                <div class="plan-badge">Popular</div>
            <?php endif; ?>

            <!-- Plan Name -->
            <div class="plan-name"><?= e($plan['name']) ?></div>

            <!-- Plan Price Display -->
            <div class="plan-price mt-1">
                <sup>$</sup><?= number_format($plan['price'], 0) ?>
                <span>/ <?= $plan['duration_days'] >= 365 ? 'year' : 'month' ?></span>
            </div>

            <!-- List of features for this plan -->
            <ul class="plan-features">
                <?php foreach ($features as $feature): ?>
                    <li><?= e($feature) ?></li>
                <?php endforeach; ?>
            </ul>

            <!-- Subscribe Button — goes to subscribe.php with plan ID -->
            <a
                href="subscribe.php?plan_id=<?= $plan['id'] ?>"
                class="btn btn-primary btn-block"
            >
                <?= $activeSub && $activeSub['plan_id'] == $plan['id'] ? 'Current Plan' : 'Get Started' ?>
            </a>

        </div>

        <?php endforeach; ?>

        <!-- If no plans exist in DB yet, show a placeholder -->
        <?php if (empty($plans)): ?>
            <div class="alert alert-info" style="grid-column:1/-1;">
                No plans available yet. Please check back later.
            </div>
        <?php endif; ?>

    </div>
    <!-- ========== END PLANS GRID ========== -->

</div>
<!-- ========== END MAIN CONTENT ========== -->

<!-- Footer -->
<footer class="footer">
    &copy; <?= date('Y') ?> <span>SubscribeX</span> — Eugene Mote Ndasah
</footer>

</body>
</html>
