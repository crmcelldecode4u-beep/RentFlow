<?php
/**
 * RentFlow - Login Page
 * 
 * Owner/Admin authentication
 * 
 * @package RentFlow
 * @version 1.0.0
 */

// Load configuration
require_once '../../config/config.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['owner_id']) && !empty($_SESSION['owner_id'])) {
    redirect(DASHBOARD_URL);
    exit;
}

// Initialize variables
$error_message = '';
$username = '';

// Process login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validation
    if (empty($username)) {
        $error_message = 'Please enter your username';
    } elseif (empty($password)) {
        $error_message = 'Please enter your password';
    } else {
        // Query to check credentials
        $sql = "SELECT id, username, password, full_name, email, phone_number 
                FROM owners 
                WHERE username = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $owner = $result->fetch_assoc();
            
            // Verify password (plain text for now - can add hashing later)
            if ($password === $owner['password']) {
                // Login successful - Create session
                $_SESSION['owner_id'] = $owner['id'];
                $_SESSION['owner_username'] = $owner['username'];
                $_SESSION['owner_name'] = $owner['full_name'];
                $_SESSION['owner_email'] = $owner['email'];
                $_SESSION['owner_phone'] = $owner['phone_number'];
                $_SESSION['login_time'] = time();
                
                // Log activity (optional)
                $activity_sql = "INSERT INTO activity_log (user_id, activity_type, description, ip_address) 
                                VALUES (?, 'login', 'User logged in', ?)";
                $activity_stmt = $conn->prepare($activity_sql);
                $user_ip = $_SERVER['REMOTE_ADDR'];
                $activity_stmt->bind_param("is", $owner['id'], $user_ip);
                $activity_stmt->execute();
                $activity_stmt->close();
                
                // Redirect to dashboard
                redirect(DASHBOARD_URL);
                exit;
            } else {
                $error_message = 'Invalid username or password';
            }
        } else {
            $error_message = 'Invalid username or password';
        }
        
        $stmt->close();
    }
}

$page_title = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="RentFlow - Login to your property management dashboard">
    <title><?php echo $page_title; ?> - RentFlow</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E🏢%3C/text%3E%3C/svg%3E">
    
    <!-- Login CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/login.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <!-- Left Side - Branding -->
        <div class="login-left">
            <div class="branding">
                <div class="logo-large">
                    <span class="logo-icon">🏢</span>
                </div>
                <h1>RentFlow</h1>
                <p class="tagline">Property & Rental Management System</p>
                
                <div class="features">
                    <div class="feature-item">
                        <i class="fas fa-building"></i>
                        <span>Manage Properties</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-users"></i>
                        <span>Track Tenants</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Collect Payments</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-chart-line"></i>
                        <span>View Reports</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Login Form -->
        <div class="login-right">
            <div class="login-box">
                <div class="login-header">
                    <h2>Welcome Back!</h2>
                    <p>Sign in to your account</p>
                </div>

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($error_message); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="login-form" id="loginForm">
                    <!-- Username Field -->
                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i>
                            Username
                        </label>
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            class="form-control" 
                            placeholder="Enter your username"
                            value="<?php echo htmlspecialchars($username); ?>"
                            required
                            autofocus
                        >
                    </div>

                    <!-- Password Field -->
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i>
                            Password
                        </label>
                        <div class="password-input">
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                class="form-control" 
                                placeholder="Enter your password"
                                required
                            >
                            <button type="button" class="password-toggle" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="form-options">
                        <label class="checkbox-label">
                            <input type="checkbox" name="remember" id="remember">
                            <span>Remember me</span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-primary btn-login">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                </form>

                <!-- Default Credentials Info -->
                <div class="login-info">
                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <div class="info-content">
                            <strong>Default Login:</strong><br>
                            Username: <code>admin</code><br>
                            Password: <code>admin123</code>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="login-footer">
                    <p>&copy; <?php echo date('Y'); ?> RentFlow. All rights reserved.</p>
                    <p>Developed by <strong>Deepak</strong></p>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Password toggle visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        // Form validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (!username) {
                e.preventDefault();
                alert('Please enter your username');
                document.getElementById('username').focus();
                return false;
            }
            
            if (!password) {
                e.preventDefault();
                alert('Please enter your password');
                document.getElementById('password').focus();
                return false;
            }
        });

        // Auto-focus on first empty field
        window.addEventListener('load', function() {
            const username = document.getElementById('username');
            const password = document.getElementById('password');
            
            if (!username.value) {
                username.focus();
            } else if (!password.value) {
                password.focus();
            }
        });
    </script>
</body>
</html>
