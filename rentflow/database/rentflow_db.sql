-- ============================================================================
-- RentFlow Database Schema - FINAL ENHANCED VERSION
-- Version: 1.0.2
-- Updates: Status tracking + Enhanced payment allocations
-- ============================================================================

CREATE DATABASE IF NOT EXISTS rentflow_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rentflow_db;

-- ============================================================================
-- TABLE: owners
-- ============================================================================

CREATE TABLE IF NOT EXISTS owners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    phone_number VARCHAR(15) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO owners (username, password, full_name, email, phone_number) VALUES
('admin', 'admin123', 'Deepak', 'admin@rentflow.com', '7603005827');

-- ============================================================================
-- TABLE: buildings
-- ============================================================================

CREATE TABLE IF NOT EXISTS buildings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(50) DEFAULT NULL,
    state VARCHAR(50) DEFAULT NULL,
    pincode VARCHAR(10) DEFAULT NULL,
    total_units INT DEFAULT 0,
    description TEXT DEFAULT NULL,
    owner_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES owners(id) ON DELETE CASCADE,
    INDEX idx_owner (owner_id),
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


INSERT INTO buildings (name, address, city, state, pincode, total_units, owner_id) VALUES
('Green Valley Apartments', '123 MG Road, Near City Mall', 'Bangalore', 'Karnataka', '560001', 12, 1),
('Sunshine Plaza', '45 Park Street, Commercial Area', 'Bangalore', 'Karnataka', '560002', 8, 1);

INSERT INTO buildings (name, address, city, state, pincode, total_units, owner_id) VALUES
('Old Building', 'Chotki Nawada Near GBPM College', 'Gaya', 'Bihar', '823002', 0, 1),
('New Building', 'Chotki Nawada Near Leprosy Hospital', 'Gaya', 'Bihar', '823001', 11, 1);



-- ============================================================================
-- TABLE: units
-- ============================================================================

CREATE TABLE IF NOT EXISTS units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    building_id INT NOT NULL,
    unit_name VARCHAR(50) NOT NULL,
    unit_type ENUM('Room', 'Shop', 'Flat', 'Office') DEFAULT 'Room',
    floor VARCHAR(20) DEFAULT NULL,
    size_sqft DECIMAL(10,2) DEFAULT NULL,
    monthly_rent DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    security_deposit DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('Vacant', 'Occupied', 'Under Maintenance') DEFAULT 'Vacant',
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE CASCADE,
    INDEX idx_building (building_id),
    INDEX idx_status (status),
    INDEX idx_unit_name (unit_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO units (building_id, unit_name, unit_type, floor, size_sqft, monthly_rent, security_deposit, status) VALUES
(1, 'A-101', 'Flat', 'Ground Floor', 850.00, 15000.00, 30000.00, 'Vacant'),
(1, 'A-102', 'Flat', 'Ground Floor', 850.00, 15000.00, 30000.00, 'Occupied'),
(1, 'A-201', 'Flat', 'First Floor', 900.00, 16000.00, 32000.00, 'Vacant'),
(1, 'A-202', 'Flat', 'First Floor', 900.00, 16000.00, 32000.00, 'Occupied'),
(2, 'Shop-1', 'Shop', 'Ground Floor', 450.00, 25000.00, 50000.00, 'Occupied'),
(2, 'Shop-2', 'Shop', 'Ground Floor', 450.00, 25000.00, 50000.00, 'Vacant');

INSERT INTO units (building_id, unit_name, unit_type, floor, size_sqft, monthly_rent, security_deposit, status, description) VALUES
-- Ground Floor (0)
(4, 'NB-G1', 'Shop', 'Ground Floor (0)', NULL, 0.00, 0.00, 'Occupied', 'Shop Only without water and electricity'),
(4, 'NB-G2', 'Room', 'Ground Floor (0)', NULL, 0.00, 0.00, 'Vacant', 'Single Room only with Access to Common Hall and Common Bathroom'),
(4, 'NB-G3', 'Room', 'Ground Floor (0)', NULL, 0.00, 0.00, 'Occupied', 'Single Room with Kitchen with Access to Common Hall and Common Bathroom'),
(4, 'NB-G4', 'Room', 'Ground Floor (0)', NULL, 0.00, 0.00, 'Occupied', 'Single Room only with Access to Common Hall and Common Bathroom'),

-- First Floor (1)
(4, 'NB-1F1', 'Flat', 'First Floor (1)', NULL, 0.00, 0.00, 'Vacant', '2RK Bathroom may be used by 1F2'),
(4, 'NB-1F2', 'Room', 'First Floor (1)', NULL, 0.00, 0.00, 'Vacant', 'Single Room with Access to 1F1 or 1F3 Bathroom'),
(4, 'NB-1F3', 'Flat', 'First Floor (1)', NULL, 0.00, 0.00, 'Vacant', '2RK Bathroom may be used by 1F2'),

-- Second Floor (2)
(4, 'NB-2F1', 'Flat', 'Second Floor (2)', NULL, 0.00, 0.00, 'Vacant', '2RK Bathroom may be used by 2F2'),
(4, 'NB-2F2', 'Room', 'Second Floor (2)', NULL, 0.00, 0.00, 'Vacant', 'Single Room with Access to 2F1 or 2F3 Bathroom'),
(4, 'NB-2F3', 'Flat', 'Second Floor (2)', NULL, 0.00, 0.00, 'Vacant', '2RK Bathroom may be used by 2F2'),

-- Third Floor (3)
(4, 'NB-3F1', 'Room', 'Third Floor (3)', NULL, 0.00, 0.00, 'Vacant', '1 Room with 1 personal Bathroom');

-- ============================================================================
-- TABLE: tenants
-- ============================================================================

CREATE TABLE IF NOT EXISTS tenants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    father_name VARCHAR(100) DEFAULT NULL,
    phone_number VARCHAR(15) NOT NULL,
    alternate_phone VARCHAR(15) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    permanent_address TEXT DEFAULT NULL,
    id_proof_type ENUM('Aadhar', 'PAN', 'Voter ID', 'Driving License', 'Passport', 'Ration Card', 'Other') DEFAULT 'Aadhar',
    id_proof_number VARCHAR(50) DEFAULT NULL,
    id_proof_file VARCHAR(255) DEFAULT NULL,
    tenant_status ENUM('New', 'Active', 'Inactive', 'Blacklisted') DEFAULT 'New',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_phone (phone_number),
    INDEX idx_name (full_name),
    INDEX idx_status (tenant_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tenants (full_name, father_name, phone_number, email, permanent_address, id_proof_type, id_proof_number, tenant_status) VALUES
('Rajesh Kumar', 'Mohan Kumar', '9876543211', 'rajesh@example.com', 'Village Rampur, District Patna, Bihar', 'Aadhar', '1234-5678-9012', 'Active'),
('Priya Sharma', 'Vijay Sharma', '9876543212', 'priya@example.com', 'House No 45, Sector 12, Noida, UP', 'PAN', 'ABCDE1234F', 'Active'),
('Amit Patel', 'Ramesh Patel', '9876543213', 'amit@example.com', 'Plot 67, Gandhi Nagar, Ahmedabad, Gujarat', 'Voter ID', 'VOT1234567', 'Active');

-- ============================================================================
-- TABLE: unit_assignments
-- ============================================================================

CREATE TABLE IF NOT EXISTS unit_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    building_id INT NOT NULL,
    unit_id INT NOT NULL,
    tenant_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE DEFAULT NULL,
    monthly_rent DECIMAL(10,2) NOT NULL,
    security_deposit DECIMAL(10,2) DEFAULT 0.00,
    agreement_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_unit (unit_id),
    INDEX idx_tenant (tenant_id),
    INDEX idx_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO unit_assignments (building_id, unit_id, tenant_id, start_date, monthly_rent, security_deposit, agreement_notes) VALUES
(1, 2, 1, '2025-01-01', 15000.00, 30000.00, 'Agreement for 11 months'),
(1, 4, 2, '2024-12-01', 16000.00, 32000.00, 'Family of 4 members'),
(2, 5, 3, '2025-01-15', 25000.00, 50000.00, 'Electronics shop');

-- ============================================================================
-- TABLE: rent_items (WITH STATUS)
-- ============================================================================

CREATE TABLE IF NOT EXISTS rent_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    month_start DATE NOT NULL,
    month_end DATE NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    amount_paid DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('Pending', 'Paid', 'Overdue', 'Partially Paid') DEFAULT 'Pending',
    due_date DATE DEFAULT NULL,
    description VARCHAR(255) DEFAULT 'Monthly Rent',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assignment_id) REFERENCES unit_assignments(id) ON DELETE CASCADE,
    INDEX idx_assignment (assignment_id),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date),
    INDEX idx_month (month_start, month_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO rent_items (assignment_id, month_start, month_end, amount, amount_paid, status, due_date, description) VALUES
(1, '2025-01-01', '2025-01-31', 15000.00, 15000.00, 'Paid', '2025-01-05', 'Rent for January 2025'),
(1, '2025-02-01', '2025-02-28', 15000.00, 0.00, 'Pending', '2025-02-05', 'Rent for February 2025'),
(2, '2024-12-01', '2024-12-31', 16000.00, 16000.00, 'Paid', '2024-12-05', 'Rent for December 2024'),
(2, '2025-01-01', '2025-01-31', 16000.00, 16000.00, 'Paid', '2025-01-05', 'Rent for January 2025'),
(3, '2025-01-15', '2025-02-14', 25000.00, 0.00, 'Pending', '2025-01-20', 'Rent for January 2025');

-- ============================================================================
-- TABLE: bills (WITH STATUS)
-- ============================================================================

CREATE TABLE IF NOT EXISTS bills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    bill_type ENUM('Electricity', 'Water', 'Maintenance', 'Gas', 'Internet', 'Other') DEFAULT 'Electricity',
    amount DECIMAL(10,2) NOT NULL,
    amount_paid DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('Pending', 'Paid', 'Overdue', 'Partially Paid') DEFAULT 'Pending',
    bill_date DATE NOT NULL,
    due_date DATE DEFAULT NULL,
    description TEXT DEFAULT NULL,
    meter_reading_start DECIMAL(10,2) DEFAULT NULL,
    meter_reading_end DECIMAL(10,2) DEFAULT NULL,
    units_consumed DECIMAL(10,2) DEFAULT NULL,
    rate_per_unit DECIMAL(10,2) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assignment_id) REFERENCES unit_assignments(id) ON DELETE CASCADE,
    INDEX idx_assignment (assignment_id),
    INDEX idx_status (status),
    INDEX idx_bill_date (bill_date),
    INDEX idx_due_date (due_date),
    INDEX idx_bill_type (bill_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO bills (assignment_id, bill_type, amount, amount_paid, status, bill_date, due_date, description, meter_reading_start, meter_reading_end, units_consumed, rate_per_unit) VALUES
(1, 'Electricity', 1200.00, 1200.00, 'Paid', '2025-01-05', '2025-01-20', 'Electricity bill for January', 1000.00, 1150.00, 150.00, 8.00),
(2, 'Electricity', 1440.00, 1440.00, 'Paid', '2025-01-05', '2025-01-20', 'Electricity bill for January', 2000.00, 2180.00, 180.00, 8.00),
(1, 'Water', 300.00, 0.00, 'Pending', '2025-01-10', '2025-01-25', 'Water bill for January', NULL, NULL, NULL, NULL);

-- ============================================================================
-- TABLE: payments
-- ============================================================================

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    tenant_id INT NOT NULL,
    payment_date DATE NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('Cash', 'Online', 'UPI', 'Cheque', 'Bank Transfer', 'In Kind') DEFAULT 'Cash',
    transaction_id VARCHAR(100) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assignment_id) REFERENCES unit_assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_assignment (assignment_id),
    INDEX idx_tenant (tenant_id),
    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO payments (assignment_id, tenant_id, payment_date, amount, payment_method, transaction_id, notes) VALUES
(1, 1, '2025-01-05', 16200.00, 'UPI', 'UPI2025010512345', 'Rent + Electricity for January'),
(2, 2, '2024-12-05', 16000.00, 'Online', 'TXN2024120567890', 'December rent'),
(2, 2, '2025-01-05', 17440.00, 'Online', 'TXN2025010598765', 'January rent + electricity');

-- ============================================================================
-- TABLE: payment_allocations (ENHANCED WITH FULL DETAILS)
-- ============================================================================

CREATE TABLE IF NOT EXISTS payment_allocations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payment_id INT NOT NULL,
    
    -- Original reference (maintains link)
    item_type ENUM('RENT', 'BILL') NOT NULL,
    item_id INT NOT NULL,
    
    -- Allocated payment amount
    amount DECIMAL(10,2) NOT NULL,
    
    -- ENHANCED: Snapshot of original item details
    item_total_amount DECIMAL(10,2) NOT NULL COMMENT 'Original rent/bill total amount',
    item_description VARCHAR(255) DEFAULT NULL COMMENT 'Description of what this is for',
    
    -- For RENT items
    month_start DATE DEFAULT NULL COMMENT 'Rent period start date',
    month_end DATE DEFAULT NULL COMMENT 'Rent period end date',
    
    -- For BILL items
    bill_type ENUM('Electricity', 'Water', 'Maintenance', 'Gas', 'Internet', 'Other') DEFAULT NULL COMMENT 'Type of bill',
    
    -- Common fields
    due_date DATE DEFAULT NULL COMMENT 'Original due date',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
    INDEX idx_payment (payment_id),
    INDEX idx_item (item_type, item_id),
    INDEX idx_month (month_start, month_end),
    INDEX idx_bill_type (bill_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Enhanced payment allocations with complete item details for receipts and reports';

-- Sample allocations with full details
INSERT INTO payment_allocations (payment_id, item_type, item_id, amount, item_total_amount, item_description, month_start, month_end, bill_type, due_date) VALUES
(1, 'RENT', 1, 15000.00, 15000.00, 'Rent for January 2025', '2025-01-01', '2025-01-31', NULL, '2025-01-05'),
(1, 'BILL', 1, 1200.00, 1200.00, 'Electricity bill for January', NULL, NULL, 'Electricity', '2025-01-20'),
(2, 'RENT', 3, 16000.00, 16000.00, 'Rent for December 2024', '2024-12-01', '2024-12-31', NULL, '2024-12-05'),
(3, 'RENT', 4, 16000.00, 16000.00, 'Rent for January 2025', '2025-01-01', '2025-01-31', NULL, '2025-01-05'),
(3, 'BILL', 2, 1440.00, 1440.00, 'Electricity bill for January', NULL, NULL, 'Electricity', '2025-01-20');

-- ============================================================================
-- TABLE: activity_log
-- ============================================================================

CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    activity_type VARCHAR(50) NOT NULL,
    description TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES owners(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_type (activity_type),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TRIGGERS: AUTO-UPDATE STATUS
-- ============================================================================

DELIMITER $$

-- Trigger: Update rent_items status when payment allocated
CREATE TRIGGER update_rent_status AFTER INSERT ON payment_allocations
FOR EACH ROW
BEGIN
    IF NEW.item_type = 'RENT' THEN
        UPDATE rent_items 
        SET 
            amount_paid = COALESCE((
                SELECT SUM(amount) 
                FROM payment_allocations 
                WHERE item_type = 'RENT' AND item_id = NEW.item_id
            ), 0),
            status = CASE 
                WHEN COALESCE((
                    SELECT SUM(amount) 
                    FROM payment_allocations 
                    WHERE item_type = 'RENT' AND item_id = NEW.item_id
                ), 0) >= amount THEN 'Paid'
                WHEN COALESCE((
                    SELECT SUM(amount) 
                    FROM payment_allocations 
                    WHERE item_type = 'RENT' AND item_id = NEW.item_id
                ), 0) > 0 THEN 'Partially Paid'
                WHEN due_date < CURDATE() THEN 'Overdue'
                ELSE 'Pending'
            END
        WHERE id = NEW.item_id;
    END IF;
END$$

-- Trigger: Update bills status when payment allocated
CREATE TRIGGER update_bill_status AFTER INSERT ON payment_allocations
FOR EACH ROW
BEGIN
    IF NEW.item_type = 'BILL' THEN
        UPDATE bills 
        SET 
            amount_paid = COALESCE((
                SELECT SUM(amount) 
                FROM payment_allocations 
                WHERE item_type = 'BILL' AND item_id = NEW.item_id
            ), 0),
            status = CASE 
                WHEN COALESCE((
                    SELECT SUM(amount) 
                    FROM payment_allocations 
                    WHERE item_type = 'BILL' AND item_id = NEW.item_id
                ), 0) >= amount THEN 'Paid'
                WHEN COALESCE((
                    SELECT SUM(amount) 
                    FROM payment_allocations 
                    WHERE item_type = 'BILL' AND item_id = NEW.item_id
                ), 0) > 0 THEN 'Partially Paid'
                WHEN due_date < CURDATE() THEN 'Overdue'
                ELSE 'Pending'
            END
        WHERE id = NEW.item_id;
    END IF;
END$$

DELIMITER ;

-- ============================================================================
-- VIEWS FOR EASY QUERYING
-- ============================================================================

-- View: Active tenants
CREATE OR REPLACE VIEW active_tenants_view AS
SELECT 
    t.id as tenant_id,
    t.full_name as tenant_name,
    t.phone_number,
    b.name as building_name,
    u.unit_name,
    ua.monthly_rent,
    ua.start_date,
    ua.id as assignment_id
FROM tenants t
JOIN unit_assignments ua ON t.id = ua.tenant_id
JOIN units u ON ua.unit_id = u.id
JOIN buildings b ON ua.building_id = b.id
WHERE ua.end_date IS NULL;

-- View: Rent collection summary with status
CREATE OR REPLACE VIEW rent_collection_summary AS
SELECT 
    ua.id as assignment_id,
    t.full_name as tenant_name,
    b.name as building_name,
    u.unit_name,
    COALESCE(SUM(ri.amount), 0) as total_rent_due,
    COALESCE(SUM(ri.amount_paid), 0) as total_rent_paid,
    COALESCE(SUM(ri.amount), 0) - COALESCE(SUM(ri.amount_paid), 0) as rent_balance,
    COUNT(CASE WHEN ri.status = 'Overdue' THEN 1 END) as overdue_count,
    COUNT(CASE WHEN ri.status = 'Pending' THEN 1 END) as pending_count
FROM unit_assignments ua
JOIN tenants t ON ua.tenant_id = t.id
JOIN units u ON ua.unit_id = u.id
JOIN buildings b ON ua.building_id = b.id
LEFT JOIN rent_items ri ON ua.id = ri.assignment_id
WHERE ua.end_date IS NULL
GROUP BY ua.id, t.full_name, b.name, u.unit_name;

-- ============================================================================
-- SETUP COMPLETE
-- ============================================================================

SELECT 
    'RentFlow Database Created Successfully!' as Status,
    'Enhanced payment_allocations with full details' as Feature,
    'Status tracking for rent & bills' as Feature2,
    'Auto-update triggers enabled' as Feature3,
    'Login: admin / admin123' as Credentials;
