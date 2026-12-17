<?php
/**
 * Hotels API Endpoint
 * 
 * Provides hotel information to external systems.
 * 
 * Methods:
 * - GET /api/hotels.php - Get all hotels
 * - GET /api/hotels.php?id=1 - Get specific hotel
 * - GET /api/hotels.php?city=Addis - Search by city
 * - POST /api/hotels.php - Create hotel (admin only)
 * - PUT /api/hotels.php - Update hotel (admin only)
 * - DELETE /api/hotels.php?id=1 - Delete hotel (admin only)
 */

// Include CORS configuration for external access
require_once '../config/cors.php';

// Include required classes
require_once '../classes/Hotel.php';
require_once '../classes/ApiResponse.php';
require_once '../includes/functions.php';

// Initialize session
initSession();

// Get HTTP method
$method = $_SERVER['REQUEST_METHOD'];

// Initialize Hotel class
$hotel = new Hotel();

// Handle different HTTP methods
switch ($method) {
    case 'GET':
        handleGet($hotel);
        break;
    
    case 'POST':
        handlePost($hotel);
        break;
    
    case 'PUT':
        handlePut($hotel);
        break;
    
    case 'DELETE':
        handleDelete($hotel);
        break;
    
    default:
        ApiResponse::methodNotAllowed('GET, POST, PUT, DELETE');
}

/**
 * Handle GET requests
 */
function handleGet($hotel) {
    // Check if requesting specific hotel by ID
    if (isset($_GET['id'])) {
        $hotel_id = intval($_GET['id']);
        $result = $hotel->getById($hotel_id);
        
        if ($result) {
            ApiResponse::success($result, "Hotel details retrieved successfully");
        } else {
            ApiResponse::notFound("Hotel not found");
        }
    }
    // Check if searching by city
    else if (isset($_GET['city'])) {
        $city = $_GET['city'];
        $result = $hotel->getAll($city);
        
        if (count($result) > 0) {
            ApiResponse::success($result, "Hotels found in " . $city);
        } else {
            ApiResponse::success([], "No hotels found in " . $city);
        }
    }
    // Get all hotels
    else {
        $result = $hotel->getAll();
        ApiResponse::success($result, "Hotels retrieved successfully");
    }
}

/**
 * Handle POST requests (Create hotel)
 */
function handlePost($hotel) {
    // Get JSON input
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data) {
        ApiResponse::error("Invalid JSON data", null, 400);
    }
    
    // Validate required fields
    $errors = [];
    
    if (empty($data['hotel_name'])) {
        $errors['hotel_name'] = "Hotel name is required";
    }
    
    if (empty($data['address'])) {
        $errors['address'] = "Address is required";
    }
    
    if (empty($data['city'])) {
        $errors['city'] = "City is required";
    }
    
    if (empty($data['country'])) {
        $errors['country'] = "Country is required";
    }
    
    if (count($errors) > 0) {
        ApiResponse::validationError($errors);
    }
    
    // Set hotel properties
    $hotel->hotel_name = $data['hotel_name'];
    $hotel->description = $data['description'] ?? '';
    $hotel->address = $data['address'];
    $hotel->city = $data['city'];
    $hotel->country = $data['country'];
    $hotel->phone = $data['phone'] ?? '';
    $hotel->email = $data['email'] ?? '';
    $hotel->star_rating = $data['star_rating'] ?? 3;
    $hotel->manager_id = $data['manager_id'] ?? null;
    $hotel->status = 'active';
    
    // Create hotel
    $hotel_id = $hotel->create();
    
    if ($hotel_id) {
        $newHotel = $hotel->getById($hotel_id);
        ApiResponse::created($newHotel, "Hotel created successfully");
    } else {
        ApiResponse::error("Failed to create hotel", null, 500);
    }
}

/**
 * Handle PUT requests (Update hotel)
 */
function handlePut($hotel) {
    // Get JSON input
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data || empty($data['hotel_id'])) {
        ApiResponse::error("Hotel ID is required", null, 400);
        return;
    }
    
    // Store original hotel data for activity logging
    $originalHotel = $hotel->getById($data['hotel_id']);
    $originalManagerId = $originalHotel['manager_id'] ?? null;
    
    // Set hotel properties - only update if provided
    $hotel->hotel_id = $data['hotel_id'];
    
    if (isset($data['hotel_name'])) {
        $hotel->hotel_name = $data['hotel_name'];
    }
    if (isset($data['description'])) {
        $hotel->description = $data['description'];
    }
    if (isset($data['address'])) {
        $hotel->address = $data['address'];
    }
    if (isset($data['city'])) {
        $hotel->city = $data['city'];
    }
    if (isset($data['country'])) {
        $hotel->country = $data['country'];
    }
    if (isset($data['phone'])) {
        $hotel->phone = $data['phone'];
    }
    if (isset($data['email'])) {
        $hotel->email = $data['email'];
    }
    if (isset($data['star_rating'])) {
        $hotel->star_rating = $data['star_rating'];
    }
    
    // Handle manager_id specifically - allow empty string or integer
    if (array_key_exists('manager_id', $data)) {
        $hotel->manager_id = empty($data['manager_id']) ? null : $data['manager_id'];
    }
    
    // Update hotel
    if ($hotel->update()) {
        // Log manager assignment changes
        if (array_key_exists('manager_id', $data)) {
            $newManagerId = empty($data['manager_id']) ? null : $data['manager_id'];
            if ($originalManagerId !== $newManagerId) {
                $newManagerName = $newManagerId ? "Manager ID {$newManagerId}" : "Unassigned";
                $oldManagerName = $originalManagerId ? "Manager ID {$originalManagerId}" : "Unassigned";
                logActivity(
                    $_SESSION['user_id'] ?? null,
                    'HOTEL_MANAGER_ASSIGN',
                    "Hotel '{$originalHotel['hotel_name']}' manager changed from $oldManagerName to $newManagerName"
                );
            }
        }
        
        $updatedHotel = $hotel->getById($data['hotel_id']);
        ApiResponse::success($updatedHotel, "Hotel updated successfully");
    } else {
        ApiResponse::error("Failed to update hotel", null, 500);
    }
}

/**
 * Handle DELETE requests (Delete hotel)
 */
function handleDelete($hotel) {
    if (!isset($_GET['id'])) {
        ApiResponse::error("Hotel ID is required", null, 400);
    }
    
    $hotel_id = intval($_GET['id']);
    
    if ($hotel->delete($hotel_id)) {
        ApiResponse::success(null, "Hotel deleted successfully");
    } else {
        ApiResponse::error("Failed to delete hotel", null, 500);
    }
}
?>
