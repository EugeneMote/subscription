<?php
/* ============================================================
   pages/register.php
   PURPOSE: New user registration form
   ============================================================ */

require_once '../includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) redirect('plans.php');

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Collect & trim form values
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email']     ?? '');
    $password = $_POST['password']       ?? '';
    $confirm  = $_POST['confirm']        ?? '';

    // ---------- Validation ----------
    if (empty($fullName) || empty($email) || empty($password)) {
        $error = 'All fields are required.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';

    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';

    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';

    } else {
        // Check if email is already registered
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = 'This email is already registered. Please log in.';
        } else {
            // ✅ Hash password securely before saving
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user into the database
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, email, password, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$fullName, $email, $hashedPassword]);

            // Set a success flash message and redirect to login
            $_SESSION['flash_success'] = 'Account created! You can now log in.';
            redirect('../index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account — SubscribeX</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-box">

        <div class="auth-logo">
            <h2>SubscribeX</h2>
            <p>Create your free account</p>
        </div>

        <h3 style="font-size:1.3rem; margin-bottom:1.5rem;">Get Started</h3>

        <!-- Error message -->
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- ========== REGISTRATION FORM ========== -->
        <form method="POST" action="">

            <!-- Full Name -->
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    class="form-control"
                    placeholder="Eugene Mote Ndasah"
                    value="<?= e($_POST['full_name'] ?? '') ?>"
                    required
                >
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    placeholder="you@example.com"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    required
                >
            </div>

            <!-- Password -->
            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    placeholder="Minimum 6 characters"
                    required
                >
            </div>

            <!-- Confirm Password -->
            <div class="form-group">
                <label for="confirm">Confirm Password</label>
                <input
                    type="password"
                    id="confirm"
                    name="confirm"
                    class="form-control"
                    placeholder="Repeat your password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-block mt-2">
                Create Account
            </button>

        </form>
        <!-- ========== END REGISTRATION FORM ========== -->

        <hr class="section-divider">
        <p class="text-center text-muted" style="font-size:0.88rem;">
            Already have an account?
            <a href="../index.php" class="text-gold">Sign in</a>
        </p>

    </div>
</div>

</body>
</html>
