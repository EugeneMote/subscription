<?php
/* ============================================================
   pages/payment.php
   PURPOSE: Payment form to complete the subscription
   ============================================================ */

require_once '../includes/config.php';
requireLogin();

// ---------- Ensure user came from subscribe page ----------
if (!isset($_SESSION['pending_plan_id'])) {
    redirect('plans.php');
}

$planId = (int)$_SESSION['pending_plan_id'];

// ---------- Load the plan details ----------
$stmt = $pdo->prepare("SELECT * FROM plans WHERE id = ?");
$stmt->execute([$planId]);
$plan = $stmt->fetch();

if (!$plan) {
    redirect('plans.php');
}

$error   = '';
$success = '';

// ---------- Handle Payment Form Submission ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Collect card details
    $cardName   = trim($_POST['card_name']   ?? '');
    $cardNumber = preg_replace('/\s+/', '', $_POST['card_number'] ?? ''); // Remove spaces
    $expiry     = trim($_POST['expiry']      ?? '');
    $cvv        = trim($_POST['cvv']         ?? '');

    // ---------- Payment Validation ----------
    if (empty($cardName) || empty($cardNumber) || empty($expiry) || empty($cvv)) {
        $error = 'Please fill in all payment fields.';

    } elseif (!preg_match('/^\d{16}$/', $cardNumber)) {
        $error = 'Card number must be 16 digits.';

    } elseif (!preg_match('/^\d{2}\/\d{2}$/', $expiry)) {
        $error = 'Expiry date must be in MM/YY format.';

    } elseif (!preg_match('/^\d{3,4}$/', $cvv)) {
        $error = 'CVV must be 3 or 4 digits.';

    } else {
        // ✅ Payment is "successful" (in real apps, integrate Stripe/PayPal here)

        // Calculate subscription start and end dates
        $startDate = date('Y-m-d');
        $endDate   = date('Y-m-d', strtotime("+{$plan['duration_days']} days"));

        // Deactivate any existing active subscription for this user
        $pdo->prepare("
            UPDATE subscriptions SET status = 'expired'
            WHERE user_id = ? AND status = 'active'
        ")->execute([$_SESSION['user_id']]);

        // Insert new active subscription record
        $stmt = $pdo->prepare("
            INSERT INTO subscriptions (user_id, plan_id, start_date, end_date, status, created_at)
            VALUES (?, ?, ?, ?, 'active', NOW())
        ");
        $stmt->execute([$_SESSION['user_id'], $planId, $startDate, $endDate]);

        // Insert payment record (simulated, last 4 digits only for security)
        $last4 = substr($cardNumber, -4);
        $stmt = $pdo->prepare("
            INSERT INTO payments (user_id, plan_id, amount, card_last4, status, created_at)
            VALUES (?, ?, ?, ?, 'completed', NOW())
        ");
        $stmt->execute([$_SESSION['user_id'], $planId, $plan['price'], $last4]);

        // Clear the pending plan from session
        unset($_SESSION['pending_plan_id']);

        // Set success flash message and redirect to history
        $_SESSION['flash_success'] = 'Payment successful! Your subscription is now active.';
        redirect('history.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment — SubscribeX</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="page-wrapper" style="max-width:700px;">

    <div class="page-header">
        <h1>Payment Details</h1>
        <div class="gold-line"></div>
        <p>Enter your card information to complete your subscription.</p>
    </div>

    <!-- Error Message -->
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- ========== VISUAL CARD PREVIEW ========== -->
    <div class="payment-card-visual">
        <div class="card-chip"></div>
        <div class="card-number" id="previewNumber">•••• •••• •••• ••••</div>
        <div class="card-meta">
            <div>
                <div class="card-meta-label">Card Holder</div>
                <div class="card-meta-value" id="previewName">YOUR NAME</div>
            </div>
            <div>
                <div class="card-meta-label">Expires</div>
                <div class="card-meta-value" id="previewExpiry">MM/YY</div>
            </div>
            <div>
                <div class="card-meta-label">Amount</div>
                <div class="card-meta-value text-gold">$<?= number_format($plan['price'], 2) ?></div>
            </div>
        </div>
    </div>
    <!-- ========== END CARD PREVIEW ========== -->

    <!-- ========== PAYMENT FORM ========== -->
    <div class="card">
        <form method="POST" action="">

            <!-- Cardholder Name -->
            <div class="form-group">
                <label for="card_name">Cardholder Name</label>
                <input
                    type="text"
                    id="card_name"
                    name="card_name"
                    class="form-control"
                    placeholder="Eugene Mote Ndasah"
                    oninput="document.getElementById('previewName').textContent = this.value.toUpperCase() || 'YOUR NAME'"
                    required
                >
            </div>

            <!-- Card Number -->
            <div class="form-group">
                <label for="card_number">Card Number</label>
                <input
                    type="text"
                    id="card_number"
                    name="card_number"
                    class="form-control"
                    placeholder="1234 5678 9012 3456"
                    maxlength="19"
                    oninput="formatCardNumber(this)"
                    required
                >
            </div>

            <!-- Expiry and CVV side by side -->
            <div class="flex gap-2">
                <div class="form-group" style="flex:1">
                    <label for="expiry">Expiry Date</label>
                    <input
                        type="text"
                        id="expiry"
                        name="expiry"
                        class="form-control"
                        placeholder="MM/YY"
                        maxlength="5"
                        oninput="formatExpiry(this)"
                        required
                    >
                </div>
                <div class="form-group" style="flex:1">
                    <label for="cvv">CVV</label>
                    <input
                        type="password"
                        id="cvv"
                        name="cvv"
                        class="form-control"
                        placeholder="•••"
                        maxlength="4"
                        required
                    >
                </div>
            </div>

            <!-- Summary line -->
            <div class="flex justify-between items-center mt-2 mb-2">
                <span class="text-muted">Subscribing to:</span>
                <span class="text-gold" style="font-weight:600;"><?= e($plan['name']) ?> — $<?= number_format($plan['price'], 2) ?></span>
            </div>

            <!-- Pay Button -->
            <button type="submit" class="btn btn-primary btn-block">
                🔒 Pay $<?= number_format($plan['price'], 2) ?> Securely
            </button>

        </form>
    </div>
    <!-- ========== END PAYMENT FORM ========== -->

    <p class="text-center text-muted mt-2" style="font-size:0.82rem;">
        🔒 Your payment information is encrypted and secure.
    </p>
    <p class="text-center mt-1">
        <a href="subscribe.php?plan_id=<?= $planId ?>" class="text-gold" style="font-size:0.85rem;">
            ← Back to Plan Details
        </a>
    </p>

</div>

<footer class="footer">
    &copy; <?= date('Y') ?> <span>SubscribeX</span> — Eugene Mote Ndasah
</footer>

<!-- ========== JAVASCRIPT: Real-time card formatting ========== -->
<script>
    /**
     * formatCardNumber()
     * Adds spaces every 4 digits as the user types
     * Also updates the visual card preview
     */
    function formatCardNumber(input) {
        // Remove all non-digit characters
        let val = input.value.replace(/\D/g, '');
        // Add space every 4 digits
        val = val.replace(/(\d{4})(?=\d)/g, '$1 ');
        input.value = val;
        // Update card preview (mask first 12 digits)
        let preview = val.replace(/\d(?=\d{4})/g, '•');
        document.getElementById('previewNumber').textContent = preview || '•••• •••• •••• ••••';
    }

    /**
     * formatExpiry()
     * Auto-inserts "/" after 2 digits for MM/YY format
     * Also updates the card preview
     */
    function formatExpiry(input) {
        let val = input.value.replace(/\D/g, '');
        if (val.length >= 2) val = val.slice(0,2) + '/' + val.slice(2,4);
        input.value = val;
        document.getElementById('previewExpiry').textContent = val || 'MM/YY';
    }
</script>

</body>
</html>
