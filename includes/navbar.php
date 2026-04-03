<?php
/* ============================================================
   includes/navbar.php
   PURPOSE: Reusable navigation bar - included on every page
   ============================================================ */

// Get current user info for the nav (name, initials)
$currentUser = getCurrentUser($pdo);
$initials = $currentUser ? getInitials($currentUser['full_name']) : '?';

// Determine which page is active based on current file
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- ========== NAVIGATION BAR ========== -->
<nav class="navbar">

    <!-- Logo / Brand Name -->
    <a href="plans.php" class="logo">
        Subscribe<span>X</span>
    </a>

    <!-- Navigation Links -->
    <ul class="nav-links">
        <li>
            <a href="plans.php" class="<?= $currentPage === 'plans.php' ? 'active' : '' ?>">
                Plans
            </a>
        </li>
        <li>
            <a href="history.php" class="<?= $currentPage === 'history.php' ? 'active' : '' ?>">
                My Subscriptions
            </a>
        </li>
        <li>
            <a href="profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">
                Profile
            </a>
        </li>
        <li>
            <!-- Logout link - destroys session -->
            <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
        </li>
    </ul>

</nav>
<!-- ========== END NAVIGATION BAR ========== -->
