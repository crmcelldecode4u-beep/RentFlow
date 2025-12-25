<?php
/**
 * RentFlow - Authentication Middleware
 * 
 * Include this file at the top of protected pages to ensure user is logged in
 * 
 * @package RentFlow
 * @version 1.0.0
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['owner_id']) || empty($_SESSION['owner_id'])) {
    // User is not logged in, redirect to login page
    header('Location: ' . (defined('BASE_URL') ? BASE_URL : '../../') . 'modules/auth/login.php');
    exit;
}

// Optional: Check session timeout (30 minutes of inactivity)
$timeout_duration = 1800; // 30 minutes in seconds

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
    // Session expired
    session_unset();
    session_destroy();
    header('Location: ' . (defined('BASE_URL') ? BASE_URL : '../../') . 'modules/auth/login.php?timeout=1');
    exit;
}

// Update last activity time
$_SESSION['last_activity'] = time();

// Optional: Regenerate session ID periodically for security
if (!isset($_SESSION['created_at'])) {
    $_SESSION['created_at'] = time();
} elseif (time() - $_SESSION['created_at'] > 3600) {
    // Regenerate session ID every hour
    session_regenerate_id(true);
    $_SESSION['created_at'] = time();
}
?>
