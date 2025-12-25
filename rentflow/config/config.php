<?php
/**
 * RentFlow - Main Configuration File
 * 
 * @package RentFlow
 * @version 1.0.0
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load database configuration
require_once __DIR__ . '/database.php';

// Load constants
require_once __DIR__ . '/constants.php';

// Connect to database
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, DB_CHARSET);

// ============================================================================
// HELPER FUNCTIONS - Declared ONCE only!
// ============================================================================

if (!function_exists('redirect')) {
    function redirect($url) {
        header("Location: " . $url);
        exit;
    }
}

if (!function_exists('sanitize')) {
    function sanitize($data) {
        global $conn;
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        $data = mysqli_real_escape_string($conn, $data);
        return $data;
    }
}

if (!function_exists('showSuccess')) {
    function showSuccess($message) {
        return '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' . htmlspecialchars($message) . '</div>';
    }
}

if (!function_exists('showError')) {
    function showError($message) {
        return '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($message) . '</div>';
    }
}

if (!function_exists('showWarning')) {
    function showWarning($message) {
        return '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> ' . htmlspecialchars($message) . '</div>';
    }
}

if (!function_exists('showInfo')) {
    function showInfo($message) {
        return '<div class="alert alert-info"><i class="fas fa-info-circle"></i> ' . htmlspecialchars($message) . '</div>';
    }
}

if (!function_exists('formatCurrency')) {
    function formatCurrency($amount) {
        return '₹' . number_format($amount, 2);
    }
}

if (!function_exists('formatDate')) {
    function formatDate($date, $format = 'd M Y') {
        if (empty($date) || $date == '0000-00-00') {
            return '-';
        }
        return date($format, strtotime($date));
    }
}

if (!function_exists('timeAgo')) {
    function timeAgo($datetime) {
        $timestamp = strtotime($datetime);
        $difference = time() - $timestamp;
        
        $periods = array("second", "minute", "hour", "day", "week", "month", "year");
        $lengths = array("60","60","24","7","4.35","12");
        
        for($j = 0; $difference >= $lengths[$j] && $j < count($lengths)-1; $j++) {
            $difference /= $lengths[$j];
        }
        
        $difference = round($difference);
        
        if($difference != 1) {
            $periods[$j].= "s";
        }
        
        return "$difference $periods[$j] ago";
    }
}

if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['owner_id']) && !empty($_SESSION['owner_id']);
    }
}

if (!function_exists('getCurrentUserId')) {
    function getCurrentUserId() {
        return $_SESSION['owner_id'] ?? null;
    }
}

if (!function_exists('getCurrentUserName')) {
    function getCurrentUserName() {
        return $_SESSION['owner_name'] ?? null;
    }
}

if (!function_exists('getCurrentUserEmail')) {
    function getCurrentUserEmail() {
        return $_SESSION['owner_email'] ?? null;
    }
}

if (!function_exists('generateRandomString')) {
    function generateRandomString($length = 10) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }
}

if (!function_exists('uploadFile')) {
    function uploadFile($file, $destination, $allowed_types = ['jpg', 'jpeg', 'png', 'pdf'], $max_size = 5242880) {
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'No file uploaded or upload error'];
        }
        
        if ($file['size'] > $max_size) {
            return ['success' => false, 'message' => 'File size exceeds maximum allowed size'];
        }
        
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_ext, $allowed_types)) {
            return ['success' => false, 'message' => 'File type not allowed'];
        }
        
        $filename = uniqid() . '_' . time() . '.' . $file_ext;
        $target_path = $destination . '/' . $filename;
        
        if (!is_dir($destination)) {
            mkdir($destination, 0777, true);
        }
        
        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            return ['success' => true, 'filename' => $filename];
        } else {
            return ['success' => false, 'message' => 'Failed to move uploaded file'];
        }
    }
}

if (!function_exists('deleteFile')) {
    function deleteFile($filepath) {
        if (file_exists($filepath)) {
            return unlink($filepath);
        }
        return false;
    }
}

if (!function_exists('dd')) {
    function dd($data) {
        echo '<pre>';
        print_r($data);
        echo '</pre>';
        die();
    }
}

// ============================================================================
// END OF CONFIGURATION
// ============================================================================
?>
