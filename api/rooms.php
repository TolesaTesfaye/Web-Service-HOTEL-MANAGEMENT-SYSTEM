<?php
/**
 * Rooms API Endpoint
 * 
 * Provides room information to external systems.
 * 
 * Methods:
 * - GET /api/rooms.php - Get all rooms
 * - GET /api/rooms.php?hotel_id=1 - Get rooms for a hotel
 * - GET /api/rooms.php?id=1 - Get specific room
 * - POST /api/rooms.php - Create room (manager only)
 * - PUT /api/rooms.php - Update room (manager only)
 * - DELETE /api/rooms.php?id=1 - Delete room (manager only)
 */

// Include CORS configuration
require_once '../config/cors.php';

// Include required classes
require_once '../classes/Room.php';
require_once '../classes/ApiResponse.php';

// Get HTTP method
$method = $_SERVER['REQUEST_METHOD'];

// Initialize Room class
$room = new Room();

// Handle different HTTP methods
switch ($method) {
    case 'GET':
        handleGet($room);
        break;
    
    case 'POST':
        handlePost($room);
        break;
    
    case 'PUT':
        handlePut($room);
        break;
    
    case 'DELETE':
        handleDelete($room);
        break;
    
    default:
        ApiResponse::methodNotAllowed('GET, POST, PUT, DELETE');
}

/**
 * Handle GET requests
 */
function handleGet($room) {
    // Get specific room by ID
    if (isset($_GET['id'])) {
        $room_id = intval($_GET['id']);
        $result = $room->getById($room_id);
        
        if ($result) {
            ApiResponse::success($result, "Room details retrieved successfully");
        } else {
            ApiResponse::notFound("Room not found");
        }
    }
    // Get rooms by hotel
    else if (isset($_GET['hotel_id'])) {
        $hotel_id = intval($_GET['hotel_id']);
        $result = $room->getByHotel($hotel_id);
        
        ApiResponse::success($result, "Rooms retrieved successfully");
    }
    // Get all room types
    else if (isset($_GET['types'])) {
        $result = $room->getRoomTypes();
        ApiResponse::success($result, "Room types retrieved successfully");
    }
    else {
        ApiResponse::error("Please specify hotel_id or room id", null, 400);
    }
}

/**
 * Handle POST requests (Create room)
 */
function handlePost($room) {
    // Get JSON input
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data) {
        ApiResponse::error("Invalid JSON data", null, 400);
    }
    
    // Validate required fields
    $errors = [];
    
    if (empty($data['hotel_id'])) {
        $errors['hotel_id'] = "Hotel ID is required";
    }
    
    if (empty($data['room_type_id'])) {
        $errors['room_type_id'] = "Room type is required";
    }
    
    if (empty($data['room_number'])) {
        $errors['room_number'] = "Room number is required";
    }
    
    if (empty($data['price_per_night'])) {
        $errors['price_per_night'] = "Price is required";
    }
    
    if (count($errors) > 0) {
        ApiResponse::validationError($errors);
    }
    
    // Set room properties
    $room->hotel_id = $data['hotel_id'];
    $room->room_type_id = $data['room_type_id'];
    $room->room_number = $data['room_number'];
    $room->floor_number = $data['floor_number'] ?? null;
    $room->price_per_night = $data['price_per_night'];
    $room->status = $data['status'] ?? 'available';
    $room->description = $data['description'] ?? '';
    
    // Create room
    $room_id = $room->create();
    
    if ($room_id) {
        $newRoom = $room->getById($room_id);
        ApiResponse::created($newRoom, "Room created successfully");
    } else {
        ApiResponse::error("Failed to create room. Room number may already exist.", null, 500);
    }
}

/**
 * Handle PUT requests (Update room)
 */
function handlePut($room) {
    // Get JSON input
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data || empty($data['room_id'])) {
        ApiResponse::error("Room ID is required", null, 400);
    }
    
    // Set room properties
    $room->room_id = $data['room_id'];
    $room->room_type_id = $data['room_type_id'];
    $room->room_number = $data['room_number'];
    $room->floor_number = $data['floor_number'];
    $room->price_per_night = $data['price_per_night'];
    $room->status = $data['status'];
    $room->description = $data['description'];
    
    // Update room
    if ($room->update()) {
        $updatedRoom = $room->getById($data['room_id']);
        ApiResponse::success($updatedRoom, "Room updated successfully");
    } else {
        ApiResponse::error("Failed to update room", null, 500);
    }
}

/**
 * Handle DELETE requests (Delete room)
 */
function handleDelete($room) {
    if (!isset($_GET['id'])) {
        ApiResponse::error("Room ID is required", null, 400);
    }
    
    $room_id = intval($_GET['id']);
    
    if ($room->delete($room_id)) {
        ApiResponse::success(null, "Room deleted successfully");
    } else {
        ApiResponse::error("Failed to delete room", null, 500);
    }
}
?>
