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

    <!-- NEW: Financial Summary Cards (4 Cards) -->
    <div class="financial-summary">
        <h2 class="section-title">
            <i class="fas fa-chart-line"></i>
            Financial Summary
        </h2>
        <div class="stats-grid">
            <!-- Total Rent Due -->
            <div class="stat-card card-danger">
                <div class="stat-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-content">
                    <h3>₹<?php echo number_format($total_rent_due, 2); ?></h3>
                    <p>Total Rent Due</p>
                    <div class="stat-details">
                        <span class="badge badge-danger"><?php echo $pending_count; ?> Pending</span>
                    </div>
                </div>
            </div>

            <!-- Total Bill Due -->
            <div class="stat-card card-warning">
                <div class="stat-icon">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                <div class="stat-content">
                    <h3>₹<?php echo number_format($total_bill_due, 2); ?></h3>
                    <p>Total Bill Due</p>
                </div>
            </div>

            <!-- Total Rent Collected -->
            <div class="stat-card card-success">
                <div class="stat-icon">
                    <i class="fas fa-hand-holding-usd"></i>
                </div>
                <div class="stat-content">
                    <h3>₹<?php echo number_format($total_rent_collected, 2); ?></h3>
                    <p>Total Rent Collected</p>
                    <div class="stat-details">
                        <span class="badge badge-success">All Time</span>
                    </div>
                </div>
            </div>

            <!-- Total Bill Collected -->
            <div class="stat-card card-info">
                <div class="stat-icon">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="stat-content">
                    <h3>₹<?php echo number_format($total_bill_collected, 2); ?></h3>
                    <p>Total Bill Collected</p>
                    <div class="stat-details">
                        <span class="badge badge-info">All Time</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- NEW: Tenant Due Highlights (2 Cards) -->
    <?php if ($most_due_tenant || $least_due_tenant): ?>
    <div class="tenant-highlights">
        <h2 class="section-title">
            <i class="fas fa-user-tie"></i>
            Tenant Highlights
        </h2>
        <div class="highlight-grid">
            <!-- Tenant with Most Due -->
            <?php if ($most_due_tenant): ?>
            <div class="highlight-card highlight-danger">
                <div class="highlight-header">
                    <i class="fas fa-arrow-up"></i>
                    <span>Most Due</span>
                </div>
                <div class="highlight-content">
                    <h3><?php echo htmlspecialchars($most_due_tenant['full_name']); ?></h3>
                    <p><?php echo htmlspecialchars($most_due_tenant['building_name']); ?> - <?php echo htmlspecialchars($most_due_tenant['unit_name']); ?></p>
                    <div class="highlight-amount">₹<?php echo number_format($most_due_tenant['total_due'], 2); ?></div>
                    <a href="tel:<?php echo $most_due_tenant['phone_number']; ?>" class="highlight-action">
                        <i class="fas fa-phone"></i> Call Now
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Tenant with Least Due -->
            <?php if ($least_due_tenant): ?>
            <div class="highlight-card highlight-success">
                <div class="highlight-header">
                    <i class="fas fa-arrow-down"></i>
                    <span>Least Due</span>
                </div>
                <div class="highlight-content">
                    <h3><?php echo htmlspecialchars($least_due_tenant['full_name']); ?></h3>
                    <p><?php echo htmlspecialchars($least_due_tenant['building_name']); ?> - <?php echo htmlspecialchars($least_due_tenant['unit_name']); ?></p>
                    <div class="highlight-amount">₹<?php echo number_format($least_due_tenant['total_due'], 2); ?></div>
                    <a href="tel:<?php echo $least_due_tenant['phone_number']; ?>" class="highlight-action">
                        <i class="fas fa-phone"></i> Call Now
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Alerts Section -->
    <?php if ($overdue_data['overdue_count'] > 0): ?>
    <div class="alerts-section">
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <div class="alert-content">
                <strong>Overdue Payments!</strong>
                <p><?php echo $overdue_data['overdue_count']; ?> payment(s) are overdue. Total amount: ₹<?php echo number_format($overdue_data['overdue_amount'], 2); ?></p>
            </div>
            <a href="<?php echo BASE_URL; ?>modules/payments/payments.php" class="btn btn-sm btn-danger">
                View Details
            </a>
        </div>
    </div>
    <?php endif; ?>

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
	
	<!-- NEW: Recent Activity Feed -->
	<div class="activity-feed-section">
	    <h2 class="section-title">
	        <i class="fas fa-history"></i>
	        Recent Activity
	    </h2>
	    
	    <div class="dashboard-card">
	        <div class="card-body">
	            <?php
	            // Fetch recent activities (last 10)
	            $activity_sql = "
	                (SELECT 
	                    'payment' as activity_type,
	                    p.payment_date as activity_date,
	                    CONCAT('Payment received from ', t.full_name, ' - ₹', FORMAT(p.amount, 2)) as description,
	                    t.full_name as tenant_name,
	                    b.name as building_name,
	                    u.unit_name,
	                    p.created_at as created_at
	                FROM payments p
	                JOIN unit_assignments ua ON p.assignment_id = ua.id
	                JOIN tenants t ON ua.tenant_id = t.id
	                JOIN buildings b ON ua.building_id = b.id
	                JOIN units u ON ua.unit_id = u.id
	                WHERE b.owner_id = ?)
	                
	                UNION ALL
	                
	                (SELECT 
	                    'tenant_added' as activity_type,
	                    t.created_at as activity_date,
	                    CONCAT('New tenant registered: ', t.full_name) as description,
	                    t.full_name as tenant_name,
	                    NULL as building_name,
	                    NULL as unit_name,
	                    t.created_at as created_at
	                FROM tenants t
	                WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY))
	                
	                UNION ALL
	                
	                (SELECT 
	                    'assignment' as activity_type,
	                    ua.start_date as activity_date,
	                    CONCAT(t.full_name, ' assigned to ', b.name, ' - ', u.unit_name) as description,
	                    t.full_name as tenant_name,
	                    b.name as building_name,
	                    u.unit_name,
	                    ua.created_at as created_at
	                FROM unit_assignments ua
	                JOIN tenants t ON ua.tenant_id = t.id
	                JOIN buildings b ON ua.building_id = b.id
	                JOIN units u ON ua.unit_id = u.id
	                WHERE b.owner_id = ?)
	                
	                UNION ALL
	                
	                (SELECT 
	                    'bill_added' as activity_type,
	                    bl.bill_date as activity_date,
	                    CONCAT('Bill added for ', t.full_name, ' - ', bl.bill_type, ' (₹', FORMAT(bl.amount, 2), ')') as description,
	                    t.full_name as tenant_name,
	                    b.name as building_name,
	                    u.unit_name,
	                    bl.created_at as created_at
	                FROM bills bl
	                JOIN unit_assignments ua ON bl.assignment_id = ua.id
	                JOIN tenants t ON ua.tenant_id = t.id
	                JOIN buildings b ON ua.building_id = b.id
	                JOIN units u ON ua.unit_id = u.id
	                WHERE b.owner_id = ?)
	                
	                ORDER BY created_at DESC
	                LIMIT 10
	            ";
	            
	            $stmt = $conn->prepare($activity_sql);
	            $stmt->bind_param("iii", $owner_id, $owner_id, $owner_id);
	            $stmt->execute();
	            $activities = $stmt->get_result();
	            $stmt->close();
	            ?>
	            
	            <?php if ($activities->num_rows > 0): ?>
	            <div class="activity-list">
	                <?php while ($activity = $activities->fetch_assoc()): ?>
	                <div class="activity-item">
	                    <div class="activity-icon <?php echo $activity['activity_type']; ?>">
	                        <?php
	                        switch($activity['activity_type']) {
	                            case 'payment':
	                                echo '<i class="fas fa-money-bill-wave"></i>';
	                                break;
	                            case 'tenant_added':
	                                echo '<i class="fas fa-user-plus"></i>';
	                                break;
	                            case 'assignment':
	                                echo '<i class="fas fa-key"></i>';
	                                break;
	                            case 'bill_added':
	                                echo '<i class="fas fa-file-invoice"></i>';
	                                break;
	                        }
	                        ?>
	                    </div>
	                    <div class="activity-content">
	                        <p class="activity-description"><?php echo htmlspecialchars($activity['description']); ?></p>
	                        <div class="activity-meta">
	                            <?php if ($activity['building_name']): ?>
	                            <span class="activity-location">
	                                <i class="fas fa-map-marker-alt"></i>
	                                <?php echo htmlspecialchars($activity['building_name']); ?>
	                                <?php if ($activity['unit_name']): ?>
	                                    - <?php echo htmlspecialchars($activity['unit_name']); ?>
	                                <?php endif; ?>
	                            </span>
	                            <?php endif; ?>
	                            <span class="activity-time">
	                                <i class="fas fa-clock"></i>
	                                <?php echo timeAgo($activity['created_at']); ?>
	                            </span>
	                        </div>
	                    </div>
	                </div>
	                <?php endwhile; ?>
	            </div>
	            <?php else: ?>
	            <div class="empty-state">
	                <i class="fas fa-inbox"></i>
	                <p>No recent activities</p>
	            </div>
	            <?php endif; ?>
	        </div>
	    </div>
	</div>

	<!-- NEW: Important Dates Widget -->
	<div class="important-dates-section">
	    <h2 class="section-title">
	        <i class="fas fa-calendar-alt"></i>
	        Important Dates
	    </h2>
	    
	    <div class="dates-grid">
	        <!-- Lease Expirations (Next 60 days) -->
	        <div class="dashboard-card">
	            <div class="card-header">
	                <h2>
	                    <i class="fas fa-calendar-times"></i>
	                    Expiring Leases
	                </h2>
	                <span class="badge badge-danger">Next 60 Days</span>
	            </div>
	            <div class="card-body">
	                <?php
	                // Fetch expiring leases
	                $expiring_leases_sql = "SELECT 
	                                            t.id as tenant_id,
	                                            t.full_name,
	                                            t.phone_number,
	                                            b.name as building_name,
	                                            u.unit_name,
	                                            ua.end_date,
	                                            DATEDIFF(ua.end_date, CURDATE()) as days_left
	                                        FROM unit_assignments ua
	                                        JOIN tenants t ON ua.tenant_id = t.id
	                                        JOIN buildings b ON ua.building_id = b.id
	                                        JOIN units u ON ua.unit_id = u.id
	                                        WHERE b.owner_id = ?
	                                        AND ua.end_date IS NOT NULL
	                                        AND ua.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
	                                        ORDER BY ua.end_date ASC
	                                        LIMIT 10";
	                $stmt = $conn->prepare($expiring_leases_sql);
	                $stmt->bind_param("i", $owner_id);
	                $stmt->execute();
	                $expiring_leases = $stmt->get_result();
	                $stmt->close();
	                ?>
	                
	                <?php if ($expiring_leases->num_rows > 0): ?>
	                <div class="dates-list">
	                    <?php while ($lease = $expiring_leases->fetch_assoc()): ?>
	                    <div class="date-item">
	                        <div class="date-badge <?php echo $lease['days_left'] <= 7 ? 'urgent' : ($lease['days_left'] <= 30 ? 'warning' : 'normal'); ?>">
	                            <div class="date-number"><?php echo $lease['days_left']; ?></div>
	                            <div class="date-label">days</div>
	                        </div>
	                        <div class="date-info">
	                            <h4><?php echo htmlspecialchars($lease['full_name']); ?></h4>
	                            <p>
	                                <?php echo htmlspecialchars($lease['building_name']); ?> - 
	                                <?php echo htmlspecialchars($lease['unit_name']); ?>
	                            </p>
	                            <div class="date-meta">
	                                <span>
	                                    <i class="fas fa-calendar"></i>
	                                    Expires: <?php echo date('d M Y', strtotime($lease['end_date'])); ?>
	                                </span>
	                            </div>
	                        </div>
	                        <div class="date-actions">
	                            <a href="tel:<?php echo $lease['phone_number']; ?>" class="btn-icon" title="Call">
	                                <i class="fas fa-phone"></i>
	                            </a>
	                            <a href="<?php echo BASE_URL; ?>modules/tenants/tenant_profile.php?id=<?php echo $lease['tenant_id']; ?>" 
	                               class="btn-icon" title="View Profile">
	                                <i class="fas fa-eye"></i>
	                            </a>
	                        </div>
	                    </div>
	                    <?php endwhile; ?>
	                </div>
	                <?php else: ?>
	                <div class="empty-state">
	                    <i class="fas fa-check-circle"></i>
	                    <p>No leases expiring soon</p>
	                </div>
	                <?php endif; ?>
	            </div>
	        </div>

	        <!-- Upcoming Rent Due (Next 15 days) -->
	        <div class="dashboard-card">
	            <div class="card-header">
	                <h2>
	                    <i class="fas fa-money-check"></i>
	                    Upcoming Rent Due
	                </h2>
	                <span class="badge badge-warning">Next 15 Days</span>
	            </div>
	            <div class="card-body">
	                <?php
	                // Fetch upcoming rent due dates
	                $upcoming_rent_sql = "SELECT 
	                                        t.id as tenant_id,
	                                        t.full_name,
	                                        t.phone_number,
	                                        b.name as building_name,
	                                        u.unit_name,
	                                        ri.due_date,
	                                        ri.amount,
	                                        ri.amount_paid,
	                                        DATEDIFF(ri.due_date, CURDATE()) as days_left
	                                    FROM rent_items ri
	                                    JOIN unit_assignments ua ON ri.assignment_id = ua.id
	                                    JOIN tenants t ON ua.tenant_id = t.id
	                                    JOIN buildings b ON ua.building_id = b.id
	                                    JOIN units u ON ua.unit_id = u.id
	                                    WHERE b.owner_id = ?
	                                    AND ri.status IN ('Pending', 'Partially Paid')
	                                    AND ri.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 15 DAY)
	                                    ORDER BY ri.due_date ASC
	                                    LIMIT 10";
	                $stmt = $conn->prepare($upcoming_rent_sql);
	                $stmt->bind_param("i", $owner_id);
	                $stmt->execute();
	                $upcoming_rents = $stmt->get_result();
	                $stmt->close();
	                ?>
	                
	                <?php if ($upcoming_rents->num_rows > 0): ?>
	                <div class="dates-list">
	                    <?php while ($rent = $upcoming_rents->fetch_assoc()): ?>
	                    <div class="date-item">
	                        <div class="date-badge <?php echo $rent['days_left'] <= 3 ? 'urgent' : ($rent['days_left'] <= 7 ? 'warning' : 'normal'); ?>">
	                            <div class="date-number"><?php echo $rent['days_left']; ?></div>
	                            <div class="date-label">days</div>
	                        </div>
	                        <div class="date-info">
	                            <h4><?php echo htmlspecialchars($rent['full_name']); ?></h4>
	                            <p>
	                                <?php echo htmlspecialchars($rent['building_name']); ?> - 
	                                <?php echo htmlspecialchars($rent['unit_name']); ?>
	                            </p>
	                            <div class="date-meta">
	                                <span>
	                                    <i class="fas fa-calendar"></i>
	                                    Due: <?php echo date('d M Y', strtotime($rent['due_date'])); ?>
	                                </span>
	                                <span class="amount-due">
	                                    ₹<?php echo number_format($rent['amount'] - $rent['amount_paid'], 2); ?>
	                                </span>
	                            </div>
	                        </div>
	                        <div class="date-actions">
	                            <a href="tel:<?php echo $rent['phone_number']; ?>" class="btn-icon" title="Call">
	                                <i class="fas fa-phone"></i>
	                            </a>
	                            <a href="<?php echo BASE_URL; ?>modules/tenants/tenant_profile.php?id=<?php echo $rent['tenant_id']; ?>" 
	                               class="btn-icon" title="View Profile">
	                                <i class="fas fa-eye"></i>
	                            </a>
	                        </div>
	                    </div>
	                    <?php endwhile; ?>
	                </div>
	                <?php else: ?>
	                <div class="empty-state">
	                    <i class="fas fa-check-circle"></i>
	                    <p>No upcoming rent dues</p>
	                </div>
	                <?php endif; ?>
	            </div>
	        </div>

	        <!-- Upcoming Bill Due (Next 15 days) -->
	        <div class="dashboard-card">
	            <div class="card-header">
	                <h2>
	                    <i class="fas fa-file-invoice-dollar"></i>
	                    Upcoming Bill Due
	                </h2>
	                <span class="badge badge-info">Next 15 Days</span>
	            </div>
	            <div class="card-body">
	                <?php
	                // Fetch upcoming bill due dates
	                $upcoming_bills_sql = "SELECT 
	                                        t.id as tenant_id,
	                                        t.full_name,
	                                        t.phone_number,
	                                        b.name as building_name,
	                                        u.unit_name,
	                                        bl.due_date,
	                                        bl.bill_type,
	                                        bl.amount,
	                                        bl.amount_paid,
	                                        DATEDIFF(bl.due_date, CURDATE()) as days_left
	                                    FROM bills bl
	                                    JOIN unit_assignments ua ON bl.assignment_id = ua.id
	                                    JOIN tenants t ON ua.tenant_id = t.id
	                                    JOIN buildings b ON ua.building_id = b.id
	                                    JOIN units u ON ua.unit_id = u.id
	                                    WHERE b.owner_id = ?
	                                    AND bl.status IN ('Pending', 'Partially Paid')
	                                    AND bl.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 15 DAY)
	                                    ORDER BY bl.due_date ASC
	                                    LIMIT 10";
	                $stmt = $conn->prepare($upcoming_bills_sql);
	                $stmt->bind_param("i", $owner_id);
	                $stmt->execute();
	                $upcoming_bills = $stmt->get_result();
	                $stmt->close();
	                ?>
	                
	                <?php if ($upcoming_bills->num_rows > 0): ?>
	                <div class="dates-list">
	                    <?php while ($bill = $upcoming_bills->fetch_assoc()): ?>
	                    <div class="date-item">
	                        <div class="date-badge <?php echo $bill['days_left'] <= 3 ? 'urgent' : ($bill['days_left'] <= 7 ? 'warning' : 'normal'); ?>">
	                            <div class="date-number"><?php echo $bill['days_left']; ?></div>
	                            <div class="date-label">days</div>
	                        </div>
	                        <div class="date-info">
	                            <h4><?php echo htmlspecialchars($bill['full_name']); ?></h4>
	                            <p>
	                                <?php echo htmlspecialchars($bill['building_name']); ?> - 
	                                <?php echo htmlspecialchars($bill['unit_name']); ?>
	                            </p>
	                            <div class="date-meta">
	                                <span>
	                                    <i class="fas fa-calendar"></i>
	                                    <?php echo htmlspecialchars($bill['bill_type']); ?> - 
	                                    Due: <?php echo date('d M Y', strtotime($bill['due_date'])); ?>
	                                </span>
	                                <span class="amount-due">
	                                    ₹<?php echo number_format($bill['amount'] - $bill['amount_paid'], 2); ?>
	                                </span>
	                            </div>
	                        </div>
	                        <div class="date-actions">
	                            <a href="tel:<?php echo $bill['phone_number']; ?>" class="btn-icon" title="Call">
	                                <i class="fas fa-phone"></i>
	                            </a>
	                            <a href="<?php echo BASE_URL; ?>modules/tenants/tenant_profile.php?id=<?php echo $bill['tenant_id']; ?>" 
	                               class="btn-icon" title="View Profile">
	                                <i class="fas fa-eye"></i>
	                            </a>
	                        </div>
	                    </div>
	                    <?php endwhile; ?>
	                </div>
	                <?php else: ?>
	                <div class="empty-state">
	                    <i class="fas fa-check-circle"></i>
	                    <p>No upcoming bill dues</p>
	                </div>
	                <?php endif; ?>
	            </div>
	        </div>
	    </div>
	</div>

	<!-- NEW: Property Performance Cards -->
	<div class="property-performance-section">
	    <h2 class="section-title">
	        <i class="fas fa-chart-bar"></i>
	        Property Performance
	    </h2>
	    
	    <?php
	    // Fetch building performance data
	    $building_performance_sql = "SELECT 
	                                    b.id,
	                                    b.name,
	                                    b.address,
	                                    b.total_units,
	                                    COUNT(DISTINCT CASE WHEN u.status = 'Occupied' THEN u.id END) as occupied_units,
	                                    COUNT(DISTINCT CASE WHEN u.status = 'Vacant' THEN u.id END) as vacant_units,
	                                    COUNT(DISTINCT ua.tenant_id) as active_tenants,
	                                    COALESCE(SUM(CASE WHEN ri.status IN ('Pending', 'Overdue', 'Partially Paid') 
	                                        THEN ri.amount - ri.amount_paid ELSE 0 END), 0) as pending_rent,
	                                    COALESCE(SUM(CASE WHEN p.payment_date >= DATE_FORMAT(NOW(), '%Y-%m-01') 
	                                        THEN p.amount ELSE 0 END), 0) as monthly_collection,
	                                    ROUND((COUNT(DISTINCT CASE WHEN u.status = 'Occupied' THEN u.id END) / b.total_units * 100), 1) as occupancy_rate
	                                FROM buildings b
	                                LEFT JOIN units u ON b.id = u.building_id
	                                LEFT JOIN unit_assignments ua ON u.id = ua.unit_id AND ua.end_date IS NULL
	                                LEFT JOIN rent_items ri ON ua.id = ri.assignment_id
	                                LEFT JOIN payments p ON ua.id = p.assignment_id
	                                WHERE b.owner_id = ?
	                                GROUP BY b.id, b.name, b.address, b.total_units
	                                ORDER BY b.name ASC";
	    $stmt = $conn->prepare($building_performance_sql);
	    $stmt->bind_param("i", $owner_id);
	    $stmt->execute();
	    $buildings_performance = $stmt->get_result();
	    $stmt->close();
	    ?>
	    
	    <?php if ($buildings_performance->num_rows > 0): ?>
	    <div class="property-cards-grid">
	        <?php while ($building = $buildings_performance->fetch_assoc()): ?>
	        <div class="property-card">
	            <div class="property-card-header">
	                <div class="property-icon">
	                    <i class="fas fa-building"></i>
	                </div>
	                <div class="property-title">
	                    <h3><?php echo htmlspecialchars($building['name']); ?></h3>
	                    <p><?php echo htmlspecialchars($building['address']); ?></p>
	                </div>
	            </div>
	            
	            <div class="property-card-body">
	                <!-- Occupancy Progress Bar -->
	                <div class="metric-item">
	                    <div class="metric-label">
	                        <span>Occupancy Rate</span>
	                        <strong><?php echo $building['occupancy_rate']; ?>%</strong>
	                    </div>
	                    <div class="progress-bar">
	                        <div class="progress-fill" style="width: <?php echo $building['occupancy_rate']; ?>%;">
	                        </div>
	                    </div>
	                    <div class="metric-detail">
	                        <span><?php echo $building['occupied_units']; ?> / <?php echo $building['total_units']; ?> units occupied</span>
	                    </div>
	                </div>
	                
	                <!-- Statistics Grid -->
	                <div class="property-stats">
	                    <div class="property-stat">
	                        <div class="stat-icon-small" style="background: #dbeafe; color: #1e40af;">
	                            <i class="fas fa-users"></i>
	                        </div>
	                        <div class="stat-content-small">
	                            <div class="stat-value"><?php echo $building['active_tenants']; ?></div>
	                            <div class="stat-label">Active Tenants</div>
	                        </div>
	                    </div>
	                    
	                    <div class="property-stat">
	                        <div class="stat-icon-small" style="background: #d1fae5; color: #065f46;">
	                            <i class="fas fa-rupee-sign"></i>
	                        </div>
	                        <div class="stat-content-small">
	                            <div class="stat-value">₹<?php echo number_format($building['monthly_collection'], 0); ?></div>
	                            <div class="stat-label">This Month</div>
	                        </div>
	                    </div>
	                    
	                    <div class="property-stat">
	                        <div class="stat-icon-small" style="background: <?php echo $building['pending_rent'] > 0 ? '#fee2e2' : '#d1fae5'; ?>; 
	                                                                color: <?php echo $building['pending_rent'] > 0 ? '#991b1b' : '#065f46'; ?>;">
	                            <i class="fas fa-exclamation-triangle"></i>
	                        </div>
	                        <div class="stat-content-small">
	                            <div class="stat-value">₹<?php echo number_format($building['pending_rent'], 0); ?></div>
	                            <div class="stat-label">Pending Rent</div>
	                        </div>
	                    </div>
	                    
	                    <div class="property-stat">
	                        <div class="stat-icon-small" style="background: #fef3c7; color: #92400e;">
	                            <i class="fas fa-door-open"></i>
	                        </div>
	                        <div class="stat-content-small">
	                            <div class="stat-value"><?php echo $building['vacant_units']; ?></div>
	                            <div class="stat-label">Vacant Units</div>
	                        </div>
	                    </div>
	                </div>
	            </div>
	            
	            <div class="property-card-footer">
	                <a href="<?php echo BASE_URL; ?>modules/buildings/building_details.php?id=<?php echo $building['id']; ?>" 
	                   class="property-link">
	                    View Details <i class="fas fa-arrow-right"></i>
	                </a>
	            </div>
	        </div>
	        <?php endwhile; ?>
	    </div>
	    <?php else: ?>
	    <div class="dashboard-card">
	        <div class="card-body">
	            <div class="empty-state">
	                <i class="fas fa-building"></i>
	                <p>No buildings found</p>
	                <a href="<?php echo BASE_URL; ?>modules/buildings/buildings.php?action=add" class="btn btn-primary">
	                    <i class="fas fa-plus"></i> Add Building
	                </a>
	            </div>
	        </div>
	    </div>
	    <?php endif; ?>
	</div>

	<!-- NEW: Problem Areas/Alerts Widget -->
	<div class="problem-areas-section">
	    <h2 class="section-title">
	        <i class="fas fa-exclamation-circle"></i>
	        Problem Areas - Needs Attention
	    </h2>
	    
	    <div class="problem-cards-grid">
	        <?php
	        // 1. Units Vacant > 30 days
			// 1. Units Vacant > 30 days (FIXED)
			           $vacant_long_sql = "SELECT 
			                                   b.name as building_name,
			                                   u.unit_name,
			                                   u.status,
			                                   u.created_at,
			                                   DATEDIFF(CURDATE(), COALESCE(
			                                       (SELECT MAX(ua.end_date) 
			                                        FROM unit_assignments ua 
			                                        WHERE ua.unit_id = u.id AND ua.end_date IS NOT NULL),
			                                       u.created_at
			                                   )) as vacant_days
			                               FROM units u
			                               JOIN buildings b ON u.building_id = b.id
			                               WHERE b.owner_id = ?
			                               AND u.status = 'Vacant'
			                               AND u.id NOT IN (
			                                   SELECT unit_id FROM unit_assignments 
			                                   WHERE end_date IS NULL OR end_date > CURDATE()
			                               )
			                               AND DATEDIFF(CURDATE(), COALESCE(
			                                   (SELECT MAX(ua.end_date) 
			                                    FROM unit_assignments ua 
			                                    WHERE ua.unit_id = u.id AND ua.end_date IS NOT NULL),
			                                   u.created_at
			                               )) > 30
			                               ORDER BY vacant_days DESC
			                               LIMIT 5";
	        $stmt = $conn->prepare($vacant_long_sql);
	        $stmt->bind_param("i", $owner_id);
	        $stmt->execute();
	        $vacant_long_units = $stmt->get_result();
	        $vacant_count = $vacant_long_units->num_rows;
	        $stmt->close();
	        ?>
	        
	        <!-- Problem Card 1: Long Vacant Units -->
	        <div class="problem-card <?php echo $vacant_count > 0 ? 'problem-critical' : 'problem-good'; ?>">
	            <div class="problem-header">
	                <div class="problem-icon">
	                    <i class="fas fa-door-closed"></i>
	                </div>
	                <div class="problem-title">
	                    <h3>Long Vacant Units</h3>
	                    <p>Units vacant for more than 30 days</p>
	                </div>
	                <div class="problem-badge">
	                    <span class="count"><?php echo $vacant_count; ?></span>
	                </div>
	            </div>
	            
	            <?php if ($vacant_count > 0): ?>
	            <div class="problem-body">
	                <ul class="problem-list">
	                    <?php while ($unit = $vacant_long_units->fetch_assoc()): ?>
	                    <li>
	                        <span class="problem-item-text">
	                            <strong><?php echo htmlspecialchars($unit['building_name']); ?> - <?php echo htmlspecialchars($unit['unit_name']); ?></strong>
	                            <small>Vacant for <?php echo $unit['vacant_days'] ?? 'N/A'; ?> days | Rent: ₹<?php echo number_format($unit['rent_amount'], 0); ?>/month</small>
	                        </span>
	                    </li>
	                    <?php endwhile; ?>
	                </ul>
	            </div>
	            <?php else: ?>
	            <div class="problem-body">
	                <p class="problem-success">✓ All vacant units are within acceptable range</p>
	            </div>
	            <?php endif; ?>
	        </div>

	        <?php
	        // 2. Tenants with Repeated Late Payments
	        $late_payers_sql = "SELECT 
	                                t.id,
	                                t.full_name,
	                                t.phone_number,
	                                b.name as building_name,
	                                u.unit_name,
	                                COUNT(ri.id) as overdue_count,
	                                SUM(ri.amount - ri.amount_paid) as total_overdue
	                            FROM tenants t
	                            JOIN unit_assignments ua ON t.id = ua.tenant_id
	                            JOIN buildings b ON ua.building_id = b.id
	                            JOIN units u ON ua.unit_id = u.id
	                            JOIN rent_items ri ON ua.id = ri.assignment_id
	                            WHERE b.owner_id = ?
	                            AND ua.end_date IS NULL
	                            AND ri.status = 'Overdue'
	                            GROUP BY t.id, t.full_name, t.phone_number, b.name, u.unit_name
	                            HAVING overdue_count >= 2
	                            ORDER BY overdue_count DESC, total_overdue DESC
	                            LIMIT 5";
	        $stmt = $conn->prepare($late_payers_sql);
	        $stmt->bind_param("i", $owner_id);
	        $stmt->execute();
	        $late_payers = $stmt->get_result();
	        $late_count = $late_payers->num_rows;
	        $stmt->close();
	        ?>
	        
	        <!-- Problem Card 2: Repeated Late Payers -->
	        <div class="problem-card <?php echo $late_count > 0 ? 'problem-warning' : 'problem-good'; ?>">
	            <div class="problem-header">
	                <div class="problem-icon">
	                    <i class="fas fa-user-times"></i>
	                </div>
	                <div class="problem-title">
	                    <h3>Repeated Late Payers</h3>
	                    <p>Tenants with 2+ overdue payments</p>
	                </div>
	                <div class="problem-badge">
	                    <span class="count"><?php echo $late_count; ?></span>
	                </div>
	            </div>
	            
	            <?php if ($late_count > 0): ?>
	            <div class="problem-body">
	                <ul class="problem-list">
	                    <?php while ($tenant = $late_payers->fetch_assoc()): ?>
	                    <li>
	                        <span class="problem-item-text">
	                            <strong><?php echo htmlspecialchars($tenant['full_name']); ?></strong>
	                            <small><?php echo htmlspecialchars($tenant['building_name']); ?> - <?php echo htmlspecialchars($tenant['unit_name']); ?> | 
	                            <?php echo $tenant['overdue_count']; ?> overdue | ₹<?php echo number_format($tenant['total_overdue'], 0); ?> pending</small>
	                        </span>
	                        <a href="tel:<?php echo $tenant['phone_number']; ?>" class="problem-action" title="Call">
	                            <i class="fas fa-phone"></i>
	                        </a>
	                    </li>
	                    <?php endwhile; ?>
	                </ul>
	            </div>
	            <?php else: ?>
	            <div class="problem-body">
	                <p class="problem-success">✓ No tenants with repeated late payments</p>
	            </div>
	            <?php endif; ?>
	        </div>

	        <?php
	        // 3. High Value Overdue (> 20000)
	        $high_overdue_sql = "SELECT 
	                                t.id,
	                                t.full_name,
	                                t.phone_number,
	                                b.name as building_name,
	                                u.unit_name,
	                                SUM(ri.amount - ri.amount_paid) + COALESCE(SUM(bl.amount - bl.amount_paid), 0) as total_due
	                            FROM tenants t
	                            JOIN unit_assignments ua ON t.id = ua.tenant_id
	                            JOIN buildings b ON ua.building_id = b.id
	                            JOIN units u ON ua.unit_id = u.id
	                            LEFT JOIN rent_items ri ON ua.id = ri.assignment_id AND ri.status IN ('Overdue', 'Partially Paid')
	                            LEFT JOIN bills bl ON ua.id = bl.assignment_id AND bl.status IN ('Overdue', 'Partially Paid')
	                            WHERE b.owner_id = ?
	                            AND ua.end_date IS NULL
	                            GROUP BY t.id, t.full_name, t.phone_number, b.name, u.unit_name
	                            HAVING total_due > 20000
	                            ORDER BY total_due DESC
	                            LIMIT 5";
	        $stmt = $conn->prepare($high_overdue_sql);
	        $stmt->bind_param("i", $owner_id);
	        $stmt->execute();
	        $high_overdue = $stmt->get_result();
	        $high_overdue_count = $high_overdue->num_rows;
	        $stmt->close();
	        ?>
	        
	        <!-- Problem Card 3: High Value Overdue -->
	        <div class="problem-card <?php echo $high_overdue_count > 0 ? 'problem-critical' : 'problem-good'; ?>">
	            <div class="problem-header">
	                <div class="problem-icon">
	                    <i class="fas fa-exclamation-triangle"></i>
	                </div>
	                <div class="problem-title">
	                    <h3>High Value Overdue</h3>
	                    <p>Tenants owing more than ₹20,000</p>
	                </div>
	                <div class="problem-badge">
	                    <span class="count"><?php echo $high_overdue_count; ?></span>
	                </div>
	            </div>
	            
	            <?php if ($high_overdue_count > 0): ?>
	            <div class="problem-body">
	                <ul class="problem-list">
	                    <?php while ($tenant = $high_overdue->fetch_assoc()): ?>
	                    <li>
	                        <span class="problem-item-text">
	                            <strong><?php echo htmlspecialchars($tenant['full_name']); ?></strong>
	                            <small><?php echo htmlspecialchars($tenant['building_name']); ?> - <?php echo htmlspecialchars($tenant['unit_name']); ?> | 
	                            <span class="text-danger">₹<?php echo number_format($tenant['total_due'], 0); ?> overdue</span></small>
	                        </span>
	                        <a href="tel:<?php echo $tenant['phone_number']; ?>" class="problem-action" title="Call">
	                            <i class="fas fa-phone"></i>
	                        </a>
	                    </li>
	                    <?php endwhile; ?>
	                </ul>
	            </div>
	            <?php else: ?>
	            <div class="problem-body">
	                <p class="problem-success">✓ No high-value overdue amounts</p>
	            </div>
	            <?php endif; ?>
	        </div>

	        <?php
	        // 4. Buildings with Low Collection Rate
	        $low_collection_sql = "SELECT 
	                                    b.id,
	                                    b.name,
	                                    COUNT(DISTINCT ua.id) as total_assignments,
	                                    SUM(ri.amount) as total_expected,
	                                    SUM(ri.amount_paid) as total_collected,
	                                    ROUND((SUM(ri.amount_paid) / NULLIF(SUM(ri.amount), 0) * 100), 1) as collection_rate
	                                FROM buildings b
	                                LEFT JOIN unit_assignments ua ON b.id = ua.building_id AND ua.end_date IS NULL
	                                LEFT JOIN rent_items ri ON ua.id = ri.assignment_id 
	                                    AND ri.due_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
	                                WHERE b.owner_id = ?
	                                GROUP BY b.id, b.name
	                                HAVING collection_rate < 80 AND total_expected > 0
	                                ORDER BY collection_rate ASC
	                                LIMIT 5";
	        $stmt = $conn->prepare($low_collection_sql);
	        $stmt->bind_param("i", $owner_id);
	        $stmt->execute();
	        $low_collection = $stmt->get_result();
	        $low_collection_count = $low_collection->num_rows;
	        $stmt->close();
	        ?>
	        
	        <!-- Problem Card 4: Low Collection Buildings -->
	        <div class="problem-card <?php echo $low_collection_count > 0 ? 'problem-warning' : 'problem-good'; ?>">
	            <div class="problem-header">
	                <div class="problem-icon">
	                    <i class="fas fa-building"></i>
	                </div>
	                <div class="problem-title">
	                    <h3>Low Collection Buildings</h3>
	                    <p>Buildings with less than 80% collection</p>
	                </div>
	                <div class="problem-badge">
	                    <span class="count"><?php echo $low_collection_count; ?></span>
	                </div>
	            </div>
	            
	            <?php if ($low_collection_count > 0): ?>
	            <div class="problem-body">
	                <ul class="problem-list">
	                    <?php while ($building = $low_collection->fetch_assoc()): ?>
	                    <li>
	                        <span class="problem-item-text">
	                            <strong><?php echo htmlspecialchars($building['name']); ?></strong>
	                            <small>Collection Rate: <span class="text-danger"><?php echo $building['collection_rate']; ?>%</span> | 
	                            ₹<?php echo number_format($building['total_collected'], 0); ?> / ₹<?php echo number_format($building['total_expected'], 0); ?></small>
	                        </span>
	                    </li>
	                    <?php endwhile; ?>
	                </ul>
	            </div>
	            <?php else: ?>
	            <div class="problem-body">
	                <p class="problem-success">✓ All buildings have good collection rates</p>
	            </div>
	            <?php endif; ?>
	        </div>
	    </div>
	</div>

	<!-- NEW: Monthly Collection Tracker -->
	<div class="collection-tracker-section">
	    <h2 class="section-title">
	        <i class="fas fa-chart-line"></i>
	        Monthly Collection Tracker - <?php echo date('F Y'); ?>
	    </h2>
	    
	    <?php
	    $current_month_start = date('Y-m-01');
	    $current_month_end = date('Y-m-t');
	    
	    // Calculate expected rent for this month
	    $expected_rent_sql = "SELECT 
	                            COALESCE(SUM(ri.amount), 0) as total_expected
	                        FROM rent_items ri
	                        JOIN unit_assignments ua ON ri.assignment_id = ua.id
	                        JOIN buildings b ON ua.building_id = b.id
	                        WHERE b.owner_id = ?
	                        AND ri.due_date BETWEEN ? AND ?";
	    $stmt = $conn->prepare($expected_rent_sql);
	    $stmt->bind_param("iss", $owner_id, $current_month_start, $current_month_end);
	    $stmt->execute();
	    $expected_rent = $stmt->get_result()->fetch_assoc()['total_expected'];
	    $stmt->close();
	    
	    // Calculate collected rent for this month
	    $collected_rent_sql = "SELECT 
	                            COALESCE(SUM(p.amount), 0) as total_collected
	                        FROM payments p
	                        JOIN unit_assignments ua ON p.assignment_id = ua.id
	                        JOIN buildings b ON ua.building_id = b.id
	                        WHERE b.owner_id = ?
	                        AND p.payment_date BETWEEN ? AND ?";
	    $stmt = $conn->prepare($collected_rent_sql);
	    $stmt->bind_param("iss", $owner_id, $current_month_start, $current_month_end);
	    $stmt->execute();
	    $collected_rent = $stmt->get_result()->fetch_assoc()['total_collected'];
	    $stmt->close();
	    
	    // Calculate pending
	    $pending_rent = $expected_rent - $collected_rent;
	    $collection_percentage = $expected_rent > 0 ? round(($collected_rent / $expected_rent) * 100, 1) : 0;
	    
	    // Weekly breakdown
	    $weekly_data = [];
	    for ($week = 1; $week <= 4; $week++) {
	        $week_start = date('Y-m-d', strtotime($current_month_start . " + " . (($week - 1) * 7) . " days"));
	        $week_end = date('Y-m-d', strtotime($week_start . " + 6 days"));
	        
	        $week_sql = "SELECT COALESCE(SUM(p.amount), 0) as week_collection
	                    FROM payments p
	                    JOIN unit_assignments ua ON p.assignment_id = ua.id
	                    JOIN buildings b ON ua.building_id = b.id
	                    WHERE b.owner_id = ?
	                    AND p.payment_date BETWEEN ? AND ?";
	        $stmt = $conn->prepare($week_sql);
	        $stmt->bind_param("iss", $owner_id, $week_start, $week_end);
	        $stmt->execute();
	        $week_collection = $stmt->get_result()->fetch_assoc()['week_collection'];
	        $stmt->close();
	        
	        $weekly_data[] = [
	            'week' => $week,
	            'start' => $week_start,
	            'end' => $week_end,
	            'collection' => $week_collection
	        ];
	    }
	    
	    // Last 7 days breakdown
	    $daily_data = [];
	    for ($i = 6; $i >= 0; $i--) {
	        $day_date = date('Y-m-d', strtotime("-$i days"));
	        
	        $day_sql = "SELECT COALESCE(SUM(p.amount), 0) as day_collection
	                    FROM payments p
	                    JOIN unit_assignments ua ON p.assignment_id = ua.id
	                    JOIN buildings b ON ua.building_id = b.id
	                    WHERE b.owner_id = ?
	                    AND DATE(p.payment_date) = ?";
	        $stmt = $conn->prepare($day_sql);
	        $stmt->bind_param("is", $owner_id, $day_date);
	        $stmt->execute();
	        $day_collection = $stmt->get_result()->fetch_assoc()['day_collection'];
	        $stmt->close();
	        
	        $daily_data[] = [
	            'date' => $day_date,
	            'day_name' => date('D', strtotime($day_date)),
	            'collection' => $day_collection
	        ];
	    }
	    ?>
	    
	    <div class="collection-tracker-grid">
	        <!-- Summary Card -->
	        <div class="dashboard-card collection-summary">
	            <div class="card-header">
	                <h2>
	                    <i class="fas fa-wallet"></i>
	                    Collection Summary
	                </h2>
	            </div>
	            <div class="card-body">
	                <div class="collection-overview">
	                    <div class="collection-stat">
	                        <span class="stat-label">Expected This Month</span>
	                        <span class="stat-value expected">₹<?php echo number_format($expected_rent, 2); ?></span>
	                    </div>
	                    <div class="collection-stat">
	                        <span class="stat-label">Collected So Far</span>
	                        <span class="stat-value collected">₹<?php echo number_format($collected_rent, 2); ?></span>
	                    </div>
	                    <div class="collection-stat">
	                        <span class="stat-label">Pending Collection</span>
	                        <span class="stat-value pending">₹<?php echo number_format($pending_rent, 2); ?></span>
	                    </div>
	                </div>
	                
	                <!-- Collection Rate Progress -->
	                <div class="collection-progress">
	                    <div class="progress-header">
	                        <span>Collection Rate</span>
	                        <strong class="<?php echo $collection_percentage >= 80 ? 'text-success' : ($collection_percentage >= 60 ? 'text-warning' : 'text-danger'); ?>">
	                            <?php echo $collection_percentage; ?>%
	                        </strong>
	                    </div>
	                    <div class="progress-bar">
	                        <div class="progress-fill <?php echo $collection_percentage >= 80 ? 'success' : ($collection_percentage >= 60 ? 'warning' : 'danger'); ?>" 
	                             style="width: <?php echo $collection_percentage; ?>%;"></div>
	                    </div>
	                    <div class="progress-labels">
	                        <span>0%</span>
	                        <span>50%</span>
	                        <span>100%</span>
	                    </div>
	                </div>
	                
	                <!-- Status Message -->
	                <div class="collection-status">
	                    <?php if ($collection_percentage >= 80): ?>
	                    <div class="status-message status-good">
	                        <i class="fas fa-check-circle"></i>
	                        <span>Excellent! Collection is on track.</span>
	                    </div>
	                    <?php elseif ($collection_percentage >= 60): ?>
	                    <div class="status-message status-warning">
	                        <i class="fas fa-exclamation-triangle"></i>
	                        <span>Moderate collection. Follow up with pending tenants.</span>
	                    </div>
	                    <?php else: ?>
	                    <div class="status-message status-danger">
	                        <i class="fas fa-times-circle"></i>
	                        <span>Low collection rate. Immediate action needed!</span>
	                    </div>
	                    <?php endif; ?>
	                </div>
	            </div>
	        </div>
	        
	        <!-- Weekly Breakdown -->
	        <div class="dashboard-card">
	            <div class="card-header">
	                <h2>
	                    <i class="fas fa-calendar-week"></i>
	                    Weekly Breakdown
	                </h2>
	            </div>
	            <div class="card-body">
	                <div class="breakdown-list">
	                    <?php foreach ($weekly_data as $week): ?>
	                    <div class="breakdown-item">
	                        <div class="breakdown-label">
	                            <strong>Week <?php echo $week['week']; ?></strong>
	                            <small><?php echo date('M d', strtotime($week['start'])); ?> - <?php echo date('M d', strtotime($week['end'])); ?></small>
	                        </div>
	                        <div class="breakdown-value">
	                            ₹<?php echo number_format($week['collection'], 2); ?>
	                        </div>
	                    </div>
	                    <?php endforeach; ?>
	                </div>
	            </div>
	        </div>
	        
	        <!-- Last 7 Days -->
	        <div class="dashboard-card">
	            <div class="card-header">
	                <h2>
	                    <i class="fas fa-calendar-day"></i>
	                    Last 7 Days
	                </h2>
	            </div>
	            <div class="card-body">
	                <div class="breakdown-list">
	                    <?php foreach ($daily_data as $day): ?>
	                    <div class="breakdown-item">
	                        <div class="breakdown-label">
	                            <strong><?php echo $day['day_name']; ?></strong>
	                            <small><?php echo date('M d, Y', strtotime($day['date'])); ?></small>
	                        </div>
	                        <div class="breakdown-value <?php echo $day['collection'] > 0 ? 'has-collection' : ''; ?>">
	                            ₹<?php echo number_format($day['collection'], 2); ?>
	                        </div>
	                    </div>
	                    <?php endforeach; ?>
	                </div>
	            </div>
	        </div>
	    </div>
	</div>

	<!-- NEW: Top Performers Section -->
	<div class="top-performers-section">
	    <h2 class="section-title">
	        <i class="fas fa-trophy"></i>
	        Top Performers - Star Tenants
	    </h2>
	    
	    <div class="performers-grid">
		<?php
		// 1. Best Paying Tenants (Most Consistent Payers) - FINAL FIX
		$best_payers_sql = "SELECT 
		                        t.id,
		                        t.full_name,
		                        t.phone_number,
		                        b.name as building_name,
		                        u.unit_name,
		                        COUNT(p.id) as total_payments,
		                        SUM(p.amount) as total_paid,
		                        MIN(p.payment_date) as first_payment,
		                        MAX(p.payment_date) as last_payment,
		                        DATEDIFF(MAX(p.payment_date), MIN(p.payment_date)) as payment_span_days
		                    FROM tenants t
		                    JOIN unit_assignments ua ON t.id = ua.tenant_id
		                    JOIN buildings b ON ua.building_id = b.id
		                    JOIN units u ON ua.unit_id = u.id
		                    JOIN payments p ON ua.id = p.assignment_id
		                    WHERE b.owner_id = ?
		                    AND ua.end_date IS NULL
		                    GROUP BY t.id, t.full_name, t.phone_number, b.name, u.unit_name
		                    HAVING total_payments >= 3
		                    ORDER BY total_payments DESC, total_paid DESC
		                    LIMIT 5";
		$stmt = $conn->prepare($best_payers_sql);
		$stmt->bind_param("i", $owner_id);
		$stmt->execute();
		$best_payers = $stmt->get_result();
		$stmt->close();
		?>

		<!-- Best Paying Tenants -->
		<div class="dashboard-card performer-card">
		    <div class="card-header">
		        <h2>
		            <i class="fas fa-medal"></i>
		            Best Paying Tenants
		        </h2>
		        <span class="badge badge-success">Most Payments</span>
		    </div>
		    <div class="card-body">
		        <?php if ($best_payers->num_rows > 0): ?>
		        <div class="performers-list">
		            <?php 
		            $rank = 1;
		            while ($tenant = $best_payers->fetch_assoc()): 
		            ?>
		            <div class="performer-item">
		                <div class="performer-rank rank-<?php echo $rank; ?>">
		                    <?php if ($rank == 1): ?>
		                    <i class="fas fa-crown"></i>
		                    <?php else: ?>
		                    <span><?php echo $rank; ?></span>
		                    <?php endif; ?>
		                </div>
		                <div class="performer-info">
		                    <h4><?php echo htmlspecialchars($tenant['full_name']); ?></h4>
		                    <p><?php echo htmlspecialchars($tenant['building_name']); ?> - <?php echo htmlspecialchars($tenant['unit_name']); ?></p>
		                    <div class="performer-stats">
		                        <span class="stat-badge">
		                            <i class="fas fa-check-circle"></i>
		                            <?php echo $tenant['total_payments']; ?> payments
		                        </span>
		                        <span class="stat-badge">
		                            <i class="fas fa-rupee-sign"></i>
		                            ₹<?php echo number_format($tenant['total_paid'], 0); ?> paid
		                        </span>
		                    </div>
		                </div>
		                <a href="tel:<?php echo $tenant['phone_number']; ?>" class="performer-action" title="Call">
		                    <i class="fas fa-phone"></i>
		                </a>
		            </div>
		            <?php 
		            $rank++;
		            endwhile; 
		            ?>
		        </div>
		        <?php else: ?>
		        <div class="empty-state">
		            <i class="fas fa-medal"></i>
		            <p>No tenants with sufficient payment history yet</p>
		        </div>
		        <?php endif; ?>
		    </div>
		</div>


	        <?php
	        // 2. Longest Staying Tenants
	        $longest_tenants_sql = "SELECT 
	                                    t.id,
	                                    t.full_name,
	                                    t.phone_number,
	                                    b.name as building_name,
	                                    u.unit_name,
	                                    ua.start_date,
	                                    DATEDIFF(CURDATE(), ua.start_date) as days_stayed,
	                                    ROUND(DATEDIFF(CURDATE(), ua.start_date) / 365.25, 1) as years_stayed
	                                FROM tenants t
	                                JOIN unit_assignments ua ON t.id = ua.tenant_id
	                                JOIN buildings b ON ua.building_id = b.id
	                                JOIN units u ON ua.unit_id = u.id
	                                WHERE b.owner_id = ?
	                                AND ua.end_date IS NULL
	                                ORDER BY days_stayed DESC
	                                LIMIT 5";
	        $stmt = $conn->prepare($longest_tenants_sql);
	        $stmt->bind_param("i", $owner_id);
	        $stmt->execute();
	        $longest_tenants = $stmt->get_result();
	        $stmt->close();
	        ?>
	        
	        <!-- Longest Staying Tenants -->
	        <div class="dashboard-card performer-card">
	            <div class="card-header">
	                <h2>
	                    <i class="fas fa-star"></i>
	                    Longest Staying Tenants
	                </h2>
	                <span class="badge badge-info">Most Loyal</span>
	            </div>
	            <div class="card-body">
	                <?php if ($longest_tenants->num_rows > 0): ?>
	                <div class="performers-list">
	                    <?php 
	                    $rank = 1;
	                    while ($tenant = $longest_tenants->fetch_assoc()): 
	                    ?>
	                    <div class="performer-item">
	                        <div class="performer-rank rank-<?php echo $rank; ?>">
	                            <?php if ($rank == 1): ?>
	                            <i class="fas fa-crown"></i>
	                            <?php else: ?>
	                            <span><?php echo $rank; ?></span>
	                            <?php endif; ?>
	                        </div>
	                        <div class="performer-info">
	                            <h4><?php echo htmlspecialchars($tenant['full_name']); ?></h4>
	                            <p><?php echo htmlspecialchars($tenant['building_name']); ?> - <?php echo htmlspecialchars($tenant['unit_name']); ?></p>
	                            <div class="performer-stats">
	                                <span class="stat-badge">
	                                    <i class="fas fa-calendar-alt"></i>
	                                    Since <?php echo date('M Y', strtotime($tenant['start_date'])); ?>
	                                </span>
	                                <span class="stat-badge">
	                                    <i class="fas fa-clock"></i>
	                                    <?php echo $tenant['years_stayed']; ?> years
	                                </span>
	                            </div>
	                        </div>
	                        <a href="tel:<?php echo $tenant['phone_number']; ?>" class="performer-action" title="Call">
	                            <i class="fas fa-phone"></i>
	                        </a>
	                    </div>
	                    <?php 
	                    $rank++;
	                    endwhile; 
	                    ?>
	                </div>
	                <?php else: ?>
	                <div class="empty-state">
	                    <i class="fas fa-star"></i>
	                    <p>No active tenants found</p>
	                </div>
	                <?php endif; ?>
	            </div>
	        </div>

	        <?php
	        // 3. Highest Rent Contributors
	        $highest_contributors_sql = "SELECT 
	                                        t.id,
	                                        t.full_name,
	                                        t.phone_number,
	                                        b.name as building_name,
	                                        u.unit_name,
	                                        SUM(p.amount) as total_contributed,
	                                        COUNT(p.id) as payment_count
	                                    FROM tenants t
	                                    JOIN unit_assignments ua ON t.id = ua.tenant_id
	                                    JOIN buildings b ON ua.building_id = b.id
	                                    JOIN units u ON ua.unit_id = u.id
	                                    JOIN payments p ON ua.id = p.assignment_id
	                                    WHERE b.owner_id = ?
	                                    AND ua.end_date IS NULL
	                                    GROUP BY t.id, t.full_name, t.phone_number, b.name, u.unit_name
	                                    ORDER BY total_contributed DESC
	                                    LIMIT 5";
	        $stmt = $conn->prepare($highest_contributors_sql);
	        $stmt->bind_param("i", $owner_id);
	        $stmt->execute();
	        $highest_contributors = $stmt->get_result();
	        $stmt->close();
	        ?>
	        
	        <!-- Highest Contributors -->
	        <div class="dashboard-card performer-card">
	            <div class="card-header">
	                <h2>
	                    <i class="fas fa-hand-holding-usd"></i>
	                    Highest Rent Contributors
	                </h2>
	                <span class="badge badge-warning">Total Revenue</span>
	            </div>
	            <div class="card-body">
	                <?php if ($highest_contributors->num_rows > 0): ?>
	                <div class="performers-list">
	                    <?php 
	                    $rank = 1;
	                    while ($tenant = $highest_contributors->fetch_assoc()): 
	                    ?>
	                    <div class="performer-item">
	                        <div class="performer-rank rank-<?php echo $rank; ?>">
	                            <?php if ($rank == 1): ?>
	                            <i class="fas fa-crown"></i>
	                            <?php else: ?>
	                            <span><?php echo $rank; ?></span>
	                            <?php endif; ?>
	                        </div>
	                        <div class="performer-info">
	                            <h4><?php echo htmlspecialchars($tenant['full_name']); ?></h4>
	                            <p><?php echo htmlspecialchars($tenant['building_name']); ?> - <?php echo htmlspecialchars($tenant['unit_name']); ?></p>
	                            <div class="performer-stats">
	                                <span class="stat-badge">
	                                    <i class="fas fa-rupee-sign"></i>
	                                    ₹<?php echo number_format($tenant['total_contributed'], 0); ?> total
	                                </span>
	                                <span class="stat-badge">
	                                    <i class="fas fa-receipt"></i>
	                                    <?php echo $tenant['payment_count']; ?> payments
	                                </span>
	                            </div>
	                        </div>
	                        <a href="tel:<?php echo $tenant['phone_number']; ?>" class="performer-action" title="Call">
	                            <i class="fas fa-phone"></i>
	                        </a>
	                    </div>
	                    <?php 
	                    $rank++;
	                    endwhile; 
	                    ?>
	                </div>
	                <?php else: ?>
	                <div class="empty-state">
	                    <i class="fas fa-hand-holding-usd"></i>
	                    <p>No payment data available</p>
	                </div>
	                <?php endif; ?>
	            </div>
	        </div>
	    </div>
	</div>
	
	<!-- NEW: Quick Contact List -->
	<div class="quick-contact-section">
	    <h2 class="section-title">
	        <i class="fas fa-address-book"></i>
	        Quick Contact - Active Tenants
	    </h2>
	    
	    <?php
	    // Get all active tenants with contact info
	    $contacts_sql = "SELECT 
	                        t.id,
	                        t.full_name,
	                        t.phone_number,
	                        t.email,
	                        b.name as building_name,
	                        u.unit_name,
	                        ua.start_date,
	                        DATEDIFF(CURDATE(), ua.start_date) as days_occupied,
	                        (SELECT SUM(amount) 
	                         FROM rent_items 
	                         WHERE assignment_id = ua.id 
	                         AND status = 'Unpaid' 
	                         AND due_date < CURDATE()) as overdue_amount
	                    FROM tenants t
	                    JOIN unit_assignments ua ON t.id = ua.tenant_id
	                    JOIN buildings b ON ua.building_id = b.id
	                    JOIN units u ON ua.unit_id = u.id
	                    WHERE b.owner_id = ?
	                    AND ua.end_date IS NULL
	                    ORDER BY b.name ASC, u.unit_name ASC";
	    $stmt = $conn->prepare($contacts_sql);
	    $stmt->bind_param("i", $owner_id);
	    $stmt->execute();
	    $contacts = $stmt->get_result();
	    $total_contacts = $contacts->num_rows;
	    $stmt->close();
	    ?>
	    
	    <div class="dashboard-card">
	        <div class="card-header">
	            <h2>
	                <i class="fas fa-users"></i>
	                Active Tenants Directory
	            </h2>
	            <span class="badge badge-primary"><?php echo $total_contacts; ?> Tenants</span>
	        </div>
	        <div class="card-body">
	            <?php if ($total_contacts > 0): ?>
	            
	            <!-- Search/Filter Bar -->
	            <div class="contact-search-bar">
	                <div class="search-input-wrapper">
	                    <i class="fas fa-search"></i>
	                    <input type="text" id="contactSearch" class="contact-search-input" 
	                           placeholder="Search by name, building, or unit...">
	                </div>
	                <div class="contact-filters">
	                    <button class="filter-btn active" data-filter="all">
	                        All (<?php echo $total_contacts; ?>)
	                    </button>
	                    <button class="filter-btn" data-filter="overdue">
	                        <i class="fas fa-exclamation-circle"></i>
	                        Overdue
	                    </button>
	                </div>
	            </div>
	            
	            <!-- Contacts List -->
	            <div class="contacts-grid" id="contactsGrid">
	                <?php 
	                $contacts->data_seek(0); // Reset result pointer
	                while ($contact = $contacts->fetch_assoc()): 
	                    $has_overdue = $contact['overdue_amount'] > 0;
	                ?>
	                <div class="contact-card <?php echo $has_overdue ? 'has-overdue' : ''; ?>" 
	                     data-search="<?php echo strtolower($contact['full_name'] . ' ' . $contact['building_name'] . ' ' . $contact['unit_name']); ?>">
	                    
	                    <!-- Contact Avatar -->
	                    <div class="contact-avatar">
	                        <?php echo strtoupper(substr($contact['full_name'], 0, 1)); ?>
	                    </div>
	                    
	                    <!-- Contact Info -->
	                    <div class="contact-info">
	                        <h4><?php echo htmlspecialchars($contact['full_name']); ?></h4>
	                        <p class="contact-location">
	                            <i class="fas fa-building"></i>
	                            <?php echo htmlspecialchars($contact['building_name']); ?> - <?php echo htmlspecialchars($contact['unit_name']); ?>
	                        </p>
	                        <p class="contact-phone">
	                            <i class="fas fa-phone"></i>
	                            <?php echo htmlspecialchars($contact['phone_number']); ?>
	                        </p>
	                        <?php if (!empty($contact['email'])): ?>
	                        <p class="contact-email">
	                            <i class="fas fa-envelope"></i>
	                            <?php echo htmlspecialchars($contact['email']); ?>
	                        </p>
	                        <?php endif; ?>
	                        
	                        <!-- Tenant Status -->
	                        <div class="contact-status">
	                            <span class="status-badge">
	                                <i class="fas fa-calendar-alt"></i>
	                                <?php echo round($contact['days_occupied'] / 30); ?> months
	                            </span>
	                            <?php if ($has_overdue): ?>
	                            <span class="status-badge overdue-badge">
	                                <i class="fas fa-exclamation-triangle"></i>
	                                ₹<?php echo number_format($contact['overdue_amount'], 0); ?> overdue
	                            </span>
	                            <?php endif; ?>
	                        </div>
	                    </div>
	                    
	                    <!-- Contact Actions -->
	                    <div class="contact-actions">
	                        <a href="tel:<?php echo $contact['phone_number']; ?>" 
	                           class="contact-action-btn call-btn" 
	                           title="Call">
	                            <i class="fas fa-phone"></i>
	                        </a>
	                        <a href="sms:<?php echo $contact['phone_number']; ?>" 
	                           class="contact-action-btn sms-btn" 
	                           title="SMS">
	                            <i class="fas fa-sms"></i>
	                        </a>
	                        <?php if (!empty($contact['email'])): ?>
	                        <a href="mailto:<?php echo $contact['email']; ?>" 
	                           class="contact-action-btn email-btn" 
	                           title="Email">
	                            <i class="fas fa-envelope"></i>
	                        </a>
	                        <?php endif; ?>
	                        <a href="https://wa.me/91<?php echo preg_replace('/[^0-9]/', '', $contact['phone_number']); ?>" 
	                           target="_blank"
	                           class="contact-action-btn whatsapp-btn" 
	                           title="WhatsApp">
	                            <i class="fab fa-whatsapp"></i>
	                        </a>
	                    </div>
	                </div>
	                <?php endwhile; ?>
	            </div>
	            
	            <?php else: ?>
	            <div class="empty-state">
	                <i class="fas fa-address-book"></i>
	                <p>No active tenants found</p>
	            </div>
	            <?php endif; ?>
	        </div>
	    </div>
	</div>

	<script>
	// Contact Search Functionality
	document.addEventListener('DOMContentLoaded', function() {
	    const searchInput = document.getElementById('contactSearch');
	    const contactCards = document.querySelectorAll('.contact-card');
	    const filterBtns = document.querySelectorAll('.filter-btn');
	    
	    // Search functionality
	    if (searchInput) {
	        searchInput.addEventListener('input', function() {
	            const searchTerm = this.value.toLowerCase();
	            
	            contactCards.forEach(card => {
	                const searchData = card.getAttribute('data-search');
	                if (searchData.includes(searchTerm)) {
	                    card.style.display = '';
	                } else {
	                    card.style.display = 'none';
	                }
	            });
	        });
	    }
	    
	    // Filter functionality
	    filterBtns.forEach(btn => {
	        btn.addEventListener('click', function() {
	            // Update active state
	            filterBtns.forEach(b => b.classList.remove('active'));
	            this.classList.add('active');
	            
	            const filter = this.getAttribute('data-filter');
	            
	            contactCards.forEach(card => {
	                if (filter === 'all') {
	                    card.style.display = '';
	                } else if (filter === 'overdue') {
	                    if (card.classList.contains('has-overdue')) {
	                        card.style.display = '';
	                    } else {
	                        card.style.display = 'none';
	                    }
	                }
	            });
	            
	            // Clear search when changing filter
	            if (searchInput) {
	                searchInput.value = '';
	            }
	        });
	    });
	});
	</script>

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
