<?php
/**
 * Room Availability API Endpoint
 * 
 * Checks room availability for specific dates.
 * This is a critical endpoint for the booking system.
 * 
 * Method: GET
 * 
 * Required Parameters:
 * - check_in: Check-in date (YYYY-MM-DD)
 * - check_out: Check-out date (YYYY-MM-DD)
 * 
 * Optional Parameters:
 * - hotel_id: Filter by hotel
 * - room_type: Filter by room type
 * - min_price: Minimum price per night
 * - max_price: Maximum price per night
 * 
 * Example:
 * GET /api/availability.php?hotel_id=1&check_in=2026-12-20&check_out=2026-12-25
 */

// Include CORS configuration
require_once '../config/cors.php';

// Include required classes
require_once '../classes/Room.php';
require_once '../classes/ApiResponse.php';

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ApiResponse::methodNotAllowed('GET');
}

// Validate required parameters
if (empty($_GET['check_in']) || empty($_GET['check_out'])) {
    ApiResponse::error(
        "Missing required parameters",
        [
            "check_in" => "Check-in date is required (YYYY-MM-DD)",
            "check_out" => "Check-out date is required (YYYY-MM-DD)"
        ],
        400
    );
}

// Get parameters
$check_in = $_GET['check_in'];
$check_out = $_GET['check_out'];

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_in) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_out)) {
    ApiResponse::error("Invalid date format. Use YYYY-MM-DD", null, 400);
}

// Validate dates logic
$check_in_time = strtotime($check_in);
$check_out_time = strtotime($check_out);
$today = strtotime(date('Y-m-d'));

if ($check_in_time === false || $check_out_time === false) {
    ApiResponse::error("Invalid dates provided", null, 400);
}

if ($check_in_time < $today) {
    ApiResponse::error("Check-in date cannot be in the past", null, 400);
}

if ($check_out_time <= $check_in_time) {
    ApiResponse::error("Check-out date must be after check-in date", null, 400);
}

// Calculate number of nights
$nights = ($check_out_time - $check_in_time) / (60 * 60 * 24);

if ($nights > 30) {
    ApiResponse::error("Maximum stay is 30 nights", null, 400);
}

// Build search parameters
$params = [
    'check_in' => $check_in,
    'check_out' => $check_out
];

// Optional filters
if (isset($_GET['hotel_id'])) {
    $params['hotel_id'] = intval($_GET['hotel_id']);
}

if (isset($_GET['room_type'])) {
    $params['room_type'] = $_GET['room_type'];
}

if (isset($_GET['min_price'])) {
    $params['min_price'] = floatval($_GET['min_price']);
}

if (isset($_GET['max_price'])) {
    $params['max_price'] = floatval($_GET['max_price']);
}

// Initialize Room class and check availability
$room = new Room();
$availableRooms = $room->checkAvailability($params);

// Prepare response
$response = [
    'search_params' => [
        'check_in' => $check_in,
        'check_out' => $check_out,
        'nights' => $nights
    ],
    'available_rooms' => $availableRooms,
    'total_found' => count($availableRooms)
];

if (isset($params['hotel_id'])) {
    $response['search_params']['hotel_id'] = $params['hotel_id'];
}

// Return response
if (count($availableRooms) > 0) {
    ApiResponse::success(
        $response,
        "Found " . count($availableRooms) . " available room(s) for " . $nights . " night(s)"
    );
} else {
    ApiResponse::success(
        $response,
        "No rooms available for the selected dates"
    );
}
?>
