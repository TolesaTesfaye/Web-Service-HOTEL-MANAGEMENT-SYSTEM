<?php
/**
 * Bookings API Endpoint
 * 
 * Handles room reservations from external systems.
 * 
 * Methods:
 * - POST /api/bookings.php - Create new booking
 * - GET /api/bookings.php?id=1 - Get booking details
 * - DELETE /api/bookings.php?id=1 - Cancel booking
 * 
 * Example POST body:
 * {
 *   "customer_name": "John Doe",
 *   "customer_email": "john@example.com",
 *   "customer_phone": "+251-911-123456",
 *   "room_id": 1,
 *   "check_in_date": "2026-12-20",
 *   "check_out_date": "2026-12-25",
 *   "num_guests": 2,
 *   "special_requests": "Late check-in"
 * }
 */

// Include CORS configuration
require_once '../config/cors.php';

// Include required classes
require_once '../classes/Booking.php';
require_once '../classes/User.php';
require_once '../classes/ApiResponse.php';

// Get HTTP method
$method = $_SERVER['REQUEST_METHOD'];

// Handle different HTTP methods
switch ($method) {
    case 'POST':
        handlePost();
        break;
    
    case 'GET':
        handleGet();
        break;
    
    case 'DELETE':
        handleDelete();
        break;
    
    default:
        ApiResponse::methodNotAllowed('GET, POST, DELETE');
}

/**
 * Handle POST requests (Create booking)
 */
function handlePost() {
    // Get JSON input
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data) {
        ApiResponse::error("Invalid JSON data", null, 400);
    }
    
    // Validate required fields
    $errors = [];
    
    if (empty($data['room_id'])) {
        $errors['room_id'] = "Room ID is required";
    }
    
    if (empty($data['check_in_date'])) {
        $errors['check_in_date'] = "Check-in date is required";
    }
    
    if (empty($data['check_out_date'])) {
        $errors['check_out_date'] = "Check-out date is required";
    }
    
    // For external bookings, we need customer info
    if (empty($data['customer_name'])) {
        $errors['customer_name'] = "Customer name is required";
    }
    
    if (empty($data['customer_email'])) {
        $errors['customer_email'] = "Customer email is required";
    }
    
    if (count($errors) > 0) {
        ApiResponse::validationError($errors);
    }
    
    // Check if customer exists, if not create a guest customer
    $user = new User();
    $user->email = $data['customer_email'];
    $user->full_name = $data['customer_name'];
    $user->phone = $data['customer_phone'] ?? '';
    $user->username = 'guest_' . uniqid();
    $user->password = bin2hex(random_bytes(16)); // Random password for guest
    $user->role = 'customer';
    
    // Try to find existing customer by email
    $existingCustomers = $user->getAllUsers('customer');
    $customer_id = null;
    
    foreach ($existingCustomers as $customer) {
        if ($customer['email'] === $data['customer_email']) {
            $customer_id = $customer['user_id'];
            break;
        }
    }
    
    // If customer doesn't exist, create one
    if (!$customer_id) {
        $result = $user->register();
        if ($result === true) {
            $customer_id = $user->user_id;
        } else {
            // Use a default guest account or handle error
            ApiResponse::error("Failed to create customer account", null, 500);
        }
    }
    
    // Create booking
    $booking = new Booking();
    $booking->customer_id = $customer_id;
    $booking->room_id = $data['room_id'];
    $booking->check_in_date = $data['check_in_date'];
    $booking->check_out_date = $data['check_out_date'];
    $booking->num_guests = $data['num_guests'] ?? 1;
    $booking->special_requests = $data['special_requests'] ?? '';
    $booking->booking_status = 'confirmed';
    
    // Attempt to create booking
    $result = $booking->create();
    
    if (is_numeric($result)) {
        // Success - get full booking details
        $bookingDetails = $booking->getById($result);
        
        // Add booking reference
        $bookingDetails['booking_reference'] = 'BK-' . date('Y') . '-' . str_pad($result, 6, '0', STR_PAD_LEFT);
        
        ApiResponse::created($bookingDetails, "Booking created successfully");
    } else {
        // Failed - return error message
        ApiResponse::error($result, null, 400);
    }
}

/**
 * Handle GET requests (Get booking details)
 */
function handleGet() {
    if (!isset($_GET['id'])) {
        ApiResponse::error("Booking ID is required", null, 400);
    }
    
    $booking_id = intval($_GET['id']);
    
    $booking = new Booking();
    $result = $booking->getById($booking_id);
    
    if ($result) {
        // Add booking reference
        $result['booking_reference'] = 'BK-' . date('Y') . '-' . str_pad($booking_id, 6, '0', STR_PAD_LEFT);
        
        ApiResponse::success($result, "Booking details retrieved successfully");
    } else {
        ApiResponse::notFound("Booking not found");
    }
}

/**
 * Handle DELETE requests (Cancel booking)
 */
function handleDelete() {
    // Can accept ID from query string or JSON body
    $booking_id = null;
    
    if (isset($_GET['id'])) {
        $booking_id = intval($_GET['id']);
    } else {
        $data = json_decode(file_get_contents("php://input"), true);
        if ($data && isset($data['booking_id'])) {
            $booking_id = intval($data['booking_id']);
        }
    }
    
    if (!$booking_id) {
        ApiResponse::error("Booking ID is required", null, 400);
    }
    
    // Check if booking exists
    $booking = new Booking();
    $bookingDetails = $booking->getById($booking_id);
    
    if (!$bookingDetails) {
        ApiResponse::notFound("Booking not found");
    }
    
    // Check if booking can be cancelled (not already cancelled or completed)
    if ($bookingDetails['booking_status'] === 'cancelled') {
        ApiResponse::error("Booking is already cancelled", null, 400);
    }
    
    if ($bookingDetails['booking_status'] === 'completed') {
        ApiResponse::error("Cannot cancel completed booking", null, 400);
    }
    
    // Cancel booking
    if ($booking->cancel($booking_id)) {
        ApiResponse::success(
            [
                'booking_id' => $booking_id,
                'booking_reference' => 'BK-' . date('Y') . '-' . str_pad($booking_id, 6, '0', STR_PAD_LEFT),
                'previous_status' => $bookingDetails['booking_status'],
                'new_status' => 'cancelled',
                'cancelled_at' => date('Y-m-d H:i:s')
            ],
            "Booking cancelled successfully"
        );
    } else {
        ApiResponse::error("Failed to cancel booking", null, 500);
    }
}
?>
