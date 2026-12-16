<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ethiopian Tourism Portal - Integration Demo</title>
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
        
        .header {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logo h1 {
            color: #667eea;
            font-size: 1.8em;
        }
        
        .logo-icon {
            font-size: 2.5em;
        }
        
        .nav {
            display: flex;
            gap: 20px;
        }
        
        .nav a {
            text-decoration: none;
            color: #333;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .nav a:hover {
            background: #667eea;
            color: white;
        }
        
        .container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .hero {
            background: white;
            border-radius: 20px;
            padding: 60px 40px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            margin-bottom: 40px;
        }
        
        .hero h2 {
            color: #333;
            font-size: 3em;
            margin-bottom: 20px;
        }
        
        .hero p {
            color: #666;
            font-size: 1.3em;
            line-height: 1.6;
            max-width: 800px;
            margin: 0 auto 30px;
        }
        
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .service-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s;
            cursor: pointer;
        }
        
        .service-card:hover {
            transform: translateY(-10px);
        }
        
        .service-icon {
            font-size: 4em;
            margin-bottom: 20px;
        }
        
        .service-card h3 {
            color: #333;
            font-size: 1.8em;
            margin-bottom: 15px;
        }
        
        .service-card p {
            color: #666;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .integration-section {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            margin-bottom: 40px;
        }
        
        .integration-section h2 {
            color: #333;
            font-size: 2em;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .integration-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .integration-info h4 {
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .code-block {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
            margin: 10px 0;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
        }
        
        .api-endpoint {
            background: #e3f2fd;
            padding: 10px 15px;
            border-radius: 5px;
            margin: 10px 0;
            font-family: monospace;
            color: #0d47a1;
        }
        
        .footer {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px 0;
            margin-top: 40px;
            text-align: center;
        }
        
        .footer p {
            color: #666;
        }
    </style>
    <script src="../assets/js/theme-toggle.js" defer></script>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">
                <span class="logo-icon">🇪🇹</span>
                <h1>Ethiopian Tourism Portal</h1>
            </div>
            <div class="nav">
                <a href="index.php">Home</a>
                <a href="hotel-integration.php">Hotel API Demo</a>
                <a href="../index.php">Main System</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="hero">
            <h2>Welcome to Ethiopia Tourism</h2>
            <p>Your complete tourism management system integrating Hotels, Tours, Restaurants, and Transportation services through powerful REST APIs.</p>
            <p><strong>This is an integration demonstration</strong> showing how external services use the Hotel Management API.</p>
        </div>
        
        <div class="services-grid">
            <div class="service-card">
                <div class="service-icon">🏨</div>
                <h3>Hotel Service</h3>
                <p>Find and book hotels across Ethiopia. Integrated with our complete Hotel Management System API.</p>
                <a href="hotel-integration.php" class="btn">View Integration</a>
            </div>
            
            <div class="service-card">
                <div class="service-icon">🗺️</div>
                <h3>Tour Service</h3>
                <p>Discover tours and packages. Can search hotels and check availability for tour packages.</p>
                <a href="#" class="btn" onclick="alert('Tour Service would integrate with Hotel API to find accommodation for tour groups.'); return false;">View Demo</a>
            </div>
            
            <div class="service-card">
                <div class="service-icon">🍽️</div>
                <h3>Restaurant Service</h3>
                <p>Explore dining options. Can recommend nearby hotels to restaurant customers.</p>
                <a href="#" class="btn" onclick="alert('Restaurant Service would use Hotel API to suggest nearby hotels to diners.'); return false;">View Demo</a>
            </div>
            
            <div class="service-card">
                <div class="service-icon">🚕</div>
                <h3>Taxi Service</h3>
                <p>Book transportation. Can access hotel information for airport transfers and pickups.</p>
                <a href="#" class="btn" onclick="alert('Taxi Service would use Hotel API to get hotel locations for transfers.'); return false;">View Demo</a>
            </div>
        </div>
        
        <div class="integration-section">
            <h2>🔌 How Services Integrate</h2>
            
            <div class="integration-info">
                <h4>Service-Oriented Architecture</h4>
                <p>Each tourism service (Hotel, Tour, Restaurant, Taxi) is an independent system with its own database and logic. They communicate through REST APIs using HTTP requests and JSON responses.</p>
            </div>
            
            <div class="integration-info">
                <h4>Hotel Management API Base URL</h4>
                <div class="api-endpoint">http://localhost/HotelManagementSystem/api/</div>
            </div>
            
            <div class="integration-info">
                <h4>Example Integration: Tour Service</h4>
                <p>When a tour company creates a package, they need to find hotels:</p>
                <div class="code-block">
// Tour Service makes API call to Hotel Service
fetch('http://localhost/HotelManagementSystem/api/hotels.php?city=Addis Ababa')
  .then(response => response.json())
  .then(hotels => {
    // Display hotels to tour operator
    console.log(hotels);
  });
                </div>
            </div>
            
            <div class="integration-info">
                <h4>Example Integration: Restaurant Service</h4>
                <p>When a customer dines at a restaurant, suggest nearby hotels:</p>
                <div class="code-block">
// Restaurant Service queries hotels in same city
fetch('http://localhost/HotelManagementSystem/api/hotels.php?city=Bahir Dar')
  .then(response => response.json())
  .then(hotels => {
    // Show hotel recommendations to customer
    displayHotelSuggestions(hotels);
  });
                </div>
            </div>
            
            <div class="integration-info">
                <h4>Example Integration: Taxi Service</h4>
                <p>When arranging airport transfer, get hotel details:</p>
                <div class="code-block">
// Taxi Service gets hotel location for pickup
fetch('http://localhost/HotelManagementSystem/api/hotels.php?id=1')
  .then(response => response.json())
  .then(hotel => {
    // Use hotel address for GPS navigation
    setDestination(hotel.address, hotel.city);
  });
                </div>
            </div>
            
            <div class="integration-info">
                <h4>Available API Endpoints</h4>
                <ul style="list-style-position: inside; color: #666; line-height: 2;">
                    <li><strong>GET /hotels.php</strong> - Get all hotels or filter by city</li>
                    <li><strong>GET /hotels.php?id={id}</strong> - Get specific hotel details</li>
                    <li><strong>GET /rooms.php?hotel_id={id}</strong> - Get hotel rooms</li>
                    <li><strong>GET /availability.php</strong> - Check room availability for dates</li>
                    <li><strong>POST /bookings.php</strong> - Create booking for external service</li>
                    <li><strong>GET /bookings.php?id={id}</strong> - Get booking details</li>
                    <li><strong>DELETE /bookings.php?id={id}</strong> - Cancel booking</li>
                </ul>
            </div>
            
            <div class="integration-info">
                <h4>Benefits of This Architecture</h4>
                <ul style="list-style-position: inside; color: #666; line-height: 2;">
                    <li>✅ Each service is independent and can be developed separately</li>
                    <li>✅ Services can be built by different teams</li>
                    <li>✅ Easy to maintain and update individual services</li>
                    <li>✅ Scalable - can add more services easily</li>
                    <li>✅ Language/technology agnostic - services can use different tech stacks</li>
                    <li>✅ Real-time data sharing between services</li>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="footer">
        <div class="header-content">
            <p>&copy; 2024 Ethiopian Tourism Portal - Integration Demo</p>
            <p>Hotel Management System Web Service</p>
        </div>
    </div>
</body>
</html>
