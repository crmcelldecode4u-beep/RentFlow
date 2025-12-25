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
            $message = 'Building added successfully!';
            $messageType = 'success';
            break;
        case 'updated':
            $message = 'Building updated successfully!';
            $messageType = 'success';
            break;
        case 'deleted':
            $message = 'Building deleted successfully!';
            $messageType = 'success';
            break;
        case 'error':
            $message = 'An error occurred. Please try again.';
            $messageType = 'error';
            break;
    }
}

// ADD Building
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_building'])) {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $total_units = (int)($_POST['total_units'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    
    if ($name !== '' && $address !== '') {
        $stmt = $conn->prepare('INSERT INTO buildings (name, address, city, state, pincode, total_units, description, owner_id) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssssisi', $name, $address, $city, $state, $pincode, $total_units, $description, $owner_id);
        
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: buildings.php?msg=added');
            exit;
        }
        $stmt->close();
        $message = 'Error adding building.';
        $messageType = 'error';
    } else {
        $message = 'Building name and address are required.';
        $messageType = 'error';
    }
}

// UPDATE Building
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_building'])) {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $total_units = (int)($_POST['total_units'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    
    if ($id > 0 && $name !== '') {
        $stmt = $conn->prepare('UPDATE buildings 
                               SET name = ?, address = ?, city = ?, state = ?, pincode = ?, total_units = ?, description = ? 
                               WHERE id = ? AND owner_id = ?');
        $stmt->bind_param('sssssisii', $name, $address, $city, $state, $pincode, $total_units, $description, $id, $owner_id);
        
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: buildings.php?msg=updated');
            exit;
        }
        $stmt->close();
        $message = 'Error updating building.';
        $messageType = 'error';
    }
}

// DELETE Building
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_building'])) {
    $id = (int)($_POST['id'] ?? 0);
    
    if ($id > 0) {
        // Check if building has units
        $check_stmt = $conn->prepare('SELECT COUNT(*) as unit_count FROM units WHERE building_id = ?');
        $check_stmt->bind_param('i', $id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result()->fetch_assoc();
        $check_stmt->close();
        
        if ($check_result['unit_count'] > 0) {
            $message = 'Cannot delete building with existing units. Please delete all units first.';
            $messageType = 'error';
        } else {
            $stmt = $conn->prepare('DELETE FROM buildings WHERE id = ? AND owner_id = ?');
            $stmt->bind_param('ii', $id, $owner_id);
            
            if ($stmt->execute()) {
                $stmt->close();
                header('Location: buildings.php?msg=deleted');
                exit;
            }
            $stmt->close();
            $message = 'Error deleting building.';
            $messageType = 'error';
        }
    }
}

// ============================================================================
// STEP 3: Data Fetching (BEFORE HTML OUTPUT)
// ============================================================================

// FETCH Buildings with detailed statistics
$buildings_sql = "SELECT 
                    b.*,
                    COUNT(DISTINCT u.id) as actual_units,
                    COUNT(DISTINCT CASE WHEN u.status = 'Occupied' THEN u.id END) as occupied_units,
                    COUNT(DISTINCT CASE WHEN u.status = 'Vacant' THEN u.id END) as vacant_units,
                    COUNT(DISTINCT CASE WHEN u.status = 'Under Maintenance' THEN u.id END) as maintenance_units,
                    COALESCE(SUM(CASE WHEN u.status = 'Occupied' THEN u.monthly_rent ELSE 0 END), 0) as monthly_revenue,
                    COALESCE(SUM(CASE WHEN ua.end_date IS NULL THEN ri.amount - ri.amount_paid ELSE 0 END), 0) as pending_rent
                FROM buildings b
                LEFT JOIN units u ON b.id = u.building_id
                LEFT JOIN unit_assignments ua ON u.id = ua.unit_id AND ua.end_date IS NULL
                LEFT JOIN rent_items ri ON ua.id = ri.assignment_id AND ri.status IN ('Pending', 'Overdue', 'Partially Paid')
                WHERE b.owner_id = ?
                GROUP BY b.id
                ORDER BY b.created_at DESC";

$stmt = $conn->prepare($buildings_sql);
$stmt->bind_param('i', $owner_id);
$stmt->execute();
$buildings = $stmt->get_result();
$total_buildings = $buildings->num_rows;
$stmt->close();

// Calculate overall statistics
$overall_stats_sql = "SELECT 
                        COUNT(DISTINCT b.id) as total_buildings,
                        COUNT(DISTINCT u.id) as total_units,
                        COUNT(DISTINCT CASE WHEN u.status = 'Occupied' THEN u.id END) as occupied_units,
                        COALESCE(SUM(CASE WHEN u.status = 'Occupied' THEN u.monthly_rent ELSE 0 END), 0) as total_monthly_revenue
                    FROM buildings b
                    LEFT JOIN units u ON b.id = u.building_id
                    WHERE b.owner_id = ?";

$stmt = $conn->prepare($overall_stats_sql);
$stmt->bind_param('i', $owner_id);
$stmt->execute();
$overall_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Check for edit mode
$editBuilding = null;
$mode = 'add';
if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    $buildings->data_seek(0);
    while ($b = $buildings->fetch_assoc()) {
        if ((int)$b['id'] === $editId) {
            $editBuilding = $b;
            $mode = 'edit';
            break;
        }
    }
    $buildings->data_seek(0);
}

// ============================================================================
// STEP 4: NOW Include Header (HTML OUTPUT STARTS HERE)
// ============================================================================

// Page configuration
$pageTitle = 'Buildings Management - RentFlow';
$page_css = "buildings.css";

// Include header
include '../../includes/header.php';
?>

<link rel="stylesheet" href="../../assets/css/buildings.css">

<div class="main-content">
    <div class="page-wrapper">
        
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-left">
                <h1 class="page-title">
                    <i class="fas fa-building"></i>
                    Buildings Management
                </h1>
                <p class="page-subtitle">Manage all your properties and track performance</p>
            </div>
            <div class="page-header-right">
                <a href="../dashboard/dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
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

        <!-- Overview Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon buildings-icon">
                    <i class="fas fa-building"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $overall_stats['total_buildings']; ?></h3>
                    <p>Total Buildings</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon units-icon">
                    <i class="fas fa-door-open"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $overall_stats['total_units']; ?></h3>
                    <p>Total Units</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon occupied-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $overall_stats['occupied_units']; ?></h3>
                    <p>Occupied Units</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon revenue-icon">
                    <i class="fas fa-rupee-sign"></i>
                </div>
                <div class="stat-content">
                    <h3>₹<?php echo number_format($overall_stats['total_monthly_revenue'], 0); ?></h3>
                    <p>Monthly Revenue</p>
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="buildings-grid">
            
            <!-- Buildings List Section -->
            <div class="section buildings-list-section">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-list"></i>
                        Your Buildings
                    </h2>
                    <span class="badge"><?php echo $total_buildings; ?> Properties</span>
                </div>
                
                <?php if ($total_buildings > 0): ?>
                <div class="buildings-container">
                    <?php 
                    $buildings->data_seek(0);
                    while ($building = $buildings->fetch_assoc()): 
                        $occupancy_rate = $building['actual_units'] > 0 
                            ? round(($building['occupied_units'] / $building['actual_units']) * 100, 1) 
                            : 0;
                    ?>
                    <div class="building-card">
                        <div class="building-card-header">
                            <div class="building-icon-wrapper">
                                <i class="fas fa-building"></i>
                            </div>
                            <div class="building-header-content">
                                <h3><?php echo htmlspecialchars($building['name']); ?></h3>
                                <p class="building-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars(($building['city'] ?? '') . ', ' . ($building['state'] ?? '')); ?>
                                </p>
                            </div>
                            <div class="building-actions-menu">
                                <button class="action-menu-btn" onclick="toggleMenu(<?php echo $building['id']; ?>)">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div class="action-menu" id="menu-<?php echo $building['id']; ?>">
                                    <a href="buildings.php?edit_id=<?php echo $building['id']; ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="../units/units.php?building_id=<?php echo $building['id']; ?>">
                                        <i class="fas fa-door-open"></i> Manage Units
                                    </a>
                                    <form method="POST" style="display: inline;" 
                                          onsubmit="return confirm('Delete this building? This cannot be undone.')">
                                        <input type="hidden" name="id" value="<?php echo $building['id']; ?>">
                                        <button type="submit" name="delete_building" class="delete-btn">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <div class="building-card-body">
                            <div class="building-address">
                                <?php echo htmlspecialchars($building['address']); ?>
                                <?php if ($building['pincode']): ?>
                                - <?php echo htmlspecialchars($building['pincode']); ?>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($building['description']): ?>
                            <div class="building-description">
                                <?php echo htmlspecialchars($building['description']); ?>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Occupancy Progress -->
                            <div class="occupancy-section">
                                <div class="occupancy-header">
                                    <span>Occupancy Rate</span>
                                    <strong><?php echo $occupancy_rate; ?>%</strong>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $occupancy_rate; ?>%;"></div>
                                </div>
                                <div class="occupancy-stats">
                                    <span><?php echo $building['occupied_units']; ?> occupied</span>
                                    <span><?php echo $building['vacant_units']; ?> vacant</span>
                                    <span><?php echo $building['actual_units']; ?> total</span>
                                </div>
                            </div>
                            
                            <!-- Financial Info -->
                            <div class="building-financials">
                                <div class="financial-item">
                                    <span class="financial-label">Monthly Revenue</span>
                                    <span class="financial-value revenue">
                                        ₹<?php echo number_format($building['monthly_revenue'], 0); ?>
                                    </span>
                                </div>
                                <div class="financial-item">
                                    <span class="financial-label">Pending Rent</span>
                                    <span class="financial-value <?php echo $building['pending_rent'] > 0 ? 'pending' : 'good'; ?>">
                                        ₹<?php echo number_format($building['pending_rent'], 0); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="building-card-footer">
                            <div class="footer-stat">
                                <i class="fas fa-door-open"></i>
                                <?php echo $building['actual_units']; ?> Units
                            </div>
                            <div class="footer-stat">
                                <i class="fas fa-users"></i>
                                <?php echo $building['occupied_units']; ?> Tenants
                            </div>
                            <div class="footer-stat">
                                <i class="fas fa-calendar"></i>
                                <?php echo date('M Y', strtotime($building['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-building"></i>
                    <h3>No Buildings Yet</h3>
                    <p>Start by adding your first property using the form on the right.</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Add/Edit Form Section -->
            <div class="section form-section">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-<?php echo $mode === 'edit' ? 'edit' : 'plus-circle'; ?>"></i>
                        <?php echo $mode === 'edit' ? 'Edit Building' : 'Add New Building'; ?>
                    </h2>
                </div>
                
                <form method="POST" class="building-form">
                    <?php if ($mode === 'edit'): ?>
                    <input type="hidden" name="id" value="<?php echo $editBuilding['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="name">Building Name *</label>
                        <input type="text" 
                               id="name" 
                               name="name" 
                               value="<?php echo $editBuilding ? htmlspecialchars($editBuilding['name']) : ''; ?>" 
                               required 
                               placeholder="e.g., Green Valley Apartments">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address *</label>
                        <textarea id="address" 
                                  name="address" 
                                  rows="3" 
                                  required 
                                  placeholder="Enter full address"><?php echo $editBuilding ? htmlspecialchars($editBuilding['address']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="city">City</label>
                            <input type="text" 
                                   id="city" 
                                   name="city" 
                                   value="<?php echo $editBuilding ? htmlspecialchars($editBuilding['city'] ?? '') : ''; ?>" 
                                   placeholder="City">
                        </div>
                        
                        <div class="form-group">
                            <label for="state">State</label>
                            <input type="text" 
                                   id="state" 
                                   name="state" 
                                   value="<?php echo $editBuilding ? htmlspecialchars($editBuilding['state'] ?? '') : ''; ?>" 
                                   placeholder="State">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="pincode">Pincode</label>
                            <input type="text" 
                                   id="pincode" 
                                   name="pincode" 
                                   value="<?php echo $editBuilding ? htmlspecialchars($editBuilding['pincode'] ?? '') : ''; ?>" 
                                   placeholder="6-digit pincode" 
                                   maxlength="6">
                        </div>
                        
                        <div class="form-group">
                            <label for="total_units">Total Units</label>
                            <input type="number" 
                                   id="total_units" 
                                   name="total_units" 
                                   value="<?php echo $editBuilding ? ($editBuilding['total_units'] ?? '') : ''; ?>" 
                                   placeholder="Number of units" 
                                   min="0">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" 
                                  name="description" 
                                  rows="3" 
                                  placeholder="Additional notes about this building"><?php echo $editBuilding ? htmlspecialchars($editBuilding['description'] ?? '') : ''; ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <?php if ($mode === 'edit'): ?>
                        <button type="submit" name="update_building" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Building
                        </button>
                        <a href="buildings.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Cancel
                        </a>
                        <?php else: ?>
                        <button type="submit" name="add_building" class="btn btn-primary">
                            <i class="fas fa-plus"></i>
                            Add Building
                        </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
// Toggle action menu
function toggleMenu(buildingId) {
    const menu = document.getElementById('menu-' + buildingId);
    const allMenus = document.querySelectorAll('.action-menu');
    
    // Close all other menus
    allMenus.forEach(m => {
        if (m !== menu) {
            m.classList.remove('show');
        }
    });
    
    // Toggle current menu
    menu.classList.toggle('show');
}

// Close menu when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('.building-actions-menu')) {
        document.querySelectorAll('.action-menu').forEach(menu => {
            menu.classList.remove('show');
        });
    }
});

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
