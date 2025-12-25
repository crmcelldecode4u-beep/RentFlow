<?php
/**
 * RentFlow - Common Helper Functions
 * 
 * Collection of reusable functions used throughout the application
 * 
 * @package RentFlow
 * @version 1.0.0
 */

// Prevent direct access
if (!defined('RENTFLOW_APP')) {
    die('Direct access not permitted');
}

// =============================================================================
// DATABASE QUERY HELPERS
// =============================================================================

/**
 * Execute a safe SELECT query and return results
 * 
 * @param string $query SQL query with placeholders
 * @param string $types Parameter types (s, i, d, b)
 * @param array $params Parameters to bind
 * @return array|false Array of results or false on failure
 */
function fetchAll($query, $types = '', $params = []) {
    global $conn;
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        logMessage("Query preparation failed: " . $conn->error, 'ERROR');
        return false;
    }
    
    if (!empty($types) && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        logMessage("Query execution failed: " . $stmt->error, 'ERROR');
        $stmt->close();
        return false;
    }
    
    $result = $stmt->get_result();
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    $stmt->close();
    return $data;
}

/**
 * Execute a SELECT query and return single row
 * 
 * @param string $query SQL query with placeholders
 * @param string $types Parameter types
 * @param array $params Parameters to bind
 * @return array|false Single row or false
 */
function fetchOne($query, $types = '', $params = []) {
    global $conn;
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        return false;
    }
    
    if (!empty($types) && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }
    
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row ? $row : false;
}

/**
 * Execute INSERT, UPDATE, DELETE query
 * 
 * @param string $query SQL query
 * @param string $types Parameter types
 * @param array $params Parameters
 * @return int|false Insert ID or affected rows, false on failure
 */
function executeUpdate($query, $types = '', $params = []) {
    global $conn;
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        logMessage("Query preparation failed: " . $conn->error, 'ERROR');
        return false;
    }
    
    if (!empty($types) && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        logMessage("Query execution failed: " . $stmt->error, 'ERROR');
        $stmt->close();
        return false;
    }
    
    // Return insert ID for INSERT queries, affected rows for UPDATE/DELETE
    $insertId = $stmt->insert_id;
    $affectedRows = $stmt->affected_rows;
    $stmt->close();
    
    return $insertId > 0 ? $insertId : $affectedRows;
}

/**
 * Check if record exists
 * 
 * @param string $table Table name
 * @param string $column Column name
 * @param mixed $value Value to check
 * @return bool True if exists
 */
function recordExists($table, $column, $value) {
    global $conn;
    
    $query = "SELECT COUNT(*) as count FROM {$table} WHERE {$column} = ?";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        return false;
    }
    
    $stmt->bind_param('s', $value);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return ($row['count'] > 0);
}

// =============================================================================
// VALIDATION FUNCTIONS
// =============================================================================

/**
 * Validate email address
 * 
 * @param string $email Email to validate
 * @return bool True if valid
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (Indian format)
 * 
 * @param string $phone Phone number
 * @return bool True if valid
 */
function isValidPhone($phone) {
    // Remove spaces, dashes, parentheses
    $phone = preg_replace('/[\s\-\(\)]/', '', $phone);
    
    // Check if 10 digits
    return preg_match('/^[6-9]\d{9}$/', $phone) === 1;
}

/**
 * Validate date format
 * 
 * @param string $date Date string
 * @param string $format Expected format
 * @return bool True if valid
 */
function isValidDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Validate amount (positive number with decimals)
 * 
 * @param mixed $amount Amount to validate
 * @return bool True if valid
 */
function isValidAmount($amount) {
    return is_numeric($amount) && $amount >= 0;
}

/**
 * Validate required field
 * 
 * @param mixed $value Value to check
 * @return bool True if not empty
 */
function isRequired($value) {
    if (is_array($value)) {
        return !empty($value);
    }
    return isset($value) && trim($value) !== '';
}

// =============================================================================
// FILE UPLOAD FUNCTIONS
// =============================================================================

/**
 * Handle file upload for ID proofs
 * 
 * @param array $file $_FILES array element
 * @param string $prefix Filename prefix (tenant name, etc.)
 * @return string|false Filename on success, false on failure
 */
function uploadIdProof($file, $prefix = '') {
    // Check if file was uploaded
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return false;
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        logMessage("File upload error: " . $file['error'], 'ERROR');
        return false;
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        setFlashMessage('File size exceeds ' . MAX_FILE_SIZE_MB . 'MB limit', 'error');
        return false;
    }
    
    // Check file type
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_ID_PROOF_TYPES)) {
        setFlashMessage('Invalid file type. Allowed: ' . implode(', ', ALLOWED_ID_PROOF_TYPES), 'error');
        return false;
    }
    
    // Generate unique filename
    $prefix = preg_replace('/[^a-zA-Z0-9]/', '_', $prefix);
    $filename = $prefix . '_' . time() . '.' . $extension;
    $filepath = ID_PROOF_UPLOAD_DIR . '/' . $filename;
    
    // Create directory if it doesn't exist
    if (!file_exists(ID_PROOF_UPLOAD_DIR)) {
        mkdir(ID_PROOF_UPLOAD_DIR, 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return 'id_proofs/' . $filename;
    }
    
    logMessage("Failed to move uploaded file to: " . $filepath, 'ERROR');
    return false;
}

/**
 * Delete uploaded file
 * 
 * @param string $filename Relative filename
 * @return bool True on success
 */
function deleteUploadedFile($filename) {
    if (empty($filename)) {
        return false;
    }
    
    $filepath = UPLOADS_PATH . '/' . $filename;
    
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    
    return false;
}

// =============================================================================
// DATA FETCHING UTILITIES
// =============================================================================

/**
 * Get all buildings
 * 
 * @return array Array of buildings
 */
function getAllBuildings() {
    return fetchAll("SELECT id, name, address FROM buildings ORDER BY name ASC") ?: [];
}

/**
 * Get building by ID
 * 
 * @param int $id Building ID
 * @return array|false Building data or false
 */
function getBuildingById($id) {
    return fetchOne("SELECT * FROM buildings WHERE id = ?", 'i', [$id]);
}

/**
 * Get all units for a building
 * 
 * @param int $buildingId Building ID
 * @return array Array of units
 */
function getUnitsByBuilding($buildingId) {
    return fetchAll("SELECT * FROM units WHERE building_id = ? ORDER BY unit_name ASC", 'i', [$buildingId]) ?: [];
}

/**
 * Get unit by ID
 * 
 * @param int $id Unit ID
 * @return array|false Unit data or false
 */
function getUnitById($id) {
    return fetchOne("SELECT u.*, b.name as building_name FROM units u LEFT JOIN buildings b ON u.building_id = b.id WHERE u.id = ?", 'i', [$id]);
}

/**
 * Get all tenants
 * 
 * @param string $status Filter by status (optional)
 * @return array Array of tenants
 */
function getAllTenants($status = '') {
    if ($status) {
        return fetchAll("SELECT * FROM tenants WHERE tenant_status = ? ORDER BY full_name ASC", 's', [$status]) ?: [];
    }
    return fetchAll("SELECT * FROM tenants ORDER BY full_name ASC") ?: [];
}

/**
 * Get tenant by ID
 * 
 * @param int $id Tenant ID
 * @return array|false Tenant data or false
 */
function getTenantById($id) {
    return fetchOne("SELECT * FROM tenants WHERE id = ?", 'i', [$id]);
}

/**
 * Get active assignment for unit
 * 
 * @param int $unitId Unit ID
 * @return array|false Assignment data or false
 */
function getActiveAssignment($unitId) {
    return fetchOne("SELECT * FROM unit_assignments WHERE unit_id = ? AND end_date IS NULL", 'i', [$unitId]);
}

/**
 * Get assignment details with tenant and unit info
 * 
 * @param int $assignmentId Assignment ID
 * @return array|false Full assignment data or false
 */
function getAssignmentDetails($assignmentId) {
    $query = "SELECT ua.*, 
              t.full_name as tenant_name, t.phone_number, t.father_name,
              u.unit_name, u.floor, u.unit_type,
              b.name as building_name
              FROM unit_assignments ua
              LEFT JOIN tenants t ON ua.tenant_id = t.id
              LEFT JOIN units u ON ua.unit_id = u.id
              LEFT JOIN buildings b ON ua.building_id = b.id
              WHERE ua.id = ?";
    
    return fetchOne($query, 'i', [$assignmentId]);
}

// =============================================================================
// CALCULATION FUNCTIONS
// =============================================================================

/**
 * Calculate total rent due for an assignment
 * 
 * @param int $assignmentId Assignment ID
 * @return float Total rent due
 */
function calculateTotalRentDue($assignmentId) {
    $result = fetchOne(
        "SELECT COALESCE(SUM(ri.amount), 0) as total 
         FROM rent_items ri 
         WHERE ri.assignment_id = ? AND ri.month_end <= CURDATE()",
        'i',
        [$assignmentId]
    );
    
    return $result ? (float)$result['total'] : 0;
}

/**
 * Calculate total rent paid for an assignment
 * 
 * @param int $assignmentId Assignment ID
 * @return float Total rent paid
 */
function calculateTotalRentPaid($assignmentId) {
    $result = fetchOne(
        "SELECT COALESCE(SUM(pa.amount), 0) as total 
         FROM payment_allocations pa
         JOIN rent_items ri ON pa.item_type = 'RENT' AND pa.item_id = ri.id
         WHERE ri.assignment_id = ?",
        'i',
        [$assignmentId]
    );
    
    return $result ? (float)$result['total'] : 0;
}

/**
 * Calculate total bills due for an assignment
 * 
 * @param int $assignmentId Assignment ID
 * @return float Total bills due
 */
function calculateTotalBillsDue($assignmentId) {
    $result = fetchOne(
        "SELECT COALESCE(SUM(amount), 0) as total 
         FROM bills 
         WHERE assignment_id = ?",
        'i',
        [$assignmentId]
    );
    
    return $result ? (float)$result['total'] : 0;
}

/**
 * Calculate total bills paid for an assignment
 * 
 * @param int $assignmentId Assignment ID
 * @return float Total bills paid
 */
function calculateTotalBillsPaid($assignmentId) {
    $result = fetchOne(
        "SELECT COALESCE(SUM(pa.amount), 0) as total 
         FROM payment_allocations pa
         JOIN bills b ON pa.item_type = 'BILL' AND pa.item_id = b.id
         WHERE b.assignment_id = ?",
        'i',
        [$assignmentId]
    );
    
    return $result ? (float)$result['total'] : 0;
}

// =============================================================================
// UTILITY FUNCTIONS
// =============================================================================

/**
 * Generate breadcrumb navigation
 * 
 * @param array $items Array of ['title' => 'Title', 'url' => 'url']
 * @return string HTML breadcrumb
 */
function generateBreadcrumb($items) {
    $html = '<nav class="breadcrumb" style="padding: 10px 0; color: #6b7280; font-size: 14px;">';
    $html .= '<a href="' . DASHBOARD_URL . '" style="color: #3b82f6; text-decoration: none;">Dashboard</a>';
    
    foreach ($items as $item) {
        $html .= ' / ';
        if (isset($item['url']) && !empty($item['url'])) {
            $html .= '<a href="' . $item['url'] . '" style="color: #3b82f6; text-decoration: none;">' . htmlspecialchars($item['title']) . '</a>';
        } else {
            $html .= '<span style="color: #1f2937; font-weight: 500;">' . htmlspecialchars($item['title']) . '</span>';
        }
    }
    
    $html .= '</nav>';
    return $html;
}

/**
 * Get status badge HTML
 * 
 * @param string $status Status text
 * @param string $type Type (success, warning, error, info)
 * @return string HTML badge
 */
function getStatusBadge($status, $type = 'info') {
    $colors = [
        'success' => ['bg' => '#ecfdf5', 'text' => '#059669'],
        'warning' => ['bg' => '#fffbeb', 'text' => '#d97706'],
        'error' => ['bg' => '#fef2f2', 'text' => '#dc2626'],
        'info' => ['bg' => '#eff6ff', 'text' => '#3b82f6']
    ];
    
    $color = $colors[$type] ?? $colors['info'];
    
    return '<span style="display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; background: ' . $color['bg'] . '; color: ' . $color['text'] . ';">' . htmlspecialchars($status) . '</span>';
}

/**
 * Truncate text with ellipsis
 * 
 * @param string $text Text to truncate
 * @param int $length Max length
 * @return string Truncated text
 */
function truncateText($text, $length = 50) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

/**
 * Time ago function
 * 
 * @param string $datetime Datetime string
 * @return string Human-readable time ago
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    
    return date('d M Y', $timestamp);
}

?>
