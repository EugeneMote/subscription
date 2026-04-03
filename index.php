<?php
/* ============================================================
   index.php  (LOGIN PAGE)
   PURPOSE: Allows users to log in to the platform
   Student: EUGENE MOTE NDASAH - Subscription Platform
   ============================================================ */

require_once 'includes/config.php';

// ---------- If already logged in, skip to plans page ----------
if (isLoggedIn()) {
    redirect('pages/plans.php');
}

// ---------- Handle Login Form Submission ----------
$error   = '';   // Will hold error messages
$success = '';   // Will hold success messages

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get and sanitize form inputs
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';

    // Basic validation: both fields required
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';

    } else {
        // Look up user by email in the database
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Verify password against hashed password in DB
        if ($user && password_verify($password, $user['password'])) {

            // ✅ Login successful — save user info in session
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];

            // Redirect to plans listing page
            redirect('pages/plans.php');

        } else {
            // ❌ Wrong email or password
            $error = 'Invalid email or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SubscribeX</title>
    <!-- Link our main CSS file -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- ========== LOGIN CONTAINER ========== -->
<div class="auth-container">
    <div class="auth-box">

        <!-- Logo / Title -->
        <div class="auth-logo">
            <h2>SubscribeX</h2>
            <p>Your premium subscription platform</p>
        </div>

        <!-- Page heading -->
        <h3 style="font-size:1.3rem; margin-bottom:1.5rem;">Welcome back</h3>

        <!-- Display error message if login failed -->
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- Display success message (e.g., after registration) -->
        <?php if (isset($_SESSION['flash_success'])): ?>
            <div class="alert alert-success"><?= e($_SESSION['flash_success']) ?></div>
            <?php unset($_SESSION['flash_success']); // Clear after showing ?>
        <?php endif; ?>

        <!-- ========== LOGIN FORM ========== -->
        <form method="POST" action="">

            <!-- Email Field -->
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

            <!-- Password Field -->
            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    placeholder="Enter your password"
                    required
                >
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn btn-primary btn-block mt-2">
                Sign In
            </button>

        </form>
        <!-- ========== END LOGIN FORM ========== -->

        <!-- Divider and registration link -->
        <hr class="section-divider">
        <p class="text-center text-muted" style="font-size:0.88rem;">
            Don't have an account?
            <a href="pages/register.php" class="text-gold">Create one</a>
        </p>

    </div>
</div>
<!-- ========== END LOGIN CONTAINER ========== -->

</body>
</html>
