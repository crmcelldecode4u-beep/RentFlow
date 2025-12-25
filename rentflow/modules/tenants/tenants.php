<?php
// ============================================================================
// STEP 1: Authentication & Configuration
// ============================================================================
session_start();
require_once '../../includes/auth.php';
require_once '../../config/config.php';

$owner_id = $_SESSION['owner_id'];
$message = '';
$messageType = '';

// ============================================================================
// STEP 2: Form Processing
// ============================================================================

if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'added': $message = 'Tenant added successfully!'; $messageType = 'success'; break;
        case 'updated': $message = 'Tenant updated successfully!'; $messageType = 'success'; break;
        case 'deleted': $message = 'Tenant deleted successfully!'; $messageType = 'success'; break;
        case 'error': $message = 'An error occurred. Please try again.'; $messageType = 'error'; break;
    }
}

// ADD Tenant
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_tenant'])) {
    $full_name = trim($_POST['full_name']);
    $father_name = trim($_POST['father_name'] ?? '');
    $phone_number = trim($_POST['phone_number']);
    $alternate_phone = trim($_POST['alternate_phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $permanent_address = trim($_POST['permanent_address'] ?? '');
    $id_proof_type = $_POST['id_proof_type'] ?? 'Aadhar';
    $id_proof_number = trim($_POST['id_proof_number'] ?? '');
    $tenant_status = $_POST['tenant_status'] ?? 'New';
    $notes = trim($_POST['notes'] ?? '');

    if (empty($full_name) || empty($phone_number)) {
        $message = 'Full name and phone number are required.';
        $messageType = 'error';
    } else {
        // File upload
        $id_proof_file = null;
        if (isset($_FILES['id_proof_file']) && $_FILES['id_proof_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/id_proofs/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            
            $file_extension = strtolower(pathinfo($_FILES['id_proof_file']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
            if (in_array($file_extension, $allowed)) {
                $new_filename = uniqid() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                if (move_uploaded_file($_FILES['id_proof_file']['tmp_name'], $upload_path)) {
                    $id_proof_file = $new_filename;
                }
            }
        }

        // EXACT snake_case column names
        $sql = "INSERT INTO tenants (full_name, father_name, phone_number, alternate_phone, email, permanent_address, id_proof_type, id_proof_number, id_proof_file, tenant_status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssssssssss', $full_name, $father_name, $phone_number, $alternate_phone, $email, $permanent_address, $id_proof_type, $id_proof_number, $id_proof_file, $tenant_status, $notes);
        
        if ($stmt->execute()) {
            header("Location: tenants.php?msg=added");
            exit;
        } else {
            $message = 'Failed to add tenant: ' . $conn->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// UPDATE Tenant
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_tenant'])) {
    $id = (int)$_POST['id'];
    $full_name = trim($_POST['full_name']);
    $father_name = trim($_POST['father_name'] ?? '');
    $phone_number = trim($_POST['phone_number']);
    $alternate_phone = trim($_POST['alternate_phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $permanent_address = trim($_POST['permanent_address'] ?? '');
    $id_proof_type = $_POST['id_proof_type'] ?? 'Aadhar';
    $id_proof_number = trim($_POST['id_proof_number'] ?? '');
    $tenant_status = $_POST['tenant_status'] ?? 'New';
    $notes = trim($_POST['notes'] ?? '');

    $id_proof_file_update = null;
    if (isset($_FILES['id_proof_file']) && $_FILES['id_proof_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../uploads/id_proofs/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        
        $file_extension = strtolower(pathinfo($_FILES['id_proof_file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        if (in_array($file_extension, $allowed)) {
            $new_filename = uniqid() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            if (move_uploaded_file($_FILES['id_proof_file']['tmp_name'], $upload_path)) {
                $id_proof_file_update = $new_filename;
            }
        }
    }

    $sql = "UPDATE tenants SET full_name=?, father_name=?, phone_number=?, alternate_phone=?, email=?, permanent_address=?, id_proof_type=?, id_proof_number=?, tenant_status=?, notes=?";
    $params = [$full_name, $father_name, $phone_number, $alternate_phone, $email, $permanent_address, $id_proof_type, $id_proof_number, $tenant_status, $notes];
    $types = 'ssssssssss';
    
    if ($id_proof_file_update) {
        $sql .= ", id_proof_file=?";
        $params[] = $id_proof_file_update;
        $types .= 's';
    }
    $sql .= " WHERE id=?";
    $params[] = $id;
    $types .= 'i';

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        header("Location: tenants.php?msg=updated");
        exit;
    } else {
        $message = 'Failed to update tenant: ' . $conn->error;
        $messageType = 'error';
    }
    $stmt->close();
}

// DELETE Tenant
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_tenant'])) {
    $id = (int)$_POST['id'];
    $sql = "DELETE FROM tenants WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    
    if ($stmt->execute()) {
        header("Location: tenants.php?msg=deleted");
        exit;
    } else {
        header("Location: tenants.php?msg=error");
        exit;
    }
}

// ============================================================================
// STEP 3: Data Fetching (EXACT snake_case + owner filtering via buildings)
// ============================================================================

$building_filter = isset($_GET['building_id']) ? (int)$_GET['building_id'] : 0;
$status_filter = $_GET['status'] ?? '';

// Buildings dropdown
$buildings_sql = "SELECT id, name FROM buildings WHERE owner_id = ? ORDER BY name ASC";
$stmt = $conn->prepare($buildings_sql);
$stmt->bind_param('i', $owner_id);
$stmt->execute();
$buildings_list = $stmt->get_result();
$stmt->close();

// Tenants list - snake_case + owner filtering via buildings.owner_id
$tenants_sql = "SELECT 
                    t.*,
                    b.name as building_name,
                    u.unit_name,
                    ua.id as assignment_id,
                    ua.start_date,
                    ua.monthly_rent as assigned_rent,
                    COALESCE(SUM(CASE WHEN ri.status IN ('Pending', 'Overdue', 'Partially Paid') THEN ri.amount - ri.amount_paid ELSE 0 END), 0) as pending_amount
                FROM tenants t
                LEFT JOIN unit_assignments ua ON t.id = ua.tenant_id AND ua.end_date IS NULL
                LEFT JOIN units u ON ua.unit_id = u.id
                LEFT JOIN buildings b ON u.building_id = b.id
                LEFT JOIN rent_items ri ON ua.id = ri.assignment_id AND ri.status IN ('Pending', 'Overdue', 'Partially Paid')
                WHERE b.owner_id = ? OR b.owner_id IS NULL";

$params = [$owner_id];
$types = 'i';

if ($building_filter > 0) {
    $tenants_sql .= " AND b.id = ?";
    $params[] = $building_filter;
    $types .= 'i';
}
if ($status_filter) {
    $tenants_sql .= " AND t.tenant_status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$tenants_sql .= " GROUP BY t.id ORDER BY t.full_name ASC, t.created_at DESC";

$stmt = $conn->prepare($tenants_sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$tenants = $stmt->get_result();
$total_tenants = $tenants->num_rows;
$stmt->close();

// Stats
$stats_sql = "SELECT 
                COUNT(DISTINCT t.id) as total_tenants,
                COUNT(CASE WHEN t.tenant_status = 'Active' THEN 1 END) as active_tenants,
                COUNT(ua.id) as assigned_tenants,
                COALESCE(SUM(ua.monthly_rent), 0) as total_monthly_rent
              FROM tenants t
              LEFT JOIN unit_assignments ua ON t.id = ua.tenant_id AND ua.end_date IS NULL
              LEFT JOIN units u ON ua.unit_id = u.id
              LEFT JOIN buildings b ON u.building_id = b.id
              WHERE b.owner_id = ?";

if ($building_filter > 0) {
    $stats_sql .= " AND b.id = ?";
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

$assignment_rate = $stats['total_tenants'] > 0 ? round(($stats['assigned_tenants'] / $stats['total_tenants']) * 100, 1) : 0;

// Edit mode
$editTenant = null;
$mode = 'add';
if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    $tenants->data_seek(0);
    while ($t = $tenants->fetch_assoc()) {
        if ((int)$t['id'] === $editId) {
            $editTenant = $t;
            $mode = 'edit';
            break;
        }
    }
    $tenants->data_seek(0);
}
?>

<?php
$pageTitle = 'Tenants Management - RentFlow';
include '../../includes/header.php';
?>

<link rel="stylesheet" href="../../assets/css/units.css">

<div class="main-content">
    <div class="page-wrapper">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-left">
                <h1 class="page-title">
                    <i class="fas fa-users"></i>
                    Tenants Management
                </h1>
                <p class="page-subtitle">Manage all your tenants and track assignments</p>
            </div>
            <div class="page-header-right">
                <a href="../units/units.php" class="btn btn-secondary">
                    <i class="fas fa-door-open"></i> Units
                </a>
                <a href="../dashboard/dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Dashboard
                </a>
            </div>
        </div>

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
                        <option value="New" <?php echo $status_filter === 'New' ? 'selected' : ''; ?>>New</option>
                        <option value="Active" <?php echo $status_filter === 'Active' ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo $status_filter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="Blacklisted" <?php echo $status_filter === 'Blacklisted' ? 'selected' : ''; ?>>Blacklisted</option>
                    </select>
                </div>
                
                <?php if ($building_filter || $status_filter): ?>
                <a href="tenants.php" class="btn btn-secondary btn-small">
                    <i class="fas fa-times"></i> Clear Filters
                </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total-icon"><i class="fas fa-users"></i></div>
                <div class="stat-content">
                    <h3><?php echo $stats['total_tenants']; ?></h3>
                    <p>Total Tenants</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon active-icon"><i class="fas fa-user-check"></i></div>
                <div class="stat-content">
                    <h3><?php echo $stats['active_tenants']; ?></h3>
                    <p>Active Tenants</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon assigned-icon"><i class="fas fa-home"></i></div>
                <div class="stat-content">
                    <h3><?php echo $stats['assigned_tenants']; ?></h3>
                    <p>Assigned Units</p>
                    <div class="stat-extra"><?php echo $assignment_rate; ?>% Assigned</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon rent-icon"><i class="fas fa-rupee-sign"></i></div>
                <div class="stat-content">
                    <h3>₹<?php echo number_format($stats['total_monthly_rent'], 0); ?></h3>
                    <p>Monthly Revenue</p>
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="tenants-grid">
            <!-- Tenants List -->
            <div class="section tenants-list-section">
                <div class="section-header">
                    <h2><i class="fas fa-list"></i> All Tenants</h2>
                    <span class="badge"><?php echo $total_tenants; ?> Tenants</span>
                </div>
                
                <?php if ($total_tenants > 0): ?>
                <div class="tenants-container">
                    <?php 
                    $tenants->data_seek(0);
                    while ($tenant = $tenants->fetch_assoc()): 
                        $status_class = strtolower(str_replace(' ', '-', $tenant['tenant_status']));
                        $is_assigned = !empty($tenant['assignment_id']);
                    ?>
                    <div class="tenant-card <?php echo $status_class; ?>">
                        <div class="tenant-card-header">
                            <div class="tenant-avatar"><i class="fas fa-user"></i></div>
                            <div class="tenant-header-content">
                                <h3><?php echo htmlspecialchars($tenant['full_name']); ?></h3>
                                <?php if ($tenant['father_name']): ?>
                                <p class="tenant-subtitle"><?php echo htmlspecialchars($tenant['father_name']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="tenant-status-badge <?php echo $status_class; ?>">
                                <?php echo $tenant['tenant_status']; ?>
                            </div>
                        </div>
                        
                        <div class="tenant-card-body">
                            <div class="tenant-contact">
                                <i class="fas fa-phone"></i>
                                <strong><?php echo htmlspecialchars($tenant['phone_number']); ?></strong>
                                <?php if ($tenant['alternate_phone']): ?>
                                <br><small><?php echo htmlspecialchars($tenant['alternate_phone']); ?></small>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($tenant['email']): ?>
                            <div class="tenant-email">
                                <i class="fas fa-envelope"></i>
                                <?php echo htmlspecialchars($tenant['email']); ?>
                            </div>
                            <?php endif; ?>

                            <?php if ($is_assigned): ?>
                            <div class="assignment-info-box">
                                <div class="assignment-header">
                                    <i class="fas fa-home"></i> <strong>Current Unit</strong>
                                </div>
                                <div class="assignment-details">
                                    <div class="unit-info">
                                        <?php echo htmlspecialchars($tenant['unit_name']); ?>
                                        <span class="building-name"><?php echo htmlspecialchars($tenant['building_name']); ?></span>
                                    </div>
                                    <div class="rent-info">₹<?php echo number_format($tenant['assigned_rent'], 0); ?>/month</div>
                                    <div class="since-info">Since: <?php echo date('M d, Y', strtotime($tenant['start_date'])); ?></div>
                                    <?php if ($tenant['pending_amount'] > 0): ?>
                                    <div class="pending-rent">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        Pending: ₹<?php echo number_format($tenant['pending_amount'], 0); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if ($tenant['id_proof_type'] && $tenant['id_proof_number']): ?>
                            <div class="id-proof">
                                <i class="fas fa-id-card"></i>
                                <?php echo htmlspecialchars($tenant['id_proof_type']); ?>: <?php echo htmlspecialchars($tenant['id_proof_number']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="tenant-card-footer">
                            <div class="tenant-actions">
                                <a href="tenants.php?edit_id=<?php echo $tenant['id']; ?><?php echo $building_filter ? '&building_id=' . $building_filter : ''; ?>" 
                                   class="btn btn-small btn-secondary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                
                                <?php if (!$is_assigned): ?>
                                <a href="../units/quick_assign.php?tenant_id=<?php echo $tenant['id']; ?>" 
                                   class="btn btn-small btn-primary">
                                    <i class="fas fa-home"></i> Assign Unit
                                </a>
                                <?php else: ?>
                                <a href="../units/unit_profile.php?id=<?php echo $tenant['assignment_id']; ?>" 
                                   class="btn btn-small btn-primary">
                                    <i class="fas fa-eye"></i> View Unit
                                </a>
                                <?php endif; ?>
                                
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this tenant?')">
                                    <input type="hidden" name="id" value="<?php echo $tenant['id']; ?>">
                                    <button type="submit" name="delete_tenant" class="btn btn-small btn-danger">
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
                    <i class="fas fa-users"></i>
                    <h3>No Tenants Found</h3>
                    <p><?php echo $building_filter || $status_filter ? 'No tenants match your filters.' : 'Start by adding your first tenant.'; ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Add/Edit Form -->
            <div class="section form-section">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-<?php echo $mode === 'edit' ? 'edit' : 'plus-circle'; ?>"></i>
                        <?php echo $mode === 'edit' ? 'Edit Tenant' : 'Add New Tenant'; ?>
                    </h2>
                </div>
                
                <form method="POST" class="tenant-form" enctype="multipart/form-data">
                    <?php if ($mode === 'edit' && isset($editTenant['id'])): ?>
                        <input type="hidden" name="id" value="<?php echo (int)$editTenant['id']; ?>">
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="full_name">Full Name *</label>
                            <input type="text" id="full_name" name="full_name" maxlength="100" required
                                   value="<?php echo $mode === 'edit' ? htmlspecialchars($editTenant['full_name']) : ''; ?>"
                                   placeholder="Tenant full name">
                        </div>
                        <div class="form-group">
                            <label for="father_name">Father's Name</label>
                            <input type="text" id="father_name" name="father_name" maxlength="100"
                                   value="<?php echo $mode === 'edit' ? htmlspecialchars($editTenant['father_name'] ?? '') : ''; ?>"
                                   placeholder="Father's name">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone_number">Phone Number *</label>
                            <input type="text" id="phone_number" name="phone_number" maxlength="15" required
                                   value="<?php echo $mode === 'edit' ? htmlspecialchars($editTenant['phone_number']) : ''; ?>"
                                   placeholder="Primary contact number">
                        </div>
                        <div class="form-group">
                            <label for="alternate_phone">Alternate Phone</label>
                            <input type="text" id="alternate_phone" name="alternate_phone" maxlength="15"
                                   value="<?php echo $mode === 'edit' ? htmlspecialchars($editTenant['alternate_phone'] ?? '') : ''; ?>"
                                   placeholder="Alternate contact number">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" maxlength="100"
                               value="<?php echo $mode === 'edit' ? htmlspecialchars($editTenant['email'] ?? '') : ''; ?>"
                               placeholder="Email address">
                    </div>

                    <div class="form-group">
                        <label for="permanent_address">Permanent Address</label>
                        <textarea id="permanent_address" name="permanent_address" rows="3"
                                  placeholder="Full permanent address"><?php echo $mode === 'edit' ? htmlspecialchars($editTenant['permanent_address'] ?? '') : ''; ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="id_proof_type">ID Proof Type</label>
                            <select id="id_proof_type" name="id_proof_type">
                                <?php
                                $idProofTypes = ['Aadhar','PAN','Voter ID','Driving License','Passport','Ration Card','Other'];
                                $selectedProof = $mode === 'edit' ? ($editTenant['id_proof_type'] ?? 'Aadhar') : 'Aadhar';
                                foreach ($idProofTypes as $type):
                                ?>
                                    <option value="<?php echo $type; ?>" <?php echo $selectedProof === $type ? 'selected' : ''; ?>>
                                        <?php echo $type; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="id_proof_number">ID Proof Number</label>
                            <input type="text" id="id_proof_number" name="id_proof_number" maxlength="50"
                                   value="<?php echo $mode === 'edit' ? htmlspecialchars($editTenant['id_proof_number'] ?? '') : ''; ?>"
                                   placeholder="ID number">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="id_proof_file">ID Proof File</label>
                        <input type="file" id="id_proof_file" name="id_proof_file" accept=".jpg,.jpeg,.png,.pdf">
                        <?php if ($mode === 'edit' && !empty($editTenant['id_proof_file'])): ?>
                            <p>Current: <a href="../../uploads/id_proofs/<?php echo htmlspecialchars($editTenant['id_proof_file']); ?>" target="_blank">View</a></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="tenant_status">Tenant Status</label>
                        <select id="tenant_status" name="tenant_status">
                            <?php
                            $statuses = ['New','Active','Inactive','Blacklisted'];
                            $selectedStatus = $mode === 'edit' ? ($editTenant['tenant_status'] ?? 'New') : 'New';
                            foreach ($statuses as $st):
                            ?>
                                <option value="<?php echo $st; ?>" <?php echo $selectedStatus === $st ? 'selected' : ''; ?>>
                                    <?php echo $st; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="3"
                                  placeholder="Additional notes"><?php echo $mode === 'edit' ? htmlspecialchars($editTenant['notes'] ?? '') : ''; ?></textarea>
                    </div>

                    <div class="form-actions">
                        <?php if ($mode === 'edit'): ?>
                            <button type="submit" name="update_tenant" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Tenant
                            </button>
                            <a href="tenants.php<?php echo $building_filter ? '?building_id=' . $building_filter : ''; ?>" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        <?php else: ?>
                            <button type="submit" name="add_tenant" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Add Tenant
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
setTimeout(function() {
    const alert = document.querySelector('.alert');
    if (alert) {
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 300);
    }
}, 5000);
</script>

<?php include '../../includes/footer.php'; ?>
