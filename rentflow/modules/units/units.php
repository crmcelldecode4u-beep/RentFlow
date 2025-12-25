<?php
// ============================================================================
// STEP 1: Authentication & Configuration (NO OUTPUT)
// ============================================================================
session_start();

// Load authentication check FIRST
require_once '../../includes/auth.php';

// Then load configuration
require_once '../../config/config.php';

$owner_id = $_SESSION['owner_id'];
$message = '';
$messageType = '';

// ============================================================================
// STEP 2: Form Processing (BEFORE ANY HTML OUTPUT)
// ============================================================================

// Handle success/error messages from URL
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'added':
            $message = 'Unit added successfully!';
            $messageType = 'success';
            break;
        case 'updated':
            $message = 'Unit updated successfully!';
            $messageType = 'success';
            break;
        case 'deleted':
            $message = 'Unit deleted successfully!';
            $messageType = 'success';
            break;
		case 'assigned':
			$message = 'Tenant assigned successfully!';
		    $messageType = 'success';
		    break;		
        case 'error':
            $message = 'An error occurred. Please try again.';
            $messageType = 'error';
            break;
    }
}

// ADD Unit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_unit'])) {
    $building_id = (int)($_POST['building_id'] ?? 0);
    $unit_name = trim($_POST['unit_name'] ?? '');
    $unit_type = $_POST['unit_type'] ?? 'Room';
    $floor = trim($_POST['floor'] ?? '');
    $size_sqft = !empty($_POST['size_sqft']) ? (float)$_POST['size_sqft'] : null;
    $monthly_rent = (float)($_POST['monthly_rent'] ?? 0);
    $security_deposit = (float)($_POST['security_deposit'] ?? 0);
    $status = $_POST['status'] ?? 'Vacant';
    $description = trim($_POST['description'] ?? '');
    
    if ($building_id > 0 && $unit_name !== '') {
        // Verify building ownership
        $check_stmt = $conn->prepare('SELECT id FROM buildings WHERE id = ? AND owner_id = ?');
        $check_stmt->bind_param('ii', $building_id, $owner_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $stmt = $conn->prepare('INSERT INTO units (building_id, unit_name, unit_type, floor, size_sqft, monthly_rent, security_deposit, status, description) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('isssdddss', $building_id, $unit_name, $unit_type, $floor, $size_sqft, $monthly_rent, $security_deposit, $status, $description);
            
            if ($stmt->execute()) {
                $stmt->close();
                $check_stmt->close();
                header('Location: units.php?msg=added' . (isset($_GET['building_id']) ? '&building_id=' . $_GET['building_id'] : ''));
                exit;
            }
            $stmt->close();
        }
        $check_stmt->close();
        $message = 'Error adding unit.';
        $messageType = 'error';
    } else {
        $message = 'Building and unit name are required.';
        $messageType = 'error';
    }
}

// UPDATE Unit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_unit'])) {
    $id = (int)($_POST['id'] ?? 0);
    $building_id = (int)($_POST['building_id'] ?? 0);
    $unit_name = trim($_POST['unit_name'] ?? '');
    $unit_type = $_POST['unit_type'] ?? 'Room';
    $floor = trim($_POST['floor'] ?? '');
    $size_sqft = !empty($_POST['size_sqft']) ? (float)$_POST['size_sqft'] : null;
    $monthly_rent = (float)($_POST['monthly_rent'] ?? 0);
    $security_deposit = (float)($_POST['security_deposit'] ?? 0);
    $status = $_POST['status'] ?? 'Vacant';
    $description = trim($_POST['description'] ?? '');
    
    if ($id > 0 && $building_id > 0 && $unit_name !== '') {
        // Verify building ownership
        $check_stmt = $conn->prepare('SELECT id FROM buildings WHERE id = ? AND owner_id = ?');
        $check_stmt->bind_param('ii', $building_id, $owner_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $stmt = $conn->prepare('UPDATE units 
                                   SET building_id = ?, unit_name = ?, unit_type = ?, floor = ?, size_sqft = ?, 
                                       monthly_rent = ?, security_deposit = ?, status = ?, description = ? 
                                   WHERE id = ?');
            $stmt->bind_param('isssdddssi', $building_id, $unit_name, $unit_type, $floor, $size_sqft, $monthly_rent, $security_deposit, $status, $description, $id);
            
            if ($stmt->execute()) {
                $stmt->close();
                $check_stmt->close();
                header('Location: units.php?msg=updated' . (isset($_GET['building_id']) ? '&building_id=' . $_GET['building_id'] : ''));
                exit;
            }
            $stmt->close();
        }
        $check_stmt->close();
        $message = 'Error updating unit.';
        $messageType = 'error';
    }
}

// DELETE Unit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_unit'])) {
    $id = (int)($_POST['id'] ?? 0);
    
    if ($id > 0) {
        // Check if unit has active assignments
        $check_stmt = $conn->prepare('SELECT COUNT(*) as assignment_count FROM unit_assignments WHERE unit_id = ? AND end_date IS NULL');
        $check_stmt->bind_param('i', $id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result()->fetch_assoc();
        $check_stmt->close();
        
        if ($check_result['assignment_count'] > 0) {
            $message = 'Cannot delete unit with active tenant assignment. Please end the assignment first.';
            $messageType = 'error';
        } else {
            // Verify ownership through building
            $stmt = $conn->prepare('DELETE u FROM units u 
                                   INNER JOIN buildings b ON u.building_id = b.id 
                                   WHERE u.id = ? AND b.owner_id = ?');
            $stmt->bind_param('ii', $id, $owner_id);
            
            if ($stmt->execute()) {
                $stmt->close();
                header('Location: units.php?msg=deleted' . (isset($_GET['building_id']) ? '&building_id=' . $_GET['building_id'] : ''));
                exit;
            }
            $stmt->close();
            $message = 'Error deleting unit.';
            $messageType = 'error';
        }
    }
}

// ============================================================================
// STEP 3: Data Fetching & Filters
// ============================================================================

// Get building filter
$building_filter = isset($_GET['building_id']) ? (int)$_GET['building_id'] : 0;
$status_filter = $_GET['status'] ?? '';

// Fetch all buildings for dropdown
$buildings_sql = "SELECT id, name FROM buildings WHERE owner_id = ? ORDER BY name ASC";
$stmt = $conn->prepare($buildings_sql);
$stmt->bind_param('i', $owner_id);
$stmt->execute();
$buildings_list = $stmt->get_result();
$stmt->close();

// Build units query with filters
$units_sql = "SELECT 
                u.*,
                b.name as building_name,
                t.full_name as tenant_name,
                t.phone_number as tenant_phone,
                ua.id as assignment_id,
                ua.start_date,
                ua.monthly_rent as assigned_rent,
                COALESCE(SUM(CASE WHEN ri.status IN ('Pending', 'Overdue', 'Partially Paid') THEN ri.amount - ri.amount_paid ELSE 0 END), 0) as pending_amount
            FROM units u
            INNER JOIN buildings b ON u.building_id = b.id
            LEFT JOIN unit_assignments ua ON u.id = ua.unit_id AND ua.end_date IS NULL
            LEFT JOIN tenants t ON ua.tenant_id = t.id
            LEFT JOIN rent_items ri ON ua.id = ri.assignment_id AND ri.status IN ('Pending', 'Overdue', 'Partially Paid')
            WHERE b.owner_id = ?";

$params = [$owner_id];
$types = 'i';

if ($building_filter > 0) {
    $units_sql .= " AND u.building_id = ?";
    $params[] = $building_filter;
    $types .= 'i';
}

if ($status_filter !== '') {
    $units_sql .= " AND u.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$units_sql .= " GROUP BY u.id ORDER BY b.name ASC, u.unit_name ASC";

$stmt = $conn->prepare($units_sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$units = $stmt->get_result();
$total_units = $units->num_rows;
$stmt->close();

// Calculate statistics
$stats_sql = "SELECT 
                COUNT(u.id) as total_units,
                COUNT(CASE WHEN u.status = 'Vacant' THEN 1 END) as vacant_units,
                COUNT(CASE WHEN u.status = 'Occupied' THEN 1 END) as occupied_units,
                COUNT(CASE WHEN u.status = 'Under Maintenance' THEN 1 END) as maintenance_units,
                COALESCE(SUM(CASE WHEN u.status = 'Occupied' THEN u.monthly_rent ELSE 0 END), 0) as total_monthly_rent,
                COALESCE(AVG(u.monthly_rent), 0) as avg_rent
            FROM units u
            INNER JOIN buildings b ON u.building_id = b.id
            WHERE b.owner_id = ?";

if ($building_filter > 0) {
    $stats_sql .= " AND u.building_id = ?";
}

$stmt = $conn->prepare($stats_sql);
if ($building_filter > 0) {
    $stmt->bind_param('ii', $owner_id, $building_filter);
} else {
    $stmt->bind_param('i', $owner_id);
}
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$occupancy_rate = $stats['total_units'] > 0 ? round(($stats['occupied_units'] / $stats['total_units']) * 100, 1) : 0;

// Check for edit mode
$editUnit = null;
$mode = 'add';
if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    $units->data_seek(0);
    while ($u = $units->fetch_assoc()) {
        if ((int)$u['id'] === $editId) {
            $editUnit = $u;
            $mode = 'edit';
            break;
        }
    }
    $units->data_seek(0);
}

// ============================================================================
// STEP 4: Include Header (HTML OUTPUT STARTS HERE)
// ============================================================================

$pageTitle = 'Units Management - RentFlow';
$page_css = "units.css";

include '../../includes/header.php';
?>

<link rel="stylesheet" href="../../assets/css/units.css">

<div class="main-content">
    <div class="page-wrapper">
        
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-left">
                <h1 class="page-title">
                    <i class="fas fa-door-open"></i>
                    Units Management
                </h1>
                <p class="page-subtitle">Manage all your rental units and track occupancy</p>
            </div>
            <div class="page-header-right">
                <a href="../buildings/buildings.php" class="btn btn-secondary">
                    <i class="fas fa-building"></i>
                    Buildings
                </a>
                <a href="../dashboard/dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Dashboard
                </a>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="filters-section">
            <form method="GET" class="filters-form">
                <div class="filter-group">
                    <label>Building</label>
                    <select name="building_id" onchange="this.form.submit()">
                        <option value="">All Buildings</option>
                        <?php 
                        $buildings_list->data_seek(0);
                        while ($bldg = $buildings_list->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $bldg['id']; ?>" <?php echo $building_filter == $bldg['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($bldg['name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status" onchange="this.form.submit()">
                        <option value="">All Status</option>
                        <option value="Vacant" <?php echo $status_filter === 'Vacant' ? 'selected' : ''; ?>>Vacant</option>
                        <option value="Occupied" <?php echo $status_filter === 'Occupied' ? 'selected' : ''; ?>>Occupied</option>
                        <option value="Under Maintenance" <?php echo $status_filter === 'Under Maintenance' ? 'selected' : ''; ?>>Under Maintenance</option>
                    </select>
                </div>
                
                <?php if ($building_filter || $status_filter): ?>
                <a href="units.php" class="btn btn-secondary btn-small">
                    <i class="fas fa-times"></i> Clear Filters
                </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total-icon">
                    <i class="fas fa-door-open"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['total_units']; ?></h3>
                    <p>Total Units</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon vacant-icon">
                    <i class="fas fa-door-closed"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['vacant_units']; ?></h3>
                    <p>Vacant Units</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon occupied-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['occupied_units']; ?></h3>
                    <p>Occupied Units</p>
                    <div class="stat-extra"><?php echo $occupancy_rate; ?>% Occupancy</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon rent-icon">
                    <i class="fas fa-rupee-sign"></i>
                </div>
                <div class="stat-content">
                    <h3>₹<?php echo number_format($stats['total_monthly_rent'], 0); ?></h3>
                    <p>Monthly Revenue</p>
                    <div class="stat-extra">Avg: ₹<?php echo number_format($stats['avg_rent'], 0); ?></div>
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="units-grid">
            
            <!-- Units List Section -->
            <div class="section units-list-section">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-list"></i>
                        Your Units
                    </h2>
                    <span class="badge"><?php echo $total_units; ?> Units</span>
                </div>
                
                <?php if ($total_units > 0): ?>
                <div class="units-container">
                    <?php 
                    $units->data_seek(0);
                    while ($unit = $units->fetch_assoc()): 
                        $status_class = strtolower(str_replace(' ', '-', $unit['status']));
                        $is_occupied = $unit['status'] === 'Occupied';
                    ?>
                    <div class="unit-card <?php echo $status_class; ?>">
                        <div class="unit-card-header">
                            <div class="unit-icon-wrapper <?php echo $status_class; ?>">
                                <i class="fas fa-<?php echo $unit['unit_type'] === 'Shop' ? 'store' : 'door-open'; ?>"></i>
                            </div>
                            <div class="unit-header-content">
                                <h3>
                                    <?php echo htmlspecialchars($unit['unit_name']); ?>
                                    <span class="unit-type-badge"><?php echo htmlspecialchars($unit['unit_type']); ?></span>
                                </h3>
                                <p class="unit-building">
                                    <i class="fas fa-building"></i>
                                    <?php echo htmlspecialchars($unit['building_name']); ?>
                                    <?php if ($unit['floor']): ?>
                                    • <?php echo htmlspecialchars($unit['floor']); ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="unit-status-badge <?php echo $status_class; ?>">
                                <?php echo $unit['status']; ?>
                            </div>
                        </div>
                        
                        <div class="unit-card-body">
                            <?php if ($unit['description']): ?>
                            <div class="unit-description">
                                <?php echo htmlspecialchars($unit['description']); ?>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Unit Details -->
                            <div class="unit-details-grid">
                                <?php if ($unit['size_sqft']): ?>
                                <div class="unit-detail">
                                    <i class="fas fa-ruler-combined"></i>
                                    <span><?php echo number_format($unit['size_sqft'], 0); ?> sq.ft</span>
                                </div>
                                <?php endif; ?>
                                
                                <div class="unit-detail">
                                    <i class="fas fa-rupee-sign"></i>
                                    <span>₹<?php echo number_format($unit['monthly_rent'], 0); ?>/month</span>
                                </div>
                                
                                <div class="unit-detail">
                                    <i class="fas fa-shield-alt"></i>
                                    <span>₹<?php echo number_format($unit['security_deposit'], 0); ?> deposit</span>
                                </div>
                            </div>
                            
                            <!-- Tenant Info (if occupied) -->
                            <?php if ($is_occupied && $unit['tenant_name']): ?>
                            <div class="tenant-info-box">
                                <div class="tenant-header">
                                    <i class="fas fa-user-circle"></i>
                                    <strong>Current Tenant</strong>
                                </div>
                                <div class="tenant-details">
                                    <div class="tenant-name"><?php echo htmlspecialchars($unit['tenant_name']); ?></div>
                                    <div class="tenant-contact">
                                        <i class="fas fa-phone"></i>
                                        <?php echo htmlspecialchars($unit['tenant_phone']); ?>
                                    </div>
                                    <div class="tenant-since">
                                        Since: <?php echo date('M d, Y', strtotime($unit['start_date'])); ?>
                                    </div>
                                    <?php if ($unit['pending_amount'] > 0): ?>
                                    <div class="pending-rent">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        Pending: ₹<?php echo number_format($unit['pending_amount'], 0); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="unit-card-footer">
                            <div class="unit-actions">
                                <a href="units.php?edit_id=<?php echo $unit['id']; ?><?php echo $building_filter ? '&building_id=' . $building_filter : ''; ?>" 
                                   class="btn btn-small btn-secondary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                
								<?php if (!$is_occupied): ?>
								<a href="../tenants/quick_assign.php?unit_id=<?php echo $unit['id']; ?>" 
								   class="btn btn-small btn-primary">
								    <i class="fas fa-bolt"></i> Quick Assign
								</a>
                                <?php else: ?>
                                <a href="../tenants/tenant_profile.php?id=<?php echo $unit['assignment_id']; ?>" 
                                   class="btn btn-small btn-primary">
                                    <i class="fas fa-eye"></i> View Tenant
                                </a>
                                <?php endif; ?>
                                
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Delete this unit? This cannot be undone.')">
                                    <input type="hidden" name="id" value="<?php echo $unit['id']; ?>">
                                    <button type="submit" name="delete_unit" class="btn btn-small btn-danger">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-door-open"></i>
                    <h3>No Units Found</h3>
                    <p>
                        <?php if ($building_filter || $status_filter): ?>
                        No units match your filters. Try adjusting the filters or add a new unit.
                        <?php else: ?>
                        Start by adding your first unit using the form on the right.
                        <?php endif; ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Add/Edit Form Section -->
            <div class="section form-section">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-<?php echo $mode === 'edit' ? 'edit' : 'plus-circle'; ?>"></i>
                        <?php echo $mode === 'edit' ? 'Edit Unit' : 'Add New Unit'; ?>
                    </h2>
                </div>
                
                <form method="POST" class="unit-form">
                    <?php if ($mode === 'edit'): ?>
                    <input type="hidden" name="id" value="<?php echo $editUnit['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="building_id">Building *</label>
                        <select id="building_id" name="building_id" required>
                            <option value="">Select Building</option>
                            <?php 
                            $buildings_list->data_seek(0);
                            while ($bldg = $buildings_list->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $bldg['id']; ?>" 
                                    <?php echo ($editUnit && $editUnit['building_id'] == $bldg['id']) || (!$editUnit && $building_filter == $bldg['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($bldg['name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="unit_name">Unit Name *</label>
                            <input type="text" 
                                   id="unit_name" 
                                   name="unit_name" 
                                   value="<?php echo $editUnit ? htmlspecialchars($editUnit['unit_name']) : ''; ?>" 
                                   required 
                                   placeholder="e.g., A-101">
                        </div>
                        
                        <div class="form-group">
                            <label for="unit_type">Type *</label>
                            <select id="unit_type" name="unit_type" required>
                                <option value="Room" <?php echo ($editUnit && $editUnit['unit_type'] === 'Room') ? 'selected' : ''; ?>>Room</option>
                                <option value="Shop" <?php echo ($editUnit && $editUnit['unit_type'] === 'Shop') ? 'selected' : ''; ?>>Shop</option>
                                <option value="Flat" <?php echo ($editUnit && $editUnit['unit_type'] === 'Flat') ? 'selected' : ''; ?>>Flat</option>
                                <option value="Office" <?php echo ($editUnit && $editUnit['unit_type'] === 'Office') ? 'selected' : ''; ?>>Office</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="floor">Floor</label>
                            <input type="text" 
                                   id="floor" 
                                   name="floor" 
                                   value="<?php echo $editUnit ? htmlspecialchars($editUnit['floor'] ?? '') : ''; ?>" 
                                   placeholder="e.g., Ground Floor">
                        </div>
                        
                        <div class="form-group">
                            <label for="size_sqft">Size (sq.ft)</label>
                            <input type="number" 
                                   id="size_sqft" 
                                   name="size_sqft" 
                                   step="0.01"
                                   value="<?php echo $editUnit ? ($editUnit['size_sqft'] ?? '') : ''; ?>" 
                                   placeholder="Area">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="monthly_rent">Monthly Rent *</label>
                            <input type="number" 
                                   id="monthly_rent" 
                                   name="monthly_rent" 
                                   step="0.01"
                                   value="<?php echo $editUnit ? $editUnit['monthly_rent'] : ''; ?>" 
                                   required 
                                   placeholder="0.00">
                        </div>
                        
                        <div class="form-group">
                            <label for="security_deposit">Security Deposit</label>
                            <input type="number" 
                                   id="security_deposit" 
                                   name="security_deposit" 
                                   step="0.01"
                                   value="<?php echo $editUnit ? $editUnit['security_deposit'] : ''; ?>" 
                                   placeholder="0.00">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required>
                            <option value="Vacant" <?php echo ($editUnit && $editUnit['status'] === 'Vacant') ? 'selected' : ''; ?>>Vacant</option>
                            <option value="Occupied" <?php echo ($editUnit && $editUnit['status'] === 'Occupied') ? 'selected' : ''; ?>>Occupied</option>
                            <option value="Under Maintenance" <?php echo ($editUnit && $editUnit['status'] === 'Under Maintenance') ? 'selected' : ''; ?>>Under Maintenance</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" 
                                  name="description" 
                                  rows="3" 
                                  placeholder="Additional details about this unit"><?php echo $editUnit ? htmlspecialchars($editUnit['description'] ?? '') : ''; ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <?php if ($mode === 'edit'): ?>
                        <button type="submit" name="update_unit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Unit
                        </button>
                        <a href="units.php<?php echo $building_filter ? '?building_id=' . $building_filter : ''; ?>" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Cancel
                        </a>
                        <?php else: ?>
                        <button type="submit" name="add_unit" class="btn btn-primary">
                            <i class="fas fa-plus"></i>
                            Add Unit
                        </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
// Auto-hide alert after 5 seconds
setTimeout(function() {
    const alert = document.querySelector('.alert');
    if (alert) {
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 300);
    }
}, 5000);
</script>

<?php include '../../includes/footer.php'; ?>
