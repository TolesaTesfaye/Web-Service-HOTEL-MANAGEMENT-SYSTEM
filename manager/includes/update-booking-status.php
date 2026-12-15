<?php
/**
 * Update Booking Status Handler
 * Handles booking status changes for managers
 */

require_once '../../includes/functions.php';
require_once '../../classes/Database.php';

requireRole('manager');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../bookings.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

$bookingId = $_POST['booking_id'] ?? null;
$status = $_POST['status'] ?? null;

if (!$bookingId || !$status) {
    setFlashMessage('error', 'Missing required fields');
    header('Location: ../bookings.php');
    exit();
}

// Validate status
$validStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
if (!in_array($status, $validStatuses)) {
    setFlashMessage('error', 'Invalid status');
    header('Location: ../bookings.php');
    exit();
}

// Verify booking belongs to manager's hotel
$stmt = $conn->prepare("SELECT b.*, r.hotel_id, h.manager_id, r.status as room_status, r.room_id
                        FROM bookings b
                        JOIN rooms r ON b.room_id = r.room_id
                        JOIN hotels h ON r.hotel_id = h.hotel_id
                        WHERE b.booking_id = ? AND h.manager_id = ?");
$stmt->execute([$bookingId, $currentUser['user_id']]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    setFlashMessage('error', 'Booking not found or access denied');
    header('Location: ../bookings.php');
    exit();
}

// Update booking status
try {
    $conn->beginTransaction();
    
    // Update booking status
    $stmt = $conn->prepare("UPDATE bookings SET booking_status = ?, updated_at = NOW() WHERE booking_id = ?");
    $stmt->execute([$status, $bookingId]);
    
    // Update room status based on booking status
    if ($status === 'confirmed') {
        // Check if check-in date is today or past
        $checkInDate = new DateTime($booking['check_in_date']);
        $today = new DateTime();
        
        if ($checkInDate <= $today) {
            // Mark room as occupied if check-in date has arrived
            $stmt = $conn->prepare("UPDATE rooms SET status = 'occupied' WHERE room_id = ?");
            $stmt->execute([$booking['room_id']]);
        }
    } elseif ($status === 'completed') {
        // Mark room as available when booking is completed
        $stmt = $conn->prepare("UPDATE rooms SET status = 'available' WHERE room_id = ?");
        $stmt->execute([$booking['room_id']]);
    } elseif ($status === 'cancelled') {
        // Mark room as available when booking is cancelled
        $stmt = $conn->prepare("UPDATE rooms SET status = 'available' WHERE room_id = ?");
        $stmt->execute([$booking['room_id']]);
    }
    
    $conn->commit();
    
    setFlashMessage('success', 'Booking status updated successfully');
    header('Location: ../bookings.php');
    exit();
    
} catch (PDOException $e) {
    $conn->rollBack();
    setFlashMessage('error', 'Error updating booking status: ' . $e->getMessage());
    header('Location: ../bookings.php');
    exit();
}
?>
