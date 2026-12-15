<?php
/**
 * CORS (Cross-Origin Resource Sharing) Configuration
 * 
 * This file enables other websites and applications to call your API.
 * Essential for communication between the 4 tourism services.
 * 
 * What is CORS?
 * - By default, browsers block requests from one website to another (security)
 * - CORS headers tell the browser "it's okay to allow this request"
 * - This allows the Tour, Restaurant, and Taxi services to call your Hotel API
 */

// Allow requests from any origin (domain)
// In production, you might want to restrict this to specific domains
header('Access-Control-Allow-Origin: *');

// Allow these HTTP methods
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

// Allow these headers in requests
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-API-Key');

// Allow credentials (cookies, sessions) to be sent
header('Access-Control-Allow-Credentials: true');

// Set response content type to JSON
header('Content-Type: application/json; charset=UTF-8');

// Cache preflight response for 1 hour (3600 seconds)
header('Access-Control-Max-Age: 3600');

// Handle preflight OPTIONS request
// Browsers send an OPTIONS request before the actual request to check permissions
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    // Return 200 OK for preflight
    http_response_code(200);
    exit();
}
?>
