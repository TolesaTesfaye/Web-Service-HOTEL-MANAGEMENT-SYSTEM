<?php
/**
 * Update Room Status Handler
 * Handles room status changes for managers
 */

require_once '../../includes/functions.php';
require_once '../../classes/Database.php';

requireRole('manager');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../rooms.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

$roomId = $_POST['room_id'] ?? null;
$status = $_POST['status'] ?? null;

if (!$roomId || !$status) {
    setFlashMessage('error', 'Missing required fields');
    header('Location: ../rooms.php');
    exit();
}

// Validate status
$validStatuses = ['available', 'occupied', 'maintenance', 'unavailable'];
if (!in_array($status, $validStatuses)) {
    setFlashMessage('error', 'Invalid status');
    header('Location: ../rooms.php');
    exit();
}

// Verify room belongs to manager's hotel
$stmt = $conn->prepare("SELECT r.*, h.manager_id 
                        FROM rooms r
                        JOIN hotels h ON r.hotel_id = h.hotel_id
                        WHERE r.room_id = ? AND h.manager_id = ?");
$stmt->execute([$roomId, $currentUser['user_id']]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$room) {
    setFlashMessage('error', 'Room not found or access denied');
    header('Location: ../rooms.php');
    exit();
}

// Update room status
try {
    $stmt = $conn->prepare("UPDATE rooms SET status = ?, updated_at = NOW() WHERE room_id = ?");
    $stmt->execute([$status, $roomId]);
    
    setFlashMessage('success', 'Room status updated successfully');
    header('Location: ../rooms.php');
    exit();
    
} catch (PDOException $e) {
    setFlashMessage('error', 'Error updating room status: ' . $e->getMessage());
    header('Location: ../rooms.php');
    exit();
}
?>
