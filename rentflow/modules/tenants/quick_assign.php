<?php
// ============================================================================
// QUICK ASSIGN TENANT - One-Click Assignment
// ============================================================================
session_start();

// Load authentication check FIRST
require_once '../../includes/auth.php';
require_once '../../config/config.php';

$owner_id = $_SESSION['owner_id'];
$message = '';
$messageType = '';

// Get unit_id from URL
$unit_id = isset($_GET['unit_id']) ? (int)$_GET['unit_id'] : 0;

// Verify unit exists and belongs to owner
$unit_sql = "SELECT u.*, b.name as building_name, b.owner_id
            FROM units u
            INNER JOIN buildings b ON u.building_id = b.id
            WHERE u.id = ? AND b.owner_id = ?";
$stmt = $conn->prepare($unit_sql);
$stmt->bind_param('ii', $unit_id, $owner_id);
$stmt->execute();
$unit = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$unit) {
    header('Location: ../units/units.php?msg=error');
    exit;
}

// Check if unit is vacant
if ($unit['status'] !== 'Vacant') {
    $_SESSION['error_message'] = 'This unit is not vacant!';
    header('Location: ../units/units.php?building_id=' . $unit['building_id']);
    exit;
}

// PROCESS ASSIGNMENT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_tenant'])) {
    $tenant_id = (int)($_POST['tenant_id'] ?? 0);
    $start_date = $_POST['start_date'] ?? date('Y-m-d');
    $monthly_rent = (float)($_POST['monthly_rent'] ?? $unit['monthly_rent']);
    $security_deposit = (float)($_POST['security_deposit'] ?? $unit['security_deposit']);
    $agreement_notes = trim($_POST['agreement_notes'] ?? '');
    
    if ($tenant_id > 0) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // 1. Create unit assignment
            $assign_sql = "INSERT INTO unit_assignments (building_id, unit_id, tenant_id, start_date, monthly_rent, security_deposit, agreement_notes)
                          VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($assign_sql);
            $stmt->bind_param('iiisdds', $unit['building_id'], $unit_id, $tenant_id, $start_date, $monthly_rent, $security_deposit, $agreement_notes);
            $stmt->execute();
            $assignment_id = $conn->insert_id;
            $stmt->close();
            
            // 2. Update unit status to Occupied
            $update_unit_sql = "UPDATE units SET status = 'Occupied' WHERE id = ?";
            $stmt = $conn->prepare($update_unit_sql);
            $stmt->bind_param('i', $unit_id);
            $stmt->execute();
            $stmt->close();
            
			// 3. Generate rolling rent items up to today (no future pre-generation)
			$current_start = $start_date;  // e.g., '2025-08-12'
			$today = date('Y-m-d');

			while (strtotime($current_start) <= strtotime($today)) {
			    // Calculate period end: +1 month -1 day (e.g., Aug12 → Sep11)
			    $month_end = date('Y-m-d', strtotime($current_start . ' +1 month -1 day'));
			    
			    // Due date: 12th of next month (e.g., Aug12-Sep11 period → due Sep12)
			    $due_date = date('Y-m-d', strtotime($current_start . ' +1 month'));
			    
			    // Readable description
			    $description = "Rent " . date('d M', strtotime($current_start)) . " - " . date('d M Y', strtotime($month_end));

			    // Check if this period already exists (prevent duplicates)
			    $check_sql = "SELECT id FROM rent_items WHERE assignment_id = ? AND month_start = ?";
			    $check_stmt = $conn->prepare($check_sql);
			    $check_stmt->bind_param('is', $assignment_id, $current_start);
			    $check_stmt->execute();
			    $exists = $check_stmt->get_result()->num_rows > 0;
			    $check_stmt->close();

			    // Insert only if period doesn't exist
			    if (!$exists) {
			        $rent_sql = "INSERT INTO rent_items (assignment_id, month_start, month_end, amount, status, due_date, description)
			                     VALUES (?, ?, ?, ?, 'Pending', ?, ?)";
			        $stmt = $conn->prepare($rent_sql);
			        $stmt->bind_param('issdss', $assignment_id, $current_start, $month_end, $monthly_rent, $due_date, $description);
			        $stmt->execute();
			        $stmt->close();
			    }

			    // Move to next period (+1 month, same day)
			    $current_start = date('Y-m-d', strtotime($current_start . ' +1 month'));
			}

            // Commit transaction
            $conn->commit();
            
            // Success - redirect
            header('Location: ../units/units.php?msg=assigned&building_id=' . $unit['building_id']);
            exit;
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            $message = 'Error assigning tenant: ' . $e->getMessage();
            $messageType = 'error';
        }
    } else {
        $message = 'Please select a tenant.';
        $messageType = 'error';
    }
}

// Fetch available tenants (not currently assigned to any unit)
// Show all statuses: New, Active, Inactive, Blacklisted (sorted by priority)
$tenants_sql = "SELECT t.* 
               FROM tenants t
               WHERE t.id NOT IN (
                   SELECT ua.tenant_id 
                   FROM unit_assignments ua 
                   WHERE ua.end_date IS NULL
               )
               ORDER BY 
                   CASE 
                       WHEN t.tenant_status = 'New' THEN 1
                       WHEN t.tenant_status = 'Active' THEN 2
                       WHEN t.tenant_status = 'Inactive' THEN 3
                       WHEN t.tenant_status = 'Blacklisted' THEN 4
                       ELSE 5
                   END,
                   t.full_name ASC";
$tenants = $conn->query($tenants_sql);


$pageTitle = 'Quick Assign Tenant - RentFlow';
include '../../includes/header.php';
?>

<link rel="stylesheet" href="../../assets/css/quick_assign.css">

<div class="main-content">
    <div class="page-wrapper">
        
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-left">
                <h1 class="page-title">
                    <i class="fas fa-user-plus"></i>
                    Quick Assign Tenant
                </h1>
                <p class="page-subtitle">Assign a tenant to <?php echo htmlspecialchars($unit['unit_name']); ?></p>
            </div>
            <div class="page-header-right">
                <a href="../units/units.php?building_id=<?php echo $unit['building_id']; ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back to Units
                </a>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>

        <!-- Quick Assign Form -->
        <div class="assign-container">
            
            <!-- Unit Info Card -->
            <div class="unit-info-card">
                <div class="card-header">
                    <i class="fas fa-door-open"></i>
                    <h3>Unit Details</h3>
                </div>
                <div class="card-body">
                    <div class="info-row">
                        <span class="label">Building:</span>
                        <span class="value"><?php echo htmlspecialchars($unit['building_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Unit:</span>
                        <span class="value"><?php echo htmlspecialchars($unit['unit_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Type:</span>
                        <span class="value"><?php echo htmlspecialchars($unit['unit_type']); ?></span>
                    </div>
                    <?php if ($unit['floor']): ?>
                    <div class="info-row">
                        <span class="label">Floor:</span>
                        <span class="value"><?php echo htmlspecialchars($unit['floor']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="info-row">
                        <span class="label">Monthly Rent:</span>
                        <span class="value highlight">₹<?php echo number_format($unit['monthly_rent'], 0); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Security Deposit:</span>
                        <span class="value highlight">₹<?php echo number_format($unit['security_deposit'], 0); ?></span>
                    </div>
                    <?php if ($unit['description']): ?>
                    <div class="info-row full-width">
                        <span class="label">Description:</span>
                        <span class="value"><?php echo htmlspecialchars($unit['description']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Assignment Form -->
            <div class="assign-form-card">
                <div class="card-header">
                    <i class="fas fa-file-signature"></i>
                    <h3>Assignment Details</h3>
                </div>
                <div class="card-body">
                    
                    <?php if ($tenants->num_rows > 0): ?>
                    
                    <form method="POST" class="assign-form">
                        
					<div class="form-group">
					    <label for="tenant_id">Select Tenant *</label>
					    <select id="tenant_id" name="tenant_id" required onchange="updateTenantInfo(this)">
					        <option value="">-- Choose a tenant --</option>
					        <?php 
					        // Reset pointer and fetch all tenants with status in brackets
					        $tenants->data_seek(0);
					        while ($tenant = $tenants->fetch_assoc()): 
					            // Determine status emoji
					            $status_emoji = match($tenant['tenant_status']) {
					                'New' => '🆕',
					                'Active' => '✅',
					                'Inactive' => '⏸️',
					                'Blacklisted' => '⛔',
					                default => '📋'
					            };
					        ?>
					        <option value="<?php echo $tenant['id']; ?>" 
					                data-phone="<?php echo htmlspecialchars($tenant['phone_number']); ?>"
					                data-email="<?php echo htmlspecialchars($tenant['email'] ?? ''); ?>"
					                data-status="<?php echo htmlspecialchars($tenant['tenant_status']); ?>"
					                <?php echo $tenant['tenant_status'] === 'Blacklisted' ? 'style="color: #dc2626; font-weight: bold;"' : ''; ?>>
					            <?php echo $status_emoji . ' ' . htmlspecialchars($tenant['full_name']); ?>
					            <?php if ($tenant['phone_number']): ?>
					            - <?php echo htmlspecialchars($tenant['phone_number']); ?>
					            <?php endif; ?>
					            [<?php echo strtoupper($tenant['tenant_status']); ?>]
					        </option>
					        <?php endwhile; ?>
					    </select>
					</div>

                        
                        <!-- Tenant Quick Info Display -->
                        <div id="tenant-quick-info" class="tenant-quick-info" style="display: none;">
                            <div class="quick-info-item">
                                <i class="fas fa-phone"></i>
                                <span id="tenant-phone"></span>
                            </div>
                            <div class="quick-info-item">
                                <i class="fas fa-envelope"></i>
                                <span id="tenant-email"></span>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="start_date">Start Date *</label>
                                <input type="date" 
                                       id="start_date" 
                                       name="start_date" 
                                       value="<?php echo date('Y-m-d'); ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="monthly_rent">Monthly Rent *</label>
                                <input type="number" 
                                       id="monthly_rent" 
                                       name="monthly_rent" 
                                       step="0.01"
                                       value="<?php echo $unit['monthly_rent']; ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="security_deposit">Security Deposit *</label>
                            <input type="number" 
                                   id="security_deposit" 
                                   name="security_deposit" 
                                   step="0.01"
                                   value="<?php echo $unit['security_deposit']; ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="agreement_notes">Agreement Notes</label>
                            <textarea id="agreement_notes" 
                                      name="agreement_notes" 
                                      rows="4" 
                                      placeholder="Add any special terms or notes about this rental agreement"></textarea>
                        </div>
                        
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            <div>
                                <strong>Note:</strong> This will:
                                <ul>
                                    <li>Assign the tenant to this unit</li>
                                    <li>Change unit status to "Occupied"</li>
                                    <li>Generate the first month's rent automatically</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="assign_tenant" class="btn btn-primary btn-large">
                                <i class="fas fa-check"></i>
                                Assign Tenant to Unit
                            </button>
                            <a href="../units/units.php?building_id=<?php echo $unit['building_id']; ?>" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                                Cancel
                            </a>
                        </div>
                    </form>
                    
                    <?php else: ?>
                    
                    <div class="empty-state">
                        <i class="fas fa-users-slash"></i>
                        <h3>No Available Tenants</h3>
                        <p>All tenants are currently assigned to units.</p>
                        <p>Create a new tenant first or end an existing assignment.</p>
                        <a href="../tenants/tenants.php?action=add" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i>
                            Add New Tenant
                        </a>
                    </div>
                    
                    <?php endif; ?>
                    
                </div>
            </div>

        </div>

    </div>
</div>

<script>
// Update tenant quick info when tenant is selected
function updateTenantInfo(select) {
    const selectedOption = select.options[select.selectedIndex];
    const quickInfo = document.getElementById('tenant-quick-info');
    
    if (select.value) {
        const phone = selectedOption.getAttribute('data-phone');
        const email = selectedOption.getAttribute('data-email');
        
        document.getElementById('tenant-phone').textContent = phone || 'N/A';
        document.getElementById('tenant-email').textContent = email || 'N/A';
        
        quickInfo.style.display = 'flex';
    } else {
        quickInfo.style.display = 'none';
    }
}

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
