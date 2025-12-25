<?php
/**
 * RentFlow - Application Constants
 * 
 * Defines all application-wide constants and configuration settings
 * 
 * @package RentFlow
 * @version 1.0.0
 */

// Prevent direct access
defined('RENTFLOW_APP') or define('RENTFLOW_APP', true);

// =============================================================================
// APPLICATION INFORMATION
// =============================================================================

define('APP_NAME', 'RentFlow');
define('APP_VERSION', '1.0.0');
define('APP_DESCRIPTION', 'Complete Property & Rental Management System');
define('APP_AUTHOR', 'Your Name');
define('APP_URL', 'http://localhost/rentflow');

// =============================================================================
// PATH CONFIGURATION
// =============================================================================

// Root path (adjust if installed in subdirectory)
define('ROOT_PATH', dirname(dirname(__FILE__)));
define('BASE_URL', '/rentflow');

// Directory paths
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('MODULES_PATH', ROOT_PATH . '/modules');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('UPLOADS_PATH', ROOT_PATH . '/assets/uploads');
define('DATABASE_PATH', ROOT_PATH . '/database');

// URL paths
define('ASSETS_URL', BASE_URL . '/assets');
define('CSS_URL', ASSETS_URL . '/css');
define('JS_URL', ASSETS_URL . '/js');
define('IMAGES_URL', ASSETS_URL . '/images');
define('UPLOADS_URL', ASSETS_URL . '/uploads');

// =============================================================================
// MODULE URLS (For navigation)
// =============================================================================

define('LOGIN_URL', BASE_URL . '/modules/auth/login.php');
define('LOGOUT_URL', BASE_URL . '/modules/auth/logout.php');
define('DASHBOARD_URL', BASE_URL . '/modules/dashboard/dashboard.php');
define('BUILDINGS_URL', BASE_URL . '/modules/buildings/buildings.php');
define('UNITS_URL', BASE_URL . '/modules/units/units.php');
define('TENANTS_URL', BASE_URL . '/modules/tenants/tenants.php');
define('ASSIGNMENTS_URL', BASE_URL . '/modules/assignments/assign_tenant.php');
define('BILLS_URL', BASE_URL . '/modules/bills/bills.php');
define('PAYMENTS_URL', BASE_URL . '/modules/payments/payments.php');

// =============================================================================
// LOCALIZATION & FORMATTING
// =============================================================================

// Timezone
define('APP_TIMEZONE', 'Asia/Kolkata');
date_default_timezone_set(APP_TIMEZONE);

// Currency
define('CURRENCY_SYMBOL', '₹');
define('CURRENCY_CODE', 'INR');
define('CURRENCY_POSITION', 'before'); // before or after amount

// Date & Time formats
define('DATE_FORMAT', 'Y-m-d');              // 2025-12-13
define('DATE_FORMAT_DISPLAY', 'd-m-Y');      // 13-12-2025
define('DATETIME_FORMAT', 'Y-m-d H:i:s');    // 2025-12-13 15:30:00
define('TIME_FORMAT', 'H:i');                // 15:30

// Number formatting
define('DECIMAL_PLACES', 2);
define('DECIMAL_SEPARATOR', '.');
define('THOUSAND_SEPARATOR', ',');

// =============================================================================
// PAGINATION SETTINGS
// =============================================================================

define('RECORDS_PER_PAGE', 20);
define('RECORDS_PER_PAGE_SMALL', 10);
define('RECORDS_PER_PAGE_LARGE', 50);

// =============================================================================
// FILE UPLOAD SETTINGS
// =============================================================================

// Upload directory for ID proofs
define('ID_PROOF_UPLOAD_DIR', UPLOADS_PATH . '/id_proofs');
define('ID_PROOF_UPLOAD_URL', UPLOADS_URL . '/id_proofs');

// Allowed file types for ID proof uploads
define('ALLOWED_ID_PROOF_TYPES', ['jpg', 'jpeg', 'png', 'pdf']);

// Maximum file size (in bytes)
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('MAX_FILE_SIZE_MB', 5);

// =============================================================================
// SECURITY SETTINGS
// =============================================================================

// Session settings
define('SESSION_NAME', 'rentflow_session');
define('SESSION_LIFETIME', 86400); // 24 hours in seconds
define('SESSION_COOKIE_SECURE', false); // Set to true if using HTTPS
define('SESSION_COOKIE_HTTPONLY', true);

// Password settings (for future enhancements)
define('MIN_PASSWORD_LENGTH', 8);
define('PASSWORD_HASH_ALGO', PASSWORD_BCRYPT);

// Login attempt limits
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes in seconds

// =============================================================================
// RENT & BILLING DEFAULTS
// =============================================================================

// Default rent settings
define('DEFAULT_RENT_DUE_DAY', 1); // 1st of every month
define('RENT_GRACE_PERIOD_DAYS', 5);

// Default electricity rate (can be overridden per bill)
define('DEFAULT_ELECTRICITY_RATE', 8.00); // Per unit

// Bill types
define('BILL_TYPES', [
    'Electricity',
    'Water',
    'Maintenance',
    'Gas',
    'Internet',
    'Other'
]);

// =============================================================================
// UNIT TYPES & STATUS
// =============================================================================

// Unit types
define('UNIT_TYPES', [
    'Room',
    'Shop',
    'Flat',
    'Office'
]);

// Unit status
define('UNIT_STATUS', [
    'Vacant',
    'Occupied',
    'Under Maintenance'
]);

// =============================================================================
// TENANT STATUS
// =============================================================================

define('TENANT_STATUS', [
    'New',
    'Active',
    'Inactive',
    'Blacklisted'
]);

// =============================================================================
// PAYMENT METHODS
// =============================================================================

define('PAYMENT_METHODS', [
    'Cash',
    'Online',
    'UPI',
    'Cheque',
    'Bank Transfer',
    'In Kind'
]);

// =============================================================================
// ID PROOF TYPES
// =============================================================================

define('ID_PROOF_TYPES', [
    'Aadhar',
    'PAN',
    'Voter ID',
    'Driving License',
    'Passport',
    'Ration Card',
    'Other'
]);

// =============================================================================
// APPLICATION MODES
// =============================================================================

// Development mode (set to false in production)
define('DEBUG_MODE', true);
define('DISPLAY_ERRORS', true);

// Error reporting
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', DISPLAY_ERRORS ? 1 : 0);
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
    ini_set('display_errors', 0);
}

// Error logging
ini_set('log_errors', 1);
ini_set('error_log', ROOT_PATH . '/error.log');

// =============================================================================
// MAINTENANCE MODE
// =============================================================================

define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'RentFlow is currently under maintenance. Please check back soon.');

// =============================================================================
// HELPER FUNCTIONS FOR CONSTANTS
// =============================================================================

/**
 * Format currency amount
 * 
 * @param float $amount Amount to format
 * @param bool $symbol Include currency symbol
 * @return string Formatted currency
 */
function formatCurrency($amount, $symbol = true) {
    $formatted = number_format(
        $amount, 
        DECIMAL_PLACES, 
        DECIMAL_SEPARATOR, 
        THOUSAND_SEPARATOR
    );
    
    if ($symbol) {
        if (CURRENCY_POSITION === 'before') {
            return CURRENCY_SYMBOL . $formatted;
        } else {
            return $formatted . ' ' . CURRENCY_SYMBOL;
        }
    }
    
    return $formatted;
}

/**
 * Format date for display
 * 
 * @param string $date Date string
 * @param string $format Format to use
 * @return string Formatted date
 */
function formatDate($date, $format = DATE_FORMAT_DISPLAY) {
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }
    return date($format, strtotime($date));
}

/**
 * Get current date in database format
 * 
 * @return string Current date
 */
function getCurrentDate() {
    return date(DATE_FORMAT);
}

/**
 * Get current datetime in database format
 * 
 * @return string Current datetime
 */
function getCurrentDateTime() {
    return date(DATETIME_FORMAT);
}

/**
 * Generate random string (for tokens, etc.)
 * 
 * @param int $length Length of string
 * @return string Random string
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Sanitize filename for safe storage
 * 
 * @param string $filename Original filename
 * @return string Sanitized filename
 */
function sanitizeFilename($filename) {
    // Remove special characters, keep only alphanumeric, dots, dashes, underscores
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    // Remove multiple consecutive underscores
    $filename = preg_replace('/_+/', '_', $filename);
    return $filename;
}

/**
 * Check if file type is allowed
 * 
 * @param string $filename Filename to check
 * @return bool True if allowed
 */
function isAllowedFileType($filename) {
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($extension, ALLOWED_ID_PROOF_TYPES);
}

/**
 * Get file size in human-readable format
 * 
 * @param int $bytes File size in bytes
 * @return string Formatted size
 */
function formatFileSize($bytes) {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' bytes';
}

?>
