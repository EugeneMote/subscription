<?php
/* ============================================================
   includes/config.php
   PURPOSE: Database connection settings and global helpers
   Student: EUGENE MOTE NDASAH - Subscription Platform
   ============================================================ */

// ---------- Start PHP session (needed for login state) ----------
session_start();

// ---------- Database Credentials ----------
// Change these values to match your local or remote MySQL setup
define('DB_HOST', 'localhost');
define('DB_NAME', 'subscription_platform');
define('DB_USER', 'root');
define('DB_PASS', '');  // Change this to your MySQL password

// ---------- Establish PDO Database Connection ----------
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Show errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Return arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                   // Real prepared statements
        ]
    );
} catch (PDOException $e) {
    // If connection fails, show a friendly error (don't expose credentials)
    die('<div style="font-family:sans-serif;padding:40px;color:#E05252;background:#0A0A0F;">
        <h2>Database Connection Failed</h2>
        <p>' . htmlspecialchars($e->getMessage()) . '</p>
        <p>Please check your database settings in <code>includes/config.php</code></p>
    </div>');
}

// ---------- Helper: Redirect to a URL ----------
function redirect($url) {
    header("Location: $url");
    exit();
}

// ---------- Helper: Check if user is logged in ----------
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// ---------- Helper: Require login (redirect if not) ----------
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('../index.php');  // Send back to login page
    }
}

// ---------- Helper: Sanitize output to prevent XSS ----------
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// ---------- Helper: Get current logged-in user from DB ----------
function getCurrentUser($pdo) {
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// ---------- Helper: Get user's active subscription ----------
function getActiveSubscription($pdo, $userId) {
    $stmt = $pdo->prepare("
        SELECT s.*, p.name AS plan_name, p.price, p.features
        FROM subscriptions s
        JOIN plans p ON s.plan_id = p.id
        WHERE s.user_id = ? AND s.status = 'active'
        ORDER BY s.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

// ---------- Helper: Get initials from full name (for avatar) ----------
function getInitials($name) {
    $parts = explode(' ', trim($name));
    $initials = '';
    foreach ($parts as $part) {
        $initials .= strtoupper($part[0]);
    }
    return substr($initials, 0, 2); // Max 2 letters
}

// ---------- App Name Constant ----------
define('APP_NAME', 'SubscribeX');
?>
