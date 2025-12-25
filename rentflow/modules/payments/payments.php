<?php
/**
 * RentFlow - Payments Management (UPGRADED v2.0)
 * Smart allocation + Visual splitter + Safe balances
 */
$page_title = "Payments";
$page_css = "payments.css";
require_once '../../includes/auth.php';
require_once '../../config/config.php';
include '../../includes/header.php';

$owner_id = $_SESSION['owner_id'];

// Handle payment processing
if ($_POST && isset($_POST['process_payment'])) {
    $assignment_id = $_POST['assignment_id'];
    $amount = floatval($_POST['amount']);
    $payment_date = $_POST['payment_date'];
    $payment_method = $_POST['payment_method'];
    $reference = $_POST['reference'] ?? '';
    
    // Get tenant details for logging
    $tenant_sql = "SELECT t.full_name, u.unit_name, b.name as building_name 
                   FROM unit_assignments ua 
                   JOIN tenants t ON ua.tenant_id = t.id 
                   JOIN units u ON ua.unit_id = u.id 
                   JOIN buildings b ON ua.building_id = b.id 
                   WHERE ua.id = ?";
    $stmt = $conn->prepare($tenant_sql);
    $stmt->bind_param("i", $assignment_id);
    $stmt->execute();
    $tenant_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    // Insert payment record
    $payment_sql = "INSERT INTO payments (assignment_id, amount, payment_date, payment_method, reference_number, created_at) VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($payment_sql);
    $stmt->bind_param("idsss", $assignment_id, $amount, $payment_date, $payment_method, $reference);
    $payment_id = $stmt->execute() ? $conn->insert_id : 0;
    $stmt->close();
    
    if ($payment_id) {
        // SMART ALLOCATION: Rent → Bills → Overpayment
        smartAllocatePayment($conn, $payment_id, $assignment_id, $amount, $owner_id);
        
        $_SESSION['success'] = "Payment ₹" . number_format($amount, 2) . " recorded for " . 
                              $tenant_data['full_name'] . " (" . $tenant_data['building_name'] . " - " . $tenant_data['unit_name'] . ")";
    } else {
        $_SESSION['error'] = "Payment recording failed!";
    }
    header("Location: payments.php");
    exit;
}

// Fetch payments with tenant/building info
$payments_sql = "SELECT p.*, t.full_name, b.name as building_name, u.unit_name,
                        DATE_FORMAT(p.payment_date, '%d %b %Y') as formatted_date,
                        CASE 
                            WHEN pa.item_type = 'RENT' THEN 'Rent'
                            WHEN pa.item_type = 'BILL' THEN 'Bill'
                            ELSE 'Overpayment'
                        END as allocation_type
                 FROM payments p 
                 JOIN unit_assignments ua ON p.assignment_id = ua.id
                 JOIN tenants t ON ua.tenant_id = t.id
                 JOIN units u ON ua.unit_id = u.id
                 JOIN buildings b ON ua.building_id = b.id
                 LEFT JOIN payment_allocations pa ON p.id = pa.payment_id
                 WHERE b.owner_id = ? 
                 ORDER BY p.payment_date DESC, p.created_at DESC 
                 LIMIT 100";
$stmt = $conn->prepare($payments_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$payments = $stmt->get_result();
$stmt->close();

// Get active assignments for payment form
$assignments_sql = "SELECT ua.id, t.full_name, t.phone_number, b.name as building, u.unit_name,
                          COALESCE(SUM(ri.amount - ri.amount_paid), 0) as rent_due,
                          COALESCE(SUM(bl.amount - bl.amount_paid), 0) as bill_due
                   FROM unit_assignments ua
                   JOIN tenants t ON ua.tenant_id = t.id
                   JOIN buildings b ON ua.building_id = b.id
                   JOIN units u ON ua.unit_id = u.id
                   LEFT JOIN rent_items ri ON ua.id = ri.assignment_id AND ri.status IN ('Pending','Overdue','Partially Paid')
                   LEFT JOIN bills bl ON ua.id = bl.assignment_id AND bl.status IN ('Pending','Overdue','Partially Paid')
                   WHERE b.owner_id = ? AND ua.end_date IS NULL
                   GROUP BY ua.id, t.id, b.id, u.id
                   HAVING rent_due > 0 OR bill_due > 0
                   ORDER BY t.full_name";
$stmt = $conn->prepare($assignments_sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$assignments = $stmt->get_result();
$stmt->close();
?>

<div class="payments-container">
    <!-- Payment Form -->
    <div class="payment-form-card">
        <div class="card-header">
            <h2><i class="fas fa-plus-circle"></i> Record New Payment</h2>
        </div>
        <form method="POST" class="payment-form">
            <input type="hidden" name="process_payment" value="1">
            
            <div class="form-row">
                <div class="form-group">
                    <label>Tenant / Unit <span class="required">*</span></label>
                    <select name="assignment_id" id="assignment_select" required class="form-control">
                        <option value="">Select tenant with dues</option>
                        <?php while($assignment = $assignments->fetch_assoc()): ?>
                            <option value="<?= $assignment['id'] ?>" 
                                    data-rent-due="<?= $assignment['rent_due'] ?>"
                                    data-bill-due="<?= $assignment['bill_due'] ?>"
                                    data-total-due="<?= $assignment['rent_due'] + $assignment['bill_due'] ?>">
                                <?= htmlspecialchars($assignment['full_name']) ?> - <?= htmlspecialchars($assignment['building'] . ' - ' . $assignment['unit_name']) ?>
                                (Rent: ₹<?= number_format($assignment['rent_due'], 2) ?> | Bill: ₹<?= number_format($assignment['bill_due'], 2) ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row amount-section">
                <div class="form-group">
                    <label>Amount <span class="required">*</span></label>
                    <input type="number" name="amount" id="payment_amount" step="0.01" min="0" required 
                           class="form-control" placeholder="0.00">
                    <small id="due-amount-display">Select tenant to see dues</small>
                </div>
                <div class="form-group">
                    <label>Pay Full Dues</label>
                    <button type="button" id="pay-full" class="btn btn-outline-primary">Pay Full Amount</button>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Payment Date <span class="required">*</span></label>
                    <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Payment Method <span class="required">*</span></label>
                    <select name="payment_method" required class="form-control">
                        <option value="Cash">Cash</option>
                        <option value="UPI">UPI</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Cheque">Cheque</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>Reference # (Transaction ID)</label>
                <input type="text" name="reference" class="form-control" placeholder="UPI TXN ID / Cheque #">
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-check"></i> Record Payment
                </button>
            </div>
        </form>
    </div>

    <!-- Payments Table -->
    <div class="payments-table-card">
        <div class="card-header">
            <h2><i class="fas fa-history"></i> Payment History</h2>
            <div class="table-stats">
                <?php 
                $total_collected_sql = "SELECT COALESCE(SUM(p.amount), 0) as total FROM payments p 
                                        JOIN unit_assignments ua ON p.assignment_id = ua.id 
                                        JOIN buildings b ON ua.building_id = b.id 
                                        WHERE b.owner_id = ?";
                $stmt = $conn->prepare($total_collected_sql);
                $stmt->bind_param("i", $owner_id);
                $stmt->execute();
                $total_collected = $stmt->get_result()->fetch_assoc()['total'];
                $stmt->close();
                ?>
                <span class="stat">Total Collected: ₹<?= number_format($total_collected, 2) ?></span>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-payments">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Tenant</th>
                        <th>Property</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Ref#</th>
                        <th>Allocated To</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($payments->num_rows > 0): ?>
                        <?php while($payment = $payments->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= $payment['formatted_date'] ?></strong></td>
                                <td><?= htmlspecialchars($payment['full_name']) ?></td>
                                <td>
                                    <small><?= htmlspecialchars($payment['building_name']) ?></small><br>
                                    <strong><?= htmlspecialchars($payment['unit_name']) ?></strong>
                                </td>
                                <td class="amount">
                                    <strong class="text-success">₹<?= number_format($payment['amount'], 2) ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $payment['payment_method'] == 'Cash' ? 'success' : 'info' ?>">
                                        <?= htmlspecialchars($payment['payment_method']) ?>
                                    </span>
                                </td>
                               <td><?= htmlspecialchars($payment['reference_number'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($payment['allocation_type'] ?: 'Pending Allocation') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No payments recorded yet</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Smart payment amount handler
document.getElementById('assignment_select').addEventListener('change', function() {
    const option = this.options[this.selectedIndex];
    const rentDue = parseFloat(option.dataset.rentDue) || 0;
    const billDue = parseFloat(option.dataset.billDue) || 0;
    const totalDue = parseFloat(option.dataset.totalDue) || 0;
    
    document.getElementById('due-amount-display').textContent = 
        `Rent Due: ₹${rentDue.toLocaleString()} | Bill Due: ₹${billDue.toLocaleString()} | Total: ₹${totalDue.toLocaleString()}`;
    
    document.getElementById('pay-full').onclick = function() {
        document.getElementById('payment_amount').value = totalDue;
    };
});
</script>

<?php include '../../includes/footer.php'; ?>

<?php
// SMART ALLOCATION FUNCTION
function smartAllocatePayment($conn, $payment_id, $assignment_id, $amount, $owner_id) {
    // 1. Allocate to Pending Rent Items
    $rent_sql = "SELECT ri.id, ri.amount - ri.amount_paid as remaining 
                 FROM rent_items ri 
                 WHERE ri.assignment_id = ? AND ri.status IN ('Pending', 'Overdue', 'Partially Paid')
                 ORDER BY ri.due_date ASC";
    $stmt = $conn->prepare($rent_sql);
    $stmt->bind_param("i", $assignment_id);
    $stmt->execute();
    $rents = $stmt->get_result();
    
    while ($rent = $rents->fetch_assoc() && $amount > 0) {
        $allocate = min($amount, $rent['remaining']);
        
        $alloc_sql = "INSERT INTO payment_allocations (payment_id, item_id, item_type, amount) 
                      VALUES (?, ?, 'RENT', ?)";
        $alloc_stmt = $conn->prepare($alloc_sql);
        $alloc_stmt->bind_param("iid", $payment_id, $rent['id'], $allocate);
        $alloc_stmt->execute();
        $alloc_stmt->close();
        
        // Update rent item
        $new_paid = ($rent['amount'] - $rent['remaining']) + $allocate;
        $new_status = $rent['remaining'] <= $allocate ? 'Paid' : 'Partially Paid';
        $update_sql = "UPDATE rent_items SET amount_paid = ?, status = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("dsi", $new_paid, $new_status, $rent['id']);
        $update_stmt->execute();
        $update_stmt->close();
        
        $amount -= $allocate;
    }
    $stmt->close();
    
    // 2. Allocate to Pending Bills
    if ($amount > 0) {
        $bill_sql = "SELECT bl.id, bl.amount - bl.amount_paid as remaining 
                     FROM bills bl 
                     WHERE bl.assignment_id = ? AND bl.status IN ('Pending', 'Overdue', 'Partially Paid')
                     ORDER BY bl.due_date ASC";
        $stmt = $conn->prepare($bill_sql);
        $stmt->bind_param("i", $assignment_id);
        $stmt->execute();
        $bills = $stmt->get_result();
        
        while ($bill = $bills->fetch_assoc() && $amount > 0) {
            $allocate = min($amount, $bill['remaining']);
            
            $alloc_sql = "INSERT INTO payment_allocations (payment_id, item_id, item_type, amount) 
                          VALUES (?, ?, 'BILL', ?)";
            $alloc_stmt = $conn->prepare($alloc_sql);
            $alloc_stmt->bind_param("iid", $payment_id, $bill['id'], $allocate);
            $alloc_stmt->execute();
            $alloc_stmt->close();
            
            $new_paid = ($bill['amount'] - $bill['remaining']) + $allocate;
            $new_status = $bill['remaining'] <= $allocate ? 'Paid' : 'Partially Paid';
            $update_sql = "UPDATE bills SET amount_paid = ?, status = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("dsi", $new_paid, $new_status, $bill['id']);
            $update_stmt->execute();
            $update_stmt->close();
            
            $amount -= $allocate;
        }
        $stmt->close();
    }
    
    // 3. Overpayment stored as credit (if any left)
    if ($amount > 0) {
        // Store as credit note (future enhancement)
    }
}
?>
