<?php
/* ============================================================
   pages/profile.php
   PURPOSE: View and edit user profile details
   ============================================================ */

require_once '../includes/config.php';
requireLogin();

// ---------- Load current user data ----------
$user    = getCurrentUser($pdo);
$activeSub = getActiveSubscription($pdo, $_SESSION['user_id']);

$error   = '';
$success = '';

// ---------- Handle Profile Update Form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // ---- Update Profile Info ----
    if ($_POST['action'] === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email']     ?? '');

        if (empty($fullName) || empty($email)) {
            $error = 'Name and email cannot be empty.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check email not taken by another user
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $_SESSION['user_id']]);
            if ($stmt->fetch()) {
                $error = 'That email is already used by another account.';
            } else {
                $pdo->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?")
                    ->execute([$fullName, $email, $_SESSION['user_id']]);
                $_SESSION['user_name'] = $fullName;
                $success = 'Profile updated successfully!';
                $user = getCurrentUser($pdo); // Refresh user data
            }
        }
    }

    // ---- Change Password ----
    elseif ($_POST['action'] === 'change_password') {
        $currentPw  = $_POST['current_password'] ?? '';
        $newPw      = $_POST['new_password']      ?? '';
        $confirmPw  = $_POST['confirm_password']  ?? '';

        if (!password_verify($currentPw, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($newPw) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($newPw !== $confirmPw) {
            $error = 'New passwords do not match.';
        } else {
            $hashed = password_hash($newPw, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                ->execute([$hashed, $_SESSION['user_id']]);
            $success = 'Password changed successfully!';
        }
    }
}

$initials = getInitials($user['full_name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile — SubscribeX</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="page-wrapper" style="max-width:800px;">

    <div class="page-header">
        <h1>My Profile</h1>
        <div class="gold-line"></div>
        <p>Manage your account information and preferences.</p>
    </div>

    <!-- Alerts -->
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <!-- ========== PROFILE HEADER CARD ========== -->
    <div class="card mb-2">
        <div class="flex items-center gap-2">

            <!-- Avatar with user initials -->
            <div class="avatar"><?= e($initials) ?></div>

            <div>
                <h2 style="font-size:1.4rem;"><?= e($user['full_name']) ?></h2>
                <p class="text-muted" style="font-size:0.88rem;"><?= e($user['email']) ?></p>
                <p class="text-muted" style="font-size:0.8rem; margin-top:4px;">
                    Member since <?= date('F Y', strtotime($user['created_at'])) ?>
                </p>
            </div>

        </div>

        <!-- Active subscription badge -->
        <?php if ($activeSub): ?>
            <hr class="section-divider">
            <div class="flex items-center gap-2">
                <span class="badge badge-active">Active</span>
                <span class="text-muted" style="font-size:0.88rem;">
                    <?= e($activeSub['plan_name']) ?> Plan —
                    Expires <?= date('M d, Y', strtotime($activeSub['end_date'])) ?>
                </span>
            </div>
        <?php else: ?>
            <hr class="section-divider">
            <p class="text-muted" style="font-size:0.85rem;">
                No active subscription.
                <a href="plans.php" class="text-gold">Browse plans →</a>
            </p>
        <?php endif; ?>

    </div>
    <!-- ========== END PROFILE HEADER CARD ========== -->

    <!-- ========== EDIT PROFILE FORM ========== -->
    <div class="card mb-2">
        <h3 style="font-size:1.1rem; margin-bottom:1.2rem;">Edit Profile</h3>

        <form method="POST" action="">
            <!-- Hidden action identifier -->
            <input type="hidden" name="action" value="update_profile">

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    class="form-control"
                    value="<?= e($user['full_name']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    value="<?= e($user['email']) ?>"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>
    <!-- ========== END EDIT FORM ========== -->

    <!-- ========== CHANGE PASSWORD FORM ========== -->
    <div class="card">
        <h3 style="font-size:1.1rem; margin-bottom:1.2rem;">Change Password</h3>

        <form method="POST" action="">
            <input type="hidden" name="action" value="change_password">

            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    class="form-control"
                    placeholder="Your current password"
                    required
                >
            </div>

            <div class="form-group">
                <label for="new_password">New Password</label>
                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    class="form-control"
                    placeholder="At least 6 characters"
                    required
                >
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    class="form-control"
                    placeholder="Repeat new password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-outline">Update Password</button>
        </form>
    </div>
    <!-- ========== END CHANGE PASSWORD ========== -->

</div>

<footer class="footer">
    &copy; <?= date('Y') ?> <span>SubscribeX</span> — Eugene Mote Ndasah
</footer>

</body>
</html>
