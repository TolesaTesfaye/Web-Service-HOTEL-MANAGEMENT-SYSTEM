<?php
require_once 'includes/functions.php';
initSession();

$projectName = "Hotel Management System";
$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Management System - Home</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        header {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        nav {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }
        
        .logo {
            font-size: 1.5em;
            font-weight: bold;
            color: #667eea;
        }
        
        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .nav-links a:hover {
            color: #667eea;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        
        .btn-secondary:hover {
            background: #667eea;
            color: white;
        }
        
        .hero {
            max-width: 1200px;
            margin: 80px auto;
            padding: 0 20px;
            text-align: center;
            color: white;
        }
        
        .hero h1 {
            font-size: 3.5em;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .hero p {
            font-size: 1.3em;
            margin-bottom: 40px;
            opacity: 0.9;
        }
        
        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .features {
            max-width: 1200px;
            margin: 80px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }
        
        .feature-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            text-align: center;
            transition: transform 0.3s;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
        }
        
        .feature-icon {
            font-size: 3em;
            margin-bottom: 20px;
        }
        
        .feature-card h3 {
            color: #333;
            font-size: 1.5em;
            margin-bottom: 15px;
        }
        
        .feature-card p {
            color: #666;
            line-height: 1.6;
        }
        
        .user-info {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9em;
        }
        
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2em;
            }
            
            .hero p {
                font-size: 1em;
            }
            
            nav {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">🏨 <?php echo $projectName; ?></div>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="testing/api-tester.html">API Testing</a>
                
                <?php if ($isLoggedIn): ?>
                    <span class="user-info">
                        <?php echo htmlspecialchars($currentUser['full_name']); ?> 
                        (<?php echo ucfirst($currentUser['role']); ?>)
                    </span>
                    <a href="auth/logout.php" class="btn btn-secondary">Logout</a>
                <?php else: ?>
                    <a href="auth/login.php" class="btn btn-secondary">Login</a>
                    <a href="auth/register.php" class="btn btn-primary">Register</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>
    
    <div class="hero">
        <h1>Welcome to <?php echo $projectName; ?></h1>
        <p>Manage hotels, rooms, bookings and provide seamless service integration with our comprehensive REST API</p>
        
        <div class="hero-buttons">
            <?php if ($isLoggedIn): ?>
                <?php
                // Redirect to appropriate dashboard based on role
                $dashboardUrl = '';
                switch ($currentUser['role']) {
                    case 'admin':
                        $dashboardUrl = 'admin/dashboard.php';
                        break;
                    case 'manager':
                        $dashboardUrl = 'manager/dashboard.php';
                        break;
                    case 'customer':
                        $dashboardUrl = 'customer/dashboard.php';
                        break;
                }
                ?>
                <a href="<?php echo $dashboardUrl; ?>" class="btn btn-primary" style="font-size: 1.2em; padding: 15px 30px;">
                    Go to Dashboard
                </a>
            <?php else: ?>
                <a href="auth/register.php" class="btn btn-primary" style="font-size: 1.2em; padding: 15px 30px;">Get Started</a>
                <a href="auth/login.php" class="btn btn-secondary" style="font-size: 1.2em; padding: 15px 30px; background: white; color: #667eea;">Sign In</a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="features">
        <div class="feature-card">
            <div class="feature-icon">🏨</div>
            <h3>Hotel Management</h3>
            <p>Manage multiple hotels with detailed information, amenities, and room types. Perfect for hotel chains and independent properties.</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">🛏️</div>
            <h3>Room Management</h3>
            <p>Track room availability, pricing, and status in real-time. Support for multiple room types and dynamic pricing.</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">📅</div>
            <h3>Booking System</h3>
            <p>Streamlined booking process with availability checking, reservation management, and payment tracking.</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">🔌</div>
            <h3>REST API</h3>
            <p>Complete REST API for integration with external tourism systems. Retrieve hotel info, check availability, and manage bookings.</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">👥</div>
            <h3>Role-Based Access</h3>
            <p>Three user roles: Admin for system management, Manager for hotel operations, and Customer for bookings.</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">📊</div>
            <h3>Reports & Analytics</h3>
            <p>Track bookings, revenue, occupancy rates, and customer reviews with comprehensive reporting tools.</p>
        </div>
    </div>
</body>
</html>
