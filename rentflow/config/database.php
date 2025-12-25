<?php
/**
 * RentFlow - Database Configuration
 * 
 * Establishes secure database connection using MySQLi
 * 
 * @package RentFlow
 * @version 1.0.0
 * @author Your Name
 */

// Prevent direct access
defined('RENTFLOW_APP') or define('RENTFLOW_APP', true);

// =============================================================================
// DATABASE CONFIGURATION
// =============================================================================

// Database credentials
define('DB_HOST', 'localhost');           // Database host (usually localhost)
define('DB_USER', 'root');                // Database username
define('DB_PASS', '');                    // Database password (empty for XAMPP default)
define('DB_NAME', 'rentflow_db');         // Database name
define('DB_CHARSET', 'utf8mb4');          // Character set

// =============================================================================
// CREATE DATABASE CONNECTION
// =============================================================================

// Initialize connection variable
$conn = null;

try {
    // Create new MySQLi connection
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check for connection errors
    if ($conn->connect_error) {
        throw new Exception('Connection failed: ' . $conn->connect_error);
    }
    
    // Set character set to utf8mb4 (supports emojis and special characters)
    if (!$conn->set_charset(DB_CHARSET)) {
        throw new Exception('Error setting charset: ' . $conn->error);
    }
    
    // Set timezone to IST (Indian Standard Time)
    $conn->query("SET time_zone = '+05:30'");
    
    // Optional: Enable strict mode for better data integrity
    $conn->query("SET sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    
} catch (Exception $e) {
    // Log error (in production, log to file instead of displaying)
    error_log('Database Connection Error: ' . $e->getMessage());
    
    // Display user-friendly error message
    die('
    <!DOCTYPE html>
    <html>
    <head>
        <title>Database Connection Error - RentFlow</title>
        <style>
            body { font-family: Arial, sans-serif; background: #f3f4f6; padding: 50px; }
            .error-box { 
                max-width: 600px; margin: 0 auto; background: white; 
                padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                border-left: 4px solid #ef4444;
            }
            h1 { color: #dc2626; margin: 0 0 15px 0; font-size: 24px; }
            p { color: #6b7280; line-height: 1.6; margin: 10px 0; }
            .steps { background: #fef2f2; padding: 15px; border-radius: 6px; margin-top: 20px; }
            .steps ol { margin: 10px 0; padding-left: 20px; }
            .steps li { color: #991b1b; margin: 8px 0; }
            code { background: #f3f4f6; padding: 2px 6px; border-radius: 3px; font-size: 13px; }
        </style>
    </head>
    <body>
        <div class="error-box">
            <h1>⚠️ Database Connection Error</h1>
            <p>RentFlow cannot connect to the database. This usually happens when:</p>
            
            <div class="steps">
                <ol>
                    <li><strong>Database not created:</strong> Run the SQL file to create the database</li>
                    <li><strong>XAMPP not running:</strong> Start Apache and MySQL in XAMPP Control Panel</li>
                    <li><strong>Wrong credentials:</strong> Check your database settings in <code>config/database.php</code></li>
                </ol>
            </div>
            
            <p style="margin-top: 20px;"><strong>Current Settings:</strong></p>
            <p>
                Host: <code>' . DB_HOST . '</code><br>
                Database: <code>' . DB_NAME . '</code><br>
                User: <code>' . DB_USER . '</code>
            </p>
            
            <p style="margin-top: 20px; font-size: 13px; color: #9ca3af;">
                Error: ' . htmlspecialchars($e->getMessage()) . '
            </p>
        </div>
    </body>
    </html>
    ');
}

// =============================================================================
// HELPER FUNCTIONS
// =============================================================================

/**
 * Test database connection
 * 
 * @return bool True if connected, false otherwise
 */
function testDatabaseConnection() {
    global $conn;
    return ($conn && $conn->ping());
}

/**
 * Close database connection
 * 
 * @return void
 */
function closeDatabaseConnection() {
    global $conn;
    if ($conn) {
        $conn->close();
        $conn = null;
    }
}

/**
 * Escape string for SQL queries (prevents SQL injection)
 * 
 * @param string $string String to escape
 * @return string Escaped string
 */
function escapeString($string) {
    global $conn;
    return $conn->real_escape_string($string);
}

/**
 * Execute prepared statement safely
 * 
 * @param string $query SQL query with placeholders
 * @param string $types Parameter types (i, d, s, b)
 * @param array $params Parameters to bind
 * @return mysqli_stmt|false Statement object or false on failure
 */
function executeQuery($query, $types = '', $params = []) {
    global $conn;
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        error_log('Query preparation failed: ' . $conn->error);
        return false;
    }
    
    if (!empty($types) && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        error_log('Query execution failed: ' . $stmt->error);
        $stmt->close();
        return false;
    }
    
    return $stmt;
}

// =============================================================================
// CONNECTION STATUS (For debugging - remove in production)
// =============================================================================

// Uncomment below line to test connection on page load
// if (testDatabaseConnection()) { echo "<!-- Database: Connected -->"; }

?>
