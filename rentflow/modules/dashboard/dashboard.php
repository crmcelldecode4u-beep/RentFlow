<?php
/**
 * RentFlow - Dashboard (ENHANCED)
 * 
 * Main dashboard with comprehensive statistics
 * 
 * @package RentFlow
 * @version 1.0.1
 */

// Page configuration
$page_title = "Dashboard";
$page_css = "dashboard.css";

// Load authentication check FIRST
require_once '../../includes/auth.php';

// Then load configuration
require_once '../../config/config.php';

// Include header
include '../../includes/header.php';

// ============================================================================
// FETCH STATISTICS
// ============================================================================

$owner_id = $_SESSION['owner_id'];

// Total Buildings
$buildings_sql = "SELECT COUNT(*) as total FROM buildings WHERE owner_id = ?";
$stmt = $conn->prepare($buildings_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$total_buildings = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Total Units
$units_sql = "SELECT 
                COUNT(*) as total_units,
                SUM(CASE WHEN u.status = 'Occupied' THEN 1 ELSE 0 END) as occupied_units,
                SUM(CASE WHEN u.status = 'Vacant' THEN 1 ELSE 0 END) as vacant_units
              FROM units u
              JOIN buildings b ON u.building_id = b.id
              WHERE b.owner_id = ?";
$stmt = $conn->prepare($units_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$units_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Total Tenants (Active)
$tenants_sql = "SELECT COUNT(DISTINCT ua.tenant_id) as total 
                FROM unit_assignments ua
                JOIN buildings b ON ua.building_id = b.id
                WHERE b.owner_id = ? AND ua.end_date IS NULL";
$stmt = $conn->prepare($tenants_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$total_tenants = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Monthly Revenue Collection (Current Month)
$current_month = date('Y-m-01');
$revenue_sql = "SELECT 
                    COALESCE(SUM(p.amount), 0) as total_collected
                FROM payments p
                JOIN unit_assignments ua ON p.assignment_id = ua.id
                JOIN buildings b ON ua.building_id = b.id
                WHERE b.owner_id = ? 
                AND p.payment_date >= ?";
$stmt = $conn->prepare($revenue_sql);
$stmt->bind_param("is", $owner_id, $current_month);
$stmt->execute();
$monthly_revenue = $stmt->get_result()->fetch_assoc()['total_collected'];
$stmt->close();

$rentDueSql = "SELECT COALESCE(SUM(ri.amount - ri.amount_paid), 0) as totaldue 
               FROM rent_items ri 
               JOIN unit_assignments ua ON ri.assignment_id = ua.id
               JOIN buildings b ON ua.building_id = b.id 
               WHERE b.owner_id = ? AND ri.status IN ('Pending','Overdue','Partially Paid')";
$stmt = $conn->prepare($rentDueSql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$totalRentDueRow = $stmt->get_result()->fetch_assoc();
$totalRentDue = $totalRentDueRow['totaldue'];
$stmt->close();

$billDueSql = "SELECT COALESCE(SUM(b.amount - b.amount_paid), 0) as totaldue 
               FROM bills b 
               JOIN unit_assignments ua ON b.assignment_id = ua.id
               JOIN buildings bld ON ua.building_id = bld.id 
               WHERE bld.owner_id = ? AND b.status IN ('Pending','Overdue','Partially Paid')";
$stmt = $conn->prepare($billDueSql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$totalBillDueRow = $stmt->get_result()->fetch_assoc();
$totalBillDue = $totalBillDueRow['totaldue'];
$stmt->close();

// NEW: Total Rent Collected (All Time)
$rent_collected_sql = "SELECT 
                        COALESCE(SUM(pa.amount), 0) as total_collected
                    FROM payment_allocations pa
                    JOIN payments p ON pa.payment_id = p.id
                    JOIN unit_assignments ua ON p.assignment_id = ua.id
                    JOIN buildings b ON ua.building_id = b.id
                    WHERE b.owner_id = ? 
                    AND pa.item_type = 'RENT'";
$stmt = $conn->prepare($rent_collected_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$total_rent_collected = $stmt->get_result()->fetch_assoc()['total_collected'];
$stmt->close();

// NEW: Total Bill Collected (All Time)
$bill_collected_sql = "SELECT 
                        COALESCE(SUM(pa.amount), 0) as total_collected
                    FROM payment_allocations pa
                    JOIN payments p ON pa.payment_id = p.id
                    JOIN unit_assignments ua ON p.assignment_id = ua.id
                    JOIN buildings b ON ua.building_id = b.id
                    WHERE b.owner_id = ? 
                    AND pa.item_type = 'BILL'";
$stmt = $conn->prepare($bill_collected_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$total_bill_collected = $stmt->get_result()->fetch_assoc()['total_collected'];
$stmt->close();

// Pending Payments Count
$pending_sql = "SELECT 
                    COUNT(*) as pending_count
                FROM rent_items ri
                JOIN unit_assignments ua ON ri.assignment_id = ua.id
                JOIN buildings b ON ua.building_id = b.id
                WHERE b.owner_id = ? 
                AND ri.status IN ('Pending', 'Overdue', 'Partially Paid')";
$stmt = $conn->prepare($pending_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$pending_count = $stmt->get_result()->fetch_assoc()['pending_count'];
$stmt->close();

// Overdue Payments
$overdue_sql = "SELECT 
                    COUNT(*) as overdue_count,
                    COALESCE(SUM(ri.amount - ri.amount_paid), 0) as overdue_amount
                FROM rent_items ri
                JOIN unit_assignments ua ON ri.assignment_id = ua.id
                JOIN buildings b ON ua.building_id = b.id
                WHERE b.owner_id = ? 
                AND ri.status = 'Overdue'";
$stmt = $conn->prepare($overdue_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$overdue_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

// NEW: Tenant with Most Due
$most_due_sql = "SELECT 
                    t.full_name,
                    t.phone_number,
                    b.name as building_name,
                    u.unit_name,
                    COALESCE(SUM(ri.amount - ri.amount_paid), 0) + 
                    COALESCE(SUM(bl.amount - bl.amount_paid), 0) as total_due
                FROM tenants t
                JOIN unit_assignments ua ON t.id = ua.tenant_id
                JOIN buildings b ON ua.building_id = b.id
                JOIN units u ON ua.unit_id = u.id
                LEFT JOIN rent_items ri ON ua.id = ri.assignment_id AND ri.status IN ('Pending', 'Overdue', 'Partially Paid')
                LEFT JOIN bills bl ON ua.id = bl.assignment_id AND bl.status IN ('Pending', 'Overdue', 'Partially Paid')
                WHERE b.owner_id = ? AND ua.end_date IS NULL
                GROUP BY t.id, t.full_name, t.phone_number, b.name, u.unit_name
                HAVING total_due > 0
                ORDER BY total_due DESC
                LIMIT 1";
$stmt = $conn->prepare($most_due_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$most_due_result = $stmt->get_result();
$most_due_tenant = $most_due_result->num_rows > 0 ? $most_due_result->fetch_assoc() : null;
$stmt->close();

// NEW: Tenant with Least Due (but has some due)
$least_due_sql = "SELECT 
                    t.full_name,
                    t.phone_number,
                    b.name as building_name,
                    u.unit_name,
                    COALESCE(SUM(ri.amount - ri.amount_paid), 0) + 
                    COALESCE(SUM(bl.amount - bl.amount_paid), 0) as total_due
                FROM tenants t
                JOIN unit_assignments ua ON t.id = ua.tenant_id
                JOIN buildings b ON ua.building_id = b.id
                JOIN units u ON ua.unit_id = u.id
                LEFT JOIN rent_items ri ON ua.id = ri.assignment_id AND ri.status IN ('Pending', 'Overdue', 'Partially Paid')
                LEFT JOIN bills bl ON ua.id = bl.assignment_id AND bl.status IN ('Pending', 'Overdue', 'Partially Paid')
                WHERE b.owner_id = ? AND ua.end_date IS NULL
                GROUP BY t.id, t.full_name, t.phone_number, b.name, u.unit_name
                HAVING total_due > 0
                ORDER BY total_due ASC
                LIMIT 1";
$stmt = $conn->prepare($least_due_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$least_due_result = $stmt->get_result();
$least_due_tenant = $least_due_result->num_rows > 0 ? $least_due_result->fetch_assoc() : null;
$stmt->close();

// Recent Payments (Last 5)
$recent_payments_sql = "SELECT 
                            p.id,
                            p.payment_date,
                            p.amount,
                            p.payment_method,
                            t.full_name as tenant_name,
                            b.name as building_name,
                            u.unit_name
                        FROM payments p
                        JOIN unit_assignments ua ON p.assignment_id = ua.id
                        JOIN tenants t ON ua.tenant_id = t.id
                        JOIN units u ON ua.unit_id = u.id
                        JOIN buildings b ON ua.building_id = b.id
                        WHERE b.owner_id = ?
                        ORDER BY p.payment_date DESC, p.created_at DESC
                        LIMIT 5";
$stmt = $conn->prepare($recent_payments_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$recent_payments = $stmt->get_result();
$stmt->close();

// Upcoming Due Dates (Next 7 days)
$upcoming_sql = "SELECT 
                    ri.id,
                    ri.due_date,
                    ri.amount,
                    ri.amount_paid,
                    ri.status,
                    t.full_name as tenant_name,
                    t.phone_number,
                    b.name as building_name,
                    u.unit_name
                FROM rent_items ri
                JOIN unit_assignments ua ON ri.assignment_id = ua.id
                JOIN tenants t ON ua.tenant_id = t.id
                JOIN units u ON ua.unit_id = u.id
                JOIN buildings b ON ua.building_id = b.id
                WHERE b.owner_id = ?
                AND ri.status IN ('Pending', 'Partially Paid')
                AND ri.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                ORDER BY ri.due_date ASC
                LIMIT 5";
$stmt = $conn->prepare($upcoming_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$upcoming_dues = $stmt->get_result();
$stmt->close();
?>

<!-- Dashboard Content -->
<div class="dashboard-container">

<!-- NEW: Quick Actions Panel -->
<div class="quick-actions-panel">
    <div class="quick-actions-container">
        <h3 class="quick-actions-title">
            <i class="fas fa-bolt"></i>
            Quick Actions
        </h3>
        
        <div class="quick-actions-grid">
            <!-- Record Payment -->
            <button class="quick-action-btn" onclick="openQuickAction('payment')">
                <div class="action-icon payment-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="action-content">
                    <h4>Record Payment</h4>
                    <p>Add rent payment</p>
                </div>
            </button>
            
            <!-- Add Expense -->
            <button class="quick-action-btn" onclick="openQuickAction('expense')">
                <div class="action-icon expense-icon">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="action-content">
                    <h4>Add Expense</h4>
                    <p>Record new expense</p>
                </div>
            </button>
            
            <!-- Add Tenant -->
            <button class="quick-action-btn" onclick="openQuickAction('tenant')">
                <div class="action-icon tenant-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="action-content">
                    <h4>Add Tenant</h4>
                    <p>Register new tenant</p>
                </div>
            </button>
            
            <!-- Send SMS Reminder -->
            <button class="quick-action-btn" onclick="openQuickAction('sms')">
                <div class="action-icon sms-icon">
                    <i class="fas fa-sms"></i>
                </div>
                <div class="action-content">
                    <h4>Send Reminder</h4>
                    <p>SMS to tenants</p>
                </div>
            </button>
            
            <!-- Generate Report -->
            <button class="quick-action-btn" onclick="openQuickAction('report')">
                <div class="action-icon report-icon">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <div class="action-content">
                    <h4>Generate Report</h4>
                    <p>Monthly summary</p>
                </div>
            </button>
            
            <!-- Add Maintenance -->
            <button class="quick-action-btn" onclick="openQuickAction('maintenance')">
                <div class="action-icon maintenance-icon">
                    <i class="fas fa-tools"></i>
                </div>
                <div class="action-content">
                    <h4>Maintenance</h4>
                    <p>Log new request</p>
                </div>
            </button>
        </div>
    </div>
</div>

<!-- Quick Action Modals -->

<!-- 1. Record Payment Modal -->
<div id="paymentModal" class="quick-modal">
    <div class="quick-modal-content">
        <div class="quick-modal-header">
            <h3><i class="fas fa-money-bill-wave"></i> Record Payment</h3>
            <button class="quick-modal-close" onclick="closeQuickAction('payment')">&times;</button>
        </div>
        <form action="../payments/process_payment.php" method="POST" class="quick-form">
            <div class="form-row">
                <div class="form-group">
                    <label>Tenant *</label>
                    <select name="tenant_id" required class="form-control">
                        <option value="">Select Tenant</option>
                        <?php
                        $tenants_sql = "SELECT t.id, t.full_name, b.name as building_name, u.unit_name
                                      FROM tenants t
                                      JOIN unit_assignments ua ON t.id = ua.tenant_id
                                      JOIN buildings b ON ua.building_id = b.id
                                      JOIN units u ON ua.unit_id = u.id
                                      WHERE b.owner_id = ? AND ua.end_date IS NULL
                                      ORDER BY t.full_name";
                        $stmt = $conn->prepare($tenants_sql);
                        $stmt->bind_param("i", $owner_id);
                        $stmt->execute();
                        $tenants_list = $stmt->get_result();
                        while ($tenant = $tenants_list->fetch_assoc()) {
                            echo "<option value='{$tenant['id']}'>{$tenant['full_name']} - {$tenant['building_name']} {$tenant['unit_name']}</option>";
                        }
                        $stmt->close();
                        ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Amount *</label>
                    <input type="number" name="amount" step="0.01" required class="form-control" placeholder="Enter amount">
                </div>
                <div class="form-group">
                    <label>Payment Date *</label>
                    <input type="date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required class="form-control">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment_method" class="form-control">
                        <option value="Cash">Cash</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="UPI">UPI</option>
                        <option value="Cheque">Cheque</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Reference Number</label>
                    <input type="text" name="reference_number" class="form-control" placeholder="Transaction ID">
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeQuickAction('payment')">Cancel</button>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-check"></i> Record Payment
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 2. Add Expense Modal -->
<div id="expenseModal" class="quick-modal">
    <div class="quick-modal-content">
        <div class="quick-modal-header">
            <h3><i class="fas fa-receipt"></i> Add Expense</h3>
            <button class="quick-modal-close" onclick="closeQuickAction('expense')">&times;</button>
        </div>
        <form action="../expenses/add_expense.php" method="POST" class="quick-form">
            <div class="form-row">
                <div class="form-group">
                    <label>Building</label>
                    <select name="building_id" class="form-control">
                        <option value="">All Properties</option>
                        <?php
                        $buildings_sql = "SELECT id, name FROM buildings WHERE owner_id = ? ORDER BY name";
                        $stmt = $conn->prepare($buildings_sql);
                        $stmt->bind_param("i", $owner_id);
                        $stmt->execute();
                        $buildings_list = $stmt->get_result();
                        while ($building = $buildings_list->fetch_assoc()) {
                            echo "<option value='{$building['id']}'>{$building['name']}</option>";
                        }
                        $stmt->close();
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" required class="form-control">
                        <option value="Maintenance">Maintenance</option>
                        <option value="Utilities">Utilities</option>
                        <option value="Repairs">Repairs</option>
                        <option value="Cleaning">Cleaning</option>
                        <option value="Security">Security</option>
                        <option value="Insurance">Insurance</option>
                        <option value="Property Tax">Property Tax</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Amount *</label>
                    <input type="number" name="amount" step="0.01" required class="form-control" placeholder="Enter amount">
                </div>
                <div class="form-group">
                    <label>Expense Date *</label>
                    <input type="date" name="expense_date" value="<?php echo date('Y-m-d'); ?>" required class="form-control">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group full-width">
                    <label>Description *</label>
                    <textarea name="description" required class="form-control" rows="3" placeholder="Enter expense details"></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeQuickAction('expense')">Cancel</button>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-check"></i> Add Expense
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 3. Add Tenant Modal -->
<div id="tenantModal" class="quick-modal">
    <div class="quick-modal-content">
        <div class="quick-modal-header">
            <h3><i class="fas fa-user-plus"></i> Add New Tenant</h3>
            <button class="quick-modal-close" onclick="closeQuickAction('tenant')">&times;</button>
        </div>
        <form action="../tenants/add_tenant.php" method="POST" class="quick-form">
            <div class="form-row">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" required class="form-control" placeholder="Enter tenant name">
                </div>
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone_number" required class="form-control" placeholder="10-digit number">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" placeholder="tenant@example.com">
                </div>
                <div class="form-group">
                    <label>ID Proof Type</label>
                    <select name="id_proof_type" class="form-control">
                        <option value="Aadhar">Aadhar Card</option>
                        <option value="PAN">PAN Card</option>
                        <option value="Passport">Passport</option>
                        <option value="Driving License">Driving License</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>ID Proof Number</label>
                    <input type="text" name="id_proof_number" class="form-control" placeholder="Enter ID number">
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeQuickAction('tenant')">Cancel</button>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-check"></i> Add Tenant
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 4. Send SMS Reminder Modal -->
<div id="smsModal" class="quick-modal">
    <div class="quick-modal-content">
        <div class="quick-modal-header">
            <h3><i class="fas fa-sms"></i> Send SMS Reminder</h3>
            <button class="quick-modal-close" onclick="closeQuickAction('sms')">&times;</button>
        </div>
        <form action="../notifications/send_sms.php" method="POST" class="quick-form">
            <div class="form-row">
                <div class="form-group full-width">
                    <label>Recipients *</label>
                    <select name="recipients[]" multiple required class="form-control" style="height: 150px;">
                        <option value="all_overdue">All Tenants with Overdue Payments</option>
                        <option value="all_tenants">All Active Tenants</option>
                        <optgroup label="Individual Tenants">
                            <?php
                            $tenants_list->data_seek(0);
                            while ($tenant = $tenants_list->fetch_assoc()) {
                                echo "<option value='{$tenant['id']}'>{$tenant['full_name']} - {$tenant['building_name']} {$tenant['unit_name']}</option>";
                            }
                            ?>
                        </optgroup>
                    </select>
                    <small>Hold Ctrl/Cmd to select multiple</small>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group full-width">
                    <label>Message Template</label>
                    <select class="form-control" onchange="fillSMSTemplate(this.value)">
                        <option value="">Custom Message</option>
                        <option value="payment_reminder">Payment Reminder</option>
                        <option value="overdue_notice">Overdue Notice</option>
                        <option value="lease_expiry">Lease Expiry Reminder</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group full-width">
                    <label>Message *</label>
                    <textarea name="message" id="smsMessage" required class="form-control" rows="4" 
                              placeholder="Enter your message (max 160 characters)" maxlength="160"></textarea>
                    <small id="charCount">0/160 characters</small>
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeQuickAction('sms')">Cancel</button>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-paper-plane"></i> Send SMS
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 5. Generate Report Modal -->
<div id="reportModal" class="quick-modal">
    <div class="quick-modal-content">
        <div class="quick-modal-header">
            <h3><i class="fas fa-file-pdf"></i> Generate Report</h3>
            <button class="quick-modal-close" onclick="closeQuickAction('report')">&times;</button>
        </div>
        <form action="../reports/generate_report.php" method="POST" target="_blank" class="quick-form">
            <div class="form-row">
                <div class="form-group">
                    <label>Report Type *</label>
                    <select name="report_type" required class="form-control">
                        <option value="monthly_summary">Monthly Summary</option>
                        <option value="rent_collection">Rent Collection Report</option>
                        <option value="expense_report">Expense Report</option>
                        <option value="occupancy_report">Occupancy Report</option>
                        <option value="tenant_list">Tenant Directory</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Start Date *</label>
                    <input type="date" name="start_date" value="<?php echo date('Y-m-01'); ?>" required class="form-control">
                </div>
                <div class="form-group">
                    <label>End Date *</label>
                    <input type="date" name="end_date" value="<?php echo date('Y-m-d'); ?>" required class="form-control">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Building (Optional)</label>
                    <select name="building_id" class="form-control">
                        <option value="">All Buildings</option>
                        <?php
                        $buildings_list->data_seek(0);
                        while ($building = $buildings_list->fetch_assoc()) {
                            echo "<option value='{$building['id']}'>{$building['name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Format *</label>
                    <select name="format" required class="form-control">
                        <option value="pdf">PDF</option>
                        <option value="excel">Excel</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeQuickAction('report')">Cancel</button>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-download"></i> Generate Report
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 6. Add Maintenance Modal -->
<div id="maintenanceModal" class="quick-modal">
    <div class="quick-modal-content">
        <div class="quick-modal-header">
            <h3><i class="fas fa-tools"></i> Log Maintenance Request</h3>
            <button class="quick-modal-close" onclick="closeQuickAction('maintenance')">&times;</button>
        </div>
        <form action="../maintenance/add_request.php" method="POST" class="quick-form">
            <div class="form-row">
                <div class="form-group">
                    <label>Unit *</label>
                    <select name="unit_id" required class="form-control">
                        <option value="">Select Unit</option>
                        <?php
                        $units_sql = "SELECT u.id, b.name as building_name, u.unit_name
                                    FROM units u
                                    JOIN buildings b ON u.building_id = b.id
                                    WHERE b.owner_id = ?
                                    ORDER BY b.name, u.unit_name";
                        $stmt = $conn->prepare($units_sql);
                        $stmt->bind_param("i", $owner_id);
                        $stmt->execute();
                        $units_list = $stmt->get_result();
                        while ($unit = $units_list->fetch_assoc()) {
                            echo "<option value='{$unit['id']}'>{$unit['building_name']} - {$unit['unit_name']}</option>";
                        }
                        $stmt->close();
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Priority *</label>
                    <select name="priority" required class="form-control">
                        <option value="Low">Low</option>
                        <option value="Medium" selected>Medium</option>
                        <option value="High">High</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group full-width">
                    <label>Title *</label>
                    <input type="text" name="title" required class="form-control" placeholder="Brief description">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group full-width">
                    <label>Description *</label>
                    <textarea name="description" required class="form-control" rows="3" placeholder="Detailed description of the issue"></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeQuickAction('maintenance')">Cancel</button>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-check"></i> Submit Request
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Quick Actions JavaScript
function openQuickAction(action) {
    const modal = document.getElementById(action + 'Modal');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeQuickAction(action) {
    const modal = document.getElementById(action + 'Modal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('quick-modal')) {
        event.target.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// SMS Character Counter
const smsTextarea = document.getElementById('smsMessage');
if (smsTextarea) {
    smsTextarea.addEventListener('input', function() {
        const charCount = document.getElementById('charCount');
        charCount.textContent = this.value.length + '/160 characters';
    });
}

// SMS Template Filler
function fillSMSTemplate(template) {
    const smsTextarea = document.getElementById('smsMessage');
    const templates = {
        'payment_reminder': 'Dear Tenant, this is a reminder that your rent payment is due. Please make the payment at your earliest convenience. Thank you.',
        'overdue_notice': 'Dear Tenant, your rent payment is overdue. Please clear the dues immediately to avoid late fees. Contact us for queries.',
        'lease_expiry': 'Dear Tenant, your lease agreement is expiring soon. Please contact us to discuss renewal terms. Thank you.'
    };
    if (template && templates[template]) {
        smsTextarea.value = templates[template];
        document.getElementById('charCount').textContent = templates[template].length + '/160 characters';
    }
}

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const modals = document.querySelectorAll('.quick-modal');
        modals.forEach(modal => {
            if (modal.style.display === 'flex') {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    }
});
</script>

    <!-- Page Header -->
    <div class="page-header">
        <div class="header-left">
            <h1>Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['owner_name']); ?>!</p>
        </div>
        <div class="header-right">
            <div class="date-display">
                <i class="fas fa-calendar-alt"></i>
                <span><?php echo date('l, F j, Y'); ?></span>
            </div>
        </div>
    </div>

    <!-- Primary Statistics Cards (4 Cards) -->
    <div class="stats-grid">
        <!-- Total Buildings -->
        <div class="stat-card card-blue">
            <div class="stat-icon">
                <i class="fas fa-building"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $total_buildings; ?></h3>
                <p>Total Buildings</p>
            </div>
            <a href="<?php echo BASE_URL; ?>modules/buildings/buildings.php" class="stat-link">
                View Details <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <!-- Total Units -->
        <div class="stat-card card-green">
            <div class="stat-icon">
                <i class="fas fa-door-open"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $units_data['total_units']; ?></h3>
                <p>Total Units</p>
                <div class="stat-details">
                    <span class="badge badge-success"><?php echo $units_data['occupied_units']; ?> Occupied</span>
                    <span class="badge badge-warning"><?php echo $units_data['vacant_units']; ?> Vacant</span>
                </div>
            </div>
            <a href="<?php echo BASE_URL; ?>modules/units/units.php" class="stat-link">
                View Details <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <!-- Active Tenants -->
        <div class="stat-card card-purple">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $total_tenants; ?></h3>
                <p>Active Tenants</p>
            </div>
            <a href="<?php echo BASE_URL; ?>modules/tenants/tenants.php" class="stat-link">
                View Details <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <!-- Monthly Revenue -->
        <div class="stat-card card-orange">
            <div class="stat-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-content">
                <h3>₹<?php echo number_format($monthly_revenue, 2); ?></h3>
                <p>Revenue This Month</p>
                <div class="stat-details">
                    <span class="text-muted"><?php echo date('F Y'); ?></span>
                </div>
            </div>
            <a href="<?php echo BASE_URL; ?>modules/payments/payments.php" class="stat-link">
                View Payments <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>

    <!-- Two Column Layout -->
    <div class="dashboard-grid">
        <!-- Recent Payments -->
        <div class="dashboard-card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-money-check-alt"></i>
                    Recent Payments
                </h2>
                <a href="<?php echo BASE_URL; ?>modules/payments/payments.php" class="btn btn-sm btn-primary">
                    View All
                </a>
            </div>
            <div class="card-body">
                <?php if ($recent_payments->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Tenant</th>
                                <th>Property</th>
                                <th>Amount</th>
                                <th>Method</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($payment = $recent_payments->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                                <td><?php echo htmlspecialchars($payment['tenant_name']); ?></td>
                                <td>
                                    <small><?php echo htmlspecialchars($payment['building_name']); ?></small><br>
                                    <strong><?php echo htmlspecialchars($payment['unit_name']); ?></strong>
                                </td>
                                <td class="text-success"><strong>₹<?php echo number_format($payment['amount'], 2); ?></strong></td>
                                <td>
                                    <span class="badge badge-info"><?php echo htmlspecialchars($payment['payment_method']); ?></span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No recent payments</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Upcoming Due Dates -->
        <div class="dashboard-card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-calendar-check"></i>
                    Upcoming Due Dates
                </h2>
                <span class="badge badge-info">Next 7 Days</span>
            </div>
            <div class="card-body">
                <?php if ($upcoming_dues->num_rows > 0): ?>
                <div class="due-list">
                    <?php while ($due = $upcoming_dues->fetch_assoc()): ?>
                    <div class="due-item">
                        <div class="due-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="due-info">
                            <h4><?php echo htmlspecialchars($due['tenant_name']); ?></h4>
                            <p>
                                <?php echo htmlspecialchars($due['building_name']); ?> - 
                                <?php echo htmlspecialchars($due['unit_name']); ?>
                            </p>
                            <div class="due-meta">
                                <span class="due-date">
                                    <i class="fas fa-calendar"></i>
                                    Due: <?php echo date('d M Y', strtotime($due['due_date'])); ?>
                                </span>
                                <span class="due-amount">
                                    ₹<?php echo number_format($due['amount'] - $due['amount_paid'], 2); ?>
                                </span>
                            </div>
                        </div>
                        <div class="due-actions">
                            <a href="tel:<?php echo $due['phone_number']; ?>" class="btn-icon" title="Call">
                                <i class="fas fa-phone"></i>
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>No upcoming dues</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
	

	<!-- NEW: Maintenance Requests Widget - PLACEHOLDER -->
	<div class="maintenance-section">
	    <h2 class="section-title">
	        <i class="fas fa-tools"></i>
	        Maintenance Requests
	    </h2>
	    
	    <div class="dashboard-card">
	        <div class="card-header">
	            <h2>
	                <i class="fas fa-tools"></i>
	                Maintenance System
	            </h2>
	            <span class="badge badge-info">Coming Soon</span>
	        </div>
	        <div class="card-body">
	            <div class="empty-state">
	                <i class="fas fa-wrench" style="font-size: 48px; color: #d1d5db; margin-bottom: 15px;"></i>
	                <p style="font-size: 16px; font-weight: 600; margin-bottom: 8px;">Maintenance Tracking System</p>
	                <small style="color: #6b7280;">Track and manage property maintenance requests</small>
	                <div style="margin-top: 20px;">
	                    <a href="../maintenance/maintenance.php" class="btn btn-primary" style="padding: 10px 20px; text-decoration: none; background: #667eea; color: white; border-radius: 8px; display: inline-block;">
	                        <i class="fas fa-plus"></i> Set Up Maintenance
	                    </a>
	                </div>
	            </div>
	        </div>
	    </div>
	</div>


	
	<!-- NEW: Tenant Due Tables (Side by Side) -->
	<div class="tenant-due-section">
	    <h2 class="section-title">
	        <i class="fas fa-list-alt"></i>
	        Tenant Payment Status
	    </h2>
	    
	    <div class="due-tables-grid">
	        <!-- Left Side: Tenants Sorted by Rent Due -->
	        <div class="dashboard-card">
	            <div class="card-header">
	                <h2>
	                    <i class="fas fa-home"></i>
	                    Tenants by Rent Due
	                </h2>
	                <span class="badge badge-danger">High to Low</span>
	            </div>
	            <div class="card-body">
	                <?php
	                // Fetch tenants sorted by rent due
	                $rent_due_list_sql = "SELECT 
	                                        t.id,
	                                        t.full_name,
	                                        t.phone_number,
	                                        b.name as building_name,
	                                        u.unit_name,
	                                        COALESCE(SUM(ri.amount - ri.amount_paid), 0) as rent_due
	                                    FROM tenants t
	                                    JOIN unit_assignments ua ON t.id = ua.tenant_id
	                                    JOIN buildings b ON ua.building_id = b.id
	                                    JOIN units u ON ua.unit_id = u.id
	                                    LEFT JOIN rent_items ri ON ua.id = ri.assignment_id 
	                                        AND ri.status IN ('Pending', 'Overdue', 'Partially Paid')
	                                    WHERE b.owner_id = ? AND ua.end_date IS NULL
	                                    GROUP BY t.id, t.full_name, t.phone_number, b.name, u.unit_name
	                                    ORDER BY rent_due DESC
	                                    LIMIT 10";
	                $stmt = $conn->prepare($rent_due_list_sql);
	                $stmt->bind_param("i", $owner_id);
	                $stmt->execute();
	                $rent_due_list = $stmt->get_result();
	                $stmt->close();
	                ?>
	                
	                <?php if ($rent_due_list->num_rows > 0): ?>
	                <div class="table-responsive">
	                    <table class="table">
	                        <thead>
	                            <tr>
	                                <th>#</th>
	                                <th>Tenant Name</th>
	                                <th>Property</th>
	                                <th>Phone</th>
	                                <th class="text-right">Rent Due</th>
	                                <th>Action</th>
	                            </tr>
	                        </thead>
	                        <tbody>
	                            <?php 
	                            $counter = 1;
	                            while ($tenant = $rent_due_list->fetch_assoc()): 
	                                $rent_due_amount = $tenant['rent_due'];
	                                $status_class = '';
	                                if ($rent_due_amount > 10000) {
	                                    $status_class = 'text-danger';
	                                } elseif ($rent_due_amount > 5000) {
	                                    $status_class = 'text-warning';
	                                } else {
	                                    $status_class = 'text-success';
	                                }
	                            ?>
	                            <tr>
	                                <td><strong><?php echo $counter++; ?></strong></td>
	                                <td>
	                                    <div class="tenant-info">
	                                        <strong><?php echo htmlspecialchars($tenant['full_name']); ?></strong>
	                                    </div>
	                                </td>
	                                <td>
	                                    <div class="property-info">
	                                        <small class="text-muted"><?php echo htmlspecialchars($tenant['building_name']); ?></small><br>
	                                        <strong><?php echo htmlspecialchars($tenant['unit_name']); ?></strong>
	                                    </div>
	                                </td>
	                                <td>
	                                    <a href="tel:<?php echo $tenant['phone_number']; ?>" class="phone-link">
	                                        <i class="fas fa-phone"></i>
	                                        <?php echo htmlspecialchars($tenant['phone_number']); ?>
	                                    </a>
	                                </td>
	                                <td class="text-right">
	                                    <strong class="<?php echo $status_class; ?>">
	                                        ₹<?php echo number_format($rent_due_amount, 2); ?>
	                                    </strong>
	                                </td>
	                                <td>
	                                    <a href="<?php echo BASE_URL; ?>modules/tenants/tenant_profile.php?id=<?php echo $tenant['id']; ?>" 
	                                       class="btn btn-sm btn-primary" title="View Profile">
	                                        <i class="fas fa-eye"></i>
	                                    </a>
	                                </td>
	                            </tr>
	                            <?php endwhile; ?>
	                        </tbody>
	                    </table>
	                </div>
	                <?php else: ?>
	                <div class="empty-state">
	                    <i class="fas fa-check-circle"></i>
	                    <p>No rent dues found</p>
	                </div>
	                <?php endif; ?>
	            </div>
	        </div>

	        <!-- Right Side: Tenants Sorted by Bill Due -->
	        <div class="dashboard-card">
	            <div class="card-header">
	                <h2>
	                    <i class="fas fa-file-invoice"></i>
	                    Tenants by Bill Due
	                </h2>
	                <span class="badge badge-warning">High to Low</span>
	            </div>
	            <div class="card-body">
	                <?php
	                // Fetch tenants sorted by bill due
	                $bill_due_list_sql = "SELECT 
	                                        t.id,
	                                        t.full_name,
	                                        t.phone_number,
	                                        b.name as building_name,
	                                        u.unit_name,
	                                        COALESCE(SUM(bl.amount - bl.amount_paid), 0) as bill_due
	                                    FROM tenants t
	                                    JOIN unit_assignments ua ON t.id = ua.tenant_id
	                                    JOIN buildings b ON ua.building_id = b.id
	                                    JOIN units u ON ua.unit_id = u.id
	                                    LEFT JOIN bills bl ON ua.id = bl.assignment_id 
	                                        AND bl.status IN ('Pending', 'Overdue', 'Partially Paid')
	                                    WHERE b.owner_id = ? AND ua.end_date IS NULL
	                                    GROUP BY t.id, t.full_name, t.phone_number, b.name, u.unit_name
	                                    ORDER BY bill_due DESC
	                                    LIMIT 10";
	                $stmt = $conn->prepare($bill_due_list_sql);
	                $stmt->bind_param("i", $owner_id);
	                $stmt->execute();
	                $bill_due_list = $stmt->get_result();
	                $stmt->close();
	                ?>
	                
	                <?php if ($bill_due_list->num_rows > 0): ?>
	                <div class="table-responsive">
	                    <table class="table">
	                        <thead>
	                            <tr>
	                                <th>#</th>
	                                <th>Tenant Name</th>
	                                <th>Property</th>
	                                <th>Phone</th>
	                                <th class="text-right">Bill Due</th>
	                                <th>Action</th>
	                            </tr>
	                        </thead>
	                        <tbody>
	                            <?php 
	                            $counter = 1;
	                            while ($tenant = $bill_due_list->fetch_assoc()): 
	                                $bill_due_amount = $tenant['bill_due'];
	                                $status_class = '';
	                                if ($bill_due_amount > 5000) {
	                                    $status_class = 'text-danger';
	                                } elseif ($bill_due_amount > 2000) {
	                                    $status_class = 'text-warning';
	                                } else {
	                                    $status_class = 'text-success';
	                                }
	                            ?>
	                            <tr>
	                                <td><strong><?php echo $counter++; ?></strong></td>
	                                <td>
	                                    <div class="tenant-info">
	                                        <strong><?php echo htmlspecialchars($tenant['full_name']); ?></strong>
	                                    </div>
	                                </td>
	                                <td>
	                                    <div class="property-info">
	                                        <small class="text-muted"><?php echo htmlspecialchars($tenant['building_name']); ?></small><br>
	                                        <strong><?php echo htmlspecialchars($tenant['unit_name']); ?></strong>
	                                    </div>
	                                </td>
	                                <td>
	                                    <a href="tel:<?php echo $tenant['phone_number']; ?>" class="phone-link">
	                                        <i class="fas fa-phone"></i>
	                                        <?php echo htmlspecialchars($tenant['phone_number']); ?>
	                                    </a>
	                                </td>
	                                <td class="text-right">
	                                    <strong class="<?php echo $status_class; ?>">
	                                        ₹<?php echo number_format($bill_due_amount, 2); ?>
	                                    </strong>
	                                </td>
	                                <td>
	                                    <a href="<?php echo BASE_URL; ?>modules/tenants/tenant_profile.php?id=<?php echo $tenant['id']; ?>" 
	                                       class="btn btn-sm btn-primary" title="View Profile">
	                                        <i class="fas fa-eye"></i>
	                                    </a>
	                                </td>
	                            </tr>
	                            <?php endwhile; ?>
	                        </tbody>
	                    </table>
	                </div>
	                <?php else: ?>
	                <div class="empty-state">
	                    <i class="fas fa-check-circle"></i>
	                    <p>No bill dues found</p>
	                </div>
	                <?php endif; ?>
	            </div>
	        </div>
	    </div>
	</div>


    <!-- Quick Actions -->
    <div class="quick-actions">
        <h2>
            <i class="fas fa-bolt"></i>
            Quick Actions
        </h2>
        <div class="actions-grid">
            <a href="<?php echo BASE_URL; ?>/modules/tenants/tenants.php?action=add" class="action-card">
                <i class="fas fa-user-plus"></i>
                <span>Add New Tenant</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/assignments/assign_tenant.php" class="action-card">
                <i class="fas fa-key"></i>
                <span>Assign Tenant</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/payments/payments.php?action=add" class="action-card">
                <i class="fas fa-rupee-sign"></i>
                <span>Record Payment</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/bills/bills.php" class="action-card">
                <i class="fas fa-file-invoice"></i>
                <span>Add Bill</span>
            </a>
        </div>
    </div>
</div>

<?php
// Include footer
include '../../includes/footer.php';
?>
