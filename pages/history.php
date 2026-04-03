<?php
/* ============================================================
   pages/history.php
   PURPOSE: Show user's full subscription history
   ============================================================ */

require_once '../includes/config.php';
requireLogin();

// ---------- Flash success message (after payment) ----------
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

// ---------- Fetch all subscriptions for the current user ----------
// JOIN with plans table to get plan name and price
$stmt = $pdo->prepare("
    SELECT
        s.*,
        p.name  AS plan_name,
        p.price AS plan_price
    FROM subscriptions s
    JOIN plans p ON s.plan_id = p.id
    WHERE s.user_id = ?
    ORDER BY s.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$subscriptions = $stmt->fetchAll();

// ---------- Count totals for stats ----------
$totalSubs   = count($subscriptions);
$activeSubs  = array_filter($subscriptions, fn($s) => $s['status'] === 'active');
$totalSpent  = array_sum(array_column($subscriptions, 'plan_price'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription History — SubscribeX</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="page-wrapper">

    <!-- Page Header -->
    <div class="page-header">
        <h1>My Subscriptions</h1>
        <div class="gold-line"></div>
        <p>Track all your past and current subscription activity.</p>
    </div>

    <!-- Flash success message after payment -->
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success"><?= e($flashSuccess) ?></div>
    <?php endif; ?>

    <!-- ========== STATS ROW ========== -->
    <div class="stats-row">

        <div class="stat-card">
            <div class="stat-label">Total Subscriptions</div>
            <div class="stat-value"><?= $totalSubs ?></div>
            <div class="stat-sub">all time</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Active Now</div>
            <div class="stat-value"><?= count($activeSubs) ?></div>
            <div class="stat-sub">currently running</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Total Spent</div>
            <div class="stat-value">$<?= number_format($totalSpent, 0) ?></div>
            <div class="stat-sub">across all plans</div>
        </div>

    </div>
    <!-- ========== END STATS ROW ========== -->

    <!-- ========== SUBSCRIPTIONS TABLE ========== -->
    <?php if (empty($subscriptions)): ?>
        <!-- No subscriptions yet -->
        <div class="alert alert-info">
            You haven't subscribed to any plan yet.
            <a href="plans.php" class="text-gold">Browse plans →</a>
        </div>

    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Plan</th>
                        <th>Price</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscriptions as $i => $sub): ?>
                        <tr>
                            <!-- Row Number -->
                            <td><?= $i + 1 ?></td>

                            <!-- Plan Name -->
                            <td style="color:var(--text-primary); font-weight:500;">
                                <?= e($sub['plan_name']) ?>
                            </td>

                            <!-- Plan Price -->
                            <td class="text-gold">$<?= number_format($sub['plan_price'], 2) ?></td>

                            <!-- Start Date -->
                            <td><?= date('M d, Y', strtotime($sub['start_date'])) ?></td>

                            <!-- End Date -->
                            <td><?= date('M d, Y', strtotime($sub['end_date'])) ?></td>

                            <!-- Status Badge -->
                            <td>
                                <span class="badge badge-<?= $sub['status'] ?>">
                                    <?= ucfirst($sub['status']) ?>
                                </span>
                            </td>

                            <!-- Action: only active subs can be cancelled -->
                            <td>
                                <?php if ($sub['status'] === 'active'): ?>
                                    <a
                                        href="cancel.php?id=<?= $sub['id'] ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Are you sure you want to cancel this subscription?')"
                                    >
                                        Cancel
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:0.8rem;">—</span>
                                <?php endif; ?>
                            </td>

                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <!-- ========== END TABLE ========== -->

        <!-- Browse more plans button -->
        <div class="mt-3">
            <a href="plans.php" class="btn btn-outline">
                + Subscribe to a New Plan
            </a>
        </div>

    <?php endif; ?>

</div>

<footer class="footer">
    &copy; <?= date('Y') ?> <span>SubscribeX</span> — Eugene Mote Ndasah
</footer>

</body>
</html>
