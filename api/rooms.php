<?php
/**
 * Rooms API Endpoint
 * 
 * Provides room information to external systems.
 * Managers can only access rooms from their assigned hotels.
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
require_once '../includes/functions.php';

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
 * Check if manager has access to hotel
 * Returns true if user is admin or manager of that hotel
 */
function managerCanAccessHotel($hotel_id) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $currentUser = getCurrentUser();
    
    // Admins can access all hotels
    if ($currentUser['role'] === 'admin') {
        return true;
    }
    
    // Managers can only access their assigned hotels
    if ($currentUser['role'] === 'manager') {
        $managerHotels = getManagerHotels($currentUser['user_id']);
        foreach ($managerHotels as $h) {
            if ($h['hotel_id'] == $hotel_id) {
                return true;
            }
        }
    }
    
    return false;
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
            // Check authorization for managers
            if (!managerCanAccessHotel($result['hotel_id'])) {
                ApiResponse::error("You don't have access to this room", null, 403);
                return;
            }
            
            ApiResponse::success($result, "Room details retrieved successfully");
        } else {
            ApiResponse::notFound("Room not found");
        }
    }
    // Get rooms by hotel
    else if (isset($_GET['hotel_id'])) {
        $hotel_id = intval($_GET['hotel_id']);
        
        // Check authorization for managers
        if (!managerCanAccessHotel($hotel_id)) {
            ApiResponse::error("You don't have access to this hotel", null, 403);
            return;
        }
        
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
    // Require login
    if (!isLoggedIn()) {
        ApiResponse::error("Authentication required", null, 401);
        return;
    }
    
    // Get JSON input
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data) {
        ApiResponse::error("Invalid JSON data", null, 400);
        return;
    }
    
    // Validate required fields
    $errors = [];
    
    if (empty($data['hotel_id'])) {
        $errors['hotel_id'] = "Hotel ID is required";
    } else {
        // Check authorization
        if (!managerCanAccessHotel($data['hotel_id'])) {
            ApiResponse::error("You don't have access to this hotel", null, 403);
            return;
        }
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
        return;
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
        logActivity(
            getCurrentUser()['user_id'],
            'ROOM_CREATE',
            "Created room {$data['room_number']} in hotel ID {$data['hotel_id']}"
        );
        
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
    // Require login
    if (!isLoggedIn()) {
        ApiResponse::error("Authentication required", null, 401);
        return;
    }
    
    // Get JSON input
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data || empty($data['room_id'])) {
        ApiResponse::error("Room ID is required", null, 400);
        return;
    }
    
    // Get room to check authorization
    $existingRoom = $room->getById($data['room_id']);
    if (!$existingRoom) {
        ApiResponse::notFound("Room not found");
        return;
    }
    
    // Check authorization
    if (!managerCanAccessHotel($existingRoom['hotel_id'])) {
        ApiResponse::error("You don't have access to this room", null, 403);
        return;
    }
    
    // Set room properties - only update if provided
    $room->room_id = $data['room_id'];
    $room->room_type_id = $data['room_type_id'] ?? null;
    $room->room_number = $data['room_number'] ?? null;
    $room->floor_number = $data['floor_number'] ?? null;
    $room->price_per_night = $data['price_per_night'] ?? null;
    $room->status = $data['status'] ?? null;
    $room->description = $data['description'] ?? null;
    
    // Update room
    if ($room->update()) {
        logActivity(
            getCurrentUser()['user_id'],
            'ROOM_UPDATE',
            "Updated room {$existingRoom['room_number']} in hotel ID {$existingRoom['hotel_id']}"
        );
        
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
    // Require login
    if (!isLoggedIn()) {
        ApiResponse::error("Authentication required", null, 401);
        return;
    }
    
    if (!isset($_GET['id'])) {
        ApiResponse::error("Room ID is required", null, 400);
        return;
    }
    
    $room_id = intval($_GET['id']);
    
    // Get room to check authorization
    $existingRoom = $room->getById($room_id);
    if (!$existingRoom) {
        ApiResponse::notFound("Room not found");
        return;
    }
    
    // Check authorization
    if (!managerCanAccessHotel($existingRoom['hotel_id'])) {
        ApiResponse::error("You don't have access to this room", null, 403);
        return;
    }
    
    if ($room->delete($room_id)) {
        logActivity(
            getCurrentUser()['user_id'],
            'ROOM_DELETE',
            "Deleted room {$existingRoom['room_number']} from hotel ID {$existingRoom['hotel_id']}"
        );
        
        ApiResponse::success(null, "Room deleted successfully");
    } else {
        ApiResponse::error("Failed to delete room", null, 500);
    }
}
?>
