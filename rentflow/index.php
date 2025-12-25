<?php
/**
 * RentFlow - Index/Landing Page
 * 
 * Entry point - redirects to appropriate page based on login status
 * 
 * @package RentFlow
 * @version 1.0.0
 */

// Start session to check login status
session_start();

// Determine redirect URL based on login status
if (isset($_SESSION['owner_id']) && !empty($_SESSION['owner_id'])) {
    // User is logged in, redirect to dashboard
    $redirect_url = 'modules/dashboard/dashboard.php';
} else {
    // User is not logged in, redirect to login page
    $redirect_url = 'modules/auth/login.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="RentFlow - Complete Property & Rental Management System">
    <meta name="author" content="Deepak">
    <title>RentFlow - Property Management System</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E🏢%3C/text%3E%3C/svg%3E">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow: hidden;
        }

        /* Animated background */
        body::before {
            content: '';
            position: absolute;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: moveBackground 20s linear infinite;
            z-index: 0;
        }

        @keyframes moveBackground {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        .container {
            position: relative;
            z-index: 1;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 60px 50px;
            text-align: center;
            max-width: 500px;
            width: 100%;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo-container {
            margin-bottom: 30px;
            animation: bounce 2s ease-in-out infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .logo {
            width: 120px;
            height: 120px;
            margin: 0 auto;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        .logo-icon {
            font-size: 60px;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
        }

        h1 {
            font-size: 42px;
            color: #1f2937;
            margin-bottom: 10px;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .tagline {
            font-size: 18px;
            color: #6b7280;
            margin-bottom: 30px;
            font-weight: 500;
        }

        .description {
            font-size: 15px;
            color: #9ca3af;
            line-height: 1.6;
            margin-bottom: 35px;
        }

        .loading-container {
            margin: 30px 0;
        }

        .spinner {
            width: 50px;
            height: 50px;
            margin: 0 auto 20px;
            border: 4px solid #e5e7eb;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .loading-text {
            font-size: 16px;
            color: #667eea;
            font-weight: 600;
        }

        .features {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 30px;
            padding-top: 30px;
            border-top: 2px solid #f3f4f6;
        }

        .feature-item {
            font-size: 14px;
            color: #4b5563;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .feature-icon {
            font-size: 20px;
        }

        .version {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            font-size: 13px;
            color: #9ca3af;
        }

        /* Skip button */
        .skip-btn {
            margin-top: 20px;
            padding: 10px 30px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .skip-btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        /* Responsive */
        @media (max-width: 600px) {
            .container {
                padding: 40px 30px;
            }

            h1 {
                font-size: 32px;
            }

            .logo {
                width: 100px;
                height: 100px;
            }

            .logo-icon {
                font-size: 50px;
            }

            .features {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo-container">
            <div class="logo">
                <span class="logo-icon">🏢</span>
            </div>
        </div>

        <h1>RentFlow</h1>
        <p class="tagline">Property & Rental Management System</p>
        <p class="description">
            Complete solution for managing your properties, tenants, rent collection, and bills - all in one place.
        </p>

        <div class="loading-container">
            <div class="spinner"></div>
            <p class="loading-text">Loading your workspace...</p>
        </div>

        <a href="<?php echo $redirect_url; ?>" class="skip-btn">
            Skip Wait →
        </a>

        <div class="features">
            <div class="feature-item">
                <span class="feature-icon">🏠</span>
                <span>Property Management</span>
            </div>
            <div class="feature-item">
                <span class="feature-icon">👥</span>
                <span>Tenant Tracking</span>
            </div>
            <div class="feature-item">
                <span class="feature-icon">💰</span>
                <span>Rent Collection</span>
            </div>
            <div class="feature-item">
                <span class="feature-icon">📊</span>
                <span>Financial Reports</span>
            </div>
        </div>

        <div class="version">
            <strong>Version 1.0.0</strong> | Developed by Deepak<br>
            Gaya, Bihar
        </div>
    </div>

    <script>
        // Auto redirect after 2 seconds
        setTimeout(function() {
            window.location.href = '<?php echo $redirect_url; ?>';
        }, 2000);
    </script>
</body>
</html>
