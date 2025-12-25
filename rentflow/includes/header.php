<?php
/**
 * RentFlow - Header Template
 * 
 * Common header for all authenticated pages
 * Includes navigation, user info, and logout
 * 
 * @package RentFlow
 * @version 1.0.0
 */

// Ensure user is logged in
if (!isset($_SESSION['owner_id'])) {
    redirect(LOGIN_URL);
    exit;
}

// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="RentFlow - Property & Rental Management System">
    <meta name="author" content="Deepak">
	
	<!-- ANTI-CACHE META TAGS -->
	<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
	<meta http-equiv="Pragma" content="no-cache">
	<meta http-equiv="Expires" content="0">
	<meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
	
    <title><?php echo isset($page_title) ? $page_title . ' - RentFlow' : 'RentFlow - Property Management'; ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E🏢%3C/text%3E%3C/svg%3E">
    
    <!-- Main CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/main.css">
    
    <!-- Page specific CSS (if exists) -->
    <?php if (isset($page_css)): ?>
        <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/<?php echo $page_css; ?>">
    <?php endif; ?>
    
    <!-- Font Awesome for icons (CDN) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header Navigation -->
    <header class="main-header">
        <div class="header-container">
            <!-- Logo and Brand -->
            <div class="header-brand">
                <div class="logo">
                    <span class="logo-icon">🏢</span>
                </div>
                <div class="brand-text">
                    <h1>RentFlow</h1>
                    <p>Property Management</p>
                </div>
            </div>

            <!-- Mobile Menu Toggle -->
            <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle Menu">
                <i class="fas fa-bars"></i>
            </button>

            <!-- Navigation Menu -->
            <nav class="main-nav" id="mainNav">
                <ul class="nav-menu">
                    <li class="nav-item <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/modules/dashboard/dashboard.php">
                            <i class="fas fa-home"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    
                    <li class="nav-item <?php echo ($current_page == 'buildings.php') ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/modules/buildings/buildings.php">
                            <i class="fas fa-building"></i>
                            <span>Buildings</span>
                        </a>
                    </li>
                    
                    <li class="nav-item <?php echo ($current_page == 'units.php') ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/modules/units/units.php">
                            <i class="fas fa-door-open"></i>
                            <span>Units</span>
                        </a>
                    </li>
                    
                    <li class="nav-item <?php echo ($current_page == 'tenants.php') ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/modules/tenants/tenants.php">
                            <i class="fas fa-users"></i>
                            <span>Tenants</span>
                        </a>
                    </li>
                    
                    <li class="nav-item <?php echo ($current_page == 'quick_assign.php') ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/modules/units/units.php">
                            <i class="fas fa-user-plus"></i>
                            <span>Assign</span>
                        </a>
                    </li>
                    
                    <li class="nav-item <?php echo ($current_page == 'payments.php') ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/modules/payments/payments.php">
                            <i class="fas fa-money-bill-wave"></i>
                            <span>Payments</span>
                        </a>
                    </li>
                    
                    <li class="nav-item <?php echo ($current_page == 'bills.php') ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/modules/bills/bills.php">
                            <i class="fas fa-file-invoice"></i>
                            <span>Bills</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- User Profile & Logout -->
            <div class="header-user">
                <div class="user-info">
                    <span class="user-icon">
                        <i class="fas fa-user-circle"></i>
                    </span>
                    <div class="user-details">
                        <span class="user-name"><?php echo htmlspecialchars($_SESSION['owner_name'] ?? 'Admin'); ?></span>
                        <span class="user-role">Owner</span>
                    </div>
                </div>
                <a href="<?php echo BASE_URL; ?>/modules/auth/logout.php" class="logout-btn" title="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content Wrapper -->
    <main class="main-content">
