<?php
/* ============================================================
   logout.php
   PURPOSE: Destroy the session and log the user out
   ============================================================ */

session_start();

// Destroy ALL session data
session_unset();     // Clear all session variables
session_destroy();   // Destroy the session itself

// Redirect back to the login page
header("Location: index.php");
exit();
