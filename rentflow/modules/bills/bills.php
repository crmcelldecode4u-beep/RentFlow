<?php
/**
 * RentFlow - Bills Management (UPGRADED v2.0)
 * Smart templates + Bulk generation + Payment tracking
 */
$page_title = "Bills";
$page_css = "bills.css";
require_once '../../includes/auth.php';
require_once '../../config/config.php';
include '../../includes/header.php';

$owner_id = $_SESSION['owner_id'];

// Handle bill creation
if ($_POST && isset($_POST['create_bill'])) {
    $assignment_id = $_POST['assignment_id'];
    $bill_type = $_POST['bill_type'];
    $amount = floatval($_POST['amount']);
    $due_date = $_POST['due_date'];
    $description = $_POST['description'] ?? '';
    
    $sql = "INSERT INTO bills (assignment_id, bill_type, amount, amount_paid, status, due_date, description, created_at) 
            VALUES (?, ?, ?, 0, 'Pending', ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isdss", $assignment_id, $bill_type, $amount, $due_date, $description);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Bill ₹" . number_format($amount, 2) . " created successfully!";
    } else {
        $_SESSION['error'] = "Failed to create bill!";
    }
    $stmt->close();
    header("Location: bills.php");
    exit;
}

// Handle bulk bill generation
if ($_POST && isset($_POST['bulk_generate'])) {
    $bill_type = $_POST['bulk_type'];
    $amount = floatval($_POST['bulk_amount']);
    $due_date = $_POST['bulk_due_date'];
    
    $bulk_sql = "INSERT INTO bills (assignment_id, bill_type, amount, amount_paid, status, due_date, created_at) 
                 SELECT ua.id, ?, ?, 0, 'Pending', ?, NOW()
                 FROM unit_assignments ua 
                 JOIN buildings b ON ua.building_id = b.id
                 WHERE b.owner_id = ? AND ua.end_date IS NULL";
    
    $stmt = $conn->prepare($bulk_sql);
    $stmt->bind_param("sdsi", $bill_type, $amount, $due_date, $owner_id);
    
    if ($stmt->execute()) {
        $count = $stmt->affected_rows;
        $_SESSION['success'] = "$count bills of ₹" . number_format($amount, 2) . " generated for all tenants!";
    }
    $stmt->close();
    header("Location: bills.php");
    exit;
}

// Fetch bills with tenant info
$bills_sql = "SELECT b.*, t.full_name, bld.name as building_name, u.unit_name,
                     DATEDIFF(b.due_date, CURDATE()) as days_left,
                     CASE 
                         WHEN b.status = 'Pending' AND DATEDIFF(b.due_date, CURDATE()) < 0 THEN 'Overdue'
                         WHEN b.status = 'Pending' THEN 'Pending'
                         ELSE b.status
                     END as display_status
              FROM bills b
              JOIN unit_assignments ua ON b.assignment_id = ua.id
              JOIN tenants t ON ua.tenant_id = t.id
              JOIN units u ON ua.unit_id = u.id
              JOIN buildings bld ON ua.building_id = bld.id
              WHERE bld.owner_id = ?
              ORDER BY b.due_date ASC, b.created_at DESC";
$stmt = $conn->prepare($bills_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$bills = $stmt->get_result();
$stmt->close();

// Get active assignments
$assignments_sql = "SELECT ua.id, t.full_name, t.phone_number, b.name as building, u.unit_name
                   FROM unit_assignments ua
                   JOIN tenants t ON ua.tenant_id = t.id
                   JOIN buildings b ON ua.building_id = b.id
                   JOIN units u ON ua.unit_id = u.id
                   WHERE b.owner_id = ? AND ua.end_date IS NULL
                   ORDER BY t.full_name";
$stmt = $conn->prepare($assignments_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$assignments = $stmt->get_result();
$stmt->close();
?>

<div class="bills-container">
    <!-- Quick Stats -->
    <div class="stats-grid">
        <?php 
        $pending_sql = "SELECT COALESCE(SUM(amount - amount_paid), 0) as total FROM bills 
                        JOIN unit_assignments ua ON bills.assignment_id = ua.id 
                        JOIN buildings b ON ua.building_id = b.id 
                        WHERE b.owner_id = ? AND status IN ('Pending', 'Partially Paid')";
        $stmt = $conn->prepare($pending_sql);
        $stmt->bind_param("i", $owner_id);
        $stmt->execute();
        $pending_total = $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        
        $overdue_sql = "SELECT COALESCE(SUM(amount - amount_paid), 0) as total FROM bills 
                        JOIN unit_assignments ua ON bills.assignment_id = ua.id 
                        JOIN buildings b ON ua.building_id = b.id 
                        WHERE b.owner_id = ? AND status IN ('Pending', 'Partially Paid') 
                        AND due_date < CURDATE()";
        $stmt = $conn->prepare($overdue_sql);
        $stmt->bind_param("i", $owner_id);
        $stmt->execute();
        $overdue_total = $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        ?>
        
        <div class="stat-card pending">
            <div class="stat-icon"><i class="fas fa-clock"></i></div>
            <div class="stat-content">
                <h3>₹<?= number_format($pending_total, 2) ?></h3>
                <p>Pending Bills</p>
            </div>
        </div>
        
        <div class="stat-card overdue">
            <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="stat-content">
                <h3>₹<?= number_format($overdue_total, 2) ?></h3>
                <p>Overdue Amount</p>
            </div>
        </div>
    </div>

    <div class="content-grid">
        <!-- Bill Creation Form -->
        <div class="form-section">
            <div class="section">
                <div class="section-header">
                    <h2><i class="fas fa-plus-circle"></i> Create New Bill</h2>
                </div>
                <form method="POST" class="bill-form">
                    <input type="hidden" name="create_bill" value="1">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tenant <span class="required">*</span></label>
                            <select name="assignment_id" required class="form-control">
                                <option value="">Select tenant</option>
                                <?php $assignments->data_seek(0); while($assignment = $assignments->fetch_assoc()): ?>
                                    <option value="<?= $assignment['id'] ?>">
                                        <?= htmlspecialchars($assignment['full_name']) ?> - 
                                        <?= htmlspecialchars($assignment['building'] . ' - ' . $assignment['unit_name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Bill Type <span class="required">*</span></label>
                            <select name="bill_type" id="bill_type" required class="form-control">
                                <option value="Electricity">Electricity</option>
                                <option value="Water">Water</option>
                                <option value="Maintenance">Maintenance</option>
                                <option value="Gas">Gas</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Amount <span class="required">*</span></label>
                            <input type="number" name="amount" step="0.01" min="0" required 
                                   class="form-control" placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label>Due Date <span class="required">*</span></label>
                            <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+15 days')) ?>" required 
                                   class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3" 
                                  placeholder="Bill details (optional)"></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-plus"></i> Create Bill
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bulk Generation -->
        <div class="bulk-section">
            <div class="section">
                <div class="section-header">
                    <h2><i class="fas fa-copy"></i> Bulk Generate</h2>
                </div>
                <form method="POST" class="bulk-form">
                    <input type="hidden" name="bulk_generate" value="1">
                    
                    <div class="form-group">
                        <label>Bill Type <span class="required">*</span></label>
                        <select name="bulk_type" required class="form-control">
                            <option value="Electricity">Electricity (All Tenants)</option>
                            <option value="Water">Water (All Tenants)</option>
                            <option value="Maintenance">Maintenance (All Tenants)</option>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Amount per Tenant <span class="required">*</span></label>
                            <input type="number" name="bulk_amount" step="0.01" min="0" required 
                                   class="form-control" placeholder="1200">
                        </div>
                        <div class="form-group">
                            <label>Due Date <span class="required">*</span></label>
                            <input type="date" name="bulk_due_date" value="<?= date('Y-m-d', strtotime('+15 days')) ?>" required 
                                   class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success btn-lg" onclick="return confirm('Generate bills for ALL tenants?')">
                            <i class="fas fa-magic"></i> Generate <?= $assignments->num_rows ?> Bills
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bills Table -->
    <div class="section">
        <div class="section-header">
            <h2><i class="fas fa-list"></i> All Bills (<?= $bills->num_rows ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="table bills-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Tenant</th>
                        <th>Property</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($bills->num_rows > 0): ?>
                        <?php while($bill = $bills->fetch_assoc()): ?>
                            <?php 
                            $balance = $bill['amount'] - $bill['amount_paid'];
                            $status_class = $bill['display_status'] == 'Overdue' ? 'danger' : 
                                          ($bill['display_status'] == 'Pending' ? 'warning' : 'success');
                            ?>
                            <tr>
                                <td><?= date('d M Y', strtotime($bill['created_at'])) ?></td>
                                <td><?= htmlspecialchars($bill['full_name']) ?></td>
                                <td>
                                    <small><?= htmlspecialchars($bill['building_name']) ?></small><br>
                                    <strong><?= htmlspecialchars($bill['unit_name']) ?></strong>
                                </td>
                                <td>
                                    <span class="bill-type-badge <?= strtolower($bill['bill_type']) ?>">
                                        <?= htmlspecialchars($bill['bill_type']) ?>
                                    </span>
                                </td>
                                <td class="amount">₹<?= number_format($bill['amount'], 2) ?></td>
                                <td class="amount">₹<?= number_format($bill['amount_paid'], 2) ?></td>
                                <td class="amount <?= $balance > 0 ? 'text-danger' : 'text-success' ?>">
                                    ₹<?= number_format($balance, 2) ?>
                                </td>
                                <td>
                                    <?= date('d M', strtotime($bill['due_date'])) ?>
                                    <small><?= $bill['days_left'] > 0 ? "+{$bill['days_left']} days" : 
                                            ($bill['days_left'] < 0 ? $bill['days_left'] . ' days overdue' : 'Today') ?></small>
                                </td>
                                <td>
                                    <span class="status-badge status-<?= $status_class ?>">
                                        <?= $bill['display_status'] ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="bill_print.php?id=<?= $bill['id'] ?>" class="btn btn-sm btn-secondary" target="_blank">
                                        <i class="fas fa-print"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <i class="fas fa-file-invoice fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No bills created yet</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
