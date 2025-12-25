<?php
/**
 * RentFlow - Logout Handler
 * 
 * Destroys user session and redirects to login
 * 
 * @package RentFlow
 * @version 1.0.0
 */

// Load configuration
require_once '../../config/config.php';

// Log activity before destroying session (optional)
if (isset($_SESSION['owner_id'])) {
    $sql = "INSERT INTO activity_log (user_id, activity_type, description, ip_address) 
            VALUES (?, 'logout', 'User logged out', ?)";
    $stmt = $conn->prepare($sql);
    $user_ip = $_SERVER['REMOTE_ADDR'];
    $stmt->bind_param("is", $_SESSION['owner_id'], $user_ip);
    $stmt->execute();
    $stmt->close();
}

// Destroy all session data
session_unset();
session_destroy();

// Clear session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Redirect to login page
redirect(LOGIN_URL);
exit;
?>
