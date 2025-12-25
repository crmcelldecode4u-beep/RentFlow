<?php
/**
 * RentFlow - Enhanced Tenant Profile
 * Complete view with payments, bills, rent schedule, and quick actions
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/rentflow');
}

$current_page = 'tenants';
$owner_id = $_SESSION['owner_id'];

// Get assignment ID
$assignmentId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['assignment_id']) ? (int)$_GET['assignment_id'] : 0);

if ($assignmentId <= 0) {
    $_SESSION['error_message'] = 'No assignment selected.';
    header('Location: ' . BASE_URL . '/modules/tenants/tenants.php');
    exit;
}

// ✅ FIXED: Get complete assignment details (NO date_of_birth)
$stmt = $conn->prepare('SELECT 
                        ua.id, ua.tenant_id, ua.unit_id, ua.building_id, 
                        ua.start_date, ua.end_date, ua.monthly_rent, ua.security_deposit, ua.agreement_notes,
                        t.full_name, t.father_name, t.phone_number, t.alternate_phone, 
                        t.email, t.permanent_address, t.id_proof_type, t.id_proof_number, 
                        t.id_proof_file, t.tenant_status, t.notes as tenant_notes,
                        u.unit_name, u.floor, u.unit_type, u.size_sqft,
                        b.name AS building_name, b.address AS building_address, b.owner_id
                        FROM unit_assignments ua
                        INNER JOIN tenants t ON ua.tenant_id = t.id
                        INNER JOIN units u ON ua.unit_id = u.id
                        INNER JOIN buildings b ON ua.building_id = b.id
                        WHERE ua.id = ? AND b.owner_id = ?');

$stmt->bind_param('ii', $assignmentId, $owner_id);
$stmt->execute();
$result = $stmt->get_result();
$assignment = $result->fetch_assoc();
$stmt->close();

if (!$assignment) {
    $_SESSION['error_message'] = 'Assignment not found or access denied.';
    header('Location: ' . BASE_URL . '/modules/tenants/tenants.php');
    exit;
}

$tenantId = $assignment['tenant_id'];
$isActive = is_null($assignment['end_date']);

// Calculate financial statistics
$stats = [];

// 1. Current Rent Due
$stmt = $conn->prepare("SELECT GREATEST(COALESCE(SUM(ri.amount), 0) - COALESCE(SUM(pa.amount), 0), 0) AS due
                        FROM rent_items ri
                        LEFT JOIN payment_allocations pa ON pa.item_type='RENT' AND pa.item_id=ri.id
                        WHERE ri.assignment_id = ? AND ri.month_end <= LAST_DAY(CURDATE())");
$stmt->bind_param('i', $assignmentId);
$stmt->execute();
$stats['rent_due'] = (float)$stmt->get_result()->fetch_assoc()['due'];
$stmt->close();

// 2. Bills Due
$stmt = $conn->prepare("SELECT GREATEST(COALESCE(SUM(b.amount), 0) - COALESCE(SUM(pa.amount), 0), 0) AS due
                        FROM bills b
                        LEFT JOIN payment_allocations pa ON pa.item_type='BILL' AND pa.item_id=b.id
                        WHERE b.assignment_id = ? AND b.bill_date <= CURDATE()");
$stmt->bind_param('i', $assignmentId);
$stmt->execute();
$stats['bills_due'] = (float)$stmt->get_result()->fetch_assoc()['due'];
$stmt->close();

// 3. Total Paid
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE assignment_id = ?");
$stmt->bind_param('i', $assignmentId);
$stmt->execute();
$stats['total_paid'] = (float)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// 4. Months Stayed
$start = new DateTime($assignment['start_date']);
$end = $isActive ? new DateTime() : new DateTime($assignment['end_date']);
$interval = $start->diff($end);
$stats['months_stayed'] = ($interval->y * 12) + $interval->m;

$stats['total_due'] = $stats['rent_due'] + $stats['bills_due'];

// Get recent rent items (last 6 months)
$stmt = $conn->prepare("SELECT ri.*, 
                        COALESCE((SELECT SUM(pa.amount) FROM payment_allocations pa 
                                 WHERE pa.item_type='RENT' AND pa.item_id=ri.id), 0) as paid,
                        ri.amount - COALESCE((SELECT SUM(pa.amount) FROM payment_allocations pa 
                                            WHERE pa.item_type='RENT' AND pa.item_id=ri.id), 0) as pending
                        FROM rent_items ri
                        WHERE ri.assignment_id = ?
                        ORDER BY ri.month_start DESC
                        LIMIT 6");
$stmt->bind_param('i', $assignmentId);
$stmt->execute();
$rent_items = $stmt->get_result();
$stmt->close();

// Get recent bills
$stmt = $conn->prepare("SELECT b.*, 
                        COALESCE((SELECT SUM(pa.amount) FROM payment_allocations pa 
                                 WHERE pa.item_type='BILL' AND pa.item_id=b.id), 0) as paid,
                        b.amount - COALESCE((SELECT SUM(pa.amount) FROM payment_allocations pa 
                                            WHERE pa.item_type='BILL' AND pa.item_id=b.id), 0) as pending
                        FROM bills b
                        WHERE b.assignment_id = ?
                        ORDER BY b.bill_date DESC
                        LIMIT 6");
$stmt->bind_param('i', $assignmentId);
$stmt->execute();
$bills = $stmt->get_result();
$stmt->close();

// Get recent payments
$stmt = $conn->prepare("SELECT p.*, 
                        (SELECT COUNT(*) FROM payment_allocations WHERE payment_id = p.id) as allocation_count
                        FROM payments p
                        WHERE p.assignment_id = ?
                        ORDER BY p.payment_date DESC
                        LIMIT 5");
$stmt->bind_param('i', $assignmentId);
$stmt->execute();
$payments = $stmt->get_result();
$stmt->close();

$page_title = 'Tenant Profile - ' . htmlspecialchars($assignment['full_name']);
include __DIR__ . '/../../includes/header.php';
?>

<style>
/* Tenant Profile Styles */
.main-content {
    padding: 20px;
    background: #f5f7fa;
}

.profile-header {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.header-left {
    display: flex;
    gap: 20px;
    align-items: center;
}

.tenant-avatar {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    font-weight: bold;
    color: white;
}

.tenant-info h1 {
    margin: 0 0 8px 0;
    font-size: 28px;
    color: #2d3748;
}

.tenant-location {
    color: #718096;
    margin: 5px 0;
    font-size: 15px;
}

.tenant-contact {
    display: flex;
    gap: 20px;
    margin-top: 8px;
}

.tenant-contact span {
    color: #4a5568;
    font-size: 14px;
}

.tenant-contact i {
    color: #667eea;
    margin-right: 5px;
}

.status-badge {
    padding: 8px 20px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 15px;
}

.status-badge.active {
    background: #c6f6d5;
    color: #22543d;
}

.status-badge.inactive {
    background: #fed7d7;
    color: #742a2a;
}

.action-buttons {
    display: flex;
    gap: 10px;
}

.btn {
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
}

.btn-primary {
    background: #667eea;
    color: white;
}

.btn-primary:hover {
    background: #5a67d8;
    transform: translateY(-2px);
}

.btn-secondary {
    background: #e2e8f0;
    color: #2d3748;
}

.btn-secondary:hover {
    background: #cbd5e0;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 20px;
}

.stat-icon {
    font-size: 48px;
}

.stat-content h3 {
    margin: 0 0 5px 0;
    font-size: 28px;
    color: #2d3748;
}

.stat-content p {
    margin: 0 0 5px 0;
    color: #718096;
    font-weight: 500;
}

.stat-content small {
    color: #a0aec0;
    font-size: 12px;
}

.stat-card.due {
    border-left: 4px solid #f56565;
}

.stat-card.paid {
    border-left: 4px solid #48bb78;
}

.stat-card.success {
    border-left: 4px solid #48bb78;
}

.stat-card.info {
    border-left: 4px solid #4299e1;
}

.stat-card.deposit {
    border-left: 4px solid #ed8936;
}

/* Content Grid */
.content-grid {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 30px;
}

.section {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.section-header {
    padding: 20px 25px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.section-header h2 {
    margin: 0;
    font-size: 18px;
    color: #2d3748;
}

.section-header i {
    color: #667eea;
    margin-right: 10px;
}

.section-body {
    padding: 25px;
}

/* Details Grid */
.details-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.detail-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.detail-item.full-width {
    grid-column: 1 / -1;
}

.detail-label {
    color: #718096;
    font-size: 13px;
    font-weight: 500;
}

.detail-value {
    color: #2d3748;
    font-size: 15px;
    font-weight: 600;
}

.detail-value a {
    color: #667eea;
    text-decoration: none;
}

.detail-value a:hover {
    text-decoration: underline;
}

.badge-active {
    background: #c6f6d5;
    color: #22543d;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 13px;
}

/* Table */
.table-responsive {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table thead th {
    background: #f7fafc;
    padding: 12px;
    text-align: left;
    font-size: 13px;
    color: #4a5568;
    font-weight: 600;
    border-bottom: 2px solid #e2e8f0;
}

.data-table tbody td {
    padding: 15px 12px;
    border-bottom: 1px solid #e2e8f0;
    color: #2d3748;
}

.status-badge.paid {
    background: #c6f6d5;
    color: #22543d;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
}

.status-badge.pending {
    background: #feebc8;
    color: #7c2d12;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
}

.status-badge.partial {
    background: #bee3f8;
    color: #2c5282;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
}

.text-success {
    color: #48bb78;
}

/* Timeline */
.timeline {
    position: relative;
}

.timeline-item {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid #e2e8f0;
}

.timeline-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.timeline-icon {
    font-size: 32px;
    flex-shrink: 0;
}

.timeline-content {
    flex-grow: 1;
}

.timeline-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 5px;
}

.timeline-header h4 {
    margin: 0;
    font-size: 18px;
    color: #2d3748;
}

.timeline-date {
    color: #718096;
    font-size: 13px;
}

.timeline-method {
    color: #4a5568;
    font-size: 14px;
    margin: 5px 0;
}

.timeline-ref {
    color: #a0aec0;
    font-size: 12px;
    margin: 0;
}

.badge-reversed {
    background: #fed7d7;
    color: #742a2a;
    padding: 3px 10px;
    border-radius: 10px;
    font-size: 11px;
    margin-top: 5px;
    display: inline-block;
}

/* Bills List */
.bills-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.bill-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: #f7fafc;
    border-radius: 8px;
}

.bill-icon {
    font-size: 32px;
    flex-shrink: 0;
}

.bill-details {
    flex-grow: 1;
}

.bill-details h5 {
    margin: 0 0 5px 0;
    font-size: 15px;
    color: #2d3748;
}

.bill-details p {
    margin: 0;
    color: #718096;
    font-size: 13px;
}

.bill-amount {
    text-align: right;
}

.bill-amount strong {
    display: block;
    font-size: 16px;
    color: #2d3748;
    margin-bottom: 5px;
}

/* Quick Actions */
.quick-actions {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.action-card {
    background: #f7fafc;
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    text-decoration: none;
    color: #2d3748;
    transition: all 0.3s;
}

.action-card:hover {
    background: #edf2f7;
    transform: translateY(-2px);
}

.action-card i {
    font-size: 32px;
    color: #667eea;
    margin-bottom: 10px;
    display: block;
}

.action-card span {
    font-size: 14px;
    font-weight: 500;
}

/* Empty State */
.empty-state-small {
    text-align: center;
    padding: 30px;
    color: #a0aec0;
}

.empty-state-small p {
    margin: 0;
    font-size: 15px;
}

@media (max-width: 1200px) {
    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .profile-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 20px;
    }
    
    .header-right {
        width: 100%;
    }
    
    .action-buttons {
        flex-wrap: wrap;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .details-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="main-content">
    <div class="container">
        
        <!-- Header Section -->
        <div class="profile-header">
            <div class="header-left">
                <div class="tenant-avatar">
                    <?php echo strtoupper(substr($assignment['full_name'], 0, 1)); ?>
                </div>
                <div class="tenant-info">
                    <h1><?php echo htmlspecialchars($assignment['full_name']); ?></h1>
                    <p class="tenant-location">
                        <i class="fas fa-building"></i> <?php echo htmlspecialchars($assignment['building_name']); ?> - 
                        <?php echo htmlspecialchars($assignment['unit_name']); ?>
                        <?php if ($assignment['floor']): ?>
                            (Floor <?php echo htmlspecialchars($assignment['floor']); ?>)
                        <?php endif; ?>
                    </p>
                    <div class="tenant-contact">
                        <span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($assignment['phone_number']); ?></span>
                        <?php if ($assignment['email']): ?>
                        <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($assignment['email']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="header-right">
                <div class="status-badge <?php echo $isActive ? 'active' : 'inactive'; ?>">
                    <?php echo $isActive ? '🟢 Active' : '🔴 Inactive'; ?>
                </div>
                <div class="action-buttons">
                    <a href="<?php echo BASE_URL; ?>/modules/payments/payments.php?assignment_id=<?php echo $assignmentId; ?>" 
                       class="btn btn-primary">
                        <i class="fas fa-money-bill-wave"></i> Payments
                    </a>
                    <a href="<?php echo BASE_URL; ?>/modules/bills/bills.php?assignment_id=<?php echo $assignmentId; ?>" 
                       class="btn btn-secondary">
                        <i class="fas fa-file-invoice"></i> Bills
                    </a>
                    <a href="<?php echo BASE_URL; ?>/modules/tenants/tenants.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card <?php echo $stats['total_due'] > 0 ? 'due' : 'paid'; ?>">
                <div class="stat-icon">💰</div>
                <div class="stat-content">
                    <h3>₹<?php echo number_format($stats['total_due'], 0); ?></h3>
                    <p>Total Due</p>
                    <small>Rent: ₹<?php echo number_format($stats['rent_due'], 0); ?> + 
                           Bills: ₹<?php echo number_format($stats['bills_due'], 0); ?></small>
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-icon">✅</div>
                <div class="stat-content">
                    <h3>₹<?php echo number_format($stats['total_paid'], 0); ?></h3>
                    <p>Total Paid</p>
                    <small>All time payments</small>
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-icon">📅</div>
                <div class="stat-content">
                    <h3><?php echo $stats['months_stayed']; ?> months</h3>
                    <p>Duration</p>
                    <small>Since <?php echo date('M Y', strtotime($assignment['start_date'])); ?></small>
                </div>
            </div>

            <div class="stat-card deposit">
                <div class="stat-icon">💎</div>
                <div class="stat-content">
                    <h3>₹<?php echo number_format($assignment['security_deposit'], 0); ?></h3>
                    <p>Security Deposit</p>
                    <small>Held as guarantee</small>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="content-grid">
            
            <!-- Left Column -->
            <div class="left-column">
                
                <!-- Assignment Details -->
                <div class="section">
                    <div class="section-header">
                        <h2><i class="fas fa-info-circle"></i> Assignment Details</h2>
                    </div>
                    <div class="section-body">
                        <div class="details-grid">
                            <div class="detail-item">
                                <span class="detail-label">Building</span>
                                <span class="detail-value"><?php echo htmlspecialchars($assignment['building_name']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Unit</span>
                                <span class="detail-value"><?php echo htmlspecialchars($assignment['unit_name']); ?> 
                                    (<?php echo htmlspecialchars($assignment['unit_type']); ?>)</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Floor</span>
                                <span class="detail-value"><?php echo htmlspecialchars($assignment['floor'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Monthly Rent</span>
                                <span class="detail-value">₹<?php echo number_format($assignment['monthly_rent'], 0); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Security Deposit</span>
                                <span class="detail-value">₹<?php echo number_format($assignment['security_deposit'], 0); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Start Date</span>
                                <span class="detail-value"><?php echo date('d M Y', strtotime($assignment['start_date'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">End Date</span>
                                <span class="detail-value">
                                    <?php echo $isActive ? '<span class="badge-active">Active</span>' : date('d M Y', strtotime($assignment['end_date'])); ?>
                                </span>
                            </div>
                            <?php if ($assignment['agreement_notes']): ?>
                            <div class="detail-item full-width">
                                <span class="detail-label">Agreement Notes</span>
                                <span class="detail-value"><?php echo nl2br(htmlspecialchars($assignment['agreement_notes'])); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Tenant Information -->
                <div class="section">
                    <div class="section-header">
                        <h2><i class="fas fa-user"></i> Tenant Information</h2>
                    </div>
                    <div class="section-body">
                        <div class="details-grid">
                            <div class="detail-item">
                                <span class="detail-label">Full Name</span>
                                <span class="detail-value"><?php echo htmlspecialchars($assignment['full_name']); ?></span>
                            </div>
                            <?php if ($assignment['father_name']): ?>
                            <div class="detail-item">
                                <span class="detail-label">Father's Name</span>
                                <span class="detail-value"><?php echo htmlspecialchars($assignment['father_name']); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="detail-item">
                                <span class="detail-label">Phone</span>
                                <span class="detail-value">
                                    <a href="tel:<?php echo htmlspecialchars($assignment['phone_number']); ?>">
                                        <?php echo htmlspecialchars($assignment['phone_number']); ?>
                                    </a>
                                </span>
                            </div>
                            <?php if ($assignment['alternate_phone']): ?>
                            <div class="detail-item">
                                <span class="detail-label">Alternate Phone</span>
                                <span class="detail-value">
                                    <a href="tel:<?php echo htmlspecialchars($assignment['alternate_phone']); ?>">
                                        <?php echo htmlspecialchars($assignment['alternate_phone']); ?>
                                    </a>
                                </span>
                            </div>
                            <?php endif; ?>
                            <?php if ($assignment['email']): ?>
                            <div class="detail-item">
                                <span class="detail-label">Email</span>
                                <span class="detail-value">
                                    <a href="mailto:<?php echo htmlspecialchars($assignment['email']); ?>">
                                        <?php echo htmlspecialchars($assignment['email']); ?>
                                    </a>
                                </span>
                            </div>
                            <?php endif; ?>
                            <?php if ($assignment['id_proof_type']): ?>
                            <div class="detail-item">
                                <span class="detail-label">ID Proof</span>
                                <span class="detail-value">
                                    <?php echo htmlspecialchars($assignment['id_proof_type']); ?>
                                    <?php if ($assignment['id_proof_number']): ?>
                                        - <?php echo htmlspecialchars($assignment['id_proof_number']); ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <?php endif; ?>
                            <?php if ($assignment['permanent_address']): ?>
                            <div class="detail-item full-width">
                                <span class="detail-label">Permanent Address</span>
                                <span class="detail-value"><?php echo nl2br(htmlspecialchars($assignment['permanent_address'])); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if ($assignment['tenant_notes']): ?>
                            <div class="detail-item full-width">
                                <span class="detail-label">Tenant Notes</span>
                                <span class="detail-value"><?php echo nl2br(htmlspecialchars($assignment['tenant_notes'])); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Rent Schedule -->
                <div class="section">
                    <div class="section-header">
                        <h2><i class="fas fa-calendar-alt"></i> Rent Schedule (Last 6 Months)</h2>
                    </div>
                    <div class="section-body">
                        <?php if ($rent_items->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Period</th>
                                        <th>Amount</th>
                                        <th>Paid</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($rent = $rent_items->fetch_assoc()): 
                                        $status = $rent['pending'] <= 0 ? 'Paid' : ($rent['paid'] > 0 ? 'Partial' : 'Pending');
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo date('M Y', strtotime($rent['month_start'])); ?></strong>
                                            <br><small><?php echo date('d M', strtotime($rent['month_start'])); ?> - 
                                            <?php echo date('d M', strtotime($rent['month_end'])); ?></small>
                                        </td>
                                        <td><strong>₹<?php echo number_format($rent['amount'], 0); ?></strong></td>
                                        <td class="text-success">₹<?php echo number_format($rent['paid'], 0); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo strtolower($status); ?>">
                                                <?php echo $status; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="empty-state-small">
                            <p>📅 No rent periods generated yet.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- Right Column -->
            <div class="right-column">
                
                <!-- Recent Payments -->
                <div class="section">
                    <div class="section-header">
                        <h2><i class="fas fa-receipt"></i> Recent Payments</h2>
                        <a href="<?php echo BASE_URL; ?>/modules/payments/payments.php?assignment_id=<?php echo $assignmentId; ?>" 
                           class="btn btn-sm btn-primary" style="padding: 6px 12px; font-size: 13px;">View All</a>
                    </div>
                    <div class="section-body">
                        <?php if ($payments->num_rows > 0): ?>
                        <div class="timeline">
                            <?php while ($payment = $payments->fetch_assoc()): 
                                $isReversed = $payment['notes'] && strpos($payment['notes'], '[REVERSED]') !== false;
                            ?>
                            <div class="timeline-item <?php echo $isReversed ? 'reversed' : ''; ?>">
                                <div class="timeline-icon">💰</div>
                                <div class="timeline-content">
                                    <div class="timeline-header">
                                        <h4>₹<?php echo number_format($payment['amount'], 0); ?></h4>
                                        <span class="timeline-date"><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></span>
                                    </div>
                                    <p class="timeline-method"><?php echo htmlspecialchars($payment['payment_method']); ?></p>
                                    <?php if ($payment['transaction_id']): ?>
                                    <p class="timeline-ref">Ref: <?php echo htmlspecialchars($payment['transaction_id']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($isReversed): ?>
                                    <span class="badge-reversed">Reversed</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        <?php else: ?>
                        <div class="empty-state-small">
                            <p>💰 No payments recorded yet.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Bills -->
                <div class="section">
                    <div class="section-header">
                        <h2><i class="fas fa-file-invoice"></i> Recent Bills</h2>
                        <a href="<?php echo BASE_URL; ?>/modules/bills/bills.php?assignment_id=<?php echo $assignmentId; ?>" 
                           class="btn btn-sm btn-secondary" style="padding: 6px 12px; font-size: 13px;">View All</a>
                    </div>
                    <div class="section-body">
                        <?php if ($bills->num_rows > 0): ?>
                        <div class="bills-list">
                            <?php while ($bill = $bills->fetch_assoc()): 
                                $bill_status = $bill['pending'] <= 0 ? 'Paid' : 'Pending';
                            ?>
                            <div class="bill-item">
                                <div class="bill-icon">
                                    <?php 
                                    $icons = ['Electricity' => '⚡', 'Water' => '💧', 'Maintenance' => '🔧', 'Gas' => '🔥'];
                                    echo $icons[$bill['bill_type']] ?? '📄';
                                    ?>
                                </div>
                                <div class="bill-details">
                                    <h5><?php echo htmlspecialchars($bill['bill_type']); ?></h5>
                                    <p><?php echo date('d M Y', strtotime($bill['bill_date'])); ?></p>
                                </div>
                                <div class="bill-amount">
                                    <strong>₹<?php echo number_format($bill['amount'], 0); ?></strong>
                                    <span class="status-badge <?php echo strtolower($bill_status); ?>">
                                        <?php echo $bill_status; ?>
                                    </span>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        <?php else: ?>
                        <div class="empty-state-small">
                            <p>📄 No bills generated yet.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="section">
                    <div class="section-header">
                        <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                    </div>
                    <div class="section-body">
                        <div class="quick-actions">
                            <a href="<?php echo BASE_URL; ?>/modules/payments/payments.php?assignment_id=<?php echo $assignmentId; ?>" 
                               class="action-card">
                                <i class="fas fa-money-bill-wave"></i>
                                <span>Record Payment</span>
                            </a>
                            <a href="<?php echo BASE_URL; ?>/modules/bills/bills.php?assignment_id=<?php echo $assignmentId; ?>" 
                               class="action-card">
                                <i class="fas fa-bolt"></i>
                                <span>Generate Bill</span>
                            </a>
                            <a href="tel:<?php echo htmlspecialchars($assignment['phone_number']); ?>" 
                               class="action-card">
                                <i class="fas fa-phone"></i>
                                <span>Call Tenant</span>
                            </a>
                            <?php if ($assignment['email']): ?>
                            <a href="mailto:<?php echo htmlspecialchars($assignment['email']); ?>" 
                               class="action-card">
                                <i class="fas fa-envelope"></i>
                                <span>Send Email</span>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>

        </div>

    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
