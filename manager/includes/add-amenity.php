<?php
/**
 * Add Amenity Handler
 * Adds an amenity to the hotel
 */

require_once '../../includes/functions.php';
require_once '../../classes/Database.php';

requireRole('manager');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../amenities.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

$hotelId = $_POST['hotel_id'] ?? null;
$amenityId = $_POST['amenity_id'] ?? null;

if (!$hotelId || !$amenityId) {
    setFlashMessage('error', 'Missing required fields');
    header('Location: ../amenities.php');
    exit();
}

// Verify hotel belongs to manager
$stmt = $conn->prepare("SELECT * FROM hotels WHERE hotel_id = ? AND manager_id = ?");
$stmt->execute([$hotelId, $currentUser['user_id']]);
$hotel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hotel) {
    setFlashMessage('error', 'Hotel not found or access denied');
    header('Location: ../amenities.php');
    exit();
}

// Check if amenity already exists for this hotel
$stmt = $conn->prepare("SELECT * FROM hotel_amenities WHERE hotel_id = ? AND amenity_id = ?");
$stmt->execute([$hotelId, $amenityId]);
if ($stmt->fetch()) {
    setFlashMessage('warning', 'This amenity is already added to your hotel');
    header('Location: ../amenities.php');
    exit();
}

// Add amenity to hotel
try {
    $stmt = $conn->prepare("INSERT INTO hotel_amenities (hotel_id, amenity_id) VALUES (?, ?)");
    $stmt->execute([$hotelId, $amenityId]);
    
    setFlashMessage('success', 'Amenity added successfully');
    header('Location: ../amenities.php');
    exit();
    
} catch (PDOException $e) {
    setFlashMessage('error', 'Error adding amenity: ' . $e->getMessage());
    header('Location: ../amenities.php');
    exit();
}
?>
