<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel API Integration Demo - Tourism Portal</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .header h1 {
            font-size: 2em;
        }
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .back-link {
            margin-bottom: 20px;
        }
        
        .back-link a {
            display: inline-block;
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .demo-section {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .demo-section h2 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .demo-controls {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1em;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-info {
            background: #17a2b8;
            color: white;
        }
        
        .response-container {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
            max-height: 500px;
            overflow-y: auto;
        }
        
        .loading {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .hotel-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .hotel-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        .hotel-card:hover {
            border-color: #667eea;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .hotel-card h3 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .hotel-rating {
            color: #ffc107;
            margin-bottom: 10px;
        }
        
        .hotel-info {
            color: #666;
            font-size: 0.9em;
            line-height: 1.6;
        }
        
        .api-url {
            background: #e3f2fd;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-family: monospace;
            color: #0d47a1;
            word-break: break-all;
        }
        
        .info-box {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .info-box h4 {
            color: #856404;
            margin-bottom: 10px;
        }
        
        .info-box p {
            color: #856404;
            line-height: 1.6;
        }
    </style>
    <script src="../assets/js/theme-toggle.js" defer></script>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🏨 Hotel API Integration Demo</h1>
            <p style="margin-top: 10px;">Live demonstration of how external services consume the Hotel Management API</p>
        </div>
    </div>
    
    <div class="container">
        <div class="back-link">
            <a href="index.php">← Back to Tourism Portal</a>
        </div>
        
        <div class="info-box">
            <h4>📘 What is this?</h4>
            <p>This page demonstrates how external tourism services (Tour, Restaurant, Taxi) would integrate with the Hotel Management System API. Click the buttons below to see real API calls and responses.</p>
        </div>
        
        <div class="demo-section">
            <h2>API Demonstration Controls</h2>
            <div class="demo-controls">
                <button class="btn btn-primary" onclick="getAllHotels()">
                    🏨 Get All Hotels
                </button>
                <button class="btn btn-success" onclick="getHotelsByCity()">
                    📍 Get Hotels by City (Addis Ababa)
                </button>
                <button class="btn btn-info" onclick="getHotelDetails()">
                    🔍 Get Hotel Details (ID: 1)
                </button>
                <button class="btn btn-primary" onclick="checkAvailability()">
                    📅 Check Availability
                </button>
                <button class="btn btn-success" onclick="getHotelRooms()">
                    🛏️ Get Hotel Rooms (ID: 1)
                </button>
            </div>
        </div>
        
        <div class="demo-section">
            <h2>API Request</h2>
            <div id="apiUrl" class="api-url">
                Click a button above to see the API endpoint being called
            </div>
        </div>
        
        <div class="demo-section">
            <h2>API Response (JSON)</h2>
            <div id="responseJson" class="response-container">
                <div style="color: #999; text-align: center; padding: 20px;">
                    API response will appear here...
                </div>
            </div>
        </div>
        
        <div class="demo-section">
            <h2>Rendered Result</h2>
            <div id="renderedResult">
                <div style="color: #999; text-align: center; padding: 20px;">
                    Formatted data will appear here...
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const API_BASE = '/HotelManagementSystem/api/';
        
        function showLoading(elementId) {
            document.getElementById(elementId).innerHTML = `
                <div class="loading">
                    <div class="spinner"></div>
                    <p>Loading data from API...</p>
                </div>
            `;
        }
        
        function displayError(elementId, error) {
            document.getElementById(elementId).innerHTML = `
                <div style="color: #dc3545; padding: 20px; text-align: center;">
                    <strong>Error:</strong> ${error}
                </div>
            `;
        }
        
        async function makeApiCall(endpoint) {
            const url = API_BASE + endpoint;
            document.getElementById('apiUrl').textContent = url;
            
            showLoading('responseJson');
            showLoading('renderedResult');
            
            try {
                const response = await fetch(url);
                const data = await response.json();
                
                // Display JSON
                document.getElementById('responseJson').textContent = JSON.stringify(data, null, 2);
                
                return data;
            } catch (error) {
                displayError('responseJson', error.message);
                displayError('renderedResult', error.message);
                return null;
            }
        }
        
        async function getAllHotels() {
            const data = await makeApiCall('hotels.php');
            if (data && data.data) {
                renderHotels(data.data);
            }
        }
        
        async function getHotelsByCity() {
            const data = await makeApiCall('hotels.php?city=Addis Ababa');
            if (data && data.data) {
                renderHotels(data.data);
            }
        }
        
        async function getHotelDetails() {
            const data = await makeApiCall('hotels.php?id=1');
            if (data && data.data) {
                renderHotelDetails(data.data);
            }
        }
        
        async function checkAvailability() {
            const checkIn = new Date();
            checkIn.setDate(checkIn.getDate() + 1);
            const checkOut = new Date();
            checkOut.setDate(checkOut.getDate() + 4);
            
            const checkInStr = checkIn.toISOString().split('T')[0];
            const checkOutStr = checkOut.toISOString().split('T')[0];
            
            const data = await makeApiCall(`availability.php?hotel_id=1&check_in=${checkInStr}&check_out=${checkOutStr}`);
            if (data && data.data) {
                renderAvailability(data.data, checkInStr, checkOutStr);
            }
        }
        
        async function getHotelRooms() {
            const data = await makeApiCall('rooms.php?hotel_id=1');
            if (data && data.data) {
                renderRooms(data.data);
            }
        }
        
        function renderHotels(hotels) {
            const html = `
                <div class="hotel-grid">
                    ${hotels.map(hotel => `
                        <div class="hotel-card">
                            <h3>${hotel.name}</h3>
                            <div class="hotel-rating">${'⭐'.repeat(hotel.star_rating)}</div>
                            <div class="hotel-info">
                                <p><strong>📍 Location:</strong> ${hotel.city}, Ethiopia</p>
                                <p><strong>📞 Phone:</strong> ${hotel.phone}</p>
                                <p><strong>✉️ Email:</strong> ${hotel.email}</p>
                                <p style="margin-top: 10px;">${hotel.description.substring(0, 100)}...</p>
                            </div>
                        </div>
                    `).join('')}
                </div>
            `;
            document.getElementById('renderedResult').innerHTML = html;
        }
        
        function renderHotelDetails(hotel) {
            const html = `
                <div style="max-width: 800px; margin: 0 auto;">
                    <h2 style="color: #333; margin-bottom: 20px;">${hotel.name}</h2>
                    <div class="hotel-rating" style="font-size: 1.5em; margin-bottom: 20px;">
                        ${'⭐'.repeat(hotel.star_rating)}
                    </div>
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                        <p style="margin-bottom: 10px;"><strong>📍 Address:</strong> ${hotel.address}, ${hotel.city}</p>
                        <p style="margin-bottom: 10px;"><strong>📞 Phone:</strong> ${hotel.phone}</p>
                        <p style="margin-bottom: 10px;"><strong>✉️ Email:</strong> ${hotel.email}</p>
                        ${hotel.website ? `<p style="margin-bottom: 10px;"><strong>🌐 Website:</strong> ${hotel.website}</p>` : ''}
                    </div>
                    <div style="background: white; padding: 20px; border-radius: 10px; border: 2px solid #e0e0e0;">
                        <h3 style="color: #667eea; margin-bottom: 15px;">Description</h3>
                        <p style="line-height: 1.6; color: #666;">${hotel.description}</p>
                    </div>
                </div>
            `;
            document.getElementById('renderedResult').innerHTML = html;
        }
        
        function renderAvailability(rooms, checkIn, checkOut) {
            if (rooms.length === 0) {
                document.getElementById('renderedResult').innerHTML = `
                    <div style="text-align: center; padding: 40px; color: #666;">
                        <h3>No rooms available for selected dates</h3>
                        <p>Try different dates or another hotel</p>
                    </div>
                `;
                return;
            }
            
            const html = `
                <div style="margin-bottom: 20px; background: #e3f2fd; padding: 15px; border-radius: 8px;">
                    <strong>Availability Check:</strong> ${checkIn} to ${checkOut}
                </div>
                <div class="hotel-grid">
                    ${rooms.map(room => `
                        <div class="hotel-card">
                            <h3>Room ${room.room_number}</h3>
                            <p style="color: #667eea; font-weight: bold; font-size: 1.2em; margin: 10px 0;">
                                ${room.price_per_night} ETB / night
                            </p>
                            <div class="hotel-info">
                                <p><strong>Type:</strong> ${room.type_name}</p>
                                <p><strong>Capacity:</strong> ${room.capacity} guests</p>
                                <p><strong>Status:</strong> <span style="color: #28a745;">Available</span></p>
                                <p style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #e0e0e0;">
                                    <strong>Total:</strong> ${room.total_price} ETB for ${room.nights} nights
                                </p>
                            </div>
                        </div>
                    `).join('')}
                </div>
            `;
            document.getElementById('renderedResult').innerHTML = html;
        }
        
        function renderRooms(rooms) {
            const html = `
                <div class="hotel-grid">
                    ${rooms.map(room => `
                        <div class="hotel-card">
                            <h3>Room ${room.room_number}</h3>
                            <p style="color: #667eea; font-weight: bold; font-size: 1.2em; margin: 10px 0;">
                                ${room.price_per_night} ETB / night
                            </p>
                            <div class="hotel-info">
                                <p><strong>Type:</strong> ${room.type_name}</p>
                                <p><strong>Capacity:</strong> ${room.capacity} guests</p>
                                <p><strong>Status:</strong> 
                                    <span style="color: ${room.status === 'available' ? '#28a745' : '#dc3545'};">
                                        ${room.status.charAt(0).toUpperCase() + room.status.slice(1)}
                                    </span>
                                </p>
                            </div>
                        </div>
                    `).join('')}
                </div>
            `;
            document.getElementById('renderedResult').innerHTML = html;
        }
    </script>
</body>
</html>
